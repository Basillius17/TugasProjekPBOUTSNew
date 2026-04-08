<?php
/**
 * SIAKAD MINI - MANAJEMEN MATA KULIAH
 * CRUD Mata Kuliah dengan relasi Dosen
 */
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/layout.php';
require_once __DIR__ . '/../classes/MataKuliah.php';

$db = Database::getInstance();
$msg = ''; $msgType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'tambah') {
        $id       = uniqid('mk');
        $kode     = strtoupper(trim($_POST['kode']));
        $nama     = trim($_POST['nama']);
        $sks      = (int)$_POST['sks'];
        $semester = trim($_POST['semester']);
        $dosenId  = trim($_POST['dosen_id']);

        // Ambil nama dosen
        $dosenNama = '';
        if ($dosenId) {
            $d = $db->prepare("SELECT nama FROM dosen WHERE id=?");
            $d->execute([$dosenId]);
            $dosenNama = $d->fetchColumn() ?: '';
        }

        // Buat objek MataKuliah (OOP)
        $mk = new MataKuliah($kode, $nama, $sks, $semester, $dosenId, $dosenNama, $id);

        try {
            $stmt = $db->prepare("INSERT INTO mata_kuliah (id,kode,nama,sks,semester,dosen_id,dosen_nama) VALUES (?,?,?,?,?,?,?)");
            $stmt->execute([$id, $mk->getKode(), $mk->getNama(), $mk->getSks(), $mk->getSemester(), $mk->getDosenId(), $mk->getDosenNama()]);
            $msg = "Mata kuliah {$mk->getNama()} berhasil ditambahkan.";
        } catch (PDOException $e) {
            $msg = "Gagal: " . ($e->getCode() == 23000 ? "Kode mata kuliah sudah ada." : $e->getMessage());
            $msgType = 'danger';
        }
    }

    if ($action === 'edit') {
        $id       = $_POST['id'];
        $nama     = trim($_POST['nama']);
        $sks      = (int)$_POST['sks'];
        $semester = trim($_POST['semester']);
        $dosenId  = trim($_POST['dosen_id']);
        $dosenNama = '';
        if ($dosenId) {
            $d = $db->prepare("SELECT nama FROM dosen WHERE id=?");
            $d->execute([$dosenId]);
            $dosenNama = $d->fetchColumn() ?: '';
        }
        $db->prepare("UPDATE mata_kuliah SET nama=?,sks=?,semester=?,dosen_id=?,dosen_nama=? WHERE id=?")
           ->execute([$nama,$sks,$semester,$dosenId,$dosenNama,$id]);
        $msg = "Mata kuliah berhasil diperbarui.";
    }

    if ($action === 'hapus') {
        $db->prepare("DELETE FROM mata_kuliah WHERE id=?")->execute([$_POST['id']]);
        $msg = "Mata kuliah berhasil dihapus.";
    }
}

$mkList    = $db->query("SELECT mk.*, d.nama as dosen_detail FROM mata_kuliah mk LEFT JOIN dosen d ON d.id=mk.dosen_id ORDER BY mk.semester, mk.kode")->fetchAll();
$dosenList = $db->query("SELECT id, nama FROM dosen ORDER BY nama")->fetchAll();

renderHeader('Manajemen Mata Kuliah', 'Data mata kuliah yang tersedia', 'matakuliah');
?>

<?php if ($msg): renderAlert($msg, $msgType); endif; ?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; flex-wrap:wrap; gap:12px;">
    <div style="display:flex; gap:12px; flex-wrap:wrap;">
        <?php
        $semList = $db->query("SELECT DISTINCT semester FROM mata_kuliah ORDER BY semester")->fetchAll(PDO::FETCH_COLUMN);
        foreach (['' => 'Semua'] + array_combine($semList, $semList) as $val => $label): ?>
        <a href="?semester=<?= urlencode($val) ?>"
           class="btn btn-sm <?= ($_GET['semester']??'') === $val ? 'btn-primary' : 'btn-secondary' ?>">
            <?= $label === 'Semua' ? '📚 Semua' : "Sem $label" ?>
        </a>
        <?php endforeach; ?>
    </div>
    <button class="btn btn-primary" onclick="openModal('modalTambah')" id="btnTambahMK">
        ➕ Tambah Mata Kuliah
    </button>
</div>

