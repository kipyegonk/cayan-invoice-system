<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Invoice {{ $invoice->invoice_number }}</title>
<style>
@page { margin: 28px 40px 50px 40px; }
body { font-family: Helvetica, Arial, sans-serif; font-size: 11px; color: #111; }
table { border-collapse: collapse; }
.right { text-align: right; }
.center { text-align: center; }
.meta td { padding: 4px 0; font-size: 11px; }
table.items { width: 100%; margin-top: 14px; }
table.items th { background: #760014; color: #d0a95e; font-size: 11px; padding: 6px 7px; border: 1px solid #760014; text-align: left; }
table.items td { padding: 5px 7px; border: 1px solid #cfcfcf; font-size: 11px; }
table.items tr.section td { background: #efe2bf; font-weight: bold; }
table.sum { width: 100%; border: 1px solid #cfcfcf; }
table.sum td { padding: 7px 8px; border: 1px solid #cfcfcf; font-size: 12px; }
table.sum tr.strong td { font-weight: bold; }
table.sum tr.gold td { background: #d0a95e; font-weight: bold; }
.pill { background: #760014; color: #d0a95e; font-weight: bold; font-size: 11px; padding: 5px 0; width: 150px; text-align: center; }
table.terms td { padding: 4px 0; font-size: 10px; vertical-align: top; }
.box { font-family: DejaVu Sans, sans-serif; font-size: 10px; }
.pn:after { content: counter(page); }
</style>
</head>
<body>
@php
    $q = $invoice->quote_snapshot ?? [];
    $isPaid  = $invoice->status === 'paid';
    $paidAmt = ($isPaid && $invoice->payments->isEmpty()) ? $invoice->total : $invoice->amount_paid;
    $balance = $isPaid ? 0 : $invoice->balance;
    $invDate = $invoice->created_at->timezone('Africa/Nairobi')->format('d/m/Y');
    $terms = [
        "Full payment before delivery.",
        "The client by signing of this agreement, authorizes the company the sole responsibility of supplying and arranging the above facilities.",
        "The client agrees to forfeit the full deposit paid upon booking of the items against cancellation of an order, as this hinder the company against confirming other orders.",
        "It is understood and agreed that the company has no obligation to deliver or provide the required equipment until the full payment has been made not withstanding a booking having been confirmed.",
        "The client agrees to safe guard the equipment and be solely responsible for any loss or damage of the same, that may occur while under the Clients responsibility or in their premises.",
        "The client, by signature of this agreement, indemnifies the company its owners, successors or assignees from all and any claims arising out of loss, injury, damage or any claim by use of this equipment, and further indemnifies the company from any claim which may arise as result of this agreement.",
    ];
@endphp

<div style="position:fixed; bottom:-30px; left:0; right:0; text-align:center; font-size:9px; color:#999;">Page <span class="pn"></span></div>

<table width="100%"><tr>
    <td width="55%" valign="top"><img src="{{ public_path('images/cayan-logo.jpeg') }}" style="width:190px;"></td>
    <td width="45%" valign="top" style="padding-top:18px; font-size:10px; line-height:1.7;">
        <strong>Phone:</strong> 0737 611 658<br>
        <strong>E-mail:</strong> cayaneventsanddecor@gmail.com<br>
        <strong>Address:</strong> Mokoyeti West Road, Karen
    </td>
</tr></table>

<div style="font-size:19px; font-weight:bold; font-style:italic; color:#c0392b; margin-top:8px;">Cayan Events Ke.</div>

<div style="text-align:center; font-size:30px; font-weight:bold; letter-spacing:1px; margin:12px 0 16px 0;">INVOICE</div>

<table class="meta">
    <tr><td><strong>Invoice No :</strong> {{ $invoice->invoice_number }}</td></tr>
    <tr><td><strong>Quote Ref:</strong> {{ $invoice->quote_number }}</td></tr>
    <tr><td><strong>Bill to:</strong> {{ $invoice->client_name }}</td></tr>
    <tr><td><strong>Venue:</strong> {{ $q['venue'] ?? '' }}</td></tr>
    <tr><td><strong>No of Guests:</strong> {{ $q['no_of_guests'] ?? '' }}</td></tr>
    <tr><td><strong>Date:</strong> {{ $invDate }}</td></tr>
    <tr><td><strong>Due Date:</strong> {{ $invoice->due_date ? $invoice->due_date->format('d/m/Y') : '' }}</td></tr>
    <tr><td><strong>Contact Person:</strong> {{ $q['contact_person'] ?? '' }}</td></tr>
    <tr><td><strong>Status:</strong> {{ strtoupper($invoice->status) }}@if($isPaid && $invoice->paid_at) | Paid on {{ $invoice->paid_at->timezone('Africa/Nairobi')->format('d/m/Y') }}@endif</td></tr>
</table>

<table class="items">
    <thead><tr>
        <th width="8%" class="center">Qty</th>
        <th>Description</th>
        <th width="16%" class="right">Unit Price</th>
        <th width="16%" class="right">Price</th>
    </tr></thead>
    <tbody>
    @forelse($invoice->items as $item)
        @if(in_array($item->type, ['section', 'subsection']))
            <tr class="section"><td colspan="4">{{ $item->section ?? $item->subsection ?? $item->name }}</td></tr>
        @else
            <tr>
                <td class="center">{{ $item->qty }}</td>
                <td>{{ $item->name }}</td>
                <td class="right">{{ number_format($item->unit_price, 2) }}</td>
                <td class="right">{{ number_format($item->price, 2) }}</td>
            </tr>
        @endif
    @empty
        <tr><td colspan="4">No items on this invoice.</td></tr>
    @endforelse
    </tbody>
</table>

<table width="100%" style="margin-top:14px;"><tr>
    <td width="52%"></td>
    <td width="48%">
        <table class="sum">
            <tr class="strong"><td>TOTAL</td><td class="right">{{ number_format($invoice->subtotal, 2) }}</td></tr>
            <tr><td>VAT {{ rtrim(rtrim(number_format($invoice->vat_rate, 2), '0'), '.') }}%</td><td class="right">{{ number_format($invoice->vat_amount, 2) }}</td></tr>
            <tr class="gold"><td>TOTAL VAT INC.</td><td class="right">{{ number_format($invoice->total, 2) }}</td></tr>
            @if($isPaid || $invoice->payments->isNotEmpty())
            <tr><td>PAID</td><td class="right">{{ number_format($paidAmt, 2) }}</td></tr>
            <tr class="strong"><td>BALANCE DUE</td><td class="right">{{ number_format($balance, 2) }}</td></tr>
            @endif
        </table>
    </td>
</tr></table>

@if($invoice->payments->isNotEmpty())
<table class="items" style="margin-top:16px;">
    <thead><tr>
        <th>Payment date</th><th>Method</th><th>Reference</th><th class="right">Amount</th>
    </tr></thead>
    <tbody>
    @foreach($invoice->payments as $payment)
        <tr>
            <td>{{ $payment->paid_on->format('d/m/Y') }}</td>
            <td>{{ strtoupper($payment->method) }}</td>
            <td>{{ $payment->reference }}</td>
            <td class="right">{{ number_format($payment->amount, 2) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
@endif

<div style="margin-top:18px;"><div class="pill">Terms and Conditions</div></div>
<table class="terms" width="100%" style="margin-top:8px;">
    @foreach($terms as $t)
    <tr><td width="3%" class="box">&#9744;</td><td>{{ $t }}</td></tr>
    @endforeach
</table>

<div style="margin-top:26px; font-size:12px;">Regards,<br>{{ $q['contact_person'] ?? '' }}</div>

<table width="100%" style="margin-top:18px; font-size:11px;"><tr>
    <td width="50%" valign="bottom">Signature:<div style="border-bottom:1px solid #444; width:230px; height:34px;"></div></td>
    <td valign="bottom">Date:<div style="border-bottom:1px solid #444; width:185px; padding-top:3px;">{{ $invDate }}</div></td>
</tr></table>
</body>
</html>
