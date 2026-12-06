@extends('layouts.auth')

@section('title', 'Registrasi')
@section('heading', 'Buat akun pelanggan')
@section('subheading', 'Gratis, dan cuma butuh satu menit.')

@section('content')
    <form action="{{ route('register') }}" method="POST" novalidate class="space-y-4">
        @csrf
        <div>
            <label for="name" class="text-sm font-bold">Nama lengkap</label>
            <input type="text" id="name" name="name" value="{{ old('name') }}" required autofocus autocomplete="name" maxlength="100"
                class="mt-1 w-full rounded-xl border-2 px-3 py-2.5 text-sm focus:outline-none focus:ring-4 focus:ring-brand-light @error('name') border-red-600 bg-blush/40 @else border-ink @enderror">
            @error('name')<p class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="email" class="text-sm font-bold">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="email" placeholder="nama@email.com"
                class="mt-1 w-full rounded-xl border-2 px-3 py-2.5 text-sm focus:outline-none focus:ring-4 focus:ring-brand-light @error('email') border-red-600 bg-blush/40 @else border-ink @enderror">
            @error('email')<p class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="password" class="text-sm font-bold">Password</label>
            <div class="relative mt-1">
                <input type="password" id="password" name="password" required autocomplete="new-password" minlength="6"
                    class="w-full rounded-xl border-2 py-2.5 pl-3 pr-20 text-sm focus:outline-none focus:ring-4 focus:ring-brand-light @error('password') border-red-600 bg-blush/40 @else border-ink @enderror">
                <button type="button" data-toggle-pw="password" class="absolute right-2 top-1/2 -translate-y-1/2 rounded-lg px-2 py-1 text-xs font-bold text-brand-dark hover:bg-mint">Lihat</button>
            </div>
            @error('password')<p class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>@else<p class="mt-1 text-xs text-ink/60">Minimal 6 karakter.</p>@enderror
        </div>

        <div>
            <label for="password_confirmation" class="text-sm font-bold">Konfirmasi password</label>
            <div class="relative mt-1">
                <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password"
                    class="w-full rounded-xl border-2 border-ink py-2.5 pl-3 pr-20 text-sm focus:outline-none focus:ring-4 focus:ring-brand-light">
                <button type="button" data-toggle-pw="password_confirmation" class="absolute right-2 top-1/2 -translate-y-1/2 rounded-lg px-2 py-1 text-xs font-bold text-brand-dark hover:bg-mint">Lihat</button>
            </div>
        </div>

        <button type="submit" class="btn-hard w-full rounded-full border-2 border-ink bg-lemon px-5 py-3 font-bold shadow-hard">Daftar</button>
    </form>

    <div class="my-5 flex items-center gap-3 text-xs font-bold text-ink/50">
        <span class="h-0.5 flex-1 bg-ink/10"></span>atau<span class="h-0.5 flex-1 bg-ink/10"></span>
    </div>

    @include('partials.google-button', ['teks' => 'Daftar dengan Google'])

    <p class="mt-6 text-center text-sm">Sudah punya akun? <a href="{{ route('login') }}" class="font-bold text-brand-dark underline">Masuk</a></p>
@endsection
