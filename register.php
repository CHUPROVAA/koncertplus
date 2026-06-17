<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
if (getCurrentUser()) { header('Location: /index.php'); exit; }
$db = getDB();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $pass  = $_POST['password'] ?? '';
    if (!$name || !$email || !$pass) { $error = 'Заполните все обязательные поля'; }
    elseif (strlen($pass) < 8) { $error = 'Пароль минимум 8 символов'; }
    else {
        $chk = $db->prepare('SELECT id FROM users WHERE email = ?'); $chk->execute([$email]);
        if ($chk->fetch()) { $error = 'Email уже используется'; }
        else {
            $db->prepare('INSERT INTO users (full_name, email, phone, password_hash) VALUES (?,?,?,?)')->execute([$name, $email, $phone, password_hash($pass, PASSWORD_DEFAULT)]);
            loginUser($email, $pass);
            header('Location: /index.php'); exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Регистрация — <?= SITE_NAME ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    * { font-family: 'Inter', 'Segoe UI', system-ui, sans-serif; }
    body {
      background: linear-gradient(135deg, #f5f3ff 0%, #ede9fe 45%, #e0e7ff 100%);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 1.5rem;
    }
    .auth-card {
      background: #ffffff;
      border: none;
      border-radius: 20px;
      box-shadow: 0 20px 60px rgba(124,58,237,.15), 0 4px 16px rgba(0,0,0,.08);
      padding: 2.5rem;
      width: 100%;
      max-width: 440px;
    }
    .brand-logo {
      width: 48px; height: 48px;
      background: linear-gradient(135deg, #7c3aed, #a78bfa);
      border-radius: 14px;
      display: flex; align-items: center; justify-content: center;
      margin: 0 auto 10px;
      font-size: 1.4rem; color: #fff;
    }
    .brand-name { font-size: 1.25rem; font-weight: 800; color: #1e1b4b; letter-spacing: -.5px; }
    .auth-title { font-size: 1.35rem; font-weight: 700; color: #111827; margin: 0 0 4px; }
    .auth-sub { color: #6b7280; font-size: .9rem; margin: 0; }
    .form-label { font-size: .875rem; font-weight: 600; color: #374151; margin-bottom: 6px; }
    .form-label .optional { font-weight: 400; color: #9ca3af; font-size: .8rem; }
    .form-control {
      background: #f9fafb; border: 1.5px solid #d1d5db;
      border-radius: 10px; color: #111827;
      font-size: .95rem; padding: 11px 14px;
      transition: border-color .15s, box-shadow .15s;
    }
    .form-control::placeholder { color: #9ca3af; }
    .form-control:focus {
      background: #fff; border-color: #7c3aed;
      box-shadow: 0 0 0 3px rgba(124,58,237,.12);
      color: #111827;
    }
    .btn-accent {
      background: linear-gradient(135deg, #7c3aed, #6d28d9);
      color: #fff; border: none; border-radius: 10px;
      font-size: 1rem; font-weight: 700; padding: 12px;
      box-shadow: 0 4px 12px rgba(124,58,237,.35);
      transition: opacity .15s;
    }
    .btn-accent:hover { opacity: .9; color: #fff; }
    .alert-danger {
      background: #fef2f2; border: 1px solid #fecaca;
      border-radius: 10px; color: #dc2626;
      font-size: .875rem; font-weight: 500;
    }
    .link-accent { color: #7c3aed; font-weight: 600; text-decoration: none; }
    .link-accent:hover { color: #5b21b6; text-decoration: underline; }
    .footer-text { color: #6b7280; font-size: .9rem; }
  </style>
</head>
<body>
<div class="auth-card">
  <div class="text-center mb-4">
    <a href="/index.php" class="text-decoration-none">
      <div class="brand-logo"><i class="bi bi-music-note-beamed"></i></div>
    </a>
    <div class="brand-name mb-1"><?= SITE_NAME ?></div>
    <h1 class="auth-title">Создать аккаунт</h1>
    <p class="auth-sub">Регистрируйтесь и покупайте билеты</p>
  </div>
  <?php if ($error): ?>
    <div class="alert alert-danger py-2 mb-3"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>
  <form method="post">
    <div class="mb-3">
      <label class="form-label">Имя и фамилия *</label>
      <input type="text" name="full_name" class="form-control"
             placeholder="Иванов Иван"
             value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Электронная почта *</label>
      <input type="email" name="email" class="form-control"
             placeholder="user@example.com"
             value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Телефон <span class="optional">(необязательно)</span></label>
      <input type="text" name="phone" class="form-control"
             placeholder="+7 (999) 000-00-00"
             value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
    </div>
    <div class="mb-4">
      <label class="form-label">Пароль * <span class="optional">(минимум 8 символов)</span></label>
      <input type="password" name="password" class="form-control"
             placeholder="••••••••" required>
    </div>
    <button type="submit" class="btn btn-accent w-100 py-2">Зарегистрироваться</button>
  </form>
  <p class="text-center footer-text mt-4 mb-0">
    Уже есть аккаунт? <a href="/login.php" class="link-accent">Войти</a>
  </p>
</div>
</body>
</html>
