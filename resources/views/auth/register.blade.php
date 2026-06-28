@extends('layouts.app')

@section('title', 'Register - Daily Expense Tracker')

@section('content')
<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-header">
            <div class="auth-logo">
                <i class="fa-solid fa-wallet"></i>
            </div>
            <h1>Create Account</h1>
            <p>Start tracking your expenses in seconds</p>
        </div>

        <form action="{{ route('register') }}" method="POST" class="auth-form">
            @csrf

            <div class="form-group">
                <label for="name"><i class="fa-solid fa-user"></i> Full Name</label>
                <input type="text" name="name" id="name" value="{{ old('name') }}" required autofocus placeholder="John Doe" class="@error('name') is-invalid @enderror">
                @error('name')
                    <span class="error-msg"><i class="fa-solid fa-circle-info"></i> {{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label for="email"><i class="fa-solid fa-envelope"></i> Email Address</label>
                <input type="email" name="email" id="email" value="{{ old('email') }}" required placeholder="you@example.com" class="@error('email') is-invalid @enderror">
                @error('email')
                    <span class="error-msg"><i class="fa-solid fa-circle-info"></i> {{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label for="password"><i class="fa-solid fa-lock"></i> Password</label>
                <input type="password" name="password" id="password" required placeholder="Min. 6 characters" class="@error('password') is-invalid @enderror">
                @error('password')
                    <span class="error-msg"><i class="fa-solid fa-circle-info"></i> {{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label for="password_confirmation"><i class="fa-solid fa-lock-open"></i> Confirm Password</label>
                <input type="password" name="password_confirmation" id="password_confirmation" required placeholder="Repeat password">
            </div>

            <button type="submit" class="btn btn-primary btn-block">
                <span>Create Account</span> <i class="fa-solid fa-user-plus"></i>
            </button>
        </form>

        <div class="auth-footer">
            <p>Already have an account? <a href="{{ route('login') }}">Sign In</a></p>
        </div>
    </div>
</div>
@endsection
