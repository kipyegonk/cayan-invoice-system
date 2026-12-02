<?php

namespace App\Services;

use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class InvoiceMailer
{
    /** The client's saved email in cayan-l, or null if none (or cayan-l did not answer). */
    public function clientEmail(Invoice $invoice): ?string
    {
        $clientId = $invoice->quote_snapshot['client_id'] ?? null;
        if (! $clientId) {
            return null;
        }

        $baseUrl = rtrim(config('services.cayan.base_url'), '/');
        try {
            $r = Http::withToken(config('services.cayan.token'))
                ->acceptJson()->timeout(60)
                ->get("{$baseUrl}/api/clients/{$clientId}");
        } catch (ConnectionException $e) {
            return null;
        }
        if (! $r->successful()) {
            return null;
        }

        $email = trim((string) $r->json('email'));
        return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
    }

    /** Sends the invoice with its PDF attached. Returns null on success, or an error message. */
    public function send(Invoice $invoice, string $to, ?string $note): ?string
    {
        $key  = config('services.brevo.key');
        $from = config('services.brevo.from_address');
        if (! $key || ! $from) {
            return 'Email is not configured: set BREVO_API_KEY and MAIL_FROM_ADDRESS.';
        }
        $fromName = config('services.brevo.from_name') ?: 'Cayan Events Ke.';

        $pdf = Pdf::loadView('invoices.pdf', ['invoice' => $invoice])->output();

        $html = '<p>Hello ' . e($invoice->client_name) . ',</p>'
              . '<p>Please find attached invoice ' . e($invoice->invoice_number)
              . ' (total ' . number_format($invoice->total, 2) . ').</p>';
        if ($note) {
            $html .= '<p>' . nl2br(e($note)) . '</p>';
        }
        $html .= '<p>Regards,<br>' . e($fromName) . '</p>';

        try {
            $r = Http::withHeaders(['api-key' => $key])
                ->acceptJson()->timeout(30)
                ->post('https://api.brevo.com/v3/smtp/email', [
                    'sender'      => ['name' => $fromName, 'email' => $from],
                    'to'          => [['email' => $to]],
                    'subject'     => 'Invoice ' . $invoice->invoice_number . ' from ' . $fromName,
                    'htmlContent' => $html,
                    'attachment'  => [[
                        'name'    => $invoice->invoice_number . '.pdf',
                        'content' => base64_encode($pdf),
                    ]],
                ]);
        } catch (ConnectionException $e) {
            return 'Could not reach the email service. Nothing was sent.';
        }

        if (! $r->successful()) {
            Log::warning('Brevo refused an invoice email', ['status' => $r->status(), 'message' => $r->json('message')]);
            return 'The email service refused the message (HTTP ' . $r->status() . '): ' . ($r->json('message') ?: 'no reason given') . '.';
        }

        return null;
    }
}
