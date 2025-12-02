#!/usr/bin/env php
<?php
/**
 * Workerman WebSocket Server for Chatopia
 * Handles real-time bidirectional communication
 * 
 * Run with: php bin/websocket-server.php
 */

require_once __DIR__ . '/../vendor/autoload.php';

use Workerman\Worker;
use Chatopia\Database;
use Chatopia\Helper;

// Load configuration
$dbConfig = require __DIR__ . '/../config/database.php';
$appConfig = require __DIR__ . '/../config/app.php';

// Initialize database
Database::initialize($dbConfig);

// WebSocket configuration
$wsConfig = $appConfig['websocket'];
$wsAddr = sprintf('websocket://%s:%d', $wsConfig['host'], $wsConfig['port']);

// Create WebSocket server
$ws_worker = new Worker($wsAddr);
$ws_worker->count = $wsConfig['processes'];
$ws_worker->name = 'Chatopia-WS';

// Store connected users and rooms
$users = [];      // username => connection
$rooms = [];      // room_id => [username => connection, ...]
$userRooms = [];  // username => [room_ids...]

/**
 * Handle client connection
 */
$ws_worker->onConnect = function($connection) use (&$users, &$rooms, &$userRooms) {
    $connectionId = $connection->id;
    Helper::log("WebSocket connected: Connection $connectionId");
};

/**
 * Handle incoming messages
 */
$ws_worker->onMessage = function($connection, $data) use (&$users, &$rooms, &$userRooms) {
    try {
        $message = json_decode($data, true);
        
        if (!$message || !isset($message['action'])) {
            $connection->send(json_encode(['error' => 'Invalid message format']));
            return;
        }

        $action = $message['action'];
        $connectionId = $connection->id;

        switch ($action) {
            case 'authenticate':
                handleAuthenticate($connection, $message, $users, $rooms, $userRooms);
                break;

            case 'join_room':
                handleJoinRoom($connection, $message, $users, $rooms, $userRooms);
                break;

            case 'leave_room':
                handleLeaveRoom($connection, $message, $users, $rooms, $userRooms);
                break;

            case 'send_message':
                handleSendMessage($connection, $message, $users, $rooms, $userRooms);
                break;

            case 'typing':
                handleTyping($connection, $message, $users, $rooms, $userRooms);
                break;

            case 'stop_typing':
                handleStopTyping($connection, $message, $users, $rooms, $userRooms);
                break;

            case 'get_online_users':
                handleGetOnlineUsers($connection, $users);
                break;

            case 'get_room_users':
                handleGetRoomUsers($connection, $message, $rooms, $userRooms);
                break;

            default:
                $connection->send(json_encode(['error' => 'Unknown action']));
        }
    } catch (\Exception $e) {
        Helper::log("WebSocket Error: {$e->getMessage()}", 'ERROR');
        $connection->send(json_encode(['error' => $e->getMessage()]));
    }
};

/**
 * Handle client disconnection
 */
$ws_worker->onClose = function($connection) use (&$users, &$rooms, &$userRooms) {
    $connectionId = $connection->id;
    
    // Find and remove user
    foreach ($users as $username => $conn) {
        if ($conn->id === $connectionId) {
            unset($users[$username]);
            
            // Remove from all rooms
            if (isset($userRooms[$username])) {
                foreach ($userRooms[$username] as $roomId) {
                    if (isset($rooms[$roomId][$username])) {
                        unset($rooms[$roomId][$username]);
                    }
                }
                unset($userRooms[$username]);
            }
            
            // Broadcast user left
            broadcastToAllRooms([
                'type' => 'user_left',
                'username' => $username,
            ], $rooms);
            
            Helper::log("User disconnected: $username");
            break;
        }
    }
};

/**
 * Handle authentication
 */
function handleAuthenticate($connection, $message, &$users, &$rooms, &$userRooms) {
    $username = $message['username'] ?? '';
    
    if (empty($username)) {
        $connection->send(json_encode(['error' => 'Username required']));
        return;
    }

    // Store user
    $users[$username] = $connection;
    $userRooms[$username] = [];

    // Send confirmation
    $connection->send(json_encode([
        'type' => 'authenticated',
        'username' => $username,
        'timestamp' => date('Y-m-d H:i:s'),
    ]));

    // Broadcast user online
    broadcastToAllRooms([
        'type' => 'user_online',
        'username' => $username,
        'online_count' => count($users),
    ], $rooms);

    Helper::log("User authenticated: $username");
}

/**
 * Handle join room
 */
