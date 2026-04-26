<?php

namespace App\Http\Controllers;

use App\Models\InnovatorOfTheMonth;
use App\Models\Innovation;
use App\Models\Faculty;
use App\Models\Innovator;
use App\Models\InnovationViewStat;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AdminDashboardController extends Controller
{
    public function index(Request $request)
    {
        $selectedMonth = $request->query('month', now()->month);
        $selectedYear = (int) $request->query('year', now()->year);

        if ($selectedMonth !== 'all') {
            $selectedMonth = (int) $selectedMonth;

            if ($selectedMonth < 1 || $selectedMonth > 12) {
                $selectedMonth = now()->month;
            }
        }

        if ($selectedMonth === 'all') {
            $startDate = Carbon::create($selectedYear, 1, 1)->startOfYear();
            $endDate = Carbon::create($selectedYear, 12, 31)->endOfYear();
        } else {
            $startDate = Carbon::create($selectedYear, $selectedMonth, 1)->startOfMonth();
            $endDate = Carbon::create($selectedYear, $selectedMonth, 1)->endOfMonth();
        }

        $rows = InnovationViewStat::whereBetween('date', [
                $startDate->toDateString(),
                $endDate->toDateString()
            ])
            ->orderBy('date')
            ->get(['date', 'views'])
            ->keyBy(function ($row) {
                return Carbon::parse($row->date)->day;
            });

        $chartLabels = [];
        $chartData = [];

        $months = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        if ($selectedMonth === 'all') {
            $rows = InnovationViewStat::selectRaw('MONTH(date) as month, SUM(views) as total')
                ->whereYear('date', $selectedYear)
                ->groupBy('month')
                ->pluck('total', 'month');

            $chartLabels = [];
            $chartData = [];

            for ($m = 1; $m <= 12; $m++) {
                $chartLabels[] = $months[$m];
                $chartData[] = (int) ($rows[$m] ?? 0);
            }
        } else {
            $rows = InnovationViewStat::whereBetween('date', [
                    $startDate->toDateString(),
                    $endDate->toDateString()
                ])
                ->orderBy('date')
                ->get(['date', 'views'])
                ->keyBy(function ($row) {
                    return Carbon::parse($row->date)->day;
                });

            $chartLabels = [];
            $chartData = [];

            for ($day = 1; $day <= $endDate->day; $day++) {
                $chartLabels[] = $day;
                $chartData[] = (int) ($rows[$day]->views ?? 0);
            }
        }
            

        $stats = [
            'total_innovations' => Innovation::count(),
            'total_innovators' => Innovator::count(),
            'total_visited' => (int) InnovationViewStat::sum('views'),
        ];

        $innovatorOfMonth = InnovatorOfTheMonth::with(['innovation', 'innovator.faculty'])
            ->where('is_active', 1)
            ->latest()
            ->first();

        

        $years = InnovationViewStat::selectRaw('YEAR(date) as year')
            ->whereNotNull('date')
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year');

        if ($years->isEmpty()) {
            $years = collect([now()->year]);
        }

        $kiMap = [
            'paten' => 'Paten',
            'hak_cipta' => 'Hak Cipta',
            'desain_industri' => 'Desain Industri',
            'merek' => 'Merek',
        ];

        $kiCounts = Innovation::query()
            ->selectRaw('ki_type, COUNT(*) as total')
            ->whereNotNull('ki_type')
            ->where('ki_type', '!=', '')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupBy('ki_type')
            ->pluck('total', 'ki_type');

        $kiChartLabels = [];
        $kiChartData = [];

        foreach ($kiMap as $key => $label) {
            $kiChartLabels[] = $label;
            $kiChartData[] = (int) ($kiCounts[$key] ?? 0);
        }

        $facultyCounts = Innovator::query()
            ->with('faculty')
            ->selectRaw('faculty_id, COUNT(*) as total')
            ->whereNotNull('faculty_id')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupBy('faculty_id')
            ->pluck('total', 'faculty_id');

        $faculties = Faculty::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        $facultyChartLabels = [];
        $facultyChartData = [];

        foreach ($faculties as $faculty) {
            $facultyChartLabels[] = $faculty->name;
            $facultyChartData[] = (int) ($facultyCounts[$faculty->id] ?? 0);    
        }

        return view('admin.dashboard', compact(
            'stats',
            'chartLabels',
            'chartData',
            'innovatorOfMonth',
            'months',
            'years',
            'selectedMonth',
            'selectedYear',
            'kiChartLabels',
            'kiChartData',
            'facultyChartLabels',
            'facultyChartData'
        ));
    }
}