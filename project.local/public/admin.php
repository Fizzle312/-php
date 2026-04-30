<?php
/**
 * admin.php — панель администратора.
 * Доступ защищён паролем (хранится как bcrypt-хеш в константе).
 * Авторизация через отдельную сессионную переменную admin_logged_in,
 * независимую от обычной пользовательской сессии.
 *
 * Возможности:
 *  - Добавление нового товара в каталог
 *  - Удаление товара
 *  - Редактирование цены товара прямо в таблице
 *  - Фильтрация и поиск по таблице товаров
 */
require_once 'includes/functions.php';

// Хеш пароля администратора. Пароль по умолчанию: admin123
// Для смены пароля замените хеш: password_hash('новый_пароль', PASSWORD_DEFAULT)
define('ADMIN_PASSWORD_HASH', '$2y$12$8A.X1zfbSxSq5f5c0X.8zeil4IDq3R2cQ9B6lpqQzSWR5sGIitUTu');

// Обрабатываем все POST-запросы ДО любого вывода HTML,
// чтобы можно было делать header() редиректы
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_action'])) {
    $action = $_POST['admin_action'];

    // --- Вход в админку ---
    if ($action === 'login') {
        $pass = $_POST['admin_password'] ?? '';
        // Сравниваем введённый пароль с хешем через password_verify
        if (password_verify($pass, ADMIN_PASSWORD_HASH)) {
            $_SESSION['admin_logged_in'] = true; // устанавливаем флаг авторизации
        } else {
            $_SESSION['admin_error'] = 'Неверный пароль';
        }
        // Всегда редиректим после POST (PRG-паттерн)
        header('Location: admin.php');
        exit();
    }

    // --- Выход из админки ---
    if ($action === 'logout') {
        unset($_SESSION['admin_logged_in']); // сбрасываем флаг
        header('Location: admin.php');
        exit();
    }

    // Все остальные действия требуют авторизации в админке
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        header('Location: admin.php');
        exit();
    }

    // --- Удаление товара ---
    if ($action === 'delete') {
        $id = intval($_POST['product_id'] ?? 0);
        if ($id > 0) {
            deleteItemGlobal($id); // удаляем без проверки владельца
            $_SESSION['success'] = 'Товар удалён';
        }
        header('Location: admin.php');
        exit();
    }

    // --- Обновление цены товара ---
    if ($action === 'update_price') {
        $id    = intval($_POST['product_id'] ?? 0);
        $price = floatval($_POST['new_price'] ?? 0);
        if ($id > 0 && $price > 0) {
            updateItemPrice($id, $price);
            $_SESSION['success'] = 'Цена обновлена';
        } else {
            $_SESSION['error'] = 'Некорректная цена';
        }
        header('Location: admin.php');
        exit();
    }

    // --- Добавление нового товара ---
    if ($action === 'add_product') {
        // Получаем и очищаем данные формы
        $name        = trim($_POST['name']        ?? '');
        $category    = trim($_POST['category']    ?? '');
        $price       = floatval($_POST['price']   ?? 0);
        $brand       = trim($_POST['brand']       ?? '');
        $stock       = intval($_POST['stock']     ?? 0);
        $description = trim($_POST['description'] ?? '');
        $image_url   = trim($_POST['image_url']   ?? '');

        // Простая валидация обязательных полей
        $addErrors = [];
        if (strlen($name) < 3)   $addErrors[] = 'Название слишком короткое';
        if (empty($category))    $addErrors[] = 'Выберите категорию';
        if ($price <= 0)         $addErrors[] = 'Укажите корректную цену';
        if (empty($brand))       $addErrors[] = 'Укажите бренд';
        if (empty($description)) $addErrors[] = 'Добавьте описание';

        if (empty($addErrors)) {
            // Сохраняем товар от имени 'admin'
            saveItemGlobal([
                'name'        => $name,
                'category'    => $category,
                'price'       => $price,
                'brand'       => $brand,
                'stock'       => $stock,
                'description' => $description,
                'image_url'   => $image_url,
            ]);
            $_SESSION['success'] = 'Товар добавлен';
        } else {
            // Объединяем все ошибки в одну строку
            $_SESSION['error'] = implode('; ', $addErrors);
        }
        header('Location: admin.php');
        exit();
    }
}

// Читаем состояние авторизации для рендера страницы
$adminLoggedIn = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;

// Забираем ошибку входа из сессии и сразу удаляем
$adminError = $_SESSION['admin_error'] ?? '';
unset($_SESSION['admin_error']);

// Список доступных категорий товаров
$categories = ['Процессоры', 'Видеокарты', 'Материнские платы', 'Оперативная память',
               'Накопители', 'Блоки питания', 'Корпуса', 'Мониторы', 'Клавиатуры',
               'Мыши', 'Наушники', 'Ноутбуки', 'Готовые ПК', 'Другое'];

require_once 'header.php';
?>

<?php if (!$adminLoggedIn): ?>
<!-- ===== ФОРМА ВХОДА В АДМИНКУ ===== -->
<div class="admin-login-form">
    <div style="font-size:2.5rem;margin-bottom:12px;">🔐</div>
    <h2>Панель администратора</h2>
    <p>Введите пароль для доступа</p>

    <?php if ($adminError): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($adminError); ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <input type="hidden" name="admin_action" value="login">
        <div class="form-group" style="text-align:left">
            <label for="admin_password">Пароль:</label>
            <input type="password" id="admin_password" name="admin_password"
                   required autofocus placeholder="Введите пароль администратора">
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%">Войти</button>
    </form>
