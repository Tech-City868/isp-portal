@php
    $ok = $p->status === 'completed';
    $bad = in_array($p->status, ['failed', 'cancelled'], true);
    $link = 'techcityisp://payment?op=' . $p->id . '&status=' . $p->status;
@endphp
<!DOCTYPE html>
<html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Payment</title>
<style>
body{font-family:system-ui,Arial,sans-serif;background:#f4f6fa;margin:0;display:flex;min-height:100vh;align-items:center;justify-content:center;padding:16px}
.box{background:#fff;border-radius:16px;box-shadow:0 4px 24px rgba(0,0,0,.08);padding:28px 24px;max-width:380px;width:100%;text-align:center}
.icon{width:64px;height:64px;border-radius:50%;margin:0 auto 12px;display:flex;align-items:center;justify-content:center;font-size:32px;color:#fff}
.ok{background:#2fb344}.bad{background:#d63939}.wait{background:#f59f00}
h1{font-size:20px;margin:0 0 6px}p{color:#555;margin:6px 0}
.btn{display:block;margin-top:18px;background:#1d3f5c;color:#fff;text-decoration:none;padding:12px;border-radius:10px;font-weight:600}
</style></head>
<body><div class="box">
<div class="icon {{ $ok ? 'ok' : ($bad ? 'bad' : 'wait') }}">{{ $ok ? '✓' : ($bad ? '✕' : '…') }}</div>
<h1>{{ $ok ? 'Payment sofol hoyeche' : ($bad ? 'Payment hoyni' : 'Payment check hocche') }}</h1>
<p>৳ {{ number_format($p->amount, 2) }}@if ($p->trx_id) · TrxID {{ $p->trx_id }}@endif</p>
@if (! $ok && ! $bad)<p>Taka kete thakle kichukkhon pore app e status dekho, na hole support e jogajog koro.</p>@endif
<a class="btn" href="{{ $link }}">App e fire jao</a>
</div></body></html>
