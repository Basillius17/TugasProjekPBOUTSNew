<?php
/**
 * SIAKAD MINI - INPUT NILAI
 * Input nilai mahasiswa per mata kuliah
 * Menggunakan Class Nilai (OOP) untuk konversi otomatis
 */
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/layout.php';
require_once __DIR__ . '/../classes/Nilai.php';

$db = Database::getInstance();
$msg = ''; $msgType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'input') {
        $mahasiswaId  = $_POST['mahasiswa_id'];
        $mataKuliahId = $_POST['mata_kuliah_id'];
        $nilaiAngka   = (float)$_POST['nilai_angka'];
        $semester     = trim($_POST['semester']);

        // Ambil SKS dari mata kuliah
        $mkRow = $db->prepare("SELECT sks FROM mata_kuliah WHERE id=?");
        $mkRow->execute([$mataKuliahId]);
        $sks = (int)($mkRow->fetchColumn() ?: 3);

        // Buat objek Nilai (OOP) - konversi otomatis
        $nilai = new Nilai($mahasiswaId, $mataKuliahId, $nilaiAngka, $sks, $semester);

        try {
            $stmt = $db->prepare("
                INSERT INTO nilai (id,mahasiswa_id,mata_kuliah_id,nilai_angka,nilai_huruf,bobot_nilai,sks,semester)
                VALUES (?,?,?,?,?,?,?,?)
                ON CONFLICT(mahasiswa_id, mata_kuliah_id)
                DO UPDATE SET nilai_angka=excluded.nilai_angka,
                              nilai_huruf=excluded.nilai_huruf,
                              bobot_nilai=excluded.bobot_nilai,
                              semester=excluded.semester
            ");
            $stmt->execute([
                $nilai->getId(), $nilai->getMahasiswaId(), $nilai->getMataKuliahId(),
                $nilai->getNilaiAngka(), $nilai->getNilaiHuruf(), $nilai->getBobotNilai(),
                $nilai->getSks(), $nilai->getSemester()
            ]);
            $msg = "✅ Nilai <strong>{$nilai->getNilaiHuruf()}</strong> (bobot {$nilai->getBobotNilai()}) berhasil disimpan!";
        } catch (PDOException $e) {
            $msg = "Gagal: " . $e->getMessage();
            $msgType = 'danger';
        }
    }

    if ($action === 'hapus') {
        $db->prepare("DELETE FROM nilai WHERE id=?")->execute([$_POST['id']]);
        $msg = "Nilai berhasil dihapus.";
    }

    if ($action === 'edit') {
        $editId       = $_POST['edit_id'];
        $nilaiAngka   = (float)$_POST['edit_nilai_angka'];
        $semester     = trim($_POST['edit_semester']);

        // Ambil SKS dari nilai yg ada
        $skRow = $db->prepare("SELECT sks, mata_kuliah_id, mahasiswa_id FROM nilai WHERE id=?");
        $skRow->execute([$editId]);
        $existing = $skRow->fetch();
        $sks = (int)($existing['sks'] ?? 3);

        // Pakai OOP Nilai untuk konversi ulang
        $nilaiObj = new Nilai(
            $existing['mahasiswa_id'],
            $existing['mata_kuliah_id'],
            $nilaiAngka,
            $sks,
            $semester
        );

        try {
            $db->prepare("
                UPDATE nilai
                SET nilai_angka=?, nilai_huruf=?, bobot_nilai=?, semester=?
                WHERE id=?
            ")->execute([
                $nilaiObj->getNilaiAngka(),
                $nilaiObj->getNilaiHuruf(),
                $nilaiObj->getBobotNilai(),
                $nilaiObj->getSemester(),
                $editId
            ]);
            $msg = "✅ Nilai berhasil diupdate menjadi <strong>{$nilaiObj->getNilaiHuruf()}</strong> (bobot {$nilaiObj->getBobotNilai()})";
        } catch (PDOException $e) {
            $msg = "Gagal update: " . $e->getMessage();
            $msgType = 'danger';
        }
    }
}

$mahasiswaList = $db->query("SELECT id, nim, nama FROM mahasiswa ORDER BY nim")->fetchAll();
$mkList        = $db->query("SELECT id, kode, nama, sks FROM mata_kuliah ORDER BY semester,kode")->fetchAll();

