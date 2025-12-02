<?php
/**
 * Chatopia - Main Entry Point
 * Handles routing and initialization
 */

// Error handling
error_reporting(E_ALL);
ini_set('display_errors', getenv('APP_DEBUG') ? 1 : 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../storage/logs/error.log');

// Start session with security settings
ini_set('session.cookie_secure', getenv('SESSION_SECURE') ? 1 : 0);
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Lax');
ini_set('session.gc_maxlifetime', 24 * 60 * 60);

// Autoload classes
require_once __DIR__ . '/../vendor/autoload.php';

use Chatopia\Database;
use Chatopia\Helper;
use Chatopia\Controllers\AuthController;
use Chatopia\Controllers\ChatController;
use Chatopia\Controllers\ProfileController;
use Chatopia\Controllers\AdminController;

// Load configuration
$dbConfig = require __DIR__ . '/../config/database.php';
$appConfig = require __DIR__ . '/../config/app.php';

// Initialize database
Database::initialize($dbConfig);

// Parse request
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];
$uri = preg_replace('#^/+#', '/', $uri);

// Set content type
header('Content-Type: application/json');

// CORS headers (adjust for production)
header('Access-Control-Allow-Origin: ' . ($_SERVER['HTTP_ORIGIN'] ?? '*'));
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($method === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Parse request body
$input = file_get_contents('php://input');
$data = !empty($input) ? json_decode($input, true) : $_REQUEST;

// Route handling
try {
    switch ($uri) {
        // Authentication routes
        case '/api/auth/anonymous-login':
            if ($method !== 'POST') throw new \Exception('Method not allowed', 405);
            echo json_encode(AuthController::anonymousLogin($data));
            break;

        case '/api/auth/register':
            if ($method !== 'POST') throw new \Exception('Method not allowed', 405);
            echo json_encode(AuthController::register($data));
            break;

        case '/api/auth/login':
            if ($method !== 'POST') throw new \Exception('Method not allowed', 405);
            echo json_encode(AuthController::login($data));
            break;

        case '/api/auth/logout':
            if ($method !== 'POST') throw new \Exception('Method not allowed', 405);
            echo json_encode(AuthController::logout());
            break;

        case '/api/auth/user':
            if ($method !== 'GET') throw new \Exception('Method not allowed', 405);
            AuthController::requireLogin();
            $user = AuthController::getCurrentUser();
            echo json_encode(['success' => true, 'user' => $user]);
            break;

        // Chat routes
        case '/api/chat/rooms':
            if ($method !== 'GET') throw new \Exception('Method not allowed', 405);
            AuthController::requireLogin();
            echo json_encode(ChatController::getChatRooms());
            break;

        case '/api/chat/rooms/create':
            if ($method !== 'POST') throw new \Exception('Method not allowed', 405);
            AuthController::requireLogin();
            $user = AuthController::getCurrentUser();
            echo json_encode(ChatController::createRoom($data, $user['user_id']));
            break;

        case '/api/chat/rooms/messages':
            if ($method !== 'GET') throw new \Exception('Method not allowed', 405);
            AuthController::requireLogin();
            $roomId = (int)($_GET['room_id'] ?? 0);
            echo json_encode(ChatController::getRoomMessages($roomId));
            break;

        case '/api/chat/send':
            if ($method !== 'POST') throw new \Exception('Method not allowed', 405);
            AuthController::requireLogin();
            $user = AuthController::getCurrentUser();
            echo json_encode(ChatController::sendRoomMessage(
                (int)$data['room_id'],
                $user['user_id'],
                $data['encrypted_content'] ?? ''
            ));
            break;

        case '/api/chat/private/send':
            if ($method !== 'POST') throw new \Exception('Method not allowed', 405);
            AuthController::requireLogin();
            $user = AuthController::getCurrentUser();
            echo json_encode(ChatController::sendPrivateMessage(
                $user['user_id'],
                (int)$data['recipient_id'],
                $data['encrypted_content'] ?? ''
            ));
            break;

        case '/api/chat/report':
            if ($method !== 'POST') throw new \Exception('Method not allowed', 405);
            AuthController::requireLogin();
            $user = AuthController::getCurrentUser();
            echo json_encode(ChatController::reportUser(
                $user['user_id'],
                (int)$data['reported_user_id'],
                $data
            ));
            break;

        // Profile routes
        case '/api/profile':
            if ($method !== 'GET') throw new \Exception('Method not allowed', 405);
            AuthController::requireLogin();
            $userId = (int)($_GET['user_id'] ?? 0);
            echo json_encode(ProfileController::getProfile($userId));
            break;

        case '/api/profile/update':
            if ($method !== 'POST') throw new \Exception('Method not allowed', 405);
            AuthController::requireLogin();
            $user = AuthController::getCurrentUser();
            echo json_encode(ProfileController::updateProfile($user['user_id'], $data));
            break;

        case '/api/profile/picture':
            if ($method !== 'POST') throw new \Exception('Method not allowed', 405);
            AuthController::requireLogin();
            $user = AuthController::getCurrentUser();
            echo json_encode(ProfileController::uploadProfilePicture($user['user_id'], $_FILES['picture'] ?? []));
            break;

        case '/api/profile/search':
            if ($method !== 'GET') throw new \Exception('Method not allowed', 405);
            AuthController::requireLogin();
            echo json_encode(ProfileController::searchUsers($_GET['q'] ?? ''));
            break;

        // Admin routes
        case '/api/admin/dashboard':
            if ($method !== 'GET') throw new \Exception('Method not allowed', 405);
            echo json_encode(AdminController::getDashboardStats());
            break;

        case '/api/admin/users':
            if ($method !== 'GET') throw new \Exception('Method not allowed', 405);
            echo json_encode(AdminController::getAllUsers());
            break;

        case '/api/admin/users/ban':
            if ($method !== 'POST') throw new \Exception('Method not allowed', 405);
            echo json_encode(AdminController::banUser((int)$data['user_id'], $data));
            break;

        case '/api/admin/users/unban':
            if ($method !== 'POST') throw new \Exception('Method not allowed', 405);
            echo json_encode(AdminController::unbanUser((int)$data['user_id']));
            break;

        case '/api/admin/reports':
            if ($method !== 'GET') throw new \Exception('Method not allowed', 405);
            echo json_encode(AdminController::getPendingReports());
            break;

        case '/api/admin/reports/update':
            if ($method !== 'POST') throw new \Exception('Method not allowed', 405);
            echo json_encode(AdminController::updateReportStatus(
                (int)$data['report_id'],
                $data['status'] ?? '',
                $data
            ));
            break;

        case '/api/admin/filter/add':
            if ($method !== 'POST') throw new \Exception('Method not allowed', 405);
            echo json_encode(AdminController::addFilteredWord(
                $data['word'] ?? '',
                $data['severity'] ?? 'medium'
            ));
            break;

        case '/api/admin/settings':
            if ($method === 'GET') {
                echo json_encode(AdminController::getSettings());
            } elseif ($method === 'POST') {
                echo json_encode(AdminController::updateSettings($data['settings'] ?? []));
            } else {
                throw new \Exception('Method not allowed', 405);
            }
            break;

        case '/api/admin/themes':
            if ($method !== 'GET') throw new \Exception('Method not allowed', 405);
            echo json_encode(AdminController::getThemes());
            break;

        case '/api/admin/themes/activate':
            if ($method !== 'POST') throw new \Exception('Method not allowed', 405);
            echo json_encode(AdminController::setActiveTheme((int)$data['theme_id']));
            break;

        default:
            throw new \Exception('Route not found', 404);
    }
} catch (\Exception $e) {
    http_response_code($e->getCode() ?: 500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'code' => $e->getCode(),
    ]);
    
    Helper::log("API Error: {$e->getMessage()} at {$uri}", 'ERROR');
}