</div>

<?php else: ?>
<!-- ===== ПАНЕЛЬ АДМИНИСТРАТОРА ===== -->
<div class="admin-panel">
    <div class="admin-header">
        <h1>Панель администратора <span class="admin-badge">ADMIN</span></h1>
        <!-- Кнопка выхода из админки (не из аккаунта пользователя) -->
        <form method="POST" action="" style="display:inline">
            <input type="hidden" name="admin_action" value="logout">
            <button type="submit" class="btn btn-secondary btn-sm">Выйти из админки</button>
        </form>
    </div>

    <!-- ===== ФОРМА ДОБАВЛЕНИЯ ТОВАРА ===== -->
    <div class="admin-add-form">
        <h3>➕ Добавить товар</h3>
        <form method="POST" action="">
            <input type="hidden" name="admin_action" value="add_product">
            <div class="admin-form-grid">
                <div class="form-group">
                    <label>Название</label>
                    <input type="text" name="name" required placeholder="Название товара">
                </div>
                <div class="form-group">
                    <label>Категория</label>
                    <select name="category" required>
                        <option value="">Выберите...</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo htmlspecialchars($cat); ?>"><?php echo htmlspecialchars($cat); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Бренд</label>
                    <input type="text" name="brand" required placeholder="Производитель">
                </div>
                <div class="form-group">
                    <label>Цена (₽)</label>
                    <input type="number" name="price" step="0.01" min="1" required placeholder="0.00">
                </div>
                <div class="form-group">
                    <label>Кол-во на складе</label>
                    <input type="number" name="stock" min="0" value="0">
                </div>
                <div class="form-group">
                    <label>URL изображения</label>
                    <input type="url" name="image_url" placeholder="https://...">
                </div>
            </div>
            <div class="form-group" style="margin-top:10px">
                <label>Описание</label>
                <textarea name="description" rows="3" required placeholder="Описание товара..."></textarea>
            </div>
            <button type="submit" class="btn btn-success">Добавить товар</button>
        </form>
    </div>

    <!-- ===== ТАБЛИЦА ВСЕХ ТОВАРОВ ===== -->
    <h2>Все товары (<?php echo count(getAllItemsGlobal()); ?>)</h2>

    <?php
    // Фильтры таблицы (GET-параметры, не сбрасываются при POST)
    $filterCat    = $_GET['cat'] ?? '';
    $filterSearch = $_GET['q']   ?? '';
    $products     = getAllItemsGlobal();

    // Фильтрация по категории
    if ($filterCat) {
        $products = array_filter($products, fn($p) => $p['category'] === $filterCat);
    }
    // Поиск по названию или бренду
    if ($filterSearch) {
        $products = array_filter($products, fn($p) =>
            stripos($p['name'],  $filterSearch) !== false ||
            stripos($p['brand'], $filterSearch) !== false
        );
    }
    ?>

    <!-- Форма фильтрации таблицы (GET, не POST) -->
    <div class="filters" style="margin-bottom:16px">
        <form method="GET" action="" class="filters-form">
            <div class="form-group">
                <input type="text" name="q" placeholder="Поиск по названию/бренду..."
                       value="<?php echo htmlspecialchars($filterSearch); ?>">
            </div>
            <div class="form-group">
                <select name="cat">
                    <option value="">Все категории</option>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo htmlspecialchars($cat); ?>"
                            <?php echo $filterCat === $cat ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($cat); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-secondary btn-sm">Фильтр</button>
            <a href="admin.php" class="btn btn-secondary btn-sm">Сброс</a>
        </form>
    </div>

    <?php if (empty($products)): ?>
        <div class="empty-state"><p>Товары не найдены</p></div>
    <?php else: ?>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Название</th>
                    <th>Категория</th>
                    <th>Бренд</th>
                    <th>Цена</th>   <!-- редактируемое поле -->
                    <th>Склад</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $p): ?>
                <tr>
                    <td><?php echo htmlspecialchars($p['id']); ?></td>
                    <td><?php echo htmlspecialchars($p['name']); ?></td>
                    <td>
                        <span class="product-category" style="font-size:0.78rem;padding:3px 10px">
                            <?php echo htmlspecialchars($p['category']); ?>
                        </span>
                    </td>
                    <td><?php echo htmlspecialchars($p['brand']); ?></td>
                    <td class="price-cell">
                        <!-- Инлайн-форма редактирования цены: поле + кнопка сохранения -->
                        <form method="POST" action="" class="inline-price-form">
                            <input type="hidden" name="admin_action" value="update_price">
                            <input type="hidden" name="product_id"   value="<?php echo $p['id']; ?>">
                            <input type="number"  name="new_price" step="0.01" min="1"
                                   value="<?php echo htmlspecialchars($p['price']); ?>">
                            <button type="submit" class="btn btn-success btn-sm" title="Сохранить цену">✓</button>
                        </form>
                    </td>
                    <td><?php echo htmlspecialchars($p['stock']); ?> шт.</td>
                    <td class="actions-cell">
                        <!-- Форма удаления с подтверждением через confirm() -->
                        <form method="POST" action=""
                              onsubmit="return confirm('Удалить товар «<?php echo htmlspecialchars(addslashes($p['name'])); ?>»?')">
                            <input type="hidden" name="admin_action" value="delete">
                            <input type="hidden" name="product_id"   value="<?php echo $p['id']; ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Удалить</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php require_once 'footer.php'; ?>
