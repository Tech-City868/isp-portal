@extends('layouts.admin')

@section('title', 'Online Clients Monitoring')

@push('styles')
<style>
  .mon-shell {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    overflow: hidden;
  }
  .mon-topbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 12px 16px;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
  }
  .mon-tabs {
    display: inline-flex;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    overflow: hidden;
    background: #ffffff;
  }
  .mon-tab-btn {
    border: 0;
    background: transparent;
    color: #334155;
    font-size: 13px;
    font-weight: 600;
    padding: 6px 14px;
    cursor: pointer;
    transition: all .15s ease;
  }
  .mon-tab-btn.active {
    background: #0f3d6e;
    color: #ffffff;
  }
  .mon-controls {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
  }
  .mon-pill-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #1e293b;
    font-size: 12.5px;
    font-weight: 600;
    padding: 6px 12px;
    border-radius: 6px;
    cursor: pointer;
  }
  .mon-pill-btn.primary {
    background: #0f3d6e;
    border-color: #0f3d6e;
    color: #ffffff;
  }
  .mon-pill-btn:hover {
    filter: brightness(0.97);
  }
  .mon-switch {
    position: relative;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    cursor: pointer;
    user-select: none;
    font-size: 12.5px;
    font-weight: 600;
    color: #1e293b;
    padding: 4px 8px;
    border-radius: 6px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
  }
  .mon-switch input {
    display: none;
  }
  .mon-switch-track {
    width: 34px;
    height: 18px;
    background: #cbd5e1;
    border-radius: 999px;
    position: relative;
    transition: background .2s ease;
  }
  .mon-switch input:checked + .mon-switch-track {
    background: #16a34a;
  }
  .mon-switch-thumb {
    width: 14px;
    height: 14px;
    background: #ffffff;
    border-radius: 50%;
    position: absolute;
    top: 2px;
    left: 2px;
    transition: transform .2s ease;
    box-shadow: 0 1px 2px rgba(0,0,0,.2);
  }
  .mon-switch input:checked + .mon-switch-track .mon-switch-thumb {
    transform: translateX(16px);
  }
  .mon-table-wrap {
    width: 100%;
    overflow-x: auto;
  }
  .mon-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
  }
  .mon-table thead th {
    background: #224b76;
    color: #ffffff;
    font-weight: 600;
    text-align: left;
    padding: 9px 12px;
    white-space: nowrap;
    border-bottom: 1px solid #1a3b5d;
  }
  .mon-table tbody td {
    padding: 9px 12px;
    border-bottom: 1px solid #eef2f6;
    vertical-align: middle;
    color: #1e293b;
    white-space: nowrap;
  }
  .mon-table tbody tr:hover {
    background: #f8fafc;
  }
  .asn-badge {
    display: inline-block;
    background: #e2e8f0;
    color: #0f172a;
    font-weight: 700;
    font-size: 11px;
    padding: 2px 7px;
    border-radius: 4px;
    margin-right: 6px;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
  }
  .region-tag {
    color: #64748b;
    font-size: 11.5px;
    font-weight: 600;
    margin-left: 4px;
  }
  .ip-count-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    padding: 3px 9px;
    font-size: 12px;
    font-weight: 600;
    color: #0f3d6e;
    cursor: pointer;
  }
  .ip-count-btn:hover {
    background: #eff6ff;
    border-color: #3b82f6;
  }
  .rate-cell {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    min-width: 115px;
  }
  .rate-bar-dl {
    height: 4px;
    min-width: 4px;
    max-width: 40px;
    width: 24px;
    border-radius: 3px;
    background: #4f46e5;
    flex-shrink: 0;
    transition: width .2s ease;
  }
  .rate-bar-ul {
    height: 4px;
    min-width: 4px;
    max-width: 40px;
    width: 24px;
    border-radius: 3px;
    background: #f43f5e;
    flex-shrink: 0;
    transition: width .2s ease;
  }
  .share-wrap {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    min-width: 110px;
  }
  .share-bar-bg {
    width: 56px;
    height: 5px;
    background: #e2e8f0;
    border-radius: 4px;
    overflow: hidden;
  }
  .share-bar-fill {
    height: 100%;
    background: #16a34a;
    border-radius: 4px;
  }
  .mon-footer {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 10px 16px;
    background: #f8fafc;
    border-top: 1px solid #e2e8f0;
    font-size: 12px;
    color: #475569;
  }
  .mon-legend {
    display: inline-flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 14px;
  }
  .mon-legend span {
    display: inline-flex;
    align-items: center;
    gap: 5px;
  }
  .dot-dl { width: 8px; height: 8px; border-radius: 2px; background: #4f46e5; display: inline-block; }
  .dot-ul { width: 8px; height: 8px; border-radius: 2px; background: #f43f5e; display: inline-block; }
  .dot-sh { width: 8px; height: 8px; border-radius: 2px; background: #16a34a; display: inline-block; }
  .ip-drawer {
    margin-top: 10px;
    padding: 10px 14px;
    background: #f1f5f9;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 12.5px;
  }
  .ping-bars {
    display: flex;
    align-items: flex-end;
    gap: 4px;
    height: 46px;
    padding: 8px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
  }
  .ping-bar {
    flex: 1;
    min-width: 6px;
    border-radius: 3px 3px 0 0;
    background: #16a34a;
  }
  .ping-bar.loss {
    height: 100% !important;
    background: #dc2626;
  }
</style>
@endpush

@section('content')
<div class="container-fluid py-3">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
      <h4 class="mb-0 fw-bold">Online Clients Monitoring</h4>
      <small class="text-muted">Live PPPoE sessions, MikroTik ping diagnostics &amp; real-time AS / IP traffic breakdown</small>
    </div>
    <div class="d-flex align-items-center gap-2">
      <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2">
        Online: <strong id="hdrOnlineCount">{{ $onlineNow }}</strong>
      </span>
      <span class="badge bg-secondary-subtle text-secondary border px-3 py-2">
        Total: <strong>{{ $totalCustomers }}</strong>
      </span>
      <span class="badge bg-light text-dark border px-3 py-2">
        Offline: <strong>{{ $offlineCount }}</strong>
      </span>
    </div>
  </div>

  <form method="GET" action="{{ route('online.index') }}" class="card border-0 shadow-sm mb-3">
    <div class="card-body py-2">
      <div class="row g-2 align-items-center">
        <div class="col-md-4">
          <input type="text" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="Search username, IP, name, phone...">
        </div>
        <div class="col-md-3">
          <select name="server" class="form-select form-select-sm">
            <option value="">All Routers / NAS</option>
            @foreach($servers as $srvIp)
              <option value="{{ $srvIp }}" @selected($server === $srvIp)>{{ $srvIp }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-2">
          <select name="status" class="form-select form-select-sm">
            <option value="">All Active</option>
            <option value="connected" @selected($status === 'connected')>Connected IP</option>
          </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
          <button type="submit" class="btn btn-sm btn-primary flex-fill">Filter</button>
          <a href="{{ route('online.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
        </div>
      </div>
    </div>
  </form>

  <div class="card border-0 shadow-sm">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>#</th>
            <th>Client / Username</th>
            <th>IP Address</th>
            <th>Router / NAS</th>
            <th>Uptime</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse($sessions as $idx => $s)
            @php
              $sec = (int) ($s->up_sec ?? 0);
              $hrs = floor($sec / 3600);
              $mins = floor(($sec % 3600) / 60);
              $remSec = $sec % 60;
              $uptimeFmt = $hrs > 0 ? "{$hrs}h {$mins}m {$remSec}s" : ($mins > 0 ? "{$mins}m {$remSec}s" : "{$remSec}s");
            @endphp
            <tr data-username="{{ $s->username }}" data-ip="{{ $s->framedipaddress }}" data-router="{{ $s->nasipaddress }}" data-client="{{ $s->name ?? $s->username }}">
              <td>{{ $sessions->firstItem() + $idx }}</td>
              <td>
                <div class="fw-semibold">{{ $s->name ?? $s->username }}</div>
                <div class="small text-muted">
                  <code>{{ $s->username }}</code>
                  @if(!empty($s->phone)) · {{ $s->phone }} @endif
                </div>
              </td>
              <td><code>{{ $s->framedipaddress ?: '-' }}</code></td>
              <td><code>{{ $s->nasipaddress ?: '-' }}</code></td>
              <td>{{ $uptimeFmt }}</td>
              <td class="text-end">
                <div class="btn-group btn-group-sm">
                  <button type="button" class="btn btn-outline-info btn-traffic-inspect"
                    data-username="{{ $s->username }}"
                    data-client="{{ $s->name ?? $s->username }}"
                    data-ip="{{ $s->framedipaddress }}"
                    data-router="{{ $s->nasipaddress }}">
                    Live Traffic
                  </button>
                  <button type="button" class="btn btn-outline-primary btn-ping-inspect"
                    data-username="{{ $s->username }}"
                    data-client="{{ $s->name ?? $s->username }}"
                    data-ip="{{ $s->framedipaddress }}"
                    data-router="{{ $s->nasipaddress }}">
                    Ping
                  </button>
                  <button type="button" class="btn btn-outline-secondary btn-recheck-row"
                    data-username="{{ $s->username }}">
                    Re-Check
                  </button>
                  <form method="POST" action="{{ route('online.disconnect') }}" class="d-inline" onsubmit="return confirm('Disconnect {{ $s->username }}?');">
                    @csrf
                    <input type="hidden" name="username" value="{{ $s->username }}">
                    <button type="submit" class="btn btn-outline-danger">Kick</button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="text-center py-4 text-muted">No active PPPoE sessions found.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <div class="card-footer bg-white">
      {{ $sessions->links() }}
    </div>
  </div>
</div>

{{-- Live Traffic + Networks / IPs Modal --}}
<div class="modal fade" id="trafficModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <div>
          <h5 class="modal-title mb-0" id="tmTitle">Live Traffic Monitor</h5>
          <small class="text-muted" id="tmSubtitle">-</small>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="row g-2 mb-3">
          <div class="col-sm-3">
            <div class="p-2 border rounded bg-light">
              <div class="small text-muted">Current Download</div>
              <div class="fw-bold text-primary" id="tmCurDl">0 bps</div>
            </div>
          </div>
          <div class="col-sm-3">
            <div class="p-2 border rounded bg-light">
              <div class="small text-muted">Current Upload</div>
              <div class="fw-bold text-danger" id="tmCurUl">0 bps</div>
            </div>
          </div>
          <div class="col-sm-3">
            <div class="p-2 border rounded bg-light">
              <div class="small text-muted">Total Downloaded</div>
              <div class="fw-bold" id="tmTotDl">0 B</div>
            </div>
          </div>
          <div class="col-sm-3">
            <div class="p-2 border rounded bg-light">
              <div class="small text-muted">Total Uploaded</div>
              <div class="fw-bold" id="tmTotUl">0 B</div>
            </div>
          </div>
        </div>

        <div class="mb-3 p-2 border rounded bg-white">
          <canvas id="tmChart" height="72"></canvas>
        </div>

        <div class="mon-shell">
          <div class="mon-topbar">
            <div class="d-flex flex-wrap align-items-center gap-2">
              <span class="text-success small fw-semibold" id="tmUpdatedAt">● Updated -</span>
              <span id="tmAsnFilterBadge" class="badge bg-info text-dark d-none"></span>
            </div>

            <div class="mon-controls">
              <div class="mon-tabs" role="tablist">
                <button type="button" class="mon-tab-btn active" id="tabNetworksBtn" data-tab="networks">Networks</button>
                <button type="button" class="mon-tab-btn" id="tabIpsBtn" data-tab="ips">IPs</button>
              </div>

              <label class="mon-switch" title="Auto refresh every 3 seconds">
                <input type="checkbox" id="tmAutoRefresh" checked>
                <span class="mon-switch-track"><span class="mon-switch-thumb"></span></span>
                <span>Auto refresh</span>
              </label>

              <button type="button" class="mon-pill-btn" id="tmCopyBtn">
                <span id="tmCopyLabel">Copy ASNs</span>
              </button>

              <button type="button" class="mon-pill-btn primary" id="tmManualRefreshBtn">
                Refresh
              </button>
            </div>
          </div>

          <div class="mon-table-wrap">
            <table class="mon-table" id="tmBreakdownTable">
              <thead id="tmThead"></thead>
              <tbody id="tmTbody"></tbody>
            </table>
          </div>

          <div class="mon-footer">
            <div class="mon-legend">
              <span><i class="dot-dl"></i> Download (to client)</span>
              <span><i class="dot-ul"></i> Upload (from client)</span>
              <span><i class="dot-sh"></i> Share of the client's traffic</span>
            </div>
            <div>3-second MikroTik Torch sample of this client's own IP only. Click <strong>IPs</strong> count to inspect IPs.</div>
          </div>
        </div>

        <div id="tmIpDrawer" class="ip-drawer d-none"></div>
      </div>
    </div>
  </div>
</div>

{{-- MikroTik Ping Diagnostic Modal --}}
<div class="modal fade" id="pingModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <div>
          <h5 class="modal-title mb-0" id="pmTitle">MikroTik Ping Diagnostics</h5>
          <small class="text-muted" id="pmSubtitle">-</small>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
          <div id="pmStats" class="small text-muted">Ready to ping...</div>
          <button type="button" class="btn btn-sm btn-primary" id="pmRunAgainBtn">Run Again</button>
        </div>
        <div class="ping-bars mb-2" id="pmBars"></div>
        <div class="small text-muted font-monospace" id="pmSamples">-</div>
      </div>
    </div>
  </div>
</div>


<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
(function () {
  const csrfToken = document.querySelector("meta[name=\"csrf-token\"]")?.getAttribute("content") || "";
  const pingUrl = @json(route("online.ping"));
  const trafficUrl = @json(route("online.traffic"));
  const recheckUrl = @json(route("online.recheck"));

  let activeTrafficUser = null;
  let trafficTimer = null;
  let activeTab = "networks";
  let selectedAsnFilter = null;
  let latestConnections = [];
  let tmChart = null;
  const chartLabels = [];
  const chartDl = [];
  const chartUl = [];
  let lastPingPayload = null;

  function openModalById(id) {
    const el = document.getElementById(id);
    if (!el) return;
    if (window.bootstrap && typeof window.bootstrap.Modal === "function") {
      window.bootstrap.Modal.getOrCreateInstance(el).show();
      return;
    }
    el.classList.add("show");
    el.style.display = "block";
    el.removeAttribute("aria-hidden");
    el.setAttribute("aria-modal", "true");
    if (!document.getElementById("fallbackBackdrop")) {
      const bd = document.createElement("div");
      bd.id = "fallbackBackdrop";
      bd.className = "modal-backdrop fade show";
      document.body.appendChild(bd);
    }
  }

  function closeModalById(id) {
    const el = document.getElementById(id);
    if (!el) return;
    if (window.bootstrap && typeof window.bootstrap.Modal === "function") {
      const inst = window.bootstrap.Modal.getInstance(el);
      if (inst) { inst.hide(); return; }
    }
    el.classList.remove("show");
    el.style.display = "none";
    el.setAttribute("aria-hidden", "true");
    document.getElementById("fallbackBackdrop")?.remove();
  }

  document.querySelectorAll("[data-bs-dismiss=\"modal\"]").forEach(btn => {
    btn.addEventListener("click", () => {
      const modal = btn.closest(".modal");
      if (modal && modal.id) {
        closeModalById(modal.id);
        if (modal.id === "trafficModal") {
          stopTrafficLoop();
          activeTrafficUser = null;
        }
      }
    });
  });

  function fmtRate(kbps) {
    const valKbps = Number(kbps || 0);
    const bps = valKbps * 1000;
    if (bps < 1000) return `${Math.round(bps)} bps`;
    if (valKbps < 1000) return `${valKbps.toFixed(2)} Kbps`;
    return `${(valKbps / 1000).toFixed(2)} Mbps`;
  }

  function fmtBytes(bytes) {
    const b = Number(bytes || 0);
    if (b < 1024) return `${b} B`;
    if (b < 1048576) return `${(b / 1024).toFixed(1)} KB`;
    if (b < 1073741824) return `${(b / 1048576).toFixed(2)} MB`;
    return `${(b / 1073741824).toFixed(2)} GB`;
  }

  function escapeHtml(str) {
    return String(str ?? "").replace(/[&<>"']/g, m => ({
      "&": "&amp;", "<": "&lt;", ">": "&gt;", "\"": "&quot;", "\x27": "&#39;"
    }[m]));
  }

  function ensureChart() {
    const canvas = document.getElementById("tmChart");
    if (!canvas || typeof Chart === "undefined" || tmChart) return;
    tmChart = new Chart(canvas.getContext("2d"), {
      type: "line",
      data: {
        labels: chartLabels,
        datasets: [
          {
            label: "Download (Kbps)",
            data: chartDl,
            borderColor: "#4f46e5",
            backgroundColor: "rgba(79, 70, 229, 0.12)",
            borderWidth: 2,
            tension: 0.3,
            fill: true,
            pointRadius: 1.5,
          },
          {
            label: "Upload (Kbps)",
            data: chartUl,
            borderColor: "#f43f5e",
            backgroundColor: "rgba(244, 63, 94, 0.08)",
            borderWidth: 2,
            tension: 0.3,
            fill: true,
            pointRadius: 1.5,
          }
        ]
      },
      options: {
        responsive: true,
        animation: false,
        scales: { y: { beginAtZero: true } }
      }
    });
  }

  function renderBreakdown() {
    const thead = document.getElementById("tmThead");
    const tbody = document.getElementById("tmTbody");
    const copyLabel = document.getElementById("tmCopyLabel");
    const badge = document.getElementById("tmAsnFilterBadge");

    if (selectedAsnFilter) {
      badge.classList.remove("d-none");
      badge.innerHTML = `Filtered: <strong>${escapeHtml(selectedAsnFilter)}</strong> <a href="#" id="clearAsnFilterBtn" class="text-dark ms-1 text-decoration-none">×</a>`;
      document.getElementById("clearAsnFilterBtn")?.addEventListener("click", (e) => {
        e.preventDefault();
        selectedAsnFilter = null;
        renderBreakdown();
      });
    } else {
      badge.classList.add("d-none");
      badge.textContent = "";
    }

    if (activeTab === "networks") {
      copyLabel.textContent = "Copy ASNs";
      thead.innerHTML = `
        <tr>
          <th style="width:45px;">#</th>
          <th>Network (AS)</th>
          <th>IPs</th>
          <th>Peak Download</th>
          <th>Peak Upload</th>
          <th>Share</th>
        </tr>
      `;
      const rows = selectedAsnFilter
        ? latestConnections.filter(c => c.as_number === selectedAsnFilter)
        : latestConnections;

      if (!rows.length) {
        tbody.innerHTML = `<tr><td colspan="6" class="text-center text-muted py-3">No active AS connections captured yet.</td></tr>`;
        return;
      }

      const maxDl = Math.max(1, ...rows.map(r => Number(r.download_kbps || 0)));
      const maxUl = Math.max(1, ...rows.map(r => Number(r.upload_kbps || 0)));

      tbody.innerHTML = rows.map((c, idx) => {
        const share = Number(c.share_pct ?? 0);
        const ipCnt = Number(c.ip_count ?? (c.ips ? c.ips.length : 1));
        const dlW = Number(c.download_kbps || 0) > 0 ? Math.max(6, Math.round((Number(c.download_kbps || 0) / maxDl) * 40)) : 4;
        const ulW = Number(c.upload_kbps || 0) > 0 ? Math.max(6, Math.round((Number(c.upload_kbps || 0) / maxUl) * 40)) : 4;
        return `
          <tr>
            <td>${idx + 1}</td>
            <td>
              <span class="asn-badge">${escapeHtml(c.as_number)}</span>
              <span class="fw-semibold">${escapeHtml(c.network)}</span>
              <span class="region-tag">${escapeHtml(c.region || "")}</span>
            </td>
            <td>
              <button type="button" class="ip-count-btn btn-inspect-as-ips" data-asn="${escapeHtml(c.as_number)}">
                &gt; ${ipCnt} ${ipCnt === 1 ? "IP" : "IPs"}
              </button>
            </td>
            <td><span class="rate-cell"><span class="rate-bar-dl" style="width:${dlW}px;"></span><span>${fmtRate(c.download_kbps)}</span></span></td>
            <td><span class="rate-cell"><span class="rate-bar-ul" style="width:${ulW}px;"></span><span>${fmtRate(c.upload_kbps)}</span></span></td>
            <td>
              <span class="share-wrap">
                <span class="share-bar-bg"><span class="share-bar-fill" style="width:${Math.min(100, Math.max(0, share))}%;"></span></span>
                <span>${share.toFixed(1)}%</span>
              </span>
            </td>
          </tr>
        `;
      }).join("");

      tbody.querySelectorAll(".btn-inspect-as-ips").forEach(btn => {
        btn.addEventListener("click", () => {
          const asn = btn.getAttribute("data-asn");
          const found = latestConnections.find(x => x.as_number === asn);
          const drawer = document.getElementById("tmIpDrawer");
          const ips = found?.ips || [];
          drawer.classList.remove("d-none");
          drawer.innerHTML = `
            <div class="d-flex justify-content-between align-items-center mb-1">
              <strong>${escapeHtml(asn)} — ${escapeHtml(found?.network || "")} (${ips.length} IPs)</strong>
              <button type="button" class="btn btn-sm btn-link p-0" id="jumpToIpsTabBtn">Open in IPs tab →</button>
            </div>
            <div class="d-flex flex-wrap gap-1">
              ${ips.map(ip => `<code class="px-2 py-1 bg-white border rounded">${escapeHtml(ipStr(ip))}</code>`).join("")}
            </div>
          `;
          document.getElementById("jumpToIpsTabBtn")?.addEventListener("click", (e) => {
            e.preventDefault();
            selectedAsnFilter = asn;
            switchTab("ips");
          });
        });
      });
    } else {
      copyLabel.textContent = "Copy IPs";
      thead.innerHTML = `
        <tr>
          <th style="width:45px;">#</th>
          <th>Remote IP</th>
          <th>Network (AS)</th>
          <th>BGP Prefix</th>
          <th>Peak Download</th>
          <th>Peak Upload</th>
        </tr>
      `;
      const flatIps = [];
      latestConnections.forEach(c => {
        if (selectedAsnFilter && c.as_number !== selectedAsnFilter) return;
        if (Array.isArray(c.ip_details) && c.ip_details.length) {
          c.ip_details.forEach(d => flatIps.push(d));
        } else if (Array.isArray(c.ips)) {
          c.ips.forEach(ip => flatIps.push({
            ip,
            as_number: c.as_number,
            network: c.network,
            region: c.region,
            bgp_prefix: c.bgp_prefix,
            download_kbps: c.download_kbps,
            upload_kbps: c.upload_kbps,
          }));
        }
      });

      if (!flatIps.length) {
        tbody.innerHTML = `<tr><td colspan="6" class="text-center text-muted py-3">No remote IPs found for current filter.</td></tr>`;
        return;
      }

      const maxIpDl = Math.max(1, ...flatIps.map(r => Number(r.download_kbps || 0)));
      const maxIpUl = Math.max(1, ...flatIps.map(r => Number(r.upload_kbps || 0)));

      tbody.innerHTML = flatIps.map((item, idx) => {
        const dlW = Number(item.download_kbps || 0) > 0 ? Math.max(6, Math.round((Number(item.download_kbps || 0) / maxIpDl) * 40)) : 4;
        const ulW = Number(item.upload_kbps || 0) > 0 ? Math.max(6, Math.round((Number(item.upload_kbps || 0) / maxIpUl) * 40)) : 4;
        return `
          <tr>
            <td>${idx + 1}</td>
            <td class="fw-semibold text-dark">${escapeHtml(item.ip)}</td>
            <td>
              <span class="asn-badge">${escapeHtml(item.as_number)}</span>
              <span class="fw-semibold">${escapeHtml(item.network)}</span>
              <span class="region-tag">${escapeHtml(item.region || "")}</span>
            </td>
            <td class="text-muted">${escapeHtml(item.bgp_prefix || "-")}</td>
            <td><span class="rate-cell"><span class="rate-bar-dl" style="width:${dlW}px;"></span><span>${fmtRate(item.download_kbps)}</span></span></td>
            <td><span class="rate-cell"><span class="rate-bar-ul" style="width:${ulW}px;"></span><span>${fmtRate(item.upload_kbps)}</span></span></td>
          </tr>
        `;
      }).join("");
    }
  }

  function switchTab(tab) {
    activeTab = tab;
    document.getElementById("tabNetworksBtn").classList.toggle("active", tab === "networks");
    document.getElementById("tabIpsBtn").classList.toggle("active", tab === "ips");
    renderBreakdown();
  }

  async function fetchTrafficSample() {
    if (!activeTrafficUser) return;
    try {
      const res = await fetch(`${trafficUrl}?username=${encodeURIComponent(activeTrafficUser)}`, {
        headers: { "X-Requested-With": "XMLHttpRequest" }
      });
      const json = await res.json();
      if (!json.success || !json.data) return;
      const d = json.data;

      document.getElementById("tmTitle").textContent = `Live Traffic — ${d.client_name} (${d.username})`;
      document.getElementById("tmSubtitle").textContent = `IP: ${d.ip_address || "-"} · Router: ${d.router || "-"} · Interface: ${d.interface || "-"}`;
      document.getElementById("tmCurDl").textContent = fmtRate(d.sample?.download_kbps ?? d.peak_download_kbps);
      document.getElementById("tmCurUl").textContent = fmtRate(d.sample?.upload_kbps ?? d.peak_upload_kbps);
      document.getElementById("tmTotDl").textContent = fmtBytes(d.download_bytes);
      document.getElementById("tmTotUl").textContent = fmtBytes(d.upload_bytes);
      document.getElementById("tmUpdatedAt").textContent = `● Updated ${d.sample?.time || new Date().toLocaleTimeString()}`;

      const tLabel = d.sample?.time || new Date().toLocaleTimeString();
      chartLabels.push(tLabel);
      chartDl.push(Number(d.sample?.download_kbps ?? 0));
      chartUl.push(Number(d.sample?.upload_kbps ?? 0));
      if (chartLabels.length > 25) {
        chartLabels.shift();
        chartDl.shift();
        chartUl.shift();
      }
      ensureChart();
      if (tmChart) tmChart.update();

      latestConnections = Array.isArray(d.connections) ? d.connections : [];
      renderBreakdown();
    } catch (err) {
      console.error(err);
    }
  }

  function startTrafficLoop() {
    stopTrafficLoop();
    fetchTrafficSample();
    if (document.getElementById("tmAutoRefresh").checked) {
      trafficTimer = setInterval(fetchTrafficSample, 3000);
    }
  }

  function stopTrafficLoop() {
    if (trafficTimer) {
      clearInterval(trafficTimer);
      trafficTimer = null;
    }
  }

  document.querySelectorAll(".btn-traffic-inspect").forEach(btn => {
    btn.addEventListener("click", () => {
      activeTrafficUser = btn.getAttribute("data-username");
      selectedAsnFilter = null;
      document.getElementById("tmIpDrawer").classList.add("d-none");
      chartLabels.length = 0;
      chartDl.length = 0;
      chartUl.length = 0;
      openModalById("trafficModal");
      startTrafficLoop();
    });
  });

  document.getElementById("tabNetworksBtn").addEventListener("click", () => switchTab("networks"));
  document.getElementById("tabIpsBtn").addEventListener("click", () => switchTab("ips"));
  document.getElementById("tmManualRefreshBtn").addEventListener("click", fetchTrafficSample);
  document.getElementById("tmAutoRefresh").addEventListener("change", () => {
    if (document.getElementById("tmAutoRefresh").checked) {
      startTrafficLoop();
    } else {
      stopTrafficLoop();
    }
  });

  document.getElementById("tmCopyBtn").addEventListener("click", async () => {
    let text = "";
    if (activeTab === "networks") {
      text = latestConnections.map(c => `${c.as_number} - ${c.network}`).join("\n");
    } else {
      const ips = [];
      latestConnections.forEach(c => {
        if (Array.isArray(c.ips)) c.ips.forEach(ip => { const s = ipStr(ip); if (s) ips.push(s); });
      });
      text = [...new Set(ips)].join("\n");
    }
    try {
      await navigator.clipboard.writeText(text);
      const lbl = document.getElementById("tmCopyLabel");
      const prev = lbl.textContent;
      lbl.textContent = "Copied!";
      setTimeout(() => { lbl.textContent = prev; }, 1200);
    } catch (_) {}
  });

  async function runPing(payload) {
    lastPingPayload = payload;
    document.getElementById("pmTitle").textContent = `MikroTik Ping — ${payload.client} (${payload.host})`;
    document.getElementById("pmSubtitle").textContent = `Router: ${payload.server || "Auto"} · Pinging...`;
    document.getElementById("pmStats").textContent = "Sending 20 ICMP probes via MikroTik API...";
    document.getElementById("pmBars").innerHTML = "";
    document.getElementById("pmSamples").textContent = "-";

    openModalById("pingModal");

    try {
      const res = await fetch(pingUrl, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          "X-CSRF-TOKEN": csrfToken,
          "X-Requested-With": "XMLHttpRequest"
        },
        body: JSON.stringify({ ...payload, count: 20 })
      });
      const json = await res.json();
      const d = json.data || {};
      const samples = Array.isArray(d.samples) ? d.samples : [];
      const maxVal = Math.max(10, ...samples.filter(x => x !== null && x !== undefined));

      document.getElementById("pmSubtitle").textContent = `Router: ${d.server || payload.server || "-"} · Source: ${d.source || "mikrotik"}`;
      document.getElementById("pmStats").innerHTML =
        `Sent: <strong>${d.sent ?? 0}</strong> · Received: <strong>${d.received ?? 0}</strong> · Loss: <strong>${d.packet_loss_pct ?? 100}%</strong> · Avg RTT: <strong>${d.avg_rtt_ms ?? "-"} ms</strong> (Min ${d.min_rtt_ms ?? "-"} / Max ${d.max_rtt_ms ?? "-"})`;

      document.getElementById("pmBars").innerHTML = samples.map(v => {
        if (v === null || v === undefined) {
          return `<div class="ping-bar loss" title="Timeout"></div>`;
        }
        const pct = Math.max(12, Math.min(100, Math.round((Number(v) / maxVal) * 100)));
        return `<div class="ping-bar" style="height:${pct}%;" title="${v} ms"></div>`;
      }).join("");

      document.getElementById("pmSamples").textContent = samples.map((v, i) => `#${i + 1}: ${v === null || v === undefined ? "timeout" : v + "ms"}`).join(" | ");
    } catch (e) {
      document.getElementById("pmStats").textContent = "Ping failed: " + e.message;
    }
  }

  document.querySelectorAll(".btn-ping-inspect").forEach(btn => {
    btn.addEventListener("click", () => {
      const host = btn.getAttribute("data-ip");
      if (!host) {
        alert("No IP address assigned to this session.");
        return;
      }
      runPing({
        host,
        client: btn.getAttribute("data-client"),
        server: btn.getAttribute("data-router")
      });
    });
  });

  document.getElementById("pmRunAgainBtn").addEventListener("click", () => {
    if (lastPingPayload) runPing(lastPingPayload);
  });

  document.querySelectorAll(".btn-recheck-row").forEach(btn => {
    btn.addEventListener("click", async () => {
      const username = btn.getAttribute("data-username");
      const tr = btn.closest("tr");
      btn.disabled = true;
      try {
        const res = await fetch(recheckUrl, {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            "X-CSRF-TOKEN": csrfToken,
            "X-Requested-With": "XMLHttpRequest"
          },
          body: JSON.stringify({ username })
        });
        const json = await res.json();
        if (!json.online && tr) {
          tr.classList.add("table-warning");
        }
      } finally {
        btn.disabled = false;
      }
    });
  });
})();
</script>
@endsection
