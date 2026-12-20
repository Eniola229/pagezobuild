<!DOCTYPE html>
<html><head><meta charset="utf-8"><style>
body{font-family:DejaVu Sans,sans-serif;color:#0F172A;font-size:12px}
h1{font-size:22px;margin:0 0 4px}.muted{color:#64748B}table{width:100%;border-collapse:collapse;margin-top:24px}
th{text-align:left;border-bottom:2px solid #0F172A;padding:8px 0}td{padding:8px 0;border-bottom:1px solid #E2E8F0}.right{text-align:right}
.total{font-size:15px;font-weight:bold}
</style></head><body>
<table style="margin-top:0"><tr><td style="border:0"><h1>{{ $brand }}</h1><div class="muted">{{ $company }}<br>{{ $address }}</div></td>
<td class="right" style="border:0"><h1>Receipt</h1><div>{{ $invoice->number }}</div><div class="muted">{{ ($invoice->paid_at ?? $invoice->created_at)->format('j F Y') }}</div></td></tr></table>
<p><strong>Billed to</strong><br>{{ $user->name }}<br>{{ $user->email }}</p>
<table><thead><tr><th>Description</th><th class="right">Amount (USD)</th></tr></thead><tbody>
<tr><td>{{ $invoice->subscription?->plan?->name ?? 'Subscription' }} plan
@if ($invoice->period_start && $invoice->period_end)<br><span class="muted">{{ $invoice->period_start->format('j M Y') }} to {{ $invoice->period_end->format('j M Y') }}</span>@endif</td>
<td class="right">${{ number_format($invoice->subtotal_cents, 2) }}</td></tr>
<tr><td class="right total">Total paid</td><td class="right total">${{ number_format($invoice->amount_paid_cents, 2) }}</td></tr>
@if ($invoice->refunded_cents)<tr><td class="right">Refunded</td><td class="right">-${{ number_format($invoice->refunded_cents, 2) }}</td></tr>@endif
</tbody></table>
<p class="muted" style="margin-top:32px">Charged in US dollars. Thank you.</p>
</body></html>