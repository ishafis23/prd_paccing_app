@php
    $namaUsaha = app(\App\Services\BusinessInfoService::class)->namaUsaha();
    $area = implode(', ', \App\Models\MitraProfile::AREA);

    $benefit = [
        ['icon' => 'heroicon-o-inbox-arrow-down', 'judul' => 'Order datang dari kami', 'isi' => "Tidak perlu sibuk cari pelanggan. {$namaUsaha} yang memasarkan, menjadwalkan, dan mengurus customer — Anda fokus mengerjakan dengan rapi."],
        ['icon' => 'heroicon-o-clock', 'judul' => 'Atur waktu sendiri', 'isi' => 'Aktifkan "Siap menerima order" saat Anda luang. Tidak ada absen jam kerja seperti karyawan; komitmen berlaku pada order yang Anda terima.'],
        ['icon' => 'heroicon-o-banknotes', 'judul' => 'Penghasilan jelas di depan', 'isi' => 'Perkiraan bagian Anda tampil sebelum order diterima. Rincian per order — nilai jasa, bagian mitra, dan statusnya — bisa dipantau di aplikasi.'],
        ['icon' => 'heroicon-o-calendar-days', 'judul' => 'Pencairan terjadwal & tercatat', 'isi' => 'Bagi hasil dicairkan sesuai jadwal ke rekening Anda, lengkap dengan bukti transfer. Ada jalur untuk menanyakan selisih bila ada.'],
        ['icon' => 'heroicon-o-academic-cap', 'judul' => 'Training & SOP', 'isi' => 'Dapatkan standar kerja, materi keselamatan, contoh video, dan panduan aplikasi — supaya hasil kerja Anda makin dipercaya customer.'],
        ['icon' => 'heroicon-o-lifebuoy', 'judul' => 'Didukung admin & aplikasi', 'isi' => 'Jadwal, alamat, laporan foto per unit, dan bantuan teknis ada di satu aplikasi. Kondisi tidak aman? Hentikan sementara dan admin siap mengarahkan.'],
    ];

    $syarat = [
        'Berpengalaman mengerjakan AC (cuci, service, service kebocoran, atau instalasi)',
        'Menguasai jenis AC split, standing, cassette, dan/atau VRV',
        'Punya alat kerja sendiri sesuai keahlian',
        'Punya kendaraan sendiri untuk ke lokasi customer',
        "Berdomisili / siap melayani area {$area}",
        'Punya HP Android untuk aplikasi mitra',
        'Bersedia ikut training, SOP, dan uji kerja',
        'Memiliki KTP yang masih berlaku',
    ];

    $langkahGabung = [
        ['judul' => 'Daftar online', 'isi' => 'Isi formulir: data diri, pengalaman, alat, dan kendaraan. Siapkan foto KTP dan selfie.'],
        ['judul' => 'Seleksi & uji', 'isi' => 'Tim kami memeriksa berkas dan kompetensi teknis Anda, lalu menghubungi lewat WhatsApp.'],
        ['judul' => 'Training standar', 'isi' => 'Pelajari SOP, keselamatan kerja, standar layanan, aplikasi, dan cara dokumentasi.'],
        ['judul' => 'Uji kerja terbimbing', 'isi' => 'Kerjakan order nyata didampingi penilai kami untuk memastikan hasil sesuai standar.'],
        ['judul' => 'Mitra aktif', 'isi' => 'Lulus evaluasi dan menyetujui kesepakatan kemitraan — akses order dibuka sesuai kompetensi.'],
    ];

    $alurKerja = [
        ['icon' => 'heroicon-o-bell-alert', 'judul' => 'Terima tawaran', 'isi' => 'Jenis pekerjaan, jumlah unit, area, jadwal, dan perkiraan penghasilan tampil sebelum Anda memutuskan.'],
        ['icon' => 'heroicon-o-map-pin', 'judul' => 'Datang & periksa', 'isi' => 'Alamat lengkap terbuka setelah Anda menerima. Dokumentasikan kondisi awal; tambahan biaya disetujui lewat sistem.'],
        ['icon' => 'heroicon-o-wrench-screwdriver', 'judul' => 'Kerjakan sesuai SOP', 'isi' => 'Ikuti checklist layanan, uji fungsi, bersihkan lokasi, lalu unggah bukti per unit AC.'],
        ['icon' => 'heroicon-o-check-badge', 'judul' => 'Verifikasi & cair', 'isi' => 'Laporan diperiksa tim mutu, dikirim ke customer, lalu bagian Anda masuk jadwal pencairan.'],
    ];

    $faq = [
        ['t' => 'Apakah ada biaya untuk mendaftar?', 'j' => 'Tidak. Pendaftaran, seleksi, dan training tidak dipungut biaya. Waspadai pihak yang meminta transfer atas nama '.$namaUsaha.'.'],
        ['t' => 'Apakah saya menjadi karyawan?', 'j' => 'Tidak. Mitra bekerja dengan skema bagi hasil per order, memakai alat dan kendaraan sendiri, dan tidak terikat absensi jam kerja. Hak dan kewajiban kedua pihak dituangkan dalam kesepakatan kemitraan.'],
        ['t' => 'Bagaimana penghasilan dihitung?', 'j' => 'Penghasilan mitra adalah bagi hasil dari nilai jasa setiap order. Material, sparepart, dan pengadaan unit dihitung terpisah agar dasar pembagian tidak keliru. Persentase dan jadwal pencairan dijelaskan saat seleksi dan tercantum di kesepakatan.'],
        ['t' => 'Boleh menolak order?', 'j' => 'Boleh, selama belum menerimanya. Setelah menerima, Anda berkomitmen hadir sesuai jadwal; bila ada halangan, sampaikan alasan ke admin agar dijadwalkan ulang atau dialihkan.'],
        ['t' => 'Bagaimana kalau ada komplain dari customer?', 'j' => 'Setiap komplain diperiksa dulu — bukti, penyebab, dan klarifikasi Anda. Komplain tidak otomatis dianggap kesalahan mitra.'],
        ['t' => 'Berapa lama proses seleksinya?', 'j' => 'Tergantung kelengkapan berkas dan jadwal training. Admin akan menghubungi Anda lewat WhatsApp untuk setiap tahap, termasuk bila ada berkas yang perlu diperbaiki.'],
    ];
