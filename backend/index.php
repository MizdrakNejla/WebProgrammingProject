<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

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

Flight::register('db', function() {
    $host = Config::DB_HOST();
    $user = Config::DB_USER();
    $pass = Config::DB_PASSWORD();
    $dbname = Config::DB_NAME();
    $port = Config::DB_PORT();
    
    error_log("=== DB CONNECTION ATTEMPT ===");
    error_log("Host: $host");
    error_log("Port: $port");
    error_log("User: $user");
    error_log("DB: $dbname");
    
    $mysqli = @new mysqli($host, $user, $pass, $dbname, $port);
    
    if ($mysqli->connect_error) {
        error_log("Regular connection failed: " . $mysqli->connect_error);
        
        error_log("Trying SSL connection...");
        $mysqli = mysqli_init();
        
        mysqli_options($mysqli, MYSQLI_OPT_SSL_VERIFY_SERVER_CERT, false);
        
        mysqli_ssl_set($mysqli, NULL, NULL, NULL, NULL, NULL);
        
        if (!mysqli_real_connect($mysqli, $host, $user, $pass, $dbname, $port, NULL, MYSQLI_CLIENT_SSL)) {
            $error = mysqli_connect_error();
            error_log("SSL connection also failed: " . $error);
            throw new Exception("Database connection failed: " . $error);
        }
        
        error_log("Connected with SSL");
    } else {
        error_log("Connected without SSL");
    }
    
    $mysqli->set_charset('utf8mb4');
    error_log("Database connection successful!");
    
    return $mysqli;
});

Flight::route('GET /test-db-connection', function() {
    try {
        $db = Flight::db();
        
        if ($db->connect_error) {
            Flight::json([
                'status' => 'error',
                'message' => 'Database not connected',
                'error' => $db->connect_error
            ], 500);
            return;
        }
        
        $result = $db->query("SELECT 1 as test_value, NOW() as current_time");
        if ($result) {
            $row = $result->fetch_assoc();
            Flight::json([
                'status' => 'success',
                'message' => 'Database is connected and working',
                'data' => $row,
                'connection_info' => [
                    'host' => Config::DB_HOST(),
                    'port' => Config::DB_PORT(),
                    'database' => Config::DB_NAME(),
                    'user' => Config::DB_USER()
                ]
            ]);
        } else {
            Flight::json([
                'status' => 'error',
                'message' => 'Query failed',
                'error' => $db->error
            ], 500);
        }
    } catch (Exception $e) {
        Flight::json([
            'status' => 'error',
            'message' => 'Exception occurred',
            'error' => $e->getMessage()
        ], 500);
    }
});

Flight::route('GET /test-tables', function() {
    $db = Flight::db();
    $result = $db->query("SHOW TABLES");
    
    $tables = [];
    while ($row = $result->fetch_array()) {
        $tables[] = $row[0];
    }
    
    $usersExists = in_array('users', $tables);
    $usersColumns = [];
    
    if ($usersExists) {
        $columnsResult = $db->query("DESCRIBE users");
        while ($col = $columnsResult->fetch_assoc()) {
            $usersColumns[] = $col;
        }
    }
    
    Flight::json([
        'tables' => $tables,
        'users_exists' => $usersExists,
        'users_columns' => $usersColumns,
        'table_count' => count($tables)
    ]);
});

Flight::route('POST /test-simple-register', function() {
    $data = json_decode(Flight::request()->getBody(), true);
    
    if (empty($data['username']) || empty($data['email']) || empty($data['password'])) {
        Flight::json(['error' => 'Missing required fields'], 400);
        return;
    }
    
    $db = Flight::db();
    
    $checkStmt = $db->prepare("SELECT user_id FROM users WHERE email = ? OR username = ?");
    $checkStmt->bind_param("ss", $data['email'], $data['username']);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows > 0) {
        Flight::json(['error' => 'User already exists'], 400);
        return;
    }
    
    $hashedPassword = password_hash($data['password'], PASSWORD_BCRYPT);
    $dob = $data['dob'] ?? '1990-01-01';
    $role = 'user';
    
    $insertStmt = $db->prepare("
        INSERT INTO users (username, email, password, dob, role) 
        VALUES (?, ?, ?, ?, ?)
    ");
    
    if (!$insertStmt) {
        Flight::json(['error' => 'Prepare failed: ' . $db->error], 500);
        return;
    }
    
    $insertStmt->bind_param("sssss", $data['username'], $data['email'], $hashedPassword, $dob, $role);
    
    if ($insertStmt->execute()) {
        $userId = $insertStmt->insert_id;
        
        $getStmt = $db->prepare("SELECT user_id, username, email, dob, role, created_at FROM users WHERE user_id = ?");
        $getStmt->bind_param("i", $userId);
        $getStmt->execute();
        $user = $getStmt->get_result()->fetch_assoc();
        
        Flight::json([
            'success' => true,
            'message' => 'User registered successfully',
            'user' => $user
        ]);
    } else {
        Flight::json(['error' => 'Insert failed: ' . $insertStmt->error], 500);
    }
});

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
        '/auth/login',
        '/auth/register',
        '/',
        '/health',
        '/debug',
        '/test'
    ];
    
    foreach ($publicRoutes as $route) {
        if (strpos($url, $route) === 0) {
            return true;
        }
    }
    
    try {
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? '';
        
        if (strpos($authHeader, 'Bearer ') !== 0) {
            throw new Exception('Missing or invalid Authorization header');
        }
        
        $token = substr($authHeader, 7);
        Flight::auth_middleware()->verifyToken($token);
        return true;
    } catch (\Exception $e) {
        Flight::halt(401, $e->getMessage());
    }
});

Flight::route('GET /', function() {
    Flight::json([
        'status' => 'API running',
        'time' => date('Y-m-d H:i:s'),
        'endpoints' => [
            '/test-db-connection' => 'Test database connection',
            '/test-tables' => 'Show database tables',
            '/test-simple-register' => 'Simple registration test',
            '/auth/register' => 'Register new user',
            '/auth/login' => 'Login user',
            '/health' => 'Health check'
        ]
    ]);
});

Flight::route('GET /health', function() {
    try {
        $db = Flight::db();
        $db->ping();
        
        Flight::json([
            'status' => 'healthy',
            'database' => 'connected',
            'timestamp' => date('Y-m-d H:i:s'),
            'environment' => getenv('ENVIRONMENT') ?: 'production'
        ]);
    } catch (Exception $e) {
        Flight::json([
            'status' => 'unhealthy',
            'database' => 'disconnected',
            'error' => $e->getMessage(),
            'timestamp' => date('Y-m-d H:i:s')
        ], 500);
    }
});

require_once __DIR__ . '/rest/routes/users.php';
require_once __DIR__ . '/rest/routes/games.php';
require_once __DIR__ . '/rest/routes/transactions.php';
require_once __DIR__ . '/rest/routes/game_history.php';
require_once __DIR__ . '/rest/routes/messages.php';
require_once __DIR__ . '/rest/routes/AuthRoutes.php';

Flight::start();