// Filter by mahasiswa
$filterMhs = $_GET['mahasiswa_id'] ?? '';
$nilaiSql  = "
    SELECT n.*, m.nama AS mhs_nama, m.nim, mk.nama AS mk_nama, mk.kode
    FROM nilai n
    JOIN mahasiswa m  ON m.id  = n.mahasiswa_id
    JOIN mata_kuliah mk ON mk.id = n.mata_kuliah_id
";
if ($filterMhs) $nilaiSql .= " WHERE n.mahasiswa_id = ?";
$nilaiSql .= " ORDER BY m.nim, mk.kode";

$nilaiStmt = $db->prepare($nilaiSql);
if ($filterMhs) $nilaiStmt->execute([$filterMhs]);
else $nilaiStmt->execute();
$nilaiList = $nilaiStmt->fetchAll();

// Tabel konversi
$konversi = Nilai::getKonversi();

renderHeader('Input Nilai', 'Masukkan nilai ujian mahasiswa', 'nilai');
?>

<?php if ($msg): ?>
<div class="alert alert-<?= $msgType ?>" id="alertMsg">
    <?= $msg ?>
</div>
<?php endif; ?>

<!-- ============================================================
     SECTION 1: FORM INPUT + TABEL KONVERSI (side by side)
     ============================================================ -->
