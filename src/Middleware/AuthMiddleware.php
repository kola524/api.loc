<?php

namespace App\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Response as SlimResponse;
use PDO;

class AuthMiddleware implements MiddlewareInterface
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        // Приводим путь к единому виду (убираем лишние слэши)
$path = '/' . trim($request->getUri()->getPath(), '/');

$publicPaths = [
    '/auth/login',
    '/auth/register',
    '/categories',
    '/adverts'
];

// Проверяем, начинается ли путь с одного из публичных адресов
foreach ($publicPaths as $publicPath) {
    if (strpos($path, $publicPath) === 0) {
        return $handler->handle($request);
    }
}

        if (in_array($path, $publicPaths) || preg_match('#^/adverts/\d+$#', $path)) {
            return $handler->handle($request);
        }

        // Получаем заголовок Authorization (надёжно для OpenServer)
        $auth = $this->getAuthHeader($request);

        if (!preg_match('/Bearer\s+(\S+)/', $auth, $matches)) {
            return $this->jsonError('Bearer token required', 401);
        }

        $token = $matches[1];

        if (strlen($token) < 32) {
            return $this->jsonError('Token must be at least 32 characters', 401);
        }

        // Проверяем токен в базе
        $stmt = $this->pdo->prepare("
            SELECT u.* 
            FROM users u 
            JOIN tokens t ON u.id = t.user_id 
            WHERE t.token = ? AND t.expires_at > NOW()
        ");
        $stmt->execute([$token]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            return $this->jsonError('Invalid or expired token', 401);
        }

        // Добавляем пользователя в запрос
        $request = $request->withAttribute('user', $user);

        return $handler->handle($request);
    }

    /**
     * Надёжный поиск заголовка Authorization
     */
    private function getAuthHeader(ServerRequestInterface $request): string
    {
        $header = $request->getHeaderLine('Authorization');
        if ($header) return $header;

        if (function_exists('apache_request_headers')) {
            $headers = apache_request_headers();
            if (isset($headers['Authorization'])) return $headers['Authorization'];
            if (isset($headers['authorization'])) return $headers['authorization'];
        }

        if (isset($_SERVER['HTTP_AUTHORIZATION'])) return $_SERVER['HTTP_AUTHORIZATION'];
        if (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) return $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];

        return '';
    }

    /**
     * Короткий JSON-ответ с ошибкой
     */
    private function jsonError(string $message, int $status): ResponseInterface
    {
        $response = new SlimResponse();
        $response->getBody()->write(json_encode(['error' => $message]));
        return $response->withHeader('Content-Type', 'application/json')->withStatus($status);
    }
}