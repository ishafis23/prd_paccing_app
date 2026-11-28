<?php

namespace App\Livewire\Mitra;

use App\Exceptions\BusinessRuleException;
use App\Models\MitraProfile;
use App\Services\MitraPendaftaranService;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Formulir publik pendaftaran mitra teknisi (dev-plan/mitra/00 Fase 1, bagan langkah 1). */
class Daftar extends Component
{
    use WithFileUploads;

    private const MAKS_PER_JAM = 5;

    public string $nama = '';

    public string $no_wa = '';

    public string $email = '';

    public string $nik = '';

    public string $alamat = '';

    /** @var array<int, string> */
    public array $area_layanan = [];

    public ?int $pengalaman_tahun = null;

    /** @var array<int, string> */
    public array $keahlian = [];

    /** @var array<int, string> */
    public array $jenis_ac = [];

    public string $pengalaman_catatan = '';

    public string $kendaraan_jenis = 'motor';

    public string $kendaraan_plat = '';

    /** @var array<int, string> */
    public array $alat = [];

    public string $alat_lainnya = '';

    public string $bank_nama = '';

    public string $bank_no_rekening = '';

    public string $bank_atas_nama = '';

    public bool $setuju = false;

    /** Honeypot anti-bot: manusia tidak melihat field ini. */
    public string $website = '';

    public $fotoKtp;

    public $fotoSelfie;

    public $fotoStnk;

    /** @var array<int, mixed> */
    public array $fotoAlat = [];

    public ?string $kodeTerdaftar = null;

    protected function rules(): array
    {
        $foto = ['image', 'max:10240'];

        return [
            'nama' => ['required', 'string', 'max:100'],
            'no_wa' => ['required', 'string', 'regex:/^(\+?62|0)8[0-9\s\-]{7,14}$/'],
            'email' => ['nullable', 'email', 'max:100'],
            'nik' => ['required', 'digits:16'],
            'alamat' => ['required', 'string', 'max:500'],
            'area_layanan' => ['required', 'array', 'min:1'],
            'area_layanan.*' => [Rule::in(array_keys(MitraProfile::AREA))],
            'pengalaman_tahun' => ['required', 'integer', 'min:0', 'max:50'],
            'keahlian' => ['required', 'array', 'min:1'],
            'keahlian.*' => [Rule::in(array_keys(MitraProfile::KEAHLIAN))],
            'jenis_ac' => ['required', 'array', 'min:1'],
            'jenis_ac.*' => [Rule::in(array_keys(MitraProfile::JENIS_AC))],
            'pengalaman_catatan' => ['nullable', 'string', 'max:1000'],
            'kendaraan_jenis' => ['required', Rule::in(array_keys(MitraProfile::KENDARAAN))],
            'kendaraan_plat' => ['required', 'string', 'max:15'],
            'alat' => ['array'],
            'alat.*' => [Rule::in(array_keys(MitraProfile::ALAT))],
            'alat_lainnya' => ['nullable', 'string', 'max:255'],
            'bank_nama' => ['nullable', 'string', 'max:50'],
            'bank_no_rekening' => ['nullable', 'regex:/^[0-9\-\s]{5,30}$/'],
            'bank_atas_nama' => ['nullable', 'string', 'max:100'],
            'fotoKtp' => ['required', ...$foto],
            'fotoSelfie' => ['required', ...$foto],
            'fotoStnk' => ['nullable', ...$foto],
            'fotoAlat' => ['array', 'max:3'],
            'fotoAlat.*' => $foto,
            'setuju' => ['accepted'],
        ];
    }

