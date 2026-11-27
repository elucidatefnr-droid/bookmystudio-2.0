<?php
$homeCities = [
    ['Jaipur','photo-1599661046289-e31897846e41'], ['Mumbai','photo-1570168007204-dfb528c6958f'],
    ['Delhi','photo-1587474260584-136574528ed5'], ['Bengaluru','photo-1596176530529-78163a4f7af2'],
    ['Hyderabad','photo-1572445271230-a78b5944a659'], ['Pune','photo-1595658658481-d53d3f999875'], ['Ahmedabad','photo-1570168007204-dfb528c6958f']
];
$publicCitySlugs = [];
foreach (($listingCities ?? []) as $listingCity) {
    $slug = strtolower(trim((string)preg_replace('/[^a-z0-9]+/i', '-', (string)($listingCity['city'] ?? '')), '-'));
    if ($slug !== '') $publicCitySlugs[$slug] = true;
}
?>
<section class="bms-welcome-intro" id="bmsWelcomeIntro" aria-labelledby="bmsWelcomeTitle" aria-describedby="bmsWelcomeDescription" aria-modal="true" role="dialog" hidden>
    <div class="bms-welcome-card">
        <img src="<?= APP_URL ?>/images/bookmystudio-logo.png?v=20261015-brand" alt="BookMyStudio" class="bms-welcome-logo">
        <span class="bms-welcome-kicker">FIND &middot; BOOK &middot; CREATE</span>
        <h2 id="bmsWelcomeTitle">Your next creative space<br><em>starts here.</em></h2>
        <p id="bmsWelcomeDescription">Discover studios, photographers, videographers, and equipment for your next project. Compare your options and send a booking request directly to the studio.</p>
        <a class="bms-welcome-cta" href="<?= APP_URL ?>/studios">Explore studios <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        <button class="bms-welcome-dismiss" type="button" data-welcome-dismiss>Continue to BookMyStudio</button>
    </div>
