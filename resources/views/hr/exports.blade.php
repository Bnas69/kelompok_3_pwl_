@extends('layouts.app')

@section('title', 'Export Laporan')

@section('content')
<section class="page-header">
    <div>
        <p class="eyebrow">Reporting</p>
        <p>Export data menggunakan query database. PDF berupa halaman print-friendly agar bisa disimpan sebagai PDF dari browser.</p>
    </div>
</section>

<section class="content-grid three-columns">
    <article class="form-card">
        <h2>Excel Data Karyawan</h2>
        <p>CSV kompatibel Excel berisi seluruh data atau hasil filter dari halaman Data Karyawan.</p>
        <a class="button-link" href="{{ route('exports.employees') }}">Download Excel</a>
    </article>
    <article class="form-card">
        <h2>PDF Ringkasan Dashboard</h2>
        <p>Ringkasan KPI, status sync, dan insight utama untuk laporan akademik.</p>
        <a class="button-link" href="{{ route('exports.summary-pdf') }}" target="_blank" rel="noopener noreferrer">Buka PDF</a>
    </article>
    <article class="form-card">
        <h2>High Risk Employees</h2>
        <p>Export daftar karyawan High Risk beserta rekomendasi HR.</p>
        <a class="button-link" href="{{ route('exports.high-risk') }}">Download High Risk</a>
    </article>
</section>
@endsection
