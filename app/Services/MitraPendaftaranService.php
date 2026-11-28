<?php

namespace App\Services;

use App\Enums\MitraStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\MitraProfile;
use App\Models\MitraStatusLog;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Pendaftaran calon mitra teknisi & perubahan statusnya (dev-plan/mitra/00 Fase 1). */
class MitraPendaftaranService
{
    public function __construct(private readonly FotoJpgService $jpg) {}

    /** Normalisasi nomor WA ke format 62xxxxxxxxxx. */
    public static function normalisasiWa(string $nomor): string
    {
        $digit = preg_replace('/\D/', '', $nomor) ?? '';

        return str_starts_with($digit, '0') ? '62'.substr($digit, 1) : $digit;
    }

    /** Pendaftaran yang masih berjalan / aktif dengan NIK atau nomor WA ini (yang ditolak boleh daftar ulang). */
    public function pendaftaranBerjalan(string $nik, string $noWa): ?MitraProfile
    {
        return MitraProfile::query()
            ->where(fn ($q) => $q->where('nik', $nik)->orWhere('no_wa', self::normalisasiWa($noWa)))
            ->where('status', '!=', MitraStatus::Ditolak->value)
            ->first();
    }

    /**
     * @param  array<string, mixed>  $data  field teks yang sudah divalidasi
     * @param  array{ktp: UploadedFile, selfie: UploadedFile, stnk?: ?UploadedFile, alat?: array<int, UploadedFile>}  $berkas
     */
    public function daftar(array $data, array $berkas, ?string $ip = null): MitraProfile
    {
        if ($lama = $this->pendaftaranBerjalan($data['nik'], $data['no_wa'])) {
            throw new BusinessRuleException("NIK atau nomor WhatsApp ini sudah terdaftar (kode {$lama->kode}). Hubungi admin bila perlu perubahan data.");
        }

        $folder = 'mitra/'.Str::uuid()->toString();
        $tersimpan = [];

        try {
            $simpan = function (UploadedFile $file) use ($folder, &$tersimpan): string {
                $path = $this->jpg->simpan($file, $folder, MitraProfile::DISK);
                $tersimpan[] = $path;

                return $path;
            };

            $fotoAlat = array_map($simpan, array_values(array_filter($berkas['alat'] ?? [])));

            return DB::transaction(function () use ($data, $berkas, $simpan, $fotoAlat, $ip): MitraProfile {
                $mitra = MitraProfile::create([
                    ...$data,
                    'kode' => $this->kodeBaru(),
                    'status' => MitraStatus::Pendaftaran,
                    'no_wa' => self::normalisasiWa($data['no_wa']),
                    'kendaraan_plat' => Str::upper(trim($data['kendaraan_plat'])),
                    'foto_ktp' => $simpan($berkas['ktp']),
                    'foto_selfie' => $simpan($berkas['selfie']),
                    'foto_stnk' => isset($berkas['stnk']) && $berkas['stnk'] ? $simpan($berkas['stnk']) : null,
                    'foto_alat' => $fotoAlat ?: null,
                    'persetujuan_data_pada' => now(),
                    'ip_pendaftar' => $ip,
                ]);

                MitraStatusLog::create([
                    'mitra_profile_id' => $mitra->id,
                    'dari' => null,
                    'ke' => MitraStatus::Pendaftaran->value,
                    'alasan' => 'Mendaftar lewat halaman publik.',
                ]);

                return $mitra;
            });
        } catch (\Throwable $e) {
            Storage::disk(MitraProfile::DISK)->delete($tersimpan);

            throw $e;
        }
    }

    public function ubahStatus(MitraProfile $mitra, MitraStatus $ke, string $alasan, ?User $oleh): MitraProfile
    {
        $alasan = trim($alasan);
        if ($alasan === '') {
            throw new BusinessRuleException('Alasan perubahan status wajib diisi.');
        }

        if ($mitra->status === $ke) {
            throw new BusinessRuleException('Status sudah '.$ke->label().'.');
        }

        return DB::transaction(function () use ($mitra, $ke, $alasan, $oleh): MitraProfile {
            MitraStatusLog::create([
                'mitra_profile_id' => $mitra->id,
                'dari' => $mitra->status->value,
                'ke' => $ke->value,
                'alasan' => $alasan,
                'oleh_user_id' => $oleh?->id,
            ]);

            $mitra->update(['status' => $ke, 'status_alasan' => $alasan]);

            return $mitra;
        });
    }

    private function kodeBaru(): string
    {
        do {
            $kode = 'MTR-'.now()->format('ym').'-'.Str::upper(Str::random(4));
        } while (MitraProfile::withTrashed()->where('kode', $kode)->exists());

        return $kode;
    }
}
