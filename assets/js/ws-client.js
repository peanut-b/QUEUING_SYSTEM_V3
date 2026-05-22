console.log('[WS] ws-client.js loaded at', new Date().toISOString());
window.wsClient = {
    ws: null,
    role: null,
    status: 'disconnected',
    reconnectDelay: 500,
    maxReconnectDelay: 10000,
    maxReconnectAttempts: 0,
    reconnectAttempts: 0,
    pendingMessages: [],
    pingInterval: null,
    lastPong: null,

    connect: function() {
        if (this.ws && (this.ws.readyState === WebSocket.OPEN || this.ws.readyState === WebSocket.CONNECTING)) {
            return;
        }
        var host = window.location.hostname || 'localhost';
        var url = 'ws://' + host + ':8080';

        try {
            this.ws = new WebSocket(url);

            this.ws.onopen = function() {
                console.log('[WS] Connected, state:', this.ws.readyState);
                document.dispatchEvent(new CustomEvent('ws-status-change', {detail: {status: 'connected'}}));
                this.status = 'connected';
                this.reconnectDelay = 500;
                this.reconnectAttempts = 0;
                this.lastPong = Date.now();

                var pending = this.pendingMessages.splice(0);
                var _this = this;
                pending.forEach(function(msg) {
                    console.log('[WS] Sending pending:', msg.event);
                    _this.ws.send(JSON.stringify(msg));
                });

                if (this.role) {
                    console.log('[WS] Subscribing as:', this.role);
                    this.send('subscribe', {role: this.role});
                }

                var _this = this;
                if (this.pingInterval) clearInterval(this.pingInterval);
                this.pingInterval = setInterval(function() {
                    if (_this.ws && _this.ws.readyState === WebSocket.OPEN) {
                        _this.ws.send(JSON.stringify({event:'ping', data:{ts: Date.now()}}));
                        if (_this.lastPong && Date.now() - _this.lastPong > 15000) {
                            _this.ws.close();
                        }
                    }
                }, 5000);
            }.bind(this);

            this.ws.onmessage = function(event) {
                console.log('[WS] Raw message received:', event.data);
                try {
                    var data = JSON.parse(event.data);
                    if (data.event === 'pong') {
                        this.lastPong = Date.now();
                        return;
                    }
                    console.log('[WS] Dispatching event:', data.event, 'data:', data.data);
                    var customEvent = new CustomEvent(data.event, {detail: data.data || {}});
                    document.dispatchEvent(customEvent);
                } catch (e) {
                    console.error('Failed to parse WebSocket message:', e);
                }
            }.bind(this);

            this.ws.onclose = function() {
                document.dispatchEvent(new CustomEvent('ws-status-change', {detail: {status: 'disconnected'}}));
                this.status = 'disconnected';
                if (this.pingInterval) { clearInterval(this.pingInterval); this.pingInterval = null; }
                this.scheduleReconnect();
            }.bind(this);

            this.ws.onerror = function(error) {
                document.dispatchEvent(new CustomEvent('ws-status-change', {detail: {status: 'disconnected'}}));
                this.status = 'disconnected';
            }.bind(this);

        } catch (e) {
            console.error('Failed to create WebSocket:', e);
            this.scheduleReconnect();
        }
    },

    scheduleReconnect: function() {
        document.dispatchEvent(new CustomEvent('ws-status-change', {detail: {status: 'reconnecting'}}));
        this.status = 'reconnecting';

        this.reconnectAttempts++;

        var _this = this;
        setTimeout(function() {
            _this.connect();
        }, this.reconnectDelay);

        this.reconnectDelay = Math.min(this.reconnectDelay * 1.5, this.maxReconnectDelay);
    },

    send: function(event, payload) {
        console.log('[WS] send() called with event:', event, 'payload:', payload);
        var msg = {event: event, data: payload};
        if (this.ws && this.ws.readyState === WebSocket.OPEN) {
            console.log('[WS] Sending:', JSON.stringify(msg));
            this.ws.send(JSON.stringify(msg));
        } else {
            console.log('[WS] Not connected, queuing message, state:', this.ws ? this.ws.readyState : 'null');
            this.pendingMessages.push(msg);
            if (!this.ws || (this.ws.readyState !== WebSocket.OPEN && this.ws.readyState !== WebSocket.CONNECTING)) {
                this.connect();
            }
        }
    },

    subscribe: function(role) {
        console.log('[WS] subscribe() called with role:', role);
        this.role = role;
        this.connect();
    }
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function() {
        window.wsClient.connect();
    });
} else {
    window.wsClient.connect();
}