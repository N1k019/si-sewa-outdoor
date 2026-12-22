<?php

namespace App\Services\Outdoor;
/**
 * Class TrekkingPole
 *
 * Subclass AlatOutdoor untuk tongkat pendakian (trekking pole).
 * spesifikasi_angka menyatakan panjang maksimal (dalam cm, > 0).
 */
final class TrekkingPole extends AlatOutdoor
{
    public const JENIS = 'trekking_pole';

    /** Tambahan biaya perawatan pengunci untuk trekking pole panjang (>= 130 cm). */
    private const BATAS_PANJANG_CM = 130;
    private const BIAYA_PANJANG = 2000;

    /** Diskon 5% untuk penyewaan minimal 4 hari. */
    private const BATAS_DISKON_HARI = 4;
    private const PERSEN_DISKON_DURASI = 0.05;

    public function getJenis(): string
    {
        return self::JENIS;
    }

    public function getLabelKategori(): string
    {
        return 'Trekking Pole';
    }

    public function getDetailSpesifikasi(): string
    {
        return sprintf('Panjang Maks %d cm', $this->getSpesifikasiAngka());
    }

    public function hitungTarifSewa(int $jumlahHari, int $jumlahUnit = 1): int
    {
        $this->validasiHariDanUnit($jumlahHari, $jumlahUnit);

        $tambahan = $this->getSpesifikasiAngka() >= self::BATAS_PANJANG_CM
            ? self::BIAYA_PANJANG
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
