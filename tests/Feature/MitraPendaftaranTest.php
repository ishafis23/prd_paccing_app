<?php

use App\Enums\MitraStatus;
use App\Enums\RoleName;
use App\Filament\Resources\MitraResource\Pages\ListMitras;
use App\Filament\Resources\MitraResource\Pages\ViewMitra;
use App\Livewire\Mitra\Daftar;
use App\Models\MitraProfile;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
    RateLimiter::clear('mitra-daftar:127.0.0.1');
    $this->seed(RolesAndPermissionsSeeder::class);
});

function isiFormMitra(array $ubah = []): \Livewire\Features\SupportTesting\Testable
{
    $data = array_merge([
        'nama' => 'Andi Teknisi',
        'no_wa' => '0812 3456 7890',
        'nik' => '7371010101900001',
        'alamat' => 'Jl. Perintis Kemerdekaan, Makassar',
        'area_layanan' => ['makassar', 'gowa'],
        'pengalaman_tahun' => 4,
        'keahlian' => ['cuci_ac', 'service_kebocoran'],
        'jenis_ac' => ['split', 'vrv'],
        'kendaraan_jenis' => 'motor',
        'kendaraan_plat' => 'dd 1234 ab',
        'alat' => ['manifold', 'tangga'],
        'fotoKtp' => UploadedFile::fake()->image('ktp.jpg', 800, 500),
        'fotoSelfie' => UploadedFile::fake()->image('selfie.png', 600, 800),
        'setuju' => true,
    ], $ubah);

    $t = Livewire::test(Daftar::class);
    foreach ($data as $k => $v) {
        $t->set($k, $v);
    }

    return $t;
}

it('halaman info mitra & formulir bisa dibuka publik', function () {
    $this->get(route('mitra.landing'))->assertOk()->assertSee('Daftar Jadi Mitra')->assertSee('Cara gabung');
    $this->get(route('mitra.daftar'))->assertOk()->assertSee('Formulir Pendaftaran Mitra Teknisi')
        ->assertSee('Service Kebocoran (Identifikasi Kebocoran dan Perbaikan)')
        ->assertSee('Jenis AC yang dikuasai')->assertSee('VRV')->assertSee('Cassette')
        ->assertDontSee('tambah freon');
    $this->get(route('landing'))->assertOk()->assertSee(route('mitra.landing'));
});

it('pendaftaran tersimpan dengan berkas di disk privat dan status pendaftaran', function () {
    isiFormMitra(['fotoAlatBaru' => [UploadedFile::fake()->image('alat1.jpg'), UploadedFile::fake()->image('alat2.jpg')]])
        ->call('daftar')
        ->assertHasNoErrors()
        ->assertSet('kodeTerdaftar', fn ($kode) => str_starts_with($kode, 'MTR-'));

    $m = MitraProfile::sole();
    expect($m->status)->toBe(MitraStatus::Pendaftaran)
        ->and($m->no_wa)->toBe('6281234567890')
        ->and($m->kendaraan_plat)->toBe('DD 1234 AB')
        ->and($m->keahlian)->toBe(['cuci_ac', 'service_kebocoran'])
        ->and($m->jenis_ac)->toBe(['split', 'vrv'])
        ->and($m->foto_alat)->toHaveCount(2)
        ->and($m->persetujuan_data_pada)->not->toBeNull()
        ->and($m->statusLogs()->count())->toBe(1);

    Storage::disk('local')->assertExists([$m->foto_ktp, $m->foto_selfie, ...$m->foto_alat]);
    Storage::disk('public')->assertMissing($m->foto_ktp);
});

it('validasi field wajib, NIK, dan persetujuan', function () {
    isiFormMitra(['nik' => '123', 'keahlian' => ['tambah_freon'], 'jenis_ac' => [], 'fotoKtp' => null, 'setuju' => false])
        ->call('daftar')
        ->assertHasErrors(['nik', 'keahlian.0', 'jenis_ac', 'fotoKtp', 'setuju']);

    expect(MitraProfile::count())->toBe(0);
});

it('NIK / nomor WA yang masih berjalan tidak bisa mendaftar dua kali, yang ditolak boleh daftar ulang', function () {
    isiFormMitra()->call('daftar')->assertHasNoErrors();

    isiFormMitra(['no_wa' => '085200000000'])->call('daftar')->assertHasErrors('form');
    expect(MitraProfile::count())->toBe(1);

    MitraProfile::query()->update(['status' => MitraStatus::Ditolak->value]);
    isiFormMitra()->call('daftar')->assertHasNoErrors();
    expect(MitraProfile::count())->toBe(2);
});

it('honeypot terisi tidak menyimpan data', function () {
    isiFormMitra(['website' => 'http://spam.test'])->call('daftar')->assertSet('kodeTerdaftar', 'MTR-TERKIRIM');
    expect(MitraProfile::count())->toBe(0);
});

it('berkas hanya bisa dibuka staf pengelola', function () {
    isiFormMitra()->call('daftar');
    $m = MitraProfile::sole();
    $url = route('mitra.berkas', ['mitra' => $m->id, 'jenis' => 'ktp']);

    $this->get($url)->assertRedirect();

    $teknisi = User::factory()->create();
    $teknisi->assignRole(RoleName::Teknisi->value);
    $this->actingAs($teknisi)->get($url)->assertForbidden();

    $admin = User::factory()->create();
    $admin->assignRole(RoleName::Admin->value);
    $this->actingAs($admin)->get($url)->assertOk();
    $this->actingAs($admin)->get(route('mitra.berkas', ['mitra' => $m->id, 'jenis' => 'stnk']))->assertNotFound();
});

it('admin melihat daftar & mengubah status dengan alasan tercatat', function () {
    isiFormMitra()->call('daftar');
    $m = MitraProfile::sole();
    $admin = User::factory()->create();
    $admin->assignRole(RoleName::Admin->value);

    Livewire::actingAs($admin)->test(ListMitras::class)->assertSuccessful()->assertCanSeeTableRecords([$m]);

    Livewire::actingAs($admin)->test(ViewMitra::class, ['record' => $m->getRouteKey()])
        ->assertSuccessful()
        ->callAction('ubahStatus', ['status' => MitraStatus::Seleksi->value, 'alasan' => 'Berkas lengkap, jadwalkan uji kompetensi.'])
        ->assertHasNoActionErrors();

    $m->refresh();
    expect($m->status)->toBe(MitraStatus::Seleksi)
        ->and($m->status_alasan)->toBe('Berkas lengkap, jadwalkan uji kompetensi.')
        ->and($m->statusLogs()->first()->oleh_user_id)->toBe($admin->id);
});

it('teknisi tidak bisa membuka menu mitra di admin', function () {
    $teknisi = User::factory()->create();
    $teknisi->assignRole(RoleName::Teknisi->value);

    expect(\App\Filament\Resources\MitraResource::canViewAny())->toBeFalse();
    $this->actingAs($teknisi);
    expect(\App\Filament\Resources\MitraResource::canViewAny())->toBeFalse();
});
