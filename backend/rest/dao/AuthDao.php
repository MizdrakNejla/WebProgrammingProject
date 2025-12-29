<?php
class AuthDao {
    private $db;

    public function __construct() {
        $this->db = Flight::db();
    }

    public function get_user_by_email($email) {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    public function get_user_by_username($username) {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    public function register($entity) {
        $sql = "INSERT INTO users (username, email, password, dob, referral, bio, role) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->db->prepare($sql);
        
        $referral = $entity['referral'] ?? '';
        $bio = $entity['bio'] ?? '';
        $role = 'user';
        
        $stmt->bind_param(
            "sssssss", 
            $entity['username'],
            $entity['email'],
            $entity['password'],
            $entity['dob'],
            $referral,
            $bio,
            $role
        );
        
        if ($stmt->execute()) {
            $user_id = $stmt->insert_id;
            
            return [
                'user_id' => $user_id,
                'username' => $entity['username'],
                'email' => $entity['email'],
                'dob' => $entity['dob'],
                'referral' => $referral,
                'bio' => $bio,
                'role' => $role,
                'balance' => 0.00
            ];
        }
        
        return false;
    }
}
?>