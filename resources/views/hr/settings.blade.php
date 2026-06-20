@extends('layouts.app')

@section('title', 'Pengaturan Akun')

@section('content')
@php
    $roleLabel = ($account['role'] ?? 'user') === 'admin' ? 'Admin' : 'User';
    $theme = old('theme', $account['theme'] ?? 'light');
    $themeColor = old('theme_color', $account['theme_color'] ?? 'blue');
@endphp

<section class="page-header">
    <div>
        <p class="eyebrow">Pengaturan</p>
        <p>Kelola profil, password, dan tampilan dashboard. Data teknis server tidak ditampilkan di halaman ini.</p>
    </div>
</section>

<section class="content-grid two-columns">
    <article class="form-card">
        <div class="section-heading">
            <div>
                <p class="eyebrow">Profil</p>
                <h2>Profil Akun</h2>
            </div>
            <span class="role-badge">{{ $roleLabel }}</span>
        </div>

        <form method="post" action="{{ route('settings.profile.update') }}" class="grid-form">
            @csrf
            @method('patch')

            <div>
                <label for="display_name">Nama</label>
                <input id="display_name" name="display_name" value="{{ old('display_name', $account['display_name'] ?? '') }}" maxlength="100" required>
                @error('display_name')
                    <small>{{ $message }}</small>
                @enderror
            </div>

            <div>
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', $account['email'] ?? '') }}" maxlength="120" placeholder="Opsional">
                @error('email')
                    <small>{{ $message }}</small>
                @enderror
            </div>

            <div>
                <label>Username</label>
                <input value="{{ $account['username'] }}" disabled>
            </div>

            <div>
                <label>Role</label>
                <input value="{{ $roleLabel }}" disabled>
            </div>

            <div class="form-actions span-2">
                <button type="submit">Simpan Perubahan</button>
            </div>
        </form>
    </article>

    <article class="form-card">
        <div class="section-heading">
            <div>
                <p class="eyebrow">Password</p>
                <h2>Ubah Password</h2>
            </div>
        </div>

        <form method="post" action="{{ route('settings.password.update') }}" class="grid-form">
            @csrf
            @method('patch')

            <div class="span-2">
                <label for="current_password">Password Lama</label>
                <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
                @error('current_password')
                    <small>{{ $message }}</small>
                @enderror
            </div>

            <div>
                <label for="password">Password Baru</label>
                <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>
                @error('password')
                    <small>{{ $message }}</small>
                @enderror
            </div>

            <div>
                <label for="password_confirmation">Konfirmasi Password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
            </div>

            <p class="form-note span-2">Gunakan minimal 8 karakter, berisi huruf dan angka.</p>

            <div class="form-actions span-2">
                <button type="submit">Ubah Password</button>
            </div>
        </form>
    </article>
</section>

<section class="content-grid two-columns">
    <article class="form-card">
        <div class="section-heading">
            <div>
                <p class="eyebrow">Tampilan</p>
                <h2>Preferensi Tampilan</h2>
            </div>
        </div>

        <form method="post" action="{{ route('settings.preferences.update') }}" class="grid-form">
            @csrf
            @method('patch')

            <div>
                <label for="theme">Mode</label>
                <select id="theme" name="theme" required>
                    <option value="light" @selected($theme === 'light')>Terang</option>
                    <option value="dark" @selected($theme === 'dark')>Gelap</option>
                </select>
                @error('theme')
                    <small>{{ $message }}</small>
                @enderror
            </div>

            <div>
                <label for="theme_color">Warna Tema</label>
                <select id="theme_color" name="theme_color" required>
                    <option value="blue" @selected($themeColor === 'blue')>Biru</option>
                    <option value="green" @selected($themeColor === 'green')>Hijau</option>
                    <option value="amber" @selected($themeColor === 'amber')>Amber</option>
                </select>
                @error('theme_color')
                    <small>{{ $message }}</small>
                @enderror
            </div>

            <div class="setting-swatches span-2" aria-label="Pilihan warna tema">
                <span class="swatch blue"></span>
                <span class="swatch green"></span>
                <span class="swatch amber"></span>
            </div>

            <div class="form-actions span-2">
                <button type="submit">Simpan Preferensi</button>
            </div>
        </form>
    </article>

    <article class="text-card">
        <div class="section-heading">
            <div>
                <p class="eyebrow">Aplikasi</p>
                <h2>Informasi Aplikasi</h2>
            </div>
        </div>

        <dl class="info-list">
            <div>
                <dt>Nama aplikasi</dt>
                <dd>{{ $appInfo['name'] }}</dd>
            </div>
            <div>
                <dt>Versi</dt>
                <dd>{{ $appInfo['version'] }}</dd>
            </div>
            <div>
                <dt>Nama kelompok</dt>
                <dd>{{ $appInfo['group'] }}</dd>
            </div>
            <div>
                <dt>Program studi</dt>
                <dd>{{ $appInfo['study_program'] }}</dd>
            </div>
            <div>
                <dt>Tahun akademik</dt>
                <dd>{{ $appInfo['academic_year'] }}</dd>
            </div>
        </dl>
    </article>
</section>

<section class="text-card">
    <div class="section-heading">
        <div>
            <p class="eyebrow">Keamanan</p>
            <h2>Keamanan Akun</h2>
        </div>
    </div>

    <dl class="info-list compact">
        <div>
            <dt>Terakhir login</dt>
            <dd>{{ $account['last_login_at'] ?? 'Belum ada catatan login' }}</dd>
        </div>
        <div>
            <dt>Status akses</dt>
            <dd>Halaman ini hanya dapat dibuka oleh admin yang sudah login.</dd>
        </div>
    </dl>

    <form method="post" action="{{ route('logout') }}" class="inline-form">
        @csrf
        <button type="submit" class="button-secondary">Logout</button>
    </form>
</section>
@endsection
