<?php

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use PDO;

class AuthController
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Универсальный хелпер для отправки JSON-ответов
     */
    private function jsonResponse(Response $response, array $data, int $status = 200): Response
    {
        $payload = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        $response->getBody()->write($payload);
        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus($status);
    }

    /**
     * Регистрация нового пользователя
     */
    public function register(Request $request, Response $response): Response
    {
        $data = (array)($request->getParsedBody() ?? []);

        // Согласно дампу и ТЗ, нам нужны: name, phone, email, password
        $name     = trim($data['name'] ?? ''); 
        $phone    = trim($data['phone'] ?? '');
        $email    = trim($data['email'] ?? '');
        $password = $data['password'] ?? '';

        // 1. Валидация заполнения (добавлено поле name)
        if (!$name || !$phone || !$email || !$password) {
            return $this->jsonResponse($response, [
                'error' => 'The request body is not valid',
                'details' => 'Name, phone, email and password are required'
            ], 422); // Код 422 по openapi.yaml
        }

        // 2. Валидация формата email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->jsonResponse($response, ['error' => 'Invalid email format'], 422);
        }

        // 3. Проверка уникальности
        $stmt = $this->pdo->prepare("SELECT id FROM users WHERE phone = ? OR email = ?");
        $stmt->execute([$phone, $email]);
        if ($stmt->fetch()) {
            return $this->jsonResponse($response, ['error' => 'User with this phone or email already exists'], 409);
        }

        // 4. Хеширование пароля
        $hash = password_hash($password, PASSWORD_DEFAULT);

        // 5. Вставка в БД (ИСПРАВЛЕНО: добавлено поле name)
        $stmt = $this->pdo->prepare("INSERT INTO users (name, phone, email, password, role) VALUES (?, ?, ?, ?, 'user')");
        try {
            $stmt->execute([$name, $phone, $email, $hash]);
        } catch (\PDOException $e) {
            return $this->jsonResponse($response, ['error' => 'Database error: ' . $e->getMessage()], 500);
        }

        return $this->jsonResponse($response, ['message' => 'User registered successfully'], 201);
    }

    /**
     * Авторизация и выдача токена
     */
    public function login(Request $request, Response $response): Response
    {
        $data = (array)($request->getParsedBody() ?? []);

        // По openapi.yaml логин может быть email-ом
        $login    = trim($data['email'] ?? $data['login'] ?? '');
        $password = $data['password'] ?? '';

        if (!$login || !$password) {
            return $this->jsonResponse($response, ['error' => 'Login and password are required'], 422);
        }

        // 1. Поиск пользователя
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE phone = ? OR email = ?");
        $stmt->execute([$login, $login]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // 2. Проверка пароля
        if (!$user || !password_verify($password, $user['password'])) {
            return $this->jsonResponse($response, ['error' => 'Invalid login or password'], 401);
        }

        // 3. Генерация токена
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+30 days'));

        // 4. Сохранение в tokens
        $stmt = $this->pdo->prepare("INSERT INTO tokens (user_id, token, expires_at) VALUES (?, ?, ?)");
        $stmt->execute([$user['id'], $token, $expires]);

        // 5. Ответ согласно структуре AuthResponse из openapi.yaml
        return $this->jsonResponse($response, [
            'token' => $token,
            'user'  => [
                'id'    => (int)$user['id'],
                'name'  => $user['name'], // ИСПРАВЛЕНО: name вместо full_name
                'phone' => $user['phone'],
                'email' => $user['email'],
                'role'  => $user['role']
            ]
        ]);
    }
}