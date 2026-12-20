@extends('layouts.dashboard', ['area' => 'app'])
@section('title', 'Confirming your payment')
@section('content')
<div class="card"><div class="card-body text-center py-5">
  <div class="spinner-border text-primary mb-3" role="status" aria-hidden="true" id="spin"></div>
  <p class="h5" id="msg">We are confirming your payment. This usually takes a few seconds.</p>
  <p class="text-body-secondary" id="sub">Please do not close this page.</p>
  <a class="btn btn-outline-secondary d-none" id="back" href="{{ route('app.billing') }}">Go to billing</a>
</div></div>
@endsection
@push('scripts')
<script>
(function () {
  var tries = 0, max = 40;
  function check() {
    fetch(@json(route('app.billing.status')), {headers: {'Accept': 'application/json'}, credentials: 'same-origin'})
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (j.state === 'ready') { window.location = @json(route('app.billing')); return; }
        if (++tries >= max) { done(); return; }
        setTimeout(check, 3000);
      }).catch(function () { if (++tries >= max) { done(); } else { setTimeout(check, 5000); } });
  }
  function done() {
    document.getElementById('spin').classList.add('d-none');
    document.getElementById('msg').textContent = 'It is taking longer than usual.';
    document.getElementById('sub').textContent = 'If you paid, your plan will show on the billing page within a few minutes. We also email you a receipt.';
    document.getElementById('back').classList.remove('d-none');
  }
  check();
})();
</script>
@endpush
