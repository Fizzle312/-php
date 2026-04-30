<?php
/**
 * functions.php — центральный файл с бизнес-логикой приложения.
 * Подключается через require_once во всех страницах.
 * Содержит функции для работы с пользователями, товарами, корзиной и валидацией.
 */

session_start();
/**
 * Возвращает абсолютный путь к папке data/ или к конкретному файлу внутри неё.
 * Использует realpath для защиты от path-traversal атак.
 *
 * @param string $file  Имя файла внутри data/ (необязательно)
 * @return string       Абсолютный путь
 */
function dataPath(string $file = '') : string {
    // __DIR__ — папка includes/, поднимаемся на уровень выше к корню проекта
    $base = realpath(__DIR__ . '/..') ?: dirname(__DIR__);
    $dir  = $base . DIRECTORY_SEPARATOR . 'data';
    return $file === '' ? $dir : $dir . DIRECTORY_SEPARATOR . $file;
}

/**
 * Проверяет существование папки data/ и файлов хранилища.
 * Создаёт их, если они отсутствуют. Вызывается перед любой операцией с файлами.
 */
function ensureDataDir() {
    $dataDir = dataPath();

    // Создаём папку data/ если её нет
    if (!file_exists($dataDir)) {
        mkdir($dataDir, 0755, true);
    }

    // Создаём пустой файл пользователей если его нет
    if (!file_exists($dataDir . '/users.txt')) {
        file_put_contents($dataDir . '/users.txt', '');
    }

    // Создаём пустой файл товаров если его нет
    if (!file_exists($dataDir . '/products.txt')) {
        file_put_contents($dataDir . '/products.txt', '');
    }
}
//  РАБОТА С ПОЛЬЗОВАТЕЛЯМИ

/**
 * Читает всех пользователей из файла users.txt и возвращает массив.
 * Формат строки: login|password_hash|name|email|reg_date
 *
 * @return array  Массив ассоциативных массивов с данными пользователей
 */
