<?php
/**
 * SIAKAD MINI - MANAJEMEN DOSEN
 * CRUD Dosen menggunakan Class Dosen extends User (OOP)
 */
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/layout.php';
require_once __DIR__ . '/../classes/Dosen.php';

$db = Database::getInstance();
$msg = ''; $msgType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'tambah') {
        $id             = uniqid('d');
        $nama           = trim($_POST['nama']);
        $email          = trim($_POST['email']);
        $nip            = trim($_POST['nip']);
        $bidangKeahlian = trim($_POST['bidang_keahlian']);
        $jabatan        = trim($_POST['jabatan']);

        // OOP: Buat objek Dosen
        $dosen = new Dosen($nama, $email, 'default', $nip, $bidangKeahlian, $jabatan);

        try {
            $stmt = $db->prepare("INSERT INTO dosen (id,nama,email,nip,bidang_keahlian,jabatan,password) VALUES (?,?,?,?,?,?,?)");
            $stmt->execute([$id, $dosen->getNama(), $dosen->getEmail(), $dosen->getNip(), $dosen->getBidangKeahlian(), $dosen->getJabatan(), 'hashed']);
            $msg = "Dosen {$dosen->getNama()} berhasil ditambahkan.";
        } catch (PDOException $e) {
            $msg = "Gagal: " . ($e->getCode() == 23000 ? "NIP atau email sudah ada." : $e->getMessage());
            $msgType = 'danger';
        }
    }

    if ($action === 'edit') {
        $id             = $_POST['id'];
        $nama           = trim($_POST['nama']);
        $email          = trim($_POST['email']);
        $bidangKeahlian = trim($_POST['bidang_keahlian']);
        $jabatan        = trim($_POST['jabatan']);
        $db->prepare("UPDATE dosen SET nama=?,email=?,bidang_keahlian=?,jabatan=? WHERE id=?")
           ->execute([$nama, $email, $bidangKeahlian, $jabatan, $id]);
        $msg = "Data dosen berhasil diperbarui.";
    }

    if ($action === 'hapus') {
        $db->prepare("DELETE FROM dosen WHERE id=?")->execute([$_POST['id']]);
        $msg = "Dosen berhasil dihapus.";
    }
}

