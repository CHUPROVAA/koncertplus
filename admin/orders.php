<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

$currentUser = requireAdmin();
$db = getDB();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'cancel') {
    $id = (int)$_POST['id'];
    $order = $db->prepare('SELECT * FROM orders WHERE id=?'); $order->execute([$id]); $order = $order->fetch();
    if ($order && $order['status'] === 'confirmed') {
        $db->prepare('UPDATE orders SET status="cancelled" WHERE id=?')->execute([$id]);
        $db->prepare('UPDATE concerts SET tickets_sold = tickets_sold - ? WHERE id=?')->execute([$order['tickets_count'], $order['concert_id']]);
        $msg = 'Заказ отменён';
    }
}

$filterConcert = (int)($_GET['concert_id'] ?? 0);
$where = $filterConcert ? 'WHERE o.concert_id = ' . $filterConcert : '';

$orders = $db->query("
    SELECT o.*, c.title AS concert_title, c.date_time,
           u.full_name AS user_name, u.email AS user_email
    FROM orders o
    JOIN concerts c ON o.concert_id = c.id
    LEFT JOIN users u ON o.user_id = u.id
    $where
    ORDER BY o.created_at DESC
")->fetchAll();

$concerts = $db->query('SELECT id, title FROM concerts ORDER BY date_time DESC')->fetchAll();

$totalRevenue = array_sum(array_column(array_filter($orders, fn($o) => $o['status']==='confirmed'), 'total_price'));

$exportUrl = '/admin/export_orders.php' . ($filterConcert ? '?concert_id=' . $filterConcert : '');

include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <a href="/admin/index.php" class="text-muted small text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Назад</a>
    <h3 class="fw-black text-white mb-0 mt-1">Заказы</h3>
  </div>
  <div class="d-flex align-items-center gap-3">
    <div class="text-end">
      <div class="text-muted small">Итоговая выручка</div>
      <div class="fw-black fs-5" style="color:#a78bfa"><?= formatPrice((float)$totalRevenue) ?></div>
    </div>
    <a href="<?= $exportUrl ?>" class="btn btn-accent" title="Скачать в Excel">
      <i class="bi bi-file-earmark-excel me-1"></i> Excel
    </a>
  </div>
</div>

<?php if ($msg): ?><div class="alert alert-success mb-3"><?= h($msg) ?></div><?php endif; ?>

<form method="get" class="mb-4 d-flex gap-3 align-items-end">
  <div>
    <label class="form-label small text-muted mb-1">Фильтр по концерту</label>
    <select name="concert_id" class="form-select" onchange="this.form.submit()">
      <option value="">Все концерты</option>
      <?php foreach ($concerts as $c): ?>
        <option value="<?= $c['id'] ?>" <?= $filterConcert==$c['id']?'selected':'' ?>><?= h($c['title']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <?php if ($filterConcert): ?><a href="/admin/orders.php" class="btn btn-outline-secondary">Сбросить</a><?php endif; ?>
</form>

<div class="card p-0">
  <div class="table-responsive">
    <table class="table mb-0">
      <thead><tr><th class="ps-4">#</th><th>Концерт</th><th>Покупатель</th><th>Билетов</th><th>Сумма</th><th>Статус</th><th>Дата</th><th class="text-end pe-4">Действие</th></tr></thead>
      <tbody>
        <?php if (empty($orders)): ?>
          <tr><td colspan="8" class="text-center py-5 text-muted">Нет заказов</td></tr>
        <?php else: foreach ($orders as $o): ?>
        <tr>
          <td class="ps-4 text-muted small"><?= $o['id'] ?></td>
          <td>
            <div class="text-white small fw-medium"><?= h($o['concert_title']) ?></div>
            <div class="text-muted" style="font-size:.75rem"><?= date('d.m.Y', strtotime($o['date_time'])) ?></div>
          </td>
          <td>
            <div class="text-white small"><?= h($o['buyer_name']) ?></div>
            <div class="text-muted" style="font-size:.75rem"><?= h($o['buyer_email']) ?></div>
          </td>
          <td class="text-white"><?= $o['tickets_count'] ?></td>
          <td style="color:#a78bfa"><?= formatPrice((float)$o['total_price']) ?></td>
          <td>
            <span class="badge <?= $o['status']==='confirmed'?'bg-success':'bg-danger' ?>">
              <?= $o['status']==='confirmed' ? 'Подтверждён' : 'Отменён' ?>
            </span>
          </td>
          <td class="text-muted small"><?= date('d.m.Y H:i', strtotime($o['created_at'])) ?></td>
          <td class="text-end pe-4">
            <?php if ($o['status'] === 'confirmed'): ?>
            <form method="post" class="d-inline">
              <input type="hidden" name="action" value="cancel">
              <input type="hidden" name="id" value="<?= $o['id'] ?>">
              <button type="submit" class="btn btn-sm btn-outline-danger"
                      onclick="return confirm('Отменить заказ? Билеты вернутся в продажу.')">Отменить</button>
            </form>
            <?php else: ?>
              <span class="text-muted small">—</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
