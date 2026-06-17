<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

$currentUser = requireAdmin();
$db = getDB();
$msg = ''; $err = '';

function handleAvatarUpload(): ?string {
    if (empty($_FILES['photo_file']['name'])) return null;
    $file = $_FILES['photo_file'];
    $allowed = ['image/jpeg','image/png','image/webp','image/gif'];
    if (!in_array($file['type'], $allowed)) return null;
    if ($file['size'] > 2 * 1024 * 1024) return null;
    $ext  = pathinfo($file['name'], PATHINFO_EXTENSION);
    $name = uniqid('artist_', true) . '.' . $ext;
    $dest = __DIR__ . '/../uploads/artists/' . $name;
    if (move_uploaded_file($file['tmp_name'], $dest)) {
        return '/uploads/artists/' . $name;
    }
    return null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action  = $_POST['action'] ?? '';
    $name    = trim($_POST['name'] ?? '');
    $genreId = (int)($_POST['genre_id'] ?? 0) ?: null;
    $bio     = trim($_POST['bio'] ?? '');

    if ($action === 'create') {
        if (!$name) { $err = 'Введите имя'; }
        else {
            $photo = handleAvatarUpload() ?? (trim($_POST['photo_url'] ?? '') ?: null);
            $db->prepare('INSERT INTO artists (name,genre_id,bio,photo_url) VALUES (?,?,?,?)')->execute([$name,$genreId,$bio,$photo]);
            $msg = 'Исполнитель добавлен';
        }
    } elseif ($action === 'edit') {
        $id    = (int)$_POST['id'];
        $photo = handleAvatarUpload();
        if (!$photo) {
            $photo = trim($_POST['photo_url'] ?? '') ?: null;
        }
        $db->prepare('UPDATE artists SET name=?,genre_id=?,bio=?,photo_url=? WHERE id=?')->execute([$name,$genreId,$bio,$photo,$id]);
        $msg = 'Обновлено';
    } elseif ($action === 'delete') {
        $db->prepare('DELETE FROM artists WHERE id=?')->execute([(int)$_POST['id']]);
        $msg = 'Удалено';
    }
}

$artists = $db->query('SELECT a.*, g.name AS genre_name FROM artists a LEFT JOIN genres g ON a.genre_id = g.id ORDER BY a.name')->fetchAll();
$genres  = $db->query('SELECT * FROM genres ORDER BY name')->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <a href="/admin/index.php" class="text-muted small text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Назад</a>
    <h3 class="fw-black mb-0 mt-1">Исполнители</h3>
  </div>
  <button class="btn btn-accent" data-bs-toggle="modal" data-bs-target="#formModal" onclick="setMode('create')">
    <i class="bi bi-plus-lg me-1"></i> Добавить
  </button>
</div>

<?php if ($msg): ?><div class="alert alert-success mb-3"><?= h($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger mb-3"><?= h($err) ?></div><?php endif; ?>

<div class="row g-3">
  <?php foreach ($artists as $a): ?>
  <div class="col-md-6 col-lg-4">
    <div class="card p-4">
      <div class="d-flex gap-3 align-items-center mb-3">
        <?php if ($a['photo_url']): ?>
          <img src="<?= h($a['photo_url']) ?>" class="rounded-circle" style="width:56px;height:56px;object-fit:cover">
        <?php else: ?>
          <div class="rounded-circle d-flex align-items-center justify-content-center" style="width:56px;height:56px;background:#2d1b69;flex-shrink:0">
            <i class="bi bi-person text-white fs-4"></i>
          </div>
        <?php endif; ?>
        <div>
          <div class="fw-bold"><?= h($a['name']) ?></div>
          <?php if ($a['genre_name']): ?><span class="badge badge-genre"><?= h($a['genre_name']) ?></span><?php endif; ?>
        </div>
      </div>
      <?php if ($a['bio']): ?><p class="text-muted small mb-3" style="overflow:hidden;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical"><?= h($a['bio']) ?></p><?php endif; ?>
      <div class="d-flex gap-2">
        <button class="btn btn-sm btn-outline-secondary flex-fill"
                data-bs-toggle="modal" data-bs-target="#formModal"
                onclick="setMode('edit',<?= htmlspecialchars(json_encode($a), ENT_QUOTES) ?>)">
          <i class="bi bi-pencil me-1"></i>Изменить
        </button>
        <form method="post" class="d-inline">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?= $a['id'] ?>">
          <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Удалить?')"><i class="bi bi-trash"></i></button>
        </form>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<div class="modal fade" id="formModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="action" id="fAction" value="create">
        <input type="hidden" name="id" id="fId">
        <div class="modal-header">
          <h5 class="modal-title" id="fTitle">Добавить исполнителя</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label small text-muted">Имя *</label>
            <input type="text" name="name" id="fName" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label small text-muted">Жанр</label>
            <select name="genre_id" id="fGenre" class="form-select">
              <option value="">— Без жанра —</option>
              <?php foreach ($genres as $g): ?>
                <option value="<?= $g['id'] ?>"><?= h($g['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label small text-muted">Аватар (файл)</label>
            <input type="file" name="photo_file" id="fFile" class="form-control" accept="image/*"
                   onchange="previewAvatar(this)">
            <div id="avatarPreview" class="mt-2 d-none">
              <img id="avatarImg" src="" class="rounded-circle" style="width:64px;height:64px;object-fit:cover">
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label small text-muted">или URL фото</label>
            <input type="url" name="photo_url" id="fPhoto" class="form-control" placeholder="https://...">
            <div class="form-text text-muted">Файл имеет приоритет над URL</div>
          </div>
          <div class="mb-3">
            <label class="form-label small text-muted">Биография</label>
            <textarea name="bio" id="fBio" class="form-control" rows="3"></textarea>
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
  document.getElementById('fAction').value = mode;
  document.getElementById('fTitle').textContent = mode === 'create' ? 'Добавить исполнителя' : 'Редактировать';
  document.getElementById('fId').value    = d ? d.id : '';
  document.getElementById('fName').value  = d ? d.name : '';
  document.getElementById('fGenre').value = d ? (d.genre_id || '') : '';
  document.getElementById('fPhoto').value = d ? (d.photo_url || '') : '';
  document.getElementById('fBio').value   = d ? (d.bio || '') : '';
  document.getElementById('fFile').value  = '';
  var prev = document.getElementById('avatarPreview');
  var img  = document.getElementById('avatarImg');
  if (d && d.photo_url) {
    img.src = d.photo_url;
    prev.classList.remove('d-none');
  } else {
    prev.classList.add('d-none');
  }
}
function previewAvatar(input) {
  var prev = document.getElementById('avatarPreview');
  var img  = document.getElementById('avatarImg');
  if (input.files && input.files[0]) {
    var reader = new FileReader();
    reader.onload = function(e) { img.src = e.target.result; prev.classList.remove('d-none'); };
    reader.readAsDataURL(input.files[0]);
  }
}
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
