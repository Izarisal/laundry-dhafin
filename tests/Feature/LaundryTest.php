<?php

namespace Tests\Feature;

use App\Models\Pelanggan;
use App\Models\Pertanyaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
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
        $this->assertSame(17500, Pelanggan::hitungTotalHarga('laundry kiloan', 'cuci gosok', 3.5));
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
        // 3,5 kg x Rp5.000 (kiloan cuci gosok) + Rp1.000 antar-jemput (form tanpa field antar_jemput dianggap antar-jemput)
        $this->assertSame(18500, $p->total_harga);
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

        // November 2026: 17.500 (lunas, selesai) + 12.000  => omzet 29.500, 2 transaksi, 4,5 kg
        $this->pesanan('2026-11-05 09:00:00', ['status_cucian' => 'Selesai', 'status_bayar' => 'Lunas']);
        $this->pesanan('2026-11-20 14:00:00', ['jenis_laundry' => 'laundry express', 'jenis_pengerjaan' => 'cuci aja', 'total_kilo' => 1]);
        // Desember 2026 (bulan berjalan): kiloan cuci aja 5 kg = 20.000, sedang dicuci
        $this->pesanan('2026-12-02 08:00:00', ['jenis_pengerjaan' => 'cuci aja', 'total_kilo' => 5, 'status_cucian' => 'Dicuci']);
        // Januari 2025
        $this->pesanan('2025-01-10 08:00:00', ['status_cucian' => 'Selesai']);

        $this->actingAs(User::factory()->admin()->create());

        $res = $this->get(route('admin.dashboard'))->assertOk();

        $this->assertSame(2026, $res->viewData('tahun'));
        $rekap = $res->viewData('rekap');
        $this->assertCount(12, $rekap);
        $this->assertSame(29500, $rekap[11]['omzet']);
        $this->assertSame(17500, $rekap[11]['lunas']);
        $this->assertSame(2, $rekap[11]['transaksi']);
        $this->assertEquals(4.5, $rekap[11]['kilo']);
        $this->assertSame(20000, $rekap[12]['omzet']);
        $this->assertSame(0, $rekap[1]['omzet']); // Januari 2026 kosong, bukan Januari 2025
        $this->assertSame(49500, $res->viewData('totalTahun')['omzet']);

        // KPI bulan berjalan vs bulan lalu
        $this->assertSame(20000, $res->viewData('bulanIni')['omzet']);
        $this->assertSame(29500, $res->viewData('bulanLalu')['omzet']);
        $this->assertEquals(-32.2, $res->viewData('perubahan'));
        $this->assertSame(2, $res->viewData('diproses')); // Diterima (20 Nov) + Dicuci (Des)

        $res->assertSee('Pendapatan Bulan Ini')->assertSee('Rp 20.000');
    }

    public function test_dashboard_filter_tahun_dan_tahun_tidak_valid(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 15, 10, 0, 0));
        $this->pesanan('2025-01-10 08:00:00');
        $this->actingAs(User::factory()->admin()->create());

        $res = $this->get(route('admin.dashboard', ['tahun' => 2025]))->assertOk();
        $this->assertSame(2025, $res->viewData('tahun'));
        $this->assertSame(17500, $res->viewData('rekap')[1]['omzet']);

        // tahun di luar daftar -> kembali ke tahun berjalan; tanpa data bulan lalu -> perubahan null
        $res = $this->get(route('admin.dashboard', ['tahun' => 1999]))->assertOk();
        $this->assertSame(2026, $res->viewData('tahun'));
        $this->assertNull($res->viewData('perubahan'));
    }

    public function test_data_pesanan_merender_tab_dan_filter_status(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->pesanan('2026-01-10 08:00:00', ['nama' => 'Andi Diterima']);
        $selesai = $this->pesanan('2026-01-11 08:00:00', ['nama' => 'Sinta Selesai']);
        $selesai->update(['status_cucian' => Pelanggan::STATUS_SELESAI]);

        $this->get(route('pelanggan.index'))
            ->assertOk()
            ->assertSee('role="tablist"', false)
            ->assertSee('Siap Diantar/Diambil')
            ->assertSee('Andi Diterima')
            ->assertSee('Sinta Selesai');

        $res = $this->get(route('pelanggan.index', ['status' => 'Selesai']))->assertOk();
        $res->assertSee('Sinta Selesai')->assertDontSee('Andi Diterima');
        $this->assertSame(1, $res->viewData('dataPelanggan')->total());
        $this->assertSame(1, (int) $res->viewData('hitungStatus')['Selesai']);
        $this->assertSame(2, $res->viewData('totalSemua'));
    }

    public function test_dashboard_merender_tab_dan_menjaga_tab_pada_filter_tahun(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('admin.dashboard', ['tab' => 'rekap']))
            ->assertOk()
            ->assertSee('data-dl-tabs', false)
            ->assertSee('Rekap Bulanan')
            ->assertSee('name="tab" value="rekap"', false);

        // tab tidak valid -> kembali ke Ringkasan
        $this->get(route('admin.dashboard', ['tab' => 'ngawur']))
            ->assertOk()
            ->assertSee('name="tab" value="ringkasan"', false);
    }

    public function test_tab_data_pelanggan_user_dan_pertanyaan(): void
    {
        $admin = User::factory()->admin()->create();
        $sudah = User::factory()->create(['name' => 'Rani Sudah', 'role' => User::ROLE_PELANGGAN]);
        User::factory()->create(['name' => 'Dina Belum', 'role' => User::ROLE_PELANGGAN]);
        $this->pesanan('2026-02-01 08:00:00', ['nama' => 'Rani', 'user_id' => $sudah->id]);
        Pertanyaan::create(['nama' => 'Sinta', 'email' => 's@x.test', 'pertanyaan' => 'Ada express?', 'status' => Pertanyaan::STATUS_BARU]);
        Pertanyaan::create(['nama' => 'Tono', 'email' => 't@x.test', 'pertanyaan' => 'Jam buka?', 'status' => Pertanyaan::STATUS_DIBALAS]);
        $this->actingAs($admin);

        // Data Pelanggan
        $res = $this->get(route('akun-pelanggan.index'))->assertOk()->assertSee('role="tablist"', false);
        $this->assertSame(2, $res->viewData('totalAkun'));
        $this->assertSame(1, $res->viewData('jumlahSudah'));
        $this->get(route('akun-pelanggan.index', ['filter' => 'sudah']))->assertSee('Rani Sudah')->assertDontSee('Dina Belum');
        $this->get(route('akun-pelanggan.index', ['filter' => 'belum']))->assertSee('Dina Belum')->assertDontSee('Rani Sudah');
        $this->get(route('akun-pelanggan.index', ['filter' => 'ngawur']))->assertOk()->assertSee('Rani Sudah')->assertSee('Dina Belum');

        // Data User
        $res = $this->get(route('user.index'))->assertOk()->assertSee('role="tablist"', false);
        $this->assertSame(3, $res->viewData('totalUser'));
        $this->get(route('user.index', ['role' => 'admin']))->assertOk()->assertDontSee('Rani Sudah');
        $this->get(route('user.index', ['role' => 'pelanggan']))->assertSee('Rani Sudah')->assertSee('Dina Belum');
        $this->get(route('user.index', ['role' => 'ngawur']))->assertOk()->assertSee('Rani Sudah');

        // Pertanyaan / Pesan (tautan lama ?status=baru tetap valid)
        $res = $this->get(route('pertanyaan.index'))->assertOk()->assertSee('role="tablist"', false);
        $this->assertSame(2, $res->viewData('totalSemua'));
        $this->assertSame(1, $res->viewData('jumlahBaru'));
        $this->get(route('pertanyaan.index', ['status' => 'baru']))->assertSee('Sinta')->assertDontSee('Tono');
        $this->get(route('pertanyaan.index', ['status' => 'dibalas']))->assertSee('Tono')->assertDontSee('Sinta');
    }

    public function test_antar_jemput_hanya_menampilkan_siap_dan_antar_jemput(): void
    {
        $siap = fn (string $nama, bool $kurir, string $status = Pelanggan::STATUS_SIAP, ?int $userId = null) =>
            Pelanggan::create($this->payload(['nama' => $nama, 'antar_jemput' => $kurir, 'status_cucian' => $status, 'user_id' => $userId, 'nomor_hp' => '081234567890']));

        $siap('Kurir Siap', true);
        $siap('Ambil Sendiri', false);
        $siap('Kurir Dicuci', true, Pelanggan::STATUS_DICUCI);
        $siap('Kurir Selesai', true, Pelanggan::STATUS_SELESAI);

        $this->actingAs(User::factory()->admin()->create());

        $res = $this->get(route('antar-jemput.index'))->assertOk()
            ->assertSee('Kurir Siap')
            ->assertSee('wa.me/6281234567890', false)
            ->assertSee('role="tablist"', false)
            ->assertDontSee('Ambil Sendiri')->assertDontSee('Kurir Dicuci')->assertDontSee('Kurir Selesai');
        $this->assertSame(1, $res->viewData('jumlahSiap'));
        $this->assertSame(1, $res->viewData('jumlahRiwayat'));

        $this->get(route('antar-jemput.index', ['tab' => 'riwayat']))->assertOk()
            ->assertSee('Kurir Selesai')->assertDontSee('Kurir Siap')->assertDontSee('Tandai Selesai');
        $this->get(route('antar-jemput.index', ['q' => 'tidak-ada']))->assertOk()->assertDontSee('Kurir Siap');
    }

    public function test_antar_jemput_tandai_selesai_membuat_notifikasi_dan_menolak_yang_tidak_valid(): void
    {
        $pelanggan = User::factory()->create(['role' => User::ROLE_PELANGGAN]);
        $p = Pelanggan::create($this->payload(['user_id' => $pelanggan->id, 'antar_jemput' => true, 'status_cucian' => Pelanggan::STATUS_SIAP, 'status_bayar' => Pelanggan::BAYAR_BELUM]));
        $sendiri = Pelanggan::create($this->payload(['antar_jemput' => false, 'status_cucian' => Pelanggan::STATUS_SIAP]));
        $dicuci  = Pelanggan::create($this->payload(['antar_jemput' => true, 'status_cucian' => Pelanggan::STATUS_DICUCI]));

        $this->actingAs(User::factory()->admin()->create());

        // belum lunas pun boleh diselesaikan; notifikasi pelanggan terpicu
        $this->patch(route('antar-jemput.selesai', $p))->assertSessionHas('success');
        $this->assertSame(Pelanggan::STATUS_SELESAI, $p->fresh()->status_cucian);
        $this->assertSame(1, \App\Models\Notifikasi::where('pelanggan_id', $p->pelanggan_id)->where('judul', 'Pesanan selesai')->count());

        // antar/ambil sendiri atau belum siap ditolak
        $this->patch(route('antar-jemput.selesai', $sendiri))->assertSessionHas('error');
        $this->patch(route('antar-jemput.selesai', $dicuci))->assertSessionHas('error');
        $this->assertSame(Pelanggan::STATUS_SIAP, $sendiri->fresh()->status_cucian);
        $this->assertSame(Pelanggan::STATUS_DICUCI, $dicuci->fresh()->status_cucian);
    }

    public function test_antar_jemput_tidak_bisa_diakses_pelanggan_dan_tamu(): void
    {
        $this->get(route('antar-jemput.index'))->assertRedirect(route('login'));

        $p = Pelanggan::create($this->payload(['antar_jemput' => true, 'status_cucian' => Pelanggan::STATUS_SIAP]));
        $this->actingAs(User::factory()->create(['role' => User::ROLE_PELANGGAN]));
        $this->get(route('antar-jemput.index'))->assertRedirect(route('portal.dashboard'));
        $this->patch(route('antar-jemput.selesai', $p))->assertRedirect(route('portal.dashboard'));
        $this->assertSame(Pelanggan::STATUS_SIAP, $p->fresh()->status_cucian);
    }

    public function test_form_admin_memiliki_pengambilan_dan_alamat_outlet_untuk_antar_sendiri(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->get(route('pelanggan.create'))->assertOk()->assertSee('name="antar_jemput"', false);

        // antar sendiri: alamat tidak wajib dan diganti alamat outlet
        $this->post(route('pelanggan.store'), $this->payloadAdmin(['antar_jemput' => '0', 'alamat' => '']))->assertRedirect(route('pelanggan.index'));
        $a = Pelanggan::latest('pelanggan_id')->first();
        $this->assertFalse($a->antar_jemput);
        $this->assertSame(Pelanggan::ALAMAT_OUTLET, $a->alamat);

        // antar-jemput: alamat wajib
        $this->post(route('pelanggan.store'), $this->payloadAdmin(['antar_jemput' => '1', 'alamat' => '']))->assertSessionHasErrors('alamat');
        $this->post(route('pelanggan.store'), $this->payloadAdmin(['antar_jemput' => '1']))->assertRedirect(route('pelanggan.index'));
        $b = Pelanggan::latest('pelanggan_id')->first();
        $this->assertTrue($b->antar_jemput);
        $this->assertSame('Jl. Melati 1', $b->alamat);

        // tanpa field (form lama): perilaku lama, alamat tetap & nilai lama tidak berubah
        $this->put(route('pelanggan.update', $b), $this->payloadAdmin(['alamat' => 'Jl. Baru 2']))->assertRedirect(route('pelanggan.index'));
        $this->assertTrue($b->fresh()->antar_jemput);
        $this->assertSame('Jl. Baru 2', $b->fresh()->alamat);

        // badge jenis pengambilan di Data Pesanan
        $this->get(route('pelanggan.index'))->assertSee('Antar-jemput')->assertSee('Antar sendiri');
    }

    /** Pesanan milik pelanggan (user) dengan status cucian & bayar tertentu. */
    private function pesananMilik(User $u, array $o = []): Pelanggan
    {
        return Pelanggan::create($this->payload(array_merge([
            'user_id' => $u->id, 'status_cucian' => Pelanggan::STATUS_SELESAI, 'status_bayar' => Pelanggan::BAYAR_BELUM,
        ], $o)));
    }

    public function test_pelanggan_mengajukan_pembayaran_pesanan_selesai_dan_input_status_diabaikan(): void
    {
        Storage::fake('public');
        $u = User::factory()->create(['role' => User::ROLE_PELANGGAN]);
        $p = $this->pesananMilik($u); // Selesai & belum dibayar
        $harga = $p->total_harga;
        $this->actingAs($u);

        $this->post(route('pesanan.bayar', $p), [
            'metode_bayar' => 'Transfer Bank',
            'bukti_bayar'  => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
            'status_bayar' => 'Lunas', 'total_harga' => 1, 'status_cucian' => 'Diterima', // diabaikan
        ])->assertSessionHas('success');

        $p = $p->fresh();
        $this->assertSame(Pelanggan::BAYAR_MENUNGGU, $p->status_bayar);
        $this->assertSame('Transfer Bank', $p->metode_bayar);
        $this->assertNotNull($p->dibayar_at);
        $this->assertSame($harga, $p->total_harga);
        $this->assertSame(Pelanggan::STATUS_SELESAI, $p->status_cucian);
        $this->assertStringStartsWith('bukti-bayar/', $p->bukti_bayar);
        Storage::disk('public')->assertExists($p->bukti_bayar);

        // tidak bisa bayar dua kali
        $this->post(route('pesanan.bayar', $p), ['metode_bayar' => 'QRIS'])->assertSessionHas('error');
        $this->assertSame('Transfer Bank', $p->fresh()->metode_bayar);
    }

    public function test_pembayaran_pelanggan_validasi_kepemilikan_dan_lunas(): void
    {
        Storage::fake('public');
        $u = User::factory()->create(['role' => User::ROLE_PELANGGAN]);
        $lain = User::factory()->create(['role' => User::ROLE_PELANGGAN]);
        $milikLain = $this->pesananMilik($lain);
        $lunas = $this->pesananMilik($u, ['status_bayar' => Pelanggan::BAYAR_LUNAS]);
        $baru = $this->pesananMilik($u);

        $this->post(route('pesanan.bayar', $milikLain), ['metode_bayar' => 'QRIS'])->assertRedirect(route('login'));

        $this->actingAs($u);
        $this->post(route('pesanan.bayar', $milikLain), ['metode_bayar' => 'QRIS'])->assertNotFound();
        $this->assertSame(Pelanggan::BAYAR_BELUM, $milikLain->fresh()->status_bayar);

        $this->post(route('pesanan.bayar', $lunas), ['metode_bayar' => 'QRIS'])->assertSessionHas('error');
        $this->post(route('pesanan.bayar', $baru), ['metode_bayar' => 'Bitcoin'])->assertSessionHasErrors('metode_bayar');
        $this->post(route('pesanan.bayar', $baru), ['metode_bayar' => 'QRIS', 'bukti_bayar' => UploadedFile::fake()->create('x.exe', 10, 'application/octet-stream')])
            ->assertSessionHasErrors('bukti_bayar');
        $this->assertSame(Pelanggan::BAYAR_BELUM, $baru->fresh()->status_bayar);

        // tanpa bukti (mis. tunai di outlet) tetap boleh diajukan
        $this->post(route('pesanan.bayar', $baru), ['metode_bayar' => 'Tunai di Outlet'])->assertSessionHas('success');
        $this->assertNull($baru->fresh()->bukti_bayar);
    }

    public function test_admin_konfirmasi_lunas_notifikasi_dan_angka_lunas_dashboard(): void
    {
        $u = User::factory()->create(['role' => User::ROLE_PELANGGAN]);
        $p = $this->pesananMilik($u, ['status_bayar' => Pelanggan::BAYAR_MENUNGGU, 'metode_bayar' => 'QRIS']);
        $this->actingAs(User::factory()->admin()->create());

        $lunasDash = fn () => $this->get(route('admin.dashboard'))->assertOk()->viewData('totalTahun')['lunas'];
        $this->assertSame(0, $lunasDash()); // menunggu belum dihitung lunas

        $this->get(route('pelanggan.index', ['bayar' => 'Menunggu Konfirmasi']))->assertOk()
            ->assertSee('Konfirmasi Lunas')->assertSee('QRIS');

        $this->patch(route('pelanggan.bayar', $p), ['aksi' => 'konfirmasi'])->assertSessionHas('success');
        $this->assertSame(Pelanggan::BAYAR_LUNAS, $p->fresh()->status_bayar);
        $this->assertSame($p->total_harga, $lunasDash());
        $this->assertSame(1, \App\Models\Notifikasi::where('pelanggan_id', $p->pelanggan_id)->where('judul', 'Pembayaran dikonfirmasi')->count());

        // konfirmasi ulang ditolak (tidak lagi menunggu)
        $this->patch(route('pelanggan.bayar', $p), ['aksi' => 'konfirmasi'])->assertSessionHas('error');
    }

    public function test_admin_tolak_pembayaran_kembali_belum_dibayar_dengan_catatan(): void
    {
        Storage::fake('public');
        $u = User::factory()->create(['role' => User::ROLE_PELANGGAN]);
        $bukti = UploadedFile::fake()->create('b.pdf', 10, 'application/pdf')->store('bukti-bayar', 'public');
        $p = $this->pesananMilik($u, ['status_bayar' => Pelanggan::BAYAR_MENUNGGU, 'metode_bayar' => 'Transfer Bank', 'bukti_bayar' => $bukti, 'dibayar_at' => now()]);
        $this->actingAs(User::factory()->admin()->create());

        $this->patch(route('pelanggan.bayar', $p), ['aksi' => 'tolak'])->assertSessionHasErrors('catatan_bayar'); // catatan wajib
        $this->assertSame(Pelanggan::BAYAR_MENUNGGU, $p->fresh()->status_bayar);

        $this->patch(route('pelanggan.bayar', $p), ['aksi' => 'tolak', 'catatan_bayar' => 'Nominal kurang'])->assertSessionHas('success');
        $p = $p->fresh();
        $this->assertSame(Pelanggan::BAYAR_BELUM, $p->status_bayar);
        $this->assertSame('Nominal kurang', $p->catatan_bayar);
        $this->assertNull($p->bukti_bayar);
        Storage::disk('public')->assertMissing($bukti);
        $this->assertSame(1, \App\Models\Notifikasi::where('pelanggan_id', $p->pelanggan_id)->where('judul', 'Pembayaran ditolak')->count());

        // pelanggan bisa mengajukan lagi
        $this->actingAs($u);
        $this->post(route('pesanan.bayar', $p), ['metode_bayar' => 'QRIS'])->assertSessionHas('success');
        $this->assertNull($p->fresh()->catatan_bayar);
    }

    public function test_admin_tandai_lunas_langsung_walkin_tanpa_notifikasi_dan_pelanggan_tidak_bisa_konfirmasi(): void
    {
        $walkin = Pelanggan::create($this->payload(['status_bayar' => Pelanggan::BAYAR_BELUM]));
        $u = User::factory()->create(['role' => User::ROLE_PELANGGAN]);
        $milik = $this->pesananMilik($u);

        // pelanggan tidak bisa memakai route admin
        $this->actingAs($u);
        $this->patch(route('pelanggan.bayar', $milik), ['aksi' => 'lunas'])->assertRedirect(route('portal.dashboard'));
        $this->assertSame(Pelanggan::BAYAR_BELUM, $milik->fresh()->status_bayar);

        $this->actingAs(User::factory()->admin()->create());
        $this->patch(route('pelanggan.bayar', $walkin), ['aksi' => 'lunas'])->assertSessionHas('success');
        $w = $walkin->fresh();
        $this->assertSame(Pelanggan::BAYAR_LUNAS, $w->status_bayar);
        $this->assertSame('Tunai di Outlet', $w->metode_bayar);
        $this->assertSame(0, \App\Models\Notifikasi::count()); // walk-in tidak dinotifikasi

        $this->patch(route('pelanggan.bayar', $walkin), ['aksi' => 'lunas'])->assertSessionHas('error'); // sudah lunas
        $this->patch(route('pelanggan.bayar', $walkin), ['aksi' => 'ngawur'])->assertSessionHasErrors('aksi');
    }

    public function test_tab_pembayaran_portal_hanya_tagihan_milik_sendiri(): void
    {
        $u = User::factory()->create(['role' => User::ROLE_PELANGGAN]);
        $lain = User::factory()->create(['role' => User::ROLE_PELANGGAN]);
        $selesai  = $this->pesananMilik($u); // Selesai & belum dibayar harus muncul
        $menunggu = $this->pesananMilik($u, ['status_bayar' => Pelanggan::BAYAR_MENUNGGU]);
        $ditolak  = $this->pesananMilik($u, ['catatan_bayar' => 'Nominal kurang']);
        $lunas    = $this->pesananMilik($u, ['status_bayar' => Pelanggan::BAYAR_LUNAS]);
        $milikLain = $this->pesananMilik($lain);
        $this->actingAs($u);

        $res = $this->get(route('portal.dashboard', ['tab' => 'bayar']))->assertOk()
            ->assertSee('id="panel-bayar"', false)
            ->assertSee($selesai->kode())->assertSee($menunggu->kode())->assertSee($ditolak->kode())
            ->assertSee('Nominal kurang')->assertSee('Ajukan ulang')->assertSee('Bayar sekarang')
            ->assertSee('Menunggu konfirmasi admin')
            ->assertSee('id="bayarModal"', false)
            ->assertSee(route('pesanan.bayar', $selesai), false)
            ->assertDontSee(route('pesanan.bayar', $menunggu), false) // sudah diajukan: tanpa tombol
            ->assertDontSee($milikLain->kode());
        $this->assertSame(3, $res->viewData('jumlahTagihan'));
        $this->assertFalse($res->viewData('tagihan')->contains('pelanggan_id', $lunas->pelanggan_id));
        $this->assertSame('bayar', $res->viewData('tab'));

        // tidak ada tagihan -> empty state
        $kosong = User::factory()->create(['role' => User::ROLE_PELANGGAN]);
        $this->actingAs($kosong);
        $this->get(route('portal.dashboard', ['tab' => 'bayar']))->assertOk()->assertSee('Semua pesananmu sudah lunas');
    }

    public function test_tombol_bayar_ada_di_kartu_aktif_riwayat_dan_sukses_kembali_ke_tab_bayar(): void
    {
        $u = User::factory()->create(['role' => User::ROLE_PELANGGAN]);
        $p = $this->pesananMilik($u, ['status_cucian' => Pelanggan::STATUS_DICUCI]); // aktif & belum bayar
        $this->actingAs($u);

        // potongan polling (_aktif) memuat tombol dengan data-bayar untuk event delegation
        $this->get(route('portal.status'))->assertOk()->assertSee('data-bayar', false)->assertSee('Bayar sekarang');
        // riwayat memuat kolom aksi
        $this->get(route('portal.dashboard', ['tab' => 'riwayat']))->assertOk()->assertSee('data-bayar', false);

        $this->post(route('pesanan.bayar', $p), ['metode_bayar' => 'Tunai di Outlet'])
            ->assertRedirect(route('portal.dashboard', ['tab' => 'bayar']))->assertSessionHas('success');
        $this->post(route('pesanan.bayar', $p), ['metode_bayar' => 'Tidak Ada'])->assertSessionHasErrors('metode_bayar');
    }

    public function test_admin_membalas_pertanyaan_di_website_dan_email_terkirim(): void
    {
        Mail::fake();
        $t = Pertanyaan::create(['nama' => 'Sinta', 'email' => 'sinta@x.test', 'pertanyaan' => 'Apakah buka hari Minggu?']);
        $this->actingAs(User::factory()->admin()->create());

        // tombol Balas mengarah ke halaman di website, bukan mailto
        $this->get(route('pertanyaan.index'))->assertOk()
            ->assertSee(route('pertanyaan.show', $t), false)->assertDontSee('mailto:', false);
        $this->get(route('pertanyaan.show', $t))->assertOk()->assertSee('Apakah buka hari Minggu?')->assertSee('Kirim balasan');

        $this->post(route('pertanyaan.balas', $t), ['balasan' => ''])->assertSessionHasErrors('balasan');
        Mail::assertNothingSent();

        $this->post(route('pertanyaan.balas', $t), ['balasan' => 'Kami buka setiap hari 08.00-20.00.'])
            ->assertRedirect(route('pertanyaan.index'))->assertSessionHas('success');

        Mail::assertSent(\App\Mail\BalasanPertanyaan::class, fn ($m) => $m->hasTo('sinta@x.test') && $m->isiBalasan === 'Kami buka setiap hari 08.00-20.00.');
        $t = $t->fresh();
        $this->assertSame(Pertanyaan::STATUS_DIBALAS, $t->status);
        $this->assertSame('Kami buka setiap hari 08.00-20.00.', $t->balasan);
        $this->assertNotNull($t->dibalas_at);
        $this->get(route('pertanyaan.show', $t))->assertSee('BALASAN TERAKHIR');
    }

    public function test_balas_pertanyaan_hanya_admin(): void
    {
        Mail::fake();
        $t = Pertanyaan::create(['nama' => 'Tamu', 'email' => 't@x.test', 'pertanyaan' => 'Ada layanan express?']);

        $this->post(route('pertanyaan.balas', $t), ['balasan' => 'Halo'])->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['role' => User::ROLE_PELANGGAN]));
        $this->get(route('pertanyaan.show', $t))->assertRedirect(route('portal.dashboard'));
        $this->post(route('pertanyaan.balas', $t), ['balasan' => 'Halo'])->assertRedirect(route('portal.dashboard'));
        Mail::assertNothingSent();
        $this->assertSame(Pertanyaan::STATUS_BARU, $t->fresh()->status);
    }

    public function test_dashboard_kosong_tidak_error_dan_sidebar_lengkap(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Data Pesanan')
            ->assertSee('Data Pelanggan')
            ->assertSee('Data User')
            ->assertSee('Antar/Jemput')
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
        $this->get(route('question.thanks'))->assertOk()->assertSee('Sinta')->assertSee('Terima kasih')->assertSee('Balasan dikirim ke email');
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
        $this->assertSame(35000, (int) $setia->total_belanja);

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
        $this->get(route('antar-jemput.index'))->assertOk();

        $this->actingAs($u);
        $this->get(route('portal.dashboard'))->assertOk();
        $this->get('/login')->assertRedirect(route('dashboard')); // user login -> pintu masuk /dashboard
    }
}
