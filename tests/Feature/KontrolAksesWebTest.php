<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Filament\Pages\KontrolAksesWeb;
use App\Models\User;
use App\Models\WebAccessSetting;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class KontrolAksesWebTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function user(RoleName $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role->value);

        return $user;
    }

    public function test_bawaan_terbuka_lalu_bisa_ditutup_owner(): void
    {
        $teknisi = $this->user(RoleName::Teknisi);
        $this->actingAs($teknisi)->get('/teknisi')->assertOk();

        $this->actingAs($this->user(RoleName::Owner));
        Livewire::test(KontrolAksesWeb::class)
            ->set('teknisiBuka', false)
            ->set('portalBuka', false)
            ->call('simpan')
            ->assertHasNoErrors();

        $this->actingAs($teknisi)->get('/teknisi')->assertStatus(503)->assertSee('aplikasi PACCING');
        $this->get('/portal/login')->assertStatus(503);
        $this->get('/')->assertOk();
        $this->get('/mitra/daftar')->assertOk();

        auth()->logout();
        $this->flushSession();
        $this->get('/login')->assertStatus(503)->assertSee('Masuk sebagai admin');
        $this->get('/admin/login')->assertOk();
    }

    public function test_menutup_satu_bagian_tidak_mengganggu_yang_lain(): void
    {
        WebAccessSetting::create(['teknisi_buka' => false]);

        $this->get('/login')->assertStatus(503);
        $this->get('/portal/login')->assertOk();
    }

    public function test_menu_hanya_untuk_owner(): void
    {
        foreach ([RoleName::Admin, RoleName::Finance, RoleName::Hr] as $role) {
            $this->flushSession();
            $this->actingAs($this->user($role));
            $this->assertFalse(KontrolAksesWeb::canAccess());
            $this->get('/admin/akses-web')->assertForbidden();
        }

        $this->flushSession();
        $this->actingAs($this->user(RoleName::Owner));
        $this->get('/admin/akses-web')->assertOk()->assertSee('Web Teknisi');
    }
}
