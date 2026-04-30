<?php
/**
 * register.php — страница регистрации нового пользователя.
 * Валидирует все поля, проверяет совпадение паролей,
 * затем вызывает registerUser() и редиректит на login.php.
 */
require_once 'includes/functions.php';

// Уже залогинен — регистрация не нужна
if (isLoggedIn()) {
    header('Location: index.php');
    exit();
}

$errors  = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Получаем данные формы
    $login            = trim($_POST['login']            ?? '');
    $password         = $_POST['password']              ?? '';
    $confirm_password = $_POST['confirm_password']      ?? '';
    $name             = trim($_POST['name']             ?? '');
    $email            = trim($_POST['email']            ?? '');

    // Валидируем каждое поле через функции из functions.php
    // Каждая функция возвращает true или строку с ошибкой
    $loginValidation = validateLogin($login);
    if ($loginValidation !== true) $errors[] = $loginValidation;

    $passwordValidation = validatePassword($password);
    if ($passwordValidation !== true) $errors[] = $passwordValidation;

    // Проверяем что оба пароля совпадают
    if ($password !== $confirm_password) $errors[] = "Пароли не совпадают";

    $nameValidation = validateName($name);
    if ($nameValidation !== true) $errors[] = $nameValidation;

    $emailValidation = validateEmail($email);
    if ($emailValidation !== true) $errors[] = $emailValidation;

    // Если ошибок нет — регистрируем пользователя
    if (empty($errors)) {
        $result = registerUser($login, $password, $name, $email);
        if ($result === true) {
            $_SESSION['success'] = "Регистрация успешна! Теперь вы можете войти.";
            header('Location: login.php');
            exit();
        } else {
            $errors[] = $result; // например "логин уже занят"
        }
    }
}

require_once 'header.php';
?>

<div class="auth-form">
    <h2>Регистрация</h2>

    <!-- Список ошибок валидации -->
    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $error): ?>
                <p><?php echo htmlspecialchars($error); ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="form-group">
            <label for="login">Логин:</label>
            <input type="text" id="login" name="login" required
                   value="<?php echo htmlspecialchars($login ?? ''); ?>"
                   placeholder="Минимум 3 символа, только буквы/цифры/_">
        </div>

        <div class="form-group">
            <label for="password">Пароль:</label>
            <input type="password" id="password" name="password" required
                   placeholder="Минимум 6 символов">
        </div>

        <div class="form-group">
            <label for="confirm_password">Подтверждение пароля:</label>
            <input type="password" id="confirm_password" name="confirm_password" required>
        </div>

        <div class="form-group">
            <label for="name">Имя:</label>
            <input type="text" id="name" name="name" required
                   value="<?php echo htmlspecialchars($name ?? ''); ?>"
                   placeholder="Минимум 2 символа, только буквы">
        </div>

        <div class="form-group">
            <label for="email">Email:</label>
            <input type="email" id="email" name="email" required
                   value="<?php echo htmlspecialchars($email ?? ''); ?>"
                   placeholder="example@email.com">
        </div>

        <button type="submit" class="btn btn-primary">Зарегистрироваться</button>
    </form>

    <p style="text-align: center; margin-top: 20px;">
        Уже есть аккаунт? <a href="login.php">Войти</a>
    </p>
</div>

<?php require_once 'footer.php'; ?>
