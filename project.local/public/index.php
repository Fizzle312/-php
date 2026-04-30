<?php require_once 'header.php';

$allProducts = getAllItemsGlobal();
$byCategory  = [];
foreach ($allProducts as $p) {
    $byCategory[$p['category']][] = $p;
}

// Топ товары — первые 4 по убыванию цены
$topProducts = $allProducts;
usort($topProducts, fn($a, $b) => $b['price'] - $a['price']);
$topProducts = array_slice($topProducts, 0, 4);

// Новинки — последние 4 по дате
$newProducts = $allProducts;
usort($newProducts, fn($a, $b) => strtotime($b['created_at']) - strtotime($a['created_at']));
$newProducts = array_slice($newProducts, 0, 4);
?>

<!-- ===== HERO BANNER ===== -->
<div class="hero-banner">
    <div class="hero-banner-content">
        <?php if (isLoggedIn()): $u = getCurrentUser(); ?>
            <p class="hero-greeting">Добро пожаловать обратно, <?php echo htmlspecialchars($u['name']); ?>! 👋</p>
        <?php endif; ?>
        <h1>PC Shop — всё для вашего компьютера</h1>
        <p>Процессоры, видеокарты, ноутбуки, периферия и готовые сборки.<br>Лучшие бренды по честным ценам.</p>
        <div class="hero-banner-actions">
            <a href="products.php" class="btn btn-hero-primary">Перейти в каталог</a>
            <?php if (isLoggedIn()): ?>
                <a href="cart.php" class="btn btn-outline">🛒 Моя корзина</a>
            <?php else: ?>
                <a href="register.php" class="btn btn-outline">Зарегистрироваться</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="hero-banner-visual">🖥️</div>
</div>

<!-- ===== USP STRIP ===== -->
<div class="usp-strip">
    <div class="usp-item"><span class="usp-icon">🚚</span><div><strong>Быстрая доставка</strong><p>По всей России</p></div></div>
    <div class="usp-item"><span class="usp-icon">✅</span><div><strong>Гарантия качества</strong><p>Официальные поставщики</p></div></div>
    <div class="usp-item"><span class="usp-icon">💳</span><div><strong>Удобная оплата</strong><p>Карта, наличные, рассрочка</p></div></div>
    <div class="usp-item"><span class="usp-icon">🔧</span><div><strong>Сервисный центр</strong><p>Ремонт и настройка</p></div></div>
</div>

<!-- ===== CATEGORY TILES ===== -->
<section class="home-section">
    <div class="section-header">
        <h2>Категории товаров</h2>
        <a href="products.php" class="section-link">Все товары →</a>
    </div>
    <div class="cat-tiles">
        <?php
        $catIcons = [
            'Процессоры'       => '⚙️',
            'Видеокарты'       => '🎮',
            'Материнские платы'=> '🔌',
            'Оперативная память'=> '💾',
            'Накопители'       => '💿',
            'Блоки питания'    => '⚡',
            'Корпуса'          => '🖥️',
            'Мониторы'         => '🖥️',
            'Клавиатуры'       => '⌨️',
            'Мыши'             => '🖱️',
            'Наушники'         => '🎧',
            'Ноутбуки'         => '💻',
            'Готовые ПК'       => '🖥️',
            'Другое'           => '📦',
        ];
        foreach ($catIcons as $cat => $icon):
            $cnt = count($byCategory[$cat] ?? []);
            if ($cnt === 0) continue;
        ?>
        <a href="products.php?category=<?php echo urlencode($cat); ?>" class="cat-tile">
            <span class="cat-tile-icon"><?php echo $icon; ?></span>
            <span class="cat-tile-name"><?php echo htmlspecialchars($cat); ?></span>
            <span class="cat-tile-count"><?php echo $cnt; ?> товаров</span>
        </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- ===== TOP PRODUCTS ===== -->
