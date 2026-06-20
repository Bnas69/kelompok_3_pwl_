<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan HR Analytics</title>
    <style>
        body { font-family: Arial, sans-serif; color: #1f2937; margin: 32px; }
        h1, h2 { margin: 0 0 10px; }
        p { line-height: 1.5; }
        table { width: 100%; border-collapse: collapse; margin-top: 14px; }
        th, td { border: 1px solid #d1d5db; padding: 8px; text-align: left; }
        th { background: #f3f4f6; }
        .grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin: 16px 0; }
        .card { border: 1px solid #d1d5db; padding: 12px; }
        .card strong { display: block; font-size: 22px; }
        @media print { button { display: none; } body { margin: 16px; } }
    </style>
</head>
<body>
    <button onclick="window.print()">Print / Save as PDF</button>
    <h1>Human Resource Analytics Dashboard</h1>
    <p>Kelompok 3 - Universitas Dian Nusantara. Dibuat pada {{ $generatedAt }}.</p>
    <div class="grid">
        <div class="card"><span>Total Karyawan</span><strong>{{ number_format($overview['kpi']['total_employees'], 0, ',', '.') }}</strong></div>
        <div class="card"><span>High Risk</span><strong>{{ number_format($overview['kpi']['high_risk'], 0, ',', '.') }}</strong></div>
        <div class="card"><span>Persentase High Risk</span><strong>{{ $overview['kpi']['high_risk_percentage'] }}%</strong></div>
        <div class="card"><span>Last Sync</span><strong>{{ $overview['sync']['last_sync'] ?? '-' }}</strong></div>
    </div>
    <h2>Insight Utama</h2>
    <ul>
        @foreach ($overview['insights'] as $insight)
            <li>{{ $insight }}</li>
        @endforeach
    </ul>
    <h2>Prioritas Karyawan High Risk</h2>
    <table>
        <thead><tr><th>Employee ID</th><th>Nama</th><th>Department</th><th>Role</th><th>Risk</th><th>Rekomendasi</th></tr></thead>
        <tbody>
            @forelse ($overview['tables']['priority_employees'] as $employee)
                <tr>
                    <td>{{ $employee['employee_id'] }}</td>
                    <td>{{ $employee['full_name'] }}</td>
                    <td>{{ $employee['department'] }}</td>
                    <td>{{ $employee['job_role'] }}</td>
                    <td>{{ $employee['risk_label'] }}</td>
                    <td>{{ $employee['recommendation'] }}</td>
                </tr>
            @empty
                <tr><td colspan="6">Belum ada data High Risk.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
