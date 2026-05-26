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
        $path = '/' . trim($request->getUri()->getPath(), '/');
        $method = $request->getMethod();

        // 1. ПУБЛИЧНЫЕ ПУТИ
        // Регистрация, логин и категории доступны всем по ТЗ
        $publicPaths = ['/auth/login', '/auth/register', '/categories'];
        foreach ($publicPaths as $publicPath) {
            if (strpos($path, $publicPath) === 0) {
                return $handler->handle($request);
            }
        }

        // 2. ИЩЕМ ТОКЕН
        $auth = $this->getAuthHeader($request);
        $user = null;
        $tokenText = null;

        if (preg_match('/Bearer\s+(\S+)/', $auth, $matches)) {
            $tokenText = $matches[1];
            $stmt = $this->pdo->prepare("
                SELECT u.* FROM users u 
                JOIN tokens t ON u.id = t.user_id 
                WHERE t.token = ? AND t.expires_at > NOW()
            ");
            $stmt->execute([$tokenText]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
        }

        // 3. КЛАДЕМ ДАННЫЕ В АТРИБУТЫ
        if ($user) {
            $request = $request->withAttribute('user', $user);
            // Пробрасываем токен, чтобы AuthController мог его удалить при logout
            $request = $request->withAttribute('token', $tokenText);
        }

        // 4. СТРОГАЯ ПРОВЕРКА ПО OPENAPI (С ИСПРАВЛЕНИЕМ ДЛЯ ПРОСМОТРА)
        
        // Разрешаем всем (и гостям, и авторизованным) смотреть и список, и конкретное объявление
        if ($method === 'GET' && strpos($path, '/adverts') === 0) {
             return $handler->handle($request);
        }

        // Профиль (/user) и любые изменения (POST/PATCH/DELETE) — требуют токен
        if (!$user) {
            // Текст ошибки строго по спецификации для UnauthorizedErrorResponse
            return $this->jsonError('Unauthorized', 401);
        }

        return $handler->handle($request);
    }

    private function getAuthHeader(ServerRequestInterface $request): string
    {
        $header = $request->getHeaderLine('Authorization');
        if ($header) return $header;

        // Фикс для Apache, который иногда режет заголовки
        if (function_exists('apache_request_headers')) {
            $headers = apache_request_headers();
            if (isset($headers['Authorization'])) return $headers['Authorization'];
            if (isset($headers['authorization'])) return $headers['authorization'];
        }

        if (isset($_SERVER['HTTP_AUTHORIZATION'])) return $_SERVER['HTTP_AUTHORIZATION'];
        if (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) return $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];

        return '';
    }

    private function jsonError(string $message, int $status): ResponseInterface
    {
        $response = new SlimResponse();
        $response->getBody()->write(json_encode(['error' => $message], JSON_UNESCAPED_UNICODE));
        return $response->withHeader('Content-Type', 'application/json')->withStatus($status);
    }
}