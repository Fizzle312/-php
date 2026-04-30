<?php
/**
 * view_product.php — страница детального просмотра товара.
 * Доступна только авторизованным пользователям.
 * Использует getItemByIdGlobal() — товар виден всем, не только владельцу.
 */
require_once 'includes/functions.php';

// Только для авторизованных
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

// Получаем ID товара из GET-параметра
$id      = $_GET['id'] ?? 0;
// Ищем товар в глобальном каталоге (без привязки к пользователю)
$product = getItemByIdGlobal($id);

// Если товар не найден — редиректим с ошибкой
if (!$product) {
    $_SESSION['error'] = "Товар не найден";
    header('Location: products.php');
    exit();
}

require_once 'header.php';
?>

<div class="product-detail">
    <!-- Кнопка возврата в каталог -->
    <a href="products.php" class="btn btn-secondary">← Назад к списку</a>

    <div class="product-detail-card">
        <!-- Заголовок: категория, название, бренд -->
        <div class="product-detail-header">
            <span class="product-category"><?php echo htmlspecialchars($product['category']); ?></span>
            <h1><?php echo htmlspecialchars($product['name']); ?></h1>
            <p class="product-brand">Бренд: <?php echo htmlspecialchars($product['brand']); ?></p>
        </div>

        <!-- Изображение товара (если указан URL) -->
        <?php if ($product['image_url']): ?>
        <div class="product-detail-image">
            <img src="<?php echo htmlspecialchars($product['image_url']); ?>"
                 alt="<?php echo htmlspecialchars($product['name']); ?>"
                 onerror="this.src='https://via.placeholder.com/400x300?text=No+Image'">
        </div>
        <?php endif; ?>

        <!-- Цена и наличие на складе -->
        <div class="product-detail-info">
            <div class="product-price"><?php echo number_format($product['price'], 2); ?> ₽</div>
            <!-- Класс in-stock/out-of-stock меняет цвет текста через CSS -->
            <div class="product-stock <?php echo $product['stock'] > 0 ? 'in-stock' : 'out-of-stock'; ?>">
                <?php echo $product['stock'] > 0
                    ? 'В наличии: ' . $product['stock'] . ' шт.'
                    : 'Нет в наличии'; ?>
            </div>
        </div>

        <!-- Полное описание товара -->
        <div class="product-detail-description">
            <h3>Описание товара</h3>
            <!-- nl2br сохраняет переносы строк из описания -->
            <p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
        </div>

        <!-- Дата добавления товара -->
        <div class="product-detail-dates">
            <p>Добавлен: <?php echo date('d.m.Y H:i', strtotime($product['created_at'])); ?></p>
        </div>

        <!-- Кнопка возврата в каталог -->
        <div class="product-detail-actions">
            <a href="products.php" class="btn btn-secondary">← Назад к каталогу</a>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>
