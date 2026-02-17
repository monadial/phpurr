<?php

declare(strict_types=1);

require_once __DIR__ . '/Tracer.php';

/**
 * IO Runtime Debug Dashboard — visualizes fibers, coroutines, runtimes,
 * IO monads, connection pools, and request waterfalls.
 *
 * Cross-worker visibility via Swoole\Table (shared memory).
 *
 * GET /debug     → HTML dashboard (auto-refreshing)
 * GET /debug/api → JSON stats for live updates
 */
final class DebugDashboard
{
    public static function handle(
        string $path,
        \Swoole\Http\Response $response,
        \Swoole\Http\Server $server,
        LedgerRepoIO $repo,
    ): void {
        if ($path === '/debug/api') {
            self::handleApi($response, $server, $repo);
        } else {
            self::handleHtml($response);
        }
    }

    private static function handleApi(
        \Swoole\Http\Response $response,
        \Swoole\Http\Server $server,
        LedgerRepoIO $repo,
    ): void {
        $response->header('Content-Type', 'application/json');
        $response->header('Cache-Control', 'no-cache');

        $serverStats = $server->stats();
        $coroStats = \Swoole\Coroutine::stats();

        // Current worker's live coroutines (backtraces)
        $coroutineList = [];
        $count = 0;
        foreach (\Swoole\Coroutine::listCoroutines() as $cid) {
            if ($count >= 20) break;
            $bt = \Swoole\Coroutine::getBackTrace($cid, DEBUG_BACKTRACE_IGNORE_ARGS, 5);
            $frames = [];
            if (is_array($bt)) {
                foreach ($bt as $frame) {
                    $loc = '';
                    if (isset($frame['class'])) {
                        $loc = $frame['class'] . ($frame['type'] ?? '::') . $frame['function'];
                    } else {
                        $loc = $frame['function'] ?? '?';
                    }
                    if (isset($frame['file'])) {
                        $loc .= ' (' . basename($frame['file']) . ':' . ($frame['line'] ?? '?') . ')';
                    }
                    $frames[] = $loc;
                }
            }
            $coroutineList[] = ['cid' => $cid, 'frames' => $frames];
            $count++;
        }

        // Cross-worker data from Swoole\Table (shared memory)
        $allWorkers = Tracer::getAllWorkerStats();
        $allTraces = Tracer::getAllTraces(50);
        $aggStats = Tracer::getAggregateStats();

        // Aggregate pool stats across all workers
        $totalPoolCap = 0;
        $totalPoolAvail = 0;
        $totalPoolWait = 0;
        $totalPoolInUse = 0;
        $maxPoolPeak = 0;
        $totalReqs = 0;
        foreach ($allWorkers as $w) {
            $totalPoolCap += $w['poolCapacity'];
            $totalPoolAvail += $w['poolAvailable'];
            $totalPoolWait += $w['poolWaiting'];
            $totalPoolInUse += $w['poolInUse'];
            $maxPoolPeak = max($maxPoolPeak, $w['poolPeak']);
            $totalReqs += $w['requestCount'];
        }

        // System resources
        $load = sys_getloadavg();
        $cpuCount = (int) (shell_exec('nproc 2>/dev/null') ?: 1);

        $data = [
            'timestamp' => microtime(true),
            'server' => [
                'startTime' => $serverStats['start_time'] ?? 0,
                'uptime' => time() - ($serverStats['start_time'] ?? time()),
                'workerNum' => $serverStats['worker_num'] ?? 16,
                'connectionNum' => $serverStats['connection_num'] ?? 0,
                'requestCount' => $serverStats['request_count'] ?? 0,
                'totalRequests' => $totalReqs,
            ],
            'worker' => [
                'id' => $server->worker_id,
                'pid' => $server->worker_pid,
            ],
            'workers' => $allWorkers,
            'coroutines' => [
                'num' => $coroStats['coroutine_num'] ?? 0,
                'peakNum' => $coroStats['coroutine_peak_num'] ?? 0,
                'lastCid' => $coroStats['coroutine_last_cid'] ?? 0,
                'eventNum' => $coroStats['event_num'] ?? 0,
                'list' => $coroutineList,
            ],
            'pool' => [
                'totalCapacity' => $totalPoolCap,
                'totalAvailable' => $totalPoolAvail,
                'totalWaiting' => $totalPoolWait,
                'totalInUse' => $totalPoolInUse,
                'maxWorkerPeak' => $maxPoolPeak,
            ],
            'resources' => [
                'memoryUsage' => memory_get_usage(true),
                'memoryPeak' => memory_get_peak_usage(true),
                'load' => $load ?: [0, 0, 0],
                'cpuCount' => $cpuCount,
            ],
            'traces' => $allTraces,
            'tracerStats' => $aggStats,
        ];

        $response->end(json_encode($data));
    }

