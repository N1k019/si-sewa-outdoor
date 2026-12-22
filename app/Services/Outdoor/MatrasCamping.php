<?php

namespace App\Services\Outdoor;
/**
 * Class MatrasCamping
 *
 * Subclass AlatOutdoor untuk matras camping/tidur outdoor.
 * spesifikasi_angka menyatakan ketebalan matras (dalam mm, > 0).
 */
final class MatrasCamping extends AlatOutdoor
{
    public const JENIS = 'matras';

    /** Tambahan biaya perawatan untuk matras tebal (>= 10 mm). */
    private const BATAS_TEBAL_MM = 10;
    private const BIAYA_MATRAS_TEBAL = 1000;

    /** Diskon 10% untuk penyewaan minimal 4 hari. */
    private const BATAS_DISKON_HARI = 4;
    private const PERSEN_DISKON_DURASI = 0.10;

    public function getJenis(): string
    {
        return self::JENIS;
    }

    public function getLabelKategori(): string
    {
        return 'Matras Camping';
    }

    public function getDetailSpesifikasi(): string
    {
        return sprintf('Tebal %d mm', $this->getSpesifikasiAngka());
    }

    public function hitungTarifSewa(int $jumlahHari, int $jumlahUnit = 1): int
    {
        $this->validasiHariDanUnit($jumlahHari, $jumlahUnit);

        $tambahan = $this->getSpesifikasiAngka() >= self::BATAS_TEBAL_MM
            ? self::BIAYA_MATRAS_TEBAL
            : 0;
        $tarifPerHari = $this->getTarifHarian() + $tambahan;
        $subtotal = $tarifPerHari * $jumlahHari * $jumlahUnit;

        if ($jumlahHari >= self::BATAS_DISKON_HARI) {
            $subtotal = (int) round($subtotal * (1 - self::PERSEN_DISKON_DURASI));
        }

        return $subtotal;
    }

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
