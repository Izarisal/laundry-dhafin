@extends('layouts.auth')

@section('title', 'Login')
@section('heading', 'Masuk ke akunmu')
@section('subheading', 'Pantau pesanan dan kelola cucianmu.')

@section('content')
    <form action="{{ route('login') }}" method="POST" novalidate class="space-y-4">
        @csrf
        <div>
            <label for="email" class="text-sm font-bold">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" autofocus required autocomplete="email"
                placeholder="nama@email.com"
                class="mt-1 w-full rounded-xl border-2 px-3 py-2.5 text-sm focus:outline-none focus:ring-4 focus:ring-brand-light @error('email') border-red-600 bg-blush/40 @else border-ink @enderror">
            @error('email')<p class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="password" class="text-sm font-bold">Password</label>
            <div class="relative mt-1">
                <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="Password"
                    class="w-full rounded-xl border-2 py-2.5 pl-3 pr-20 text-sm focus:outline-none focus:ring-4 focus:ring-brand-light @error('password') border-red-600 bg-blush/40 @else border-ink @enderror">
                <button type="button" data-toggle-pw="password" class="absolute right-2 top-1/2 -translate-y-1/2 rounded-lg px-2 py-1 text-xs font-bold text-brand-dark hover:bg-mint">Lihat</button>
            </div>
            @error('password')<p class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
        </div>

        <label class="flex items-center gap-2 text-sm font-medium">
            <input type="checkbox" name="remember" id="remember" value="1" class="h-4 w-4 rounded border-2 border-ink accent-[#0D7C7A]" @checked(old('remember'))>
            Ingat saya
        </label>

        <button type="submit" class="btn-hard w-full rounded-full border-2 border-ink bg-lemon px-5 py-3 font-bold shadow-hard">Masuk</button>
    </form>

    <div class="my-5 flex items-center gap-3 text-xs font-bold text-ink/50">
        <span class="h-0.5 flex-1 bg-ink/10"></span>atau<span class="h-0.5 flex-1 bg-ink/10"></span>
    </div>

    @include('partials.google-button', ['teks' => 'Masuk dengan Google'])

    <p class="mt-6 text-center text-sm">Belum punya akun? <a href="{{ route('register') }}" class="font-bold text-brand-dark underline">Daftar</a></p>
@endsection
