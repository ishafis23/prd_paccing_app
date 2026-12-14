<x-filament-panels::page>
    <form wire:submit="simpan" class="space-y-5">
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900">
            <label class="flex items-start gap-3">
                <x-filament::input.checkbox wire:model="teknisiBuka" class="mt-1" />
                <span>
                    <span class="block text-sm font-semibold text-gray-950 dark:text-white">Web Teknisi</span>
                    <span class="block text-xs text-gray-500">Halaman login (/login) dan /teknisi di browser. Tutup agar teknisi hanya memakai APK.</span>
                </span>
            </label>

            <p class="mt-4 text-sm text-gray-600 dark:text-gray-300">
                Centang = web teknisi bisa diakses. Beranda, pendaftaran mitra, Portal Customer, aplikasi Android,
                panel admin, serta link resi/invoice/surat jalan <b>selalu terbuka</b>.
            </p>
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
