<?php

namespace App\Controllers;

use PDO;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Psr7\UploadedFile;

class AdvertController
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    private function json(Response $res, $data, int $status = 200): Response
    {
        $res->getBody()->write(json_encode($data, JSON_UNESCAPED_UNICODE));
        return $res->withStatus($status)->withHeader('Content-Type', 'application/json');
    }


    // ХЕЛПЕРЫ (Магия форматирования под OpenAPI)


    // Превращает строку из БД в идеальный объект Advert по ТЗ
    private function formatAdvert(array $row): array
    {
        $formatted = [
            'id' => (int) $row['id'],
            'status' => $row['status'],
            'title' => $row['title'],
            'text' => $row['text'],
            'price' => (int) $row['price'],
            'views' => (int) ($row['views_count'] ?? 0),
            // По OpenAPI category_id — это объект Category!
            'category_id' => [
                'id' => (int) $row['category_id'],
                'name' => $row['category_name'] ?? 'Без категории'
            ],
            // По OpenAPI user_id — это объект!
            'user_id' => [
                'id' => (int) $row['user_id'],
                'name' => $row['author_name'] ?? null,
                'phone' => $row['author_phone'] ?? ''
            ],
            'photos' => json_decode($row['photos'] ?? '[]', true) ?: [],

            // 🛠 ИСПРАВЛЕНО: Читаем данные из $row вместо несуществующей $adv
            'latitude' => isset($row['latitude']) && $row['latitude'] !== null ? (float) $row['latitude'] : null,
            'longitude' => isset($row['longitude']) && $row['longitude'] !== null ? (float) $row['longitude'] : null,
            'address' => $row['address'] ?? null,
            
            'created_at' => date('d.m.Y', strtotime($row['created_at'])) // Формат "20.07.2025"
        ];

        // Оставляем данные для React таймеров
        if (array_key_exists('top_expires', $row))
            $formatted['top_expires'] = $row['top_expires'];
        if (array_key_exists('vip_expires', $row))
            $formatted['vip_expires'] = $row['vip_expires'];

        return $formatted;
    }

    // Универсальный запрос с нужными джоинами
   private function getAdvertWithJoins(int $id)
    {
        $sql = "SELECT a.*, 
                       a.latitude, a.longitude, a.address,
                       u.name as author_name, u.phone as author_phone, c.name as category_name,
                       (SELECT COUNT(*) FROM views WHERE advert_id = a.id) as views_count,
                       (SELECT MAX(expires_at) FROM advantage_services WHERE advert_id = a.id AND service_type = 'top' AND expires_at > NOW()) as top_expires,
                       (SELECT MAX(expires_at) FROM advantage_services WHERE advert_id = a.id AND service_type = 'vip' AND expires_at > NOW()) as vip_expires
                FROM adverts a
                LEFT JOIN users u ON a.user_id = u.id
                LEFT JOIN categories c ON a.category_id = c.id
                WHERE a.id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }


    // 1. СОЗДАНИЕ (POST /adverts)

    public function create(Request $req, Response $res): Response
    {
        $user = $req->getAttribute('user');
        if (!$user)
            return $this->json($res, ['error' => 'Unauthorized'], 401);

        $data = (array) ($req->getParsedBody() ?? $_POST);
        // В OpenAPI поле называется photos[]
        $files = $req->getUploadedFiles()['photos'] ?? ($req->getUploadedFiles()['photo'] ?? []);

        if (empty($data['title']) || empty($data['text']) || empty($data['price']) || empty($data['category_id'])) {
            return $this->json($res, ['error' => 'Validation error'], 422);
        }

        $photos = [];
        foreach ((is_array($files) ? $files : [$files]) as $p) {
            if ($p instanceof UploadedFile && $p->getError() === UPLOAD_ERR_OK) {
                $name = uniqid('adv_') . '.' . pathinfo($p->getClientFilename(), PATHINFO_EXTENSION);
                $p->moveTo(__DIR__ . '/../../public/uploads/' . $name);
                $photos[] = '/uploads/' . $name;
            }
        }

        if (empty($photos))
            return $this->json($res, ['error' => 'Validation error: photos required'], 422);

        // 🛠 ИСПРАВЛЕНИЕ: Добавляем гео-поля в SQL-запрос
        $sql = "INSERT INTO adverts (user_id, category_id, title, text, price, status, photos, latitude, longitude, address, created_at) 
                VALUES (?, ?, ?, ?, ?, 'draft', ?, ?, ?, ?, NOW())";

        $this->db->prepare($sql)->execute([
            $user['id'],
            $data['category_id'],
            $data['title'],
            $data['text'],
            $data['price'],
            json_encode($photos),
            // 🛠 ИСПРАВЛЕНИЕ: Передаем значения с фронтенда в биндинг (если их нет, пишем null)
            $data['latitude'] ?? null,
            $data['longitude'] ?? null,
            $data['address'] ?? null
        ]);

        $newId = $this->db->lastInsertId();
        // Возвращаем объект Advert по ТЗ
        return $this->json($res, $this->formatAdvert($this->getAdvertWithJoins($newId)), 200);
    }

    // ==========================================
    // 2. СПИСОК С ФИЛЬТРАМИ (GET /adverts)


    public function list(Request $req, Response $res): Response
    {
        try {
            $p = $req->getQueryParams();
            $finalList = [];
            $excludeIds = [0]; // Защита от пустого массива в IN()

            // Функция сборки фильтров (учитывает поблажки для VIP)
            $getFilters = function ($isVip = false) use ($p) {
                $where = ["a.status = 'published'"];
                $data = [];

                // VIP игнорирует текстовый поиск по ТЗ
                if (!$isVip && !empty($p['query'])) {
                    $q = "%" . $p['query'] . "%";
                    $where[] = "(a.title LIKE ? OR a.text LIKE ? OR c.name LIKE ? OR u.name LIKE ?)";
                    array_push($data, $q, $q, $q, $q);
                }
                if (!empty($p['category_id'])) {
                    $where[] = "a.category_id = ?";
                    $data[] = $p['category_id'];
                }

                // У VIP допуск в цене +-100 по ТЗ
                $tolerance = $isVip ? 100 : 0;
                if (isset($p['price_from']) && $p['price_from'] !== '') {
                    $where[] = "a.price >= ?";
                    $data[] = (int) $p['price_from'] - $tolerance;
                }
                if (isset($p['price_to']) && $p['price_to'] !== '') {
                    $where[] = "a.price <= ?";
                    $data[] = (int) $p['price_to'] + $tolerance;
                }
                return [$where, $data];
            };

            $baseSelect = "SELECT a.*, c.name as category_name, u.name as author_name, u.phone as author_phone,
                           (SELECT COUNT(*) FROM views WHERE advert_id = a.id) as views_count
                           FROM adverts a 
                           LEFT JOIN categories c ON a.category_id = c.id 
                           LEFT JOIN users u ON a.user_id = u.id";

            // === СЛОЙ 1: TOP ===
            list($topWhere, $topData) = $getFilters();
            $topWhere[] = "a.id IN (SELECT advert_id FROM advantage_services WHERE service_type = 'top' AND expires_at > NOW())";
            $topSql = $baseSelect . " WHERE " . implode(" AND ", $topWhere) . " 
                      ORDER BY (SELECT MAX(activated_at) FROM advantage_services WHERE advert_id = a.id AND service_type = 'top') DESC LIMIT 1";

            $stmt = $this->db->prepare($topSql);
            $stmt->execute($topData);
            if ($top = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $top['is_top'] = true; // Метка для React
                $finalList[] = $top;
                $excludeIds[] = $top['id'];
            }

            // === СЛОЙ 2: VIP ===
            list($vipWhere, $vipData) = $getFilters(true); // true = игнор текста, допуск цены
            $vipWhere[] = "a.id IN (SELECT advert_id FROM advantage_services WHERE service_type = 'vip' AND expires_at > NOW())";
            $vipWhere[] = "a.id NOT IN (" . implode(',', $excludeIds) . ")";
            $vipSql = $baseSelect . " WHERE " . implode(" AND ", $vipWhere) . " ORDER BY RAND() LIMIT 3";

            $stmt = $this->db->prepare($vipSql);
            $stmt->execute($vipData);
            $vips = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($vips as $vip) {
                $vip['is_vip'] = true; // Метка для React
                $finalList[] = $vip;
                $excludeIds[] = $vip['id'];
            }

            // === СЛОЙ 3: ОБЫЧНЫЕ ===
            list($regWhere, $regData) = $getFilters();
            $regWhere[] = "a.id NOT IN (" . implode(',', $excludeIds) . ")";

            $sortBy = ($p['sort_by'] ?? '') === 'price' ? 'price' : 'created_at';
            $sortDir = strtolower($p['sort'] ?? '') === 'asc' ? 'ASC' : 'DESC';

            // Безопасная пагинация OpenAPI без Warning'ов
            $page = max(1, (int) ($p['page'] ?? 1));
            $reqPerPage = (int) ($p['per_page'] ?? 10);
            $perPage = in_array($reqPerPage, [10, 20, 30]) ? $reqPerPage : 10;
            $offset = ($page - 1) * $perPage;

            $regSql = $baseSelect . " WHERE " . implode(" AND ", $regWhere) . " ORDER BY a.$sortBy $sortDir LIMIT $perPage OFFSET $offset";

            $stmt = $this->db->prepare($regSql);
            $stmt->execute($regData);
            $regulars = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($regulars as $reg) {
                $finalList[] = $reg;
            }

            // Форматируем всё под OpenAPI и оставляем метки для фронта
            $formattedList = array_map(function ($row) {
                $formatted = $this->formatAdvert($row);
                if (isset($row['is_top']))
                    $formatted['is_top'] = true;
                if (isset($row['is_vip']))
                    $formatted['is_vip'] = true;
                return $formatted;
            }, $finalList);

            return $this->json($res, $formattedList);

        } catch (\PDOException $e) {
            return $this->json($res, ['error' => 'Ошибка SQL: ' . $e->getMessage()], 500);
        }
    }
