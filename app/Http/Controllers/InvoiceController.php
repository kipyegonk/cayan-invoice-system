<?php

namespace App\Http\Controllers;

use App\Exceptions\QuoteValidationException;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Services\CayanQuoteService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\ConnectionException;

class InvoiceController extends Controller
{
    public function __construct(private CayanQuoteService $cayan) {}

    public function index()
    {
        return response()->json(Invoice::orderBy('id', 'desc')->get());
    }

    public function show($id)
    {
        return response()->json(Invoice::with('items')->findOrFail($id));
    }

    public function pdf($id)
    {
        $invoice = Invoice::with('items')->findOrFail($id);

        $pdf = Pdf::loadView('invoices.pdf', ['invoice' => $invoice])
            ->setPaper('a4');

        return $pdf->download("{$invoice->invoice_number}.pdf");
    }

    /**
     * GET /api/quotes/{id}/verify
     *
     * Standalone check: "is this quote valid right now?" without creating
     * anything. Useful for a UI to show a green/red badge before the user
     * even clicks "create invoice".
     */
    public function verifyQuote(Request $request, $id)
    {
        try {
            $quote = $this->cayan->verifyQuote($id);

            return response()->json([
                'valid' => true,
                'quote' => $quote,
            ]);
        } catch (QuoteValidationException $e) {
            return response()->json([
                'valid'  => false,
                'reason' => $e->reason,
                'error'  => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * POST /api/invoices  { "quote_id": 123 }
     *
     * Re-verifies the quote against cayan-l (never trusts a stale/cached
     * verification) and only then creates the invoice from it.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'quote_id' => 'required',
        ]);

        try {
            $quote = $this->cayan->verifyQuote($validated['quote_id']);
        } catch (QuoteValidationException $e) {
            return response()->json([
                'success' => false,
                'reason'  => $e->reason,
                'error'   => $e->getMessage(),
            ], 422);
        }

        $invoice = DB::transaction(function () use ($quote) {
            $invoice = Invoice::create([
                'invoice_number'  => Invoice::nextNumber(),
                'cayan_quote_id'  => $quote['id'],
                'quote_number'    => $quote['number'] ?? null,
                'client_name'     => $quote['client_name'] ?? '',
                'subtotal'        => $quote['subtotal'] ?? 0,
                'vat_rate'        => $quote['vat_rate'] ?? 0,
                'vat_amount'      => $quote['vat_amount'] ?? 0,
                'total'           => $quote['total'] ?? 0,
                'status'          => 'unpaid',
                'quote_snapshot'  => $quote,
                'verified_at'     => now(),
            ]);

            foreach ($quote['items'] ?? [] as $item) {
                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'type'       => $item['type'] ?? 'item',
                    'section'    => $item['section'] ?? null,
                    'subsection' => $item['subsection'] ?? null,
                    'name'       => $item['name'] ?? null,
                    'qty'        => $item['qty'] ?? null,
                    'unit_price' => $item['unit_price'] ?? null,
                    'price'      => $item['price'] ?? null,
                    'sort_order' => $item['sort_order'] ?? 0,
                ]);
            }

            return $invoice;
        });

        return response()->json([
            'success' => true,
            'id'      => $invoice->id,
            'number'  => $invoice->invoice_number,
        ], 201);
    }

        public function indexView(Request $request)
    {
                // Sync with cayan-l after the page is sent, at most once every 5 minutes.
        // Cache::add only succeeds if the lock isn't already held, so visits don't pile up.
        $syncing = Cache::add('invoice_sync_lock', now()->toDateTimeString(), 300);
        if ($syncing) {
            dispatch(function () {
                Artisan::call('invoices:sync');
            })->afterResponse();
        }
        $search = trim($request->query('q', ''));
        $status = $request->query('status', '');

        $query = Invoice::where('status', '!=', 'void');

        if ($search !== '') {
            $query->where(function ($w) use ($search) {
                $w->where('client_name', 'like', "%{$search}%")
                  ->orWhere('invoice_number', 'like', "%{$search}%")
                  ->orWhere('quote_number', 'like', "%{$search}%");
            });
        }

        if (in_array($status, ['paid', 'unpaid'], true)) {
            $query->where('status', $status);
        }

        $invoices = $query->orderBy('id', 'desc')->get();
        $voided   = Invoice::where('status', 'void')->orderBy('id', 'desc')->get();

        $summary = [
            'outstanding' => Invoice::where('status', 'unpaid')->sum('total'),
            'paid'        => Invoice::where('status', 'paid')->sum('total'),
            'unpaid_count'=> Invoice::where('status', 'unpaid')->count(),
            'paid_count'  => Invoice::where('status', 'paid')->count(),
        ];

        return view('invoices.index', [
            'invoices' => $invoices,
            'voided'   => $voided,
            'summary'  => $summary,
            'search'   => $search,
            'status'   => $status,
            'syncing'  => $syncing,
        ]);
    }
         public function markPaid($id)
    {
        $invoice = Invoice::findOrFail($id);

        if ($invoice->status === 'paid') {
            return redirect("/invoices/{$id}");
        }
        if ($invoice->status === 'void') {
            return redirect("/invoices/{$id}")->with('error', 'A voided invoice cannot be marked as paid.');
        }

        $baseUrl = rtrim(config('services.cayan.base_url'), '/');
        $token   = config('services.cayan.token');

        // Update the quote in cayan-l first. If that fails, the invoice stays unchanged.
        try {
            $response = Http::withToken($token)
                ->acceptJson()
                ->timeout(90)
                ->put("{$baseUrl}/api/quotes/{$invoice->cayan_quote_id}", ['status' => 'paid']);
        } catch (ConnectionException $e) {
            return redirect("/invoices/{$id}")->with('error', 'Could not reach cayan-l. Nothing was changed. Please try again.');
        }

        if (! $response->successful()) {
            $why = $response->status() === 422
                ? 'That quote is already paid in cayan-l, so it cannot be changed. The next sync will mark this invoice as paid.'
                : 'cayan-l refused the update (HTTP ' . $response->status() . '). Nothing was changed.';
            return redirect("/invoices/{$id}")->with('error', $why);
        }

        $invoice->update([
            'status'  => 'paid',
            'paid_at' => now(),
        ]);

        return redirect("/invoices/{$id}");
    }  
    
    public function showView($id)
    {
        $invoice = Invoice::with('items')->findOrFail($id);
        return view('invoices.show', ['invoice' => $invoice]);
    }
}
