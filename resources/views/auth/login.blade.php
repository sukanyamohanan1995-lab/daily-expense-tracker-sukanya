@extends('layouts.app')

@section('title', 'Login - Daily Expense Tracker')

@section('content')
<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-header">
            <div class="auth-logo">
                <i class="fa-solid fa-wallet"></i>
            </div>
            <h1>Welcome Back</h1>
            <p>Sign in to track your daily expenses</p>
        </div>

        <form action="{{ route('login') }}" method="POST" class="auth-form">
            @csrf

            <div class="form-group">
                <label for="email"><i class="fa-solid fa-envelope"></i> Email Address</label>
                <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus placeholder="you@example.com" class="@error('email') is-invalid @enderror">
                @error('email')
                    <span class="error-msg"><i class="fa-solid fa-circle-info"></i> {{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label for="password"><i class="fa-solid fa-lock"></i> Password</label>
                <input type="password" name="password" id="password" required placeholder="••••••••" class="@error('password') is-invalid @enderror">
                @error('password')
                    <span class="error-msg"><i class="fa-solid fa-circle-info"></i> {{ $message }}</span>
                @enderror
            </div>

            <div class="form-options">
                <label class="checkbox-container">
                    <input type="checkbox" name="remember" id="remember">
                    <span class="checkmark"></span>
                    Remember me
                </label>
            </div>

            <button type="submit" class="btn btn-primary btn-block">
                <span>Sign In</span> <i class="fa-solid fa-arrow-right-to-bracket"></i>
            </button>
        </form>

        <div class="auth-footer">
            <p>Don't have an account? <a href="{{ route('register') }}">Create an account</a></p>
        </div>
    </div>
</div>
@endsection
