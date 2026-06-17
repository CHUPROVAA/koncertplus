<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$db = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("
    SELECT c.*, a.name AS artist_name, a.bio AS artist_bio, a.photo_url AS artist_photo,
           v.name AS venue_name, v.city, v.address AS venue_address, v.capacity,
           g.name AS genre_name,
           (c.tickets_total - c.tickets_sold) AS tickets_left
    FROM concerts c
    LEFT JOIN artists a ON c.artist_id = a.id
    LEFT JOIN venues v  ON c.venue_id  = v.id
    LEFT JOIN genres g  ON a.genre_id  = g.id
    WHERE c.id = ?
");
$stmt->execute([$id]);
$c = $stmt->fetch();

if (!$c) { header('Location: /index.php'); exit; }

$currentUser = getCurrentUser();
$msg = ''; $err = '';

$paymentMethods = [
    'card' => ['label' => 'Банковская карта',  'icon' => 'bi-credit-card-2-front', 'desc' => 'Visa, MasterCard, Мир'],
    'sbp'  => ['label' => 'СБП',               'icon' => 'bi-phone',               'desc' => 'Оплата по QR-коду'],
    'cash' => ['label' => 'Наличные в кассе',  'icon' => 'bi-cash-stack',          'desc' => 'Оплата на месте'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $count   = max(1, min(10, (int)($_POST['tickets_count'] ?? 1)));
    $name    = trim($_POST['buyer_name'] ?? '');
    $email   = trim($_POST['buyer_email'] ?? '');
    $phone   = trim($_POST['buyer_phone'] ?? '');
    $payment = $_POST['payment_method'] ?? 'card';
    $left    = (int)$c['tickets_left'];

    if (!array_key_exists($payment, $paymentMethods)) $payment = 'card';

    if (!$name || !$email)              { $err = 'Укажите имя и email'; }
    elseif ($count > $left)             { $err = "Доступно только $left билетов"; }
    elseif ($c['status'] !== 'upcoming'){ $err = 'Продажа билетов недоступна'; }
    else {
        $total = $count * $c['price'];
        $db->prepare('INSERT INTO orders (user_id, concert_id, tickets_count, total_price, buyer_name, buyer_email, buyer_phone, payment_method) VALUES (?,?,?,?,?,?,?,?)')
           ->execute([$currentUser['id'] ?? null, $id, $count, $total, $name, $email, $phone, $payment]);
        $db->prepare('UPDATE concerts SET tickets_sold = tickets_sold + ? WHERE id = ?')->execute([$count, $id]);
        $stmt->execute([$id]); $c = $stmt->fetch();
        $pm  = $paymentMethods[$payment]['label'];
        $msg = "Готово! $count " . ($count===1?'билет':($count<5?'билета':'билетов')) . " куплено. Итого: " . formatPrice($total) . ". Способ оплаты: $pm.";
    }
}

include __DIR__ . '/includes/header.php';
?>

<a href="/index.php" class="text-decoration-none text-muted small mb-4 d-inline-flex align-items-center gap-1">
  <i class="bi bi-arrow-left"></i> Назад к афише
</a>

<div class="row g-5 mt-0">
  <!-- Left: poster + info -->
  <div class="col-lg-7">
    <?php if ($c['poster_url']): ?>
      <img src="<?= h($c['poster_url']) ?>" alt="" class="w-100 rounded-3 mb-4" style="max-height:380px;object-fit:cover">
    <?php else: ?>
      <div class="rounded-3 mb-4 d-flex align-items-center justify-content-center"
           style="height:280px;background:linear-gradient(135deg,#1e1040,#2d1b69)">
        <i class="bi bi-music-note-list text-white" style="font-size:5rem;opacity:.3"></i>
      </div>
    <?php endif; ?>

    <div class="d-flex gap-2 mb-3">
      <?php if ($c['genre_name']): ?><span class="badge badge-genre"><?= h($c['genre_name']) ?></span><?php endif; ?>
      <span class="badge <?= statusBadgeClass($c['status']) ?>"><?= statusLabel($c['status']) ?></span>
    </div>

    <h1 class="fw-black display-6 mb-1"><?= h($c['title']) ?></h1>
    <p class="text-muted fs-5 mb-4"><?= h($c['artist_name'] ?? '') ?></p>

    <div class="row g-3 mb-4">
      <div class="col-sm-6">
        <div class="card p-3">
          <div class="text-muted small mb-1"><i class="bi bi-calendar3 me-1"></i>Дата и время</div>
          <div class="fw-semibold"><?= formatDateTime($c['date_time']) ?></div>
        </div>
      </div>
      <div class="col-sm-6">
        <div class="card p-3">
          <div class="text-muted small mb-1"><i class="bi bi-geo-alt me-1"></i>Место</div>
          <div class="fw-semibold"><?= h($c['venue_name'] ?? '') ?></div>
          <div class="text-muted small"><?= h($c['city'] ?? '') ?>, <?= h($c['venue_address'] ?? '') ?></div>
        </div>
      </div>
    </div>

    <?php if ($c['description']): ?>
      <div class="mb-4">
        <h5 class="fw-bold mb-2">О концерте</h5>
        <p class="text-muted"><?= nl2br(h($c['description'])) ?></p>
      </div>
    <?php endif; ?>

    <?php if ($c['artist_photo'] || $c['artist_bio']): ?>
      <div class="card p-4">
        <div class="d-flex gap-3 align-items-center mb-3">
          <?php if ($c['artist_photo']): ?>
            <img src="<?= h($c['artist_photo']) ?>" class="rounded-circle" style="width:56px;height:56px;object-fit:cover;flex-shrink:0">
          <?php else: ?>
            <div class="rounded-circle d-flex align-items-center justify-content-center" style="width:56px;height:56px;background:#2d1b69;flex-shrink:0">
              <i class="bi bi-person-fill text-white fs-4"></i>
            </div>
          <?php endif; ?>
          <h5 class="fw-bold mb-0"><?= h($c['artist_name'] ?? 'Исполнитель') ?></h5>
        </div>
        <?php if ($c['artist_bio']): ?>
          <p class="text-muted mb-0"><?= nl2br(h($c['artist_bio'])) ?></p>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>

  <!-- Right: buy tickets -->
  <div class="col-lg-5">
    <div class="card p-4 sticky-top" style="top:24px">
      <h4 class="fw-bold mb-1">Купить билеты</h4>
      <?php
        $left = (int)$c['tickets_left'];
        $pct  = $c['tickets_total'] > 0 ? round(($c['tickets_sold'] / $c['tickets_total']) * 100) : 100;
      ?>
      <div class="d-flex justify-content-between align-items-center mb-1">
        <span class="text-muted small"><?= $left ?> из <?= $c['tickets_total'] ?> доступно</span>
        <span class="fw-bold fs-4"><?= formatPrice((float)$c['price']) ?></span>
      </div>
      <div class="ticket-progress mb-4">
        <div class="ticket-progress-bar" style="width:<?= $pct ?>%"></div>
      </div>

      <?php if ($msg): ?>
        <div class="alert alert-success mb-3"><?= h($msg) ?></div>
      <?php endif; ?>
      <?php if ($err): ?>
        <div class="alert alert-danger mb-3"><?= h($err) ?></div>
      <?php endif; ?>

      <?php if ($c['status'] === 'upcoming' && $left > 0): ?>
      <form method="post">
        <div class="mb-3">
          <label class="form-label small text-muted">Имя и фамилия *</label>
          <input type="text" name="buyer_name" class="form-control"
                 value="<?= h($currentUser['full_name'] ?? ($_POST['buyer_name'] ?? '')) ?>" required>
        </div>
        <div class="mb-3">
          <label class="form-label small text-muted">Email *</label>
          <input type="email" name="buyer_email" class="form-control"
                 value="<?= h($currentUser['email'] ?? ($_POST['buyer_email'] ?? '')) ?>" required>
        </div>
        <div class="mb-3">
          <label class="form-label small text-muted">Телефон</label>
          <input type="text" name="buyer_phone" class="form-control"
                 value="<?= h($currentUser['phone'] ?? ($_POST['buyer_phone'] ?? '')) ?>">
        </div>
        <div class="mb-3">
          <label class="form-label small text-muted">Количество билетов</label>
          <select name="tickets_count" id="ticketCount" class="form-select"
                  onchange="updateTotal(this.value, <?= $c['price'] ?>)">
            <?php for ($i = 1; $i <= min(10, $left); $i++): ?>
              <option value="<?= $i ?>"><?= $i ?> — <?= formatPrice($i * $c['price']) ?></option>
            <?php endfor; ?>
          </select>
        </div>

        <!-- Способ оплаты -->
        <div class="mb-4">
          <label class="form-label small text-muted">Способ оплаты</label>
          <div class="d-flex flex-column gap-2" id="paymentMethods">
            <?php foreach ($paymentMethods as $key => $pm): ?>
            <label class="payment-option d-flex align-items-center gap-3 p-3 rounded-3 cursor-pointer"
                   style="border:2px solid var(--border);cursor:pointer;transition:border-color .15s"
                   onclick="selectPayment('<?= $key ?>')">
              <input type="radio" name="payment_method" value="<?= $key ?>"
                     id="pm_<?= $key ?>" class="d-none"
                     <?= ($key === 'card') ? 'checked' : '' ?>>
              <div class="d-flex align-items-center justify-content-center rounded-2"
                   style="width:40px;height:40px;background:rgba(124,58,237,.15);flex-shrink:0">
                <i class="bi <?= $pm['icon'] ?> fs-5" style="color:#a78bfa"></i>
              </div>
              <div>
                <div class="fw-semibold small"><?= $pm['label'] ?></div>
                <div class="text-muted" style="font-size:.75rem"><?= $pm['desc'] ?></div>
              </div>
              <i class="bi bi-check-circle-fill ms-auto fs-5 pm-check" style="color:#7c3aed;display:none"></i>
            </label>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-3 px-1">
          <span class="text-muted small">Итого к оплате:</span>
          <span class="fw-bold fs-5" id="totalPrice"><?= formatPrice((float)$c['price']) ?></span>
        </div>

        <button type="submit" class="btn btn-accent w-100 py-2 fw-semibold">
          <i class="bi bi-ticket me-2"></i>Купить билеты
        </button>
      </form>
      <?php elseif ($left <= 0): ?>
        <div class="text-center py-3">
          <span class="badge bg-danger fs-6 px-4 py-2">Билеты распроданы</span>
        </div>
      <?php else: ?>
        <div class="text-center py-3 text-muted">Продажа билетов завершена</div>
      <?php endif; ?>
    </div>
  </div>
</div>

<style>
.payment-option.selected { border-color: #7c3aed !important; background: rgba(124,58,237,.06); }
</style>
<script>
function selectPayment(key) {
  document.querySelectorAll('.payment-option').forEach(function(el) {
    el.classList.remove('selected');
    el.querySelector('.pm-check').style.display = 'none';
  });
  var label = document.querySelector('label[onclick="selectPayment(\''+key+'\')"]');
  if (label) {
    label.classList.add('selected');
    label.querySelector('.pm-check').style.display = '';
    label.querySelector('input[type=radio]').checked = true;
  }
}
function updateTotal(count, price) {
  var fmt = new Intl.NumberFormat('ru-RU').format(Math.round(count * price));
  document.getElementById('totalPrice').textContent = fmt + ' ₽';
}
// Инициализация
document.addEventListener('DOMContentLoaded', function(){
  selectPayment('card');
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
