-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Хост: localhost
-- Время создания: Апр 06 2026 г., 09:10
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
(1, 6, 'top', '2026-03-26 09:28:39', '2026-03-29 09:28:39'),
(2, 5, 'vip', '2026-03-26 09:28:39', '2026-04-02 09:28:39');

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
(3, 3, 1, 'LEGO Star Wars Millennium Falcon', 'Легендарный Сокол Тысячелетия. Набор полный, состояние идеальное.', 15000, 'published', '[\"https://example.com/lego1.jpg\"]', '2026-03-26 09:26:42', '2026-03-26 09:48:56'),
(4, 3, 3, 'Geralt of Rivia Statue', 'Коллекционная фигурка Геральта. Ручная роспись, высота 25 см.', 12000, 'published', '[\"https://example.com/geralt.jpg\"]', '2026-03-26 09:26:42', '2026-03-26 09:49:06'),
(5, 4, 2, 'Dungeons & Dragons Starter Set', 'Стартовый набор для игры в D&D. Все кубики и книги в комплекте.', 5500, 'published', '[\"https://example.com/dnd.jpg\"]', '2026-03-26 09:26:42', '2026-03-26 09:52:46'),
(6, 4, 1, 'LEGO Technic Porsche 911', 'Модель Porsche 911 из серии Technic. Коробка не вскрывалась.', 25000, 'published', '[\"https://example.com/porsche.jpg\"]', '2026-03-26 09:26:42', '2026-03-26 09:49:50');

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
(2, 3, '8cd0d4e6d8acce4b6b8ba7f1ab40485015171e3ac4b2c5bc46bda68cc7a3f6a6', '2026-04-25 09:45:25', '2026-03-26 09:45:25');

-- --------------------------------------------------------

--
-- Структура таблицы `users`
--

CREATE TABLE `users` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('user','moderator') DEFAULT 'user'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `users`
--

INSERT INTO `users` (`id`, `name`, `phone`, `email`, `password`, `role`) VALUES
(3, 'Olivia Carter', '+44 7700 900321', 'olivia@ws-s17.kz', '$2y$10$tyexcN0E3dEfCsXdUPwdtuNKqB9EJxJuPJ4IG7PRxfyI3z6df0gEy', 'moderator'),
(4, 'Ethan Brooks', '+1 202 555 0143', 'ethan@ws-s17.kz', '$2y$10$jZRii1hgQiy4ItiSkKZCl.hybAjqYxN2fzjxQfTEk5jctA/w8MKOW', 'user');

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
-- AUTO_INCREMENT для сохранённых таблиц
--

--
-- AUTO_INCREMENT для таблицы `advantage_services`
--
ALTER TABLE `advantage_services`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT для таблицы `adverts`
--
ALTER TABLE `adverts`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT для таблицы `categories`
--
ALTER TABLE `categories`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT для таблицы `tokens`
--
ALTER TABLE `tokens`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT для таблицы `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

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
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
