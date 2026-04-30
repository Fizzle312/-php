<?php
/**
 * settings.php — страница настроек профиля пользователя.
 * Позволяет изменить имя и email, а также сменить пароль.
 * Обе формы обрабатываются через скрытое поле action.
 */
require_once 'includes/functions.php';

// Только для авторизованных
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

// Загружаем текущие данные пользователя для предзаполнения форм
$currentUser = getCurrentUser();
$errors      = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // --- Обновление имени и email ---
    if ($action === 'update_profile') {
        $name  = trim($_POST['name']  ?? '');
        $email = trim($_POST['email'] ?? '');

        // Валидируем поля
        $nameValidation = validateName($name);
        if ($nameValidation !== true) $errors[] = $nameValidation;

        $emailValidation = validateEmail($email);
        if ($emailValidation !== true) $errors[] = $emailValidation;

        if (empty($errors)) {
            // Обновляем запись в файле и синхронизируем имя в сессии
            updateUser($_SESSION['user_login'], ['name' => $name, 'email' => $email]);
            $_SESSION['user_name'] = $name; // обновляем имя в шапке сразу
            $_SESSION['success']   = "Профиль успешно обновлен!";
            header('Location: settings.php');
            exit();
        }
    }

    // --- Смена пароля ---
    if ($action === 'change_password') {
        $old_password     = $_POST['old_password']     ?? '';
        $new_password     = $_POST['new_password']     ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        // Проверяем что текущий пароль введён верно
        if (!password_verify($old_password, $currentUser['password'])) {
            $errors[] = "Неверный текущий пароль";
        }

        $passwordValidation = validatePassword($new_password);
        if ($passwordValidation !== true) $errors[] = $passwordValidation;

        // Проверяем совпадение нового пароля и подтверждения
        if ($new_password !== $confirm_password) $errors[] = "Новые пароли не совпадают";

        if (empty($errors)) {
            // Хешируем новый пароль и сохраняем
            $hashedPassword = password_hash($new_password, PASSWORD_DEFAULT);
            updateUser($_SESSION['user_login'], ['password' => $hashedPassword]);
            $_SESSION['success'] = "Пароль успешно изменен!";
            header('Location: settings.php');
            exit();
        }
    }
}

require_once 'header.php';
?>

<div class="settings-page">
    <h2>Настройки профиля</h2>

    <!-- Ошибки валидации -->
    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $error): ?>
                <p><?php echo htmlspecialchars($error); ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Секция изменения профиля -->
    <div class="settings-section">
        <h3>Изменить профиль</h3>
        <form method="POST" action="">
            <input type="hidden" name="action" value="update_profile">

            <div class="form-group">
                <label>Логин:</label>
                <!-- Логин нельзя изменить — поле заблокировано -->
                <input type="text" value="<?php echo htmlspecialchars($currentUser['login']); ?>" disabled>
                <small>Логин нельзя изменить</small>
            </div>

            <div class="form-group">
                <label for="name">Имя:</label>
                <input type="text" id="name" name="name" required
                       value="<?php echo htmlspecialchars($currentUser['name']); ?>">
            </div>

            <div class="form-group">
                <label for="email">Email:</label>
                <input type="email" id="email" name="email" required
                       value="<?php echo htmlspecialchars($currentUser['email']); ?>">
            </div>

            <button type="submit" class="btn btn-primary">Сохранить изменения</button>
        </form>
    </div>

    <!-- Секция смены пароля -->
    <div class="settings-section">
        <h3>Сменить пароль</h3>
        <form method="POST" action="">
            <input type="hidden" name="action" value="change_password">

            <div class="form-group">
                <label for="old_password">Текущий пароль:</label>
                <input type="password" id="old_password" name="old_password" required>
            </div>

            <div class="form-group">
                <label for="new_password">Новый пароль:</label>
                <input type="password" id="new_password" name="new_password" required
                       placeholder="Минимум 6 символов">
            </div>

            <div class="form-group">
                <label for="confirm_password">Подтвердите новый пароль:</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>

            <button type="submit" class="btn btn-primary">Изменить пароль</button>
        </form>
    </div>
</div>

<?php require_once 'footer.php'; ?>
