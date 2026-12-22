<?php

namespace App\Services\Outdoor;
/**
 * Class CarrierTas
 *
 * Pilar OOP:
 * - Inheritance: mewarisi sifat & validasi dari AlatOutdoor.
 * - Polymorphism: meng-override perhitungan tarif sewa (berdasarkan volume liter)
 *   serta denda kerusakan khusus carrier (termasuk rusak_berat).
 */
final class CarrierTas extends AlatOutdoor
{
    public const JENIS = 'carrier';

    /** Tambahan biaya perawatan frame & rain cover jika volume >= 60 liter. */
    private const BATAS_VOLUME_BESAR = 60;
    private const BIAYA_VOLUME_BESAR = 5000;

    /** Diskon 5% untuk penyewaan carrier minimal 4 hari. */
    private const BATAS_DISKON_HARI = 4;
    private const PERSEN_DISKON_DURASI = 0.05;

    public function getJenis(): string
    {
        return self::JENIS;
    }

    public function getLabelKategori(): string
    {
        return 'Carrier / Tas Gunung';
    }

    public function getDetailSpesifikasi(): string
    {
        return sprintf('Volume %d Liter', $this->getSpesifikasiAngka());
    }

    /**
     * Menghitung tarif sewa tas carrier:
     * - Biaya tambahan Rp 5.000/hari untuk carrier bervolume >= 60L.
     * - Diskon durasi 5% jika lama sewa >= 4 hari.
     */
    public function hitungTarifSewa(int $jumlahHari, int $jumlahUnit = 1): int
    {
        $this->validasiHariDanUnit($jumlahHari, $jumlahUnit);

        $tambahan = $this->getSpesifikasiAngka() >= self::BATAS_VOLUME_BESAR
            ? self::BIAYA_VOLUME_BESAR
            : 0;
        $tarifPerHari = $this->getTarifHarian() + $tambahan;
        $subtotal = $tarifPerHari * $jumlahHari * $jumlahUnit;

        if ($jumlahHari >= self::BATAS_DISKON_HARI) {
            $subtotal = (int) round($subtotal * (1 - self::PERSEN_DISKON_DURASI));
        }

        return $subtotal;
    }

    /**
     * Denda kerusakan khusus carrier/tas gunung berdasarkan kondisi pengembalian.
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
            self::KONDISI_RUSAK_RINGAN => (int) round($tarifDasar * 0.40),
            self::KONDISI_RUSAK_BERAT => (int) round($tarifDasar * 2.00),
            self::KONDISI_HILANG => $tarifDasar * 8,
        };

        return $dendaPerUnit * $jumlahUnit;
    }
}
