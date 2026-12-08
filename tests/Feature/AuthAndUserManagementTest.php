<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuthAndUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_is_idempotent_and_active_demo_accounts_can_login_to_role_dashboard(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 3);

        $accounts = [
            ['email' => 'pemilik@boimlaundry.test', 'headline' => 'Dashboard Rak Boim'],
            ['email' => 'gudang@boimlaundry.test', 'headline' => 'Kontrol Operasional Gudang'],
            ['email' => 'kasir@boimlaundry.test', 'headline' => 'Meja Operasional Kasir'],
        ];

        foreach ($accounts as $account) {
            $loginPage = $this->get('/login');
            $loginPage->assertOk();
            $loginPage->assertSee('Masuk ke Rak Boim');

            $response = $this->post('/login', [
                'email' => $account['email'],
                'password' => 'password123',
            ]);

            $response->assertRedirect(route('dashboard'));
            $this->assertAuthenticated();

            $dashboard = $this->get(route('dashboard'));
            $dashboard->assertOk();
            $dashboard->assertSee($account['headline']);
            $dashboard->assertSee('Monitor Beban Rak');
            $dashboard->assertSee('Daftar Cucian Aktif di Gudang');
            $dashboard->assertDontSee('Sign in to Rak Boim');
            $dashboard->assertDontSee('4 digit HP');

            $this->post(route('logout'))->assertRedirect(route('login'));
            $this->assertGuest();
        }
    }

    public function test_dashboard_renders_active_table_with_tracking_code_and_clean_zero_percent_rack_bars(): void
    {
        $this->seed(DatabaseSeeder::class);
        $pemilik = User::where('email', 'pemilik@boimlaundry.test')->firstOrFail();

        Schema::create('racks', function (Blueprint $table): void {
            $table->id();
            $table->string('rack_code')->unique();
            $table->string('name');
            $table->decimal('max_capacity_kg', 8, 2)->default(20);
            $table->decimal('current_load_kg', 8, 2)->default(0);
            $table->string('status')->default('tersedia');
            $table->timestamps();
        });

        Schema::create('services', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('unit')->default('kg');
            $table->unsignedInteger('price')->default(7000);
            $table->timestamps();
        });

        Schema::create('laundry_items', function (Blueprint $table): void {
            $table->id();
            $table->string('nota_code')->unique();
            $table->string('customer_name');
            $table->string('tracking_code')->nullable();
            $table->foreignId('service_id');
            $table->foreignId('rack_id');
            $table->decimal('weight_or_qty', 8, 2);
            $table->string('status')->default('di_gudang');
            $table->timestamps();
        });

        try {
            $rack1Id = DB::table('racks')->insertGetId([
                'rack_code' => 'RAK-01',
                'name' => 'Rak Kiloan A',
                'max_capacity_kg' => 20,
                'current_load_kg' => 12,
                'status' => 'tersedia',
            ]);
            DB::table('racks')->insert([
                'rack_code' => 'RAK-05',
                'name' => 'Rak Kosong',
                'max_capacity_kg' => 20,
                'current_load_kg' => 0,
                'status' => 'tersedia',
            ]);

            $serviceId = DB::table('services')->insertGetId([
                'name' => 'Cuci Komplit Reguler',
                'unit' => 'kg',
                'price' => 7000,
            ]);

            DB::table('laundry_items')->insert([
                [
                    'nota_code' => 'RB-001',
                    'customer_name' => 'Budi Santoso',
                    'tracking_code' => 'TRK-8821A',
                    'service_id' => $serviceId,
                    'rack_id' => $rack1Id,
                    'weight_or_qty' => 4.5,
                    'status' => 'di_gudang',
                ],
                [
                    'nota_code' => 'RB-002',
                    'customer_name' => 'Rina Marlina',
                    'tracking_code' => 'TRK-8822B',
                    'service_id' => $serviceId,
                    'rack_id' => $rack1Id,
                    'weight_or_qty' => 3.0,
                    'status' => 'siap_diambil',
                ],
                [
                    'nota_code' => 'RB-003',
                    'customer_name' => 'Doni Kurniawan',
                    'tracking_code' => 'TRK-8823C',
                    'service_id' => $serviceId,
                    'rack_id' => $rack1Id,
                    'weight_or_qty' => 2.5,
                    'status' => 'diambil',
                ],
            ]);

            $dashboard = $this->actingAs($pemilik)->get(route('dashboard'));
            $dashboard->assertOk();
            $dashboard->assertSee('lg:grid-cols-4');
            $dashboard->assertSee('Pelanggan &amp; Kode Lacak', false);
            $dashboard->assertSee('RB-001');
            $dashboard->assertSee('Budi Santoso');
            $dashboard->assertSee('TRK-8821A');
            $dashboard->assertSee('animate-bar-x');
            $dashboard->assertSee('width: 60%', false);
            $dashboard->assertDontSee('height: 0%', false);
            $dashboard->assertDontSee('width: 0%', false);
            $dashboard->assertSee('data-segmented-switcher');
            $dashboard->assertSee('data-hover-tooltip');
            $dashboard->assertSee('Diproses');
            $dashboard->assertSee('Siap Diambil');
            $dashboard->assertSee('Sudah Diambil');
            $dashboard->assertDontSee('Ready for Pickup');
            $dashboard->assertDontSee('Picked Up');
            $dashboard->assertDontSee('Timeline');
            $dashboard->assertDontSee('glass-kpi-obsidian');
            $dashboard->assertDontSee('4 digit HP');
        } finally {
            Schema::dropIfExists('laundry_items');
            Schema::dropIfExists('services');
            Schema::dropIfExists('racks');
        }
    }

    public function test_login_is_rejected_for_wrong_password_or_inactive_account(): void
    {
        $this->seed(DatabaseSeeder::class);

        $wrongPass = $this->from('/login')->post('/login', [
            'email' => 'pemilik@boimlaundry.test',
            'password' => 'salah-password',
        ]);
        $wrongPass->assertRedirect('/login');
        $wrongPass->assertSessionHasErrors('email');
        $this->assertGuest();

        $inactiveUser = User::factory()->kasir()->inactive()->create([
            'email' => 'nonaktif@boimlaundry.test',
            'password' => Hash::make('password123'),
        ]);

        $inactiveLogin = $this->from('/login')->post('/login', [
            'email' => $inactiveUser->email,
            'password' => 'password123',
        ]);
        $inactiveLogin->assertRedirect('/login');
        $inactiveLogin->assertSessionHasErrors('email');
        $this->assertGuest();

        // Jika akun dinonaktifkan saat masih memiliki sesi, RoleCheck langsung memutus akses.
        $activeStaff = User::factory()->kasir()->create();
        $activeStaff->update(['is_active' => false]);

        $this->actingAs($activeStaff)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_users_module_returns_403_for_kasir_and_manajemen_gudang(): void
    {
        $kasir = User::factory()->kasir()->create();
        $manajemen = User::factory()->manajemenGudang()->create();
        $target = User::factory()->kasir()->create();

        foreach ([$kasir, $manajemen] as $actor) {
            $this->actingAs($actor)->get(route('users.index'))->assertForbidden();
            $this->actingAs($actor)->get(route('users.create'))->assertForbidden();
            $this->actingAs($actor)->post(route('users.store'), [
                'name' => 'Ilegal Staff',
                'email' => 'ilegal@boimlaundry.test',
                'role' => User::ROLE_KASIR,
                'password' => 'password123',
            ])->assertForbidden();
            $this->actingAs($actor)->get(route('users.edit', $target))->assertForbidden();
            $this->actingAs($actor)->put(route('users.update', $target), [
                'name' => 'Diubah Ilegal',
                'email' => $target->email,
                'role' => User::ROLE_MANAJEMEN_GUDANG,
            ])->assertForbidden();
            $this->actingAs($actor)->patch(route('users.toggle-status', $target))->assertForbidden();
        }

        $this->assertDatabaseMissing('users', ['email' => 'ilegal@boimlaundry.test']);
    }

    public function test_pemilik_can_create_update_role_and_deactivate_staff_account(): void
    {
        $pemilik = User::factory()->pemilik()->create();

        // Tambah staf baru
        $createResp = $this->actingAs($pemilik)->post(route('users.store'), [
            'name' => 'Adhwa Pratama',
            'email' => 'adhwa@boimlaundry.test',
            'role' => User::ROLE_KASIR,
            'password' => 'rahasia123',
        ]);
        $createResp->assertRedirect(route('users.index'));
        $createResp->assertSessionHas('success');

        $staff = User::where('email', 'adhwa@boimlaundry.test')->firstOrFail();
        $this->assertSame(User::ROLE_KASIR, $staff->role);
        $this->assertTrue($staff->is_active);
        $this->assertTrue(Hash::check('rahasia123', $staff->password));

        // Ubah peran tanpa mengganti kata sandi (opsional)
        $updateResp = $this->actingAs($pemilik)->put(route('users.update', $staff), [
            'name' => 'Adhwa Pratama',
            'email' => 'adhwa@boimlaundry.test',
            'role' => User::ROLE_MANAJEMEN_GUDANG,
            'password' => '',
        ]);
        $updateResp->assertRedirect(route('users.index'));

        $staff->refresh();
        $this->assertSame(User::ROLE_MANAJEMEN_GUDANG, $staff->role);
        $this->assertTrue(Hash::check('rahasia123', $staff->password));

        // Nonaktifkan akun staf
        $toggleResp = $this->actingAs($pemilik)->patch(route('users.toggle-status', $staff));
        $toggleResp->assertRedirect(route('users.index'));
        $this->assertFalse($staff->fresh()->is_active);

        // Pastikan akun nonaktif ditolak saat login
        $this->post(route('logout'));
        $failedLogin = $this->from('/login')->post('/login', [
            'email' => 'adhwa@boimlaundry.test',
            'password' => 'rahasia123',
        ]);
        $failedLogin->assertRedirect('/login');
        $failedLogin->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_pemilik_cannot_deactivate_self_or_downgrade_own_role_and_ui_shows_akun_anda(): void
    {
        $pemilik = User::factory()->pemilik()->create([
            'name' => 'Raffata Pemilik',
        ]);

        // UI menampilkan label "Akun Anda" disabled
        $indexResp = $this->actingAs($pemilik)->get(route('users.index'));
        $indexResp->assertOk();
        $indexResp->assertSee('Akun Anda');
        $indexResp->assertDontSee('Your Account');
        $indexResp->assertSee('disabled', false);

        // Guard backend tolak toggle-status akun sendiri
        $selfToggle = $this->actingAs($pemilik)->patch(route('users.toggle-status', $pemilik));
        $selfToggle->assertRedirect(route('users.index'));
        $selfToggle->assertSessionHas('error');
        $this->assertTrue($pemilik->fresh()->is_active);

        // Guard backend tolak downgrade peran akun sendiri
        $selfDowngrade = $this->actingAs($pemilik)->from(route('users.edit', $pemilik))->put(route('users.update', $pemilik), [
            'name' => 'Raffata Pemilik',
            'email' => $pemilik->email,
            'role' => User::ROLE_KASIR,
        ]);
        $selfDowngrade->assertRedirect(route('users.edit', $pemilik));
        $selfDowngrade->assertSessionHasErrors('role');
        $this->assertSame(User::ROLE_PEMILIK, $pemilik->fresh()->role);
    }

    public function test_uppercase_duplicate_email_fails_validation_cleanly_and_login_is_rate_limited(): void
    {
        $this->seed(DatabaseSeeder::class);
        $pemilik = User::where('email', 'pemilik@boimlaundry.test')->firstOrFail();

        // Duplikat huruf kapital harus tertangkap oleh aturan validasi (bukan 500 SQLite constraint)
        $dupStore = $this->actingAs($pemilik)->from(route('users.create'))->post(route('users.store'), [
            'name' => 'Kasir Duplikat',
            'email' => '  KASIR@boimlaundry.test  ',
            'role' => User::ROLE_KASIR,
            'password' => 'password123',
        ]);
        $dupStore->assertRedirect(route('users.create'));
        $dupStore->assertSessionHasErrors('email');

        $gudang = User::where('email', 'gudang@boimlaundry.test')->firstOrFail();
        $dupUpdate = $this->actingAs($pemilik)->from(route('users.edit', $gudang))->put(route('users.update', $gudang), [
            'name' => $gudang->name,
            'email' => 'KASIR@BOIMLAUNDRY.TEST',
            'role' => User::ROLE_MANAJEMEN_GUDANG,
        ]);
        $dupUpdate->assertRedirect(route('users.edit', $gudang));
        $dupUpdate->assertSessionHasErrors('email');

        // Percobaan login beruntun melebihi 6x/menit mengembalikan HTTP 429
        $this->post(route('logout'));
        $clientServer = ['REMOTE_ADDR' => '10.99.99.99'];
        for ($attempt = 1; $attempt <= 6; $attempt++) {
            $this->withServerVariables($clientServer)->post('/login', [
                'email' => 'pemilik@boimlaundry.test',
                'password' => 'salah-terus',
            ])->assertStatus(302);
        }

        $this->withServerVariables($clientServer)->post('/login', [
            'email' => 'pemilik@boimlaundry.test',
            'password' => 'salah-terus',
        ])->assertStatus(429);
    }

    public function test_clear_frosted_sidebar_and_uc20_user_table_match_contract(): void
    {
        $this->seed(DatabaseSeeder::class);

        $pemilik = User::where('email', 'pemilik@boimlaundry.test')->firstOrFail();
        $kasir = User::where('email', 'kasir@boimlaundry.test')->firstOrFail();

        // Simplified single-panel sidebar (tanpa strip AKSI & tanpa duplikasi profil), True Apple Monochrome Liquid Glass, Laporan Pemilik
        $dashResp = $this->actingAs($pemilik)->get(route('dashboard'));
        $dashResp->assertOk();
        $dashResp->assertSee('liquid-dot-grid');
        $dashResp->assertSee('liquid-ribbon-1');
        $dashResp->assertSee('liquid-ribbon-2');
        $dashResp->assertSee('liquid-ribbon-3');
        $dashResp->assertSee('liquid-shell');
        $dashResp->assertSee('liquid-chrome');
        $dashResp->assertSee('liquid-card');
        $dashResp->assertSee('liquid-pill');
        $dashResp->assertSee('obsidian-pill');
        $dashResp->assertDontSee('orb-platinum');
        $dashResp->assertDontSee('orb-graphite');
        $dashResp->assertDontSee('orb-soft-charcoal');
        $dashResp->assertSee('glass-sidebar-clear');
        $dashResp->assertSee('data-sliding-nav');
        $dashResp->assertSee('sidebar-sliding-pill');
        $dashResp->assertSee('sidebar-nav-active');
        $dashResp->assertSee('sidebar-logout-btn');
        $dashResp->assertSee('data-sidebar-collapse-toggle');
        $dashResp->assertSee('data-sidebar-search-trigger');
        $dashResp->assertSee('id="sidebar-search"', false);
        $dashResp->assertSee('Ctrl+K');
        $dashResp->assertDontSee('id="topbar-search"', false);
        $dashResp->assertDontSee('sidebar-aksi-strip');
        $dashResp->assertSee('rakboim_sidebar_expanded');
        $dashResp->assertSee('PANTAUAN');
        $dashResp->assertSee('Kapasitas Gudang');
        $dashResp->assertSee('Keluar');
        $dashResp->assertSee('title="Laporan"', false);
        $dashResp->assertDontSee('MONITORING');
        $dashResp->assertDontSee('Warehouse Capacity');
        $dashResp->assertDontSee('Sign Out');
        $dashResp->assertDontSee('Go Pro');
        $dashResp->assertDontSee('WIDGETS');
        $dashResp->assertDontSee('PROJECTS');

        $html = $dashResp->getContent();
        $this->assertSame(1, substr_count($html, 'aria-label="Logo Rak Boim"'));
        // Profil user (selain Top Bar) tidak diduplikasi di dalam sidebar
        $asideHtml = Str::between($html, 'id="app-sidebar"', '</aside>');
        $this->assertStringNotContainsString($pemilik->name, $asideHtml);
        $this->assertStringContainsString($pemilik->name, $html);

        // Kasir tidak memiliki link Laporan khusus Pemilik di sidebar
        $kasirDash = $this->actingAs($kasir)->get(route('dashboard'));
        $kasirDash->assertOk();
        $kasirDash->assertDontSee('title="Laporan"', false);

        // Halaman /users selaras UC-20 & Bahasa Indonesia PAW
        $usersResp = $this->actingAs($pemilik)->get(route('users.index'));
        $usersResp->assertOk();
        $usersResp->assertSee('Manajemen Akun &amp; Peran', false);
        $usersResp->assertSee('Kelola akun Pemilik, Manajemen Gudang, dan Kasir. Akun yang sedang login tidak dapat dinonaktifkan sendiri.');
        $usersResp->assertSee('Pos Tugas');
        $usersResp->assertSee('Pemilik Outlet &amp; Audit Master', false);
        $usersResp->assertSee('Manajemen Gudang &amp; Approval', false);
        $usersResp->assertSee('Kasir Depan &amp; Penerimaan Barang', false);
        $usersResp->assertSee('pemilik@boimlaundry.test');
        $usersResp->assertSee('gudang@boimlaundry.test');
        $usersResp->assertSee('kasir@boimlaundry.test');
        $usersResp->assertSee('Akun Anda');
        $usersResp->assertSee('Nonaktifkan');
        $usersResp->assertSee('btn-danger-soft');
        $usersResp->assertDontSee('Account &amp; Role Management', false);
        $usersResp->assertDontSee('Your Account');
        $usersResp->assertDontSee('Deactivate');
        $usersResp->assertDontSee('@mrboim.test');
        $usersResp->assertDontSee('Pemilik Only');
    }
}
