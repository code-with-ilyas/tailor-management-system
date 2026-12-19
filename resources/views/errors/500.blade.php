<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Something Went Wrong — Bespoke Tailor</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family: Arial, Helvetica, sans-serif; background:#f5f5f8; color:#1f2937; min-height:100vh; display:flex; align-items:center; justify-content:center; padding:20px; }
        .card { background:#fff; border:1px solid #e5e7eb; border-top:4px solid #d97706; border-radius:14px; max-width:520px; width:100%; padding:36px 32px; text-align:center; box-shadow:0 12px 30px -12px rgba(20,20,24,.18); }
        .code { font-size:56px; font-weight:800; color:#141418; letter-spacing:.02em; }
        .code span { color:#d97706; }
        h1 { font-size:20px; margin:10px 0 8px; }
        p { font-size:14px; color:#6b7280; line-height:1.6; }
        .actions { margin-top:22px; display:flex; gap:10px; justify-content:center; flex-wrap:wrap; }
        .btn { display:inline-block; padding:10px 18px; border-radius:8px; font-size:13px; font-weight:700; text-decoration:none; }
        .btn-primary { background:#141418; color:#fbbf24; border:1px solid rgba(245,158,11,.4); }
        .btn-ghost { background:#f3f4f6; color:#374151; border:1px solid #e5e7eb; }
    </style>
</head>
<body>
    <div class="card">
        <div class="code">5<span>0</span>0</div>
        <h1>Something Went Wrong</h1>
        <p>An unexpected error occurred on our side. Your data is safe — please go back and try again. If the problem continues, note the time and contact support.</p>
        <div class="actions">
            <a href="{{ url('/dashboard') }}" class="btn btn-primary">Go to Dashboard</a>
            <a href="javascript:history.back()" class="btn btn-ghost">Go Back</a>
        </div>
    </div>
</body>
</html>
