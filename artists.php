<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$db = getDB();
$artists = $db->query("
    SELECT a.*, g.name AS genre_name,
           COUNT(c.id) AS concert_count
    FROM artists a
    LEFT JOIN genres g  ON a.genre_id = g.id
    LEFT JOIN concerts c ON c.artist_id = a.id AND c.status='upcoming' AND c.date_time >= NOW()
    GROUP BY a.id ORDER BY a.name
")->fetchAll();

include __DIR__ . '/includes/header.php';
?>
<h2 class="fw-black text-white mb-1">Исполнители</h2>
<p class="text-muted mb-5">Все артисты в афише</p>

<div class="row g-4">
  <?php foreach ($artists as $a): ?>
  <div class="col-sm-6 col-lg-4 col-xl-3">
    <a href="/index.php?q=<?= urlencode($a['name']) ?>" class="text-decoration-none">
      <div class="card card-concert p-4 text-center h-100">
        <?php if ($a['photo_url']): ?>
          <img src="<?= h($a['photo_url']) ?>" class="rounded-circle mx-auto mb-3" style="width:80px;height:80px;object-fit:cover">
        <?php else: ?>
          <div class="rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center"
               style="width:80px;height:80px;background:linear-gradient(135deg,#2d1b69,#4c1d95)">
            <i class="bi bi-person-fill text-white fs-2"></i>
          </div>
        <?php endif; ?>
        <h6 class="fw-bold text-white mb-1"><?= h($a['name']) ?></h6>
        <?php if ($a['genre_name']): ?>
          <span class="badge badge-genre mb-2"><?= h($a['genre_name']) ?></span>
        <?php endif; ?>
        <?php if ($a['concert_count'] > 0): ?>
          <div class="text-muted small mt-1"><?= $a['concert_count'] ?> концерт<?= $a['concert_count']>1?($a['concert_count']<5?'а':'ов'):'' ?></div>
        <?php endif; ?>
      </div>
    </a>
  </div>
  <?php endforeach; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