    protected function messages(): array
    {
        return [
            'no_wa.regex' => 'Nomor WhatsApp tidak valid. Contoh: 081234567890.',
            'nik.digits' => 'NIK harus 16 digit angka.',
            'area_layanan.required' => 'Pilih minimal satu area layanan.',
            'keahlian.required' => 'Pilih minimal satu keahlian.',
            'jenis_ac.required' => 'Pilih minimal satu jenis AC.',
            'fotoKtp.required' => 'Foto KTP wajib diunggah.',
            'fotoSelfie.required' => 'Foto selfie wajib diunggah.',
            'fotoAlat.max' => 'Maksimal 3 foto alat.',
            '*.image' => 'File harus berupa foto (JPG/PNG).',
            '*.max' => 'Ukuran foto maksimal 10 MB.',
            'fotoAlat.*.image' => 'File harus berupa foto (JPG/PNG).',
            'fotoAlat.*.max' => 'Ukuran foto maksimal 10 MB.',
            'setuju.accepted' => 'Centang persetujuan untuk melanjutkan.',
            'bank_no_rekening.regex' => 'Nomor rekening hanya boleh berisi angka.',
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'no_wa' => 'nomor WhatsApp',
            'pengalaman_tahun' => 'lama pengalaman',
            'kendaraan_plat' => 'nomor plat',
        ];
    }

    /** @var array<int, mixed> Pilihan foto alat terbaru — ditambahkan ke $fotoAlat (bukan mengganti). */
    public array $fotoAlatBaru = [];

    public function updatedFotoAlatBaru(): void
    {
        $this->validate(['fotoAlatBaru.*' => ['image', 'max:10240']], [
            'fotoAlatBaru.*.image' => 'File harus berupa foto (JPG/PNG).',
            'fotoAlatBaru.*.max' => 'Ukuran foto maksimal 10 MB.',
        ]);

        $this->fotoAlat = array_slice([...$this->fotoAlat, ...$this->fotoAlatBaru], 0, 3);
        $this->fotoAlatBaru = [];
    }

    public function hapusFotoAlat(int $index): void
    {
        unset($this->fotoAlat[$index]);
        $this->fotoAlat = array_values($this->fotoAlat);
    }

    public function daftar(MitraPendaftaranService $service): void
    {
        $kunci = 'mitra-daftar:'.request()->ip();

        if (RateLimiter::tooManyAttempts($kunci, self::MAKS_PER_JAM)) {
            $this->addError('form', 'Terlalu banyak percobaan pendaftaran. Coba lagi dalam '.ceil(RateLimiter::availableIn($kunci) / 60).' menit.');

            return;
        }

        $data = $this->validate();

        // Bot mengisi honeypot: tampilkan "berhasil" tanpa menyimpan apa pun.
        if ($this->website !== '') {
            $this->kodeTerdaftar = 'MTR-TERKIRIM';

            return;
        }

        RateLimiter::hit($kunci, 3600);

        try {
            $mitra = $service->daftar(
                collect($data)->only([
                    'nama', 'no_wa', 'nik', 'alamat', 'area_layanan', 'pengalaman_tahun', 'keahlian', 'jenis_ac',
                    'kendaraan_jenis', 'kendaraan_plat', 'alat',
                ])->merge([
                    'email' => $data['email'] ?: null,
                    'pengalaman_catatan' => $data['pengalaman_catatan'] ?: null,
                    'alat_lainnya' => $data['alat_lainnya'] ?: null,
                    'bank_nama' => $data['bank_nama'] ?: null,
                    'bank_no_rekening' => $data['bank_no_rekening'] ? preg_replace('/\D/', '', $data['bank_no_rekening']) : null,
                    'bank_atas_nama' => $data['bank_atas_nama'] ?: null,
                ])->all(),
                [
                    'ktp' => $this->fotoKtp,
                    'selfie' => $this->fotoSelfie,
                    'stnk' => $this->fotoStnk,
                    'alat' => $this->fotoAlat,
                ],
                request()->ip(),
            );
        } catch (BusinessRuleException $e) {
            $this->addError('form', $e->getMessage());

            return;
        }

        $this->kodeTerdaftar = $mitra->kode;
        $this->reset(['fotoKtp', 'fotoSelfie', 'fotoStnk', 'fotoAlat']);
    }

    public function render()
    {
        return view('livewire.mitra.daftar')
            ->layout('components.layouts.mitra', ['title' => 'Daftar Mitra Teknisi']);
    }
}
