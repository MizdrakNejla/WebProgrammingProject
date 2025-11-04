<?php
require_once __DIR__ . '/../dao/TransactionDao.php';

class TransactionService
{
    private $transactionDao;

    public function __construct()
    {
        $this->transactionDao = new TransactionDao();
    }

    public function record($userId, $gameId, $amount, $type, $referenceId = null)
    {
        return $this->transactionDao->record($userId, $gameId, $amount, $type, $referenceId);
    }

    public function getAll()
    {
        return $this->transactionDao->getAll();
    }

    public function getById($transactionId)
    {
        return $this->transactionDao->getById($transactionId);
    }

    public function updateTransaction($transactionId, $fields)
    {
        return $this->transactionDao->updateTransaction($transactionId, $fields);
    }

    public function deleteTransaction($transactionId)
    {
        return $this->transactionDao->deleteTransaction($transactionId);
    }
}
?>
