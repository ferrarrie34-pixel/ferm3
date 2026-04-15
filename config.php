<?php
// Конфигурация базы данных
// Заполни свои данные от Beget
define('DB_HOST', 'localhost');
define('DB_NAME', 'farm_shop');       // Имя базы данных
define('DB_USER', 'farm_shop_user'); // Имя пользователя MySQL
define('DB_PASS', 'your_password');  // Пароль MySQL
define('DB_CHARSET', 'utf8mb4');

// Настройки сайта
define('SITE_NAME', 'Фермерский Рынок');
define('SITE_URL', 'https://yourdomain.ru'); // Замените на ваш домен

// Настройки доставки (в рублях)
define('DELIVERY_COURIER_BASE', 300);    // Базовая стоимость курьерской доставки
define('DELIVERY_COURIER_PER_KG', 30);  // Доп. стоимость за каждый кг (если вес > 5 кг)
define('DELIVERY_POST_BASE', 450);       // Почта России
define('DELIVERY_FREE_FROM', 3000);      // Бесплатная доставка от этой суммы

// Подключение к базе данных
function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            die('Ошибка подключения к базе данных: ' . $e->getMessage());
        }
    }
    return $pdo;
}

// Функция для безопасного вывода
function e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

// Генерация номера заказа
function generateOrderNumber() {
    return 'FM' . date('Ymd') . strtoupper(substr(md5(uniqid()), 0, 5));
}

// Форматирование цены
function formatPrice($price) {
    return number_format($price, 0, ',', ' ') . ' ₽';
}
?>