@endphp

<x-layouts.mitra title="Gabung Jadi Mitra Teknisi">

    {{-- Hero --}}
    <section class="relative overflow-hidden bg-gradient-to-br from-sky-700 via-sky-600 to-cyan-500 text-white">
        <div class="pointer-events-none absolute -right-24 -top-24 h-80 w-80 rounded-full bg-white/10 blur-2xl"></div>
        <div class="pointer-events-none absolute -bottom-32 -left-16 h-72 w-72 rounded-full bg-cyan-300/20 blur-2xl"></div>
        <div class="relative mx-auto grid max-w-6xl gap-10 px-4 py-16 sm:py-24 lg:grid-cols-5 lg:items-center">
            <div class="lg:col-span-3">
                <p class="inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1 text-xs font-bold uppercase tracking-wider ring-1 ring-white/25">
                    <x-heroicon-o-sparkles class="h-4 w-4" /> Program Mitra Teknisi
                </p>
                <h1 class="mt-5 text-3xl font-extrabold leading-tight sm:text-5xl">Punya keahlian AC?<br>Jadi mitra {{ $namaUsaha }}.</h1>
                <p class="mt-4 max-w-xl text-base text-sky-50 sm:text-lg">
                    Untuk teknisi berpengalaman dengan alat dan kendaraan sendiri. Kami yang mencarikan pelanggan di {{ $area }} —
                    Anda kerjakan sesuai standar, penghasilan bagi hasil yang transparan.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('mitra.daftar') }}"
                        class="inline-flex items-center gap-2 rounded-full bg-white px-6 py-3 text-sm font-bold text-sky-700 shadow-lg shadow-sky-900/20 transition hover:-translate-y-0.5 hover:bg-sky-50">
                        <x-heroicon-o-user-plus class="h-5 w-5" /> Daftar Jadi Mitra
                    </a>
                    <a href="#cara-gabung" class="inline-flex items-center gap-2 rounded-full border border-white/40 px-6 py-3 text-sm font-semibold text-white transition hover:-translate-y-0.5 hover:bg-white/10">
                        Lihat cara gabung
                    </a>
                </div>
            </div>
            <div class="lg:col-span-2">
                <div class="rounded-3xl bg-white/10 p-6 ring-1 ring-white/20 backdrop-blur">
                    <p class="text-sm font-bold uppercase tracking-wider text-sky-100">Ringkasnya</p>
                    <ul class="mt-4 space-y-3 text-sm">
                        @foreach (['Order dari ' . $namaUsaha . ', bukan cari sendiri', 'Bebas atur ketersediaan, tanpa absen jam kerja', 'Bagian penghasilan tampil sebelum terima order', 'Pencairan terjadwal dengan bukti transfer', 'Gratis daftar & training'] as $poin)
                            <li class="flex items-start gap-2.5">
                                <x-heroicon-s-check-circle class="mt-0.5 h-5 w-5 shrink-0 text-emerald-300" />
                                <span>{{ $poin }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </section>

    {{-- Benefit --}}
    <section id="benefit" class="scroll-mt-20 bg-white py-16 sm:py-20">
        <div class="mx-auto max-w-6xl px-4">
            <div class="max-w-2xl">
                <p class="text-sm font-bold uppercase tracking-wider text-sky-600">Kenapa gabung</p>
                <h2 class="mt-2 text-2xl font-extrabold sm:text-3xl">Fokus kerja rapi, urusan lain kami bantu</h2>
            </div>
            <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($benefit as $b)
                    <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                            <x-dynamic-component :component="$b['icon']" class="h-6 w-6" />
                        </span>
                        <h3 class="mt-4 font-bold text-gray-900">{{ $b['judul'] }}</h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-gray-600">{{ $b['isi'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Syarat --}}
    <section id="syarat" class="scroll-mt-20 bg-gray-50 py-16 sm:py-20">
        <div class="mx-auto grid max-w-6xl gap-10 px-4 lg:grid-cols-2 lg:items-start">
            <div>
                <p class="text-sm font-bold uppercase tracking-wider text-sky-600">Siapa yang kami cari</p>
                <h2 class="mt-2 text-2xl font-extrabold sm:text-3xl">Syarat menjadi mitra</h2>
                <p class="mt-3 text-gray-600">Kami menjaga mutu layanan untuk setiap customer. Karena itu setiap mitra melewati seleksi, training, dan uji kerja sebelum menerima order.</p>
                <div class="mt-6 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                    <p class="font-semibold">Siapkan sebelum mendaftar</p>
                    <p class="mt-1">Foto KTP, foto selfie, foto STNK kendaraan, dan foto alat kerja (boleh menyusul).</p>
                </div>
            </div>
            <ul class="grid gap-3">
                @foreach ($syarat as $s)
                    <li class="flex items-start gap-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-gray-100">
                        <x-heroicon-s-check-badge class="mt-0.5 h-5 w-5 shrink-0 text-sky-600" />
                        <span class="text-sm font-medium text-gray-800">{{ $s }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- Cara gabung --}}
    <section id="cara-gabung" class="scroll-mt-20 bg-white py-16 sm:py-20">
        <div class="mx-auto max-w-6xl px-4">
            <div class="max-w-2xl">
                <p class="text-sm font-bold uppercase tracking-wider text-sky-600">Cara gabung</p>
                <h2 class="mt-2 text-2xl font-extrabold sm:text-3xl">5 langkah menjadi mitra aktif</h2>
            </div>
            <ol class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                @foreach ($langkahGabung as $i => $l)
                    <li class="relative rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-sky-600 text-sm font-extrabold text-white">{{ $i + 1 }}</span>
                        <h3 class="mt-3 font-bold text-gray-900">{{ $l['judul'] }}</h3>
                        <p class="mt-1 text-sm leading-relaxed text-gray-600">{{ $l['isi'] }}</p>
                    </li>
                @endforeach
            </ol>
            <p class="mt-5 text-sm text-gray-500">Belum memenuhi standar? Anda bisa melengkapi berkas atau mengikuti training ulang — akses order dibuka setelah lulus.</p>
        </div>
    </section>

    {{-- Alur kerja & penghasilan --}}
    <section class="bg-gray-950 py-16 text-white sm:py-20">
        <div class="mx-auto max-w-6xl px-4">
            <div class="max-w-2xl">
                <p class="text-sm font-bold uppercase tracking-wider text-sky-400">Setelah aktif</p>
                <h2 class="mt-2 text-2xl font-extrabold sm:text-3xl">Begini alur kerja mitra</h2>
            </div>
            <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($alurKerja as $a)
                    <div class="rounded-2xl bg-white/5 p-5 ring-1 ring-white/10">
                        <x-dynamic-component :component="$a['icon']" class="h-7 w-7 text-sky-400" />
                        <h3 class="mt-3 font-bold">{{ $a['judul'] }}</h3>
                        <p class="mt-1 text-sm leading-relaxed text-gray-300">{{ $a['isi'] }}</p>
                    </div>
                @endforeach
            </div>

            <div class="mt-10 grid gap-6 rounded-3xl bg-gradient-to-br from-sky-600 to-cyan-600 p-6 sm:p-8 lg:grid-cols-3">
                <div class="lg:col-span-1">
                    <x-heroicon-o-banknotes class="h-9 w-9" />
                    <h3 class="mt-3 text-xl font-extrabold">Skema penghasilan</h3>
                    <p class="mt-1 text-sm text-sky-50">Transparan dari awal sampai cair.</p>
                </div>
                <ul class="grid gap-3 text-sm sm:grid-cols-2 lg:col-span-2">
                    <li class="rounded-xl bg-white/10 p-4"><b>Bagi hasil per order</b> dari nilai jasa yang dikerjakan.</li>
                    <li class="rounded-xl bg-white/10 p-4"><b>Material & sparepart terpisah</b> — tidak mengurangi dasar bagi hasil.</li>
                    <li class="rounded-xl bg-white/10 p-4"><b>Status jelas</b>: perkiraan, menunggu verifikasi, siap dibayar, sudah ditransfer.</li>
                    <li class="rounded-xl bg-white/10 p-4"><b>Persentase & jadwal cair</b> dijelaskan saat seleksi dan tertulis di kesepakatan.</li>
                </ul>
            </div>
        </div>
    </section>

    {{-- FAQ --}}
    <section id="faq" class="scroll-mt-20 bg-white py-16 sm:py-20">
        <div class="mx-auto max-w-3xl px-4">
            <p class="text-sm font-bold uppercase tracking-wider text-sky-600">FAQ</p>
            <h2 class="mt-2 text-2xl font-extrabold sm:text-3xl">Pertanyaan yang sering diajukan</h2>
            <div class="mt-8 divide-y divide-gray-100 rounded-2xl border border-gray-100">
                @foreach ($faq as $f)
                    <details class="group p-5 [&_summary::-webkit-details-marker]:hidden">
                        <summary class="flex cursor-pointer items-center justify-between gap-4 font-semibold text-gray-900">
                            {{ $f['t'] }}
                            <x-heroicon-o-chevron-down class="h-5 w-5 shrink-0 text-gray-400 transition group-open:rotate-180" />
                        </summary>
                        <p class="mt-3 text-sm leading-relaxed text-gray-600">{{ $f['j'] }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    {{-- CTA --}}
    <section class="bg-sky-50 py-16">
        <div class="mx-auto max-w-3xl px-4 text-center">
            <h2 class="text-2xl font-extrabold sm:text-3xl">Siap bergabung?</h2>
            <p class="mt-3 text-gray-600">Isi formulir pendaftaran sekitar 5 menit. Tim kami akan menghubungi Anda lewat WhatsApp.</p>
            <a href="{{ route('mitra.daftar') }}"
                class="mt-7 inline-flex items-center gap-2 rounded-full bg-sky-600 px-8 py-3 text-sm font-bold text-white shadow-lg shadow-sky-600/30 transition hover:-translate-y-0.5 hover:bg-sky-700">
                <x-heroicon-o-user-plus class="h-5 w-5" /> Daftar Sekarang
            </a>
        </div>
    </section>

</x-layouts.mitra>
