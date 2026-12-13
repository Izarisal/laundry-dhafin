@php $brand = config('app.name') === 'Laravel' ? 'Laundry Dhafin' : config('app.name'); @endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Terima Kasih - {{ $brand }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @include('partials.landing-head', ['noMap' => true])
</head>

<body class="antialiased">

    <header class="border-b border-navy/10 bg-white/90">
        <div class="mx-auto flex max-w-3xl items-center justify-between gap-4 px-4 py-3">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5" aria-label="{{ $brand }} - beranda">
                <svg width="36" height="36" viewBox="0 0 40 40" aria-hidden="true"><rect width="40" height="40" rx="12" fill="#1E3A8A"/><path d="M20 8c5 6.5 8 10 8 14a8 8 0 0 1-16 0c0-4 3-7.5 8-14Z" fill="#fff"/><circle cx="26.5" cy="12" r="3.2" fill="#F59E0B"/><path d="M15.5 23a4.5 4.5 0 0 0 4 3.8" stroke="#2563EB" stroke-width="2" stroke-linecap="round" fill="none"/></svg>
                <span class="font-display text-lg font-bold text-navy">{{ $brand }}</span>
            </a>
            <a href="{{ route('home') }}" class="btn btn-line hidden sm:inline-flex">Beranda</a>
        </div>
    </header>

    <main class="mx-auto max-w-xl px-4 pb-16 pt-8 md:pt-12">
        <section class="overflow-hidden rounded-3xl bg-white shadow-lift">

            {{-- Kepala: sapaan terima kasih --}}
            <div class="relative overflow-hidden bg-navy px-6 pb-9 pt-9 text-center text-white md:px-9">
                <span class="absolute -right-14 -top-14 h-48 w-48 rounded-full bg-royal/40" aria-hidden="true"></span>
                <span class="absolute -bottom-20 -left-12 h-44 w-44 rounded-full bg-royal/25" aria-hidden="true"></span>
                <div class="relative">
                    <span class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-sun text-ink shadow-soft">
                        <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>
                    </span>
                    <h1 class="mt-5 font-display text-2xl font-extrabold md:text-3xl">Terima kasih, {{ $nama }}!</h1>
                    <p class="mx-auto mt-2 max-w-sm text-sm text-white/85 md:text-base">Pertanyaanmu sudah kami terima dan segera dibaca tim kami.</p>
                </div>
            </div>

            <div class="space-y-6 p-6 md:p-8">
                {{-- Pertanyaan yang dikirim --}}
                <blockquote class="rounded-2xl bg-ice p-4 text-left text-sm ring-1 ring-navy/10">
                    <strong class="block text-xs font-bold uppercase tracking-wider text-royal">Pertanyaan kamu</strong>
                    <span class="mt-1 block whitespace-pre-line break-words text-ink/90">{{ $pertanyaan }}</span>
                </blockquote>

                {{-- Langkah selanjutnya --}}
                <ol class="space-y-4" aria-label="Langkah selanjutnya">
                    <li class="flex items-start gap-3">
                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-royal text-white">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>
                        </span>
                        <span class="pt-0.5 text-sm"><strong class="text-navy">Pertanyaan diterima</strong><span class="block text-ink/65">Sudah masuk ke kotak masuk admin.</span></span>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-sun text-sm font-bold text-ink ring-4 ring-sun-soft">2</span>
                        <span class="pt-0.5 text-sm"><strong class="text-navy">Admin menyiapkan balasan</strong><span class="block text-ink/65">Biasanya kami membalas dalam waktu singkat.</span></span>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full border-2 border-navy/20 bg-white text-sm font-bold text-navy/40">3</span>
                        <span class="pt-0.5 text-sm"><strong class="text-navy/70">Balasan dikirim ke email</strong><span class="block text-ink/65 break-words"><strong class="text-ink/80">{{ $email }}</strong>. Cek juga folder spam ya.</span></span>
                    </li>
                </ol>

                <div class="flex flex-col gap-2 sm:flex-row sm:justify-center">
                    <a href="{{ route('home') }}" class="btn btn-sun">Kembali ke beranda</a>
                </div>
            </div>
        </section>
    </main>
</body>

</html>
