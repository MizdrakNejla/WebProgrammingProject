<?php

ini_set('display_errors', 1);
error_reporting(E_ALL);

require __DIR__ . '/../../../vendor/autoload.php';

if($_SERVER['SERVER_NAME'] == 'localhost' || $_SERVER['SERVER_NAME'] == '127.0.0.1'){
   define('BASE_URL', 'http://localhost/web/backend/');
} else {
   define('BASE_URL', 'https://add-production-server-after-deployment/backend/');
}

try {
    $openapi = \OpenApi\Generator::scan([
        __DIR__ . '/doc_setup.php',    
        __DIR__ . '/../../../rest/routes/'
    ]);
    
    echo $openapi->toJson();
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to generate OpenAPI documentation: ' . $e->getMessage()]);
}
?>