<?php
/**
 * SIAKAD MINI - CETAK KHS
 * Kartu Hasil Studi - Polymorphism dari interface CetakLaporan
 * Mahasiswa->cetakLaporan() menghasilkan KHS
 */
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/layout.php';
require_once __DIR__ . '/../classes/Mahasiswa.php';
require_once __DIR__ . '/../classes/Nilai.php';

$db = Database::getInstance();

$mahasiswaId = $_GET['mahasiswa_id'] ?? '';
$mahasiswaList = $db->query("SELECT * FROM mahasiswa ORDER BY nim")->fetchAll();

$mhsData    = null;
$nilaiList  = [];
$ipk        = 0;
$predikat   = '';

if ($mahasiswaId) {
    $row = $db->prepare("SELECT * FROM mahasiswa WHERE id=?");
    $row->execute([$mahasiswaId]);
    $mhsRow = $row->fetch();

    if ($mhsRow) {
        // OOP: Buat objek Mahasiswa
        $mhsData = Mahasiswa::fromArray($mhsRow);

        // Ambil nilai
        $nilaiRows = $db->prepare("
            SELECT n.*, mk.kode, mk.nama AS mk_nama, mk.sks AS mk_sks, d.nama AS dosen_nama
            FROM nilai n
            JOIN mata_kuliah mk ON mk.id = n.mata_kuliah_id
            LEFT JOIN dosen d ON d.id = mk.dosen_id
            WHERE n.mahasiswa_id = ?
            ORDER BY mk.semester, mk.kode
        ");
        $nilaiRows->execute([$mahasiswaId]);
        $nilaiList = $nilaiRows->fetchAll();

        // Buat objek Nilai dan hitung IPK (OOP)
        $nilaiObjs = array_map(fn($n) => Nilai::fromArray($n), $nilaiList);
        $ipk       = Nilai::hitungIPK($nilaiObjs);
        $predikat  = Nilai::getPredikat($ipk);

        // Polymorphism: cetakLaporan() dari interface CetakLaporan
        $laporanText = $mhsData->cetakLaporan();
    }
}

renderHeader('Cetak KHS', 'Kartu Hasil Studi Mahasiswa', 'khs');
?>

<!-- PILIH MAHASISWA -->
<div style="display:flex; gap:12px; margin-bottom:24px; flex-wrap:wrap; align-items:center;">
    <span style="font-size:0.85rem; color:var(--text-muted); font-weight:600;">Pilih Mahasiswa:</span>
    <?php foreach ($mahasiswaList as $m): ?>
    <a href="?mahasiswa_id=<?= $m['id'] ?>"
       class="btn btn-sm <?= $m['id']===$mahasiswaId?'btn-primary':'btn-secondary' ?>"
       id="btnPilihMhs_<?= $m['id'] ?>">
        <?= htmlspecialchars($m['nim']) ?> — <?= htmlspecialchars($m['nama']) ?>
    </a>
    <?php endforeach; ?>
</div>

<?php if ($mhsData && $nilaiList): ?>

<!-- PRINT BUTTON -->
<div style="display:flex; gap:12px; margin-bottom:20px; flex-wrap:wrap;">
    <button onclick="window.print()" class="btn btn-primary" id="btnPrint">🖨️ Cetak / Print</button>
    <a href="/siakad/pages/ipk.php?id=<?= $mahasiswaId ?>" class="btn btn-secondary" id="btnLihatIPK">📊 Lihat Detail IPK</a>
</div>

<!-- KHS DOCUMENT -->
<div class="khs-container" id="khsDocument">

    <!-- HEADER KHS -->
    <div class="khs-header">
        <div class="khs-logo-area">🎓</div>
        <div class="khs-info">
            <h2>KARTU HASIL STUDI (KHS)</h2>
            <p>Kampus Bisnis Digital Indonesia</p>
            <p>Jl. Akademika No. 1, Indonesia</p>
            <div class="khs-period">Tahun Akademik 2025/2026 · Semester Ganjil</div>
        </div>
    </div>

    <!-- INFO MAHASISWA -->
    <div class="khs-student-info">
        <div class="info-item">
            <span class="info-label">Nama</span>
            <span class="info-value"><?= htmlspecialchars($mhsData->getNama()) ?></span>
        </div>
        <div class="info-item">
            <span class="info-label">Prodi</span>
            <span class="info-value"><?= htmlspecialchars($mhsData->getProdi()) ?></span>
        </div>
        <div class="info-item">
            <span class="info-label">NIM</span>
            <span class="info-value"><?= htmlspecialchars($mhsData->getNim()) ?></span>
        </div>
        <div class="info-item">
            <span class="info-label">Semester</span>
            <span class="info-value"><?= $mhsData->getSemester() ?></span>
        </div>
        <div class="info-item">
            <span class="info-label">Email</span>
            <span class="info-value"><?= htmlspecialchars($mhsData->getEmail()) ?></span>
        </div>
        <div class="info-item">
            <span class="info-label">Angkatan</span>
            <span class="info-value"><?= htmlspecialchars($mhsData->getAngkatan()) ?></span>
        </div>
    </div>

    <!-- TABEL NILAI -->
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Kode</th>
                    <th>Nama Mata Kuliah</th>
                    <th>Dosen</th>
                    <th>SKS</th>
                    <th>Nilai</th>
                    <th>Huruf</th>
                    <th>Bobot</th>
                    <th>Mutu (SKS×Bobot)</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $totalSks = 0; $totalMutu = 0;
                foreach ($nilaiList as $i => $nv):
                    $mutu = round($nv['bobot_nilai'] * $nv['sks'], 2);
                    $totalSks  += $nv['sks'];
                    $totalMutu += $mutu;
                    $huruf = $nv['nilai_huruf'];
                    $cls = strpos($huruf,'A')===0 ? 'badge-a' : (strpos($huruf,'B')===0 ? 'badge-b' : (strpos($huruf,'C')===0 ? 'badge-c' : (strpos($huruf,'D')===0 ? 'badge-d' : 'badge-e')));
                ?>
                <tr>
                    <td style="color:var(--text-muted);"><?= $i+1 ?></td>
                    <td><span class="badge badge-info"><?= htmlspecialchars($nv['kode']) ?></span></td>
                    <td style="font-weight:500; color:var(--text-primary);"><?= htmlspecialchars($nv['mk_nama']) ?></td>
                    <td style="font-size:0.8rem; color:var(--text-muted);"><?= htmlspecialchars($nv['dosen_nama'] ?? '—') ?></td>
                    <td style="text-align:center; font-weight:600;"><?= $nv['sks'] ?></td>
                    <td style="text-align:center; font-weight:700; color:var(--text-primary);"><?= $nv['nilai_angka'] ?></td>
                    <td style="text-align:center;"><span class="badge <?= $cls ?>"><?= $huruf ?></span></td>
                    <td style="text-align:center;"><?= $nv['bobot_nilai'] ?></td>
                    <td style="text-align:center; font-weight:700; color:var(--primary-light);"><?= $mutu ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr style="background:rgba(79,70,229,0.1); border-top:2px solid rgba(79,70,229,0.3);">
                    <td colspan="4" style="padding:14px 16px; font-weight:700; color:var(--text-primary);">TOTAL</td>
                    <td style="text-align:center; font-weight:800; color:var(--text-primary); font-size:1rem;"><?= $totalSks ?></td>
                    <td></td><td></td><td></td>
                    <td style="text-align:center; font-weight:800; color:var(--primary-light); font-size:1rem;"><?= round($totalMutu,2) ?></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <!-- IPK SUMMARY -->
    <div class="khs-summary" style="margin-top:20px;">
        <div class="khs-summary-item">
            <div class="sum-val"><?= $totalSks ?></div>
            <div class="sum-label">Total SKS</div>
        </div>
        <div class="khs-summary-item" style="border-color:rgba(79,70,229,0.3);">
            <div class="sum-val gradient-text"><?= number_format($ipk, 2) ?></div>
            <div class="sum-label">IPK Semester</div>
        </div>
        <div class="khs-summary-item">
            <div class="sum-val" style="font-size:1rem; color:var(--success);"><?= htmlspecialchars($predikat) ?></div>
            <div class="sum-label">Predikat</div>
        </div>
    </div>

    <!-- RUMUS IPK -->
    <div style="margin-top:20px; background:var(--bg-glass); border:1px solid rgba(79,70,229,0.2); border-radius:var(--radius-sm); padding:16px;">
        <div style="font-size:0.78rem; color:var(--text-muted); margin-bottom:8px; font-weight:600;">RUMUS PERHITUNGAN IPK:</div>
        <div style="text-align:center; font-size:0.95rem; color:var(--text-primary);">
            IPK = Σ(Bobot × SKS) ÷ Σ SKS = <?= round($totalMutu,2) ?> ÷ <?= $totalSks ?> =
            <strong style="color:var(--primary-light); font-size:1.1rem;"> <?= number_format($ipk,2) ?></strong>
        </div>
    </div>

    <!-- TANDA TANGAN -->
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:40px; margin-top:32px; padding-top:20px; border-top:1px solid var(--border);">
        <div style="text-align:center;">
            <div style="font-size:0.82rem; color:var(--text-muted); margin-bottom:60px;">Mengetahui,<br>Mahasiswa</div>
            <div style="border-top:1px solid var(--border); padding-top:8px; font-size:0.82rem; color:var(--text-primary); font-weight:600;">
                <?= htmlspecialchars($mhsData->getNama()) ?>
            </div>
            <div style="font-size:0.75rem; color:var(--text-muted);">NIM: <?= htmlspecialchars($mhsData->getNim()) ?></div>
        </div>
        <div style="text-align:center;">
            <div style="font-size:0.82rem; color:var(--text-muted); margin-bottom:60px;">Dosen Wali,</div>
            <div style="border-top:1px solid var(--border); padding-top:8px; font-size:0.82rem; color:var(--text-primary); font-weight:600;">
                Eka Yuniar, S.Kom., MMSI
            </div>
            <div style="font-size:0.75rem; color:var(--text-muted);">NIP: 198501012010011001</div>
        </div>
    </div>

    <!-- OOP BADGE (untuk keperluan akademik) -->
    <div style="margin-top:20px; text-align:center; padding:10px; border-top:1px dashed var(--border);">
        <div style="font-size:0.7rem; color:var(--text-muted);">
            📌 Dokumen ini digenerate oleh <strong>SIAKAD Mini PHP OOP</strong> |
            Polymorphism: <em>Mahasiswa::cetakLaporan()</em> → CetakLaporan Interface |
            Dicetak: <?= date('d F Y, H:i') ?> WIB
        </div>
    </div>
</div>

<?php elseif ($mahasiswaId && (!$mhsData || !$nilaiList)): ?>
<div class="card">
    <div class="empty-state">
        <div class="empty-icon">🖨️</div>
        <h3>Belum ada nilai</h3>
        <p>Mahasiswa ini belum memiliki nilai yang diinput. <a href="/siakad/pages/nilai.php?mahasiswa_id=<?= $mahasiswaId ?>" style="color:var(--primary-light);">Input nilai sekarang</a></p>
    </div>
</div>

<?php else: ?>
<div class="card">
    <div class="empty-state">
        <div class="empty-icon">🖨️</div>
        <h3>Pilih Mahasiswa</h3>
        <p>Pilih mahasiswa di atas untuk menampilkan dan mencetak KHS.</p>
    </div>
</div>
<?php endif; ?>

<?php renderFooter(); ?>
