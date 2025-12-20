<?php
header("Access-Control-Allow-Origin: https://casino-frontend-s3hzl.ondigitalocean.app");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require __DIR__ . '/vendor/autoload.php';

require_once __DIR__ . '/rest/services/UserService.php';
require_once __DIR__ . '/rest/services/GameService.php';
require_once __DIR__ . '/rest/services/TransactionService.php';
require_once __DIR__ . '/rest/services/GameHistoryService.php';
require_once __DIR__ . '/rest/services/MessageService.php';
require_once __DIR__ . '/rest/services/AuthService.php';
require_once __DIR__ . '/middleware/AuthMiddleware.php';
require_once __DIR__ . '/data/roles.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

Flight::register('user_service', 'UserService');
Flight::register('game_service', 'GameService');
Flight::register('transaction_service', 'TransactionService');
Flight::register('game_history_service', 'GameHistoryService');
Flight::register('message_service', 'MessageService');
Flight::register('auth_service', "AuthService");
Flight::register('auth_middleware', "AuthMiddleware");

Flight::route('/*', function() {
    $url = Flight::request()->url;
    $method = Flight::request()->method;
   
    if (strpos($url, '/auth/login') === 0 || 
        strpos($url, '/auth/register') === 0 ||
        $url === '/' ||
        strpos($url, '/debug') === 0) { 
        return TRUE;
    }

    try {
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? '';
        
        if (strpos($authHeader, 'Bearer ') !== 0) {
            throw new Exception('Missing or invalid Authorization header');
        }
        
        $token = substr($authHeader, 7);
        Flight::auth_middleware()->verifyToken($token);
        return TRUE;
    } catch (\Exception $e) {
        Flight::halt(401, $e->getMessage());
    }
});

Flight::route('GET /', function() {
    Flight::json(['status' => 'API running']);
});

Flight::route('GET /debug/auth', function() {
    $headers = getallheaders();
    $authHeader = $headers['Authorization'] ?? 'No Authorization header';
    
    $user = Flight::get('user');
    $jwt_success = false;
    $decoded_user = null;
    
    if (strpos($authHeader, 'Bearer ') === 0) {
        try {
            $token = substr($authHeader, 7);
            $decoded = JWT::decode($token, new Key(Config::JWT_SECRET(), 'HS256'));
            $jwt_success = true;
            $decoded_user = $decoded->user;
        } catch (Exception $e) {
            $jwt_success = false;
        }
    }
    
    Flight::json([
        'headers' => $headers,
        'auth_header' => $authHeader,
        'jwt_success' => $jwt_success,
        'flight_user' => $user ? true : false,
        'decoded_user' => $decoded_user,
        'flight_user_details' => $user,
        'message' => 'Debug endpoint'
    ]);
});

Flight::route('GET /debug/token', function() {
    $headers = getallheaders();
    $authHeader = $headers['Authorization'] ?? 'No Authorization header';
    
    if (strpos($authHeader, 'Bearer ') === 0) {
        $token = substr($authHeader, 7);
        
        try {
            $decoded = JWT::decode($token, new Key(Config::JWT_SECRET(), 'HS256'));
            
            Flight::json([
                'success' => true,
                'token_preview' => substr($token, 0, 50) . '...',
                'decoded_user' => $decoded->user,
                'user_id' => $decoded->user->user_id ?? null,
                'id' => $decoded->user->id ?? null,
                'username' => $decoded->user->username ?? null,
                'email' => $decoded->user->email ?? null,
                'role' => $decoded->user->role ?? null
            ]);
        } catch (Exception $e) {
            Flight::json(['error' => $e->getMessage()], 401);
        }
    } else {
        Flight::json(['error' => 'No Bearer token'], 400);
    }
});

Flight::route('GET /test/users', function() {
    $headers = getallheaders();
    $authHeader = $headers['Authorization'] ?? 'No Authorization header';
    
    error_log("=== /test/users called ===");
    error_log("Auth header: " . $authHeader);
    
    if (strpos($authHeader, 'Bearer ') === 0) {
        $token = substr($authHeader, 7);
        error_log("Token: " . substr($token, 0, 50) . "...");
        
        try {
            Flight::auth_middleware()->verifyToken($token);
            
            $user = Flight::get('user');
            error_log("User after middleware: " . print_r($user, true));
            
            if ($user && $user->role === 'admin') {
                $users = Flight::user_service()->getAll();
                Flight::json([
                    'success' => true,
                    'count' => count($users),
                    'users' => $users
                ]);
            } else {
                Flight::json(['error' => 'Not authorized or not admin'], 403);
            }
            
        } catch (Exception $e) {
            error_log("Error: " . $e->getMessage());
            Flight::json(['error' => $e->getMessage()], 401);
        }
    } else {
        Flight::json(['error' => 'No token provided'], 401);
    }
});

require_once __DIR__ . '/rest/routes/users.php';
require_once __DIR__ . '/rest/routes/games.php';
require_once __DIR__ . '/rest/routes/transactions.php';
require_once __DIR__ . '/rest/routes/game_history.php';
require_once __DIR__ . '/rest/routes/messages.php';
require_once __DIR__ . '/rest/routes/AuthRoutes.php';

Flight::start();