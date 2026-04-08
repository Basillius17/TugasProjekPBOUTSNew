<?php
/**
 * SIAKAD MINI - HALAMAN LOGIN ADMIN
 * Autentikasi Admin sebelum mengakses sistem
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Jika sudah login, langsung ke dashboard
if (!empty($_SESSION['admin_logged_in'])) {
    header('Location: /siakad/');
    exit;
}

// Kredensial Admin (hard-coded)
define('ADMIN_USERNAME', 'Admin');
define('ADMIN_PASSWORD', 'polije123');

$error = '';
$inputUser = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $inputUser = trim($_POST['username'] ?? '');
    $inputPass = $_POST['password'] ?? '';

    if ($inputUser === ADMIN_USERNAME && $inputPass === ADMIN_PASSWORD) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_username']  = $inputUser;
        header('Location: /siakad/');
        exit;
    } else {
        $error = '⚠️ Username atau password salah. Silakan coba lagi.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Login Admin SIAKAD Mini - Sistem Informasi Akademik">
    <title>Login Admin | SIAKAD Mini</title>
    <link rel="stylesheet" href="/siakad/assets/css/style.css">
    <style>
        /* ===== LOGIN PAGE OVERRIDE ===== */
        body {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 20px;
        }

        /* Animated background orbs */
        .bg-orb-1 {
            position: fixed;
            top: -10%;
            left: -10%;
            width: 500px;
            height: 500px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(79,70,229,0.25) 0%, transparent 70%);
            pointer-events: none;
            animation: floatOrb1 8s ease-in-out infinite;
        }
        .bg-orb-2 {
            position: fixed;
            bottom: -10%;
            right: -10%;
            width: 600px;
            height: 600px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(6,182,212,0.2) 0%, transparent 70%);
            pointer-events: none;
            animation: floatOrb2 10s ease-in-out infinite;
        }

        @keyframes floatOrb1 {
            0%, 100% { transform: translate(0, 0) scale(1); }
            50%       { transform: translate(30px, 20px) scale(1.05); }
        }
        @keyframes floatOrb2 {
            0%, 100% { transform: translate(0, 0) scale(1); }
            50%       { transform: translate(-25px, -15px) scale(1.08); }
        }

        .login-wrapper {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 420px;
            animation: fadeInUp 0.6s cubic-bezier(0.4, 0, 0.2, 1);
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .login-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 24px;
            padding: 40px 36px;
            box-shadow: 0 30px 80px rgba(0,0,0,0.5),
                        0 0 0 1px rgba(255,255,255,0.05);
            position: relative;
            overflow: hidden;
        }

        .login-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 2px;
            background: linear-gradient(90deg, var(--primary), var(--secondary), var(--primary));
            background-size: 200% 100%;
            animation: shimmer 3s linear infinite;
        }

        @keyframes shimmer {
            0%   { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }

        /* Logo area */
        .login-logo {
            text-align: center;
            margin-bottom: 28px;
        }

        .login-logo-icon {
            width: 72px;
            height: 72px;
            border-radius: 20px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            margin-bottom: 16px;
            box-shadow: 0 8px 30px rgba(79,70,229,0.4);
            animation: logoPulse 3s ease-in-out infinite;
        }

        @keyframes logoPulse {
            0%, 100% { box-shadow: 0 8px 30px rgba(79,70,229,0.4); }
            50%       { box-shadow: 0 8px 40px rgba(79,70,229,0.6), 0 0 0 8px rgba(79,70,229,0.1); }
        }

        .login-logo h1 {
            font-size: 1.5rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--primary-light), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 4px;
        }

        .login-logo p {
            font-size: 0.78rem;
            color: var(--text-muted);
        }

        /* Error alert */
        .login-error {
            background: rgba(239,68,68,0.12);
            border: 1px solid rgba(239,68,68,0.35);
            border-radius: 12px;
            padding: 12px 16px;
            font-size: 0.85rem;
            color: #fca5a5;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: shakeError 0.4s ease;
        }

        @keyframes shakeError {
            0%, 100% { transform: translateX(0); }
            20%       { transform: translateX(-8px); }
            40%       { transform: translateX(8px); }
            60%       { transform: translateX(-5px); }
            80%       { transform: translateX(5px); }
        }

        /* Input with icon */
        .input-group {
            position: relative;
            margin-bottom: 18px;
        }

        .input-group label {
            display: block;
            font-size: 0.82rem;
            font-weight: 600;
            color: var(--text-secondary);
            margin-bottom: 8px;
            letter-spacing: 0.3px;
        }

        .input-group .input-icon {
            position: absolute;
            left: 14px;
            bottom: 13px;
            font-size: 1rem;
            pointer-events: none;
        }

        .input-group input {
            width: 100%;
            background: rgba(255,255,255,0.04);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 13px 14px 13px 42px;
            color: var(--text-primary);
            font-size: 0.9rem;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s;
            outline: none;
        }

        .input-group input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(79,70,229,0.15);
            background: rgba(79,70,229,0.05);
        }

        .input-group input.error-input {
            border-color: rgba(239,68,68,0.6);
            box-shadow: 0 0 0 3px rgba(239,68,68,0.1);
        }

        /* Toggle password */
        .toggle-password {
            position: absolute;
            right: 14px;
            bottom: 13px;
            cursor: pointer;
            font-size: 1rem;
            color: var(--text-muted);
            transition: color 0.2s;
            background: none;
            border: none;
            padding: 0;
            line-height: 1;
        }
        .toggle-password:hover { color: var(--primary-light); }

        /* Login button */
        .btn-login {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, var(--primary), #6d28d9);
            color: #fff;
            border: none;
            border-radius: 12px;
            font-size: 0.95rem;
            font-weight: 700;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 4px 20px rgba(79,70,229,0.4);
            margin-top: 8px;
            position: relative;
            overflow: hidden;
        }

        .btn-login::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(255,255,255,0.1), transparent);
            opacity: 0;
            transition: opacity 0.3s;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 30px rgba(79,70,229,0.5);
        }
        .btn-login:hover::before { opacity: 1; }
        .btn-login:active { transform: translateY(0); }

        .login-footer-note {
            text-align: center;
            margin-top: 24px;
            font-size: 0.75rem;
            color: var(--text-muted);
            line-height: 1.8;
        }

        .login-footer-note span {
            color: var(--primary-light);
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="bg-orb-1"></div>
    <div class="bg-orb-2"></div>

    <div class="login-wrapper">
        <div class="login-card">

            <!-- Logo & Title -->
            <div class="login-logo">
                <div class="login-logo-icon">🎓</div>
                <h1>SIAKAD Mini</h1>
                <p>Sistem Informasi Akademik · Bisnis Digital</p>
            </div>

            <!-- Error Alert -->
            <?php if ($error): ?>
            <div class="login-error" id="errorAlert" role="alert">
                <span style="font-size:1.1rem;">🚫</span>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
            <?php endif; ?>

            <!-- Login Form -->
            <form method="post" id="loginForm" autocomplete="off">

                <div class="input-group">
                    <label for="username">Username Admin</label>
                    <span class="input-icon">👤</span>
                    <input
                        type="text"
                        name="username"
                        id="username"
                        placeholder="Masukkan username"
                        value="<?= htmlspecialchars($inputUser) ?>"
                        required
                        autofocus
                        class="<?= $error ? 'error-input' : '' ?>"
                    >
                </div>

                <div class="input-group">
                    <label for="password">Password</label>
                    <span class="input-icon">🔒</span>
                    <input
                        type="password"
                        name="password"
                        id="password"
                        placeholder="Masukkan password"
                        required
                        class="<?= $error ? 'error-input' : '' ?>"
                    >
                    <button type="button" class="toggle-password" onclick="togglePassword()" id="togglePwBtn" title="Tampilkan/sembunyikan password">👁️</button>
                </div>

                <button type="submit" class="btn-login" id="btnLogin">
                    🔐 Masuk ke SIAKAD
                </button>
            </form>

            <div class="login-footer-note">
                SIAKAD Mini · Prodi <span>Bisnis Digital</span><br>
                Mata Kuliah: <span>Pemrograman Berorientasi Object</span><br>
                Dosen: <span>Eka Yuniar, S.Kom., MMSI</span>
            </div>
        </div>
    </div>

    <script>
        function togglePassword() {
            const pwd = document.getElementById('password');
            const btn = document.getElementById('togglePwBtn');
            if (pwd.type === 'password') {
                pwd.type = 'text';
                btn.textContent = '🙈';
            } else {
                pwd.type = 'password';
                btn.textContent = '👁️';
            }
        }

        // Auto-dismiss error after 5 seconds
        const errEl = document.getElementById('errorAlert');
        if (errEl) {
            setTimeout(() => {
                errEl.style.transition = 'opacity 0.5s';
                errEl.style.opacity = '0';
                setTimeout(() => errEl.remove(), 500);
            }, 5000);
        }
    </script>
</body>
</html>
