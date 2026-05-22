<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-store, no-cache, must-revalidate, max-age=0">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>Queue Monitor</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/QUEUSYSTEM/assets/css/app.css">
    <style>
        * { font-family: 'Inter', sans-serif; }
        @keyframes ticketPulse {
            0%, 100% { transform: scale(1); color: #d53f8c; }
            50% { transform: scale(1.05); color: #ed64a6; }
        }
        @keyframes callPulse {
            0%, 100% { box-shadow: 0 0 0 0 rgba(213, 63, 140, 0.4); }
            50% { box-shadow: 0 0 0 15px rgba(213, 63, 140, 0); }
        }
        @keyframes glowPulse {
            0%, 100% { text-shadow: 0 0 20px rgba(213, 63, 140, 0.5); }
            50% { text-shadow: 0 0 40px rgba(213, 63, 140, 0.9); }
        }
        @keyframes rowFlash {
            0%, 100% { background-color: #f0f0f0; }
            50% { background-color: #fce4ec; }
        }
        @keyframes recallFlash {
            0%, 100% { opacity: 1; transform: scale(1); }
            25% { opacity: 0.5; transform: scale(1.1); }
            50% { opacity: 1; transform: scale(1); }
            75% { opacity: 0.5; transform: scale(1.1); }
        }
        .ticket-called { animation: rowFlash 0.5s ease-in-out 3; }
        .main-ticket-display { animation: ticketPulse 1.5s ease-in-out infinite, glowPulse 1.5s ease-in-out infinite; }
        .call-box { animation: callPulse 1.5s ease-in-out infinite; }
        .recall-anim { animation: recallFlash 0.4s ease-in-out 2; }
    </style>
</head>
<body class="h-screen w-full overflow-hidden flex flex-col bg-white">

    <header class="h-14 bg-pink-700 text-white flex items-center justify-between px-6 shadow-md flex-shrink-0">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 bg-white rounded-full flex items-center justify-center overflow-hidden">
                <img id="monitor-logo" src="/QUEUSYSTEM/assets/img/logo.png" alt="Logo" class="w-full h-full object-cover hidden" onerror="this.classList.add('hidden'); this.nextSibling.classList.remove('hidden');">
                <span class="text-pink-700 font-bold text-lg monitor-logo-fallback">Q</span>
            </div>
            <h1 class="text-lg font-bold" id="monitor-title">Queue Monitor</h1>
        </div>
        <div class="text-sm font-medium" id="clock">--:--:--</div>
    </header>

    <div class="flex-1 flex overflow-hidden">
        <div class="w-[42%] bg-white border-r border-gray-200 flex flex-col overflow-hidden">
            <div class="bg-pink-700 text-white px-4 py-3 flex-shrink-0">
                <h2 class="text-sm font-bold uppercase tracking-wider">Active Teller Stations</h2>
            </div>
            <div class="flex-1 overflow-y-auto no-scrollbar">
                <table class="w-full">
                    <thead class="bg-pink-600">
                        <tr class="text-white text-xs uppercase tracking-wider">
                            <th class="px-3 py-2 text-left font-semibold">Counter</th>
                            <th class="px-3 py-2 text-left font-semibold">Categories</th>
                            <th class="px-3 py-2 text-left font-semibold">Ticket</th>
                            <th class="px-3 py-2 text-center font-semibold">Status</th>
                        </tr>
                    </thead>
                    <tbody id="teller-table-body">
                    </tbody>
                </table>
            </div>
        </div>

        <div class="flex-1 bg-gray-50 flex flex-col overflow-hidden">
            <div class="flex-1 flex flex-col items-center justify-center p-8">
                <div class="call-box bg-white rounded-3xl border-4 border-pink-700 p-10 shadow-2xl">
                    <div class="text-center mb-6">
                        <div class="bg-pink-700 text-white px-8 py-3 rounded-xl inline-block">
                            <h2 class="text-2xl font-bold uppercase tracking-widest">Now Serving</h2>
                        </div>
                    </div>
                    <div class="text-center mb-4">
                        <div id="main-display" class="text-pink-700 text-9xl font-black tracking-tight">---</div>
                    </div>
                    <div class="text-center">
                        <div id="counter-label" class="text-gray-500 text-xl font-semibold uppercase tracking-wider">Counter ---</div>
                    </div>
                </div>
            </div>
            <div class="h-32 bg-pink-700 flex items-center justify-center flex-shrink-0">
                <div class="text-center">
                    <h3 class="text-white text-lg font-bold uppercase tracking-widest mb-1">Proceed To Counter</h3>
                    <div id="teller-display" class="text-white text-5xl font-black">COUNTER --</div>
                </div>
            </div>
        </div>
    </div>

<script src="/QUEUSYSTEM/assets/js/ws-client.js"></script>
<script>
(function() {
    var audioUnlocked = false;
    var activeTellers = {};
    var mainDisplayTicket = null;
    var mainDisplayCounter = null;

    function pad(n) { return String(n).padStart(2, '0'); }
    function esc(s) { if (!s) return ''; return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }

    function unlockAudio() {
        if (audioUnlocked) return;
        audioUnlocked = true;
        try {
            var a = new Audio();
            a.src = '/QUEUSYSTEM/sounds/queue_system.mp3';
            a.volume = 0.01;
            a.play().catch(function() {});
            a.pause();
        } catch(e) {}
        document.removeEventListener('click', unlockAudio);
        document.removeEventListener('touchstart', unlockAudio);
    }
    document.addEventListener('click', unlockAudio, {once: true});
    document.addEventListener('touchstart', unlockAudio, {once: true});
    setTimeout(unlockAudio, 1000);

    function playDing(count) {
        count = count || 1;
        var base = '/QUEUSYSTEM/sounds/queue_system.mp3';
        try {
            for (var i = 0; i < count; i++) {
                setTimeout(function() {
                    var a = new Audio(base + '?t=' + Date.now());
                    a.volume = 0.85;
                    a.play().then(function() {}).catch(function(e) {});
                }, i * 600);
            }
        } catch(e) {}
    }

    function updateClock() {
        var now = new Date();
        document.getElementById('clock').textContent = pad(now.getHours()) + ':' + pad(now.getMinutes()) + ':' + pad(now.getSeconds());
    }
    setInterval(updateClock, 1000);
    updateClock();

    function renderTellerTable() {
        var tbody = document.getElementById('teller-table-body');
        var tellerKeys = Object.keys(activeTellers);

        if (tellerKeys.length === 0) {
            tbody.innerHTML = '<tr><td colspan="4" class="text-center text-gray-400 py-8">No active teller stations</td></tr>';
            return;
        }

        var html = '';
        tellerKeys.forEach(function(counterId) {
            var t = activeTellers[counterId];
            var hasTicket = t.ticket_number && t.ticket_number !== '-' && t.ticket_number !== '';
            var ticketDisplay = hasTicket ? t.ticket_number : '-';
            var statusDot = hasTicket ? '<span class="w-3 h-3 bg-green-500 rounded-full animate-pulse inline-block"></span>' : '<span class="w-3 h-3 bg-gray-300 rounded-full inline-block"></span>';
            var rowClass = hasTicket ? 'bg-pink-50' : 'bg-gray-50/50';
            var ticketClass = hasTicket ? 'text-pink-700 font-black text-xl' : 'text-gray-400 font-bold text-xl';
            var categoriesDisplay = (t.categories && t.categories.length > 0) ? t.categories.slice(0, 3).join(', ') : '-';

            html += '<tr class="border-b border-gray-100 hover:bg-pink-50 transition-colors ' + rowClass + '">' +
                '<td class="px-3 py-3"><span class="text-sm font-semibold text-gray-700">' + esc(t.counter_name || 'Counter ' + counterId) + '</span></td>' +
                '<td class="px-3 py-3"><span class="text-xs text-gray-500">' + esc(categoriesDisplay) + '</span></td>' +
                '<td class="px-3 py-3"><span class="' + ticketClass + '">' + esc(ticketDisplay) + '</span></td>' +
                '<td class="px-3 py-3 text-center">' + statusDot + '</td>' +
                '</tr>';
        });

        tbody.innerHTML = html;
    }

    function updateTellerState(counterId, counterName, categories, ticketNumber, categoryName) {
        if (!activeTellers[counterId]) {
            activeTellers[counterId] = {
                counter_id: counterId,
                counter_name: counterName || ('Counter ' + counterId),
                categories: categories || [],
                ticket_number: '-',
                category_name: ''
            };
        }
        if (counterName) activeTellers[counterId].counter_name = counterName;
        if (categories) activeTellers[counterId].categories = categories;
        activeTellers[counterId].ticket_number = ticketNumber || '-';
        activeTellers[counterId].category_name = categoryName || '';
        renderTellerTable();
    }

    function addTeller(counterId, counterName, categories) {
        if (activeTellers[counterId]) return;
        activeTellers[counterId] = {
            counter_id: counterId,
            counter_name: counterName || ('Counter ' + counterId),
            categories: categories || [],
            ticket_number: '-',
            category_name: ''
        };
        renderTellerTable();
    }

    function removeTeller(counterId) {
        if (!activeTellers[counterId]) return;
        delete activeTellers[counterId];
        renderTellerTable();
    }

    function clearTellerTicket(counterId) {
        if (!activeTellers[counterId]) return;
        activeTellers[counterId].ticket_number = '-';
        activeTellers[counterId].category_name = '';
        renderTellerTable();
    }

    function flashMainTicket() {
        var el = document.getElementById('main-display');
        if (el) {
            el.classList.add('main-ticket-display');
            setTimeout(function() {
                el.classList.remove('main-ticket-display');
            }, 2000);
        }
    }

    function renderHeld(tickets) {
        var list = document.getElementById('held-list');
        if (!tickets || tickets.length === 0) {
            list.innerHTML = '<div class="text-center text-slate-300 py-2 text-xs">No held tickets</div>';
            return;
        }
        list.innerHTML = '';
        for (var i = 0; i < tickets.length; i++) {
            var t = tickets[i];
            var row = document.createElement('div');
            row.className = 'flex items-center gap-2 p-2 bg-amber-50 rounded-lg border border-amber-200';
            row.innerHTML =
                '<div class="w-6 h-6 bg-amber-500 text-white rounded-full flex items-center justify-center font-bold text-[10px]">' + esc(t.ticket_number) + '</div>' +
                '<div class="flex-1 min-w-0"><div class="text-[11px] text-slate-600 truncate">' + esc(t.category_name || '') + '</div></div>';
            list.appendChild(row);
        }
    }

    window.wsClient.subscribe('monitor');

    document.addEventListener('teller_login', function(e) {
        var detail = e.detail || {};
        var counterId = detail.counter_id;
        if (!counterId) return;
        addTeller(counterId, detail.counter_name || 'Counter ' + counterId, detail.categories || []);
    });

    document.addEventListener('teller_logout', function(e) {
        var detail = e.detail || {};
        var counterId = detail.counter_id;
        if (!counterId) return;
        removeTeller(counterId);
    });

    document.addEventListener('call_next', function(e) {
        console.log('call_next event received', e.detail);
        playDing(3);
        if (e.detail && e.detail.ticket) {
            var counterId = e.detail.counter_id || e.detail.ticket.counter_id;
            mainDisplayTicket = e.detail.ticket.ticket_number;
            mainDisplayCounter = e.detail.counter_name || ('Counter ' + counterId);

            var mainDisplay = document.getElementById('main-display');
            if (mainDisplay) mainDisplay.textContent = mainDisplayTicket;
            var counterLabel = document.getElementById('counter-label');
            if (counterLabel) counterLabel.textContent = mainDisplayCounter;
            var tellerDisplay = document.getElementById('teller-display');
            if (tellerDisplay) {
                tellerDisplay.textContent = mainDisplayCounter.toUpperCase();
            }

            if (counterId) {
                updateTellerState(counterId, null, null, mainDisplayTicket, e.detail.ticket.category_name || '');
            }

            flashMainTicket();
        }
        loadMonitorData();
    });

    document.addEventListener('new_ticket', function(e) {
        loadMonitorData();
    });

    document.addEventListener('recall', function(e) {
        console.log('recall event received', e.detail);
        playDing(3);
        if (e.detail && e.detail.ticket) {
            var counterId = e.detail.counter_id || e.detail.ticket.counter_id;
            mainDisplayTicket = e.detail.ticket.ticket_number;
            mainDisplayCounter = e.detail.ticket.counter_name || e.detail.counter_name || ('Counter ' + counterId);

            var mainDisplay = document.getElementById('main-display');
            if (mainDisplay) {
                mainDisplay.textContent = mainDisplayTicket;
                mainDisplay.classList.add('recall-anim');
                setTimeout(function() { mainDisplay.classList.remove('recall-anim'); }, 800);
            }
            var counterLabel = document.getElementById('counter-label');
            if (counterLabel) counterLabel.textContent = mainDisplayCounter;
            var tellerDisplay = document.getElementById('teller-display');
            if (tellerDisplay) {
                tellerDisplay.textContent = mainDisplayCounter.toUpperCase();
            }

            if (counterId) {
                updateTellerState(counterId, null, null, mainDisplayTicket, e.detail.ticket.category_name || '');
            }
        }
        loadMonitorData();
    });

    document.addEventListener('clear_monitor', function(e) {
        var detail = e.detail || {};
        var counterId = detail.counter_id;
        if (counterId) {
            clearTellerTicket(counterId);
        }
        var mainDisplay = document.getElementById('main-display');
        if (mainDisplay) mainDisplay.textContent = '---';
        var counterLabel = document.getElementById('counter-label');
        if (counterLabel) counterLabel.textContent = '---';
        var tellerDisplay = document.getElementById('teller-display');
        if (tellerDisplay) tellerDisplay.textContent = '---';
        mainDisplayTicket = null;
        mainDisplayCounter = null;
    });

    document.addEventListener('serve', function(e) {
        console.log('[Monitor] serve event DETECTED', e.detail);
        var detail = e.detail || {};
        var ticket = detail.ticket || {};
        var counterId = detail.counter_id || ticket.counter_id;

        if (counterId) {
            clearTellerTicket(counterId);
        }

        var mainDisplay = document.getElementById('main-display');
        if (mainDisplay) mainDisplay.textContent = '---';
        var counterLabel = document.getElementById('counter-label');
        if (counterLabel) counterLabel.textContent = '---';
        var tellerDisplay = document.getElementById('teller-display');
        if (tellerDisplay) tellerDisplay.textContent = '---';
        mainDisplayTicket = null;
        mainDisplayCounter = null;

        window._skipNextPoll = true;
        loadMonitorData();
        setTimeout(loadMonitorData, 100);
        setTimeout(loadMonitorData, 300);
        setTimeout(loadMonitorData, 600);
    });

    document.addEventListener('hold', function(e) {
        console.log('[Monitor] hold event DETECTED', e.detail);
        var detail = e.detail || {};
        var counterId = detail.counter_id;

        if (counterId) {
            clearTellerTicket(counterId);
        }

        var mainDisplay = document.getElementById('main-display');
        if (mainDisplay) mainDisplay.textContent = '---';
        var counterLabel = document.getElementById('counter-label');
        if (counterLabel) counterLabel.textContent = '---';
        var tellerDisplay = document.getElementById('teller-display');
        if (tellerDisplay) tellerDisplay.textContent = '---';
        mainDisplayTicket = null;
        mainDisplayCounter = null;

        window._skipNextPoll = true;
        loadMonitorData();
        setTimeout(loadMonitorData, 100);
        setTimeout(loadMonitorData, 300);
    });

    document.addEventListener('skip', function(e) {
        console.log('[Monitor] skip event DETECTED', e.detail);
        var detail = e.detail || {};
        var counterId = detail.counter_id;

        if (counterId) {
            clearTellerTicket(counterId);
        }

        var mainDisplay = document.getElementById('main-display');
        if (mainDisplay) mainDisplay.textContent = '---';
        var counterLabel = document.getElementById('counter-label');
        if (counterLabel) counterLabel.textContent = '---';
        var tellerDisplay = document.getElementById('teller-display');
        if (tellerDisplay) tellerDisplay.textContent = '---';
        mainDisplayTicket = null;
        mainDisplayCounter = null;

        window._skipNextPoll = true;
        loadMonitorData();
        setTimeout(loadMonitorData, 100);
        setTimeout(loadMonitorData, 300);
    });

    document.addEventListener('monitor_refresh', function(e) {
        console.log('[Monitor] monitor_refresh event DETECTED - forcing full reload');
        loadMonitorData();
        setTimeout(loadMonitorData, 100);
        setTimeout(loadMonitorData, 300);
        setTimeout(loadMonitorData, 600);
    });

    setInterval(function() {
        loadMonitorData();
    }, 1000);

    async function loadMonitorData() {
        try {
            var res = await fetch('/QUEUSYSTEM/api/monitor.php?' + Date.now());
            var json = await res.json();
            if (json.success) {
                if (json.active_tellers) {
                    var seenCounterIds = {};
                    json.active_tellers.forEach(function(teller) {
                        var cid = teller.counter_id;
                        seenCounterIds[cid] = true;

                        var ticketNum = (teller.ticket_number && teller.ticket_number !== '-' && teller.ticket_number !== '') ? teller.ticket_number : '-';
                        var catName = (ticketNum !== '-' && teller.category_name) ? teller.category_name : '';

                        if (!activeTellers[cid]) {
                            activeTellers[cid] = {
                                counter_id: cid,
                                counter_name: teller.counter_name || ('Counter ' + cid),
                                categories: teller.categories || [],
                                ticket_number: '-',
                                category_name: ''
                            };
                        }

                        activeTellers[cid].ticket_number = ticketNum;
                        activeTellers[cid].category_name = catName;
                        if (teller.counter_name) activeTellers[cid].counter_name = teller.counter_name;
                        if (teller.categories) activeTellers[cid].categories = teller.categories;
                    });

                    Object.keys(activeTellers).forEach(function(cid) {
                        if (!seenCounterIds[cid]) {
                            delete activeTellers[cid];
                        }
                    });
                }
                renderTellerTable();
                renderHeld(json.held || []);
            }
        } catch(e) { console.error('loadMonitorData error:', e); }
    }

    window._monitorDirty = false;
    window._skipNextPoll = false;

    async function loadSettings() {
        try {
            var res = await fetch('/QUEUSYSTEM/api/admin.php?action=get_settings');
            var json = await res.json();
            if (json.success) {
                var name = json.settings.system_name || json.settings.ticket_header || 'Queue System';
                document.getElementById('monitor-title').textContent = name;
                var logoImg = document.getElementById('monitor-logo');
                var fallback = document.querySelector('.monitor-logo-fallback');
                if (json.settings.logo_path) {
                    logoImg.src = '/QUEUSYSTEM/' + json.settings.logo_path;
                    logoImg.classList.remove('hidden');
                    if (fallback) fallback.classList.add('hidden');
                } else {
                    if (fallback) {
                        fallback.textContent = name.charAt(0).toUpperCase();
                        fallback.classList.remove('hidden');
                    }
                    logoImg.classList.add('hidden');
                }
            }
        } catch(e) { console.error('loadSettings error:', e); }
    }
    loadSettings();
})();
</script>
</body>
</html>