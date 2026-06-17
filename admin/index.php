<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

$currentUser = requireAdmin();
$db = getDB();

$stats = [
    'concerts'  => $db->query("SELECT COUNT(*) FROM concerts WHERE status='upcoming' AND date_time >= NOW()")->fetchColumn(),
    'orders'    => $db->query("SELECT COUNT(*) FROM orders WHERE status='confirmed'")->fetchColumn(),
    'revenue'   => $db->query("SELECT SUM(total_price) FROM orders WHERE status='confirmed'")->fetchColumn() ?: 0,
    'users'     => $db->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn(),
];

$recentOrders = $db->query("
    SELECT o.*, c.title, u.full_name AS user_name
    FROM orders o
    JOIN concerts c ON o.concert_id = c.id
    LEFT JOIN users u ON o.user_id = u.id
    ORDER BY o.created_at DESC LIMIT 6
")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="mb-4">
  <h3 class="fw-black text-white mb-0">Панель администратора</h3>
  <p class="text-muted">Управление концертами и продажами</p>
</div>

<div class="row g-4 mb-5">
  <?php
  $cards = [
    ['icon'=>'bi-calendar-event','label'=>'Предстоящих концертов','value'=>$stats['concerts'],'color'=>'#7c3aed'],
    ['icon'=>'bi-ticket-perforated','label'=>'Заказов','value'=>$stats['orders'],'color'=>'#0891b2'],
    ['icon'=>'bi-currency-exchange','label'=>'Выручка','value'=>formatPrice((float)$stats['revenue']),'color'=>'#16a34a'],
    ['icon'=>'bi-people','label'=>'Пользователей','value'=>$stats['users'],'color'=>'#d97706'],
  ];
  foreach ($cards as $card): ?>
  <div class="col-sm-6 col-xl-3">
    <div class="card p-4">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <div class="text-muted small mb-1"><?= $card['label'] ?></div>
          <div class="fs-3 fw-black text-white"><?= $card['value'] ?></div>
        </div>
        <div class="rounded-3 d-flex align-items-center justify-content-center"
             style="width:52px;height:52px;background:<?= $card['color'] ?>22">
          <i class="bi <?= $card['icon'] ?> fs-4" style="color:<?= $card['color'] ?>"></i>
        </div>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<div class="row g-4 mb-4">
  <div class="col-md-6 col-lg-3">
    <a href="/admin/concerts.php" class="text-decoration-none">
      <div class="card p-4 card-concert text-center">
        <i class="bi bi-calendar-event fs-1 mb-2" style="color:#7c3aed"></i>
        <div class="fw-bold text-white">Концерты</div>
        <div class="text-muted small">Добавить и редактировать</div>
      </div>
    </a>
  </div>
  <div class="col-md-6 col-lg-3">
    <a href="/admin/artists.php" class="text-decoration-none">
      <div class="card p-4 card-concert text-center">
        <i class="bi bi-person-bounding-box fs-1 mb-2" style="color:#0891b2"></i>
        <div class="fw-bold text-white">Исполнители</div>
        <div class="text-muted small">Управление артистами</div>
      </div>
    </a>
  </div>
  <div class="col-md-6 col-lg-3">
    <a href="/admin/venues.php" class="text-decoration-none">
      <div class="card p-4 card-concert text-center">
        <i class="bi bi-geo-alt fs-1 mb-2" style="color:#16a34a"></i>
        <div class="fw-bold text-white">Площадки</div>
        <div class="text-muted small">Управление местами</div>
      </div>
    </a>
  </div>
  <div class="col-md-6 col-lg-3">
    <a href="/admin/orders.php" class="text-decoration-none">
      <div class="card p-4 card-concert text-center">
        <i class="bi bi-ticket-perforated fs-1 mb-2" style="color:#d97706"></i>
        <div class="fw-bold text-white">Заказы</div>
        <div class="text-muted small">Все билеты и покупки</div>
      </div>
    </a>
  </div>
</div>

<div class="card p-4">
  <h5 class="fw-bold text-white mb-3">Последние заказы</h5>
  <div class="table-responsive">
    <table class="table mb-0">
      <thead><tr><th>Концерт</th><th>Покупатель</th><th>Билетов</th><th>Сумма</th><th>Дата</th></tr></thead>
      <tbody>
        <?php foreach ($recentOrders as $o): ?>
        <tr>
          <td class="text-white"><?= h($o['title']) ?></td>
          <td class="text-muted small"><?= h($o['user_name'] ?? $o['buyer_name']) ?></td>
          <td><?= $o['tickets_count'] ?></td>
          <td style="color:#a78bfa"><?= formatPrice((float)$o['total_price']) ?></td>
          <td class="text-muted small"><?= date('d.m.Y H:i', strtotime($o['created_at'])) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
