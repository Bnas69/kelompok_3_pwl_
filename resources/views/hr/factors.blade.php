@extends('layouts.app')

@section('title', 'Analisis Faktor')

@section('content')
<section class="page-header">
    <div>
        <p class="eyebrow">Factor Analysis</p>
        <p>Ringkasan faktor utama yang dipakai untuk rekomendasi HR: beban kerja, jumlah proyek, kepuasan kerja, work-life balance, kompensasi, dan department.</p>
    </div>
</section>

<section class="content-grid two-columns">
    <article class="chart-card">
        <h2>Rata-rata Workload</h2>
        <div class="metric-list">
            @foreach ($overview['charts']['workload_by_risk'] as $row)
                <div><strong>{{ $row['label'] }}</strong><span>{{ $row['hours'] }} jam/bulan - {{ $row['projects'] }} proyek</span></div>
            @endforeach
        </div>
    </article>
    <article class="chart-card">
        <h2>Engagement & Wellbeing</h2>
        <div class="metric-list">
            @foreach ($overview['charts']['satisfaction_by_risk'] as $row)
                <div><strong>{{ $row['label'] }}</strong><span>Satisfaction {{ $row['job_satisfaction'] }} - WLB {{ $row['work_life_balance'] }}</span></div>
            @endforeach
        </div>
    </article>
</section>
@endsection
