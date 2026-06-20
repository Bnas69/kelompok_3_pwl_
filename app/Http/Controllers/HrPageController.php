<?php

namespace App\Http\Controllers;

use App\Models\HrSyncLog;
use App\Services\HrAnalytics\HrDashboardService;
use Illuminate\View\View;

class HrPageController extends Controller
{
    public function __construct(private readonly HrDashboardService $dashboard)
    {
    }

    public function employees(): View
    {
        return view('hr.employees', [
            'employees' => $this->dashboard->paginatedEmployees(request()->all()),
            'filters' => $this->dashboard->filters(),
        ]);
    }

    public function risks(): View
    {
        return view('hr.risks', ['overview' => $this->dashboard->overview()]);
    }

    public function factors(): View
    {
        return view('hr.factors', ['overview' => $this->dashboard->overview()]);
    }

    public function logs(): View
    {
        return view('hr.sync-logs', [
            'logs' => HrSyncLog::query()->with('source:id,name,type')->latest('started_at')->paginate(20),
        ]);
    }

    public function about(): View
    {
        return view('hr.about');
    }

    public function profile(): View
    {
        return view('hr.profile');
    }
}
