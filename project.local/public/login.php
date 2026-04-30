<?php
/**
 * login.php — страница входа в систему.
 * Если пользователь уже авторизован — перенаправляет на главную.
 * При POST-запросе вызывает loginUser() и при успехе редиректит на index.php.
 */
require_once 'includes/functions.php';

// Уже залогинен — незачем показывать форму входа
if (isLoggedIn()) {
    header('Location: index.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Получаем и очищаем данные формы
    $login    = trim($_POST['login']    ?? '');
    $password = $_POST['password']      ?? '';
    $remember = isset($_POST['remember']); // чекбокс "запомнить меня"

    if (empty($login) || empty($password)) {
        $error = "Заполните все поля";
    } else {
        // Пытаемся войти — функция вернёт true или строку с ошибкой
        $result = loginUser($login, $password, $remember);
        if ($result === true) {
            $_SESSION['success'] = "Добро пожаловать!";
            header('Location: index.php');
            exit();
        } else {
            $error = $result; // показываем ошибку пользователю
        }
    }
}

require_once 'header.php';
?>

<div class="auth-form">
    <h2>Вход в систему</h2>

    <!-- Показываем ошибку если она есть -->
    <?php if ($error): ?>
        <div class="alert alert-error">
            <p><?php echo htmlspecialchars($error); ?></p>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="form-group">
            <label for="login">Логин:</label>
            <!-- Сохраняем введённый логин при ошибке, чтобы не перепечатывать -->
            <input type="text" id="login" name="login" required
                   value="<?php echo htmlspecialchars($login ?? ''); ?>">
        </div>

        <div class="form-group">
            <label for="password">Пароль:</label>
            <input type="password" id="password" name="password" required>
        </div>

        <!-- Чекбокс "запомнить меня" — устанавливает cookie на 30 дней -->
        <div class="form-group checkbox-group">
            <label>
                <input type="checkbox" name="remember" value="1">
                Запомнить меня
            </label>
        </div>

        <button type="submit" class="btn btn-primary">Войти</button>
    </form>

    <p style="text-align: center; margin-top: 20px;">
        Нет аккаунта? <a href="register.php">Зарегистрироваться</a>
    </p>
</div>

<?php require_once 'footer.php'; ?>
