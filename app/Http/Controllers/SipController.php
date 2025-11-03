<?php

namespace App\Http\Controllers;

use App\Http\Requests\SipRequest;
use App\Models\SipPlan;
use App\Services\SipCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;


class SipController extends Controller
{
    /**
     * POST /api/sip/calculate
     * Validates input, runs math in the service,
     * optionally saves a plan, and returns JSON.
     */
    public function calculate(SipRequest $req, SipCalculator $svc)
    {
        $data = $req->validated();

        // You wrote: $svc->compute(...)
        // Ensure your service returns an array like below.
        $res = $svc->compute(
            (float) $data['monthly_investment'],
            (float) $data['expected_return_pct'],
            (int)   $data['years']
        );

        // Expected $res shape (example):
        // [
        //   'summary' => [
        //       'maturity_amount'     => 123456.78,
        //       'invested_total'      => 120000.00,
        //       'corpus'              => 3456.78,  // gains
        //       'corpus_final_decimal'=> 123456.78 // for storage
        //   ],
        //   'schedule' => [...optional monthly/yearly rows...]
        // ]

        $plan = null;
        if (!empty($data['save']) && Auth::check()) {
            $plan = SipPlan::create([
                'user_id'             => Auth::id(),
                'input_json'          => json_encode($data, JSON_UNESCAPED_UNICODE),
                'result_json'         => json_encode($res,  JSON_UNESCAPED_UNICODE),
                'corpus_final_decimal'=> (float)($res['summary']['corpus_final_decimal'] ?? $res['summary']['maturity_amount'] ?? 0),
            ]);
        }

        return response()->json([
            'ok'            => true,
            'input'         => $data,
            'result'        => $res,
            'last_plan_id'  => $plan->id ?? null,
        ]);
    }

    /**
     * GET /api/sip/history
     * Returns latest 10 plans for the current user.
     */
    public function history()
    {
        $this->authorize('viewAny', SipPlan::class); // optional; or rely on auth middleware

        $items = SipPlan::whereUserId(Auth::id())
            ->latest()
            ->limit(10)
            ->get(['id', 'created_at', 'corpus_final_decimal']);

        return response()->json([
            'ok'     => true,
            'latest' => $items,
        ]);
    }

    /**
     * GET /api/sip/export/{plan}
     * Authorize via policy, build CSV from input_json + result_json,
     * return as a downloadable CSV.
     */
    public function exportCsv(SipPlan $plan)
    {
        // Policy ability can be 'view' or a custom 'export'
        $this->authorize('view', $plan);

        $input  = json_decode($plan->input_json,  true) ?: [];
        $result = json_decode($plan->result_json, true) ?: [];

        // Build CSV in-memory
        $fh = fopen('php://temp', 'r+');

        // Header block
        fputcsv($fh, ['SIP Plan Export']);
        fputcsv($fh, ['Plan ID', $plan->id]);
        fputcsv($fh, ['Created At', $plan->created_at]);
        fputcsv($fh, []); // blank line

        // Inputs
        fputcsv($fh, ['Inputs']);
        foreach ($input as $k => $v) {
            is_bool($v) && ($v = $v ? 'true' : 'false');
            fputcsv($fh, [$k, $v]);
        }
        fputcsv($fh, []);

        // Summary (flatten if present)
        if (isset($result['summary']) && is_array($result['summary'])) {
            fputcsv($fh, ['Summary']);
            foreach ($result['summary'] as $k => $v) {
                fputcsv($fh, [$k, $v]);
            }
            fputcsv($fh, []);
        }

        // Schedule table if present (array of rows)
        if (isset($result['schedule']) && is_array($result['schedule']) && count($result['schedule'])) {
            // Header from first row keys
            $headers = array_keys($result['schedule'][0]);
            fputcsv($fh, ['Schedule']);
            fputcsv($fh, $headers);
            foreach ($result['schedule'] as $row) {
                fputcsv($fh, array_map(fn($h) => $row[$h] ?? '', $headers));
            }
        }

        rewind($fh);
        $csv = stream_get_contents($fh);
        fclose($fh);

        $filename = "sip_plan_{$plan->id}.csv";

        return response($csv, 200)
            ->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', "attachment; filename=\"{$filename}\"");
    }
}
