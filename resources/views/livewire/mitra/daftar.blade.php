@php
    use App\Models\MitraProfile;

    $input = 'mt-1 block w-full rounded-xl border border-gray-300 px-3 py-2.5 text-sm shadow-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/30';
    $label = 'block text-sm font-semibold text-gray-800';
    $err = 'mt-1 text-xs font-medium text-red-600';
    $chip = 'flex cursor-pointer items-center gap-2 rounded-xl border border-gray-200 bg-white px-3 py-2.5 text-sm font-medium text-gray-700 transition has-[:checked]:border-sky-500 has-[:checked]:bg-sky-50 has-[:checked]:text-sky-800';
    $kartu = 'rounded-3xl bg-white p-5 shadow-sm ring-1 ring-gray-100 sm:p-7';
    $judulKartu = 'flex items-center gap-2 text-base font-extrabold text-gray-900';
@endphp

<div class="bg-gray-50 py-10 sm:py-14">
    <div class="mx-auto max-w-3xl px-4">

        @if ($kodeTerdaftar)
            <div class="{{ $kartu }} text-center">
                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
                    <x-heroicon-o-check-circle class="h-10 w-10" />
                </span>
                <h1 class="mt-4 text-2xl font-extrabold text-gray-900">Pendaftaran terkirim</h1>
                <p class="mt-2 text-gray-600">Terima kasih, data Anda sudah kami terima.</p>
                <div class="mx-auto mt-6 max-w-xs rounded-2xl bg-sky-50 p-4 ring-1 ring-sky-100">
                    <p class="text-xs font-semibold uppercase tracking-wide text-sky-700">Kode pendaftaran</p>
                    <p class="mt-1 font-mono text-2xl font-extrabold tracking-wider text-sky-900">{{ $kodeTerdaftar }}</p>
                </div>
                <p class="mx-auto mt-6 max-w-md text-sm text-gray-600">
                    Simpan kode ini. Tim kami akan memeriksa berkas Anda dan menghubungi lewat <b>WhatsApp</b> untuk tahap seleksi berikutnya.
                </p>
                <a href="{{ route('mitra.landing') }}" class="mt-7 inline-flex items-center gap-2 rounded-full bg-sky-600 px-6 py-2.5 text-sm font-bold text-white transition hover:bg-sky-700">
                    Kembali ke info mitra
                </a>
            </div>
        @else
            <div class="mb-8 text-center">
                <p class="text-sm font-bold uppercase tracking-wider text-sky-600">Langkah 1 dari 5</p>
                <h1 class="mt-2 text-2xl font-extrabold text-gray-900 sm:text-3xl">Formulir Pendaftaran Mitra Teknisi</h1>
                <p class="mt-2 text-sm text-gray-600">Isi dengan data yang benar. Kolom bertanda <span class="text-red-600">*</span> wajib diisi.</p>
            </div>

            <form wire:submit="daftar" class="space-y-5" novalidate>
                {{-- Honeypot --}}
                <div class="hidden" aria-hidden="true">
                    <label>Website <input type="text" wire:model="website" tabindex="-1" autocomplete="off"></label>
                </div>

                @error('form')
                    <div class="flex items-start gap-2 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                        <x-heroicon-o-exclamation-triangle class="h-5 w-5 shrink-0" /> {{ $message }}
                    </div>
                @enderror

                {{-- 1. Data diri --}}
                <section class="{{ $kartu }}">
                    <h2 class="{{ $judulKartu }}"><x-heroicon-o-identification class="h-5 w-5 text-sky-600" /> Data diri</h2>
                    <div class="mt-5 grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="{{ $label }}" for="nama">Nama lengkap (sesuai KTP) <span class="text-red-600">*</span></label>
                            <input id="nama" type="text" wire:model="nama" class="{{ $input }}" autocomplete="name">
                            @error('nama') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="{{ $label }}" for="no_wa">Nomor WhatsApp <span class="text-red-600">*</span></label>
                            <input id="no_wa" type="tel" inputmode="tel" wire:model="no_wa" placeholder="0812xxxxxxxx" class="{{ $input }}" autocomplete="tel">
                            @error('no_wa') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="{{ $label }}" for="email">Email <span class="font-normal text-gray-400">(opsional)</span></label>
                            <input id="email" type="email" wire:model="email" class="{{ $input }}" autocomplete="email">
                            @error('email') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label class="{{ $label }}" for="nik">NIK <span class="text-red-600">*</span></label>
                            <input id="nik" type="text" inputmode="numeric" maxlength="16" wire:model="nik" placeholder="16 digit angka" class="{{ $input }}">
                            @error('nik') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label class="{{ $label }}" for="alamat">Alamat domisili <span class="text-red-600">*</span></label>
                            <textarea id="alamat" rows="2" wire:model="alamat" class="{{ $input }}"></textarea>
                            @error('alamat') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <p class="{{ $label }}">Area yang bisa dilayani <span class="text-red-600">*</span></p>
                            <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-3">
                                @foreach (MitraProfile::AREA as $kode => $nama)
                                    <label class="{{ $chip }}"><input type="checkbox" value="{{ $kode }}" wire:model="area_layanan" class="rounded text-sky-600"> {{ $nama }}</label>
                                @endforeach
                            </div>
                            @error('area_layanan') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </section>

                {{-- 2. Pengalaman --}}
                <section class="{{ $kartu }}">
                    <h2 class="{{ $judulKartu }}"><x-heroicon-o-wrench-screwdriver class="h-5 w-5 text-sky-600" /> Pengalaman & keahlian</h2>
                    <div class="mt-5 grid gap-4">
                        <div class="max-w-xs">
                            <label class="{{ $label }}" for="pengalaman_tahun">Lama pengalaman di bidang AC (tahun) <span class="text-red-600">*</span></label>
                            <input id="pengalaman_tahun" type="number" min="0" max="50" inputmode="numeric" wire:model="pengalaman_tahun" class="{{ $input }}">
                            @error('pengalaman_tahun') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <p class="{{ $label }}">Pekerjaan yang dikuasai <span class="text-red-600">*</span></p>
                            <div class="mt-2 grid gap-2 sm:grid-cols-2">
                                @foreach (MitraProfile::KEAHLIAN as $kode => $nama)
                                    <label class="{{ $chip }}"><input type="checkbox" value="{{ $kode }}" wire:model="keahlian" class="rounded text-sky-600"> {{ $nama }}</label>
                                @endforeach
                            </div>
                            @error('keahlian') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <p class="{{ $label }}">Jenis AC yang dikuasai <span class="text-red-600">*</span></p>
                            <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-4">
                                @foreach (MitraProfile::JENIS_AC as $kode => $nama)
                                    <label class="{{ $chip }}"><input type="checkbox" value="{{ $kode }}" wire:model="jenis_ac" class="rounded text-sky-600"> {{ $nama }}</label>
                                @endforeach
                            </div>
                            @error('jenis_ac') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="{{ $label }}" for="pengalaman_catatan">Ceritakan pengalaman Anda <span class="font-normal text-gray-400">(opsional)</span></label>
                            <textarea id="pengalaman_catatan" rows="3" wire:model="pengalaman_catatan" placeholder="Contoh: 4 tahun di bengkel AC X, biasa menangani AC split & cassette." class="{{ $input }}"></textarea>
                            @error('pengalaman_catatan') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </section>

                {{-- 3. Kendaraan & alat --}}
                <section class="{{ $kartu }}">
                    <h2 class="{{ $judulKartu }}"><x-heroicon-o-truck class="h-5 w-5 text-sky-600" /> Kendaraan & alat kerja</h2>
                    <div class="mt-5 grid gap-4 sm:grid-cols-2">
                        <div>
                            <p class="{{ $label }}">Kendaraan <span class="text-red-600">*</span></p>
                            <div class="mt-2 grid grid-cols-2 gap-2">
                                @foreach (MitraProfile::KENDARAAN as $kode => $nama)
                                    <label class="{{ $chip }}"><input type="radio" value="{{ $kode }}" wire:model="kendaraan_jenis" class="text-sky-600"> {{ $nama }}</label>
                                @endforeach
                            </div>
                            @error('kendaraan_jenis') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="{{ $label }}" for="kendaraan_plat">Nomor plat <span class="text-red-600">*</span></label>
                            <input id="kendaraan_plat" type="text" wire:model="kendaraan_plat" placeholder="DD 1234 XX" class="{{ $input }} uppercase">
                            @error('kendaraan_plat') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <p class="{{ $label }}">Alat yang Anda miliki</p>
                            <div class="mt-2 grid gap-2 sm:grid-cols-2">
                                @foreach (MitraProfile::ALAT as $kode => $nama)
                                    <label class="{{ $chip }}"><input type="checkbox" value="{{ $kode }}" wire:model="alat" class="rounded text-sky-600"> {{ $nama }}</label>
                                @endforeach
                            </div>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="{{ $label }}" for="alat_lainnya">Alat lainnya <span class="font-normal text-gray-400">(opsional)</span></label>
                            <input id="alat_lainnya" type="text" wire:model="alat_lainnya" class="{{ $input }}">
                        </div>
                    </div>
                </section>

                {{-- 4. Berkas --}}
                <section class="{{ $kartu }}">
                    <h2 class="{{ $judulKartu }}"><x-heroicon-o-camera class="h-5 w-5 text-sky-600" /> Foto berkas</h2>
                    <p class="mt-1 text-sm text-gray-500">Foto jelas dan tidak buram. Berkas hanya dapat dilihat tim seleksi.</p>

                    <div class="mt-5 grid gap-4 sm:grid-cols-3">
                        @foreach ([['fotoKtp', 'Foto KTP', true], ['fotoSelfie', 'Selfie memegang KTP', true], ['fotoStnk', 'Foto STNK', false]] as [$field, $judul, $wajib])
                            <div>
                                <p class="{{ $label }}">{{ $judul }} @if ($wajib)<span class="text-red-600">*</span>@else<span class="font-normal text-gray-400">(opsional)</span>@endif</p>
                                <label class="mt-2 flex aspect-[4/3] cursor-pointer flex-col items-center justify-center overflow-hidden rounded-2xl border-2 border-dashed border-gray-300 bg-gray-50 text-center text-xs text-gray-500 transition hover:border-sky-400 hover:bg-sky-50">
                                    @if ($this->{$field} && method_exists($this->{$field}, 'temporaryUrl'))
                                        <img src="{{ $this->{$field}->temporaryUrl() }}" alt="{{ $judul }}" class="h-full w-full object-cover">
                                    @else
                                        <span wire:loading.remove wire:target="{{ $field }}" class="flex flex-col items-center gap-1 px-2">
                                            <x-heroicon-o-arrow-up-tray class="h-6 w-6" /> Ketuk untuk pilih foto
                                        </span>
                                        <span wire:loading wire:target="{{ $field }}" class="text-sky-600">Mengunggah…</span>
                                    @endif
                                    <input type="file" accept="image/*" wire:model="{{ $field }}" class="sr-only">
                                </label>
                                @error($field) <p class="{{ $err }}">{{ $message }}</p> @enderror
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-5">
                        <p class="{{ $label }}">Foto alat kerja <span class="font-normal text-gray-400">(opsional, maks. 3)</span></p>
                        <div class="mt-2 grid grid-cols-3 gap-3">
                            @foreach ($fotoAlat as $i => $f)
                                <div class="relative aspect-square overflow-hidden rounded-2xl bg-gray-100" wire:key="alat-{{ $i }}">
                                    @if (method_exists($f, 'temporaryUrl'))
                                        <img src="{{ $f->temporaryUrl() }}" alt="Foto alat {{ $i + 1 }}" class="h-full w-full object-cover">
                                    @endif
                                    <button type="button" wire:click="hapusFotoAlat({{ $i }})" aria-label="Hapus foto"
                                        class="absolute right-1.5 top-1.5 flex h-7 w-7 items-center justify-center rounded-full bg-black/60 text-white hover:bg-black/80">
                                        <x-heroicon-o-x-mark class="h-4 w-4" />
                                    </button>
                                </div>
                            @endforeach
                            @if (count($fotoAlat) < 3)
                                <label class="flex aspect-square cursor-pointer flex-col items-center justify-center gap-1 rounded-2xl border-2 border-dashed border-gray-300 bg-gray-50 text-xs text-gray-500 transition hover:border-sky-400 hover:bg-sky-50">
                                    <span wire:loading.remove wire:target="fotoAlatBaru"><x-heroicon-o-plus class="mx-auto h-6 w-6" /> Tambah</span>
                                    <span wire:loading wire:target="fotoAlatBaru" class="text-sky-600">Mengunggah…</span>
                                    <input type="file" accept="image/*" multiple wire:model="fotoAlatBaru" class="sr-only">
                                </label>
                            @endif
                        </div>
                        @error('fotoAlat') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        @error('fotoAlat.*') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        @error('fotoAlatBaru.*') <p class="{{ $err }}">{{ $message }}</p> @enderror
                    </div>
                </section>

                {{-- 5. Rekening --}}
                <section class="{{ $kartu }}">
                    <h2 class="{{ $judulKartu }}"><x-heroicon-o-building-library class="h-5 w-5 text-sky-600" /> Rekening penerimaan <span class="text-sm font-normal text-gray-400">(boleh diisi nanti)</span></h2>
                    <div class="mt-5 grid gap-4 sm:grid-cols-3">
                        <div>
                            <label class="{{ $label }}" for="bank_nama">Bank / e-wallet</label>
                            <input id="bank_nama" type="text" wire:model="bank_nama" placeholder="BRI, BCA, …" class="{{ $input }}">
                            @error('bank_nama') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="{{ $label }}" for="bank_no_rekening">Nomor rekening</label>
                            <input id="bank_no_rekening" type="text" inputmode="numeric" wire:model="bank_no_rekening" class="{{ $input }}">
                            @error('bank_no_rekening') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="{{ $label }}" for="bank_atas_nama">Atas nama</label>
                            <input id="bank_atas_nama" type="text" wire:model="bank_atas_nama" class="{{ $input }}">
                            @error('bank_atas_nama') <p class="{{ $err }}">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </section>

                {{-- Persetujuan & kirim --}}
                <section class="{{ $kartu }}">
                    <label class="flex items-start gap-3 text-sm text-gray-700">
                        <input type="checkbox" wire:model="setuju" class="mt-0.5 rounded text-sky-600">
                        <span>Saya menyatakan data di atas benar, dan menyetujui data serta foto berkas ini digunakan untuk proses seleksi mitra. Saya memahami bahwa pendaftaran <b>tidak dipungut biaya</b>.</span>
                    </label>
                    @error('setuju') <p class="{{ $err }}">{{ $message }}</p> @enderror

                    @if ($errors->any() && ! $errors->has('form'))
                        <p class="mt-4 rounded-xl bg-red-50 p-3 text-sm font-medium text-red-700">Masih ada isian yang perlu diperbaiki. Periksa kolom bertanda merah di atas.</p>
                    @endif

                    <button type="submit" wire:loading.attr="disabled" wire:target="daftar,fotoKtp,fotoSelfie,fotoStnk,fotoAlatBaru"
                        class="mt-5 inline-flex w-full items-center justify-center gap-2 rounded-full bg-sky-600 px-6 py-3 text-sm font-bold text-white shadow-lg shadow-sky-600/30 transition hover:bg-sky-700 disabled:cursor-not-allowed disabled:opacity-60">
                        <span wire:loading.remove wire:target="daftar">Kirim Pendaftaran</span>
                        <span wire:loading wire:target="daftar">Mengirim…</span>
                    </button>
                </section>
            </form>
        @endif
    </div>
</div>
