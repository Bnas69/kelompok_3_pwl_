@extends('layouts.app')

@section('title', 'Sumber Data')

@section('content')
<section class="page-header">
    <div>
        <p class="eyebrow">Admin Data</p>
        <h1>Sumber Data</h1>
        <p>Atur sumber data yang dipakai untuk proses sync karyawan.</p>
    </div>
    <a class="button-link" href="{{ route('data-sources.create') }}">Tambah Sumber</a>
</section>

<section class="table-card">
    <div class="section-heading">
        <div>
            <p class="eyebrow">Daftar Sumber</p>
            <h2>Sumber Data HR</h2>
        </div>
        <span class="table-note">{{ $sources->total() }} data</span>
    </div>
    <div class="table-wrapper">
        <table class="source-table">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Tipe</th>
                    <th>Status</th>
                    <th>Interval</th>
                    <th>Sync Terakhir</th>
                    <th>Hasil</th>
                    <th>Catatan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sources as $source)
                    @php
                        $lastStatus = strtolower((string) $source->last_status);
                        $lastStatusLabel = match ($lastStatus) {
                            'success' => 'Berhasil',
                            'failed' => 'Gagal',
                            default => $source->last_status ?? '-',
                        };
                    @endphp
                    <tr>
                        <td class="source-name">
                            <strong>{{ $source->name }}</strong>
                            <small>{{ $source->source_url ?: '-' }}</small>
                        </td>
                        <td>{{ $types[$source->type] ?? $source->type }}</td>
                        <td><span @class(['state-badge', 'is-active' => $source->is_active, 'is-muted' => ! $source->is_active])>{{ $source->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td>{{ $source->sync_interval_minutes }} menit</td>
                        <td>{{ $source->last_synced_at?->format('Y-m-d H:i:s') ?? '-' }}</td>
                        <td>
                            <span @class([
                                'status-pill',
                                'status-up' => $lastStatus === 'success',
                                'status-down' => $lastStatus === 'failed',
                                'status-flat' => ! in_array($lastStatus, ['success', 'failed'], true),
                            ])>{{ $lastStatusLabel }}</span>
                        </td>
                        <td class="wrap-cell"><small>{{ $source->last_error ? \Illuminate\Support\Str::limit($source->last_error, 90) : '-' }}</small></td>
                        <td>
                            <div class="table-actions source-actions">
                                <a class="button-link secondary" href="{{ route('data-sources.edit', $source) }}">Edit</a>
                                <form method="post" action="{{ route('data-sources.test', $source) }}">
                                    @csrf
                                    <button type="submit" class="button-secondary">Cek</button>
                                </form>
                                <form method="post" action="{{ route('data-sources.sync', $source) }}">
                                    @csrf
                                    <button type="submit">Sync</button>
                                </form>
                                <form method="post" action="{{ route('data-sources.destroy', $source) }}">
                                    @csrf
                                    @method('delete')
                                    <button type="submit" class="button-danger">Nonaktifkan</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8">Belum ada sumber data. Tambahkan sumber data atau jalankan seeder.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $sources->links() }}
</section>
@endsection
