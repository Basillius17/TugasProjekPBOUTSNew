<?php
/**
 * Class Nilai
 * Mengelola nilai mahasiswa dan perhitungan IPK
 * Encapsulation: properti private
 */
class Nilai {
    // Encapsulation - private
    private string $id;
    private string $mahasiswaId;
    private string $mataKuliahId;
    private float  $nilaiAngka;
    private string $nilaiHuruf;
    private float  $bobotNilai;
    private int    $sks;
    private string $semester;

    // Tabel konversi nilai sesuai standar akademik Indonesia
    private static array $konversiNilai = [
        ['min' => 85, 'max' => 100, 'huruf' => 'A',  'bobot' => 4.0],
        ['min' => 80, 'max' => 84,  'huruf' => 'A-', 'bobot' => 3.7],
        ['min' => 75, 'max' => 79,  'huruf' => 'B+', 'bobot' => 3.3],
        ['min' => 70, 'max' => 74,  'huruf' => 'B',  'bobot' => 3.0],
        ['min' => 65, 'max' => 69,  'huruf' => 'B-', 'bobot' => 2.7],
        ['min' => 60, 'max' => 64,  'huruf' => 'C+', 'bobot' => 2.3],
        ['min' => 55, 'max' => 59,  'huruf' => 'C',  'bobot' => 2.0],
        ['min' => 50, 'max' => 54,  'huruf' => 'C-', 'bobot' => 1.7],
        ['min' => 40, 'max' => 49,  'huruf' => 'D',  'bobot' => 1.0],
        ['min' => 0,  'max' => 39,  'huruf' => 'E',  'bobot' => 0.0],
    ];

    public function __construct(
        string $mahasiswaId,
        string $mataKuliahId,
        float  $nilaiAngka,
        int    $sks,
        string $semester,
        string $id = ''
    ) {
        $this->id           = $id ?: uniqid('nilai_');
        $this->mahasiswaId  = $mahasiswaId;
        $this->mataKuliahId = $mataKuliahId;
        $this->sks          = $sks;
        $this->semester     = $semester;
        $this->setNilai($nilaiAngka);
    }

    // Static factory dari array DB
    public static function fromArray(array $data): self {
        return new self(
            $data['mahasiswa_id'],
            $data['mata_kuliah_id'],
            (float)$data['nilai_angka'],
            (int)$data['sks'],
            $data['semester'],
            $data['id'] ?? ''
        );
    }

    /**
     * Set nilai dan otomatis hitung huruf & bobot
     */
    public function setNilai(float $nilai): void {
        $this->nilaiAngka = max(0, min(100, $nilai));
        foreach (self::$konversiNilai as $k) {
            if ($this->nilaiAngka >= $k['min'] && $this->nilaiAngka <= $k['max']) {
                $this->nilaiHuruf = $k['huruf'];
                $this->bobotNilai = $k['bobot'];
                break;
            }
        }
    }

    /**
     * Hitung mutu = bobot × SKS
     */
    public function getMutu(): float {
        return $this->bobotNilai * $this->sks;
    }

    /**
     * Hitung IPK dari array Nilai
     * @param Nilai[] $daftarNilai
     */
    public static function hitungIPK(array $daftarNilai): float {
        if (empty($daftarNilai)) return 0.0;

        $totalMutu = 0;
        $totalSks  = 0;

        foreach ($daftarNilai as $nilai) {
            if ($nilai instanceof self) {
                $totalMutu += $nilai->getMutu();
                $totalSks  += $nilai->getSks();
            }
        }

        return $totalSks > 0 ? round($totalMutu / $totalSks, 2) : 0.0;
    }

    /**
     * Mendapatkan predikat berdasarkan IPK
     */
    public static function getPredikat(float $ipk): string {
        if ($ipk >= 3.51) return 'Dengan Pujian (Cumlaude)';
        if ($ipk >= 3.01) return 'Sangat Memuaskan';
        if ($ipk >= 2.76) return 'Memuaskan';
        if ($ipk >= 2.00) return 'Cukup';
        return 'Kurang';
    }

    // Getters
    public function getId(): string          { return $this->id; }
    public function getMahasiswaId(): string { return $this->mahasiswaId; }
    public function getMataKuliahId(): string{ return $this->mataKuliahId; }
    public function getNilaiAngka(): float   { return $this->nilaiAngka; }
    public function getNilaiHuruf(): string  { return $this->nilaiHuruf; }
    public function getBobotNilai(): float   { return $this->bobotNilai; }
    public function getSks(): int            { return $this->sks; }
    public function getSemester(): string    { return $this->semester; }

    public static function getKonversi(): array { return self::$konversiNilai; }
}
