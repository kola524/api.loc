<?php
namespace App\Domain\Card;

use PDO;

class CardRepository {
    private PDO $connection;

    public function __construct(PDO $connection) {
        $this->connection = $connection;
    }

    // Получить все карты пользователя (маскированные)
    public function findByUserId(int $userId): array {
        $sql = "SELECT id, card_mask, card_holder, expiration_date, is_default 
                FROM user_cards 
                WHERE user_id = :user_id 
                ORDER BY is_default DESC, created_at DESC";
                
        $stmt = $this->connection->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    // Сохранить новую карту
    public function create(array $data): bool {
        $sql = "INSERT INTO user_cards (user_id, card_mask, card_holder, expiration_date, gateway_token, is_default) 
                VALUES (:user_id, :card_mask, :card_holder, :expiration_date, :gateway_token, :is_default)";
                
        $stmt = $this->connection->prepare($sql);
        return $stmt->execute([
            'user_id'         => $data['user_id'],
            'card_mask'       => $data['card_mask'],
            'card_holder'     => $data['card_holder'],
            'expiration_date' => $data['expiration_date'],
            'gateway_token'   => $data['gateway_token'], // Симулируем токен от платежки
            'is_default'      => $data['is_default'] ?? 0
        ]);
    }
}