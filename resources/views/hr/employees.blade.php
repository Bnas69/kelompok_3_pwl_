@extends('layouts.app')

@section('title', 'Data Karyawan')

@section('content')
<section class="page-header">
    <div>
        <p class="eyebrow">Database Employees</p>
        <p>Tabel ini memakai pagination server-side dari MySQL, sehingga tidak memuat seluruh 15.000 baris ke browser.</p>
    </div>
    <a class="button-link" href="{{ route('exports.employees', request()->query()) }}">Export Hasil Filter</a>
</section>

<section class="toolbar-card">
    <form method="get" class="toolbar-form">
        <input name="search" value="{{ request('search') }}" placeholder="Search nama / employee id">
        <select name="department">
            <option value="all">Semua Department</option>
            @foreach ($filters['departments'] as $department)
                <option value="{{ $department }}" @selected(request('department', 'all') === $department)>{{ $department }}</option>
            @endforeach
        </select>
        <select name="job_role">
            <option value="all">Semua Job Role</option>
            @foreach ($filters['job_roles'] as $role)
                <option value="{{ $role }}" @selected(request('job_role', 'all') === $role)>{{ $role }}</option>
            @endforeach
        </select>
        <select name="risk_level">
            <option value="all">Semua Risiko</option>
            <option value="0" @selected(request('risk_level') === '0')>Low Risk</option>
            <option value="1" @selected(request('risk_level') === '1')>Medium Risk</option>
            <option value="2" @selected(request('risk_level') === '2')>High Risk</option>
        </select>
        <button type="submit">Filter</button>
        <a class="button-link secondary" href="{{ route('employees.index') }}">Reset</a>
    </form>
</section>

<section class="table-card">
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Employee ID</th>
                    <th>Nama</th>
                    <th>Department</th>
                    <th>Job Role</th>
                    <th>Age</th>
                    <th>Income</th>
                    <th>Hours</th>
                    <th>Satisfaction</th>
                    <th>Risk</th>
                    <th>Rekomendasi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($employees as $employee)
                    <tr>
                        <td><strong>{{ $employee['employee_id'] }}</strong></td>
                        <td>{{ $employee['full_name'] }}</td>
                        <td>{{ $employee['department'] }}</td>
                        <td>{{ $employee['job_role'] }}</td>
                        <td>{{ $employee['age'] }}</td>
                        <td>{{ number_format($employee['monthly_income'], 0, ',', '.') }}</td>
                        <td>{{ number_format($employee['monthly_work_hours'], 1, ',', '.') }}</td>
                        <td>{{ number_format($employee['job_satisfaction'], 1, ',', '.') }}</td>
                        <td><span @class(['risk-badge', 'risk-low' => $employee['risk_level'] === 0, 'risk-medium' => $employee['risk_level'] === 1, 'risk-high' => $employee['risk_level'] === 2])>{{ $employee['risk_label'] }}</span></td>
                        <td>{{ $employee['recommendation'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="10">Belum ada data karyawan sesuai filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $employees->withQueryString()->links() }}
</section>
@endsection
