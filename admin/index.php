<?php
session_start();
require_once __DIR__ . '/../config/db.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND is_active = 1");
    $stmt->execute([$_POST['username'] ?? '']);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($user && password_verify($_POST['password'] ?? '', $user['password']) && $user['role'] === 'admin') {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        header('Location: /QUEUSYSTEM/admin/');
        exit;
    } else {
        $error = 'Invalid credentials';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['logout'])) {
    session_destroy();
    header('Location: /QUEUSYSTEM/admin/');
    exit;
}

$isLoggedIn = isset($_SESSION['user_id']) && $_SESSION['role'] === 'admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
    <link rel="stylesheet" href="/QUEUSYSTEM/assets/css/app.css">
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
<body class="h-screen bg-gray-50 overflow-hidden admin-mode">

<?php if (!$isLoggedIn): ?>

<div class="h-screen flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl p-8 w-full max-w-sm">
        <div class="text-center mb-6">
            <div class="w-16 h-16 bg-pink-600 rounded-full flex items-center justify-center mx-auto mb-3">
                <span class="text-white font-bold text-2xl">Q</span>
            </div>
            <h1 class="text-2xl font-bold text-pink-600">Queue Admin</h1>
            <p class="text-slate-500 text-sm mt-1">Administrator Portal</p>
        </div>
        <?php if ($error): ?>
        <div class="bg-red-100 border border-red-300 text-red-700 px-4 py-2 rounded-lg text-sm mb-4"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="mb-3">
                <label class="block text-sm font-medium text-slate-700 mb-1">Username</label>
                <input type="text" name="username" class="w-full border border-pink-200 rounded-lg px-3 py-2 text-slate-800 focus:ring-2 focus:ring-pink-300 outline-none" placeholder="admin" autofocus required>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-slate-700 mb-1">Password</label>
                <div class="relative">
                    <input type="password" name="password" id="admin-password" class="w-full border border-pink-200 rounded-lg px-3 py-2 pr-10 text-slate-800 focus:ring-2 focus:ring-pink-300 outline-none" placeholder="admin123" required>
                    <button type="button" onclick="togglePassword('admin-password', this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                        <svg id="admin-eye-icon" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    </button>
                </div>
            </div>
            <button type="submit" name="login" class="w-full bg-pink-600 hover:bg-pink-700 text-white font-semibold py-3 rounded-lg transition">Login</button>
        </form>
    </div>
</div>

<?php else: ?>

<div class="flex" style="height: 100vh;">
    <aside class="w-56 bg-pink-700 text-white flex-shrink-0 flex flex-col">
        <div class="p-4 text-center border-b border-pink-600">
            <div class="w-12 h-12 bg-white rounded-full flex items-center justify-center mx-auto mb-2 overflow-hidden">
                <img id="sidebar-logo" src="/QUEUSYSTEM/assets/img/logo.png" alt="Logo" class="w-full h-full object-cover hidden" onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');">
                <span class="text-pink-600 font-bold text-lg sidebar-logo-fallback">Q</span>
            </div>
            <p class="font-semibold text-sm">Admin Panel</p>
        </div>
        <nav class="flex-1 py-3 space-y-1 overflow-y-auto" id="admin-nav">
            <button class="nav-btn w-full text-left px-4 py-2.5 text-sm hover:bg-pink-600 transition flex items-center gap-2" data-tab="dashboard">
                <span>&#9634;</span> Dashboard
            </button>
            <button class="nav-btn w-full text-left px-4 py-2.5 text-sm hover:bg-pink-600 transition flex items-center gap-2" data-tab="categories">
                <span>&#9776;</span> Categories
            </button>
            <button class="nav-btn w-full text-left px-4 py-2.5 text-sm hover:bg-pink-600 transition flex items-center gap-2" data-tab="tellers">
                <span>&#9733;</span> Teller Accounts
            </button>
            <button class="nav-btn w-full text-left px-4 py-2.5 text-sm hover:bg-pink-600 transition flex items-center gap-2" data-tab="counters">
                <span>&#9993;</span> Counters
            </button>
            <button class="nav-btn w-full text-left px-4 py-2.5 text-sm hover:bg-pink-600 transition flex items-center gap-2" data-tab="settings">
                <span>&#9881;</span> Settings
            </button>
            <button class="nav-btn w-full text-left px-4 py-2.5 text-sm hover:bg-pink-600 transition flex items-center gap-2" data-tab="reports">
                <span>&#9673;</span> Reports
            </button>
            <button class="nav-btn w-full text-left px-4 py-2.5 text-sm hover:bg-pink-600 transition flex items-center gap-2" data-tab="archive">
                <span>&#9632;</span> EOD Archive
            </button>
            <button class="nav-btn w-full text-left px-4 py-2.5 text-sm hover:bg-pink-600 transition flex items-center gap-2" data-tab="backup">
                <span>&#128229;</span> Backup
            </button>
        </nav>
        <div class="p-3 border-t border-pink-600">
            <form method="POST">
                <button type="submit" name="logout" class="w-full bg-pink-800 hover:bg-pink-900 text-white py-2 rounded-lg text-sm font-medium">Logout</button>
            </form>
        </div>
    </aside>

    <main class="flex-1 overflow-y-auto p-6" id="admin-content">
    </main>
</div>

<div id="modal-overlay" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
    <div id="modal-content" class="bg-white rounded-2xl shadow-2xl p-6 w-full max-w-md mx-4"></div>
</div>

<div id="confirm-overlay" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
    <div id="confirm-modal" class="bg-white rounded-2xl shadow-2xl p-6 w-full max-w-sm mx-4 text-center"></div>
</div>

