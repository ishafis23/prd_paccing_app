@php
    $bisnisResi = app(\App\Services\BusinessInfoService::class);
    $namaUsaha = $bisnisResi->namaUsaha();
    $logoUrl = $bisnisResi->logoUrl();
    $alamatUsaha = $bisnisResi->alamatTampil();
    $kontakWaResi = $bisnisResi->kontakWaTampil();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Resi #{{ $order->id }} — {{ $namaUsaha }}</title>
    @vite(['resources/css/app.css'])
    <style>
        @media print {
            body { background: #fff !important; }
            main { box-shadow: none !important; margin: 0 !important; max-width: 100% !important; min-height: auto !important; }
        }
        .no-print { display: none; }
    </style>
</head>
<body class="bg-gray-100 text-gray-900 antialiased">
@php
    $customer = $order->customer;
    $katalog = $order->serviceCatalog;
    $teknisi = $order->teknisi;
    $pembayaran = $order->latestPayment;
    $laporan = $order->workReports()->orderByDesc('waktu_selesai')->with('photos.orderItem')->first();
    $lunas = optional($pembayaran)->status === \App\Enums\PaymentStatus::Lunas;
    $channelAktif = app(\App\Services\PaymentChannelService::class)->daftarAktif();
    $metodeDipilih = $order->metode_dipilih?->value;
    $layananNama = $katalog?->jenis_layanan?->value
        ? \Illuminate\Support\Str::headline($katalog->jenis_layanan->value)
        : '—';
    $unitNama = $katalog?->jenis_unit?->value
        ? \Illuminate\Support\Str::headline($katalog->jenis_unit->value)
        : null;

    // Rincian semua baris layanan (termasuk yg ditambahkan teknisi saat order
    // berjalan) + foto dokumentasi per baris (lintas seluruh laporan).
    $itemsAktifResi = $order->orderItems->reject(fn ($i) => $i->dibatalkan())->values();
    $fotoPerItemResi = \App\Models\WorkReportPhoto::query()
        ->whereIn('order_item_id', $itemsAktifResi->pluck('id'))
        ->orderBy('urutan')
        ->get()
        ->groupBy('order_item_id');
@endphp

<main class="mx-auto max-w-md bg-white p-6 shadow-sm min-h-screen">
    {{-- Kop --}}
    <div class="flex items-center justify-between border-b border-gray-200 pb-4">
        <div>
            @if ($logoUrl)
                <img src="{{ $logoUrl }}" alt="{{ $namaUsaha }}" class="h-10 w-auto">
            @elseif (file_exists(public_path('assets/logo.png')))
                <img src="{{ asset('assets/logo.png') }}" alt="{{ $namaUsaha }}" class="h-10 w-auto">
            @else
                <span class="text-2xl font-extrabold tracking-tight text-sky-700">{{ $namaUsaha }}</span>
            @endif
            @if ($alamatUsaha)
                <p class="mt-1 text-xs text-gray-500">{{ $alamatUsaha }}</p>
            @else
                <p class="text-xs text-gray-500 mt-1">Perawatan AC Profesional</p>
            @endif
            @if ($kontakWaResi)
                <p class="text-[11px] text-gray-400">WA: {{ $kontakWaResi }}</p>
            @endif
        </div>
        <div class="text-right">
            <p class="text-lg font-bold">Resi Pengerjaan</p>
            <p class="text-xs text-gray-500">No. Order: #{{ $order->id }}</p>
        </div>
    </div>

    {{-- Info order --}}
    <dl class="mt-4 space-y-2 text-sm">
        <div class="flex justify-between gap-4">
            <dt class="text-gray-500 shrink-0">Customer</dt>
            <dd class="text-right font-semibold">{{ $customer?->nama ?? '—' }}</dd>
        </div>
        @if (filled($customer?->alamat))
            <div class="flex justify-between gap-4">
                <dt class="text-gray-500 shrink-0">Alamat</dt>
                <dd class="text-right">{{ $customer->alamat }}</dd>
            </div>
        @endif
        <div class="flex justify-between gap-4">
            <dt class="text-gray-500 shrink-0">Layanan</dt>
            <dd class="text-right">{{ $layananNama }}{{ $unitNama ? ' — ' . $unitNama : '' }} &times; {{ $order->jumlahUnit() }}</dd>
        </div>
        <div class="flex justify-between gap-4">
            <dt class="text-gray-500 shrink-0">Teknisi</dt>
            <dd class="text-right">{{ $teknisi?->name ?? '—' }}</dd>
        </div>
        <div class="flex justify-between gap-4">
            <dt class="text-gray-500 shrink-0">Selesai</dt>
            <dd class="text-right">{{ $laporan?->waktu_selesai?->format('d M Y H:i') ?? '—' }}</dd>
        </div>
    </dl>

    @if (filled($laporan?->catatan_pengerjaan))
        <div class="mt-4 rounded-lg bg-amber-50 p-3 text-sm ring-1 ring-amber-100">
            <h3 class="text-xs font-bold uppercase tracking-wide text-amber-700">Catatan Teknisi</h3>
            <p class="mt-1 whitespace-pre-line text-gray-700">{{ $laporan->catatan_pengerjaan }}</p>
        </div>
    @endif

    {{-- Rincian semua baris layanan (termasuk yang ditambahkan teknisi) --}}
    @if ($itemsAktifResi->isNotEmpty())
        <div class="mt-4">
            <h3 class="text-sm font-bold text-gray-700">Rincian Layanan</h3>
            <div class="mt-2 space-y-1.5">
                @foreach ($itemsAktifResi as $item)
                    <div class="flex items-start justify-between gap-3 text-sm">
                        <span class="text-gray-700">
                            {{ $item->nama_layanan }}
                            @if ($item->jumlah > 1)
                                <span class="text-gray-400">× {{ $item->jumlah }}</span>
                            @endif
                        </span>
                        <span class="shrink-0 font-semibold">Rp{{ number_format((float) $item->harga * $item->jumlah, 0, ',', '.') }}</span>
                    </div>
                @endforeach
                <div class="flex items-center justify-between gap-3 border-t border-gray-200 pt-2 text-sm">
                    <span class="font-semibold">Total Tagihan</span>
                    <span class="font-bold">Rp{{ number_format($order->total(), 0, ',', '.') }}</span>
                </div>
            </div>
        </div>
    @endif

    {{-- Status pembayaran --}}
    @php
        $statusBayar = $pembayaran?->status;
        $labelBayar = match (true) {
            $statusBayar === \App\Enums\PaymentStatus::Lunas => 'Lunas',
            $statusBayar === \App\Enums\PaymentStatus::Dp => 'DP (Sebagian)',
            default => 'Belum bayar',
        };
        $warnaBayar = match (true) {
            $statusBayar === \App\Enums\PaymentStatus::Lunas => 'bg-green-100 text-green-800',
            $statusBayar === \App\Enums\PaymentStatus::Dp => 'bg-amber-100 text-amber-800',
            default => 'bg-red-100 text-red-700',
        };
    @endphp
    <div class="mt-4 rounded-lg bg-gray-50 p-3 text-sm">
        <div class="flex items-center justify-between">
            <span class="text-gray-600">Status Pembayaran</span>
            <span class="rounded-full px-3 py-1 text-xs font-bold {{ $warnaBayar }}">{{ $labelBayar }}</span>
        </div>
        @if ($pembayaran?->tanggal_bayar && $lunas)
            <p class="mt-1 text-xs text-gray-500">Dibayar {{ \Illuminate\Support\Carbon::parse($pembayaran->tanggal_bayar)->format('d M Y') }} — Rp{{ number_format((float) $pembayaran->jumlah_dibayar, 0, ',', '.') }}</p>
        @endif
        @if ($metodeDipilih)
            <p class="mt-1 text-xs text-gray-500">Metode dipilih customer: <span class="font-semibold">{{ ucfirst($metodeDipilih) }}</span></p>
        @endif
    </div>

    {{-- Belum lunas: instruksi pembayaran + channel aktif --}}
    @unless ($lunas)
        <div class="mt-4">
            <h3 class="text-sm font-bold text-gray-700">Cara Pembayaran</h3>
            <p class="text-xs text-gray-500 mt-1">Silakan selesaikan pembayaran melalui salah satu channel di bawah ini:</p>

            @forelse ($channelAktif as $channel)
                <div class="mt-3 rounded-lg border border-gray-200 p-3">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold">{{ $channel->nama }}</p>
                            @if ($channel->jenis === \App\Enums\PaymentChannelType::Qris)
                                <p class="text-xs text-gray-500 mt-1">QRIS — scan untuk membayar</p>
                            @else
                                <p class="text-xs text-gray-500 mt-1">{{ $channel->nama_bank }}</p>
                                <p class="text-sm font-mono font-semibold mt-0.5">{{ $channel->nomor_rekening }}</p>
                            @endif
                            @if (filled($channel->atas_nama))
                                <p class="text-xs text-gray-500 mt-1">a.n. {{ $channel->atas_nama }}</p>
                            @endif
                        </div>
                        @if ($channel->jenis === \App\Enums\PaymentChannelType::Qris && filled($channel->gambar))
                            <a href="{{ asset('storage/'.ltrim($channel->gambar, '/')) }}" target="_blank" rel="noopener" class="shrink-0" title="Ketuk untuk memperbesar">
                                <img src="{{ asset('storage/'.ltrim($channel->gambar, '/')) }}"
                                     alt="QRIS {{ $channel->nama }}"
                                     class="h-28 w-28 rounded object-contain border border-gray-200 bg-white">
                                <span class="mt-1 block text-center text-[10px] text-blue-600">Perbesar</span>
                            </a>
                        @endif
                    </div>
                </div>
            @empty
                <p class="mt-2 text-xs text-gray-500">Channel pembayaran belum tersedia — hubungi admin Paccing.</p>
            @endforelse

            <p class="mt-3 text-xs text-gray-500">* Tunai dapat dibayarkan langsung ke teknisi saat pengerjaan selesai.</p>
        </div>
    @else
        <div class="mt-4 rounded-lg bg-green-50 p-3 text-center">
            <p class="text-sm font-bold text-green-700">✓ Pembayaran LUNAS</p>
            <p class="text-xs text-green-600 mt-1">Terima kasih, pembayaran order ini telah diterima.</p>
        </div>
    @endunless

    {{-- Dokumentasi pengerjaan: Sebelum/Sesudah umum + foto per layanan
         (termasuk layanan yang ditambahkan teknisi). --}}
    @php
        $fotoUmum = collect();
        if ($laporan) {
            $fotoUmum = collect()
                ->concat(filled($laporan->foto_sebelum) ? [['path' => $laporan->foto_sebelum, 'label' => 'Sebelum']] : [])
                ->concat(filled($laporan->foto_sesudah) ? [['path' => $laporan->foto_sesudah, 'label' => 'Sesudah']] : []);
        }
    @endphp
    @if ($fotoUmum->isNotEmpty() || $fotoPerItemResi->isNotEmpty())
        <div class="mt-5">
            <h3 class="text-sm font-bold text-gray-700">Dokumentasi Pengerjaan</h3>

            @if ($fotoUmum->isNotEmpty())
                <div class="mt-2 grid grid-cols-2 gap-3">
                    @foreach ($fotoUmum as $foto)
                        <figure>
                            <img src="{{ asset('storage/'.ltrim($foto['path'], '/')) }}"
                                 alt="{{ $foto['label'] }} pengerjaan {{ $customer?->nama ?? '' }}" class="w-full rounded-lg border border-gray-200 object-cover">
                            <figcaption class="mt-1 text-center text-xs text-gray-500">{{ $foto['label'] }}</figcaption>
                        </figure>
                    @endforeach
                </div>
            @endif

            @foreach ($itemsAktifResi as $item)
                @php $fotosItem = $fotoPerItemResi[$item->id] ?? collect(); @endphp
                @if ($fotosItem->isNotEmpty())
                    <div class="mt-4">
                        <p class="text-xs font-semibold text-gray-600">{{ $item->nama_layanan }}</p>
                        <div class="mt-2 grid grid-cols-2 gap-3">
                            @foreach ($fotosItem->sortBy('urutan') as $p)
                                @php $label = \App\Support\FotoLaporanSlot::untuk($item->kategori)[$p->slot] ?? $p->slot; @endphp
                                <figure>
                                    <img src="{{ asset('storage/'.ltrim($p->path, '/')) }}"
                                         alt="{{ $label }} pengerjaan {{ $customer?->nama ?? '' }}" class="w-full rounded-lg border border-gray-200 object-cover">
                                    <figcaption class="mt-1 text-center text-xs text-gray-500">{{ $label }}</figcaption>
                                </figure>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    @endif

    {{-- Ulasan customer (revisi 14 Nov 2026 poin 8) --}}
    @if (($ulasan ?? null) !== null || ($bisaMengulas ?? false))
        <section class="mt-6 rounded-lg bg-sky-50 p-4 ring-1 ring-sky-100">
            <h3 class="text-sm font-bold text-sky-800">Penilaian Pekerjaan</h3>

            @if (session('ulasan_status'))
                <p class="mt-2 rounded-md bg-green-100 p-2 text-sm font-medium text-green-800">{{ session('ulasan_status') }}</p>
            @endif
            @if (session('ulasan_error') || $errors->any())
                <p class="mt-2 rounded-md bg-red-100 p-2 text-sm font-medium text-red-700">{{ session('ulasan_error') ?? $errors->first() }}</p>
            @endif

            @if ($ulasan ?? null)
                <p class="mt-2 text-2xl tracking-widest text-amber-500" aria-label="{{ $ulasan->rating }} dari 5 bintang">{{ str_repeat('★', $ulasan->rating) }}<span class="text-gray-300">{{ str_repeat('★', 5 - $ulasan->rating) }}</span></p>
                @if (filled($ulasan->komentar))
                    <p class="mt-1 whitespace-pre-line text-sm text-gray-700">{{ $ulasan->komentar }}</p>
                @endif
                <p class="mt-1 text-xs text-gray-500">Terima kasih, penilaian Anda sudah kami terima.</p>
            @else
                <p class="mt-1 text-xs text-gray-600">Bagaimana pekerjaan teknisi kami{{ $teknisi?->name ? ' ('.$teknisi->name.')' : '' }}?</p>
                <form method="POST" action="{{ route('resi.ulasan', ['order' => $order->id, 'token' => $order->resi_token]) }}" class="mt-3 space-y-3">
                    @csrf
                    {{-- Bintang diwarnai lewat JS sederhana (bukan trik CSS peer/:has)
                         supaya jalan di browser HP lama & tidak "nyangkut" hover di layar sentuh. --}}
                    <div id="ulasanBintang" class="flex items-center gap-1" role="radiogroup" aria-label="Nilai bintang">
                        @for ($i = 1; $i <= 5; $i++)
                            <label class="relative cursor-pointer select-none px-0.5 text-4xl leading-none" style="color:#d1d5db; -webkit-tap-highlight-color:transparent;" title="{{ $i }} bintang" data-bintang="{{ $i }}">
                                <input type="radio" name="rating" value="{{ $i }}" class="absolute inset-0 h-full w-full cursor-pointer opacity-0" @checked(old('rating') == $i)>
                                ★
                            </label>
                        @endfor
                    </div>
                    <p id="ulasanBintangInfo" class="text-xs text-gray-500">Ketuk bintang untuk memberi nilai.</p>
                    <textarea name="komentar" rows="3" maxlength="1000" placeholder="Komentar (opsional)"
                        class="block w-full rounded-lg border border-gray-200 p-2 text-sm">{{ old('komentar') }}</textarea>
                    <button type="submit" class="w-full rounded-lg bg-sky-600 px-4 py-2 text-sm font-bold text-white">Kirim Penilaian</button>
                </form>
                <script>
                    (function () {
                        var wadah = document.getElementById('ulasanBintang');
                        var info = document.getElementById('ulasanBintangInfo');
                        if (!wadah) return;
                        var form = wadah.form || wadah.closest('form');
                        var label = wadah.querySelectorAll('label[data-bintang]');
                        function nilai() {
                            var r = wadah.querySelector('input[name=rating]:checked');
                            return r ? parseInt(r.value, 10) : 0;
                        }
                        function cat() {
                            var n = nilai();
                            for (var i = 0; i < label.length; i++) {
                                label[i].style.color = (i < n) ? '#f59e0b' : '#d1d5db';
                            }
                            info.textContent = n ? ('Nilai Anda: ' + n + ' dari 5 bintang') : 'Ketuk bintang untuk memberi nilai.';
                            info.style.color = '';
                        }
                        for (var i = 0; i < label.length; i++) {
                            label[i].addEventListener('click', function () { setTimeout(cat, 0); });
                        }
                        wadah.addEventListener('change', cat);
                        if (form) {
                            form.addEventListener('submit', function (e) {
                                if (!nilai()) {
                                    e.preventDefault();
                                    info.textContent = 'Pilih jumlah bintang dulu sebelum mengirim.';
                                    info.style.color = '#dc2626';
                                }
                            });
                        }
                        cat();
                    })();
                </script>
            @endif
        </section>
    @endif

    {{-- Footer --}}
    <footer class="mt-6 border-t border-gray-200 pt-3 text-center">
        <p class="text-xs font-semibold text-sky-700">Paccing — Perawatan AC Profesional</p>
        <p class="text-[10px] text-gray-400 mt-1">Dokumen ini sah tanpa tanda tangan.</p>
    </footer>
</main>
</body>
</html>
