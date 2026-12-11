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
  <style>
    .pay-modal-section h3,
.pay-instructions h3,
.pay-treasurer h3 { margin: 0 0 0.85rem; color: #18344f; font-size: 0.98rem; }
.pay-account-list { margin: 0; }
.pay-account-row { display: flex; justify-content: space-between; gap: 1rem; padding: 0.65rem 0; border-bottom: 1px solid #e7edf3; }
.pay-account-row:first-child { padding-top: 0; }
.pay-account-row:last-child { padding-bottom: 0; border-bottom: 0; }
.pay-account-row dt { color: #64748b; font-size: 0.83rem; }
.pay-account-row dd { margin: 0; color: #172b42; font-size: 0.9rem; font-weight: 650; text-align: right; overflow-wrap: anywhere; }
.pay-account-number-row dd { display: flex; align-items: center; gap: 0.7rem; }
.pay-account-number { color: #102b46; font-family: var(--font-mono); font-size: 1.12rem; font-weight: 800; letter-spacing: 0.035em; }
.pay-copy-btn {
    min-height: 34px;
    padding: 0.4rem 0.75rem;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    background: #fff;
    color: #1e3a56;
    font: inherit;
    font-size: 0.78rem;
    font-weight: 700;
    cursor: pointer;
    white-space: nowrap;
}
.pay-copy-btn:hover { background: #eef4f8; }
.pay-instructions {
    margin-top: 1rem;
    padding: 1rem 1.1rem;
    border-left: 3px solid #d6a84f;
    border-radius: 10px;
    background: #fffbeb;
}
.pay-instructions h3 { margin-bottom: 0.35rem; }
.pay-instructions p { margin: 0; color: #66552f; font-size: 0.87rem; line-height: 1.5; }
.pay-treasurer { margin-top: 1.15rem; }
.pay-treasurer h3 { margin-bottom: 0.35rem; }
.pay-treasurer-number { margin: 0 0 0.75rem; color: #18344f; font-family: var(--font-mono); font-size: 1rem; font-weight: 750; }
.pay-treasurer-actions { display: flex; flex-wrap: wrap; gap: 0.65rem; }
.pay-copy-phone { min-height: 42px; padding: 0.6rem 0.9rem; }
.pay-whatsapp-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    min-height: 42px;
    padding: 0.6rem 1rem;
    border-radius: 9px;
    background: #168b55;
    color: #fff;
    font-size: 0.85rem;
    font-weight: 750;
    text-decoration: none;
}
.pay-whatsapp-btn:hover { background: #117447; color: #fff; text-decoration: none; }
.pay-verification-note { margin: 1rem 0 0; color: #718096; font-size: 0.76rem; line-height: 1.45; }
.pay-modal-status { min-height: 1.1em; margin: 0.35rem 0 0; color: #087f5b; font-size: 0.8rem; }
.pay-modal-status.is-error { color: #b42318; }

@media (max-width: 600px) {
    .header-inner { gap: 0.5rem; }
    .header-inner .brand { min-width: 0; gap: 0.55rem; }
    .header-inner .brand-text { min-width: 0; }
    .header-inner .brand-text strong { font-size: 0.9rem !important; }
    .header-inner .brand-text small { font-size: 0.62rem !important; }
    .pay-now-trigger { min-height: 38px; padding: 0.5rem 0.72rem; font-size: 0.8rem; gap: 0.3rem; }
    .pay-now-trigger svg { width: 16px; height: 16px; }
    .pay-modal-backdrop { align-items: flex-end; padding: 0; }
    .pay-modal {
        width: 100%;
        max-height: 94dvh;
        padding: 1rem 1.1rem calc(1.2rem + env(safe-area-inset-bottom));
        border-radius: 20px 20px 0 0;
        transform: translateY(24px);
    }
    .pay-modal-handle { display: block; width: 42px; height: 4px; margin: 0 auto 1rem; border-radius: 99px; background: #cbd5e1; }
    .pay-modal-header h2 { font-size: 1.25rem; }
    .pay-account-row { align-items: flex-start; }
    .pay-account-number-row { flex-wrap: wrap; }
    .pay-account-number-row dd { width: 100%; justify-content: space-between; text-align: left; }
    .pay-account-number { font-size: 1.05rem; }
    .pay-treasurer-actions > * { flex: 1 1 auto; }
}
  </style>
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
        <div class="pay-treasurer-actions">
                    <button type="button" class="pay-copy-btn pay-copy-phone" data-copy-label="Copy Number" data-copy-kind="phone" data-copy-value="+2347069453027">Copy Number</button>
                    <a class="pay-whatsapp-btn" href="https://wa.me/+2347069453027" target="_blank" rel="noopener noreferrer">
                        <svg aria-hidden="true" viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M20.52 3.48A11.8 11.8 0 0 0 12.1 0C5.55 0 .22 5.33.22 11.88c0 2.1.55 4.15 1.6 5.96L.12 24l6.3-1.65a11.86 11.86 0 0 0 5.68 1.45h.01c6.55 0 11.88-5.33 11.88-11.88 0-3.17-1.23-6.15-3.47-8.44ZM12.1 21.78a9.9 9.9 0 0 1-5.04-1.38l-.36-.21-3.74.98 1-3.65-.24-.38a9.85 9.85 0 0 1-1.52-5.26c0-5.46 4.45-9.91 9.91-9.91 2.65 0 5.14 1.03 7.01 2.9a9.86 9.86 0 0 1 2.9 7.01c0 5.46-4.45 9.9-9.92 9.9Zm5.44-7.42c-.3-.15-1.77-.87-2.05-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.95 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.47-.89-.79-1.49-1.77-1.66-2.07-.18-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.18.2-.3.3-.5.1-.2.05-.37-.03-.52-.07-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.49s1.07 2.89 1.22 3.09c.15.2 2.1 3.2 5.08 4.49.71.31 1.27.5 1.7.64.71.23 1.36.2 1.87.12.57-.08 1.77-.72 2.02-1.42.25-.7.25-1.3.18-1.42-.08-.13-.28-.2-.58-.35Z"/></svg>
                        WhatsApp me
                    </a>
                </div>

        <!-- $whatsappUrl = 'https://wa.me/' . $whatsappDigits . '?text=' . rawurlencode($whatsappMessage); -->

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



        /* ------------------------------------------------------------
     * Public Pay Now modal, clipboard actions and focus management
     * ------------------------------------------------------------ */
    var payOpenButton = document.getElementById('pay-now-open');
    var payBackdrop = document.getElementById('pay-now-modal');
    var payDialog = payBackdrop ? payBackdrop.querySelector('[role="dialog"]') : null;
    var payCloseButtons = payBackdrop ? payBackdrop.querySelectorAll('[data-pay-modal-close]') : [];
    var payStatus = document.getElementById('pay-modal-status');
    var payPreviousFocus = null;
    var payPreviousScrollY = 0;
    var payPreviousBodyStyles = null;

    function payFocusableElements() {
        if (!payDialog) return [];
        return Array.prototype.slice.call(payDialog.querySelectorAll(
            'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
        )).filter(function (el) { return !el.hasAttribute('hidden'); });
    }

    function openPayModal() {
        if (!payBackdrop || !payDialog) return;
        payPreviousFocus = document.activeElement;
        payPreviousScrollY = window.scrollY || window.pageYOffset;
        payPreviousBodyStyles = {
            position: document.body.style.position,
            top: document.body.style.top,
            width: document.body.style.width,
            overflow: document.body.style.overflow
        };
        document.body.style.position = 'fixed';
        document.body.style.top = '-' + payPreviousScrollY + 'px';
        document.body.style.width = '100%';
        document.body.style.overflow = 'hidden';
        payBackdrop.hidden = false;
        requestAnimationFrame(function () { payBackdrop.classList.add('is-open'); });
        var firstFocus = payBackdrop.querySelector('[data-pay-modal-close]') || payDialog;
        firstFocus.focus();
    }

    function closePayModal() {
        if (!payBackdrop || payBackdrop.hidden) return;
        payBackdrop.classList.remove('is-open');
        payBackdrop.hidden = true;
        if (payPreviousBodyStyles) {
            document.body.style.position = payPreviousBodyStyles.position;
            document.body.style.top = payPreviousBodyStyles.top;
            document.body.style.width = payPreviousBodyStyles.width;
            document.body.style.overflow = payPreviousBodyStyles.overflow;
        }
        window.scrollTo(0, payPreviousScrollY);
        if (payPreviousFocus && typeof payPreviousFocus.focus === 'function') payPreviousFocus.focus();
    }

    if (payOpenButton && payBackdrop) {
        payOpenButton.addEventListener('click', openPayModal);
        Array.prototype.forEach.call(payCloseButtons, function (button) {
            button.addEventListener('click', closePayModal);
        });
        payBackdrop.addEventListener('click', function (event) {
            if (event.target === payBackdrop) closePayModal();
        });
        document.addEventListener('keydown', function (event) {
            if (payBackdrop.hidden) return;
            if (event.key === 'Escape') {
                event.preventDefault();
                closePayModal();
                return;
            }
            if (event.key === 'Tab') {
                var items = payFocusableElements();
                if (!items.length) {
                    event.preventDefault();
                    payDialog.focus();
                    return;
                }
                var first = items[0];
                var last = items[items.length - 1];
                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            }
        });
    }

    function showPayCopyStatus(message, isError) {
        if (!payStatus) return;
        payStatus.textContent = message;
        payStatus.classList.toggle('is-error', !!isError);
    }

    function selectFallbackText(valueElement) {
        if (!valueElement) return;
        var selection = window.getSelection();
        var range = document.createRange();
        range.selectNodeContents(valueElement);
        selection.removeAllRanges();
        selection.addRange(range);
    }

    if (payBackdrop) {
        payBackdrop.querySelectorAll('[data-copy-value]').forEach(function (button) {
            button.addEventListener('click', async function () {
                var value = button.getAttribute('data-copy-value') || '';
                var originalLabel = button.getAttribute('data-copy-label') || button.textContent.trim() || 'Copy';
                var copyKind = button.getAttribute('data-copy-kind') || 'account';
                if (!value) {
                    showPayCopyStatus('This value is unavailable to copy.', true);
                    return;
                }
                try {
                    if (!navigator.clipboard || !window.isSecureContext) {
                        throw new Error('Clipboard API unavailable in this context');
                    }
                    await navigator.clipboard.writeText(value);
                    button.textContent = 'Copied';
                    showPayCopyStatus(copyKind === 'phone' ? 'Treasurer number copied.' : 'Account number copied.', false);
                    window.setTimeout(function () { button.textContent = originalLabel; }, 1800);
                } catch (error) {
                    var targetId = copyKind === 'phone' ? 'pay-treasurer-number-value' : 'pay-account-number-value';
                    selectFallbackText(document.getElementById(targetId));
                    showPayCopyStatus('Copy was blocked. The value is selected; use your device’s Copy command.', true);
                }
            });
        });
    };

  </script>
</body>
</html>
