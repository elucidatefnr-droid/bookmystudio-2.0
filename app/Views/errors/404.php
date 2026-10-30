<style>
    body:has(.error-page) { overflow:hidden; background:#101015 !important; }
    body:has(.error-page) > header,
    body:has(.error-page) > footer { display:none !important; }
    .error-page {
        position:fixed; inset:0; z-index:2000; width:100vw; height:100vh; height:100dvh;
        overflow:hidden; display:grid; place-items:center; isolation:isolate;
        color:#f4f5fb; background:
            radial-gradient(ellipse at 50% 49%,rgba(33,35,48,.82) 0,rgba(13,14,20,.2) 48%,transparent 72%),
            radial-gradient(ellipse at 0% 55%,#34333a 0,#24242c 28%,transparent 55%),
            linear-gradient(112deg,#25252d 0%,#12131a 45%,#090a0f 100%);
        font-family:Inter,"Plus Jakarta Sans",sans-serif;
    }
    .space-art { position:absolute; inset:0; z-index:-1; width:100%; height:100%; }
    .error-stars { position:absolute; inset:0; opacity:.76; background-image:
        radial-gradient(1px 1px at 9% 19%,#c1d7ff 99%,transparent),radial-gradient(1px 1px at 17% 70%,#fff 99%,transparent),
        radial-gradient(1.5px 1.5px at 28% 31%,#a9c8f3 99%,transparent),radial-gradient(1px 1px at 38% 76%,#fff 99%,transparent),
        radial-gradient(1px 1px at 61% 23%,#fff 99%,transparent),radial-gradient(1.5px 1.5px at 72% 65%,#a9c8f3 99%,transparent),
        radial-gradient(1px 1px at 82% 37%,#fff 99%,transparent),radial-gradient(1px 1px at 92% 76%,#c1d7ff 99%,transparent),
        radial-gradient(1px 1px at 53% 87%,#fff 99%,transparent),radial-gradient(1px 1px at 5% 88%,#fff 99%,transparent);
        background-size:100% 100%; animation:stars-twinkle 5s ease-in-out infinite alternate; }
    .error-scene { position:relative; width:min(760px,92vw); padding:34px 24px 38px; text-align:center; transform:translateY(-1vh); animation:scene-enter .85s cubic-bezier(.2,.75,.2,1) both; }
    .error-astronaut { position:absolute; top:31%; left:5%; font-size:clamp(58px,8vw,104px); filter:drop-shadow(0 12px 14px #0008); animation:astronaut-drift 5s ease-in-out infinite; }
    .error-rocket { position:absolute; top:10%; right:12%; font-size:clamp(38px,5vw,66px); transform:rotate(35deg); filter:drop-shadow(0 8px 10px #0008); animation:rocket-drift 7s ease-in-out infinite; }
    .error-planet { position:absolute; width:clamp(40px,6vw,74px); aspect-ratio:1; right:6%; bottom:13%; border-radius:50%; background:radial-gradient(circle at 35% 30%,#b87c62 0 8%,#81483f 9% 45%,#4b3039 72%); box-shadow:inset -12px -9px 16px #10111caa,0 10px 24px #0007; }
    .error-planet::after { content:""; position:absolute; width:155%; height:35%; left:-28%; top:36%; border:7px solid #b477554f; border-radius:50%; transform:rotate(-16deg); }
    .error-code { margin:0; color:#f1f2f7; font-size:clamp(120px,21vw,230px); line-height:.9; letter-spacing:-.07em; font-weight:900; text-shadow:0 8px 30px #0008; }
    .error-copy { margin:18px 0 42px; color:#e0e1e8; font-size:clamp(16px,2vw,21px); font-weight:400; letter-spacing:.025em; }
    .error-home { display:inline-flex; min-width:162px; min-height:48px; align-items:center; justify-content:center; border:1px solid #c7725c; border-radius:999px; padding:0 24px; color:#fff; background:linear-gradient(180deg,#aa5c49,#914535); box-shadow:0 8px 24px #0005,inset 0 1px #ffffff25; font-size:12px; font-weight:800; letter-spacing:.04em; text-decoration:none; transition:transform .2s ease,box-shadow .2s ease,background .2s ease; }
    .error-home:hover { color:#fff; transform:translateY(-3px); background:linear-gradient(180deg,#bd705a,#a2503d); box-shadow:0 13px 30px #0007; }
    @keyframes scene-enter { from { opacity:0; transform:translateY(14px) scale(.985); } to { opacity:1; transform:translateY(-1vh) scale(1); } }
    @keyframes astronaut-drift { 0%,100% { transform:translate3d(0,0,0) rotate(-5deg); } 50% { transform:translate3d(4px,-12px,0) rotate(3deg); } }
    @keyframes rocket-drift { 0%,100% { translate:0 0; } 50% { translate:10px -9px; } }
    @keyframes stars-twinkle { from { opacity:.48; } to { opacity:.9; } }
    @media(max-width:600px) {
        .error-scene { width:100%; padding:30px 20px; transform:translateY(-3vh); }
        .error-astronaut { top:19%; left:2%; font-size:52px; }
        .error-rocket { top:8%; right:7%; font-size:36px; }
        .error-planet { right:4%; bottom:18%; width:42px; }
        .error-copy { margin:17px 0 32px; }
    }
    @media(prefers-reduced-motion:reduce) { .error-page *, .error-page *::before, .error-page *::after { animation:none!important; transition:none!important; } }
</style>

<main class="error-page" aria-labelledby="error-heading">
    <svg class="space-art" viewBox="0 0 1920 1080" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
        <defs>
            <radialGradient id="spaceTop" cx="60%" cy="0%" r="85%"><stop stop-color="#26354b"/><stop offset=".48" stop-color="#151821"/><stop offset="1" stop-color="#111218"/></radialGradient>
            <linearGradient id="moon" x1="0" y1="0" x2="1" y2="1"><stop stop-color="#354b66"/><stop offset=".55" stop-color="#25394f"/><stop offset="1" stop-color="#10121c"/></linearGradient>
            <radialGradient id="crater"><stop stop-color="#11131b"/><stop offset=".72" stop-color="#141720"/><stop offset="1" stop-color="#40516a"/></radialGradient>
        </defs>
        <rect width="1920" height="1080" fill="url(#spaceTop)"/>
        <g fill="none" stroke="#080a10" stroke-opacity=".55">
            <circle cx="80" cy="525" r="210" stroke-width="5"/><circle cx="80" cy="525" r="260" stroke-width="4"/><circle cx="80" cy="525" r="315" stroke-width="3"/><circle cx="80" cy="525" r="372" stroke-width="3"/><circle cx="80" cy="525" r="432" stroke-width="2"/>
        </g>
        <path d="M1010-80h1030v260q-240 84-470 25t-560 38z" fill="url(#moon)"/>
        <path d="M760 1080q95-180 290-234t390-25q250 32 480 10v249z" fill="url(#moon)"/>
        <g fill="url(#crater)">
            <ellipse cx="1230" cy="64" rx="42" ry="23"/><ellipse cx="1437" cy="91" rx="68" ry="34"/><ellipse cx="1644" cy="40" rx="52" ry="29"/><ellipse cx="1780" cy="143" rx="38" ry="20"/>
            <ellipse cx="1090" cy="950" rx="64" ry="29"/><ellipse cx="1370" cy="1008" rx="45" ry="22"/><ellipse cx="1608" cy="940" rx="73" ry="33"/><ellipse cx="1813" cy="1000" rx="47" ry="24"/>
        </g>
        <g fill="#a9c7ed" opacity=".72"><circle cx="272" cy="148" r="3"/><circle cx="425" cy="307" r="2"/><circle cx="706" cy="188" r="3"/><circle cx="967" cy="830" r="2"/><circle cx="1500" cy="313" r="2"/><circle cx="1750" cy="448" r="3"/><circle cx="321" cy="770" r="2"/><circle cx="582" cy="601" r="2"/><circle cx="1170" cy="393" r="2"/><circle cx="842" cy="445" r="3"/></g>
    </svg>
    <div class="error-stars" aria-hidden="true"></div>
    <div class="error-astronaut" aria-hidden="true">🧑‍🚀</div>
    <div class="error-rocket" aria-hidden="true">🚀</div>
    <div class="error-planet" aria-hidden="true"></div>
    <section class="error-scene">
        <h1 class="error-code" id="error-heading">404</h1>
        <p class="error-copy">It looks like you're lost...</p>
        <a class="error-home" href="<?= APP_URL ?>/">GO BACK HOME</a>
    </section>
</main>
