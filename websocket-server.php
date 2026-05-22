<?php
/*
 SETUP:
 1. composer install (run in project root)
 2. Import queue_db.sql via phpMyAdmin
 3. Start XAMPP Apache + MySQL
 4. Open terminal: php websocket-server.php (keep this running)
 5. Access: http://localhost/queue/kiosk | /teller | /monitor | /admin
 Default admin: admin / admin123
 Default teller: teller1 / teller123
*/

require __DIR__ . '/vendor/autoload.php';

use Ratchet\MessageComponentInterface;
use Ratchet\ConnectionInterface;

class QueueServer implements MessageComponentInterface {
    protected $clients;
    protected $clientRoles = [];

    public function __construct() {
        $this->clients = new \SplObjectStorage;
        echo "[" . date('Y-m-d H:i:s') . "] WebSocket server starting...\n";
    }

    public function onOpen(ConnectionInterface $conn) {
        $this->clients->attach($conn);
        $this->clientRoles[$conn->resourceId] = null;
        echo "[" . date('Y-m-d H:i:s') . "] Client connected: {$conn->resourceId}\n";
    }

    public function onMessage(ConnectionInterface $from, $msg) {
        echo "[" . date('Y-m-d H:i:s') . "] Message from {$from->resourceId}: {$msg}\n";

        try {
            $data = json_decode($msg, true);
            if (!$data || !isset($data['event'])) {
                return;
            }

            $event = $data['event'];
            $payload = $data['data'] ?? [];

            switch ($event) {
                case 'subscribe':
                    $role = $payload['role'] ?? null;
                    if (in_array($role, ['kiosk', 'teller', 'monitor', 'admin'])) {
                        $this->clientRoles[$from->resourceId] = $role;
                        echo "[" . date('Y-m-d H:i:s') . "] Client {$from->resourceId} subscribed as {$role}\n";
                    }
                    break;

                case 'new_ticket':
                    $this->broadcastToRoles(['teller', 'monitor'], [
                        'event' => 'new_ticket',
                        'data' => $payload
                    ]);
                    break;

                case 'call_next':
                    $this->broadcastToRoles(['monitor', 'kiosk', 'teller'], [
                        'event' => 'call_next',
                        'data' => $payload
                    ]);
                    break;

                case 'recall':
                    $this->broadcastToRoles(['monitor', 'teller'], [
                        'event' => 'recall',
                        'data' => $payload
                    ]);
                    break;

                case 'clear_monitor':
                    $this->broadcastToRoles(['monitor'], [
                        'event' => 'clear_monitor',
                        'data' => $payload
                    ]);
                    break;

                case 'hold':
                    $this->broadcastToRoles(['teller', 'monitor'], [
                        'event' => 'hold',
                        'data' => $payload
                    ]);
                    break;

                case 'skip':
                    $this->broadcastToRoles(['monitor', 'teller'], [
                        'event' => 'skip',
                        'data' => $payload
                    ]);
                    break;

                case 'serve':
                    $this->broadcastToRoles(['monitor', 'teller', 'admin'], [
                        'event' => 'serve',
                        'data' => $payload
                    ]);
                    break;

                case 'category_update':
                    $this->broadcastToRoles(['kiosk'], [
                        'event' => 'category_update',
                        'data' => $payload
                    ]);
                    break;

                case 'teller_login':
                    $this->broadcastToRoles(['monitor', 'admin'], [
                        'event' => 'teller_login',
                        'data' => $payload
                    ]);
                    break;

                case 'teller_logout':
                    $this->broadcastToRoles(['monitor', 'admin'], [
                        'event' => 'teller_logout',
                        'data' => $payload
                    ]);
                    break;

                case 'ping':
                    $from->send(json_encode(['event' => 'pong', 'data' => $payload]));
                    break;
            }
        } catch (\Exception $e) {
            echo "[" . date('Y-m-d H:i:s') . "] Error processing message: {$e->getMessage()}\n";
        }
    }

    public function onClose(ConnectionInterface $conn) {
        $this->clients->detach($conn);
        unset($this->clientRoles[$conn->resourceId]);
        echo "[" . date('Y-m-d H:i:s') . "] Client disconnected: {$conn->resourceId}\n";
    }

    public function onError(ConnectionInterface $conn, \Exception $e) {
        echo "[" . date('Y-m-d H:i:s') . "] Error with client {$conn->resourceId}: {$e->getMessage()}\n";
        $conn->close();
    }

    protected function broadcastToRoles(array $roles, $message) {
        $msgJson = json_encode($message);
        $count = 0;

        foreach ($this->clients as $client) {
            $clientRole = $this->clientRoles[$client->resourceId] ?? null;
            if ($clientRole && in_array($clientRole, $roles)) {
                $client->send($msgJson);
                $count++;
            }
        }

        echo "[" . date('Y-m-d H:i:s') . "] Broadcast to " . implode(', ', $roles) . " (sent to {$count} clients)\n";
    }
}

$port = 8080;
$server = \Ratchet\Server\IoServer::factory(
    new \Ratchet\Http\HttpServer(
        new \Ratchet\WebSocket\WsServer(
            new QueueServer()
        )
    ),
    $port
);

echo "[" . date('Y-m-d H:i:s') . "] WebSocket server listening on ws://localhost:{$port}\n";
$server->run();