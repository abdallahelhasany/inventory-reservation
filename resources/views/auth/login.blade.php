@extends('layouts.app')
@section('title', 'Sign in')
@section('content')
<div class="login">
    <div class="card">
        <h1>Sign in</h1>
        <p class="meta">Demo accounts: admin, alice, bob or carol at @inventory.test, password "password".</p>
        <form method="post" action="{{ route('login') }}">
            @csrf
            <div class="field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus>
                @error('email')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" required>
            </div>
            <button class="btn" type="submit">Sign in</button>
        </form>
    </div>
</div>
@endsection
