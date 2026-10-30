<style>
    body:has(.coming-soon-page) { overflow:hidden; }
    .coming-soon-page { position:fixed; inset:0; z-index:2000; width:100vw; height:100vh; height:100dvh; display:grid; place-items:center; padding:24px 20px; overflow:hidden; background:radial-gradient(ellipse at 50% 0%,#6221b2 0,#30115f 35%,transparent 70%),#120923; }
    .coming-soon-panel { position:relative; width:min(1100px,100%); min-height:590px; display:flex; flex-direction:column; align-items:center; justify-content:center; padding:64px 28px; overflow:hidden; border:1px solid rgba(203,170,255,.24); border-radius:30px; text-align:center; background:linear-gradient(145deg,rgba(111,37,190,.95),rgba(64,12,125,.97) 48%,rgba(32,6,66,.99)); box-shadow:0 32px 100px rgba(17,4,42,.4),inset 0 1px rgba(255,255,255,.15); isolation:isolate; }
    .coming-soon-panel::before,.coming-soon-panel::after { content:""; position:absolute; z-index:-1; width:72vw; height:72vw; max-width:900px; max-height:900px; border:1px solid rgba(255,255,255,.08); border-radius:50%; box-shadow:0 0 0 34px rgba(255,255,255,.018),0 0 0 72px rgba(255,255,255,.014),0 0 0 112px rgba(255,255,255,.01); }
    .coming-soon-panel::after { width:44vw;height:44vw;max-width:550px;max-height:550px;border-color:rgba(244,199,255,.1);animation:cs-orbit 28s linear infinite; }
    .coming-soon-glow { position:absolute; z-index:-1; width:380px;height:380px;top:-210px;left:calc(50% - 190px);border-radius:50%;background:#c34cff;filter:blur(110px);opacity:.45; }
    .coming-soon-eyebrow { display:inline-flex; align-items:center; gap:9px; margin-bottom:18px; color:#eadbff; font-size:12px; font-weight:800; letter-spacing:.18em; text-transform:uppercase; }
    .coming-soon-eyebrow::before,.coming-soon-eyebrow::after { content:""; width:24px;height:1px;background:#d2adff;opacity:.65; }
    .coming-soon-feature { max-width:620px; margin:0 auto 2px; color:#e8d8ff; font-size:clamp(14px,2vw,18px); font-weight:600; }
    .coming-soon-title { position:relative; margin:0; color:#fff; font-size:clamp(76px,15vw,176px); line-height:.78; font-weight:900; letter-spacing:-.075em; text-transform:uppercase; text-shadow:0 12px 42px rgba(20,0,52,.35); animation:cs-arrive .8s cubic-bezier(.2,.8,.2,1) both; }
    .coming-soon-title span { display:block; margin-top:12px; color:transparent; -webkit-text-stroke:1.5px rgba(255,255,255,.9); font-weight:300; }
    .coming-soon-ribbon { position:relative; width:calc(100% + 56px); margin:12px 0 24px; padding:10px 0; transform:rotate(-3deg); color:#fff; background:rgba(28,5,63,.78); box-shadow:0 8px 22px rgba(20,0,52,.18); font-size:clamp(13px,2.3vw,22px); font-weight:800; letter-spacing:.12em; text-transform:uppercase; white-space:nowrap; }
    .coming-soon-ribbon span { display:inline-block; padding-left:24px; animation:cs-marquee 18s linear infinite; }
    .coming-soon-copy { max-width:490px; margin:8px auto 28px; color:rgba(255,255,255,.78); font-size:16px; line-height:1.7; }
    .coming-soon-actions { display:flex; justify-content:center; flex-wrap:wrap; gap:12px; }
    .coming-soon-actions a { display:inline-flex; min-height:48px; align-items:center; justify-content:center; gap:9px; padding:0 22px; border:1px solid rgba(255,255,255,.35); border-radius:12px; color:#fff; font-size:14px; font-weight:750; text-decoration:none; transition:transform .2s ease,background .2s ease; }
    .coming-soon-actions a:first-child { border-color:#fff;background:#fff;color:#491282;box-shadow:0 10px 26px rgba(17,4,42,.22); }
    .coming-soon-actions a:hover { transform:translateY(-3px);background:rgba(255,255,255,.13); }
    .coming-soon-actions a:first-child:hover { background:#f2e8ff; }
    @keyframes cs-arrive { from { opacity:0; transform:translateY(18px) scale(.97); } to { opacity:1; transform:translateY(0) scale(1); } }
    @keyframes cs-orbit { to { transform:rotate(360deg); } }
    @keyframes cs-marquee { to { transform:translateX(-25%); } }
    @media(max-width:600px) { .coming-soon-page { padding:16px 14px; } .coming-soon-panel { min-height:min(510px,calc(100dvh - 32px));padding:46px 18px;border-radius:22px; } .coming-soon-title { font-size:clamp(70px,18vw,108px); } .coming-soon-ribbon { width:calc(100% + 36px);margin:16px 0 18px; } .coming-soon-copy { font-size:14px; } .coming-soon-actions { width:100%;flex-direction:column; } .coming-soon-actions a { width:100%; } }
    @media(prefers-reduced-motion:reduce) { .coming-soon-panel::after,.coming-soon-title,.coming-soon-ribbon span { animation:none!important; } }
</style>

<main class="coming-soon-page">
    <section class="coming-soon-panel" aria-labelledby="comingSoonTitle">
        <span class="coming-soon-glow" aria-hidden="true"></span>
        <div class="coming-soon-eyebrow">BookMyStudio • Expanding the creative community</div>
        <p class="coming-soon-feature"><?= htmlspecialchars($featureTitle ?? 'A new service', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
        <h1 class="coming-soon-title" id="comingSoonTitle">Coming<span>soon</span></h1>
        <div class="coming-soon-ribbon" aria-hidden="true"><span>Coming soon&nbsp; ✦ &nbsp;Coming soon&nbsp; ✦ &nbsp;Coming soon&nbsp; ✦ &nbsp;Coming soon&nbsp; ✦ &nbsp;</span></div>
        <p class="coming-soon-copy"><?= htmlspecialchars($featureDescription ?? 'We are preparing something exciting for the creative community.', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> Join us soon to discover more.</p>
        <div class="coming-soon-actions">
            <a href="<?= APP_URL ?>/"><i class="bi bi-house-door-fill" aria-hidden="true"></i> Back to Home</a>
            <a href="<?= APP_URL ?>/studios"><i class="bi bi-search" aria-hidden="true"></i> Explore Studios</a>
        </div>
    </section>
</main>
