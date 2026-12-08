<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/dsrp-icon-192.png') }}">
    <title>@yield('title', 'DSRP ZISWAF')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" referrerpolicy="no-referrer">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --dsrp-primary: #4caf50;
            --dsrp-primary-dark: #1a5d1a;
            --dsrp-forest: #1a5d1a;
            --dsrp-text: #1a5d1a;
            --dsrp-accent: #ff8a00;
            --dsrp-bg-light: #f1f8e9;
            --dsrp-page-bg: #f8faf8;
            --dsrp-grad: linear-gradient(135deg, #1a5d1a, #4caf50);
            --dsrp-grad-orange: linear-gradient(135deg, #ff8a00, #e67800);
        }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background-color: @yield('body_bg', '#f8faf8');
        }
        .dsrp-grad { background: var(--dsrp-grad); }
        .dsrp-grad-orange { background: var(--dsrp-grad-orange); }
        details.dsrp-acc > summary { list-style: none; }
        details.dsrp-acc > summary::-webkit-details-marker { display: none; }
        details.dsrp-acc[open] > summary { background: #1a5d1a; color: #fff; }
        details.dsrp-acc[open] > summary * { color: #fff !important; }
    </style>
    @stack('head')
</head>
<body class="text-slate-800 antialiased min-h-screen flex flex-col">
    @yield('body')
    @stack('scripts')
</body>
</html>
