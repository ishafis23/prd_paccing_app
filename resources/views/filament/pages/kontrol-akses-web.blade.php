<x-filament-panels::page>
    <form wire:submit="simpan" class="space-y-5">
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900">
            <p class="text-sm text-gray-600 dark:text-gray-300">
                Centang = web bisa diakses. Hilangkan centang untuk menutup. Aplikasi Android, panel admin,
                serta link resi/invoice/surat jalan yang sudah dikirim ke customer <b>tetap bisa dibuka</b>.
            </p>

            <div class="mt-4 space-y-4">
                @foreach ([
                    'teknisiBuka' => ['Web Teknisi', 'Halaman /teknisi di browser. Tutup agar teknisi hanya memakai APK.'],
                    'portalBuka' => ['Portal Customer Corporate', 'Halaman /portal, termasuk loginnya.'],
                    'publikBuka' => ['Beranda & Pendaftaran Mitra', 'Halaman depan dan /mitra.'],
                ] as $model => [$label, $keterangan])
                    <label class="flex items-start gap-3">
                        <x-filament::input.checkbox wire:model="{{ $model }}" class="mt-1" />
                        <span>
                            <span class="block text-sm font-semibold text-gray-950 dark:text-white">{{ $label }}</span>
                            <span class="block text-xs text-gray-500">{{ $keterangan }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900">
            <label class="block text-sm font-semibold text-gray-950 dark:text-white">Pesan saat ditutup (opsional)</label>
            <x-filament::input.wrapper class="mt-2">
                <textarea wire:model="pesan" rows="3" maxlength="500" class="block w-full border-none bg-transparent text-sm focus:ring-0"
                    placeholder="Silakan gunakan aplikasi PACCING di HP Android Anda."></textarea>
            </x-filament::input.wrapper>
        </div>

        <x-filament::button type="submit">Simpan</x-filament::button>
    </form>
</x-filament-panels::page>
