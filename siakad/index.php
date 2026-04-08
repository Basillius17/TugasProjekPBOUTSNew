<?php
/**
 * SIAKAD MINI - DASHBOARD (index.php)
 * Halaman utama sistem akademik
 */
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/layout.php';
require_once __DIR__ . '/classes/Nilai.php';

$db = Database::getInstance();

// Statistik
$totalMahasiswa  = $db->query("SELECT COUNT(*) FROM mahasiswa")->fetchColumn();
$totalDosen      = $db->query("SELECT COUNT(*) FROM dosen")->fetchColumn();
$totalMataKuliah = $db->query("SELECT COUNT(*) FROM mata_kuliah")->fetchColumn();
$totalNilai      = $db->query("SELECT COUNT(*) FROM nilai")->fetchColumn();

// Rata-rata IPK semua mahasiswa
$nilaiRows = $db->query("SELECT nilai_angka, bobot_nilai, sks, mahasiswa_id FROM nilai")->fetchAll();
$mahasiswaIPK = [];
foreach ($nilaiRows as $row) {
    $mid = $row['mahasiswa_id'];
    if (!isset($mahasiswaIPK[$mid])) $mahasiswaIPK[$mid] = ['mutu' => 0, 'sks' => 0];
    $mahasiswaIPK[$mid]['mutu'] += $row['bobot_nilai'] * $row['sks'];
    $mahasiswaIPK[$mid]['sks']  += $row['sks'];
}
$ipkList = [];
foreach ($mahasiswaIPK as $data) {
    if ($data['sks'] > 0) $ipkList[] = $data['mutu'] / $data['sks'];
}
$avgIPK = count($ipkList) > 0 ? round(array_sum($ipkList) / count($ipkList), 2) : 0;

