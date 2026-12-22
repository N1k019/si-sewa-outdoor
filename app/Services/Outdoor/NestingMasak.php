<?php

namespace App\Services\Outdoor;
/**
 * Class NestingMasak
 *
 * Subclass AlatOutdoor untuk nesting / cooking set peralatan masak camping.
 * spesifikasi_angka menyatakan jumlah komponen/pcs dalam set (> 0).
 */
final class NestingMasak extends AlatOutdoor
{
    public const JENIS = 'nesting';

    /** Tambahan biaya pencucian & pengecekan untuk set besar (>= 5 pcs). */
    private const BATAS_ISI_BESAR = 5;
    private const BIAYA_ISI_BESAR = 1500;

    /** Diskon 5% untuk penyewaan minimal 3 hari. */
    private const BATAS_DISKON_HARI = 3;
    private const PERSEN_DISKON_DURASI = 0.05;

    public function getJenis(): string
    {
        return self::JENIS;
    }

    public function getLabelKategori(): string
    {
        return 'Nesting / Alat Masak';
    }

    public function getDetailSpesifikasi(): string
    {
        return sprintf('Isi %d Pcs', $this->getSpesifikasiAngka());
    }

    public function hitungTarifSewa(int $jumlahHari, int $jumlahUnit = 1): int
    {
        $this->validasiHariDanUnit($jumlahHari, $jumlahUnit);

        $tambahan = $this->getSpesifikasiAngka() >= self::BATAS_ISI_BESAR
            ? self::BIAYA_ISI_BESAR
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
            self::KONDISI_RUSAK_RINGAN => (int) round($tarifDasar * 0.40),
            self::KONDISI_RUSAK_BERAT => (int) round($tarifDasar * 2.00),
            self::KONDISI_HILANG => $tarifDasar * 8,
        };

        return $dendaPerUnit * $jumlahUnit;
    }
}
