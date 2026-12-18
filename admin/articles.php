<?php
require_once __DIR__ . '/../includes/admin_auth.php';
require_admin();
require_once __DIR__ . '/../includes/supabase.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    sb_delete('articles', 'id=eq.' . urlencode($_POST['delete_id']));
    header('Location: articles.php');
    exit;
}

$articles = sb_select('articles', 'select=*&order=publishedAt.desc.nullslast&order=createdAt.desc');

$pageTitle = 'Articles — Admin';
$activeTab = 'articles';
require __DIR__ . '/../includes/admin_nav.php';
?>

<h2 style="margin-top:0">Articles (<?php echo count($articles); ?>)</h2>
<a href="article-form.php" class="btn" style="margin-bottom:14px;display:inline-block">+ Add article</a>

<?php if (!$articles): ?>
  <p class="muted">No articles yet.</p>
<?php endif; ?>

<?php foreach ($articles as $a):
  $when = $a['publishedAt'] ?? $a['createdAt'] ?? null;
  $when = $when ? date('d M Y', intval($when) / 1000) : '';
?>
  <div class="list-item">
    <div class="grow">
      <b><?php echo htmlspecialchars($a['title'] ?: '(untitled)'); ?></b>
      <div class="muted"><?php echo htmlspecialchars($when); ?></div>
    </div>
    <a href="article-form.php?id=<?php echo urlencode($a['id']); ?>" class="btn sm ghost">Edit</a>
    <form method="post" onsubmit="return confirm('Delete this article?')" style="margin:0">
      <input type="hidden" name="delete_id" value="<?php echo htmlspecialchars($a['id']); ?>">
      <button type="submit" class="btn sm danger">Delete</button>
    </form>
  </div>
<?php endforeach; ?>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
