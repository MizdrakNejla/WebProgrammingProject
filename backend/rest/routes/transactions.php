<?php
require_once(__DIR__ . '/../../data/roles.php');


/**
 * @OA\Get(
 *     path="/transactions",
 *     tags={"transactions"},
 *     summary="Get all transactions",
 *     @OA\Response(
 *         response=200,
 *         description="List of all transactions"
 *     )
 * )
 */
Flight::route("GET /transactions", function () {
    $user = Flight::get('user');
    if ($user->role === Roles::ADMIN) {
        $transactions = Flight::transaction_service()->getAll();
    } else {
        $transactions = Flight::transaction_service()->getAll(['user_id' => $user->id]);
    }
    Flight::json($transactions);
});


/**
 * @OA\Get(
 *     path="/transactions/{id}",
 *     tags={"transactions"},
 *     summary="Get transaction by ID",
 *     @OA\Parameter(
 *         name="id",
 *         in="path",
 *         required=true,
 *         @OA\Schema(type="integer")
 *     ),
 *     @OA\Response(
 *         response=200,
 *         description="Transaction details"
 *     )
 * )
 */
Flight::route("GET /transactions/@id", function ($id) {
    $user = Flight::get('user');
    $transaction = Flight::transaction_service()->getById($id);
    if (!$transaction) {
        Flight::halt(404, "Transaction not found");
    }
    if ($user->role !== Roles::ADMIN && $transaction['user_id'] != $user->id) {
        Flight::halt(403, "Access denied: cannot view this transaction");
    }
    Flight::json($transaction);
});

/**
 * @OA\Post(
 *     path="/transaction",
 *     tags={"transactions"},
 *     summary="Create new transaction",
 *     @OA\RequestBody(
 *         required=true,
 *         @OA\JsonContent(
 *             required={"user_id", "game_id", "amount", "type"},
 *             @OA\Property(property="user_id", type="integer", example=1),
 *             @OA\Property(property="game_id", type="integer", example=1),
 *             @OA\Property(property="amount", type="number", example=50.00),
 *             @OA\Property(property="type", type="string", example="deposit"),
 *             @OA\Property(property="reference_id", type="string", example="ref_123")
 *         )
 *     ),
 *     @OA\Response(
 *         response=201,
 *         description="Transaction created successfully"
 *     )
 * )
 */
Flight::route("POST /transaction", function () {
    $user = Flight::get('user');
    Flight::auth_middleware()->authorizeRoles([Roles::USER, Roles::ADMIN]);
    $request = Flight::request()->data->getData();
    if ($user->role === Roles::USER) {
        $request['user_id'] = $user->id;
    }
    try {
        $created = Flight::transaction_service()->record(
            $request['user_id'],
            $request['game_id'],
            $request['amount'],
            $request['type'],
            $request['reference_id'] ?? null
        );
        Flight::json(['message' => "Transaction created", 'data' => $created], 201);
    } catch (Exception $e) {
        Flight::json(['error' => $e->getMessage()], 400);
    }
});

/**
 * @OA\Delete(
 *     path="/transactions/{id}",
 *     tags={"transactions"},
 *     summary="Delete transaction by ID",
 *     @OA\Parameter(
 *         name="id",
 *         in="path",
 *         required=true,
 *         @OA\Schema(type="integer")
 *     ),
 *     @OA\Response(
 *         response=200,
 *         description="Transaction deleted successfully"
 *     )
 * )
 */
Flight::route("DELETE /transactions/@id", function ($id) {
    Flight::auth_middleware()->authorizeRole(Roles::ADMIN);
    try {
        Flight::transaction_service()->deleteTransaction($id);
        Flight::json(['message' => "Transaction deleted successfully"]);
    } catch (Exception $e) {
        Flight::json(['error' => $e->getMessage()], 500);
    }
});
?>