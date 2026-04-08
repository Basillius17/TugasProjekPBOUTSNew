<?php
/**
 * SIAKAD MINI - HITUNG IPK
 * Menampilkan IPK semua mahasiswa & detail per mahasiswa
 * Menggunakan static method Nilai::hitungIPK() (OOP)
 */
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/layout.php';
require_once __DIR__ . '/../classes/Nilai.php';
require_once __DIR__ . '/../classes/Mahasiswa.php';

$db = Database::getInstance();

// Ambil semua mahasiswa dengan IPK
$mahasiswaRows = $db->query("SELECT * FROM mahasiswa ORDER BY nim")->fetchAll();

$mahasiswaIPKData = [];
foreach ($mahasiswaRows as $mhsRow) {
    // Buat objek Mahasiswa (OOP)
    $mhs = Mahasiswa::fromArray($mhsRow);

    // Ambil nilai mahasiswa
    $nilaiRows = $db->prepare("SELECT * FROM nilai WHERE mahasiswa_id = ?");
    $nilaiRows->execute([$mhsRow['id']]);
    $nilaiData = $nilaiRows->fetchAll();

    // Buat array objek Nilai (OOP)
    $nilaiObjs = array_map(fn($n) => Nilai::fromArray($n), $nilaiData);

    // Hitung IPK menggunakan static method OOP
    $ipk       = Nilai::hitungIPK($nilaiObjs);
    $predikat  = Nilai::getPredikat($ipk);
    $totalSks  = array_sum(array_map(fn($n) => $n->getSks(), $nilaiObjs));
    $totalMutu = round(array_sum(array_map(fn($n) => $n->getMutu(), $nilaiObjs)), 2);

    $mahasiswaIPKData[] = [
        'mahasiswa' => $mhs,
        'ipk'       => $ipk,
        'predikat'  => $predikat,
        'total_sks' => $totalSks,
        'total_mutu'=> $totalMutu,
        'jml_mk'    => count($nilaiObjs),
        'id'        => $mhsRow['id'],
    ];
}

// Sort by IPK desc
usort($mahasiswaIPKData, fn($a,$b) => $b['ipk'] <=> $a['ipk']);

