<?php
require_once __DIR__ . '/../dao/GameHistoryDao.php';

class GameHistoryService
{
    private $gameHistoryDao;

    public function __construct()
    {
        $this->gameHistoryDao = new GameHistoryDao();
    }

    public function record($userId, $gameId, $betAmount, $winAmount = null, $result = null, $sessionId = null)
    {
        return $this->gameHistoryDao->record($userId, $gameId, $betAmount, $winAmount, $result, $sessionId);
    }

    public function getByUser($userId, $limit = null)
    {
        return $this->gameHistoryDao->getByUser($userId, $limit);
    }

    public function getById($historyId)
    {
        return $this->gameHistoryDao->getById($historyId);
    }

    public function getRecent($limit = 20)
    {
        return $this->gameHistoryDao->getRecent($limit);
    }

    public function updateResult($historyId, $fields)
    {
        return $this->gameHistoryDao->updateResult($historyId, $fields);
    }

    public function deleteHistory($historyId)
    {
        return $this->gameHistoryDao->deleteHistory($historyId);
    }
}
?>
