<?php

namespace Tests\Feature;

use App\Mail\BalasanPertanyaan;
use App\Models\Pelanggan;
use App\Models\Pertanyaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Pengujian revisi: tarif, biaya antar-jemput, estimasi Express, bukti antar/bayar, email balasan, landing. */
class RevisiLaundryTest extends TestCase
{
    use RefreshDatabase;

    private function data(array $o = []): array
    {
        return array_merge([
            'nama' => 'Budi', 'alamat' => 'Jl. Melati 1', 'nomor_hp' => '081234567890',
            'jenis_laundry' => 'laundry kiloan', 'jenis_pengerjaan' => 'cuci aja',
            'total_kilo' => 2, 'antar_jemput' => true,
        ], $o);
    }

    private function pesanan(array $o = [], ?User $u = null): Pelanggan
    {
        return Pelanggan::create($this->data($o) + ['user_id' => $u?->id]);
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function pelanggan(): User
    {
        return User::factory()->create(['role' => User::ROLE_PELANGGAN]);
    }

    // ---------------------------------------------------------------- Harga

    public function test_tarif_kiloan_baru_dan_biaya_antar_jemput_satu_kali(): void
    {
        $this->assertSame(4000, Pelanggan::TARIF['laundry kiloan']['cuci aja']);
        $this->assertSame(5000, Pelanggan::TARIF['laundry kiloan']['cuci gosok']);

        // Total = kilo x tarif + biaya antar-jemput (sekali per pesanan)
        $this->assertSame(3 * 4000 + 1000, Pelanggan::hitungTotalHarga('laundry kiloan', 'cuci aja', 3, true));
        $this->assertSame(3 * 4000, Pelanggan::hitungTotalHarga('laundry kiloan', 'cuci aja', 3, false));
        $this->assertSame(13500, Pelanggan::hitungTotalHarga('laundry kiloan', 'cuci gosok', 2.5, true));
        $this->assertSame(12500, Pelanggan::hitungTotalHarga('laundry kiloan', 'cuci gosok', 2.5, false));

        // Tarif layanan lain tidak berubah
        $this->assertSame(10000, Pelanggan::TARIF['laundry satuan']['cuci aja']);
        $this->assertSame(17000, Pelanggan::TARIF['laundry express']['cuci gosok']);
    }

    public function test_pesanan_pelanggan_menyimpan_total_dengan_dan_tanpa_antar_jemput(): void
    {
        $u = $this->pelanggan();
        $this->actingAs($u);

        $this->post(route('pesanan.store'), $this->data(['antar_jemput' => 1, 'jenis_pengerjaan' => 'cuci gosok', 'total_kilo' => 3]))
            ->assertSessionHasNoErrors();
        $this->post(route('pesanan.store'), $this->data(['antar_jemput' => 0, 'jenis_pengerjaan' => 'cuci gosok', 'total_kilo' => 3, 'alamat' => null]))
            ->assertSessionHasNoErrors();
        // form landing tanpa field antar_jemput = antar-jemput (perilaku lama)
        $landing = $this->data(['total_kilo' => 3]);
        unset($landing['antar_jemput']);
        $this->post(route('pesanan.store'), $landing)->assertSessionHasNoErrors();

        $semua = Pelanggan::orderBy('pelanggan_id')->get();
        $this->assertSame(3 * 5000 + 1000, $semua[0]->total_harga);
        $this->assertSame(3 * 5000, $semua[1]->total_harga);
        $this->assertSame(3 * 4000 + 1000, $semua[2]->total_harga);
    }

    public function test_harga_dihitung_ulang_hanya_saat_komponen_harga_berubah(): void
    {
        $p = $this->pesanan(['total_kilo' => 2, 'jenis_pengerjaan' => 'cuci aja', 'antar_jemput' => true]);
        $this->assertSame(9000, $p->total_harga);

        // Simulasi pesanan lama yang dihitung dengan tarif sebelumnya
        Pelanggan::whereKey($p->getKey())->update(['total_harga' => 12000]);
        $p = $p->fresh();

        $p->update(['status_cucian' => Pelanggan::STATUS_DICUCI]); // ganti status tidak mengubah total historis
        $this->assertSame(12000, $p->fresh()->total_harga);
        $this->assertNull($p->fresh()->rincianBiaya(), 'rincian disembunyikan bila tidak cocok dengan total tersimpan');

        $p->update(['jenis_pengerjaan' => 'cuci gosok']); // komponen harga berubah -> dihitung ulang
        $this->assertSame(2 * 5000 + 1000, $p->fresh()->total_harga);
        $p->update(['antar_jemput' => false]);
        $this->assertSame(2 * 5000, $p->fresh()->total_harga);
        $this->assertSame(['cucian' => 10000, 'antar_jemput' => 0, 'total' => 10000], $p->fresh()->rincianBiaya());
    }

    public function test_admin_form_antar_sendiri_tanpa_biaya_dan_antar_jemput_dengan_biaya(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('pelanggan.store'), $this->data(['status_cucian' => 'Diterima', 'status_bayar' => 'Belum Dibayar', 'antar_jemput' => 1, 'total_kilo' => 5]))
            ->assertSessionHasNoErrors();
        $this->post(route('pelanggan.store'), $this->data(['status_cucian' => 'Diterima', 'status_bayar' => 'Belum Dibayar', 'antar_jemput' => 0, 'total_kilo' => 5]))
            ->assertSessionHasNoErrors();

        $semua = Pelanggan::orderBy('pelanggan_id')->get();
        $this->assertSame(5 * 4000 + 1000, $semua[0]->total_harga);
        $this->assertSame(5 * 4000, $semua[1]->total_harga);
    }

