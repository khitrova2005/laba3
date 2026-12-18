<?php
require 'vendor/autoload.php';
session_start();

$db = new App\Database();
$pdo = $db->pdo;

// === АВТОМАТИЧЕСКАЯ АВТОРИЗАЦИЯ ===
// Сессии нет, но cookie с user_id есть -> восстанавливаем сессию
if (!isset($_SESSION['user_id']) && isset($_COOKIE['user_id'])) {
    $_SESSION['user_id'] = $_COOKIE['user_id'];
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Регистрация
    if ($action === 'register') {
        $username = $_POST['username'];
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        try {
            $stmt = $pdo->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
            $stmt->execute([$username, $password]);
            $message = "Регистрация успешна! Теперь войдите.";
        } catch (Exception $e) {
            $message = "Пользователь с таким логином уже существует.";
        }
    }
    // Вход
    elseif ($action === 'login') {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$_POST['username']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($_POST['password'], $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            setcookie('user_id', $user['id'], time() + 86400 * 30, "/");
            setcookie('bg_color', $user['bg_color'], time() + 86400 * 30, "/");
            setcookie('font_color', $user['font_color'], time() + 86400 * 30, "/");
            header("Location: index.php");
            exit;
        } else {
            $message = "Неверный логин или пароль.";
        }
    }
    // Сохранение настроек
    elseif ($action === 'settings' && isset($_SESSION['user_id'])) {
        $bg = $_POST['bg_color'];
        $font = $_POST['font_color'];
        $stmt = $pdo->prepare("UPDATE users SET bg_color = ?, font_color = ? WHERE id = ?");
        $stmt->execute([$bg, $font, $_SESSION['user_id']]);
        setcookie('bg_color', $bg, time() + 86400 * 30, "/");
        setcookie('font_color', $font, time() + 86400 * 30, "/");
        $message = "Настройки сохранены!";
    }
    // Выход
    elseif ($action === 'logout') {
        session_destroy();
        setcookie('user_id', '', time() - 3600, "/");
        setcookie('bg_color', '', time() - 3600, "/");
        setcookie('font_color', '', time() - 3600, "/");
        header("Location: index.php");
        exit;
    }
}

$bgColor = $_COOKIE['bg_color'] ?? '#ffffff';
$fontColor = $_COOKIE['font_color'] ?? '#000000';
$isLoggedIn = isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Лабораторная работа 3</title>
</head>
<body style="background-color: <?= htmlspecialchars($bgColor) ?>; color: <?= htmlspecialchars($fontColor) ?>; font-family: sans-serif; padding: 20px;">
    <h1>Добро пожаловать!</h1>
    <?php if ($message): ?>
        <p style="color: red;"><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>

    <?php if (!$isLoggedIn): ?>
        <h2>Вход</h2>
        <form method="POST">
            <input type="hidden" name="action" value="login">
            <input type="text" name="username" placeholder="Логин" required><br><br>
            <input type="password" name="password" placeholder="Пароль" required><br><br>
            <button type="submit">Войти</button>
        </form>

        <h2>Регистрация</h2>
        <form method="POST">
            <input type="hidden" name="action" value="register">
            <input type="text" name="username" placeholder="Логин" required><br><br>
            <input type="password" name="password" placeholder="Пароль" required><br><br>
            <button type="submit">Зарегистрироваться</button>
        </form>
    <?php else: ?>
        <h2>Ваши настройки</h2>
        <form method="POST">
            <input type="hidden" name="action" value="settings">
            <label>Цвет фона: <input type="color" name="bg_color" value="<?= htmlspecialchars($bgColor) ?>"></label><br><br>
            <label>Цвет текста: <input type="color" name="font_color" value="<?= htmlspecialchars($fontColor) ?>"></label><br><br>
            <button type="submit">Сохранить настройки</button>
        </form>
        <br>
        <form method="POST">
            <input type="hidden" name="action" value="logout">
            <button type="submit">Выйти</button>
        </form>
    <?php endif; ?>
</body>
</html>