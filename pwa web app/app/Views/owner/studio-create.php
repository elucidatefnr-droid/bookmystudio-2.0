<?php
$facilityGroups = ['Comfort & access'=>[], 'Power & connectivity'=>[], 'Recording & acoustics'=>[], 'Production & lighting'=>[], 'Other amenities'=>[]];
$seenFacilityKeys = [];
$facilityAliases = ['ac'=>'airconditioning','airconditioner'=>'airconditioning','wirelessinternet'=>'wifi','wifiinternet'=>'wifi','soundproof'=>'soundproofroom','soundproofing'=>'soundproofroom','generator'=>'generatorbackup','powerbackup'=>'generatorbackup','greenbackdrop'=>'greenscreen'];
foreach (($facilities ?? []) as $facility) {
    $facilityName = trim((string)($facility['name'] ?? ''));
    if ($facilityName === '') continue;
    $facilityNameKey = function_exists('mb_strtolower') ? mb_strtolower($facilityName, 'UTF-8') : strtolower($facilityName);
    $facilityKey = (string)preg_replace('/[^\p{L}\p{N}]+/u', '', $facilityNameKey);
    $facilityKey = $facilityAliases[$facilityKey] ?? $facilityKey;
    if ($facilityKey === '' || isset($seenFacilityKeys[$facilityKey])) continue;
    $seenFacilityKeys[$facilityKey] = true;
    if (preg_match('/airconditioning|parking|makeup|waitingarea|washroom|restroom|changingroom|reception|accessibility|elevator|lift/', $facilityKey)) $group = 'Comfort & access';
    elseif (preg_match('/wifi|internet|generator|powerbackup|charging|electric/', $facilityKey)) $group = 'Power & connectivity';
    elseif (preg_match('/recording|soundproof|acoustic|quietroom|vocalbooth/', $facilityKey)) $group = 'Recording & acoustics';
    elseif (preg_match('/greenscreen|camera|lighting|backdrop|cyclorama|production|photography|videography/', $facilityKey)) $group = 'Production & lighting';
    else $group = 'Other amenities';
    $facility['display_icon'] = match (true) {
        preg_match('/airconditioning/', $facilityKey) === 1 => 'bi-snow',
        preg_match('/parking/', $facilityKey) === 1 => 'bi-p-circle',
        preg_match('/wifi|internet/', $facilityKey) === 1 => 'bi-wifi',
        preg_match('/generator|powerbackup|electric/', $facilityKey) === 1 => 'bi-lightning-charge',
        preg_match('/washroom|restroom|toilet/', $facilityKey) === 1 => 'bi-droplet',
        preg_match('/waitingarea|reception/', $facilityKey) === 1 => 'bi-cup-hot',
        preg_match('/makeup|changingroom/', $facilityKey) === 1 => 'bi-person-badge',
        preg_match('/recording|soundproof|acoustic|quietroom|vocalbooth/', $facilityKey) === 1 => 'bi-mic',
        preg_match('/greenscreen|backdrop|cyclorama/', $facilityKey) === 1 => 'bi-aspect-ratio',
        preg_match('/camera|photography|videography/', $facilityKey) === 1 => 'bi-camera-video',
        preg_match('/lighting/', $facilityKey) === 1 => 'bi-lightbulb',
        default => (string)($facility['icon'] ?? 'bi-check-circle'),
    };
    $facilityGroups[$group][] = $facility;
}
?>
<style>
    .studio-onboarding-backdrop{position:fixed;inset:0;z-index:1055;display:flex;justify-content:center;align-items:stretch;padding:0;background:#f7f9fd;overflow:hidden}
    .studio-onboarding-theme-toggle{position:fixed;top:16px;right:20px;z-index:1070}
    .studio-onboarding-modal{display:grid;grid-template-columns:minmax(320px,29%) minmax(0,1fr);width:100%;height:100dvh;max-height:100dvh;overflow:hidden;border:0;border-radius:0;background:#fff;box-shadow:none;padding:0}
    .studio-onboarding-modal:focus{outline:none}
    .studio-onboarding-aside{position:relative;display:flex;flex-direction:column;overflow:hidden;padding:clamp(24px,3.8vw,58px);border-right:1px solid #e4e9f1;background:linear-gradient(180deg,rgba(250,249,246,.97) 0%,rgba(250,249,246,.95) 44%,rgba(250,249,246,.9) 72%,rgba(250,249,246,.84) 100%),url('<?= APP_URL ?>/images/owner-studio-onboarding-bg.png?v=20261027-owner-bg') center/cover no-repeat;color:#18243a}
    .studio-onboarding-aside:before,.studio-onboarding-aside:after{display:none}
    .studio-onboarding-brand{position:relative;z-index:1;display:grid;justify-items:start;gap:9px;width:max-content;max-width:100%;text-decoration:none}
    .studio-onboarding-brand:hover,.studio-onboarding-brand:focus{text-decoration:none}
    .studio-onboarding-brand img{display:block;width:min(250px,48vw);height:auto;padding:0;border:0;border-radius:0;background:transparent;box-shadow:none}
    .studio-onboarding-brand span{color:#738198;font-size:.61rem;font-weight:700;letter-spacing:.13em;text-transform:uppercase;text-decoration:none}
    .studio-onboarding-aside-copy{position:relative;z-index:1;max-width:470px;margin:auto 0 0}
    .studio-onboarding-aside-kicker{color:#956326;font-size:.65rem;font-weight:750;letter-spacing:.12em}
    .studio-onboarding-aside h1{margin:11px 0 9px;color:#18243a;font-size:clamp(1.7rem,2.6vw,2.35rem);font-weight:700;letter-spacing:-.04em;line-height:1.13}
    .studio-onboarding-aside h1 span{display:block;color:#a97532}
    .studio-onboarding-aside-copy>p{max-width:420px;color:#4d5a6d;font-size:.82rem;font-weight:550;line-height:1.6}
    .studio-onboarding-benefits{display:grid;gap:5px;margin:24px 0 auto;padding:0;list-style:none}
    .studio-onboarding-benefits li{display:grid;grid-template-columns:38px minmax(0,1fr) auto;align-items:center;gap:12px;min-height:61px;padding:10px 12px;border:1px solid transparent;border-radius:11px;color:#536178;transition:background .16s ease,border-color .16s ease,box-shadow .16s ease}
    .studio-onboarding-benefits li.is-active{border-color:#e7d6bd;background:rgba(255,255,255,.92);box-shadow:0 3px 12px rgba(30,40,55,.05);color:#1e3558}
    .studio-onboarding-step-icon{width:34px;height:34px;display:grid;place-items:center;border:1px solid #e0e4e9;border-radius:50%;background:#f3f4f4;color:#6e8099;font-size:.88rem}
    .studio-onboarding-benefits li.is-active .studio-onboarding-step-icon{border-color:#b88543;background:#b88543;color:#fff}
    .studio-onboarding-step-copy{display:grid;gap:3px;min-width:0}
    .studio-onboarding-step-copy strong{color:inherit;font-size:.76rem;font-weight:700}
    .studio-onboarding-step-copy small{color:#8995a7;font-size:.67rem;line-height:1.35}
    .studio-onboarding-step-number{justify-self:end;color:#9aa5b5;font-size:.63rem;font-weight:750;letter-spacing:.04em}
    .studio-onboarding-benefits li.is-complete .studio-onboarding-step-icon{border-color:#b88543;background:#fff8ef;color:#a97532}
    .studio-onboarding-benefits li.is-complete .studio-onboarding-step-number{color:#a97532}
    .studio-onboarding-value-points{display:grid;gap:8px;margin:16px 0 0;padding:0;list-style:none}
    .studio-onboarding-value-points li{display:flex;align-items:center;gap:9px;color:#3f4d61;font-size:.73rem;font-weight:550}
    .studio-onboarding-value-points i{color:#a97532;font-size:.9rem}
    .studio-onboarding-aside-footer{position:relative;z-index:1;display:flex;align-items:center;gap:9px;margin-top:18px;padding-top:12px;border-top:1px solid rgba(130,145,165,.3);color:#536176;font-size:.68rem}
    .studio-onboarding-aside-footer i{color:#a97532}
    .studio-onboarding-main{min-width:0;height:100dvh;overflow-y:auto;padding:clamp(24px,4vw,60px)}
    .studio-onboarding-main-inner{width:min(100%,900px);margin:0 auto}
    .studio-onboarding-main .glass-card{border:0;border-radius:0;background:transparent;box-shadow:none;padding:0!important}
    .studio-onboarding-main .glass-card:hover{transform:none;box-shadow:none}
    .studio-onboarding-main .studio-onboarding-heading{margin-bottom:26px}
    .studio-onboarding-main .studio-onboarding-heading h2{color:#18243a;font-size:clamp(1.45rem,2vw,1.9rem);font-weight:760;letter-spacing:-.04em}
    .studio-onboarding-main .studio-onboarding-heading p{color:#738198;font-size:.86rem;line-height:1.6}
    .studio-wizard-progress{position:sticky;top:0;z-index:10;display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin:0 0 18px;padding:8px 0;background:rgba(255,255,255,.97);backdrop-filter:blur(8px)}
    .studio-wizard-progress-step{position:relative;display:flex;align-items:center;gap:9px;min-width:0;padding:10px 12px;border:1px solid #e7ebf2;border-radius:11px;background:#fff;color:#7c899d}
    .studio-wizard-progress-step span{width:26px;height:26px;display:grid;place-items:center;flex:0 0 26px;border:1px solid #dce3ee;border-radius:50%;font-size:.72rem;font-weight:750}
    .studio-wizard-progress-step small{overflow:hidden;font-size:.69rem;font-weight:650;text-overflow:ellipsis;white-space:nowrap}
    .studio-wizard-progress-step.is-active{border-color:#bcd3f6;background:#f0f6ff;color:#214e93}
    .studio-wizard-progress-step.is-active span{border-color:#6fa4ff;background:#3475df;color:#fff}
    .studio-wizard-progress-step.is-complete{border-color:#c7ead8;background:#f2fbf6;color:#27764e}
    .studio-wizard-progress-step.is-complete span{border-color:#36a878;background:#24895e;color:#fff}
    .studio-wizard-step{min-height:250px}
    .studio-wizard-step[hidden],.studio-wizard-controls [hidden]{display:none!important}
    .studio-wizard-controls{position:sticky;bottom:0;display:flex;align-items:center;gap:10px;margin:22px -4px 0;padding:16px 4px 4px;border-top:1px solid #e9edf4;background:rgba(255,255,255,.96);backdrop-filter:blur(8px)}
    .studio-wizard-controls .btn{min-height:43px;padding-inline:18px;border-radius:10px;font-weight:700}
    .studio-wizard-step-count{margin:0 auto;color:#8491a5;font-size:.75rem;font-weight:650}
    .studio-step-optional{display:inline-block;margin-left:5px;padding:3px 8px;border:1px solid #e5eaf2;border-radius:99px;background:#f7f9fc;color:#77849a;font-size:.62rem;font-weight:600;vertical-align:middle}
    .studio-step-required{display:inline-block;margin-left:4px;padding:3px 7px;border:1px solid #dbe8fb;border-radius:99px;background:#f0f6ff;color:#3569b3;font-size:.6rem;font-weight:650;vertical-align:middle}
    .studio-amenity-groups{display:grid;gap:14px;margin-bottom:22px}.studio-amenity-group{padding:15px;border:1px solid #e2e8f0;border-radius:13px;background:#f8fafc}
    .studio-amenity-group-heading{display:flex;align-items:center;justify-content:space-between;gap:12px;margin:0 0 11px;color:#23324a;font-size:.9rem;font-weight:750}.studio-amenity-group-count{display:grid;min-width:25px;height:25px;place-items:center;padding:0 7px;border-radius:99px;background:#eaf2ff;color:#3167bc;font-size:.68rem;font-weight:750}
    .studio-amenity-options{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:8px}.studio-amenity-option{display:flex;align-items:center;gap:9px;min-height:42px;padding:8px 10px;border:1px solid #e2e8f0;border-radius:10px;background:#fff;color:#334155;cursor:pointer}.studio-amenity-option input{flex:0 0 auto;margin:0}.studio-amenity-option label{display:flex;align-items:center;gap:7px;min-width:0;margin:0;color:inherit;font-size:.76rem;font-weight:650;cursor:pointer}.studio-amenity-option label i{color:#3676d6}.studio-amenity-option:has(input:checked){border-color:#8bb5f3;background:#edf5ff;color:#173d70}
    .studio-category-options.needs-selection{padding:12px;border:1px solid #f0a3a3;border-radius:12px;background:rgba(160,35,35,.08)}
    .studio-wizard-images-source:empty{display:none}
    .studio-onboarding-main .studio-image-grid{gap:12px}
    .studio-onboarding-main .studio-image-slot{padding:10px;border:1px solid #e4e9f1;border-radius:12px;background:#fff;box-shadow:0 2px 7px rgba(20,35,58,.035)}
    .studio-onboarding-main .studio-image-preview{margin-bottom:10px;border:1px dashed #ccd6e4;border-radius:9px;background:#f5f7fa}
    .studio-onboarding-main .studio-image-empty{color:#758399;font-size:.75rem}
    .studio-onboarding-main .studio-image-empty i{color:#91a0b5;font-size:1.5rem}
    .studio-onboarding-main .studio-image-slot .form-label{margin-bottom:6px;color:#4f5f75!important;font-size:.72rem!important}
    .studio-onboarding-main .studio-image-slot input[type=file]{min-width:0;padding:7px;border-color:#d9e0ea!important;border-radius:8px;font-size:.72rem}
    .studio-onboarding-main .studio-image-slot input[type=file]::file-selector-button{margin:-3px 8px -3px -3px;padding:7px 10px;border:0;border-radius:6px;background:#edf3fb;color:#34527c;font-size:.7rem;font-weight:650}
    .studio-onboarding-main .studio-image-filename{color:#8491a4!important;font-size:.67rem}
    .studio-onboarding-main .studio-image-remove{width:30px;height:30px;background:#fff;color:#b54747;box-shadow:0 2px 8px rgba(24,34,50,.16)}
    .studio-onboarding-main .studio-image-upload [data-image-count]{color:#69788d!important;font-size:.74rem}
    .studio-photo-limit{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 14px;color:#52627a;font-size:.73rem;font-weight:650}
    .studio-photo-limit span{padding-left:9px;border-left:1px solid #dce3ed;color:#8491a4;font-weight:500}
    .studio-onboarding-backdrop.is-dashboard-create{position:relative;inset:auto;z-index:auto;display:block;overflow:visible;padding:24px;background:transparent}
    .is-dashboard-create .studio-onboarding-modal{display:block;width:min(100%,1180px);height:auto;max-height:none;margin:0 auto;overflow:visible;border:1px solid #e1e8f2;border-radius:16px;background:#fff;box-shadow:0 12px 32px rgba(26,45,77,.08)}
    .is-dashboard-create .studio-onboarding-aside{display:none}
    .is-dashboard-create .studio-onboarding-main{height:auto;min-height:0;overflow:visible;padding:clamp(22px,3vw,38px)}
    .is-dashboard-create .studio-onboarding-main-inner{width:100%;max-width:100%}
    .is-dashboard-create .studio-onboarding-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:24px;margin-bottom:22px}
    .is-dashboard-create .studio-onboarding-heading h2{font-size:1.8rem}
    .is-dashboard-create .studio-onboarding-heading p,.is-dashboard-create .text-white-50{color:#64748b!important}
    .is-dashboard-create .text-white,.is-dashboard-create h5.text-white,.is-dashboard-create h6.text-white{color:#17243a!important}
    .is-dashboard-create .border-secondary{border-color:#e5eaf1!important}
    .is-dashboard-create .form-control-dark,.is-dashboard-create .form-select-dark{color:#17243a;border:1px solid #d7e0eb;background:#fff}
    .is-dashboard-create .form-control-dark::placeholder{color:#94a3b8}
    .is-dashboard-create .form-control-dark:focus,.is-dashboard-create .form-select-dark:focus{border-color:#78a8f8;box-shadow:0 0 0 .2rem rgba(37,99,235,.12)}
    .is-dashboard-create .studio-category-options label,.is-dashboard-create .studio-feature-row,.is-dashboard-create .studio-custom-facility-row{border-color:#e2e8f0;background:#f8fafc;color:#334155}
    .is-dashboard-create .studio-amenity-group{border-color:#e2e8f0;background:#f8fafc}.is-dashboard-create .studio-amenity-group-heading{color:#23324a}.is-dashboard-create .studio-amenity-option{border-color:#e2e8f0;background:#fff;color:#334155}.is-dashboard-create .studio-amenity-option:has(input:checked){border-color:#8bb5f3;background:#edf5ff;color:#173d70}
    .is-dashboard-create .studio-wizard-progress-step{background:#fff}
    .is-dashboard-create .studio-wizard-progress{position:static}
    .is-dashboard-create .studio-wizard-controls{position:static;margin-top:20px}
    .is-dashboard-create .studio-image-slot{background:#fff}
    @media(max-width:760px){.studio-onboarding-backdrop.is-dashboard-create{padding:12px}.is-dashboard-create .studio-onboarding-heading{display:block}.is-dashboard-create .studio-onboarding-main{padding:20px 16px}}
    @media(max-width:760px){.studio-onboarding-modal{grid-template-columns:1fr}.studio-onboarding-aside{display:none}.studio-onboarding-main{padding:22px 16px}.studio-onboarding-main .studio-onboarding-heading{margin-bottom:18px}}
    @media(max-width:700px){.studio-wizard-progress{grid-template-columns:repeat(4,minmax(0,1fr));gap:5px}.studio-wizard-progress-step{justify-content:center;padding:8px 4px}.studio-wizard-progress-step small{display:none}.studio-wizard-progress-step span{width:29px;height:29px;flex-basis:29px}.studio-wizard-controls .btn{padding-inline:12px;font-size:.78rem}}
    html[data-theme="dark"] .studio-onboarding-backdrop{background:#0b1220!important;color:#e8eef8}
    html[data-theme="dark"] .studio-onboarding-modal,html[data-theme="dark"] .studio-onboarding-main{background:#101a2a!important;color:#e8eef8}
    html[data-theme="dark"] .studio-onboarding-main .studio-onboarding-heading h2{color:#edf3fc!important}
    html[data-theme="dark"] .studio-onboarding-main .studio-onboarding-heading p,html[data-theme="dark"] .studio-onboarding-main .text-white-50{color:#aebdd1!important}
    html[data-theme="dark"] .studio-onboarding-main .text-white{color:#edf3fc!important}
    html[data-theme="dark"] .studio-onboarding-main .glass-card{background:transparent!important;border-color:transparent!important}
    html[data-theme="dark"] .studio-onboarding-main .studio-wizard-step{background:transparent!important;color:#e8eef8}
    html[data-theme="dark"] .studio-onboarding-main .alert-info{border-color:#315071;background:#172c43;color:#c6ddf4}
    html[data-theme="dark"] .studio-wizard-progress{background:rgba(16,26,42,.97)!important}
    html[data-theme="dark"] .studio-wizard-progress-step{border-color:#34465f;background:#172438;color:#c3d0e2}
    html[data-theme="dark"] .studio-wizard-progress-step span{border-color:#40536d;color:#dce7f6}
    html[data-theme="dark"] .studio-wizard-progress-step.is-active{border-color:#4678c6;background:#1b3150;color:#cfe0ff}
    html[data-theme="dark"] .studio-wizard-progress-step.is-complete{border-color:#286b51;background:#173729;color:#b4e8cf}
    html[data-theme="dark"] .studio-wizard-controls{border-color:#2b3a50;background:rgba(16,26,42,.97)!important}
    html[data-theme="dark"] .studio-wizard-step-count{color:#aebdd1}
    html[data-theme="dark"] .studio-step-optional{border-color:#34465f;background:#1b293d;color:#b3c2d7}
    html[data-theme="dark"] .studio-step-required{border-color:#385982;background:#1b3150;color:#a9c9ff}
    html[data-theme="dark"] .studio-category-options{border-color:#34465f!important;background:#141f31;color:#e8eef8}
    html[data-theme="dark"] .studio-category-options legend,html[data-theme="dark"] .studio-category-options p{color:#c1cde0!important}
    html[data-theme="dark"] .studio-category-options label,html[data-theme="dark"] .studio-feature-row,html[data-theme="dark"] .studio-custom-facility-row{border-color:#34465f!important;background:#19263a!important;color:#dce6f4!important}
    html[data-theme="dark"] .studio-category-options label:has(input:checked){border-color:#5587d7!important;background:#203a5c!important;color:#e8f1ff!important}
    html[data-theme="dark"] .studio-amenity-group{border-color:#34465f;background:#141f31}html[data-theme="dark"] .studio-amenity-group-heading{color:#edf3fc}html[data-theme="dark"] .studio-amenity-group-count{background:#203b61;color:#b8d1ff}html[data-theme="dark"] .studio-amenity-option{border-color:#34465f;background:#19263a;color:#dce6f4}html[data-theme="dark"] .studio-amenity-option label{color:inherit}html[data-theme="dark"] .studio-amenity-option label i{color:#9fc2ff}html[data-theme="dark"] .studio-amenity-option:has(input:checked){border-color:#6097eb;background:#203a5c;color:#f2f6fc}
    html[data-theme="dark"] .studio-onboarding-main .studio-image-slot{border-color:#34465f;background:#172438}
    html[data-theme="dark"] .studio-onboarding-main .studio-image-preview{border-color:#40536d;background:#111b2a}
    html[data-theme="dark"] .studio-onboarding-main .studio-image-slot .form-label{color:#c3d0e2!important}
    html[data-theme="dark"] .studio-onboarding-main .studio-image-empty,html[data-theme="dark"] .studio-onboarding-main .studio-image-filename{color:#9eacc1!important}
    html[data-theme="dark"] .studio-onboarding-main .studio-image-slot input[type=file]{border-color:#34465f!important;background:#111b2a;color:#dce6f4}
    html[data-theme="dark"] .studio-onboarding-main .studio-image-slot input[type=file]::file-selector-button{background:#263750;color:#dce6f4}
    html[data-theme="dark"] .studio-photo-limit{color:#c1cde0}
    html[data-theme="dark"] .studio-photo-limit span{border-color:#34465f;color:#9eacc1}
    html[data-theme="dark"] .studio-onboarding-aside{color:#18243a}
    html[data-theme="dark"] .studio-onboarding-aside h1{color:#18243a!important}
    html[data-theme="dark"] .studio-onboarding-aside h1 span{color:#a97532!important}
    html[data-theme="dark"] .studio-onboarding-aside-copy>p{color:#4d5a6d!important}
    html[data-theme="dark"] .studio-onboarding-benefits li{color:#536178}
    html[data-theme="dark"] .studio-onboarding-benefits li.is-active{background:rgba(255,255,255,.92);color:#1e3558}
    html[data-theme="dark"] .studio-onboarding-value-points li{color:#3f4d61}
    html[data-theme="dark"] .studio-onboarding-aside-footer{color:#536176}
    html[data-theme="dark"] .is-dashboard-create .studio-onboarding-modal{border-color:#2b3a50;background:#101a2a;box-shadow:0 16px 40px #0005}
    html[data-theme="dark"] .is-dashboard-create .studio-onboarding-heading p,html[data-theme="dark"] .is-dashboard-create .text-white-50{color:#aebdd1!important}
    html[data-theme="dark"] .is-dashboard-create .text-white,html[data-theme="dark"] .is-dashboard-create h5.text-white,html[data-theme="dark"] .is-dashboard-create h6.text-white{color:#edf3fc!important}
    html[data-theme="dark"] .is-dashboard-create .border-secondary{border-color:#34465f!important}
    html[data-theme="dark"] .is-dashboard-create .form-control-dark,html[data-theme="dark"] .is-dashboard-create .form-select-dark{border-color:#34465f;background:#111b2a;color:#edf3fc}
    html[data-theme="dark"] .is-dashboard-create .studio-wizard-progress-step,html[data-theme="dark"] .is-dashboard-create .studio-image-slot{background:#172438}
</style>
<div class="studio-onboarding-backdrop <?= empty($isFirstStudioSetup) ? 'is-dashboard-create' : 'is-first-studio-setup' ?>">
    <section class="studio-onboarding-modal" <?= empty($isFirstStudioSetup) ? 'aria-labelledby="studioOnboardingTitle"' : 'role="dialog" aria-modal="true" aria-labelledby="studioOnboardingTitle" tabindex="-1"' ?>>
    <button type="button" class="bms-theme-toggle studio-onboarding-theme-toggle" data-theme-toggle aria-label="Theme mode: system" title="Theme mode: system"><i class="bi bi-circle-half" aria-hidden="true"></i><span class="visually-hidden">Change color theme</span></button>
    <aside class="studio-onboarding-aside" aria-label="Studio listing setup information">
        <a class="studio-onboarding-brand" href="<?= APP_URL ?>/" aria-label="BookMyStudio home"><img src="<?= APP_URL ?>/images/bookmystudio-logo.png?v=20261015-brand" alt="BookMyStudio"><span>Studio owner setup</span></a>
        <ul class="studio-onboarding-benefits" aria-label="Studio listing steps">
            <li data-onboarding-step="1"><span class="studio-onboarding-step-icon"><i class="bi bi-building"></i></span><span class="studio-onboarding-step-copy"><strong>Studio details</strong><small>Name, category and description</small></span><span class="studio-onboarding-step-number">01</span></li>
            <li data-onboarding-step="2"><span class="studio-onboarding-step-icon"><i class="bi bi-geo-alt"></i></span><span class="studio-onboarding-step-copy"><strong>Address &amp; pricing</strong><small>Location, hours, contact and rate</small></span><span class="studio-onboarding-step-number">02</span></li>
            <li data-onboarding-step="3"><span class="studio-onboarding-step-icon"><i class="bi bi-sliders"></i></span><span class="studio-onboarding-step-copy"><strong>Amenities &amp; features</strong><small>Equipment and facilities</small></span><span class="studio-onboarding-step-number">03</span></li>
            <li data-onboarding-step="4"><span class="studio-onboarding-step-icon"><i class="bi bi-images"></i></span><span class="studio-onboarding-step-copy"><strong>Photos</strong><small>Add a cover and gallery (optional)</small></span><span class="studio-onboarding-step-number">04</span></li>
        </ul>
        <div class="studio-onboarding-aside-copy">
            <span class="studio-onboarding-aside-kicker">FOR STUDIO OWNERS</span>
            <h1>List your studio.<span>Get more bookings.</span></h1>
            <p>Share your space with creators, brands, teachers and professionals across India.</p>
            <ul class="studio-onboarding-value-points">
                <li><i class="bi bi-check-circle-fill"></i><span>Reach verified customers</span></li>
                <li><i class="bi bi-check-circle-fill"></i><span>Increase your studio visibility</span></li>
                <li><i class="bi bi-check-circle-fill"></i><span>Manage bookings easily</span></li>
            </ul>
        </div>
        <div class="studio-onboarding-aside-footer"><i class="bi bi-clock"></i><span>You can update your listing later.</span></div>
    </aside>
    <main class="studio-onboarding-main">
    <div class="studio-onboarding-main-inner">
    <div class="studio-onboarding-heading">
        <div>
        <div class="text-uppercase small fw-bold text-primary mb-2"><?= empty($isFirstStudioSetup) ? 'Studio management' : 'Studio owner setup' ?></div>
        <h2 id="studioOnboardingTitle" class="fw-bold mb-1"><?= empty($isFirstStudioSetup) ? 'Create another studio' : 'Create your studio profile' ?></h2>
        <p class="text-white-50 mb-0"><?= empty($isFirstStudioSetup) ? 'Add a new listing to your owner account. You can update its details anytime.' : 'Complete the steps below. You can add photos and optional details now or come back to them later.' ?></p>
        </div>
        <?php if (empty($isFirstStudioSetup)): ?><a href="<?= APP_URL ?>/owner/studios" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> My studios</a><?php endif; ?>
    </div>

    <div class="glass-card p-4 p-md-5">
        <form action="<?= APP_URL ?>/owner/studios/create" method="POST" enctype="multipart/form-data" data-studio-geocode-form>
            <?= $csrfField ?>
            <input type="hidden" name="studio_submission_token" value="<?= htmlspecialchars($studioSubmissionToken, ENT_QUOTES, 'UTF-8') ?>">
            <div class="alert alert-info"><?= empty($isFirstStudioSetup) ? 'Your new studio will be added to My Studios when you submit this form.' : 'Your studio listing is created when you submit this form. You can update its details anytime from My Studios.' ?></div>

            <div class="studio-wizard-progress" data-wizard-progress aria-label="Studio setup steps">
                <?php foreach (['Studio details', 'Address & pricing', 'Amenities', 'Photos'] as $stepIndex => $stepLabel): ?>
                    <div class="studio-wizard-progress-step" data-wizard-progress-step="<?= $stepIndex + 1 ?>"><span><?= $stepIndex + 1 ?></span><small><?= $stepLabel ?></small></div>
                <?php endforeach; ?>
            </div>

            <div class="studio-wizard-step" data-wizard-step="1" aria-label="Step 1: Studio details">

            <div class="row g-3 mb-4">
                <div class="col-md-8">
                    <label class="form-label text-white-50 small fw-bold">Studio Name</label>
                    <input type="text" name="name" class="form-control form-control-dark" placeholder="e.g. Acoustic Waves Recording Suite" autocomplete="organization" required autofocus>
                </div>
                <div class="col-12"><fieldset class="studio-category-options"><legend class="form-label text-white-50 small fw-bold">Studio categories <span class="studio-step-required">Required</span></legend><p class="small text-white-50">Choose at least one category that fits your studio.</p><div><?php foreach ($categories as $category): ?><label><input type="checkbox" name="category[]" value="<?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?>"> <?= htmlspecialchars($category) ?></label><?php endforeach; ?></div></fieldset></div>
            </div>

            <div class="mb-4">
                <label class="form-label text-white-50 small fw-bold">Detailed Description & Specifications</label>
                <textarea name="description" class="form-control form-control-dark" rows="4" placeholder="Describe your studio gear, soundproofing, lighting setups, and what makes the space special (optional)"></textarea>
            </div>

            <h5 class="fw-bold text-white mb-3 pt-2 border-top border-secondary">Portfolio &amp; social links <span class="studio-step-optional">Optional</span></h5>
            <p class="text-white-50 small">Add up to three YouTube videos and your public social handles. Your existing studio photos and approved guest reviews appear in the portfolio.</p>
            <div class="row g-3 mb-4">
                <?php foreach ([1,2,3] as $videoIndex): ?><div class="col-md-4"><label class="form-label text-white-50 small fw-bold">YouTube video <?= $videoIndex ?></label><input type="url" name="portfolio_video_<?= $videoIndex ?>" class="form-control form-control-dark" placeholder="https://youtube.com/watch?v=..."></div><?php endforeach; ?>
                <?php foreach (['instagram'=>'Instagram','linkedin'=>'LinkedIn','twitter'=>'X / Twitter','youtube'=>'YouTube','facebook'=>'Facebook'] as $socialKey => $socialLabel): ?><div class="col-md-6"><label class="form-label text-white-50 small fw-bold"><?= $socialLabel ?> handle or profile URL</label><input type="text" name="<?= $socialKey ?>_url" class="form-control form-control-dark" placeholder="@yourstudio"></div><?php endforeach; ?>
            </div>

            </div>

            <div class="studio-wizard-step" data-wizard-step="2" aria-label="Step 2: Address and pricing">

            <h5 class="fw-bold text-white mb-3 pt-2 border-top border-secondary">Location & Address Details</h5>
            <div class="mb-3">
                <label class="form-label text-white-50 small fw-bold">Full Street Address</label>
                <input type="text" name="address" class="form-control form-control-dark" placeholder="102 Soundscape Tower, Andheri West" required>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <label class="form-label text-white-50 small fw-bold">City</label>
                    <input type="text" name="city" class="form-control form-control-dark" placeholder="Mumbai" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label text-white-50 small fw-bold">State</label>
                    <input type="text" name="state" class="form-control form-control-dark" placeholder="Maharashtra" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label text-white-50 small fw-bold">Pincode</label>
                    <input type="text" name="pincode" class="form-control form-control-dark" placeholder="400053 (optional)">
                </div>
            </div>

            <?php require __DIR__ . '/../studios/map-fields.php'; ?>

            <h5 class="fw-bold text-white mb-3 pt-2 border-top border-secondary">Pricing & Timing</h5>
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <input type="hidden" name="show_price" value="0">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="show_price" value="1" id="showStudioPrice" data-price-toggle checked>
                        <label class="form-check-label text-white-50 small fw-bold" for="showStudioPrice">List hourly price</label>
                    </div>
                    <div data-price-fields>
                        <label class="form-label text-white-50 small fw-bold" for="createStudioRate">Hourly Rate (&#8377;)</label>
                        <input id="createStudioRate" type="number" name="hourly_rate" class="form-control form-control-dark" placeholder="1500" step="50" min="1" data-hourly-rate>
                    </div>
                    <small class="text-white-50" data-price-note hidden>Customers will see “Price on request.”</small>
                </div>
                <div class="col-md-4">
                    <label class="form-label text-white-50 small fw-bold">Opening Time</label>
                    <input type="time" name="opening_time" class="form-control form-control-dark" value="08:00" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label text-white-50 small fw-bold">Closing Time</label>
                    <input type="time" name="closing_time" class="form-control form-control-dark" value="22:00" required>
                </div>
            </div>

            <h5 class="fw-bold text-white mb-3 pt-2 border-top border-secondary">Contact Information</h5>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label text-white-50 small fw-bold">Studio Email</label>
                    <input type="email" name="email" class="form-control form-control-dark" placeholder="studio@example.com" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-white-50 small fw-bold">Studio WhatsApp Number</label>
                    <input type="text" name="phone" class="form-control form-control-dark" placeholder="+91 98765 43210" required>
                    <small class="text-white-50">Use the number that should receive booking requests. Include the country code.</small>
                </div>
            </div>

            </div>

            <div class="studio-wizard-step" data-wizard-step="3" aria-label="Step 3: Amenities and features">

            <h5 class="fw-bold text-white mb-3 pt-2 border-top border-secondary">Equipment &amp; Features</h5>
            <div class="mb-4">
                <label class="form-label text-white-50 small fw-bold" for="ownerStudioEquipment">Equipment included</label>
                <p class="text-white-50 small">Add each included item as its own feature.</p>
                <div class="studio-feature-list" data-feature-list="equipment">
                    <div class="studio-feature-row studio-equipment-row"><input id="ownerStudioEquipment" type="text" name="equipment[0][name]" class="form-control form-control-dark" maxlength="120" placeholder="e.g. Sony A7 IV camera"><i class="bi bi-camera-reels studio-feature-row-icon" data-facility-icon></i><select name="equipment[0][icon]" class="form-select form-select-dark" aria-label="Equipment icon"><?php foreach (['bi-camera-reels'=>'Camera','bi-camera'=>'Camera body','bi-mic'=>'Microphone','bi-headphones'=>'Headphones','bi-lightbulb'=>'Lighting','bi-display'=>'Monitor','bi-speaker'=>'Speakers','bi-music-note-beamed'=>'Instrument','bi-sliders'=>'Audio mixer','bi-pc-display'=>'Computer','bi-webcam'=>'Webcam','bi-box-seam'=>'Other gear'] as $icon => $label): ?><option value="<?= $icon ?>" data-icon="<?= $icon ?>"><?= $label ?></option><?php endforeach; ?></select><span class="studio-equipment-included"><input type="hidden" name="equipment[0][included]" value="0"><label><input type="checkbox" name="equipment[0][included]" value="1" checked><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Included</label></span><button type="button" class="studio-feature-remove" aria-label="Remove equipment item"><i class="bi bi-x-lg"></i></button></div>
                </div>
                <button type="button" class="studio-feature-add" data-feature-add="equipment"><i class="bi bi-plus-circle me-1"></i> Add equipment</button>
            </div>

            <div class="studio-wizard-images-source" data-wizard-images-source>
            <!-- Photo Upload Rules -->
            <p class="studio-photo-limit">Up to <?= MAX_STUDIO_IMAGES ?> photos <span>JPG, PNG or WEBP</span> <span><?= (int)(MAX_IMAGE_SIZE_BYTES / 1024 / 1024) ?> MB max per photo</span></p>

            <div class="studio-image-upload mb-4" data-studio-image-upload data-max-images="<?= (int)MAX_STUDIO_IMAGES ?>" data-max-file-size="<?= (int)MAX_IMAGE_SIZE_BYTES ?>">
                <div class="studio-image-grid">
                    <?php for ($imageSlot = 1; $imageSlot <= MAX_STUDIO_IMAGES; $imageSlot++): ?>
                        <section class="studio-image-slot">
                            <div class="studio-image-preview">
                                <img alt="Preview for studio image <?= $imageSlot ?>" data-image-preview hidden>
                                <div class="studio-image-empty" data-image-empty>
                                    <i class="bi bi-image"></i>
                                    <span>Image <?= $imageSlot ?> preview</span>
                                </div>
                                <button type="button" class="studio-image-remove" data-image-remove aria-label="Remove image <?= $imageSlot ?>" hidden>
                                    <i class="bi bi-trash3"></i>
                                </button>
                            </div>
                            <label class="form-label text-white-50 small fw-bold" for="ownerStudioImage<?= $imageSlot ?>">
                                Image <?= $imageSlot ?><?= $imageSlot === 1 ? ' (Cover photo)' : '' ?>
                            </label>
                            <input type="file" id="ownerStudioImage<?= $imageSlot ?>" name="images[]" class="form-control form-control-dark" accept="image/jpeg,image/png,image/webp" data-studio-image-input>
                            <small class="studio-image-filename text-white-50" data-image-filename>No image selected</small>
                        </section>
                    <?php endfor; ?>
                </div>
                <p class="small text-white-50 mt-3 mb-1" data-image-count aria-live="polite"></p>
                <p class="small text-danger mb-0" data-image-feedback role="alert"></p>
            </div>
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3 pt-3 border-top border-secondary">
                <div><h5 class="fw-bold text-white mb-1">Studio amenities</h5><p class="text-white-50 small mb-0">Choose the facilities included with your studio.</p></div>
            </div>
            <div class="studio-amenity-groups">
                <?php foreach ($facilityGroups as $groupName => $groupFacilities): if (!$groupFacilities) continue; ?>
                    <section class="studio-amenity-group" aria-label="<?= htmlspecialchars($groupName, ENT_QUOTES, 'UTF-8') ?>">
                        <h6 class="studio-amenity-group-heading"><?= htmlspecialchars($groupName, ENT_QUOTES, 'UTF-8') ?><span class="studio-amenity-group-count"><?= count($groupFacilities) ?></span></h6>
                        <div class="studio-amenity-options">
                            <?php foreach ($groupFacilities as $fac): ?>
                                <div class="studio-amenity-option">
                                    <input type="checkbox" name="facilities[]" value="<?= (int)$fac['id'] ?>" id="fac_<?= (int)$fac['id'] ?>">
                                    <label for="fac_<?= (int)$fac['id'] ?>"><i class="bi <?= htmlspecialchars((string)($fac['display_icon'] ?? 'bi-check-circle'), ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i><?= htmlspecialchars((string)$fac['name'], ENT_QUOTES, 'UTF-8') ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endforeach; ?>
            </div>

            </div>

            <div class="studio-wizard-step" data-wizard-step="4" aria-label="Step 4: Photos">
                <h5 class="fw-bold text-white mb-3">Studio photos <span class="studio-step-optional">Optional</span></h5>
                <p class="text-white-50 small mb-3">Add photos to help customers picture your space. The first photo becomes the cover image.</p>
                <div data-wizard-images-target></div>
            </div>

            <div class="studio-wizard-controls" data-wizard-controls hidden>
                <button type="button" class="btn btn-outline-custom" data-wizard-back><i class="bi bi-arrow-left me-1"></i> Back</button>
                <span class="studio-wizard-step-count" data-wizard-step-count role="status" aria-live="polite">Step 1 of 4</span>
                <button type="button" class="btn btn-primary-gradient" data-wizard-next>Continue <i class="bi bi-arrow-right ms-1"></i></button>
                <button type="submit" class="btn btn-primary-gradient" data-studio-submit-button hidden><i class="bi bi-cloud-upload me-2"></i> Submit for review</button>
            </div>
        </form>
    </div>
    </div>
    </main>
    </section>
</div>
<noscript><style>.studio-wizard-controls{display:none!important}[data-studio-submit-button]{display:inline-flex!important}</style><p class="text-white-50 small text-center">JavaScript is turned off, so all setup sections are shown together.</p></noscript>
<script src="<?= APP_URL ?>/js/studio-image-upload.js?v=photos-5" defer></script>
<script src="<?= APP_URL ?>/js/studio-features.js?v=20261028-equipment-included-1" defer></script>
<script src="<?= APP_URL ?>/js/studio-pricing-toggle.js?v=20261022-1" defer></script>
<script>
(() => {
    const form = document.querySelector('[data-studio-geocode-form]');
    const button = form?.querySelector('[data-studio-submit-button]');
    if (!form || !button) return;

    const modal = document.querySelector('.studio-onboarding-main');
    const steps = Array.from(form.querySelectorAll('[data-wizard-step]'));
    const progressSteps = Array.from(form.querySelectorAll('[data-wizard-progress-step]'));
    const asideSteps = Array.from(document.querySelectorAll('[data-onboarding-step]'));
    const controls = form.querySelector('[data-wizard-controls]');
    const backButton = form.querySelector('[data-wizard-back]');
    const nextButton = form.querySelector('[data-wizard-next]');
    const stepCount = form.querySelector('[data-wizard-step-count]');
    const imageSource = form.querySelector('[data-wizard-images-source]');
    const imageTarget = form.querySelector('[data-wizard-images-target]');
    let activeStep = 1;
    const setStep = (stepNumber) => {
        activeStep = stepNumber;
        steps.forEach((step, index) => {
            const isActive = index + 1 === activeStep;
            step.hidden = !isActive;
            step.classList.toggle('is-active', isActive);
            step.setAttribute('aria-hidden', isActive ? 'false' : 'true');
        });
        progressSteps.forEach((item, index) => {
            const itemStep = index + 1;
            item.classList.toggle('is-active', itemStep === activeStep);
            item.classList.toggle('is-complete', itemStep < activeStep);
            if (itemStep === activeStep) item.setAttribute('aria-current', 'step');
            else item.removeAttribute('aria-current');
        });
        asideSteps.forEach((item, index) => {
            const itemStep = index + 1;
            item.classList.toggle('is-active', itemStep === activeStep);
            item.classList.toggle('is-complete', itemStep < activeStep);
            if (itemStep === activeStep) item.setAttribute('aria-current', 'step');
            else item.removeAttribute('aria-current');
        });
        stepCount.textContent = `Step ${activeStep} of ${steps.length}`;
        backButton.hidden = activeStep === 1;
        nextButton.hidden = activeStep === steps.length;
        button.hidden = activeStep !== steps.length;
        modal.scrollTo({ top: 0, behavior: 'smooth' });
    };
    const validateStep = (step) => {
        if (step === 1 && !form.querySelector('[name="category[]"]:checked')) {
            const firstCategory = form.querySelector('[name="category[]"]');
            firstCategory?.focus();
            form.querySelector('.studio-category-options')?.classList.add('needs-selection');
            return false;
        }
        form.querySelector('.studio-category-options')?.classList.remove('needs-selection');
        const section = steps[step - 1];
        for (const field of section.querySelectorAll('input,select,textarea')) {
            if (!field.checkValidity()) {
                field.reportValidity();
                return false;
            }
        }
        return true;
    };
    if (steps.length && controls && backButton && nextButton && stepCount) {
        if (imageSource && imageTarget) {
            imageTarget.append(...Array.from(imageSource.childNodes));
        }
        form.classList.add('studio-wizard-ready');
        controls.hidden = false;
        setStep(1);
        nextButton.addEventListener('click', () => {
            if (validateStep(activeStep)) setStep(Math.min(activeStep + 1, steps.length));
        });
        backButton.addEventListener('click', () => setStep(Math.max(activeStep - 1, 1)));
    }

    const buttonLabel = button.innerHTML;
    let submitted = false;
    form.addEventListener('submit', (event) => {
        if (submitted) {
            event.preventDefault();
            return;
        }
        submitted = true;
        button.disabled = true;
        button.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Submitting studio…';
        queueMicrotask(() => {
            if (event.defaultPrevented) {
                submitted = false;
                button.disabled = false;
                button.innerHTML = buttonLabel;
            }
        });
    });
})();
</script>

