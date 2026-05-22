<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>Queue Kiosk</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="/QUEUSYSTEM/assets/css/app.css">
</head>
<body class="kiosk-mode h-screen bg-pink-50 flex flex-col">
    <div id="offline-badge" class="fixed top-4 right-4 z-50 bg-red-500 text-white px-3 py-1 rounded-full text-sm font-medium hidden">Offline</div>

    <header class="bg-pink-600 text-white py-3 px-4 flex items-center justify-between shadow-md flex-shrink-0">
        <div class="flex items-center gap-3">
            <div id="logo" class="w-10 h-10 bg-white rounded-full flex items-center justify-center overflow-hidden">
                <img id="kiosk-logo" src="/QUEUSYSTEM/assets/img/logo.png" alt="Logo" class="w-full h-full object-cover hidden" onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');">
                <span class="text-pink-600 font-bold text-lg kiosk-logo-fallback">Q</span>
            </div>
            <div>
                <h1 id="system-name" class="text-xl font-bold">Queue System</h1>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <div class="text-sm font-medium" id="clock">--:--:--</div>
            <button onclick="toggleFullscreen()" id="fullscreen-btn" class="w-8 h-8 bg-white bg-opacity-20 rounded-lg flex items-center justify-center" title="Fullscreen">
                <svg id="fs-icon" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/></svg>
            </button>
        </div>
    </header>

    <main class="flex-1 p-6 overflow-hidden flex flex-col">
        <div class="text-center mb-6 flex-shrink-0">
            <h2 class="text-xl font-semibold text-slate-700">Select a Service</h2>
        </div>
        <div id="categories-grid" class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 flex-1 overflow-y-auto no-scrollbar pb-4 content-start"></div>
    </main>

    <footer class="bg-white border-t border-pink-200 py-3 text-center flex-shrink-0">
        <p class="text-slate-500 text-sm">Touch a service to begin</p>
    </footer>

    <div id="spinner" class="fixed inset-0 bg-white bg-opacity-85 z-50 hidden flex items-center justify-center">
        <div class="spinner"></div>
    </div>

    <div id="ticket-modal" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-pink-600 bg-opacity-95">
        <div class="bg-white rounded-2xl shadow-2xl p-8 max-w-md w-full mx-4 print-content animate-slide-in-up">
            <div class="text-center">
                <p class="text-slate-500 text-lg mb-4">Your ticket number</p>
                <div id="ticket-label" class="bg-pink-100 text-pink-600 text-sm font-semibold px-4 py-2 rounded-full inline-block mb-2">Category</div>
                <div class="my-6">
                    <div id="ticket-number" class="text-7xl font-bold text-pink-600">---</div>
                </div>
                <div class="flex justify-center gap-8 text-sm text-slate-600 mb-2">
                    <span id="ticket-date"></span>
                    <span id="ticket-time"></span>
                </div>
                <div class="my-4 py-2 bg-pink-50 rounded-lg">
                    <p class="text-slate-700 font-medium">Position in queue: <span id="ticket-position" class="text-pink-600 font-bold">1</span></p>
                    <p class="text-slate-500 text-sm mt-1">Estimated wait: <span id="ticket-wait">5</span> min</p>
                </div>
                <div class="my-3 text-xs text-slate-400 border-t border-pink-100 pt-3">
                    <p id="ticket-header">Queue Management System</p>
                    <p id="ticket-footer" class="mt-1">Thank you for your patience!</p>
                </div>
                <div id="countdown-bar" class="w-full bg-pink-100 rounded-full h-1 mb-6 overflow-hidden">
                    <div id="countdown-progress" class="h-1 bg-pink-500 rounded-full" style="width:100%"></div>
                </div>
                <p id="countdown-text" class="text-xs text-slate-400 mb-4">Closing in 5 seconds...</p>
                <div class="flex gap-3 no-print">
                    <button id="print-btn" class="flex-1 bg-pink-500 text-white py-3 px-4 rounded-lg font-semibold">Print Ticket</button>
                    <button id="close-modal-btn" class="flex-1 bg-white border border-pink-200 text-pink-600 py-3 px-4 rounded-lg font-semibold">Close</button>
                </div>
            </div>
        </div>
        </div>

