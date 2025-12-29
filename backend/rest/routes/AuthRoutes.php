<?php
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
Flight::group('/auth', function() {
   /**
 * @OA\Post(
 *     path="/auth/register",
 *     summary="Register new user",
 *     description="Register a new user with all required fields",
 *     tags={"auth"},
 *     @OA\RequestBody(
 *         required=true,
 *         @OA\JsonContent(
 *             required={"username","email","password","dob"},
 *             @OA\Property(property="username", type="string", example="john_doe", description="Username (3-20 chars, letters, numbers, underscore)"),
 *             @OA\Property(property="email", type="string", example="john@example.com", description="Valid email address"),
 *             @OA\Property(property="password", type="string", example="Password123", description="Password (min 8 chars, uppercase, lowercase, number)"),
 *             @OA\Property(property="dob", type="string", example="1990-01-01", description="Date of birth (must be 18+)"),
 *             @OA\Property(property="referral", type="string", example="social", description="How user found us (optional)"),
 *             @OA\Property(property="bio", type="string", example="I love casino games", description="User bio (optional)")
 *         )
 *     ),
 *     @OA\Response(response=200, description="User registered successfully"),
 *     @OA\Response(response=400, description="Validation error"),
 *     @OA\Response(response=500, description="Internal server error")
 * )
 */
Flight::route('POST /register', function () {
    $data = json_decode(Flight::request()->getBody(), true);
    
    if (!is_array($data)) {
        Flight::halt(400, 'Invalid request payload');
    }

    $response = Flight::auth_service()->register($data);
    
    if ($response['success']) {
        Flight::json([
            'message' => 'User registered successfully',
            'data' => $response['data']
        ]);
    } else {
        Flight::json([
            'error' => $response['error']
        ], 400);
    }
});

   /**
    * @OA\Post(
    *      path="/auth/login",
    *      tags={"auth"},
    *      summary="Login to system using email and password",
    *      @OA\Response(
    *           response=200,
    *           description="Student data and JWT"
    *      ),
    *      @OA\RequestBody(
    *          description="Credentials",
    *          @OA\JsonContent(
    *              required={"email","password"},
    *              @OA\Property(property="email", type="string", example="ima@gmail.com", description="Student email address"),
    *              @OA\Property(property="password", type="string", example="ima", description="Student password")
    *          )
    *      )
    * )
    */

   Flight::route('POST /login', function() {
    $data = json_decode(Flight::request()->getBody(), true);

    if (!is_array($data)) {
        Flight::halt(400, 'Invalid request payload');
    }

    $response = Flight::auth_service()->login($data);

    if ($response['success']) {
        Flight::json([
            'message' => 'User logged in successfully',
            'data' => $response['data']
        ]);
    } else {
        Flight::halt(401, $response['error']);
    }
});
});
?>