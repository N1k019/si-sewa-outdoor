<?php

namespace App\Services\Outdoor;
/**
 * Class KomporCamping
 *
 * Subclass AlatOutdoor untuk kompor portable camping/pendakian.
 * spesifikasi_angka menyatakan jumlah tungku (> 0).
 */
final class KomporCamping extends AlatOutdoor
{
    public const JENIS = 'kompor';

    /** Tambahan biaya perawatan per tungku tambahan di atas 1 tungku. */
    private const BIAYA_PER_TUNGKU_TAMBAHAN = 3000;

    /** Diskon 5% untuk penyewaan minimal 3 hari. */
    private const BATAS_DISKON_HARI = 3;
    private const PERSEN_DISKON_DURASI = 0.05;

    public function getJenis(): string
    {
        return self::JENIS;
    }

    public function getLabelKategori(): string
    {
        return 'Kompor Portable';
    }

    public function getDetailSpesifikasi(): string
    {
        return sprintf('%d Tungku', $this->getSpesifikasiAngka());
    }

    public function hitungTarifSewa(int $jumlahHari, int $jumlahUnit = 1): int
    {
        $this->validasiHariDanUnit($jumlahHari, $jumlahUnit);

        $tungkuLebih = max(0, $this->getSpesifikasiAngka() - 1);
        $tarifPerHari = $this->getTarifHarian() + ($tungkuLebih * self::BIAYA_PER_TUNGKU_TAMBAHAN);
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
