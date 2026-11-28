@props(['title' => null, 'description' => null])
@php
    $bisnis = app(\App\Services\BusinessInfoService::class);
    $namaUsaha = $bisnis->namaUsaha();
    $logoUrl = $bisnis->logoUrl();
    $kontakWa = $bisnis->kontakWaTampil();
    $waClean = preg_replace('/\D/', '', (string) $kontakWa);
    $waClean = str_starts_with($waClean, '0') ? '62'.substr($waClean, 1) : $waClean;
    $waMitra = $waClean ? 'https://wa.me/'.$waClean.'?text='.rawurlencode('Halo '.$namaUsaha.', saya ingin bertanya tentang kemitraan teknisi.') : null;
    $landingMitra = route('mitra.landing');
@endphp
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0284c7">
    <title>{{ $title ?? 'Mitra Teknisi' }} — {{ $namaUsaha }}</title>
    <meta name="description" content="{{ $description ?? 'Gabung jadi mitra teknisi AC '.$namaUsaha.'. Terima order cuci & service AC, penghasilan bagi hasil yang transparan.' }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700,800" rel="stylesheet" />
    @vite(['resources/css/app.css'])
    @livewireStyles
</head>
<body class="bg-white text-gray-900 antialiased selection:bg-sky-200 selection:text-sky-900">

    <header class="sticky top-0 z-40 border-b border-gray-100 bg-white/85 backdrop-blur-md">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-3 px-4">
            <a href="{{ $landingMitra }}" class="flex min-w-0 items-center gap-2">
                @if ($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ $namaUsaha }}" class="h-9 w-auto">
                @endif
                <span class="truncate text-lg font-extrabold tracking-tight text-gray-900">{{ $namaUsaha }}</span>
                <span class="hidden rounded-full bg-sky-50 px-2 py-0.5 text-[11px] font-bold uppercase tracking-wide text-sky-700 ring-1 ring-sky-100 sm:inline">Mitra</span>
            </a>

            <nav class="hidden items-center gap-1 text-sm font-semibold text-gray-600 md:flex">
                <a href="{{ $landingMitra }}#benefit" class="rounded-full px-3 py-2 transition hover:text-sky-700">Benefit</a>
                <a href="{{ $landingMitra }}#syarat" class="rounded-full px-3 py-2 transition hover:text-sky-700">Syarat</a>
                <a href="{{ $landingMitra }}#cara-gabung" class="rounded-full px-3 py-2 transition hover:text-sky-700">Cara Gabung</a>
                <a href="{{ $landingMitra }}#faq" class="rounded-full px-3 py-2 transition hover:text-sky-700">FAQ</a>
            </nav>

            @unless (request()->routeIs('mitra.daftar'))
                <a href="{{ route('mitra.daftar') }}"
                    class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-sky-600 px-4 py-2 text-sm font-bold text-white shadow-sm shadow-sky-600/30 transition hover:-translate-y-0.5 hover:bg-sky-700">
                    <x-heroicon-o-user-plus class="h-4 w-4" /> Daftar
                </a>
            @else
                <a href="{{ $landingMitra }}" class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-3 py-2 text-sm font-semibold text-gray-600 transition hover:text-sky-700">
                    <x-heroicon-o-arrow-left class="h-4 w-4" /> Info Mitra
                </a>
            @endunless
        </div>
    </header>

    <main>
        {{ $slot }}
    </main>

    <footer class="border-t border-gray-100 bg-gray-950 text-gray-400">
        <div class="mx-auto flex max-w-6xl flex-col gap-4 px-4 py-10 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-base font-extrabold text-white">{{ $namaUsaha }} · Program Mitra Teknisi</p>
                <p class="mt-1 text-sm">Order, persetujuan biaya, pembayaran, dan laporan dikelola melalui {{ $namaUsaha }}.</p>
            </div>
            <div class="flex flex-wrap gap-3 text-sm">
                <a href="{{ route('landing') }}" class="transition hover:text-white">Website utama</a>
                @if ($waMitra)
                    <a href="{{ $waMitra }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 transition hover:text-white">
                        <x-heroicon-o-chat-bubble-left-right class="h-4 w-4" /> Tanya via WhatsApp
                    </a>
                @endif
            </div>
        </div>
        <div class="border-t border-white/10 py-4 text-center text-xs">© {{ date('Y') }} {{ $namaUsaha }}</div>
    </footer>

    @livewireScripts
</body>
</html>
