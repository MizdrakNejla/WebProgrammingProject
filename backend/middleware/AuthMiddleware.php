<?php
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class AuthMiddleware {
   public function verifyToken($token){
       if(!$token) {
           Flight::halt(401, "Missing authentication header");
       }
           
       try {
           $decoded_token = JWT::decode($token, new Key(Config::JWT_SECRET(), 'HS256'));
           $user = $decoded_token->user;
           $userObj = new stdClass();
           if (isset($user->user_id)) {
               $userObj->id = (int)$user->user_id;
               $userObj->user_id = (int)$user->user_id;
           } elseif (isset($user->id)) {
               $userObj->id = (int)$user->id;
               $userObj->user_id = (int)$user->id;
           }
           if (isset($user->username)) {
               $userObj->username = $user->username;
           }
           if (isset($user->email)) {
               $userObj->email = $user->email;
           }
           if (isset($user->role)) {
               $userObj->role = $user->role;
           } else {
               $userObj->role = 'user';
           }
           Flight::set('user', $userObj);
           $checkUser = Flight::get('user');
           error_log("User retrieved from Flight after setting: " . print_r($checkUser, true));
           return TRUE;
       } catch (Exception $e) {
           error_log("JWT Error: " . $e->getMessage());
           Flight::halt(401, "Invalid token: " . $e->getMessage());
       }
   }
   public function authorizeRole($requiredRole) {
       $user = Flight::get('user'); 
       if (!$user) {
           Flight::halt(401, 'User not authenticated');
       }
       if (!isset($user->role)) {
           Flight::halt(403, 'Access denied: role not defined');
       }
       if ($user->role !== $requiredRole) {
           Flight::halt(403, 'Access denied: insufficient privileges');
       }
       return true;
   }
   
   public function authorizeRoles($roles) {
       $user = Flight::get('user');
       if (!$user) {
           Flight::halt(401, 'User not found in session');
       }
       if (!isset($user->role)) {
           Flight::halt(403, 'Access denied: role not defined');
       }
       if (!in_array($user->role, $roles)) {
           Flight::halt(403, 'Forbidden: role not allowed');
       }
   }
   
   function authorizePermission($permission) {
       $user = Flight::get('user');
       if (!$user) {
           Flight::halt(401, 'User not found in session');
       }
       
       $permissions = $user->permissions ?? [];
       if (!in_array($permission, $permissions)) {
           Flight::halt(403, 'Access denied: permission missing');
       }
   }   
}
