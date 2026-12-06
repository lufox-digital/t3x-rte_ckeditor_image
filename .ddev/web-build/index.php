<?php

/*
 * Copyright (c) 2025-2026 Lufox Digital GmbH
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

// Extension is mounted at /var/www/rte_ckeditor_image
$extDir = '/var/www/rte_ckeditor_image';

// Get git info dynamically from extension directory
$gitBranch = trim(shell_exec("cd $extDir && git rev-parse --abbrev-ref HEAD 2>/dev/null") ?: 'main');
$gitCommit = trim(shell_exec("cd $extDir && git rev-parse --short HEAD 2>/dev/null") ?: 'unknown');

// Try to get PR number from branch name (e.g., fix/NEXT-89-svg-dimensions-v13 -> check if PR exists)
$prNumber = null;
if (preg_match('/^(fix|feature|feat)\//', $gitBranch)) {
    // Try to get PR number from gh CLI
    $prInfo = shell_exec("cd $extDir && gh pr view --json number 2>/dev/null");
    if ($prInfo) {
        $prData = json_decode($prInfo, true);
        $prNumber = $prData['number'] ?? null;
    }
}

$githubUrl = 'https://github.com/lufox-digital/t3x-rte_ckeditor_image';
$branchUrl = $githubUrl . '/tree/' . urlencode($gitBranch);
$prUrl = $prNumber ? $githubUrl . '/pull/' . $prNumber : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>RTE CKEditor Image - DDEV Development Environment</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@600;700;800&family=IBM+Plex+Sans:wght@400;500;600&family=IBM+Plex+Mono:wght@500&family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24..48,400,1,0&display=swap" rel="stylesheet">
    <style>
        :root{--lx-surface-100:#F5F3EE;--lx-surface-000:#FFFFFF;--lx-surface-inverse:#15171C;--lx-ink:#15171C;--lx-ink-muted:#3D4048;--lx-ink-subtle:#5F626A;--lx-ink-subtle-dark:#9A9DA4;--lx-line:#15171C1F;--lx-brand-blue:#2563EB;--lx-brand-blue-light:#60A5FA;--lx-focus-ring:#2563EB;--lx-font-display:Manrope,"Helvetica Neue",Arial,sans-serif;--lx-font-text:"IBM Plex Sans",system-ui,sans-serif;--lx-font-mono:"IBM Plex Mono",ui-monospace,monospace}
        *{margin:0;padding:0;box-sizing:border-box}
        body{font-family:var(--lx-font-text);font-size:18px;line-height:1.6;color:var(--lx-ink);background:var(--lx-surface-100);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;-webkit-font-smoothing:antialiased}
        a:focus-visible{outline:2px solid var(--lx-focus-ring);outline-offset:3px}
        .ms{font-family:'Material Symbols Rounded';font-variation-settings:'FILL' 1,'wght' 400,'opsz' 24;font-size:24px;line-height:1;vertical-align:middle;font-weight:normal;font-style:normal;display:inline-block;white-space:nowrap;direction:ltr;-webkit-font-feature-settings:'liga';font-feature-settings:'liga'}
        .container{max-width:1200px;width:100%;background:var(--lx-surface-100);overflow:hidden}
        .header{padding:40px 40px 30px 40px}
        .logo{display:block;margin-bottom:24px}
        .logo svg{height:32px;width:auto;display:block}
        .title-text h1{font-family:var(--lx-font-display);font-size:clamp(38px,4.6vw,64px);line-height:1.12;letter-spacing:-.03em;margin:0;font-weight:800;color:var(--lx-ink)}
        .title-text p{font-family:var(--lx-font-display);font-size:clamp(22px,2.2vw,30px);line-height:1.3;font-weight:600;letter-spacing:-.01em;margin:8px 0 0 0;color:var(--lx-ink-muted)}
        .git-info{display:flex;gap:12px;align-items:center;margin-top:16px;padding:10px 0;font-size:16px}
        .git-info a{color:var(--lx-ink);text-decoration:none;font-weight:500;display:inline-flex;align-items:center;gap:6px;padding:6px 12px;background:var(--lx-surface-000);border-radius:4px;transition:box-shadow .2s}
        .git-info a:hover{box-shadow:inset 0 0 0 1.5px var(--lx-ink)}
        .git-info .separator{color:var(--lx-ink-subtle)}
        .badges{display:flex;gap:10px;flex-wrap:wrap;margin-top:12px}
        .badge{background:var(--lx-brand-blue);color:#fff;padding:7px 11px;border-radius:4px;font-size:16px;line-height:1;font-weight:500}
        .content{padding:0 40px 40px}
        .section{margin-bottom:40px}
        .section h2{font-family:var(--lx-font-display);color:var(--lx-ink);font-size:clamp(26px,2.8vw,38px);line-height:1.15;letter-spacing:-.025em;font-weight:800;margin-bottom:20px}
        .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:20px;margin-bottom:30px}
        .card{background:var(--lx-surface-000);padding:24px;border-radius:4px;transition:box-shadow .2s}
        .card:hover{box-shadow:inset 0 0 0 1.5px var(--lx-ink)}
        .card h3{font-family:var(--lx-font-display);color:var(--lx-ink);font-size:clamp(22px,2vw,28px);line-height:1.2;letter-spacing:-.015em;margin-bottom:10px;font-weight:700;display:flex;align-items:center;gap:10px}
        .card p{color:var(--lx-ink-muted);margin-bottom:15px;font-size:16px}
        .card a{display:inline-block;background:var(--lx-brand-blue);color:#fff;text-decoration:none;padding:12px 24px;border-radius:4px;font-weight:600;font-size:16px;line-height:1.25;transition:background .2s,color .2s}
        .card a:hover{background:var(--lx-surface-inverse);color:var(--lx-surface-100)}
        .credentials{background:var(--lx-surface-000);padding:24px;border-radius:4px;margin-bottom:30px}
        .credentials h3{font-family:var(--lx-font-display);color:var(--lx-ink);margin-bottom:12px;font-size:clamp(22px,2vw,28px);font-weight:700;display:flex;align-items:center;gap:10px}
        .credentials p{margin:6px 0}
        .credentials code{background:var(--lx-surface-100);padding:3px 10px;border-radius:4px;font-family:var(--lx-font-mono);color:var(--lx-ink)}
        .footer{background:var(--lx-surface-inverse);color:var(--lx-surface-100);padding:40px;font-size:16px}
        .footer .footer-logo svg{height:24px;width:auto;display:block;margin-bottom:16px}
        .footer a{color:var(--lx-surface-100);text-decoration:none;font-weight:600}
        .footer a:hover{color:var(--lx-brand-blue-light)}
        .footer .legal{margin-top:16px;display:flex;gap:20px;flex-wrap:wrap;color:var(--lx-ink-subtle-dark)}
        .footer .legal a{color:var(--lx-ink-subtle-dark);font-weight:400}
        .footer .legal a:hover{color:var(--lx-brand-blue-light)}
        @media (prefers-reduced-motion:reduce){*{transition:none!important}}
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <div class="logo" role="img" aria-label="Lufox">
            <svg xmlns="http://www.w3.org/2000/svg" width="1340" height="335" viewBox="134.3 94.6 1340.4 335.4"><path fill="#000000" d="M220.4742,401.2969l32.4265,27.209c1.0806.9067,2.4461,1.4037,3.8567,1.4037h44.1891c1.4106,0,2.7761-.497,3.8567-1.4037l112.4702-94.3735c2.1456-1.8003.8725-5.2981-1.9284-5.2981h-111.8068c-1.4106,0-2.7761.497-3.8567,1.4037l-79.2073,66.4626c-1.4289,1.1989-1.4289,3.3973,0,4.5963h0Z"></path><path fill="#2563EB" d="M423.4276,97.6833c0-2.5488-2.9774-3.9365-4.9293-2.2974l-111.5565,93.6793c-1.0808.9077-2.4471,1.4052-3.8585,1.4052h-48.4146c-1.4114,0-2.7776-.4976-3.8585-1.4052l-111.5565-93.6793c-1.9519-1.6391-4.9293-.2515-4.9293,2.2974v228.5812c0,1.7736.7847,3.4562,2.1433,4.5963l57.9059,48.5887c1.1152.9359,2.7415.9359,3.8567,0l194.6676-163.345h-.0319l28.486-23.9026c1.3425-1.1264,2.0772-2.89,2.0752-4.9809l-.0172-17.6837h.0172v-71.854h.0004,0Z"></path><path fill="#000000" d="M557.3377,398.7805V132.1619h50.361v219.5899h114.7947v47.0287h-165.1559.0002Z"></path><path fill="#000000" d="M818.4426,399.3166c-15.0308,0-27.2824-2.5822-36.7484-7.7412-9.4708-5.1578-16.8384-11.6996-22.103-19.6204-5.268-7.9197-9.0263-16.1699-11.2731-24.7509-2.2499-8.5784-3.6119-16.4083-4.0832-23.4905-.4744-7.0798-.7101-12.2401-.7101-15.4805v-109.0837h48.9995v91.803c0,4.4416.2363,10.1117.7089,17.0111.4727,6.9019,1.9545,13.8319,4.4383,20.7906,2.4862,6.9612,6.5394,12.7805,12.1616,17.4603,5.6197,4.68,13.5821,7.0197,23.8792,7.0197,4.1403,0,8.5787-.6576,13.3144-1.9792,4.7313-1.3192,9.1695-3.8711,13.315-7.6513,4.1403-3.7802,7.5437-9.3597,10.2071-16.7403s3.994-17.069,3.994-29.0702l27.6958,13.3201c0,15.362-3.0796,29.7622-9.231,43.2015-6.1566,13.4407-15.4185,24.3004-27.7858,32.5808-12.3672,8.2802-27.9597,12.421-46.779,12.421v.0004h-.0002v-.0003h0ZM880.5786,399.2774v-66.1793h-6.0359v-133.4662h48.6444v199.6454h-42.6085Z"></path><path fill="#000000" d="M955.7965,239.0457v-38.8814h128.1254v38.8814h-128.1254ZM989.9674,398.7805v-195.6664c0-4.9697.1198-10.6071.3643-16.912.2408-6.3022,1.2418-12.667,3.0005-19.0943,1.7561-6.4239,5.0001-12.2429,9.7277-17.4573,6.0617-6.7877,12.6387-11.4245,19.7316-13.9107,7.0916-2.4837,13.97-3.8189,20.6393-4.0009,6.6653-.1816,12.3652-.273,17.093-.273h24.3672v40.0066h-22.5481c-7.7596,0-13.5201,1.9719-17.2758,5.9103-3.7596,3.9404-5.6379,8.6372-5.6379,14.093v207.3046h-49.4619Z"></path><path fill="#000000" d="M1185.7528,399.1749c-18.4122,0-34.5631-4.2092-48.4554-12.6227-13.8934-8.4146-24.7107-20.0291-32.4452-34.8444-7.7385-14.8117-11.6064-31.8438-11.6064-51.0972,0-19.4806,3.9525-36.6295,11.8601-51.4443,7.9052-14.8117,18.8069-26.3704,32.6991-34.6706,13.8934-8.3002,29.8752-12.4506,47.948-12.4506,18.4097,0,34.5902,4.2099,48.5411,12.6232,13.9486,8.4166,24.8208,20.0323,32.6144,34.8439,7.7936,14.8148,11.691,31.8474,11.691,51.0984,0,19.3673-3.9268,36.4581-11.7756,51.271-7.8512,14.8141-18.7505,26.3999-32.6991,34.757-13.951,8.3572-30.0739,12.5363-48.3719,12.5363h0ZM1185.7528,355.2527c14.7955,0,25.8381-5.1011,33.123-15.3033s10.9287-23.314,10.9287-39.339c0-16.6004-3.7014-29.8559-11.0978-39.7724-7.3989-9.9132-18.3829-14.8711-32.954-14.8711-10.0535,0-18.2982,2.3073-24.7365,6.9168-6.438,4.6127-11.2106,11.0102-14.3162,19.1948-3.1082,8.1864-4.6597,17.6974-4.6597,28.5319,0,16.7168,3.699,30.0012,11.0978,39.8581,7.3966,9.8557,18.2688,14.7842,32.6144,14.7842h.0002-.0001Z"></path><path fill="#000000" d="M1276.3661,398.7805l70.4316-100.4114-68.9718-98.2048h58.3899l39.4117,58.8492,38.6832-58.8492h58.3899l-68.9731,98.205,70.7974,100.4114h-58.3885l-40.5087-61.0568-40.8717,61.0568h-58.3899v-.0002Z"></path></svg>
        </div>
        <div class="title-row">
            <div class="title-text">
                <h1>RTE CKEditor Image</h1>
                <p>Image support in CKEditor for the TYPO3 ecosystem</p>
                <div class="git-info">
                    <a href="<?= htmlspecialchars($branchUrl) ?>" target="_blank" title="View branch on GitHub">
                        <span class="ms" aria-hidden="true">commit</span> <?= htmlspecialchars($gitBranch) ?> @ <?= htmlspecialchars($gitCommit) ?>
                    </a>
                    <?php if ($prUrl): ?>
                        <span class="separator">|</span>
                        <a href="<?= htmlspecialchars($prUrl) ?>" target="_blank" title="View pull request">
                            <span class="ms" aria-hidden="true">merge</span> PR #<?= htmlspecialchars($prNumber) ?>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="badges">
            <span class="badge">TYPO3 13.4 LTS</span>
            <span class="badge">TYPO3 14 Dev</span>
            <span class="badge">PHP 8.2/8.3/8.4</span>
            <span class="badge">DDEV Development</span>
        </div>
    </div>

    <div class="content">
        <div class="section">
            <h2>TYPO3 v13 LTS</h2>
            <div class="grid">
                <div class="card">
                    <h3><span class="ms" aria-hidden="true">language</span> v13 Frontend</h3>
                    <p>View the TYPO3 13.4 LTS demo site with example content</p>
                    <a href="https://v13.rte-ckeditor-image.ddev.site/" target="_blank">Open v13 Frontend →</a>
                </div>
                <div class="card">
                    <h3><span class="ms" aria-hidden="true">settings</span> v13 Backend</h3>
                    <p>Access the TYPO3 13.4 LTS backend administration</p>
                    <a href="https://v13.rte-ckeditor-image.ddev.site/typo3/" target="_blank">Open v13 Backend →</a>
                </div>
            </div>
        </div>

        <div class="section">
            <h2>TYPO3 v14 (Dev)</h2>
            <div class="grid">
                <div class="card">
                    <h3><span class="ms" aria-hidden="true">language</span> v14 Frontend</h3>
                    <p>View the TYPO3 14 development demo site</p>
                    <a href="https://v14.rte-ckeditor-image.ddev.site/" target="_blank">Open v14 Frontend →</a>
                </div>
                <div class="card">
                    <h3><span class="ms" aria-hidden="true">settings</span> v14 Backend</h3>
                    <p>Access the TYPO3 14 development backend</p>
                    <a href="https://v14.rte-ckeditor-image.ddev.site/typo3/" target="_blank">Open v14 Backend →</a>
                </div>
            </div>
        </div>

        <div class="section">
            <h2>Resources</h2>
            <div class="grid">
                <div class="card">
                    <h3><span class="ms" aria-hidden="true">palette</span> Feature Showcase</h3>
                    <p>Visual reference for all image rendering features</p>
                    <a href="/typo3conf/ext/rte_ckeditor_image/Resources/Public/Demo/index.html" target="_blank">Open Showcase →</a>
                </div>
                <div class="card">
                    <h3><span class="ms" aria-hidden="true">menu_book</span> Documentation</h3>
                    <p>Browse the complete extension documentation</p>
                    <a href="https://docs.rte-ckeditor-image.ddev.site/" target="_blank">View Documentation →</a>
                </div>
                <div class="card">
                    <h3><span class="ms" aria-hidden="true">code</span> GitHub</h3>
                    <p>Source code, issues, and contributions</p>
                    <a href="https://github.com/lufox-digital/t3x-rte_ckeditor_image" target="_blank">Open GitHub →</a>
                </div>
            </div>
        </div>

        <div class="section">
            <div class="credentials">
                <h3><span class="ms" aria-hidden="true">key</span> TYPO3 Backend Credentials</h3>
                <p><strong>Username:</strong> <code>admin</code></p>
                <p><strong>Password:</strong> <code>Joh316!!</code></p>
            </div>
        </div>
    </div>

    <div class="footer">
        <div class="footer-logo" role="img" aria-label="Lufox">
            <svg xmlns="http://www.w3.org/2000/svg" width="1340" height="335" viewBox="134.3 94.6 1340.4 335.4"><path fill="#FFFFFF" d="M220.4742,401.2969l32.4265,27.209c1.0806.9067,2.4461,1.4037,3.8567,1.4037h44.1891c1.4106,0,2.7761-.497,3.8567-1.4037l112.4702-94.3735c2.1456-1.8003.8725-5.2981-1.9284-5.2981h-111.8068c-1.4106,0-2.7761.497-3.8567,1.4037l-79.2073,66.4626c-1.4289,1.1989-1.4289,3.3973,0,4.5963h0Z"></path><path fill="#2563EB" d="M423.4276,97.6833c0-2.5488-2.9774-3.9365-4.9293-2.2974l-111.5565,93.6793c-1.0808.9077-2.4471,1.4052-3.8585,1.4052h-48.4146c-1.4114,0-2.7776-.4976-3.8585-1.4052l-111.5565-93.6793c-1.9519-1.6391-4.9293-.2515-4.9293,2.2974v228.5812c0,1.7736.7847,3.4562,2.1433,4.5963l57.9059,48.5887c1.1152.9359,2.7415.9359,3.8567,0l194.6676-163.345h-.0319l28.486-23.9026c1.3425-1.1264,2.0772-2.89,2.0752-4.9809l-.0172-17.6837h.0172v-71.854h.0004Z"></path><path fill="#FFFFFF" d="M557.3377,398.7805V132.1619h50.361v219.5899h114.7947v47.0287h-165.1559.0002Z"></path><path fill="#FFFFFF" d="M818.4426,399.3166c-15.0308,0-27.2824-2.5822-36.7484-7.7412-9.4708-5.1578-16.8384-11.6996-22.103-19.6204-5.268-7.9197-9.0263-16.1699-11.2731-24.7509-2.2499-8.5784-3.6119-16.4083-4.0832-23.4905-.4744-7.0798-.7101-12.2401-.7101-15.4805v-109.0837h48.9995v91.803c0,4.4416.2363,10.1117.7089,17.0111.4727,6.9019,1.9545,13.8319,4.4383,20.7906,2.4862,6.9612,6.5394,12.7805,12.1616,17.4603,5.6197,4.68,13.5821,7.0197,23.8792,7.0197,4.1403,0,8.5787-.6576,13.3144-1.9792,4.7313-1.3192,9.1695-3.8711,13.315-7.6513,4.1403-3.7802,7.5437-9.3597,10.2071-16.7403s3.994-17.069,3.994-29.0702l27.6958,13.3201c0,15.362-3.0796,29.7622-9.231,43.2015-6.1566,13.4407-15.4185,24.3004-27.7858,32.5808-12.3672,8.2802-27.9597,12.421-46.779,12.421v.0004h-.0002v-.0003ZM880.5786,399.2774v-66.1793h-6.0359v-133.4662h48.6444v199.6454h-42.6085Z"></path><path fill="#FFFFFF" d="M955.7965,239.0457v-38.8814h128.1254v38.8814h-128.1254ZM989.9674,398.7805v-195.6664c0-4.9697.1198-10.6071.3643-16.912.2408-6.3022,1.2418-12.667,3.0005-19.0943,1.7561-6.4239,5.0001-12.2429,9.7277-17.4573,6.0617-6.7877,12.6387-11.4245,19.7316-13.9107,7.0916-2.4837,13.97-3.8189,20.6393-4.0009,6.6653-.1816,12.3652-.273,17.093-.273h24.3672v40.0066h-22.5481c-7.7596,0-13.5201,1.9719-17.2758,5.9103-3.7596,3.9404-5.6379,8.6372-5.6379,14.093v207.3046h-49.4619Z"></path><path fill="#FFFFFF" d="M1185.7528,399.1749c-18.4122,0-34.5631-4.2092-48.4554-12.6227-13.8934-8.4146-24.7107-20.0291-32.4452-34.8444-7.7385-14.8117-11.6064-31.8438-11.6064-51.0972,0-19.4806,3.9525-36.6295,11.8601-51.4443,7.9052-14.8117,18.8069-26.3704,32.6991-34.6706,13.8934-8.3002,29.8752-12.4506,47.948-12.4506,18.4097,0,34.5902,4.2099,48.5411,12.6232,13.9486,8.4166,24.8208,20.0323,32.6144,34.8439,7.7936,14.8148,11.691,31.8474,11.691,51.0984,0,19.3673-3.9268,36.4581-11.7756,51.271-7.8512,14.8141-18.7505,26.3999-32.6991,34.757-13.951,8.3572-30.0739,12.5363-48.3719,12.5363h0ZM1185.7528,355.2527c14.7955,0,25.8381-5.1011,33.123-15.3033s10.9287-23.314,10.9287-39.339c0-16.6004-3.7014-29.8559-11.0978-39.7724-7.3989-9.9132-18.3829-14.8711-32.954-14.8711-10.0535,0-18.2982,2.3073-24.7365,6.9168-6.438,4.6127-11.2106,11.0102-14.3162,19.1948-3.1082,8.1864-4.6597,17.6974-4.6597,28.5319,0,16.7168,3.699,30.0012,11.0978,39.8581,7.3966,9.8557,18.2688,14.7842,32.6144,14.7842h.0002-.0001Z"></path><path fill="#FFFFFF" d="M1276.3661,398.7805l70.4316-100.4114-68.9718-98.2048h58.3899l39.4117,58.8492,38.6832-58.8492h58.3899l-68.9731,98.205,70.7974,100.4114h-58.3885l-40.5087-61.0568-40.8717,61.0568h-58.3899v-.0002Z"></path></svg>
        </div>
        <p>Developed by <a href="https://www.lufox.de/" target="_blank">Lufox Digital GmbH</a></p>
        <p>License: AGPL-3.0-or-later</p>
        <div class="legal">
            <span>&copy; <?= date('Y') ?> Lufox Digital GmbH</span>
            <a href="https://www.lufox.de/impressum/" target="_blank">Impressum</a>
            <a href="https://www.lufox.de/datenschutz/" target="_blank">Datenschutz</a>
        </div>
    </div>
</div>
</body>
</html>
