<?php

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use PDO;

class AdvertController
{
    private $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * POST /adverts — Создание объявления
     */
    public function create(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        $userId = $request->getAttribute('user_id'); // Получаем из AuthMiddleware

        if (empty($data['title']) || empty($data['text']) || empty($data['price']) || 
            empty($data['category_id']) || empty($data['photos']) || !is_array($data['photos'])) {
            
            $response->getBody()->write(json_encode(['error' => 'The request body is not valid']));
            return $response->withStatus(422)->withHeader('Content-Type', 'application/json');
        }

        if (count($data['photos']) < 1) {
            $response->getBody()->write(json_encode(['error' => 'At least one photo is required']));
            return $response->withStatus(422)->withHeader('Content-Type', 'application/json');
        }

        $stmt = $this->db->prepare("
            INSERT INTO adverts (user_id, category_id, title, text, price, status, photos, created_at, updated_at) 
            VALUES (?, ?, ?, ?, ?, 'draft', ?, NOW(), NOW())
        ");
        
        $stmt->execute([
            $userId, $data['category_id'], $data['title'], $data['text'], $data['price'], json_encode($data['photos'])
        ]);

        $response->getBody()->write(json_encode([
            'id' => (int)$this->db->lastInsertId(),
            'message' => 'Advert created successfully'
        ]));

        return $response->withStatus(201)->withHeader('Content-Type', 'application/json');
    }

    /**
     * GET /adverts — Список опубликованных объявлений
     */
   public function list(Request $request, Response $response): Response
{
    $params = $request->getQueryParams();
    $sql = "SELECT a.*, c.name as category_name, u.name as author_name, s.service_type
            FROM adverts a
            JOIN categories c ON a.category_id = c.id
            JOIN users u ON a.user_id = u.id
            LEFT JOIN advantage_services s ON a.id = s.advert_id AND s.expires_at > NOW()
            WHERE a.status = 'published'";

    $where = [];
    $values = [];

    // Динамические фильтры
    if (!empty($params['category_id'])) { $where[] = "a.category_id = ?"; $values[] = $params['category_id']; }
    if (!empty($params['min_price']))   { $where[] = "a.price >= ?";      $values[] = $params['min_price']; }
    if (!empty($params['max_price']))   { $where[] = "a.price <= ?";      $values[] = $params['max_price']; }
    if (!empty($params['query']))       { $where[] = "a.title LIKE ?";    $values[] = "%{$params['query']}%"; }

    if ($where) $sql .= " AND " . implode(" AND ", $where);

    $sql .= " ORDER BY (s.service_type = 'top') DESC, (s.service_type = 'vip') DESC, a.created_at DESC";

    $stmt = $this->db->prepare($sql);
    $stmt->execute($values);
    
    $result = array_map(fn($adv) => [
        'id' => (int)$adv['id'],
        'title' => $adv['title'],
        'price' => (int)$adv['price'],
        'category' => $adv['category_name'],
        'author' => ['id' => (int)$adv['user_id'], 'name' => $adv['author_name']],
        'photos' => json_decode($adv['photos'] ?? '[]'),
        'service' => $adv['service_type']
    ], $stmt->fetchAll(PDO::FETCH_ASSOC));

    $response->getBody()->write(json_encode($result));
    return $response->withHeader('Content-Type', 'application/json');
}

    /**
     * PATCH /adverts/{id}/status — Метод, который исправляет твою ошибку
     */
    public function updateStatus(Request $request, Response $response, array $args): Response
    {
        $id = $args['id'];
        $data = $request->getParsedBody();
        $newStatus = $data['status'] ?? null;

        $allowedStatuses = ['draft', 'moderation', 'declined', 'published', 'archived'];

        if (!$newStatus || !in_array($newStatus, $allowedStatuses)) {
            $response->getBody()->write(json_encode(['error' => 'Invalid status']));
            return $response->withStatus(422)->withHeader('Content-Type', 'application/json');
        }

        // Проверка на существование
        $check = $this->db->prepare("SELECT id FROM adverts WHERE id = ?");
        $check->execute([$id]);
        if (!$check->fetch()) {
            $response->getBody()->write(json_encode(['error' => 'Advert not found']));
            return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
        }

        $stmt = $this->db->prepare("UPDATE adverts SET status = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$newStatus, $id]);

        $response->getBody()->write(json_encode([
            'message' => 'Status updated successfully',
            'status' => $newStatus
        ]));
        
        return $response->withHeader('Content-Type', 'application/json');
    }
}