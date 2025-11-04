<?php
require_once 'BaseDao.php';

class GameDao extends BaseDao {

    public function __construct() {
        parent::__construct('games', 'game_id');
    }

    public function getActiveGames() {
        $stmt = $this->connection->prepare("SELECT * FROM games WHERE is_active = 1");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getAllGames() {
        $stmt = $this->connection->prepare("SELECT * FROM games");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getGameById($game_id) {
        $stmt = $this->connection->prepare("SELECT * FROM games WHERE game_id = :game_id");
        $stmt->bindParam(':game_id', $game_id);
        $stmt->execute();
        return $stmt->fetch();
    }

    public function createGame($game) {
        $stmt = $this->connection->prepare("
            INSERT INTO games (name, description, release_date, is_active) 
            VALUES (:name, :description, :release_date, :is_active)
        ");
        $stmt->execute([
            ':name' => $game['name'],
            ':description' => $game['description'] ?? null,
            ':release_date' => $game['release_date'] ?? null,
            ':is_active' => $game['is_active'] ?? 1
        ]);
        return $this->connection->lastInsertId();
    }

    public function updateGame($game_id, $game) {
        $stmt = $this->connection->prepare("
            UPDATE games SET 
                name = :name,
                description = :description,
                release_date = :release_date,
                is_active = :is_active
            WHERE game_id = :game_id
        ");
        return $stmt->execute([
            ':name' => $game['name'],
            ':description' => $game['description'],
            ':release_date' => $game['release_date'],
            ':is_active' => $game['is_active'],
            ':game_id' => $game_id
        ]);
    }

    public function deleteGame($game_id) {
        $stmt = $this->connection->prepare("DELETE FROM games WHERE game_id = :game_id");
        $stmt->bindParam(':game_id', $game_id);
        return $stmt->execute();
    }
}
?>
