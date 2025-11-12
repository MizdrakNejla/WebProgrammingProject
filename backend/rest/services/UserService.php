<?php
require_once __DIR__ . '/../dao/UserDao.php';

class UserService
{
    private $userDao;

    public function __construct()
    {
        $this->userDao = new UserDao();
    }

    public function createUser($username, $email, $password)
    {
        if (empty($username) || empty($email) || empty($password)) {
            throw new Exception('All fields are required');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Invalid email format');
        }
        if (strlen($password) < 6) {
            throw new Exception('Password must be at least 6 characters');
        }

        return $this->userDao->createUser($username, $email, $password);
    }

    public function updateBalance($userId, $newBalance)
    {
        if ($newBalance < 0) {
            throw new Exception('Balance cannot be negative');
        }

        return $this->userDao->updateBalance($userId, $newBalance);
    }

    public function getAll()
    {
        return $this->userDao->getAll();
    }

    public function getById($userId)
    {
        return $this->userDao->getById($userId);
    }

    public function getByEmail($email)
    {
        return $this->userDao->getByEmail($email);
    }

    public function updateUser($userId, $data)
    {
        if (isset($data['password'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }

        return $this->userDao->updateUser($userId, $data);
    }

    public function deleteUser($userId)
    {
        return $this->userDao->deleteUser($userId);
    }
}
?>