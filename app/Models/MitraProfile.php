<?php

namespace App\Models;

use App\Enums\MitraStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Calon / mitra teknisi (dev-plan/mitra/00). Berkas foto ada di disk privat `local`. */
class MitraProfile extends Model
{
    use SoftDeletes;

    public const DISK = 'local';

    /** Area layanan yang bisa dipilih pendaftar. */
    public const AREA = [
        'makassar' => 'Makassar',
        'gowa' => 'Gowa',
        'maros' => 'Maros',
    ];

    /** Keahlian = kategori pekerjaan (ServiceType tanpa pengadaan unit). */
    public const KEAHLIAN = [
        'cuci_ac' => 'Cuci AC',
        'service_ac' => 'Service / perbaikan AC',
        'service_kebocoran' => 'Service Kebocoran (Identifikasi Kebocoran dan Perbaikan)',
        'instalasi' => 'Instalasi / pasang baru',
        'relokasi' => 'Relokasi / bongkar pasang',
        'bongkar' => 'Bongkar unit',
    ];

    /** Jenis AC yang dikuasai (kunci sama dengan UnitType + VRV). */
    public const JENIS_AC = [
        'split' => 'Split',
        'standing' => 'Standing',
        'cassette' => 'Cassette',
        'vrv' => 'VRV',
    ];

    public const KENDARAAN = [
        'motor' => 'Motor',
        'mobil' => 'Mobil',
    ];

    public const ALAT = [
        'mesin_cuci_steam' => 'Mesin jet cleaner / steam',
        'cover_cuci' => 'Cover / sarung cuci AC',
        'manifold' => 'Manifold gauge',
        'pompa_vakum' => 'Pompa vakum',
        'tang_ampere' => 'Tang ampere / multimeter',
        'tabung_freon' => 'Tabung freon',
        'flaring_tool' => 'Flaring & cutter pipa',
        'bor' => 'Bor listrik',
        'tangga' => 'Tangga',
        'toolset' => 'Toolset (obeng, kunci, dll.)',
    ];

    protected $fillable = [
        'kode', 'user_id', 'status', 'status_alasan',
        'nama', 'no_wa', 'email', 'nik', 'alamat', 'area_layanan',
        'pengalaman_tahun', 'keahlian', 'jenis_ac', 'pengalaman_catatan',
        'kendaraan_jenis', 'kendaraan_plat', 'alat', 'alat_lainnya',
        'foto_ktp', 'foto_selfie', 'foto_stnk', 'foto_alat',
        'bank_nama', 'bank_no_rekening', 'bank_atas_nama',
        'persetujuan_data_pada', 'ip_pendaftar',
    ];

    protected function casts(): array
    {
        return [
            'status' => MitraStatus::class,
            'area_layanan' => 'array',
            'keahlian' => 'array',
            'jenis_ac' => 'array',
            'alat' => 'array',
            'foto_alat' => 'array',
            'pengalaman_tahun' => 'integer',
            'persetujuan_data_pada' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(MitraStatusLog::class)->latest('id');
    }

    /** @param  array<string, string>  $daftar */
    public static function labelDaftar(?array $nilai, array $daftar): string
    {
        return collect($nilai ?? [])->map(fn ($v) => $daftar[$v] ?? $v)->implode(', ');
    }

    public function waLink(): string
    {
        return 'https://wa.me/'.preg_replace('/\D/', '', $this->no_wa);
    }
}
