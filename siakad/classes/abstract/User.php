<?php
require_once __DIR__ . '/../interfaces/CetakLaporan.php';

/**
 * Abstract Class User
 * Mengimplementasikan Interface CetakLaporan
 * Menjadi base class untuk Mahasiswa dan Dosen (Inheritance)
 * Menggunakan Encapsulation dengan properti protected/private
 */
abstract class User implements CetakLaporan {
    // Encapsulation - properti protected (bisa diakses class turunan)
    protected string $nama;
    protected string $email;
    protected string $password;
    protected string $createdAt;

    public function __construct(string $nama, string $email, string $password) {
        $this->nama      = $nama;
        $this->email     = $email;
        $this->password  = password_hash($password, PASSWORD_BCRYPT);
        $this->createdAt = date('Y-m-d H:i:s');
    }

    // Getter - Encapsulation: akses terkontrol ke properti private/protected
    public function getNama(): string   { return $this->nama; }
    public function getEmail(): string  { return $this->email; }
    public function getCreatedAt(): string { return $this->createdAt; }

    // Setter
    public function setNama(string $nama): void   { $this->nama  = $nama; }
    public function setEmail(string $email): void { $this->email = $email; }

    /**
     * Abstract method - wajib diimplementasikan oleh class turunan
     */
    abstract public function getRole(): string;
    abstract public function getIdentitas(): string;

    /**
     * Method cetakLaporan() - akan di-override oleh class turunan (Polymorphism)
     * Default implementasi
     */
    public function cetakLaporan(): string {
        return "Laporan User: " . $this->nama . " [" . $this->getRole() . "]";
    }

    public function getDataLaporan(): array {
        return [
            'nama'       => $this->nama,
            'email'      => $this->email,
            'role'       => $this->getRole(),
            'identitas'  => $this->getIdentitas(),
            'created_at' => $this->createdAt,
        ];
    }

    public function __toString(): string {
        return $this->nama . " (" . $this->getRole() . ")";
    }
}
