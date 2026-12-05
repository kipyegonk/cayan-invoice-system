@extends('layouts.app')
@section('title', 'Check your email')
@section('content')
<div class="card" style="max-width:420px;margin:40px auto;">
    <h2>Check your email</h2>
    <p class="muted">We sent a 6-digit code to <strong>{{ $hint }}</strong>. It expires in 10 minutes.</p>
    @if(session('error'))<p style="color:#b42318;">{{ session('error') }}</p>@endif
    @if(session('success'))<p style="color:#027a48;">{{ session('success') }}</p>@endif
    @if($errors->any())<p style="color:#b42318;">{{ $errors->first() }}</p>@endif
    <form method="POST" action="/login/code">
        @csrf
        <input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="000000" required autofocus
               style="width:100%;font-size:24px;letter-spacing:8px;text-align:center;margin-bottom:14px;">
        <button type="submit" class="btn" style="width:100%;">Verify</button>
    </form>
    <form method="POST" action="/login/code/resend" style="margin-top:10px;">
        @csrf
        <button type="submit" class="btn secondary" style="width:100%;">Resend code</button>
    </form>
    <p style="margin-top:12px;text-align:center;"><a class="row-link" href="/login">Cancel</a></p>
</div>
@endsection