    public function test_rincian_biaya_tampil_di_portal_pelanggan_dan_admin(): void
    {
        $u = $this->pelanggan();
        $p = $this->pesanan(['total_kilo' => 3, 'jenis_pengerjaan' => 'cuci gosok'], $u);

        $this->actingAs($u)->get(route('portal.dashboard', ['tab' => 'status']))->assertOk()
            ->assertSee('Rp 16.000')->assertSee('antar-jemput Rp 1.000', false)->assertSee('Estimasi selesai');
        $this->actingAs($this->admin())->get(route('pelanggan.index', ['tab' => 'semua']))->assertOk()
            ->assertSee('Rp 16.000')->assertSee('antar-jemput Rp 1.000', false);
    }

    // ------------------------------------------------------------- Estimasi

    public function test_estimasi_express_mengikuti_jenis_pengerjaan(): void
    {
        $masuk = Carbon::parse('2026-12-01 08:00:00');
        $buat = function (array $o) use ($masuk) {
            $p = new Pelanggan($this->data($o));
            $p->created_at = $masuk;
            $p->save();

            return $p->fresh();
        };

        $aja   = $buat(['jenis_laundry' => 'laundry express', 'jenis_pengerjaan' => 'cuci aja']);
        $gosok = $buat(['jenis_laundry' => 'laundry express', 'jenis_pengerjaan' => 'cuci gosok']);
        $this->assertTrue($aja->estimasi_selesai->equalTo($masuk->copy()->addHours(6)));
        $this->assertTrue($gosok->estimasi_selesai->equalTo($masuk->copy()->addHours(24)));
        $this->assertSame('6 jam', Pelanggan::labelDurasi(Pelanggan::durasiJam('laundry express', 'cuci aja')));
        $this->assertSame('24 jam (1 hari)', Pelanggan::labelDurasi(Pelanggan::durasiJam('laundry express', 'cuci gosok')));

        // Mengubah jenis pengerjaan memperbarui estimasi; tidak tertukar dengan layanan reguler
        $aja->update(['jenis_pengerjaan' => 'cuci gosok']);
        $this->assertTrue($aja->fresh()->estimasi_selesai->equalTo($masuk->copy()->addHours(24)));
        $gosok->update(['jenis_pengerjaan' => 'cuci aja']);
        $this->assertTrue($gosok->fresh()->estimasi_selesai->equalTo($masuk->copy()->addHours(6)));

        // Layanan reguler tetap 48 jam (kiloan) dan 72 jam (satuan), apa pun jenis pengerjaannya
        foreach (['cuci aja', 'cuci gosok'] as $kerja) {
            $this->assertTrue($buat(['jenis_laundry' => 'laundry kiloan', 'jenis_pengerjaan' => $kerja])->estimasi_selesai->equalTo($masuk->copy()->addHours(48)));
            $this->assertTrue($buat(['jenis_laundry' => 'laundry satuan', 'jenis_pengerjaan' => $kerja])->estimasi_selesai->equalTo($masuk->copy()->addHours(72)));
        }

        // Ganti layanan dari express ke kiloan menghitung ulang ke 48 jam
        $aja->update(['jenis_laundry' => 'laundry kiloan']);
        $this->assertTrue($aja->fresh()->estimasi_selesai->equalTo($masuk->copy()->addHours(48)));
    }

