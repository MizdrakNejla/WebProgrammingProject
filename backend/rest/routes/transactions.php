<?php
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
    try {
        $transactions = Flight::transaction_service()->getAll();
        Flight::json($transactions);
    } catch (Exception $e) {
        Flight::json(['error' => $e->getMessage()], 500);
    }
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
    try {
        $transaction = Flight::transaction_service()->getById($id);
        Flight::json($transaction);
    } catch (Exception $e) {
        Flight::json(['error' => $e->getMessage()], 500);
    }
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
    try {
        $request = Flight::request()->data->getData();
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
    try {
        Flight::transaction_service()->deleteTransaction($id);
        Flight::json(['message' => "Transaction deleted successfully"]);
    } catch (Exception $e) {
        Flight::json(['error' => $e->getMessage()], 500);
    }
});
?>