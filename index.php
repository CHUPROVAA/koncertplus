<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
$db = getDB();
$search      = trim($_GET['q'] ?? '');
$genreFilter = (int)($_GET['genre'] ?? 0);
$cityFilter  = trim($_GET['city'] ?? '');
$params = [];
$where  = ["c.status = 'upcoming'"];
// Фильтр по дате только если нет активного поиска
if (!$search && !$genreFilter && !$cityFilter) {
    $where[] = "c.date_time >= NOW()";
}
if ($search) {
    $where[] = '(c.title LIKE ? OR a.name LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($genreFilter) {
    $where[] = 'a.genre_id = ?';
    $params[] = $genreFilter;
}
if ($cityFilter) {
    $where[] = 'v.city = ?';
    $params[] = $cityFilter;
}
$whereSQL = 'WHERE ' . implode(' AND ', $where);
$stmt = $db->prepare("
    SELECT c.*, a.name AS artist_name, v.name AS venue_name, v.city,
           g.name AS genre_name,
           (c.tickets_total - c.tickets_sold) AS tickets_left
    FROM concerts c
    LEFT JOIN artists a ON c.artist_id = a.id
    LEFT JOIN venues v  ON c.venue_id  = v.id
    LEFT JOIN genres g  ON a.genre_id  = g.id
    $whereSQL
    ORDER BY c.date_time ASC
");
$stmt->execute($params);
$concerts = $stmt->fetchAll();
$genres = $db->query('SELECT * FROM genres ORDER BY name')->fetchAll();
$cities = $db->query('SELECT DISTINCT city FROM venues ORDER BY city')->fetchAll(PDO::FETCH_COLUMN);
include __DIR__ . '/includes/header.php';
?>
<!-- Hero -->
<div class="text-center mb-5 py-3">
  <h1 class="fw-black display-5 mb-2">Концерты и события</h1>
  <p class="text-muted fs-5">Находи, покупай билеты, не пропускай любимых исполнителей</p>
</div>
<!-- Search & filters -->
<form method="get" class="row g-3 mb-5 align-items-end">
  <div class="col-md-5">
    <input type="text" name="q" class="form-control" placeholder="Поиск концерта или исполнителя..."
           value="<?= h($search) ?>">
  </div>
  <div class="col-md-3">
    <select name="genre" class="form-select">
      <option value="">Все жанры</option>
      <?php foreach ($genres as $g): ?>
        <option value="<?= $g['id'] ?>" <?= $genreFilter==$g['id']?'selected':'' ?>><?= h($g['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-2">
    <select name="city" class="form-select">
      <option value="">Любой город</option>
      <?php foreach ($cities as $city): ?>
        <option value="<?= h($city) ?>" <?= $cityFilter===$city?'selected':'' ?>><?= h($city) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-2 d-flex gap-2">
    <button type="submit" class="btn btn-accent w-100">Найти</button>
    <?php if ($search || $genreFilter || $cityFilter): ?>
      <a href="/index.php" class="btn btn-outline-secondary">×</a>
    <?php endif; ?>
  </div>
</form>
<!-- Concert cards -->
<?php if (empty($concerts)): ?>
  <div class="text-center py-5 text-muted">
    <i class="bi bi-calendar-x fs-1 d-block mb-3"></i>
    Концерты не найдены. <a href="/index.php" class="text-decoration-none" style="color:#a78bfa">Сбросить фильтры</a>
  </div>
<?php else: ?>
<div class="row g-4">
  <?php foreach ($concerts as $c):
    $left = (int)$c['tickets_left'];
    $pct  = $c['tickets_total'] > 0 ? round(($c['tickets_sold'] / $c['tickets_total']) * 100) : 0;
  ?>
  <div class="col-md-6 col-xl-4">
    <a href="/concert.php?id=<?= $c['id'] ?>" class="text-decoration-none">
      <div class="card card-concert h-100 p-0 overflow-hidden">
        <?php if ($c['poster_url']): ?>
          <img src="<?= h($c['poster_url']) ?>" alt="" class="w-100" style="height:200px;object-fit:cover;opacity:.85">
        <?php else: ?>
          <div class="d-flex align-items-center justify-content-center" style="height:180px;background:linear-gradient(135deg,#1e1040,#2d1b69)">
            <i class="bi bi-music-note-list text-white" style="font-size:3.5rem;opacity:.4"></i>
          </div>
        <?php endif; ?>
        <div class="p-4">
          <?php if ($c['genre_name']): ?>
            <span class="badge badge-genre mb-2"><?= h($c['genre_name']) ?></span>
          <?php endif; ?>
          <h5 class="fw-bold mb-1"><?= h($c['title']) ?></h5>
          <p class="text-muted small mb-3"><?= h($c['artist_name'] ?? '') ?></p>
          <div class="d-flex align-items-center gap-2 mb-1 text-muted small">
            <i class="bi bi-calendar3"></i>
            <?= formatDateTime($c['date_time']) ?>
          </div>
          <div class="d-flex align-items-center gap-2 mb-3 text-muted small">
            <i class="bi bi-geo-alt"></i>
            <?= h($c['venue_name'] ?? '') ?>, <?= h($c['city'] ?? '') ?>
          </div>
          <div class="d-flex justify-content-between align-items-center">
            <span class="fw-bold fs-5"><?= formatPrice((float)$c['price']) ?></span>
            <?php if ($left > 0): ?>
              <span class="text-muted small"><?= $left ?> билетов</span>
            <?php else: ?>
              <span class="badge bg-danger">Распродано</span>
            <?php endif; ?>
          </div>
          <div class="ticket-progress mt-2">
            <div class="ticket-progress-bar" style="width:<?= $pct ?>%"></div>
          </div>
        </div>
      </div>
    </a>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
