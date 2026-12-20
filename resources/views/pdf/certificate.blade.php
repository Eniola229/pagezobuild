{{-- Course certificate PDF (dompdf) --}}
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    body { font-family: DejaVu Sans, sans-serif; text-align: center; color: {{ $heading }}; margin-top: 90px; }
    .frame { border: 4px solid {{ $accent }}; border-radius: 12px; padding: 60px 40px; margin: 20px; }
    .small { color: #64748b; font-size: 11px; }
    h1 { font-size: 30px; margin: 12px 0; }
    h2 { font-size: 18px; margin: 6px 0 30px; }
    .name { font-size: 26px; font-weight: bold; border-bottom: 2px solid {{ $accent }}; display: inline-block; padding: 0 30px 6px; margin-bottom: 26px; }
</style>
</head>
<body>
<div class="frame">
    <div class="small">{{ strtoupper($site->name) }}</div>
    <h1>Certificate of Completion</h1>
    <p>This certifies that</p>
    <div class="name">{{ $student }}</div>
    <p>has completed the course</p>
    <h2>{{ $course }}</h2>
    <p class="small">Awarded on {{ $date }} &middot; Certificate {{ $number }}</p>
</div>
</body>
</html>
