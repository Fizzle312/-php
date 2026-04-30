<?php
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$id = $_GET['id'] ?? 0;
$product = getItemById($id, $_SESSION['user_login']);

if (!$product) {
    $_SESSION['error'] = "Товар не найден или у вас нет прав на его редактирование";
    header('Location: products.php');
    exit();
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $price = $_POST['price'] ?? '';
    $description = trim($_POST['description'] ?? '');
    $brand = trim($_POST['brand'] ?? '');
    $stock = $_POST['stock'] ?? '';
    $image_url = trim($_POST['image_url'] ?? '');
    
    // Валидация
    if (strlen($name) < 3) {
        $errors[] = "Название товара должно содержать минимум 3 символа";
    }
    
    $categories = ['Процессоры', 'Видеокарты', 'Материнские платы', 'Оперативная память', 
                   'Накопители', 'Блоки питания', 'Корпуса', 'Мониторы', 'Клавиатуры', 
                   'Мыши', 'Наушники', 'Ноутбуки', 'Готовые ПК', 'Другое'];
    if (!in_array($category, $categories)) {
        $errors[] = "Выберите корректную категорию";
    }
    
    if (!is_numeric($price) || $price <= 0) {
        $errors[] = "Цена должна быть положительным числом";
    }
    
    if (empty($description)) {
        $errors[] = "Добавьте описание товара";
    }
    
    if (empty($brand)) {
        $errors[] = "Укажите бренд товара";
    }
    
    if (!is_numeric($stock) || $stock < 0 || floor($stock) != $stock) {
        $errors[] = "Количество должно быть целым неотрицательным числом";
    }
    
    if (empty($errors)) {
        $data = [
            'name' => $name,
            'category' => $category,
            'price' => $price,
            'description' => $description,
            'brand' => $brand,
            'stock' => $stock,
            'image_url' => $image_url
        ];
        
        updateItem($id, $_SESSION['user_login'], $data);
        $_SESSION['success'] = "Товар успешно обновлен!";
        header('Location: products.php');
        exit();
    }
}

require_once 'header.php';
?>

<div class="product-form">
    <h2>Редактирование товара: <?php echo htmlspecialchars($product['name']); ?></h2>
    
    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $error): ?>
                <p><?php echo htmlspecialchars($error); ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    
    <form method="POST" action="">
        <div class="form-group">
            <label for="name">Название товара:</label>
            <input type="text" id="name" name="name" required
                   value="<?php echo htmlspecialchars($product['name']); ?>">
        </div>
        
        <div class="form-group">
            <label for="category">Категория:</label>
            <select id="category" name="category" required>
                <option value="">Выберите категорию</option>
                <?php
                $categories = ['Процессоры', 'Видеокарты', 'Материнские платы', 'Оперативная память', 
                               'Накопители', 'Блоки питания', 'Корпуса', 'Мониторы', 'Клавиатуры', 
                               'Мыши', 'Наушники', 'Ноутбуки', 'Готовые ПК', 'Другое'];
                foreach ($categories as $cat):
                ?>
                <option value="<?php echo $cat; ?>" <?php echo $product['category'] === $cat ? 'selected' : ''; ?>>
                    <?php echo $cat; ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label for="brand">Бренд:</label>
            <input type="text" id="brand" name="brand" required
                   value="<?php echo htmlspecialchars($product['brand']); ?>">
        </div>
        
        <div class="form-group">
            <label for="price">Цена (₽):</label>
            <input type="number" id="price" name="price" step="0.01" min="0.01" required
                   value="<?php echo htmlspecialchars($product['price']); ?>">
        </div>
        
        <div class="form-group">
            <label for="stock">Количество на складе:</label>
            <input type="number" id="stock" name="stock" min="0" required
                   value="<?php echo htmlspecialchars($product['stock']); ?>">
        </div>
        
        <div class="form-group">
            <label for="image_url">URL изображения:</label>
            <input type="url" id="image_url" name="image_url"
                   value="<?php echo htmlspecialchars($product['image_url']); ?>">
        </div>
        
        <div class="form-group">
            <label for="description">Описание:</label>
            <textarea id="description" name="description" rows="5" required><?php 
                echo htmlspecialchars($product['description']); 
            ?></textarea>
        </div>
        
        <button type="submit" class="btn btn-primary">Сохранить изменения</button>
        <a href="products.php" class="btn btn-secondary">Отмена</a>
    </form>
</div>

<?php require_once 'footer.php'; ?>