<div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px; margin-bottom:24px; align-items:start;">

    <!-- FORM INPUT NILAI -->
    <div class="card" id="cardFormNilai">
        <div class="card-header">
            <div class="card-title">
                <div class="icon-bg" style="background:rgba(245,158,11,0.15); color:var(--accent);">✏️</div>
                Input Nilai
            </div>
        </div>

        <form method="post" id="formNilai">
            <input type="hidden" name="action" value="input">

            <div class="form-group">
                <label class="form-label">Mahasiswa *</label>
                <select name="mahasiswa_id" class="form-control" required id="selectMahasiswa">
                    <option value="">-- Pilih Mahasiswa --</option>
                    <?php foreach ($mahasiswaList as $m): ?>
                    <option value="<?= $m['id'] ?>" <?= $m['id']===$filterMhs?'selected':'' ?>>
                        [<?= htmlspecialchars($m['nim']) ?>] <?= htmlspecialchars($m['nama']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Mata Kuliah *</label>
                <select name="mata_kuliah_id" class="form-control" required id="selectMataKuliah">
                    <option value="">-- Pilih Mata Kuliah --</option>
                    <?php foreach ($mkList as $mk): ?>
                    <option value="<?= $mk['id'] ?>" data-sks="<?= $mk['sks'] ?>">
                        [<?= htmlspecialchars($mk['kode']) ?>] <?= htmlspecialchars($mk['nama']) ?> (<?= $mk['sks'] ?> SKS)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Semester</label>
                <input type="text" name="semester" class="form-control"
                       placeholder="Ganjil 2025/2026" value="Ganjil 2025/2026" required id="inputSemesterNilai">
            </div>

            <div class="form-group">
                <label class="form-label">Nilai Angka (0–100) *</label>
                <input type="number" name="nilai_angka" class="form-control"
                       min="0" max="100" step="0.5" placeholder="Contoh: 85" required
                       id="nilaiAngkaInput" oninput="previewNilai(this.value)">
            </div>

            <!-- PREVIEW KONVERSI REAL-TIME -->
            <div id="nilaiPreview" style="display:none; margin-bottom:16px;">
                <div style="background:linear-gradient(135deg,rgba(79,70,229,0.1),rgba(6,182,212,0.08));
                            border:1px solid rgba(79,70,229,0.25); border-radius:var(--radius-sm);
                            padding:16px; text-align:center;">
                    <div style="font-size:0.7rem; color:var(--text-muted); font-weight:600;
                                text-transform:uppercase; letter-spacing:1px; margin-bottom:12px;">
                        ⚡ Preview Konversi
                    </div>
                    <div style="display:flex; justify-content:center; gap:0; align-items:stretch;">
                        <!-- Huruf -->
                        <div style="flex:1; padding:10px 8px; background:rgba(79,70,229,0.1);
                                    border-radius:8px 0 0 8px; border:1px solid rgba(79,70,229,0.2);">
                            <div id="prevHuruf" style="font-size:2.2rem; font-weight:800; color:var(--primary-light); line-height:1;">A</div>
                            <div style="font-size:0.68rem; color:var(--text-muted); margin-top:4px;">HURUF</div>
                        </div>
                        <!-- Bobot -->
                        <div style="flex:1; padding:10px 8px; background:rgba(6,182,212,0.1);
                                    border-top:1px solid rgba(6,182,212,0.2); border-bottom:1px solid rgba(6,182,212,0.2);">
                            <div id="prevBobot" style="font-size:2.2rem; font-weight:800; color:var(--secondary); line-height:1;">4.0</div>
                            <div style="font-size:0.68rem; color:var(--text-muted); margin-top:4px;">BOBOT</div>
                        </div>
                        <!-- Mutu -->
                        <div style="flex:1; padding:10px 8px; background:rgba(245,158,11,0.1);
                                    border-radius:0 8px 8px 0; border:1px solid rgba(245,158,11,0.2);">
                            <div id="prevMutu" style="font-size:2.2rem; font-weight:800; color:var(--accent); line-height:1;">12</div>
                            <div style="font-size:0.68rem; color:var(--text-muted); margin-top:4px;">MUTU</div>
                        </div>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%; padding:13px;" id="btnSimpanNilai">
                💾 Simpan Nilai
            </button>
        </form>
    </div>

    <!-- TABEL KONVERSI NILAI LENGKAP -->
    <div class="card" id="cardKonversi">
        <div class="card-header">
            <div class="card-title">
                <div class="icon-bg" style="background:rgba(6,182,212,0.15); color:var(--secondary);">📊</div>
                Tabel Konversi Nilai
            </div>
            <span class="badge badge-info">Standar Akademik Indonesia</span>
        </div>

        <!-- Info penjelasan -->
        <div style="background:rgba(79,70,229,0.08); border:1px solid rgba(79,70,229,0.15);
                    border-radius:var(--radius-sm); padding:12px 14px; margin-bottom:16px;
                    font-size:0.78rem; color:var(--text-secondary); line-height:1.6;">
            📌 <strong style="color:var(--primary-light);">Rumus:</strong>
            Mutu = Bobot × SKS &nbsp;|&nbsp;
            IPK = Σ(Bobot × SKS) ÷ Σ SKS
        </div>

        <div class="table-wrapper">
            <table id="tabelKonversi">
                <thead>
                    <tr>
                        <th style="text-align:center; width:50px;">No</th>
                        <th>Rentang Nilai</th>
                        <th style="text-align:center;">Nilai Huruf</th>
                        <th style="text-align:center;">Bobot</th>
                        <th>Predikat</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $predikatMap = [
                        'A'  => ['label' => 'Istimewa',        'color' => '#6ee7b7', 'bg' => 'rgba(16,185,129,0.08)'],
                        'A-' => ['label' => 'Sangat Baik',     'color' => '#6ee7b7', 'bg' => 'rgba(16,185,129,0.06)'],
                        'B+' => ['label' => 'Lebih Dari Baik', 'color' => '#818cf8', 'bg' => 'rgba(79,70,229,0.08)'],
                        'B'  => ['label' => 'Baik',            'color' => '#818cf8', 'bg' => 'rgba(79,70,229,0.06)'],
                        'B-' => ['label' => 'Cukup Baik',      'color' => '#818cf8', 'bg' => 'rgba(79,70,229,0.04)'],
                        'C+' => ['label' => 'Lebih Dari Cukup','color' => '#fcd34d', 'bg' => 'rgba(245,158,11,0.08)'],
                        'C'  => ['label' => 'Cukup',           'color' => '#fcd34d', 'bg' => 'rgba(245,158,11,0.06)'],
                        'C-' => ['label' => 'Kurang Cukup',    'color' => '#fcd34d', 'bg' => 'rgba(245,158,11,0.04)'],
                        'D'  => ['label' => 'Kurang',          'color' => '#fca5a5', 'bg' => 'rgba(239,68,68,0.08)'],
                        'E'  => ['label' => 'Tidak Lulus',     'color' => '#f87171', 'bg' => 'rgba(239,68,68,0.12)'],
                    ];
                    foreach ($konversi as $i => $k):
                        $huruf = $k['huruf'];
                        $cls   = strpos($huruf,'A')===0 ? 'badge-a' : (strpos($huruf,'B')===0 ? 'badge-b' : (strpos($huruf,'C')===0 ? 'badge-c' : (strpos($huruf,'D')===0 ? 'badge-d' : 'badge-e')));
                        $info  = $predikatMap[$huruf] ?? ['label'=>'','color'=>'#94a3b8','bg'=>'transparent'];
                    ?>
                    <tr id="konversiRow_<?= $huruf ?>" style="background:<?= $info['bg'] ?>">
                        <td style="text-align:center; color:var(--text-muted); font-weight:600;"><?= $i+1 ?></td>
                        <td>
                            <span style="font-size:0.95rem; font-weight:700; color:var(--text-primary);">
                                <?= $k['min'] ?> – <?= $k['max'] ?>
                            </span>
                        </td>
                        <td style="text-align:center;">
                            <span class="badge <?= $cls ?>" style="font-size:0.82rem; padding:4px 12px;">
                                <?= $huruf ?>
                            </span>
                        </td>
                        <td style="text-align:center;">
                            <span style="font-size:1.05rem; font-weight:800; color:<?= $info['color'] ?>;">
                                <?= number_format($k['bobot'],1) ?>
                            </span>
                        </td>
                        <td style="font-size:0.8rem; color:<?= $info['color'] ?>; font-weight:500;">
                            <?= $info['label'] ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Keterangan lulus -->
        <div style="margin-top:14px; display:flex; gap:10px; flex-wrap:wrap;">
            <div style="flex:1; background:rgba(16,185,129,0.1); border:1px solid rgba(16,185,129,0.25);
                        border-radius:8px; padding:10px 14px; font-size:0.78rem;">
                <span style="color:var(--success); font-weight:700;">✅ LULUS:</span>
                <span style="color:var(--text-secondary);"> Nilai A s.d. D (Angka ≥ 40)</span>
            </div>
            <div style="flex:1; background:rgba(239,68,68,0.1); border:1px solid rgba(239,68,68,0.25);
                        border-radius:8px; padding:10px 14px; font-size:0.78rem;">
                <span style="color:var(--danger); font-weight:700;">❌ TIDAK LULUS:</span>
                <span style="color:var(--text-secondary);"> Nilai E (Angka 0–39)</span>
            </div>
        </div>
    </div>
</div>

<!-- ============================================================
     SECTION 2: REKAP NILAI (full-width)
     ============================================================ -->
<div>
    <!-- Header rekap -->
    <div style="display:flex; justify-content:space-between; align-items:center;
                margin-bottom:14px; flex-wrap:wrap; gap:10px;">
        <div style="display:flex; align-items:center; gap:12px;">
            <div style="font-size:1rem; font-weight:700; color:var(--text-primary);">
                📋 Rekap Nilai
            </div>
            <?php if ($filterMhs):
                $fn = $db->prepare("SELECT nama FROM mahasiswa WHERE id=?");
                $fn->execute([$filterMhs]);
            ?>
            <span style="background:rgba(79,70,229,0.15); border:1px solid rgba(79,70,229,0.3);
                          color:var(--primary-light); padding:3px 12px; border-radius:20px; font-size:0.8rem; font-weight:600;">
                👤 <?= htmlspecialchars($fn->fetchColumn()) ?>
            </span>
            <?php endif; ?>
            <span style="color:var(--text-muted); font-size:0.82rem;">
                (<?= count($nilaiList) ?> data)
            </span>
        </div>

        <!-- Filter mahasiswa -->
        <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
            <span style="font-size:0.78rem; color:var(--text-muted);">Filter:</span>
            <?php foreach ($mahasiswaList as $m): ?>
            <a href="?mahasiswa_id=<?= $m['id'] ?>"
               class="btn btn-sm <?= $m['id']===$filterMhs?'btn-primary':'btn-secondary' ?>"
               id="filterMhs_<?= $m['id'] ?>">
                <?= htmlspecialchars($m['nim']) ?>
            </a>
            <?php endforeach; ?>
            <?php if ($filterMhs): ?>
            <a href="?" class="btn btn-sm btn-secondary" id="filterSemua">Semua</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="card card-table" id="cardRekapNilai">
        <?php if ($nilaiList): ?>
        <div class="table-wrapper">
            <table id="tabelRekapNilai">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Mahasiswa</th>
                        <th>Mata Kuliah</th>
                        <th style="text-align:center;">Angka</th>
                        <th style="text-align:center;">Huruf</th>
                        <th style="text-align:center;">Bobot</th>
                        <th style="text-align:center;">SKS</th>
                        <th style="text-align:center;">Mutu<br><span style="font-size:0.65rem;font-weight:400;">(SKS×Bobot)</span></th>
                        <th>Semester</th>
                        <th style="text-align:center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($nilaiList as $i => $row):
                        $huruf = $row['nilai_huruf'];
                        $cls = strpos($huruf,'A')===0 ? 'badge-a' : (strpos($huruf,'B')===0 ? 'badge-b' : (strpos($huruf,'C')===0 ? 'badge-c' : (strpos($huruf,'D')===0 ? 'badge-d' : 'badge-e')));
                        $mutu = round($row['bobot_nilai'] * $row['sks'], 2);
                        $lulus = ($row['bobot_nilai'] >= 1.0);
                    ?>
                    <tr>
                        <td style="color:var(--text-muted); text-align:center;"><?= $i+1 ?></td>
                        <td>
                            <div style="font-weight:600; font-size:0.85rem; color:var(--text-primary);"><?= htmlspecialchars($row['mhs_nama']) ?></div>
                            <div style="font-size:0.72rem; color:var(--text-muted);"><?= $row['nim'] ?></div>
                        </td>
                        <td>
                            <div style="font-size:0.85rem; color:var(--text-primary);"><?= htmlspecialchars($row['mk_nama']) ?></div>
                            <span class="badge badge-info" style="font-size:0.65rem;"><?= $row['kode'] ?></span>
                        </td>
                        <td style="text-align:center; font-weight:700; font-size:1rem; color:var(--text-primary);"><?= $row['nilai_angka'] ?></td>
                        <td style="text-align:center;"><span class="badge <?= $cls ?>"><?= $huruf ?></span></td>
                        <td style="text-align:center; font-weight:600; color:var(--text-secondary);"><?= $row['bobot_nilai'] ?></td>
                        <td style="text-align:center; font-weight:600;"><?= $row['sks'] ?></td>
                        <td style="text-align:center; font-weight:700; color:var(--primary-light);"><?= $mutu ?></td>
                        <td style="font-size:0.78rem; color:var(--text-muted);"><?= htmlspecialchars($row['semester']) ?></td>
                        <td style="text-align:center;">
                            <div class="action-buttons" style="justify-content:center;">
                                <!-- Tombol Edit -->
                                <button class="btn btn-info btn-sm" type="button"
                                        id="btnEditNilai_<?= $row['id'] ?>"
                                        onclick="openEditModal(
                                            '<?= $row['id'] ?>',
                                            '<?= addslashes($row['mhs_nama']) ?>',
                                            '<?= addslashes($row['mk_nama']) ?>',
                                            '<?= $row['kode'] ?>',
                                            <?= $row['nilai_angka'] ?>,
                                            '<?= addslashes($row['semester']) ?>',
                                            <?= $row['sks'] ?>
                                        )"
                                        title="Edit Nilai">✏️</button>
                                <!-- Tombol Hapus -->
                                <form method="post" onsubmit="return confirm('Hapus nilai ini?');" style="display:inline;">
                                    <input type="hidden" name="action" value="hapus">
                                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                    <button class="btn btn-danger btn-sm" type="submit" id="btnHapusNilai_<?= $row['id'] ?>">🗑️</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr style="background:rgba(79,70,229,0.08); border-top:2px solid rgba(79,70,229,0.25);">
                        <td colspan="7" style="padding:12px 16px; font-weight:700; color:var(--text-muted); font-size:0.82rem;">TOTAL</td>
                        <td style="text-align:center; font-weight:800; color:var(--primary-light); font-size:1rem; padding:12px 16px;">
                            <?= array_sum(array_map(fn($r) => round($r['bobot_nilai'] * $r['sks'], 2), $nilaiList)) ?>
                        </td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <div class="empty-icon">✏️</div>
            <h3>Belum ada data nilai</h3>
            <p>Gunakan form di atas untuk menginput nilai mahasiswa.</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- ============================================================
     MODAL EDIT NILAI
     ============================================================ -->
