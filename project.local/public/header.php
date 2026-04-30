<?php
/**
 * header.php — шапка сайта, подключается в начале каждой страницы.
 * Содержит: DOCTYPE, мета-теги, подключение CSS, навигацию,
 * кнопку смены темы и вывод flash-сообщений из сессии.
 */
require_once 'includes/functions.php';
?>
<!DOCTYPE html>
<html lang="ru" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PC Shop - Интернет-магазин комплектующих</title>
    <link rel="stylesheet" href="css/style.css">
    <script>
        /**
         * Применяем сохранённую тему ДО рендера страницы,
         * чтобы избежать мигания (flash of unstyled content).
         * Читаем из localStorage и сразу ставим атрибут на <html>.
         */
        (function() {
            var theme = localStorage.getItem('pcshop_theme') || 'light';
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>
</head>
<body>
    <header class="header">
        <div class="container">
            <nav class="nav">
                <!-- Логотип — ссылка на главную -->
                <a href="index.php" class="logo">🖥️ PC Shop</a>

                <!-- Навигационное меню: разное для авторизованных и гостей -->
                <ul class="nav-menu">
                    <?php if (isLoggedIn()): ?>
                        <!-- Меню для авторизованного пользователя -->
                        <li><a href="index.php">Главная</a></li>
                        <li><a href="products.php">Товары</a></li>
                        <li>
                            <!-- Ссылка на корзину с бейджем количества товаров -->
                            <a href="cart.php" class="cart-nav-link">
                                🛒 Корзина
                                <?php
                                // cartCount() возвращает суммарное кол-во единиц в корзине
                                $cnt = cartCount();
                                if ($cnt > 0): ?>
                                    <span class="cart-badge"><?php echo $cnt; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li><a href="settings.php">Настройки</a></li>
                        <!-- Показываем имя пользователя рядом с кнопкой выхода -->
                        <li><a href="logout.php">Выйти (<?php echo htmlspecialchars($_SESSION['user_name']); ?>)</a></li>
                    <?php else: ?>
                        <!-- Меню для незарегистрированного гостя -->
                        <li><a href="login.php">Войти</a></li>
                        <li><a href="register.php">Регистрация</a></li>
                    <?php endif; ?>
                </ul>

                <!-- Кнопка переключения светлой/тёмной темы -->
                <button class="theme-toggle" id="themeToggle" onclick="toggleTheme()" title="Сменить тему">
                    <span id="themeIcon">☀️</span>
                    <span id="themeLabel">Тема</span>
                </button>
            </nav>
        </div>
    </header>

    <main class="main">
        <div class="container">

<?php
// Выводим flash-сообщения из сессии и сразу удаляем их,
// чтобы они не показывались повторно при следующем запросе.
if (isset($_SESSION['error'])) {
    echo '<div class="alert alert-error">' . htmlspecialchars($_SESSION['error']) . '</div>';
    unset($_SESSION['error']);
}
if (isset($_SESSION['success'])) {
    echo '<div class="alert alert-success">' . htmlspecialchars($_SESSION['success']) . '</div>';
    unset($_SESSION['success']);
}
?>

    <script>
        /**
         * Переключает тему между светлой и тёмной.
         * Сохраняет выбор в localStorage — тема сохраняется между сессиями.
         */
        function toggleTheme() {
            var html    = document.documentElement;
            var current = html.getAttribute('data-theme');
            var next    = current === 'dark' ? 'light' : 'dark';

            html.setAttribute('data-theme', next);
            localStorage.setItem('pcshop_theme', next);
            updateToggleUI(next); // обновляем иконку и текст кнопки
        }

        /**
         * Обновляет иконку и подпись кнопки темы в зависимости от текущей темы.
         * @param {string} theme - 'light' или 'dark'
         */
        function updateToggleUI(theme) {
            var icon  = document.getElementById('themeIcon');
            var label = document.getElementById('themeLabel');
            if (theme === 'dark') {
                icon.textContent  = '🌙';
                label.textContent = 'Светлая'; // показываем куда переключимся
            } else {
                icon.textContent  = '☀️';
                label.textContent = 'Тёмная';
            }
        }

        // Инициализируем UI кнопки при загрузке страницы
        (function() {
            var theme = localStorage.getItem('pcshop_theme') || 'light';
            updateToggleUI(theme);
        })();
    </script>
