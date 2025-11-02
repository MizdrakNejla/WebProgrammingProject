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
        return $this->userDao->createUser($username, $email, $password);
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

    public function updateBalance($userId, $newBalance)
    {
        return $this->userDao->updateBalance($userId, $newBalance);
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
