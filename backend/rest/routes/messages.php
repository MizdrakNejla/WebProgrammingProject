<?php
require_once(__DIR__ . '/../../data/roles.php');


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
    $user = Flight::get('user');
    if ($user->role === Roles::ADMIN) {
        $messages = Flight::message_service()->getAll();
    } else {
        $userId = $user->id;
        $messages = Flight::message_service()->getAll(['user_id' => $userId]);
    }
    Flight::json($messages);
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
    $user = Flight::get('user');
    $message = Flight::message_service()->getById($id);
    if (!$message) {
        Flight::halt(404, "Message not found");
    }
    if ($user->role !== Roles::ADMIN && $message['sender_id'] != $user->id && $message['receiver_id'] != $user->id) {
        Flight::halt(403, "Access denied: cannot view this message");
    }
    Flight::json($message);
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
    Flight::auth_middleware()->authorizeRoles([Roles::USER, Roles::ADMIN]);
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
    Flight::auth_middleware()->authorizeRole(Roles::ADMIN);
    try {
        Flight::message_service()->deleteMessage($id);
        Flight::json(['message' => "Message deleted successfully"]);
    } catch (Exception $e) {
        Flight::json(['error' => $e->getMessage()], 500);
    }
});
?>