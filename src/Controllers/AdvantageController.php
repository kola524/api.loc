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
     * GET /adverts - Список объявлений с фильтрами и поиском (C5)
     */
    public function list(Request $request, Response $response): Response
    {
        $params = $request->getQueryParams();
        $search = $params['query'] ?? null;
        $categoryId = $params['category_id'] ?? null;
        $minPrice = $params['min_price'] ?? null;
        $maxPrice = $params['max_price'] ?? null;

        // ВАЖНО: u.name соответствует твоей структуре БД
        $sql = "SELECT a.*, c.name as category_name, u.name as author_name 
                FROM adverts a
                JOIN categories c ON a.category_id = c.id
                JOIN users u ON a.user_id = u.id
                WHERE a.status = 'published'";

        $conditions = [];
        $bindParams = [];

        if ($categoryId) {
            $conditions[] = "a.category_id = ?";
            $bindParams[] = $categoryId;
        }

        if ($minPrice !== null) {
            $conditions[] = "a.price >= ?";
            $bindParams[] = (int)$minPrice;
        }

        if ($maxPrice !== null) {
            $conditions[] = "a.price <= ?";
            $bindParams[] = (int)$maxPrice;
        }

        // Текстовый поиск по 4 полям (Заголовок, Текст, Категория, Автор)
        if ($search) {
            $conditions[] = "(a.title LIKE ? OR a.text LIKE ? OR c.name LIKE ? OR u.name LIKE ?)";
            $searchTerm = "%$search%";
            $bindParams = array_merge($bindParams, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
        }

        if ($conditions) {
            $sql .= " AND " . implode(" AND ", $conditions);
        }

        $sql .= " ORDER BY a.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($bindParams);
        $adverts = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($adverts as &$adv) {
            $adv['photos'] = json_decode($adv['photos'] ?? '[]');
        }

        $response->getBody()->write(json_encode(['data' => $adverts]));
        return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
    }

    /**
     * POST /adverts - Создание объявления (C5)
     */
    public function create(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        $userId = $request->getAttribute('user_id');

        if (empty($data['title']) || empty($data['text']) || empty($data['price']) || 
            empty($data['category_id']) || empty($data['photos']) || !is_array($data['photos'])) {
            
            $response->getBody()->write(json_encode(['message' => 'Validation error']));
            return $response->withStatus(422)->withHeader('Content-Type', 'application/json');
        }

        if (count($data['photos']) < 1) {
            $response->getBody()->write(json_encode(['message' => 'At least one photo is required']));
            return $response->withStatus(422)->withHeader('Content-Type', 'application/json');
        }

        $stmt = $this->db->prepare("
            INSERT INTO adverts (user_id, category_id, title, text, price, status, photos) 
            VALUES (?, ?, ?, ?, ?, 'draft', ?)
        ");
        
        $stmt->execute([
            $userId,
            $data['category_id'],
            $data['title'],
            $data['text'],
            $data['price'],
            json_encode($data['photos'])
        ]);

        $response->getBody()->write(json_encode([
            'id' => (int)$this->db->lastInsertId(),
            'message' => 'Advert created'
        ]));

        return $response->withStatus(201)->withHeader('Content-Type', 'application/json');
    }

    /**
     * GET /adverts/{id} - Детальный просмотр (C5)
     */
    public function get(Request $request, Response $response, array $args): Response
    {
        $id = $args['id'];
        
        // Здесь тоже исправил u.full_name на u.name
        $stmt = $this->db->prepare("
            SELECT a.*, c.name as category_name, u.name as author_name 
            FROM adverts a
            JOIN categories c ON a.category_id = c.id
            JOIN users u ON a.user_id = u.id
            WHERE a.id = ?
        ");
        $stmt->execute([$id]);
        $advert = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$advert) {
            $response->getBody()->write(json_encode(['message' => 'Not found']));
            return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
        }

        $advert['photos'] = json_decode($advert['photos'] ?? '[]');

        $response->getBody()->write(json_encode($advert));
        return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
    }
}