    public function test_deadline_sql_untuk_data_lama_tanpa_estimasi_mengikuti_pengerjaan_express(): void
    {
        $p = $this->pesanan(['jenis_laundry' => 'laundry express', 'jenis_pengerjaan' => 'cuci gosok']);
        Pelanggan::whereKey($p->getKey())->update(['estimasi_selesai' => null, 'created_at' => '2026-12-01 08:00:00']);

        $this->assertSame('2026-12-02 08:00:00', $p->fresh()->batasWaktu()->format('Y-m-d H:i:s'));
        $deadline = Pelanggan::query()->selectRaw(Pelanggan::ekspresiDeadline() . ' as d')->value('d');
        $this->assertSame('2026-12-02 08:00:00', Carbon::parse($deadline)->format('Y-m-d H:i:s'));
    }

    public function test_estimasi_tampil_di_dashboard_admin(): void
    {
        $this->pesanan(['jenis_laundry' => 'laundry express', 'jenis_pengerjaan' => 'cuci aja', 'nama' => 'Cepat Aja']);
        $this->actingAs($this->admin())->get(route('pelanggan.index'))->assertOk()->assertSee('Cepat Aja')->assertSee('Target');
    }

    // --------------------------------------------------------------- Landing

    public function test_landing_tanpa_card_sepatu_tas_karpet_dan_radius_1_5_km(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();

        $layanan = explode('id="harga"', explode('id="layanan"', $html)[1])[0];
        $this->assertStringNotContainsString('Sepatu', $layanan);
        $this->assertStringNotContainsString('>Tas<', $layanan);
        $this->assertStringNotContainsString('Karpet', $layanan);
        foreach (['Kiloan', 'Satuan', 'Express', 'Bed Cover', 'Gorden'] as $nama) {
            $this->assertStringContainsString($nama, $layanan);
        }
        $this->assertSame(5, substr_count($layanan, 'class="svc '));

        // Radius peta 1,5 km; koordinat utama tidak berubah
        $this->assertStringContainsString('"km":1.5', $html);
        $this->assertStringContainsString('"lat":0.5354278', $html);
        $this->assertStringContainsString('"lng":101.4744856', $html);
        $this->assertStringNotContainsString('radius 3 km', $html);
        $this->assertStringContainsString('1,5 km', $html);

        // Harga baru tampil di daftar harga
        $this->assertStringContainsString('Rp 4.000', $html);
        $this->assertStringContainsString('Rp 5.000', $html);
    }

    // --------------------------------------------------------- Bukti antar

    private function siapAntar(?User $u = null, array $o = []): Pelanggan
    {
        return $this->pesanan($o + ['status_cucian' => Pelanggan::STATUS_SIAP], $u);
    }

    public function test_admin_mengunggah_dan_melihat_bukti_pengantaran(): void
    {
        Storage::fake('local');
        $p = $this->siapAntar();
        $this->actingAs($this->admin());

        $this->get(route('antar-jemput.index'))->assertOk()->assertSee('Bukti pengantaran belum tersedia');

        $this->post(route('antar-jemput.bukti', $p), ['bukti_antar' => UploadedFile::fake()->image('antar.jpg', 400, 300)])
            ->assertSessionHas('success')->assertSessionHasNoErrors();

        $p = $p->fresh();
        $this->assertTrue($p->punyaBuktiAntar());
        $this->assertStringStartsWith('bukti-antar/', $p->bukti_antar);
        $this->assertNotNull($p->bukti_antar_at);
        $this->assertNotNull($p->bukti_antar_oleh);
        Storage::disk('local')->assertExists($p->bukti_antar);

        // dapat dibuka lagi setelah dimuat ulang (disajikan lewat route admin)
        $res = $this->get(route('bukti.antar', $p))->assertOk();
        $this->assertStringStartsWith('image/', (string) $res->headers->get('Content-Type'));
        $this->get(route('antar-jemput.index'))->assertOk()->assertSee(route('bukti.antar', $p), false)->assertDontSee('Bukti pengantaran belum tersedia');
        $this->get(route('pelanggan.index', ['tab' => 'semua']))->assertOk()->assertSee(route('bukti.antar', $p), false);

        // upload ulang menggantikan dan menghapus berkas lama
        $lama = $p->bukti_antar;
        $this->post(route('antar-jemput.bukti', $p), ['bukti_antar' => UploadedFile::fake()->image('baru.png')])->assertSessionHas('success');
        Storage::disk('local')->assertMissing($lama);
        Storage::disk('local')->assertExists($p->fresh()->bukti_antar);
    }

