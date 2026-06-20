@extends('layouts.app')

@section('title', 'Tentang Project')

@section('content')
<section class="page-header">
    <div>
        <p class="eyebrow">Dokumentasi Sistem</p>
        <p>Human Resource Analytics Dashboard untuk mata kuliah Pemrograman Web Lanjut, Universitas Dian Nusantara.</p>
    </div>
</section>

<section class="text-card">
    <h2>Arsitektur Data</h2>
    <p>Pada versi awal, dashboard membaca data dari CSV lokal. Pada versi pengembangan, sistem diubah menjadi berbasis MySQL server agar data tidak bergantung pada file CSV. CSV hanya digunakan sebagai fallback atau import awal. Setelah data masuk ke database, dashboard membaca data langsung dari MySQL server.</p>
    <p>Sistem mendukung sinkronisasi otomatis dari sumber online seperti API HRIS, Google Sheets CSV URL, JSON endpoint, CSV URL, atau external MySQL yang dikonfigurasi admin. Laravel Scheduler menjalankan proses sinkronisasi secara berkala di server.</p>
</section>
@endsection
