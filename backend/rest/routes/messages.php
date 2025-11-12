<?php
/**
 * @OA\Get(
 *     path="/messages",
 *     tags={"messages"},
 *     summary="Get messages with optional filters",
 *     @OA\Parameter(
 *         name="user_id",
 *         in="query",
 *         required=false,
 *         @OA\Schema(type="integer"),
 *         description="Filter by user ID"
 *     ),
 *     @OA\Response(
 *         response=200,
 *         description="List of messages"
 *     )
 * )
 */
Flight::route("GET /messages", function () {
    try {
        $messages = Flight::message_service()->getAll();
        Flight::json($messages);
    } catch (Exception $e) {
        Flight::json(['error' => $e->getMessage()], 500);
    }
});

/**
 * @OA\Get(
 *     path="/messages/{id}",
 *     tags={"messages"},
 *     summary="Get message by ID",
 *     @OA\Parameter(
 *         name="id",
 *         in="path",
 *         required=true,
 *         @OA\Schema(type="integer")
 *     ),
 *     @OA\Response(
 *         response=200,
 *         description="Message details"
 *     )
 * )
 */
Flight::route("GET /messages/@id", function ($id) {
    try {
        $message = Flight::message_service()->getById($id);
        Flight::json($message);
    } catch (Exception $e) {
        Flight::json(['error' => $e->getMessage()], 500);
    }
});

/**
 * @OA\Post(
 *     path="/message",
 *     tags={"messages"},
 *     summary="Send new message",
 *     @OA\RequestBody(
 *         required=true,
 *         @OA\JsonContent(
 *             required={"sender_id", "receiver_id", "content"},
 *             @OA\Property(property="sender_id", type="integer", example=1),
 *             @OA\Property(property="receiver_id", type="integer", example=2),
 *             @OA\Property(property="content", type="string", example="Hello, how are you?")
 *         )
 *     ),
 *     @OA\Response(
 *         response=201,
 *         description="Message sent successfully"
 *     )
 * )
 */
Flight::route("POST /message", function () {
    try {
        $request = Flight::request()->data->getData();
        $created = Flight::message_service()->send(
            $request['sender_id'],
            $request['receiver_id'],
            $request['content']
        );
        Flight::json(['message' => "Message sent", 'data' => $created], 201);
    } catch (Exception $e) {
        Flight::json(['error' => $e->getMessage()], 400);
    }
});

/**
 * @OA\Delete(
 *     path="/messages/{id}",
 *     tags={"messages"},
 *     summary="Delete message by ID",
 *     @OA\Parameter(
 *         name="id",
 *         in="path",
 *         required=true,
 *         @OA\Schema(type="integer")
 *     ),
 *     @OA\Response(
 *         response=200,
 *         description="Message deleted successfully"
 *     )
 * )
 */
Flight::route("DELETE /messages/@id", function ($id) {
    try {
        Flight::message_service()->deleteMessage($id);
        Flight::json(['message' => "Message deleted successfully"]);
    } catch (Exception $e) {
        Flight::json(['error' => $e->getMessage()], 500);
    }
});
?>