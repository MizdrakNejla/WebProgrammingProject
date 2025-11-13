<?php
require __DIR__ . '/vendor/autoload.php';

require_once __DIR__ . '/rest/services/UserService.php';
require_once __DIR__ . '/rest/services/GameService.php';
require_once __DIR__ . '/rest/services/TransactionService.php';
require_once __DIR__ . '/rest/services/GameHistoryService.php';
require_once __DIR__ . '/rest/services/MessageService.php';

Flight::register('user_service', 'UserService');
Flight::register('game_service', 'GameService');
Flight::register('transaction_service', 'TransactionService');
Flight::register('game_history_service', 'GameHistoryService');
Flight::register('message_service', 'MessageService');

// Flight::route('/*', function() {
//     return TRUE;
// });

Flight::route('GET /', function() {
    echo "Server: " . $_SERVER['SERVER_NAME'] . "<br>";
    echo "URL: " . $_SERVER['REQUEST_URI'] . "<br>";
    echo "<br>Routes:<br>";
    echo "- <a href='/web/backend/users'>/users</a><br>";
    echo "- <a href='/web/backend/games'>/games</a><br>";
    echo "- <a href='/web/backend/transactions'>/transactions</a><br>";
    echo "- <a href='/web/backend/messages'>/messages</a><br>";
    echo "- <a href='/web/backend/game_history'>/game_history</a><br>";

});

require_once __DIR__ . '/rest/routes/users.php';
require_once __DIR__ . '/rest/routes/games.php';
require_once __DIR__ . '/rest/routes/transactions.php';
require_once __DIR__ . '/rest/routes/game_history.php';
require_once __DIR__ . '/rest/routes/messages.php';

Flight::start();