<script src="/QUEUSYSTEM/assets/js/ws-client.js"></script>
<script>
(function() {
    var currentTab = 'dashboard';
    var charts = {};

    function $(id) { return document.getElementById(id); }

    function showSuccessModal(message) {
        var overlay = $('confirm-overlay');
        var modal = $('confirm-modal');
        modal.innerHTML = '<div class="text-4xl mb-3">✅</div><p class="text-slate-700 font-semibold text-lg mb-4">' + esc(message) + '</p><button onclick="hideConfirmModal()" class="bg-pink-600 hover:bg-pink-700 text-white px-6 py-2 rounded-lg font-semibold">OK</button>';
        overlay.classList.remove('hidden');
        overlay.classList.add('flex');
    }

    function showErrorModal(message) {
        var overlay = $('confirm-overlay');
        var modal = $('confirm-modal');
        modal.innerHTML = '<div class="text-4xl mb-3">❌</div><p class="text-slate-700 font-semibold text-lg mb-4">' + esc(message) + '</p><button onclick="hideConfirmModal()" class="bg-red-600 hover:bg-red-700 text-white px-6 py-2 rounded-lg font-semibold">OK</button>';
        overlay.classList.remove('hidden');
        overlay.classList.add('flex');
    }

    function showReorderConfirmModal() {
        var overlay = $('confirm-overlay');
        var modal = $('confirm-modal');
        modal.innerHTML = '<div class="text-4xl mb-3">📋</div><p class="text-slate-700 font-semibold text-lg mb-2">Save Changes?</p><p class="text-slate-500 text-sm mb-4">Category order has changed. Save the new order?</p><div class="flex gap-3 justify-center"><button onclick="hideConfirmModal()" class="bg-slate-200 hover:bg-slate-300 text-slate-700 px-5 py-2 rounded-lg font-semibold">Cancel</button><button onclick="saveCatOrder()" class="bg-pink-600 hover:bg-pink-700 text-white px-5 py-2 rounded-lg font-semibold">Save</button></div>';
        overlay.classList.remove('hidden');
        overlay.classList.add('flex');
    }

    function hideConfirmModal() {
        var overlay = $('confirm-overlay');
        var modal = $('confirm-modal');
        if (overlay) { overlay.classList.add('hidden'); overlay.classList.remove('flex'); }
        if (modal) modal.innerHTML = '';
    }

    window.hideConfirmModal = hideConfirmModal;

    function showTab(tab) {
        currentTab = tab;
        var navBtns = document.querySelectorAll('.nav-btn');
        navBtns.forEach(function(b) { b.style.backgroundColor = ''; });
        var activeBtn = document.querySelector('[data-tab="' + tab + '"]');
        if (activeBtn) activeBtn.style.backgroundColor = '#831843';
        var content = $('admin-content');
        if (tab === 'categories') {
            content.innerHTML = getCategoriesHTML();
            loadCategories();
        } else if (tab === 'dashboard') {
            content.innerHTML = getDashboardHTML(); initDashboard();
        } else if (tab === 'tellers') {
            content.innerHTML = getTellersHTML(); initTellers();
        } else if (tab === 'counters') {
            content.innerHTML = getCountersHTML(); initCounters();
        } else if (tab === 'settings') {
            content.innerHTML = getSettingsHTML(); initSettings();
        } else if (tab === 'reports') {
            content.innerHTML = getReportsHTML(); initReports();
        } else if (tab === 'archive') {
            content.innerHTML = getArchiveHTML(); initArchive();
        } else if (tab === 'backup') {
            content.innerHTML = getBackupHTML(); initBackup();
        }
    }

    function esc(s) { if (s == null) return ''; s = String(s); return s.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,"&#39;"); }

    function getDashboardHTML() {
        return '<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-6 gap-4 mb-6">' +
            '<div class="bg-white rounded-xl shadow-sm border border-pink-100 p-4 text-center"><div class="text-3xl font-bold text-pink-600" id="stat-total">-</div><div class="text-xs text-slate-500 mt-1">Total Today</div></div>' +
            '<div class="bg-white rounded-xl shadow-sm border border-pink-100 p-4 text-center"><div class="text-3xl font-bold text-amber-500" id="stat-waiting">-</div><div class="text-xs text-slate-500 mt-1">Waiting</div></div>' +
            '<div class="bg-white rounded-xl shadow-sm border border-pink-100 p-4 text-center"><div class="text-3xl font-bold text-blue-500" id="stat-serving">-</div><div class="text-xs text-slate-500 mt-1">Serving</div></div>' +
            '<div class="bg-white rounded-xl shadow-sm border border-pink-100 p-4 text-center"><div class="text-3xl font-bold text-green-500" id="stat-completed">-</div><div class="text-xs text-slate-500 mt-1">Completed</div></div>' +
            '<div class="bg-white rounded-xl shadow-sm border border-pink-100 p-4 text-center"><div class="text-3xl font-bold text-red-400" id="stat-missed">-</div><div class="text-xs text-slate-500 mt-1">Missed</div></div>' +
            '<div class="bg-white rounded-xl shadow-sm border border-pink-100 p-4 text-center"><div class="text-3xl font-bold" id="stat-longest-wait">-</div><div class="text-xs text-slate-500 mt-1">Longest Wait</div></div>' +
            '</div>' +
            '<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">' +
            '<div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-pink-100 p-4"><h3 class="font-semibold text-slate-700 mb-3">Hourly Traffic (0-23)</h3><canvas id="chart-hourly" height="180"></canvas></div>' +
            '<div class="bg-white rounded-xl shadow-sm border border-pink-100 p-4"><h3 class="font-semibold text-slate-700 mb-3">By Category</h3><canvas id="chart-category" height="180"></canvas></div>' +
            '</div>' +
            '<div class="bg-white rounded-xl shadow-sm border border-pink-100 p-4 mb-4">' +
            '<h3 class="font-semibold text-slate-700 mb-3">REAL-TIME COUNTER ACTIVITY</h3>' +
            '<div class="overflow-x-auto"><table class="w-full text-sm">' +
            '<thead><tr class="border-b border-gray-200"><th class="text-left px-3 py-2 text-xs font-semibold text-slate-500 uppercase">Counter</th><th class="text-left px-3 py-2 text-xs font-semibold text-slate-500 uppercase">Teller</th><th class="text-center px-3 py-2 text-xs font-semibold text-slate-500 uppercase">Serving</th><th class="text-center px-3 py-2 text-xs font-semibold text-slate-500 uppercase">Status</th><th class="text-right px-3 py-2 text-xs font-semibold text-slate-500 uppercase">Served Today</th></tr></thead>' +
            '<tbody id="counter-activity-tbody"></tbody></table></div></div>' +
            '<div class="mt-4 flex items-center gap-2 text-sm text-slate-500"><span class="w-2 h-2 rounded-full" id="conn-dot"></span><span id="ws-status">Connecting</span></div>';
    }

    function getCategoriesHTML() {
        return '<div class="flex items-center justify-between mb-4"><h2 class="text-xl font-bold text-slate-800">Categories</h2><button onclick="editCat(0,\'\',\'\',0,1)" class="bg-pink-600 hover:bg-pink-700 text-white px-4 py-2 rounded-lg text-sm font-semibold">+ Add Category</button></div>' +
            '<div class="bg-white rounded-xl shadow-sm border border-pink-100 overflow-hidden"><table class="w-full text-sm">' +
            '<thead><tr class="bg-pink-50 text-left text-xs font-semibold text-slate-500 uppercase"><th class="px-4 py-3 w-12 text-center">#</th><th class="px-4 py-3 w-8"></th><th class="px-4 py-3">Name</th><th class="px-4 py-3">Prefix</th><th class="px-4 py-3 text-center">Active</th><th class="px-4 py-3 text-center">Actions</th></tr></thead>' +
            '<tbody id="cat-tbody" class="drag-sortable"></tbody></table></div>';
    }

    function getTellersHTML() {
        return '<div class="flex items-center justify-between mb-4"><h2 class="text-xl font-bold text-slate-800">Teller Accounts</h2><button onclick="editUser(0,\'\',0,\'\',1)" class="bg-pink-600 hover:bg-pink-700 text-white px-4 py-2 rounded-lg text-sm font-semibold">+ Add Teller</button></div>' +
            '<div class="bg-white rounded-xl shadow-sm border border-pink-100 overflow-hidden"><table class="w-full text-sm">' +
            '<thead><tr class="bg-pink-50 text-left text-xs font-semibold text-slate-500 uppercase"><th class="px-4 py-3">Username</th><th class="px-4 py-3">Counter</th><th class="px-4 py-3">Categories</th><th class="px-4 py-3 text-center">Status</th><th class="px-4 py-3 text-center">Actions</th></tr></thead>' +
            '<tbody id="user-tbody"></tbody></table></div>';
    }

    function getCountersHTML() {
        return '<div class="flex items-center justify-between mb-4"><h2 class="text-xl font-bold text-slate-800">Counters</h2><button onclick="editCounter(0,\'\',\'\')" class="bg-pink-600 hover:bg-pink-700 text-white px-4 py-2 rounded-lg text-sm font-semibold">+ Add Counter</button></div>' +
            '<div class="bg-white rounded-xl shadow-sm border border-pink-100 overflow-hidden"><table class="w-full text-sm">' +
            '<thead><tr class="bg-pink-50 text-left text-xs font-semibold text-slate-500 uppercase"><th class="px-4 py-3">Name</th><th class="px-4 py-3">Label</th><th class="px-4 py-3 text-center">Actions</th></tr></thead>' +
            '<tbody id="counter-manage-tbody"></tbody></table></div>';
    }

    function getSettingsHTML() {
        return '<h2 class="text-xl font-bold text-slate-800 mb-4">Settings</h2>' +
            '<div class="flex flex-col lg:flex-row gap-6">' +
            '<div class="lg:w-[58%] space-y-4">' +
            '<div class="bg-white rounded-2xl shadow-md border border-pink-100 p-6">' +
            '<h3 class="text-lg font-bold text-slate-800 mb-4">System Settings</h3>' +
            '<form id="settings-form" class="space-y-4">' +
            '<div class="flex items-center gap-4">' +
            '<div id="logo-preview" class="w-16 h-16 bg-pink-100 rounded-lg flex items-center justify-center overflow-hidden flex-shrink-0">' +
            '<span class="text-pink-400 text-2xl font-bold" id="logo-placeholder">Q</span>' +
            '<img id="logo-img" class="hidden w-full h-full object-contain" src="" alt="Logo" onerror="console.log(\'[logo-img] onerror: failed to load\'); this.classList.add(\'hidden\'); this.previousElementSibling.classList.remove(\'hidden\');">' +
            '</div>' +
            '<div class="flex-1">' +
            '<label class="block text-sm font-medium text-slate-700 mb-1">System Logo</label>' +
            '<input type="file" id="s-logo" accept="image/*" onchange="previewLogo(this)" class="w-full text-sm text-slate-500 file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:bg-pink-100 file:text-pink-700 hover:file:bg-pink-200 file:font-medium file:cursor-pointer">' +
            '<input type="hidden" name="logo_path" id="s-logo-path" value="">' +
            '</div>' +
            '</div>' +
            '<div><label class="block text-sm font-medium text-slate-700 mb-1">System Name</label><input type="text" name="system_name" id="s-system-name" oninput="refreshPreview()" class="w-full border border-pink-200 rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-pink-300" placeholder="My Queue System"></div>' +
            '<div><label class="block text-sm font-medium text-slate-700 mb-1">Ticket Header (printed on receipt)</label><input type="text" name="ticket_header" id="s-header" oninput="refreshPreview()" class="w-full border border-pink-200 rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-pink-300"></div>' +
            '<div><label class="block text-sm font-medium text-slate-700 mb-1">Ticket Footer</label><input type="text" name="ticket_footer" id="s-footer" oninput="refreshPreview()" class="w-full border border-pink-200 rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-pink-300"></div>' +
            '<div class="flex gap-6">' +
            '<label class="flex items-center gap-2"><input type="checkbox" name="show_date" id="s-show-date" onchange="refreshPreview()" class="accent-pink-600"><span class="text-sm text-slate-600">Show Date</span></label>' +
            '<label class="flex items-center gap-2"><input type="checkbox" name="show_time" id="s-show-time" onchange="refreshPreview()" class="accent-pink-600"><span class="text-sm text-slate-600">Show Time</span></label>' +
            '</div>' +
            '<div class="grid grid-cols-2 gap-3">' +
            '<div><label class="block text-sm font-medium text-slate-700 mb-1">Printer IP</label><input type="text" name="printer_ip" id="s-printer-ip" class="w-full border border-pink-200 rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-pink-300" placeholder="192.168.1.25"></div>' +
            '<div><label class="block text-sm font-medium text-slate-700 mb-1">Printer Port</label><input type="number" name="printer_port" id="s-printer-port" class="w-full border border-pink-200 rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-pink-300" placeholder="9100"></div>' +
            '</div>' +
            '<button type="submit" class="bg-pink-600 hover:bg-pink-700 text-white px-6 py-2 rounded-lg font-semibold">Save Settings</button>' +
            '</form></div>' +

            '<div class="bg-white rounded-2xl shadow-md border border-pink-100 p-6">' +
            '<h3 class="text-lg font-bold text-slate-800 mb-4">Account Password Reset</h3>' +
            '<form id="password-form" class="space-y-4">' +
            '<div><label class="block text-sm font-medium text-slate-700 mb-1">Select Account Type</label>' +
            '<select id="pwd-account-type" onchange="loadAccountsForType()" class="w-full border border-pink-200 rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-pink-300">' +
            '<option value="">Choose...</option><option value="admin">Admin Accounts</option><option value="teller">Teller Accounts</option></select></div>' +
            '<div><label class="block text-sm font-medium text-slate-700 mb-1">Select Account</label>' +
            '<select id="pwd-account-select" class="w-full border border-pink-200 rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-pink-300">' +
            '<option value="">Select account type first...</option></select></div>' +
            '<div><label class="block text-sm font-medium text-slate-700 mb-1">New Password</label>' +
            '<input type="password" id="pwd-new" class="w-full border border-pink-200 rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-pink-300" placeholder="Enter new password"></div>' +
            '<div><label class="block text-sm font-medium text-slate-700 mb-1">Confirm New Password</label>' +
            '<input type="password" id="pwd-confirm" class="w-full border border-pink-200 rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-pink-300" placeholder="Confirm password"></div>' +
            '<button type="button" onclick="updatePassword()" class="w-full bg-pink-700 hover:bg-pink-800 text-white font-bold py-2 px-4 rounded-xl">Update Password</button>' +
            '</form></div>' +

            '<div class="bg-white rounded-2xl shadow-md border border-pink-100 p-6">' +
            '<h3 class="text-lg font-bold text-slate-800 mb-4">Create Admin Account</h3>' +
            '<form id="create-admin-form" class="space-y-4">' +
            '<div><label class="block text-sm font-medium text-slate-700 mb-1">Username</label>' +
            '<input type="text" id="new-admin-username" class="w-full border border-pink-200 rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-pink-300" placeholder="Enter username"></div>' +
            '<div><label class="block text-sm font-medium text-slate-700 mb-1">Password</label>' +
            '<input type="password" id="new-admin-password" class="w-full border border-pink-200 rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-pink-300" placeholder="Enter password"></div>' +
            '<div><label class="block text-sm font-medium text-slate-700 mb-1">Confirm Password</label>' +
            '<input type="password" id="new-admin-password-confirm" class="w-full border border-pink-200 rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-pink-300" placeholder="Confirm password"></div>' +
            '<button type="button" onclick="createAdminAccount()" class="w-full bg-pink-600 hover:bg-pink-700 text-white font-bold py-2 px-4 rounded-xl">Create Admin Account</button>' +
            '</form></div>' +

            '<div class="bg-white rounded-2xl shadow-md border border-red-200 p-6">' +
            '<h3 class="text-lg font-bold text-red-600 mb-2">Danger Zone</h3>' +
            '<p class="text-sm text-slate-500 mb-3">This will permanently delete all queue tickets (completed, waiting, held, etc.). This cannot be undone.</p>' +
            '<button onclick="deleteAllData()" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg font-semibold text-sm">Delete All Queue Data</button>' +
            '</div>' +
            '</div>' +

            '<div class="lg:w-[40%] space-y-4">' +
            '<div class="bg-white rounded-2xl shadow-md border border-pink-100 p-6">' +
            '<h3 class="text-lg font-bold text-slate-800 mb-3">Ticket Preview</h3>' +
            '<div id="ticket-preview" class="bg-white border-2 border-dashed border-pink-300 rounded-lg p-6 max-w-xs mx-auto text-center">' +
            '<div id="tp-system-name" class="text-sm font-bold text-pink-700 mb-1">Queue System</div>' +
            '<div id="tp-header" class="text-sm font-semibold text-slate-700 mb-2">Queue Management System</div>' +
            '<div id="tp-number" class="text-5xl font-bold text-pink-600 mb-1">ABC-001</div>' +
            '<div id="tp-category" class="text-sm text-slate-500 mb-3">Category Name</div>' +
            '<div id="tp-datetime" class="text-xs text-slate-400 mb-2">2026-05-17  12:00</div>' +
            '<div id="tp-footer" class="text-xs text-slate-400">Thank you for your patience!</div>' +
            '</div>' +
            '<div class="flex gap-3 mt-4 justify-center">' +
            '<button onclick="testPrint()" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg font-semibold text-sm">Test Print</button>' +
            '<button onclick="refreshPreview()" class="bg-pink-100 hover:bg-pink-200 text-pink-700 px-4 py-2 rounded-lg font-semibold text-sm">Refresh Preview</button>' +
            '</div></div>' +
            '</div>';
    }

    function getReportsHTML() {
        return '<h2 class="text-xl font-bold text-slate-800 mb-4">Reports</h2>' +
            '<div class="bg-white rounded-xl shadow-sm border border-pink-100 p-6 mb-4 flex flex-wrap gap-4 items-end">' +
            '<div><label class="block text-sm font-medium text-slate-700 mb-1">Report Name</label><input type="text" id="report-name" class="border border-pink-200 rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-pink-300 w-48" placeholder="Daily Report"></div>' +
            '<div><label class="block text-sm font-medium text-slate-700 mb-1">Date</label><input type="date" id="report-date" class="border border-pink-200 rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-pink-300"></div>' +
            '<button onclick="loadReport()" class="bg-pink-600 hover:bg-pink-700 text-white px-4 py-2 rounded-lg font-semibold">Load Report</button>' +
            '<button onclick="saveReport()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-semibold">Save Report</button>' +
            '<button onclick="exportReport()" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg font-semibold">Export CSV</button>' +
            '</div>' +
            '<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">' +
            '<div class="bg-white rounded-xl shadow-sm border border-pink-100 p-4 text-center"><div class="text-2xl font-bold text-pink-600" id="rep-total">0</div><div class="text-xs text-slate-500">Total</div></div>' +
            '<div class="bg-white rounded-xl shadow-sm border border-pink-100 p-4 text-center"><div class="text-2xl font-bold text-blue-500" id="rep-avg-wait">0</div><div class="text-xs text-slate-500">Avg Wait (min)</div></div>' +
            '<div class="bg-white rounded-xl shadow-sm border border-pink-100 p-4 text-center"><div class="text-2xl font-bold text-green-500" id="rep-avg-serve">0</div><div class="text-xs text-slate-500">Avg Serve (min)</div></div>' +
            '<div class="bg-white rounded-xl shadow-sm border border-pink-100 p-4 text-center"><div class="text-2xl font-bold text-amber-500" id="rep-busiest">-</div><div class="text-xs text-slate-500">Busiest Hour</div></div>' +
            '</div>' +
            '<div class="bg-white rounded-xl shadow-sm border border-pink-100 overflow-hidden"><table class="w-full text-sm"><thead><tr class="bg-pink-50 text-left text-xs font-semibold text-slate-500 uppercase">' +
            '<th class="px-4 py-3">Ticket</th><th class="px-4 py-3">Category</th><th class="px-4 py-3">Counter</th><th class="px-4 py-3">Teller</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Created</th><th class="px-4 py-3">Wait</th><th class="px-4 py-3">Serve</th>' +
            '</tr></thead><tbody id="report-tbody"></tbody></table></div>';
    }

    function getArchiveHTML() {
        return '<h2 class="text-xl font-bold text-slate-800 mb-4">End of Day Archive</h2>' +
            '<div class="bg-white rounded-xl shadow-sm border border-pink-100 p-6 mb-4 flex items-center justify-between">' +
            '<div><p class="text-sm text-slate-500">Today\'s tickets: <span class="font-bold text-pink-600" id="eod-count">-</span></p></div>' +
            '<button onclick="runArchive()" class="bg-amber-500 hover:bg-amber-600 text-white px-4 py-2 rounded-lg font-semibold text-sm">Run EOD Archive</button>' +
            '</div>' +
            '<div class="bg-white rounded-xl shadow-sm border border-pink-100 overflow-hidden"><table class="w-full text-sm">' +
            '<thead><tr class="bg-pink-50 text-left text-xs font-semibold text-slate-500 uppercase"><th class="px-4 py-3">Date</th><th class="px-4 py-3">Ticket Count</th><th class="px-4 py-3 text-center">Action</th></tr></thead>' +
            '<tbody id="archive-tbody"></tbody></table></div>' +
            '<div id="archive-detail-panel" class="hidden mt-4"></div>';
    }

    function getBackupHTML() {
        return '<h2 class="text-xl font-bold text-slate-800 mb-4">Backup & Restore</h2>' +

            '<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">' +

            '<div class="bg-white rounded-xl shadow-sm border border-pink-100 p-6">' +
            '<h3 class="font-bold text-slate-700 mb-4 flex items-center gap-2"><span class="text-pink-600">&#128230;</span> Export Database</h3>' +
            '<div class="flex flex-wrap gap-3">' +
            '<button onclick="exportSQL()" class="bg-pink-600 hover:bg-pink-700 text-white px-4 py-2 rounded-lg font-semibold text-sm flex items-center gap-2">' +
            '<span>&#128190;</span> Export to SQL</button>' +
            '<button onclick="exportExcel()" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg font-semibold text-sm flex items-center gap-2">' +
            '<span>&#128203;</span> Export to Excel</button>' +
            '</div>' +
            '</div>' +

            '<div class="bg-white rounded-xl shadow-sm border border-pink-100 p-6">' +
            '<h3 class="font-bold text-slate-700 mb-4 flex items-center gap-2"><span class="text-pink-600">&#128196;</span> Import Database</h3>' +
            '<div class="flex flex-wrap gap-3 items-end">' +
            '<div class="flex-1 min-w-[200px]">' +
            '<label class="block text-sm font-medium text-slate-700 mb-1">Select .sql File</label>' +
            '<input type="file" id="import-sql-file" accept=".sql" class="w-full border border-pink-200 rounded-lg px-3 py-2 text-sm">' +
            '</div>' +
            '<button onclick="importSQL()" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg font-semibold text-sm flex items-center gap-2">' +
            '<span>&#8659;</span> Import SQL</button>' +
            '</div>' +
            '<p class="text-xs text-amber-600 mt-2 font-medium">⚠️ Warning: This will replace all existing data!</p>' +
            '</div>' +
            '</div>' +

            '<div class="bg-white rounded-xl shadow-sm border border-pink-100 p-6">' +
            '<h3 class="font-bold text-slate-700 mb-4 flex items-center gap-2"><span class="text-pink-600">&#128339;</span> Automated Backup Settings</h3>' +
            '<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">' +
            '<div>' +
            '<label class="block text-sm font-medium text-slate-700 mb-1">Time</label>' +
            '<input type="time" id="backup-time" value="02:00" class="w-full border border-pink-200 rounded-lg px-3 py-2">' +
            '</div>' +
            '<div>' +
            '<label class="block text-sm font-medium text-slate-700 mb-1">Frequency</label>' +
            '<select id="backup-frequency" class="w-full border border-pink-200 rounded-lg px-3 py-2">' +
            '<option value="daily">Daily</option>' +
            '<option value="weekly">Weekly</option>' +
            '<option value="monthly">Monthly</option>' +
            '</select>' +
            '</div>' +
            '<div>' +
            '<label class="block text-sm font-medium text-slate-700 mb-1">Day of Week</label>' +
            '<select id="backup-day" class="w-full border border-pink-200 rounded-lg px-3 py-2">' +
            '<option value="1">Monday</option>' +
            '<option value="2">Tuesday</option>' +
            '<option value="3">Wednesday</option>' +
            '<option value="4">Thursday</option>' +
            '<option value="5">Friday</option>' +
            '<option value="6">Saturday</option>' +
            '<option value="0">Sunday</option>' +
            '</select>' +
            '</div>' +
            '</div>' +
            '<div class="mb-4">' +
            '<label class="block text-sm font-medium text-slate-700 mb-1">Backup Destination Folder</label>' +
            '<input type="text" id="backup-folder" placeholder="e.g., C:\\xampp\\backups" class="w-full border border-pink-200 rounded-lg px-3 py-2 text-sm font-mono">' +
            '</div>' +
            '<div class="flex items-center gap-3">' +
            '<button onclick="saveBackupSettings()" class="bg-pink-600 hover:bg-pink-700 text-white px-4 py-2 rounded-lg font-semibold text-sm">Save Settings</button>' +
            '<span id="backup-settings-status" class="text-sm text-green-600 font-medium hidden">Saved!</span>' +
            '</div>' +
            '<div id="backup-next-run" class="mt-3 text-xs text-slate-500"></div>' +
            '</div>' +
            '<div class="bg-white rounded-xl shadow-sm border border-pink-100 p-6">' +
            '<h3 class="font-bold text-slate-700 mb-3 flex items-center gap-2"><span class="text-pink-600">&#128193;</span> Existing Backups</h3>' +
            '<div id="backup-list" class="text-sm text-slate-500">Loading...</div>' +
            '</div>';
    }

    async function api(action, data) {
        var fd = new FormData();
        fd.append('action', action);
        if (data) { for (var k in data) { fd.append(k, data[k]); } }
        var r = await fetch('/QUEUSYSTEM/api/admin.php', {method:'POST', body:fd});
        return r.json();
    }

    async function loadStats() {
        var json = await api('get_stats');
        if (!json.success) {
            console.log('[loadStats] API call failed');
            return;
        }
        var s = json.stats;
        console.log('[loadStats] Received stats:', s.counters ? s.counters.length + ' counters' : 'no counters');
        var el = function(id, val) { var e = $(id); if (e) e.textContent = val; };
        el('stat-total', s.total_tickets);
        el('stat-waiting', s.waiting);
        el('stat-serving', s.serving);
        el('stat-completed', s.completed);
        el('stat-missed', s.missed);
        var lw = $('stat-longest-wait');
        if (lw) {
            var mins = Math.round(s.longest_wait || 0);
            lw.textContent = mins + 'm';
            lw.className = mins > 20 ? 'text-3xl font-bold text-amber-500' : 'text-3xl font-bold text-slate-600';
        }
        var dot = $('conn-dot');
        if (dot) dot.className = 'w-2 h-2 rounded-full bg-green-500';

        if (s.per_category && s.per_category.length > 0 && charts.cat) {
            charts.cat.data.labels = s.per_category.map(function(c){ return c.name; });
            charts.cat.data.datasets[0].data = s.per_category.map(function(c){ return c.count; });
            charts.cat.update('none');
        }
        if (s.hourly && charts.hourly) {
            charts.hourly.data.datasets[0].data = s.hourly;
            charts.hourly.update('none');
        }
        console.log('[loadStats] Calling renderCounterGrid with', (s.counters || []).length, 'counters');
        renderCounterGrid(s.counters || []);
    }

    function renderCounterGrid(counters) {
        var tbody = $('counter-activity-tbody');
        if (!tbody) {
            console.log('[renderCounterGrid] tbody NOT found (dashboard not visible)');
            return;
        }
        console.log('[renderCounterGrid] Rendering', counters ? counters.length : 'undefined', 'counters');
        if (!counters || counters.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center text-slate-400 py-4">No counters configured</td></tr>';
            return;
        }
        var html = '';
        for (var i = 0; i < counters.length; i++) {
            var c = counters[i];
            var counterName = c.counter_name || ('Counter ' + (c.id || '?'));
            var tellerName = c.teller_name || null;
            var ticketNum = (c.ticket_number && c.ticket_number !== null && c.ticket_number !== '') ? c.ticket_number : '-';
            var servedToday = parseInt(c.served_today) || 0;
            var currentStatus = c.current_status || null;
            var isOnline = tellerName && (currentStatus === 'calling' || currentStatus === 'serving');
            var status = isOnline ? 'Online' : (tellerName ? 'Break' : 'Offline');
            var statusColor = isOnline ? 'text-green-600' : (tellerName ? 'text-amber-500' : 'text-slate-400');
            html += '<tr class="border-b border-gray-100 hover:bg-pink-50 transition">' +
                '<td class="px-3 py-2 font-medium text-slate-700">' + counterName + '</td>' +
                '<td class="px-3 py-2 text-slate-600">' + (tellerName ? tellerName : '<span class="text-slate-400">Unassigned</span>') + '</td>' +
                '<td class="px-3 py-2 text-center font-mono text-pink-600 font-semibold">' + ticketNum + '</td>' +
                '<td class="px-3 py-2 text-center"><span class="px-2 py-1 rounded-full text-xs font-medium ' + statusColor + '">' + status + '</span></td>' +
                '<td class="px-3 py-2 text-right font-semibold text-slate-700">' + servedToday + '</td></tr>';
        }
        tbody.innerHTML = html;
    }

    function initDashboard() {
        if (typeof Chart === 'undefined') return;
        var catCanvas = $('chart-category');
        var hrCanvas = $('chart-hourly');
        if (!catCanvas || !hrCanvas) return;
        charts.cat = new Chart(catCanvas, {
            type: 'doughnut',
            data: { labels:[], datasets:[{ data:[], backgroundColor:['#ec4899','#f472b6','#fb7185','#f43f5e','#e11d48','#be185d','#9d174d'] }] },
            options: { responsive:true, animation: false, plugins:{ legend:{ position:'bottom' } } }
        });
        var hourLabels = Array.from({length:24},function(_,i){return i;});
        charts.hourly = new Chart(hrCanvas, {
            type: 'line',
            data: {
                labels: hourLabels,
                datasets: [{
                    data: [],
                    borderColor: '#ec4899',
                    backgroundColor: 'rgba(236, 72, 153, 0.15)',
                    fill: true,
                    tension: 0.4,
                    pointRadius: 2,
                    pointHoverRadius: 5
                }]
            },
            options: {
                responsive:true,
                plugins:{ legend:{ display:false } },
                scales:{
                    x:{ grid:{ display:false }, ticks:{ maxTicksLimit:12 } },
                    y:{ beginAtZero:true, minTicksLimit:5 }
                }
            }
        });
        loadStats();
        setInterval(loadStats, 1000);
    }

function initCategoriesDrag() {
        var tbody = $('cat-tbody');
        if (!tbody) return;
        var dragged = null;

        tbody.querySelectorAll('tr').forEach(function(row) {
            row.style.cursor = 'grab';
            row.setAttribute('draggable', 'true');

            row.addEventListener('dragstart', function(e) {
                dragged = row;
                row.style.opacity = '0.4';
                e.dataTransfer.effectAllowed = 'move';
            });

            row.addEventListener('dragend', function(e) {
                row.style.opacity = '1';
                dragged = null;
                document.querySelectorAll('.drag-target').forEach(function(el) { el.classList.remove('drag-target', 'border-l-4', 'border-pink-400'); });
            });

            row.addEventListener('dragover', function(e) {
                e.preventDefault();
                e.dataTransfer.dropEffect = 'move';
                if (row === dragged) return;
                document.querySelectorAll('.drag-target').forEach(function(el) { el.classList.remove('drag-target', 'border-l-4', 'border-pink-400'); });
                row.classList.add('drag-target', 'border-l-4', 'border-pink-400');
            });

            row.addEventListener('dragleave', function(e) {
                if (!row.contains(e.relatedTarget)) {
                    row.classList.remove('drag-target', 'border-l-4', 'border-pink-400');
                }
            });

            row.addEventListener('drop', function(e) {
                e.preventDefault();
                if (row === dragged) return;
                row.classList.remove('drag-target', 'border-l-4', 'border-pink-400');
                if (dragged && dragged.parentNode === tbody) {
                    var rows = Array.from(tbody.querySelectorAll('tr'));
                    var draggedIndex = rows.indexOf(dragged);
                    var dropIndex = rows.indexOf(row);
                    if (draggedIndex < dropIndex) {
                        tbody.insertBefore(dragged, row.nextSibling);
                    } else {
                        tbody.insertBefore(dragged, row);
                    }
                    saveCatOrder();
                }
            });
        });
    }

async function saveCatOrder() {
        var btn = document.querySelector('[onclick="saveCatOrder()"]');
        if (btn) btn.disabled = true;
        var tbody = $('cat-tbody');
        if (!tbody) { if (btn) btn.disabled = false; return; }
        var rows = Array.from(tbody.querySelectorAll('tr'));
        if (rows.length === 0) { if (btn) btn.disabled = false; return; }
        var orderData = rows.map(function(row, idx) {
            var cells = row.querySelectorAll('td');
            return { id: parseInt(cells[2].getAttribute('data-id')), sort_order: idx + 1 };
        });
        var json = await fetch('/QUEUSYSTEM/api/categories.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'reorder', order: orderData })
        }).then(function(r) { return r.json(); });
        if (json.success) {
            wsClient.send('category_update', {});
            showSuccessModal('Category order saved');
        } else {
            showErrorModal('Error: ' + (json.error || 'Unknown'));
        }
        if (btn) btn.disabled = false;
    }

    async function loadCategories() {
        var catRes = await fetch('/QUEUSYSTEM/api/categories.php');
        var catJson = await catRes.json();
        if (!catJson.success) return;
        var tbody = $('cat-tbody');
        if (!tbody) return;
        tbody.innerHTML = '';
        if (!catJson.categories || catJson.categories.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" class="px-4 py-6 text-center text-slate-400 text-sm">No categories yet. Add one above.</td></tr>';
        } else {
            catJson.categories.forEach(function(c, idx) {
                var row = document.createElement('tr');
                row.className = 'border-t border-pink-100 hover:bg-pink-50';
                row.innerHTML =
                    '<td class="px-4 py-2 text-center">' + (idx + 1) + '</td>' +
                    '<td class="px-4 py-2"><span class="drag-handle cursor-grab text-slate-400">&#9776;</span></td>' +
                    '<td class="px-4 py-2 font-medium text-slate-700" data-id="' + c.id + '">' + esc(c.name) + '</td>' +
                    '<td class="px-4 py-2 font-mono text-pink-600">' + esc(c.prefix) + '</td>' +
                    '<td class="px-4 py-2 text-center">' +
                    '<input type="checkbox" class="accent-pink-600" ' + (c.is_active==1?'checked':'') + ' onchange="toggleCat(' + c.id + ')">' +
                    '</td>' +
                    '<td class="px-4 py-2 text-center"><button onclick="editCat(' + c.id + ',\'' + esc(c.name) + '\',\'' + esc(c.prefix) + '\',' + c.sort_order + ',' + c.is_active + ')" class="text-pink-600 hover:text-pink-800 mr-2">Edit</button><button onclick="deleteCat(' + c.id + ')" class="text-red-500 hover:text-red-700">Delete</button></td>';
                tbody.appendChild(row);
            });
        }
        initCategoriesDrag();
    }

    async function toggleCat(id) {
        await fetch('/QUEUSYSTEM/api/categories.php', {method:'POST', body: new URLSearchParams({action:'toggle', id:id})});
        wsClient.send('category_update', {});
    }

    async function deleteCat(id) {
        if (!confirm('Delete this category? This cannot be undone.')) return;
        var json = await api('delete_category', {id: id});
        if (json.success) { showTab('categories'); wsClient.send('category_update', {}); }
        else alert(json.error || 'Failed');
    }

    function editCat(id, name, prefix, sort_order, is_active) {
        $('modal-content').innerHTML =
            '<h3 class="text-xl font-bold text-slate-800 mb-4">Edit Category</h3>' +
            '<form onsubmit="saveCat(event, ' + id + ')" class="space-y-3">' +
            '<div><label class="block text-sm text-slate-600 mb-1">Name</label><input type="text" id="cm-name" value="' + esc(name) + '" class="w-full border border-pink-200 rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-pink-300" required></div>' +
            '<div><label class="block text-sm text-slate-600 mb-1">Prefix (max 5)</label><input type="text" id="cm-prefix" value="' + esc(prefix) + '" maxlength="5" class="w-full border border-pink-200 rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-pink-300 uppercase" required></div>' +
            '<div><label class="block text-sm text-slate-600 mb-1">Sort Order</label><input type="number" id="cm-sort" value="' + sort_order + '" class="w-full border border-pink-200 rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-pink-300"></div>' +
            '<div><label class="flex items-center gap-2"><input type="checkbox" id="cm-active" ' + (is_active==1?'checked':'') + '><span class="text-sm text-slate-600">Active</span></label></div>' +
            '<div class="flex gap-3 mt-4"><button type="submit" class="flex-1 bg-pink-600 hover:bg-pink-700 text-white py-2 rounded-lg font-semibold">Save</button>' +
            '<button type="button" onclick="closeModal()" class="flex-1 bg-gray-100 hover:bg-gray-200 text-slate-600 py-2 rounded-lg font-semibold">Cancel</button></div></form>';
        $('modal-overlay').classList.remove('hidden');
    }

    async function saveCat(e, id) {
        e.preventDefault();
        var data = {name:$('cm-name').value, prefix:$('cm-prefix').value.toUpperCase(), sort_order:$('cm-sort').value, is_active:$('cm-active').checked?1:0};
        var act = id ? 'edit_category' : 'add_category';
        if (id) data.id = id;
        await api(act, data);
        closeModal();
        showTab('categories');
        wsClient.send('category_update', {});
    }

    function initTellers() { loadUsers(); }

    async function loadUsers() {
        var json = await api('get_users');
        var cntJson = await api('get_counters');
        var catRes = await fetch('/QUEUSYSTEM/api/categories.php');
        var catJson = await catRes.json();
        var tbody = $('user-tbody');
        if (!tbody) return;
        tbody.innerHTML = '';
        if (!json.success) return;
        json.users.forEach(function(u) {
            if (!u.role || u.role.toLowerCase() === 'admin') return;
            var cntName = cntJson.success && cntJson.counters ? (cntJson.counters.find(function(c){return c.id==u.assigned_counter})||{}).name || '' : '';
            var catNames = u.category_ids ? u.category_ids.split(',').map(function(cid) {
                var c = catJson.categories && catJson.categories.find(function(x){return x.id==parseInt(cid)});
                return c ? c.name : '';
            }).filter(Boolean).join(', ') : '';
            var row = document.createElement('tr');
            row.className = 'border-t border-pink-100 hover:bg-pink-50';
            row.innerHTML =
                '<td class="px-4 py-2 font-medium text-slate-700">' + esc(u.username) + '</td>' +
                '<td class="px-4 py-2 text-slate-600">' + esc(cntName || '-') + '</td>' +
                '<td class="px-4 py-2 text-xs text-slate-500">' + esc(catNames || '-') + '</td>' +
                '<td class="px-4 py-2 text-center"><span class="bg-green-100 text-green-700 px-2 py-0.5 rounded-full text-xs">' + (u.is_active?'Active':'Inactive') + '</span></td>' +
                '<td class="px-4 py-2 text-center"><button onclick="editUser(' + u.id + ',\'' + esc(u.username) + '\',' + (u.assigned_counter||0) + ',\'' + esc(u.category_ids||'') + '\',' + u.is_active + ')" class="text-pink-600 hover:text-pink-800 mr-2">Edit</button><button onclick="deleteUser(' + u.id + ')" class="text-red-500 hover:text-red-700">Delete</button></td>';
            tbody.appendChild(row);
        });
    }

    async function editUser(id, username, counter_id, category_ids, is_active) {
        var cntJson = await api('get_counters');
        var catRes = await fetch('/QUEUSYSTEM/api/categories.php');
        var catJson = await catRes.json();
        var cntOpts = cntJson.success ? cntJson.counters.map(function(c){ return '<option value="' + c.id + '" ' + (c.id==counter_id?'selected':'') + '>' + esc(c.name) + '</option>'; }).join('') : '';
        var catOpts = catJson.categories ? catJson.categories.map(function(c){
            var chk = category_ids && category_ids.split(',').indexOf(String(c.id)) !== -1 ? 'checked' : '';
            return '<label class="flex items-center gap-2 bg-pink-50 border border-pink-200 rounded-lg px-3 py-1.5 cursor-pointer hover:bg-pink-100"><input type="checkbox" name="cats" value="' + c.id + '" ' + chk + ' class="accent-pink-600"><span class="text-sm text-slate-700">' + esc(c.name) + '</span></label>';
        }).join('') : '';
        $('modal-content').innerHTML =
            '<h3 class="text-xl font-bold text-slate-800 mb-4">Edit Teller</h3>' +
            '<form onsubmit="saveUser(event, ' + id + ')" class="space-y-3">' +
            '<div><label class="block text-sm text-slate-600 mb-1">Username</label><input type="text" id="um-username" value="' + esc(username) + '" class="w-full border border-pink-200 rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-pink-300" required></div>' +
            '<div><label class="block text-sm text-slate-600 mb-1">Password (leave blank to keep)</label><input type="password" id="um-password" class="w-full border border-pink-200 rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-pink-300"></div>' +
            '<div><label class="block text-sm text-slate-600 mb-1">Counter</label><select id="um-counter" class="w-full border border-pink-200 rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-pink-300">' + cntOpts + '</select></div>' +
            '<div><label class="block text-sm text-slate-600 mb-1">Categories</label><div class="flex flex-wrap gap-2 max-h-32 overflow-y-auto">' + catOpts + '</div></div>' +
            '<div><label class="flex items-center gap-2"><input type="checkbox" id="um-active" ' + (is_active==1?'checked':'') + '><span class="text-sm text-slate-600">Active</span></label></div>' +
            '<div class="flex gap-3 mt-4"><button type="submit" class="flex-1 bg-pink-600 hover:bg-pink-700 text-white py-2 rounded-lg font-semibold">Save</button>' +
            '<button type="button" onclick="closeModal()" class="flex-1 bg-gray-100 hover:bg-gray-200 text-slate-600 py-2 rounded-lg font-semibold">Cancel</button></div></form>';
        $('modal-overlay').classList.remove('hidden');
    }

    async function saveUser(e, id) {
        e.preventDefault();
        var catIds = Array.from(document.querySelectorAll('input[name="cats"]:checked')).map(function(el){return el.value;});
        var data = {username:$('um-username').value, assigned_counter:$('um-counter').value, is_active:$('um-active').checked?1:0, category_ids:JSON.stringify(catIds), role:'teller'};
        if (id) data.id = id;
        var pwd = $('um-password').value;
        if (pwd) data.password = pwd;
        await api(id?'edit_user':'add_user', data);
        closeModal();
        showTab('tellers');
        wsClient.send('category_update', {});
    }

    async function deleteUser(id) {
        if (!confirm('Delete this teller account? This cannot be undone.')) return;
        var json = await api('delete_user', {id: id});
        if (json.success) showTab('tellers');
        else alert(json.error || 'Failed');
    }

    function initCounters() { loadCounters(); }
    async function loadCounters() {
        var json = await api('get_counters');
        var tbody = $('counter-manage-tbody');
        if (!tbody) return;
        tbody.innerHTML = '';
        if (!json.success) return;
        json.counters.forEach(function(c) {
            var row = document.createElement('tr');
            row.className = 'border-t border-pink-100 hover:bg-pink-50';
            row.innerHTML = '<td class="px-4 py-2 font-medium text-slate-700">' + esc(c.name) + '</td>' +
                '<td class="px-4 py-2 text-slate-500">' + esc(c.label||'') + '</td>' +
                '<td class="px-4 py-2 text-center"><button onclick="editCounter(' + c.id + ',\'' + esc(c.name) + '\',\'' + esc(c.label||'') + '\')" class="text-pink-600 hover:text-pink-800 mr-3">Edit</button><button onclick="deleteCounter(' + c.id + ')" class="text-red-500 hover:text-red-700">Delete</button></td>';
            tbody.appendChild(row);
        });
    }

    function editCounter(id, name, label) {
        $('modal-content').innerHTML =
            '<h3 class="text-xl font-bold text-slate-800 mb-4">Edit Counter</h3>' +
            '<form onsubmit="saveCounter(event, ' + id + ')" class="space-y-3">' +
            '<div><label class="block text-sm text-slate-600 mb-1">Name</label><input type="text" id="ct-name" value="' + esc(name) + '" class="w-full border border-pink-200 rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-pink-300" required></div>' +
            '<div><label class="block text-sm text-slate-600 mb-1">Label</label><input type="text" id="ct-label" value="' + esc(label) + '" maxlength="20" class="w-full border border-pink-200 rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-pink-300"></div>' +
            '<div class="flex gap-3 mt-4"><button type="submit" class="flex-1 bg-pink-600 hover:bg-pink-700 text-white py-2 rounded-lg font-semibold">Save</button>' +
            '<button type="button" onclick="closeModal()" class="flex-1 bg-gray-100 hover:bg-gray-200 text-slate-600 py-2 rounded-lg font-semibold">Cancel</button></div></form>';
        $('modal-overlay').classList.remove('hidden');
    }

    async function saveCounter(e, id) {
        e.preventDefault();
        await api(id?'edit_counter':'add_counter', {id:id||0, name:$('ct-name').value, label:$('ct-label').value});
        closeModal();
        showTab('counters');
    }

    async function deleteCounter(id) {
        if (!confirm('Delete this counter?')) return;
        var json = await api('delete_counter', {id:id});
        if (json.success) loadCounters();
        else alert(json.error || 'Failed');
    }

    function initSettings() {
        loadSettings();
        var form = document.getElementById('settings-form');
        if (!form) { console.error('[Admin] settings-form not found'); return; }
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            var sn = document.getElementById('s-system-name').value;
            var hdr = document.getElementById('s-header').value;
            var ftr = document.getElementById('s-footer').value;
            var sdt = document.getElementById('s-show-date').checked ? 1 : 0;
            var sdt2 = document.getElementById('s-show-time').checked ? 1 : 0;
            var pip = document.getElementById('s-printer-ip').value || '192.168.1.25';
            var ppo = document.getElementById('s-printer-port').value || 9100;
            var logoFile = document.getElementById('s-logo').files[0];
            var fd = new FormData();
            fd.append('action', 'save_settings');
            fd.append('system_name', sn);
            fd.append('ticket_header', hdr);
            fd.append('ticket_footer', ftr);
            fd.append('show_date', sdt);
            fd.append('show_time', sdt2);
            fd.append('printer_ip', pip);
            fd.append('printer_port', ppo);
            if (logoFile) fd.append('logo', logoFile);
            var xhr = new XMLHttpRequest();
            xhr.open('POST', '/QUEUSYSTEM/api/admin.php', true);
            xhr.onreadystatechange = function() {
                if (xhr.readyState === 4) {
                    try {
                        var json = JSON.parse(xhr.responseText);
                        if (json.success) {
                            alert('Settings saved!');
                        } else {
                            alert('Error: ' + (json.error || 'Unknown'));
                        }
                    } catch(e) {
                        alert('Request failed. Status: ' + xhr.status);
                    }
                    refreshPreview();
                }
            };
            xhr.send(fd);
        });
    }
    async function loadSettings() {
        var json = await api('get_settings');
        if (json.success) {
            var s = json.settings;
            var sn = $('s-system-name'); if (sn) sn.value = s.system_name||'Queue System';
            var hdr = $('s-header'); if (hdr) hdr.value = s.ticket_header||'';
            var ftr = $('s-footer'); if (ftr) ftr.value = s.ticket_footer||'';
            var sd = $('s-show-date'); if (sd) sd.checked = s.show_date==1;
            var st = $('s-show-time'); if (st) st.checked = s.show_time==1;
            var pip = $('s-printer-ip'); if (pip) pip.value = s.printer_ip||'192.168.1.25';
            var ppo = $('s-printer-port'); if (ppo) ppo.value = s.printer_port||9100;
            var lp = $('s-logo-path'); if (lp) lp.value = s.logo_path||'';
            var logoImg = $('logo-img');
            var logoPlaceholder = $('logo-placeholder');
            if (s.logo_path) {
                logoImg.src = '/QUEUSYSTEM/' + s.logo_path;
                logoImg.classList.remove('hidden');
                logoPlaceholder.classList.add('hidden');
            }
            var sidebarLogoImg = $('sidebar-logo');
            var sidebarFallback = document.querySelector('.sidebar-logo-fallback');
            if (s.logo_path && sidebarLogoImg) {
                sidebarLogoImg.src = '/QUEUSYSTEM/' + s.logo_path;
                sidebarLogoImg.classList.remove('hidden');
                if (sidebarFallback) sidebarFallback.classList.add('hidden');
            }
        }
        refreshPreview();
    }

    function refreshPreview() {
        var sn = $('s-system-name') ? $('s-system-name').value : '';
        var hdr = $('s-header') ? $('s-header').value : '';
        var ftr = $('s-footer') ? $('s-footer').value : '';
        var sd = $('s-show-date') ? $('s-show-date').checked : true;
        var st = $('s-show-time') ? $('s-show-time').checked : true;
        var tpSn = $('tp-system-name'); if (tpSn) tpSn.textContent = sn || 'Queue System';
        var tpHdr = $('tp-header'); if (tpHdr) tpHdr.textContent = hdr || 'Queue Management System';
        var tpFtr = $('tp-footer'); if (tpFtr) tpFtr.textContent = ftr || 'Thank you for your patience!';
        var tpDt = $('tp-datetime');
        if (tpDt) {
            var now = new Date();
            var dt = sd ? now.toLocaleDateString() : '';
            var tm = st ? now.toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'}) : '';
            tpDt.textContent = (dt + '  ' + tm).trim();
        }
        var logoImg = $('logo-img');
        var logoPlaceholder = $('logo-placeholder');
        var logoPath = $('s-logo-path');
        if (logoPath && logoPath.value) {
            logoImg.src = '/QUEUSYSTEM/' + logoPath.value;
            logoImg.classList.remove('hidden');
            logoPlaceholder.classList.add('hidden');
        }
    }

    function previewLogo(input) {
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                var logoImg = $('logo-img');
                var logoPlaceholder = $('logo-placeholder');
                logoImg.src = e.target.result;
                logoImg.classList.remove('hidden');
                logoPlaceholder.classList.add('hidden');
            };
            reader.readAsDataURL(input.files[0]);
        }
    }

    function testPrint() {
        var ip = $('s-printer-ip') ? $('s-printer-ip').value : '192.168.1.25';
        var port = $('s-printer-port') ? parseInt($('s-printer-port').value) : 9100;
        var json = {
            action: 'test_print',
            printer_ip: ip,
            printer_port: port
        };
        var fd = new FormData();
        for (var k in json) fd.append(k, json[k]);
        fetch('/QUEUSYSTEM/api/admin.php', {method:'POST', body:fd})
            .then(function(r) { return r.json(); })
            .then(function(d) {
                if (d.success) alert('Print sent to ' + ip + ':' + port);
                else alert('Print failed: ' + (d.error || 'Check printer connection'));
            })
            .catch(function() { alert('Print error - check printer IP'); });
    }

    async function loadAccountsForType() {
        var type = $('pwd-account-type').value;
        var select = $('pwd-account-select');
        console.log('[loadAccountsForType] type selected:', type);
        select.innerHTML = '<option value="">Loading...</option>';
        if (!type) { select.innerHTML = '<option value="">Select account type first...</option>'; return; }
        try {
            console.log('[loadAccountsForType] calling API with account_type:', type);
            var json = await api('get_password_accounts', {account_type: type});
            console.log('[loadAccountsForType] API response:', json);
            if (json.success && json.accounts && json.accounts.length > 0) {
                select.innerHTML = '<option value="">Select an account...</option>';
                json.accounts.forEach(function(a) {
                    var opt = document.createElement('option');
                    opt.value = a.id;
                    opt.textContent = a.username || ('Account ' + a.id);
                    select.appendChild(opt);
                });
            } else {
                select.innerHTML = '<option value="">No accounts found</option>';
                console.log('No accounts returned for type:', type, json);
            }
        } catch(e) {
            select.innerHTML = '<option value="">Error loading accounts</option>';
            console.error('loadAccountsForType error:', e);
        }
    }

    async function updatePassword() {
        var type = $('pwd-account-type').value;
        var accountId = $('pwd-account-select').value;
        var newPwd = $('pwd-new').value;
        var confirmPwd = $('pwd-confirm').value;
        if (!type || !accountId) { alert('Please select account type and account'); return; }
        if (!newPwd || newPwd.length < 6) { alert('Password must be at least 6 characters'); return; }
        if (newPwd !== confirmPwd) { alert('Passwords do not match'); return; }
        var json = await api('reset_password', {account_type: type, account_id: accountId, new_password: newPwd});
        if (json.success) {
            alert('Password updated successfully');
            $('pwd-new').value = '';
            $('pwd-confirm').value = '';
        } else {
            alert('Error: ' + (json.error || 'Failed to update password'));
        }
    }

    async function createAdminAccount() {
        var username = $('new-admin-username').value.trim();
        var password = $('new-admin-password').value;
        var confirmPwd = $('new-admin-password-confirm').value;
        if (!username) { alert('Please enter a username'); return; }
        if (!password || password.length < 6) { alert('Password must be at least 6 characters'); return; }
        if (password !== confirmPwd) { alert('Passwords do not match'); return; }
        var json = await api('create_admin', {username: username, password: password});
        if (json.success) {
            alert('Admin account created successfully');
            $('new-admin-username').value = '';
            $('new-admin-password').value = '';
            $('new-admin-password-confirm').value = '';
        } else {
            alert('Error: ' + (json.error || 'Failed to create admin account'));
        }
    }

    function initReports() {
        $('report-date').value = new Date().toISOString().split('T')[0];
    }

    async function loadReport() {
        var date = $('report-date').value;
        var json = await api('get_report', {date:date});
        if (!json.success) return;
        window._reportData = json.data || [];
        window._reportSummary = json.summary || {};
        $('rep-total').textContent = json.summary.total;
        $('rep-avg-wait').textContent = json.summary.avg_wait_minutes || 0;
        $('rep-avg-serve').textContent = json.summary.avg_serve_minutes || 0;
        $('rep-busiest').textContent = (json.summary.busiest_hour || 0) + ':00';
        var tbody = $('report-tbody');
        tbody.innerHTML = '';
        json.data.forEach(function(r) {
            var row = document.createElement('tr');
            row.className = 'border-t border-pink-100 hover:bg-pink-50';
            row.innerHTML =
                '<td class="px-4 py-2 font-mono font-bold text-pink-600">' + esc(r.ticket_number) + '</td>' +
                '<td class="px-4 py-2 text-slate-600">' + esc(r.category_name) + '</td>' +
                '<td class="px-4 py-2 text-slate-600">' + esc(r.counter_name||'-') + '</td>' +
                '<td class="px-4 py-2 text-slate-600">' + esc(r.teller_name||'-') + '</td>' +
                '<td class="px-4 py-2"><span class="bg-gray-100 text-gray-600 px-2 py-0.5 rounded text-xs">' + esc(r.status) + '</span></td>' +
                '<td class="px-4 py-2 text-xs text-slate-400">' + esc(r.created_at) + '</td>' +
                '<td class="px-4 py-2 text-xs text-slate-400">' + Math.round((r.wait_seconds||0)/60) + 'm</td>' +
                '<td class="px-4 py-2 text-xs text-slate-400">' + Math.round((r.serve_seconds||0)/60) + 'm</td>';
            tbody.appendChild(row);
        });
    }

    function exportReport() {
        var data = window._reportData || [];
        if (data.length === 0) { alert('Load a report first'); return; }
        var date = $('report-date').value || new Date().toISOString().split('T')[0];
        var summary = window._reportSummary || {};
        var csv = '\uFEFF';
        csv += 'Queue System Report - ' + date + '\r\n';
        csv += 'Total: ' + (summary.total||0) + ', Avg Wait: ' + (summary.avg_wait_minutes||0) + 'm, Avg Serve: ' + (summary.avg_serve_minutes||0) + 'm, Busiest: ' + ((summary.busiest_hour||0)+':00') + '\r\n';
        csv += 'Ticket,Category,Counter,Teller,Status,Created,Wait (min),Serve (min)\r\n';
        data.forEach(function(r) {
            csv += '"' + (r.ticket_number||'') + '","' + (r.category_name||'') + '","' + (r.counter_name||'-') + '","' + (r.teller_name||'-') + '","' + (r.status||'') + '","' + (r.created_at||'') + '",' + Math.round((r.wait_seconds||0)/60) + ',' + Math.round((r.serve_seconds||0)/60) + '\r\n';
        });
        var blob = new Blob([csv], {type:'text/csv;charset=utf-8'});
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url;
        a.download = 'queue-report-' + date + '.csv';
        a.click();
        URL.revokeObjectURL(url);
    }

    async function saveReport() {
        var data = window._reportData || [];
        if (data.length === 0) { alert('Load a report first'); return; }
        var name = $('report-name').value || 'Report ' + $('report-date').value;
        var date = $('report-date').value;
        var summary = window._reportSummary || {};
        var json = await api('save_report', {
            name: name,
            date: date,
            total: summary.total || 0,
            avg_wait_minutes: summary.avg_wait_minutes || 0,
            avg_serve_minutes: summary.avg_serve_minutes || 0,
            busiest_hour: summary.busiest_hour || 0,
            data: JSON.stringify(data)
        });
        if (json.success) { alert('Report saved'); }
        else { alert('Error: ' + (json.error || 'Unknown')); }
    }

    function initArchive() { loadEODData(); }
    async function loadEODData() {
        var statsJson = await api('get_stats');
        $('eod-count').textContent = statsJson.success ? statsJson.stats.total_tickets : '?';
        var arcJson = await api('get_archives');
        var tbody = $('archive-tbody');
        tbody.innerHTML = '';
        if (arcJson.success && arcJson.archives.length > 0) {
            arcJson.archives.forEach(function(a) {
                var row = document.createElement('tr');
                row.className = 'border-t border-pink-100 hover:bg-pink-50';
                row.innerHTML = '<td class="px-4 py-2 text-slate-600">' + a.archive_date + '</td><td class="px-4 py-2 font-bold text-pink-600">' + a.ticket_count + '</td>' +
                    '<td class="px-4 py-2 text-center"><button onclick="viewArchiveDetail(\'' + a.archive_date + '\')" class="bg-blue-500 hover:bg-blue-600 text-white px-3 py-1 rounded text-xs font-semibold">View</button></td>';
                tbody.appendChild(row);
            });
        } else {
            tbody.innerHTML = '<tr><td colspan="3" class="text-center text-slate-300 py-6">No archives yet</td></tr>';
        }
    }

    async function viewArchiveDetail(date) {
        var panel = $('archive-detail-panel');
        panel.innerHTML = '<div class="bg-white rounded-xl shadow-sm border border-pink-100 p-4 mb-2 flex items-center justify-between"><h3 class="font-bold text-slate-700">Archive: ' + date + '</h3><button onclick="closeArchiveDetail()" class="text-slate-400 hover:text-slate-600 text-xl">&times;</button></div><div id="archive-detail-content" class="bg-white rounded-xl shadow-sm border border-pink-100 p-4"><div class="text-center text-slate-400 py-6">Loading...</div></div>';
        panel.classList.remove('hidden');

        var json = await api('get_archive_detail', {date: date});
        var content = $('archive-detail-content');
        if (!json.success || json.data.length === 0) {
            content.innerHTML = '<div class="text-center text-slate-400 py-6">No data for this date</div>';
            return;
        }
        var s = json.summary;
        content.innerHTML =
            '<div class="grid grid-cols-4 gap-4 mb-4">' +
            '<div class="text-center"><div class="text-2xl font-bold text-pink-600">' + s.total + '</div><div class="text-xs text-slate-500">Total</div></div>' +
            '<div class="text-center"><div class="text-2xl font-bold text-blue-500">' + s.avg_wait_minutes + 'm</div><div class="text-xs text-slate-500">Avg Wait</div></div>' +
            '<div class="text-center"><div class="text-2xl font-bold text-green-500">' + s.avg_serve_minutes + 'm</div><div class="text-xs text-slate-500">Avg Serve</div></div>' +
            '<div class="text-center"><div class="text-2xl font-bold text-amber-500">' + s.busiest_hour + ':00</div><div class="text-xs text-slate-500">Busiest Hour</div></div>' +
            '</div>' +
            '<table class="w-full text-sm"><thead><tr class="bg-pink-50 text-left text-xs font-semibold text-slate-500 uppercase">' +
            '<th class="px-4 py-2">Ticket</th><th class="px-4 py-2">Category</th><th class="px-4 py-2">Counter</th><th class="px-4 py-2">Teller</th><th class="px-4 py-2">Status</th><th class="px-4 py-2">Created</th><th class="px-4 py-2">Wait</th><th class="px-4 py-2">Serve</th>' +
            '</tr></thead><tbody id="archive-detail-tbody"></tbody></table>';
        var dtbody = $('archive-detail-tbody');
        json.data.forEach(function(r) {
            var tr = document.createElement('tr');
            tr.className = 'border-t border-pink-100';
            tr.innerHTML =
                '<td class="px-4 py-2 font-mono font-bold text-pink-600">' + esc(r.ticket_number) + '</td>' +
                '<td class="px-4 py-2 text-slate-600">' + esc(r.category_name) + '</td>' +
                '<td class="px-4 py-2 text-slate-600">' + esc(r.counter_name || '-') + '</td>' +
                '<td class="px-4 py-2 text-slate-600">' + esc(r.teller_name || '-') + '</td>' +
                '<td class="px-4 py-2"><span class="bg-gray-100 text-gray-600 px-2 py-0.5 rounded text-xs">' + esc(r.status) + '</span></td>' +
                '<td class="px-4 py-2 text-xs text-slate-400">' + esc(r.created_at) + '</td>' +
                '<td class="px-4 py-2 text-xs text-slate-400">' + Math.round((r.wait_seconds || 0)/60) + 'm</td>' +
                '<td class="px-4 py-2 text-xs text-slate-400">' + Math.round((r.serve_seconds || 0)/60) + 'm</td>';
            dtbody.appendChild(tr);
        });
    }

    function closeArchiveDetail() {
        $('archive-detail-panel').classList.add('hidden');
    }

    function initBackup() {
        loadBackupSettings();
        loadBackupList();
    }

    async function loadBackupSettings() {
        var json = await api('get_auto_backup_settings');
        if (json.success && json.settings) {
            $('backup-time').value = json.settings.backup_time || '02:00';
            $('backup-frequency').value = json.settings.backup_frequency || 'daily';
            $('backup-day').value = json.settings.backup_day || '1';
            $('backup-folder').value = json.settings.backup_folder || '';
            if (json.settings.next_run) {
                $('backup-next-run').textContent = 'Next run: ' + json.settings.next_run;
            }
        }
    }

    async function saveBackupSettings() {
        var time = $('backup-time').value;
        var frequency = $('backup-frequency').value;
        var day = $('backup-day').value;
        var folder = $('backup-folder').value;
        var json = await api('save_auto_backup_settings', {
            backup_time: time,
            backup_frequency: frequency,
            backup_day: day,
            backup_folder: folder
        });
        var status = $('backup-settings-status');
        if (json.success) {
            status.textContent = 'Saved!';
            status.classList.remove('hidden');
            setTimeout(function() { status.classList.add('hidden'); }, 2000);
        } else {
            alert('Error: ' + (json.error || 'Failed to save'));
        }
    }

    async function loadBackupList() {
        var json = await api('list_backup_files');
        var el = $('backup-list');
        if (!json.success || !json.files || json.files.length === 0) {
            el.innerHTML = '<span class="text-slate-400">No backup files found</span>';
            return;
        }
        var html = '<table class="w-full text-sm"><thead><tr class="text-left text-xs font-semibold text-slate-500 uppercase"><th class="pb-2">Filename</th><th class="pb-2">Size</th><th class="pb-2">Date</th><th class="pb-2">Action</th></tr></thead><tbody>';
        json.files.forEach(function(f) {
            html += '<tr class="border-t border-pink-100"><td class="py-2 font-mono text-xs">' + esc(f.name) + '</td><td class="py-2 text-xs text-slate-500">' + f.size + '</td><td class="py-2 text-xs text-slate-500">' + f.date + '</td><td class="py-2"><button onclick="downloadBackup(\'' + esc(f.name) + '\')" class="text-blue-600 hover:text-blue-800 text-xs font-medium">Download</button></td></tr>';
        });
        html += '</tbody></table>';
        el.innerHTML = html;
    }

    function downloadBackup(filename) {
        window.location.href = '/QUEUSYSTEM/api/admin.php?action=download_backup&file=' + encodeURIComponent(filename);
    }

    function exportSQL() {
        window.location.href = '/QUEUSYSTEM/api/admin.php?action=export_sql';
    }

    function exportExcel() {
        window.location.href = '/QUEUSYSTEM/api/admin.php?action=export_excel';
    }

    async function importSQL() {
        var fileInput = $('import-sql-file');
        if (!fileInput.files || fileInput.files.length === 0) {
            alert('Please select a .sql file first');
            return;
        }
        if (!confirm('⚠️ WARNING: This will replace ALL existing data with the imported SQL file!\n\nAre you absolutely sure you want to continue?')) return;
        if (!confirm('Final confirmation: Click OK to proceed with the SQL import.')) return;

        var formData = new FormData();
        formData.append('action', 'import_sql');
        formData.append('sql_file', fileInput.files[0]);

        var xhr = new XMLHttpRequest();
        xhr.open('POST', '/QUEUSYSTEM/api/admin.php', true);
        xhr.onload = function() {
            try {
                var json = JSON.parse(xhr.responseText);
                if (json.success) {
                    alert('SQL imported successfully! ' + json.rows + ' rows imported.');
                } else {
                    alert('Import failed: ' + (json.error || 'Unknown error'));
                }
            } catch(e) {
                alert('Import failed: Invalid response');
            }
        };
        xhr.onerror = function() { alert('Network error during import'); };
        xhr.send(formData);
    }

    async function runArchive() {
        if (!confirm('Archive today\'s queue? This cannot be undone.')) return;
        var json = await api('eod_archive', {secret:'QUEUE_EOD_SECRET_2024'});
        if (json.success) {
            alert('Archived ' + json.archived_count + ' tickets');
            showTab('archive');
        } else {
            alert('Error: ' + (json.error || 'Failed'));
        }
    }

    async function deleteAllData() {
        var pw = prompt('This will PERMANENTLY DELETE all queue data. Type "DELETE" to confirm:');
        if (pw !== 'DELETE') { if (pw !== null) alert('Cancelled'); return; }
        if (!confirm('Are you absolutely sure? All queue tickets will be permanently erased!')) return;
        var json = await api('delete_all_data', {secret:'QUEUE_DELETE_SECRET_2024'});
        if (json.success) {
            alert('All queue data has been deleted');
            loadStats();
        } else {
            alert('Error: ' + (json.error || 'Failed'));
        }
    }

    function resetMonitor() {
        if (!confirm('This will force-refresh the monitor page. Continue?')) return;
        var xhr = new XMLHttpRequest();
        xhr.open('POST', '/QUEUSYSTEM/api/admin.php', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.onload = function() {
            if (xhr.status === 200) {
                try {
                    var json = JSON.parse(xhr.responseText);
                    if (json.success) {
                        wsClient.send('monitor_refresh', {});
                        alert('Monitor has been reset and will refresh automatically');
                    }
                } catch(e) {}
            }
        };
        xhr.onerror = function() { alert('Network error'); };
        xhr.send('action=monitor_refresh');
    }

    function closeModal() {
        $('modal-overlay').classList.add('hidden');
    }

    $('modal-overlay').addEventListener('click', function(e) {
        if (e.target === this) closeModal();
    });

    document.querySelectorAll('.nav-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            showTab(this.getAttribute('data-tab'));
        });
    });

    window.resetMonitor = resetMonitor;
    window.showTab = showTab;
    window.toggleCat = toggleCat;
    window.editCat = editCat;
    window.saveCat = saveCat;
    window.saveCatOrder = saveCatOrder;
    window.deleteCat = deleteCat;
    window.editUser = editUser;
    window.saveUser = saveUser;
    window.deleteUser = deleteUser;
    window.editCounter = editCounter;
    window.saveCounter = saveCounter;
    window.deleteCounter = deleteCounter;
    window.closeModal = closeModal;
    window.loadReport = loadReport;
    window.saveReport = saveReport;
    window.exportReport = exportReport;
    window.runArchive = runArchive;
    window.viewArchiveDetail = viewArchiveDetail;
    window.closeArchiveDetail = closeArchiveDetail;
    window.deleteAllData = deleteAllData;

    window.exportSQL = exportSQL;
    window.exportExcel = exportExcel;
    window.importSQL = importSQL;
    window.downloadBackup = downloadBackup;
    window.saveBackupSettings = saveBackupSettings;
    window.loadBackupSettings = loadBackupSettings;

    window.refreshPreview = refreshPreview;
    window.testPrint = testPrint;
    window.loadAccountsForType = loadAccountsForType;
    window.updatePassword = updatePassword;
    window.wsClient.subscribe('admin');

    async function loadSidebarLogo() {
        try {
            var res = await fetch('/QUEUSYSTEM/api/admin.php?action=get_settings');
            var json = await res.json();
            if (json.success && json.settings.logo_path) {
                var sidebarLogoImg = $('sidebar-logo');
                var sidebarFallback = document.querySelector('.sidebar-logo-fallback');
                if (sidebarLogoImg) {
                    sidebarLogoImg.src = '/QUEUSYSTEM/' + json.settings.logo_path;
                    sidebarLogoImg.classList.remove('hidden');
                }
                if (sidebarFallback) sidebarFallback.classList.add('hidden');
            }
        } catch(e) { console.error('loadSidebarLogo error:', e); }
    }
    loadSidebarLogo();

    document.addEventListener('category_update', function() {
        if (currentTab === 'tellers') loadUsers();
        else if (currentTab === 'categories') loadCategories();
    });

