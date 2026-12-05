@extends('layouts.app')
@section('title', 'Set a new password')
@section('content')
<div class="card" style="max-width:420px;margin:40px auto;">
    <h2>Set a new password</h2>
    <p class="muted">For your security you must replace your temporary password before continuing.</p>
    @if(session('error'))<p style="color:#b42318;">{{ session('error') }}</p>@endif
    @if($errors->any())<p style="color:#b42318;">{{ $errors->first() }}</p>@endif
    <form method="POST" action="/change-password">
        @csrf
        <label>Temporary password<br><input type="password" name="current_password" required autofocus style="width:100%;margin:4px 0 12px;"></label>
        <label>New password (at least 10 characters)<br><input type="password" name="new_password" required style="width:100%;margin:4px 0 12px;"></label>
        <label>Confirm new password<br><input type="password" name="new_password_confirmation" required style="width:100%;margin:4px 0 16px;"></label>
        <button type="submit" class="btn" style="width:100%;">Save new password</button>
    </form>
</div>
@endsection
