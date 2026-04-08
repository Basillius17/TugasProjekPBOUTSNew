<?php
/**
 * Class MataKuliah
 * Encapsulation: semua properti private dengan getter/setter
 */
class MataKuliah {
    // Encapsulation - private properties
    private string $id;
    private string $kode;
    private string $nama;
    private int    $sks;
    private string $semester;
    private string $dosenId;
    private string $dosenNama;

    public function __construct(
        string $kode,
        string $nama,
        int    $sks,
        string $semester,
        string $dosenId   = '',
        string $dosenNama = '',
        string $id        = ''
    ) {
        $this->id        = $id ?: uniqid('mk_');
        $this->kode      = strtoupper($kode);
        $this->nama      = $nama;
        $this->sks       = $sks;
        $this->semester  = $semester;
        $this->dosenId   = $dosenId;
        $this->dosenNama = $dosenNama;
    }

    // Static factory dari array DB
    public static function fromArray(array $data): self {
        return new self(
            $data['kode'],
            $data['nama'],
            (int)$data['sks'],
            $data['semester'],
            $data['dosen_id']   ?? '',
            $data['dosen_nama'] ?? '',
            $data['id']         ?? ''
        );
    }

    // Getters
    public function getId(): string       { return $this->id; }
    public function getKode(): string     { return $this->kode; }
    public function getNama(): string     { return $this->nama; }
    public function getSks(): int         { return $this->sks; }
    public function getSemester(): string { return $this->semester; }
    public function getDosenId(): string  { return $this->dosenId; }
    public function getDosenNama(): string{ return $this->dosenNama; }

    // Setters
    public function setNama(string $nama): void     { $this->nama = $nama; }
    public function setSks(int $sks): void          { $this->sks  = $sks; }
    public function setDosenId(string $id): void    { $this->dosenId = $id; }
    public function setDosenNama(string $n): void   { $this->dosenNama = $n; }

    public function __toString(): string {
        return "[{$this->kode}] {$this->nama} ({$this->sks} SKS)";
    }
}
