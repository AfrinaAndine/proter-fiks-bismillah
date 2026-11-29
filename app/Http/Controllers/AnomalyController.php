<?php

namespace App\Http\Controllers;

use App\Services\FraudDetectionService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AnomalyController extends Controller
{
    public function index(Request $request, FraudDetectionService $service): View
    {
        $validated = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'severity' => ['nullable', 'in:critical,high,medium,low'],
        ]);

        $end = isset($validated['end_date'])
            ? Carbon::parse($validated['end_date'])->endOfDay()
            : Carbon::today()->endOfDay();

        $start = isset($validated['start_date'])
            ? Carbon::parse($validated['start_date'])->startOfDay()
            : $end->copy()->subDays(29)->startOfDay();

        if ($start->greaterThan($end)) {
            $start = $end->copy()->startOfDay();
        }

        $result = $service->detect($start, $end);

        $ai = $request->boolean('ai')
            ? $service->analyzeWithAi($result['anomalies'], $result['metrics'])
            : $service->deterministicAnalysis($result['anomalies'], $result['metrics']);

        $severity = $validated['severity'] ?? null;
        $findings = collect($result['anomalies']);

        if ($severity !== null) {
            $findings = $findings->where('severity', $severity)->values();
        }

        return view('anomalies.index', [
            'anomalies' => $findings,
            'totalFindings' => count($result['anomalies']),
            'metrics' => $result['metrics'],
            'ai' => $ai,
            'period' => ['start' => $start->toDateString(), 'end' => $end->toDateString()],
            'severityFilter' => $severity,
            'aiRequested' => $request->boolean('ai'),
        ]);
    }
}
