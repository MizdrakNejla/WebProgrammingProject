<?php
require_once __DIR__ . '/../dao/GameDao.php';

class GameService
{
    private $gameDao;

    public function __construct()
    {
        $this->gameDao = new GameDao();
    }

    public function createGame($gameData)
    {
        if (empty($gameData['name']) || empty($gameData['type'])) {
            throw new Exception('Game name and type are required');
        }
        if ($gameData['min_bet'] >= $gameData['max_bet']) {
            throw new Exception('Max bet must be greater than min bet');
        }
        if ($gameData['min_bet'] < 0) {
            throw new Exception('Min bet cannot be negative');
        }

        return $this->gameDao->createGame($gameData);
    }

    public function updateGame($id, $gameData)
    {
        if (isset($gameData['min_bet']) && isset($gameData['max_bet'])) {
            if ($gameData['min_bet'] >= $gameData['max_bet']) {
                throw new Exception('Max bet must be greater than min bet');
            }
        }

        return $this->gameDao->updateGame($id, $gameData);
    }

    public function getAllGames()
    {
        return $this->gameDao->getAllGames();
    }

    public function getActiveGames()
    {
        return $this->gameDao->getActiveGames();
    }

    public function getGameById($id)
    {
        return $this->gameDao->getGameById($id);
    }

    public function deleteGame($id)
    {
        return $this->gameDao->deleteGame($id);
    }
}
?>