@php
    $brand = $page['props']['brand'] ?? null;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    @if ($brand) style="--brand-primary: {{ $brand['primaryColor'] }}; --brand-primary-foreground: {{ $brand['primaryForeground'] }};" @endif>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        @if ($brand['logoUrl'] ?? null)
            <link rel="icon" href="{{ $brand['logoUrl'] }}">
        @else
            <link rel="icon" href="/favicon.ico" sizes="any">
            <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        @endif
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        @fonts

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        <x-inertia::head>
            <title>{{ $brand['name'] ?? config('app.name', 'Laravel') }}</title>
        </x-inertia::head>
    </head>
    <body class="bg-slate-50 font-sans text-slate-900 antialiased">
        <x-inertia::app />
    </body>
</html>
