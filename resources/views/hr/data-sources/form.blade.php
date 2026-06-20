@extends('layouts.app')

@section('title', $mode === 'create' ? 'Tambah Sumber Data' : 'Edit Sumber Data')

@section('content')
<section class="page-header">
    <div>
        <p class="eyebrow">Admin Data</p>
        <h1>{{ $mode === 'create' ? 'Tambah Sumber Data' : 'Edit Sumber Data' }}</h1>
        <p>Credential disimpan di backend dan tidak ditampilkan di dashboard.</p>
    </div>
</section>

<section class="form-card">
    <form method="post" action="{{ $mode === 'create' ? route('data-sources.store') : route('data-sources.update', $source) }}" class="grid-form">
        @csrf
        @if ($mode === 'edit')
            @method('put')
        @endif

        <div>
            <label for="name">Nama sumber</label>
            <input id="name" name="name" value="{{ old('name', $source->name) }}" required>
        </div>
        <div>
            <label for="type">Tipe sumber</label>
            <select id="type" name="type" required>
                @foreach ($types as $value => $label)
                    <option value="{{ $value }}" @selected(old('type', $source->type) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="span-2">
            <label for="source_url">URL / path sumber</label>
            <input id="source_url" name="source_url" value="{{ old('source_url', $source->source_url) }}" placeholder="https://... atau mysql://host:3306/database?table=employees">
        </div>
        <div>
            <label for="auth_type">Tipe Auth</label>
            <select id="auth_type" name="auth_type">
                @foreach ($authTypes as $value => $label)
                    <option value="{{ $value }}" @selected(old('auth_type', $source->auth_type) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="api_key">API Key / Credential</label>
            <input id="api_key" name="api_key" value="" placeholder="{{ $mode === 'edit' ? 'Kosongkan jika tidak diubah' : 'Opsional' }}">
        </div>
        <div>
            <label for="sync_interval_minutes">Interval Sync</label>
            <input id="sync_interval_minutes" type="number" min="15" max="1440" name="sync_interval_minutes" value="{{ old('sync_interval_minutes', $source->sync_interval_minutes) }}" required>
        </div>
        <label class="checkbox-row">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $source->is_active))>
            Aktifkan sumber data
        </label>
        <div class="form-actions span-2">
            <button type="submit">Simpan</button>
            <a class="button-link secondary" href="{{ route('data-sources.index') }}">Kembali</a>
        </div>
    </form>
</section>
@endsection
