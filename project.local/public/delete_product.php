<?php
/**
 * delete_product.php — удаление товара пользователем.
 * Страница не выводит HTML — только выполняет действие и редиректит.
 * Проверяет что пользователь является владельцем товара перед удалением.
 * (Удаление без проверки владельца доступно только в admin.php)
 */
require_once 'includes/functions.php';

// Только для авторизованных
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

// Получаем ID товара из GET-параметра
$id      = $_GET['id'] ?? 0;
// Ищем товар в глобальном каталоге
$product = getItemByIdGlobal($id);

// Товар не найден
if (!$product) {
    $_SESSION['error'] = "Товар не найден";
    header('Location: products.php');
    exit();
}

// Проверка владельца: пользователь может удалить только свой товар.
// Сравниваем user_login товара с логином текущего пользователя из сессии.
if ($product['user_login'] !== $_SESSION['user_login']) {
    $_SESSION['error'] = "У вас нет прав на удаление этого товара";
    header('Location: products.php');
    exit();
}

// Удаляем товар с проверкой владельца (двойная защита)
if (deleteItem($id, $_SESSION['user_login'])) {
    $_SESSION['success'] = "Товар '" . htmlspecialchars($product['name']) . "' успешно удалён";
} else {
    $_SESSION['error'] = "Ошибка при удалении товара";
}

header('Location: products.php');
exit();
?>
