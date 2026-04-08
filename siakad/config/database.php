<?php
/**
 * Database Configuration - SQLite
 * Tidak memerlukan konfigurasi server MySQL
 */
class Database {
    private static ?PDO $instance = null;
    private static string $dbPath = __DIR__ . '/../database/siakad.db';

    private function __construct() {}

    public static function getInstance(): PDO {
        if (self::$instance === null) {
            $dir = dirname(self::$dbPath);
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            self::$instance = new PDO('sqlite:' . self::$dbPath);
            self::$instance->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            self::$instance->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            self::$instance->exec('PRAGMA foreign_keys = ON');
            self::initDatabase(self::$instance);
        }
        return self::$instance;
    }

    private static function initDatabase(PDO $pdo): void {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS dosen (
                id          TEXT PRIMARY KEY,
                nama        TEXT NOT NULL,
                email       TEXT UNIQUE NOT NULL,
                nip         TEXT UNIQUE NOT NULL,
                bidang_keahlian TEXT NOT NULL,
                jabatan     TEXT DEFAULT 'Dosen',
                password    TEXT NOT NULL DEFAULT 'hashed',
                created_at  TEXT DEFAULT CURRENT_TIMESTAMP
            );

            CREATE TABLE IF NOT EXISTS mahasiswa (
                id          TEXT PRIMARY KEY,
                nama        TEXT NOT NULL,
                email       TEXT UNIQUE NOT NULL,
                nim         TEXT UNIQUE NOT NULL,
                prodi       TEXT NOT NULL,
                semester    INTEGER NOT NULL DEFAULT 1,
                angkatan    TEXT NOT NULL,
                password    TEXT NOT NULL DEFAULT 'hashed',
                created_at  TEXT DEFAULT CURRENT_TIMESTAMP
            );

            CREATE TABLE IF NOT EXISTS mata_kuliah (
                id          TEXT PRIMARY KEY,
                kode        TEXT UNIQUE NOT NULL,
                nama        TEXT NOT NULL,
                sks         INTEGER NOT NULL,
                semester    TEXT NOT NULL,
                dosen_id    TEXT,
                dosen_nama  TEXT,
                FOREIGN KEY (dosen_id) REFERENCES dosen(id) ON DELETE SET NULL
            );

            CREATE TABLE IF NOT EXISTS nilai (
                id              TEXT PRIMARY KEY,
                mahasiswa_id    TEXT NOT NULL,
                mata_kuliah_id  TEXT NOT NULL,
                nilai_angka     REAL NOT NULL,
                nilai_huruf     TEXT NOT NULL,
                bobot_nilai     REAL NOT NULL,
                sks             INTEGER NOT NULL,
                semester        TEXT NOT NULL,
                created_at      TEXT DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (mahasiswa_id)   REFERENCES mahasiswa(id) ON DELETE CASCADE,
                FOREIGN KEY (mata_kuliah_id) REFERENCES mata_kuliah(id) ON DELETE CASCADE,
                UNIQUE(mahasiswa_id, mata_kuliah_id)
            );
        ");

        // Seed data dummy jika kosong
        $count = $pdo->query("SELECT COUNT(*) FROM dosen")->fetchColumn();
        if ($count == 0) {
            self::seedData($pdo);
        }
    }