<section class="home-section">
    <div class="section-header">
        <h2>🔥 Топ предложения</h2>
        <a href="products.php?sort=price_desc" class="section-link">Смотреть все →</a>
    </div>
    <div class="home-products-grid">
        <?php foreach ($topProducts as $p):
            $inCart = isLoggedIn() && isset($_SESSION['cart'][(int)$p['id']]);
        ?>
        <div class="home-product-card">
            <div class="home-product-cat"><?php echo htmlspecialchars($p['category']); ?></div>
            <div class="home-product-body">
                <p class="home-product-brand"><?php echo htmlspecialchars($p['brand']); ?></p>
                <h3><?php echo htmlspecialchars($p['name']); ?></h3>
                <p class="home-product-desc"><?php echo mb_strimwidth(htmlspecialchars($p['description']), 0, 80, '...'); ?></p>
            </div>
            <div class="home-product-footer">
                <span class="home-product-price"><?php echo number_format($p['price'], 0, '.', ' '); ?> ₽</span>
                <?php if (isLoggedIn()): ?>
                    <?php if ($inCart): ?>
                        <a href="cart.php" class="btn btn-success btn-sm">✓ В корзине</a>
                    <?php else: ?>
                        <form method="POST" action="cart.php">
                            <input type="hidden" name="action"     value="add">
                            <input type="hidden" name="product_id" value="<?php echo $p['id']; ?>">
                            <input type="hidden" name="redirect"   value="index.php">
                            <button type="submit" class="btn btn-primary btn-sm">В корзину</button>
                        </form>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="login.php" class="btn btn-secondary btn-sm">Войти</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- ===== NEW ARRIVALS ===== -->
<section class="home-section">
    <div class="section-header">
        <h2>🆕 Новинки</h2>
        <a href="products.php?sort=date_desc" class="section-link">Смотреть все →</a>
    </div>
    <div class="home-products-grid">
        <?php foreach ($newProducts as $p):
            $inCart = isLoggedIn() && isset($_SESSION['cart'][(int)$p['id']]);
        ?>
        <div class="home-product-card">
            <div class="home-product-cat"><?php echo htmlspecialchars($p['category']); ?></div>
            <div class="home-product-body">
                <p class="home-product-brand"><?php echo htmlspecialchars($p['brand']); ?></p>
                <h3><?php echo htmlspecialchars($p['name']); ?></h3>
                <p class="home-product-desc"><?php echo mb_strimwidth(htmlspecialchars($p['description']), 0, 80, '...'); ?></p>
            </div>
            <div class="home-product-footer">
                <span class="home-product-price"><?php echo number_format($p['price'], 0, '.', ' '); ?> ₽</span>
                <?php if (isLoggedIn()): ?>
                    <?php if ($inCart): ?>
                        <a href="cart.php" class="btn btn-success btn-sm">✓ В корзине</a>
                    <?php else: ?>
                        <form method="POST" action="cart.php">
                            <input type="hidden" name="action"     value="add">
                            <input type="hidden" name="product_id" value="<?php echo $p['id']; ?>">
                            <input type="hidden" name="redirect"   value="index.php">
                            <button type="submit" class="btn btn-primary btn-sm">В корзину</button>
                        </form>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="login.php" class="btn btn-secondary btn-sm">Войти</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- ===== ABOUT STRIP ===== -->
<section class="about-strip">
    <div class="about-strip-text">
        <h2>О магазине PC Shop</h2>
        <p>Мы работаем с 2015 года и специализируемся на продаже компьютерной техники и комплектующих. В нашем каталоге более <?php echo count($allProducts); ?> позиций от ведущих мировых производителей: Intel, AMD, NVIDIA, ASUS, MSI, Corsair и других.</p>
        <p style="margin-top:10px">Все товары сертифицированы и поставляются с официальной гарантией производителя.</p>
    </div>
    <div class="about-strip-stats">
        <div class="about-stat"><strong><?php echo count($allProducts); ?>+</strong><span>товаров</span></div>
        <div class="about-stat"><strong><?php echo count($byCategory); ?></strong><span>категорий</span></div>
        <div class="about-stat"><strong>10+</strong><span>брендов</span></div>
        <div class="about-stat"><strong>2015</strong><span>год основания</span></div>
    </div>
</section>

<?php require_once 'footer.php'; ?>
