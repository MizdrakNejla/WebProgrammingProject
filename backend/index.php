<?php
$allowedOrigins = [
    'https://casino-frontend-s3hzl.ondigitalocean.app',
    'http://localhost:3000',
    'http://localhost:8080',
    'http://127.0.0.1:5500',
    'http://localhost'
];

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';

if (in_array($origin, $allowedOrigins)) {
    header("Access-Control-Allow-Origin: " . $origin);
} else if ($origin) {
    header("Access-Control-Allow-Origin: " . $origin);
}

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

class DatabaseConnection {
    public static function connect() {
        $host = Config::DB_HOST();
        $user = Config::DB_USER();
        $pass = Config::DB_PASSWORD();
        $dbname = Config::DB_NAME();
        $port = Config::DB_PORT();
        
        error_log("Connecting to database: $host:$port");
        
        if ($port == 25060) {
            $mysqli = mysqli_init();
            mysqli_ssl_set($mysqli, NULL, NULL, NULL, NULL, NULL);
            
            if (!mysqli_real_connect($mysqli, $host, $user, $pass, $dbname, $port, NULL, MYSQLI_CLIENT_SSL)) {
                error_log('SSL Database connection failed: ' . mysqli_connect_error());
                throw new Exception('Database SSL connection failed: ' . mysqli_connect_error());
            }
        } else {
            $mysqli = new mysqli($host, $user, $pass, $dbname, $port);
            
            if ($mysqli->connect_error) {
                error_log('Database connection failed: ' . $mysqli->connect_error);
                throw new Exception('Database connection failed: ' . $mysqli->connect_error);
            }
        }
        
        $mysqli->set_charset('utf8mb4');
        return $mysqli;
    }
}

Flight::register('db', 'mysqli', [], function() {
    return DatabaseConnection::connect();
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
    try {
        $db = Flight::db();
        if ($db->connect_error) {
            Flight::json([
                'status' => 'ERROR',
                'database' => 'Disconnected',
                'error' => $db->connect_error,
                'timestamp' => date('Y-m-d H:i:s')
            ], 500);
        } else {
            Flight::json([
                'status' => 'OK',
                'database' => 'Connected',
                'timestamp' => date('Y-m-d H:i:s')
            ]);
        }
    } catch (Exception $e) {
        Flight::json([
            'status' => 'ERROR',
            'database' => 'Connection failed',
            'error' => $e->getMessage(),
            'timestamp' => date('Y-m-d H:i:s')
        ], 500);
    }
});

Flight::route('GET /debug/db', function() {
    try {
        $db = Flight::db();
        Flight::json([
            'status' => $db->connect_error ? 'Disconnected' : 'Connected',
            'host' => Config::DB_HOST(),
            'port' => Config::DB_PORT(),
            'database' => Config::DB_NAME(),
            'error' => $db->connect_error ? $db->connect_error : null
        ]);
    } catch (Exception $e) {
        Flight::json([
            'status' => 'ERROR',
            'error' => $e->getMessage()
        ], 500);
    }
});

Flight::route('GET /debug/env', function() {
    Flight::json([
        'db_host' => Config::DB_HOST(),
        'db_port' => Config::DB_PORT(),
        'db_port_type' => gettype(Config::DB_PORT()),
        'db_name' => Config::DB_NAME(),
        'db_user' => Config::DB_USER(),
        'environment' => [
            'DB_PORT' => getenv('DB_PORT'),
            'DB_HOST' => getenv('DB_HOST'),
            'DB_NAME' => getenv('DB_NAME'),
            'DB_USER' => getenv('DB_USER'),
            'DB_PASSWORD' => getenv('DB_PASSWORD') ? '***SET***' : 'NOT SET'
        ],
        'server' => [
            'php_version' => phpversion(),
            'flight_version' => class_exists('flight\Engine') ? 'loaded' : 'not loaded'
        ]
    ]);
});

require_once __DIR__ . '/rest/routes/users.php';
require_once __DIR__ . '/rest/routes/games.php';
require_once __DIR__ . '/rest/routes/transactions.php';
require_once __DIR__ . '/rest/routes/game_history.php';
require_once __DIR__ . '/rest/routes/messages.php';
require_once __DIR__ . '/rest/routes/AuthRoutes.php';

Flight::start();