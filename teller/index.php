<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND is_active = 1");
    $stmt->execute([$_POST['username'] ?? '']);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($user && password_verify($_POST['password'] ?? '', $user['password']) && $user['role'] === 'teller') {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['assigned_counter'] = $user['assigned_counter'];
        if ($user['role'] === 'teller') {
            if ($user['assigned_counter']) {
                $stmt2 = $pdo->prepare("SELECT name FROM counters WHERE id = ?");
                $stmt2->execute([$user['assigned_counter']]);
                $cnt = $stmt2->fetch(PDO::FETCH_ASSOC);
                $_SESSION['counter_name'] = $cnt['name'] ?? 'Counter '.$user['assigned_counter'];
                $_SESSION['counter_id'] = $user['assigned_counter'];
            } else {
                $_SESSION['counter_id'] = 0;
            }
            $stmt3 = $pdo->prepare("SELECT category_id FROM teller_categories WHERE user_id = ?");
            $stmt3->execute([$user['id']]);
            $assignedCats = $stmt3->fetchAll(PDO::FETCH_COLUMN);

            if (empty($assignedCats)) {
                $allActive = $pdo->query("SELECT id FROM categories WHERE is_active = 1")->fetchAll(PDO::FETCH_COLUMN);
                $assignedCats = $allActive;
            }

            $_SESSION['category_ids'] = $assignedCats;
        }
        header('Location: /QUEUSYSTEM/teller/');
        exit;
    } else {
        $loginError = 'Invalid credentials';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['setup_session'])) {
    $_SESSION['counter_id'] = intval($_POST['counter_id'] ?? 0);
    $_SESSION['counter_name'] = trim($_POST['counter_name'] ?? '');
    $cats = array_values(array_filter(array_map('intval', $_POST['category_ids'] ?? []), function($v){ return $v > 0; }));
    $_SESSION['category_ids'] = $cats;
    $pdo->prepare("DELETE FROM teller_categories WHERE user_id = ?")->execute([$_SESSION['user_id']]);
    $ins = $pdo->prepare("INSERT INTO teller_categories (user_id, category_id) VALUES (?, ?)");
    foreach ($cats as $cid) { $ins->execute([$_SESSION['user_id'], $cid]); }

    $catNames = [];
    $allCats = $pdo->query("SELECT id, name FROM categories WHERE is_active = 1")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($allCats as $c) { if (in_array($c['id'], $cats)) { $catNames[] = $c['name']; } }

    if (isset($_SESSION['counter_id']) && $_SESSION['counter_id'] > 0) {
        $stmtC = $pdo->prepare("SELECT name FROM counters WHERE id = ?");
        $stmtC->execute([$_SESSION['counter_id']]);
        $cntRow = $stmtC->fetch(PDO::FETCH_ASSOC);
        $cntName = $cntRow ? $cntRow['name'] : ('Counter ' . $_SESSION['counter_id']);

        $stmtCheck = $pdo->prepare("SELECT 1 FROM users WHERE assigned_counter = ? AND role = 'teller' AND is_active = 1 AND id != ?");
        $stmtCheck->execute([$_SESSION['counter_id'], $_SESSION['user_id']]);
        $alreadyActive = $stmtCheck->fetch();

        if (!$alreadyActive) {
            $loginPayload = json_encode([
                'event' => 'teller_login',
                'data' => [
                    'counter_id' => $_SESSION['counter_id'],
                    'counter_name' => $cntName,
                    'categories' => $catNames
                ]
            ]);
            $ch = curl_init('http://localhost:8080');
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $loginPayload);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT_MS, 100);
            curl_exec($ch);
            curl_close($ch);
        }
    }

    header('Location: /QUEUSYSTEM/teller/');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['logout'])) {
    session_unset();
    session_destroy();
    header('Location: /QUEUSYSTEM/teller/');
    exit;
}

$isLoggedIn = isset($_SESSION['user_id']);
$showDashboard = $isLoggedIn && !empty($_SESSION['category_ids']);
$needsCounter = $isLoggedIn && empty($_SESSION['counter_id']);

