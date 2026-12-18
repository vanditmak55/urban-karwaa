<?php
require_once 'includes/supabase.php';

function render_article_body($body) {
    $paragraphs = preg_split('/\n\s*\n/', trim($body ?? ''));
    $html = '';
    foreach ($paragraphs as $p) {
        $p = htmlspecialchars(trim($p));
        if ($p === '') continue;
        $p = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $p);
        $p = nl2br($p);
        $html .= "<p>$p</p>\n";
    }
    return $html;
}

$slug = $_GET['slug'] ?? '';
$article = null;
if ($slug) {
    try {
        $rows = sb_select('articles', 'select=*&slug=eq.' . urlencode($slug));
        if (!$rows) $rows = sb_select('articles', 'select=*&id=eq.' . urlencode($slug));
        $article = $rows[0] ?? null;
    } catch (Exception $e) {
        $article = null;
    }
}

$pageTitle = ($article['title'] ?? 'Blog Details') . " | Urban Karwaa";
if ($article) {
    $seoOverride = [
        'path'        => 'blog/' . rawurlencode($article['slug'] ?: $article['id']),
        'title'       => $pageTitle,
        'description' => mb_substr(trim($article['summary'] ?: $article['body'] ?: $article['title']), 0, 160),
    ];
}
include 'includes/header.php';
?>
        <section class="blog-details">
            <a href="blog-list-right.php" aria-label="Back to blog list" style="position:fixed;top:110px;left:20px;width:44px;height:44px;border-radius:50%;background:linear-gradient(90deg, var(--hyperfly-base, #D06A48) 0%, var(--hyperfly-base2, #DB937B) 100%);box-shadow:0 4px 14px rgba(0,0,0,0.2);color:#fff;display:flex;align-items:center;justify-content:center;font-size:16px;z-index:99">
                <i aria-hidden="true" class="fas fa-angle-left"></i>
            </a>
            <div class="container">
                <div class="row gutter-y-60 justify-content-center">
                    <div class="col-lg-8">
                    <?php if (!$article): ?>
                        <div class="blog-details__content">
                            <h2 class="blog-details__heading">Post coming soon</h2>
                            <p>This article isn't published yet. Check back soon, or head back to the blog list.</p>
                        </div><!-- /.blog-details__content -->
                    <?php else:
                        $when = $article['publishedAt'] ?? $article['createdAt'] ?? null;
                        $when = $when ? date('d M Y', intval($when) / 1000) : '';
                        $tags = $article['tags'] ?? [];
                    ?>
                        <?php if (!empty($article['coverImage'])): ?>
                        <div class="blog-details__image">
                            <img src="data:image/jpeg;base64,<?php echo htmlspecialchars($article['coverImage']); ?>" alt="<?php echo htmlspecialchars($article['title']); ?>">
                        </div><!-- /.blog-details__image -->
                        <?php endif; ?>
                        <div class="blog-details__content">
                            <?php if ($when): ?><p style="margin:0 0 16px;color:var(--hyperfly-text,#5D5F60)"><?php echo htmlspecialchars($when); ?></p><?php endif; ?>
                            <h2 class="blog-details__heading"><?php echo htmlspecialchars($article['title']); ?></h2>
                            <?php if (!empty($article['summary'])): ?><p><strong><?php echo htmlspecialchars($article['summary']); ?></strong></p><?php endif; ?>
                            <?php echo render_article_body($article['body'] ?? ''); ?>
                            <?php if ($tags): ?>
                            <div class="sidebar__tags" style="display:flex;flex-wrap:wrap;gap:10px;margin:20px 0 0">
                                <?php foreach ($tags as $t): ?><a href="blog-list-right.php"><?php echo htmlspecialchars($t); ?></a><?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </div><!-- /.blog-details__content -->
                    <?php endif; ?>
                    </div><!-- /.col-lg-8 -->
                </div><!-- /.row -->
            </div><!-- /.container -->
        </section><!-- /.blog-details -->
<?php include 'includes/footer.php'; ?>
