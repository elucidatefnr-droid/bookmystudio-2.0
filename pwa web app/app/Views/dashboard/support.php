<?php $isAdminSupport = ($supportRole ?? '') === 'admin'; ?>
<section class="dashboard-list-page dashboard-support-page">
    <header class="support-page-heading">
        <div>
            <span class="support-page-eyebrow"><i class="bi bi-life-preserver"></i> <?= $isAdminSupport ? 'ADMIN HELP DESK' : 'OWNER HELP DESK' ?></span>
            <h1>Help &amp; Support</h1>
            <p>Find quick answers or contact the BookMyStudio support team.</p>
        </div>
        <a class="btn btn-outline-custom" href="<?= htmlspecialchars($supportHome, ENT_QUOTES, 'UTF-8') ?>"><i class="bi bi-arrow-left me-1"></i> Back to dashboard</a>
    </header>

    <section class="support-contact-grid" aria-label="Contact support">
        <a class="support-contact-card" href="mailto:care@bookmystudio.co">
            <span class="support-contact-icon email"><i class="bi bi-envelope"></i></span>
            <span><small>Email support</small><strong>care@bookmystudio.co</strong><em>Send us your question</em></span>
            <i class="bi bi-arrow-up-right support-contact-arrow"></i>
        </a>
        <a class="support-contact-card" href="tel:+917727095487">
            <span class="support-contact-icon phone"><i class="bi bi-telephone"></i></span>
            <span><small>Call support</small><strong>+91 7727095487</strong><em>Talk to our support team</em></span>
            <i class="bi bi-arrow-up-right support-contact-arrow"></i>
        </a>
    </section>

    <section class="dashboard-list-card support-shortcuts-card" aria-labelledby="supportShortcutsHeading">
        <div class="dashboard-list-title"><i class="bi bi-lightning-charge"></i><h2 id="supportShortcutsHeading">Quick links</h2></div>
        <div class="support-shortcut-grid">
            <?php foreach ($supportLinks as $link): ?>
                <a class="support-shortcut" href="<?= htmlspecialchars($link['url'], ENT_QUOTES, 'UTF-8') ?>"><span><i class="bi <?= htmlspecialchars($link['icon'], ENT_QUOTES, 'UTF-8') ?>"></i></span><span><strong><?= htmlspecialchars($link['label'], ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars($link['description'], ENT_QUOTES, 'UTF-8') ?></small></span><i class="bi bi-arrow-right"></i></a>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="dashboard-list-card support-faq-card" aria-labelledby="supportFaqHeading">
        <div class="dashboard-list-title"><i class="bi bi-question-circle"></i><h2 id="supportFaqHeading">Frequently asked questions</h2></div>
        <div class="support-faq-list">
            <?php foreach ($supportFaqs as $faq): ?>
                <details><summary><?= htmlspecialchars($faq['question'], ENT_QUOTES, 'UTF-8') ?><i class="bi bi-chevron-down"></i></summary><p><?= htmlspecialchars($faq['answer'], ENT_QUOTES, 'UTF-8') ?></p></details>
            <?php endforeach; ?>
        </div>
    </section>
</section>
