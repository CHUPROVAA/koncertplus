<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$currentUser = requireLogin();
$db = getDB();

$orders = $db->prepare("
    SELECT o.*, c.title, c.date_time, c.poster_url,
           a.name AS artist_name, v.name AS venue_name, v.city
    FROM orders o
    JOIN concerts c ON o.concert_id = c.id
    LEFT JOIN artists a ON c.artist_id = a.id
    LEFT JOIN venues v  ON c.venue_id  = v.id
    WHERE o.user_id = ?
    ORDER BY o.created_at DESC
");
$orders->execute([$currentUser['id']]);
$orders = $orders->fetchAll();

include __DIR__ . '/includes/header.php';
?>
<h2 class="fw-black text-white mb-1">Мои билеты</h2>
<p class="text-muted mb-5">История покупок</p>

<?php if (empty($orders)): ?>
  <div class="text-center py-5 text-muted">
    <i class="bi bi-ticket fs-1 d-block mb-3"></i>
    У вас пока нет билетов. <a href="/index.php" style="color:#a78bfa">Посмотреть афишу</a>
  </div>
<?php else: ?>
<div class="row g-4">
  <?php foreach ($orders as $o): ?>
  <div class="col-md-6">
    <div class="card p-4">
      <div class="d-flex gap-3 align-items-start mb-3">
        <div class="rounded-2 d-flex align-items-center justify-content-center flex-shrink-0"
             style="width:56px;height:56px;background:linear-gradient(135deg,#2d1b69,#4c1d95)">
          <i class="bi bi-music-note text-white fs-4"></i>
        </div>
        <div>
          <h6 class="fw-bold text-white mb-0"><?= h($o['title']) ?></h6>
          <div class="text-muted small"><?= h($o['artist_name'] ?? '') ?></div>
        </div>
        <span class="ms-auto badge <?= $o['status']==='confirmed'?'bg-success':'bg-danger' ?>">
          <?= $o['status']==='confirmed'?'Подтверждён':'Отменён' ?>
        </span>
      </div>
      <div class="row g-2 mb-3">
        <div class="col-6">
          <div class="text-muted" style="font-size:.78rem">Дата концерта</div>
          <div class="text-white small fw-medium"><?= formatDateTime($o['date_time']) ?></div>
        </div>
        <div class="col-6">
          <div class="text-muted" style="font-size:.78rem">Площадка</div>
          <div class="text-white small fw-medium"><?= h($o['venue_name'] ?? '—') ?>, <?= h($o['city'] ?? '') ?></div>
        </div>
        <div class="col-6">
          <div class="text-muted" style="font-size:.78rem">Билетов</div>
          <div class="text-white small fw-medium"><?= $o['tickets_count'] ?> шт.</div>
        </div>
        <div class="col-6">
          <div class="text-muted" style="font-size:.78rem">Итого</div>
          <div class="fw-bold" style="color:#a78bfa"><?= formatPrice((float)$o['total_price']) ?></div>
        </div>
      </div>
      <div class="text-muted" style="font-size:.78rem">
        Заказ №<?= $o['id'] ?> от <?= date('d.m.Y H:i', strtotime($o['created_at'])) ?>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