// Detail mahasiswa tertentu
$detailId = $_GET['id'] ?? '';
$detailData = null;
if ($detailId) {
    foreach ($mahasiswaIPKData as $item) {
        if ($item['id'] === $detailId) { $detailData = $item; break; }
    }
    // Ambil detail nilai
    $detailNilai = $db->prepare("
        SELECT n.*, mk.kode, mk.nama AS mk_nama
        FROM nilai n JOIN mata_kuliah mk ON mk.id = n.mata_kuliah_id
        WHERE n.mahasiswa_id = ?
        ORDER BY mk.kode
    ");
    $detailNilai->execute([$detailId]);
    $detailNilaiRows = $detailNilai->fetchAll();
}

renderHeader('Hitung IPK', 'Indeks Prestasi Kumulatif Mahasiswa', 'ipk');
?>

<?php if ($detailData): ?>
<!-- DETAIL MAHASISWA -->
<div style="margin-bottom:16px;">
    <a href="/siakad/pages/ipk.php" class="btn btn-secondary btn-sm">← Kembali</a>
</div>

<div style="display:grid; grid-template-columns: 1fr 2fr; gap:20px; align-items:start;">
    <!-- IPK CARD -->
    <div>
        <div class="ipk-card" style="margin-bottom:16px;">
            <div class="ipk-label">NIM: <?= htmlspecialchars($detailData['mahasiswa']->getNim()) ?></div>
            <div class="ipk-value"><?= number_format($detailData['ipk'], 2) ?></div>
            <div style="font-size:0.9rem; color:var(--text-primary); font-weight:600;"><?= htmlspecialchars($detailData['mahasiswa']->getNama()) ?></div>
            <div class="ipk-predikat"><?= htmlspecialchars($detailData['predikat']) ?></div>
        </div>

        <div class="card">
            <?php
            $stats = [
                ['label'=>'Total SKS', 'value'=>$detailData['total_sks'], 'icon'=>'📚'],
                ['label'=>'Total Mutu', 'value'=>number_format($detailData['total_mutu'],2), 'icon'=>'⭐'],
                ['label'=>'Mata Kuliah', 'value'=>$detailData['jml_mk'], 'icon'=>'📖'],
                ['label'=>'Semester', 'value'=>$detailData['mahasiswa']->getSemester(), 'icon'=>'📅'],
            ];
            foreach ($stats as $s): ?>
            <div style="display:flex; align-items:center; justify-content:space-between; padding:10px 0; border-bottom:1px solid var(--border);">
                <span style="font-size:0.83rem; color:var(--text-muted);"><?= $s['icon'] ?> <?= $s['label'] ?></span>
                <span style="font-weight:700; color:var(--text-primary);"><?= $s['value'] ?></span>
            </div>
            <?php endforeach; ?>
            <div style="margin-top:16px;">
                <a href="/siakad/pages/khs.php?mahasiswa_id=<?= $detailId ?>" class="btn btn-primary" style="width:100%;" id="btnCetakKHSDetail">
                    🖨️ Cetak KHS
                </a>
            </div>
        </div>
    </div>

    <!-- DETAIL NILAI -->
    <div class="card">
        <div class="card-title" style="margin-bottom:18px;">
            <div class="icon-bg" style="background:rgba(245,158,11,0.15);color:var(--accent);">📊</div>
            Detail Nilai — <?= htmlspecialchars($detailData['mahasiswa']->getNama()) ?>
        </div>
        <?php if ($detailNilaiRows): ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Mata Kuliah</th>
                        <th>SKS</th>
                        <th>Nilai</th>
                        <th>Huruf</th>
                        <th>Bobot</th>
                        <th>Mutu</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $grandSks = 0; $grandMutu = 0;
                    foreach ($detailNilaiRows as $nv):
                        $mutu = round($nv['bobot_nilai'] * $nv['sks'], 2);
                        $grandSks += $nv['sks']; $grandMutu += $mutu;
                        $huruf = $nv['nilai_huruf'];
                        $cls = strpos($huruf,'A')===0 ? 'badge-a' : (strpos($huruf,'B')===0 ? 'badge-b' : (strpos($huruf,'C')===0 ? 'badge-c' : (strpos($huruf,'D')===0 ? 'badge-d' : 'badge-e')));
                    ?>
                    <tr>
                        <td><span class="badge badge-info"><?= htmlspecialchars($nv['kode']) ?></span></td>
                        <td style="color:var(--text-primary);"><?= htmlspecialchars($nv['mk_nama']) ?></td>
                        <td><?= $nv['sks'] ?></td>
                        <td style="font-weight:700;"><?= $nv['nilai_angka'] ?></td>
                        <td><span class="badge <?= $cls ?>"><?= $huruf ?></span></td>
                        <td><?= $nv['bobot_nilai'] ?></td>
                        <td style="font-weight:700; color:var(--primary-light);"><?= $mutu ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr style="background:rgba(79,70,229,0.08);">
                        <td colspan="2" style="font-weight:700; color:var(--text-primary); padding:12px 16px;">Total / IPK</td>
                        <td style="font-weight:700; color:var(--text-primary);"><?= $grandSks ?></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td style="font-weight:700; color:var(--primary-light);"><?= round($grandMutu,2) ?></td>
                    </tr>
                    <tr>
                        <td colspan="7" style="text-align:right; padding:14px 16px;">
                            <div style="display:inline-flex; align-items:center; gap:12px; background:var(--bg-glass); border:1px solid rgba(79,70,229,0.3); border-radius:var(--radius-sm); padding:10px 20px;">
                                <span style="font-size:0.82rem; color:var(--text-muted);">IPK =</span>
                                <span style="font-size:1rem; color:var(--text-muted);"><?= round($grandMutu,2) ?> ÷ <?= $grandSks ?> =</span>
                                <span style="font-size:1.4rem; font-weight:800; color:var(--primary-light);"><?= number_format($detailData['ipk'],2) ?></span>
                                <span class="badge badge-success"><?= htmlspecialchars($detailData['predikat']) ?></span>
                            </div>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <?php else: ?>
        <div class="empty-state"><div class="empty-icon">📊</div><p>Belum ada nilai untuk mahasiswa ini.</p></div>
        <?php endif; ?>
    </div>
</div>

<?php else: ?>
<!-- DAFTAR SEMUA IPK -->
<div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); margin-bottom:24px;">
    <?php
    $ipks = array_filter(array_column($mahasiswaIPKData,'ipk'), fn($v)=>$v>0);
    $avgIPK = count($ipks) ? round(array_sum($ipks)/count($ipks),2) : 0;
    $maxIPK = $ipks ? max($ipks) : 0;
    $cumlaude = count(array_filter($ipks, fn($v)=>$v>=3.51));
    ?>
    <div class="stat-card purple">
        <div class="stat-icon">📊</div>
        <div class="stat-info">
            <div class="stat-value"><?= $avgIPK ?></div>
            <div class="stat-label">Rata-rata IPK</div>
        </div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon">🏆</div>
        <div class="stat-info">
            <div class="stat-value"><?= $maxIPK ?></div>
            <div class="stat-label">IPK Tertinggi</div>
        </div>
    </div>
    <div class="stat-card amber">
        <div class="stat-icon">⭐</div>
        <div class="stat-info">
            <div class="stat-value"><?= $cumlaude ?></div>
            <div class="stat-label">Cumlaude (≥3.51)</div>
        </div>
    </div>
    <div class="stat-card cyan">
        <div class="stat-icon">🎓</div>
        <div class="stat-info">
            <div class="stat-value"><?= count($mahasiswaIPKData) ?></div>
            <div class="stat-label">Total Mahasiswa</div>
        </div>
    </div>
