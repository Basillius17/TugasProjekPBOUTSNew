<?php
require_once __DIR__ . '/abstract/User.php';

/**
 * Class Mahasiswa extends User (Inheritance)
 * Mengimplementasikan cetakLaporan() secara spesifik (Polymorphism)
 * Encapsulation: properti private hanya bisa diakses lewat getter/setter
 */
class Mahasiswa extends User {
    // Encapsulation - private: tidak bisa diakses dari luar class
    private string $nim;
    private string $prodi;
    private int    $semester;
    private string $angkatan;

    public function __construct(
        string $nama,
        string $email,
        string $password,
        string $nim,
        string $prodi,
        int    $semester,
        string $angkatan
    ) {
        parent::__construct($nama, $email, $password);
        $this->nim      = $nim;
        $this->prodi    = $prodi;
        $this->semester = $semester;
        $this->angkatan = $angkatan;
    }

    // Static factory dari array DB
    public static function fromArray(array $data): self {
        $m = new self(
            $data['nama'],
            $data['email'],
            $data['password'] ?? 'default',
            $data['nim'],
            $data['prodi'],
            (int)$data['semester'],
            $data['angkatan']
        );
        return $m;
    }

    // Getter
    public function getNim(): string      { return $this->nim; }
    public function getProdi(): string    { return $this->prodi; }
    public function getSemester(): int    { return $this->semester; }
    public function getAngkatan(): string { return $this->angkatan; }

    // Setter
    public function setProdi(string $prodi): void       { $this->prodi    = $prodi; }
    public function setSemester(int $semester): void    { $this->semester = $semester; }

    public function getRole(): string { return 'Mahasiswa'; }
    public function getIdentitas(): string { return "NIM: " . $this->nim; }

    /**
     * Override cetakLaporan() - Polymorphism
     * Mahasiswa mencetak KHS (Kartu Hasil Studi)
     */
    public function cetakLaporan(): string {
        return sprintf(
            "=== KARTU HASIL STUDI ===\nNama: %s\nNIM: %s\nProdi: %s\nSemester: %d\nAngkatan: %s",
            $this->nama,
            $this->nim,
            $this->prodi,
            $this->semester,
            $this->angkatan
        );
    }

    public function getDataLaporan(): array {
        return array_merge(parent::getDataLaporan(), [
            'nim'      => $this->nim,
            'prodi'    => $this->prodi,
            'semester' => $this->semester,
            'angkatan' => $this->angkatan,
        ]);
    }
}
