@extends('layouts.app')
@section('title', 'Sign in')
@section('content')
<div class="card" style="max-width:420px;margin:40px auto;">
    <h2>Sign in</h2>
    @if(session('error'))<p style="color:#b42318;">{{ session('error') }}</p>@endif
    @if(session('success'))<p style="color:#027a48;">{{ session('success') }}</p>@endif
    @if($errors->any())<p style="color:#b42318;">{{ $errors->first() }}</p>@endif
    <form method="POST" action="/login">
        @csrf
        <label>Email<br><input type="email" name="email" value="{{ old('email') }}" required autofocus style="width:100%;margin:4px 0 12px;"></label>
        <label>Password<br><input type="password" name="password" required style="width:100%;margin:4px 0 16px;"></label>
        <button type="submit" class="btn" style="width:100%;">Sign in</button>
    </form>
    <p class="muted" style="margin-top:14px;">Use the same login as the quotation system.</p>
</div>
@endsection
