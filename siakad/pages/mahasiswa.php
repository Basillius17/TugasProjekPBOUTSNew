<?php
/**
 * SIAKAD MINI - MANAJEMEN MAHASISWA
 * CRUD: Tambah, Edit, Hapus Mahasiswa
 * Menggunakan Class Mahasiswa (OOP)
 */
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/layout.php';
require_once __DIR__ . '/../classes/Mahasiswa.php';

$db  = Database::getInstance();
$msg = '';
$msgType = 'success';

// ===== PROSES FORM =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'tambah') {
        $id       = uniqid('m');
        $nim      = trim($_POST['nim']);
        $nama     = trim($_POST['nama']);
        $email    = trim($_POST['email']);
        $prodi    = trim($_POST['prodi']);
        $semester = (int)$_POST['semester'];
        $angkatan = trim($_POST['angkatan']);

        // Buat objek Mahasiswa (OOP)
        $mhs = new Mahasiswa($nama, $email, 'default', $nim, $prodi, $semester, $angkatan);

        try {
            $stmt = $db->prepare("INSERT INTO mahasiswa (id,nama,email,nim,prodi,semester,angkatan,password) VALUES (?,?,?,?,?,?,?,?)");
            $stmt->execute([$id, $mhs->getNama(), $mhs->getEmail(), $mhs->getNim(), $mhs->getProdi(), $mhs->getSemester(), $mhs->getAngkatan(), 'hashed']);
            $msg = "Mahasiswa {$mhs->getNama()} berhasil ditambahkan.";
        } catch (PDOException $e) {
            $msg = "Gagal: " . ($e->getCode() == 23000 ? "NIM atau email sudah digunakan." : $e->getMessage());
            $msgType = 'danger';
        }
    }

    if ($action === 'edit') {
        $id       = $_POST['id'];
        $nama     = trim($_POST['nama']);
        $email    = trim($_POST['email']);
        $prodi    = trim($_POST['prodi']);
        $semester = (int)$_POST['semester'];
        $angkatan = trim($_POST['angkatan']);
        try {
            $stmt = $db->prepare("UPDATE mahasiswa SET nama=?,email=?,prodi=?,semester=?,angkatan=? WHERE id=?");
            $stmt->execute([$nama, $email, $prodi, $semester, $angkatan, $id]);
            $msg = "Data mahasiswa berhasil diperbarui.";
        } catch (PDOException $e) {
            $msg = "Gagal memperbarui: " . $e->getMessage();
            $msgType = 'danger';
        }
    }

    if ($action === 'hapus') {
        $id = $_POST['id'];
        $db->prepare("DELETE FROM mahasiswa WHERE id=?")->execute([$id]);
        $msg = "Mahasiswa berhasil dihapus.";
    }
}

// ===== QUERY DATA =====
$search = trim($_GET['q'] ?? '');
$sql = "SELECT * FROM mahasiswa";
if ($search) $sql .= " WHERE nama LIKE ? OR nim LIKE ? OR prodi LIKE ?";
$sql .= " ORDER BY angkatan DESC, nim ASC";

$stmt = $db->prepare($sql);
if ($search) $stmt->execute(["%$search%", "%$search%", "%$search%"]);
else $stmt->execute();
$mahasiswaList = $stmt->fetchAll();

renderHeader('Manajemen Mahasiswa', 'Data mahasiswa terdaftar', 'mahasiswa');
?>

<?php if ($msg): renderAlert($msg, $msgType); endif; ?>

<div class="card-header" style="margin-bottom:20px; background:none; padding:0;">
    <div style="display:flex; align-items:center; gap:16px; flex-wrap:wrap;">
        <div class="search-bar">
            <span class="search-icon">🔍</span>
            <form method="get" style="display:contents;">
                <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Cari nama, NIM, prodi..." id="searchInput">
            </form>
        </div>
    </div>
    <button class="btn btn-primary" onclick="openModal('modalTambah')" id="btnTambahMahasiswa">
        <span>➕</span> Tambah Mahasiswa
    </button>
</div>

