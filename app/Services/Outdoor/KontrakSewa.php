<?php

namespace App\Services\Outdoor;
/**
 * Interface KontrakSewa
 *
 * Pilar OOP - Abstraction & Polymorphism:
 * Mendefinisikan kontrak perilaku yang wajib dimiliki setiap entitas alat outdoor
 * yang dapat disewakan.
 *
 * SOLID - DIP (Dependency Inversion Principle) & SRP:
 * LayananSewa bergantung pada abstraksi kontrak ini, bukan detail subclass tertentu.
 */
interface KontrakSewa
{
    /**
     * Identitas jenis alat (mis. 'tenda', 'carrier').
     */
    public function getJenis(): string;

    /**
     * Label kategori yang ramah pengguna (mis. 'Tenda Gunung', 'Carrier / Tas Gunung').
     */
    public function getLabelKategori(): string;

    /**
     * Keterangan spesifikasi unik tiap jenis alat (mis. 'Kapasitas 4 Orang', 'Volume 60 Liter').
     */
    public function getDetailSpesifikasi(): string;

    /**
     * Menghitung total tarif sewa sesuai karakteristik masing-masing jenis alat.
     */
    public function hitungTarifSewa(int $jumlahHari, int $jumlahUnit = 1): int;

    /**
     * Menghitung denda kerusakan berdasarkan kondisi pengembalian alat.
     * Kondisi yang didukung: 'baik', 'rusak_ringan', 'rusak_berat', 'hilang'.
     */
    public function hitungDendaKerusakan(string $kondisi, int $jumlahUnit = 1): int;

    /**
     * Menghitung denda keterlambatan pengembalian alat per hari per unit.
     */
    public function hitungDendaTerlambat(int $hariTerlambat, int $jumlahUnit = 1): int;

    /**
     * Mengubah objek menjadi array asosiatif siap serialisasi JSON / API.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array;
}
