<?php
/**
 * products.php — страница каталога товаров.
 * Доступна только авторизованным пользователям.
 * Поддерживает фильтрацию по категории, поиск по тексту и сортировку.
 * Каждый товар можно добавить в корзину прямо из каталога.
 */
require_once 'includes/functions.php';

// Защита страницы — только для авторизованных
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

// Читаем параметры фильтрации и сортировки из GET-запроса
$sort     = $_GET['sort']     ?? 'date_desc'; // по умолчанию — новые сначала
$category = $_GET['category'] ?? '';           // фильтр по категории
$search   = $_GET['search']   ?? '';           // текстовый поиск

// Загружаем все товары из каталога
$products = getAllItemsGlobal();

// Фильтрация по категории (если выбрана)
if ($category) {
    $products = array_filter($products, fn($p) => $p['category'] === $category);
}

// Текстовый поиск по названию, описанию и бренду (регистронезависимый)
if ($search) {
    $products = array_filter($products, fn($p) =>
        stripos($p['name'],        $search) !== false ||
        stripos($p['description'], $search) !== false ||
        stripos($p['brand'],       $search) !== false
    );
}

// Сортировка массива товаров по выбранному критерию
usort($products, function($a, $b) use ($sort) {
    switch ($sort) {
        case 'name_asc':   return strcasecmp($a['name'], $b['name']);        // А → Я
        case 'name_desc':  return strcasecmp($b['name'], $a['name']);        // Я → А
        case 'price_asc':  return $a['price'] - $b['price'];                 // дешевле сначала
        case 'price_desc': return $b['price'] - $a['price'];                 // дороже сначала
        case 'date_asc':   return strtotime($a['created_at']) - strtotime($b['created_at']); // старые
        default:           return strtotime($b['created_at']) - strtotime($a['created_at']); // новые
    }
});

// Собираем список уникальных категорий для выпадающего списка фильтра
$categories = [];
foreach (getAllItemsGlobal() as $p) {
    $categories[$p['category']] = true;
}
$categories = array_keys($categories);

require_once 'header.php';
?>

<div class="products-page">
    <div class="products-header">
        <h2>Каталог товаров</h2>
        <!-- Кнопка корзины с бейджем количества товаров -->
        <a href="cart.php" class="btn btn-primary cart-nav-btn">
            🛒 Корзина
            <?php $cnt = cartCount(); if ($cnt > 0): ?>
                <span class="cart-badge"><?php echo $cnt; ?></span>
            <?php endif; ?>
        </a>
    </div>

    <!-- Панель фильтров и поиска -->
    <div class="filters">
        <form method="GET" action="" class="filters-form">
            <!-- Поле текстового поиска -->
            <div class="form-group">
                <input type="text" name="search" placeholder="Поиск по товарам..."
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <!-- Выпадающий список категорий -->
            <div class="form-group">
                <select name="category">
                    <option value="">Все категории</option>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo htmlspecialchars($cat); ?>"
                            <?php echo $category === $cat ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($cat); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <!-- Выбор порядка сортировки -->
            <div class="form-group">
                <select name="sort">
                    <option value="date_desc"  <?php echo $sort === 'date_desc'  ? 'selected' : ''; ?>>Новые сначала</option>
                    <option value="date_asc"   <?php echo $sort === 'date_asc'   ? 'selected' : ''; ?>>Старые сначала</option>
                    <option value="name_asc"   <?php echo $sort === 'name_asc'   ? 'selected' : ''; ?>>По названию (А-Я)</option>
                    <option value="name_desc"  <?php echo $sort === 'name_desc'  ? 'selected' : ''; ?>>По названию (Я-А)</option>
                    <option value="price_asc"  <?php echo $sort === 'price_asc'  ? 'selected' : ''; ?>>Дешевле сначала</option>
                    <option value="price_desc" <?php echo $sort === 'price_desc' ? 'selected' : ''; ?>>Дороже сначала</option>
                </select>
            </div>
            <button type="submit" class="btn btn-secondary">Применить</button>
            <!-- Сброс всех фильтров — просто переход на чистый URL -->
            <a href="products.php" class="btn btn-secondary">Сбросить</a>
        </form>
    </div>

    <!-- Список товаров или сообщение о пустом результате -->
    <?php if (empty($products)): ?>
        <div class="empty-state">
            <p>Ничего не найдено по вашему запросу.</p>
        </div>
    <?php else: ?>
        <div class="products-grid">
            <?php foreach ($products as $product): ?>
            <?php
            // Проверяем есть ли этот товар уже в корзине пользователя
            $inCart = isset($_SESSION['cart'][(int)$product['id']]);
            ?>
            <div class="product-card">
                <div class="product-category"><?php echo htmlspecialchars($product['category']); ?></div>
                <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                <p class="product-brand"><?php echo htmlspecialchars($product['brand']); ?></p>
                <p class="product-price"><?php echo number_format($product['price'], 0, '.', ' '); ?> ₽</p>
                <p class="product-stock">В наличии: <?php echo $product['stock']; ?> шт.</p>
                <div class="product-actions">
                    <a href="view_product.php?id=<?php echo $product['id']; ?>" class="btn btn-secondary">Подробнее</a>

                    <?php if ($inCart): ?>
                        <!-- Товар уже в корзине — показываем ссылку на корзину -->
                        <a href="cart.php" class="btn btn-success">✓ В корзине</a>
                    <?php else: ?>
                        <!-- Форма добавления в корзину.
                             redirect — куда вернуться после добавления (текущий каталог с фильтрами) -->
                        <form method="POST" action="cart.php" style="display:inline">
                            <input type="hidden" name="action"     value="add">
                            <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                            <input type="hidden" name="redirect"
                                   value="products.php?category=<?php echo urlencode($category); ?>&search=<?php echo urlencode($search); ?>&sort=<?php echo urlencode($sort); ?>">
                            <button type="submit" class="btn btn-primary">🛒 В корзину</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'footer.php'; ?>