function handleJoinRoom($connection, $message, &$users, &$rooms, &$userRooms) {
    $username = $message['username'] ?? '';
    $roomId = $message['room_id'] ?? '';

    if (empty($username) || empty($roomId)) {
        $connection->send(json_encode(['error' => 'Username and room_id required']));
        return;
    }

    if (!isset($rooms[$roomId])) {
        $rooms[$roomId] = [];
    }

    $rooms[$roomId][$username] = $connection;
    if (!isset($userRooms[$username])) {
        $userRooms[$username] = [];
    }
    $userRooms[$username][] = $roomId;

    // Notify room members
    broadcastToRoom($roomId, [
        'type' => 'user_joined',
        'username' => $username,
        'room_id' => $roomId,
        'user_count' => count($rooms[$roomId]),
    ], $rooms);

    Helper::log("User $username joined room $roomId");
}

/**
 * Handle leave room
 */
function handleLeaveRoom($connection, $message, &$users, &$rooms, &$userRooms) {
    $username = $message['username'] ?? '';
    $roomId = $message['room_id'] ?? '';

    if (isset($rooms[$roomId][$username])) {
        unset($rooms[$roomId][$username]);
    }

    if (isset($userRooms[$username])) {
        $userRooms[$username] = array_filter($userRooms[$username], fn($r) => $r !== $roomId);
    }

    // Notify room members
    broadcastToRoom($roomId, [
        'type' => 'user_left',
        'username' => $username,
        'room_id' => $roomId,
        'user_count' => count($rooms[$roomId] ?? []),
    ], $rooms);

    Helper::log("User $username left room $roomId");
}

/**
 * Handle send message
 */
function handleSendMessage($connection, $message, &$users, &$rooms, &$userRooms) {
    $username = $message['username'] ?? '';
    $roomId = $message['room_id'] ?? '';
    $encryptedContent = $message['encrypted_content'] ?? '';

    if (empty($username) || empty($roomId) || empty($encryptedContent)) {
        $connection->send(json_encode(['error' => 'Missing required fields']));
        return;
    }

    // Broadcast to room
    broadcastToRoom($roomId, [
        'type' => 'message',
        'username' => $username,
        'room_id' => $roomId,
        'encrypted_content' => $encryptedContent,
        'timestamp' => date('Y-m-d H:i:s'),
    ], $rooms);
}

/**
 * Handle typing indicator
 */
function handleTyping($connection, $message, &$users, &$rooms, &$userRooms) {
    $username = $message['username'] ?? '';
    $roomId = $message['room_id'] ?? '';

    if (!empty($username) && !empty($roomId)) {
        broadcastToRoom($roomId, [
            'type' => 'user_typing',
            'username' => $username,
            'room_id' => $roomId,
        ], $rooms);
    }
}

/**
 * Handle stop typing
 */
function handleStopTyping($connection, $message, &$users, &$rooms, &$userRooms) {
    $username = $message['username'] ?? '';
    $roomId = $message['room_id'] ?? '';

    if (!empty($username) && !empty($roomId)) {
        broadcastToRoom($roomId, [
            'type' => 'user_stop_typing',
            'username' => $username,
            'room_id' => $roomId,
        ], $rooms);
    }
}

/**
 * Handle get online users
 */
function handleGetOnlineUsers($connection, &$users) {
    $onlineUsers = array_keys($users);
    $connection->send(json_encode([
        'type' => 'online_users',
        'users' => $onlineUsers,
        'count' => count($onlineUsers),
    ]));
}

/**
 * Handle get room users
 */
function handleGetRoomUsers($connection, $message, &$rooms, &$userRooms) {
    $roomId = $message['room_id'] ?? '';

    $roomUsers = isset($rooms[$roomId]) ? array_keys($rooms[$roomId]) : [];
    
    $connection->send(json_encode([
        'type' => 'room_users',
        'room_id' => $roomId,
        'users' => $roomUsers,
        'count' => count($roomUsers),
    ]));
}

/**
 * Broadcast message to specific room
 */
function broadcastToRoom($roomId, $data, &$rooms) {
    if (!isset($rooms[$roomId])) {
        return;
    }

    foreach ($rooms[$roomId] as $connection) {
        $connection->send(json_encode($data));
    }
}

/**
 * Broadcast message to all rooms
 */
function broadcastToAllRooms($data, &$rooms) {
    foreach ($rooms as $roomConnections) {
        foreach ($roomConnections as $connection) {
            $connection->send(json_encode($data));
        }
    }
}

// Start server
if (php_sapi_name() === 'cli') {
    echo "Chatopia WebSocket Server starting...\n";
    echo "Listening on {$wsConfig['host']}:{$wsConfig['port']}\n";
    echo "Press Ctrl+C to stop\n\n";
    
    Worker::runAll();
} else {
    echo "This script must be run from command line\n";
}
