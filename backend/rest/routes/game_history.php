<?php
require_once(__DIR__ . '/../../data/roles.php');


/**
 * @OA\Get(
 *     path="/game_history",
 *     tags={"game_history"},
 *     summary="Get game history with optional filters",
 *     @OA\Parameter(
 *         name="user_id",
 *         in="query",
 *         required=false,
 *         @OA\Schema(type="integer"),
 *         description="Filter by user ID"
 *     ),
 *     @OA\Parameter(
 *         name="limit",
 *         in="query",
 *         required=false,
 *         @OA\Schema(type="integer"),
 *         description="Limit number of records"
 *     ),
 *     @OA\Response(
 *         response=200,
 *         description="List of game history records"
 *     )
 * )
 */
Flight::route("GET /game_history", function () {
    $user = Flight::get('user');
    $q = Flight::request()->query;

    if ($user->role === Roles::ADMIN) {
        $user_id = $q['user_id'] ?? null;
        $limit = $q['limit'] ?? 20;
        if ($user_id) {
            $history = Flight::game_history_service()->getByUser($user_id, $limit);
        } else {
            $history = Flight::game_history_service()->getRecent($limit);
        }
    } else {
        $limit = $q['limit'] ?? 20;
        $history = Flight::game_history_service()->getByUser($user->id, $limit);
    }

    Flight::json($history);
});

/**
 * @OA\Get(
 *     path="/game_history/{id}",
 *     tags={"game_history"},
 *     summary="Get game history record by ID",
 *     @OA\Parameter(
 *         name="id",
 *         in="path",
 *         required=true,
 *         @OA\Schema(type="integer")
 *     ),
 *     @OA\Response(
 *         response=200,
 *         description="Game history record details"
 *     )
 * )
 */
Flight::route("GET /game_history/@id", function ($id) {
    $user = Flight::get('user');
    $history = Flight::game_history_service()->getById($id);
    if (!$history) {
        Flight::halt(404, "Game history record not found");
    }

    if ($user->role !== Roles::ADMIN && $history['user_id'] != $user->id) {
        Flight::halt(403, "Access denied: cannot view this game history");
    }

    Flight::json($history);
});

/**
 * @OA\Post(
 *     path="/game_history",
 *     tags={"game_history"},
 *     summary="Record new game history",
 *     @OA\RequestBody(
 *         required=true,
 *         @OA\JsonContent(
 *             required={"user_id", "game_id", "bet_amount"},
 *             @OA\Property(property="user_id", type="integer", example=1),
 *             @OA\Property(property="game_id", type="integer", example=1),
 *             @OA\Property(property="bet_amount", type="number", example=10.00),
 *             @OA\Property(property="win_amount", type="number", example=15.00),
 *             @OA\Property(property="result", type="string", example="win"),
 *             @OA\Property(property="session_id", type="string", example="session_123")
 *         )
 *     ),
 *     @OA\Response(
 *         response=201,
 *         description="Game history recorded successfully"
 *     )
 * )
 */
Flight::route("POST /game_history", function () {
    $user = Flight::get('user');
    Flight::auth_middleware()->authorizeRoles([Roles::USER, Roles::ADMIN]);
    $request = Flight::request()->data->getData();
    if ($user->role === Roles::USER) {
        $request['user_id'] = $user->id;
    }
    try {
        $created = Flight::game_history_service()->record(
            $request['user_id'],
            $request['game_id'],
            $request['bet_amount'],
            $request['win_amount'] ?? null,
            $request['result'] ?? null,
            $request['session_id'] ?? null
        );
        Flight::json(['message' => "Game history recorded", 'data' => $created], 201);
    } catch (Exception $e) {
        Flight::json(['error' => $e->getMessage()], 400);
    }
});

/**
 * @OA\Delete(
 *     path="/game_history/{id}",
 *     tags={"game_history"},
 *     summary="Delete game history record by ID",
 *     @OA\Parameter(
 *         name="id",
 *         in="path",
 *         required=true,
 *         @OA\Schema(type="integer")
 *     ),
 *     @OA\Response(
 *         response=200,
 *         description="Game history deleted successfully"
 *     )
 * )
 */
Flight::route("DELETE /game_history/@id", function ($id) {
    Flight::auth_middleware()->authorizeRole(Roles::ADMIN);
    try {
        Flight::game_history_service()->deleteHistory($id);
        Flight::json(['message' => "Game history deleted successfully"]);
    } catch (Exception $e) {
        Flight::json(['error' => $e->getMessage()], 500);
    }
});
?>