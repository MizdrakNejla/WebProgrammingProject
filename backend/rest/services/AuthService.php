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
        if (empty($entity['email']) || empty($entity['password'])) {
            return ['success' => false, 'error' => 'Email and password are required.'];
        }

        $email_exists = $this->authDao->get_user_by_email($entity['email']);
        if ($email_exists) {
            return ['success' => false, 'error' => 'Email already registered.'];
        }

        $entity['password'] = password_hash($entity['password'], PASSWORD_BCRYPT);

        $created = $this->authDao->register($entity);

        if (!$created) {
            return ['success' => false, 'error' => 'Registration failed.'];
        }

        unset($created['password']);

        $userData = [
            'id' => $created['id'] ?? null,
            'email' => $created['email'],
            'username' => $created['name'] ?? $created['username'] ?? $created['email'],
            'role' => $created['role'] ?? 'user'
        ];

        return ['success' => true, 'data' => $userData];
    }

    public function login($entity) {
        if (empty($entity['email']) || empty($entity['password'])) {
            return ['success' => false, 'error' => 'Email and password are required.'];
        }

        $user = $this->authDao->get_user_by_email($entity['email']);
        
        if (!$user || !password_verify($entity['password'], $user['password'])) {
            return ['success' => false, 'error' => 'Invalid username or password.'];
        }

        unset($user['password']);

        if (!isset($user['username']) && isset($user['name'])) {
            $user['username'] = $user['name'];
        }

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
                'email' => $email,
                'username' => $username,
                'role' => $role
            ]
        ];
    }
}