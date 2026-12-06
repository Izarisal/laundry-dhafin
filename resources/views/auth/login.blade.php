@extends('layouts.auth')

@section('title', 'Masuk')
@section('heading', 'Selamat datang kembali')
@section('subheading', 'Masuk untuk memantau pesanan dan status cucianmu.')

@section('content')
    <form action="{{ route('login') }}" method="POST" novalidate class="space-y-4">
        @csrf
        <div>
            <label for="email" class="text-sm font-bold text-navy">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" autofocus required autocomplete="email"
                placeholder="nama@email.com" class="field @error('email') is-invalid @enderror"
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email')<p id="email-error" class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="password" class="text-sm font-bold text-navy">Password</label>
            <div class="relative">
                <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="Password"
                    class="field has-toggle @error('password') is-invalid @enderror"
                    @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                <button type="button" data-toggle-pw="password" aria-pressed="false" class="absolute right-2 top-1/2 -translate-y-1/2 rounded-full px-2.5 py-1 text-xs font-bold text-royal hover:bg-mist">Lihat</button>
            </div>
            @error('password')<p id="password-error" class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
        </div>

        <label class="flex items-center gap-2 text-sm font-medium">
            <input type="checkbox" name="remember" id="remember" value="1" class="h-4 w-4 rounded accent-[#2563EB]" @checked(old('remember'))>
            Ingat saya
        </label>

        <button type="submit" class="btn btn-sun w-full">Masuk</button>
    </form>

    <div class="my-5 flex items-center gap-3 text-xs font-semibold text-ink/45">
        <span class="h-px flex-1 bg-navy/10"></span>atau<span class="h-px flex-1 bg-navy/10"></span>
    </div>

    @include('partials.google-button', ['teks' => 'Masuk dengan Google'])

    <p class="mt-6 text-center text-sm">Belum punya akun? <a href="{{ route('register') }}" class="font-bold text-royal hover:underline">Daftar sekarang</a></p>
@endsection
