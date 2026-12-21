<?php

namespace Tests\Feature;

use App\Models\Asisten;
use App\Models\Asprak;
use App\Notifications\AsprakPasswordResetCode;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InspectionWorkflowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('asisten', function (Blueprint $table): void {
            $table->string('username', 50)->primary();
            $table->string('nama_asisten', 100);
            $table->string('password', 255);
            $table->string('email')->nullable()->unique();
            $table->rememberToken();
        });

        Schema::create('aspraks', function (Blueprint $table): void {
            $table->string('nim', 30)->primary();
            $table->string('nama_asprak', 100);
            $table->string('mata_kuliah', 120);
            $table->string('password', 255);
            $table->string('email')->nullable()->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
            $table->rememberToken();
        });

        foreach (['asisten', 'asprak'] as $accountType) {
            Schema::create("{$accountType}_password_reset_tokens", function (Blueprint $table): void {
                $table->string('email')->primary();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }

        Schema::create('asprak_email_verifications', function (Blueprint $table): void {
            $table->string('nim', 30)->primary();
            $table->string('email', 255);
            $table->string('code', 255);
            $table->timestamp('expires_at');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('alat_inventaris', function (Blueprint $table): void {
            $table->string('id_alat', 50)->primary();
            $table->string('nama_alat', 100);
            $table->string('lokasi_meja', 50);
            $table->boolean('bisa_dipinjam')->default(false);
            $table->unsignedSmallInteger('jumlah_alat')->default(1);
            $table->string('foto_path')->nullable();
        });

        Schema::create('log_inspeksi', function (Blueprint $table): void {
            $table->increments('id_log');
            $table->string('id_alat', 50);
            $table->string('username', 50)->nullable();
            $table->dateTime('waktu_inspeksi')->nullable()->useCurrent();
            $table->string('status', 20);
            $table->text('catatan')->nullable();
            $table->foreign('id_alat')->references('id_alat')->on('alat_inventaris');
        });

        Schema::create('peminjaman', function (Blueprint $table): void {
            $table->id();
            $table->string('username', 50);
            $table->string('nama_peminjam', 100);
            $table->string('nomor_hp', 30)->nullable();
            $table->string('keperluan', 200);
            $table->date('tanggal_kembali');
            $table->timestamp('pengingat_dikirim_pada')->nullable();
            $table->timestamps();
        });

        Schema::create('peminjaman_alat', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('peminjaman_id')->constrained('peminjaman')->cascadeOnDelete();
            $table->string('id_alat', 50)->index();
            $table->unsignedSmallInteger('jumlah')->default(1);
            $table->timestamp('dikembalikan_pada')->nullable();
            $table->timestamps();
            $table->unique(['peminjaman_id', 'id_alat']);
        });

        Schema::create('permohonan_peminjaman', function (Blueprint $table): void {
            $table->id();
            $table->string('nim', 30);
            $table->string('nomor_hp', 30)->nullable();
            $table->string('nama_peminjam', 100);
            $table->string('keperluan', 200);
            $table->date('tanggal_kembali');
            $table->string('status', 20)->default('menunggu');
            $table->string('ditinjau_oleh', 50)->nullable();
            $table->timestamp('ditinjau_pada')->nullable();
            $table->foreignId('peminjaman_id')->nullable()->constrained('peminjaman')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('permohonan_peminjaman_alat', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('permohonan_peminjaman_id')->constrained('permohonan_peminjaman')->cascadeOnDelete();
            $table->string('id_alat', 50)->index();
            $table->unsignedSmallInteger('jumlah')->default(1);
            $table->timestamps();
            $table->unique(['permohonan_peminjaman_id', 'id_alat']);
        });

        Schema::create('bahan_habis_pakai', function (Blueprint $table): void {
            $table->id();
            $table->string('nama', 100)->unique();
            $table->string('satuan', 30);
            $table->decimal('stok', 12, 2)->default(0);
            $table->decimal('stok_minimum', 12, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('pemakaian_bhp', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('bahan_habis_pakai_id')->constrained('bahan_habis_pakai');
            $table->string('username', 50);
            $table->string('nama_praktikan', 100);
            $table->string('kegiatan', 150);
            $table->decimal('jumlah', 12, 2);
            $table->timestamp('waktu_pemakaian')->useCurrent();
            $table->timestamps();
        });
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk asisten laboratorium')
            ->assertSee('<title>Masuk · Labsins</title>', false);
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<title>Labsins | D3 Teknologi Telekomunikasi</title>', false)
            ->assertSee('Labsins');
        $this->get(route('password.request', 'asisten'))
            ->assertOk()
            ->assertSee('Lupa kata sandi?');
        $this->get(route('asprak.login'))
            ->assertOk()
            ->assertSee(route('password.request', 'asprak'));

        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_password_reset_link_request_is_generic_and_sent_to_the_matching_account(): void
    {
        $this->addAssistant();
        $assistant = Asisten::query()->find('petugas1');
        $assistant->forceFill(['email' => 'petugas@example.test'])->save();

        $asprak = $this->addAsprak();
        $asprak->forceFill(['email' => 'asprak@example.test'])->save();

        Notification::fake();

        $this->post(route('password.email', 'asisten'), ['email' => 'petugas@example.test'])
            ->assertSessionHas('status', 'Jika email tersebut terdaftar untuk akun ini, tautan reset akan segera dikirim.');
        Notification::assertSentTo($assistant, ResetPassword::class);

        $this->post(route('password.email', 'asprak'), ['email' => 'asprak@example.test'])
            ->assertSessionHas('status', 'Kode pemulihan dikirim ke email asprak.');
        Notification::assertSentTo($asprak, AsprakPasswordResetCode::class);

        $this->post(route('password.email', 'asisten'), ['email' => 'tidak-ada@example.test'])
            ->assertSessionHas('status', 'Jika email tersebut terdaftar untuk akun ini, tautan reset akan segera dikirim.');
        Notification::assertCount(2);
    }

    public function test_password_reset_updates_asisten_and_asprak_credentials(): void
    {
        $this->addAssistant();
        $assistant = Asisten::query()->find('petugas1');
        $assistant->forceFill(['email' => 'petugas@example.test'])->save();
        $assistantToken = Password::broker('asisten')->createToken($assistant);

        $asprak = $this->addAsprak();
        $asprak->forceFill(['email' => 'asprak@example.test'])->save();
        DB::table('asprak_password_reset_tokens')->updateOrInsert(
            ['email' => 'asprak@example.test'],
            [
                'token' => Hash::make('123456'),
                'created_at' => now(),
            ],
        );

        $this->get(route('password.reset', [
            'broker' => 'asisten',
            'token' => $assistantToken,
        ]))->assertOk()
            ->assertSee('Buat kata sandi baru')
            ->assertSee('Kembali ke halaman masuk');

        $this->post(route('password.update', 'asisten'), [
            'token' => $assistantToken,
            'email' => 'petugas@example.test',
            'password' => 'kata-sandi-baru',
            'password_confirmation' => 'kata-sandi-baru',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Kata sandi berhasil diubah. Silakan masuk.');

        $this->assertTrue(Hash::check('kata-sandi-baru', $assistant->fresh()->password));
        $this->post(route('login.store'), [
            'username' => 'petugas1',
            'password' => 'kata-sandi-baru',
        ])->assertRedirect(route('dashboard'));

        auth('web')->logout();

        $this->get(route('password.reset', [
            'broker' => 'asprak',
            'token' => 'kode',
        ]))->assertOk()
            ->assertSee('Buat kata sandi baru')
            ->assertSee('Kembali ke halaman masuk');

        $this->post(route('password.update', 'asprak'), [
            'email' => 'asprak@example.test',
            'code' => '123456',
            'password' => 'kata-sandi-baru',
            'password_confirmation' => 'kata-sandi-baru',
        ])->assertRedirect(route('asprak.login'))
            ->assertSessionHas('status', 'Kata sandi berhasil diubah. Silakan masuk.');

        $this->assertTrue(Hash::check('kata-sandi-baru', $asprak->fresh()->password));
        $this->post(route('asprak.login.store'), [
            'nim' => 'TT123456',
            'password' => 'kata-sandi-baru',
        ])->assertRedirect(route('asprak.dashboard'));
    }

    public function test_password_reset_requires_confirmation_and_rejects_invalid_tokens(): void
    {
        $asprak = $this->addAsprak();
        $asprak->forceFill(['email' => 'asprak@example.test'])->save();
        DB::table('asprak_password_reset_tokens')->updateOrInsert(
            ['email' => 'asprak@example.test'],
            [
                'token' => Hash::make('123456'),
                'created_at' => now(),
            ],
        );

        $this->post(route('password.update', 'asprak'), [
            'email' => 'asprak@example.test',
            'code' => '123456',
            'password' => 'kata-sandi-baru',
            'password_confirmation' => 'tidak-sama',
        ])->assertSessionHasErrors('password');

        $this->post(route('password.update', 'asprak'), [
            'email' => 'asprak@example.test',
            'code' => '654321',
            'password' => 'kata-sandi-baru',
            'password_confirmation' => 'kata-sandi-baru',
        ])->assertSessionHasErrors('code');

        $this->assertTrue(Hash::check('kata-sandi-asprak', $asprak->fresh()->password));
    }

    public function test_existing_assistant_can_log_in_without_changing_legacy_password(): void
    {
        DB::table('asisten')->insert([
            'username' => 'petugas1',
            'nama_asisten' => 'Petugas Laboratorium',
            'password' => 'kata-sandi-lama',
        ]);

        $this->post(route('login.store'), [
            'username' => 'petugas1',
            'password' => 'kata-sandi-lama',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs(Asisten::query()->find('petugas1'));
        $this->assertDatabaseHas('asisten', [
            'username' => 'petugas1',
            'password' => 'kata-sandi-lama',
        ]);
    }

    public function test_dashboard_summarizes_daily_inspection_and_unchecked_assets(): void
    {
        $this->addAssistant();
        $this->addAsset('ALAT-01', 'Multimeter');
        $this->addAsset('ALAT-02', 'Osiloskop');
        $this->addAsset('ALAT-03', 'Catu daya');

        DB::table('log_inspeksi')->insert([
            [
                'id_alat' => 'ALAT-01',
                'username' => 'petugas1',
                'waktu_inspeksi' => now(),
                'status' => 'Lengkap',
                'catatan' => null,
            ],
            [
                'id_alat' => 'ALAT-02',
                'username' => 'petugas1',
                'waktu_inspeksi' => now(),
                'status' => 'Rusak',
                'catatan' => 'Kabel longgar',
            ],
        ]);

        $this->actingAs(Asisten::query()->find('petugas1'))
            ->get(route('dashboard', ['tanggal' => now()->toDateString()]))
            ->assertOk()
            ->assertSee('67%')
            ->assertSee('Multimeter')
            ->assertSee('Kabel longgar')
            ->assertSee('ALAT-03')
            ->assertSee('Perlu perhatian');
    }

    public function test_dashboard_shows_current_damaged_assets_even_when_filtering_another_day(): void
    {
        $this->addAssistant();
        $this->addAsset('ALAT-RUSAK', 'Solder');
        DB::table('log_inspeksi')->insert([
            'id_alat' => 'ALAT-RUSAK',
            'username' => 'petugas1',
            'waktu_inspeksi' => now()->subDay(),
            'status' => 'Rusak',
            'catatan' => 'Mata solder tidak panas',
        ]);

        $this->actingAs(Asisten::query()->find('petugas1'))
            ->get(route('dashboard', ['tanggal' => now()->toDateString()]))
            ->assertOk()
            ->assertSee('Perlu perhatian asisten')
            ->assertSee('Mata solder tidak panas');
    }

    public function test_inspection_is_saved_with_authenticated_assistant_and_status(): void
    {
        $this->addAssistant();
        $this->addAsset('QR-005', 'Tang potong');

        $assistant = Asisten::query()->find('petugas1');

        $this->actingAs($assistant)
            ->post(route('inspeksi.create'), ['id_alat' => 'QR-005'])
            ->assertOk()
            ->assertViewIs('inspeksi.create');

        $this->post(route('inspeksi.store'), [
            'id_alat' => 'QR-005',
            'status' => 'Hilang',
            'catatan' => 'Tidak ditemukan di meja',
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('log_inspeksi', [
            'id_alat' => 'QR-005',
            'username' => 'petugas1',
            'status' => 'Hilang',
            'catatan' => 'Tidak ditemukan di meja',
        ]);

        $this->assertNotNull(
            DB::table('log_inspeksi')->where('id_alat', 'QR-005')->value('waktu_inspeksi'),
        );
    }

    public function test_unknown_qr_returns_to_scanner_with_clear_error(): void
    {
        $this->addAssistant();

        $this->actingAs(Asisten::query()->find('petugas1'))
            ->post(route('inspeksi.create'), ['id_alat' => 'TIDAK-ADA'])
            ->assertRedirect(route('inspeksi.scan'))
            ->assertSessionHasErrors('id_alat');
    }

    public function test_assistant_can_add_inventory_without_duplicate_ids(): void
    {
        $this->addAssistant();

        $this->actingAs(Asisten::query()->find('petugas1'))
            ->post(route('inventaris.store'), [
                'id_alat' => 'QR-006',
                'nama_alat' => 'Tang potong',
                'lokasi_meja' => 'Meja praktikum 2',
            ])
            ->assertRedirect(route('inventaris.index'));

        $this->assertDatabaseHas('alat_inventaris', [
            'id_alat' => 'QR-006',
            'nama_alat' => 'Tang potong',
            'lokasi_meja' => 'Meja praktikum 2',
        ]);

        $this->from(route('inventaris.create'))
            ->post(route('inventaris.store'), [
                'id_alat' => 'QR-006',
                'nama_alat' => 'Alat duplikat',
                'lokasi_meja' => 'Meja praktikum 1',
            ])
            ->assertSessionHasErrors('id_alat');
    }

    public function test_assistant_can_open_printable_qr_labels(): void
    {
        $this->addAssistant();
        $this->addAsset('QR-005', 'Tang potong');

        $this->actingAs(Asisten::query()->find('petugas1'))
            ->get(route('inventaris.labels'))
            ->assertOk()
            ->assertSee('QR-005')
            ->assertSee('Cetak semua label')
            ->assertSee('data-qr="QR-005"', false);
    }

    public function test_assistant_can_open_loan_and_consumable_pages(): void
    {
        $this->addAssistant();
        $assistant = Asisten::query()->find('petugas1');
        $this->actingAs($assistant);

        $this->get(route('peminjaman.index'))->assertOk()->assertSee('Riwayat peminjaman');
        $this->get(route('bahan-habis-pakai.index'))->assertOk()->assertSee('Persediaan saat ini');
        $this->get(route('pemakaian-bhp.create'))->assertOk()->assertSee('Belum ada data BHP');
    }

    public function test_practitioner_can_submit_a_loan_request_without_an_account(): void
    {
        $this->addAsset('ALAT-01', 'Multimeter');

        $this->get(route('peminjaman.permohonan.create'))
            ->assertOk()
            ->assertSee('Ajukan peminjaman alat')
            ->assertSee('NIM')
            ->assertSee('data-loading', false)
            ->assertSee('Permohonan sedang dikirim.');

        $this->post(route('peminjaman.permohonan.store'), [
            'nim' => 'TT123456',
            'nomor_hp' => '6281234567890',
            'nama_peminjam' => 'Praktikan Satu',
            'keperluan' => 'Praktikum Elektronika',
            'tanggal_kembali' => now()->addDay()->toDateString(),
            'id_alat' => ['ALAT-01'],
        ])
            ->assertRedirect(route('peminjaman.permohonan.create'))
            ->assertSessionHas('status', 'Permohonan #1 tercatat. Asisten laboratorium akan meninjau ketersediaan alat.');

        $this->assertDatabaseHas('permohonan_peminjaman', [
            'nim' => 'TT123456',
            'nomor_hp' => '6281234567890',
            'nama_peminjam' => 'Praktikan Satu',
            'status' => 'menunggu',
        ]);
        $this->assertDatabaseHas('permohonan_peminjaman_alat', [
            'permohonan_peminjaman_id' => 1,
            'id_alat' => 'ALAT-01',
        ]);
        $this->assertDatabaseCount('peminjaman', 0);
    }

    public function test_practitioner_loan_request_requires_identity_and_at_least_one_item(): void
    {
        $this->from(route('peminjaman.permohonan.create'))
            ->post(route('peminjaman.permohonan.store'), [
                'nama_peminjam' => 'Praktikan Satu',
                'keperluan' => 'Praktikum Elektronika',
                'tanggal_kembali' => now()->addDay()->toDateString(),
            ])
            ->assertSessionHasErrors(['nim', 'id_alat']);

        $this->assertDatabaseCount('permohonan_peminjaman', 0);
    }

    public function test_practitioner_sees_when_no_items_are_available_to_request(): void
    {
        $this->get(route('peminjaman.permohonan.create'))
            ->assertOk()
            ->assertSee('Belum ada alat yang tersedia untuk dipinjam.')
            ->assertSee('Kirim permohonan')
            ->assertSee('disabled', false);
    }

    public function test_practitioner_catalog_separates_borrowable_and_non_borrowable_assets(): void
    {
        $this->addAsset('ALAT-01', 'Tang Crimping');
        DB::table('alat_inventaris')->insert([
            'id_alat' => 'ALAT-02',
            'nama_alat' => 'Osiloskop',
            'lokasi_meja' => 'Meja laboratorium',
            'bisa_dipinjam' => false,
        ]);

        $this->get(route('peminjaman.permohonan.create'))
            ->assertOk()
            ->assertSee('Tang Crimping')
            ->assertSee('Osiloskop')
            ->assertSee('Bisa dipinjam')
            ->assertSee('Tidak bisa dipinjam')
            ->assertSee('Alat ini ditandai tidak dapat dipinjam.')
            ->assertDontSee('name="id_alat[]" value="ALAT-02"', false);
    }

    public function test_asisten_and_asprak_loan_forms_show_the_shared_asset_catalog(): void
    {
        $this->addAssistant();
        $asprak = $this->addAsprak();
        $this->addAsset('ALAT-01', 'Tang Crimping');
        $this->addAsset('ALAT-02', 'Osiloskop');
        DB::table('alat_inventaris')->where('id_alat', 'ALAT-02')->update(['bisa_dipinjam' => false]);

        $this->actingAs(Asisten::query()->find('petugas1'))
            ->get(route('peminjaman.create'))
            ->assertOk()
            ->assertSee('Tang Crimping')
            ->assertSee('Osiloskop')
            ->assertSee('Tidak bisa dipinjam')
            ->assertDontSee('name="id_alat[]" value="ALAT-02"', false);

        $this->actingAs($asprak, 'asprak')
            ->get(route('asprak.peminjaman.create'))
            ->assertOk()
            ->assertSee('Tang Crimping')
            ->assertSee('Osiloskop')
            ->assertSee('Tidak bisa dipinjam')
            ->assertDontSee('name="id_alat[]" value="ALAT-02"', false);
    }

    public function test_inventory_photo_upload_is_saved_and_replaced_in_the_loan_catalog(): void
    {
        Storage::fake('public');
        $this->addAssistant();
        $assistant = Asisten::query()->find('petugas1');

        $this->actingAs($assistant)
            ->post(route('inventaris.store'), [
                'id_alat' => 'ALAT-FOTO',
                'nama_alat' => 'Tang Crimping',
                'lokasi_meja' => 'Meja praktikum',
                'jumlah_alat' => 2,
                'bisa_dipinjam' => true,
                'foto' => $this->fakePngUpload('tang-crimping.png'),
            ])
            ->assertRedirect(route('inventaris.index'));

        $alat = DB::table('alat_inventaris')->where('id_alat', 'ALAT-FOTO')->first();
        $fotoLama = $alat->foto_path;
        Storage::disk('public')->assertExists($fotoLama);
        $this->get(route('peminjaman.permohonan.create'))
            ->assertSee(asset('storage/' . $fotoLama), false);

        $this->actingAs($assistant)
            ->put(route('inventaris.update', 'ALAT-FOTO'), [
                'nama_alat' => 'Tang Crimping',
                'lokasi_meja' => 'Meja praktikum',
                'jumlah_alat' => 2,
                'bisa_dipinjam' => true,
                'foto' => $this->fakePngUpload('tang-crimping-baru.png'),
            ])
            ->assertRedirect(route('inventaris.index'));

        $fotoBaru = DB::table('alat_inventaris')->where('id_alat', 'ALAT-FOTO')->value('foto_path');
        Storage::disk('public')->assertMissing($fotoLama);
        Storage::disk('public')->assertExists($fotoBaru);
        $this->get(route('peminjaman.permohonan.create'))
            ->assertSee(asset('storage/' . $fotoBaru), false);
    }

    public function test_inventory_rejects_svg_as_an_asset_photo(): void
    {
        Storage::fake('public');
        $this->addAssistant();

        $this->actingAs(Asisten::query()->find('petugas1'))
            ->from(route('inventaris.create'))
            ->post(route('inventaris.store'), [
                'id_alat' => 'ALAT-SVG',
                'nama_alat' => 'Alat uji',
                'lokasi_meja' => 'Meja praktikum',
                'jumlah_alat' => 1,
                'bisa_dipinjam' => true,
                'foto' => UploadedFile::fake()->createWithContent(
                    'gambar.svg',
                    '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
                ),
            ])
            ->assertSessionHasErrors('foto');

        $this->assertDatabaseMissing('alat_inventaris', ['id_alat' => 'ALAT-SVG']);
        Storage::disk('public')->assertEmpty();
    }

    public function test_asset_quantity_is_checked_and_saved(): void
    {
        $this->addAsset('ALAT-01', 'Solder');
        DB::table('alat_inventaris')
            ->where('id_alat', 'ALAT-01')
            ->update(['jumlah_alat' => 10]);

        $this->post(route('peminjaman.permohonan.store'), [
            'nim' => 'TT123456',
            'nomor_hp' => '6281234567890',
            'nama_peminjam' => 'Praktikan Satu',
            'keperluan' => 'Praktikum Elektronika',
            'tanggal_kembali' => now()->addDay()->toDateString(),
            'id_alat' => ['ALAT-01'],
            'jumlah_alat' => ['ALAT-01' => 3],
        ])
            ->assertRedirect(route('peminjaman.permohonan.create'));

        $this->assertDatabaseHas('permohonan_peminjaman_alat', [
            'permohonan_peminjaman_id' => 1,
            'id_alat' => 'ALAT-01',
            'jumlah' => 3,
        ]);

        $this->from(route('peminjaman.permohonan.create'))
            ->post(route('peminjaman.permohonan.store'), [
                'nim' => 'TT123456',
                'nomor_hp' => '6281234567890',
                'nama_peminjam' => 'Praktikan Dua',
                'keperluan' => 'Praktikum Jaringan',
                'tanggal_kembali' => now()->addDay()->toDateString(),
                'id_alat' => ['ALAT-01'],
                'jumlah_alat' => ['ALAT-01' => 11],
            ])
            ->assertSessionHasErrors('jumlah_alat');
    }

    public function test_assistant_sees_an_empty_message_when_no_requests_exist(): void
    {
        $this->addAssistant();

        $this->actingAs(Asisten::query()->find('petugas1'))
            ->get(route('peminjaman.permohonan.index'))
            ->assertOk()
            ->assertSee('Belum ada permohonan.');
    }

    public function test_guest_cannot_review_a_practitioner_loan_request(): void
    {
        $this->addAsset('ALAT-01', 'Multimeter');
        $this->post(route('peminjaman.permohonan.store'), [
            'nim' => 'TT123456',
            'nomor_hp' => '6281234567890',
            'nama_peminjam' => 'Praktikan Satu',
            'keperluan' => 'Praktikum Elektronika',
            'tanggal_kembali' => now()->addDay()->toDateString(),
            'id_alat' => ['ALAT-01'],
        ]);
        $requestId = DB::table('permohonan_peminjaman')->value('id');

        $this->get(route('peminjaman.permohonan.index'))
            ->assertRedirect(route('login'));
        $this->post(route('peminjaman.permohonan.approve', $requestId))
            ->assertRedirect(route('login'));

        $this->assertDatabaseHas('permohonan_peminjaman', [
            'id' => $requestId,
            'status' => 'menunggu',
        ]);
        $this->assertDatabaseCount('peminjaman', 0);
    }

    public function test_assistant_can_approve_a_practitioner_loan_request(): void
    {
        config(['services.fonnte.token' => 'test-token']);
        Http::preventStrayRequests();
        Http::fake([
            'https://api.fonnte.com/send' => Http::response(['status' => true], 200),
        ]);

        $this->addAssistant();
        $this->addAsset('ALAT-01', 'Multimeter');
        $this->post(route('peminjaman.permohonan.store'), [
            'nim' => 'TT123456',
            'nomor_hp' => '6281234567890',
            'nama_peminjam' => 'Praktikan Satu',
            'keperluan' => 'Praktikum Elektronika',
            'tanggal_kembali' => now()->addDay()->toDateString(),
            'id_alat' => ['ALAT-01'],
        ]);
        $requestId = DB::table('permohonan_peminjaman')->value('id');

        $this->actingAs(Asisten::query()->find('petugas1'))
            ->get(route('peminjaman.permohonan.index'))
            ->assertOk()
            ->assertSee('TT123456')
            ->assertSee('Praktikan Satu')
            ->assertSee('Menunggu');

        $this->post(route('peminjaman.permohonan.approve', $requestId))
            ->assertRedirect(route('peminjaman.permohonan.index'))
            ->assertSessionHas('status', 'Permohonan disetujui, peminjaman dicatat, dan pemberitahuan WhatsApp dikirim.');

        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://api.fonnte.com/send'
                && $request['target'] === '6281234567890'
                && str_contains($request['message'], 'telah disetujui');
        });

        $loanId = DB::table('permohonan_peminjaman')->where('id', $requestId)->value('peminjaman_id');
        $this->assertDatabaseHas('permohonan_peminjaman', [
            'id' => $requestId,
            'status' => 'disetujui',
            'ditinjau_oleh' => 'petugas1',
            'peminjaman_id' => $loanId,
        ]);
        $this->assertDatabaseHas('peminjaman', [
            'id' => $loanId,
            'username' => 'petugas1',
            'nama_peminjam' => 'Praktikan Satu',
        ]);
        $this->assertDatabaseHas('peminjaman_alat', [
            'peminjaman_id' => $loanId,
            'id_alat' => 'ALAT-01',
        ]);
    }

    public function test_assistant_cannot_approve_a_request_for_an_unavailable_item(): void
    {
        $this->addAssistant();
        $this->addAsset('ALAT-01', 'Multimeter');
        $this->post(route('peminjaman.permohonan.store'), [
            'nim' => 'TT123456',
            'nomor_hp' => '6281234567890',
            'nama_peminjam' => 'Praktikan Satu',
            'keperluan' => 'Praktikum Elektronika',
            'tanggal_kembali' => now()->addDay()->toDateString(),
            'id_alat' => ['ALAT-01'],
        ]);
        $requestId = DB::table('permohonan_peminjaman')->value('id');

        $this->actingAs(Asisten::query()->find('petugas1'))
            ->post(route('peminjaman.store'), [
                'nama_peminjam' => 'Praktikan Dua',
                'nomor_hp' => '6281234567890',
                'keperluan' => 'Praktikum Jaringan',
                'tanggal_kembali' => now()->addDay()->toDateString(),
                'id_alat' => ['ALAT-01'],
            ])
            ->assertRedirect(route('peminjaman.index'));

        $this->from(route('peminjaman.permohonan.index'))
            ->post(route('peminjaman.permohonan.approve', $requestId))
            ->assertSessionHasErrors('id_alat');

        $this->assertDatabaseHas('permohonan_peminjaman', [
            'id' => $requestId,
            'status' => 'menunggu',
            'peminjaman_id' => null,
        ]);
        $this->assertDatabaseCount('peminjaman', 1);
    }

    public function test_assistant_cannot_approve_the_same_request_twice(): void
    {
        $this->addAssistant();
        $this->addAsset('ALAT-01', 'Multimeter');
        $this->post(route('peminjaman.permohonan.store'), [
            'nim' => 'TT123456',
            'nomor_hp' => '6281234567890',
            'nama_peminjam' => 'Praktikan Satu',
            'keperluan' => 'Praktikum Elektronika',
            'tanggal_kembali' => now()->addDay()->toDateString(),
            'id_alat' => ['ALAT-01'],
        ]);
        $requestId = DB::table('permohonan_peminjaman')->value('id');
        $this->actingAs(Asisten::query()->find('petugas1'));

        $this->post(route('peminjaman.permohonan.approve', $requestId))
            ->assertRedirect(route('peminjaman.permohonan.index'));

        $this->from(route('peminjaman.permohonan.index'))
            ->post(route('peminjaman.permohonan.approve', $requestId))
            ->assertSessionHasErrors('permohonan');

        $this->assertDatabaseCount('peminjaman', 1);
        $this->assertDatabaseCount('peminjaman_alat', 1);
    }

    public function test_assistant_can_reject_a_practitioner_loan_request(): void
    {
        $this->addAssistant();
        $this->addAsset('ALAT-01', 'Multimeter');
        $this->post(route('peminjaman.permohonan.store'), [
            'nim' => 'TT123456',
            'nomor_hp' => '6281234567890',
            'nama_peminjam' => 'Praktikan Satu',
            'keperluan' => 'Praktikum Elektronika',
            'tanggal_kembali' => now()->addDay()->toDateString(),
            'id_alat' => ['ALAT-01'],
        ]);
        $requestId = DB::table('permohonan_peminjaman')->value('id');

        $this->actingAs(Asisten::query()->find('petugas1'))
            ->post(route('peminjaman.permohonan.reject', $requestId))
            ->assertRedirect(route('peminjaman.permohonan.index'))
            ->assertSessionHas('status', 'Permohonan ditolak.');

        $this->assertDatabaseHas('permohonan_peminjaman', [
            'id' => $requestId,
            'status' => 'ditolak',
            'ditinjau_oleh' => 'petugas1',
        ]);
        $this->assertDatabaseCount('peminjaman', 0);
    }

    public function test_assistant_can_borrow_multiple_items_and_record_individual_returns(): void
    {
        $this->addAssistant();
        $this->addAsset('ALAT-01', 'Multimeter');
        $this->addAsset('ALAT-02', 'Osiloskop');
        $assistant = Asisten::query()->find('petugas1');

        $this->actingAs($assistant)
            ->post(route('peminjaman.store'), [
                'nama_peminjam' => 'Praktikan Satu',
                'nomor_hp' => '6281234567890',
                'keperluan' => 'Praktikum Elektronika',
                'tanggal_kembali' => now()->addDay()->toDateString(),
                'id_alat' => ['ALAT-01', 'ALAT-02'],
            ])
            ->assertRedirect(route('peminjaman.index'));

        $this->assertDatabaseCount('peminjaman', 1);
        $this->assertDatabaseCount('peminjaman_alat', 2);

        $item = DB::table('peminjaman_alat')->where('id_alat', 'ALAT-01')->first();
        $this->post(route('peminjaman-alat.return', $item->id))
            ->assertRedirect(route('peminjaman.index'));

        $this->assertNotNull(
            DB::table('peminjaman_alat')->where('id', $item->id)->value('dikembalikan_pada'),
        );
    }

    public function test_assistant_cannot_borrow_an_item_that_is_already_checked_out(): void
    {
        $this->addAssistant();
        $this->addAsset('ALAT-01', 'Multimeter');
        $assistant = Asisten::query()->find('petugas1');
        $data = [
            'nama_peminjam' => 'Praktikan Satu',
            'nomor_hp' => '6281234567890',
            'keperluan' => 'Praktikum Elektronika',
            'tanggal_kembali' => now()->addDay()->toDateString(),
            'id_alat' => ['ALAT-01'],
        ];

        $this->actingAs($assistant)->post(route('peminjaman.store'), $data)
            ->assertRedirect(route('peminjaman.index'));
        $this->from(route('peminjaman.create'))
            ->post(route('peminjaman.store'), $data)
            ->assertSessionHasErrors('id_alat');

        $this->assertDatabaseCount('peminjaman', 1);
    }

    public function test_borrowing_form_marks_damaged_or_missing_assets_as_unavailable(): void
    {
        $this->addAssistant();
        $this->addAsset('ALAT-01', 'Multimeter rusak');
        $this->addAsset('ALAT-02', 'Osiloskop');
        DB::table('log_inspeksi')->insert([
            'id_alat' => 'ALAT-01',
            'username' => 'petugas1',
            'waktu_inspeksi' => now(),
            'status' => 'Rusak',
            'catatan' => 'Kabel putus',
        ]);

        $this->actingAs(Asisten::query()->find('petugas1'))
            ->get(route('peminjaman.create'))
            ->assertOk()
            ->assertSee('Osiloskop')
            ->assertSee('Multimeter rusak')
            ->assertSee('Status inspeksi terakhir: Rusak.')
            ->assertDontSee('name="id_alat[]" value="ALAT-01"', false);
    }

    public function test_recording_practitioner_consumable_use_decrements_stock(): void
    {
        $this->addAssistant();
        DB::table('bahan_habis_pakai')->insert([
            'nama' => 'Timah solder',
            'satuan' => 'meter',
            'stok' => 10,
            'stok_minimum' => 2,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $materialId = DB::table('bahan_habis_pakai')->value('id');

        $this->actingAs(Asisten::query()->find('petugas1'))
            ->post(route('pemakaian-bhp.store'), [
                'bahan_habis_pakai_id' => $materialId,
                'nama_praktikan' => 'Praktikan Satu',
                'kegiatan' => 'Praktikum Elektronika',
                'jumlah' => '2.50',
            ])
            ->assertRedirect(route('bahan-habis-pakai.index'));

        $this->assertDatabaseHas('bahan_habis_pakai', [
            'id' => $materialId,
            'stok' => '7.50',
        ]);
        $this->assertDatabaseHas('pemakaian_bhp', [
            'bahan_habis_pakai_id' => $materialId,
            'username' => 'petugas1',
            'nama_praktikan' => 'Praktikan Satu',
            'jumlah' => '2.50',
        ]);
    }

    public function test_insufficient_consumable_stock_keeps_stock_and_usage_unchanged(): void
    {
        $this->addAssistant();
        DB::table('bahan_habis_pakai')->insert([
            'nama' => 'Kabel jumper',
            'satuan' => 'pcs',
            'stok' => 2,
            'stok_minimum' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $materialId = DB::table('bahan_habis_pakai')->value('id');

        $this->actingAs(Asisten::query()->find('petugas1'))
            ->from(route('pemakaian-bhp.create'))
            ->post(route('pemakaian-bhp.store'), [
                'bahan_habis_pakai_id' => $materialId,
                'nama_praktikan' => 'Praktikan Satu',
                'kegiatan' => 'Praktikum',
                'jumlah' => '3',
            ])
            ->assertSessionHasErrors('jumlah');

        $this->assertDatabaseHas('bahan_habis_pakai', ['id' => $materialId, 'stok' => '2.00']);
        $this->assertDatabaseCount('pemakaian_bhp', 0);
    }

    public function test_assistant_can_restock_consumables(): void
    {
        $this->addAssistant();
        DB::table('bahan_habis_pakai')->insert([
            'nama' => 'Kabel jumper',
            'satuan' => 'pcs',
            'stok' => 2,
            'stok_minimum' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $materialId = DB::table('bahan_habis_pakai')->value('id');

        $this->actingAs(Asisten::query()->find('petugas1'))
            ->post(route('bahan-habis-pakai.restock', $materialId), ['jumlah' => '3.50'])
            ->assertRedirect(route('bahan-habis-pakai.index'));

        $this->assertDatabaseHas('bahan_habis_pakai', ['id' => $materialId, 'stok' => '5.50']);
    }

    public function test_assistant_can_log_out(): void
    {
        $this->addAssistant();

        $this->actingAs(Asisten::query()->find('petugas1'))
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_authenticated_assistant_gets_a_dashboard_link_on_the_homepage(): void
    {
        $this->addAssistant();

        $this->actingAs(Asisten::query()->find('petugas1'))
            ->get(route('home'))
            ->assertSee('Buka dashboard')
            ->assertSee('href="'.route('dashboard').'"', false)
            ->assertSee('Permohonan praktikan')
            ->assertSee('href="'.route('peminjaman.permohonan.index').'"', false);
    }

    public function test_guest_sees_one_login_entry_on_the_homepage(): void
    {
        $response = $this->get(route('home'));

        $response->assertSee('>Masuk</a>', false)
            ->assertDontSee('Masuk asprak')
            ->assertDontSee('Masuk sebagai asisten');

        $this->assertSame(1, substr_count($response->getContent(), 'href="'.route('login').'"'));
    }

    public function test_assistant_can_create_asprak_account_but_guest_cannot_open_account_management(): void
    {
        Notification::fake();
        $this->get(route('asprak-akun.index'))->assertRedirect(route('login'));

        $this->addAssistant();
        $assistant = Asisten::query()->find('petugas1');
        $this->actingAs($assistant)
            ->get(route('asprak-akun.index'))
            ->assertOk()
            ->assertSee('Belum ada akun asprak');
        $this->get(route('asprak-akun.create'))
            ->assertOk()
            ->assertSee('Mata kuliah yang diampu')
            ->assertSee('Email akun asprak');

        $this->actingAs($assistant)
            ->post(route('asprak-akun.store'), [
                'nim' => 'TT123456',
                'nama_asprak' => 'Asprak Elektronika',
                'mata_kuliah' => 'Praktikum Elektronika',
                'email' => 'asprak-baru@example.test',
                'password' => 'kata-sandi-awal',
                'password_confirmation' => 'kata-sandi-awal',
            ])
            ->assertRedirect(route('asprak.verify-email', [
                'nim' => 'TT123456',
                'email' => 'asprak-baru@example.test',
            ]))
            ->assertSessionHas('status');

        $asprak = Asprak::query()->find('TT123456');
        $this->assertNotNull($asprak);
        $this->assertSame('asprak-baru@example.test', $asprak->email);
        $this->assertTrue(Hash::check('kata-sandi-awal', $asprak->password));
        $this->assertFalse($asprak->aktif);

        DB::table('asprak_email_verifications')
            ->where('nim', $asprak->nim)
            ->update(['code' => Hash::make('123456')]);

        $this->post(route('asprak.verify-email.store'), [
            'nim' => $asprak->nim,
            'code' => '123456',
        ])
            ->assertRedirect(route('asprak.login'));

        $this->assertNotNull($asprak->fresh()->email_verified_at);
        $this->assertTrue($asprak->fresh()->aktif);
    }

    public function test_asprak_account_requires_a_unique_recovery_email(): void
    {
        $this->addAssistant();
        $assistant = Asisten::query()->find('petugas1');
        $this->addAsprak();
        Asprak::query()->find('TT123456')->forceFill([
            'email' => 'dipakai@example.test',
        ])->save();

        $this->actingAs($assistant)
            ->from(route('asprak-akun.create'))
            ->post(route('asprak-akun.store'), [
                'nim' => 'TT222222',
                'nama_asprak' => 'Asprak Kedua',
                'mata_kuliah' => 'Praktikum Kedua',
                'email' => 'dipakai@example.test',
                'password' => 'kata-sandi-awal',
                'password_confirmation' => 'kata-sandi-awal',
            ])
            ->assertRedirect(route('asprak-akun.create'))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('aspraks', ['nim' => 'TT222222']);
    }

    public function test_assistant_can_reset_asprak_password_and_confirmation_is_required(): void
    {
        $this->addAssistant();
        $asprak = $this->addAsprak();
        $assistant = Asisten::query()->find('petugas1');

        $this->actingAs($assistant)
            ->get(route('asprak-akun.password.edit', $asprak))
            ->assertOk()
            ->assertSee('Atur ulang kata sandi');

        $this->actingAs($assistant)
            ->put(route('asprak-akun.password.update', $asprak), [
                'password' => 'kata-sandi-baru',
                'password_confirmation' => 'tidak-sama',
            ])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('kata-sandi-asprak', $asprak->fresh()->password));

        $this->put(route('asprak-akun.password.update', $asprak), [
            'password' => 'kata-sandi-baru',
            'password_confirmation' => 'kata-sandi-baru',
        ])->assertRedirect(route('asprak-akun.index'));

        $this->assertTrue(Hash::check('kata-sandi-baru', $asprak->fresh()->password));

        $this->post(route('asprak.login.store'), [
            'nim' => $asprak->nim,
            'password' => 'kata-sandi-baru',
        ])->assertRedirect(route('asprak.dashboard'));

        $this->assertAuthenticatedAs($asprak, 'asprak');

        $this->post(route('asprak.login.store'), [
            'nim' => $asprak->nim,
            'password' => 'kata-sandi-baru',
        ])->assertRedirect(route('asprak.dashboard'));

        $this->assertAuthenticatedAs($asprak, 'asprak');
    }

    public function test_guest_cannot_reset_or_delete_asprak_accounts(): void
    {
        $asprak = $this->addAsprak();

        $this->get(route('asprak-akun.password.edit', $asprak))
            ->assertRedirect(route('login'));
        $this->delete(route('asprak-akun.destroy', $asprak))
            ->assertRedirect(route('login'));

        $this->assertModelExists($asprak);
    }

    public function test_assistant_can_delete_asprak_account_without_deleting_loan_history(): void
    {
        $this->addAssistant();
        $asprak = $this->addAsprak();
        $loanId = DB::table('peminjaman')->insertGetId([
            'username' => $asprak->nim,
            'nama_peminjam' => 'Praktikan',
            'keperluan' => 'Praktikum',
            'tanggal_kembali' => now()->toDateString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs(Asisten::query()->find('petugas1'))
            ->delete(route('asprak-akun.destroy', $asprak))
            ->assertRedirect(route('asprak-akun.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('aspraks', ['nim' => $asprak->nim]);
        $this->assertDatabaseHas('peminjaman', ['id' => $loanId, 'username' => $asprak->nim]);
    }

    public function test_asprak_can_log_in_and_is_restricted_to_asprak_routes(): void
    {
        $asprak = $this->addAsprak();

        $this->post(route('asprak.login.store'), [
            'nim' => $asprak->nim,
            'password' => 'kata-sandi-asprak',
        ])->assertRedirect(route('asprak.dashboard'));

        $this->assertAuthenticatedAs($asprak, 'asprak');
        $this->get(route('asprak.dashboard'))
            ->assertOk()
            ->assertSee('Ruang kerja asisten praktikum')
            ->assertSee('Mata kuliah Jaringan')
            ->assertSee('href="'.route('asprak.dashboard').'#permohonan"', false)
            ->assertSee('>Permohonan</a>', false);
        $this->get(route('asprak.peminjaman.create'))
            ->assertOk()
            ->assertSee('Catat peminjaman alat')
            ->assertSee('Belum ada alat yang tersedia untuk dipinjam.');
        $this->get(route('inventaris.index'))->assertRedirect(route('login'));
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_inactive_asprak_cannot_log_in(): void
    {
        $asprak = $this->addAsprak(aktif: false);

        $this->from(route('asprak.login'))
            ->post(route('asprak.login.store'), [
                'nim' => $asprak->nim,
                'password' => 'kata-sandi-asprak',
            ])
            ->assertRedirect(route('asprak.login'))
            ->assertSessionHasErrors('nim');

        $this->assertGuest('asprak');
    }

    public function test_asprak_can_approve_a_practitioner_request_and_is_recorded_as_reviewer(): void
    {
        $asprak = $this->addAsprak();
        $this->addAsset('ALAT-01', 'Multimeter');
        $this->post(route('peminjaman.permohonan.store'), [
            'nim' => 'TT654321',
            'nomor_hp' => '6281234567890',
            'nama_peminjam' => 'Praktikan Dua',
            'keperluan' => 'Praktikum Jaringan',
            'tanggal_kembali' => now()->addDay()->toDateString(),
            'id_alat' => ['ALAT-01'],
        ]);
        $requestId = DB::table('permohonan_peminjaman')->value('id');

        $this->actingAs($asprak, 'asprak')
            ->post(route('asprak.permohonan.approve', $requestId))
            ->assertRedirect(route('asprak.dashboard'));

        $this->assertDatabaseHas('permohonan_peminjaman', [
            'id' => $requestId,
            'status' => 'disetujui',
            'ditinjau_oleh' => $asprak->nim,
        ]);
        $this->assertDatabaseHas('peminjaman', [
            'username' => $asprak->nim,
            'nama_peminjam' => 'Praktikan Dua',
        ]);
    }

    public function test_asprak_can_record_and_return_their_own_loan_only(): void
    {
        $asprak = $this->addAsprak();
        $otherAsprak = $this->addAsprak('TT222222', 'Asprak Lain');
        $this->addAsset('ALAT-01', 'Multimeter');

        $this->actingAs($asprak, 'asprak')
            ->post(route('asprak.peminjaman.store'), [
                'nama_peminjam' => 'Praktikan Satu',
                'nomor_hp' => '6281234567890',
                'keperluan' => 'Praktikum Elektronika',
                'tanggal_kembali' => now()->addDay()->toDateString(),
                'id_alat' => ['ALAT-01'],
            ])
            ->assertRedirect(route('asprak.dashboard'));

        $loan = DB::table('peminjaman')->where('username', $asprak->nim)->first();
        $loanItem = DB::table('peminjaman_alat')->where('peminjaman_id', $loan->id)->first();

        $this->post(route('asprak.peminjaman-alat.return', $loanItem->id))
            ->assertRedirect(route('asprak.dashboard'));
        $this->assertNotNull(DB::table('peminjaman_alat')->where('id', $loanItem->id)->value('dikembalikan_pada'));

        DB::table('peminjaman')->insert([
            'username' => $otherAsprak->nim,
            'nama_peminjam' => 'Praktikan Dua',
            'keperluan' => 'Praktikum Jaringan',
            'tanggal_kembali' => now()->addDay()->toDateString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $otherLoanId = DB::table('peminjaman')->where('username', $otherAsprak->nim)->value('id');
        $otherLoanItemId = DB::table('peminjaman_alat')->insertGetId([
            'peminjaman_id' => $otherLoanId,
            'id_alat' => 'ALAT-01',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->post(route('asprak.peminjaman-alat.return', $otherLoanItemId))->assertNotFound();
        $this->assertNull(DB::table('peminjaman_alat')->where('id', $otherLoanItemId)->value('dikembalikan_pada'));
    }

    public function test_asprak_loan_requires_an_available_asset_and_a_return_date(): void
    {
        $asprak = $this->addAsprak();
        $this->addAsset('ALAT-01', 'Multimeter');

        $this->actingAs($asprak, 'asprak')
            ->from(route('asprak.peminjaman.create'))
            ->post(route('asprak.peminjaman.store'), [
                'nama_peminjam' => 'Praktikan Satu',
                'nomor_hp' => '6281234567890',
                'keperluan' => 'Praktikum Elektronika',
                'tanggal_kembali' => now()->subDay()->toDateString(),
                'id_alat' => [],
            ])
            ->assertSessionHasErrors(['tanggal_kembali', 'id_alat']);

        $this->assertDatabaseCount('peminjaman', 0);
    }

    public function test_returning_a_loan_sends_a_thank_you_message(): void
    {
        config(['services.fonnte.token' => 'test-token']);
        Http::preventStrayRequests();
        Http::fake([
            'https://api.fonnte.com/send' => Http::response(['status' => true], 200),
        ]);

        $this->addAssistant();
        $this->addAsset('ALAT-01', 'Tang Crimping');

        $loanId = DB::table('peminjaman')->insertGetId([
            'username' => 'petugas1',
            'nama_peminjam' => 'Praktikan Terima Kasih',
            'nomor_hp' => '6281234567890',
            'keperluan' => 'Praktikum Jaringan',
            'tanggal_kembali' => now()->addDay()->toDateString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $loanItemId = DB::table('peminjaman_alat')->insertGetId([
            'peminjaman_id' => $loanId,
            'id_alat' => 'ALAT-01',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs(Asisten::query()->find('petugas1'))
            ->post(route('peminjaman-alat.return', $loanItemId))
            ->assertRedirect(route('peminjaman.index'))
            ->assertSessionHas(
                'status',
                'Pengembalian alat berhasil dicatat dan ucapan terima kasih dikirim lewat WhatsApp.',
            );

        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://api.fonnte.com/send'
                && $request['target'] === '6281234567890'
                && str_contains($request['message'], 'Terima kasih')
                && str_contains($request['message'], 'Tang Crimping');
        });
    }

    public function test_loan_return_reminder_is_sent_once_through_fonnte(): void
    {
        config(['services.fonnte.token' => 'test-token']);
        Http::fake([
            'https://api.fonnte.com/send' => Http::response(['status' => true], 200),
        ]);

        $loanId = DB::table('peminjaman')->insertGetId([
            'username' => 'petugas1',
            'nama_peminjam' => 'Praktikan Pengingat',
            'nomor_hp' => '081234567890',
            'keperluan' => 'Praktikum Jaringan',
            'tanggal_kembali' => now()->addDay()->toDateString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('peminjaman_alat')->insert([
            'peminjaman_id' => $loanId,
            'id_alat' => 'ALAT-01',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Artisan::call('loans:send-return-reminders');

        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://api.fonnte.com/send'
                && $request['target'] === '6281234567890';
        });
        $this->assertNotNull(DB::table('peminjaman')->where('id', $loanId)->value('pengingat_dikirim_pada'));

        Artisan::call('loans:send-return-reminders');
        $this->assertCount(1, Http::recorded());
    }

    private function addAssistant(): void
    {
        DB::table('asisten')->insert([
            'username' => 'petugas1',
            'nama_asisten' => 'Petugas Laboratorium',
            'password' => 'kata-sandi-lama',
        ]);
    }

    private function addAsprak(string $nim = 'TT123456', string $name = 'Asprak Jaringan', bool $aktif = true): Asprak
    {
        return Asprak::query()->create([
            'nim' => $nim,
            'nama_asprak' => $name,
            'mata_kuliah' => 'Mata kuliah Jaringan',
            'password' => 'kata-sandi-asprak',
            'aktif' => $aktif,
        ]);
    }

    private function addAsset(string $id, string $name): void
    {
        DB::table('alat_inventaris')->insert([
            'id_alat' => $id,
            'nama_alat' => $name,
            'lokasi_meja' => 'Meja praktikum',
            'bisa_dipinjam' => true,
            'jumlah_alat' => 1,
        ]);
    }

    private function fakePngUpload(string $filename): UploadedFile
    {
        $contents = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC',
            true,
        );

        if ($contents === false) {
            throw new \LogicException('The PNG test fixture could not be decoded.');
        }

        return UploadedFile::fake()->createWithContent($filename, $contents);
    }
}
