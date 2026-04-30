<?php
/**
 * logout.php — выход из системы.
 * Вызывает logoutUser() которая уничтожает сессию,
 * удаляет cookie автовхода и редиректит на login.php.
 * Страница не выводит HTML — только выполняет действие.
 */
require_once 'includes/functions.php';
logoutUser();
?>