</div>

<div class="card card-table">
    <div class="card-title" style="margin-bottom:20px;">
        <div class="icon-bg" style="background:rgba(79,70,229,0.15);color:var(--primary-light);">📊</div>
        Rekap IPK Mahasiswa
    </div>
    <?php if ($mahasiswaIPKData): ?>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Rank</th>
                    <th>NIM</th>
                    <th>Nama</th>
                    <th>Prodi</th>
                    <th>Sem</th>
                    <th>MK Diambil</th>
                    <th>Total SKS</th>
                    <th>Total Mutu</th>
                    <th>IPK</th>
                    <th>Predikat</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($mahasiswaIPKData as $i => $item):
                    $mhs = $item['mahasiswa'];
                    $ipk = $item['ipk'];
                    $ipkColor = $ipk >= 3.51 ? '#6ee7b7' : ($ipk >= 3.0 ? 'var(--primary-light)' : ($ipk >= 2.0 ? '#fcd34d' : '#fca5a5'));
                    $ipkWidth = ($ipk / 4) * 100;
                ?>
                <tr>
                    <td>
                        <?php if ($i < 3 && $ipk > 0): ?>
                        <span style="font-size:1.1rem;"><?= ['🥇','🥈','🥉'][$i] ?></span>
                        <?php else: ?>
                        <span style="color:var(--text-muted);"><?= $i+1 ?></span>
                        <?php endif; ?>
                    </td>
                    <td><span class="badge badge-info"><?= htmlspecialchars($mhs->getNim()) ?></span></td>
                    <td style="font-weight:600; color:var(--text-primary);"><?= htmlspecialchars($mhs->getNama()) ?></td>
                    <td style="font-size:0.82rem;"><?= htmlspecialchars($mhs->getProdi()) ?></td>
                    <td><?= $mhs->getSemester() ?></td>
                    <td><?= $item['jml_mk'] ?></td>
                    <td><?= $item['total_sks'] ?></td>
                    <td><?= $item['total_mutu'] ?></td>
                    <td>
                        <div style="display:flex; align-items:center; gap:8px;">
                            <strong style="color:<?= $ipkColor ?>; font-size:1rem; white-space:nowrap;"><?= $ipk > 0 ? number_format($ipk,2) : '—' ?></strong>
                            <?php if ($ipk > 0): ?>
                            <div class="progress-bar" style="width:50px;">
                                <div class="progress-fill" style="width:<?= $ipkWidth ?>%; background:<?= $ipkColor ?>;"></div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td>
                        <?php if ($ipk > 0): ?>
                        <span class="badge <?= $ipk>=3.51?'badge-a':($ipk>=2.76?'badge-b':($ipk>=2.0?'badge-c':'badge-e')) ?>">
                            <?= $ipk >= 3.51 ? '⭐ Cumlaude' : htmlspecialchars($item['predikat']) ?>
                        </span>
                        <?php else: ?>
                        <span style="color:var(--text-muted); font-size:0.8rem;">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="?id=<?= $item['id'] ?>" class="btn btn-secondary btn-sm" id="btnDetailIPK_<?= $item['id'] ?>">📊 Detail</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div class="empty-state"><div class="empty-icon">📊</div><h3>Belum ada data</h3><p>Masukkan nilai terlebih dahulu.</p></div>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php renderFooter(); ?>
