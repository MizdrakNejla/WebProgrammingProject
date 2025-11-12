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
        $validTypes = ['deposit', 'withdrawal', 'bet', 'win'];
        if (!in_array($type, $validTypes)) {
            throw new Exception('Invalid transaction type');
        }
        if ($amount <= 0) {
            throw new Exception('Amount must be positive');
        }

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