</section>
<script>
(() => {
    const intro = document.getElementById('bmsWelcomeIntro');
    const key = 'bms-welcome-intro-v1';
    if (!intro) return;
    try {
        if (localStorage.getItem(key)) return;
        localStorage.setItem(key, 'seen');
    } catch (error) {
        if (window.__bmsWelcomeShown) return;
        window.__bmsWelcomeShown = true;
    }
    intro.hidden = false;
    document.body.classList.add('bms-welcome-open');
    const dismiss = () => {
        intro.classList.add('is-leaving');
        document.body.classList.remove('bms-welcome-open');
        window.setTimeout(() => intro.remove(), 350);
    };
    intro.querySelectorAll('[data-welcome-dismiss], .bms-welcome-cta').forEach(button => button.addEventListener('click', dismiss));
    intro.addEventListener('click', event => { if (event.target === intro) dismiss(); });
    document.addEventListener('keydown', event => { if (event.key === 'Escape' && !intro.hidden) dismiss(); }, { once: true });
})();
</script>
<main class="bms-home">
    <section class="bms-hero">
        <div class="bms-hero-visual"><img src="<?= APP_URL ?>/images/home-hero-studio.png" alt="Professional video production studio with a camera, lighting, and white cyclorama"></div>
        <div class="bms-hero-copy"><div class="bms-eyebrow">FIND &nbsp;&middot;&nbsp; BOOK &nbsp;&middot;&nbsp; CREATE</div><h1><span class="hero-find">Spaces for</span><br><em>Creators</em></h1><p>Find studios, photographers, videographers, camera crew and equipment &mdash; all in one place.</p><div class="bms-hero-perks"><span><i class="bi bi-camera-fill"></i> Shoot</span><span><i class="bi bi-camera-reels-fill"></i> Create</span><span><i class="bi bi-people-fill"></i> Collaborate</span></div></div>
        <form class="bms-search" action="<?= APP_URL ?>/studios" method="GET">
            <label class="bms-search-field"><i class="bi bi-search"></i><span><b>Studio or location</b><input type="search" name="q" maxlength="120" placeholder="Search by studio name or location" autocomplete="off" aria-label="Search studios by name or location"></span></label>
            <label class="bms-search-field bms-search-category"><i class="bi bi-grid-fill"></i><span><b>Category</b><select name="category"><option value="">All Categories</option><?php foreach ($categories as $cat): ?><option value="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></option><?php endforeach; ?></select></span></label>
            <label class="bms-search-field"><i class="bi bi-calendar-event-fill"></i><span><b>Select Date</b><input type="date" name="date" min="<?= date('Y-m-d') ?>" aria-label="Booking date"></span></label>
            <button type="submit" class="btn btn-primary-gradient" aria-label="Search"><svg class="bms-search-submit-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="10.8" cy="10.8" r="6.7"></circle><path d="m16 16 4.2 4.2"></path></svg><span>Search</span></button>
        </form>
        <button type="button" class="bms-nearby-quick" data-nearby-trigger><i class="bi bi-geo-alt-fill"></i><span data-nearby-label>Near Me</span><small>Find studios near your location</small></button>
    </section>

    <div class="bms-trust"><span><i class="bi bi-shield-fill-check"></i><span><b>Verified Studios</b><small>Trusted &amp; inspected</small></span></span><span><i class="bi bi-calendar2-check-fill"></i><span><b>Easy Booking</b><small>Instant confirmation</small></span></span><span><i class="bi bi-credit-card-fill"></i><span><b>Secure Payment</b><small>Safe &amp; encrypted</small></span></span><span><i class="bi bi-geo-alt-fill"></i><span><b>Pan India Availability</b><small>Studios everywhere</small></span></span></div>

    <section class="bms-section bms-owner-demo-cta" aria-labelledby="ownerTrialHeading">
        <div class="bms-owner-demo-copy"><div class="bms-eyebrow">FOR STUDIO OWNERS</div><h2 id="ownerTrialHeading">See how StudioHub can grow your bookings</h2><p class="bms-section-subtitle">Showcase your space, connect with creators, and manage booking requests from one place.</p></div>
        <div class="bms-owner-demo-actions"><a class="btn btn-primary-gradient" href="<?= APP_URL ?>/register?role=owner"><i class="bi bi-building-add" aria-hidden="true"></i> Register your own studio <i class="bi bi-arrow-right" aria-hidden="true"></i></a><a class="btn btn-outline-custom" href="<?= APP_URL ?>/page/contact">Book a Demo <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a></div>
    </section>

    <?php if (($currentUser['role'] ?? null) === 'user'): ?>
    <section class="bms-section bms-my-bookings" aria-labelledby="myBookingsHeading">
        <div class="bms-section-head"><h2 id="myBookingsHeading">My Bookings</h2><a href="<?= APP_URL ?>/user/bookings" class="bms-view-all">View All <i class="bi bi-arrow-right"></i></a></div>
        <?php if ($nextBooking): ?>
            <?php $bookingImage = trim((string)($nextBooking['primary_image'] ?? '')); if ($bookingImage === '') $bookingImage = 'https://images.unsplash.com/photo-1598488035139-bdbb2231ce04?auto=format&fit=crop&w=900&q=80'; ?>
            <a class="bms-next-booking" href="<?= APP_URL ?>/user/bookings">
                <span class="bms-next-booking-image"><img src="<?= htmlspecialchars($bookingImage, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($nextBooking['studio_name'], ENT_QUOTES, 'UTF-8') ?>"></span>
                <span class="bms-next-booking-details"><span class="bms-booking-status <?= ($nextBooking['status'] ?? '') === 'confirmed' ? 'is-confirmed' : '' ?>"><i class="bi bi-circle-fill"></i><?= ($nextBooking['status'] ?? '') === 'confirmed' ? 'Confirmed' : 'Upcoming' ?></span><strong><?= htmlspecialchars($nextBooking['studio_name'], ENT_QUOTES, 'UTF-8') ?></strong><span><i class="bi bi-calendar-event"></i> <?= date('d M Y', strtotime((string)$nextBooking['booking_date'])) ?></span><span><i class="bi bi-clock"></i> <?= date('g:i A', strtotime((string)$nextBooking['start_time'])) ?> &ndash; <?= date('g:i A', strtotime((string)$nextBooking['end_time'])) ?></span></span>
                <i class="bi bi-chevron-right bms-next-booking-arrow"></i>
            </a>
        <?php else: ?>
            <a class="bms-next-booking bms-booking-empty" href="<?= APP_URL ?>/studios"><span class="bms-booking-empty-icon"><i class="bi bi-calendar-plus"></i></span><span class="bms-next-booking-details"><strong>No upcoming bookings yet</strong><span>Find a studio and plan your next shoot or session.</span></span><span class="bms-booking-empty-cta">Explore studios <i class="bi bi-arrow-right"></i></span></a>
        <?php endif; ?>
    </section>
    <?php endif; ?>

    <section class="bms-business"><div class="bms-business-intro"><div class="bms-eyebrow">FOR CREATIVE PROFESSIONALS &amp; BUSINESSES</div><h2>Grow Your Business<br><em>With Us</em></h2><p>Get more bookings, showcase your work and manage your entire business with our easy-to-use tools.</p><a href="<?= APP_URL ?>/register?role=owner">Register as a Studio Owner <i class="bi bi-arrow-right"></i></a></div><div class="bms-business-grid"><?php foreach ([['bi-building','List Your Studio','Show your studio, manage availability and get bookings','pink','/register?role=owner'],['bi-camera','Join as Photographer','Showcase your portfolio and receive enquiries','green','/coming-soon/photographer'],['bi-camera-video','Join as Videographer','Get hired for events and productions','purple','/coming-soon/videographer'],['bi-gear','List Your Equipment','Rent out cameras, lights and more','orange','/coming-soon/equipment']] as [$icon,$title,$desc,$color,$url]): ?><a href="<?= APP_URL . $url ?>" class="bms-business-card"><span class="<?= $color ?>"><i class="bi <?= $icon ?>"></i></span><b><?= $title ?></b><small><?= $desc ?></small></a><?php endforeach; ?></div></section>

    <section class="bms-section bms-featured"><div class="bms-section-head"><div><div class="bms-eyebrow">HANDPICKED FOR YOU</div><h2>Popular Studios</h2></div><div class="bms-head-actions"><a href="<?= APP_URL ?>/studios" class="bms-view-all">View All <i class="bi bi-arrow-right"></i></a><button class="bms-round" aria-label="Previous studios"><i class="bi bi-arrow-left"></i></button><button class="bms-round" aria-label="Next studios"><i class="bi bi-arrow-right"></i></button></div></div>
        <div class="row g-3"><?php foreach (array_slice($featuredStudios, 0, 4) as $studio): ?><div class="col-sm-6 col-lg-3"><article class="bms-studio-card"><a href="<?= APP_URL ?>/studios/<?= rawurlencode($studio['slug'] ?? (string)$studio['id']) ?>" class="bms-studio-image"><img src="<?= htmlspecialchars($studio['primary_image'] ?? 'https://images.unsplash.com/photo-1648740678671-c37d78567ea8?auto=format&fit=crop&w=900&q=80') ?>" alt="<?= htmlspecialchars($studio['name']) ?>" loading="lazy" onerror="this.onerror=null;this.src='https://images.unsplash.com/photo-1648740678671-c37d78567ea8?auto=format&fit=crop&w=900&q=80'"><span class="bms-available-pill"><i class="bi bi-circle-fill"></i> Available Today</span><?php if (!empty($studio['is_verified'])): ?><span class="home-verified-pill"><i class="bi bi-patch-check-fill"></i> Verified</span><?php endif; ?></a><button type="button" class="bms-heart btn-wishlist" data-studio-id="<?= (int)$studio['id'] ?>" aria-label="Save <?= htmlspecialchars($studio['name']) ?>"><i class="bi bi-heart"></i></button><div class="bms-studio-info"><h3><?= htmlspecialchars($studio['name']) ?></h3><p><i class="bi bi-geo-alt-fill"></i> <?= htmlspecialchars($studio['city']) ?>, <?= htmlspecialchars($studio['state']) ?></p><div class="bms-studio-rating"><i class="bi bi-star-fill"></i> <?= number_format((float)$studio['avg_rating'], 1) ?> <span>(<?= (int)($studio['review_count'] ?? 0) ?>)</span></div><div class="bms-chips"><span><i class="bi bi-mic"></i> Pro Setup</span><span><i class="bi bi-camera"></i> Equipment</span></div><div class="bms-studio-bottom"><strong><?php if ((float)$studio['hourly_rate'] > 0): ?>&#8377;<?= number_format((float)$studio['hourly_rate'], 0) ?><small> /hour</small><?php else: ?>Price on request<?php endif; ?></strong><a href="<?= APP_URL ?>/studios/<?= rawurlencode($studio['slug'] ?? (string)$studio['id']) ?>"><?= (float)$studio['hourly_rate'] > 0 ? 'Book Now' : 'View Studio' ?> <i class="bi bi-arrow-right"></i></a></div></div></article></div><?php endforeach; ?></div>
    </section>

    <section id="why-bookmystudio" class="bms-benefits"><div class="bms-benefit-title"><div class="bms-eyebrow">WHY BOOKMYSTUDIO</div><h2>Built for<br>Creators &amp;<br>Educators</h2></div><?php foreach ([['bi-shield-fill-check','Verified Studios','blue'],['bi-camera-fill','Professional Equipment','pink'],['bi-calendar-event-fill','Real-Time Availability','purple'],['bi-credit-card-fill','Secure Booking','green'],['bi-headphones','Affordable Hourly Rates','pink'],['bi-chat-square-text-fill','Direct Communication','blue']] as [$icon,$label,$color]): ?><div class="bms-benefit"><span class="bms-benefit-icon <?= $color ?>"><i class="bi <?= $icon ?>"></i></span><b><?= $label ?></b></div><?php endforeach; ?></section>

    <section class="bms-section bms-cities"><div class="bms-section-head"><div><div class="bms-eyebrow">EXPLORE TOP CITIES</div><h2>Studios in Popular Cities</h2></div><a class="bms-view-all" href="<?= APP_URL ?>/studios">View All <i class="bi bi-arrow-right"></i></a></div><div class="bms-city-grid"><?php foreach($homeCities as [$city,$photo]): $citySlug = strtolower(trim((string)preg_replace('/[^a-z0-9]+/i', '-', $city), '-')); $cityUrl = isset($publicCitySlugs[$citySlug]) ? APP_URL . '/studios/' . rawurlencode($citySlug) : APP_URL . '/studios?city=' . rawurlencode($city); ?><a href="<?= htmlspecialchars($cityUrl, ENT_QUOTES, 'UTF-8') ?>"><img src="https://images.unsplash.com/<?= $photo ?>?auto=format&amp;fit=crop&amp;w=400&amp;q=80" alt="<?= htmlspecialchars($city, ENT_QUOTES, 'UTF-8') ?>" loading="lazy"><b><?= htmlspecialchars($city, ENT_QUOTES, 'UTF-8') ?></b></a><?php endforeach; ?></div></section>

    <section id="how-it-works" class="bms-section bms-steps"><div class="bms-section-head"><div><div class="bms-eyebrow">HOW IT WORKS</div><h2>From search to studio session</h2><p class="bms-section-subtitle">See the space, choose a time, and send your request directly to the studio.</p></div></div><div class="bms-step-grid"><?php foreach ([['01','bi-search','Find','Search by city, category, date, and budget'],['02','bi-card-image','Compare','Check photos, equipment, reviews, and rates'],['03','bi-calendar-check-fill','Request','Choose an available time and send your details'],['04','bi-chat-dots-fill','Confirm','Message the studio and agree on the final details']] as [$num,$icon,$title,$desc]): ?><article class="bms-step"><strong><?= $num ?></strong><span><i class="bi <?= $icon ?>"></i></span><b><?= $title ?></b><small><?= $desc ?></small><i class="bi bi-arrow-right bms-step-arrow"></i></article><?php endforeach; ?></div><div class="bms-steps-guide-link"><span>Want details about accounts, booking status, payments, reviews, and listing a studio?</span><a href="<?= APP_URL ?>/page/how-it-works">Read the complete guide <i class="bi bi-arrow-right" aria-hidden="true"></i></a></div></section>

    <section class="bms-section bms-home-faq" aria-labelledby="homeFaqTitle">
        <div class="bms-home-faq-heading"><div><div class="bms-eyebrow">COMMON QUESTIONS</div><h2 id="homeFaqTitle">A few helpful answers</h2><p>Quick details about booking and using BookMyStudio.</p></div><a href="<?= APP_URL ?>/page/how-it-works">Read the full guide <i class="bi bi-arrow-right" aria-hidden="true"></i></a></div>
        <div class="bms-home-faq-list">
            <details><summary>Does sending a booking request confirm the studio?</summary><p>No. Your request is saved as pending until the studio owner confirms the date and time. Send the WhatsApp message that opens after you submit so the owner can respond.</p></details>
            <details><summary>Do I need an account to book?</summary><p>Yes. Sign in with a customer account to choose a time and send a booking request. You can browse studio listings before signing in.</p></details>
            <details><summary>Do I pay online through BookMyStudio?</summary><p>No online payment is taken when you submit a request. Confirm the final price and payment arrangements directly with the studio owner.</p></details>
            <details><summary>Can I change or cancel a booking?</summary><p>You can cancel a pending request from My Bookings. For a confirmed session, contact the studio owner directly about changes.</p></details>
        </div>
    </section>

    <div class="bms-stats"><div><i class="bi bi-buildings"></i><span><b><?= number_format((int)($aboutStats['active_studios'] ?? 0)) ?></b><small>Active Studios</small></span></div><div><i class="bi bi-geo-alt"></i><span><b><?= number_format((int)($aboutStats['cities'] ?? 0)) ?></b><small>Cities with Listings</small></span></div><div><i class="bi bi-calendar2-check"></i><span><b><?= number_format((int)($aboutStats['completed_bookings'] ?? 0)) ?></b><small>Completed Bookings</small></span></div><div><i class="bi bi-grid"></i><span><b><?= number_format((int)($aboutStats['categories'] ?? 0)) ?></b><small>Studio Categories</small></span></div></div>

    <section class="bms-owner-cta"><div><div class="bms-eyebrow">YOUR NEXT PROJECT STARTS HERE</div><h2>Ready to Create<br>Something <em>Amazing?</em></h2><p>Find the right studio, professional, crew or equipment for your next project.</p><a href="<?= APP_URL ?>/studios">Start Exploring <i class="bi bi-arrow-right"></i></a><a class="bms-cta-secondary" href="<?= APP_URL ?>/register?role=owner">List Your Business <i class="bi bi-arrow-right"></i></a></div><img src="https://images.unsplash.com/photo-1492619375914-88005aa9e8fb?auto=format&amp;fit=crop&amp;w=1100&amp;q=85" alt="Professional video production studio" loading="lazy"></section>
</main>