$counters = $pdo->query("SELECT id, name, label FROM counters ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
$allCategories = $pdo->query("SELECT id, name, prefix, sort_order FROM categories WHERE is_active = 1 ORDER BY sort_order ASC")->fetchAll(PDO::FETCH_ASSOC);

$setupAssignedCats = [];
if ($isLoggedIn && (!isset($_SESSION['counter_id']) || empty($_SESSION['category_ids']))) {
    $stmtSetup = $pdo->prepare("SELECT category_id FROM teller_categories WHERE user_id = ?");
    $stmtSetup->execute([$_SESSION['user_id']]);
    $setupAssignedCats = $stmtSetup->fetchAll(PDO::FETCH_COLUMN);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teller Portal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
function togglePassword(inputId, btn) {
    var input = document.getElementById(inputId);
    if (!input) return;
    if (input.type === 'password') {
        input.type = 'text';
        btn.innerHTML = '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>';
    } else {
        input.type = 'password';
        btn.innerHTML = '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>';
    }
}
</script>
</head>
<body class="h-screen bg-pink-50 overflow-hidden teller-body">

<?php if (!$isLoggedIn): ?>
<div class="h-screen flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl p-8 w-full max-w-sm">
        <div class="text-center mb-6">
            <div class="w-16 h-16 bg-pink-600 rounded-full flex items-center justify-center mx-auto mb-3">
                <span class="text-white font-bold text-2xl">Q</span>
            </div>
            <h1 class="text-2xl font-bold text-pink-600">Queue System</h1>
            <p class="text-slate-500 text-sm mt-1">Teller Portal</p>
        </div>
        <?php if (isset($loginError)): ?>
        <div class="bg-red-100 border border-red-300 text-red-700 px-4 py-2 rounded-lg text-sm mb-4"><?= htmlspecialchars($loginError) ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="mb-3">
                <label class="block text-sm font-medium text-slate-700 mb-1">Username</label>
                <input type="text" name="username" class="w-full border border-pink-200 rounded-lg px-3 py-2 text-slate-800 focus:ring-2 focus:ring-pink-300 outline-none" placeholder="teller1" autofocus required>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-slate-700 mb-1">Password</label>
                <div class="relative">
                    <input type="password" name="password" id="teller-password" class="w-full border border-pink-200 rounded-lg px-3 py-2 pr-10 text-slate-800 focus:ring-2 focus:ring-pink-300 outline-none" placeholder="teller123" required>
                    <button type="button" onclick="togglePassword('teller-password', this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    </button>
                </div>
            </div>
            <button type="submit" name="login" class="w-full bg-pink-600 hover:bg-pink-700 text-white font-semibold py-3 rounded-lg transition">Login</button>
        </form>
        <p class="text-xs text-slate-400 text-center mt-4">Demo: teller1 / teller123</p>
    </div>
</div>

<?php elseif (!$showDashboard && $needsCounter): ?>
<div class="h-screen flex items-center justify-center p-4 overflow-y-auto">
    <div class="bg-white rounded-2xl shadow-xl p-8 w-full max-w-lg">
        <div class="text-center mb-6">
            <h2 class="text-2xl font-bold text-pink-600">Welcome, <?= htmlspecialchars($_SESSION['username']) ?></h2>
            <p class="text-slate-500 mt-1">Select your counter for today</p>
        </div>
        <form method="POST">
            <input type="hidden" name="setup_session" value="1">
            <div class="mb-4">
                <label class="block text-sm font-medium text-slate-700 mb-1">Counter</label>
                <select name="counter_id" id="counter-select" class="w-full border border-pink-200 rounded-lg px-3 py-2 text-slate-800 focus:ring-2 focus:ring-pink-300 outline-none" required>
                    <option value="">Choose a counter...</option>
                    <?php foreach ($counters as $c): ?>
                    <option value="<?= $c['id'] ?>" data-name="<?= htmlspecialchars($c['name']) ?>" <?= $_SESSION['assigned_counter'] == $c['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['name']) . ' (' . htmlspecialchars($c['label']) . ')' ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <input type="hidden" name="counter_name" id="counter-name-hidden" value="">
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-slate-700 mb-2">Categories you serve</label>
                <div class="flex flex-wrap gap-2">
                    <?php foreach ($allCategories as $cat): ?>
                    <label class="flex items-center gap-2 bg-pink-50 border border-pink-200 rounded-lg px-3 py-2 cursor-pointer hover:bg-pink-100">
                        <input type="checkbox" name="category_ids[]" value="<?= $cat['id'] ?>" class="accent-pink-600" <?= in_array($cat['id'], $setupAssignedCats) ? 'checked' : '' ?>>
                        <span class="text-slate-700 text-sm"><?= htmlspecialchars($cat['name']) ?></span>
                        <span class="bg-pink-500 text-white text-xs px-2 py-0.5 rounded-full font-mono"><?= htmlspecialchars($cat['prefix']) ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <button type="submit" class="w-full bg-pink-600 hover:bg-pink-700 text-white font-semibold py-3 rounded-lg transition">Start Session</button>
        </form>
    </div>
</div>
<script>
document.getElementById('counter-select').addEventListener('change', function() {
    var opt = this.selectedOptions[0];
    document.getElementById('counter-name-hidden').value = opt.dataset.name || '';
});
var sel = document.querySelector('#counter-select option:checked');
if (sel) document.getElementById('counter-name-hidden').value = sel.dataset.name || '';
</script>

<?php else: ?>
<div class="h-screen flex overflow-hidden bg-pink-50" id="teller-app">
    <aside class="w-56 bg-white border-r border-pink-200 flex flex-col flex-shrink-0">
        <div class="p-3 border-b border-pink-200">
            <div class="flex items-center gap-2 mb-3">
                <div class="w-9 h-9 bg-pink-600 rounded-full flex items-center justify-center flex-shrink-0 overflow-hidden">
                    <img id="teller-logo" src="/QUEUSYSTEM/assets/img/logo.png" alt="Logo" class="w-full h-full object-cover hidden" onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');">
                    <span class="text-white font-bold text-sm teller-logo-fallback" data-username="<?= htmlspecialchars($_SESSION['username'] ?? 'U') ?>"><?= strtoupper(substr($_SESSION['username'] ?? 'U', 0, 1)) ?></span>
                </div>
                <div>
                    <p class="font-semibold text-slate-800 text-xs" id="teller-username-display"><?= htmlspecialchars($_SESSION['username'] ?? 'Unknown User') ?></p>
                    <p class="text-xs text-pink-600 font-medium" id="teller-counter-display"><?= htmlspecialchars($_SESSION['counter_name'] ?? 'No Counter') ?></p>
                </div>
            </div>
            <div class="flex items-center gap-2 mb-2">
                <span id="conn-dot" class="w-2 h-2 rounded-full bg-gray-400 inline-block"></span>
                <span id="conn-text" class="text-xs text-slate-500">Connecting...</span>
            </div>
            <div class="flex flex-wrap gap-1" id="my-categories"></div>
        </div>
        <div class="flex-1 p-3">
            <div id="held-list-sidebar" class="space-y-2">
                <h3 class="text-xs font-bold text-amber-600 mb-2">On Hold</h3>
                <div id="held-list" class="space-y-1"></div>
            </div>
        </div>
        <div class="p-3 border-t border-pink-200 flex flex-col gap-2">
            <button id="btn-fullscreen" class="flex items-center gap-2 bg-pink-100 hover:bg-pink-200 text-pink-700 font-medium text-xs py-2 px-3 rounded-lg transition w-full">
                <svg id="fullscreen-icon" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/></svg>
                <span id="fullscreen-text">Full Screen</span>
            </button>
            <form method="POST"><button type="submit" name="logout" class="w-full bg-red-50 hover:bg-red-100 text-red-600 font-medium text-xs py-2 px-3 rounded-lg transition">Logout</button></form>
        </div>
    </aside>

    <div class="flex-1 flex flex-col overflow-hidden">
        <div class="flex-1 flex flex-col md:flex-row gap-2 p-2 overflow-hidden">
            <div class="flex flex-col gap-2 h-full md:w-1/2">
                <div class="bg-white rounded-xl shadow-md border border-pink-200 p-3 flex flex-col flex-1 min-h-0">
                    <h2 class="text-xs font-bold text-slate-800 mb-2">Now Serving</h2>
                    <div id="now-serving" class="flex-1 flex flex-col items-center justify-center min-h-[60px]">
                        <div class="text-slate-400 text-sm text-center">No ticket being served</div>
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-md border border-pink-200 p-2 flex-shrink-0">
                    <div class="grid grid-cols-3 gap-1.5">
                        <button id="btn-call" class="bg-pink-600 hover:bg-pink-700 text-white font-bold py-3 px-1 rounded-lg transition text-xs md:text-sm">Call Next</button>
                        <button id="btn-recall" class="bg-pink-400 hover:bg-pink-500 text-white font-bold py-3 px-1 rounded-lg transition text-xs md:text-sm">Recall</button>
                        <button id="btn-hold" class="bg-amber-500 hover:bg-amber-600 text-white font-bold py-3 px-1 rounded-lg transition text-xs md:text-sm">Hold</button>
                        <button id="btn-serve" class="bg-green-500 hover:bg-green-600 text-white font-bold py-3 px-1 rounded-lg transition text-xs md:text-sm">Served</button>
                        <button id="btn-recall-held" class="bg-blue-500 hover:bg-blue-600 text-white font-bold py-3 px-1 rounded-lg transition text-xs md:text-sm">Recall Held</button>
                        <button id="btn-skip" class="bg-gray-400 hover:bg-gray-500 text-white font-bold py-3 px-1 rounded-lg transition text-xs md:text-sm">Skip</button>
                    </div>
                </div>
            </div>

            <div class="flex flex-col gap-2 h-full md:w-1/2 overflow-hidden">
                <div class="bg-white rounded-xl shadow-md border border-pink-200 p-3 flex flex-col flex-1 min-h-0 overflow-hidden">
                    <div class="flex items-center justify-between mb-1">
                        <h2 class="text-xs font-bold text-slate-800">Waiting Queue</h2>
                        <span id="waiting-count" class="bg-pink-600 text-white text-xs rounded-full px-2 py-0.5">0</span>
                    </div>
                    <div id="waiting-list" class="flex-1 overflow-y-auto no-scrollbar space-y-1"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="/QUEUSYSTEM/assets/js/ws-client.js"></script>
<script>
(function() {
    var catIds = <?= json_encode($_SESSION['category_ids'] ?? []) ?>;
    var counterId = <?= intval($_SESSION['counter_id'] ?? 0) ?>;
    var currentTicket = null;
    var elapsedInterval = null;

    function pad(n) { return String(n).padStart(2, '0'); }
    function $get(id) { return document.getElementById(id); }

    var allCats = <?= json_encode($allCategories) ?>;
    var catContainer = $get('my-categories');
    allCats.forEach(function(cat) {
        if (catIds.indexOf(cat.id) !== -1) {
            var badge = document.createElement('span');
            badge.className = 'bg-pink-500 text-white text-xs px-2 py-1 rounded-full font-mono font-medium';
            badge.textContent = cat.prefix;
            catContainer.appendChild(badge);
        }
    });

    window.wsClient.subscribe('teller');

    document.addEventListener('ws-status-change', function(e) {
        var dot = $get('conn-dot');
        var txt = $get('conn-text');
        if (e.detail.status === 'connected') { dot.className = 'w-2 h-2 rounded-full bg-green-500 inline-block'; txt.textContent = 'Connected'; }
        else if (e.detail.status === 'reconnecting') { dot.className = 'w-2 h-2 rounded-full bg-gray-400 inline-block'; txt.textContent = 'Reconnecting'; }
        else { dot.className = 'w-2 h-2 rounded-full bg-red-500 inline-block'; txt.textContent = 'Offline'; }
    });

    document.addEventListener('new_ticket', function() { loadQueue(); });
    document.addEventListener('call_next', function(e) {
        var myCounterId = <?= intval($_SESSION['counter_id'] ?? 0) ?>;
        var myTellerId = <?= intval($_SESSION['user_id'] ?? 0) ?>;
        if (!e.detail || !e.detail.ticket) return;
        var incomingCounterId = parseInt(e.detail.counter_id || 0);
        var incomingTellerId = parseInt(e.detail.ticket.teller_id || 0);
        if (incomingCounterId !== myCounterId && incomingTellerId !== myTellerId) return;
        if (!currentTicket || currentTicket.id !== e.detail.ticket.id) {
            currentTicket = e.detail.ticket;
            renderCurrentServing(e.detail.ticket, e.detail.counter || '');
        }
        loadQueue();
    });
    document.addEventListener('serve', function(e) {
        var myCounterId = <?= intval($_SESSION['counter_id'] ?? 0) ?>;
        var myTellerId = <?= intval($_SESSION['user_id'] ?? 0) ?>;
        if (!e.detail || !e.detail.ticket) return;
        var ticket = e.detail.ticket;
        var ticketCounterId = parseInt(ticket.counter_id || 0);
        var ticketTellerId = parseInt(ticket.teller_id || 0);
        if (ticketCounterId !== myCounterId && ticketTellerId !== myTellerId) return;
        if (currentTicket && currentTicket.id === ticket.id) {
            currentTicket = null;
            renderCurrentServing(null);
        }
        loadQueue();
        loadHeld();
    });
    document.addEventListener('hold', function(e) {
        var myCounterId = <?= intval($_SESSION['counter_id'] ?? 0) ?>;
        var myTellerId = <?= intval($_SESSION['user_id'] ?? 0) ?>;
        var detail = e.detail || {};
        var incomingCounterId = parseInt(detail.counter_id || 0);
        if (incomingCounterId !== myCounterId) return;
        if (currentTicket) {
            currentTicket = null;
            renderCurrentServing(null);
        }
        loadQueue();
        loadHeld();
    });
    document.addEventListener('skip', function(e) {
        var myCounterId = <?= intval($_SESSION['counter_id'] ?? 0) ?>;
        var myTellerId = <?= intval($_SESSION['user_id'] ?? 0) ?>;
        var detail = e.detail || {};
        var incomingCounterId = parseInt(detail.counter_id || 0);
        if (incomingCounterId !== myCounterId) return;
        if (currentTicket) {
            currentTicket = null;
            renderCurrentServing(null);
        }
        loadQueue();
        loadHeld();
    });
    document.addEventListener('recall', function(e) {
        var myCounterId = <?= intval($_SESSION['counter_id'] ?? 0) ?>;
        var myTellerId = <?= intval($_SESSION['user_id'] ?? 0) ?>;
        if (!e.detail || !e.detail.ticket) return;
        var ticketTellerId = parseInt(e.detail.ticket.teller_id || 0);
        if (ticketTellerId !== myTellerId) return;
        if (!currentTicket || currentTicket.id !== e.detail.ticket.id) {
            currentTicket = e.detail.ticket;
            renderCurrentServing(e.detail.ticket, e.detail.counter || '');
        }
        loadHeld();
    });

    function esc(s) { if (!s) return ''; return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }

    async function loadQueue() {
        try {
            var catParam = catIds.join(',');
            var res = await fetch('/QUEUSYSTEM/api/queue.php?category_ids=' + encodeURIComponent(catParam));
            var json = await res.json();
            if (json.success) {
                renderQueue(json.queue || {});
            }
        } catch(e) { console.error('loadQueue error:', e); }
    }

    async function loadHeld() {
        try {
            var res = await fetch('/QUEUSYSTEM/api/teller.php', {method:'POST', body: new URLSearchParams({action:'get_held'})});
            var json = await res.json();
            if (json.success) {
                renderHeld(json.held || []);
            }
        } catch(e) { console.error('loadHeld error:', e); }
    }

    function renderHeld(items) {
        var list = $get('held-list');
        if (!list) return;
        if (items.length === 0) {
            list.innerHTML = '<div class="text-center text-slate-300 py-2 text-xs">No held tickets</div>';
            return;
        }
        list.innerHTML = '';
        items.forEach(function(item) {
            var sec = parseInt(item.wait_seconds) || 0;
            var m = Math.floor(sec / 60);
            var s = sec % 60;
            var row = document.createElement('div');
            row.className = 'flex items-center gap-2 p-2 rounded-lg border border-amber-100 bg-amber-50';
            row.innerHTML =
                '<div class="w-6 h-6 bg-amber-200 text-amber-700 rounded-full flex items-center justify-center font-bold text-[10px]">' + esc(item.ticket_number) + '</div>' +
                '<div class="flex-1"><div class="text-[10px] font-medium text-slate-600">' + esc(item.category_name) + '</div></div>' +
                '<div class="text-[9px] text-slate-400 font-mono">' + pad(m) + ':' + pad(s) + '</div>';
            list.appendChild(row);
        });
    }

    function renderQueue(q) {
        var waiting = q.waiting || [];
        var countEl = $get('waiting-count');
        if (countEl) countEl.textContent = String(waiting.length);
        var list = $get('waiting-list');
        if (!list) return;
        list.innerHTML = '';

        waiting.forEach(function(item, i) {
            var sec = parseInt(item.wait_seconds) || 0;
            var m = Math.floor(sec / 60);
            var s = sec % 60;
            var row = document.createElement('div');
            row.className = 'flex items-center gap-3 p-3 rounded-xl border border-pink-100 hover:bg-pink-50 animate-slide-in-up';
            var pos = item.position || (i + 1);
            row.innerHTML =
                '<div class="w-8 h-8 bg-pink-100 text-pink-600 rounded-full flex items-center justify-center font-bold text-sm">' + pos + '</div>' +
                '<div class="flex-1"><div class="font-bold text-pink-600">' + esc(item.ticket_number) + '</div>' +
                '<div class="text-xs text-slate-500">' + esc(item.category_name) + '</div></div>' +
                '<div class="text-xs text-slate-400">' + pad(m) + ':' + pad(s) + '</div>';
            list.appendChild(row);
        });

        if (waiting.length === 0) {
            list.innerHTML = '<div class="text-center text-slate-300 py-8 select-none">Queue is empty</div>';
        }
    }

    function renderCurrentServing(ticket, counterName) {
        var now = new Date();
        var calledAt = ticket && ticket.called_at ? new Date(ticket.called_at) : null;
        var el = $get('now-serving');
        if (!el) return;
        if (!ticket) {
            el.innerHTML = '<div class="text-slate-400 text-lg select-none">No ticket being served</div>';
            return;
        }
        var m = 0, s = 0;
        if (calledAt) {
            m = Math.floor((now - calledAt) / 60000);
            s = Math.floor(((now - calledAt) % 60000) / 1000);
        }
        el.innerHTML = '<div class="text-6xl font-bold text-pink-600 animate-pulse-card">' + esc(ticket.ticket_number) + '</div>' +
            '<div class="text-slate-500 mt-2">' + esc(ticket.category_name) + '</div>' +
            '<div class="text-xs text-pink-400 mt-1">' + esc(counterName) + '</div>' +
            '<div class="text-2xl text-slate-400 mt-3 font-mono">' + pad(m) + ':' + pad(s) + '</div>';
    }

    async function callAction() {
        wsClient.send('clear_monitor', {counter_id: parseInt('<?= $_SESSION['counter_id'] ?? 0 ?>')});
        var fd = new FormData();
        fd.append('action', 'call');
        var res = await fetch('/QUEUSYSTEM/api/teller.php', {method:'POST', body:fd});
        var json = await res.json();
        if (json.success) {
            console.log('[callAction] ticket received:', json.ticket);
            currentTicket = json.ticket;
            currentTicket.called_at = json.ticket.called_at || new Date().toISOString();
            renderCurrentServing(currentTicket, json.counter_name || '');
            wsClient.send('call_next', {ticket: json.ticket, counter_name: json.counter_name, counter_id: json.counter_id, teller_id: json.ticket.teller_id});
            loadQueue();
        } else {
            console.log(json.error || 'Action failed');
        }
    }

    async function recallAction() {
        var fd = new FormData();
        fd.append('action', 'recall');
        var res = await fetch('/QUEUSYSTEM/api/teller.php', {method:'POST', body:fd});
        var json = await res.json();
        if (json.success && json.ticket) {
            currentTicket = json.ticket;
            currentTicket.called_at = json.ticket.called_at || new Date().toISOString();
            renderCurrentServing(currentTicket, json.counter_name || '');
            wsClient.send('recall', {
                ticket: json.ticket,
                counter_id: json.counter_id,
                counter_name: json.counter_name,
                teller_id: currentTicket.teller_id
            });
            loadHeld();
        } else {
            console.log(json.error || 'Action failed');
        }
    }

    async function holdAction() {
        var fd = new FormData();
        fd.append('action', 'hold');
        var res = await fetch('/QUEUSYSTEM/api/teller.php', {method:'POST', body:fd});
        var json = await res.json();
        if (json.success) {
            currentTicket = null;
            renderCurrentServing(null);
            loadQueue();
            loadHeld();
            wsClient.send('hold', {ticket_id: json.held_ticket_id, counter_id: parseInt('<?= $_SESSION['counter_id'] ?? 0 ?>'), teller_id: parseInt('<?= $_SESSION['user_id'] ?? 0 ?>')});
        } else {
            console.log(json.error || 'Action failed');
        }
    }

    async function serveAction() {
        var fd = new FormData();
        fd.append('action', 'serve');
        var res = await fetch('/QUEUSYSTEM/api/teller.php', {method:'POST', body:fd});
        var json = await res.json();
        if (json.success) {
            currentTicket = null;
            renderCurrentServing(null);
            loadQueue();
            loadHeld();
            wsClient.send('serve', {ticket: json.completed_ticket, counter_id: json.completed_ticket.counter_id, teller_id: json.completed_ticket.teller_id});
        } else {
            console.log(json.error || 'Action failed');
        }
    }

    async function skipAction() {
        var fd = new FormData();
        fd.append('action', 'skip');
        var res = await fetch('/QUEUSYSTEM/api/teller.php', {method:'POST', body:fd});
        var json = await res.json();
        if (json.success) {
            currentTicket = null;
            renderCurrentServing(null);
            loadQueue();
            loadHeld();
            wsClient.send('skip', {ticket_id: json.ticket_id, counter_id: parseInt('<?= $_SESSION['counter_id'] ?? 0 ?>'), teller_id: parseInt('<?= $_SESSION['user_id'] ?? 0 ?>')});
        } else {
            console.log(json.error || 'Action failed');
        }
    }

    async function recallHeldAction() {
        wsClient.send('clear_monitor', {counter_id: parseInt('<?= $_SESSION['counter_id'] ?? 0 ?>')});
        var fd = new FormData();
        fd.append('action', 'recall_held');
        var res = await fetch('/QUEUSYSTEM/api/teller.php', {method:'POST', body:fd});
        var json = await res.json();
        if (json.success) {
            currentTicket = json.ticket;
            currentTicket.called_at = json.ticket.called_at || new Date().toISOString();
            renderCurrentServing(currentTicket, json.counter_name || '');
            wsClient.send('call_next', {ticket: json.ticket, counter_name: json.counter_name, counter_id: json.counter_id, teller_id: json.ticket.teller_id});
            loadQueue();
            loadHeld();
        } else {
            console.log(json.error || 'Action failed');
        }
    }

    $get('btn-call').onclick = callAction;
    $get('btn-recall').onclick = recallAction;
    $get('btn-hold').onclick = holdAction;
    $get('btn-serve').onclick = serveAction;
    $get('btn-recall-held').onclick = recallHeldAction;
    $get('btn-skip').onclick = skipAction;

    $get('btn-fullscreen').onclick = function() {
        if (!document.fullscreenElement) {
            document.documentElement.requestFullscreen().catch(function(err) {
                console.log('Fullscreen error:', err);
            });
        } else {
            document.exitFullscreen();
        }
    };

    document.addEventListener('fullscreenchange', function() {
        var icon = $get('fullscreen-icon');
        var text = $get('fullscreen-text');
        if (document.fullscreenElement) {
            icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 9V4.5M9 9H4.5M9 9L3.75 3.75M9 15v4.5M9 15H4.5M9 15l-5.25 5.25M15 9h4.5M15 9V4.5M15 9l5.25-5.25M15 15h4.5M15 15v4.5m0-4.25l5.25 5.25"/>';
            text.textContent = 'Exit Full Screen';
        } else {
            icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/>';
            text.textContent = 'Full Screen';
        }
    });

    setInterval(loadQueue, 1000);
    setInterval(loadHeld, 2000);

    setInterval(function() {
        renderCurrentServing(currentTicket, currentTicket && currentTicket.counter_name || '');
    }, 1000);

    window.addEventListener('load', function() {
        loadQueue();
        loadHeld();
        renderCurrentServing(null, '');
        loadSettings();
    });

    async function loadSettings() {
        try {
            var res = await fetch('/QUEUSYSTEM/api/admin.php?action=get_settings');
            var json = await res.json();
            if (json.success && json.settings.logo_path) {
                var logoImg = document.getElementById('teller-logo');
                var fallback = document.querySelector('.teller-logo-fallback');
                if (logoImg) {
                    logoImg.src = '/QUEUSYSTEM/' + json.settings.logo_path;
                    logoImg.classList.remove('hidden');
                }
                if (fallback) fallback.classList.add('hidden');
            }
        } catch(e) { console.error('loadSettings error:', e); }
    }
})();
</script>
<?php endif; ?>
</body>
</html>