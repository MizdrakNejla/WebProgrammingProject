<?php
require_once __DIR__ . '/BaseDao.php';

class AuthDao extends BaseDao {
    protected $table_name;

    public function __construct() {
        $this->table_name = "users";
        parent::__construct($this->table_name, "user_id"); 
    }

    public function get_user_by_email($email) {
        $query = "SELECT * FROM {$this->table} WHERE email = :email";
        return $this->query_unique($query, ['email' => $email]);
    }

    public function register($entity) {
        $id = $this->insert($entity);
        return $this->getById($id); 
    }
}
