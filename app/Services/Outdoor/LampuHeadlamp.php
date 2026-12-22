<?php

namespace App\Services\Outdoor;
/**
 * Class LampuHeadlamp
 *
 * Subclass AlatOutdoor untuk headlamp dan lampu tenda.
 * spesifikasi_angka menyatakan tingkat kecerahan (dalam lumen, > 0).
 */
final class LampuHeadlamp extends AlatOutdoor
{
    public const JENIS = 'lampu';

    /** Tambahan biaya baterai/charger untuk lampu terang (>= 500 lumen). */
    private const BATAS_LUMEN_TINGGI = 500;
    private const BIAYA_LUMEN_TINGGI = 2000;

    /** Diskon 5% untuk penyewaan minimal 3 hari. */
    private const BATAS_DISKON_HARI = 3;
    private const PERSEN_DISKON_DURASI = 0.05;

    public function getJenis(): string
    {
        return self::JENIS;
    }

    public function getLabelKategori(): string
    {
        return 'Headlamp / Lampu';
    }

    public function getDetailSpesifikasi(): string
    {
        return sprintf('Kecerahan %d Lumen', $this->getSpesifikasiAngka());
    }

    public function hitungTarifSewa(int $jumlahHari, int $jumlahUnit = 1): int
    {
        $this->validasiHariDanUnit($jumlahHari, $jumlahUnit);

        $tambahan = $this->getSpesifikasiAngka() >= self::BATAS_LUMEN_TINGGI
            ? self::BIAYA_LUMEN_TINGGI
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
