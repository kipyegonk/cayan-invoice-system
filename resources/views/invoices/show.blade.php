@extends('layouts.app')
@section('title', 'Invoice ' . $invoice->invoice_number)
@section('content')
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

@if(session('success'))<div class="card flash ok noprint">{{ session('success') }}</div>@endif
@if(session('error'))<div class="card flash bad noprint">{{ session('error') }}</div>@endif
@if($errors->any())<div class="card flash bad noprint">{{ $errors->first() }}</div>@endif
@if($invoice->status === 'void')
<div class="card flash bad noprint">This invoice is void: its quote is no longer invoiceable in cayan-l.</div>
@endif

<div class="actions noprint" style="margin-bottom:16px;">
    <a class="btn" href="/invoices/{{ $invoice->id }}/pdf">Download PDF</a>
    <a class="btn secondary" href="/invoices">Back to list</a>
</div>

<div class="card">
    <div class="paper-top">
        <img src="/images/cayan-logo.jpeg" alt="Cayan Events" style="height:110px;">
        <div class="contact">
            <div><strong>Phone:</strong> 0737 611 658</div>
            <div><strong>E-mail:</strong> cayaneventsanddecor@gmail.com</div>
            <div><strong>Address:</strong> Mokoyeti West Road, Karen</div>
        </div>
    </div>
    <div class="company">Cayan Events Ke.</div>
    <h1 class="doc-title">INVOICE</h1>

    <table class="meta">
        <tr><td><strong>Invoice No :</strong> {{ $invoice->invoice_number }}</td></tr>
        <tr><td><strong>Quote Ref:</strong> {{ $invoice->quote_number }}</td></tr>
        <tr><td><strong>Bill to:</strong> {{ $invoice->client_name }}</td></tr>
        <tr><td><strong>Venue:</strong> {{ $q['venue'] ?? '' }}</td></tr>
        <tr><td><strong>No of Guests:</strong> {{ $q['no_of_guests'] ?? '' }}</td></tr>
        <tr><td><strong>Date:</strong> {{ $invDate }}</td></tr>
        <tr><td><strong>Due Date:</strong> {{ $invoice->due_date ? $invoice->due_date->format('d/m/Y') : '-' }}@if($invoice->is_overdue) <span class="status overdue">OVERDUE</span>@endif</td></tr>
        <tr><td><strong>Contact Person:</strong> {{ $q['contact_person'] ?? '' }}</td></tr>
        <tr><td><strong>Status:</strong> <span class="status {{ $invoice->status }}">{{ strtoupper($invoice->status) }}</span>@if($isPaid && $invoice->paid_at) <span class="muted">Paid on {{ $invoice->paid_at->timezone('Africa/Nairobi')->format('d/m/Y') }}</span>@endif</td></tr>
    </table>

    <table class="items">
        <thead><tr>
            <th width="8%" class="center">Qty</th><th>Description</th>
            <th width="16%" class="right">Unit Price</th><th width="16%" class="right">Price</th>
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
            <tr><td colspan="4" class="muted">No items on this invoice.</td></tr>
        @endforelse
        </tbody>
    </table>

    <table class="sum">
        <tr class="strong"><td>TOTAL</td><td class="right">{{ number_format($invoice->subtotal, 2) }}</td></tr>
        <tr><td>VAT {{ rtrim(rtrim(number_format($invoice->vat_rate, 2), '0'), '.') }}%</td><td class="right">{{ number_format($invoice->vat_amount, 2) }}</td></tr>
        <tr class="gold"><td>TOTAL VAT INC.</td><td class="right">{{ number_format($invoice->total, 2) }}</td></tr>
        @if($isPaid || $invoice->payments->isNotEmpty())
        <tr><td>PAID</td><td class="right">{{ number_format($paidAmt, 2) }}</td></tr>
        <tr class="strong"><td>BALANCE DUE</td><td class="right">{{ number_format($balance, 2) }}</td></tr>
        @endif
    </table>

    @if($invoice->payments->isNotEmpty())
    <table class="items" style="margin-top:18px;">
        <thead><tr><th>Payment date</th><th>Method</th><th>Reference</th><th class="right">Amount</th></tr></thead>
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

    <div class="pill">Terms and Conditions</div>
    <table class="terms">
        @foreach($terms as $t)
        <tr><td class="box">&#9744;</td><td>{{ $t }}</td></tr>
        @endforeach
    </table>

    <div style="margin-top:24px;">Regards,<br>{{ $q['contact_person'] ?? '' }}</div>
    <div class="sign">
        <div>Signature:<div class="line"></div></div>
        <div>Date:<div class="line">{{ $invDate }}</div></div>
    </div>
</div>

@if(in_array($invoice->status, ['unpaid', 'partial']))
<div class="card noprint">
    <h3>Record payment</h3>
    <form method="POST" action="/invoices/{{ $invoice->id }}/payments" class="row"
          onsubmit="return confirm('Record this payment? Payments cannot be edited or deleted here, and the final payment locks the quote in cayan-l.');">
        @csrf
        <label>Amount<br><input type="number" name="amount" step="0.01" min="0.01" required
            value="{{ old('amount', number_format($balance, 2, '.', '')) }}" style="width:140px;"></label>
        <label>Date<br><input type="date" name="paid_on" required
            value="{{ old('paid_on', now('Africa/Nairobi')->format('Y-m-d')) }}"></label>
        <label>Method<br><select name="method">
            <option value="mpesa">M-Pesa</option><option value="bank">Bank transfer</option>
            <option value="cash">Cash</option><option value="cheque">Cheque</option><option value="other">Other</option>
        </select></label>
        <label>Reference<br><input type="text" name="reference" maxlength="100" placeholder="e.g. M-Pesa code" value="{{ old('reference') }}"></label>
        <button type="submit" class="btn">Record payment</button>
    </form>
</div>
@endif

@if(in_array($invoice->status, ['unpaid', 'partial']))
<div class="card noprint">
    <h3>Due date</h3>
    <form method="POST" action="/invoices/{{ $invoice->id }}/due-date" class="row">
        @csrf
        <label>Due date<br><input type="date" name="due_date" required value="{{ old('due_date', optional($invoice->due_date)->format('Y-m-d')) }}"></label>
        <button type="submit" class="btn">Save</button>
    </form>
</div>
@endif

@if($invoice->status !== 'void')
<div class="card noprint">
    <h3>Email invoice</h3>
    <form method="POST" action="/invoices/{{ $invoice->id }}/email" class="row"
          onsubmit="return confirm('Email this invoice with the PDF attached?');">
        @csrf
        <label>To<br><input type="email" name="to" value="{{ old('to') }}" placeholder="blank = client's saved email" style="width:260px;"></label>
        <label>Message (optional)<br><input type="text" name="message" maxlength="1000" value="{{ old('message') }}" style="width:260px;"></label>
        <button type="submit" class="btn">Send</button>
    </form>
</div>
@endif

<div class="card noprint">
    <h3>History</h3>
    @if($invoice->events->isEmpty())
        <p class="muted">No history recorded yet.</p>
    @else
    <table class="items" style="margin-top:0;">
        <thead><tr><th width="22%">When</th><th>What happened</th><th width="18%">By</th></tr></thead>
        <tbody>
        @foreach($invoice->events as $event)
            <tr>
                <td>{{ $event->created_at->timezone('Africa/Nairobi')->format('d/m/Y H:i') }}</td>
                <td>{{ $event->description }}</td>
                <td class="muted">{{ $event->actor === 'sync' ? 'Automatic sync' : ($event->actor === 'system' ? 'System' : $event->actor) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @endif
</div>
@endsection
