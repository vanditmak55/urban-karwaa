<?php
require_once 'includes/supabase.php';
$pageTitle = "Insights || Urban Karwaa";
include 'includes/header.php';

$articles = [];
try {
    $articles = sb_select('articles', 'select=*&order=publishedAt.desc.nullslast&order=createdAt.desc');
} catch (Exception $e) {
    // Fail quietly on the public site — show an empty state instead of an error.
}

$searchTerm = trim($_GET['q'] ?? '');
if ($searchTerm !== '') {
    $needle = mb_strtolower($searchTerm);
    $articles = array_values(array_filter($articles, function ($a) use ($needle) {
        $haystack = mb_strtolower($a['title'] ?? '');
        return mb_strpos($haystack, $needle) !== false;
    }));
}
?>
        <section class="page-header">
            <div class="page-header__bg" style="background-image: url(assets/images/urban-karwaa/blog-list-hero.png);"></div><!-- /.page-header__bg -->
            <div class="container">
                <h2 class="page-header__title bw-split-in-right">Insights</h2>
                <ul class="hyperfly-breadcrumb list-unstyled">
                    <li><a href="index.php">Urban Karwaa</a></li>
                    <li><span>Insights</span></li>
                </ul><!-- /.thm-breadcrumb list-unstyled -->
            </div><!-- /.container -->
        </section><!-- /.page-header -->

        <section class="blog-list">
            <div class="container">
                <div class="row gutter-y-60 justify-content-center">
                    <div class="col-lg-8">
                        <div class="sidebar" style="margin-bottom:40px">
                            <aside class="widget-area">
                                <div class="sidebar__form sidebar__single" data-aos="fade-up" data-aos-delay="100">
                                    <form action="blog-list-right.php" method="get" class="sidebar__search">
                                        <input type="text" name="q" value="<?php echo htmlspecialchars($searchTerm); ?>" placeholder="Search...." />
                                        <button type="submit" aria-label="search submit" class="sidebar__search__icon">
                                            <i class="icon-search"></i>
                                        </button>
                                    </form><!-- /.sidebar__search -->
                                </div><!-- /.sidebar__form sidebar__single -->
                            </aside><!-- /.widget-area -->
                        </div><!-- /.sidebar -->
                        <?php if ($searchTerm !== ''): ?>
                            <p style="margin-bottom:30px">
                                <?php echo count($articles); ?> result<?php echo count($articles) === 1 ? '' : 's'; ?> for "<?php echo htmlspecialchars($searchTerm); ?>" — <a href="blog-list-right.php">clear search</a>
                            </p>
                        <?php endif; ?>
                        <?php if (!$articles): ?>
                            <p><?php echo $searchTerm !== '' ? 'No articles matched your search.' : 'No articles published yet — check back soon.'; ?></p>
                        <?php else: foreach ($articles as $a):
                            $when = $a['publishedAt'] ?? $a['createdAt'] ?? null;
                            $day = $when ? date('d', intval($when) / 1000) : '';
                            $month = $when ? date('F', intval($when) / 1000) : '';
                            $img = !empty($a['coverImage']) ? 'data:image/jpeg;base64,' . $a['coverImage'] : 'assets/images/urban-karwaa/booking-van.png';
                            $href = 'blog/' . urlencode($a['slug'] ?: $a['id']);
                        ?>
                        <div class="blog-card-list">
                            <div class="blog-card-list__image">
                                <img src="<?php echo htmlspecialchars($img); ?>" alt="<?php echo htmlspecialchars($a['title'] ?: 'Urban Karwaa'); ?>">
                                <img src="<?php echo htmlspecialchars($img); ?>" alt="<?php echo htmlspecialchars($a['title'] ?: 'Urban Karwaa'); ?>">
                                <div class="blog-card-list__date">
                                    <span><?php echo htmlspecialchars($day); ?></span>
                                    <?php echo htmlspecialchars($month); ?>
                                </div><!-- /.blog-card__date -->
                            </div>
                            <div class="blog-card-list__content">
                                <h3 class="blog-card-list__title">
                                    <a href="<?php echo htmlspecialchars($href); ?>"><?php echo htmlspecialchars($a['title'] ?: 'Untitled'); ?></a>
                                </h3><!-- /.blog-card-list__title -->
                                <a href="<?php echo htmlspecialchars($href); ?>" class="hyperfly-btn">
                                    <i>Read More<i class="fas fa-angle-right"></i></i>
                                    <span>Read More<i class="fas fa-angle-right"></i></span>
                                </a><!-- /.blog-card-list__link -->
                            </div><!-- /.blog-card-list__content -->
                        </div><!-- /.blog-card-list -->
                        <?php endforeach; endif; ?>
                    </div><!-- /.col-lg-8 -->
                </div><!-- /.row -->
            </div><!-- /.container -->
        </section><!-- /.blog-list -->
<?php include 'includes/footer.php'; ?>
