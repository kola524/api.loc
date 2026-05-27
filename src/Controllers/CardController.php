<?php
namespace App\Controllers;

use PDO;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class CardController {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    // GET /user-cards — Получить сохраненные карты пользователя
    public function getCards(Request $request, Response $response): Response {
        // 🔍 Проверяем все возможные варианты ключей, которые мог записать AuthMiddleware
        $userId = $request->getAttribute('userId') 
               ?? $request->getAttribute('user_id') 
               ?? $request->getAttribute('id');

        // Если мидлвар сохраняет объект или массив пользователя целиком (например, 'user')
        $userAttribute = $request->getAttribute('user');
        if (!$userId && $userAttribute) {
            if (is_array($userAttribute) && isset($userAttribute['id'])) {
                $userId = $userAttribute['id'];
            } elseif (is_object($userAttribute) && isset($userAttribute->id)) {
                $userId = $userAttribute->id;
            }
        }

        // Если ID пользователя всё ещё пустой — выводим диагностику
        if (!$userId) {
            $allAttributes = $request->getAttributes();
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => 'Пользователь не авторизован',
                'debug' => [
                    'message' => 'Контроллер не нашёл ID пользователя в атрибутах запроса.',
                    'available_attributes' => array_keys($allAttributes), // Показывает, какие ключи реально создал мидлвар
                    'auth_header_received' => substr($request->getHeaderLine('Authorization'), 0, 15) . '...'
                ]
            ], JSON_UNESCAPED_UNICODE));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(401);
        }

        try {
            $sql = "SELECT id, card_mask, card_holder, expiration_date, is_default 
                    FROM user_cards 
                    WHERE user_id = :user_id 
                    ORDER BY is_default DESC, id DESC";
                    
            $stmt = $this->db->prepare($sql);
            $stmt->execute(['user_id' => $userId]);
            $cards = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            
            $response->getBody()->write(json_encode($cards, JSON_UNESCAPED_UNICODE));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);

        } catch (\PDOException $e) {
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => 'Ошибка базы данных при чтении: ' . $e->getMessage()
            ], JSON_UNESCAPED_UNICODE));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }

    // POST /user-cards — Привязать (сохранить) новую карту
    public function saveCard(Request $request, Response $response): Response {
        $userId = $request->getAttribute('userId') 
               ?? $request->getAttribute('user_id') 
               ?? $request->getAttribute('id');

        $userAttribute = $request->getAttribute('user');
        if (!$userId && $userAttribute) {
            if (is_array($userAttribute) && isset($userAttribute['id'])) {
                $userId = $userAttribute['id'];
            } elseif (is_object($userAttribute) && isset($userAttribute->id)) {
                $userId = $userAttribute->id;
            }
        }

        $body = $request->getParsedBody();

        if (!$userId) {
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => 'Пользователь не авторизован'
            ], JSON_UNESCAPED_UNICODE));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(401);
        }

        if (empty($body['card_number']) || empty($body['card_holder']) || empty($body['expiration_date'])) {
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => 'Переданы некорректные или пустые данные карты'
            ], JSON_UNESCAPED_UNICODE));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
        }

        $cleanNumber = preg_replace('/\D/', '', $body['card_number']); 
        if (strlen($cleanNumber) < 16) {
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => 'Неверная длина номера карты (должно быть 16 цифр)'
            ], JSON_UNESCAPED_UNICODE));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
        }
        
        $cardMask = substr($cleanNumber, 0, 4) . ' ' . substr($cleanNumber, 4, 2) . '** **** ' . substr($cleanNumber, -4);
        $gatewayToken = 'tok_mock_' . bin2hex(random_bytes(16));

        try {
            $sql = "INSERT INTO user_cards (user_id, card_mask, card_holder, expiration_date, gateway_token, is_default) 
                    VALUES (:user_id, :card_mask, :card_holder, :expiration_date, :gateway_token, :is_default)";
                    
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                'user_id'         => (int)$userId,
                'card_mask'       => $cardMask,
                'card_holder'     => trim($body['card_holder']),
                'expiration_date' => trim($body['expiration_date']),
                'gateway_token'   => $gatewayToken,
                'is_default'      => isset($body['is_default']) ? (int)$body['is_default'] : 0
            ]);

            $response->getBody()->write(json_encode([
                'success' => true, 
                'message' => 'Карта успешно сохранена в вашей учетной записи'
            ], JSON_UNESCAPED_UNICODE));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(201);

        } catch (\PDOException $e) {
            $response->getBody()->write(json_encode([
                'success' => false, 
                'error' => 'Ошибка записи в БД: ' . $e->getMessage()
            ], JSON_UNESCAPED_UNICODE));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }
}