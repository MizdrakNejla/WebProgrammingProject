<?php
require_once 'BaseDao.php';

class GameHistoryDao extends BaseDao {
    public function __construct() {
        parent::__construct('game_history', 'history_id');
    }

    public function record($user_id, $game_id, $bet_amount, $win_amount = null, $result = null, $session_id = null) {
        $data = [
            'user_id'    => $user_id,
            'game_id'    => $game_id,
            'bet_amount' => $bet_amount,
            'win_amount' => $win_amount,
            'result'     => $result,
            'session_id' => $session_id
        ];
        return $this->insert($data);
    }

    public function getByUser($user_id, $limit = null) {
        $sql = "SELECT * FROM {$this->table} WHERE user_id = :uid ORDER BY created_at DESC";
        if ($limit) {
            $sql .= " LIMIT " . (int)$limit;
        }
        $stmt = $this->connection->prepare($sql);
        $stmt->execute(['uid' => $user_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($history_id) {
        $stmt = $this->connection->prepare("SELECT * FROM {$this->table} WHERE history_id = :hid");
        $stmt->execute(['hid' => $history_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function updateResult($history_id, $fields) {
        return $this->update($history_id, $fields);
    }

    public function getRecent($limit = 20) {
        $stmt = $this->connection->prepare("
            SELECT * FROM {$this->table} ORDER BY created_at DESC LIMIT :lim
        ");
        $stmt->bindValue(':lim', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function deleteHistory($history_id) {
        return $this->delete($history_id);
    }
}
?>
