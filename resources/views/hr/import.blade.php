@extends('layouts.app')

@section('title', 'Import Manual')

@section('content')
<section class="page-header">
    <div>
        <p class="eyebrow">Fallback Import</p>
        <p>Sumber utama tetap database MySQL hasil sync. CSV hanya untuk import awal atau cadangan ketika source online belum tersedia.</p>
    </div>
    <a class="button-link" href="{{ route('template.download') }}">Download Template</a>
</section>

<section class="content-grid two-columns">
    <article class="form-card">
        <h2>Import CSV Awal</h2>
        <p>Total data di database saat ini: <strong>{{ number_format($totalEmployees, 0, ',', '.') }}</strong></p>
        <p>Fallback path: <code>{{ $fallbackPath }}</code></p>
        <form method="post" action="{{ route('import.fallback') }}">
            @csrf
            <button type="submit">Import CSV Lokal Fallback</button>
        </form>
    </article>
    <article class="form-card">
        <h2>Upload CSV Manual</h2>
        <form method="post" action="{{ route('import.upload') }}" enctype="multipart/form-data" class="grid-form">
            @csrf
            <div class="span-2">
                <label for="csv_file">File CSV</label>
                <input id="csv_file" name="csv_file" type="file" accept=".csv,text/csv,text/plain" required>
            </div>
            <button type="submit">Upload dan Import</button>
        </form>
    </article>
</section>
@endsection
