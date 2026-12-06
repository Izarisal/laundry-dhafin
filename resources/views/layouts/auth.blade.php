@php $brand = config('app.name') === 'Laravel' ? 'Laundry Dhafin' : config('app.name'); @endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') - {{ $brand }}</title>
    @include('partials.brand-head')
</head>

<body class="min-h-screen bg-mint text-ink antialiased">
    <div class="grid min-h-screen lg:grid-cols-[1fr_1.1fr]">

        {{-- Panel kiri: ilustrasi (disembunyikan di mobile) --}}
        <aside class="relative hidden overflow-hidden border-r-2 border-ink bg-brand text-white lg:block">
            <div class="dot-pattern-light absolute inset-0" aria-hidden="true"></div>
            <div class="relative flex h-full flex-col justify-between p-10">
                <a href="{{ url('/home') }}" class="flex items-center gap-2">
                    <span class="grid h-10 w-10 place-items-center rounded-xl border-2 border-ink bg-white text-xl shadow-hard-sm">🫧</span>
                    <span class="font-display text-xl font-extrabold">{{ $brand }}</span>
                </a>

                <div>
                    <div class="lw-float mb-8 grid h-56 w-56 place-items-center rounded-full border-2 border-ink bg-lilac text-8xl shadow-hard-lg" aria-hidden="true">🧺</div>
                    <h2 class="font-display text-4xl font-extrabold leading-tight">Cucian beres,<br>hidup lebih lega.</h2>
                    <p class="mt-3 max-w-sm text-white/85">Reservasi online, pantau status cucian, dan terima pakaian bersih langsung di depan pintu.</p>
                    <ul class="mt-6 flex flex-wrap gap-2 text-xs font-bold text-ink">
                        <li class="rounded-full border-2 border-ink bg-lemon px-3 py-1">Antar jemput</li>
                        <li class="rounded-full border-2 border-ink bg-white px-3 py-1">Express 3 jam</li>
                        <li class="rounded-full border-2 border-ink bg-sky px-3 py-1">Status real-time</li>
                    </ul>
                </div>
                <p class="text-xs text-white/60">&copy; {{ date('Y') }} {{ $brand }}</p>
            </div>
        </aside>

        {{-- Panel kanan: form --}}
        <main class="dot-pattern flex items-center justify-center px-4 py-10">
            <div class="w-full max-w-md">
                <a href="{{ url('/home') }}" class="mb-6 flex items-center gap-2 lg:hidden">
                    <span class="grid h-9 w-9 place-items-center rounded-xl border-2 border-ink bg-brand text-lg shadow-hard-sm">🫧</span>
                    <span class="font-display text-lg font-extrabold">{{ $brand }}</span>
                </a>

                <div class="rounded-2xl border-2 border-ink bg-white p-6 shadow-hard-lg sm:p-8">
                    <h1 class="font-display text-3xl font-extrabold">@yield('heading')</h1>
                    <p class="mt-1 text-sm text-ink/65">@yield('subheading', 'Sistem Informasi Manajemen Laundry')</p>

                    @if (session('success'))
                        <div class="mt-5 rounded-xl border-2 border-ink bg-lemon px-4 py-3 text-sm font-semibold" role="status">{{ session('success') }}</div>
                    @endif
                    @if (session('error'))
                        <div class="mt-5 rounded-xl border-2 border-ink bg-blush px-4 py-3 text-sm font-semibold" role="alert">{{ session('error') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="mt-5 rounded-xl border-2 border-ink bg-blush px-4 py-3 text-sm" role="alert">
                            <strong>Periksa kembali isian kamu:</strong>
                            <ul class="mt-1 list-disc pl-5">
                                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="mt-6">@yield('content')</div>
                </div>

                <p class="mt-5 text-center text-sm"><a href="{{ url('/home') }}" class="font-semibold underline">&larr; Kembali ke beranda</a></p>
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
            });
        });
    </script>
</body>

</html>