document.addEventListener('ticket:called', function() { if (currentTab === 'dashboard') loadStats(); });
    document.addEventListener('ticket:served', function() { if (currentTab === 'dashboard') loadStats(); });
    document.addEventListener('ticket:held', function() { if (currentTab === 'dashboard') loadStats(); });
    document.addEventListener('ticket:missed', function() { if (currentTab === 'dashboard') loadStats(); });
    document.addEventListener('teller:login', function() { if (currentTab === 'dashboard') loadStats(); });
    document.addEventListener('teller:logout', function() { if (currentTab === 'dashboard') loadStats(); });
    document.addEventListener('counter:update', function() { if (currentTab === 'dashboard') loadStats(); });
    document.addEventListener('ticket_called', function() { if (currentTab === 'dashboard') loadStats(); });
    document.addEventListener('ticket_served', function() { if (currentTab === 'dashboard') loadStats(); });
    document.addEventListener('ticket_held', function() { if (currentTab === 'dashboard') loadStats(); });
    document.addEventListener('ticket_missed', function() { if (currentTab === 'dashboard') loadStats(); });
    document.addEventListener('teller_login', function() { if (currentTab === 'dashboard') loadStats(); });
    document.addEventListener('teller_logout', function() { if (currentTab === 'dashboard') loadStats(); });
    document.addEventListener('counter_update', function() { if (currentTab === 'dashboard') loadStats(); });
    document.addEventListener('serve', function() { if (currentTab === 'dashboard') loadStats(); });

    showTab('dashboard');
})();
</script>
<?php endif; ?>
</body>
</html>