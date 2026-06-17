<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

$currentUser = requireAdmin();
$db = getDB();
$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'create' || $action === 'edit') {
        $title      = trim($_POST['title'] ?? '');
        $artistId   = (int)($_POST['artist_id'] ?? 0) ?: null;
        $venueId    = (int)($_POST['venue_id'] ?? 0) ?: null;
        $dateTime   = $_POST['date_time'] ?? '';
        $price      = (float)($_POST['price'] ?? 0);
        $total      = (int)($_POST['tickets_total'] ?? 100);
        $desc       = trim($_POST['description'] ?? '');
        $poster     = trim($_POST['poster_url'] ?? '') ?: null;
        $status     = $_POST['status'] ?? 'upcoming';
        if (!$title || !$dateTime) { $err = 'Укажите название и дату'; }
        elseif ($action === 'create') {
            $db->prepare('INSERT INTO concerts (title,artist_id,venue_id,date_time,price,tickets_total,description,poster_url,status) VALUES (?,?,?,?,?,?,?,?,?)')->execute([$title,$artistId,$venueId,$dateTime,$price,$total,$desc,$poster,$status]);
            $msg = 'Концерт добавлен';
        } else {
            $id = (int)$_POST['id'];
            $db->prepare('UPDATE concerts SET title=?,artist_id=?,venue_id=?,date_time=?,price=?,tickets_total=?,description=?,poster_url=?,status=? WHERE id=?')->execute([$title,$artistId,$venueId,$dateTime,$price,$total,$desc,$poster,$status,$id]);
            $msg = 'Концерт обновлён';
        }
    } elseif ($action === 'delete') {
        $db->prepare('DELETE FROM concerts WHERE id=?')->execute([(int)$_POST['id']]);
        $msg = 'Концерт удалён';
    }
}

