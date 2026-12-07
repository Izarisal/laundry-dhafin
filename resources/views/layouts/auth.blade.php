@php $brand = 'Dhafin Laundry'; @endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') - {{ $brand }}</title>
    {{-- Identitas visual yang sama dengan landing page & portal: Royal Blue + Amber --}}
    @include('partials.landing-head', ['noMap' => true])
    <style>
        /* Kelas .field berada di luar layer Tailwind, jadi varian error ditulis di sini. */
        .field.is-invalid { border-color: #DC2626; background: #FEF2F2; }
        .field.is-invalid:focus { box-shadow: 0 0 0 4px rgb(220 38 38 / .15); }
        .field.has-toggle { padding-right: 4.75rem; }
        .auth-bubbles span { position: absolute; border-radius: 9999px; }
    </style>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
</head>

<body class="antialiased">
    <div class="grid min-h-screen lg:grid-cols-[1fr_1.05fr]">

        {{-- Panel kiri: identitas brand (disembunyikan di mobile) --}}
        <aside class="relative hidden overflow-hidden bg-navy text-white lg:block">
            <div class="auth-bubbles" aria-hidden="true">
                <span class="-right-24 -top-24 h-80 w-80 bg-royal/40"></span>
                <span class="-bottom-28 -left-20 h-96 w-96 bg-royal/25"></span>
                <span class="right-16 top-1/2 h-24 w-24 bg-sun/90"></span>
                <span class="bottom-24 right-40 h-6 w-6 bg-sun-soft/80"></span>
            </div>

            <div class="relative flex h-full flex-col justify-between p-12">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5" aria-label="{{ $brand }} - beranda">
                    <svg width="42" height="42" viewBox="0 0 40 40" aria-hidden="true"><rect width="40" height="40" rx="12" fill="#fff"/><path d="M20 8c5 6.5 8 10 8 14a8 8 0 0 1-16 0c0-4 3-7.5 8-14Z" fill="#1E3A8A"/><circle cx="26.5" cy="12" r="3.2" fill="#F59E0B"/><path d="M15.5 23a4.5 4.5 0 0 0 4 3.8" stroke="#fff" stroke-width="2" stroke-linecap="round" fill="none"/></svg>
                    <span class="font-display text-xl font-bold">{{ $brand }}</span>
                </a>

                <div>
                    <p class="inline-block rounded-full bg-white/10 px-3 py-1 text-xs font-bold text-sun-soft">Laundry antar-jemput &middot; Tenayan Raya</p>
                    <h2 class="mt-5 font-display text-4xl font-extrabold leading-tight">Cucian beres,<br>hidup lebih lega.</h2>
                    <p class="mt-4 max-w-sm text-white/80">Pesan online, pantau progres cucian, dan terima notifikasi saat pakaianmu siap diantar.</p>

                    <ul class="mt-8 space-y-3 text-sm font-semibold">
                        @foreach (['Antar-jemput gratis radius 3 km', 'Status cucian real-time, 5 tahap', 'Notifikasi saat cucian selesai'] as $poin)
                            <li class="flex items-center gap-3">
                                <span class="grid h-6 w-6 place-items-center rounded-full bg-sun text-ink">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>
                                </span>
                                {{ $poin }}
                            </li>
                        @endforeach
                    </ul>
                </div>

                <p class="text-xs text-white/55">&copy; {{ date('Y') }} {{ $brand }}</p>
            </div>
        </aside>

        {{-- Panel kanan: form --}}
        <main class="flex items-center justify-center px-4 py-10">
            <div class="w-full max-w-md">
                <a href="{{ route('home') }}" class="mb-6 flex items-center gap-2.5 lg:hidden" aria-label="{{ $brand }} - beranda">
                    <svg width="36" height="36" viewBox="0 0 40 40" aria-hidden="true"><rect width="40" height="40" rx="12" fill="#1E3A8A"/><path d="M20 8c5 6.5 8 10 8 14a8 8 0 0 1-16 0c0-4 3-7.5 8-14Z" fill="#fff"/><circle cx="26.5" cy="12" r="3.2" fill="#F59E0B"/><path d="M15.5 23a4.5 4.5 0 0 0 4 3.8" stroke="#2563EB" stroke-width="2" stroke-linecap="round" fill="none"/></svg>
                    <span class="font-display text-lg font-bold text-navy">{{ $brand }}</span>
                </a>

                <div class="rounded-3xl bg-white p-6 shadow-lift sm:p-8">
                    <h1 class="font-display text-3xl font-extrabold text-navy">@yield('heading')</h1>
                    <p class="mt-1 text-sm text-ink/65">@yield('subheading')</p>

                    @if (session('success'))
                        <div class="mt-5 rounded-2xl bg-sun-soft px-4 py-3 text-sm font-semibold text-ink" role="status">{{ session('success') }}</div>
                    @endif
                    @if (session('error'))
                        <div class="mt-5 rounded-2xl bg-red-50 px-4 py-3 text-sm font-semibold text-red-800" role="alert">{{ session('error') }}</div>
                    @endif

                    <div class="mt-6">@yield('content')</div>
                </div>

                <p class="mt-5 text-center text-sm"><a href="{{ route('home') }}" class="font-semibold text-navy hover:text-royal">&larr; Kembali ke beranda</a></p>
            </div>
        </main>
    </div>

    <script>
        // Tombol tampil/sembunyi password
        document.querySelectorAll('[data-toggle-pw]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var input = document.getElementById(btn.dataset.togglePw);
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.textContent = show ? 'Sembunyi' : 'Lihat';
                btn.setAttribute('aria-pressed', show);
            });
        });
    </script>
</body>

</html>
