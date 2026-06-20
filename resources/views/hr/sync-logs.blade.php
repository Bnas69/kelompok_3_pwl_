@extends('layouts.app')

@section('title', 'Riwayat Sync')

@section('content')
<section class="page-header">
    <div>
        <p class="eyebrow">Audit Sinkronisasi</p>
        <h1>Riwayat Sync</h1>
        <p>Setiap sync mencatat jumlah data ditemukan, masuk, diperbarui, duplikat, gagal, serta waktu mulai dan selesai.</p>
    </div>
</section>

<section class="table-card">
    <div class="table-wrapper">
        <table>
            <thead><tr><th>Sumber</th><th>Status</th><th>Ditemukan</th><th>Masuk</th><th>Update</th><th>Duplikat</th><th>Gagal</th><th>Mulai</th><th>Selesai</th><th>Error</th></tr></thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td>{{ $log->source?->name ?? 'Manual Import' }}</td>
                        <td>{{ $log->status }}</td>
                        <td>{{ $log->total_found }}</td>
                        <td>{{ $log->total_inserted }}</td>
                        <td>{{ $log->total_updated }}</td>
                        <td>{{ $log->total_duplicate }}</td>
                        <td>{{ $log->total_failed }}</td>
                        <td>{{ $log->started_at?->format('Y-m-d H:i:s') }}</td>
                        <td>{{ $log->finished_at?->format('Y-m-d H:i:s') }}</td>
                        <td><small>{{ $log->error_message ? \Illuminate\Support\Str::limit($log->error_message, 120) : '-' }}</small></td>
                    </tr>
                @empty
                    <tr><td colspan="10">Belum ada log sync.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}
</section>
@endsection