<div class="modal-overlay" id="modalEditNilai">
    <div class="modal" style="max-width:480px;">
        <div class="modal-header">
            <div class="modal-title">
                <div class="icon-bg" style="background:rgba(6,182,212,0.15); color:var(--secondary); width:32px; height:32px;">✏️</div>
                Edit Nilai
            </div>
            <button class="modal-close" onclick="closeEditModal()" id="btnCloseEditModal">✕</button>
        </div>

        <form method="post" id="formEditNilai">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="edit_id" id="editId">

            <div class="modal-body">
                <!-- Info Mhs & MK (read-only) -->
                <div style="background:var(--bg-glass); border:1px solid var(--border);
                            border-radius:var(--radius-sm); padding:12px 14px; margin-bottom:16px;">
                    <div style="display:flex; gap:12px; align-items:start;">
                        <div style="flex:1;">
                            <div style="font-size:0.7rem; color:var(--text-muted); font-weight:600;
                                        text-transform:uppercase; letter-spacing:0.8px;">Mahasiswa</div>
                            <div id="editInfoMhs" style="font-size:0.9rem; font-weight:600;
                                                        color:var(--text-primary); margin-top:3px;">—</div>
                        </div>
                        <div style="flex:1;">
                            <div style="font-size:0.7rem; color:var(--text-muted); font-weight:600;
                                        text-transform:uppercase; letter-spacing:0.8px;">Mata Kuliah</div>
                            <div id="editInfoMk" style="font-size:0.9rem; font-weight:600;
                                                       color:var(--text-primary); margin-top:3px;">—</div>
                            <span id="editInfoKode" class="badge badge-info" style="font-size:0.65rem; margin-top:4px;"></span>
                        </div>
                    </div>
                </div>

                <!-- Input Nilai Angka -->
                <div class="form-group">
                    <label class="form-label">Nilai Angka (0–100) *</label>
                    <input type="number" name="edit_nilai_angka" class="form-control"
                           min="0" max="100" step="0.5" required
                           id="editNilaiAngka" oninput="previewEditNilai(this.value)">
                </div>

                <!-- Input Semester -->
                <div class="form-group">
                    <label class="form-label">Semester</label>
                    <input type="text" name="edit_semester" class="form-control"
                           id="editSemester" required>
                </div>

                <!-- Preview konversi di modal -->
                <div id="editPreview" style="display:none;">
                    <div style="background:linear-gradient(135deg,rgba(79,70,229,0.1),rgba(6,182,212,0.08));
                                border:1px solid rgba(79,70,229,0.25); border-radius:var(--radius-sm);
                                padding:14px; text-align:center; margin-top:4px;">
                        <div style="font-size:0.68rem; color:var(--text-muted); font-weight:600;
                                    text-transform:uppercase; letter-spacing:1px; margin-bottom:10px;">⚡ Preview Konversi</div>
                        <div style="display:flex; justify-content:center; gap:0; align-items:stretch;">
                            <div style="flex:1; padding:8px; background:rgba(79,70,229,0.1);
                                        border-radius:8px 0 0 8px; border:1px solid rgba(79,70,229,0.2);">
                                <div id="editPrevHuruf" style="font-size:1.8rem; font-weight:800; color:var(--primary-light); line-height:1;">A</div>
                                <div style="font-size:0.65rem; color:var(--text-muted); margin-top:3px;">HURUF</div>
                            </div>
                            <div style="flex:1; padding:8px; background:rgba(6,182,212,0.1);
                                        border-top:1px solid rgba(6,182,212,0.2); border-bottom:1px solid rgba(6,182,212,0.2);">
                                <div id="editPrevBobot" style="font-size:1.8rem; font-weight:800; color:var(--secondary); line-height:1;">4.0</div>
                                <div style="font-size:0.65rem; color:var(--text-muted); margin-top:3px;">BOBOT</div>
                            </div>
                            <div style="flex:1; padding:8px; background:rgba(245,158,11,0.1);
                                        border-radius:0 8px 8px 0; border:1px solid rgba(245,158,11,0.2);">
                                <div id="editPrevMutu" style="font-size:1.8rem; font-weight:800; color:var(--accent); line-height:1;">12</div>
                                <div style="font-size:0.65rem; color:var(--text-muted); margin-top:3px;">MUTU</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div><!-- end modal-body -->

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeEditModal()" id="btnBatalEdit">Batal</button>
                <button type="submit" class="btn btn-primary" id="btnSimpanEdit">💾 Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
