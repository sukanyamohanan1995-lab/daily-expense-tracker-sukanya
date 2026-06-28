<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>@yield('title', 'Daily Expense Tracker')</title>
    
    <!-- Premium Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- FontAwesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    @if(session('success'))
        <div class="alert alert-success" id="alert-success">
            <div class="alert-content">
                <i class="fa-solid fa-circle-check"></i>
                <span>{{ session('success') }}</span>
            </div>
            <button class="alert-close" onclick="document.getElementById('alert-success').remove()">&times;</button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-error" id="alert-error">
            <div class="alert-content">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span>{{ session('error') }}</span>
            </div>
            <button class="alert-close" onclick="document.getElementById('alert-error').remove()">&times;</button>
        </div>
    @endif

    <div class="app-container">
        @yield('content')
        <footer class="app-footer">
            <p>Developed and maintained by <strong>Sukanya VM</strong></p>
        </footer>
    </div>

    @yield('scripts')
</body>
</html>
