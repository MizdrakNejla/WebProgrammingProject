<?php
require_once 'BaseDao.php';

class UserDao extends BaseDao {

    public function __construct() {
        parent::__construct('users', 'user_id');
    }

    public function createUser($username, $email, $passwordPlain) {
        $hashed = password_hash($passwordPlain, PASSWORD_DEFAULT);

        return $this->insert([
            'username' => $username,
            'email'    => $email,
            'password' => $hashed,
            'balance'  => 0.00,
            'role'     => 'user',
            'status'   => 'active'
        ]);
    }

    public function getByEmail($email) {
        $stmt = $this->connection->prepare("SELECT * FROM users WHERE email = :email");
        $stmt->execute(['email' => $email]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getById($user_id) {
        $stmt = $this->connection->prepare("SELECT * FROM users WHERE user_id = :id");
        $stmt->execute(['id' => $user_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getAll() {
        $stmt = $this->connection->query("SELECT * FROM users");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateBalance($user_id, $newBalance) {
        return $this->update($user_id, ['balance' => $newBalance]);
    }

    public function updateUser($user_id, $data) {
        return $this->update($user_id, $data);
    }

    public function deleteUser($user_id) {
        return $this->delete($user_id);
    }
}
?>