<div class="card card-table">
    <div class="card-header">
        <div class="card-title">
            <div class="icon-bg" style="background:rgba(79,70,229,0.15); color:var(--primary-light);">🎓</div>
            Daftar Mahasiswa
            <span class="badge badge-info" style="margin-left:4px;"><?= count($mahasiswaList) ?> data</span>
        </div>
    </div>

    <?php if ($mahasiswaList): ?>
    <div class="table-wrapper">
        <table id="tableMahasiswa">
            <thead>
                <tr>
                    <th>No</th>
                    <th>NIM</th>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Prodi</th>
                    <th>Semester</th>
                    <th>Angkatan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($mahasiswaList as $i => $row): ?>
                <?php
                    // Gunakan OOP: buat objek dari data DB
                    $mhs = Mahasiswa::fromArray($row);
                ?>
                <tr>
                    <td style="color:var(--text-muted);"><?= $i+1 ?></td>
                    <td><span class="badge badge-info"><?= htmlspecialchars($mhs->getNim()) ?></span></td>
                    <td>
                        <div style="font-weight:600; color:var(--text-primary);"><?= htmlspecialchars($mhs->getNama()) ?></div>
                        <div style="font-size:0.72rem; color:var(--text-muted);"><?= $mhs->getRole() ?></div>
                    </td>
                    <td style="font-size:0.82rem;"><?= htmlspecialchars($mhs->getEmail()) ?></td>
                    <td><?= htmlspecialchars($mhs->getProdi()) ?></td>
                    <td><span class="badge badge-b">Sem <?= $mhs->getSemester() ?></span></td>
                    <td><?= htmlspecialchars($mhs->getAngkatan()) ?></td>
                    <td>
                        <div class="action-buttons">
                            <button class="btn btn-secondary btn-sm"
                                onclick="openEditModal(<?= htmlspecialchars(json_encode($row)) ?>)"
                                id="btnEdit_<?= $row['id'] ?>">✏️ Edit</button>
                            <form method="post" style="display:inline;" onsubmit="return confirm('Hapus mahasiswa ini?');">
                                <input type="hidden" name="action" value="hapus">
                                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                <button class="btn btn-danger btn-sm" type="submit" id="btnHapus_<?= $row['id'] ?>">🗑️</button>
                            </form>
                            <a href="/siakad/pages/khs.php?mahasiswa_id=<?= $row['id'] ?>" class="btn btn-info btn-sm" id="btnKHS_<?= $row['id'] ?>">📄 KHS</a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div class="empty-state">
        <div class="empty-icon">🎓</div>
        <h3>Belum ada mahasiswa</h3>
        <p>Klik tombol "Tambah Mahasiswa" untuk menambahkan data.</p>
    </div>
    <?php endif; ?>
</div>

<!-- MODAL TAMBAH -->
<div class="modal-overlay" id="modalTambah">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title">🎓 Tambah Mahasiswa Baru</div>
            <button class="modal-close" onclick="closeModal('modalTambah')">✕</button>
        </div>
        <form method="post">
            <input type="hidden" name="action" value="tambah">
            <div class="modal-body">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">NIM *</label>
                        <input type="text" name="nim" class="form-control" placeholder="22BD001" required id="inputNIM">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Angkatan *</label>
                        <input type="text" name="angkatan" class="form-control" placeholder="2022" required id="inputAngkatan">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Nama Lengkap *</label>
                    <input type="text" name="nama" class="form-control" placeholder="Nama lengkap" required id="inputNama">
                </div>
                <div class="form-group">
                    <label class="form-label">Email *</label>
                    <input type="email" name="email" class="form-control" placeholder="email@student.ac.id" required id="inputEmail">
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Program Studi *</label>
                        <select name="prodi" class="form-control" required id="inputProdi">
                            <option value="">-- Pilih Prodi --</option>
                            <option value="Bisnis Digital">Bisnis Digital</option>
                            <option value="Teknik Informatika">Teknik Informatika</option>
                            <option value="Sistem Informasi">Sistem Informasi</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Semester *</label>
                        <select name="semester" class="form-control" required id="inputSemester">
                            <?php for ($s=1;$s<=8;$s++): ?>
                            <option value="<?= $s ?>">Semester <?= $s ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalTambah')">Batal</button>
                <button type="submit" class="btn btn-primary" id="btnSimpanMahasiswa">💾 Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL EDIT -->
<div class="modal-overlay" id="modalEdit">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title">✏️ Edit Mahasiswa</div>
            <button class="modal-close" onclick="closeModal('modalEdit')">✕</button>
        </div>
        <form method="post">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="editId">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" name="nama" id="editNama" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" id="editEmail" class="form-control" required>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Program Studi</label>
                        <select name="prodi" id="editProdi" class="form-control" required>
                            <option value="Bisnis Digital">Bisnis Digital</option>
                            <option value="Teknik Informatika">Teknik Informatika</option>
                            <option value="Sistem Informasi">Sistem Informasi</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Semester</label>
                        <select name="semester" id="editSemester" class="form-control" required>
                            <?php for ($s=1;$s<=8;$s++): ?>
                            <option value="<?= $s ?>">Semester <?= $s ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Angkatan</label>
                    <input type="text" name="angkatan" id="editAngkatan" class="form-control" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalEdit')">Batal</button>
                <button type="submit" class="btn btn-primary" id="btnUpdateMahasiswa">💾 Update</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditModal(data) {
    document.getElementById('editId').value      = data.id;
    document.getElementById('editNama').value    = data.nama;
    document.getElementById('editEmail').value   = data.email;
    document.getElementById('editProdi').value   = data.prodi;
    document.getElementById('editSemester').value= data.semester;
    document.getElementById('editAngkatan').value= data.angkatan;
    openModal('modalEdit');
}
</script>

<?php renderFooter(); ?>
