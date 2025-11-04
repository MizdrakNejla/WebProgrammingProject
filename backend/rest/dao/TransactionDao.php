<?php
require_once 'BaseDao.php';

class TransactionDao extends BaseDao {

    public function __construct() {
        parent::__construct('transactions', 'transaction_id');
    }

    public function record($user_id, $game_id, $amount, $type, $reference_id = null) {
        return $this->insert([
            'user_id'      => $user_id,
            'game_id'      => $game_id,
            'amount'       => $amount,
            'type'         => $type,
            'reference_id' => $reference_id
        ]);
    }

    public function getAll() {
        $stmt = $this->connection->prepare("SELECT * FROM transactions");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($transaction_id) {
        $stmt = $this->connection->prepare(
            "SELECT * FROM transactions WHERE transaction_id = :id"
        );
        $stmt->execute(['id' => $transaction_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function updateTransaction($transaction_id, $fields) {
        return $this->update($transaction_id, $fields);
    }

    public function deleteTransaction($transaction_id) {
        return $this->delete($transaction_id);
    }
}
?>