$concerts = $db->query("
    SELECT c.*, a.name AS artist_name, v.name AS venue_name, v.city,
           (c.tickets_total - c.tickets_sold) AS tickets_left
    FROM concerts c
    LEFT JOIN artists a ON c.artist_id = a.id
    LEFT JOIN venues v ON c.venue_id = v.id
    ORDER BY c.date_time DESC
")->fetchAll();

$artists = $db->query('SELECT id, name FROM artists ORDER BY name')->fetchAll();
$venues  = $db->query('SELECT id, name, city FROM venues ORDER BY city, name')->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <a href="/admin/index.php" class="text-muted small text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Назад</a>
    <h3 class="fw-black text-white mb-0 mt-1">Концерты</h3>
  </div>
  <button class="btn btn-accent" data-bs-toggle="modal" data-bs-target="#formModal" onclick="setMode('create')">
    <i class="bi bi-plus-lg me-1"></i> Добавить концерт
  </button>
</div>

<?php if ($msg): ?><div class="alert alert-success mb-3"><?= h($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger mb-3"><?= h($err) ?></div><?php endif; ?>

<div class="card p-0">
  <div class="table-responsive">
    <table class="table mb-0">
      <thead><tr><th class="ps-4">Концерт</th><th>Дата</th><th>Место</th><th>Цена</th><th>Билеты</th><th>Статус</th><th class="text-end pe-4">Действия</th></tr></thead>
      <tbody>
        <?php foreach ($concerts as $c): ?>
        <tr>
          <td class="ps-4">
            <div class="fw-semibold text-white"><?= h($c['title']) ?></div>
            <div class="text-muted small"><?= h($c['artist_name'] ?? '—') ?></div>
          </td>
          <td class="text-muted small"><?= date('d.m.Y H:i', strtotime($c['date_time'])) ?></td>
          <td class="text-muted small"><?= h($c['venue_name'] ?? '—') ?>, <?= h($c['city'] ?? '') ?></td>
          <td class="text-white"><?= formatPrice((float)$c['price']) ?></td>
          <td>
            <span class="text-white"><?= $c['tickets_sold'] ?></span>
            <span class="text-muted small"> / <?= $c['tickets_total'] ?></span>
          </td>
          <td><span class="badge <?= statusBadgeClass($c['status']) ?>"><?= statusLabel($c['status']) ?></span></td>
          <td class="text-end pe-4">
            <button class="btn btn-sm btn-outline-secondary me-1"
                    data-bs-toggle="modal" data-bs-target="#formModal"
                    onclick="setMode('edit',<?= htmlspecialchars(json_encode($c), ENT_QUOTES) ?>)">
              <i class="bi bi-pencil"></i>
            </button>
            <form method="post" class="d-inline">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= $c['id'] ?>">
              <button type="submit" class="btn btn-sm btn-outline-danger"
                      onclick="return confirm('Удалить концерт?')"><i class="bi bi-trash"></i></button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal -->
<div class="modal fade" id="formModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form method="post">
        <input type="hidden" name="action" id="formAction" value="create">
        <input type="hidden" name="id" id="formId">
        <div class="modal-header">
          <h5 class="modal-title text-white" id="formTitle">Добавить концерт</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-12"><label class="form-label small text-muted">Название *</label><input type="text" name="title" id="fTitle" class="form-control" required></div>
            <div class="col-md-6">
              <label class="form-label small text-muted">Исполнитель</label>
              <select name="artist_id" id="fArtist" class="form-select">
                <option value="">— Без исполнителя —</option>
                <?php foreach ($artists as $a): ?><option value="<?= $a['id'] ?>"><?= h($a['name']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label small text-muted">Площадка</label>
              <select name="venue_id" id="fVenue" class="form-select">
                <option value="">— Без площадки —</option>
                <?php foreach ($venues as $v): ?><option value="<?= $v['id'] ?>"><?= h($v['name']) ?>, <?= h($v['city']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6"><label class="form-label small text-muted">Дата и время *</label><input type="datetime-local" name="date_time" id="fDate" class="form-control" required></div>
            <div class="col-md-3"><label class="form-label small text-muted">Цена (₽)</label><input type="number" name="price" id="fPrice" class="form-control" min="0" step="50" value="0"></div>
            <div class="col-md-3"><label class="form-label small text-muted">Всего билетов</label><input type="number" name="tickets_total" id="fTotal" class="form-control" min="1" value="100"></div>
            <div class="col-md-6"><label class="form-label small text-muted">Статус</label>
              <select name="status" id="fStatus" class="form-select">
                <option value="upcoming">Скоро</option>
                <option value="completed">Завершён</option>
                <option value="cancelled">Отменён</option>
              </select>
            </div>
            <div class="col-md-6"><label class="form-label small text-muted">URL постера</label><input type="url" name="poster_url" id="fPoster" class="form-control" placeholder="https://..."></div>
            <div class="col-12"><label class="form-label small text-muted">Описание</label><textarea name="description" id="fDesc" class="form-control" rows="3"></textarea></div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
          <button type="submit" class="btn btn-accent">Сохранить</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function setMode(mode, data) {
  document.getElementById('formAction').value = mode;
  document.getElementById('formTitle').textContent = mode === 'create' ? 'Добавить концерт' : 'Редактировать концерт';
  const fields = { fTitle:'title', fDate:'date_time', fPrice:'price', fTotal:'tickets_total', fPoster:'poster_url', fDesc:'description', fStatus:'status', fId:'id', fArtist:'artist_id', fVenue:'venue_id' };
  if (mode === 'create') {
    Object.keys(fields).forEach(id => { const el = document.getElementById(id); if(el) el.value = id === 'fTotal' ? 100 : id === 'fStatus' ? 'upcoming' : ''; });
  } else {
    document.getElementById('formId').value = data.id;
    document.getElementById('fTitle').value  = data.title || '';
    document.getElementById('fDate').value   = data.date_time ? data.date_time.slice(0,16) : '';
    document.getElementById('fPrice').value  = data.price || 0;
    document.getElementById('fTotal').value  = data.tickets_total || 100;
    document.getElementById('fPoster').value = data.poster_url || '';
    document.getElementById('fDesc').value   = data.description || '';
    document.getElementById('fStatus').value = data.status || 'upcoming';
    document.getElementById('fArtist').value = data.artist_id || '';
    document.getElementById('fVenue').value  = data.venue_id || '';
  }
}
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
