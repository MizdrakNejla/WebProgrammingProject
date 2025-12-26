<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header("Access-Control-Allow-Origin: https://casino-frontend-s3hzl.ondigitalocean.app");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Access-Control-Expose-Headers: Authorization");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/rest/config.php';

Flight::register('db', 'mysqli', array(
    Config::DB_HOST(),
    Config::DB_USER(),
    Config::DB_PASSWORD(),
    Config::DB_NAME(),
    Config::DB_PORT()
));

require_once __DIR__ . '/rest/services/UserService.php';
require_once __DIR__ . '/rest/services/GameService.php';
require_once __DIR__ . '/rest/services/TransactionService.php';
require_once __DIR__ . '/rest/services/GameHistoryService.php';
require_once __DIR__ . '/rest/services/MessageService.php';
require_once __DIR__ . '/rest/services/AuthService.php';
require_once __DIR__ . '/middleware/AuthMiddleware.php';
require_once __DIR__ . '/data/roles.php';

Flight::register('user_service', 'UserService');
Flight::register('game_service', 'GameService');
Flight::register('transaction_service', 'TransactionService');
Flight::register('game_history_service', 'GameHistoryService');
Flight::register('message_service', 'MessageService');
Flight::register('auth_service', "AuthService");
Flight::register('auth_middleware', "AuthMiddleware");

Flight::route('/*', function() {
    $url = Flight::request()->url;
   
    $publicRoutes = [
        '/',
        '/health',
        '/debug/db',
        '/debug/test',
        '/test',
        '/auth/register',
        '/auth/login'
    ];
    
    $isPublic = false;
    foreach ($publicRoutes as $route) {
        if (strpos($url, $route) === 0) {
            $isPublic = true;
            break;
        }
    }
    
    if ($isPublic) {
        return true;
    }

    try {
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? '';
        
        if (empty($authHeader) || strpos($authHeader, 'Bearer ') !== 0) {
            throw new Exception('Missing or invalid Authorization header. Token required.');
        }
        
        $token = substr($authHeader, 7);
        Flight::auth_middleware()->verifyToken($token);
        return true;
    } catch (\Exception $e) {
        Flight::halt(401, json_encode(['error' => $e->getMessage()]));
        return false;
    }
});

Flight::route('GET /', function() {
    Flight::json([
        'status' => 'API running',
        'time' => date('Y-m-d H:i:s'),
        'environment' => 'production',
        'endpoints' => [
            '/auth/register' => 'Register new user (POST)',
            '/auth/login' => 'Login user (POST)',
            '/health' => 'Health check',
            '/debug/db' => 'Test database connection'
        ]
    ]);
});

Flight::route('GET /health', function() {
    $db = Flight::db();
    
    $response = [
        'status' => 'OK',
        'timestamp' => date('Y-m-d H:i:s'),
        'database' => $db->connect_error ? 'disconnected' : 'connected'
    ];
    
    if ($db->connect_error) {
        $response['database_error'] = $db->connect_error;
    }
    
    Flight::json($response);
});

Flight::route('GET /debug/db', function() {
    $db = Flight::db();
    
    if ($db->connect_error) {
        Flight::json([
            'status' => 'error',
            'message' => 'Database connection failed',
            'error' => $db->connect_error,
            'connection_info' => [
                'host' => Config::DB_HOST(),
                'port' => Config::DB_PORT(),
                'database' => Config::DB_NAME(),
                'user' => Config::DB_USER()
            ]
        ], 500);
    } else {
        $result = $db->query("SELECT 1 as test_value, NOW() as server_time");
        
        if ($result) {
            $row = $result->fetch_assoc();
            Flight::json([
                'status' => 'success',
                'message' => 'Database connected and responding',
                'test_query' => $row,
                'connection_info' => [
                    'host' => Config::DB_HOST(),
                    'port' => Config::DB_PORT(),
                    'database' => Config::DB_NAME(),
                    'user' => Config::DB_USER(),
                    'ssl_required' => Config::DB_PORT() == 25060 ? 'yes' : 'no'
                ]
            ]);
        } else {
            Flight::json([
                'status' => 'error',
                'message' => 'Database connected but query failed',
                'error' => $db->error
            ], 500);
        }
    }
});

Flight::route('POST /debug/test-insert', function() {
    $request = Flight::request();
    $data = json_decode($request->getBody(), true);
    
    if (!$data) {
        Flight::json(['error' => 'Invalid JSON data'], 400);
        return;
    }
    
    $db = Flight::db();
    
    $timestamp = time();
    $username = $data['username'] ?? 'testuser_' . $timestamp;
    $email = $data['email'] ?? 'test_' . $timestamp . '@test.com';
    $password = password_hash($data['password'] ?? 'Test123', PASSWORD_BCRYPT);
    $dob = $data['dob'] ?? '1990-01-01';
    
    try {
        $checkStmt = $db->prepare("SELECT user_id FROM users WHERE email = ? OR username = ?");
        $checkStmt->bind_param("ss", $email, $username);
        $checkStmt->execute();
        
        if ($checkStmt->get_result()->num_rows > 0) {
            Flight::json(['error' => 'User already exists'], 400);
            return;
        }
        
        $insertStmt = $db->prepare("
            INSERT INTO users (username, email, password, dob, role) 
            VALUES (?, ?, ?, ?, 'user')
        ");
        
        if (!$insertStmt) {
            Flight::json(['error' => 'Prepare failed: ' . $db->error], 500);
            return;
        }
        
        $insertStmt->bind_param("ssss", $username, $email, $password, $dob);
        
        if ($insertStmt->execute()) {
            Flight::json([
                'success' => true,
                'message' => 'Test user created successfully',
                'user_id' => $insertStmt->insert_id,
                'username' => $username,
                'email' => $email
            ]);
        } else {
            Flight::json(['error' => 'Insert failed: ' . $insertStmt->error], 500);
        }
    } catch (Exception $e) {
        Flight::json(['error' => 'Exception: ' . $e->getMessage()], 500);
    }
});

require_once __DIR__ . '/rest/routes/users.php';
require_once __DIR__ . '/rest/routes/games.php';
require_once __DIR__ . '/rest/routes/transactions.php';
require_once __DIR__ . '/rest/routes/game_history.php';
require_once __DIR__ . '/rest/routes/messages.php';
require_once __DIR__ . '/rest/routes/AuthRoutes.php';

Flight::start();