public function get(Request $req, Response $res, $args): Response
    {
        $id = (int) $args['id'];
        $uid = is_array($u = $req->getAttribute('user')) ? ($u['id'] ?? null) : ($u->id ?? null);

        if ($uid) {
            try {
                $this->db->prepare("INSERT INTO views (user_id, advert_id, viewed_at) VALUES (?, ?, NOW()) ON DUPLICATE KEY UPDATE viewed_at = NOW()")->execute([(int) $uid, $id]);
            } catch (\Exception $e) {
                // Игнорируем ошибки записи просмотров, чтобы не ломать выдачу объявления
            }
        }

        // Вытягиваем объявление из БД
        $adv = $this->getAdvertWithJoins($id);
        if (!$adv) {
            return $this->json($res, ['error' => 'The requested advert doesn\'t exist'], 404);
        }

        // Отдаем отформатированный JSON (поля гео уже внутри благодаря твоим правкам в formatAdvert)
        return $this->json($res, $this->formatAdvert($adv));
    }


    // 4. ОБНОВЛЕНИЕ (PATCH /adverts/{id})

    public function update(Request $req, Response $res, $args): Response
    {
        $id = (int) $args['id'];
        $adv = $this->getAdvertWithJoins($id);
        if (!$adv)
            return $this->json($res, ['error' => 'The requested advert doesn\'t exist'], 404);

        $user = $req->getAttribute('user');
        $isMod = $user['role'] === 'moderator';
        $isOwner = (int) $adv['user_id'] === (int) $user['id'];

        if (!$isMod && !$isOwner)
            return $this->json($res, ['error' => 'Only advert\'s author or moderator can execute this request.'], 403);
        if (!$isMod && $adv['status'] !== 'draft')
            return $this->json($res, ['error' => 'Simple user can edit only in draft status.'], 403);

        $data = $req->getParsedBody();

        // По ТЗ: automatically moved to moderation status if edited by a non-moderator user
        $newStatus = $isMod ? $adv['status'] : 'moderation';

        $this->db->prepare("UPDATE adverts SET title=?, text=?, price=?, category_id=?, status=?, updated_at=NOW() WHERE id=?")->execute([
            $data['title'] ?? $adv['title'],
            $data['text'] ?? $adv['text'],
            $data['price'] ?? $adv['price'],
            $data['category_id'] ?? $adv['category_id'],
            $newStatus,
            $id
        ]);

        return $this->json($res, $this->formatAdvert($this->getAdvertWithJoins($id)));
    }


    // 5. УДАЛЕНИЕ (DELETE /adverts/{id})

    public function delete(Request $req, Response $res, $args): Response
    {
        $id = (int) $args['id'];
        $adv = $this->getAdvertWithJoins($id);
        if (!$adv)
            return $this->json($res, ['error' => 'The requested advert doesn\'t exist'], 404);

        $user = $req->getAttribute('user');
        if ((int) $adv['user_id'] !== (int) $user['id']) {
            return $this->json($res, ['error' => 'Only advert\'s author can execute this request.'], 403);
        }

        // По ТЗ: only draft or archived
        if (!in_array($adv['status'], ['draft', 'archived'])) {
            return $this->json($res, ['error' => 'Can only delete draft or archived'], 403); // Или 422
        }

        $this->db->prepare("DELETE FROM adverts WHERE id = ?")->execute([$id]);
        return $res->withStatus(204); // По ТЗ нужно вернуть 204
    }

    // 6. ИЗМЕНЕНИЕ СТАТУСА (POST /adverts/{id}/update-status)

    public function updateStatus(Request $req, Response $res, $args): Response
    {
        $id = (int) $args['id'];
        $adv = $this->getAdvertWithJoins($id);
        if (!$adv)
            return $this->json($res, ['error' => 'The requested advert doesn\'t exist'], 404);

        $user = $req->getAttribute('user');
        $body = (array) ($req->getParsedBody() ?? []);
        $newStatus = $body['status'] ?? '';

        $isMod = ($user['role'] === 'moderator');
        $isOwner = ((int) $adv['user_id'] === (int) $user['id']);

        if (!$isMod && !$isOwner)
            return $this->json($res, ['error' => 'Only advert\'s author or moderator can execute this request'], 403);

        $valid = false;
        $currentStatus = $adv['status'];

        // --- ЛОГИКА ПОЛЬЗОВАТЕЛЯ (АВТОРА) ---
        if ($isOwner) {
            if ($currentStatus === 'draft' && $newStatus === 'moderation')
                $valid = true;
            if ($currentStatus === 'published' && $newStatus === 'draft')
                $valid = true;
            if ($currentStatus === 'declined' && $newStatus === 'draft')
                $valid = true;
            if ($currentStatus === 'published' && $newStatus === 'archived')
                $valid = true;
            if ($currentStatus === 'draft' && $newStatus === 'archived')
                $valid = true;
            if ($currentStatus === 'declined' && $newStatus === 'archived')
                $valid = true;
        }

        // --- ЛОГИКА МОДЕРАТОРА ---
        if ($isMod) {
            if ($currentStatus === 'moderation' && $newStatus === 'published')
                $valid = true;
            if ($currentStatus === 'moderation' && $newStatus === 'declined')
                $valid = true;
            if ($currentStatus === 'published' && $newStatus === 'declined')
                $valid = true;
        }

        if (!$valid) {
            return $this->json($res, ['error' => 'Invalid status transition'], 422);
        }

        $sql = "UPDATE adverts SET status = ?, updated_at = NOW() WHERE id = ?";
        $this->db->prepare($sql)->execute([$newStatus, $id]);

        return $this->json($res, $this->formatAdvert($this->getAdvertWithJoins($id)));
    }

    // 7. МОИ ОБЪЯВЛЕНИЯ (GET /user/adverts)

    public function myAdverts(Request $req, Response $res): Response
    {
        $user = $req->getAttribute('user');
        $status = $req->getQueryParams()['status'] ?? 'published'; // В спецификации есть фильтр по статусу

        $sql = "SELECT a.*, c.name as category_name, u.name as author_name, u.phone as author_phone,
                       (SELECT COUNT(*) FROM views WHERE advert_id = a.id) as views_count
                FROM adverts a 
                LEFT JOIN categories c ON a.category_id = c.id 
                JOIN users u ON a.user_id = u.id 
                WHERE a.user_id = ? AND a.status = ?
                ORDER BY a.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$user['id'], $status]);

        $result = array_map([$this, 'formatAdvert'], $stmt->fetchAll(PDO::FETCH_ASSOC));

        return $this->json($res, $result);
    }

    // 8. СПИСОК НА МОДЕРАЦИЮ (GET /moderation/list)

    public function getModerationList(Request $req, Response $res): Response
    {
        $user = $req->getAttribute('user');

        // По ТЗ: доступ строго для модераторов
        if (!$user || $user['role'] !== 'moderator') {
            return $this->json($res, ['error' => 'Only moderator can execute this request.'], 403);
        }

        // Выбираем все объявления со статусом 'moderation'
        $sql = "SELECT a.*, c.name as category_name, u.name as author_name, u.phone as author_phone,
                       (SELECT COUNT(*) FROM views WHERE advert_id = a.id) as views_count
                FROM adverts a 
                LEFT JOIN categories c ON a.category_id = c.id 
                LEFT JOIN users u ON a.user_id = u.id 
                WHERE a.status = 'moderation'
                ORDER BY a.created_at ASC"; // Старые заявки проверяем первыми

        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        // Пропускаем через наш идеальный форматер OpenAPI
        $result = array_map([$this, 'formatAdvert'], $stmt->fetchAll(PDO::FETCH_ASSOC));

        return $this->json($res, $result);
    }
    public function activateService(Request $req, Response $res, $args): Response
    {
        $id = (int) $args['id'];
        $user = $req->getAttribute('user'); // Текущий авторизованный юзер
        $body = (array) ($req->getParsedBody() ?? []);
        $type = strtolower(trim($body['type'] ?? ''));

        // 1. Фиксируем цены на услуги продвижения маркетплейса
        $prices = [
            'top' => 1500, // Цена за 3 дня TOP-статуса
            'vip' => 3000  // Цена за 7 дней VIP-статуса
        ];

        if (!array_key_exists($type, $prices)) {
            return $this->json($res, ['error' => 'Неверный тип услуги продвижения'], 400);
        }

        $amount = $prices[$type];

        $adv = $this->getAdvertWithJoins($id);
        if (!$adv) {
            return $this->json($res, ['error' => 'Объявление не найдено'], 404);
        }

        // Извлекаем ID владельца, учитывая твой getAdvertWithJoins
        $ownerId = is_array($adv['user_id']) ? $adv['user_id']['id'] : $adv['user_id'];

        if ((int) $ownerId !== (int) $user['id']) {
            return $this->json($res, ['error' => 'Это не ваше объявление'], 403);
        }

        // Проверка на существующую активную услугу
        $check = $this->db->prepare("SELECT id FROM advantage_services WHERE advert_id = ? AND service_type = ? AND expires_at > NOW()");
        $check->execute([$id, $type]);
        if ($check->fetch()) {
            return $this->json($res, ['error' => 'Эта услуга продвижения уже активна'], 422);
        }

        // Интервалы по ТЗ: TOP - 3 дня, VIP - 7 дней
        $days = ($type === 'vip') ? 7 : 3;

        try {
            // 🔥 СТАРТ ACID-ТРАНЗАКЦИИ ДЛЯ ПЛАТНОЙ УСЛУГИ
            $this->db->beginTransaction();

            // 2. Проверяем баланс пользователя на кошельке платформы с блокировкой (FOR UPDATE)
            $stmt = $this->db->prepare("SELECT balance FROM user_balances WHERE user_id = ? FOR UPDATE");
            $stmt->execute([$user['id']]);
            $userBalance = $stmt->fetchColumn();

            if ($userBalance === false) {
                throw new \Exception("Кошелек пользователя не найден в системе. Пожалуйста, пополните баланс.");
            }

            if ($userBalance < $amount) {
                throw new \Exception("Недостаточно средств на балансе. Стоимость услуги: {$amount} ₸.");
            }

            // 3. Списываем средства за услугу продвижения со счета пользователя
            $stmt = $this->db->prepare("UPDATE user_balances SET balance = balance - ? WHERE user_id = ?");
            $stmt->execute([$amount, $user['id']]);

            // 4. Логируем финансовую операцию в общую историю транзакций bank_transactions
            // receiver_id = NULL, так как деньги уходят системе за услугу, а не другому юзеру
            $stmt = $this->db->prepare("
                INSERT INTO bank_transactions (sender_id, receiver_id, advert_id, amount, status) 
                VALUES (?, NULL, ?, ?, 'completed')
            ");
            $stmt->execute([$user['id'], $id, $amount]);

            // 5. Вставляем или обновляем статус продвижения объявления
            $sql = "INSERT INTO advantage_services (advert_id, service_type, activated_at, expires_at) 
                    VALUES (?, ?, NOW(), DATE_ADD(NOW(), INTERVAL ? DAY))";
            $this->db->prepare($sql)->execute([$id, $type, $days]);

            // ЕСЛИ ВСЁ ОК — ПРИМЕНЯЕМ ИЗМЕНЕНИЯ К БАЗЕ
            $this->db->commit();

            return $this->json($res, [
                'success' => true,
                'message' => "Услуга " . strtoupper($type) . " успешно оплачена и активирована на {$days} дней!"
            ]);

        } catch (\Exception $e) {
            // В случае любой ошибки (нехватка денег, сбой сети) — откатываем баланс назад
            $this->db->rollBack();

            // Логируем попытку как неудачную
            try {
                $stmt = $this->db->prepare("
                    INSERT INTO bank_transactions (sender_id, receiver_id, advert_id, amount, status) 
                    VALUES (?, NULL, ?, ?, 'failed')
                ");
                $stmt->execute([$user['id'], $id, $amount]);
            } catch (\Exception $ignored) {}

            return $this->json($res, ['error' => $e->getMessage()], 400);
        }
    }
}

