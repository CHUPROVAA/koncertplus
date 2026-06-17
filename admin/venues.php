<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

$currentUser = requireAdmin();
$db = getDB();
$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action   = $_POST['action'] ?? '';
    $name     = trim($_POST['name'] ?? '');
    $city     = trim($_POST['city'] ?? '');
    $address  = trim($_POST['address'] ?? '');
    $capacity = (int)($_POST['capacity'] ?? 500);
    $desc     = trim($_POST['description'] ?? '');
    if ($action === 'create') {
        if (!$name || !$city || !$address) { $err = 'Заполните обязательные поля'; }
        else { $db->prepare('INSERT INTO venues (name,city,address,capacity,description) VALUES (?,?,?,?,?)')->execute([$name,$city,$address,$capacity,$desc]); $msg='Площадка добавлена'; }
    } elseif ($action === 'edit') {
        $id = (int)$_POST['id'];
        $db->prepare('UPDATE venues SET name=?,city=?,address=?,capacity=?,description=? WHERE id=?')->execute([$name,$city,$address,$capacity,$desc,$id]); $msg='Обновлено';
    } elseif ($action === 'delete') {
        $db->prepare('DELETE FROM venues WHERE id=?')->execute([(int)$_POST['id']]); $msg='Удалено';
    }
}

$venues = $db->query('SELECT * FROM venues ORDER BY city, name')->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <a href="/admin/index.php" class="text-muted small text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Назад</a>
    <h3 class="fw-black text-white mb-0 mt-1">Площадки</h3>
  </div>
  <button class="btn btn-accent" data-bs-toggle="modal" data-bs-target="#formModal" onclick="setMode('create')">
    <i class="bi bi-plus-lg me-1"></i> Добавить
  </button>
</div>

<?php if ($msg): ?><div class="alert alert-success mb-3"><?= h($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger mb-3"><?= h($err) ?></div><?php endif; ?>

<div class="card p-0">
  <div class="table-responsive">
    <table class="table mb-0">
      <thead><tr><th class="ps-4">Название</th><th>Город</th><th>Адрес</th><th>Вместимость</th><th class="text-end pe-4">Действия</th></tr></thead>
      <tbody>
        <?php foreach ($venues as $v): ?>
        <tr>
          <td class="ps-4 fw-semibold text-white"><?= h($v['name']) ?></td>
          <td class="text-muted"><?= h($v['city']) ?></td>
          <td class="text-muted small"><?= h($v['address']) ?></td>
          <td><?= number_format($v['capacity'],0,'.',' ') ?></td>
          <td class="text-end pe-4">
            <button class="btn btn-sm btn-outline-secondary me-1"
                    data-bs-toggle="modal" data-bs-target="#formModal"
                    onclick="setMode('edit',<?= htmlspecialchars(json_encode($v), ENT_QUOTES) ?>)">
              <i class="bi bi-pencil"></i>
            </button>
            <form method="post" class="d-inline">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= $v['id'] ?>">
              <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Удалить площадку?')"><i class="bi bi-trash"></i></button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal fade" id="formModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post">
        <input type="hidden" name="action" id="fAction" value="create">
        <input type="hidden" name="id" id="fId">
        <div class="modal-header">
          <h5 class="modal-title text-white" id="fTitle">Добавить площадку</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-12"><label class="form-label small text-muted">Название *</label><input type="text" name="name" id="fName" class="form-control" required></div>
            <div class="col-md-6"><label class="form-label small text-muted">Город *</label><input type="text" name="city" id="fCity" class="form-control" placeholder="Москва" required></div>
            <div class="col-md-6"><label class="form-label small text-muted">Вместимость</label><input type="number" name="capacity" id="fCapacity" class="form-control" min="1" value="500"></div>
            <div class="col-12"><label class="form-label small text-muted">Адрес *</label><input type="text" name="address" id="fAddress" class="form-control" required></div>
            <div class="col-12"><label class="form-label small text-muted">Описание</label><textarea name="description" id="fDesc" class="form-control" rows="2"></textarea></div>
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
function setMode(mode, d) {
  document.getElementById('fAction').value   = mode;
  document.getElementById('fTitle').textContent = mode==='create' ? 'Добавить площадку' : 'Редактировать';
  document.getElementById('fId').value       = d ? d.id : '';
  document.getElementById('fName').value     = d ? d.name : '';
  document.getElementById('fCity').value     = d ? d.city : '';
  document.getElementById('fAddress').value  = d ? d.address : '';
  document.getElementById('fCapacity').value = d ? d.capacity : 500;
  document.getElementById('fDesc').value     = d ? (d.description||'') : '';
}
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
