-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Хост: localhost
-- Время создания: Май 04 2026 г., 11:41
-- Версия сервера: 8.0.30
-- Версия PHP: 8.1.9

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- База данных: `geek-bazar`
--

-- --------------------------------------------------------

--
-- Структура таблицы `advantage_services`
--

CREATE TABLE `advantage_services` (
  `id` bigint UNSIGNED NOT NULL,
  `advert_id` bigint UNSIGNED NOT NULL,
  `service_type` enum('vip','top') NOT NULL,
  `activated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `expires_at` timestamp NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `advantage_services`
--

INSERT INTO `advantage_services` (`id`, `advert_id`, `service_type`, `activated_at`, `expires_at`) VALUES
(10, 15, 'top', '2026-04-30 08:30:02', '2026-05-03 08:30:02'),
(11, 18, 'vip', '2026-04-30 08:30:06', '2026-05-07 08:30:06'),
(12, 15, 'vip', '2026-04-30 08:35:15', '2026-05-07 08:35:15'),
(13, 4, 'top', '2026-04-30 08:45:17', '2026-05-03 08:45:17'),
(14, 4, 'vip', '2026-04-30 08:46:27', '2026-05-07 08:46:27'),
(15, 18, 'top', '2026-04-30 08:53:54', '2026-05-03 08:53:54'),
(16, 28, 'top', '2026-05-02 05:56:54', '2026-05-05 05:56:54'),
(17, 28, 'vip', '2026-05-02 05:56:56', '2026-05-09 05:56:56'),
(18, 28, 'top', '2026-05-02 06:04:25', '2026-05-05 06:04:25'),
(19, 28, 'vip', '2026-05-02 06:04:28', '2026-05-09 06:04:28'),
(20, 5, 'top', '2026-05-04 06:56:27', '2026-05-05 06:56:27'),
(21, 5, 'vip', '2026-05-04 06:56:32', '2026-05-05 06:56:32'),
(22, 29, 'top', '2026-05-04 08:15:37', '2026-05-05 08:15:37'),
(23, 29, 'vip', '2026-05-04 08:15:41', '2026-05-05 08:15:41'),
(24, 29, 'top', '2026-05-04 08:17:46', '2026-05-05 08:17:46'),
(25, 29, 'top', '2026-05-04 08:17:50', '2026-05-05 08:17:50');

-- --------------------------------------------------------

--
-- Структура таблицы `adverts`
--

CREATE TABLE `adverts` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `category_id` bigint UNSIGNED NOT NULL,
  `title` varchar(200) NOT NULL,
  `text` text NOT NULL,
  `price` int NOT NULL,
  `status` enum('draft','moderation','declined','published','archived') DEFAULT 'draft',
  `photos` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `adverts`
--

INSERT INTO `adverts` (`id`, `user_id`, `category_id`, `title`, `text`, `price`, `status`, `photos`, `created_at`, `updated_at`) VALUES
(4, 3, 3, 'Geralt of Rivia Statue', 'Коллекционная фигурка Геральта. Ручная роспись, высота 25 см.', 12000, 'published', '[\"https://example.com/geralt.jpg\"]', '2026-03-26 09:26:42', '2026-04-28 04:22:29'),
(5, 4, 2, 'Dungeons & Dragons Starter Set', 'Стартовый набор для игры в D&D. Все кубики и книги в комплекте.', 5500, 'published', '[\"https://example.com/dnd.jpg\"]', '2026-03-26 09:26:42', '2026-03-26 09:52:46'),
(8, 3, 3, 'выавыы', 'екапр', 34567654, 'draft', '[\"/uploads/default.png\"]', '2026-04-27 07:17:17', '2026-04-27 07:17:17'),
(9, 3, 1, 'выа', 'вап', 2345, 'draft', '[\"/uploads/default.png\"]', '2026-04-27 07:20:16', '2026-04-27 07:20:16'),
(10, 3, 2, 'шг', 'ор', 76, 'draft', '[\"/uploads/default.png\"]', '2026-04-27 07:49:05', '2026-04-27 07:49:05'),
(11, 3, 1, 'е', 'капи', 34, 'draft', '[\"/uploads/default.png\"]', '2026-04-27 07:51:05', '2026-04-27 07:51:05'),
(12, 3, 1, 'рп', 'ук', 34, 'draft', '[\"/uploads/default.png\"]', '2026-04-27 07:55:28', '2026-04-27 07:55:28'),
(15, 3, 1, 'Lego набор \"Звезда Смерти\"', 'тру тру', 980000, 'published', '[\"/uploads/adv_69f03df16d2b8.jpg\"]', '2026-04-28 04:56:17', '2026-04-28 04:56:32'),
(16, 4, 2, 'Wird', 'ed', 234543, 'published', '[\"/uploads/adv_69f040146b1de.png\"]', '2026-04-28 05:05:24', '2026-04-28 05:06:03'),
(17, 4, 3, 'tyjn', 'jghfb', 456, 'archived', '[\"/uploads/adv_69f04c5b2a45c.png\"]', '2026-04-28 05:57:47', '2026-04-28 06:17:11'),
(18, 3, 3, 'беспроводная мышь', 'беспроводная мышь', 5000, 'published', '[\"/uploads/adv_69f2e7505575f.jpg\"]', '2026-04-30 05:14:49', '2026-04-30 08:13:50'),
(19, 3, 1, 'беспроводная мышь', 'беспроводная мышь', 5000, 'draft', '[\"/uploads/adv_69f2e655c99e9.jpg\"]', '2026-04-30 05:19:17', '2026-04-30 05:19:17'),
(21, 4, 1, 'Монитор', 'монитор samsung 24 дюйма одисей', 150000, 'published', '[\"/uploads/adv_69f2ee97ce719.jpg\"]', '2026-04-30 05:54:31', '2026-04-30 05:55:10'),
(22, 3, 1, 'Монитор', 'Монитор', 780000, 'draft', '[\"/uploads/adv_69f2eff15648f.jpg\"]', '2026-04-30 06:00:17', '2026-04-30 06:00:17'),
(23, 3, 2, 'цу', 'цукцк', 65, 'draft', '[\"/uploads/adv_69f2f01bab74f.jpg\"]', '2026-04-30 06:00:59', '2026-04-30 06:00:59'),
(25, 3, 2, 'ноутбук', 'ноутбук', 554, 'draft', '[\"/uploads/adv_69f318689dd00.jpg\"]', '2026-04-30 08:52:56', '2026-04-30 08:52:56'),
(26, 3, 2, 'ьт', '65', 45, 'draft', '[\"/uploads/adv_69f591493adc5.jpg\"]', '2026-05-02 05:53:13', '2026-05-02 05:53:13'),
(27, 4, 1, 'е', 'не', 54, 'published', '[\"/uploads/adv_69f59198cc20a.jpg\"]', '2026-05-02 05:54:32', '2026-05-02 05:55:15'),
(28, 4, 2, 'не', 'не', 54, 'draft', '[\"/uploads/adv_69f591fd05f96.jpg\"]', '2026-05-02 05:56:13', '2026-05-04 08:28:32'),
(29, 4, 3, 'Монитор', 'Монитора', 180000, 'published', '[\"/uploads/adv_69f81a96dab02.jpg\"]', '2026-05-04 04:03:34', '2026-05-04 04:58:14'),
(30, 4, 2, 'укап', '467890-', 34, 'moderation', '[\"/uploads/adv_69f8225b86150.jpg\"]', '2026-05-04 04:36:43', '2026-05-04 08:05:06'),
(31, 4, 2, 'р', 'огнрпав', 65, 'moderation', '[\"/uploads/adv_69f822a88d9f8.jpg\"]', '2026-05-04 04:38:00', '2026-05-04 04:40:59'),
(32, 3, 3, 'ноутбук', 'ноутбук', 80000, 'draft', '[\"/uploads/adv_69f854b1f0ed6.jpg\"]', '2026-05-04 08:11:29', '2026-05-04 08:11:29');

-- --------------------------------------------------------

--
-- Структура таблицы `categories`
--

CREATE TABLE `categories` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `categories`
--

INSERT INTO `categories` (`id`, `name`) VALUES
(1, 'LEGO'),
(2, 'Board Games'),
(3, 'Collectibles'),
(4, 'Comics');

-- --------------------------------------------------------

--
-- Структура таблицы `tokens`
--

CREATE TABLE `tokens` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `tokens`
--

INSERT INTO `tokens` (`id`, `user_id`, `token`, `expires_at`, `created_at`) VALUES
(1, 3, 'd821d2784b4c72553043f339c7b4a6374137070c90db1dab00cf51bc0fbed0a3', '2026-04-25 09:19:33', '2026-03-26 09:19:33'),
(2, 3, '8cd0d4e6d8acce4b6b8ba7f1ab40485015171e3ac4b2c5bc46bda68cc7a3f6a6', '2026-04-25 09:45:25', '2026-03-26 09:45:25'),
(3, 3, '45e96ac4fd76bd43fe4ac9cd413725d85c3afd4d3a18b44ef47a5681a6a56d27', '2026-05-07 06:25:50', '2026-04-07 06:25:50'),
(4, 3, 'a6b38bbc37546ca91e9d50faf0b57b0bf8b72b3da241c43ca20f6feee0f22d3d', '2026-05-07 06:27:42', '2026-04-07 06:27:42'),
(5, 3, 'f72362e02917f60fbb5c8a4ea4f2dbbafb5b52bceb8983ac4b3d5c095b32f238', '2026-05-20 04:11:42', '2026-04-20 04:11:42'),
(6, 3, 'cdee20136c4c7fdf8477036f759096b2c061fc7576ba26396d2ab7affb38b736', '2026-05-20 04:25:01', '2026-04-20 04:25:01'),
(7, 3, '0748bb34d2bd8616bc86644cb616e3fd020efb9b95a06cf8b0ca07229a35b942', '2026-05-22 05:46:36', '2026-04-22 05:46:36'),
(8, 3, '574ef53a1c9a262e4bf1ad2e037881f2554918096e2a0088f0b1f85ac1a28ac9', '2026-05-22 05:46:36', '2026-04-22 05:46:36'),
(9, 3, '0a23b17e835f09db601ce5c124921bd728f7c93f89ee9ff991e27291df919122', '2026-05-22 05:46:36', '2026-04-22 05:46:36'),
(10, 3, '8ae5d999ad8e5882d55ea11619624752480820e1668834b06fc1f4704d43347d', '2026-05-22 05:46:36', '2026-04-22 05:46:36'),
(11, 3, '76497d0d9e051929688dd28f6fa1b42eca9f61274c6f8aa87f984e75fe9c1cfb', '2026-05-22 05:46:36', '2026-04-22 05:46:36'),
(12, 3, '35ea06034d08ca81941bdcdf98b5c653411a112896f8110985cb4608fe292365', '2026-05-27 06:08:52', '2026-04-27 06:08:52'),
(13, 3, '32f896cf08799f48c4419f720af6df527a75fb13e686f348675c4d5f969b03ed', '2026-05-27 06:55:58', '2026-04-27 06:55:58'),
(14, 3, 'db65f24143445fb729522bf658bbf0b17fb935cefefb7a3a060ea81b76a12df0', '2026-05-27 08:32:55', '2026-04-27 08:32:55'),
(15, 4, '249df0d6cb1cea89a896ba23d36acd9440b12018613c24c2c40ea39e8452d842', '2026-05-28 05:04:59', '2026-04-28 05:04:59'),
(16, 4, 'dad43e3a89ddc98764c57811877bffce729399388023a7caf86fafefbf5c37ef', '2026-05-28 05:27:56', '2026-04-28 05:27:56'),
(17, 3, '9057d35d0447e50e76213027f3a8febb8983d51a51b0c9502454f7eb87b22b63', '2026-05-28 05:58:03', '2026-04-28 05:58:03'),
(18, 4, 'd38399d25bf23c88af6b7ba262877c72703f01ab9c1dd8ccfad66301363e8dab', '2026-05-28 05:58:31', '2026-04-28 05:58:31'),
(19, 3, '3ab78fd27bb4542f889436cca3d98315fdfe30a6167fa25d8d7c9560354104fe', '2026-05-28 05:58:40', '2026-04-28 05:58:40'),
(20, 3, '05a9dbb9067448af2907c2b09be736036949ddb24a4097df07dfe13ebccdaa9e', '2026-05-28 06:09:28', '2026-04-28 06:09:28'),
(21, 3, 'fea07acc006ad148c6e09f71d25844ad246e2f908390c627c66ae032f9411095', '2026-05-28 06:12:52', '2026-04-28 06:12:52'),
(22, 4, '31dbb3e8192e74238c5ba83b357b0c5970f4baabaa8b8704cdba7091d7975f8e', '2026-05-28 06:24:04', '2026-04-28 06:24:04'),
(23, 3, '680d4ab3b4d19aeaa0aa956a426d241bd659ecea05ef3171e96751097a8d6f7a', '2026-05-28 06:39:57', '2026-04-28 06:39:57'),
(24, 3, 'f251471f6d1d8fee4d3402afe461a47200cb203747e1fd19da5b69b08a02ce04', '2026-05-28 08:50:00', '2026-04-28 08:50:00'),
(25, 3, 'cef6364b7c212f3334f4499aa017be00f0a60bdde7bd98d38543145b2a4cfc5a', '2026-05-30 04:07:50', '2026-04-30 04:07:50'),
(26, 5, '61429a5dedbae02c95e31196038d341ba507d8b3194951d379354be2efcb3875', '2026-05-30 04:39:37', '2026-04-30 04:39:37'),
(27, 5, '7b0dfeffcf4f4906bc2ceb17f2b7272220acfeab2f4eb11dc8bea83f48ac2b9f', '2026-05-30 04:40:00', '2026-04-30 04:40:00'),
(28, 5, '83e6581966e044ba765b61e84162dca5a10c0f18e23a23f72d72ef06b5e30781', '2026-05-30 04:40:15', '2026-04-30 04:40:15'),
(29, 3, 'cf6f37fe7474956ba194c797f757878f5a71cf2835bccd8668ac544d2ee655b4', '2026-05-30 04:50:35', '2026-04-30 04:50:35'),
(30, 3, '35e4f69179cfebb409c58d97d5f6125ee7ab87af1aac024b846f7206c5046ae3', '2026-05-30 04:56:42', '2026-04-30 04:56:42'),
(31, 4, '6f7c73454c0aa356fc364f219b915ea6e5ab9a3b0a3f2e8a7c8ec88bd4aaf64b', '2026-05-30 04:57:02', '2026-04-30 04:57:02'),
(32, 3, 'bf0031adca5be9c444e13d67ccc35d61dbe6f2c0db9dc89fb9fd55c8b8747fdf', '2026-05-30 04:59:25', '2026-04-30 04:59:25'),
(33, 4, '69c824c95966119a82e85a39b7619b8bd0c3abb2d0ba5c637405653f6281f3dc', '2026-05-30 05:00:40', '2026-04-30 05:00:40'),
(34, 3, '662faa0fdac975050a4dcf3d5b034c1e545cf410f3259942924a6b237bfd88f9', '2026-05-30 05:09:59', '2026-04-30 05:09:59'),
(35, 4, '20d058717ae4eb88593562df6ac94445a0302a433203d78e892426ac9e232c13', '2026-05-30 05:52:54', '2026-04-30 05:52:54'),
(36, 3, 'ce537b186c04569dd31593043d2ec50fbd2b200003e1e18db0c46aa59bc70b1e', '2026-05-30 05:53:06', '2026-04-30 05:53:06'),
(37, 4, 'caf695a1ab121248ccb71679cbf0148ec0eef44f07ff7889da77c6217115d760', '2026-05-30 05:53:18', '2026-04-30 05:53:18'),
(38, 3, '47f72cfffea014817171cfd673ad04b394c7f6bc0354c34238d851fc5c7728d5', '2026-05-30 05:55:04', '2026-04-30 05:55:04'),
(39, 3, 'f57f3a921549541a83946710b7163e3f4745223abbc55834d2c4b59d14c0b122', '2026-05-30 06:01:15', '2026-04-30 06:01:15'),
(40, 4, '561bbbf1e2e9fc61a2c3195a09804c9373dc033ee633749b47bbec80ee9bad89', '2026-05-30 06:01:26', '2026-04-30 06:01:26'),
(41, 3, '2bb135405055e5dfff0f345d5ce7148d43960c2cdfa0eecb257d928b82fa4556', '2026-05-30 06:01:58', '2026-04-30 06:01:58'),
(42, 4, 'b240537c89d312f68b84822c9dbe040e9fee49c73e40dd3d61247b6672dcfacd', '2026-05-30 06:11:49', '2026-04-30 06:11:49'),
(43, 3, '787a5ad100fe5e485407c322f86e535bb9f6c085f19f53237e6605e84d41de24', '2026-05-30 06:12:09', '2026-04-30 06:12:09'),
(44, 3, '4374746c8436926ebce4bd83e0bf2ddf4f477cab8dbbeb8bbf2ddaf0af69e293', '2026-05-30 06:25:11', '2026-04-30 06:25:11'),
(45, 4, '12910d0acb80514ad3661b396d2bb276545bba9fa027c8c822ad541628b5b6cc', '2026-05-30 06:36:34', '2026-04-30 06:36:34'),
(46, 3, '502839f332bb75131262fa3ba51fed697afec3ce2cd84f9b5ddc26310517b253', '2026-05-30 07:48:07', '2026-04-30 07:48:07'),
(47, 4, '544f289f4b94e104fb5e70e8c1f9a03c49d5079597b568e67fac5ea2d7a87263', '2026-05-30 08:11:17', '2026-04-30 08:11:17'),
(48, 3, '58f4df57949578c1c69cbe33538f8010d2b56810d0efcfeb4a34501f7330af6c', '2026-05-30 08:11:28', '2026-04-30 08:11:28'),
(49, 3, 'f9db6412c44d8040ad650f9028074488d6f33cda5e47a16da8442d096b20220d', '2026-05-30 08:27:54', '2026-04-30 08:27:54'),
(50, 3, '5ae4b0371d490ee202724a8249093def93437778f4b0b8a3654b3a5428d617a3', '2026-05-30 08:47:49', '2026-04-30 08:47:49'),
(51, 4, '5225d950cbbf0fa5167d6248d8b6fe39d7d48839ec577366b76dd0145ea9c7f1', '2026-05-30 08:56:17', '2026-04-30 08:56:17'),
(52, 3, 'dbffc29f2d41a622d7057b47e580646b27db50a6845ba4ad723ae1c28284e5c0', '2026-05-30 08:57:51', '2026-04-30 08:57:51'),
(53, 3, 'fdab6bc2083583ec17076fd52807a46b61559ad6f55bb378ceaefe0f684634b2', '2026-06-01 05:53:22', '2026-05-02 05:53:22'),
(54, 3, '3178d1be9bd5fd2f3b5cff893ef17797962732008f1e27b5be60c765ac2a8cea', '2026-06-01 05:53:34', '2026-05-02 05:53:34'),
(55, 4, '2311d08fa23c21bd0d949230479af3fd3eacff90512fc2fe2ae216b8d31331cc', '2026-06-01 05:54:22', '2026-05-02 05:54:22'),
(56, 4, 'bd68c9d914da8b7d5353c960c9e32ef934a94953ce30e6046237b017ffe96731', '2026-06-01 05:54:43', '2026-05-02 05:54:43'),
(57, 3, '1b74f7612f9b70fa525ec236fc4756f25d29ec08d5ca22d3f76217564adcab6b', '2026-06-01 05:54:54', '2026-05-02 05:54:54'),
(58, 4, 'd7e4738dd98fa41bb5b2b544623397116f88abdd6d1300868a074e27b4c4561c', '2026-06-01 05:55:21', '2026-05-02 05:55:21'),
(59, 3, '5584f474438399bf36d35b9193fca9d1b4dd0465fd3e566de0a2f7dfaf89d716', '2026-06-01 05:55:46', '2026-05-02 05:55:46'),
(60, 4, 'af995973c4f0d9c5c6d0bf3c3c5c3dde9a091b82744c21f657ef296d66061bc2', '2026-06-01 05:55:55', '2026-05-02 05:55:55'),
(61, 3, '15d94aea456af616ef69fdd23eb76e2520c186c5bca07b7152476c8e17ced238', '2026-06-01 05:56:30', '2026-05-02 05:56:30'),
(62, 4, 'a8c593c5e15b239e3dde79efe4eda047929bd4c1f92c221f7b804eef5983f051', '2026-06-01 05:56:51', '2026-05-02 05:56:51'),
(63, 4, 'fce2c729e3f7c738ee335490ceca84e64227244ccc2de06ad5e3d6d3acda93de', '2026-06-01 06:06:37', '2026-05-02 06:06:37'),
(64, 3, '49ed8eae67d194cc9b5593f0a2cb65d4021deb8b14ee7d23f78a6eb3669c41bf', '2026-06-01 06:14:10', '2026-05-02 06:14:10'),
(65, 4, 'cdf79cd158fcff876067df58ff0db6117bf5196ad6f18f1438bbc1ed5a964199', '2026-06-03 04:02:39', '2026-05-04 04:02:39'),
(66, 3, '15fdf4ecb736bcebe4371c8c23ec40a64f11528557f6520d7a0311c9a03fdadc', '2026-06-03 04:03:52', '2026-05-04 04:03:52'),
(67, 3, 'fb743e4db219a1a4601fdac650c5f478fc5413a59ba62f2d5caac0d0d7ac123a', '2026-06-03 04:34:45', '2026-05-04 04:34:45'),
(68, 4, '9c1339cd6a1724f10c153fe92015ddcbff6ef29e5b1f50c89a1d881940fcd937', '2026-06-03 04:36:04', '2026-05-04 04:36:04'),
(69, 3, '77a203846ab41556ed25bd7e94bf3bec8c8fb1f25ab1d196e8118c8e1d45161a', '2026-06-03 04:42:39', '2026-05-04 04:42:39'),
(70, 3, 'c8292b1f6e5a41e4e774face837801f5a1676160a80d2f28f5a2091ae2509538', '2026-06-03 04:49:14', '2026-05-04 04:49:14'),
(71, 3, '4551377076054d15ec7d48f06930f9247393d08faddb64fd2dfbdd2447444168', '2026-06-03 04:51:52', '2026-05-04 04:51:52'),
(72, 3, '47083af7fbcdc1eed91115ed40633defedb2d44f23be313041c887b1dcd45181', '2026-06-03 04:52:34', '2026-05-04 04:52:34'),
(73, 4, '555a1e3ff851f62409d638e61209aca517a1f1368e8328e758bdd4921fc3285b', '2026-06-03 06:21:38', '2026-05-04 06:21:38'),
(74, 4, '22b3829698a493ad7b2b8f4428ad8bc29c762e348c5b8d5d559180707191c63c', '2026-06-03 06:25:22', '2026-05-04 06:25:22'),
(75, 3, '417f256ffbc9b39e3bfb0d089fc6cd2151eb91869b38bcdc12187a1c6a5872b9', '2026-06-03 06:27:23', '2026-05-04 06:27:23'),
(76, 3, '2899ca1b792f349c70a4bdb3f279ff0526b6783d710abbdf9149bbf82c1075b6', '2026-06-03 06:30:10', '2026-05-04 06:30:10'),
(77, 3, '91f3dec8632392383d094f7180db430c0b90e92cfdcd1e0f48f0cf567ca0fefc', '2026-06-03 06:30:26', '2026-05-04 06:30:26'),
(78, 3, '7343b99a3f6708158c8b06c3e4e85173a46085b79f7b060b7ed769790a1073e9', '2026-06-03 06:36:58', '2026-05-04 06:36:58'),
(79, 3, '73fee7fa3f1714a688359b78b399cdaee5ff333ae0b4d7bd24d5f2e1d4723b9b', '2026-06-03 06:37:04', '2026-05-04 06:37:04'),
(80, 4, '4132275715d4f7bf956210f21b40c0a777c66bbf06da6712070544028479dcae', '2026-06-03 06:41:35', '2026-05-04 06:41:35'),
(81, 3, '1c949839ae48ef659c8d84ca7a067465af219f8bf9af98ae8e42c97aadcf8dbc', '2026-06-03 06:49:29', '2026-05-04 06:49:29'),
(82, 3, '4e8eab4d84187e446f7a8e4b57199d5559bd15dd4b6493cbeb9bde8d432b7653', '2026-06-03 06:53:34', '2026-05-04 06:53:34'),
(83, 4, '40bc31bf7e1f0e7b686a28510ebf9314e1b768b843d8f0f275895cc976f5283c', '2026-06-03 06:53:58', '2026-05-04 06:53:58'),
(84, 3, '77973fd5d39265d4b383d5869ef90339c789e8b1ca85aa33694148376241cbf6', '2026-06-03 07:51:20', '2026-05-04 07:51:20'),
(85, 4, 'caaee0b2172e28da2d707a66505c23f6c9c7932cd6486267ffd684476e14f6a2', '2026-06-03 07:52:19', '2026-05-04 07:52:19'),
(86, 3, '5024550447b54497a36efcbd1cfa860cffb55c284655e51e94d4bccf86253e70', '2026-06-03 07:52:41', '2026-05-04 07:52:41'),
(87, 3, '7890553e1089b995e20f73ad1b452c61e586324cf3b8d8d0fff9b27eff07d1cf', '2026-06-03 07:52:41', '2026-05-04 07:52:41'),
(88, 3, '427029ee26bf935baed4563adf46a9fa2e2ee0a86e3c62c0b2118133453052e2', '2026-06-03 07:52:41', '2026-05-04 07:52:41'),
(89, 4, '8751292a402a53c5c97a6deb1e26fb4fc1d6ddc821e9277d9aed0624275d562f', '2026-06-03 07:55:11', '2026-05-04 07:55:11'),
(90, 6, '8e32494b2317271e56dee94fb54053bb480de7d824898a0546147f19c14173c5', '2026-06-03 08:09:12', '2026-05-04 08:09:12'),
(91, 3, 'c7af4540c2d4683e66713326a662bc07ea15f12e60d766faa7ca70fff6df937b', '2026-06-03 08:09:59', '2026-05-04 08:09:59'),
(92, 3, '1b5b1f0d786adb1df06424e8914e03f0d399e0bad4dbad24695f1d399e6b6728', '2026-06-03 08:11:06', '2026-05-04 08:11:06'),
(93, 4, '558d773eb9cf1d00f8904d50ac0107d1ac2428e7f7d44f2c65aedb6fa6203d3e', '2026-06-03 08:12:10', '2026-05-04 08:12:10');

-- --------------------------------------------------------

--
-- Структура таблицы `users`
--

CREATE TABLE `users` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `phone` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('user','moderator') DEFAULT 'user'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `users`
--

INSERT INTO `users` (`id`, `name`, `phone`, `email`, `password`, `role`) VALUES
(3, 'Olivia Carter', '+44 7700 900321', 'olivia@ws-s17.kz', '$2y$10$tyexcN0E3dEfCsXdUPwdtuNKqB9EJxJuPJ4IG7PRxfyI3z6df0gEy', 'moderator'),
(4, 'Ethan Brooks', '+1 202 555 0143', 'ethan@ws-s17.kz', '$2y$10$jZRii1hgQiy4ItiSkKZCl.hybAjqYxN2fzjxQfTEk5jctA/w8MKOW', 'user'),
(5, 'Николай Байлыев', '87005373767', 'bkola684@outlook.com', '$2y$10$Xqmw/1iTRP65NGEDfiI.5eIsfHyFWYEYZh.5xMZXKAlMyw7ok9GW2', 'user'),
(6, 'Николай', '8700537378', 'ran@mail.com', '$2y$10$LOnX65CmbRbAvAWxd3r2EuqjzKiR3eQA/zMMz3UyALwA1tzf7o3.G', 'user');

-- --------------------------------------------------------

--
-- Структура таблицы `views`
--

CREATE TABLE `views` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `advert_id` bigint UNSIGNED NOT NULL,
  `viewed_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `views`
--

INSERT INTO `views` (`id`, `user_id`, `advert_id`, `viewed_at`) VALUES
(23, 4, 15, '2026-05-04 08:15:08'),
(29, 3, 15, '2026-05-04 04:33:47'),
(45, 3, 18, '2026-05-04 04:33:55'),
(175, 3, 4, '2026-05-04 08:10:00'),
(202, 3, 25, '2026-04-30 08:55:34'),
(225, 3, 21, '2026-04-30 08:58:13'),
(233, 3, 26, '2026-05-02 05:53:51'),
(237, 4, 27, '2026-05-04 08:38:06'),
(240, 3, 27, '2026-05-02 05:55:16'),
(243, 4, 28, '2026-05-04 08:28:34'),
(246, 3, 28, '2026-05-04 07:52:10'),
(274, 4, 18, '2026-05-02 06:08:30'),
(297, 4, 29, '2026-05-04 08:17:52'),
(300, 3, 29, '2026-05-04 07:51:38'),
(310, 4, 31, '2026-05-04 04:41:06'),
(335, 4, 5, '2026-05-04 08:36:52'),
(343, 4, 4, '2026-05-04 07:52:20'),
(347, 3, 5, '2026-05-04 07:52:44'),
(351, 4, 30, '2026-05-04 08:05:08');

--
-- Индексы сохранённых таблиц
--

--
-- Индексы таблицы `advantage_services`
--
ALTER TABLE `advantage_services`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_service_advert` (`advert_id`);

--
-- Индексы таблицы `adverts`
--
ALTER TABLE `adverts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_advert_user` (`user_id`),
  ADD KEY `fk_advert_category` (`category_id`);

--
-- Индексы таблицы `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `tokens`
--
ALTER TABLE `tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token_unique` (`token`),
  ADD KEY `fk_token_user` (`user_id`);

--
-- Индексы таблицы `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Индексы таблицы `views`
--
ALTER TABLE `views`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_view` (`user_id`,`advert_id`),
  ADD KEY `advert_id` (`advert_id`);

--
-- AUTO_INCREMENT для сохранённых таблиц
--

--
-- AUTO_INCREMENT для таблицы `advantage_services`
--
ALTER TABLE `advantage_services`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT для таблицы `adverts`
--
ALTER TABLE `adverts`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT для таблицы `categories`
--
ALTER TABLE `categories`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT для таблицы `tokens`
--
ALTER TABLE `tokens`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=94;

--
-- AUTO_INCREMENT для таблицы `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT для таблицы `views`
--
ALTER TABLE `views`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=390;

--
-- Ограничения внешнего ключа сохраненных таблиц
--

--
-- Ограничения внешнего ключа таблицы `advantage_services`
--
ALTER TABLE `advantage_services`
  ADD CONSTRAINT `fk_service_advert` FOREIGN KEY (`advert_id`) REFERENCES `adverts` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `adverts`
--
ALTER TABLE `adverts`
  ADD CONSTRAINT `fk_advert_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_advert_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `tokens`
--
ALTER TABLE `tokens`
  ADD CONSTRAINT `fk_token_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `views`
--
ALTER TABLE `views`
  ADD CONSTRAINT `views_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `views_ibfk_2` FOREIGN KEY (`advert_id`) REFERENCES `adverts` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
