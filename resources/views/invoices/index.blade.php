@extends('layouts.app')
@section('title', 'Invoices')
@section('content')
<div style="display:flex;gap:12px;margin-bottom:20px;flex-wrap:wrap;">
    <div class="card" style="flex:1;min-width:190px;margin:0;">
        <div class="muted">Outstanding ({{ $summary['unpaid_count'] }})</div>
        <div style="font-size:22px;font-weight:700;color:#b42318;">{{ number_format($summary['outstanding'], 2) }}</div>
    </div>
    <a href="/invoices?status=overdue" style="flex:1;min-width:190px;text-decoration:none;color:inherit;">
        <div class="card" style="margin:0;{{ $summary['overdue_count'] > 0 ? 'border-left:4px solid #7f1d1d;' : '' }}">
            <div class="muted">Overdue ({{ $summary['overdue_count'] }})</div>
            <div style="font-size:22px;font-weight:700;color:#7f1d1d;">{{ number_format($summary['overdue_amount'], 2) }}</div>
        </div>
    </a>
    <div class="card" style="flex:1;min-width:190px;margin:0;">
        <div class="muted">Paid ({{ $summary['paid_count'] }})</div>
        <div style="font-size:22px;font-weight:700;color:#027a48;">{{ number_format($summary['paid'], 2) }}</div>
    </div>
</div>

<form method="GET" action="/invoices" class="card row">
    <input type="text" name="q" value="{{ $search }}" placeholder="Search client, invoice no. or quote ref" style="flex:1;min-width:200px;">
    <select name="status">
        <option value="">All statuses</option>
        <option value="unpaid" @selected($status === 'unpaid')>Unpaid</option>
        <option value="partial" @selected($status === 'partial')>Partial</option>
        <option value="overdue" @selected($status === 'overdue')>Overdue</option>
        <option value="paid" @selected($status === 'paid')>Paid</option>
    </select>
    <button type="submit" class="btn">Search</button>
    @if($search !== '' || $status !== '')
        <a class="btn secondary" href="/invoices">Clear</a>
    @endif
</form>

<div class="card">
    <h2>Invoices</h2>
    @if($invoices->count() === 0)
        <p class="empty">No invoices found.</p>
    @else
    <table>
        <thead>
            <tr><th>Number</th><th>Client</th><th class="right">Total</th><th>Due</th><th>Status</th><th>Date</th></tr>
        </thead>
        <tbody>
        @foreach($invoices as $invoice)
            <tr>
                <td><a class="row-link" href="/invoices/{{ $invoice->id }}">{{ $invoice->invoice_number }}</a></td>
                <td>{{ $invoice->client_name }}</td>
                <td class="right">{{ number_format($invoice->total, 2) }}</td>
                <td @if($invoice->is_overdue) style="color:#7f1d1d;font-weight:700;" @endif>{{ $invoice->due_date ? $invoice->due_date->format('d M Y') : '-' }}</td>
                <td>
                    <span class="status {{ $invoice->status }}">{{ strtoupper($invoice->status) }}</span>
                    @if($invoice->is_overdue)<span class="status overdue">OVERDUE</span>@endif
                </td>
                <td>{{ $invoice->created_at->timezone('Africa/Nairobi')->format('d M Y') }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @endif
</div>

@if($voided->count() > 0)
<div class="card">
    <h3 class="muted">Voided (quote no longer valid)</h3>
    <table>
        <thead><tr><th>Number</th><th>Client</th><th class="right">Total</th><th>Status</th><th>Date</th></tr></thead>
        <tbody>
        @foreach($voided as $invoice)
            <tr>
                <td><a class="row-link" href="/invoices/{{ $invoice->id }}">{{ $invoice->invoice_number }}</a></td>
                <td>{{ $invoice->client_name }}</td>
                <td class="right">{{ number_format($invoice->total, 2) }}</td>
                <td><span class="status void">VOID</span></td>
                <td>{{ $invoice->created_at->timezone('Africa/Nairobi')->format('d M Y') }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endif
@endsection
