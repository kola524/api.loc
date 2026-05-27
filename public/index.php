<?php
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Factory\AppFactory;
use App\Middleware\AuthMiddleware;
use App\Controllers\AuthController;
use App\Controllers\AdvertController;
use App\Controllers\CategoryController;
use App\Controllers\TransactionController;
use App\Controllers\CardController;
// 1. Автозагрузка
require __DIR__ . '/../vendor/autoload.php';

$app = AppFactory::create();

// 2. Настройка BasePath (важно для работы в папке /public на OSPanel)
$scriptName = $_SERVER['SCRIPT_NAME'];
$basePath = str_replace('/index.php', '', $scriptName);
$app->setBasePath($basePath);

// 3. Middleware для парсинга JSON и роутинга
$app->addBodyParsingMiddleware();
$app->addRoutingMiddleware();


// Публичный роут OPTIONS (ОБЯЗАТЕЛЬНО ВНЕ ГРУППЫ для Preflight запросов браузера)
$app->options('/{routes:.+}', function ($request, $response) {
    return $response;
});

// 6. CORS Middleware (Глобальный заголовок)
$app->add(function (Request $request, $handler) {
    $response = $handler->handle($request);
    return $response
        ->withHeader('Access-Control-Allow-Origin', '*')
        ->withHeader('Access-Control-Allow-Headers', 'X-Requested-With, Content-Type, Accept, Origin, Authorization')
        ->withHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, PATCH, OPTIONS');
});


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

// 5. Инициализация контроллеров
$authController = new AuthController($pdo);
$advertController = new AdvertController($pdo);
$categoryController = new CategoryController($pdo);
$transactionController = new TransactionController($pdo);
$cardController = new CardController($pdo);
// --- МАРШРУТЫ ---
// Публичные маршруты
$app->post('/auth/register', [$authController, 'register']);
$app->post('/auth/login', [$authController, 'login']);
$app->get('/adverts', [$advertController, 'list']);
$app->get('/adverts/{id}', [$advertController, 'get'])->add(new AuthMiddleware($pdo));

$app->get('/categories', [$categoryController, 'index']);

// 2. ЗАЩИЩЕННЫЕ МАРШРУТЫ (Группа с авторизацией)
$app->group('', function ($group) use ($advertController, $authController, $transactionController, $cardController) {

    // Финансовые операции (Теперь под защитой AuthMiddleware!)
    $group->post('/purchase', [$transactionController, 'purchase']);
    $group->post('/balance/deposit', [$transactionController, 'deposit']);
    $group->get('/user/purchases', [$transactionController, 'myPurchases']);
    // Внутри защищенной группы роутов $app->group('', function ($group) ... )
$group->get('/user/balance', [$transactionController, 'getBalance']);


    // Профиль и личные данные
    $group->get('/user', [$authController, 'me']);
    $group->patch('/user', [$authController, 'updateProfile']);
    $group->post('/auth/logout', [$authController, 'logout']); 

    // Личный кабинет и модерация
    $group->get('/moderation/list', [$advertController, 'getModerationList']);
    $group->get('/user/adverts', [$advertController, 'myAdverts']);

    // Операции с объявлениями (создание, изменение, удаление)
    $group->post('/adverts', [$advertController, 'create']);
    $group->patch('/adverts/{id:[0-9]+}', [$advertController, 'update']);
    $group->put('/adverts/{id:[0-9]+}', [$advertController, 'update']);
    $group->delete('/adverts/{id:[0-9]+}', [$advertController, 'delete']);

    // Статусы и услуги
    $group->post('/adverts/{id:[0-9]+}/update-status', [$advertController, 'updateStatus']);
    $group->post('/adverts/{id:[0-9]+}/services', [$advertController, 'activateService']);

    //транзакция

  // Роут для обработки покупки
   

})->add(new AuthMiddleware($pdo));

// ЗАЩИЩЕННАЯ ГРУППА: Банковские карты
$app->group('/user-cards', function ($group) use ($cardController) {
    
    // GET /user-cards
    $group->get('', [$cardController, 'getCards']);   
    
    // POST /user-cards
    $group->post('', [$cardController, 'saveCard']);  

})->add(new AuthMiddleware($pdo));

// Тестовый роут
$app->get('/ping', function (Request $request, Response $response) {
    $response->getBody()->write(json_encode(['message' => 'pong']));
    return $response->withHeader('Content-Type', 'application/json');
});


// 7. Обработка ошибок
$app->addErrorMiddleware(true, true, true);



// 8. Запуск приложения
$app->run();