    private static function handleHtml(\Swoole\Http\Response $response): void
    {
        $response->header('Content-Type', 'text/html; charset=utf-8');
        $response->end(self::html());
    }

    private static function html(): string
    {
        return <<<'HTML'
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>PHPurr IO Runtime Dashboard</title>
<style>
*{margin:0;padding:0;box-sizing:border-box}
:root{
  --bg:#0d1117;--bg2:#161b22;--bg3:#21262d;--border:#30363d;
  --text:#e6edf3;--text2:#8b949e;--text3:#484f58;
  --blue:#58a6ff;--green:#3fb950;--orange:#d29922;--red:#f85149;
  --purple:#bc8cff;--cyan:#39d2c0;
  --font:ui-monospace,SFMono-Regular,'SF Mono',Menlo,Consolas,monospace;
}
body{background:var(--bg);color:var(--text);font-family:var(--font);font-size:13px;line-height:1.5}
.container{max-width:1400px;margin:0 auto;padding:16px}
header{display:flex;align-items:center;justify-content:space-between;padding:12px 0;border-bottom:1px solid var(--border);margin-bottom:16px}
header h1{font-size:16px;font-weight:600}
header h1 span{color:var(--purple);font-weight:400}
.live{display:flex;align-items:center;gap:6px;font-size:12px;color:var(--text2)}
.live .dot{width:8px;height:8px;border-radius:50%;background:var(--green);animation:pulse 2s infinite}
@keyframes pulse{0%,100%{opacity:1}50%{opacity:.4}}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:12px;margin-bottom:16px}
.card{background:var(--bg2);border:1px solid var(--border);border-radius:8px;padding:16px}
.card h2{font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:.5px;color:var(--text2);margin-bottom:12px;display:flex;align-items:center;gap:6px}
.stat-row{display:flex;justify-content:space-between;padding:4px 0;border-bottom:1px solid var(--bg3)}
.stat-row:last-child{border-bottom:none}
.stat-label{color:var(--text2)}
.stat-value{font-weight:600;color:var(--text)}
.stat-value.blue{color:var(--blue)}
.stat-value.green{color:var(--green)}
.stat-value.orange{color:var(--orange)}
.gauge{height:10px;background:var(--bg3);border-radius:5px;overflow:hidden;margin:8px 0}
.gauge-fill{height:100%;border-radius:5px;transition:width .3s ease}
.gauge-fill.healthy{background:linear-gradient(90deg,var(--green),var(--cyan))}
.gauge-fill.warning{background:linear-gradient(90deg,var(--orange),var(--red))}
.gauge-label{font-size:11px;color:var(--text2);display:flex;justify-content:space-between}
.section{margin-bottom:16px}
.section-title{font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:.5px;color:var(--text2);margin-bottom:8px;padding:8px 0;border-bottom:1px solid var(--border)}
.tree{background:var(--bg2);border:1px solid var(--border);border-radius:8px;padding:16px;overflow-x:auto;font-size:12px;line-height:1.8}
.tree .kw{color:var(--purple)}
.tree .ty{color:var(--blue)}
.tree .fn{color:var(--orange)}
.tree .cm{color:var(--text3)}
.tree .hl{color:var(--green)}
.tree .dim{color:var(--text3)}
.tree .tag{color:var(--cyan)}
.tree .warn{color:var(--red)}
.cols{display:grid;grid-template-columns:1fr 1fr;gap:12px}
@media(max-width:900px){.cols{grid-template-columns:1fr}}
.trace-item{background:var(--bg2);border:1px solid var(--border);border-radius:6px;padding:10px 12px;margin-bottom:6px}
.trace-header{display:flex;align-items:center;gap:8px;margin-bottom:6px;flex-wrap:wrap}
.method{font-size:11px;font-weight:700;padding:2px 6px;border-radius:3px;letter-spacing:.3px}
.method.GET{background:#1a3a2a;color:var(--green)}
.method.POST{background:#1a2a3a;color:var(--blue)}
.method.PUT{background:#2a2a1a;color:var(--orange)}
.method.DELETE{background:#2a1a1a;color:var(--red)}
.path{color:var(--text);font-weight:500}
.status{font-size:11px;padding:1px 5px;border-radius:3px}
.status.s2xx{background:#1a3a2a;color:var(--green)}
.status.s4xx{background:#2a2a1a;color:var(--orange)}
.status.s5xx{background:#2a1a1a;color:var(--red)}
.duration{color:var(--text2);font-size:11px}
.meta{color:var(--text3);font-size:11px}
.span-row{display:flex;align-items:center;gap:8px;margin:3px 0;font-size:11px}
.span-label{width:90px;flex-shrink:0;text-align:right;color:var(--text2)}
.span-bar-bg{flex:1;height:8px;background:var(--bg3);border-radius:4px;position:relative;overflow:hidden;min-width:100px}
.span-bar{position:absolute;height:100%;border-radius:4px;min-width:2px}
.span-bar.io{background:var(--blue)}
.span-bar.pool{background:var(--green)}
.span-bar.db{background:var(--orange)}
.span-dur{width:60px;flex-shrink:0;text-align:right;color:var(--text3)}
.legend{display:flex;gap:16px;margin-bottom:10px;flex-wrap:wrap}
.legend-item{display:flex;align-items:center;gap:4px;font-size:11px;color:var(--text2)}
.legend-dot{width:10px;height:10px;border-radius:2px}
.legend-dot.io{background:var(--blue)}
.legend-dot.pool{background:var(--green)}
.legend-dot.db{background:var(--orange)}
.coro-table{width:100%;border-collapse:collapse;font-size:12px}
.coro-table th{text-align:left;padding:6px 8px;color:var(--text2);border-bottom:1px solid var(--border);font-weight:500}
.coro-table td{padding:6px 8px;border-bottom:1px solid var(--bg3);vertical-align:top}
.coro-table .cid{color:var(--blue);font-weight:600}
.coro-table .frame{color:var(--text2);font-size:11px}
.empty{color:var(--text3);font-style:italic;padding:20px;text-align:center}
.badge{font-size:10px;padding:2px 5px;border-radius:3px;font-weight:600}
.badge.io{background:#1a2a3a;color:var(--blue)}
.agg-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin-top:8px}
.agg-card{background:var(--bg3);border-radius:6px;padding:10px;text-align:center}
.agg-value{font-size:18px;font-weight:700}
.agg-label{font-size:10px;color:var(--text2);margin-top:2px}
.workers-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:6px;margin-bottom:16px}
.wk{background:var(--bg3);border:1px solid var(--border);border-radius:6px;padding:8px 10px;font-size:11px;position:relative;transition:border-color .3s}
.wk.active{border-color:var(--green)}
.wk.stale{border-color:var(--border);opacity:.6}
.wk-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:4px}
.wk-id{font-weight:700;color:var(--blue)}
.wk-pid{color:var(--text3);font-size:10px}
.wk-dot{width:6px;height:6px;border-radius:50%;display:inline-block}
.wk-dot.on{background:var(--green)}
.wk-dot.off{background:var(--text3)}
.wk-stats{display:flex;gap:8px;color:var(--text2)}
.wk-stats span{display:flex;align-items:center;gap:2px}
.wk-reqs{color:var(--text3);font-size:10px;margin-top:3px}
</style>
</head>
<body>
<div class="container">
  <header>
    <h1>PHPurr <span>IO Runtime Dashboard</span></h1>
    <div class="live"><div class="dot"></div><span id="live-text">Connecting...</span></div>
  </header>

  <div class="grid">
    <div class="card">
      <h2>Server</h2>
      <div class="stat-row"><span class="stat-label">Uptime</span><span class="stat-value" id="s-uptime">-</span></div>
      <div class="stat-row"><span class="stat-label">Workers</span><span class="stat-value blue" id="s-workers">-</span></div>
      <div class="stat-row"><span class="stat-label">Connections</span><span class="stat-value" id="s-conns">-</span></div>
      <div class="stat-row"><span class="stat-label">Total Requests</span><span class="stat-value green" id="s-reqs">-</span></div>
      <div class="stat-row"><span class="stat-label">Responding Worker</span><span class="stat-value orange" id="s-wid">-</span></div>
    </div>

    <div class="card">
      <h2>Aggregate Pool <span class="badge io">All Workers</span></h2>
      <div class="gauge"><div class="gauge-fill healthy" id="p-gauge" style="width:100%"></div></div>
      <div class="gauge-label"><span id="p-label">-/- available</span><span id="p-inuse">0 in-use</span><span id="p-wait">0 waiting</span></div>
      <div style="margin-top:6px;font-size:11px;color:var(--text2)">Peak concurrent per worker: <span id="p-peak" style="color:var(--orange);font-weight:700">0</span>/<span id="p-pcap">4</span></div>
      <div class="agg-grid">
        <div class="agg-card"><div class="agg-value green" id="a-reqs">-</div><div class="agg-label">Requests</div></div>
        <div class="agg-card"><div class="agg-value blue" id="a-dur">-</div><div class="agg-label">Avg Latency</div></div>
        <div class="agg-card"><div class="agg-value green" id="a-pool">-</div><div class="agg-label">Avg Pool</div></div>
        <div class="agg-card"><div class="agg-value orange" id="a-db">-</div><div class="agg-label">Avg DB</div></div>
      </div>
    </div>
  </div>

  <div class="section">
    <div class="section-title">Workers (Swoole\Table shared memory)</div>
    <div class="workers-grid" id="workers-grid"></div>
  </div>

  <div class="cols">
    <div class="section">
      <div class="section-title">Process Resources <span class="badge io">All Workers</span></div>
      <div class="card" style="border:none;padding:0">
        <div id="resources-grid" class="agg-grid" style="grid-template-columns:repeat(3,1fr)"></div>
        <div style="margin-top:12px">
          <div class="stat-row"><span class="stat-label">Total Memory (all workers)</span><span class="stat-value blue" id="r-totalmem">-</span></div>
          <div class="stat-row"><span class="stat-label">Total Peak Memory</span><span class="stat-value orange" id="r-totalpeak">-</span></div>
          <div class="stat-row"><span class="stat-label">System Load (1m / 5m / 15m)</span><span class="stat-value" id="r-load">-</span></div>
          <div class="stat-row"><span class="stat-label">CPU Cores</span><span class="stat-value" id="r-cpus">-</span></div>
        </div>
      </div>
    </div>

    <div class="section">
      <div class="section-title">Pool Utilization History</div>
      <div class="card" style="border:none;padding:0">
        <div style="display:flex;gap:4px;align-items:flex-end;height:80px;padding:8px 0" id="pool-history"></div>
        <div style="font-size:10px;color:var(--text3);display:flex;justify-content:space-between">
          <span>30s ago</span><span>now</span>
        </div>
        <div style="margin-top:8px">
          <div class="stat-row"><span class="stat-label">Peak concurrent (per worker max)</span><span class="stat-value orange" id="ph-peak">-</span></div>
          <div class="stat-row"><span class="stat-label">Pool exhaustion events</span><span class="stat-value red" id="ph-exhaust">0</span></div>
        </div>
      </div>
    </div>
  </div>

  <div class="section">
    <div class="section-title">Request Waterfall <span class="badge io">All Workers</span></div>
    <div class="legend">
      <div class="legend-item"><div class="legend-dot io"></div>IO Execute</div>
      <div class="legend-item"><div class="legend-dot pool"></div>Pool Acquire</div>
      <div class="legend-item"><div class="legend-dot db"></div>DB Query</div>
    </div>
    <div id="traces"><div class="empty">Waiting for requests...</div></div>
  </div>

  <div class="section">
    <div class="section-title">Active Coroutines <span class="badge io" id="c-badge">current worker</span></div>
    <table class="coro-table">
      <thead><tr><th>CID</th><th>Stack Trace</th></tr></thead>
      <tbody id="coro-body"><tr><td colspan="2" class="empty">Loading...</td></tr></tbody>
    </table>
  </div>
</div>

<script>
const API = '/debug/api';

function fmt(ms) {
  if (ms < 1) return ms.toFixed(3) + 'ms';
  if (ms < 1000) return ms.toFixed(1) + 'ms';
  return (ms / 1000).toFixed(2) + 's';
}
function fmtUptime(s) {
  if (s < 60) return s + 's';
  if (s < 3600) return Math.floor(s/60) + 'm ' + (s%60) + 's';
  return Math.floor(s/3600) + 'h ' + Math.floor((s%3600)/60) + 'm';
}
function fmtNum(n) { return n.toLocaleString(); }
function fmtK(n) { return n >= 1000 ? (n/1000).toFixed(1) + 'K' : n.toString(); }
function fmtBytes(b) {
  if (b < 1024) return b + ' B';
  if (b < 1048576) return (b/1024).toFixed(1) + ' KB';
  if (b < 1073741824) return (b/1048576).toFixed(1) + ' MB';
  return (b/1073741824).toFixed(2) + ' GB';
}

// Pool utilization history (ring buffer for sparkline)
const poolHistory = [];
const POOL_HIST_LEN = 30;
let poolExhaustCount = 0;
function statusClass(s) { return s >= 500 ? 's5xx' : s >= 400 ? 's4xx' : 's2xx'; }

function renderWorkers(workers, now) {
  const el = document.getElementById('workers-grid');
  if (!workers.length) { el.innerHTML = '<div class="empty">No worker data yet</div>'; return; }
  let html = '';
  for (const w of workers) {
    const age = now - w.lastUpdate;
    const fresh = age < 5;
    const cls = fresh ? 'wk active' : 'wk stale';
    const dotCls = fresh ? 'wk-dot on' : 'wk-dot off';
    const poolPct = w.poolCapacity > 0 ? Math.round((1 - w.poolAvailable / w.poolCapacity) * 100) : 0;
    html += `<div class="${cls}">`;
    html += `<div class="wk-head"><span class="wk-id">W:${w.id}</span><span class="${dotCls}"></span></div>`;
    html += `<div class="wk-pid">PID ${w.pid}</div>`;
    html += `<div class="wk-stats">`;
    html += `<span style="color:var(--green)">C:${w.coroutineNum}</span>`;
    html += `<span style="color:var(--cyan)">P:${w.poolInUse}/${w.poolCapacity}</span>`;
    html += `</div>`;
    html += `<div class="wk-reqs">${fmtK(w.requestCount)} reqs | pool peak: <span style="color:var(--orange)">${w.poolPeak}</span></div>`;
    html += `<div class="wk-reqs">${fmtBytes(w.memoryUsage || 0)}</div>`;
    html += `</div>`;
  }
  el.innerHTML = html;
}

function renderTraces(traces) {
  const el = document.getElementById('traces');
  if (!traces.length) { el.innerHTML = '<div class="empty">No traces yet. Send some requests!</div>'; return; }
  let html = '';
  for (const t of traces) {
    const maxDur = Math.max(t.durationMs, 0.001);
    html += `<div class="trace-item">`;
    html += `<div class="trace-header">`;
    html += `<span class="method ${t.method}">${t.method}</span>`;
    html += `<span class="path">${t.path}</span>`;
    html += `<span class="status ${statusClass(t.status)}">${t.status}</span>`;
    html += `<span class="duration">${fmt(t.durationMs)}</span>`;
    html += `<span class="meta">W:${t.workerId} C:${t.coroutineId}</span>`;
    html += `</div>`;
    if (t.spans && t.spans.length) {
      for (const s of t.spans) {
        const left = Math.max(0, Math.min(100, (s.offsetMs / maxDur) * 100));
        const width = Math.max(0.5, Math.min(100 - left, (s.durationMs / maxDur) * 100));
        html += `<div class="span-row">`;
        html += `<span class="span-label">${s.name}</span>`;
        html += `<div class="span-bar-bg"><div class="span-bar ${s.category}" style="left:${left}%;width:${width}%"></div></div>`;
        html += `<span class="span-dur">${fmt(s.durationMs)}</span>`;
        html += `</div>`;
      }
    }
    html += `</div>`;
  }
  el.innerHTML = html;
}

function renderCoroutines(list) {
  const tbody = document.getElementById('coro-body');
  if (!list.length) { tbody.innerHTML = '<tr><td colspan="2" class="empty">No active coroutines</td></tr>'; return; }
  let html = '';
  for (const c of list) {
    const frames = c.frames.length ? c.frames.map(f => `<div class="frame">${f}</div>`).join('') : '<div class="frame">-</div>';
    html += `<tr><td class="cid">#${c.cid}</td><td>${frames}</td></tr>`;
  }
  tbody.innerHTML = html;
}

function update(data) {
  const now = data.timestamp;

  // Server
  document.getElementById('s-uptime').textContent = fmtUptime(data.server.uptime);
  document.getElementById('s-workers').textContent = data.server.workerNum;
  document.getElementById('s-conns').textContent = fmtNum(data.server.connectionNum);
  document.getElementById('s-reqs').textContent = fmtNum(data.server.totalRequests);
  document.getElementById('s-wid').textContent = `#${data.worker.id} (PID ${data.worker.pid})`;

  // Aggregate pool
  const cap = data.pool.totalCapacity;
  const avail = data.pool.totalAvailable;
  const inUse = data.pool.totalInUse;
  const pct = cap > 0 ? (avail / cap) * 100 : 100;
  const gauge = document.getElementById('p-gauge');
  gauge.style.width = pct + '%';
  gauge.className = 'gauge-fill ' + (pct > 25 ? 'healthy' : 'warning');
  document.getElementById('p-label').textContent = `${avail}/${cap} available`;
  document.getElementById('p-inuse').textContent = `${inUse} in-use`;
  document.getElementById('p-wait').textContent = `${data.pool.totalWaiting} waiting`;
  document.getElementById('p-peak').textContent = data.pool.maxWorkerPeak;
  const wkCap = data.workers.length > 0 ? data.workers[0].poolCapacity : 4;
  document.getElementById('p-pcap').textContent = wkCap;

  // Aggregate stats
  document.getElementById('a-reqs').textContent = fmtK(data.server.totalRequests);
  document.getElementById('a-dur').textContent = fmt(data.tracerStats.avgDurationMs);
  document.getElementById('a-pool').textContent = fmt(data.tracerStats.avgPoolWaitMs);
  document.getElementById('a-db').textContent = fmt(data.tracerStats.avgDbQueryMs);

  // Pool utilization history
  const totalCap = data.pool.totalCapacity || 1;
  poolHistory.push(inUse);
  if (poolHistory.length > POOL_HIST_LEN) poolHistory.shift();
  if (data.pool.totalAvailable === 0 && inUse > 0) poolExhaustCount++;
  document.getElementById('ph-peak').textContent = `${data.pool.maxWorkerPeak} / ${data.workers.length > 0 ? data.workers[0].poolCapacity : '?'}`;
  document.getElementById('ph-exhaust').textContent = poolExhaustCount;

  // Render pool history sparkline
  const phEl = document.getElementById('pool-history');
  let phHtml = '';
  const maxH = Math.max(totalCap, ...poolHistory, 1);
  for (let i = 0; i < POOL_HIST_LEN; i++) {
    const v = i < poolHistory.length ? poolHistory[i] : 0;
    const h = Math.max(2, (v / maxH) * 70);
    const color = v >= totalCap ? 'var(--red)' : v > totalCap * 0.7 ? 'var(--orange)' : 'var(--green)';
    phHtml += `<div style="flex:1;height:${h}px;background:${color};border-radius:2px;min-width:4px" title="${v} in-use"></div>`;
  }
  phEl.innerHTML = phHtml;

  // Process resources
  let totalMem = 0, totalPeakMem = 0;
  for (const w of data.workers) {
    totalMem += w.memoryUsage || 0;
    totalPeakMem += w.memoryPeak || 0;
  }
  document.getElementById('r-totalmem').textContent = fmtBytes(totalMem);
  document.getElementById('r-totalpeak').textContent = fmtBytes(totalPeakMem);
  const load = data.resources?.load || [0,0,0];
  const cpus = data.resources?.cpuCount || 1;
  document.getElementById('r-load').innerHTML =
    `<span style="color:${load[0]>cpus?'var(--red)':'var(--green)'}"> ${load[0].toFixed(2)}</span> / ${load[1].toFixed(2)} / ${load[2].toFixed(2)}`;
  document.getElementById('r-cpus').textContent = cpus;

  // Per-worker resource summary in resources grid
  const rgEl = document.getElementById('resources-grid');
  rgEl.innerHTML =
    `<div class="agg-card"><div class="agg-value blue">${fmtBytes(data.resources?.memoryUsage || 0)}</div><div class="agg-label">This Worker Mem</div></div>` +
    `<div class="agg-card"><div class="agg-value orange">${fmtBytes(totalMem)}</div><div class="agg-label">All Workers Mem</div></div>` +
    `<div class="agg-card"><div class="agg-value green">${load[0].toFixed(2)}</div><div class="agg-label">Load (1m)</div></div>`;

  // Workers grid (all workers from shared table)
  renderWorkers(data.workers, now);

  // Traces waterfall (all workers)
  renderTraces(data.traces);

  // Coroutines (current worker only — live backtraces)
  document.getElementById('c-badge').textContent = `Worker #${data.worker.id}`;
  renderCoroutines(data.coroutines.list);

  // Live indicator
  document.getElementById('live-text').textContent = `Live \u2014 ${data.workers.length} workers`;
}

async function fetchAndUpdate() {
  try {
    const res = await fetch(API);
    const data = await res.json();
    update(data);
  } catch (e) {
    document.getElementById('live-text').textContent = 'Connection lost';
  }
}

fetchAndUpdate();
setInterval(fetchAndUpdate, 1000);
</script>
</body>
</html>
HTML;
    }
}
