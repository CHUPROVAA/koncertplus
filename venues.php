<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$db = getDB();
$venues = $db->query("
    SELECT v.*, COUNT(c.id) AS concert_count
    FROM venues v
    LEFT JOIN concerts c ON c.venue_id = v.id AND c.status='upcoming' AND c.date_time >= NOW()
    GROUP BY v.id ORDER BY v.city, v.name
")->fetchAll();

include __DIR__ . '/includes/header.php';
?>
<h2 class="fw-black text-white mb-1">Площадки</h2>
<p class="text-muted mb-5">Места проведения концертов</p>

<div class="row g-4">
  <?php foreach ($venues as $v): ?>
  <div class="col-md-6">
    <div class="card p-4">
      <div class="d-flex justify-content-between align-items-start mb-2">
        <div>
          <h5 class="fw-bold text-white mb-0"><?= h($v['name']) ?></h5>
          <div class="text-muted small"><i class="bi bi-geo-alt me-1"></i><?= h($v['city']) ?></div>
        </div>
        <span class="badge" style="background:rgba(124,58,237,.2);color:#a78bfa">
          <i class="bi bi-people me-1"></i><?= number_format($v['capacity'],0,'.',' ') ?>
        </span>
      </div>
      <div class="text-muted small mb-3"><i class="bi bi-pin-map me-1"></i><?= h($v['address']) ?></div>
      <?php if ($v['description']): ?>
        <p class="text-muted small mb-3"><?= h($v['description']) ?></p>
      <?php endif; ?>
      <?php if ($v['concert_count'] > 0): ?>
        <a href="/index.php" class="text-decoration-none" style="color:#a78bfa;font-size:.85rem">
          <i class="bi bi-calendar3 me-1"></i><?= $v['concert_count'] ?> предстоящих концертов
        </a>
      <?php else: ?>
        <span class="text-muted small">Нет предстоящих концертов</span>
      <?php endif; ?>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
