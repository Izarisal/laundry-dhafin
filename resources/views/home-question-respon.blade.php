@php $brand = config('app.name') === 'Laravel' ? 'Laundry Dhafin' : config('app.name'); @endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Terima Kasih - {{ $brand }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @include('partials.brand-head')
</head>
<body class="dot-pattern grid min-h-screen place-items-center bg-mint px-4 py-10 text-ink antialiased">
    <div class="w-full max-w-xl rounded-2xl border-2 border-ink bg-white p-8 text-center shadow-hard-lg">
        <div class="mx-auto grid h-16 w-16 place-items-center rounded-full border-2 border-ink bg-lemon text-3xl">🎉</div>
        <h1 class="mt-4 font-display text-3xl font-extrabold">Terima kasih, {{ $nama }}!</h1>
        <p class="mt-1 text-ink/70">Pertanyaanmu sudah kami terima.</p>

        <blockquote class="mt-6 rounded-xl border-2 border-ink bg-mint p-4 text-left text-sm">
            <strong class="block text-xs uppercase tracking-wider text-brand-dark">Pertanyaan kamu</strong>
            <span class="mt-1 block">{{ $pertanyaan }}</span>
        </blockquote>

        <p class="mt-5 text-sm text-ink/70">Kami akan membalas lewat email <strong>{{ $email }}</strong>. Cek juga folder spam ya.</p>
        <a href="{{ url('/home') }}" class="btn-hard mt-6 inline-block rounded-full border-2 border-ink bg-lemon px-6 py-2.5 font-bold shadow-hard">Kembali ke beranda</a>
    </div>
</body>
</html>
