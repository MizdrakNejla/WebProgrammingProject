<?php
require_once __DIR__ . '/../dao/GameDao.php';

class GameService
{
    private $gameDao;

    public function __construct()
    {
        $this->gameDao = new GameDao();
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

    public function createGame($gameData)
    {
        return $this->gameDao->createGame($gameData);
    }

    public function updateGame($id, $gameData)
    {
        return $this->gameDao->updateGame($id, $gameData);
    }

    public function deleteGame($id)
    {
        return $this->gameDao->deleteGame($id);
    }
}
?>