    public function test_bukti_pengantaran_validasi_format_ukuran_dan_status(): void
    {
        Storage::fake('local');
        $p = $this->siapAntar();
        $this->actingAs($this->admin());

        $this->post(route('antar-jemput.bukti', $p), [])->assertSessionHasErrors('bukti_antar');
        $this->post(route('antar-jemput.bukti', $p), ['bukti_antar' => UploadedFile::fake()->create('x.pdf', 50, 'application/pdf')])->assertSessionHasErrors('bukti_antar');
        $this->post(route('antar-jemput.bukti', $p), ['bukti_antar' => UploadedFile::fake()->create('x.jpg', 50, 'text/plain')])->assertSessionHasErrors('bukti_antar');
        $this->post(route('antar-jemput.bukti', $p), ['bukti_antar' => UploadedFile::fake()->image('besar.jpg')->size(4000)])->assertSessionHasErrors('bukti_antar');
        $this->assertFalse($p->fresh()->punyaBuktiAntar());

        // pesanan belum siap, atau antar sendiri: ditolak dengan pesan
        $belum = $this->pesanan(['status_cucian' => Pelanggan::STATUS_DICUCI]);
        $sendiri = $this->pesanan(['status_cucian' => Pelanggan::STATUS_SIAP, 'antar_jemput' => false]);
        foreach ([$belum, $sendiri] as $x) {
            $this->post(route('antar-jemput.bukti', $x), ['bukti_antar' => UploadedFile::fake()->image('a.jpg')])->assertSessionHas('error');
            $this->assertFalse($x->fresh()->punyaBuktiAntar());
        }
    }

    public function test_pelanggan_tidak_bisa_mengunggah_atau_melihat_bukti_antar(): void
    {
        Storage::fake('local');
        $pemilik = $this->pelanggan();
        $p = $this->siapAntar($pemilik);

        // tamu
        $this->post(route('antar-jemput.bukti', $p), ['bukti_antar' => UploadedFile::fake()->image('a.jpg')])->assertRedirect(route('login'));
        // pelanggan (termasuk pemilik pesanan dan pelanggan lain)
        foreach ([$pemilik, $this->pelanggan()] as $user) {
            $this->actingAs($user)->post(route('antar-jemput.bukti', $p), ['bukti_antar' => UploadedFile::fake()->image('a.jpg')])
                ->assertRedirect(route('portal.dashboard'));
        }
        $this->assertFalse($p->fresh()->punyaBuktiAntar());

        // berkas juga tidak bisa dibuka non-admin
        $path = UploadedFile::fake()->image('a.jpg')->store('bukti-antar', 'local');
        Pelanggan::whereKey($p->getKey())->update(['bukti_antar' => $path]);
        $this->get(route('bukti.antar', $p))->assertRedirect(route('portal.dashboard'));
        auth()->logout();
        $this->get(route('bukti.antar', $p))->assertRedirect(route('login'));
    }

    public function test_bukti_antar_dengan_path_tidak_valid_atau_hilang_menghasilkan_404(): void
    {
        Storage::fake('local');
        $p = $this->siapAntar();
        $this->actingAs($this->admin());

        $this->get(route('bukti.antar', $p))->assertNotFound(); // belum ada bukti
        Pelanggan::whereKey($p->getKey())->update(['bukti_antar' => 'bukti-antar/tidak-ada.jpg']);
        $this->get(route('bukti.antar', $p))->assertNotFound(); // berkas hilang
        Pelanggan::whereKey($p->getKey())->update(['bukti_antar' => '../.env']);
        $this->get(route('bukti.antar', $p))->assertNotFound(); // di luar folder bukti
    }

    // -------------------------------------------------------- Bukti bayar

