<?php
require_once __DIR__ . '/../includes/admin_auth.php';
require_admin();
require_once __DIR__ . '/../includes/supabase.php';

function slugify($title) {
    $slug = strtolower(trim($title));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
    return trim($slug, '-');
}

$editId = $_GET['id'] ?? null;
$article = null;
if ($editId) {
    $rows = sb_select('articles', 'select=*&id=eq.' . urlencode($editId));
    $article = $rows[0] ?? null;
}
$isEdit = !!$article;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    $summary = trim($_POST['summary'] ?? '');
    $body = trim($_POST['body'] ?? '');
    $coverImage = trim($_POST['coverImage'] ?? '');
    $tags = array_values(array_filter(array_map('trim', explode(',', $_POST['tags'] ?? ''))));
    $id = trim($_POST['id'] ?? '');
    $now = (int) (microtime(true) * 1000);

    if (!$title) {
        $error = 'Title is required.';
    } else {
        $slug = slugify($slug ?: $title);
        if ($id) {
            sb_update('articles', 'id=eq.' . urlencode($id), [
                'title' => $title, 'slug' => $slug, 'summary' => $summary, 'body' => $body,
                'coverImage' => $coverImage, 'tags' => $tags, 'updatedAt' => $now,
            ]);
        } else {
            sb_insert('articles', [
                'id' => sb_uuid4(), 'title' => $title, 'slug' => $slug, 'summary' => $summary, 'body' => $body,
                'coverImage' => $coverImage, 'tags' => $tags,
                'publishedAt' => $now, 'createdAt' => $now, 'updatedAt' => $now,
            ]);
        }
        header('Location: articles.php');
        exit;
    }
}

$pageTitle = ($isEdit ? 'Edit article' : 'Add article') . ' — Admin';
$activeTab = 'articles';
require __DIR__ . '/../includes/admin_nav.php';
?>

<h2 style="margin-top:0"><?php echo $isEdit ? 'Edit article' : 'Add article'; ?></h2>
<div class="form-card">
  <?php if ($error): ?><p class="error-text"><?php echo htmlspecialchars($error); ?></p><?php endif; ?>
  <form method="post">
    <input type="hidden" name="id" value="<?php echo htmlspecialchars($article['id'] ?? ''); ?>">
    <label class="field"><span>Title</span><input id="title" name="title" value="<?php echo htmlspecialchars($article['title'] ?? ''); ?>" required></label>
    <label class="field"><span>Slug (auto-generated from title if left blank)</span><input id="slug" name="slug" value="<?php echo htmlspecialchars($article['slug'] ?? ''); ?>"></label>
    <label class="field"><span>Summary</span><textarea name="summary" style="min-height:60px"><?php echo htmlspecialchars($article['summary'] ?? ''); ?></textarea></label>
    <label class="field">
      <span>Body — select text and click Bold (or Ctrl+B) to wrap it in **bold**</span>
      <button type="button" class="btn sm ghost" id="boldBtn" style="margin-bottom:6px">Bold</button>
      <textarea id="body" name="body" style="min-height:220px"><?php echo htmlspecialchars($article['body'] ?? ''); ?></textarea>
    </label>
    <label class="field"><span>Tags (comma separated)</span><input name="tags" value="<?php echo htmlspecialchars(implode(',', $article['tags'] ?? [])); ?>"></label>
    <label class="field">
      <span>Cover image (optional, max 5MB)</span>
      <input type="file" id="coverFile" accept="image/*">
      <input type="hidden" name="coverImage" id="coverImage" value="<?php echo htmlspecialchars($article['coverImage'] ?? ''); ?>">
      <div id="coverPreviewWrap" style="margin-top:8px">
        <?php if (!empty($article['coverImage'])): ?>
          <img id="coverPreview" src="data:image/jpeg;base64,<?php echo $article['coverImage']; ?>" style="max-width:220px;border-radius:8px;display:block">
        <?php else: ?>
          <img id="coverPreview" style="max-width:220px;border-radius:8px;display:none">
        <?php endif; ?>
      </div>
    </label>
    <button type="submit" class="btn">Save article</button>
    <a href="articles.php" class="btn ghost">Cancel</a>
  </form>
</div>

<script>
const bodyEl = document.getElementById('body');
document.getElementById('boldBtn').onclick = wrapBold;
bodyEl.addEventListener('keydown', (e) => {
  if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'b') { e.preventDefault(); wrapBold(); }
});
function wrapBold() {
  const start = bodyEl.selectionStart, end = bodyEl.selectionEnd;
  const val = bodyEl.value;
  bodyEl.value = val.slice(0, start) + '**' + val.slice(start, end) + '**' + val.slice(end);
  bodyEl.focus();
  bodyEl.selectionStart = start + 2;
  bodyEl.selectionEnd = end + 2;
}

const coverFile = document.getElementById('coverFile');
const coverImage = document.getElementById('coverImage');
const coverPreview = document.getElementById('coverPreview');
coverFile.onchange = () => {
  const file = coverFile.files[0];
  if (!file) return;
  if (!file.type.startsWith('image/')) return alert('Please choose an image file.');
  if (file.size > 5 * 1024 * 1024) return alert('Image must be 5MB or smaller.');
  const reader = new FileReader();
  reader.onload = () => {
    const base64 = String(reader.result).split(',')[1];
    coverImage.value = base64;
    coverPreview.src = String(reader.result);
    coverPreview.style.display = 'block';
  };
  reader.readAsDataURL(file);
};
</script>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
