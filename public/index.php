<?php
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Factory\AppFactory;
use App\Middleware\AuthMiddleware;
use App\Controllers\AuthController;
use App\Controllers\AdvertController;

// 1. Автозагрузка
require __DIR__ . '/../vendor/autoload.php';

$app = AppFactory::create();

// 2. Настройка BasePath (важно для работы в папке /public)
$scriptName = $_SERVER['SCRIPT_NAME'];
$basePath = str_replace('/index.php', '', $scriptName);
$app->setBasePath($basePath);

// 3. Middleware для парсинга JSON и роутинга
$app->addBodyParsingMiddleware();
$app->addRoutingMiddleware();

// 4. Подключение к БД
try {
    $pdo = new PDO(
        "mysql:host=localhost;dbname=geek-bazar;charset=utf8mb4",
        'root',
        '',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    header('Content-Type: application/json');
    die(json_encode(['error' => 'Ошибка БД: ' . $e->getMessage()]));
}

// 5. Инициализация контроллеров (Внедряем PDO вручную)
$authController = new AuthController($pdo);
$advertController = new AdvertController($pdo);
$categoryController = new \App\Controllers\CategoryController($pdo); 

// 6. CORS Middleware
$app->add(function (Request $request, $handler) {
    $response = $handler->handle($request);
    return $response
        ->withHeader('Access-Control-Allow-Origin', '*')
        ->withHeader('Access-Control-Allow-Headers', 'X-Requested-With, Content-Type, Accept, Origin, Authorization')
        ->withHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, PATCH, OPTIONS');
});

// --- МАРШРУТЫ ---

// Публичные
$app->post('/auth/register', [$authController, 'register']);
$app->post('/auth/login', [$authController, 'login']);
$app->get('/adverts', [$advertController, 'list']);
$app->get('/adverts/{id}', [$advertController, 'get']);
$app->get('/categories', [$categoryController, 'index']); // Убрал /api если basePath его уже включает

// Защищенные маршруты
$app->group('', function ($group) use ($advertController) { // ОБЯЗАТЕЛЬНО use ($advertController)
    $group->post('/adverts', [$advertController, 'create']);
    $group->patch('/adverts/{id}', [$advertController, 'update']);
    $group->delete('/adverts/{id}', [$advertController, 'delete']);
    
    // Роут для смены статуса теперь тоже здесь
    $group->patch('/adverts/{id}/status', [$advertController, 'updateStatus']);
    
})->add(new AuthMiddleware($pdo));

// Тест
$app->get('/ping', function (Request $request, Response $response) {
    $response->getBody()->write(json_encode(['message' => 'pong']));
    return $response->withHeader('Content-Type', 'application/json');
});

// 7. Обработка ошибок
$app->addErrorMiddleware(true, true, true);

// 8. Запуск
$app->run();