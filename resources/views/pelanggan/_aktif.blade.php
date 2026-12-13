{{--
  Kartu pelacakan pesanan aktif + progress stepper 5 tahap.
  Dipakai oleh pelanggan/dashboard.blade.php (render awal) dan PesananController@aktif (polling).
  Variabel: $aktif (Collection<Pelanggan>)
--}}
@php
    $pesan = fn ($p) => match ($p->status_cucian) {
        'Diterima'  => 'Pesananmu sudah kami terima dan segera diproses.',
        'Dicuci'    => 'Cucianmu sedang dicuci.',
        'Disetrika' => 'Cucianmu sedang disetrika dan dirapikan.',
        'Siap Diantar/Diambil' => $p->antar_jemput ? 'Cucian sudah bersih dan siap diantar kurir ke alamatmu.' : 'Cucian sudah bersih dan siap diambil di outlet.',
        default     => 'Pesanan selesai. Terima kasih!',
    };
    $bayar = fn ($s) => match ($s) {
        'Lunas'               => 'bg-emerald-50 text-emerald-700',
        'Menunggu Konfirmasi' => 'bg-mist text-royal',
        default               => 'bg-sun-soft text-amber-800',
    };
@endphp

@forelse ($aktif as $p)
    @php
        $cur   = $p->tahapKe();
        $steps = ['Diterima', 'Dicuci', 'Disetrika', $p->labelSiap(), 'Selesai'];
    @endphp
    <article data-pesanan class="rounded-3xl bg-white p-5 shadow-soft md:p-7">
        <header class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold text-ink/55">{{ $p->kode() }} &middot; dipesan {{ $p->created_at->format('d/m/Y H:i') }}</p>
                <h3 class="mt-1 font-display text-xl font-bold text-navy">{{ ucwords($p->jenis_laundry) }} &middot; {{ ucfirst($p->jenis_pengerjaan) }}</h3>
                <p class="mt-1 text-sm text-ink/70">{{ rtrim(rtrim(number_format((float) $p->total_kilo, 2, ',', '.'), '0'), ',') }} kg &middot; {{ $p->antar_jemput ? 'Antar-jemput: ' . $p->alamat : 'Antar & ambil sendiri di outlet' }}</p>
            </div>
            <div class="text-right">
                <p class="font-display text-xl font-bold text-navy">Rp {{ number_format($p->total_harga, 0, ',', '.') }}</p>
                @php $rincian = $p->rincianBiaya(); @endphp
                @if ($rincian && $rincian['antar_jemput'] > 0)
                    <p class="text-xs text-ink/60">Cucian Rp {{ number_format($rincian['cucian'], 0, ',', '.') }} + antar-jemput Rp {{ number_format($rincian['antar_jemput'], 0, ',', '.') }}</p>
                @endif
                <p class="text-xs text-ink/60">Estimasi selesai {{ $p->batasWaktu()->format('d/m/Y H:i') }}</p>
                <span class="mt-1 inline-block rounded-full px-3 py-1 text-xs font-bold {{ $bayar($p->status_bayar) }}">{{ $p->status_bayar }}</span>
                <div class="mt-2">@include('pelanggan._bayar-aksi', ['p' => $p])</div>
            </div>
        </header>

        <ol class="mt-8 grid gap-6 md:grid-cols-5 md:gap-0" aria-label="Progres cucian">
            @foreach ($steps as $i => $label)
                @php
                    $n    = $i + 1;
                    $done = $n < $cur;
                    $now  = $n === $cur;
                    $skip = $n === 3 && ! $p->perluSetrika();
                @endphp
                <li @if ($now) aria-current="step" @endif
                    @class([
                        'relative flex items-start gap-4 md:flex-col md:items-center md:gap-3 md:text-center',
                        $n < 5 ? 'after:absolute after:left-[17px] after:top-9 after:-bottom-6 after:w-0.5 md:after:left-1/2 md:after:right-[-50%] md:after:bottom-auto md:after:top-[17px] md:after:h-0.5 md:after:w-auto' : '',
                        $n < 5 && $n < $cur ? 'after:bg-royal' : ($n < 5 ? 'after:bg-navy/15' : ''),
                    ])>
                    <span @class([
                        'relative z-10 grid h-9 w-9 shrink-0 place-items-center rounded-full text-sm font-bold ring-4',
                        'bg-royal text-white ring-white' => $done,
                        'bg-sun text-ink ring-sun-soft'  => $now,
                        'border-2 border-navy/20 bg-white text-navy/40 ring-white' => ! $done && ! $now,
                    ])>
                        @if ($done)
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>
                        @else
                            {{ $n }}
                        @endif
                    </span>
                    <span class="pt-1 md:pt-0">
                        <span @class(['block text-sm', 'font-bold text-navy' => $now, 'font-semibold text-ink' => $done, 'text-ink/50' => ! $done && ! $now])>{{ $label }}</span>
                        @if ($skip)<span class="block text-xs text-ink/50">Tidak diperlukan</span>@endif
                        @if ($now)<span class="block text-xs font-semibold text-amber-700">Tahap sekarang</span>@endif
                    </span>
                </li>
            @endforeach
        </ol>

        <p class="mt-7 rounded-2xl bg-ice px-4 py-3 text-sm"><strong class="text-navy">{{ $p->status_cucian }}.</strong> {{ $pesan($p) }}</p>
    </article>
@empty
    <div class="rounded-3xl bg-white p-10 text-center shadow-soft">
        <h3 class="font-display text-xl font-bold text-navy">Belum ada cucian yang sedang diproses</h3>
        <p class="mx-auto mt-2 max-w-sm text-sm text-ink/70">Pesanan baru akan muncul di sini lengkap dengan progresnya.</p>
        <button type="button" data-open-tab="baru" class="btn btn-sun mt-5">Buat pesanan baru</button>
    </div>
@endforelse
