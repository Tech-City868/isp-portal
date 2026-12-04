@extends('layouts.admin')

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h3 class="mb-0">Online Clients Monitoring</h3>
            <small class="text-muted">Live sessions, Client Ping, Re-Check & Traffic Monitoring</small>
        </div>
        <a href="{{ route('online.index') }}" class="btn btn-outline-secondary btn-sm">Refresh List</a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    {{-- Summary Cards --}}
    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="text-muted small">Total Users</div>
                    <div class="fs-3 fw-bold">{{ number_format($totalCustomers) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="text-muted small">Online Users</div>
                    <div class="fs-3 fw-bold text-success">{{ number_format($onlineNow) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="text-muted small">Offline Users</div>
                    <div class="fs-3 fw-bold text-secondary">{{ number_format($offlineCount) }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('online.index') }}" class="card border-0 shadow-sm mb-3">
        <div class="card-body row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small mb-1">Search (PPPoE ID / Name / IP / Phone)</label>
                <input type="text" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="Search client...">
            </div>
            <div class="col-md-4">
                <label class="form-label small mb-1">Router / NAS IP</label>
                <select name="server" class="form-select form-select-sm">
                    <option value="">All Routers</option>
                    @foreach($servers as $srv)
                        <option value="{{ $srv }}" @selected($server === $srv)>{{ $srv }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm">Apply Filter</button>
                <a href="{{ route('online.index') }}" class="btn btn-light border btn-sm">Clear</a>
            </div>
        </div>
    </form>

    {{-- Online Clients Table --}}
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Customer</th>
                        <th>PPPoE ID</th>
                        <th>IP Address</th>
                        <th>Router</th>
                        <th>Uptime</th>
                        <th>Download</th>
                        <th>Upload</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sessions as $s)
                        @php
                            $sec = (int) ($s->up_sec ?? 0);
                            $d = intdiv($sec, 86400);
                            $h = intdiv($sec % 86400, 3600);
                            $m = intdiv($sec % 3600, 60);
                            $rm = $sec % 60;
                            $uptimeStr = ($d > 0 ? "{$d}d " : "") . "{$h}h {$m}m {$rm}s";
                            $dlGb = number_format(($s->acctoutputoctets ?? 0) / 1073741824, 2) . ' GB';
                            $ulGb = number_format(($s->acctinputoctets ?? 0) / 1073741824, 2) . ' GB';
                        @endphp
                        <tr data-username="{{ $s->username }}">
                            <td>
                                <div class="fw-semibold">{{ $s->name ?: $s->username }}</div>
                                @if($s->phone)<div class="small text-muted">{{ $s->phone }}</div>@endif
                            </td>
                            <td><code>{{ $s->username }}</code></td>
                            <td>{{ $s->framedipaddress ?: '-' }}</td>
                            <td>{{ $s->nasipaddress ?: '-' }}</td>
                            <td class="col-uptime">{{ $uptimeStr }}</td>
                            <td class="col-dl">{{ $dlGb }}</td>
                            <td class="col-ul">{{ $ulGb }}</td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-outline-primary btn-ping"
                                        data-client="{{ $s->name ?: $s->username }}"
                                        data-host="{{ $s->framedipaddress }}"
                                        data-server="{{ $s->nasipaddress }}">
                                        Client Ping
                                    </button>
                                    <button type="button" class="btn btn-outline-success btn-recheck"
                                        data-username="{{ $s->username }}">
                                        Re-Check
                                    </button>
                                    <button type="button" class="btn btn-outline-info btn-traffic"
                                        data-username="{{ $s->username }}">
                                        Live Traffic
                                    </button>
                                    <form method="POST" action="{{ route('online.disconnect') }}" class="d-inline" onsubmit="return confirm('Disconnect {{ $s->username }}?')">
                                        @csrf
                                        <input type="hidden" name="username" value="{{ $s->username }}">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Disconnect</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">Ekhon kono online user nai.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($sessions->hasPages())
            <div class="card-footer">{{ $sessions->links() }}</div>
        @endif
    </div>
</div>

{{-- Ping Modal --}}
<div class="modal fade" id="pingModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title mb-0" id="pingModalTitle">Ping result</h5>
                    <small class="text-muted" id="pingModalSub">Last 20 pings from the router</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="pingModalBody"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

{{-- Live Traffic Modal --}}
<div class="modal fade" id="trafficModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title mb-0">Clients Traffic Monitoring</h5>
                    <small class="text-muted">Monitoring Online Clients Traffic</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="trafficModalBody"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
    const pingModalEl = document.getElementById('pingModal');
    const pingModal = window.bootstrap ? new window.bootstrap.Modal(pingModalEl) : null;
    const trafficModalEl = document.getElementById('trafficModal');
    const trafficModal = window.bootstrap ? new window.bootstrap.Modal(trafficModalEl) : null;
    let trafficTimer = null;
    let series = [];
    let viewMode = 'networks';
    let currentUsername = '';

    function openModal(el, instance) {
        if (instance) { instance.show(); return; }
        el.classList.add('show'); el.style.display = 'block';
    }
    function closeModal(el, instance) {
        if (instance) { instance.hide(); return; }
        el.classList.remove('show'); el.style.display = 'none';
    }
    document.querySelectorAll('[data-bs-dismiss="modal"]').forEach(btn => {
        btn.addEventListener('click', () => {
            const modal = btn.closest('.modal');
            if (modal === pingModalEl) closeModal(pingModalEl, pingModal);
            if (modal === trafficModalEl) {
                clearInterval(trafficTimer);
                closeModal(trafficModalEl, trafficModal);
            }
        });
    });

    function renderTrafficChart(points) {
        if (!points.length) return '<div class="text-muted small py-4 text-center">Collecting samples...</div>';
        const w = 860, h = 210, padL = 44, padR = 16, padT = 14, padB = 26;
        const plotW = w - padL - padR;
        const plotH = h - padT - padB;
        const maxVal = Math.max(100, ...points.flatMap(p => [p.dl, p.ul]));

        const toX = (i) => padL + (points.length === 1 ? plotW / 2 : (i / (points.length - 1)) * plotW);
        const toY = (v) => padT + plotH - (Math.min(v, maxVal) / maxVal) * plotH;

        const dlCoords = points.map((p, i) => `${toX(i)},${toY(p.dl)}`);
        const ulCoords = points.map((p, i) => `${toX(i)},${toY(p.ul)}`);
        const dlArea = `${padL},${padT + plotH} ${dlCoords.join(' ')} ${toX(points.length - 1)},${padT + plotH}`;

        const gridLines = [0, 0.25, 0.5, 0.75, 1].map(ratio => {
            const y = padT + plotH * (1 - ratio);
            const label = Math.round(maxVal * ratio);
            return `<line x1="${padL}" y1="${y}" x2="${w - padR}" y2="${y}" stroke="#e9ecef" stroke-width="1"/>
                    <text x="${padL - 6}" y="${y + 4}" text-anchor="end" font-size="10" fill="#6c757d">${label}</text>`;
        }).join('');

        const xLabels = points.filter((_, i) => i % Math.max(1, Math.floor(points.length / 6)) === 0 || i === points.length - 1)
            .map((p, _, arr) => {
                const idx = points.indexOf(p);
                return `<text x="${toX(idx)}" y="${h - 6}" text-anchor="middle" font-size="10" fill="#6c757d">${p.time}</text>`;
            }).join('');

        return `
            <svg viewBox="0 0 ${w} ${h}" class="w-100" style="max-height:240px;">
                ${gridLines}
                <polygon points="${dlArea}" fill="rgba(54, 162, 235, 0.22)"/>
                <polyline fill="none" stroke="#2f6fed" stroke-width="2.2" points="${dlCoords.join(' ')}"/>
                <polyline fill="none" stroke="#e05252" stroke-width="2" points="${ulCoords.join(' ')}"/>
                ${xLabels}
            </svg>`;
    }

    // Client Ping
    document.querySelectorAll('.btn-ping').forEach(btn => {
        btn.addEventListener('click', async () => {
            const host = btn.dataset.host;
            const client = btn.dataset.client;
            const server = btn.dataset.server;
            if (!host) { alert('IP Address unavailable for ping.'); return; }

            document.getElementById('pingModalTitle').textContent = 'Pinging client...';
            document.getElementById('pingModalSub').textContent = 'Last 20 pings from the MikroTik router';
            document.getElementById('pingModalBody').innerHTML = `
                <div class="text-center py-4">
                    <div class="spinner-border text-primary mb-2" role="status"></div>
                    <div class="fw-semibold">Pinging client...</div>
                    <small class="text-muted">Waiting for the router to finish 20 pings...</small>
                </div>`;
            openModal(pingModalEl, pingModal);

            try {
                const res = await fetch("{{ route('online.ping') }}", {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    body: JSON.stringify({ host, client, server, count: 20 })
                });
                const json = await res.json();
                const d = json.data;
                const bars = (d.samples || []).map(v => {
                    if (v === null) return `<span class="badge bg-danger" title="Lost">X</span>`;
                    const h = Math.max(8, Math.min(44, Math.round(v * 2)));
                    const cls = v > 100 ? 'bg-warning' : 'bg-success';
                    return `<span class="d-inline-block rounded ${cls}" style="width:14px;height:${h}px;" title="${v} ms"></span>`;
                }).join(' ');

                document.getElementById('pingModalTitle').textContent = 'Ping result';
                document.getElementById('pingModalSub').textContent = `Last ${d.sent} pings from ${d.server}`;
                document.getElementById('pingModalBody').innerHTML = `
                    <div class="alert ${d.healthy ? 'alert-success' : 'alert-warning'} mb-3">
                        <strong>${d.healthy ? 'Healthy connection' : 'Packet loss / high latency'}</strong> —
                        ${d.healthy ? 'No packet loss' : d.packet_loss_pct + '% packet loss'}, average ${d.avg_rtt_ms ?? '-'} ms
                    </div>
                    <div class="row g-2 mb-3 small">
                        <div class="col-md-4"><strong>CLIENT:</strong> ${d.client}</div>
                        <div class="col-md-4"><strong>HOST:</strong> ${d.host}</div>
                        <div class="col-md-4"><strong>SERVER:</strong> ${d.server}</div>
                    </div>
                    <div class="row g-2 text-center mb-3">
                        <div class="col-3"><div class="border rounded p-2"><div class="small text-muted">PACKET LOSS</div><div class="fw-bold">${d.packet_loss_pct}%</div></div></div>
                        <div class="col-3"><div class="border rounded p-2"><div class="small text-muted">RECEIVED</div><div class="fw-bold">${d.received} / ${d.sent}</div></div></div>
                        <div class="col-3"><div class="border rounded p-2"><div class="small text-muted">AVG RTT</div><div class="fw-bold">${d.avg_rtt_ms ?? '-'} ms</div></div></div>
                        <div class="col-3"><div class="border rounded p-2"><div class="small text-muted">MIN / MAX</div><div class="fw-bold">${d.min_rtt_ms ?? '-'} / ${d.max_rtt_ms ?? '-'} ms</div></div></div>
                    </div>
                    <div class="border rounded p-3 d-flex align-items-end gap-1 flex-wrap">${bars}</div>
                `;
            } catch (err) {
                document.getElementById('pingModalBody').innerHTML = `<div class="alert alert-danger">Ping failed: ${err.message}</div>`;
            }
        });
    });

    // Re-Check
    document.querySelectorAll('.btn-recheck').forEach(btn => {
        btn.addEventListener('click', async () => {
            const username = btn.dataset.username;
            btn.disabled = true;
            try {
                const res = await fetch("{{ route('online.recheck') }}", {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    body: JSON.stringify({ username })
                });
                const json = await res.json();
                const row = document.querySelector(`tr[data-username="${CSS.escape(username)}"]`);
                if (json.online && json.data && row) {
                    const sec = Number(json.data.up_sec || 0);
                    const d = Math.floor(sec / 86400), h = Math.floor((sec % 86400) / 3600), m = Math.floor((sec % 3600) / 60), s = sec % 60;
                    row.querySelector('.col-uptime').textContent = `${d > 0 ? d + 'd ' : ''}${h}h ${m}m ${s}s`;
                    row.querySelector('.col-dl').textContent = ((json.data.acctoutputoctets || 0) / 1073741824).toFixed(2) + ' GB';
                    row.querySelector('.col-ul').textContent = ((json.data.acctinputoctets || 0) / 1073741824).toFixed(2) + ' GB';
                }
            } finally {
                btn.disabled = false;
            }
        });
    });

    // Live Traffic
    document.querySelectorAll('.btn-traffic').forEach(btn => {
        btn.addEventListener('click', async () => {
            currentUsername = btn.dataset.username;
            series = [];
            viewMode = 'networks';
            clearInterval(trafficTimer);
            openModal(trafficModalEl, trafficModal);

            const loadTraffic = async () => {
                const res = await fetch(`{{ route('online.traffic') }}?username=${encodeURIComponent(currentUsername)}`);
                if (!res.ok) return;
                const { data: t } = await res.json();
                series.push({
                    time: t.sample.time,
                    dl: Number(t.sample.download_kbps || 0),
                    ul: Number(t.sample.upload_kbps || 0),
                });
                if (series.length > 25) series.shift();

                const sec = Number(t.uptime_seconds || 0);
                const d = Math.floor(sec / 86400), h = Math.floor((sec % 86400) / 3600), m = Math.floor((sec % 3600) / 60), s = sec % 60;
                const conns = t.connections || [];

                const rowsHtml = conns.map((c, idx) => `
                    <tr>
                        <td>${idx + 1}</td>
                        <td>
                            <span class="badge bg-light text-dark border me-1">${c.as_number}</span>
                            <strong>${c.network}</strong> <small class="text-muted">${c.region || ''}</small>
                            ${viewMode === 'ips' ? `<div class="small mt-1"><span class="badge bg-white text-dark border">${c.remote_ip}</span> <span class="text-primary">↓ ${c.download_kbps} Kbps</span> <span class="text-danger">↑ ${c.upload_kbps} Kbps</span></div>` : ''}
                            <div class="small text-muted">BGP prefixes: ${c.bgp_prefix || '-'}</div>
                        </td>
                        <td><span class="badge bg-light text-dark border">${c.ip_count || 1} IP</span></td>
                        <td>${c.download_kbps} Kbps</td>
                        <td>${c.upload_kbps} Kbps</td>
                        <td style="width:140px;">
                            <div class="progress" style="height:6px;">
                                <div class="progress-bar bg-success" style="width:${c.share_pct || 0}%"></div>
                            </div>
                            <small class="text-muted">${c.share_pct || 0}%</small>
                        </td>
                    </tr>`).join('');

                document.getElementById('trafficModalBody').innerHTML = `
                    <div class="card mb-3">
                        <div class="card-header py-2 fw-semibold">Connectivity Information</div>
                        <div class="card-body row g-2 small">
                            <div class="col-md-3"><label class="text-muted">CLIENT NAME</label><div class="form-control form-control-sm bg-light">${t.client_name}</div></div>
                            <div class="col-md-3"><label class="text-muted">CLIENT CODE</label><div class="form-control form-control-sm bg-light">${t.client_code}</div></div>
                            <div class="col-md-3"><label class="text-muted">USERNAME(ID/IP)</label><div class="form-control form-control-sm bg-light">${t.username} (${t.ip_address || '-'})</div></div>
                            <div class="col-md-3"><label class="text-muted">MOBILE NUMBER</label><div class="form-control form-control-sm bg-light">${t.phone || '-'}</div></div>
                            <div class="col-md-4"><label class="text-muted">UPTIME</label><div class="form-control form-control-sm bg-light">${d > 0 ? d + 'd ' : ''}${h}h ${m}m ${s}s</div></div>
                            <div class="col-md-4"><label class="text-muted">DOWNLOADED DATA</label><div class="form-control form-control-sm bg-light">${(t.download_bytes / 1073741824).toFixed(2)} GB</div></div>
                            <div class="col-md-4"><label class="text-muted">UPLOADED DATA</label><div class="form-control form-control-sm bg-light">${(t.upload_bytes / 1073741824).toFixed(2)} GB</div></div>
                        </div>
                    </div>

                    <div class="card mb-3">
                        <div class="card-header py-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <span class="fw-semibold">Live Traffic Monitoring (RealTime Graph)</span>
                            <div class="small">
                                <span class="badge bg-primary">Download: ${t.sample.download_kbps} Kbps</span>
                                <span class="badge bg-danger">Upload: ${t.sample.upload_kbps} Kbps</span>
                            </div>
                        </div>
                        <div class="card-body">${renderTrafficChart(series)}</div>
                    </div>

                    <div class="card">
                        <div class="card-header py-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <span class="fw-semibold">Live Connection IP List</span>
                            <div class="d-flex align-items-center gap-2 flex-wrap small">
                                <span class="badge bg-light text-dark border">Client IP: ${t.ip_address || '-'}</span>
                                <span class="badge bg-light text-dark border">Interface: ${t.interface || '-'}</span>
                                <span class="badge bg-light text-dark border">Networks: ${t.networks_count ?? 1}</span>
                                <span class="badge bg-light text-dark border">Remote IPs: ${t.remote_ips_count ?? 1}</span>
                                <button type="button" class="btn btn-outline-secondary btn-sm py-0" id="btnToggleView">${viewMode === 'networks' ? 'Show IPs' : 'Networks'}</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm py-0" id="btnCopyAsns">Copy ASNs</button>
                                <button type="button" class="btn btn-dark btn-sm py-0" id="btnRefreshTraffic">Refresh</button>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr><th>#</th><th>Network (AS)</th><th>IPs</th><th>Peak Download</th><th>Peak Upload</th><th>Share</th></tr>
                                </thead>
                                <tbody>${rowsHtml}</tbody>
                            </table>
                        </div>
                    </div>
                `;

                document.getElementById('btnToggleView')?.addEventListener('click', () => {
                    viewMode = viewMode === 'networks' ? 'ips' : 'networks';
                    loadTraffic();
                });
                document.getElementById('btnCopyAsns')?.addEventListener('click', () => {
                    const text = conns.map(c => c.as_number).join(', ');
                    navigator.clipboard?.writeText(text);
                });
                document.getElementById('btnRefreshTraffic')?.addEventListener('click', loadTraffic);
            };

            await loadTraffic();
            trafficTimer = setInterval(loadTraffic, 3000);
        });
    });
});
</script>
@endsection
