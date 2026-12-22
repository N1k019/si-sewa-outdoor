<?php

namespace App\Services\Outdoor;
/**
 * Class SleepingBag
 *
 * Subclass AlatOutdoor untuk sleeping bag camping/pendakian.
 * spesifikasi_angka menyatakan batas suhu nyaman (dalam derajat Celsius, > 0).
 */
final class SleepingBag extends AlatOutdoor
{
    public const JENIS = 'sleeping_bag';

    /** Tambahan biaya laundry & perawatan khusus untuk sleeping bag suhu ekstrem (<= 5°C). */
    private const BATAS_SUHU_DINGIN = 5;
    private const BIAYA_PERAWATAN_DINGIN = 2000;

    /** Diskon 10% untuk penyewaan minimal 3 hari. */
    private const BATAS_DISKON_HARI = 3;
    private const PERSEN_DISKON_DURASI = 0.10;

    public function getJenis(): string
    {
        return self::JENIS;
    }

    public function getLabelKategori(): string
    {
        return 'Sleeping Bag';
    }

    public function getDetailSpesifikasi(): string
    {
        return sprintf('Comfort %d°C', $this->getSpesifikasiAngka());
    }

    public function hitungTarifSewa(int $jumlahHari, int $jumlahUnit = 1): int
    {
        $this->validasiHariDanUnit($jumlahHari, $jumlahUnit);

        $tambahan = $this->getSpesifikasiAngka() <= self::BATAS_SUHU_DINGIN
            ? self::BIAYA_PERAWATAN_DINGIN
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
