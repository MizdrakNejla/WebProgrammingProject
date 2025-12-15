<?php
require_once(__DIR__ . '/../../data/roles.php');


/**
 * @OA\Get(
 *     path="/games",
 *     tags={"games"},
 *     summary="Get all casino games",
 *     @OA\Response(
 *         response=200,
 *         description="List of all casino games"
 *     )
 * )
 */
Flight::route("GET /games", function () {
    Flight::auth_middleware()->authorizeRoles([Roles::USER, Roles::ADMIN]);
    try {
        $games = Flight::game_service()->getAllGames();
        Flight::json($games);
    } catch (Exception $e) {
        Flight::json(['error' => $e->getMessage()], 500);
    }
});

/**
 * @OA\Get(
 *     path="/games/{id}",
 *     tags={"games"},
 *     summary="Get game by ID",
 *     @OA\Parameter(
 *         name="id",
 *         in="path",
 *         required=true,
 *         @OA\Schema(type="integer")
 *     ),
 *     @OA\Response(
 *         response=200,
 *         description="Game details"
 *     )
 * )
 */
Flight::route("GET /games/@id", function ($id) {
    Flight::auth_middleware()->authorizeRoles([Roles::USER, Roles::ADMIN]);
    try {
        $game = Flight::game_service()->getGameById($id);
        Flight::json($game);
    } catch (Exception $e) {
        Flight::json(['error' => $e->getMessage()], 500);
    }
});

/**
 * @OA\Post(
 *     path="/game",
 *     tags={"games"},
 *     summary="Create new casino game",
 *     @OA\RequestBody(
 *         required=true,
 *         @OA\JsonContent(
 *             required={"name", "type", "min_bet", "max_bet"},
 *             @OA\Property(property="name", type="string", example="Blackjack"),
 *             @OA\Property(property="type", type="string", example="CARD"),
 *             @OA\Property(property="min_bet", type="number", example=5.00),
 *             @OA\Property(property="max_bet", type="number", example=1000.00)
 *         )
 *     ),
 *     @OA\Response(
 *         response=201,
 *         description="Game created successfully"
 *     )
 * )
 */
Flight::route("POST /game", function () {
    Flight::auth_middleware()->authorizeRole(Roles::ADMIN);
    try {
        $request = Flight::request()->data->getData();
        $created = Flight::game_service()->createGame($request);
        Flight::json(['message' => "Game created", 'data' => $created], 201);
    } catch (Exception $e) {
        Flight::json(['error' => $e->getMessage()], 400);
    }
});

/**
 * @OA\Put(
 *     path="/game/{id}",
 *     tags={"games"},
 *     summary="Update entire game",
 *     @OA\Parameter(
 *         name="id",
 *         in="path",
 *         required=true,
 *         @OA\Schema(type="integer")
 *     ),
 *     @OA\RequestBody(
 *         required=true,
 *         @OA\JsonContent(
 *             required={"name", "type", "min_bet", "max_bet"},
 *             @OA\Property(property="name", type="string", example="Updated Blackjack"),
 *             @OA\Property(property="type", type="string", example="CARD"),
 *             @OA\Property(property="min_bet", type="number", example=10.00),
 *             @OA\Property(property="max_bet", type="number", example=2000.00)
 *         )
 *     ),
 *     @OA\Response(
 *         response=200,
 *         description="Game updated"
 *     )
 * )
 */
Flight::route("PUT /game/@id", function ($id) {
    Flight::auth_middleware()->authorizeRole(Roles::ADMIN);
    try {
        $request = Flight::request()->data->getData();
        $updated = Flight::game_service()->updateGame($id, $request);
        Flight::json(['message' => "Game updated", 'data' => $updated]);
    } catch (Exception $e) {
        Flight::json(['error' => $e->getMessage()], 400);
    }
});

/**
 * @OA\Delete(
 *     path="/games/{id}",
 *     tags={"games"},
 *     summary="Delete game by ID",
 *     @OA\Parameter(
 *         name="id",
 *         in="path",
 *         required=true,
 *         @OA\Schema(type="integer")
 *     ),
 *     @OA\Response(
 *         response=200,
 *         description="Game deleted successfully"
 *     )
 * )
 */
Flight::route("DELETE /games/@id", function ($id) {
    Flight::auth_middleware()->authorizeRole(Roles::ADMIN);
    try {
        Flight::game_service()->deleteGame($id);
        Flight::json(['message' => "Game deleted successfully"]);
    } catch (Exception $e) {
        Flight::json(['error' => $e->getMessage()], 500);
    }
});
?>