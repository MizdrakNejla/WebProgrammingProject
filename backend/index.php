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
require_once __DIR__ . '/rest/config.php';

Flight::register('db', function() {
    $host = Config::DB_HOST();
    $user = Config::DB_USER();
    $pass = Config::DB_PASSWORD();
    $dbname = Config::DB_NAME();
    $port = Config::DB_PORT();
    
    $mysqli = @new mysqli($host, $user, $pass, $dbname, $port);
    
    if (!$mysqli->connect_error) {
        $mysqli->set_charset('utf8mb4');
        return $mysqli;
    }
    
    $mysqli = mysqli_init();
    mysqli_options($mysqli, MYSQLI_OPT_SSL_VERIFY_SERVER_CERT, false);
    
    if (mysqli_real_connect($mysqli, $host, $user, $pass, $dbname, $port, NULL, MYSQLI_CLIENT_SSL)) {
        $mysqli->set_charset('utf8mb4');
        return $mysqli;
    }
    
    throw new Exception("Database connection failed: " . mysqli_connect_error());
});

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
   
    if (strpos($url, '/auth/login') === 0 || 
        strpos($url, '/auth/register') === 0 ||
        $url === '/' ||
        strpos($url, '/debug') === 0 ||
        strpos($url, '/test') === 0 ||
        $url === '/health') {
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
    Flight::json(['status' => 'API running', 'time' => date('Y-m-d H:i:s')]);
});

Flight::route('GET /health', function() {
    Flight::json([
        'status' => 'OK',
        'timestamp' => date('Y-m-d H:i:s')
    ]);
});

Flight::route('GET /debug/db', function() {
    $db = Flight::db();
    if ($db->connect_error) {
        Flight::json(['error' => 'Database connection failed: ' . $db->connect_error], 500);
    } else {
        Flight::json([
            'status' => 'Database connected',
            'host' => Config::DB_HOST(),
            'port' => Config::DB_PORT(),
            'database' => Config::DB_NAME()
        ]);
    }
});

Flight::route('POST /test-register', function() {
    $data = json_decode(Flight::request()->getBody(), true);
    
    $db = Flight::db();
    
    $username = $data['username'] ?? 'testuser' . time();
    $email = $data['email'] ?? 'test' . time() . '@test.com';
    $password = password_hash($data['password'] ?? 'Test123', PASSWORD_BCRYPT);
    $dob = $data['dob'] ?? '1990-01-01';
    
    $sql = "INSERT INTO users (username, email, password, dob, role) VALUES (?, ?, ?, ?, 'user')";
    $stmt = $db->prepare($sql);
    
    if (!$stmt) {
        Flight::json(['error' => 'Prepare failed: ' . $db->error], 500);
        return;
    }
    
    $stmt->bind_param("ssss", $username, $email, $password, $dob);
    
    if ($stmt->execute()) {
        Flight::json([
            'success' => true, 
            'id' => $stmt->insert_id,
            'message' => 'User created via test endpoint'
        ]);
    } else {
        Flight::json(['error' => 'Insert failed: ' . $stmt->error], 500);
    }
});

require_once __DIR__ . '/rest/routes/users.php';
require_once __DIR__ . '/rest/routes/games.php';
require_once __DIR__ . '/rest/routes/transactions.php';
require_once __DIR__ . '/rest/routes/game_history.php';
require_once __DIR__ . '/rest/routes/messages.php';
require_once __DIR__ . '/rest/routes/AuthRoutes.php';

Flight::start();