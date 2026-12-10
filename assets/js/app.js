
/**
 * Daairatul Ushaq Harazimi — client-side interactivity.
 * No frameworks, no dependencies.
 * All financial calculations live on the server.
 */
(function () {
    'use strict';

    /* ---- Public mobile nav toggle ---- */
    var navToggle = document.querySelector('[data-nav-toggle]');
    var nav = document.querySelector('[data-nav]');

    if (navToggle && nav) {
        navToggle.addEventListener('click', function (e) {
            e.stopPropagation();

            var isOpen = nav.classList.toggle('is-open');
            navToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });

        // Close on click outside
        document.addEventListener('click', function (e) {
            if (
                nav.classList.contains('is-open') &&
                !nav.contains(e.target) &&
                !navToggle.contains(e.target)
            ) {
                nav.classList.remove('is-open');
                navToggle.setAttribute('aria-expanded', 'false');
            }
        });
    }

    /* ---- Admin sidebar toggle ---- */
    var adminToggle = document.querySelector('[data-admin-toggle]');
    var adminSidebar = document.querySelector('[data-admin-sidebar]');

    if (adminToggle && adminSidebar) {
        adminToggle.addEventListener('click', function (e) {
            e.stopPropagation();
            adminSidebar.classList.toggle('is-open');
        });

        // Close sidebar when clicking a link inside it (mobile)
        adminSidebar.querySelectorAll('a').forEach(function (a) {
            a.addEventListener('click', function () {
                if (window.innerWidth <= 900) {
                    adminSidebar.classList.remove('is-open');
                }
            });
        });

        // Close on click outside
        document.addEventListener('click', function (e) {
            if (
                adminSidebar.classList.contains('is-open') &&
                !adminSidebar.contains(e.target) &&
                !adminToggle.contains(e.target)
            ) {
                adminSidebar.classList.remove('is-open');
            }
        });
    }

    /* ---- Auto-dismiss flash messages after 6 seconds ---- */
    document.querySelectorAll('.flash').forEach(function (el) {
        setTimeout(function () {
            el.style.transition = 'opacity 400ms';
            el.style.opacity = '0';

            setTimeout(function () {
                el.remove();
            }, 400);
        }, 6000);
    });

    /* ---- Prevent double-submit on forms ---- */
    document.querySelectorAll('form').forEach(function (form) {
        form.addEventListener('submit', function (ev) {
            var submitBtn = form.querySelector('button[type="submit"]');

            if (submitBtn && !submitBtn.disabled) {
                // Allow other submit handlers to cancel submission first
                setTimeout(function () {
                    if (!ev.defaultPrevented) {
                        submitBtn.disabled = true;
                        submitBtn.textContent = 'Working…';
                    }
                }, 10);
            }
        });
    });

    /* ---- Smooth anchor scroll ---- */
    document.querySelectorAll('a[href^="#"]').forEach(function (link) {
        link.addEventListener('click', function (ev) {
            var target = document.querySelector(this.getAttribute('href'));

            if (target) {
                ev.preventDefault();
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });

    /* ---- Fix: Close navs when page is restored via Back button ---- */
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            var nav = document.querySelector('[data-nav]');
            var navToggle = document.querySelector('[data-nav-toggle]');

            if (nav && nav.classList.contains('is-open')) {
                nav.classList.remove('is-open');

                if (navToggle) {
                    navToggle.setAttribute('aria-expanded', 'false');
                }
            }

            var adminSidebar = document.querySelector('[data-admin-sidebar]');

            if (adminSidebar && adminSidebar.classList.contains('is-open')) {
                adminSidebar.classList.remove('is-open');
            }
        }
    });

    /* ------------------------------------------------------------
     * PWA setup and installation
     * ------------------------------------------------------------ */
    var currentScript = document.currentScript;
    var appBasePath = currentScript
        ? (currentScript.getAttribute('data-base-path') || '')
        : '';

    // Register the service worker without relying on an undefined global.
    if ('serviceWorker' in navigator && window.isSecureContext) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register(appBasePath + '/sw.js', {
                scope: appBasePath + '/'
            }).then(function (registration) {
                console.info('ZATMIHA service worker registered:', registration.scope);
            }).catch(function (error) {
                console.error('ZATMIHA service worker registration failed:', error);
            });
        });
    }

    var deferredInstallPrompt = null;
    var installContainer = document.getElementById('pwa-install-container');
    var installBtn = document.getElementById('pwa-install-btn');
    var installStatus = document.getElementById('pwa-install-status');

    function hideInstallButton() {
        if (installContainer) {
            installContainer.hidden = true;
        }
    }

    function showInstallButton() {
        if (installContainer) {
            installContainer.hidden = false;
        }
    }

    function isAppInstalled() {
        return window.matchMedia('(display-mode: standalone)').matches ||
            window.matchMedia('(display-mode: minimal-ui)').matches ||
            window.navigator.standalone === true;
    }

    if (isAppInstalled()) {
        hideInstallButton();
    }

    // Chromium fires this only when it considers the current site installable.
    window.addEventListener('beforeinstallprompt', function (event) {
        event.preventDefault();
        deferredInstallPrompt = event;

        if (!isAppInstalled()) {
            showInstallButton();
        }
    });

    if (installBtn) {
        installBtn.addEventListener('click', async function () {
            if (!deferredInstallPrompt || installBtn.disabled) {
                return;
            }

            // The prompt event can only be used once.
            var promptEvent = deferredInstallPrompt;
            deferredInstallPrompt = null;
            installBtn.disabled = true;

            try {
                await promptEvent.prompt();
                var choice = await promptEvent.userChoice;

                if (installStatus) {
                    installStatus.textContent = choice.outcome === 'accepted'
                        ? 'Installation started. Follow the browser instructions to finish.'
                        : 'Installation was cancelled. You can install later from your browser menu.';
                }

                // A dismissed prompt cannot be reused. Wait for a fresh browser event.
                hideInstallButton();
            } catch (error) {
                console.error('ZATMIHA installation prompt failed:', error);
                if (installStatus) {
                    installStatus.textContent = 'The installation prompt could not be opened. Please try the browser menu.';
                }
                hideInstallButton();
            } finally {
                installBtn.disabled = false;
            }
        });
    }

    window.addEventListener('appinstalled', function () {
        deferredInstallPrompt = null;
        hideInstallButton();
        if (installStatus) {
            installStatus.textContent = 'ZATMIHA has been installed successfully.';
        }
    });

    window.addEventListener('pageshow', function () {
        if (isAppInstalled()) {
            hideInstallButton();
        }
    });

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
    }

})();
