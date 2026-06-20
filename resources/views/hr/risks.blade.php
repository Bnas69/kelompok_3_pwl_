@extends('layouts.app')

@section('title', 'Risiko Turnover')

@section('content')
<section class="page-header">
    <div>
        <p class="eyebrow">Risk Analysis</p>
        <p>Fokus halaman ini adalah membaca proporsi Low, Medium, dan High Risk serta prioritas karyawan yang perlu ditindaklanjuti HR.</p>
    </div>
</section>

<section class="kpi-grid static-kpi">
    <article class="kpi-card"><span>Total Karyawan</span><strong>{{ number_format($overview['kpi']['total_employees'], 0, ',', '.') }}</strong><small>Data dari MySQL</small></article>
    <article class="kpi-card"><span>High Risk</span><strong>{{ number_format($overview['kpi']['high_risk'], 0, ',', '.') }}</strong><small>{{ $overview['kpi']['high_risk_percentage'] }}% dari total</small></article>
    <article class="kpi-card"><span>Medium Risk</span><strong>{{ number_format($overview['kpi']['medium_risk'], 0, ',', '.') }}</strong><small>Perlu dipantau</small></article>
    <article class="kpi-card"><span>Low Risk</span><strong>{{ number_format($overview['kpi']['low_risk'], 0, ',', '.') }}</strong><small>Relatif aman</small></article>
</section>

<section class="table-card">
    <div class="section-heading"><div><p class="eyebrow">Prioritas HR</p><h2>Karyawan High Risk</h2></div></div>
    <div class="table-wrapper">
        <table>
            <thead><tr><th>Employee ID</th><th>Nama</th><th>Department</th><th>Role</th><th>Hours</th><th>Projects</th><th>Satisfaction</th><th>WLB</th><th>Rekomendasi</th></tr></thead>
            <tbody>
                @forelse ($overview['tables']['priority_employees'] as $employee)
                    <tr>
                        <td>{{ $employee['employee_id'] }}</td>
                        <td>{{ $employee['full_name'] }}</td>
                        <td>{{ $employee['department'] }}</td>
                        <td>{{ $employee['job_role'] }}</td>
                        <td>{{ $employee['monthly_work_hours'] }}</td>
                        <td>{{ $employee['projects_count'] }}</td>
                        <td>{{ $employee['job_satisfaction'] }}</td>
                        <td>{{ $employee['work_life_balance'] }}</td>
                        <td>{{ $employee['recommendation'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9">Belum ada data High Risk.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
