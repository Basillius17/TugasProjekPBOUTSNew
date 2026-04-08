<?php
/**
 * Interface CetakLaporan
 * Kontrak OOP untuk fitur cetak laporan (polymorphism)
 */
interface CetakLaporan {
    /**
     * Method untuk mencetak laporan
     * Diimplementasikan berbeda oleh setiap class turunan (Polymorphism)
     */
    public function cetakLaporan(): string;

    /**
     * Method untuk mendapatkan data laporan dalam bentuk array
     */
    public function getDataLaporan(): array;
}
