<?php
require_once __DIR__ . '/abstract/User.php';

/**
 * Class Dosen extends User (Inheritance)
 * Override cetakLaporan() berbeda dari Mahasiswa (Polymorphism)
 * Encapsulation: properti NIP private
 */
class Dosen extends User {
    // Encapsulation - private
    private string $nip;
    private string $bidangKeahlian;
    private string $jabatan;

    public function __construct(
        string $nama,
        string $email,
        string $password,
        string $nip,
        string $bidangKeahlian,
        string $jabatan = 'Dosen'
    ) {
        parent::__construct($nama, $email, $password);
        $this->nip            = $nip;
        $this->bidangKeahlian = $bidangKeahlian;
        $this->jabatan        = $jabatan;
    }

    // Static factory dari array DB
    public static function fromArray(array $data): self {
        return new self(
            $data['nama'],
            $data['email'],
            $data['password'] ?? 'default',
            $data['nip'],
            $data['bidang_keahlian'],
            $data['jabatan'] ?? 'Dosen'
        );
    }

    // Getter
    public function getNip(): string            { return $this->nip; }
    public function getBidangKeahlian(): string { return $this->bidangKeahlian; }
    public function getJabatan(): string        { return $this->jabatan; }

    // Setter
    public function setBidangKeahlian(string $bk): void { $this->bidangKeahlian = $bk; }
    public function setJabatan(string $jabatan): void   { $this->jabatan = $jabatan; }

    public function getRole(): string     { return 'Dosen'; }
    public function getIdentitas(): string { return "NIP: " . $this->nip; }

    /**
     * Override cetakLaporan() - Polymorphism
     * Dosen mencetak laporan rekap nilai mahasiswa
     */
    public function cetakLaporan(): string {
        return sprintf(
            "=== LAPORAN DOSEN ===\nNama: %s\nNIP: %s\nBidang Keahlian: %s\nJabatan: %s",
            $this->nama,
            $this->nip,
            $this->bidangKeahlian,
            $this->jabatan
        );
    }

    public function getDataLaporan(): array {
        return array_merge(parent::getDataLaporan(), [
            'nip'             => $this->nip,
            'bidang_keahlian' => $this->bidangKeahlian,
            'jabatan'         => $this->jabatan,
        ]);
    }
}