    private static function seedData(PDO $pdo): void {
        // Dosen
        $dosen = [
            ['id' => 'd1', 'nama' => 'Eka Yuniar, S.Kom., MMSI', 'email' => 'eka@kampus.ac.id',   'nip' => '198501012010011001', 'bidang_keahlian' => 'Pemrograman OOP', 'jabatan' => 'Dosen Tetap'],
            ['id' => 'd2', 'nama' => 'Dr. Budi Santoso, M.Kom',   'email' => 'budi@kampus.ac.id',  'nip' => '197803152008011002', 'bidang_keahlian' => 'Basis Data',      'jabatan' => 'Lektor'],
            ['id' => 'd3', 'nama' => 'Siti Rahayu, M.T',          'email' => 'siti@kampus.ac.id',  'nip' => '199002282015012003', 'bidang_keahlian' => 'Jaringan Komputer','jabatan' => 'Dosen Tetap'],
        ];
        $stmt = $pdo->prepare("INSERT INTO dosen (id,nama,email,nip,bidang_keahlian,jabatan,password) VALUES (?,?,?,?,?,?,?)");
        foreach ($dosen as $d) {
            $stmt->execute([$d['id'],$d['nama'],$d['email'],$d['nip'],$d['bidang_keahlian'],$d['jabatan'],'hashed']);
        }

        // Mahasiswa
        $mahasiswa = [
            ['id'=>'m1','nama'=>'Ahmad Fauzi',      'email'=>'ahmad@student.ac.id',  'nim'=>'22BD001','prodi'=>'Bisnis Digital','semester'=>2,'angkatan'=>'2022'],
            ['id'=>'m2','nama'=>'Bunga Pertiwi',    'email'=>'bunga@student.ac.id',  'nim'=>'22BD002','prodi'=>'Bisnis Digital','semester'=>2,'angkatan'=>'2022'],
            ['id'=>'m3','nama'=>'Candra Wijaya',    'email'=>'candra@student.ac.id', 'nim'=>'22BD003','prodi'=>'Bisnis Digital','semester'=>2,'angkatan'=>'2022'],
            ['id'=>'m4','nama'=>'Dewi Lestari',     'email'=>'dewi@student.ac.id',   'nim'=>'23BD001','prodi'=>'Bisnis Digital','semester'=>1,'angkatan'=>'2023'],
            ['id'=>'m5','nama'=>'Eko Prasetyo',     'email'=>'eko@student.ac.id',    'nim'=>'23BD002','prodi'=>'Bisnis Digital','semester'=>1,'angkatan'=>'2023'],
        ];
        $stmt = $pdo->prepare("INSERT INTO mahasiswa (id,nama,email,nim,prodi,semester,angkatan,password) VALUES (?,?,?,?,?,?,?,?)");
        foreach ($mahasiswa as $m) {
            $stmt->execute([$m['id'],$m['nama'],$m['email'],$m['nim'],$m['prodi'],$m['semester'],$m['angkatan'],'hashed']);
        }

        // Mata Kuliah
        $mk = [
            ['id'=>'mk1','kode'=>'BD201','nama'=>'Pemrograman Berorientasi Object','sks'=>3,'semester'=>'2','dosen_id'=>'d1','dosen_nama'=>'Eka Yuniar, S.Kom., MMSI'],
            ['id'=>'mk2','kode'=>'BD202','nama'=>'Basis Data',                      'sks'=>3,'semester'=>'2','dosen_id'=>'d2','dosen_nama'=>'Dr. Budi Santoso, M.Kom'],
            ['id'=>'mk3','kode'=>'BD203','nama'=>'Matematika Diskrit',              'sks'=>2,'semester'=>'2','dosen_id'=>'d3','dosen_nama'=>'Siti Rahayu, M.T'],
            ['id'=>'mk4','kode'=>'BD101','nama'=>'Pengantar Bisnis Digital',        'sks'=>2,'semester'=>'1','dosen_id'=>'d1','dosen_nama'=>'Eka Yuniar, S.Kom., MMSI'],
            ['id'=>'mk5','kode'=>'BD102','nama'=>'Algoritma & Pemrograman',         'sks'=>3,'semester'=>'1','dosen_id'=>'d2','dosen_nama'=>'Dr. Budi Santoso, M.Kom'],
        ];
        $stmt = $pdo->prepare("INSERT INTO mata_kuliah (id,kode,nama,sks,semester,dosen_id,dosen_nama) VALUES (?,?,?,?,?,?,?)");
        foreach ($mk as $k) {
            $stmt->execute([$k['id'],$k['kode'],$k['nama'],$k['sks'],$k['semester'],$k['dosen_id'],$k['dosen_nama']]);
        }

        // Nilai
        $nilaiData = [
            ['id'=>'n1','mahasiswa_id'=>'m1','mata_kuliah_id'=>'mk1','nilai_angka'=>88,'nilai_huruf'=>'A', 'bobot_nilai'=>4.0,'sks'=>3,'semester'=>'Ganjil 2025/2026'],
            ['id'=>'n2','mahasiswa_id'=>'m1','mata_kuliah_id'=>'mk2','nilai_angka'=>75,'nilai_huruf'=>'B+','bobot_nilai'=>3.3,'sks'=>3,'semester'=>'Ganjil 2025/2026'],
            ['id'=>'n3','mahasiswa_id'=>'m1','mata_kuliah_id'=>'mk3','nilai_angka'=>82,'nilai_huruf'=>'A-','bobot_nilai'=>3.7,'sks'=>2,'semester'=>'Ganjil 2025/2026'],
            ['id'=>'n4','mahasiswa_id'=>'m2','mata_kuliah_id'=>'mk1','nilai_angka'=>91,'nilai_huruf'=>'A', 'bobot_nilai'=>4.0,'sks'=>3,'semester'=>'Ganjil 2025/2026'],
            ['id'=>'n5','mahasiswa_id'=>'m2','mata_kuliah_id'=>'mk2','nilai_angka'=>68,'nilai_huruf'=>'B-','bobot_nilai'=>2.7,'sks'=>3,'semester'=>'Ganjil 2025/2026'],
            ['id'=>'n6','mahasiswa_id'=>'m3','mata_kuliah_id'=>'mk1','nilai_angka'=>72,'nilai_huruf'=>'B', 'bobot_nilai'=>3.0,'sks'=>3,'semester'=>'Ganjil 2025/2026'],
            ['id'=>'n7','mahasiswa_id'=>'m3','mata_kuliah_id'=>'mk3','nilai_angka'=>60,'nilai_huruf'=>'C+','bobot_nilai'=>2.3,'sks'=>2,'semester'=>'Ganjil 2025/2026'],
        ];
        $stmt = $pdo->prepare("INSERT INTO nilai (id,mahasiswa_id,mata_kuliah_id,nilai_angka,nilai_huruf,bobot_nilai,sks,semester) VALUES (?,?,?,?,?,?,?,?)");
        foreach ($nilaiData as $n) {
            $stmt->execute([$n['id'],$n['mahasiswa_id'],$n['mata_kuliah_id'],$n['nilai_angka'],$n['nilai_huruf'],$n['bobot_nilai'],$n['sks'],$n['semester']]);
        }
    }
}
