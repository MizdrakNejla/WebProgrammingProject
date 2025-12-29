<?php

require_once __DIR__ . '/../dao/AuthDao.php';
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class AuthService {
    private $authDao;

    public function __construct() {
        $this->authDao = new AuthDao();
    }

    public function get_user_by_email($email){
        return $this->authDao->get_user_by_email($email);
    }

    public function register($entity) {
        if (empty($entity['username']) || empty($entity['email']) || empty($entity['password']) || empty($entity['dob'])) {
            return ['success' => false, 'error' => 'Username, email, password and date of birth are required.'];
        }

        if (!filter_var($entity['email'], FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'error' => 'Invalid email format.'];
        }

        $dob = new DateTime($entity['dob']);
        $today = new DateTime();
        $age = $today->diff($dob)->y;
        if ($age < 18) {
            return ['success' => false, 'error' => 'You must be at least 18 years old.'];
        }

        $email_exists = $this->authDao->get_user_by_email($entity['email']);
        if ($email_exists) {
            return ['success' => false, 'error' => 'Email already registered.'];
        }

        $username_exists = $this->authDao->get_user_by_username($entity['username']);
        if ($username_exists) {
            return ['success' => false, 'error' => 'Username already taken.'];
        }

        $entity['password'] = password_hash($entity['password'], PASSWORD_BCRYPT);

        $created = $this->authDao->register($entity);

        if (!$created) {
            return ['success' => false, 'error' => 'Registration failed.'];
        }

        $userId = $created['user_id'];
        $username = $created['username'];
        $email = $created['email'];
        $role = $created['role'] ?? 'user';

        $jwt_payload = [
            'user' => [
                'user_id' => $userId,
                'username' => $username,
                'email' => $email,
                'role' => $role
            ],
            'iat' => time(),
            'exp' => time() + (60 * 60 * 24)
        ];

        $token = JWT::encode(
            $jwt_payload,
            Config::JWT_SECRET(),
            'HS256'
        );

        return [
            'success' => true, 
            'data' => [
                'token' => $token,
                'id' => $userId,
                'user_id' => $userId,
                'email' => $email,
                'username' => $username,
                'role' => $role
            ]
        ];
    }

    public function login($entity) {
        if (empty($entity['email']) || empty($entity['password'])) {
            return ['success' => false, 'error' => 'Email and password are required.'];
        }

        $user = $this->authDao->get_user_by_email($entity['email']);
        
        if (!$user || !password_verify($entity['password'], $user['password'])) {
            return ['success' => false, 'error' => 'Invalid email or password.'];
        }

        unset($user['password']);

        $userId = $user['user_id'];
        $username = $user['username'] ?? $user['email'];
        $email = $user['email'];
        $role = $user['role'] ?? 'user';

        $jwt_payload = [
            'user' => [
                'user_id' => $userId,
                'username' => $username,
                'email' => $email,
                'role' => $role
            ],
            'iat' => time(),
            'exp' => time() + (60 * 60 * 24)
        ];

        $token = JWT::encode(
            $jwt_payload,
            Config::JWT_SECRET(),
            'HS256'
        );

        return [
            'success' => true, 
            'data' => [
                'token' => $token,
                'id' => $userId,
                'user_id' => $userId,
                'email' => $email,
                'username' => $username,
                'role' => $role
            ]
        ];
    }
}