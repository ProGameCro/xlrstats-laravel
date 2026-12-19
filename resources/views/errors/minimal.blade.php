<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#07090d">
    <title>@yield('code') · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="grid min-h-dvh place-items-center p-6">
    <div class="text-center">
        <div class="font-display text-7xl font-bold text-lime">@yield('code')</div>
        <p class="mt-3 text-muted">@yield('message')</p>
        <a href="{{ url('/') }}" class="btn btn-lime mt-6">{{ __('Back to the stats') }}</a>
    </div>
</body>
</html>
