<?php
namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use PDO;
use \Exception;

class TransactionController
{
    private $db;

    // Внедряем PDO через конструктор Slim 4
    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * 1. Метод проведения покупки товара (ACID транзакция)
     */
    public function purchase(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        
        $buyerId   = $data['buyer_id'] ?? null;
        $sellerId  = $data['seller_id'] ?? null;
        $advertId  = $data['advert_id'] ?? null;
        $amount    = $data['amount'] ?? null;

        if (!$buyerId || !$sellerId || !$amount || $amount <= 0 || !$advertId) {
            $response->getBody()->write(json_encode([
                'success' => false, 
                'error' => 'Неверные параметры запроса сделки'
            ]));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
        }

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("SELECT balance FROM user_balances WHERE user_id = ? FOR UPDATE");
            $stmt->execute([$buyerId]);
            $buyerBalance = $stmt->fetchColumn();

            if ($buyerBalance === false) {
                throw new \Exception("Кошелек покупателя не найден в системе");
            }

            if ($buyerBalance < $amount) {
                throw new \Exception("Недостаточно средств на балансе для совершения сделки");
            }

            $stmt = $this->db->prepare("UPDATE user_balances SET balance = balance - ? WHERE user_id = ?");
            $stmt->execute([$amount, $buyerId]);

            $stmt = $this->db->prepare("
                INSERT INTO user_balances (user_id, balance) 
                VALUES (?, ?) 
                ON DUPLICATE KEY UPDATE balance = balance + ?
            ");
            $stmt->execute([$sellerId, $amount, $amount]);

            $stmt = $this->db->prepare("
                INSERT INTO bank_transactions (sender_id, receiver_id, advert_id, amount, status) 
                VALUES (?, ?, ?, ?, 'completed')
            ");
            $stmt->execute([$buyerId, $sellerId, $advertId, $amount]);

            $stmt = $this->db->prepare("UPDATE adverts SET status = 'archived' WHERE id = ?");
            $stmt->execute([$advertId]);

            $this->db->commit();

            $response->getBody()->write(json_encode([
                'success' => true, 
                'message' => 'Транзакция успешно завершена, товар передан в архив'
            ]));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);

        } catch (\Exception $e) {
            $this->db->rollBack();

            try {
                $stmt = $this->db->prepare("
                    INSERT INTO bank_transactions (sender_id, receiver_id, advert_id, amount, status) 
                    VALUES (?, ?, ?, ?, 'failed')
                ");
                $stmt->execute([$buyerId, $sellerId, $advertId, $amount]);
            } catch (\Exception $ignored) {}

            $response->getBody()->write(json_encode([
                'success' => false, 
                'error' => 'Критический сбой транзакции: ' . $e->getMessage()
            ]));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
        }
    }

    /**
     * 2. Получение списка купленных объявлений пользователя
     */
  public function myPurchases(Request $request, Response $response): Response
    {
        $queryParams = $request->getQueryParams();
        $userId = $queryParams['user_id'] ?? null;

        if (!$userId) {
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => 'Идентификатор пользователя не указан'
            ]));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
        }

        try {
            // 🔥 Оставили только 100% существующие колонки, убрали description
            $stmt = $this->db->prepare("
                SELECT 
                    t.id as transaction_id,
                    t.sender_id,
                    t.amount as paid_amount,
                    t.created_at as purchase_date,
                    a.id as advert_id,
                    COALESCE(a.title, 'Пополнение баланса (Карта)') as title
                FROM bank_transactions t
                LEFT JOIN adverts a ON t.advert_id = a.id
                WHERE (t.sender_id = ? OR (t.sender_id IS NULL AND t.receiver_id = ?))
                ORDER BY t.created_at DESC
            ");
            
            $stmt->execute([$userId, $userId]);
            $purchases = $stmt->fetchAll();

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $purchases
            ]));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);

        } catch (\Exception $e) {
            // Если ошибка останется, поменяй 500 на 400, чтобы браузер не ругался CORS-ом
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => 'Ошибка SQL: ' . $e->getMessage()
            ]));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
        }
    }
    /**
     * 3. Симуляция пополнения баланса кошелька с карты
     */
    public function deposit(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        
        $userId     = $data['user_id'] ?? null;
        $amount     = $data['amount'] ?? null;
        $cardNumber = $data['card_number'] ?? null; 

        if (!$userId || !$amount || $amount <= 0) {
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => 'Некорректная сумма или ID пользователя'
            ]));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
        }

        try {
            $this->db->beginTransaction();

            $maskedCard = $cardNumber ? 'Карта **** ' . substr($cardNumber, -4) : 'Банковский перевод';

            $stmt = $this->db->prepare("
                INSERT INTO user_balances (user_id, balance) 
                VALUES (?, ?) 
                ON DUPLICATE KEY UPDATE balance = balance + ?
            ");
            $stmt->execute([$userId, $amount, $amount]);

            $stmt = $this->db->prepare("
                INSERT INTO bank_transactions (sender_id, receiver_id, advert_id, amount, status) 
                VALUES (NULL, ?, NULL, ?, 'completed')
            ");
            $stmt->execute([$userId, $amount]);

            $this->db->commit();

            $response->getBody()->write(json_encode([
                'success' => true,
                'message' => "Баланс успешно пополнен на {$amount} ₸ через {$maskedCard}"
            ]));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);

        } catch (\Exception $e) {
            $this->db->rollBack();
            
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => 'Ошибка при обработке платежа: ' . $e->getMessage()
            ]));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }

    /**
     * 4. Получение текущего остатка на балансе пользователя
     */
    public function getBalance(Request $request, Response $response): Response
    {
        $queryParams = $request->getQueryParams();
        $userId = $queryParams['user_id'] ?? null;

        if (!$userId) {
            $response->getBody()->write(json_encode(['balance' => 0.00]));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
        }

        try {
            $stmt = $this->db->prepare("SELECT balance FROM user_balances WHERE user_id = ?");
            $stmt->execute([$userId]);
            $balance = $stmt->fetchColumn();

            if ($balance === false) {
                $balance = 0.00;
            }

            $response->getBody()->write(json_encode([
                'success' => true,
                'balance' => (float)$balance
            ]));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);

        } catch (\Exception $e) {
            $response->getBody()->write(json_encode(['error' => $e->getMessage()]));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }
}