function getAllUsers() {
    ensureDataDir();
    $users = [];
    $lines = file(dataPath('users.txt'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    foreach ($lines as $line) {
        $user = explode('|', $line);
        // Пропускаем строки с неполными данными
        if (count($user) >= 5) {
            $users[] = [
                'login'    => $user[0],
                'password' => $user[1], // хеш bcrypt
                'name'     => $user[2],
                'email'    => $user[3],
                'reg_date' => $user[4]
            ];
        }
    }

    return $users;
}

/**
 * Ищет пользователя по логину.
 *
 * @param string $login  Логин для поиска
 * @return array|null    Данные пользователя или null если не найден
 */
function findUserByLogin($login) {
    $users = getAllUsers();
    foreach ($users as $user) {
        if ($user['login'] === $login) {
            return $user;
        }
    }
    return null;
}

/**
 * Добавляет нового пользователя в конец файла users.txt.
 *
 * @param array $user  Ассоциативный массив с полями: login, password, name, email, reg_date
 */
function saveUser($user) {
    ensureDataDir();
    // Собираем строку через разделитель |
    $line = implode('|', [
        $user['login'],
        $user['password'],
        $user['name'],
        $user['email'],
        $user['reg_date']
    ]) . PHP_EOL;

    // FILE_APPEND — дописываем в конец, LOCK_EX — блокируем файл на время записи
    file_put_contents(dataPath('users.txt'), $line, FILE_APPEND | LOCK_EX);
}

/**
 * Обновляет данные существующего пользователя.
 * Перезаписывает весь файл с изменёнными данными нужного пользователя.
 *
 * @param string $login    Логин пользователя которого нужно обновить
 * @param array  $newData  Поля для обновления (name, email, password и т.д.)
 * @return bool            true если пользователь найден и обновлён
 */
function updateUser($login, $newData) {
    $users   = getAllUsers();
    $updated = false;
    $newLines = [];

    foreach ($users as $user) {
        // Если это нужный пользователь — мержим новые данные поверх старых
        if ($user['login'] === $login) {
            $user    = array_merge($user, $newData);
            $updated = true;
        }
        $newLines[] = implode('|', [
            $user['login'],
            $user['password'],
            $user['name'],
            $user['email'],
            $user['reg_date']
        ]);
    }

    if ($updated) {
        file_put_contents(dataPath('users.txt'), implode(PHP_EOL, $newLines) . PHP_EOL);
    }

    return $updated;
}
//  РАБОТА С ТОВАРАМИ

/**
 * Разбирает одну строку из products.txt в ассоциативный массив.
 * Формат строки: id|user_login|name|category|price|description|brand|stock|image_url|created_at
 *
 * @param string $line  Строка из файла
 * @return array|null   Массив с данными товара или null если строка некорректна
 */
function parseProductLine($line) {
    $product = explode('|', $line);

    // Проверяем что в строке достаточно полей
    if (count($product) >= 10) {
        return [
            'id'          => $product[0],
            'user_login'  => $product[1], // владелец товара
            'name'        => $product[2],
            'category'    => $product[3],
            'price'       => $product[4],
            'description' => $product[5],
            'brand'       => $product[6],
            'stock'       => $product[7], // количество на складе
            'image_url'   => $product[8],
            'created_at'  => $product[9]
        ];
    }

    return null;
}

/**
 * Возвращает все товары конкретного пользователя.
 * Используется для личного кабинета — показывает только "свои" товары.
 *
 * @param string $user_login  Логин пользователя
 * @return array              Массив товаров
 */
function getAllItems($user_login) {
    ensureDataDir();
    $products = [];
    $lines    = file(dataPath('products.txt'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    foreach ($lines as $line) {
        $p = parseProductLine($line);
        // Фильтруем только товары нужного пользователя
        if ($p && $p['user_login'] === $user_login) {
            $products[] = $p;
        }
    }

    return $products;
}

/**
 * Возвращает все товары из каталога без фильтрации по пользователю.
 * Используется для публичного каталога, главной страницы и админ-панели.
 *
 * @return array  Все товары из products.txt
 */
function getAllItemsGlobal() {
    ensureDataDir();
    $products = [];
    $lines    = file(dataPath('products.txt'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    foreach ($lines as $line) {
        $p = parseProductLine($line);
        if ($p) $products[] = $p;
    }

    return $products;
}

/**
 * Ищет товар по ID среди всех товаров каталога (без привязки к пользователю).
 * Используется на странице просмотра товара и в корзине.
 *
 * @param int $id  ID товара
 * @return array|null  Данные товара или null если не найден
 */
function getItemByIdGlobal($id) {
    $products = getAllItemsGlobal();
    foreach ($products as $p) {
        if ($p['id'] == $id) return $p;
    }
    return null;
}

/**
 * Обновляет цену товара по его ID.
 * Используется в админ-панели для быстрого редактирования цены.
 *
 * @param int   $id     ID товара
 * @param float $price  Новая цена
 * @return bool         true если товар найден и цена обновлена
 */
function updateItemPrice($id, $price) {
    $allLines = file(dataPath('products.txt'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $newLines = [];
    $updated  = false;

    foreach ($allLines as $line) {
        $product = explode('|', $line);
        if ($product[0] == $id) {
            $product[4] = $price; // поле price — индекс 4
            $newLines[] = implode('|', $product);
            $updated    = true;
        } else {
            $newLines[] = $line;
        }
    }

    if ($updated) {
        file_put_contents(dataPath('products.txt'), implode(PHP_EOL, $newLines) . PHP_EOL);
    }

    return $updated;
}

/**
 * Удаляет товар по ID без проверки владельца.
 * Используется только в админ-панели.
 *
 * @param int $id  ID товара для удаления
 * @return bool    true если товар найден и удалён
 */
function deleteItemGlobal($id) {
    $allLines = file(dataPath('products.txt'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $newLines = [];
    $deleted  = false;

    foreach ($allLines as $line) {
        $product = explode('|', $line);
        if ($product[0] == $id) {
            $deleted = true;
            continue; // пропускаем строку — тем самым удаляем товар
        }
        $newLines[] = $line;
    }

    if ($deleted) {
        file_put_contents(dataPath('products.txt'), implode(PHP_EOL, $newLines) . PHP_EOL);
    }

    return $deleted;
}

/**
 * Возвращает следующий свободный ID для нового товара в глобальном каталоге.
 * Находит максимальный существующий ID и прибавляет 1.
 *
 * @return int  Новый уникальный ID
 */
function getNextIdGlobal() {
    $products = getAllItemsGlobal();
    $maxId    = 0;
    foreach ($products as $p) {
        if ($p['id'] > $maxId) $maxId = $p['id'];
    }
    return $maxId + 1;
}

/**
 * Добавляет новый товар в каталог от имени администратора.
 * Используется в админ-панели.
 *
 * @param array $data  Данные товара: name, category, price, description, brand, stock, image_url
 * @return int         ID созданного товара
 */
function saveItemGlobal($data) {
    ensureDataDir();
    $id = getNextIdGlobal();

    $line = implode('|', [
        $id,
        'admin',                  // все товары через админку принадлежат пользователю 'admin'
        $data['name'],
        $data['category'],
        $data['price'],
        $data['description'],
        $data['brand'],
        $data['stock'],
        $data['image_url'] ?? '', // URL изображения необязателен
        date('Y-m-d H:i:s')      // дата добавления — текущее время
    ]) . PHP_EOL;

    file_put_contents(dataPath('products.txt'), $line, FILE_APPEND | LOCK_EX);

    return $id;
}

/**
 * Ищет товар по ID среди товаров конкретного пользователя.
 * Используется для проверки прав доступа при редактировании/удалении.
 *
 * @param int    $id          ID товара
 * @param string $user_login  Логин пользователя-владельца
 * @return array|null         Данные товара или null если не найден / не принадлежит пользователю
 */
function getItemById($id, $user_login) {
    $products = getAllItems($user_login);
    foreach ($products as $product) {
        if ($product['id'] == $id) {
            return $product;
        }
    }
    return null;
}

/**
 * Возвращает следующий свободный ID для товаров конкретного пользователя.
 *
 * @param string $user_login  Логин пользователя
 * @return int                Новый уникальный ID
 */
function getNextId($user_login) {
    $products = getAllItems($user_login);
    $maxId    = 0;
    foreach ($products as $product) {
        if ($product['id'] > $maxId) {
            $maxId = $product['id'];
        }
    }
    return $maxId + 1;
}

/**
 * Добавляет новый товар от имени конкретного пользователя.
 *
 * @param string $user_login  Логин владельца товара
 * @param array  $data        Данные товара: name, category, price, description, brand, stock, image_url
 * @return int                ID созданного товара
 */
function saveItem($user_login, $data) {
    ensureDataDir();
    $id = getNextId($user_login);

    $line = implode('|', [
        $id,
        $user_login,
        $data['name'],
        $data['category'],
        $data['price'],
        $data['description'],
        $data['brand'],
        $data['stock'],
        $data['image_url'],
        date('Y-m-d H:i:s')
    ]) . PHP_EOL;

    file_put_contents(dataPath('products.txt'), $line, FILE_APPEND | LOCK_EX);

    return $id;
}

/**
 * Обновляет все поля товара (кроме ID, владельца и даты создания).
 * Проверяет что товар принадлежит указанному пользователю.
 *
 * @param int    $id          ID товара
 * @param string $user_login  Логин владельца (для проверки прав)
 * @param array  $data        Новые данные товара
 * @return bool               true если товар найден и обновлён
 */
function updateItem($id, $user_login, $data) {
    $allLines = file(dataPath('products.txt'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $newLines = [];
    $updated  = false;

    foreach ($allLines as $line) {
        $product = explode('|', $line);
        // Обновляем только если совпадает и ID и владелец
        if ($product[0] == $id && $product[1] === $user_login) {
            $newLines[] = implode('|', [
                $id,
                $user_login,
                $data['name'],
                $data['category'],
                $data['price'],
                $data['description'],
                $data['brand'],
                $data['stock'],
                $data['image_url'],
                $product[9] // сохраняем оригинальную дату создания
            ]);
            $updated = true;
        } else {
            $newLines[] = $line;
        }
    }

    if ($updated) {
        file_put_contents(dataPath('products.txt'), implode(PHP_EOL, $newLines) . PHP_EOL);
    }

    return $updated;
}

/**
 * Удаляет товар по ID с проверкой владельца.
 * Пользователь может удалить только свой товар.
 *
 * @param int    $id          ID товара
 * @param string $user_login  Логин владельца
 * @return bool               true если товар найден и удалён
 */
function deleteItem($id, $user_login) {
    $allLines = file(dataPath('products.txt'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $newLines = [];
    $deleted  = false;

    foreach ($allLines as $line) {
        $product = explode('|', $line);
        // Удаляем только если совпадает и ID и владелец
        if ($product[0] == $id && $product[1] === $user_login) {
            $deleted = true;
            continue;
        }
        $newLines[] = $line;
    }

    if ($deleted) {
        file_put_contents(dataPath('products.txt'), implode(PHP_EOL, $newLines) . PHP_EOL);
    }

    return $deleted;
}

// ============================================================
//  КОРЗИНА (хранится в $_SESSION['cart'])
//  Структура: ['cart'] = [ product_id => quantity, ... ]
// ============================================================

/**
 * Добавляет товар в корзину или увеличивает его количество.
 *
 * @param int $productId  ID товара
 * @param int $qty        Количество для добавления (по умолчанию 1)
 */
function cartAdd($productId, $qty = 1) {
    $productId = (int)$productId;
    $qty       = max(1, (int)$qty); // минимум 1

    if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

    // Если товар уже в корзине — прибавляем, иначе устанавливаем
    $_SESSION['cart'][$productId] = ($_SESSION['cart'][$productId] ?? 0) + $qty;
}

/**
 * Полностью удаляет товар из корзины.
 *
 * @param int $productId  ID товара
 */
function cartRemove($productId) {
    unset($_SESSION['cart'][(int)$productId]);
}

/**
 * Устанавливает точное количество товара в корзине.
 * Если qty <= 0 — удаляет товар из корзины.
 *
 * @param int $productId  ID товара
 * @param int $qty        Новое количество
 */
function cartSetQty($productId, $qty) {
    $productId = (int)$productId;
    $qty       = (int)$qty;

    if ($qty <= 0) {
        cartRemove($productId); // убираем товар если количество обнулилось
    } else {
        $_SESSION['cart'][$productId] = $qty;
    }
}

/**
 * Полностью очищает корзину.
 */
function cartClear() {
    $_SESSION['cart'] = [];
}

/**
 * Возвращает содержимое корзины с полными данными о товарах.
 * Для каждой позиции подгружает актуальные данные товара из каталога.
 *
 * @return array  Массив вида [['product' => [...], 'qty' => int], ...]
 */
function cartItems() : array {
    if (empty($_SESSION['cart'])) return [];

    $result = [];
    foreach ($_SESSION['cart'] as $id => $qty) {
        $p = getItemByIdGlobal($id);
        // Пропускаем товары которые были удалены из каталога
        if ($p) $result[] = ['product' => $p, 'qty' => $qty];
    }

    return $result;
}

/**
 * Возвращает общее количество единиц товаров в корзине (сумму всех qty).
 * Используется для бейджа на иконке корзины.
 *
 * @return int  Суммарное количество
 */
function cartCount() : int {
    if (empty($_SESSION['cart'])) return 0;
    return array_sum($_SESSION['cart']);
}

/**
 * Считает итоговую сумму корзины.
 *
 * @return float  Сумма в рублях
 */
function cartTotal() : float {
    $total = 0;
    foreach (cartItems() as $item) {
        $total += $item['product']['price'] * $item['qty'];
    }
    return $total;
}

// ============================================================
//  ВАЛИДАЦИЯ ВХОДНЫХ ДАННЫХ
// ============================================================

/**
 * Проверяет логин: минимум 3 символа, только латиница/цифры/подчёркивание.
 *
 * @param string $login
 * @return true|string  true если валиден, строка с ошибкой если нет
 */
function validateLogin($login) {
    if (strlen($login) < 3) {
        return "Логин должен содержать минимум 3 символа";
    }
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $login)) {
        return "Логин может содержать только буквы, цифры и знак подчеркивания";
    }
    return true;
}

/**
 * Проверяет пароль: минимум 6 символов.
 *
 * @param string $password
 * @return true|string
 */
function validatePassword($password) {
    if (strlen($password) < 6) {
        return "Пароль должен содержать минимум 6 символов";
    }
    return true;
}

/**
 * Проверяет имя пользователя: минимум 2 символа, только буквы (рус/лат), пробелы и дефис.
 *
 * @param string $name
 * @return true|string
 */
function validateName($name) {
    if (strlen($name) < 2) {
        return "Имя должно содержать минимум 2 символа";
    }
    if (!preg_match('/^[a-zA-Zа-яА-ЯёЁ\s\-]+$/u', $name)) {
        return "Имя может содержать только буквы";
    }
    return true;
}

/**
 * Проверяет email через встроенный PHP-фильтр.
 *
 * @param string $email
 * @return true|string
 */
function validateEmail($email) {
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return "Введите корректный email адрес";
    }
    return true;
}

/**
 * Проверяет название товара: минимум 3 символа.
 *
 * @param string $name
 * @return true|string
 */
function validateProductName($name) {
    if (strlen($name) < 3) {
        return "Название товара должно содержать минимум 3 символа";
    }
    return true;
}

/**
 * Проверяет цену: должна быть положительным числом.
 *
 * @param mixed $price
 * @return true|string
 */
function validatePrice($price) {
    if (!is_numeric($price) || $price <= 0) {
        return "Цена должна быть положительным числом";
    }
    return true;
}

/**
 * Проверяет количество на складе: целое неотрицательное число.
 *
 * @param mixed $stock
 * @return true|string
 */
function validateStock($stock) {
    if (!is_numeric($stock) || $stock < 0 || floor($stock) != $stock) {
        return "Количество должно быть целым неотрицательным числом";
    }
    return true;
}

// ============================================================
//  АУТЕНТИФИКАЦИЯ
// ============================================================

/**
 * Регистрирует нового пользователя.
 * Проверяет уникальность логина, хеширует пароль и сохраняет запись.
 *
 * @param string $login
 * @param string $password  Пароль в открытом виде (будет захеширован)
 * @param string $name
 * @param string $email
 * @return true|string      true при успехе, строка с ошибкой при неудаче
 */
function registerUser($login, $password, $name, $email) {
    // Проверяем что логин ещё не занят
    if (findUserByLogin($login)) {
        return "Пользователь с таким логином уже существует";
    }

    // Хешируем пароль через bcrypt (PASSWORD_DEFAULT)
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    $user = [
        'login'    => $login,
        'password' => $hashedPassword,
        'name'     => $name,
        'email'    => $email,
        'reg_date' => date('Y-m-d H:i:s')
    ];

    saveUser($user);
    return true;
}

/**
 * Выполняет вход пользователя.
 * Проверяет логин и пароль, записывает данные в сессию.
 * Опционально устанавливает cookie для автовхода ("запомнить меня").
 *
 * @param string $login
 * @param string $password  Пароль в открытом виде
 * @param bool   $remember  Установить cookie на 30 дней
 * @return true|string      true при успехе, строка с ошибкой при неудаче
 */
function loginUser($login, $password, $remember = false) {
    $user = findUserByLogin($login);

    if (!$user) {
        return "Пользователь не найден";
    }

    // Сравниваем введённый пароль с хешем через password_verify
    if (!password_verify($password, $user['password'])) {
        return "Неверный пароль";
    }

    // Записываем данные пользователя в сессию
    $_SESSION['user_login'] = $user['login'];
    $_SESSION['user_name']  = $user['name'];

    // Если выбрано "запомнить меня" — сохраняем cookie на 30 дней
    if ($remember) {
        $token = bin2hex(random_bytes(32)); // случайный токен
        setcookie('remember_token', $token, time() + (30 * 24 * 60 * 60), '/');
        setcookie('remember_login', $login, time() + (30 * 24 * 60 * 60), '/');
    }

    return true;
}

/**
 * Выполняет выход пользователя.
 * Уничтожает сессию, удаляет cookie автовхода и перенаправляет на страницу входа.
 */
function logoutUser() {
    session_destroy();

    // Удаляем cookie автовхода если они были установлены
    if (isset($_COOKIE['remember_token'])) {
        setcookie('remember_token', '', time() - 3600, '/');
        setcookie('remember_login', '', time() - 3600, '/');
    }

    header('Location: login.php');
    exit();
}

/**
 * Проверяет авторизован ли текущий пользователь.
 * Используется на каждой защищённой странице.
 *
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_login']);
}

/**
 * Возвращает данные текущего авторизованного пользователя.
 *
 * @return array|null  Данные пользователя или null если не авторизован
 */
function getCurrentUser() {
    if (isLoggedIn()) {
        return findUserByLogin($_SESSION['user_login']);
    }
    return null;
}

// ------------------------------------------------------------
// Автоматический вход по cookie ("запомнить меня")
// Выполняется при каждом подключении functions.php
// ------------------------------------------------------------
if (!isLoggedIn() && isset($_COOKIE['remember_login'])) {
    $user = findUserByLogin($_COOKIE['remember_login']);
    if ($user) {
        // Восстанавливаем сессию из cookie
        $_SESSION['user_login'] = $user['login'];
        $_SESSION['user_name']  = $user['name'];
    }
}
?>
