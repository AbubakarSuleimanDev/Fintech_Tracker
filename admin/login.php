<?php
require_once __DIR__ . '/../includes/auth.php';

// Already logged in? Send to dashboard.
if (current_admin()) {
    redirect('dashboard.php');
}

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_login_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Your login session expired or the security token was invalid. Please refresh the page and try again.';
        unset($_SESSION['login_csrf_token']);
    } else {
        $remember = !empty($_POST['remember']);
        $result = admin_login($_POST['username'] ?? '', $_POST['password'] ?? '', $remember);
        if ($result['ok']) {
            redirect('dashboard.php');
        }
        $error = $result['error'];
    }
}
$csrfToken = login_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login · <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="../assets/css/app.css">
    <style>
        /* ============================================================
           NEUMORPHISM LOGIN — derived from brand CSS variables
           Works for both ZATMIHA (emerald) and USHAQ (navy)
           ============================================================ */

        /* Base neumorphic surface = soft tint of the brand */
        :root {
            --neu-surface: color-mix(in srgb, var(--navy-3) 55%, #eef2f6 45%);
            --neu-light:   #ffffff;
            --neu-dark:    color-mix(in srgb, var(--navy) 12%, transparent);
            --neu-text:    var(--gray-800);
            --neu-muted:   var(--gray-400);
            --neu-accent:  var(--navy-2);
            --neu-accent-hover: color-mix(in srgb, var(--navy-2) 88%, #000 12%);
        }

        /* Fallback for older browsers without color-mix */
        @supports not (color: color-mix(in srgb, red, blue)) {
            :root {
                --neu-surface: var(--navy-3);
                --neu-dark: rgba(0,0,0,0.12);
            }
        }

        body {
            background: var(--neu-surface) !important;
        }

        .login-wrap {
            background: var(--neu-surface) !important;
        }

        .login-card {
            background: var(--neu-surface);
            border-radius: 24px;
            padding: 40px 32px;
            border: none;
            box-shadow:
                8px 8px 16px var(--neu-dark),
               -8px -8px 16px var(--neu-light);
        }

        /* Brand */
        .login-card .brand {
            color: var(--neu-text);
            margin-bottom: 1.5rem;
        }
        .login-card .brand-mark {
            background: var(--neu-surface);
            color: var(--neu-accent);
            box-shadow:
                inset 2px 2px 4px var(--neu-dark),
                inset -2px -2px 4px var(--neu-light);
            border-radius: 50%;
            width: 50px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.9rem;
            font-weight: 700;
        }
        .login-card .brand-text strong { color: var(--neu-text); }

        .login-card h1 {
            color: var(--neu-text);
            font-weight: 700;
            font-size: 1.5rem;
            margin-bottom: 2rem;
        }

        /* Inputs */
        .neumorphic-input-group {
            position: relative;
            margin-bottom: 1.5rem;
        }
        .neumorphic-input-group label { display: none; }

        .neumorphic-input-group svg {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            width: 20px;
            height: 20px;
            stroke: var(--neu-muted);
            fill: none;
            pointer-events: none;
            transition: stroke 0.2s ease;
        }

        .neumorphic-input-group input {
            width: 100%;
            padding: 14px 16px 14px 46px;
            background: var(--neu-surface);
            border: none;
            border-radius: 12px;
            font-size: 0.95rem;
            color: var(--neu-text);
            box-shadow:
                inset 4px 4px 8px var(--neu-dark),
                inset -4px -4px 8px var(--neu-light);
            transition: box-shadow 0.2s ease;
        }
        .neumorphic-input-group input::placeholder {
            color: var(--neu-muted);
            font-weight: 500;
        }
        .neumorphic-input-group input:focus {
            outline: none;
            box-shadow:
                inset 6px 6px 10px var(--neu-dark),
                inset -6px -6px 10px var(--neu-light);
        }
        .neumorphic-input-group input:focus + svg {
            stroke: var(--neu-accent);
        }

        /* Checkbox */
        .neumorphic-checkbox-row {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 2rem;
            margin-top: -0.5rem;
        }
        .neumorphic-checkbox-row input[type="checkbox"] {
            appearance: none;
            -webkit-appearance: none;
            width: 18px;
            height: 18px;
            background: var(--neu-surface);
            border-radius: 4px;
            box-shadow:
                inset 2px 2px 4px var(--neu-dark),
                inset -2px -2px 4px var(--neu-light);
            cursor: pointer;
            position: relative;
            margin: 0;
            border: none;
        }
        .neumorphic-checkbox-row input[type="checkbox"]:checked {
            background: var(--neu-accent);
            box-shadow: inset 2px 2px 4px var(--neu-accent-hover),
                        inset -2px -2px 4px color-mix(in srgb, var(--neu-accent) 70%, #fff);
        }
        .neumorphic-checkbox-row input[type="checkbox"]:checked::after {
            content: '✓';
            position: absolute;
            top: 50%; left: 50%;
            transform: translate(-50%, -50%);
            color: #fff;
            font-size: 11px;
            font-weight: bold;
        }
        .neumorphic-checkbox-row label {
            margin: 0;
            font-weight: 500;
            font-size: 0.875rem;
            color: var(--gray-600);
            cursor: pointer;
        }

        /* Button */
        .login-card .btn {
            width: 100%;
            background: var(--neu-accent);
            color: #fff;
            border-radius: 999px;
            padding: 14px;
            font-weight: 600;
            font-size: 1rem;
            border: none;
            box-shadow:
                6px 6px 12px var(--neu-dark),
               -6px -6px 12px var(--neu-light);
            transition: all 0.2s ease;
        }
        .login-card .btn:hover {
            background: var(--neu-accent-hover);
            transform: translateY(-1px);
            box-shadow:
                8px 8px 16px var(--neu-dark),
               -8px -8px 16px var(--neu-light);
        }
        .login-card .btn:active {
            transform: translateY(1px);
            box-shadow:
                inset 4px 4px 8px rgba(0,0,0,0.12),
                inset -4px -4px 8px rgba(255,255,255,0.4);
        }

        /* Error */
        .login-card .flash-error {
            background: var(--red-bg);
            color: var(--red);
            border-radius: 12px;
            border: none;
            box-shadow: inset 2px 2px 5px rgba(0,0,0,0.05);
            text-align: center;
            font-size: 0.875rem;
        }

        /* Footer */
        .login-footer-text {
            text-align: center;
            margin-top: 1.5rem;
            font-size: 0.8125rem;
            color: var(--neu-muted);
        }
        .login-footer-text a {
            color: var(--gray-600);
            font-weight: 600;
            text-decoration: none;
            transition: color 0.2s ease;
        }
        .login-footer-text a:hover {
            color: var(--neu-accent);
            text-decoration: underline;
        }
    </style>
</head>
<body>
<div class="login-wrap">
    <div class="login-card">
        <a href="../index.php" class="brand">
            <span class="brand-mark">FT</span>
            <!-- <div class="brand-image"><img src="../assets/img/Imam-Hassan-webp.webp" alt="Imam-Hassan-pic"></div> -->
            <span class="brand-text">
                <!-- <strong><?= e(APP_NAME) ?></strong> -->
                 <strong style="font-size: 20px;"><span style="color: var(--navy-2); font-style:italic;">FINTECH</span> Tracker</strong>
                <small style="opacity: 0.8; padding-top: 0.5rem;">Administrator Login</small>
            </span>
        </a>
        <h3 style="text-align: center; font-weight: 600;">Sign in</h3>

        <?php if ($error): ?>
            <div class="flash flash-error" style="margin-bottom: var(--sp-4);"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="login.php">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <div class="neumorphic-input-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" placeholder="username"
                       value="admin" title="Just click on the sign in button" disabled>
                <svg viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                </svg>
            </div>

            <div class="neumorphic-input-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="password" value="ZatmihaAdmin" title="Just click on the sign in button" disabled>
                <svg viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
            </div>

            <div class="neumorphic-checkbox-row">
                <input type="checkbox" id="remember" name="remember" value="1" <?= !empty($_POST['remember']) ? 'checked' : '' ?>>
                <label for="remember">Remember me for 30 days</label>
            </div>

            <button type="submit" class="btn btn-lg"> Sign in</button>
        </form>

        <div class="login-footer-text">
            <a href="../index.php">← Back to public site</a>
        </div>
    </div>
</div>
</body>
</html>