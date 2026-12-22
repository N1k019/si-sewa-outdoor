<?php

namespace App\Services\Outdoor;
/**
 * Class TendaGunung
 *
 * Pilar OOP:
 * - Inheritance: mewarisi sifat & validasi dari AlatOutdoor.
 * - Polymorphism: meng-override perhitungan tarif sewa (berdasarkan kapasitas orang)
 *   serta denda kerusakan khusus tenda (termasuk rusak_berat).
 */
final class TendaGunung extends AlatOutdoor
{
    public const JENIS = 'tenda';

    /** Biaya tambahan perawatan frame & seam seal per orang di atas kapasitas 2 orang. */
    private const BIAYA_PERAWATAN_PER_ORANG = 2500;

    /** Diskon 10% untuk penyewaan tenda minimal 3 hari. */
    private const BATAS_DISKON_HARI = 3;
    private const PERSEN_DISKON_DURASI = 0.10;

    public function getJenis(): string
    {
        return self::JENIS;
    }

    public function getLabelKategori(): string
    {
        return 'Tenda Gunung';
    }

    public function getDetailSpesifikasi(): string
    {
        return sprintf('Kapasitas %d Orang', $this->getSpesifikasiAngka());
    }

    /**
     * Menghitung tarif sewa tenda gunung:
     * - Tambahan biaya perawatan jika kapasitas > 2 orang.
     * - Diskon durasi 10% jika lama sewa >= 3 hari.
     */
    public function hitungTarifSewa(int $jumlahHari, int $jumlahUnit = 1): int
    {
        $this->validasiHariDanUnit($jumlahHari, $jumlahUnit);

        $kapasitasLebih = max(0, $this->getSpesifikasiAngka() - 2);
        $tarifPerHari = $this->getTarifHarian() + ($kapasitasLebih * self::BIAYA_PERAWATAN_PER_ORANG);
        $subtotal = $tarifPerHari * $jumlahHari * $jumlahUnit;

        if ($jumlahHari >= self::BATAS_DISKON_HARI) {
            $subtotal = (int) round($subtotal * (1 - self::PERSEN_DISKON_DURASI));
        }

        return $subtotal;
    }

    /**
     * Denda kerusakan khusus tenda gunung berdasarkan kondisi pengembalian.
     */
    public function hitungDendaKerusakan(string $kondisi, int $jumlahUnit = 1): int
    {
        if ($jumlahUnit <= 0) {
            throw new InvalidArgumentException('Jumlah unit harus lebih besar dari 0.');
        }

        $kondisiValid = self::validasiKondisi($kondisi);
        $tarifDasar = $this->getTarifHarian();

        $dendaPerUnit = match ($kondisiValid) {
            self::KONDISI_BAIK => 0,
            self::KONDISI_RUSAK_RINGAN => (int) round($tarifDasar * 0.50),
            self::KONDISI_RUSAK_BERAT => (int) round($tarifDasar * 2.50),
            self::KONDISI_HILANG => $tarifDasar * 10,
        };

        return $dendaPerUnit * $jumlahUnit;
    }
}
