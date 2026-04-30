<?php
/**
 * cart.php — страница корзины покупок.
 * Обрабатывает POST-действия: add, remove, update, clear.
 * После любого действия делает редирект (PRG-паттерн),
 * чтобы обновление страницы не повторяло последнее действие.
 */
require_once 'includes/functions.php';

// Корзина доступна только авторизованным пользователям
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

// Обработка POST-запросов (добавление, удаление, изменение количества)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action    = $_POST['action']     ?? '';
    $productId = (int)($_POST['product_id'] ?? 0);
    $redirect  = $_POST['redirect']   ?? 'cart.php';

    // Whitelist редиректа — защита от open redirect атаки.
    // Разрешаем возврат только на страницы нашего сайта.
    $allowed      = ['cart.php', 'products.php'];
    $redirectBase = strtok($redirect, '?'); // берём только путь без параметров
    if (!in_array($redirectBase, $allowed)) $redirect = 'cart.php';

    // Выполняем нужное действие с корзиной
    switch ($action) {
        case 'add':
            // Добавляем товар (или увеличиваем количество если уже есть)
            cartAdd($productId);
            break;

        case 'remove':
            // Полностью убираем товар из корзины
            cartRemove($productId);
            break;

        case 'update':
            // Устанавливаем точное количество (кнопки + и −)
            $qty = (int)($_POST['qty'] ?? 1);
            cartSetQty($productId, $qty); // если qty=0 — товар удалится
            break;

        case 'clear':
            // Очищаем всю корзину целиком
            cartClear();
            break;
    }

    // PRG: редиректим после POST чтобы F5 не повторял действие
    header('Location: ' . $redirect);
    exit();
}

// Загружаем содержимое корзины с полными данными товаров
$items = cartItems();
// Считаем итоговую сумму
$total = cartTotal();

require_once 'header.php';
?>

<div class="cart-page">
    <div class="products-header">
        <h2>🛒 Корзина</h2>
        <a href="products.php" class="btn btn-secondary">← Продолжить покупки</a>
    </div>

    <?php if (empty($items)): ?>
        <!-- Корзина пуста — показываем заглушку -->
        <div class="empty-state">
            <p>Ваша корзина пуста.</p>
            <a href="products.php" class="btn btn-primary">Перейти в каталог</a>
        </div>
    <?php else: ?>

        <!-- Основной макет: список товаров + блок итогов -->
        <div class="cart-layout">

            <!-- Список позиций корзины -->
            <div class="cart-items">
                <?php foreach ($items as $item):
                    $p        = $item['product']; // данные товара из каталога
                    $qty      = $item['qty'];      // количество в корзине
                    $subtotal = $p['price'] * $qty; // стоимость позиции
                ?>
                <div class="cart-item">
                    <!-- Информация о товаре -->
                    <div class="cart-item-info">
                        <span class="product-category" style="font-size:0.75rem;padding:3px 10px;margin-bottom:6px;display:inline-block">
                            <?php echo htmlspecialchars($p['category']); ?>
                        </span>
                        <h3><?php echo htmlspecialchars($p['name']); ?></h3>
                        <p class="product-brand" style="font-size:0.82rem"><?php echo htmlspecialchars($p['brand']); ?></p>
                        <!-- Цена за одну штуку -->
                        <p class="cart-item-price"><?php echo number_format($p['price'], 0, '.', ' '); ?> ₽ / шт.</p>
                    </div>

                    <!-- Управление количеством и удаление -->
                    <div class="cart-item-controls">
                        <!-- Форма изменения количества: кнопки − и + отправляют qty напрямую -->
                        <form method="POST" action="cart.php" class="qty-form">
                            <input type="hidden" name="action"     value="update">
                            <input type="hidden" name="product_id" value="<?php echo $p['id']; ?>">
                            <!-- Кнопка − уменьшает qty на 1 (при qty=1 товар удалится) -->
                            <button type="submit" name="qty" value="<?php echo $qty - 1; ?>" class="qty-btn">−</button>
                            <span class="qty-value"><?php echo $qty; ?></span>
                            <!-- Кнопка + увеличивает qty на 1 -->
                            <button type="submit" name="qty" value="<?php echo $qty + 1; ?>" class="qty-btn">+</button>
                        </form>

                        <!-- Итоговая стоимость позиции (цена × количество) -->
                        <span class="cart-item-subtotal"><?php echo number_format($subtotal, 0, '.', ' '); ?> ₽</span>

                        <!-- Кнопка удаления товара из корзины -->
                        <form method="POST" action="cart.php">
                            <input type="hidden" name="action"     value="remove">
                            <input type="hidden" name="product_id" value="<?php echo $p['id']; ?>">
                            <button type="submit" class="cart-remove-btn" title="Удалить">✕</button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Блок итогов и оформления заказа -->
            <div class="cart-summary">
                <h3>Итого</h3>
                <!-- Общее количество единиц товаров -->
                <div class="cart-summary-row">
                    <span>Товаров:</span>
                    <span><?php echo cartCount(); ?> шт.</span>
                </div>
                <!-- Итоговая сумма -->
                <div class="cart-summary-row cart-summary-total">
                    <span>Сумма:</span>
                    <span><?php echo number_format($total, 0, '.', ' '); ?> ₽</span>
                </div>
                <!-- Кнопка оформления (функционал в разработке) -->
                <button class="btn btn-primary" style="width:100%;margin-top:16px"
                        onclick="alert('Функция оформления заказа в разработке')">
                    Оформить заказ
                </button>
                <!-- Кнопка очистки всей корзины -->
                <form method="POST" action="cart.php" style="margin-top:10px">
                    <input type="hidden" name="action" value="clear">
                    <button type="submit" class="btn btn-secondary" style="width:100%"
                            onclick="return confirm('Очистить корзину?')">Очистить корзину</button>
                </form>
            </div>
        </div>

    <?php endif; ?>
</div>

<?php require_once 'footer.php'; ?>
