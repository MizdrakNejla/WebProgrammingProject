<?php
require_once(__DIR__ . '/../../data/roles.php');

/**
 * @OA\Get(
 *     path="/users",
 *     tags={"users"},
 *     summary="Get all users",
 *     @OA\Response(
 *         response=200,
 *         description="List of all users"
 *     )
 * )
 */
Flight::route("GET /users", function () {
    error_log("=== /users ENDPOINT CALLED ===");
    $headers = getallheaders();
    $authHeader = $headers['Authorization'] ?? '';
    
    error_log("Authorization Header: " . $authHeader);
    
    if (strpos($authHeader, 'Bearer ') !== 0) {
        error_log("ERROR: No Bearer token found");
        Flight::halt(401, 'Missing or invalid Authorization header');
    }
    
    $token = substr($authHeader, 7);
    error_log("Token extracted, length: " . strlen($token));
    
    try {
        Flight::auth_middleware()->verifyToken($token);
        
        $user = Flight::get('user');
        error_log("User after middleware: " . print_r($user, true));
        
        if (!$user) {
            error_log("ERROR: User still NULL after middleware");
            Flight::halt(401, 'User not authenticated');
        }
        
        if (!isset($user->role) || $user->role !== Roles::ADMIN) {
            error_log("ERROR: User is not admin. Role: " . ($user->role ?? 'none'));
            Flight::halt(403, 'Access denied: admin role required');
        }
        error_log("User authorized as admin, fetching users from database...");
        $users = Flight::user_service()->getAll();
        error_log("Successfully fetched " . count($users) . " users");
        Flight::json($users);
        
    } catch (Exception $e) {
        error_log("ERROR in /users endpoint: " . $e->getMessage());
        Flight::json(['error' => $e->getMessage()], 500);
    }
});

/**
 * @OA\Get(
 *     path="/users/{id}",
 *     tags={"users"},
 *     summary="Get user by ID",
 *     @OA\Parameter(
 *         name="id",
 *         in="path",
 *         required=true,
 *         @OA\Schema(type="integer")
 *     ),
 *     @OA\Response(
 *         response=200,
 *         description="User details"
 *     )
 * )
 */
Flight::route("GET /users/@id", function ($id) {
    $user = Flight::get('user');
    if ($user->role !== Roles::ADMIN && $user->id != $id) {
        Flight::halt(403, "Access denied: cannot view other users");
    }
    try {
        $userData = Flight::user_service()->getById($id);
        Flight::json($userData);
    } catch (Exception $e) {
        Flight::json(['error' => $e->getMessage()], 500);
    }
});

/**
 * @OA\Post(
 *     path="/user",
 *     tags={"users"},
 *     summary="Create new user",
 *     @OA\RequestBody(
 *         required=true,
 *         @OA\JsonContent(
 *             required={"username", "email", "password"},
 *             @OA\Property(property="username", type="string", example="john_doe"),
 *             @OA\Property(property="email", type="string", example="john@example.com"),
 *             @OA\Property(property="password", type="string", example="password123")
 *         )
 *     ),
 *     @OA\Response(
 *         response=201,
 *         description="User created successfully"
 *     )
 * )
 */
Flight::route("POST /user", function () {
    Flight::auth_middleware()->authorizeRole(Roles::ADMIN);
    try {
        $request = Flight::request()->data->getData();
        $created = Flight::user_service()->createUser($request['username'], $request['email'], $request['password']);
        Flight::json(['message' => "User created", 'data' => $created], 201);
    } catch (Exception $e) {
        Flight::json(['error' => $e->getMessage()], 400);
    }
});

/**
 * @OA\Put(
 *     path="/user/{id}",
 *     tags={"users"},
 *     summary="Update user by ID",
 *     @OA\Parameter(
 *         name="id",
 *         in="path",
 *         required=true,
 *         @OA\Schema(type="integer")
 *     ),
 *     @OA\RequestBody(
 *         required=true,
 *         @OA\JsonContent(
 *             @OA\Property(property="username", type="string", example="new_username"),
 *             @OA\Property(property="email", type="string", example="new@example.com"),
 *             @OA\Property(property="password", type="string", example="newpassword123")
 *         )
 *     ),
 *     @OA\Response(
 *         response=200,
 *         description="User updated"
 *     )
 * )
 */
Flight::route("PUT /user/@id", function ($id) {
    $user = Flight::get('user');
    if ($user->role !== Roles::ADMIN && $user->id != $id) {
        Flight::halt(403, "Access denied: cannot update other users");
    }
    try {
        $request = Flight::request()->data->getData();
        $updated = Flight::user_service()->updateUser($id, $request);
        Flight::json(['message' => "User updated", 'data' => $updated]);
    } catch (Exception $e) {
        Flight::json(['error' => $e->getMessage()], 400);
    }
});

/**
 * @OA\Delete(
 *     path="/users/{id}",
 *     tags={"users"},
 *     summary="Delete user by ID",
 *     @OA\Parameter(
 *         name="id",
 *         in="path",
 *         required=true,
 *         @OA\Schema(type="integer")
 *     ),
 *     @OA\Response(
 *         response=200,
 *         description="User deleted successfully"
 *     )
 * )
 */
Flight::route("DELETE /users/@id", function ($id) {
    Flight::auth_middleware()->authorizeRole(Roles::ADMIN);
    try {
        Flight::user_service()->deleteUser($id);
        Flight::json(['message' => "User deleted successfully"]);
    } catch (Exception $e) {
        Flight::json(['error' => $e->getMessage()], 500);
    }
});
?>