// Top mahasiswa
$topMahasiswa = $db->query("
    SELECT m.nama, m.nim, m.prodi,
           ROUND(SUM(n.bobot_nilai * n.sks) / NULLIF(SUM(n.sks),0), 2) AS ipk
    FROM mahasiswa m
    LEFT JOIN nilai n ON n.mahasiswa_id = m.id
    GROUP BY m.id
    ORDER BY ipk DESC
    LIMIT 5
")->fetchAll();

// Nilai terbaru
$nilaiTerbaru = $db->query("
    SELECT m.nama AS mhs, mk.nama AS mk, n.nilai_angka, n.nilai_huruf, n.semester
    FROM nilai n
    JOIN mahasiswa m ON m.id = n.mahasiswa_id
    JOIN mata_kuliah mk ON mk.id = n.mata_kuliah_id
    ORDER BY n.created_at DESC
    LIMIT 6
")->fetchAll();

renderHeader('Dashboard', 'Selamat datang di SIAKAD Mini', 'dashboard');
?>

<!-- WELCOME BANNER -->
<div class="card" style="background: linear-gradient(135deg, rgba(79,70,229,0.2), rgba(6,182,212,0.1)); margin-bottom:24px;">
    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:16px;">
        <div>
            <div style="font-size:0.75rem; color:var(--primary-light); font-weight:600; letter-spacing:1px; text-transform:uppercase; margin-bottom:6px;">
                🎓 SIAKAD Mini · Prodi Bisnis Digital
            </div>
            <h2 style="font-size:1.6rem; font-weight:800; line-height:1.2; margin-bottom:8px;">
                Sistem Informasi Akademik<br>
                <span class="gradient-text">Tahun Akademik 2025/2026</span>
            </h2>
            <p style="font-size:0.83rem; color:var(--text-muted);">
                Mata Kuliah: Pemrograman Berorientasi Object &nbsp;·&nbsp; Dosen: Eka Yuniar, S.Kom., MMSI
            </p>
        </div>
        <div style="text-align:center; background:var(--bg-glass); border:1px solid var(--border); border-radius:var(--radius); padding:20px 28px;">
            <div style="font-size:2.5rem; font-weight:800; background:linear-gradient(135deg,var(--primary-light),var(--secondary)); -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text; line-height:1;">
                <?= $avgIPK ?>
            </div>
            <div style="font-size:0.72rem; color:var(--text-muted); margin-top:4px; text-transform:uppercase; letter-spacing:1px;">Rata-rata IPK</div>
        </div>
    </div>
</div>

<!-- STATISTIK -->
<div class="stats-grid">
    <a href="/siakad/pages/mahasiswa.php" style="text-decoration:none;">
        <div class="stat-card purple">
            <div class="stat-icon">🎓</div>
            <div class="stat-info">
                <div class="stat-value"><?= $totalMahasiswa ?></div>
                <div class="stat-label">Total Mahasiswa</div>
            </div>
        </div>
    </a>
    <a href="/siakad/pages/matakuliah.php" style="text-decoration:none;">
        <div class="stat-card cyan">
            <div class="stat-icon">📚</div>
            <div class="stat-info">
                <div class="stat-value"><?= $totalMataKuliah ?></div>
                <div class="stat-label">Mata Kuliah</div>
            </div>
        </div>
    </a>
    <a href="/siakad/pages/nilai.php" style="text-decoration:none;">
        <div class="stat-card amber">
            <div class="stat-icon">✏️</div>
            <div class="stat-info">
                <div class="stat-value"><?= $totalNilai ?></div>
                <div class="stat-label">Data Nilai</div>
            </div>
        </div>
    </a>
    <div class="stat-card green">
        <div class="stat-icon">👨‍🏫</div>
        <div class="stat-info">
            <div class="stat-value"><?= $totalDosen ?></div>
            <div class="stat-label">Dosen</div>
        </div>
    </div>
</div>

<div style="display:grid; grid-template-columns: 1.2fr 1fr; gap:20px;">

    <!-- TOP MAHASISWA -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">
                <div class="icon-bg" style="background:rgba(245,158,11,0.15); color:var(--accent);">🏆</div>
                Top Mahasiswa
            </div>
            <a href="/siakad/pages/ipk.php" class="btn btn-secondary btn-sm">Lihat Semua</a>
        </div>
        <?php if ($topMahasiswa): ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nama</th>
                        <th>NIM</th>
                        <th>IPK</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($topMahasiswa as $i => $mhs): ?>
                    <?php $ipk = (float)($mhs['ipk'] ?? 0); ?>
                    <tr>
                        <td>
                            <?php if ($i < 3): ?>
                            <span style="font-size:1.1rem;"><?= ['🥇','🥈','🥉'][$i] ?></span>
                            <?php else: ?>
                            <span style="color:var(--text-muted);"><?= $i+1 ?></span>
                            <?php endif; ?>
                        </td>
                        <td style="font-weight:600; color:var(--text-primary);"><?= htmlspecialchars($mhs['nama']) ?></td>
                        <td><span class="badge badge-info"><?= htmlspecialchars($mhs['nim'] ?? '-') ?></span></td>
                        <td>
                            <?php
                            $color = $ipk >= 3.5 ? '#6ee7b7' : ($ipk >= 3.0 ? 'var(--primary-light)' : ($ipk >= 2.0 ? '#fcd34d' : '#fca5a5'));
                            ?>
                            <strong style="color:<?= $color ?>; font-size:1rem;"><?= $ipk > 0 ? number_format($ipk,2) : '-' ?></strong>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="empty-state"><div class="empty-icon">📊</div><p>Belum ada data nilai</p></div>
        <?php endif; ?>
    </div>

    <!-- NILAI TERBARU -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">
                <div class="icon-bg" style="background:rgba(79,70,229,0.15); color:var(--primary-light);">📝</div>
                Nilai Terbaru
            </div>
            <a href="/siakad/pages/nilai.php" class="btn btn-secondary btn-sm">+ Tambah</a>
        </div>
        <?php if ($nilaiTerbaru): ?>
        <div style="display:flex; flex-direction:column; gap:10px;">
            <?php foreach ($nilaiTerbaru as $nv): ?>
            <?php
                $huruf = $nv['nilai_huruf'];
                $cls = strpos($huruf,'A')===0 ? 'badge-a' : (strpos($huruf,'B')===0 ? 'badge-b' : (strpos($huruf,'C')===0 ? 'badge-c' : 'badge-d'));
            ?>
            <div style="display:flex; align-items:center; justify-content:space-between; padding:10px 14px; background:var(--bg-glass); border-radius:var(--radius-sm); border:1px solid var(--border);">
                <div>
                    <div style="font-size:0.83rem; font-weight:600; color:var(--text-primary);"><?= htmlspecialchars($nv['mhs']) ?></div>
                    <div style="font-size:0.75rem; color:var(--text-muted);"><?= htmlspecialchars($nv['mk']) ?></div>
                </div>
                <div style="text-align:right;">
                    <span class="badge <?= $cls ?>"><?= $huruf ?></span>
                    <div style="font-size:0.72rem; color:var(--text-muted); margin-top:2px;"><?= $nv['nilai_angka'] ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="empty-state"><div class="empty-icon">✏️</div><p>Belum ada nilai</p></div>
        <?php endif; ?>
    </div>
</div>

<!-- OOP INFO BOX -->
<div class="card" style="margin-top:20px; background: linear-gradient(135deg, rgba(15,15,26,0.8), rgba(26,26,46,0.8));">
    <div class="card-title" style="margin-bottom:16px;">
        <div class="icon-bg" style="background:rgba(6,182,212,0.15); color:var(--secondary);">⚙️</div>
        Konsep OOP yang Diterapkan
    </div>
    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px,1fr)); gap:12px;">
        <?php
        $oop = [
            ['icon'=>'🔗','title'=>'Interface','sub'=>'CetakLaporan','desc'=>'Kontrak method cetakLaporan() dan getDataLaporan()','color'=>'rgba(79,70,229,0.3)'],
            ['icon'=>'🔷','title'=>'Abstract Class','sub'=>'User','desc'=>'Base class dengan properti protected & method abstract','color'=>'rgba(6,182,212,0.3)'],
            ['icon'=>'👨‍🎓','title'=>'Inheritance','sub'=>'Mahasiswa & Dosen','desc'=>'Class turunan mewarisi dari abstract class User','color'=>'rgba(245,158,11,0.3)'],
            ['icon'=>'🔄','title'=>'Polymorphism','sub'=>'cetakLaporan()','desc'=>'Override berbeda: Mahasiswa→KHS, Dosen→Laporan Nilai','color'=>'rgba(16,185,129,0.3)'],
            ['icon'=>'🔒','title'=>'Encapsulation','sub'=>'private/protected','desc'=>'Akses properti terkontrol melalui getter & setter','color'=>'rgba(239,68,68,0.3)'],
        ];
        foreach ($oop as $o): ?>
        <div style="background:var(--bg-glass); border:1px solid <?= $o['color'] ?>; border-radius:var(--radius-sm); padding:14px;">
            <div style="font-size:1.4rem; margin-bottom:6px;"><?= $o['icon'] ?></div>
            <div style="font-size:0.82rem; font-weight:700; color:var(--text-primary);"><?= $o['title'] ?></div>
            <div style="font-size:0.72rem; color:var(--primary-light); margin-bottom:4px; font-weight:600;"><?= $o['sub'] ?></div>
            <div style="font-size:0.72rem; color:var(--text-muted); line-height:1.5;"><?= $o['desc'] ?></div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<?php renderFooter(); ?>
