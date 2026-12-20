<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\AuditLogger;
use App\Services\Billing\BachsClient;
use App\Services\Billing\BachsException;
use App\Support\Csv;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Subscriptions and payments (invoices). */
class PaymentController extends Controller
{
    public function subscriptions(Request $request)
    {
        $this->authorize('subscriptions.manage');

        $query = Subscription::with(['user:id,name,email', 'plan:id,name'])
            ->where('status', '!=', 'pending')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('plan'), fn ($q) => $q->where('plan_id', $request->query('plan')))
            ->when($request->filled('q'), fn ($q) => $q->whereHas('user', fn ($u) => $u->where('email', 'like', '%'.addcslashes($request->query('q'), '%_\\').'%')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->query('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->query('to')))
            ->latest();

        if ($request->query('export') === 'csv') {
            $this->authorize('reports.export');

            return Csv::download('subscriptions-'.now()->format('Y-m-d').'.csv', ['Customer', 'Email', 'Plan', 'Period', 'Status', 'Price (USD)', 'Next payment', 'Started'],
                $query->lazy(500)->map(fn (Subscription $s) => [$s->user?->name, $s->user?->email, $s->plan?->name, $s->interval, $s->status,
                    number_format($s->amount_cents / 100, 2, '.', ''), $s->next_billed_at?->toDateString(), $s->created_at->toDateString()]));
        }

        $active = Subscription::where('source', 'bachs')->whereIn('status', ['active', 'past_due']);
        $mrr = (clone $active)->get()->sum(fn ($s) => $s->interval === 'year' ? intdiv($s->amount_cents, 12) : $s->amount_cents);

        return view('admin.payments.subscriptions', [
            'subs' => $query->paginate(25)->withQueryString(),
            'plans' => Plan::orderBy('sort_order')->get(),
            'stats' => [
                'Active subscribers' => Subscription::whereIn('status', ['active'])->where('source', 'bachs')->count(),
                'On a trial' => Subscription::where('status', 'trialing')->count(),
                'Payment failed' => Subscription::where('status', 'past_due')->count(),
                'MRR (USD)' => intdiv($mrr, 100),
            ],
        ]);
    }

    public function payments(Request $request)
    {
        $this->authorize('payments.view');

        $query = Invoice::with('user:id,name,email')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('number', 'like', '%'.addcslashes($request->query('q'), '%_\\').'%')
                ->orWhereHas('user', fn ($u) => $u->where('email', 'like', '%'.addcslashes($request->query('q'), '%_\\').'%'))))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->query('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->query('to')))
            ->latest();

        if ($request->query('export') === 'csv') {
            $this->authorize('reports.export');

            return Csv::download('payments-'.now()->format('Y-m-d').'.csv', ['Number', 'Customer', 'Email', 'Status', 'Total (USD)', 'Refunded (USD)', 'Paid'],
                $query->lazy(500)->map(fn (Invoice $i) => [$i->number, $i->user?->name, $i->user?->email, $i->status,
                    number_format($i->total_cents / 100, 2, '.', ''), number_format($i->refunded_cents / 100, 2, '.', ''), $i->paid_at?->toDateTimeString()]));
        }

        return view('admin.payments.payments', [
            'invoices' => $query->paginate(25)->withQueryString(),
            'stats' => [
                'Paid payments' => Invoice::where('status', 'paid')->where('total_cents', '>', 0)->count(),
                'Revenue (USD)' => intdiv((int) Invoice::where('status', 'paid')->sum('amount_paid_cents') - (int) Invoice::sum('refunded_cents'), 100),
                'Refunded (USD)' => intdiv((int) Invoice::sum('refunded_cents'), 100),
                'Failed' => Invoice::where('status', 'open')->count(),
            ],
        ]);
    }

    public function refund(Request $request, Invoice $invoice, BachsClient $bachs)
    {
        $this->authorize('payments.refund');
        $data = $request->validate(['amount' => ['nullable', 'numeric', 'min:0.01'], 'reason' => ['required', 'string', 'max:250']]);

        if ($invoice->status !== 'paid' || ! $invoice->bachs_charge_id) {
            return back()->with('error', 'This payment has no charge id stored, so it cannot be refunded from here. Refund it in the Bachs dashboard.');
        }

        $left = $invoice->amount_paid_cents - $invoice->refunded_cents;
        $cents = isset($data['amount']) ? (int) round($data['amount'] * 100) : $left;
        if ($cents < 1 || $cents > $left) {
            return back()->with('error', 'The refund must be more than zero and no more than '.Money::usd($left).'.');
        }

        try {
            $bachs->refund($invoice->bachs_charge_id, 'rf_'.Str::random(24), number_format($cents / 100, 2, '.', ''), $data['reason']);
        } catch (BachsException $e) {
            return back()->with('error', $e->getMessage());
        }

        AuditLogger::log('payment.refund_requested', $invoice, [], ['amount_cents' => $cents], $data['reason']);

        return back()->with('status', 'Refund sent to Bachs. The amount shows as refunded when Bachs confirms.');
    }
}
