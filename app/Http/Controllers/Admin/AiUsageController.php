<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiUsage;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Admin > AI Usage: every AI call with role, model, tokens, cost and status. */
class AiUsageController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('ai.view_logs');

        $q = AiUsage::query()->with('user')->orderByDesc('created_at');

        if ($role = $request->query('role')) {
            $q->where('role', $role);
        }
        if ($status = $request->query('status')) {
            $q->where('status', $status);
        }
        if ($month = $request->query('month')) {
            $q->where('month_key', $month);
        }
        if ($email = trim((string) $request->query('email'))) {
            $q->whereHas('user', fn ($u) => $u->where('email', 'like', '%'.addcslashes($email, '%_\\').'%'));
        }

        $totals = (clone $q)->reorder()->selectRaw('count(*) as calls, coalesce(sum(credits_spent),0) as credits, coalesce(sum(usd_micro_cost),0) as micro, coalesce(sum(tokens_in),0) as t_in, coalesce(sum(tokens_out),0) as t_out')->first();

        if ($request->query('export') === 'csv') {
            $rows = $q->limit(10000)->get();

            return response()->streamDownload(function () use ($rows) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['when', 'customer', 'role', 'provider', 'model', 'status', 'credits_reserved', 'credits_spent', 'tokens_in', 'tokens_out', 'usd_cost', 'summary']);
                foreach ($rows as $r) {
                    fputcsv($out, [$r->created_at, $r->user?->email, $r->role, $r->provider, $r->model?->model_id, $r->status, $r->credits_reserved, $r->credits_spent, $r->tokens_in, $r->tokens_out, number_format($r->usd_micro_cost / 1_000_000, 4, '.', ''), $r->summary]);
                }
                fclose($out);
            }, 'ai-usage-'.now()->toDateString().'.csv', ['Content-Type' => 'text/csv']);
        }

        return view('admin.ai.usage', [
            'rows' => $q->paginate(50)->withQueryString(),
            'roles' => config('ai.roles'),
            'totals' => $totals,
            'byRole' => AiUsage::select('role', DB::raw('count(*) as calls, coalesce(sum(credits_spent),0) as credits, coalesce(sum(usd_micro_cost),0) as micro'))
                ->where('month_key', now()->format('Y-m'))->groupBy('role')->get(),
            'filters' => ['role' => $request->query('role'), 'status' => $request->query('status'), 'month' => $request->query('month'), 'email' => $email],
        ]);
    }
}
