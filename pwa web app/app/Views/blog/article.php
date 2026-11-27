<main class="bms-blog-article-page">
    <article class="bms-blog-article-shell">
        <nav class="bms-blog-breadcrumbs" aria-label="Breadcrumb"><a href="<?= APP_URL ?>/">Home</a><i class="bi bi-chevron-right"></i><a href="<?= APP_URL ?>/blogs">Blog</a><i class="bi bi-chevron-right"></i><span aria-current="page"><?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?></span></nav>
        <header class="bms-blog-article-header"><span class="bms-blog-kicker"><i class="bi bi-journal-text"></i> BOOKMYSTUDIO JOURNAL</span><time datetime="<?= htmlspecialchars(date('Y-m-d', strtotime($post['published_at'])), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(date('F j, Y', strtotime($post['published_at'])), ENT_QUOTES, 'UTF-8') ?></time><h1><?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?></h1><p><?= htmlspecialchars($post['excerpt'], ENT_QUOTES, 'UTF-8') ?></p></header>
        <?php if (!empty($post['cover_image'])): ?><figure class="bms-blog-article-cover"><img src="<?= htmlspecialchars($post['cover_image'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?>"></figure><?php endif; ?>
        <div class="bms-blog-article-body"><div class="blog-article-content"><?= $articleHtml ?></div></div>
        <aside class="bms-blog-article-cta"><span class="bms-blog-cta-icon"><i class="bi bi-stars"></i></span><div><span class="bms-blog-overline">MAKE YOUR NEXT IDEA HAPPEN</span><h2>Find a space to create.</h2><p>Explore studios for music, photography, podcasts, and more.</p></div><a href="<?= APP_URL ?>/studios">Explore studios <i class="bi bi-arrow-up-right"></i></a></aside>
        <div class="bms-blog-back-bottom"><a class="bms-blog-back" href="<?= APP_URL ?>/blogs"><i class="bi bi-arrow-left"></i> Back to all stories</a></div>
    </article>
</main>