<div class="card card-table">
    <div class="card-header">
        <div class="card-title">
            <div class="icon-bg" style="background:rgba(6,182,212,0.15); color:var(--secondary);">📚</div>
            Daftar Mata Kuliah
            <span class="badge badge-info"><?= count($mkList) ?> data</span>
        </div>
    </div>

    <?php
    $filtered = $_GET['semester'] ?? '';
    $display  = $filtered ? array_filter($mkList, fn($r) => $r['semester'] == $filtered) : $mkList;
    ?>

    <?php if ($display): ?>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Kode</th>
                    <th>Nama Mata Kuliah</th>
                    <th>SKS</th>
                    <th>Semester</th>
                    <th>Dosen Pengampu</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (array_values($display) as $i => $row): ?>
                <?php $mk = MataKuliah::fromArray($row); ?>
                <tr>
                    <td style="color:var(--text-muted);"><?= $i+1 ?></td>
                    <td><span class="badge badge-info"><?= htmlspecialchars($mk->getKode()) ?></span></td>
                    <td>
                        <div style="font-weight:600; color:var(--text-primary);"><?= htmlspecialchars($mk->getNama()) ?></div>
                        <div style="font-size:0.72rem; color:var(--text-muted);"><?= $mk ?></div>
                    </td>
                    <td>
                        <div style="display:flex; align-items:center; gap:6px;">
                            <span style="font-weight:700; color:var(--text-primary);"><?= $mk->getSks() ?></span>
                            <div class="progress-bar" style="width:40px;">
                                <div class="progress-fill" style="width:<?= $mk->getSks()/4*100 ?>%;"></div>
                            </div>
                        </div>
                    </td>
                    <td><span class="badge badge-b">Sem <?= htmlspecialchars($mk->getSemester()) ?></span></td>
                    <td>
                        <?php if ($mk->getDosenNama()): ?>
                        <div style="font-size:0.83rem;"><?= htmlspecialchars($mk->getDosenNama()) ?></div>
                        <?php else: ?>
                        <span style="color:var(--text-muted); font-size:0.8rem;">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="action-buttons">
                            <button class="btn btn-secondary btn-sm"
                                onclick="openEditMK(<?= htmlspecialchars(json_encode($row)) ?>)"
                                id="btnEditMK_<?= $row['id'] ?>">✏️ Edit</button>
                            <form method="post" style="display:inline;" onsubmit="return confirm('Hapus mata kuliah ini?');">
                                <input type="hidden" name="action" value="hapus">
                                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                <button class="btn btn-danger btn-sm" type="submit" id="btnHapusMK_<?= $row['id'] ?>">🗑️</button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div class="empty-state">
        <div class="empty-icon">📚</div>
        <h3>Tidak ada mata kuliah</h3>
        <p>Tambahkan mata kuliah baru.</p>
    </div>
    <?php endif; ?>
</div>

<!-- MODAL TAMBAH -->
<div class="modal-overlay" id="modalTambah">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title">📚 Tambah Mata Kuliah</div>
            <button class="modal-close" onclick="closeModal('modalTambah')">✕</button>
        </div>
        <form method="post">
            <input type="hidden" name="action" value="tambah">
            <div class="modal-body">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Kode MK *</label>
                        <input type="text" name="kode" class="form-control" placeholder="BD201" required id="inputKode">
                    </div>
                    <div class="form-group">
                        <label class="form-label">SKS *</label>
                        <select name="sks" class="form-control" required id="inputSKS">
                            <option value="1">1 SKS</option>
                            <option value="2">2 SKS</option>
                            <option value="3" selected>3 SKS</option>
                            <option value="4">4 SKS</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Nama Mata Kuliah *</label>
                    <input type="text" name="nama" class="form-control" placeholder="Pemrograman Berorientasi Object" required id="inputNamaMK">
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Semester *</label>
                        <select name="semester" class="form-control" required id="inputSemesterMK">
                            <?php for ($s=1;$s<=8;$s++): ?>
                            <option value="<?= $s ?>">Semester <?= $s ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Dosen Pengampu</label>
                        <select name="dosen_id" class="form-control" id="inputDosenMK">
                            <option value="">-- Pilih Dosen --</option>
                            <?php foreach ($dosenList as $d): ?>
                            <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalTambah')">Batal</button>
                <button type="submit" class="btn btn-primary" id="btnSimpanMK">💾 Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL EDIT -->
<div class="modal-overlay" id="modalEdit">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title">✏️ Edit Mata Kuliah</div>
            <button class="modal-close" onclick="closeModal('modalEdit')">✕</button>
        </div>
        <form method="post">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="editMKId">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Nama Mata Kuliah</label>
                    <input type="text" name="nama" id="editMKNama" class="form-control" required>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">SKS</label>
                        <select name="sks" id="editMKSks" class="form-control">
                            <?php for ($s=1;$s<=4;$s++): ?>
                            <option value="<?= $s ?>"><?= $s ?> SKS</option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Semester</label>
                        <select name="semester" id="editMKSemester" class="form-control">
                            <?php for ($s=1;$s<=8;$s++): ?>
                            <option value="<?= $s ?>">Semester <?= $s ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Dosen Pengampu</label>
                    <select name="dosen_id" id="editMKDosen" class="form-control">
                        <option value="">-- Pilih Dosen --</option>
                        <?php foreach ($dosenList as $d): ?>
                        <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalEdit')">Batal</button>
                <button type="submit" class="btn btn-primary" id="btnUpdateMK">💾 Update</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditMK(data) {
    document.getElementById('editMKId').value      = data.id;
    document.getElementById('editMKNama').value    = data.nama;
    document.getElementById('editMKSks').value     = data.sks;
    document.getElementById('editMKSemester').value= data.semester;
    document.getElementById('editMKDosen').value   = data.dosen_id || '';
    openModal('modalEdit');
}
</script>

<?php renderFooter(); ?>
