<?php

namespace App\Http\Controllers;

use App\Services\InvoiceMailer;
use App\Models\Payment;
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
        $syncing = \Illuminate\Support\Facades\Cache::add('invoice_sync_lock', now()->toDateTimeString(), 300);
        if ($syncing) {
            dispatch(function () {
                \Illuminate\Support\Facades\Artisan::call('invoices:sync');
            })->afterResponse();
        }

        $search = trim($request->query('q', ''));
        $status = $request->query('status', '');
        $today  = now('Africa/Nairobi')->toDateString();

        $query = Invoice::where('status', '!=', 'void');

        if ($search !== '') {
            $query->where(function ($w) use ($search) {
                $w->where('client_name', 'like', "%{$search}%")
                  ->orWhere('invoice_number', 'like', "%{$search}%")
                  ->orWhere('quote_number', 'like', "%{$search}%");
            });
        }

        if (in_array($status, ['paid', 'partial', 'unpaid'], true)) {
            $query->where('status', $status);
        } elseif ($status === 'overdue') {
            $query->whereIn('status', ['unpaid', 'partial'])->whereDate('due_date', '<', $today);
        }

        $invoices = $query->orderBy('id', 'desc')->get();
        $voided   = Invoice::where('status', 'void')->orderBy('id', 'desc')->get();

        $open = Invoice::whereIn('status', ['unpaid', 'partial'])->withSum('payments', 'amount')->get();
        $done = Invoice::where('status', 'paid')->withSum('payments', 'amount')->get();
        $overdue = $open->filter(fn ($i) => $i->due_date && $i->due_date->toDateString() < $today);

        $summary = [
            'outstanding'    => $open->sum(fn ($i) => (float) $i->total - (float) $i->payments_sum_amount),
            'paid'           => $open->sum(fn ($i) => (float) $i->payments_sum_amount)
                              + $done->sum(fn ($i) => $i->payments_sum_amount !== null ? (float) $i->payments_sum_amount : (float) $i->total),
            'unpaid_count'   => $open->count(),
            'paid_count'     => $done->count(),
            'overdue_count'  => $overdue->count(),
            'overdue_amount' => $overdue->sum(fn ($i) => (float) $i->total - (float) $i->payments_sum_amount),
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
        $invoice = Invoice::with(['items', 'payments', 'events'])->findOrFail($id);
        return view('invoices.show', ['invoice' => $invoice]);
    }

    public function recordPayment(Request $request, $id)
    {
        $data = $request->validate([
            'amount'    => ['required', 'numeric', 'gt:0'],
            'paid_on'   => ['required', 'date', 'before_or_equal:tomorrow'],
            'method'    => ['required', 'in:mpesa,bank,cash,cheque,other'],
            'reference' => ['nullable', 'string', 'max:100'],
            'note'      => ['nullable', 'string', 'max:255'],
        ]);

        $invoice = Invoice::findOrFail($id);

        if ($invoice->status === 'void') {
            return back()->with('error', 'A voided invoice cannot take payments.');
        }
        if ($invoice->status === 'paid') {
            return back()->with('error', 'This invoice is already fully paid.');
        }

        $amountCents  = (int) round($data['amount'] * 100);
        $balanceCents = (int) round($invoice->balance * 100);

        if ($amountCents > $balanceCents) {
            return back()->withInput()->with('error',
                'That is more than the balance of ' . number_format($balanceCents / 100, 2) . '.');
        }

        $settles = $amountCents === $balanceCents;

        // The final payment closes the quote in cayan-l first. If that fails, nothing is recorded.
        if ($settles) {
            $baseUrl = rtrim(config('services.cayan.base_url'), '/');
            try {
                $response = Http::withToken(config('services.cayan.token'))
                    ->acceptJson()
                    ->timeout(90)
                    ->put("{$baseUrl}/api/quotes/{$invoice->cayan_quote_id}", ['status' => 'paid']);
            } catch (ConnectionException $e) {
                return back()->withInput()->with('error',
                    'Could not reach cayan-l. No payment was recorded. Please try again.');
            }

            // 422 with "paid" means the quote is already frozen as paid, which is fine.
            $alreadyPaid = $response->status() === 422
                && str_contains((string) $response->json('message'), 'paid');

            if (! $response->successful() && ! $alreadyPaid) {
                return back()->withInput()->with('error',
                    'cayan-l refused the update (HTTP ' . $response->status() . '). No payment was recorded.');
            }
        }

        DB::transaction(function () use ($invoice, $data, $settles) {
            Payment::create([
                'invoice_id' => $invoice->id,
                'amount'     => $data['amount'],
                'paid_on'    => $data['paid_on'],
                'method'     => $data['method'],
                'reference'  => $data['reference'] ?? null,
                'note'       => $data['note'] ?? null,
            ]);

            $invoice->logEvent('payment',
                'Payment of ' . number_format($data['amount'], 2) . ' recorded (' . strtoupper($data['method'])
                . (! empty($data['reference']) ? ', ref ' . $data['reference'] : '') . ')',
                session('cayan_user.email'));
            $invoice->update($settles
                ? ['status' => 'paid', 'paid_at' => now()]
                : ['status' => 'partial']);
        });

        return redirect("/invoices/{$id}");
    }

    public function sendEmail(Request $request, $id, InvoiceMailer $mailer)
    {
        $data = $request->validate([
            'to'      => ['nullable', 'email', 'max:255'],
            'message' => ['nullable', 'string', 'max:1000'],
        ]);

        $invoice = Invoice::with(['items', 'payments'])->findOrFail($id);

        if ($invoice->status === 'void') {
            return back()->with('error', 'A voided invoice cannot be emailed.');
        }

        $to = $data['to'] ?? null;
        if (! $to) {
            $to = $mailer->clientEmail($invoice);
            if (! $to) {
                return back()->with('error', 'No saved email was found for this client (or cayan-l did not answer). Type an address in the box and send again.');
            }
        }

        $error = $mailer->send($invoice, $to, $data['message'] ?? null);
        if ($error) {
            return back()->withInput()->with('error', $error);
        }

        $invoice->logEvent('emailed', "Emailed to {$to}", session('cayan_user.email'));
        return back()->with('success', "Invoice {$invoice->invoice_number} was sent to {$to}.");
    }

    public function setDueDate(Request $request, $id)
    {
        $data = $request->validate(['due_date' => ['required', 'date']]);

        $invoice = Invoice::findOrFail($id);
        if (! in_array($invoice->status, ['unpaid', 'partial'], true)) {
            return back()->with('error', 'The due date can only be changed on an unpaid invoice.');
        }

        $old = $invoice->due_date ? $invoice->due_date->format('d/m/Y') : 'none';
        $invoice->update(['due_date' => $data['due_date']]);
        $invoice->logEvent('due_date',
            "Due date changed from {$old} to " . \Carbon\Carbon::parse($data['due_date'])->format('d/m/Y'),
            session('cayan_user.email'));

        return back()->with('success', 'Due date updated.');
    }
}
