@extends('layouts.app')
@section('content')
@if(session('success'))
<div class="card" style="color:#027a48;border-left:4px solid #027a48;">{{ session('success') }}</div>
@endif
@if(session('error'))
<div class="card" style="color:#b42318;border-left:4px solid #b42318;">{{ session('error') }}</div>
@endif
@php
    $q = $invoice->quote_snapshot ?? [];
@endphp
<div class="card" style="max-width:750px;margin:24px auto;">

    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:20px;">
        <div>
            <img src="{{ asset('images/cayan-logo.jpeg') }}" style="height:100px;">
            <div style="color:#b8860b;font-weight:700;font-style:italic;font-size:20px;">Cayan Events Ke.</div>
        </div>
        <div style="text-align:right;font-size:13px;">
            <div><strong>Phone:</strong> 0737 61** ***</div>
            <div><strong>E-mail:</strong> cayaneventsanddecor@gmail.com</div>
            <div><strong>Address:</strong> Mokoyeti West Road, Karen</div>
        </div>
    </div>

    <h1 style="text-align:center;font-size:26px;letter-spacing:1px;margin:20px 0;">INVOICE</h1>

    <table style="margin-bottom:20px;">
        <tr><td style="border:none;padding:2px 0;"><strong>Invoice No:</strong> {{ $invoice->invoice_number }}</td></tr>
        <tr><td style="border:none;padding:2px 0;"><strong>Quote Ref:</strong> {{ $invoice->quote_number }}</td></tr>
        <tr><td style="border:none;padding:2px 0;"><strong>Bill to:</strong> {{ $invoice->client_name }}</td></tr>
        @if(!empty($q['venue']))
        <tr><td style="border:none;padding:2px 0;"><strong>Venue:</strong> {{ $q['venue'] }}</td></tr>
        @endif
        @if(!empty($q['no_of_guests']))
        <tr><td style="border:none;padding:2px 0;"><strong>No of Guests:</strong> {{ $q['no_of_guests'] }}</td></tr>
        @endif
        <tr><td style="border:none;padding:2px 0;"><strong>Date:</strong> {{ $invoice->created_at->format('d/m/Y') }}</td></tr>
        @if(!empty($q['contact_person']))
        <tr><td style="border:none;padding:2px 0;"><strong>Contact Person:</strong> {{ $q['contact_person'] }}</td></tr>
        @endif
        <tr><td style="border:none;padding:2px 0;"><strong>Status:</strong> <span class="status {{ $invoice->status }}">{{ strtoupper($invoice->status) }}</span>@if($invoice->status === 'paid' && $invoice->paid_at) <span class="muted">· Paid on {{ $invoice->paid_at->format('d M Y') }}</span>@endif</td></tr>
    </table>

    <table class="items">
        <thead>
            <tr><th>Qty</th><th>Description</th><th>Unit Price</th><th>Price</th></tr>
        </thead>
        <tbody>
            @forelse($invoice->items as $item)
                @if($item->type === 'section' || $item->type === 'subsection')
                <tr class="section-row"><td colspan="4">{{ $item->name }}</td></tr>
                @else
                <tr>
                    <td>{{ $item->qty }}</td>
                    <td>{{ $item->name }}</td>
                    <td>{{ number_format($item->unit_price, 2) }}</td>
                    <td>{{ number_format($item->price, 2) }}</td>
                </tr>
                @endif
            @empty
                <tr><td colspan="4" class="muted">No items on this invoice.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table class="totals">
        <tr><td>TOTAL</td><td>{{ number_format($invoice->subtotal, 2) }}</td></tr>
        <tr><td>VAT {{ $invoice->vat_rate }}%</td><td>{{ number_format($invoice->vat_amount, 2) }}</td></tr>
        <tr class="grand"><td>TOTAL VAT INC.</td><td>{{ number_format($invoice->total, 2) }}</td></tr>
    </table>

    <div style="margin-top:40px;font-size:13px;">
        <strong>Terms and Conditions</strong>
        <ul style="padding-left:18px;color:#333;">
            <li>Full payment before delivery.</li>
            <li>The client agrees to forfeit the full deposit paid upon booking against cancellation of an order.</li>
            <li>The company has no obligation to deliver until full payment has been made.</li>
        </ul>
    </div>
    <div style="margin-top:40px;">
        <div>Regards,</div>
        <div>{{ $q['contact_person'] ?? '' }}</div>
    </div>

    <table style="width:100%;margin-top:30px;border:none;">
        <tr>
            <td style="border:none;width:50%;">
                Signature:<br><br>
                <div style="border-bottom:1px solid #333;width:200px;">&nbsp;</div>
            </td>
            <td style="border:none;">
                Date:<br>
                <div style="border-bottom:1px solid #333;width:200px;">{{ \Carbon\Carbon::parse($q['quote_date'] ?? $invoice->created_at)->format('d/m/Y') }}</div>
            </td>
        </tr>
    </table>
        @php
        $isPaid  = $invoice->status === 'paid';
        $paidAmt = ($isPaid && $invoice->payments->isEmpty()) ? $invoice->total : $invoice->amount_paid;
        $balance = $isPaid ? 0 : $invoice->balance;
    @endphp
    <div style="margin-top:30px;">
        <h3 style="margin-bottom:8px;">Payments</h3>
        @if($invoice->payments->isEmpty())
            <p class="muted">{{ $isPaid ? 'Marked as paid before payment records were added.' : 'No payments recorded yet.' }}</p>
        @else
        <table class="items">
            <thead><tr><th>Date</th><th>Method</th><th>Reference</th><th>Amount</th></tr></thead>
            <tbody>
            @foreach($invoice->payments as $payment)
                <tr>
                    <td>{{ $payment->paid_on->format('d/m/Y') }}</td>
                    <td>{{ strtoupper($payment->method) }}</td>
                    <td>{{ $payment->reference }}</td>
                    <td>{{ number_format($payment->amount, 2) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        @endif
        <table class="totals">
            <tr><td>Paid</td><td>{{ number_format($paidAmt, 2) }}</td></tr>
            <tr class="grand"><td>Balance</td><td>{{ number_format($balance, 2) }}</td></tr>
        </table>

        @if(in_array($invoice->status, ['unpaid', 'partial']))
        @if($errors->any())
            <p style="color:#b42318;">{{ $errors->first() }}</p>
        @endif
        <form method="POST" action="/invoices/{{ $invoice->id }}/payments"
              onsubmit="return confirm('Record this payment? Payments cannot be edited or deleted here, and the final payment locks the quote in cayan-l.');"
              style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;margin-top:16px;">
            @csrf
            <label>Amount<br><input type="number" name="amount" step="0.01" min="0.01" required
                value="{{ old('amount', number_format($balance, 2, '.', '')) }}"
                style="padding:8px;border:1px solid #ccc;border-radius:6px;width:130px;"></label>
            <label>Date<br><input type="date" name="paid_on" required
                value="{{ old('paid_on', now('Africa/Nairobi')->format('Y-m-d')) }}"
                style="padding:8px;border:1px solid #ccc;border-radius:6px;"></label>
            <label>Method<br><select name="method" style="padding:8px;border:1px solid #ccc;border-radius:6px;">
                <option value="mpesa">M-Pesa</option>
                <option value="bank">Bank transfer</option>
                <option value="cash">Cash</option>
                <option value="cheque">Cheque</option>
                <option value="other">Other</option>
            </select></label>
            <label>Reference<br><input type="text" name="reference" maxlength="100" placeholder="e.g. M-Pesa code"
                value="{{ old('reference') }}"
                style="padding:8px;border:1px solid #ccc;border-radius:6px;"></label>
            <button type="submit" class="btn" style="background:#027a48;border:none;cursor:pointer;">Record payment</button>
        </form>
        @endif
    </div>

        @if($invoice->status !== 'void')
    <div style="margin-top:30px;">
        <h3 style="margin-bottom:8px;">Email invoice</h3>
        <form method="POST" action="/invoices/{{ $invoice->id }}/email"
              onsubmit="return confirm('Email this invoice with the PDF attached?');"
              style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">
            @csrf
            <label>To<br><input type="email" name="to" value="{{ old('to') }}" placeholder="blank = client's saved email"
                style="padding:8px;border:1px solid #ccc;border-radius:6px;width:260px;"></label>
            <label>Message (optional)<br><input type="text" name="message" maxlength="1000" value="{{ old('message') }}"
                style="padding:8px;border:1px solid #ccc;border-radius:6px;width:260px;"></label>
            <button type="submit" class="btn" style="border:none;cursor:pointer;">Send</button>
        </form>
        @error('to')<p style="color:#b42318;">{{ $message }}</p>@enderror
    </div>
    @endif

        <div style="margin-top:30px;">
        <h3 style="margin-bottom:8px;">History</h3>
        @if($invoice->events->isEmpty())
            <p class="muted">No history recorded yet.</p>
        @else
        <table class="items">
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

    <div class="actions">
        <a class="btn" href="/invoices/{{ $invoice->id }}/pdf">Download PDF</a>
        @if($invoice->status === 'unpaid')
        
        @endif
        <a class="btn secondary" href="/invoices">Back to list</a>
    </div>
    
</div>