$dosenList = $db->query("
    SELECT d.*, COUNT(mk.id) as jml_mk
    FROM dosen d
    LEFT JOIN mata_kuliah mk ON mk.dosen_id = d.id
    GROUP BY d.id
    ORDER BY d.nama
")->fetchAll();

renderHeader('Manajemen Dosen', 'Data dosen pengampu mata kuliah', 'dosen');
?>

<?php if ($msg): renderAlert($msg, $msgType); endif; ?>

<div style="display:flex; justify-content:flex-end; margin-bottom:20px;">
    <button class="btn btn-primary" onclick="openModal('modalTambah')" id="btnTambahDosen">
        ➕ Tambah Dosen
    </button>
</div>

<div class="card">
    <div class="card-title" style="margin-bottom:20px;">
        <div class="icon-bg" style="background:rgba(16,185,129,0.15); color:var(--success);">👨‍🏫</div>
        Daftar Dosen
        <span class="badge badge-success"><?= count($dosenList) ?> dosen</span>
    </div>

    <?php if ($dosenList): ?>
    <div style="display:grid; grid-template-columns: repeat(auto-fill, minmax(320px,1fr)); gap:16px;">
        <?php foreach ($dosenList as $row):
            // OOP: Buat objek Dosen dari data DB
            $dosen = Dosen::fromArray($row);
        ?>
        <div class="card" style="padding:20px; margin:0; transition:all 0.3s;">
            <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:12px; margin-bottom:14px;">
                <div style="display:flex; align-items:center; gap:12px;">
                    <div style="width:48px; height:48px; border-radius:14px; background:linear-gradient(135deg,var(--success),#059669); display:flex; align-items:center; justify-content:center; font-size:1.3rem; flex-shrink:0;">👨‍🏫</div>
                    <div>
                        <div style="font-weight:700; color:var(--text-primary); font-size:0.92rem;"><?= htmlspecialchars($dosen->getNama()) ?></div>
                        <div style="font-size:0.75rem; color:var(--text-muted);"><?= $dosen->getRole() ?> · <?= htmlspecialchars($dosen->getJabatan()) ?></div>
                    </div>
                </div>
                <span class="badge badge-success" style="white-space:nowrap;"><?= $row['jml_mk'] ?> MK</span>
            </div>

            <div style="display:flex; flex-direction:column; gap:6px; margin-bottom:14px; padding:12px; background:var(--bg-glass); border-radius:var(--radius-sm); border:1px solid var(--border); font-size:0.8rem;">
                <div style="display:flex; gap:8px;">
                    <span style="color:var(--text-muted); width:50px; flex-shrink:0;">NIP</span>
                    <span style="color:var(--text-primary);"><?= htmlspecialchars($dosen->getNip()) ?></span>
                </div>
                <div style="display:flex; gap:8px;">
                    <span style="color:var(--text-muted); width:50px; flex-shrink:0;">Email</span>
                    <span style="color:var(--primary-light);"><?= htmlspecialchars($dosen->getEmail()) ?></span>
                </div>
                <div style="display:flex; gap:8px;">
                    <span style="color:var(--text-muted); width:50px; flex-shrink:0;">Bidang</span>
                    <span style="color:var(--text-primary);"><?= htmlspecialchars($dosen->getBidangKeahlian()) ?></span>
                </div>
            </div>

            <!-- Polymorphism: cetakLaporan() Dosen -->
            <div style="font-size:0.7rem; color:var(--text-muted); font-style:italic; margin-bottom:12px; padding:6px 10px; background:rgba(16,185,129,0.05); border-radius:6px; border:1px solid rgba(16,185,129,0.1);">
                🔄 cetakLaporan(): "<?= htmlspecialchars(substr($dosen->cetakLaporan(), 0, 60)) ?>..."
            </div>

            <div class="action-buttons">
                <button class="btn btn-secondary btn-sm" style="flex:1;"
                    onclick="openEditDosen(<?= htmlspecialchars(json_encode($row)) ?>)"
                    id="btnEditDosen_<?= $row['id'] ?>">✏️ Edit</button>
                <form method="post" style="display:inline;" onsubmit="return confirm('Hapus dosen ini?');">
                    <input type="hidden" name="action" value="hapus">
                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                    <button class="btn btn-danger btn-sm" type="submit" id="btnHapusDosen_<?= $row['id'] ?>">🗑️</button>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="empty-state">
        <div class="empty-icon">👨‍🏫</div>
        <h3>Belum ada dosen</h3>
        <p>Tambahkan data dosen terlebih dahulu.</p>
    </div>
    <?php endif; ?>
</div>

<!-- INFO OOP -->
<div class="card" style="margin-top:20px; background:linear-gradient(135deg,rgba(16,185,129,0.05),transparent);">
    <div style="font-size:0.82rem; color:var(--text-muted);">
        <strong style="color:var(--success);">Info OOP:</strong>
        Class <code style="color:var(--primary-light);">Dosen</code> extends abstract class
        <code style="color:var(--secondary);">User</code> implements interface
        <code style="color:var(--accent);">CetakLaporan</code>.
        Method <code>cetakLaporan()</code> di-override untuk mencetak laporan dosen (Polymorphism).
        Properti NIP bersifat <code>private</code> dan hanya dapat diakses lewat <code>getNip()</code> (Encapsulation).
    </div>
</div>

<!-- MODAL TAMBAH -->
<div class="modal-overlay" id="modalTambah">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title">👨‍🏫 Tambah Dosen Baru</div>
            <button class="modal-close" onclick="closeModal('modalTambah')">✕</button>
        </div>
        <form method="post">
            <input type="hidden" name="action" value="tambah">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Nama Lengkap *</label>
                    <input type="text" name="nama" class="form-control" placeholder="Dr. Nama Dosen, M.Kom" required id="inputNamaDosen">
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">NIP *</label>
                        <input type="text" name="nip" class="form-control" placeholder="198501012010011001" required id="inputNIP">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email *</label>
                        <input type="email" name="email" class="form-control" placeholder="dosen@kampus.ac.id" required id="inputEmailDosen">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Bidang Keahlian *</label>
                    <input type="text" name="bidang_keahlian" class="form-control" placeholder="Pemrograman, Basis Data, dll" required id="inputBidang">
                </div>
                <div class="form-group">
                    <label class="form-label">Jabatan</label>
                    <select name="jabatan" class="form-control" id="inputJabatan">
                        <option value="Dosen Tetap">Dosen Tetap</option>
                        <option value="Dosen Tidak Tetap">Dosen Tidak Tetap</option>
                        <option value="Asisten Dosen">Asisten Dosen</option>
                        <option value="Lektor">Lektor</option>
                        <option value="Lektor Kepala">Lektor Kepala</option>
                        <option value="Profesor">Profesor</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalTambah')">Batal</button>
                <button type="submit" class="btn btn-success" id="btnSimpanDosen">💾 Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL EDIT -->
<div class="modal-overlay" id="modalEdit">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title">✏️ Edit Dosen</div>
            <button class="modal-close" onclick="closeModal('modalEdit')">✕</button>
        </div>
        <form method="post">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="editDosenId">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" name="nama" id="editDosenNama" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" id="editDosenEmail" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Bidang Keahlian</label>
                    <input type="text" name="bidang_keahlian" id="editDosenBidang" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Jabatan</label>
                    <select name="jabatan" id="editDosenJabatan" class="form-control">
                        <option value="Dosen Tetap">Dosen Tetap</option>
                        <option value="Dosen Tidak Tetap">Dosen Tidak Tetap</option>
                        <option value="Asisten Dosen">Asisten Dosen</option>
                        <option value="Lektor">Lektor</option>
                        <option value="Lektor Kepala">Lektor Kepala</option>
                        <option value="Profesor">Profesor</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalEdit')">Batal</button>
                <button type="submit" class="btn btn-primary" id="btnUpdateDosen">💾 Update</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditDosen(data) {
    document.getElementById('editDosenId').value      = data.id;
    document.getElementById('editDosenNama').value    = data.nama;
    document.getElementById('editDosenEmail').value   = data.email;
    document.getElementById('editDosenBidang').value  = data.bidang_keahlian;
    document.getElementById('editDosenJabatan').value = data.jabatan;
    openModal('modalEdit');
}
</script>

<?php renderFooter(); ?>
