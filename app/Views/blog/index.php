<?php $featuredPost = (int)$page === 1 ? ($posts[0] ?? null) : null; $latestPosts = $featuredPost ? array_slice($posts, 1) : $posts; ?>
<main class="bms-blog-page">
    <div class="bms-blog-shell">
        <header class="bms-blog-hero">
            <div class="bms-blog-hero-copy"><span class="bms-blog-kicker"><i class="bi bi-stars"></i> THE BOOKMYSTUDIO JOURNAL</span><h1>Ideas, stories &amp;<br><em>creative spaces.</em></h1><p>Fresh perspectives and practical guides for the people who make things happen.</p></div>
            <div class="bms-blog-hero-note"><span class="bms-blog-note-icon"><i class="bi bi-lightbulb"></i></span><p>Find inspiration.<br><strong>Then make it real.</strong></p><span class="bms-blog-note-line"></span></div>
        </header>

        <?php if (!$posts): ?>
            <section class="bms-blog-empty"><span><i class="bi bi-journal-richtext"></i></span><h2>Stories are on the way</h2><p>Our team is preparing fresh ideas and helpful guides. Check back soon.</p></section>
        <?php else: ?>
            <?php if ($featuredPost): ?>
            <section class="bms-blog-featured" aria-label="Featured story">
                <a class="bms-blog-feature-image" href="<?= APP_URL ?>/blogs/<?= rawurlencode($featuredPost['slug']) ?>" aria-label="Read <?= htmlspecialchars($featuredPost['title'], ENT_QUOTES, 'UTF-8') ?>">
                    <?php if (!empty($featuredPost['cover_image'])): ?><img src="<?= htmlspecialchars($featuredPost['cover_image'], ENT_QUOTES, 'UTF-8') ?>" alt="" fetchpriority="high"><?php else: ?><span class="bms-blog-image-placeholder"><i class="bi bi-camera-reels"></i></span><?php endif; ?>
                    <span class="bms-blog-feature-badge"><i class="bi bi-bookmark-star"></i> Featured story</span>
                </a>
                <div class="bms-blog-feature-copy"><div class="bms-blog-meta"><span>EDITOR'S PICK</span><time datetime="<?= htmlspecialchars(date('Y-m-d', strtotime($featuredPost['published_at'])), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(date('F j, Y', strtotime($featuredPost['published_at'])), ENT_QUOTES, 'UTF-8') ?></time></div><h2><a href="<?= APP_URL ?>/blogs/<?= rawurlencode($featuredPost['slug']) ?>"><?= htmlspecialchars($featuredPost['title'], ENT_QUOTES, 'UTF-8') ?></a></h2><p><?= htmlspecialchars($featuredPost['excerpt'], ENT_QUOTES, 'UTF-8') ?></p><a class="bms-blog-read-link" href="<?= APP_URL ?>/blogs/<?= rawurlencode($featuredPost['slug']) ?>">Read the story <i class="bi bi-arrow-up-right"></i></a></div>
            </section>
            <?php endif; ?>

            <?php if ($latestPosts): ?><section class="bms-blog-latest"><div class="bms-blog-section-heading"><div><span class="bms-blog-overline">MORE TO EXPLORE</span><h2>Latest stories</h2></div><span><?= (int)$total ?> <?= (int)$total === 1 ? 'story' : 'stories' ?></span></div><div class="row g-4">
                <?php foreach ($latestPosts as $post): ?><div class="col-md-6 col-xl-4"><article class="bms-blog-card"><a class="bms-blog-card-image" href="<?= APP_URL ?>/blogs/<?= rawurlencode($post['slug']) ?>" aria-label="Read <?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?>"><?php if (!empty($post['cover_image'])): ?><img src="<?= htmlspecialchars($post['cover_image'], ENT_QUOTES, 'UTF-8') ?>" alt="" loading="lazy"><?php else: ?><span class="bms-blog-image-placeholder"><i class="bi bi-stars"></i></span><?php endif; ?><span class="bms-blog-card-arrow"><i class="bi bi-arrow-up-right"></i></span></a><div class="bms-blog-card-copy"><time datetime="<?= htmlspecialchars(date('Y-m-d', strtotime($post['published_at'])), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(date('M j, Y', strtotime($post['published_at'])), ENT_QUOTES, 'UTF-8') ?></time><h3><a href="<?= APP_URL ?>/blogs/<?= rawurlencode($post['slug']) ?>"><?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?></a></h3><p><?= htmlspecialchars($post['excerpt'], ENT_QUOTES, 'UTF-8') ?></p><a class="bms-blog-read-link" href="<?= APP_URL ?>/blogs/<?= rawurlencode($post['slug']) ?>">Read article <i class="bi bi-arrow-right"></i></a></div></article></div><?php endforeach; ?>
            </div></section><?php endif; ?>

            <?php if ($pages > 1): ?><nav class="bms-blog-pagination" aria-label="Blog pages"><div class="bms-blog-pagination-label">Page <?= (int)$page ?> of <?= (int)$pages ?></div><div class="bms-blog-pagination-links"><?php if ($page > 1): ?><a href="<?= APP_URL ?>/blogs?page=<?= $page - 1 ?>" aria-label="Previous page"><i class="bi bi-arrow-left"></i></a><?php endif; ?><?php for ($n=max(1,$page-2);$n<=min($pages,$page+2);$n++): ?><a class="<?= $n===$page?'is-current':'' ?>" href="<?= APP_URL ?>/blogs?page=<?= $n ?>" <?= $n===$page?'aria-current="page"':'' ?>><?= $n ?></a><?php endfor; ?><?php if ($page < $pages): ?><a href="<?= APP_URL ?>/blogs?page=<?= $page + 1 ?>" aria-label="Next page"><i class="bi bi-arrow-right"></i></a><?php endif; ?></div></nav><?php endif; ?>
        <?php endif; ?>
    </div>
</main>