<script src="/QUEUSYSTEM/assets/js/ws-client.js"></script>
<script>
(function() {
    var categories = [];
    var settings = {system_name:'Queue System', ticket_header:'Queue Management System', ticket_footer:'Thank you for your patience!', show_date:1, show_time:1};
    var currentTicket = null;
    var countdownInterval = null;

    function updateClock() {
        var now = new Date();
        document.getElementById('clock').textContent = pad(now.getHours()) + ':' + pad(now.getMinutes()) + ':' + pad(now.getSeconds());
    }
    setInterval(updateClock, 1000);
    updateClock();

    function toggleFullscreen() {
        if (!document.fullscreenElement) {
            var el = document.documentElement;
            if (el.requestFullscreen) el.requestFullscreen();
            else if (el.webkitRequestFullscreen) el.webkitRequestFullscreen();
            else if (el.msRequestFullscreen) el.msRequestFullscreen();
        } else {
            if (document.exitFullscreen) document.exitFullscreen();
            else if (document.webkitExitFullscreen) document.webkitExitFullscreen();
        }
    }
    window.toggleFullscreen = toggleFullscreen;

    document.addEventListener('fullscreenchange', function() {
        var icon = document.getElementById('fs-icon');
        if (!document.fullscreenElement) {
            icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/>';
        } else {
            icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>';
        }
    });

    function pad(n) { return String(n).padStart(2, '0'); }

    function esc(s) { if (!s) return ''; return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }

    document.addEventListener('ws-status-change', function(e) {
        var badge = document.getElementById('offline-badge');
        if (e.detail.status === 'connected') badge.classList.add('hidden');
        else if (e.detail.status === 'reconnecting') { badge.textContent = 'Reconnecting...'; badge.classList.remove('hidden'); }
        else { badge.textContent = 'Offline'; badge.classList.remove('hidden'); }
    });

    document.addEventListener('category_update', function() { loadCategories(); });

    async function loadCategories() {
        try {
            var res = await fetch('/QUEUSYSTEM/api/categories.php');
            var json = await res.json();
            if (json.success) {
                categories = (json.categories || []).filter(function(c){ return c.is_active == 1; });
                renderCategories();
                localStorage.setItem('kiosk_categories', JSON.stringify(json.categories));
            }
        } catch(e) {
            var cached = localStorage.getItem('kiosk_categories');
            if (cached) {
                categories = JSON.parse(cached).filter(function(c){ return c.is_active == 1; });
                renderCategories();
            }
        }
    }

    function renderCategories() {
        var grid = document.getElementById('categories-grid');
        grid.innerHTML = '';
        categories.forEach(function(cat) {
            var card = document.createElement('div');
            card.className = 'category-card relative bg-white border border-pink-200 rounded-2xl shadow-md p-6 text-center cursor-pointer flex flex-col justify-end min-h-[140px]';
            card.innerHTML =
                '<span class="absolute top-4 right-4 bg-pink-600 text-white text-xs rounded-full px-2 py-1 font-mono">' + esc(cat.prefix) + '</span>' +
                '<span class="text-slate-800 text-xl font-semibold mt-auto">' + esc(cat.name) + '</span>';
            card.onclick = function() { selectCategory(cat); };
            grid.appendChild(card);
        });
    }

    async function loadSettings() {
        try {
            var res = await fetch('/QUEUSYSTEM/api/admin.php?action=get_settings');
            var json = await res.json();
            if (json.success) {
                settings = json.settings || settings;
                document.getElementById('system-name').textContent = settings.system_name || settings.ticket_header || 'Queue System';
                document.getElementById('ticket-header').textContent = settings.ticket_header || 'Queue Management System';
                document.getElementById('ticket-footer').textContent = settings.ticket_footer || 'Thank you for your patience!';
                var logoImg = document.getElementById('kiosk-logo');
                var fallback = document.querySelector('.kiosk-logo-fallback');
                if (settings.logo_path) {
                    logoImg.src = '/QUEUSYSTEM/' + settings.logo_path;
                    logoImg.classList.remove('hidden');
                    if (fallback) fallback.classList.add('hidden');
                } else {
                    if (fallback) {
                        fallback.textContent = (settings.system_name || 'Q').charAt(0).toUpperCase();
                        fallback.classList.remove('hidden');
                    }
                    logoImg.classList.add('hidden');
                }
            }
        } catch(e) {}
    }

    async function selectCategory(cat) {
        try {
            var fd = new FormData();
            fd.append('category_id', cat.id);
            var res = await fetch('/QUEUSYSTEM/api/ticket.php', {method:'POST', body:fd});
            var json = await res.json();
            if (json.success) {
                window.wsClient.send('new_ticket', {
                    ticket_number: json.ticket_number,
                    category_name: json.category_name,
                    category_id: json.category_id
                });
                showTicketModal(json);
            } else {
                alert('Error: ' + (json.error || 'Failed'));
            }
        } catch(e) { alert('Network error'); }
    }

    function showSpinner() { document.getElementById('spinner').classList.remove('hidden'); }
    function hideSpinner() { document.getElementById('spinner').classList.add('hidden'); }

    function showTicketModal(ticket) {
        currentTicket = ticket;
        document.getElementById('ticket-number').textContent = ticket.ticket_number;
        document.getElementById('ticket-label').textContent = ticket.category_name;
        document.getElementById('ticket-position').textContent = ticket.position || 1;
        document.getElementById('ticket-wait').textContent = ticket.estimated_wait_minutes || 5;
        document.getElementById('ticket-date').textContent = settings.show_date ? new Date(ticket.created_at).toLocaleDateString() : '';
        document.getElementById('ticket-time').textContent = settings.show_time ? new Date(ticket.created_at).toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'}) : '';
        document.getElementById('ticket-modal').classList.remove('hidden');
        startCountdown();
    }

    async function autoPrintTicket(ticket) {
        if (!ticket) return;
        try {
            var res = await fetch('/QUEUSYSTEM/api/print.php', {
                method:'POST',
                headers:{'Content-Type':'application/json'},
                body: JSON.stringify({
                    ticket_number: ticket.ticket_number,
                    category_name: ticket.category_name,
                    header: settings.ticket_header,
                    footer: settings.ticket_footer,
                    show_date: settings.show_date,
                    show_time: settings.show_time
                })
            });
            var json = await res.json();
            if (!json.success && json.error) {
                console.warn('Print failed:', json.error);
            }
        } catch(e) { console.warn('Print error:', e); }
    }

    function startCountdown() {
        var secondsLeft = 5;
        var progress = document.getElementById('countdown-progress');
        var text = document.getElementById('countdown-text');
        progress.style.transition = 'none';
        progress.style.width = '100%';
        setTimeout(function() {
            progress.style.transition = 'width 5s linear';
            progress.style.width = '0%';
        }, 50);
        clearInterval(countdownInterval);
        countdownInterval = setInterval(function() {
            secondsLeft--;
            text.textContent = 'Closing in ' + secondsLeft + ' seconds...';
            if (secondsLeft <= 0) { clearInterval(countdownInterval); closeTicketModal(); }
        }, 1000);
    }

    function closeTicketModal() {
        clearInterval(countdownInterval);
        document.getElementById('ticket-modal').classList.add('hidden');
        currentTicket = null;
    }

    document.getElementById('close-modal-btn').onclick = closeTicketModal;

    document.getElementById('print-btn').onclick = async function() {
        if (!currentTicket) return;
        try {
            var res = await fetch('/QUEUSYSTEM/api/print.php', {
                method:'POST',
                headers:{'Content-Type':'application/json'},
                body: JSON.stringify({
                    ticket_number: currentTicket.ticket_number,
                    category_name: currentTicket.category_name,
                    header: settings.ticket_header,
                    footer: settings.ticket_footer,
                    show_date: settings.show_date,
                    show_time: settings.show_time
                })
            });
            var json = await res.json();
            if (!json.success) alert(json.message || 'Print failed');
        } catch(e) { alert('Print network error'); }
    };

    window.wsClient.subscribe('kiosk');
    loadCategories();
    loadSettings();
})();
</script>
</body>
</html>