<div class="space-y-4 px-4 pb-2 pt-3">

    {{-- Kembali --}}
    <a href="{{ \App\Support\Url::absolute('teknisi.jadwal') }}" wire:navigate class="inline-flex items-center gap-1 text-sm font-semibold text-gray-500">
        <x-heroicon-o-chevron-left class="h-4 w-4" /> Jadwal Saya
    </a>

    {{-- Toast melayang: pesan sukses/gagal tampil sekilas lalu hilang, biar
         teknisi tahu aksi (simpan/hapus) benar-benar jalan tanpa nutup layar. --}}
    @if (session('status'))
        <div x-data="{ tampil: true }" x-init="setTimeout(() => tampil = false, 3500)"
            x-show="tampil" x-cloak
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 -translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-x-3 top-3 z-[70] mx-auto max-w-[440px] rounded-2xl bg-emerald-600 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-emerald-900/20">
            {{ session('status') }}
        </div>
    @endif
    @if (session('error'))
        <div x-data="{ tampil: true }" x-init="setTimeout(() => tampil = false, 5000)"
            x-show="tampil" x-cloak
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 -translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-x-3 top-3 z-[70] mx-auto max-w-[440px] rounded-2xl bg-red-600 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-red-900/20">
            {{ session('error') }}
        </div>
    @endif

    @php
        $phoneDigits = preg_replace('/\D/', '', $order->customer->no_hp ?? '');
        $waNumber = str_starts_with($phoneDigits, '0') ? '62'.substr($phoneDigits, 1) : $phoneDigits;

        $fmtRp = fn (float $n): string => 'Rp '.number_format($n, 0, ',', '.');

        $bayar = $latestPayment;
        $isLunas = $bayar?->status === $paymentStatus::Lunas;
        $isDp = $bayar?->status === $paymentStatus::Dp;
        $badgeBayar = $isLunas
            ? ['Lunas', 'bg-emerald-100 text-emerald-700']
            : ($isDp ? ['DP', 'bg-amber-100 text-amber-700'] : ['Belum bayar', 'bg-gray-100 text-gray-500']);
        $jumlahDibayar = $bayar ? (float) $bayar->jumlah_dibayar : 0.0;
        $totalTagihan = (float) $order->total();
        $sisaTagihan = max(0.0, $totalTagihan - $jumlahDibayar);

        $laporanFoto = $order->workReports
            ->sortByDesc('id')
            ->map(fn ($r) => [
                'id' => $r->id,
                'waktu' => $r->waktu_selesai
                    ? \Illuminate\Support\Carbon::parse($r->waktu_selesai)->format('d M Y H:i')
                    : '-',
                'catatan' => $r->catatan_pengerjaan,
                // Semua bukti pengerjaan: sebelum, sesudah, lalu per-kategori.
                'fotos' => collect()
                    ->concat(filled($r->foto_sebelum) ? [['path' => $r->foto_sebelum, 'label' => 'Sebelum']] : [])
                    ->concat(filled($r->foto_sesudah) ? [['path' => $r->foto_sesudah, 'label' => 'Sesudah']] : [])
                    ->concat(
                        $r->photos
                            ->sortBy('urutan')
                            ->map(function ($p) {
                                $label = \App\Support\FotoLaporanSlot::untuk($p->orderItem?->kategori)[$p->slot] ?? $p->slot;

                                // 'id' dipakai tombol "Ganti" di galeri (foto
                                // per baris layanan yang sudah tersimpan).
                                return ['id' => $p->id, 'path' => $p->path, 'label' => $label];
                            })
                    )
                    ->values(),
            ])
            ->filter(fn ($lp) => $lp['fotos']->isNotEmpty())
            ->values();

        $metodeDipilih = $order->metode_dipilih?->value;
        $resiUrl = $order->resi_token ? \App\Support\Url::absolute('resi.show', [$order->id, $order->resi_token]) : null;
        $opsiMetode = [
            ['value' => 'cash', 'label' => 'Tunai'],
            ['value' => 'qris', 'label' => 'QRIS'],
            ['value' => 'transfer', 'label' => 'Transfer'],
            ['value' => 'ewallet', 'label' => 'E-Wallet'],
        ];

        $metodeLabel = $metodeDipilih
            ? (collect($opsiMetode)->firstWhere('value', $metodeDipilih)['label'] ?? ucfirst($metodeDipilih))
            : null;
    @endphp

    {{-- Kartu customer --}}
    <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-gray-100">
        <div class="flex items-center gap-3">
            <x-initials-avatar :name="$order->customer->nama" />
            <div class="min-w-0 flex-1">
                <div class="flex items-center justify-between gap-2">
                    <p class="truncate font-bold text-gray-900">{{ $order->customer->nama }}</p>
                    <x-teknisi-status-badge :status="$order->status" />
                </div>
                <p class="mt-0.5 truncate text-sm text-gray-500">{{ $order->alamat_pengerjaan }}</p>
            </div>
        </div>
        <div class="mt-3 flex gap-2">
            @if ($order->customer->no_hp)
                <a href="tel:{{ $phoneDigits }}" class="flex flex-1 items-center justify-center gap-2 rounded-xl bg-blue-50 py-2.5 text-sm font-semibold text-blue-700 active:bg-blue-100">
                    <x-heroicon-o-phone class="h-4 w-4" /> Telepon
                </a>
                <a href="https://wa.me/{{ $waNumber }}" target="_blank" class="flex flex-1 items-center justify-center gap-2 rounded-xl bg-green-50 py-2.5 text-sm font-semibold text-green-700 active:bg-green-100">
                    <x-heroicon-o-chat-bubble-left-right class="h-4 w-4" /> WhatsApp
                </a>
            @endif
        </div>
        <div class="mt-3 flex items-center justify-between gap-2 border-t border-gray-100 pt-3">
            <span class="flex min-w-0 items-center gap-2 text-sm text-gray-500">
                <x-heroicon-o-wrench-screwdriver class="h-4 w-4 shrink-0" />
                <span class="truncate">{{ $order->ringkasanLayanan() }}</span>
            </span>
            <span class="shrink-0 text-sm font-extrabold text-gray-900">{{ $fmtRp($totalTagihan) }}</span>
        </div>
    </div>

    {{-- Catatan Admin (masukan client Poin 2): detail pekerjaan/kondisi unit dari admin. --}}
    @if (filled($order->catatan_admin))
        <div class="rounded-2xl bg-amber-50 p-4 ring-1 ring-amber-100">
            <p class="flex items-center gap-1.5 text-sm font-bold text-amber-800">
                <x-heroicon-o-clipboard-document-list class="h-4 w-4" /> Catatan Admin
            </p>
            <p class="mt-1 whitespace-pre-line text-sm text-amber-900">{{ $order->catatan_admin }}</p>
        </div>
    @endif

    {{-- Peta lokasi customer (dari koordinat yg diisi Admin di Data Customer) --}}
    @if ($order->customer->latitude !== null && $order->customer->longitude !== null)
        @php
            $custLat = (float) $order->customer->latitude;
            $custLng = (float) $order->customer->longitude;
            $rute = 'https://www.google.com/maps/dir/?api=1&destination='.$custLat.','.$custLng;
        @endphp
        <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-gray-100">
            <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
            <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
            <div
                wire:ignore
                x-data="{
                    map: null,
                    init() {
                        this.map = L.map(this.$el, { zoomControl: false }).setView([{{ $custLat }}, {{ $custLng }}], 16);
                        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                            attribution: '&copy; OpenStreetMap contributors',
                            maxZoom: 19,
                        }).addTo(this.map);
                        L.marker([{{ $custLat }}, {{ $custLng }}]).addTo(this.map);
                    },
                    destroy() {
                        if (this.map) this.map.remove();
                    },
                }"
                x-init="init()"
                class="h-40 w-full"
            ></div>
            <a href="{{ $rute }}" target="_blank" rel="noopener"
                class="flex items-center justify-center gap-2 border-t border-gray-100 py-3 text-sm font-bold text-blue-700 active:bg-blue-50">
                <x-heroicon-o-map class="h-4 w-4" /> Buka Rute ke Lokasi Customer
            </a>
        </div>
    @endif

    {{-- Ping GPS latar belakang (B-lacak-lokasi): aktif hanya selagi menuju
         lokasi/mengerjakan order ini. wire:key berganti tiap status supaya
         Alpine bikin ulang timer & bersih-bersih interval lama lewat destroy(). --}}
    @if (in_array($order->status, [$orderStatus::MenujuLokasi, $orderStatus::Dikerjakan]))
        <div
            wire:key="lokasi-tracker-{{ $order->status->value }}"
            x-data="{
                timer: null,
                init() {
                    this.kirim();
                    this.timer = setInterval(() => this.kirim(), 30000);
                },
                destroy() {
                    if (this.timer) clearInterval(this.timer);
                },
                kirim() {
                    if (! navigator.geolocation) return;
                    navigator.geolocation.getCurrentPosition(
                        (pos) => $wire.updateLokasi(pos.coords.latitude, pos.coords.longitude),
                        () => {},
                        { enableHighAccuracy: true, maximumAge: 15000, timeout: 10000 }
                    );
                },
            }"
        ></div>
    @endif

    {{-- Order terkendala (B-kendala-lapangan): menunggu admin menjadwalkan
         ulang, sembunyikan aksi lanjutan sampai itu terjadi. --}}
    @if ($order->status === $orderStatus::Terkendala)
        <div class="rounded-2xl bg-rose-50 p-4 ring-1 ring-rose-100">
            <p class="flex items-center gap-2 font-bold text-rose-700">
                <x-heroicon-o-exclamation-triangle class="h-5 w-5" /> Order Terkendala
            </p>
            <p class="mt-1 text-sm text-rose-900/80">{{ $order->alasan_kendala }}</p>
            <p class="mt-2 text-xs text-rose-600">Menunggu admin menjadwalkan ulang order ini.</p>
        </div>
    @endif

    @if ($order->status === $orderStatus::Terjadwal)
        <x-teknisi-slider
            hint="Geser untuk mulai berangkat ke lokasi customer."
            label="Mulai Berangkat"
            action="berangkat"
        />
    @endif

    @if ($order->status === $orderStatus::MenujuLokasi)
        @if ($this->butuhFotoTitikPertama)
            <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-amber-100">
                <p class="mb-1 flex items-center gap-2 text-sm font-semibold text-amber-700">
                    <x-heroicon-o-camera class="h-5 w-5" /> Titik Pertama Hari ini (Games 2)
                </p>
                <p class="mb-3 text-xs text-gray-500">Check In Pertama — foto bukti sampai lokasi (mis. buka cover AC indoor) sebelum geser check-in.</p>
                <x-photo-upload-dialog
                    fieldName="fotoTitikPertama"
                    label="Ambil/Pilih Foto"
                    orderId="{{ $order->id }}"
                    showRemoveBtn="false"
                />
                @error('fotoTitikPertama') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        @endif

        <x-teknisi-slider
            hint="Geser jika sudah tiba di lokasi customer."
            label="Check-in Sekarang"
            action="checkIn"
        />
    @endif

    @if ($order->jenis_kendala === 'sore' && in_array($order->status, [$orderStatus::Terjadwal, $orderStatus::MenujuLokasi, $orderStatus::Dikerjakan]))
        <div class="rounded-2xl bg-amber-50 p-4 ring-1 ring-amber-100">
            <p class="flex items-center gap-2 font-bold text-amber-700">
                <x-heroicon-o-clock class="h-5 w-5" /> Pending — dikerjakan sore
            </p>
            <p class="mt-1 text-sm text-amber-900/80">{{ $order->alasan_kendala }}</p>

            {{-- Poin 24: bukti (screenshot chat) bahwa customer sudah diinfokan; disimpan sebagai JPG. --}}
            @php $buktiPending = $order->kendalaBuktis()->whereNotNull('foto_path')->latest('id')->get(); @endphp
            <div class="mt-3 border-t border-amber-200 pt-3">
                @if ($buktiPending->isEmpty())
                    <p class="text-xs font-semibold text-red-600">Belum ada bukti customer sudah diinfokan. Unggah screenshot chat.</p>
                @else
                    <p class="text-xs font-semibold text-emerald-700">{{ $buktiPending->count() }} bukti sudah diunggah</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach ($buktiPending as $b)
                            <a href="{{ $b->fotoUrl() }}" target="_blank" rel="noopener">
                                <img src="{{ $b->fotoUrl() }}" alt="Bukti pending" class="h-16 w-16 rounded-lg object-cover ring-1 ring-amber-200">
                            </a>
                        @endforeach
                    </div>
                @endif

                <label class="mt-3 flex cursor-pointer items-center justify-center gap-2 rounded-xl bg-white py-2.5 text-sm font-bold text-amber-700 ring-1 ring-amber-300 active:bg-amber-100">
                    <x-heroicon-o-camera class="h-4 w-4" /> Unggah bukti (screenshot chat, JPG)
                    <input type="file" wire:model="buktiPending" accept="image/*" class="hidden">
                </label>
                <div wire:loading wire:target="buktiPending" class="mt-1 text-xs text-gray-500">Mengunggah…</div>
                @error('buktiPending') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>
    @endif

    {{-- Tombol Terkendala/Gagal: tersedia selama order masih berjalan aktif
         (belum submit laporan), utk lapor kendala lapangan mis. customer
         tidak jadi / tidak ada di lokasi. --}}
    @if (in_array($order->status, [$orderStatus::Terjadwal, $orderStatus::MenujuLokasi, $orderStatus::Dikerjakan]))
        <div x-data="{ buka: false }" class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-gray-100">
            <button type="button" x-show="!buka" @click="buka = true"
                class="flex w-full items-center justify-center gap-2 rounded-xl bg-rose-50 py-2.5 text-sm font-bold text-rose-700 active:bg-rose-100">
                <x-heroicon-o-exclamation-triangle class="h-4 w-4" /> Terkendala / Gagal
            </button>
            <div x-show="buka" x-cloak class="space-y-2">
                <p class="text-sm font-semibold text-gray-700">Jenis kendala</p>
                <label class="flex items-start gap-2 rounded-xl border border-gray-200 p-2.5 text-sm">
                    <input type="radio" wire:model="jenisKendala" value="besok" class="mt-0.5">
                    <span><b>Pending, dikerjakan besok / hari lain</b><br><span class="text-xs text-gray-500">Admin akan menjadwalkan ulang order ini.</span></span>
                </label>
                <label class="flex items-start gap-2 rounded-xl border border-gray-200 p-2.5 text-sm">
                    <input type="radio" wire:model="jenisKendala" value="sore" class="mt-0.5">
                    <span><b>Pending, bisa dikerjakan sore</b><br><span class="text-xs text-gray-500">Titik berikutnya terbuka; order ini tetap bisa dikerjakan sore.</span></span>
                </label>
                @error('jenisKendala') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                <label class="block text-sm font-semibold text-gray-700">Alasan kendala</label>
                <textarea wire:model="alasanKendala" rows="3" placeholder="mis. customer tidak jadi / tidak ada di lokasi"
                    class="w-full rounded-xl border border-gray-300 text-sm"></textarea>
                @error('alasanKendala') <p class="text-sm text-red-600">{{ $message }}</p> @enderror

                <label class="block text-sm font-semibold text-gray-700">Kendala dari sisi</label>
                <select wire:model="pihakKendala" class="w-full rounded-xl border border-gray-300 text-sm">
                    <option value="">— pilih —</option>
                    <option value="customer">Customer</option>
                    <option value="teknisi">Teknisi</option>
                </select>
                @error('pihakKendala') <p class="text-sm text-red-600">{{ $message }}</p> @enderror

                <label class="block text-sm font-semibold text-gray-700">
                    Bukti sudah diberi tahu ke customer (screenshot chat / dokumentasi)
                    @if (config('kendala.bukti_wajib'))<span class="text-red-600">*</span>@endif
                </label>
                <input type="file" wire:model="buktiKendala" accept="image/*"
                    class="block w-full text-sm text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-rose-50 file:px-3 file:py-2 file:font-semibold file:text-rose-700">
                <div wire:loading wire:target="buktiKendala" class="text-xs text-gray-500">Mengunggah…</div>
                @error('buktiKendala') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                <div class="flex gap-2">
                    <button type="button" @click="buka = false"
                        class="flex-1 rounded-xl bg-gray-100 py-2.5 text-sm font-semibold text-gray-600 active:bg-gray-200">
                        Batal
                    </button>
                    <button type="button" wire:click="tandaiKendala" wire:loading.attr="disabled"
                        class="flex-1 rounded-xl bg-rose-600 py-2.5 text-sm font-bold text-white active:bg-rose-700">
                        Kirim
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Notice "menunggu konfirmasi perbaikan" (dev-plan/13 §2): sudah
         dilaporkan, tampilkan status menunggu, jangan tampilkan tombolnya lagi. --}}
    @if ($order->perbaikan_menunggu_konfirmasi)
        <div class="rounded-2xl bg-amber-50 p-4 ring-1 ring-amber-100">
            <p class="flex items-center gap-2 font-bold text-amber-700">
                <x-heroicon-o-wrench class="h-5 w-5" /> Menunggu Konfirmasi Perbaikan
            </p>
            <p class="mt-1 text-sm text-amber-900/80">{{ $order->perbaikan_catatan }}</p>
            @if ($order->perbaikan_estimasi_harga !== null)
                <p class="mt-1 text-sm text-amber-900/80">Estimasi: Rp{{ number_format($order->perbaikan_estimasi_harga, 0, ',', '.') }}</p>
            @endif
            <p class="mt-2 text-xs text-amber-600">Admin sedang konfirmasi ke customer. Lanjutkan pekerjaan seperti biasa.</p>
        </div>
    @elseif ($order->status === $orderStatus::Dikerjakan)
        {{-- Tombol "Ada Perbaikan": lapor kebutuhan sparepart/perbaikan
             tambahan yg sudah dibicarakan dgn customer, tanpa menghentikan
             progres order (beda dari Terkendala/Gagal di atas). --}}
        <div x-data="{ buka: false }" class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-gray-100">
            <button type="button" x-show="!buka" @click="buka = true"
                class="flex w-full items-center justify-center gap-2 rounded-xl bg-amber-50 py-2.5 text-sm font-bold text-amber-700 active:bg-amber-100">
                <x-heroicon-o-wrench class="h-4 w-4" /> Ada Perbaikan
            </button>
            <div x-show="buka" x-cloak class="space-y-2">
                <label class="block text-sm font-semibold text-gray-700">Apa yang perlu diganti/diperbaiki?</label>
                <textarea wire:model="catatanPerbaikan" rows="3" placeholder="mis. kapasitor lemah, perlu diganti"
                    class="w-full rounded-xl border border-gray-300 text-sm"></textarea>
                @error('catatanPerbaikan') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                <label class="block text-sm font-semibold text-gray-700">Estimasi harga (opsional)</label>
                <input type="number" wire:model="estimasiHargaPerbaikan" min="0" placeholder="mis. 75000"
                    class="w-full rounded-xl border border-gray-300 text-sm">
                <div class="flex gap-2">
                    <button type="button" @click="buka = false"
                        class="flex-1 rounded-xl bg-gray-100 py-2.5 text-sm font-semibold text-gray-600 active:bg-gray-200">
                        Batal
                    </button>
                    <button type="button" wire:click="laporPerbaikan" wire:loading.attr="disabled"
                        class="flex-1 rounded-xl bg-amber-600 py-2.5 text-sm font-bold text-white active:bg-amber-700">
                        Kirim
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Rincian Layanan: tandai "tidak jadi/batal", tambah/hapus layanan saat
         order berjalan (menuju lokasi/dikerjakan). Baris batal tidak dihitung
         & tidak perlu difoto. --}}
    @if (! $order->sudahDitutup()
        && in_array($order->status, [$orderStatus::Terjadwal, $orderStatus::MenujuLokasi, $orderStatus::Dikerjakan, $orderStatus::ButuhFollowup]))
        @php
            $bolehKelolaLayanan = in_array($order->status, [$orderStatus::MenujuLokasi, $orderStatus::Dikerjakan], true);
            $itemPunyaFoto = $this->itemPunyaFoto;
        @endphp
        <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-gray-100">
            <div class="flex items-center justify-between gap-2">
                <h2 class="flex items-center gap-2 font-bold text-gray-900">
                    <x-heroicon-o-clipboard-document-list class="h-5 w-5 text-blue-600" /> Rincian Layanan
                </h2>
                @if ($bolehKelolaLayanan)
                    <button type="button" wire:click="toggleTambahLayanan"
                        class="flex items-center gap-1 rounded-full bg-blue-50 px-3 py-1.5 text-xs font-bold text-blue-700 ring-1 ring-blue-200 active:bg-blue-100">
                        <x-heroicon-o-plus class="h-4 w-4" /> Tambah Layanan
                    </button>
                @endif
            </div>
            <p class="mt-1 text-xs text-gray-500">
                Centang "Tidak jadi/batal" kalau customer membatalkan unit/layanan ini (tidak perlu difoto).
                @if ($bolehKelolaLayanan) Tombol Hapus hanya untuk baris yang belum difoto. @endif
            </p>

            @if ($bolehKelolaLayanan && $tambahLayananTerbuka)
                <form wire:submit="tambahLayanan" class="mt-3 space-y-2.5 rounded-xl bg-blue-50 p-3 ring-1 ring-blue-200">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-blue-900">Nama layanan</label>
                        <input type="text" wire:model.live.blur="layananBaruNama" placeholder="mis. Cuci AC tambahan"
                            class="w-full rounded-lg border border-blue-200 bg-white text-sm">
                        @error('layananBaruNama') <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-blue-900">Kategori</label>
                            <select wire:model.live="layananBaruKategori" class="w-full rounded-lg border border-blue-200 bg-white text-sm">
                                <option value="">— pilih —</option>
                                @foreach ($this->kategoriLayanan as $nilai => $label)
                                    <option value="{{ $nilai }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('layananBaruKategori') <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-blue-900">Harga (Rp)</label>
                            <input type="number" min="0" wire:model="layananBaruHarga" placeholder="0"
                                class="w-full rounded-lg border border-blue-200 bg-white text-sm">
                            @error('layananBaruHarga') <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-blue-900">Jumlah unit</label>
                            <input type="number" min="1" wire:model="layananBaruJumlah"
                                class="w-full rounded-lg border border-blue-200 bg-white text-sm">
                            @error('layananBaruJumlah') <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-blue-900">Catatan (opsional)</label>
                            <input type="text" wire:model="layananBaruCatatan"
                                class="w-full rounded-lg border border-blue-200 bg-white text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-blue-900">Masuk omset</label>
                        <div class="flex gap-4 text-sm text-blue-900">
                            <label class="flex items-center gap-1.5"><input type="radio" wire:model="layananBaruKomponen" value="jasa"> Jasa</label>
                            <label class="flex items-center gap-1.5"><input type="radio" wire:model="layananBaruKomponen" value="material"> Material</label>
                        </div>
                        @error('layananBaruKomponen') <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <p class="text-[11px] text-blue-700">Grup foto otomatis mengikuti kategori yang dipilih.</p>
                    <div class="flex gap-2">
                        <button type="submit" wire:loading.attr="disabled"
                            class="flex-1 rounded-full bg-blue-600 py-2 text-sm font-bold text-white active:bg-blue-700">
                            <span wire:loading.remove>Simpan Layanan</span>
                            <span wire:loading class="inline-flex items-center justify-center gap-1.5">
                                <x-heroicon-o-arrow-path class="h-4 w-4 animate-spin" /> Menyimpan…
                            </span>
                        </button>
                        <button type="button" wire:click="toggleTambahLayanan"
                            class="rounded-full bg-white px-4 py-2 text-sm font-semibold text-gray-600 ring-1 ring-gray-200">
                            Batal
                        </button>
                    </div>
                </form>
            @endif

            <div class="mt-3 space-y-2">
                @foreach ($order->orderItems as $item)
                    <div class="flex items-start gap-2 rounded-xl p-3 ring-1 {{ $item->dibatalkan() ? 'bg-rose-50 ring-rose-200' : 'bg-gray-50 ring-gray-100' }}">
                        <label class="flex min-w-0 flex-1 items-start gap-3">
                            <input type="checkbox" wire:click="toggleItemBatal({{ $item->id }})"
                                @checked($item->dibatalkan()) wire:loading.attr="disabled"
                                class="mt-0.5 rounded border-gray-300 text-rose-600">
                            <span class="min-w-0 flex-1">
                                <span
                                    class="block text-sm font-semibold {{ $item->dibatalkan() ? 'text-rose-700 line-through' : 'text-gray-800' }}">
                                    {{ $item->nama_layanan }}
                                    @if ($item->acUnit)
                                        <span class="font-normal text-gray-400">— {{ $item->acUnit->labelTampil() }}</span>
                                    @endif
                                </span>
                                <span class="text-xs text-gray-500">
                                    {{ $item->jumlah }} unit · Rp{{ number_format((float) $item->harga * $item->jumlah, 0, ',', '.') }}
                                    @if ($item->dibatalkan())
                                        · <span class="font-semibold text-rose-600">Tidak jadi/batal</span>
                                    @endif
                                </span>
                            </span>
                        </label>

                        @if ($bolehKelolaLayanan && ! $item->dibatalkan() && ! isset($itemPunyaFoto[$item->id]))
                            <button type="button" wire:click="hapusLayanan({{ $item->id }})"
                                wire:confirm="Hapus layanan ini? Tindakan ini permanen."
                                wire:loading.attr="disabled"
                                class="shrink-0 rounded-lg bg-red-50 px-2.5 py-1.5 text-[11px] font-bold text-red-600 ring-1 ring-red-200 active:bg-red-100">
                                Hapus
                            </button>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Fase 4: keterangan per unit (CK mana, posisi, suhu/RPM, kondisi). --}}
    @include('livewire.teknisi.partials.keterangan-unit')

    @if (in_array($order->status, [$orderStatus::Dikerjakan, $orderStatus::ButuhFollowup]))
        {{-- @submit dicek SAAT tombol ditekan: kalau masih ada foto yang
             diunggah, submit dibatalkan supaya foto yang belum selesai
             tidak hilang (akar "foto tidak tersimpan"). --}}
        <form x-data
            @submit.prevent="($store.fotoUpload?.inFlight ?? 0) > 0 ? null : $wire.submitLaporan()"
            class="space-y-4 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-gray-100">
            <h2 class="flex items-center gap-2 font-bold text-gray-900">
                <x-heroicon-o-clipboard-document-check class="h-5 w-5 text-blue-600" />
                Detail Pelaksanaan Order
            </h2>

            <div>
                <label class="mb-1 block text-sm font-semibold text-gray-700">Catatan Pengerjaan</label>
                <textarea wire:model="catatan" rows="3" class="w-full rounded-xl border border-gray-300 text-sm"></textarea>
                @error('catatan') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="mb-2 block text-sm font-semibold text-gray-700">Bahan &amp; Alat Digunakan</label>
                <div class="space-y-2">
                    @foreach ($materials as $i => $material)
                        <div class="flex items-center gap-2 rounded-xl bg-gray-50 p-2">
                            <select wire:model="materials.{{ $i }}.stock_item_id" class="flex-1 rounded-lg border border-gray-300 bg-white text-sm">
                                <option value="">— pilih barang —</option>
                                @foreach ($stockItems as $item)
                                    <option value="{{ $item->id }}">{{ $item->nama_barang }} ({{ $item->stok_saat_ini }} {{ $item->satuan }})</option>
                                @endforeach
                            </select>
                            <div class="flex items-center gap-1 rounded-full bg-white px-1 shadow-sm">
                                <button type="button" wire:click="decMaterial({{ $i }})" class="flex h-7 w-7 items-center justify-center rounded-full text-blue-600">
                                    <x-heroicon-o-minus class="h-4 w-4" />
                                </button>
                                <span class="w-5 text-center text-sm font-semibold">{{ $material['jumlah'] }}</span>
                                <button type="button" wire:click="incMaterial({{ $i }})" class="flex h-7 w-7 items-center justify-center rounded-full text-blue-600">
                                    <x-heroicon-o-plus class="h-4 w-4" />
                                </button>
                            </div>
                            <button type="button" wire:click="hapusMaterial({{ $i }})" class="text-red-400">
                                <x-heroicon-o-x-mark class="h-5 w-5" />
                            </button>
                        </div>
                    @endforeach
                </div>
                <button type="button" wire:click="tambahMaterial" class="mt-2 flex items-center gap-1 text-sm font-semibold text-blue-600">
                    <x-heroicon-o-plus-circle class="h-4 w-4" /> Tambah material
                </button>
            </div>

            {{-- Foto per baris layanan (dev-plan/13 §3): tiap baris
                 layanan punya slot fotonya sendiri sesuai kategori — satu
                 grup foto per baris (1 AC = 1 grup). Ini SATU-SATUNYA
                 dokumentasi foto yang dipakai (tampil di resi). Sistem lama
                 "Foto per Layanan" (order_photos) sudah dihapus agar tidak
                 dobel isi. --}}
            @if ($order->orderItems->isNotEmpty())
                <div>
                    <label class="mb-2 block text-sm font-semibold text-gray-700">Foto per Layanan <span class="font-normal text-gray-400">(yang ditandai "Wajib" harus dilengkapi sebelum order berikutnya, JPG/PNG maks 5 MB)</span></label>
                    <div class="space-y-2">
                        @foreach ($order->orderItems as $item)
                            @continue($item->dibatalkan())
                            @php
                                $isExpanded = $expandedItems[$item->id] ?? true;
                                $status = $itemPhotoStatus[$item->id] ?? ['isLengkap' => true, 'uploadedCount' => 0, 'totalSlots' => 0];
                                $fotoLengkap = $status['isLengkap'];
                                $uploadedCount = $status['uploadedCount'];
                                $totalSlots = $status['totalSlots'];
                            @endphp
                            <div class="rounded-xl bg-gray-50 overflow-hidden shadow-sm ring-1 ring-gray-100">
                                {{-- Header dengan toggle button dan status --}}
                                <button
                                    type="button"
                                    wire:click="toggleItemExpanded({{ $item->id }})"
                                    class="w-full flex items-center justify-between gap-2 p-3 text-left hover:bg-gray-100 transition"
                                >
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-semibold text-gray-700">
                                            {{ $item->nama_layanan }}
                                            @if ($item->acUnit)
                                                <span class="font-normal text-gray-400">— {{ $item->acUnit->labelTampil() }}</span>
                                            @endif
                                        </p>
                                        @if (isset($itemFotoPerUnit[$item->id]))
                                            <p class="mt-0.5 text-xs text-gray-500">Foto diunggah per unit</p>
                                        @else
                                            <p class="mt-0.5 text-xs text-gray-500">{{ $uploadedCount }}/{{ $totalSlots }} foto terupload</p>
                                        @endif
                                    </div>

                                    <div class="flex items-center gap-2 shrink-0">
                                        {{-- Status indicator --}}
                                        @if (isset($itemFotoPerUnit[$item->id]))
                                            <span class="flex items-center justify-center text-blue-500">
                                                <x-heroicon-o-information-circle class="h-5 w-5" />
                                            </span>
                                        @elseif ($fotoLengkap)
                                            <span class="flex items-center justify-center text-emerald-600">
                                                <x-heroicon-o-check-circle class="h-5 w-5" />
                                            </span>
                                        @else
                                            <span class="flex items-center justify-center text-amber-600">
                                                <x-heroicon-o-exclamation-circle class="h-5 w-5" />
                                            </span>
                                        @endif

                                        {{-- Chevron icon --}}
                                        <div class="transition-transform" :class="{'rotate-180': {{ $isExpanded ? 'true' : 'false' }}}">
                                            <x-heroicon-o-chevron-down class="h-5 w-5 text-gray-400" />
                                        </div>
                                    </div>
                                </button>

                                {{-- Content area (collapsible) --}}
                                @if ($isExpanded && isset($itemFotoPerUnit[$item->id]))
                                    {{-- Fase 4b: baris jumlah > 1 — foto menempel ke tiap unit, bukan ke baris. --}}
                                    <div class="border-t border-gray-100 p-3 text-xs text-gray-500">
                                        Layanan ini {{ $item->jumlah }} unit. Foto diunggah per unit di bagian
                                        <a href="#keterangan-unit" class="font-semibold text-blue-600">Keterangan Unit</a>
                                        (buka accordion Unit 1, 2, …).
                                    </div>
                                @elseif ($isExpanded)
                                    <div class="border-t border-gray-100 p-3">
                                        <div class="grid grid-cols-2 gap-2">
                                            @foreach ($fotoSlots[$item->id] ?? [] as $slotKey => $slotLabel)
                                                <div x-data="photoUpload('fotoKategori.{{ $item->id }}.{{ $slotKey }}', {{ $order->id }})">
                                                    <button
                                                        type="button"
                                                        @click="openDialog()"
                                                        class="relative flex h-28 w-full flex-col items-center justify-center overflow-hidden rounded-lg border-2 border-dashed border-gray-300 bg-white text-center text-gray-400 transition hover:border-blue-400 hover:bg-blue-50"
                                                    >
                                                        <template x-if="!preview">
                                                            <div class="flex flex-col items-center">
                                                                <x-heroicon-o-camera class="h-5 w-5" />
                                                                <span class="mt-0.5 px-1 text-[11px]">
                                                                    {{ $slotLabel }}
                                                                    @if (in_array($slotKey, $fotoSlotsWajib[$item->id] ?? [], true))
                                                                        <span class="text-rose-500">*Wajib</span>
                                                                    @elseif (in_array($slotKey, $this->fotoSlotsDianjurkan[$item->id] ?? [], true))
                                                                        <span class="font-semibold text-amber-600">★ Dianjurkan</span>
                                                                    @endif
                                                                </span>
                                                            </div>
                                                        </template>
                                                        <img x-show="preview" :src="preview" alt="Pratinjau {{ $slotLabel }}"
                                                            class="absolute inset-0 h-full w-full object-cover">
                                                        <span x-show="preview" x-cloak
                                                            class="absolute inset-x-1 bottom-1 truncate rounded bg-black/60 px-1.5 py-0.5 text-center text-[9px] leading-tight text-white">
                                                            {{ $slotLabel }}
                                                            @if (in_array($slotKey, $fotoSlotsWajib[$item->id] ?? [], true))
                                                                <span class="text-rose-300">* Wajib</span>
                                                            @endif
                                                        </span>
                                                    </button>

                                                    {{-- Dialog Pilihan --}}
                                                    <div x-show="showDialog" x-cloak
                                                        class="fixed inset-0 z-50 flex items-end bg-black/40 transition"
                                                        @click="showDialog = false"
                                                    >
                                                        <div class="w-full rounded-t-2xl bg-white shadow-xl" @click.stop>
                                                            <div class="border-b border-gray-100 px-4 py-3">
                                                                <h3 class="text-sm font-bold text-gray-900">{{ $slotLabel }}</h3>
                                                                <p class="mt-0.5 text-xs text-gray-500">Pilih sumber foto</p>
                                                            </div>
                                                            <div class="space-y-2 p-4">
                                                                <button type="button" @click="openCamera()"
                                                                    class="flex w-full items-center gap-3 rounded-xl bg-blue-50 px-4 py-3 text-left font-medium text-blue-700 active:bg-blue-100">
                                                                    <x-heroicon-o-camera class="h-5 w-5 shrink-0" />
                                                                    <div>
                                                                        <p class="font-semibold">Buka Kamera</p>
                                                                        <p class="text-xs text-blue-600">Ambil foto langsung</p>
                                                                    </div>
                                                                </button>
                                                                <button type="button" @click="openGallery()"
                                                                    class="flex w-full items-center gap-3 rounded-xl bg-green-50 px-4 py-3 text-left font-medium text-green-700 active:bg-green-100">
                                                                    <x-heroicon-o-photo class="h-5 w-5 shrink-0" />
                                                                    <div>
                                                                        <p class="font-semibold">Pilih dari Gallery</p>
                                                                        <p class="text-xs text-green-600">Dari galeri perangkat</p>
                                                                    </div>
                                                                </button>
                                                            </div>
                                                            <div class="border-t border-gray-100 p-4">
                                                                <button type="button" @click="showDialog = false"
                                                                    class="w-full rounded-xl bg-gray-100 py-2.5 font-semibold text-gray-600 active:bg-gray-200">
                                                                    Batal
                                                                </button>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    {{-- Loading & Error --}}
                                                    <div x-show="uploading" x-cloak class="mt-1 flex items-center gap-1 text-[10px] text-blue-600">
                                                        <x-heroicon-o-arrow-path class="h-3 w-3 animate-spin" />
                                                        Mengunggah<span x-show="progress > 0" x-text="' ('+progress+'%)'"></span>
                                                    </div>
                                                    <p x-show="error" x-text="error" class="mt-1 text-[10px] font-medium text-rose-600"></p>
                                                </div>
                                                @error('fotoKategori.'.$item->id.'.'.$slotKey)
                                                    <p class="col-span-2 text-xs text-red-600">{{ $message }}</p>
                                                @enderror
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div>
                <label class="mb-2 block text-sm font-semibold text-gray-700">Sertakan Foto <span class="font-normal text-gray-400">(opsional, JPG/PNG maks 5 MB)</span></label>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <x-photo-upload-dialog
                            fieldName="fotoSebelum"
                            label="Foto Sebelum"
                            orderId="{{ $order->id }}"
                        />
                    </div>
                    <div>
                        <x-photo-upload-dialog
                            fieldName="fotoSesudah"
                            label="Foto Sesudah"
                            orderId="{{ $order->id }}"
                        />
                    </div>
                </div>
                @error('fotoSebelum') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                @error('fotoSesudah') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                <p class="mt-2 text-xs text-gray-400">
                    Foto langsung tersimpan saat dipilih — aman dari logout/error.
                </p>
            </div>

            <label class="flex items-center gap-2 rounded-xl bg-gray-50 p-3 text-sm font-medium text-gray-700">
                <input type="checkbox" wire:model="butuhFollowup" class="rounded border-gray-300 text-blue-600">
                Perlu follow-up (mis. sparepart kurang)
            </label>

            <label class="flex items-center gap-2 rounded-xl bg-gray-50 p-3 text-sm font-medium text-gray-700">
                <input type="checkbox" wire:model="isKlaim" class="rounded border-gray-300 text-blue-600">
                Ini pekerjaan klaim/garansi (tidak ditagih)
            </label>

            <button type="submit" wire:loading.attr="disabled" x-data
                x-bind:disabled="($store.fotoUpload?.inFlight ?? 0) > 0"
                x-bind:class="($store.fotoUpload?.inFlight ?? 0) > 0 ? 'opacity-60' : ''"
                class="w-full rounded-full bg-blue-600 py-3 font-bold text-white shadow-md shadow-blue-200 active:bg-blue-700">
                <span wire:loading.remove class="inline-flex items-center justify-center gap-1.5">
                    <span x-show="($store.fotoUpload?.inFlight ?? 0) === 0">Konfirmasi Selesai</span>
                    <span x-show="($store.fotoUpload?.inFlight ?? 0) > 0" x-cloak>Menunggu foto selesai diunggah…</span>
                </span>
                <span wire:loading class="inline-flex items-center justify-center gap-2">
                    <x-heroicon-o-arrow-path class="h-5 w-5 animate-spin" /> Menyimpan…
                </span>
            </button>
        </form>
    @endif

    {{-- Ganti foto sebelum/sesudah laporan yang SUDAH tersubmit (mis. hasilnya
         ternyata blur setelah dicek admin). Bekerja pada laporan terakhir. --}}
    @if (in_array($order->status, [$orderStatus::Selesai, $orderStatus::ButuhFollowup])
        && $this->laporanTerakhir
        && (filled($this->laporanTerakhir->foto_sebelum) || filled($this->laporanTerakhir->foto_sesudah)))
        <div class="space-y-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-gray-100">
            <h2 class="flex items-center gap-2 font-bold text-gray-900">
                <x-heroicon-o-photo class="h-5 w-5 text-blue-600" /> Perbarui Foto Laporan
            </h2>
            <p class="text-xs text-gray-400">Foto baru langsung menimpa foto pada laporan terakhir &amp; tampil di resi customer.</p>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    @if (filled($this->laporanTerakhir->foto_sebelum))
                        <img src="{{ asset('storage/'.ltrim($this->laporanTerakhir->foto_sebelum, '/')) }}"
                            alt="Foto sebelum pengerjaan {{ $order->customer->nama }}"
                            class="h-44 w-full rounded-xl object-cover ring-1 ring-gray-100">
                    @else
                        <div class="flex h-44 w-full items-center justify-center rounded-xl bg-gray-50 text-xs text-gray-400 ring-1 ring-gray-100">Belum ada foto sebelum</div>
                    @endif
                    <div class="mt-2">
                        <x-photo-upload-dialog
                            fieldName="fotoSebelumBaru"
                            label="Ganti Foto Sebelum"
                            orderId="{{ $order->id }}"
                            height="h-32"
                        />
                    </div>
                    @error('fotoSebelumBaru') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    @if (filled($this->laporanTerakhir->foto_sesudah))
                        <img src="{{ asset('storage/'.ltrim($this->laporanTerakhir->foto_sesudah, '/')) }}"
                            alt="Foto sesudah pengerjaan {{ $order->customer->nama }}"
                            class="h-44 w-full rounded-xl object-cover ring-1 ring-gray-100">
                    @else
                        <div class="flex h-44 w-full items-center justify-center rounded-xl bg-gray-50 text-xs text-gray-400 ring-1 ring-gray-100">Belum ada foto sesudah</div>
                    @endif
                    <div class="mt-2">
                        <x-photo-upload-dialog
                            fieldName="fotoSesudahBaru"
                            label="Ganti Foto Sesudah"
                            orderId="{{ $order->id }}"
                            height="h-32"
                        />
                    </div>
                    @error('fotoSesudahBaru') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
            <button type="button" wire:loading.attr="disabled" x-data
                @click="($store.fotoUpload?.inFlight ?? 0) > 0 ? null : $wire.simpanPerbaikanFoto()"
                x-bind:disabled="($store.fotoUpload?.inFlight ?? 0) > 0"
                x-bind:class="($store.fotoUpload?.inFlight ?? 0) > 0 ? 'opacity-60' : ''"
                class="w-full rounded-full bg-blue-600 py-3 font-bold text-white shadow-md shadow-blue-200 active:bg-blue-700">
                <span wire:loading.remove>Simpan Foto</span>
                <span wire:loading class="inline-flex items-center justify-center gap-2">
                    <x-heroicon-o-arrow-path class="h-5 w-5 animate-spin" /> Menyimpan…
                </span>
            </button>
        </div>
    @endif

    {{-- Revisi 14 Nov 2026 poin 13: dokumentasi video (galeri atau rekam langsung). --}}
    @if ($order->status !== $orderStatus::Batal)
        <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-gray-100">
            <p class="flex items-center gap-2 font-bold text-gray-900">
                <x-heroicon-o-video-camera class="h-5 w-5 text-blue-500" /> Dokumentasi Video
            </p>
            @if (session('video_status'))
                <p class="mt-2 rounded-lg bg-green-50 p-2 text-xs font-medium text-green-700">{{ session('video_status') }}</p>
            @endif
            @if (session('video_error') || $errors->has('video'))
                <p class="mt-2 rounded-lg bg-red-50 p-2 text-xs font-medium text-red-700">{{ session('video_error') ?? $errors->first('video') }}</p>
            @endif

            @foreach ($order->videos as $video)
                <div class="mt-3 rounded-xl bg-gray-50 p-2">
                    <video src="{{ $video->url() }}" controls preload="metadata" class="w-full rounded-lg"></video>
                    <div class="mt-1 flex items-center justify-between gap-2 text-xs text-gray-500">
                        <span class="truncate">{{ $video->keterangan ?: $video->nama_asli }} · {{ $video->created_at?->format('d M H:i') }}</span>
                        @if ((int) $video->user_id === (int) auth()->id() && ! $order->sudahDitutup())
                            <form method="POST" action="{{ route('teknisi.video.destroy', ['order' => $order->id, 'video' => $video->id]) }}"
                                onsubmit="return confirm('Hapus video ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="font-semibold text-red-600">Hapus</button>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach

            <form method="POST" action="{{ route('teknisi.video.store', ['order' => $order->id]) }}" enctype="multipart/form-data" class="mt-3 space-y-2">
                @csrf
                {{-- accept="video/*": HP menawarkan rekam langsung atau pilih dari galeri. --}}
                <input type="file" name="video" accept="video/mp4,video/quicktime,video/webm,video/3gpp,video/*" required
                    class="block w-full text-sm text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:font-semibold file:text-blue-700">
                <input type="text" name="keterangan" maxlength="255" placeholder="Keterangan (opsional)"
                    class="block w-full rounded-lg border border-gray-200 px-3 py-2 text-sm">
                <button type="submit" class="w-full rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-bold text-white active:bg-blue-700">
                    Unggah Video
                </button>
                <p class="text-[11px] text-gray-400">Format MP4/MOV/WEBM/3GP, maks {{ config('video.maks_mb') }} MB.</p>
            </form>
        </div>
    @endif

    @if ($order->status === $orderStatus::Selesai)
        <div class="rounded-2xl bg-emerald-50 p-4 ring-1 ring-emerald-100">
            <p class="flex items-center gap-2 font-bold text-emerald-700">
                <x-heroicon-o-check-circle class="h-5 w-5" /> Order ini sudah selesai.
            </p>
            @foreach ($order->workReports->sortByDesc('id') as $report)
                <div class="mt-2 border-t border-emerald-100 pt-2 text-sm text-emerald-900/70">
                    <p>{{ $report->catatan_pengerjaan }}</p>
                </div>
            @endforeach
        </div>
    @endif

    {{-- dev-plan/17, B63 (revisi): laporan bisa disubmit walau foto wajib
         belum lengkap (supaya pembayaran tidak tertahan) — tapi teknisi
         tidak bisa berangkat ke order berikutnya sebelum ini dilengkapi. --}}
    @if (! empty($this->fotoWajibKurang))
        @php
            // Foto per unit (Fase 4b) tidak diunggah di sini — tautkan ke accordion unitnya.
            $kurangFoto = collect($this->fotoWajibKurang)->where('jenis', 'foto')->whereNull('unit_report_id');
            $kurangKeterangan = collect($this->fotoWajibKurang)->filter(fn ($k) => $k['jenis'] === 'keterangan' || isset($k['unit_report_id']));
        @endphp
        {{-- @submit dicek SAAT tombol ditekan: kalau masih ada foto yang
             diunggah, submit dibatalkan supaya foto yang belum selesai
             tidak hilang. --}}
        <form x-data id="lengkapi-foto"
            @submit.prevent="($store.fotoUpload?.inFlight ?? 0) > 0 ? null : $wire.lengkapiFotoWajib()"
            class="rounded-2xl bg-amber-50 p-4 ring-1 ring-amber-200">
            <p class="flex items-center gap-2 text-sm font-bold text-amber-800">
                <x-heroicon-o-exclamation-triangle class="h-5 w-5" /> {{ $kurangKeterangan->isNotEmpty() ? 'Lengkapi Foto & Keterangan Wajib' : 'Lengkapi Foto Wajib' }}
            </p>
            <p class="mt-1 text-xs text-amber-700">
                Laporan sudah tersimpan, tapi masih ada foto atau keterangan wajib yang belum diisi. Anda tidak bisa
                berangkat ke order berikutnya sampai ini dilengkapi.
            </p>
            @if ($kurangKeterangan->isNotEmpty())
                <div class="mt-3 space-y-1">
                    @foreach ($kurangKeterangan as $ket)
                        <button type="button" wire:click="bukaUnit({{ $ket['unit_no'] }})"
                            @click="document.getElementById('unit-{{ $ket['unit_no'] }}')?.scrollIntoView({ behavior: 'smooth', block: 'center' })"
                            class="flex w-full items-center justify-between rounded-lg bg-white px-3 py-2 text-left text-xs font-semibold text-amber-800 ring-1 ring-amber-200">
                            <span>{{ $ket['label'] }}@if ($ket['jenis'] === 'keterangan') <span class="font-normal text-amber-600">({{ $ket['order_item']->nama_layanan }})</span>@endif</span>
                            <span class="text-amber-600">Isi →</span>
                        </button>
                    @endforeach
                </div>
            @endif
            <div class="mt-3 grid grid-cols-2 gap-2">
                @foreach ($kurangFoto as $kurang)
                    <div x-data="photoUpload('fotoLengkapi.{{ $kurang['order_item']->id }}.{{ $kurang['kode_slot'] }}', {{ $order->id }})">
                        <button
                            type="button"
                            @click="openDialog()"
                            class="relative flex h-28 w-full flex-col items-center justify-center overflow-hidden rounded-lg border-2 border-dashed border-amber-300 bg-white text-center text-amber-500 transition hover:border-amber-400 hover:bg-amber-50"
                        >
                            <template x-if="!preview">
                                <div class="flex flex-col items-center">
                                    <x-heroicon-o-camera class="h-5 w-5" />
                                    <span class="mt-0.5 px-1 text-[11px]">{{ $kurang['label'] }}</span>
                                </div>
                            </template>
                            <img x-show="preview" :src="preview" alt="Pratinjau {{ $kurang['label'] }}"
                                class="absolute inset-0 h-full w-full object-cover">
                            <span x-show="preview" x-cloak
                                class="absolute inset-x-1 bottom-1 truncate rounded bg-black/60 px-1.5 py-0.5 text-center text-[9px] leading-tight text-white">{{ $kurang['label'] }}</span>
                        </button>

                        {{-- Dialog Pilihan --}}
                        <div x-show="showDialog" x-cloak
                            class="fixed inset-0 z-50 flex items-end bg-black/40 transition"
                            @click="showDialog = false"
                        >
                            <div class="w-full rounded-t-2xl bg-white shadow-xl" @click.stop>
                                <div class="border-b border-gray-100 px-4 py-3">
                                    <h3 class="text-sm font-bold text-gray-900">{{ $kurang['label'] }}</h3>
                                    <p class="mt-0.5 text-xs text-gray-500">Pilih sumber foto</p>
                                </div>
                                <div class="space-y-2 p-4">
                                    <button type="button" @click="openCamera()"
                                        class="flex w-full items-center gap-3 rounded-xl bg-blue-50 px-4 py-3 text-left font-medium text-blue-700 active:bg-blue-100">
                                        <x-heroicon-o-camera class="h-5 w-5 shrink-0" />
                                        <div>
                                            <p class="font-semibold">Buka Kamera</p>
                                            <p class="text-xs text-blue-600">Ambil foto langsung</p>
                                        </div>
                                    </button>
                                    <button type="button" @click="openGallery()"
                                        class="flex w-full items-center gap-3 rounded-xl bg-green-50 px-4 py-3 text-left font-medium text-green-700 active:bg-green-100">
                                        <x-heroicon-o-photo class="h-5 w-5 shrink-0" />
                                        <div>
                                            <p class="font-semibold">Pilih dari Gallery</p>
                                            <p class="text-xs text-green-600">Dari galeri perangkat</p>
                                        </div>
                                    </button>
                                </div>
                                <div class="border-t border-gray-100 p-4">
                                    <button type="button" @click="showDialog = false"
                                        class="w-full rounded-xl bg-gray-100 py-2.5 font-semibold text-gray-600 active:bg-gray-200">
                                        Batal
                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- Loading & Error --}}
                        <div x-show="uploading" x-cloak class="mt-1 flex items-center gap-1 text-[10px] text-amber-600">
                            <x-heroicon-o-arrow-path class="h-3 w-3 animate-spin" />
                            Mengunggah<span x-show="progress > 0" x-text="' ('+progress+'%)'"></span>
                        </div>
                        <p x-show="error" x-text="error" class="mt-1 text-[10px] font-medium text-rose-600"></p>
                    </div>
                    @error('fotoLengkapi.'.$kurang['order_item']->id.'.'.$kurang['kode_slot'])
                        <p class="col-span-2 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                @endforeach
            </div>
            @if ($kurangFoto->isNotEmpty())
                <button type="submit" wire:loading.attr="disabled" x-data
                    x-bind:disabled="($store.fotoUpload?.inFlight ?? 0) > 0"
                    x-bind:class="($store.fotoUpload?.inFlight ?? 0) > 0 ? 'opacity-60' : ''"
                    class="mt-3 w-full rounded-full bg-amber-600 py-2.5 text-sm font-bold text-white active:bg-amber-700">
                    <span wire:loading.remove>Simpan Foto</span>
                    <span wire:loading class="inline-flex items-center justify-center gap-1.5">
                        <x-heroicon-o-arrow-path class="h-4 w-4 animate-spin" /> Menyimpan…
                    </span>
                </button>
            @endif
        </form>
    @endif

    {{-- Layar sukses setelah slider "Selesaikan Order" (B32) --}}
    @if (session('order_ditutup'))
        <div class="rounded-2xl bg-emerald-600 p-5 text-center text-white shadow-lg shadow-emerald-200">
            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-white/20">
                <x-heroicon-o-check-circle class="h-7 w-7" />
            </span>
            <p class="mt-2 text-lg font-extrabold">Order selesai!</p>
            <p class="mt-1 text-sm text-emerald-100">
                Metode pembayaran terkunci{{ $metodeLabel ? ' ('.$metodeLabel.')' : '' }} — order tercatat ditutup.
            </p>
            <a href="{{ \App\Support\Url::absolute('teknisi.jadwal') }}" wire:navigate
                class="mt-4 inline-flex items-center gap-1.5 rounded-full bg-white px-5 py-2.5 text-sm font-bold text-emerald-700 active:bg-emerald-50">
                <x-heroicon-o-chevron-left class="h-4 w-4" /> Kembali ke Jadwal Saya
            </a>
        </div>
    @endif

    {{-- ===== Info Pembayaran + Galeri (B13b/B14a/B18a) ===== --}}
    @if (in_array($order->status, [$orderStatus::Selesai, $orderStatus::ButuhFollowup]))
        <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-gray-100">
            <div class="flex items-center gap-2 border-b border-gray-100 bg-gradient-to-r from-sky-50 to-blue-50/40 px-4 py-3">
                <x-heroicon-o-credit-card class="h-5 w-5 text-blue-600" />
                <h2 class="text-sm font-extrabold text-gray-900">Info Pembayaran</h2>
                <span class="ml-auto inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-bold leading-none {{ $badgeBayar[1] }}">
                    <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                    {{ $badgeBayar[0] }}
                </span>
            </div>

            <div class="space-y-4 p-4">
                @if ($isLunas)
                    <div class="flex items-center gap-3 rounded-xl bg-emerald-50 p-3 ring-1 ring-emerald-100">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                            <x-heroicon-o-check-circle class="h-6 w-6" />
                        </span>
                        <div>
                            <p class="text-sm font-bold text-emerald-800">Pembayaran lunas</p>
                            <p class="text-xs text-emerald-700">
                                Total dibayar <span class="font-extrabold">{{ $fmtRp($jumlahDibayar) }}</span>
                            </p>
                        </div>
                    </div>
                @else
                    {{-- Ringkasan tagihan --}}
                    <div class="flex items-center justify-between rounded-xl bg-gray-50 px-3 py-2.5 text-sm ring-1 ring-gray-100">
                        <span class="font-medium text-gray-500">Total Tagihan</span>
                        <span class="font-extrabold text-gray-900">{{ $fmtRp($totalTagihan) }}</span>
                    </div>
                    @if ($jumlahDibayar > 0)
                        <div class="-mt-1 space-y-0.5 px-1 text-xs text-gray-500">
                            <p>Sudah dibayar: <b class="text-gray-700">{{ $fmtRp($jumlahDibayar) }}</b></p>
                            <p>Sisa tagihan: <b class="text-amber-600">{{ $fmtRp($sisaTagihan) }}</b></p>
                        </div>
                    @endif

                    {{-- (0) Lapor bayar (dev-plan/revisiteknisi Poin 6): sinyal ke Admin. --}}
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl bg-blue-50 p-3 ring-1 ring-blue-100">
                        <input type="checkbox" wire:model.live="customerSudahBayar"
                            class="mt-0.5 h-5 w-5 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                        <span>
                            <span class="block text-sm font-bold text-blue-900">Customer sudah bayar</span>
                            <span class="block text-xs text-blue-700">Tandai bila customer sudah membayar — admin akan mencatat pembayarannya.</span>
                        </span>
                    </label>

                    {{-- (1) Metode yang dipilih customer --}}
                    <div>
                        <p class="text-sm font-bold text-gray-800">Metode yang dipilih customer</p>

                        @if ($order->sudahDitutup())
                            {{-- B32: terkunci setelah slider "Selesaikan Order". --}}
                            <div class="mt-2 flex items-center gap-3 rounded-xl bg-emerald-50 px-3 py-2.5 ring-1 ring-emerald-100">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                                    <x-heroicon-o-lock-closed class="h-5 w-5" />
                                </span>
                                <div>
                                    <p class="text-sm font-extrabold text-emerald-800">{{ $metodeLabel ?? '—' }}</p>
                                    <p class="text-[11px] font-medium text-emerald-600">Terkunci — order sudah ditutup teknisi.</p>
                                </div>
                            </div>
                        @else
                            <p class="mt-0.5 text-xs text-gray-400">Tanda bantu utk Admin — pencatatan resminya tetap oleh Admin/Finance.</p>
                            <div class="mt-2 grid grid-cols-4 gap-2">
                                @foreach ($opsiMetode as $opsi)
                                    @php $aktif = $metodeDipilih === $opsi['value']; @endphp
                                    <button type="button" wire:click="pilihMetode('{{ $opsi['value'] }}')"
                                        class="rounded-xl border px-1 py-2 text-xs font-bold transition {{ $aktif
                                            ? 'border-blue-600 bg-blue-600 text-white shadow-md shadow-blue-200'
                                            : 'border-gray-200 bg-white text-gray-500 active:bg-gray-50' }}">
                                        {{ $opsi['label'] }}
                                    </button>
                                @endforeach
                            </div>
                            @if ($metodeDipilih)
                                <button type="button" wire:click="pilihMetode()"
                                    class="mt-2 inline-flex items-center gap-1 text-xs font-semibold text-red-500">
                                    <x-heroicon-o-x-mark class="h-3.5 w-3.5" /> Hapus pilihan
                                </button>
                            @endif
                        @endif
                    </div>

                    {{-- (1b) Bukti Pembayaran (B-bukti-bayar): wajib utk rumahan,
                         opsional utk instansi — di-set admin di form Order. --}}
                    @php
                        $wajibBukti = $order->jenis_pelanggan?->value !== 'company';
                        $buktiUrl = $order->bukti_pembayaran ? asset('storage/'.ltrim($order->bukti_pembayaran, '/')) : null;
                    @endphp
                    <div class="border-t border-gray-100 pt-4">
                        <p class="text-sm font-bold text-gray-800">
                            Bukti Pembayaran
                            @if ($wajibBukti)
                                <span class="text-red-500">*wajib</span>
                            @else
                                <span class="text-xs font-normal text-gray-400">(opsional utk instansi)</span>
                            @endif
                        </p>

                        @if ($order->sudahDitutup())
                            @if ($buktiUrl)
                                <img src="{{ $buktiUrl }}" alt="Bukti pembayaran order {{ $order->id }}"
                                    class="mt-2 h-40 w-full rounded-xl object-cover ring-1 ring-gray-100">
                            @else
                                <p class="mt-1 text-xs text-gray-400">Tidak ada bukti pembayaran diunggah.</p>
                            @endif
                        @else
                            @if ($buktiUrl)
                                <img src="{{ $buktiUrl }}" alt="Bukti pembayaran order {{ $order->id }}"
                                    class="mt-2 h-40 w-full rounded-xl object-cover ring-1 ring-gray-100">
                                <p class="mt-1 text-xs text-gray-400">Pilih file baru di bawah untuk mengganti.</p>
                            @endif
                            <div class="mt-2">
                                <x-photo-upload-dialog
                                    fieldName="buktiPembayaran"
                                    label="Upload Bukti Pembayaran"
                                    orderId="{{ $order->id }}"
                                    height="h-32"
                                    showRemoveBtn="false"
                                />
                            </div>
                            <div class="mt-2">
                                <button type="button" wire:click="uploadBuktiPembayaran" wire:loading.attr="disabled" wire:target="uploadBuktiPembayaran"
                                    class="w-full rounded-lg bg-blue-600 px-3 py-2 text-xs font-bold text-white active:bg-blue-700 disabled:opacity-60">
                                    Simpan
                                </button>
                            </div>
                            @error('buktiPembayaran') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        @endif
                    </div>

                    {{-- (2) Channel aktif QRIS/rekening --}}
                    @if ($paymentChannels->isNotEmpty())
                        <p class="text-sm font-bold text-gray-800">Bayar Pakai QRIS / Rekening</p>
                    @endif
                    <div class="space-y-3">
                        @forelse ($paymentChannels as $channel)
                            <div class="overflow-hidden rounded-xl ring-1 ring-gray-200">
                                @if ($channel->jenis->value === 'qris')
                                    @if ($channel->gambar)
                                        <div class="bg-white p-4 pb-0" x-data="{ buka: false, besar: false }" x-on:keydown.escape.window="buka = false; besar = false">
                                            <button type="button" x-on:click="buka = true" class="relative mx-auto block" aria-label="Perbesar QRIS {{ $channel->nama }}">
                                                <img src="{{ asset('storage/'.ltrim($channel->gambar, '/')) }}"
                                                    alt="Kode QR {{ $channel->nama }} untuk pembayaran"
                                                    class="mx-auto h-44 w-44 rounded-lg object-contain">
                                                <span class="absolute bottom-1 right-1 rounded-full bg-black/60 px-2 py-0.5 text-[10px] font-semibold text-white">Perbesar</span>
                                            </button>
                                            <template x-teleport="body">
                                                <div x-show="buka" x-cloak x-transition.opacity class="fixed inset-0 z-[100] flex flex-col bg-black/90"
                                                    x-on:click.self="buka = false; besar = false">
                                                    <div class="flex items-center justify-between p-3 text-white">
                                                        <p class="truncate text-sm font-bold">{{ $channel->nama }}</p>
                                                        <button type="button" x-on:click="buka = false; besar = false" class="rounded-full bg-white/20 px-3 py-1 text-sm font-bold">Tutup</button>
                                                    </div>
                                                    <div class="flex-1 overflow-auto p-3" x-on:click.self="buka = false; besar = false">
                                                        <img src="{{ asset('storage/'.ltrim($channel->gambar, '/')) }}"
                                                            alt="Kode QR {{ $channel->nama }} (diperbesar)"
                                                            x-on:click="besar = ! besar"
                                                            :class="besar ? 'w-[200%] max-w-none cursor-zoom-out' : 'mx-auto max-h-full w-full max-w-lg cursor-zoom-in'"
                                                            class="rounded-lg bg-white object-contain p-2">
                                                    </div>
                                                    <p class="p-2 text-center text-xs text-white/70" x-text="besar ? 'Ketuk gambar untuk memperkecil' : 'Ketuk gambar untuk memperbesar'"></p>
                                                </div>
                                            </template>
                                        </div>
                                    @endif
                                    <div class="flex items-center gap-2 p-3 {{ $channel->gambar ? 'border-t border-gray-100' : '' }}">
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                                            <x-heroicon-o-qr-code class="h-5 w-5" />
                                        </span>
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-bold text-gray-900">{{ $channel->nama }}</p>
                                            @if ($channel->atas_nama)
                                                <p class="text-xs text-gray-500">a.n. {{ $channel->atas_nama }}</p>
                                            @endif
                                        </div>
                                    </div>
                                @else
                                    <div class="flex items-center gap-2 p-3">
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-green-50 text-green-600">
                                            <x-heroicon-o-banknotes class="h-5 w-5" />
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-sm font-bold text-gray-900">{{ $channel->nama_bank ?: $channel->nama }}</p>
                                            <p class="truncate text-xs text-gray-500">
                                                @if ($channel->atas_nama)
                                                    a.n. {{ $channel->atas_nama }}
                                                @else
                                                    {{ $channel->nama }}
                                                @endif
                                            </p>
                                        </div>
                                    </div>
                                    <div class="flex items-center justify-between gap-2 border-t border-gray-100 bg-gray-50/60 px-3 py-2.5">
                                        <p class="select-all font-mono text-sm font-extrabold tracking-wide text-gray-900">{{ $channel->nomor_rekening }}</p>
                                        <button type="button"
                                            x-data="{ done: false }"
                                            x-on:click="const teks = '{{ $channel->nomor_rekening }}'; const lama = () => { const el = document.createElement('textarea'); el.value = teks; el.style.position = 'fixed'; el.style.opacity = '0'; document.body.appendChild(el); el.select(); try { document.execCommand('copy'); } catch (e) {} document.body.removeChild(el); }; if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(teks).then(() => { this.done = true; setTimeout(() => this.done = false, 1500); }).catch(lama); } else { lama(); } this.done = true; setTimeout(() => this.done = false, 1500);"
                                            class="flex h-9 shrink-0 items-center gap-1 rounded-full bg-blue-600 px-3 text-xs font-bold text-white active:bg-blue-700">
                                            <x-heroicon-o-clipboard-document class="h-4 w-4" />
                                            <span x-text="done ? 'Tersalin' : 'Salin'"></span>
                                        </button>
                                    </div>
                                @endif
                            </div>
                        @empty
                            <p class="rounded-xl bg-gray-50 px-3 py-3 text-center text-xs text-gray-400">
                                Belum ada channel pembayaran aktif yang disiapkan Admin.
                            </p>
                        @endforelse
                    </div>

                    {{-- (3) Tunai --}}
                    <div class="flex items-center gap-3 rounded-xl p-3 ring-1 ring-gray-200">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-green-50 text-green-600">
                            <x-heroicon-o-banknotes class="h-5 w-5" />
                        </span>
                        <div>
                            <p class="text-sm font-bold text-gray-900">Tunai</p>
                            <p class="text-xs text-gray-500">Bayar langsung ke teknisi yang bertugas.</p>
                        </div>
                    </div>

                @endif

                {{-- (4) Bagikan Resi — selalu tampil (juga setelah lunas), selama token resi ada. --}}
                @if ($resiUrl)
                        <div class="rounded-xl bg-blue-50/70 p-3 ring-1 ring-blue-100">
                            <p class="flex items-center gap-1.5 text-sm font-bold text-gray-800">
                                <x-heroicon-o-link class="h-4 w-4 text-blue-600" /> Bagikan Resi
                            </p>
                            <p class="mt-0.5 text-xs text-gray-500">Kirim link ini ke customer untuk rincian &amp; bukti pengerjaan.</p>
                            <div class="mt-2 flex items-center gap-2">
                                <code class="min-w-0 flex-1 truncate rounded-lg bg-white px-2 py-2 text-[11px] text-gray-600 ring-1 ring-gray-200">{{ $resiUrl }}</code>
                                <button type="button"
                                    x-data="{ done: false }"
                                    x-on:click="const teks = '{{ $resiUrl }}'; const lama = () => { const el = document.createElement('textarea'); el.value = teks; el.style.position = 'fixed'; el.style.opacity = '0'; document.body.appendChild(el); el.select(); try { document.execCommand('copy'); } catch (e) {} document.body.removeChild(el); }; if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(teks).then(() => { this.done = true; setTimeout(() => this.done = false, 1500); }).catch(lama); } else { lama(); } this.done = true; setTimeout(() => this.done = false, 1500);"
                                    class="flex h-9 shrink-0 items-center gap-1 rounded-full bg-blue-600 px-3 text-xs font-bold text-white active:bg-blue-700">
                                    <x-heroicon-o-clipboard-document class="h-4 w-4" />
                                    <span x-text="done ? 'Tersalin' : 'Salin'"></span>
                                </button>
                            </div>
                            <a href="{{ $resiUrl }}" target="_blank" rel="noopener"
                                class="mt-2 flex w-full items-center justify-center gap-1.5 rounded-xl bg-white py-2.5 text-sm font-bold text-blue-700 ring-1 ring-blue-200 active:bg-blue-50">
                                <x-heroicon-o-arrow-top-right-on-square class="h-4 w-4" /> Buka Resi
                            </a>
                        </div>
                    @endif
            </div>
        </div>

        @if ($order->metodeTunai())
            <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-gray-100">
                <h2 class="flex items-center gap-2 text-sm font-extrabold text-gray-900"><x-heroicon-o-banknotes class="h-5 w-5 text-green-600" /> Laporan Setoran Tunai</h2>
                @if ($handoverAktif)
                    <p class="mt-2 text-sm text-gray-700">Rp {{ number_format((float) $handoverAktif->nominal, 0, ',', '.') }} · diserahkan ke {{ $handoverAktif->diserahkan_ke }}</p>
                    <p class="mt-1 text-xs font-bold text-amber-700">{{ $handoverAktif->status->label() }}</p>
                @else
                    <p class="mt-1 text-xs text-gray-500">Setelah menerima pembayaran tunai, laporkan nominal, penerima, dan foto bukti setoran.</p>
                    <button type="button" wire:click="laporSetoran" class="mt-3 w-full rounded-xl bg-green-600 py-2.5 text-sm font-bold text-white">Laporkan Setoran</button>
                @endif
            </div>
        @endif

        {{-- Slider penutup order (B32): muncul setelah metode dipilih, sebelum lunas. --}}
        @if ($order->status === $orderStatus::Selesai && ! $isLunas && $metodeDipilih && ! $order->sudahDitutup())
            <x-teknisi-slider
                hint="Geser untuk menutup order — metode {{ $metodeLabel }} akan terkunci & tidak bisa diubah lagi."
                label="Selesaikan Order"
                action="tutupOrder"
            />
        @endif

        {{-- (5) Galeri Foto Pengerjaan (semua laporan, bukan hanya terakhir) --}}
        @if ($laporanFoto->isNotEmpty())
            <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-gray-100">
                <h2 class="flex items-center gap-2 text-sm font-extrabold text-gray-900">
                    <x-heroicon-o-camera class="h-5 w-5 text-blue-600" /> Foto Pengerjaan
                </h2>
                @foreach ($laporanFoto as $lp)
                    <div class="mt-3 border-t border-gray-100 pt-3 first:border-t-0 first:pt-0">
                        @if ($laporanFoto->count() > 1)
                            <p class="text-[11px] font-semibold uppercase tracking-wide text-gray-400">Laporan {{ \Illuminate\Support\Carbon::parse($lp['waktu'])->format('d M Y H:i') }}</p>
                        @endif
                        @if ($lp['catatan'])
                            <p class="mt-0.5 text-xs text-gray-500">{{ $lp['catatan'] }}</p>
                        @endif
                        <div class="mt-2 grid grid-cols-2 gap-3">
                            @foreach ($lp['fotos'] as $foto)
                                <figure>
                                    <img src="{{ asset('storage/'.ltrim($foto['path'], '/')) }}" alt="{{ $foto['label'] }} {{ $order->customer->nama }}"
                                        class="h-56 w-full rounded-xl object-cover ring-1 ring-gray-100" loading="lazy">
                                    <figcaption class="mt-1 text-center text-xs font-medium text-gray-400">{{ $foto['label'] }}</figcaption>

                                    @if (! empty($foto['id']))
                                        {{-- Cukup hapus; foto pengganti diupload ulang lewat
                                             blok "Lengkapi Foto Wajib" di atas. --}}
                                        <button type="button" wire:click="hapusFotoKategori({{ $foto['id'] }})"
                                            wire:confirm="Hapus foto ini? Anda harus foto ulang untuk melengkapinya."
                                            wire:loading.attr="disabled"
                                            class="mt-1.5 w-full rounded-lg bg-red-50 py-1.5 text-[11px] font-bold text-red-600 ring-1 ring-red-200 active:bg-red-100">
                                            Hapus
                                        </button>
                                    @endif
                                </figure>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    @endif

</div>