const konversi = <?= json_encode($konversi) ?>;
const sksSelected = { val: 3 };

document.getElementById('selectMataKuliah')?.addEventListener('change', function() {
    const opt = this.options[this.selectedIndex];
    sksSelected.val = parseInt(opt.getAttribute('data-sks') || '3');
    const angka = document.getElementById('nilaiAngkaInput').value;
    if (angka) previewNilai(angka);
});

function previewNilai(val) {
    const angka = parseFloat(val);
    const preview = document.getElementById('nilaiPreview');
    if (isNaN(angka) || val === '') {
        preview.style.display = 'none';
        // Reset highlight tabel konversi
        document.querySelectorAll('#tabelKonversi tbody tr').forEach(r => r.style.outline = '');
        return;
    }

    // Reset semua highlight
    document.querySelectorAll('#tabelKonversi tbody tr').forEach(r => r.style.outline = '');

    for (const k of konversi) {
        if (angka >= k.min && angka <= k.max) {
            preview.style.display = 'block';
            document.getElementById('prevHuruf').textContent = k.huruf;
            document.getElementById('prevBobot').textContent = k.bobot.toFixed(1);
            const sks = sksSelected.val || 3;
            document.getElementById('prevMutu').textContent = (k.bobot * sks).toFixed(1);

            // Highlight baris yang aktif di tabel konversi
            const rowId = 'konversiRow_' + k.huruf.replace('+', '\\+').replace('-', '\\-');
            const activeRow = document.getElementById('konversiRow_' + k.huruf);
            if (activeRow) {
                activeRow.style.outline = '2px solid rgba(79,70,229,0.6)';
                activeRow.style.outlineOffset = '-2px';
                activeRow.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
            break;
        }
    }
}

// ===== MODAL EDIT NILAI =====
let editSksVal = 3;

function openEditModal(id, mhs, mk, kode, angka, semester, sks) {
    editSksVal = parseInt(sks) || 3;

    document.getElementById('editId').value          = id;
    document.getElementById('editInfoMhs').textContent = mhs;
    document.getElementById('editInfoMk').textContent  = mk;
    document.getElementById('editInfoKode').textContent = kode;
    document.getElementById('editNilaiAngka').value   = angka;
    document.getElementById('editSemester').value     = semester;

    // Trigger preview langsung
    previewEditNilai(angka);

    // Buka modal
    document.getElementById('modalEditNilai').classList.add('active');
    setTimeout(() => document.getElementById('editNilaiAngka').focus(), 200);
}

function closeEditModal() {
    document.getElementById('modalEditNilai').classList.remove('active');
    document.getElementById('editPreview').style.display = 'none';
}

// Tutup modal saat klik overlay
document.getElementById('modalEditNilai').addEventListener('click', function(e) {
    if (e.target === this) closeEditModal();
});

// Tutup modal dengan Escape
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeEditModal();
});

function previewEditNilai(val) {
    const angka = parseFloat(val);
    const preview = document.getElementById('editPreview');
    if (isNaN(angka) || val === '') {
        preview.style.display = 'none';
        return;
    }
    for (const k of konversi) {
        if (angka >= k.min && angka <= k.max) {
            preview.style.display = 'block';
            document.getElementById('editPrevHuruf').textContent = k.huruf;
            document.getElementById('editPrevBobot').textContent = k.bobot.toFixed(1);
            document.getElementById('editPrevMutu').textContent  = (k.bobot * editSksVal).toFixed(1);
            break;
        }
    }
}

// Auto-hide alert setelah 4 detik
const alertEl = document.getElementById('alertMsg');
if (alertEl) setTimeout(() => {
    alertEl.style.transition = 'opacity 0.5s';
    alertEl.style.opacity = '0';
    setTimeout(() => alertEl.remove(), 500);
}, 4000);
</script>

<?php renderFooter(); ?>
