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
            <div class="modal-body" id="pingModalBody">
                <div class="text-center py-4">
                    <div class="spinner-border text-primary mb-2" role="status"></div>
                    <div class="fw-semibold">Pinging client...</div>
                    <small class="text-muted">Waiting for pings to finish...</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

{{-- Live Traffic Modal --}}
<div class="modal fade" id="trafficModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title mb-0">Clients Traffic Monitoring</h5>
                    <small class="text-muted">Connectivity Information & Live Traffic</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="trafficModalBody">
                <div class="text-center py-4 text-muted">Loading traffic data...</div>
            </div>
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

    document.querySelectorAll('.btn-ping').forEach(btn => {
        btn.addEventListener('click', async () => {
            const host = btn.dataset.host;
            const client = btn.dataset.client;
            const server = btn.dataset.server;
            if (!host) { alert('IP Address unavailable for ping.'); return; }

            document.getElementById('pingModalTitle').textContent = 'Pinging client...';
            document.getElementById('pingModalSub').textContent = 'Last 20 pings from the router';
            document.getElementById('pingModalBody').innerHTML = `
                <div class="text-center py-4">
                    <div class="spinner-border text-primary mb-2" role="status"></div>
                    <div class="fw-semibold">Pinging client...</div>
                    <small class="text-muted">Waiting for 20 pings to finish...</small>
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
                document.getElementById('pingModalBody').innerHTML = `
                    <div class="alert ${d.healthy ? 'alert-success' : 'alert-warning'} mb-3">
                        <strong>${d.healthy ? 'Healthy connection' : 'Packet loss / high latency'}</strong> —
                        ${d.packet_loss_pct}% packet loss, average ${d.avg_rtt_ms ?? '-'} ms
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

    document.querySelectorAll('.btn-traffic').forEach(btn => {
        btn.addEventListener('click', async () => {
            const username = btn.dataset.username;
            clearInterval(trafficTimer);
            openModal(trafficModalEl, trafficModal);

            const loadTraffic = async () => {
                const res = await fetch(`{{ route('online.traffic') }}?username=${encodeURIComponent(username)}`);
                if (!res.ok) return;
                const { data: t } = await res.json();
                const sec = Number(t.uptime_seconds || 0);
                const d = Math.floor(sec / 86400), h = Math.floor((sec % 86400) / 3600), m = Math.floor((sec % 3600) / 60), s = sec % 60;

                document.getElementById('trafficModalBody').innerHTML = `
                    <div class="row g-2 mb-3 small">
                        <div class="col-md-3"><strong>CLIENT NAME:</strong><div class="form-control form-control-sm bg-light">${t.client_name}</div></div>
                        <div class="col-md-3"><strong>USERNAME (IP):</strong><div class="form-control form-control-sm bg-light">${t.username} (${t.ip_address || '-'})</div></div>
                        <div class="col-md-3"><strong>ROUTER:</strong><div class="form-control form-control-sm bg-light">${t.router || '-'}</div></div>
                        <div class="col-md-3"><strong>MOBILE:</strong><div class="form-control form-control-sm bg-light">${t.phone || '-'}</div></div>
                        <div class="col-md-4"><strong>UPTIME:</strong><div class="form-control form-control-sm bg-light">${d > 0 ? d + 'd ' : ''}${h}h ${m}m ${s}s</div></div>
                        <div class="col-md-4"><strong>DOWNLOADED DATA:</strong><div class="form-control form-control-sm bg-light">${(t.download_bytes / 1073741824).toFixed(2)} GB</div></div>
                        <div class="col-md-4"><strong>UPLOADED DATA:</strong><div class="form-control form-control-sm bg-light">${(t.upload_bytes / 1073741824).toFixed(2)} GB</div></div>
                    </div>
                    <div class="border rounded p-3 mb-3">
                        <div class="fw-semibold mb-1">Live Traffic Sample (${t.sample.time})</div>
                        <div>Download: <span class="badge bg-primary">${t.sample.download_kbps} Kbps</span> | Upload: <span class="badge bg-danger">${t.sample.upload_kbps} Kbps</span></div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="table-light"><tr><th>Network / Session</th><th>IP</th><th>Download</th><th>Upload</th></tr></thead>
                            <tbody>
                                ${(t.connections || []).map(c => `<tr><td>${c.network}</td><td>${c.remote_ip}</td><td>${c.download_kbps} Kbps</td><td>${c.upload_kbps} Kbps</td></tr>`).join('')}
                            </tbody>
                        </table>
                    </div>
                `;
            };

            await loadTraffic();
            trafficTimer = setInterval(loadTraffic, 3000);
        });
    });
});
</script>
@endsection
