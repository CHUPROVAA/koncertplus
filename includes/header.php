<?php
require_once __DIR__ . '/functions.php';
$currentUser = getCurrentUser();
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="ru" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h(SITE_NAME) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    /* ══════════════════════════════
       Тёмная тема (по умолчанию)
    ══════════════════════════════ */
    :root {
      --accent:        #7c3aed;
      --accent-dark:   #5b21b6;
      --bg:            #0f0f14;
      --bg-card:       #18181f;
      --bg-input:      #23232f;
      --border:        #2a2a38;
      --border-input:  #3a3a50;
      --text:          #e2e2e2;
      --text-muted:    #888;
      --text-heading:  #ffffff;
      --navbar-bg:     #18181f;
      --gradient-card: linear-gradient(135deg,#1e1040,#2d1b69);
      --badge-genre-bg:    rgba(124,58,237,.2);
      --badge-genre-color: #a78bfa;
      --badge-genre-border:rgba(124,58,237,.3);
      --progress-bg:   #2a2a38;
      --select-option: #23232f;
    }

    /* ══════════════════════════════
       Светлая тема
    ══════════════════════════════ */
    [data-theme="light"] {
      --bg:            #f0f0f6;
      --bg-card:       #ffffff;
      --bg-input:      #ffffff;
      --border:        #d4d4e0;
      --border-input:  #b0b0c4;
      --text:          #1a1a2e;
      --text-muted:    #5a5a72;
      --text-heading:  #111122;
      --navbar-bg:     #ffffff;
      --gradient-card: linear-gradient(135deg,#ede9fe,#ddd6fe);
      --badge-genre-bg:    rgba(124,58,237,.12);
      --badge-genre-color: #5b21b6;
      --badge-genre-border:rgba(124,58,237,.25);
      --progress-bg:   #ddd6fe;
      --select-option: #ffffff;
    }

    /* ══════════════════════════════
       Базовые стили
    ══════════════════════════════ */
    body { background: var(--bg); color: var(--text); min-height: 100vh; transition: background .25s, color .25s; }

    /* Навбар */
    .navbar { background: var(--navbar-bg) !important; border-bottom: 1px solid var(--border); }
    .navbar-brand { color: var(--text-heading) !important; font-weight: 800; font-size: 1.3rem; letter-spacing: -.5px; }
    .navbar-brand span { color: #a78bfa; }
    .nav-link { color: var(--text-muted) !important; }
    .nav-link:hover, .nav-link.active { color: var(--text-heading) !important; }

    /* Кнопки */
    .btn-accent { background: var(--accent); color: #fff; border: none; }
    .btn-accent:hover { background: var(--accent-dark); color: #fff; }

    /* Карточки */
    .card {
      background: var(--bg-card);
      border: 1px solid var(--border);
      border-radius: 14px;
      color: var(--text);
    }
    .card-concert { transition: transform .18s, box-shadow .18s; }
    .card-concert:hover { transform: translateY(-4px); box-shadow: 0 8px 32px rgba(124,58,237,.18); }

    /* Цвет заголовков — переопределяем text-white через тему */
    .text-white { color: var(--text-heading) !important; }
    [data-theme="light"] .text-white { color: var(--text-heading) !important; }
    [data-theme="light"] h1, [data-theme="light"] h2,
    [data-theme="light"] h3, [data-theme="light"] h4,
    [data-theme="light"] h5, [data-theme="light"] h6 { color: var(--text-heading); }

    /* Заглушка-градиент для постера/аватара */
    .card-placeholder { background: var(--gradient-card) !important; }
    [data-theme="light"] .card-placeholder i { opacity: .5 !important; color: #5b21b6 !important; }

    /* Бейдж жанра */
    .badge-genre {
      background: var(--badge-genre-bg);
      color: var(--badge-genre-color);
      border: 1px solid var(--badge-genre-border);
      font-weight: 500;
    }

    /* Текст muted */
    .text-muted { color: var(--text-muted) !important; }

    /* Инпуты и селекты */
    .form-control, .form-select {
      background: var(--bg-input);
      border: 1px solid var(--border-input);
      color: var(--text);
    }
    .form-control:focus, .form-select:focus {
      background: var(--bg-input);
      border-color: var(--accent);
      color: var(--text);
      box-shadow: 0 0 0 3px rgba(124,58,237,.2);
    }
    .form-control::placeholder { color: var(--text-muted); }
    select option { background: var(--select-option); color: var(--text); }

    /* Таблицы */
    .table { color: var(--text); }
    .table thead { color: var(--text-muted); border-bottom: 1px solid var(--border); }
    .table tbody tr { border-bottom: 1px solid var(--border); }
    .table tbody tr:hover { background: var(--bg-input); }

    /* Модальные окна */
    .modal-content { background: var(--bg-card); border: 1px solid var(--border); color: var(--text); }
    .modal-header, .modal-footer { border-color: var(--border); }
    [data-theme="light"] .btn-close-white { filter: invert(1); }

    /* Прогресс-бар */
    .ticket-progress { height: 6px; background: var(--progress-bg); border-radius: 3px; }
    .ticket-progress-bar { background: var(--accent); border-radius: 3px; }

    /* Футер */
    footer { border-top: 1px solid var(--border); background: var(--navbar-bg); }

    /* Алерты */
    .alert { background: var(--bg-input); border-color: var(--border-input); color: var(--text); }
    .alert-success { border-color: #16a34a; background: rgba(22,163,74,.12); color: var(--text); }
    .alert-danger  { border-color: #dc2626; background: rgba(220,38,38,.12); color: var(--text); }

    /* Светлая тема: кнопка outline */
    [data-theme="light"] .btn-outline-secondary {
      color: var(--text-muted);
      border-color: var(--border-input);
    }
    [data-theme="light"] .btn-outline-secondary:hover {
      background: var(--bg-input);
      color: var(--text);
    }
    [data-theme="light"] .btn-outline-danger {
      color: #dc2626;
      border-color: #dc2626;
    }

    /* Светлая тема: иконки в карточках-заглушках */
    [data-theme="light"] .placeholder-icon { color: #5b21b6 !important; }

    /* Переключатель темы */
    #themeToggle {
      background: none;
      border: 1px solid var(--border);
      color: var(--text);
      border-radius: 8px;
      padding: 4px 10px;
      cursor: pointer;
      font-size: 1.1rem;
      transition: border-color .2s;
    }
    #themeToggle:hover { border-color: var(--accent); }

    /* Форма оплаты */
    .payment-option { border: 2px solid var(--border) !important; cursor: pointer; transition: border-color .15s; }
    .payment-option.selected { border-color: #7c3aed !important; background: rgba(124,58,237,.06); }
    [data-theme="light"] .payment-option.selected { background: rgba(124,58,237,.08); }

    /* Sticky card в светлой теме */
    [data-theme="light"] .sticky-top.card { box-shadow: 0 4px 20px rgba(0,0,0,.08); }
  </style>
  <script>
    (function(){
      var t = localStorage.getItem('theme') || 'dark';
      document.documentElement.setAttribute('data-theme', t);
    })();
  </script>
</head>
<body>
<nav class="navbar navbar-expand-lg px-4 py-3">
  <a class="navbar-brand" href="/index.php"><i class="bi bi-music-note-beamed me-1"></i><?= SITE_NAME ?></a>
  <button class="navbar-toggler border-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#nav">
    <span class="navbar-toggler-icon"></span>
  </button>
  <div class="collapse navbar-collapse" id="nav">
    <ul class="navbar-nav me-auto gap-1">
      <li class="nav-item"><a class="nav-link <?= $currentPage==='index'?'active':'' ?>"   href="/index.php">Афиша</a></li>
      <li class="nav-item"><a class="nav-link <?= $currentPage==='artists'?'active':'' ?>" href="/artists.php">Исполнители</a></li>
      <li class="nav-item"><a class="nav-link <?= $currentPage==='venues'?'active':'' ?>"  href="/venues.php">Площадки</a></li>
    </ul>
    <ul class="navbar-nav gap-2 align-items-center">
      <?php if ($currentUser): ?>
        <?php if ($currentUser['role']==='admin'): ?>
          <li class="nav-item"><a class="nav-link text-warning" href="/admin/index.php"><i class="bi bi-shield me-1"></i>Админ</a></li>
        <?php endif; ?>
        <li class="nav-item"><a class="nav-link" href="/my-tickets.php"><i class="bi bi-ticket me-1"></i>Мои билеты</a></li>
        <li class="nav-item"><a class="nav-link" style="color:#f87171!important" href="/logout.php">Выйти</a></li>
      <?php else: ?>
        <li class="nav-item"><a class="nav-link" href="/login.php">Войти</a></li>
        <li class="nav-item"><a class="btn btn-accent btn-sm px-3" href="/register.php">Регистрация</a></li>
      <?php endif; ?>
      <li class="nav-item">
        <button id="themeToggle" title="Сменить тему">🌙</button>
      </li>
    </ul>
  </div>
</nav>
<div class="container py-5">
