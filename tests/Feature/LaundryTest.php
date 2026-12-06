<?php

namespace Tests\Feature;

use App\Models\Pelanggan;
use App\Models\Pertanyaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class LaundryTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $o = []): array
    {
        return array_merge([
            'nama' => 'Budi', 'alamat' => 'Jl. Melati 1', 'nomor_hp' => '081234567890',
            'jenis_laundry' => 'laundry kiloan', 'jenis_pengerjaan' => 'cuci gosok',
            'total_kilo' => 3.5, 'deskripsi_layanan' => null,
        ], $o);
    }

    /** Payload form admin: sama seperti pelanggan + status cucian & pembayaran. */
    private function payloadAdmin(array $o = []): array
    {
        return $this->payload(array_merge([
            'status_cucian' => Pelanggan::STATUS_DITERIMA,
            'status_bayar'  => Pelanggan::BAYAR_BELUM,
        ], $o));
    }

    /** Buat pesanan dengan tanggal masuk tertentu (created_at tidak mass-assignable). */
    private function pesanan(string $tanggal, array $o = []): Pelanggan
    {
        $p = new Pelanggan($this->payload($o));
        $p->created_at = Carbon::parse($tanggal);
        $p->save();

        return $p;
    }

    public function test_harga_dihitung_dari_tarif_dan_kilo(): void
    {
        $this->assertSame(31500, Pelanggan::hitungTotalHarga('laundry kiloan', 'cuci gosok', 3.5));
        $this->assertSame(24000, Pelanggan::hitungTotalHarga('laundry express', 'cuci aja', 2));
        $this->assertSame(16800, Pelanggan::hitungTotalHarga('laundry satuan', 'cuci gosok', 1.2));
    }

    public function test_landing_publik_dan_tamu_dialihkan_ke_login(): void
    {
        $this->get('/')->assertOk();
        $this->get('/home')->assertOk();

        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/admin/dashboard')->assertRedirect(route('login'));
        $this->get('/pelanggan/dashboard')->assertRedirect(route('login'));
        $this->get('/admin/pelanggan')->assertRedirect(route('login'));
        $this->get('/admin/pertanyaan')->assertRedirect(route('login'));
    }

    public function test_register_selalu_membuat_role_pelanggan_dan_login(): void
    {
        $this->post('/register', [
            'name' => 'Ani', 'email' => 'ani@x.test', 'password' => 'rahasia1',
            'password_confirmation' => 'rahasia1', 'role' => 'admin', // coba menyusup
        ])->assertRedirect(route('portal.dashboard'));

        $this->assertSame('pelanggan', User::where('email', 'ani@x.test')->value('role'));
        $this->assertAuthenticated();
    }

    public function test_login_berhasil_gagal_dan_diarahkan_sesuai_role(): void
    {
        $u = User::factory()->create();
        $this->post('/login', ['email' => $u->email, 'password' => 'salah'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $u->email, 'password' => 'password'])->assertRedirect(route('portal.dashboard'));
        $this->post('/logout');

        $admin = User::factory()->admin()->create();
        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect(route('admin.dashboard'));
    }

    public function test_pelanggan_buat_pesanan_harga_otomatis_dan_status_awal_diterima(): void
    {
        $u = User::factory()->create();

        $this->actingAs($u)->post('/pesanan', $this->payload([
            'total_harga' => 1, 'status_cucian' => 'Selesai', 'status_bayar' => 'Lunas', 'user_id' => 999, // diabaikan
        ]))->assertRedirect(route('portal.dashboard', ['tab' => 'status']));

        $p = Pelanggan::first();
        $this->assertSame(31500, $p->total_harga);
        $this->assertSame(Pelanggan::STATUS_DITERIMA, $p->status_cucian);
        $this->assertSame(Pelanggan::BAYAR_BELUM, $p->status_bayar);
        $this->assertSame($u->id, $p->user_id);
    }

    public function test_pelanggan_hanya_melihat_pesanan_sendiri(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();
        $this->pesanan('2026-12-01 09:00:00', ['nama' => 'MILIK-A', 'user_id' => $a->id]);
        $this->pesanan('2026-12-01 09:00:00', ['nama' => 'MILIK-B', 'user_id' => $b->id]);

        $res = $this->actingAs($a)->get(route('portal.dashboard'))->assertOk();

        $this->assertSame(1, $res->viewData('ringkasan')['jumlah']);
        $this->assertSame([$a->id], $res->viewData('riwayat')->pluck('user_id')->unique()->values()->all());
        $this->assertSame(['MILIK-A'], $res->viewData('riwayat')->pluck('nama')->all());
    }

    public function test_pelanggan_tidak_bisa_akses_area_admin(): void
    {
        $u = User::factory()->create();
        $p = Pelanggan::create($this->payload(['user_id' => $u->id]));
        $t = Pertanyaan::create(['nama' => 'Tamu', 'email' => 't@x.test', 'pertanyaan' => 'Apakah buka hari Minggu?']);

        $this->actingAs($u);

        // CekRole mengalihkan ke halaman milik role-nya sendiri (bukan 403)
        foreach (['/admin/dashboard', '/admin/pelanggan', '/admin/user', '/admin/akun-pelanggan', '/admin/pertanyaan'] as $url) {
            $this->get($url)->assertRedirect(route('portal.dashboard'));
        }
        $this->patch(route('pelanggan.status', $p), ['status_cucian' => 'Selesai'])->assertRedirect(route('portal.dashboard'));
        $this->delete(route('pelanggan.destroy', $p))->assertRedirect(route('portal.dashboard'));
        $this->patch(route('pertanyaan.status', $t), ['status' => 'dibalas'])->assertRedirect(route('portal.dashboard'));

        $this->assertSame(Pelanggan::STATUS_DITERIMA, $p->fresh()->status_cucian);
        $this->assertSame(Pertanyaan::STATUS_BARU, $t->fresh()->status);
        $this->assertSame(1, Pelanggan::count());
    }

    public function test_admin_tidak_masuk_area_pelanggan(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('portal.dashboard'))
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_admin_crud_penuh_dan_ubah_status(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('pelanggan.index'))->assertOk();
        $this->get(route('pelanggan.create'))->assertOk();

        $this->post(route('pelanggan.store'), $this->payloadAdmin())->assertRedirect(route('pelanggan.index'));
        $p = Pelanggan::first();
        $this->assertNull($p->user_id);
        $this->get(route('pelanggan.edit', $p))->assertOk();

        // update -> harga dihitung ulang (express + cuci gosok = 17.000 x 2 kg)
        $this->put(route('pelanggan.update', $p), $this->payloadAdmin([
            'jenis_laundry' => 'laundry express', 'total_kilo' => 2,
        ]))->assertRedirect(route('pelanggan.index'));
        $this->assertSame(34000, $p->fresh()->total_harga);

        $this->patch(route('pelanggan.status', $p), ['status_cucian' => 'Selesai']);
        $this->assertSame('Selesai', $p->fresh()->status_cucian);
        $this->patch(route('pelanggan.status', $p), ['status_cucian' => 'Ngawur'])->assertSessionHasErrors();

        $this->get(route('pelanggan.index', ['status' => 'Selesai', 'q' => 'Budi']))->assertOk()->assertSee('Budi');
        $this->delete(route('pelanggan.destroy', $p))->assertRedirect(route('pelanggan.index'));
        $this->assertSame(0, Pelanggan::count());
    }

    public function test_validasi_enum_dan_kilo(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->post('/pesanan', $this->payload(['jenis_laundry' => 'xx', 'total_kilo' => 0]))
            ->assertSessionHasErrors(['jenis_laundry', 'total_kilo']);
    }

    public function test_admin_kelola_user_dan_tidak_bisa_hapus_diri_sendiri(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('user.index'))->assertOk();
        $this->post(route('user.store'), [
            'name' => 'Baru', 'email' => 'baru@x.test', 'password' => 'abcdef',
            'password_confirmation' => 'abcdef', 'role' => 'pelanggan',
        ])->assertRedirect(route('user.index'));
        $this->assertTrue(\Hash::check('abcdef', User::where('email', 'baru@x.test')->first()->password));
        $this->delete(route('user.destroy', $admin))->assertSessionHasErrors('hapus');
    }

    // ---------------------------------------------------------------- TAHAP 3

    public function test_dashboard_rekap_pendapatan_bulanan_dan_kpi(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 15, 10, 0, 0));

        // November 2026: 31.500 (lunas, selesai) + 12.000  => omzet 43.500, 2 transaksi, 4,5 kg
        $this->pesanan('2026-11-05 09:00:00', ['status_cucian' => 'Selesai', 'status_bayar' => 'Lunas']);
        $this->pesanan('2026-11-20 14:00:00', ['jenis_laundry' => 'laundry express', 'jenis_pengerjaan' => 'cuci aja', 'total_kilo' => 1]);
        // Desember 2026 (bulan berjalan): kiloan cuci aja 5 kg = 30.000, sedang dicuci
        $this->pesanan('2026-12-02 08:00:00', ['jenis_pengerjaan' => 'cuci aja', 'total_kilo' => 5, 'status_cucian' => 'Dicuci']);
        // Januari 2025
        $this->pesanan('2025-01-10 08:00:00', ['status_cucian' => 'Selesai']);

        $this->actingAs(User::factory()->admin()->create());

        $res = $this->get(route('admin.dashboard'))->assertOk();

        $this->assertSame(2026, $res->viewData('tahun'));
        $rekap = $res->viewData('rekap');
        $this->assertCount(12, $rekap);
        $this->assertSame(43500, $rekap[11]['omzet']);
        $this->assertSame(31500, $rekap[11]['lunas']);
        $this->assertSame(2, $rekap[11]['transaksi']);
        $this->assertEquals(4.5, $rekap[11]['kilo']);
        $this->assertSame(30000, $rekap[12]['omzet']);
        $this->assertSame(0, $rekap[1]['omzet']); // Januari 2026 kosong, bukan Januari 2025
        $this->assertSame(73500, $res->viewData('totalTahun')['omzet']);

        // KPI bulan berjalan vs bulan lalu
        $this->assertSame(30000, $res->viewData('bulanIni')['omzet']);
        $this->assertSame(43500, $res->viewData('bulanLalu')['omzet']);
        $this->assertEquals(-31.0, $res->viewData('perubahan'));
        $this->assertSame(2, $res->viewData('diproses')); // Diterima (20 Nov) + Dicuci (Des)

        $res->assertSee('Pendapatan Bulan Ini')->assertSee('Rp 30.000');
    }

    public function test_dashboard_filter_tahun_dan_tahun_tidak_valid(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 15, 10, 0, 0));
        $this->pesanan('2025-01-10 08:00:00');
        $this->actingAs(User::factory()->admin()->create());

        $res = $this->get(route('admin.dashboard', ['tahun' => 2025]))->assertOk();
        $this->assertSame(2025, $res->viewData('tahun'));
        $this->assertSame(31500, $res->viewData('rekap')[1]['omzet']);

        // tahun di luar daftar -> kembali ke tahun berjalan; tanpa data bulan lalu -> perubahan null
        $res = $this->get(route('admin.dashboard', ['tahun' => 1999]))->assertOk();
        $this->assertSame(2026, $res->viewData('tahun'));
        $this->assertNull($res->viewData('perubahan'));
    }

    public function test_dashboard_kosong_tidak_error_dan_sidebar_lengkap(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Data Pesanan')
            ->assertSee('Data Pelanggan')
            ->assertSee('Data User')
            ->assertSee('Pertanyaan / Pesan')
            ->assertDontSee('Segera');
    }

    public function test_pertanyaan_dari_landing_tersimpan_dan_dikelola_admin(): void
    {
        // Validasi publik tetap berlaku (nama maks. 10 karakter)
        $this->post(route('question.store'), ['nama' => 'NamaTerlaluPanjang', 'email' => 'a@x.test', 'pertanyaan' => 'Apakah ada layanan express?'])
            ->assertSessionHasErrors('nama');
        $this->assertSame(0, Pertanyaan::count());

        $this->post(route('question.store'), ['nama' => 'Sinta', 'email' => 'sinta@x.test', 'pertanyaan' => 'Apakah ada layanan express?'])
            ->assertRedirect(route('question.thanks'));
        $this->assertDatabaseHas('pertanyaan', ['nama' => 'Sinta', 'email' => 'sinta@x.test', 'status' => 'baru']);

        // Halaman terima kasih memakai data flash; dibuka tanpa kiriman -> ke beranda
        $this->get(route('question.thanks'))->assertOk()->assertSee('Sinta');
        $this->get(route('question.thanks'))->assertRedirect(route('home'));

        $t = Pertanyaan::first();
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('pertanyaan.index'))->assertOk()->assertSee('Sinta')->assertSee('layanan express');
        $this->get(route('pertanyaan.index', ['status' => 'dibalas']))->assertOk()->assertDontSee('Sinta');

        $this->patch(route('pertanyaan.status', $t), ['status' => 'dibalas']);
        $this->assertSame('dibalas', $t->fresh()->status);
        $this->assertNotNull($t->fresh()->dibalas_at);
        $this->patch(route('pertanyaan.status', $t), ['status' => 'ngawur'])->assertSessionHasErrors('status');

        $this->delete(route('pertanyaan.destroy', $t));
        $this->assertSame(0, Pertanyaan::count());
    }

    public function test_admin_melihat_data_pelanggan_dengan_ringkasan_pesanan(): void
    {
        $a = User::factory()->create(['name' => 'Pelanggan Setia']);
        User::factory()->create(['name' => 'Pelanggan Baru']);
        User::factory()->admin()->create(['name' => 'Staf Admin']);
        $this->pesanan('2026-12-01 09:00:00', ['user_id' => $a->id]);
        $this->pesanan('2026-12-03 09:00:00', ['user_id' => $a->id]);

        $this->actingAs(User::factory()->admin()->create());

        $res = $this->get(route('akun-pelanggan.index'))->assertOk()
            ->assertSee('Pelanggan Setia')->assertSee('Pelanggan Baru')->assertDontSee('Staf Admin');

        $setia = $res->viewData('dataPelanggan')->firstWhere('id', $a->id);
        $this->assertSame(2, $setia->pesanan_count);
        $this->assertSame(63000, (int) $setia->total_belanja);

        $this->get(route('akun-pelanggan.index', ['q' => 'Baru']))->assertOk()->assertDontSee('Pelanggan Setia');
    }

    public function test_semua_halaman_tampil(): void
    {
        $this->get('/login')->assertOk()->assertSee('Masuk');
        $this->get('/register')->assertOk()->assertSee('Daftar');

        $admin = User::factory()->admin()->create();
        $u = User::factory()->create();
        $this->actingAs($admin);
        $this->get(route('admin.dashboard'))->assertOk();
        $this->get(route('user.create'))->assertOk();
        $this->get(route('user.edit', $u))->assertOk()->assertSee($u->email);
        $this->get(route('akun-pelanggan.index'))->assertOk();
        $this->get(route('pertanyaan.index'))->assertOk();

        $this->actingAs($u);
        $this->get(route('portal.dashboard'))->assertOk();
        $this->get('/login')->assertRedirect(route('dashboard')); // user login -> pintu masuk /dashboard
    }
}
