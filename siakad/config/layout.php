<?php
// ===================================================================
// SIAKAD MINI - LAYOUT HELPER
// Fungsi-fungsi reusable untuk tampilan HTML
// ===================================================================
if (session_status() === PHP_SESSION_NONE) { session_start(); }

function renderHeader(string $pageTitle, string $pageDesc = '', string $activePage = ''): void {
    $pages = [
        'dashboard'   => ['url' => '/siakad/',                      'icon' => '🏠', 'label' => 'Dashboard'],
        'mahasiswa'   => ['url' => '/siakad/pages/mahasiswa.php',   'icon' => '🎓', 'label' => 'Mahasiswa'],
        'dosen'       => ['url' => '/siakad/pages/dosen.php',       'icon' => '👨‍🏫', 'label' => 'Dosen'],
        'matakuliah'  => ['url' => '/siakad/pages/matakuliah.php',  'icon' => '📚', 'label' => 'Mata Kuliah'],
        'nilai'       => ['url' => '/siakad/pages/nilai.php',       'icon' => '✏️', 'label' => 'Input Nilai'],
        'ipk'         => ['url' => '/siakad/pages/ipk.php',         'icon' => '📊', 'label' => 'Hitung IPK'],
        'khs'         => ['url' => '/siakad/pages/khs.php',         'icon' => '🖨️', 'label' => 'Cetak KHS'],
    ];
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="SIAKAD Mini - Sistem Informasi Akademik Prodi Bisnis Digital">
    <title><?= htmlspecialchars($pageTitle) ?> | SIAKAD Mini</title>
    <link rel="stylesheet" href="/siakad/assets/css/style.css">
</head>
<body>
<div class="layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <div class="sidebar-logo">
                <div class="logo-icon">🎓</div>
                <div class="logo-text">SIAKAD</div>
            </div>
            <div class="sidebar-subtitle">Bisnis Digital · 2025/2026</div>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-section-title">Menu Utama</div>
            <?php foreach ($pages as $key => $page): ?>
            <a href="<?= $page['url'] ?>"
               class="nav-item <?= $activePage === $key ? 'active' : '' ?>"
               id="nav-<?= $key ?>">
                <span class="nav-icon"><?= $page['icon'] ?></span>
                <span class="nav-label"><?= $page['label'] ?></span>
            </a>
            <?php endforeach; ?>

            <div class="nav-section-title" style="margin-top:16px">OOP Info</div>
            <div style="padding: 10px 14px; font-size:0.75rem; color: var(--text-muted); line-height:1.7;">
                <div>🔗 <strong style="color:var(--primary-light)">Interface</strong>: CetakLaporan</div>
                <div>🔷 <strong style="color:var(--secondary)">Abstract</strong>: User</div>
                <div>👨‍🎓 <strong style="color:var(--accent)">Class</strong>: Mahasiswa</div>
                <div>👨‍🏫 <strong style="color:var(--success)">Class</strong>: Dosen</div>
            </div>
        </nav>
        <div class="sidebar-footer">
            <div style="margin-bottom:10px; display:flex; align-items:center; gap:10px; background:var(--bg-glass); border:1px solid var(--border); border-radius:var(--radius-sm); padding:10px 12px;">
                <div style="width:32px;height:32px;border-radius:10px;background:linear-gradient(135deg,var(--primary),var(--secondary));display:flex;align-items:center;justify-content:center;font-size:1rem;flex-shrink:0;">👤</div>
                <div>
                    <div style="font-size:0.78rem;font-weight:700;color:var(--text-primary);"><?= htmlspecialchars($_SESSION['admin_username'] ?? 'Admin') ?></div>
                    <div style="font-size:0.68rem;color:var(--text-muted);">Administrator</div>
                </div>
            </div>
            <a href="/siakad/logout.php"
               id="btnLogout"
               style="display:flex;align-items:center;gap:8px;width:100%;padding:10px 14px;border-radius:var(--radius-sm);background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.25);color:#fca5a5;font-size:0.82rem;font-weight:600;text-decoration:none;transition:all 0.3s;margin-bottom:10px;"
               onmouseover="this.style.background='rgba(239,68,68,0.2)';this.style.borderColor='rgba(239,68,68,0.5)';"
               onmouseout="this.style.background='rgba(239,68,68,0.1)';this.style.borderColor='rgba(239,68,68,0.25)';">
                <span>🚪</span> Logout
            </a>
            <div style="font-size:0.68rem;color:var(--text-muted);text-align:center;">OOP PHP · SQLite · Eka Yuniar</div>
        </div>
    </aside>

    <!-- MAIN -->
    <main class="main-content">
        <div class="topbar">
            <div class="topbar-title">
                <h1><?= htmlspecialchars($pageTitle) ?></h1>
                <?php if ($pageDesc): ?>
                <p><?= htmlspecialchars($pageDesc) ?></p>
                <?php endif; ?>
            </div>
            <div class="topbar-badge">
                <div class="badge-info">
                    <span class="dot"></span>
                    <?= date('d M Y') ?>
                </div>
                <div class="badge-info">📍 TA 2025/2026</div>
            </div>
        </div>
        <div class="page-content">
    <?php
}

function renderFooter(): void {
    ?>
        </div><!-- end page-content -->
    </main>
</div><!-- end layout -->

<script src="/siakad/assets/js/main.js"></script>
</body>
</html>
    <?php
}

function renderAlert(string $message, string $type = 'success'): void {
    $icons = ['success' => '✅', 'danger' => '❌', 'info' => 'ℹ️'];
    $icon  = $icons[$type] ?? 'ℹ️';
    echo "<div class=\"alert alert-{$type}\">{$icon} " . htmlspecialchars($message) . "</div>";
}