    public function test_admin_dapat_melihat_bukti_pembayaran_tanpa_symlink_storage(): void
    {
        Storage::fake('public');
        $u = $this->pelanggan();
        $p = $this->pesanan(['status_cucian' => Pelanggan::STATUS_SELESAI], $u);

        // alur upload pelanggan yang sudah berjalan tetap bekerja
        $this->actingAs($u)->post(route('pesanan.bayar', $p), [
            'metode_bayar' => 'Transfer Bank', 'bukti_bayar' => UploadedFile::fake()->image('bayar.png'),
        ])->assertSessionHas('success');
        $p = $p->fresh();
        $this->assertStringStartsWith('bukti-bayar/', $p->bukti_bayar);
        Storage::disk('public')->assertExists($p->bukti_bayar);

        auth()->logout();
        $this->actingAs($this->admin());
        $tab = $this->get(route('pelanggan.index', ['tab' => 'semua']))->assertOk();
        $tab->assertSee(route('bukti.bayar', $p), false)->assertDontSee('/storage/' . $p->bukti_bayar, false);

        $res = $this->get(route('bukti.bayar', $p))->assertOk();
        $this->assertSame('image/png', $res->headers->get('Content-Type'));

        // PDF juga bisa dibuka
        $pdf = UploadedFile::fake()->create('bukti.pdf', 20, 'application/pdf')->store('bukti-bayar', 'public');
        Pelanggan::whereKey($p->getKey())->update(['bukti_bayar' => $pdf]);
        $this->get(route('bukti.bayar', $p))->assertOk();
        $this->get(route('pelanggan.index', ['tab' => 'semua']))->assertSee('(PDF)');

        // pelanggan tidak dapat membuka bukti lewat route admin
        auth()->logout();
        $this->actingAs($u)->get(route('bukti.bayar', $p))->assertRedirect(route('portal.dashboard'));
    }

    // ---------------------------------------------------------------- Email

    public function test_balasan_dikirim_ke_email_pelanggan_di_database_dengan_konteks_pertanyaan(): void
    {
        Mail::fake();
        $t = Pertanyaan::create(['nama' => 'Sinta', 'email' => 'sinta@gmail.test', 'pertanyaan' => 'Apakah buka hari Minggu?']);
        $this->actingAs($this->admin());

        $this->post(route('pertanyaan.balas', $t), ['balasan' => 'Kami buka setiap hari.'])->assertSessionHas('success');

        Mail::assertSent(BalasanPertanyaan::class, function (BalasanPertanyaan $m) {
            return $m->hasTo('sinta@gmail.test') && ! $m->hasTo(User::query()->value('email') ?? 'x@x')
                && $m->assertSeeInHtml('Kami buka setiap hari.') && $m->assertSeeInHtml('Apakah buka hari Minggu?');
        });
        $this->assertSame(Pertanyaan::STATUS_DIBALAS, $t->fresh()->status);
    }

    public function test_mailer_log_tidak_diklaim_terkirim(): void
    {
        config(['mail.default' => 'log']);
        Mail::fake();
        $t = Pertanyaan::create(['nama' => 'Sinta', 'email' => 'sinta@gmail.test', 'pertanyaan' => 'Apakah buka hari Minggu?']);
        $this->actingAs($this->admin());

        $this->post(route('pertanyaan.balas', $t), ['balasan' => 'Kami buka setiap hari.'])
            ->assertSessionHas('error')->assertSessionMissing('success');

        Mail::assertNothingSent();
        $t = $t->fresh();
        $this->assertSame(Pertanyaan::STATUS_BARU, $t->status);
        $this->assertNull($t->balasan);
    }

    public function test_kegagalan_smtp_ditangani_tanpa_error_dan_tidak_menandai_dibalas(): void
    {
        $t = Pertanyaan::create(['nama' => 'Sinta', 'email' => 'sinta@gmail.test', 'pertanyaan' => 'Apakah buka hari Minggu?']);
        $this->actingAs($this->admin());
        Mail::shouldReceive('to')->once()->andThrow(new \RuntimeException('Connection could not be established'));

        $this->post(route('pertanyaan.balas', $t), ['balasan' => 'Kami buka setiap hari.'])
            ->assertRedirect()->assertSessionHas('error')->assertSessionMissing('success');

        $this->assertSame(Pertanyaan::STATUS_BARU, $t->fresh()->status);
        $this->assertNull($t->fresh()->balasan);
    }

    public function test_email_tujuan_tidak_valid_ditolak(): void
    {
        Mail::fake();
        $t = Pertanyaan::create(['nama' => 'Sinta', 'email' => 'bukan-email', 'pertanyaan' => 'Apakah buka hari Minggu?']);
        $this->actingAs($this->admin());

        $this->post(route('pertanyaan.balas', $t), ['balasan' => 'Halo ya'])->assertSessionHas('error');
        Mail::assertNothingSent();
    }
}
