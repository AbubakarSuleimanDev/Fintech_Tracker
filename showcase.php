<?php
/**
 * ZATMIHA — recruiter and customer product showcase.
 * The preview loads the real web and mobile application routes.
 */
$webPreviewUrl = 'index.php';
$mobilePreviewUrl = 'zatmiha_app/index.php';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#101b32">
  <meta name="description" content="Explore ZATMIHA, a contribution management platform for organising member records, tracking weekly collections and reviewing contribution activity.">
  <title>Fintech — Contribution Management Platform</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/showcase.css">
</head>
<body>
  <header class="site-header">
    <div class="header-inner">
      <a class="brand" href="showcase.php" aria-label="ZATMIHA showcase home">
        <!-- <span class="brand-mark" aria-hidden="true">ZT</span> -->
         <span class="brand-mark" style="background: var(--green); color: white;">FT</span>
        <strong style="font-size: 1.1rem; line-height: 1.1; color: white;">FINTECH <span style="color: #059669; font-style: italic;">Tracker</span></strong>
      </a>
      <span class="header-label"><span class="status-dot"></span> Interactive product demonstration</span>
    </div>
  </header>

  <main>
    <!-- <section class="intro" aria-labelledby="page-title">
      <div class="intro-copy">
        <p class="eyebrow">A contribution management platform</p>
        <h1 id="page-title">Contributions, organised.<br><span>Records, accounted for.</span></h1>
        <p class="intro-text">ZATMIHA helps community administrators organise member records, monitor weekly collections and review contribution activity through one clear, accessible platform.</p>
        <div class="intro-meta" aria-label="Platform characteristics">
          <span><i class="meta-check" aria-hidden="true">✓</i> Member administration</span>
          <span><i class="meta-check" aria-hidden="true">✓</i> Contribution tracking</span>
          <span><i class="meta-check" aria-hidden="true">✓</i> Activity insights</span>
        </div>
      </div>
      <aside class="intro-aside" aria-label="Two application experiences">
        <p class="aside-kicker">ONE PLATFORM</p>
        <div class="experience-row">
          <span class="experience-icon" aria-hidden="true">▣</span>
          <span><strong>Web experience</strong><small>For focused administration</small></span>
        </div>
        <div class="experience-row">
          <span class="experience-icon mobile-icon" aria-hidden="true">▯</span>
          <span><strong>Mobile experience</strong><small>Designed for smaller screens</small></span>
        </div>
        <p class="aside-footnote">Explore both directly in your browser. No installation required.</p>
      </aside>
    </section> -->

    <section class="demo-section" aria-labelledby="demo-title">
      <div class="section-heading">
        <div>
          <!-- <p class="eyebrow">Explore the product</p> -->
          <!-- <h2 id="demo-title">See ZATMIHA in action</h2> -->
          <h3>Financial Contribution Management Platform</h3>
          
        </div>
        <span class="live-label"><span class="status-dot"></span> Live interface preview</span>
      </div>

      <div class="preview-toolbar">
        <div class="view-switch" role="group" aria-label="Choose application experience">
          <button id="webChoice" type="button" aria-pressed="true"><span aria-hidden="true">▣</span> Web application</button>
          <button id="mobileChoice" type="button" aria-pressed="false"><span aria-hidden="true">▯</span> Mobile interface</button>
        </div>
        <a id="openPreview" class="open-link" href="<?= htmlspecialchars($webPreviewUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">Open full application <span aria-hidden="true">↗</span></a>
      </div>

      <div id="previewShell" class="preview-shell web-mode">
        <div class="preview-caption"><span id="previewCaption">WEB EXPERIENCE</span><span>Interactive preview</span></div>
        <iframe id="webFrame" class="web-frame" src="<?= htmlspecialchars($webPreviewUrl, ENT_QUOTES, 'UTF-8') ?>" title="ZATMIHA web application preview" loading="eager"></iframe>
        <div class="device" id="mobileDevice" aria-hidden="true">
          <span class="device-camera" aria-hidden="true"></span>
          <iframe id="mobileFrame" src="<?= htmlspecialchars($mobilePreviewUrl, ENT_QUOTES, 'UTF-8') ?>" title="ZATMIHA mobile interface preview" loading="lazy"></iframe>
        </div>
      </div>
      <p class="preview-note">These are working application views, not static mock-ups. Use the controls inside each preview to explore the available features.</p>
    </section>

    <section class="capabilities" aria-labelledby="capabilities-title">
      <div class="section-heading compact-heading">
        <div><p class="eyebrow">Built around the workflow</p><h2 id="capabilities-title">The essentials, connected.</h2></div>
        <!-- <p class="section-description">A practical set of tools for keeping contribution activity visible and member information organised.</p> -->
      </div>
      <div class="capability-grid">
        <article class="capability-card"><span class="capability-icon" aria-hidden="true">01</span><h3>Member records</h3><p>Browse member information and review individual contribution histories.</p></article>
        <article class="capability-card"><span class="capability-icon" aria-hidden="true">02</span><h3>Weekly contributions</h3><p>Follow collection progress and inspect payment records across contribution weeks.</p></article>
        <article class="capability-card"><span class="capability-icon" aria-hidden="true">03</span><h3>Rankings and consistency</h3><p>Review contribution standings and recognise consistent payment activity.</p></article>
        <article class="capability-card"><span class="capability-icon" aria-hidden="true">04</span><h3>Administration</h3><p>Manage member information, payment records and system settings through controlled admin access.</p></article>
      </div>
    </section>

    <section class="build-section" aria-label="Engineering and developer information">
      <div class="build-panel">
        <p class="eyebrow">Engineering</p>
        <h2>Built as a connected web platform.</h2>
        <p>The application combines server-rendered PHP pages, a MySQL data layer and browser-side JavaScript. The web and mobile-first interfaces are presented separately while using shared application services.</p>
        <div class="tech-list" aria-label="Technology used"><span>PHP</span><span>MySQL</span><span>JavaScript</span><span>HTML</span><span>CSS</span></div>
      </div>
      <div class="developer-panel">
        <p class="eyebrow">Designed and developed by</p>
        <h2>Abubakar Suleiman</h2>
        <p class="developer-role">Full-stack Web Developer</p>
        <p class="developer-copy">Focused on building useful digital products with thoughtful interfaces, practical functionality and maintainable application structure.</p>
        <span class="developer-signoff">Product design · Frontend · Backend</span>
      </div>
    </section>
  </main>

  <footer class="site-footer">
    <div class="footer-inner"><span><strong>FINTECH</strong> <span class="footer-muted">Contribution Management System</span></span><span class="footer-muted">Product demonstration · Web and mobile-first experiences</span></div>
  </footer>

  <script>
    (function () {
      const shell = document.getElementById('previewShell');
      const webButton = document.getElementById('webChoice');
      const mobileButton = document.getElementById('mobileChoice');
      const openLink = document.getElementById('openPreview');
      const caption = document.getElementById('previewCaption');
      const webUrl = <?= json_encode($webPreviewUrl, JSON_UNESCAPED_SLASHES) ?>;
      const mobileUrl = <?= json_encode($mobilePreviewUrl, JSON_UNESCAPED_SLASHES) ?>;

      function setMode(mode) {
        const isMobile = mode === 'mobile';
        shell.classList.toggle('mobile-mode', isMobile);
        shell.classList.toggle('web-mode', !isMobile);
        webButton.setAttribute('aria-pressed', String(!isMobile));
        mobileButton.setAttribute('aria-pressed', String(isMobile));
        document.getElementById('mobileDevice').setAttribute('aria-hidden', String(!isMobile));
        openLink.href = isMobile ? mobileUrl : webUrl;
        openLink.innerHTML = isMobile
          ? 'Open mobile interface <span aria-hidden="true">↗</span>'
          : 'Open full application <span aria-hidden="true">↗</span>';
        caption.textContent = isMobile ? 'MOBILE EXPERIENCE' : 'WEB EXPERIENCE';
      }

      webButton.addEventListener('click', function () { setMode('web'); });
      mobileButton.addEventListener('click', function () { setMode('mobile'); });
      const requestedView = new URLSearchParams(window.location.search).get('view');
      setMode(requestedView === 'mobile' ? 'mobile' : 'web');
    }());
  </script>
</body>
</html>
