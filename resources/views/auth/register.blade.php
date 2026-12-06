@extends('layouts.auth')

@section('title', 'Daftar')
@section('heading', 'Buat akun pelanggan')
@section('subheading', 'Gratis dan cuma butuh satu menit.')

@section('content')
    <form action="{{ route('register') }}" method="POST" novalidate class="space-y-4">
        @csrf
        <div>
            <label for="name" class="text-sm font-bold text-navy">Nama lengkap</label>
            <input type="text" id="name" name="name" value="{{ old('name') }}" required autofocus autocomplete="name" maxlength="100"
                class="field @error('name') is-invalid @enderror"
                @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
            @error('name')<p id="name-error" class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="email" class="text-sm font-bold text-navy">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="email" placeholder="nama@email.com"
                class="field @error('email') is-invalid @enderror"
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email')<p id="email-error" class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="password" class="text-sm font-bold text-navy">Password</label>
            <div class="relative">
                <input type="password" id="password" name="password" required autocomplete="new-password" minlength="6"
                    class="field has-toggle @error('password') is-invalid @enderror"
                    @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                <button type="button" data-toggle-pw="password" aria-pressed="false" class="absolute right-2 top-1/2 -translate-y-1/2 rounded-full px-2.5 py-1 text-xs font-bold text-royal hover:bg-mist">Lihat</button>
            </div>
            @error('password')<p id="password-error" class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>@else<p class="mt-1 text-xs text-ink/60">Minimal 6 karakter.</p>@enderror
        </div>

        <div>
            <label for="password_confirmation" class="text-sm font-bold text-navy">Konfirmasi password</label>
            <div class="relative">
                <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password"
                    class="field has-toggle @error('password') is-invalid @enderror">
                <button type="button" data-toggle-pw="password_confirmation" aria-pressed="false" class="absolute right-2 top-1/2 -translate-y-1/2 rounded-full px-2.5 py-1 text-xs font-bold text-royal hover:bg-mist">Lihat</button>
            </div>
        </div>

        <button type="submit" class="btn btn-sun w-full">Daftar</button>
    </form>

    <div class="my-5 flex items-center gap-3 text-xs font-semibold text-ink/45">
        <span class="h-px flex-1 bg-navy/10"></span>atau<span class="h-px flex-1 bg-navy/10"></span>
    </div>

    @include('partials.google-button', ['teks' => 'Daftar dengan Google'])

    <p class="mt-6 text-center text-sm">Sudah punya akun? <a href="{{ route('login') }}" class="font-bold text-royal hover:underline">Masuk</a></p>
@endsection
