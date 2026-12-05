<?php

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(fn () => $this->seed(RolesAndPermissionsSeeder::class));

it('admin bisa membuka daftar & form Info Aplikasi', function () {
    $admin = tap(User::factory()->create(), fn ($u) => $u->assignRole('admin'));

    $this->actingAs($admin)->get('/admin/info-aplikasis')->assertOk();
    $this->actingAs($admin)->get('/admin/info-aplikasis/create')->assertOk();
});

it('teknisi tidak boleh membuka Info Aplikasi di panel admin', function () {
    $teknisi = tap(User::factory()->create(), fn ($u) => $u->assignRole('teknisi'));

    $this->actingAs($teknisi)->get('/admin/info-aplikasis')->assertForbidden();
});
