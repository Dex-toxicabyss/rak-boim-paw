<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuthAndUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_never_exposes_seeded_credentials(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('password123')
            ->assertDontSee('pemilik@boimlaundry.test')
            ->assertDontSee('Demo Seeder Accounts');
    }

    public function test_reseeding_preserves_changed_password_role_and_account_status(): void
    {
        $this->seed();
        $user = User::where('email', 'kasir@boimlaundry.test')->firstOrFail();
        $password = Hash::make('changed-private-test-password');
        $user->forceFill(['password' => $password, 'is_active' => false, 'role' => User::ROLE_MANAJEMEN_GUDANG])->save();

        $this->seed();

        $user->refresh();
        $this->assertSame($password, $user->password);
        $this->assertFalse($user->is_active);
        $this->assertSame(User::ROLE_MANAJEMEN_GUDANG, $user->role);
    }

    public function test_production_seeding_does_not_use_the_public_demo_password(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');
        try {
            $seeder = new DatabaseSeeder;
            $seeder->setContainer($this->app);
            $seeder->__invoke();
            foreach (User::all() as $user) {
                $this->assertFalse(Hash::check('password123', $user->password));
            }
        } finally {
            $this->app->detectEnvironment(fn (): string => 'testing');
        }
    }

    public function test_seeder_is_idempotent_and_active_demo_accounts_can_login_to_role_dashboard(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 5);

        $this->get('/')->assertRedirect(route('login'));

        $accounts = [
            ['email' => 'pemilik@boimlaundry.test', 'password' => 'password123', 'headline' => 'Rak Boim Dashboard'],
            ['email' => 'gudang@boimlaundry.test', 'password' => 'password123', 'headline' => 'Warehouse Operations Control'],
            ['email' => 'kasir@boimlaundry.test', 'password' => 'password123', 'headline' => 'Cashier Operations Desk'],
            ['email' => 'demo@boimlaundry.test', 'password' => 'demo12345', 'headline' => 'Rak Boim Dashboard'],
        ];

        foreach ($accounts as $account) {
            $loginPage = $this->get('/login');
            $loginPage->assertOk();
            $loginPage->assertSee('Sign in to Rak Boim');

            $response = $this->post('/login', [
                'email' => $account['email'],
                'password' => $account['password'],
            ]);

            $response->assertRedirect(route('dashboard'));
            $this->assertAuthenticated();
            $this->get('/')->assertRedirect(route('dashboard'));

            $dashboard = $this->get(route('dashboard'));
            $dashboard->assertOk();
            $dashboard->assertSee($account['headline']);
            $dashboard->assertSee('Rack Load Monitor');
            $dashboard->assertSee('Laundry Workspace');
            $dashboard->assertDontSee('Active Laundry in Warehouse');
            $dashboard->assertDontSee('Masuk ke Rak Boim');
            $dashboard->assertDontSee('4 digit HP');

            $this->post(route('logout'))->assertRedirect(route('login'));
            $this->assertGuest();
        }
    }

    public function test_dashboard_renders_active_table_with_tracking_code_and_clean_zero_percent_rack_bars(): void
    {
        $this->seed(DatabaseSeeder::class);
        $pemilik = User::where('email', 'pemilik@boimlaundry.test')->firstOrFail();

        $hadRak = Schema::hasTable('rak');
        $hadPenempatan = Schema::hasTable('penempatan_rak');
        $hadCucian = Schema::hasTable('cucian');
        $hadLayanan = Schema::hasTable('layanan');
        $hadRacks = Schema::hasTable('racks');
        $hadServices = Schema::hasTable('services');
        $hadLaundryItems = Schema::hasTable('laundry_items');

        if ($hadRak) {
            if ($hadPenempatan) {
                DB::table('penempatan_rak')->delete();
            }
            DB::table('rak')->delete();
            $rakCodeCol = Schema::hasColumn('rak', 'kode_rak') ? 'kode_rak' : 'rack_code';
            $rakCapCol = Schema::hasColumn('rak', 'kapasitas_kg') ? 'kapasitas_kg' : 'max_capacity_kg';
            $r1 = [$rakCodeCol => 'RAK-01', $rakCapCol => 20];
            $r5 = [$rakCodeCol => 'RAK-05', $rakCapCol => 20];
            if (Schema::hasColumn('rak', 'nama_rak')) {
                $r1['nama_rak'] = 'Rak Kiloan A';
                $r5['nama_rak'] = 'Rak Kosong';
            }
            $rack1Id = DB::table('rak')->insertGetId($r1);
            DB::table('rak')->insert($r5);

            if (! $hadPenempatan) {
                Schema::create('penempatan_rak', function (Blueprint $table): void {
                    $table->bigIncrements('id_penempatan');
                    $table->unsignedBigInteger('id_cucian');
                    $table->unsignedBigInteger('id_rak');
                    $table->decimal('berat_kg', 8, 2)->default(0);
                    $table->timestamp('keluar_rak_pada')->nullable();
                });
            }
        } elseif (! $hadRacks) {
            Schema::create('racks', function (Blueprint $table): void {
                $table->id();
                $table->string('rack_code')->unique();
                $table->string('name');
                $table->decimal('max_capacity_kg', 8, 2)->default(20);
                $table->decimal('current_load_kg', 8, 2)->default(0);
                $table->string('status')->default('tersedia');
                $table->timestamps();
            });
        }

        if ($hadCucian && $hadLayanan) {
            DB::table('detail_cucian')->delete();
            DB::table('permintaan_hapus')->delete();
            DB::table('cucian')->delete();
            $serviceId = DB::table('layanan')->value('id_layanan');
        } elseif (! $hadServices) {
            Schema::create('services', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('unit')->default('kg');
                $table->unsignedInteger('price')->default(7000);
                $table->timestamps();
            });
        }

        if (! $hadCucian && ! $hadLaundryItems) {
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
        }

        try {
            if (! $hadRak) {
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
            }

            if ($hadCucian && $hadLayanan) {
                $li1Id = DB::table('cucian')->insertGetId([
                    'no_nota' => 'RB-001',
                    'kode_lacak' => 'TRK-8821A',
                    'nama_pelanggan' => 'Budi Santoso',
                    'diterima_oleh' => $pemilik->id,
                    'status_cucian' => 'diproses',
                    'status_bayar' => 'belum_lunas',
                ]);
                $li2Id = DB::table('cucian')->insertGetId([
                    'no_nota' => 'RB-002',
                    'kode_lacak' => 'TRK-8822B',
                    'nama_pelanggan' => 'Rina Marlina',
                    'diterima_oleh' => $pemilik->id,
                    'status_cucian' => 'siap_diambil',
                    'status_bayar' => 'lunas',
                ]);
                $li3Id = DB::table('cucian')->insertGetId([
                    'no_nota' => 'RB-003',
                    'kode_lacak' => 'TRK-8823C',
                    'nama_pelanggan' => 'Doni Kurniawan',
                    'diterima_oleh' => $pemilik->id,
                    'status_cucian' => 'sudah_diambil',
                    'status_bayar' => 'lunas',
                    'waktu_diambil' => now(),
                ]);
                DB::table('detail_cucian')->insert([
                    ['id_cucian' => $li1Id, 'id_layanan' => $serviceId, 'jumlah' => 4.5, 'tarif_saat_transaksi' => 8000],
                    ['id_cucian' => $li2Id, 'id_layanan' => $serviceId, 'jumlah' => 3.0, 'tarif_saat_transaksi' => 8000],
                    ['id_cucian' => $li3Id, 'id_layanan' => $serviceId, 'jumlah' => 2.5, 'tarif_saat_transaksi' => 8000],
                ]);
            } else {
                $serviceId = DB::table('services')->insertGetId([
                    'name' => 'Wash + Iron (Regular 72h)',
                    'unit' => 'kg',
                    'price' => 8000,
                ]);

                $li1Id = DB::table('laundry_items')->insertGetId([
                    'nota_code' => 'RB-001',
                    'customer_name' => 'Budi Santoso',
                    'tracking_code' => 'TRK-8821A',
                    'service_id' => $serviceId,
                    'rack_id' => $rack1Id,
                    'weight_or_qty' => 4.5,
                    'status' => 'di_gudang',
                ]);
                DB::table('laundry_items')->insert([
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
            }

            if ($hadRak) {
                DB::table('penempatan_rak')->insert([
                    'id_cucian' => $li1Id,
                    'id_rak' => $rack1Id,
                    'dicatat_oleh' => $pemilik->id,
                    'berat_kg' => 12.0,
                    'keluar_rak_pada' => null,
                ]);
            }

            $dashboard = $this->actingAs($pemilik)->get(route('dashboard'));
            $dashboard->assertOk();
            $dashboard->assertSee('lg:grid-cols-4');
            $dashboard->assertSee('Customer &amp; Tracking Code', false);
            $dashboard->assertSee('RB-001');
            $dashboard->assertSee('Budi Santoso');
            $dashboard->assertSee('TRK-8821A');
            $dashboard->assertSee('animate-bar-x');
            $dashboard->assertSee('width: 60%', false);
            $dashboard->assertDontSee('height: 0%', false);
            $dashboard->assertDontSee('width: 0%', false);
            $dashboard->assertSee('data-segmented-switcher');
            $dashboard->assertSee('data-hover-tooltip');
            $dashboard->assertSee('Processing');
            $dashboard->assertSee('Ready for Pickup');
            $dashboard->assertSee('Picked Up');
            $dashboard->assertSee('Laundry Workspace');
            $dashboard->assertSee('data-view-count="list"', false);
            $dashboard->assertSee('data-view-count="board"', false);
            $dashboard->assertSee('2 items shown');
            $dashboard->assertSee('3 items shown');
            $dashboard->assertSee('flex flex-wrap items-center justify-between gap-2', false);
            $dashboard->assertDontSee('Siap Diambil');
            $dashboard->assertDontSee('Sudah Diambil');
            $dashboard->assertDontSee('Timeline');
            $dashboard->assertDontSee('glass-kpi-obsidian');
            $dashboard->assertDontSee('4 digit HP');
        } finally {
            if (! $hadLaundryItems) {
                Schema::dropIfExists('laundry_items');
            }
            if (! $hadServices) {
                Schema::dropIfExists('services');
            }
            if (! $hadRacks) {
                Schema::dropIfExists('racks');
            }
            if ($hadRak && ! $hadPenempatan) {
                Schema::dropIfExists('penempatan_rak');
            }
        }
    }

    public function test_login_is_rejected_for_wrong_password_or_inactive_account(): void
    {
        $this->seed(DatabaseSeeder::class);

        $wrongPass = $this->from('/login')->post('/login', [
            'email' => 'pemilik@boimlaundry.test',
            'password' => 'wrong-password',
        ]);
        $wrongPass->assertRedirect('/login');
        $wrongPass->assertSessionHasErrors('email');
        $this->assertGuest();

        $inactiveUser = User::where('email', 'nonaktif@boimlaundry.test')->firstOrFail();
        $this->assertFalse($inactiveUser->is_active);

        $inactiveLogin = $this->from('/login')->post('/login', [
            'email' => $inactiveUser->email,
            'password' => 'password123',
        ]);
        $inactiveLogin->assertRedirect('/login');
        $inactiveLogin->assertSessionHasErrors('email');
        $this->assertGuest();

        // When an account is deactivated mid-session, RoleCheck immediately revokes access.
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
                'name' => 'Unauthorized Staff',
                'email' => 'ilegal@boimlaundry.test',
                'role' => User::ROLE_KASIR,
                'password' => 'password123',
            ])->assertForbidden();
            $this->actingAs($actor)->get(route('users.edit', $target))->assertForbidden();
            $this->actingAs($actor)->put(route('users.update', $target), [
                'name' => 'Unauthorized Edit',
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

        // Create new staff member
        $createResp = $this->actingAs($pemilik)->post(route('users.store'), [
            'name' => 'Adhwa Pratama',
            'email' => 'adhwa@boimlaundry.test',
            'role' => User::ROLE_KASIR,
            'password' => 'secret1234',
        ]);
        $createResp->assertRedirect(route('users.index'));
        $createResp->assertSessionHas('success');

        $staff = User::where('email', 'adhwa@boimlaundry.test')->firstOrFail();
        $this->assertSame(User::ROLE_KASIR, $staff->role);
        $this->assertTrue($staff->is_active);
        $this->assertTrue(Hash::check('secret1234', $staff->password));

        // Update role without changing password (optional)
        $updateResp = $this->actingAs($pemilik)->put(route('users.update', $staff), [
            'name' => 'Adhwa Pratama',
            'email' => 'adhwa@boimlaundry.test',
            'role' => User::ROLE_MANAJEMEN_GUDANG,
            'password' => '',
        ]);
        $updateResp->assertRedirect(route('users.index'));

        $staff->refresh();
        $this->assertSame(User::ROLE_MANAJEMEN_GUDANG, $staff->role);
        $this->assertTrue(Hash::check('secret1234', $staff->password));

        // Deactivate staff account
        $toggleResp = $this->actingAs($pemilik)->patch(route('users.toggle-status', $staff));
        $toggleResp->assertRedirect(route('users.index'));
        $this->assertFalse($staff->fresh()->is_active);

        // Verify deactivated account is blocked from signing in
        $this->post(route('logout'));
        $failedLogin = $this->from('/login')->post('/login', [
            'email' => 'adhwa@boimlaundry.test',
            'password' => 'secret1234',
        ]);
        $failedLogin->assertRedirect('/login');
        $failedLogin->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_pemilik_cannot_deactivate_self_or_downgrade_own_role_and_ui_shows_your_account(): void
    {
        $pemilik = User::factory()->pemilik()->create([
            'name' => 'Raffata Pemilik',
        ]);

        // UI displays disabled "Your Account" button
        $indexResp = $this->actingAs($pemilik)->get(route('users.index'));
        $indexResp->assertOk();
        $indexResp->assertSee('Your Account');
        $indexResp->assertDontSee('Akun Anda');
        $indexResp->assertSee('disabled', false);

        // Backend guard rejects self toggle-status
        $selfToggle = $this->actingAs($pemilik)->patch(route('users.toggle-status', $pemilik));
        $selfToggle->assertRedirect(route('users.index'));
        $selfToggle->assertSessionHas('error');
        $this->assertTrue($pemilik->fresh()->is_active);

        // Backend guard rejects self role downgrade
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

        // Uppercase duplicate must be caught cleanly by validation (not a 500 SQLite constraint)
        $dupStore = $this->actingAs($pemilik)->from(route('users.create'))->post(route('users.store'), [
            'name' => 'Duplicate Cashier',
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

        // Sequential failed login attempts >6/min return HTTP 429
        $this->post(route('logout'));
        $clientServer = ['REMOTE_ADDR' => '10.99.99.99'];
        for ($attempt = 1; $attempt <= 6; $attempt++) {
            $this->withServerVariables($clientServer)->post('/login', [
                'email' => 'pemilik@boimlaundry.test',
                'password' => 'wrong-pass',
            ])->assertStatus(302);
        }

        $this->withServerVariables($clientServer)->post('/login', [
            'email' => 'pemilik@boimlaundry.test',
            'password' => 'wrong-pass',
        ])->assertStatus(429);
    }

    public function test_clear_frosted_sidebar_and_uc20_user_table_match_contract(): void
    {
        $this->seed(DatabaseSeeder::class);

        $pemilik = User::where('email', 'pemilik@boimlaundry.test')->firstOrFail();
        $kasir = User::where('email', 'kasir@boimlaundry.test')->firstOrFail();

        // Simplified single-panel sidebar, True Apple Monochrome Liquid Glass, Owner Reports link, 100% English UI
        if (Schema::hasTable('cucian')) {
            if (Schema::hasTable('penempatan_rak')) {
                DB::table('penempatan_rak')->delete();
            }
            DB::table('detail_cucian')->delete();
            DB::table('permintaan_hapus')->delete();
            DB::table('cucian')->delete();
        }
        $dashResp = $this->actingAs($pemilik)->get(route('dashboard'));
        $dashResp->assertOk();
        $dashResp->assertSee('liquid-dot-grid');
        $dashResp->assertSee('liquid-ribbon-1');
        $dashResp->assertSee('liquid-ribbon-2');
        $dashResp->assertSee('liquid-ribbon-3');
        $dashResp->assertSee('liquid-sheen-1');
        $dashResp->assertSee('liquid-sheen-2');
        $dashResp->assertSee('liquid-sheen-3');
        $dashResp->assertSee('liquid-shell');
        $dashResp->assertSee('liquid-chrome');
        $dashResp->assertSee('liquid-card');
        $dashResp->assertSee('liquid-inset');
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
        $dashResp->assertSee('MONITORING');
        $dashResp->assertSee('Warehouse Capacity');
        $dashResp->assertSee('Sign Out');
        $dashResp->assertSee('title="Reports"', false);
        $dashResp->assertDontSee('PANTAUAN');
        $dashResp->assertDontSee('Kapasitas Gudang');
        $dashResp->assertDontSee('Keluar');
        $dashResp->assertDontSee('Go Pro');
        $dashResp->assertDontSee('WIDGETS');
        $dashResp->assertDontSee('PROJECTS');

        $html = $dashResp->getContent();
        $this->assertSame(1, substr_count($html, 'aria-label="Rak Boim Logo"'));
        // User identity is only in Top Bar, never duplicated inside sidebar
        $asideHtml = Str::between($html, 'id="app-sidebar"', '</aside>');
        $this->assertStringNotContainsString($pemilik->name, $asideHtml);
        $this->assertStringContainsString($pemilik->name, $html);

        // Cashier does not see Owner-only Reports link in sidebar
        $kasirDash = $this->actingAs($kasir)->get(route('dashboard'));
        $kasirDash->assertOk();
        $kasirDash->assertDontSee('title="Reports"', false);

        // /users page aligns with UC-20 in 100% English
        $usersResp = $this->actingAs($pemilik)->get(route('users.index'));
        $usersResp->assertOk();
        $usersResp->assertSee('Account &amp; Role Management', false);
        $usersResp->assertSee('Manage Owner, Warehouse Manager, and Cashier accounts. Signed-in accounts cannot deactivate themselves.');
        $usersResp->assertSee('Workstation');
        $usersResp->assertSee('Outlet Owner &amp; Audit Master', false);
        $usersResp->assertSee('Warehouse &amp; Rack Control', false);
        $usersResp->assertSee('Front Desk &amp; Intake', false);
        $usersResp->assertSee('pemilik@boimlaundry.test');
        $usersResp->assertSee('gudang@boimlaundry.test');
        $usersResp->assertSee('kasir@boimlaundry.test');
        $usersResp->assertSee('nonaktif@boimlaundry.test');
        $usersResp->assertSee('Your Account');
        $usersResp->assertSee('Deactivate');
        $usersResp->assertSee('Activate');
        $usersResp->assertSee('btn-danger-soft');
        $usersResp->assertDontSee('Manajemen Akun');
        $usersResp->assertDontSee('Akun Anda');
        $usersResp->assertDontSee('Nonaktifkan');
        $usersResp->assertDontSee('@mrboim.test');
        $usersResp->assertDontSee('Pemilik Only');
    }

    public function test_dashboard_supports_erd_final_seven_tables_with_soft_delete_and_active_rack_load(): void
    {
        $this->seed(DatabaseSeeder::class);
        $pemilik = User::where('email', 'pemilik@boimlaundry.test')->firstOrFail();

        $hadRak = Schema::hasTable('rak');
        $hadLayanan = Schema::hasTable('layanan');
        $hadCucian = Schema::hasTable('cucian');
        $hadDetailCucian = Schema::hasTable('detail_cucian');
        $hadPenempatan = Schema::hasTable('penempatan_rak');
        $hadPermintaan = Schema::hasTable('permintaan_hapus');

        if (! $hadRak) {
            Schema::create('rak', function (Blueprint $table): void {
                $table->bigIncrements('id_rak');
                $table->string('kode_rak')->unique();
                $table->string('nama_rak');
                $table->decimal('kapasitas_kg', 8, 2)->default(20);
                $table->boolean('aktif')->default(true);
                $table->timestamps();
            });
        } else {
            if ($hadPenempatan) {
                DB::table('penempatan_rak')->delete();
            }
            DB::table('rak')->delete();
        }

        if (! $hadLayanan) {
            Schema::create('layanan', function (Blueprint $table): void {
                $table->bigIncrements('id_layanan');
                $table->string('nama_layanan');
                $table->string('satuan')->default('kg');
                $table->unsignedInteger('tarif')->default(7000);
                $table->timestamps();
            });
        }

        if (! $hadCucian) {
            Schema::create('cucian', function (Blueprint $table): void {
                $table->bigIncrements('id_cucian');
                $table->string('no_nota')->unique();
                $table->string('nama_pelanggan');
                $table->string('kode_lacak')->nullable();
                $table->string('status_cucian')->default('diproses');
                $table->string('status_bayar')->default('belum_lunas');
                $table->timestamp('dihapus_pada')->nullable();
                $table->timestamps();
            });
        } else {
            if ($hadPenempatan) {
                DB::table('penempatan_rak')->delete();
            }
            DB::table('detail_cucian')->delete();
            DB::table('permintaan_hapus')->delete();
            DB::table('cucian')->delete();
        }

        if (! $hadDetailCucian) {
            Schema::create('detail_cucian', function (Blueprint $table): void {
                $table->bigIncrements('id_detail');
                $table->unsignedBigInteger('id_cucian');
                $table->unsignedBigInteger('id_layanan');
                $table->decimal('jumlah', 8, 2)->default(2);
                $table->timestamps();
            });
        }

        if (! $hadPenempatan) {
            Schema::create('penempatan_rak', function (Blueprint $table): void {
                $table->bigIncrements('id_penempatan');
                $table->unsignedBigInteger('id_cucian');
                $table->unsignedBigInteger('id_rak');
                $table->decimal('berat_kg', 8, 2)->default(0);
                $table->timestamp('masuk_rak_pada')->nullable();
                $table->timestamp('keluar_rak_pada')->nullable();
                $table->timestamps();
            });
        }

        if (! $hadPermintaan) {
            Schema::create('permintaan_hapus', function (Blueprint $table): void {
                $table->bigIncrements('id_permintaan');
                $table->unsignedBigInteger('id_cucian');
                $table->string('status_verifikasi')->default('menunggu');
                $table->timestamps();
            });
        }

        try {
            $r1 = ['kode_rak' => 'RAK-01', 'kapasitas_kg' => 20, 'aktif' => true];
            $r5 = ['kode_rak' => 'RAK-05', 'kapasitas_kg' => 20, 'aktif' => true];
            if (Schema::hasColumn('rak', 'nama_rak')) {
                $r1['nama_rak'] = 'Kilo Rack A';
                $r5['nama_rak'] = 'Empty Rack E';
            }
            $rak1Id = DB::table('rak')->insertGetId($r1);
            $rak5Id = DB::table('rak')->insertGetId($r5);

            $layananRow = [
                'nama_layanan' => 'Regular Full Wash',
                'satuan' => 'kg',
            ];
            if (Schema::hasColumn('layanan', 'kategori')) {
                $layananRow['kategori'] = 'kiloan';
            }
            if (Schema::hasColumn('layanan', 'tarif_aktif')) {
                $layananRow['tarif_aktif'] = 7000;
            }
            if (Schema::hasColumn('layanan', 'tarif')) {
                $layananRow['tarif'] = 7000;
            }
            $layananId = DB::table('layanan')->insertGetId($layananRow);

            $cucianBase1 = [
                'no_nota' => 'RB-101',
                'nama_pelanggan' => 'Andi Wijaya',
                'kode_lacak' => 'TRK-7711A',
                'status_cucian' => 'diproses',
                'status_bayar' => 'lunas',
                'dihapus_pada' => null,
            ];
            $cucianBase2 = [
                'no_nota' => 'RB-102',
                'nama_pelanggan' => 'Sari Kusuma',
                'kode_lacak' => 'TRK-7712B',
                'status_cucian' => 'siap_diambil',
                'status_bayar' => 'belum_lunas',
                'dihapus_pada' => null,
            ];
            $cucianBase3 = [
                'no_nota' => 'RB-103',
                'nama_pelanggan' => 'Soft Deleted Row',
                'kode_lacak' => 'TRK-7713C',
                'status_cucian' => 'diproses',
                'status_bayar' => 'lunas',
                'dihapus_pada' => now(),
            ];
            if (Schema::hasColumn('cucian', 'diterima_oleh')) {
                $cucianBase1['diterima_oleh'] = $pemilik->id;
                $cucianBase2['diterima_oleh'] = $pemilik->id;
                $cucianBase3['diterima_oleh'] = $pemilik->id;
            }
            $cucian1Id = DB::table('cucian')->insertGetId($cucianBase1);
            $cucian2Id = DB::table('cucian')->insertGetId($cucianBase2);
            $deletedCucianId = DB::table('cucian')->insertGetId($cucianBase3);

            $hasTarifCol = Schema::hasColumn('detail_cucian', 'tarif_saat_transaksi');
            DB::table('detail_cucian')->insert([
                array_merge(['id_cucian' => $cucian1Id, 'id_layanan' => $layananId, 'jumlah' => 4.0], $hasTarifCol ? ['tarif_saat_transaksi' => 7000] : []),
                array_merge(['id_cucian' => $cucian2Id, 'id_layanan' => $layananId, 'jumlah' => 6.0], $hasTarifCol ? ['tarif_saat_transaksi' => 7000] : []),
                array_merge(['id_cucian' => $deletedCucianId, 'id_layanan' => $layananId, 'jumlah' => 3.0], $hasTarifCol ? ['tarif_saat_transaksi' => 7000] : []),
            ]);

            DB::table('penempatan_rak')->insert([
                [
                    'id_cucian' => $cucian1Id,
                    'id_rak' => $rak1Id,
                    'dicatat_oleh' => $pemilik->id,
                    'berat_kg' => 4.0,
                    'masuk_rak_pada' => now(),
                    'keluar_rak_pada' => null,
                ],
                [
                    'id_cucian' => $cucian2Id,
                    'id_rak' => $rak1Id,
                    'dicatat_oleh' => $pemilik->id,
                    'berat_kg' => 6.0,
                    'masuk_rak_pada' => now(),
                    'keluar_rak_pada' => null,
                ],
                [
                    'id_cucian' => $cucian2Id,
                    'id_rak' => $rak5Id,
                    'dicatat_oleh' => $pemilik->id,
                    'berat_kg' => 6.0,
                    'masuk_rak_pada' => now()->subHour(),
                    'keluar_rak_pada' => now(),
                ],
                [
                    'id_cucian' => $deletedCucianId,
                    'id_rak' => $rak5Id,
                    'dicatat_oleh' => $pemilik->id,
                    'berat_kg' => 3.0,
                    'masuk_rak_pada' => now(),
                    'keluar_rak_pada' => null,
                ],
            ]);

            $permintaanRow = [
                'id_cucian' => $cucian1Id,
                'status_verifikasi' => 'menunggu',
            ];
            if (Schema::hasColumn('permintaan_hapus', 'diajukan_oleh')) {
                $permintaanRow['diajukan_oleh'] = $pemilik->id;
            }
            if (Schema::hasColumn('permintaan_hapus', 'alasan_pengajuan')) {
                $permintaanRow['alasan_pengajuan'] = 'Customer cancelled test receipt.';
            }
            DB::table('permintaan_hapus')->insert($permintaanRow);

            $dashboard = $this->actingAs($pemilik)->get(route('dashboard'));
            $dashboard->assertOk();
            $dashboard->assertSee('RB-101');
            $dashboard->assertSee('RB-102');
            $dashboard->assertSee('Andi Wijaya');
            $dashboard->assertSee('Sari Kusuma');
            $dashboard->assertDontSee('RB-103');
            $dashboard->assertDontSee('Soft Deleted Row');
            $dashboard->assertSee('data-tip-payment="Paid"', false);
            $dashboard->assertSee('data-tip-payment="Unpaid"', false);
            $dashboard->assertSee('width: 50%', false);
            $dashboard->assertDontSee('width: 0%', false);
            $dashboard->assertSee('10.0 / 40 Kg');

            $usersSidebar = $this->actingAs($pemilik)->get(route('users.index'));
            $usersSidebar->assertOk();
            $usersSidebar->assertSee('10.0 / 40 Kg');
        } finally {
            if (! $hadPermintaan) {
                Schema::dropIfExists('permintaan_hapus');
            }
            if (! $hadPenempatan) {
                Schema::dropIfExists('penempatan_rak');
            }
            if (! $hadDetailCucian) {
                Schema::dropIfExists('detail_cucian');
            }
            if (! $hadCucian) {
                Schema::dropIfExists('cucian');
            }
            if (! $hadLayanan) {
                Schema::dropIfExists('layanan');
            }
            if (! $hadRak) {
                Schema::dropIfExists('rak');
            }
        }
    }

    public function test_tier_one_and_tier_three_motion_primitives_render_across_zona_raffata(): void
    {
        $this->seed(DatabaseSeeder::class);
        $pemilik = User::where('email', 'pemilik@boimlaundry.test')->firstOrFail();
        $kasir = User::where('email', 'kasir@boimlaundry.test')->firstOrFail();

        $loginPage = $this->get(route('login'));
        $loginPage->assertOk();
        $loginPage->assertSee('t-icon-swap', false);
        $loginPage->assertSee('t-checkbox', false);
        $loginPage->assertDontSee('Public Laundry Tracking');

        $invalidLogin = $this->followingRedirects()->post(route('login.store'), [
            'email' => $pemilik->email,
            'password' => 'wrong-password',
        ]);
        $invalidLogin->assertOk();
        $invalidLogin->assertSee('data-error-shake', false);
        $invalidLogin->assertSee('is-invalid', false);

        $ownerDashboard = $this->actingAs($pemilik)->get(route('dashboard'));
        $ownerDashboard->assertOk();
        $ownerHtml = $ownerDashboard->getContent();
        $this->assertIsString($ownerHtml);

        $this->assertSame(1, substr_count($ownerHtml, 'aria-label="Rak Boim Logo"'));
        preg_match('/<aside\b[^>]*id="app-sidebar"[^>]*>.*?<\/aside>/s', $ownerHtml, $asideMatch);
        $this->assertNotEmpty($asideMatch);
        $this->assertStringNotContainsString($pemilik->name, $asideMatch[0]);

        $ownerDashboard->assertSee('data-dropdown', false);
        $ownerDashboard->assertSee('data-dropdown-trigger', false);
        $ownerDashboard->assertSee('data-dropdown-menu', false);
        $ownerDashboard->assertSee('t-arrow-nudge', false);
        $ownerDashboard->assertSee('id="cmdk-modal"', false);
        $ownerDashboard->assertSee('id="cmdk-search-input"', false);
        $ownerDashboard->assertSee('data-cmdk-open', false);
        $ownerDashboard->assertSee('User Management');
        $ownerDashboard->assertSee('Add Staff Account');
        $ownerDashboard->assertSee('id="dock-tooltip"', false);
        $ownerDashboard->assertSee('id="workspace-hover-tooltip"', false);
        $ownerDashboard->assertDontSee('floating-dark-tooltip hidden', false);

        $cashierDashboard = $this->actingAs($kasir)->get(route('dashboard'));
        $cashierDashboard->assertOk();
        $cashierHtml = $cashierDashboard->getContent();
        $this->assertIsString($cashierHtml);
        preg_match('/<div[^>]*id="cmdk-modal".*?Rak Boim Command Palette/s', $cashierHtml, $cmdkMatch);
        $this->assertNotEmpty($cmdkMatch);
        $this->assertStringNotContainsString('User Management', $cmdkMatch[0]);
        $this->assertStringNotContainsString('Add Staff Account', $cmdkMatch[0]);

        $usersIndex = $this->actingAs($pemilik)->get(route('users.index'));
        $usersIndex->assertOk();
        $usersIndex->assertSee('id="confirm-status-modal"', false);
        $usersIndex->assertSee('data-confirm-toggle-form', false);
        $usersIndex->assertSee('data-confirm-submit-btn', false);

        $usersCreate = $this->actingAs($pemilik)->get(route('users.create'));
        $usersCreate->assertOk();
        $usersCreate->assertSee('t-icon-swap', false);

        $usersEdit = $this->actingAs($pemilik)->get(route('users.edit', $kasir));
        $usersEdit->assertOk();
        $usersEdit->assertSee('t-icon-swap', false);
    }

    public function test_sidebar_and_dashboard_support_teammate_route_aliases_and_contract_columns(): void
    {
        $this->seed(DatabaseSeeder::class);
        $pemilik = User::where('email', 'pemilik@boimlaundry.test')->firstOrFail();

        if (! Route::has('public.tracking')) {
            Route::get('/cek-cucian', fn () => 'public')->name('public.tracking');
        }
        if (! Route::has('racks.index')) {
            Route::get('/racks', fn () => 'racks')->name('racks.index');
        }
        if (! Route::has('services.index')) {
            Route::get('/services', fn () => 'services')->name('services.index');
        }
        if (! Route::has('laundries.index')) {
            Route::get('/laundries', fn () => 'laundries')->name('laundries.index');
        }
        if (! Route::has('laundries.show')) {
            Route::get('/laundries/{id}', fn () => 'laundry-show')->name('laundries.show');
        }
        if (! Route::has('storages.index')) {
            Route::get('/storages', fn () => 'storages')->name('storages.index');
        }
        if (! Route::has('deletions.index')) {
            Route::get('/deletions', fn () => 'deletions')->name('deletions.index');
        }
        if (! Route::has('reports.index')) {
            Route::get('/reports', fn () => 'reports')->name('reports.index');
        }
        Route::getRoutes()->refreshNameLookups();

        $hadRak = Schema::hasTable('rak');
        $hadLayanan = Schema::hasTable('layanan');
        $hadCucian = Schema::hasTable('cucian');
        $hadDetailCucian = Schema::hasTable('detail_cucian');
        $hadPermintaan = Schema::hasTable('permintaan_hapus');

        if (! $hadRak) {
            Schema::create('rak', function (Blueprint $table): void {
                $table->bigIncrements('id_rak');
                $table->string('kode_rak')->unique();
                $table->decimal('kapasitas_kg', 8, 2)->default(20);
                $table->boolean('aktif')->default(true);
            });
        }

        if (! $hadLayanan) {
            Schema::create('layanan', function (Blueprint $table): void {
                $table->bigIncrements('id_layanan');
                $table->string('nama_layanan');
                $table->string('satuan')->default('kg');
            });
        }

        if (! $hadCucian) {
            Schema::create('cucian', function (Blueprint $table): void {
                $table->bigIncrements('id_cucian');
                $table->string('nomor_nota')->unique();
                $table->string('nama_pelanggan');
                $table->string('kode_lacak')->nullable();
                $table->string('status_cucian')->default('Diproses');
                $table->string('status_bayar')->default('Belum Lunas');
                $table->timestamp('dihapus_pada')->nullable();
            });
        }

        if (! $hadDetailCucian) {
            Schema::create('detail_cucian', function (Blueprint $table): void {
                $table->bigIncrements('id_detail_cucian');
                $table->unsignedBigInteger('id_cucian');
                $table->unsignedBigInteger('id_layanan');
                $table->decimal('jumlah_layanan', 8, 2)->default(3.5);
            });
        }

        if (! $hadPermintaan) {
            Schema::create('permintaan_hapus', function (Blueprint $table): void {
                $table->bigIncrements('id_permintaan');
                $table->unsignedBigInteger('id_cucian');
                $table->string('status_permintaan')->default('Menunggu Verifikasi');
            });
        }

        try {
            $aliasLayanan = [
                'nama_layanan' => 'Express Wash',
                'satuan' => 'kg',
            ];
            if (Schema::hasColumn('layanan', 'kategori')) {
                $aliasLayanan['kategori'] = 'express';
            }
            if (Schema::hasColumn('layanan', 'tarif_aktif')) {
                $aliasLayanan['tarif_aktif'] = 12000;
            }
            $layananId = DB::table('layanan')->insertGetId($aliasLayanan);
            if ($hadCucian) {
                if (Schema::hasTable('penempatan_rak')) {
                    DB::table('penempatan_rak')->delete();
                }
                DB::table('detail_cucian')->delete();
                DB::table('permintaan_hapus')->delete();
                DB::table('cucian')->delete();
            }
            $notaCol = Schema::hasColumn('cucian', 'nomor_nota') ? 'nomor_nota' : 'no_nota';
            $cucianPayload = [
                $notaCol => 'RB-201',
                'nama_pelanggan' => 'Citra Lestari',
                'kode_lacak' => 'TRK-201Z',
                'status_cucian' => 'Siap Diambil',
                'status_bayar' => 'Lunas',
                'dihapus_pada' => null,
            ];
            if (Schema::hasColumn('cucian', 'diterima_oleh')) {
                $cucianPayload['diterima_oleh'] = $pemilik->id;
            }
            $cucianId = DB::table('cucian')->insertGetId($cucianPayload);

            $qtyCol = Schema::hasColumn('detail_cucian', 'jumlah_layanan') ? 'jumlah_layanan' : 'jumlah';
            $detailPayload = [
                'id_cucian' => $cucianId,
                'id_layanan' => $layananId,
                $qtyCol => 3.5,
            ];
            if (Schema::hasColumn('detail_cucian', 'tarif_saat_transaksi')) {
                $detailPayload['tarif_saat_transaksi'] = 12000;
            }
            DB::table('detail_cucian')->insert($detailPayload);

            $permStatusCol = Schema::hasColumn('permintaan_hapus', 'status_permintaan') ? 'status_permintaan' : 'status_verifikasi';
            $permPayload = [
                'id_cucian' => $cucianId,
                $permStatusCol => 'Menunggu Verifikasi',
            ];
            if (Schema::hasColumn('permintaan_hapus', 'diajukan_oleh')) {
                $permPayload['diajukan_oleh'] = $pemilik->id;
            }
            if (Schema::hasColumn('permintaan_hapus', 'alasan_pengajuan')) {
                $permPayload['alasan_pengajuan'] = 'Pending alias status check.';
            }
            DB::table('permintaan_hapus')->insert($permPayload);

            $dashboard = $this->actingAs($pemilik)->get(route('dashboard'));
            $dashboard->assertOk();
            $dashboard->assertSee(route('laundries.index'), false);
            $dashboard->assertSee(route('racks.index'), false);
            $dashboard->assertSee(route('storages.index'), false);
            $dashboard->assertSee(route('edit-approvals.index'), false);
            $dashboard->assertSee(route('services.index'), false);
            $dashboard->assertSee(route('reports.index'), false);
            $dashboard->assertSee(route('public.tracking'), false);
            $dashboard->assertSee(route('laundries.show', $cucianId), false);
            $dashboard->assertSee('RB-201');
            $dashboard->assertSee('Citra Lestari');
            $dashboard->assertSee('3.50 Kg');
            $dashboard->assertSee('Ready for Pickup');
            $dashboard->assertSee('data-tip-payment="Paid"', false);
            $dashboard->assertSee('Edit Approvals (1)');
        } finally {
            if (! $hadPermintaan) {
                Schema::dropIfExists('permintaan_hapus');
            }
            if (! $hadDetailCucian) {
                Schema::dropIfExists('detail_cucian');
            }
            if (! $hadCucian) {
                Schema::dropIfExists('cucian');
            }
            if (! $hadLayanan) {
                Schema::dropIfExists('layanan');
            }
            if (! $hadRak) {
                Schema::dropIfExists('rak');
            }
        }
    }
}
