<?php

namespace App\Services\Outdoor;
require_once __DIR__ . '/KontrakSewa.php';

/**
 * Abstract Class AlatOutdoor
 *
 * Pilar OOP:
 * - Abstraction: abstract class yang mengimplementasikan KontrakSewa.
 * - Encapsulation: seluruh properti bersifat private/protected dengan validasi pada setter.
 * - Inheritance: menjadi kelas induk bagi TendaGunung, CarrierTas, dan tipe alat baru lainnya.
 * - Polymorphism: menyediakan metode abstrak yang di-override berbeda pada tiap subclass.
 *
 * SOLID:
 * - SRP: fokus menyimpan state, aturan validasi umum, dan kontrak dasar alat outdoor.
 * - OCP: mendukung penambahan jenis alat baru cukup dengan extends tanpa mengubah kelas ini.
 */
abstract class AlatOutdoor implements KontrakSewa
{
    public const KONDISI_BAIK = 'baik';
    public const KONDISI_RUSAK_RINGAN = 'rusak_ringan';
    public const KONDISI_RUSAK_BERAT = 'rusak_berat';
    public const KONDISI_HILANG = 'hilang';

    /** @var array<int, string> */
    public const KONDISI_VALID = [
        self::KONDISI_BAIK,
        self::KONDISI_RUSAK_RINGAN,
        self::KONDISI_RUSAK_BERAT,
        self::KONDISI_HILANG,
    ];

    protected const PERSEN_DENDA_TERLAMBAT = 0.25;

    private ?int $id;
    private string $kode;
    private string $nama;
    private int $tarifHarian;
    private int $stok;
    private int $spesifikasiAngka;
    private string $deskripsi;

    public function __construct(
        string $kode,
        string $nama,
        int $tarifHarian,
        int $stok,
        int $spesifikasiAngka,
        string $deskripsi = '',
        ?int $id = null
    ) {
        $this->id = $id;
        $this->setKode($kode);
        $this->setNama($nama);
        $this->setTarifHarian($tarifHarian);
        $this->setStok($stok);
        $this->setSpesifikasiAngka($spesifikasiAngka);
        $this->setDeskripsi($deskripsi);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): void
    {
        if ($id !== null && $id <= 0) {
            throw new InvalidArgumentException('ID alat harus berupa bilangan bulat positif.');
        }
        $this->id = $id;
    }

    public function getKode(): string
    {
        return $this->kode;
    }

    public function setKode(string $kode): void
    {
        $bersih = strtoupper(trim($kode));
        if ($bersih === '' || strlen($bersih) > 20) {
            throw new InvalidArgumentException('Kode alat wajib diisi (maksimal 20 karakter).');
        }
        $this->kode = $bersih;
    }

    public function getNama(): string
    {
        return $this->nama;
    }

    public function setNama(string $nama): void
    {
        $bersih = trim($nama);
        if ($bersih === '' || strlen($bersih) > 120) {
            throw new InvalidArgumentException('Nama alat wajib diisi (maksimal 120 karakter).');
        }
        $this->nama = $bersih;
    }

    public function getTarifHarian(): int
    {
        return $this->tarifHarian;
    }

    public function setTarifHarian(int $tarifHarian): void
    {
        if ($tarifHarian <= 0) {
            throw new InvalidArgumentException('Tarif harian harus lebih besar dari 0.');
        }
        $this->tarifHarian = $tarifHarian;
    }

    public function getStok(): int
    {
        return $this->stok;
    }

    public function setStok(int $stok): void
    {
        if ($stok < 0) {
            throw new InvalidArgumentException('Stok alat tidak boleh bernilai negatif.');
        }
        $this->stok = $stok;
    }

    public function getSpesifikasiAngka(): int
    {
        return $this->spesifikasiAngka;
    }

    /**
     * Validasi wajib: spesifikasi_angka (kapasitas orang / volume liter) harus > 0.
     */
    public function setSpesifikasiAngka(int $spesifikasiAngka): void
    {
        if ($spesifikasiAngka <= 0) {
            throw new InvalidArgumentException('spesifikasi_angka harus lebih besar dari 0.');
        }
        $this->spesifikasiAngka = $spesifikasiAngka;
    }

    public function getDeskripsi(): string
    {
        return $this->deskripsi;
    }

    public function setDeskripsi(string $deskripsi): void
    {
        $this->deskripsi = trim($deskripsi);
    }

    /**
     * Memvalidasi dan menormalisasi kondisi pengembalian alat.
     */
    public static function validasiKondisi(string $kondisi): string
    {
        $normal = strtolower(trim($kondisi));
        if (!in_array($normal, self::KONDISI_VALID, true)) {
            throw new InvalidArgumentException(
                sprintf(
                    'Kondisi pengembalian "%s" tidak valid. Pilihan: %s.',
                    $kondisi,
                    implode(', ', self::KONDISI_VALID)
                )
            );
        }

        return $normal;
    }

    /**
     * Memastikan durasi hari dan jumlah unit valid (> 0).
     */
    protected function validasiHariDanUnit(int $jumlahHari, int $jumlahUnit): void
    {
        if ($jumlahHari <= 0) {
            throw new InvalidArgumentException('Lama sewa harus lebih besar dari 0 hari.');
        }
        if ($jumlahUnit <= 0) {
            throw new InvalidArgumentException('Jumlah unit harus lebih besar dari 0.');
        }
    }

    /**
     * Perhitungan denda keterlambatan default (dapat di-override oleh subclass).
     */
    public function hitungDendaTerlambat(int $hariTerlambat, int $jumlahUnit = 1): int
    {
        if ($hariTerlambat <= 0) {
            return 0;
        }
        if ($jumlahUnit <= 0) {
            throw new InvalidArgumentException('Jumlah unit harus lebih besar dari 0.');
        }

        $dendaPerHari = (int) round($this->tarifHarian * static::PERSEN_DENDA_TERLAMBAT);
        return $dendaPerHari * $hariTerlambat * $jumlahUnit;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'kode' => $this->kode,
            'nama' => $this->nama,
            'jenis' => $this->getJenis(),
            'kategori' => $this->getLabelKategori(),
            'tarif_harian' => $this->tarifHarian,
            'tarif_efektif_1_hari' => $this->hitungTarifSewa(1, 1),
            'stok' => $this->stok,
            'spesifikasi_angka' => $this->spesifikasiAngka,
            'detail_spesifikasi' => $this->getDetailSpesifikasi(),
            'deskripsi' => $this->deskripsi,
        ];
    }

    abstract public function getJenis(): string;

    abstract public function getLabelKategori(): string;

    abstract public function getDetailSpesifikasi(): string;

    abstract public function hitungTarifSewa(int $jumlahHari, int $jumlahUnit = 1): int;

    abstract public function hitungDendaKerusakan(string $kondisi, int $jumlahUnit = 1): int;
}
