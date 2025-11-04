<?php
require_once 'BaseDao.php';

class MessageDao extends BaseDao {

    public function __construct() {
        parent::__construct('messages', 'message_id');
    }

    public function send($sender_id, $receiver_id, $content) {
        return $this->insert([
            'sender_id'   => $sender_id,
            'receiver_id' => $receiver_id,
            'content'     => $content
        ]);
    }

    public function getAll() {
        $stmt = $this->connection->prepare("SELECT * FROM messages");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($message_id) {
        $stmt = $this->connection->prepare("SELECT * FROM messages WHERE message_id = :id");
        $stmt->execute(['id' => $message_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function updateMessage($message_id, $newContent) {
        $stmt = $this->connection->prepare("
            UPDATE messages SET content = :content WHERE message_id = :id
        ");
        return $stmt->execute(['content' => $newContent, 'id' => $message_id]);
    }

    public function deleteMessage($message_id) {
        $stmt = $this->connection->prepare("DELETE FROM messages WHERE message_id = :id");
        return $stmt->execute(['id' => $message_id]);
    }
}
?>
