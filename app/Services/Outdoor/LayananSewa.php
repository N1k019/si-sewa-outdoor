<?php

namespace App\Services\Outdoor;

use PDO;
/**
 * Class LayananSewa
 *
 * SOLID:
 * - SRP (Single Responsibility Principle): menangani logika bisnis & orkestrasi data
 *   katalog alat serta transaksi sewa/pengembalian.
 * - OCP (Open/Closed Principle): tipe alat baru dapat didaftarkan melalui
 *   daftarkanTipeAlat() tanpa mengubah logika inti perhitungan sewa atau denda.
 * - DIP (Dependency Inversion Principle): menerima PDO melalui Dependency Injection
 *   dan memproses objek berdasarkan kontrak abstraksi KontrakSewa / AlatOutdoor.
 */
final class LayananSewa
{
    private PDO $pdo;

    /**
     * Registry factory pemetaan jenis -> callable pembuat objek KontrakSewa.
     *
     * @var array<string, callable(array<string, mixed>): AlatOutdoor>
     */
    private static array $registryTipe = [];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        self::pastikanTipeDefaultTerdaftar();
    }

    /**
     * Mendaftarkan tipe alat outdoor baru (OCP extension point).
     *
     * @param callable(array<string, mixed>): AlatOutdoor $factory
     */
    public static function daftarkanTipeAlat(string $jenis, callable $factory): void
    {
        $kunci = strtolower(trim($jenis));
        if ($kunci === '') {
            throw new InvalidArgumentException('Nama jenis alat tidak boleh kosong.');
        }
        self::$registryTipe[$kunci] = $factory;
    }

    /**
     * @return array<int, string>
     */
    public static function getDaftarJenisTerdaftar(): array
    {
        self::pastikanTipeDefaultTerdaftar();
        return array_keys(self::$registryTipe);
    }

    private static function pastikanTipeDefaultTerdaftar(): void
    {
        if (self::$registryTipe !== []) {
            return;
        }

        self::$registryTipe[TendaGunung::JENIS] = static fn (array $row): AlatOutdoor => new TendaGunung(
            (string) $row['kode'],
            (string) $row['nama'],
            (int) $row['tarif_harian'],
            (int) $row['stok'],
            (int) $row['spesifikasi_angka'],
            (string) ($row['deskripsi'] ?? ''),
            isset($row['id']) ? (int) $row['id'] : null
        );

        self::$registryTipe[CarrierTas::JENIS] = static fn (array $row): AlatOutdoor => new CarrierTas(
            (string) $row['kode'],
            (string) $row['nama'],
            (int) $row['tarif_harian'],
            (int) $row['stok'],
            (int) $row['spesifikasi_angka'],
            (string) ($row['deskripsi'] ?? ''),
            isset($row['id']) ? (int) $row['id'] : null
        );

        self::$registryTipe[SleepingBag::JENIS] = static fn (array $row): AlatOutdoor => new SleepingBag(
            (string) $row['kode'],
            (string) $row['nama'],
            (int) $row['tarif_harian'],
            (int) $row['stok'],
            (int) $row['spesifikasi_angka'],
            (string) ($row['deskripsi'] ?? ''),
            isset($row['id']) ? (int) $row['id'] : null
        );

        self::$registryTipe[MatrasCamping::JENIS] = static fn (array $row): AlatOutdoor => new MatrasCamping(
            (string) $row['kode'],
            (string) $row['nama'],
            (int) $row['tarif_harian'],
            (int) $row['stok'],
            (int) $row['spesifikasi_angka'],
            (string) ($row['deskripsi'] ?? ''),
            isset($row['id']) ? (int) $row['id'] : null
        );

        self::$registryTipe[KomporCamping::JENIS] = static fn (array $row): AlatOutdoor => new KomporCamping(
            (string) $row['kode'],
            (string) $row['nama'],
            (int) $row['tarif_harian'],
            (int) $row['stok'],
            (int) $row['spesifikasi_angka'],
            (string) ($row['deskripsi'] ?? ''),
            isset($row['id']) ? (int) $row['id'] : null
        );

        self::$registryTipe[LampuHeadlamp::JENIS] = static fn (array $row): AlatOutdoor => new LampuHeadlamp(
            (string) $row['kode'],
            (string) $row['nama'],
            (int) $row['tarif_harian'],
            (int) $row['stok'],
            (int) $row['spesifikasi_angka'],
            (string) ($row['deskripsi'] ?? ''),
            isset($row['id']) ? (int) $row['id'] : null
        );

        self::$registryTipe[TrekkingPole::JENIS] = static fn (array $row): AlatOutdoor => new TrekkingPole(
            (string) $row['kode'],
            (string) $row['nama'],
            (int) $row['tarif_harian'],
            (int) $row['stok'],
            (int) $row['spesifikasi_angka'],
            (string) ($row['deskripsi'] ?? ''),
            isset($row['id']) ? (int) $row['id'] : null
        );

        self::$registryTipe[NestingMasak::JENIS] = static fn (array $row): AlatOutdoor => new NestingMasak(
            (string) $row['kode'],
            (string) $row['nama'],
            (int) $row['tarif_harian'],
            (int) $row['stok'],
            (int) $row['spesifikasi_angka'],
            (string) ($row['deskripsi'] ?? ''),
            isset($row['id']) ? (int) $row['id'] : null
        );
    }

    /**
     * Factory hydrator: membentuk instance subclass AlatOutdoor sesuai jenis.
     *
     * @param array<string, mixed> $data
     */
    public function buatObjekAlat(array $data): AlatOutdoor
    {
        self::pastikanTipeDefaultTerdaftar();

        $jenis = strtolower(trim((string) ($data['jenis'] ?? '')));
        if (!isset(self::$registryTipe[$jenis])) {
            throw new InvalidArgumentException(
                sprintf(
                    'Jenis alat "%s" tidak dikenali. Pilihan valid: %s.',
                    $jenis,
                    implode(', ', array_keys(self::$registryTipe))
                )
            );
        }

        $spesifikasi = $this->validasiBilanganBulatPositif(
            $data['spesifikasi_angka'] ?? null,
            'spesifikasi_angka'
        );
        $tarif = $this->validasiBilanganBulatPositif(
            $data['tarif_harian'] ?? null,
            'tarif_harian'
        );
        $stok = $this->validasiBilanganBulatNonNegatif(
            $data['stok'] ?? 0,
            'stok'
        );

        $dataNormal = [
            'id' => isset($data['id']) && $data['id'] !== '' ? (int) $data['id'] : null,
            'kode' => (string) ($data['kode'] ?? ''),
            'nama' => (string) ($data['nama'] ?? ''),
            'jenis' => $jenis,
            'tarif_harian' => $tarif,
            'stok' => $stok,
            'spesifikasi_angka' => $spesifikasi,
            'deskripsi' => (string) ($data['deskripsi'] ?? ''),
        ];

        $factory = self::$registryTipe[$jenis];
        return $factory($dataNormal);
    }

    /**
     * Mengambil daftar seluruh objek alat outdoor dari database.
     *
     * @return array<int, AlatOutdoor>
     */
    public function daftarAlat(?string $filterJenis = null): array
    {
        if ($filterJenis !== null && trim($filterJenis) !== '') {
            $jenis = strtolower(trim($filterJenis));
            $stmt = $this->pdo->prepare(
                'SELECT * FROM equipment WHERE jenis = :jenis ORDER BY id ASC'
            );
            $stmt->execute([':jenis' => $jenis]);
        } else {
            $stmt = $this->pdo->query('SELECT * FROM equipment ORDER BY id ASC');
        }

        $hasil = [];
        foreach ($stmt->fetchAll() as $row) {
            $hasil[] = $this->buatObjekAlat($row);
        }

        return $hasil;
    }

    public function cariAlatById(int $id, bool $forUpdate = false): ?AlatOutdoor
    {
        $sql = 'SELECT * FROM equipment WHERE id = :id' . ($forUpdate ? ' FOR UPDATE' : '');
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row ? $this->buatObjekAlat($row) : null;
    }

    public function cariAlatByKode(string $kode): ?AlatOutdoor
    {
        $stmt = $this->pdo->prepare('SELECT * FROM equipment WHERE kode = :kode');
        $stmt->execute([':kode' => strtoupper(trim($kode))]);
        $row = $stmt->fetch();

        return $row ? $this->buatObjekAlat($row) : null;
    }

    /**
     * Menambahkan alat outdoor baru ke database.
     *
     * @param array<string, mixed> $input
     */
    public function tambahAlat(array $input): AlatOutdoor
    {
        $alat = $this->buatObjekAlat($input);

        if ($this->cariAlatByKode($alat->getKode()) !== null) {
            throw new DomainException(
                sprintf('Kode alat "%s" sudah terdaftar.', $alat->getKode())
            );
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO equipment (kode, nama, jenis, tarif_harian, stok, spesifikasi_angka, deskripsi)
             VALUES (:kode, :nama, :jenis, :tarif_harian, :stok, :spesifikasi_angka, :deskripsi)'
        );
        $stmt->execute([
            ':kode' => $alat->getKode(),
            ':nama' => $alat->getNama(),
            ':jenis' => $alat->getJenis(),
            ':tarif_harian' => $alat->getTarifHarian(),
            ':stok' => $alat->getStok(),
            ':spesifikasi_angka' => $alat->getSpesifikasiAngka(),
            ':deskripsi' => $alat->getDeskripsi(),
        ]);

        $alat->setId((int) $this->pdo->lastInsertId());
        return $alat;
    }

    /**
     * Memperbarui data alat outdoor yang sudah ada.
     *
     * @param array<string, mixed> $input
     */
    public function perbaruiAlat(int $id, array $input): AlatOutdoor
    {
        $existing = $this->cariAlatById($id, true);
        if ($existing === null) {
            throw new OutOfBoundsException('Data alat tidak ditemukan.');
        }

        $merged = [
            'id' => $id,
            'kode' => $input['kode'] ?? $existing->getKode(),
            'nama' => $input['nama'] ?? $existing->getNama(),
            'jenis' => $input['jenis'] ?? $existing->getJenis(),
            'tarif_harian' => $input['tarif_harian'] ?? $existing->getTarifHarian(),
            'stok' => $input['stok'] ?? $existing->getStok(),
            'spesifikasi_angka' => $input['spesifikasi_angka'] ?? $existing->getSpesifikasiAngka(),
            'deskripsi' => $input['deskripsi'] ?? $existing->getDeskripsi(),
        ];

        $alat = $this->buatObjekAlat($merged);

        $cekKode = $this->pdo->prepare(
            'SELECT id FROM equipment WHERE kode = :kode AND id != :id LIMIT 1'
        );
        $cekKode->execute([
            ':kode' => $alat->getKode(),
            ':id' => $id,
        ]);
        if ($cekKode->fetchColumn() !== false) {
            throw new DomainException(
                sprintf('Kode alat "%s" sudah digunakan oleh alat lain.', $alat->getKode())
            );
        }

        $stmt = $this->pdo->prepare(
            'UPDATE equipment
             SET kode = :kode,
                 nama = :nama,
                 jenis = :jenis,
                 tarif_harian = :tarif_harian,
                 stok = :stok,
                 spesifikasi_angka = :spesifikasi_angka,
                 deskripsi = :deskripsi
             WHERE id = :id'
        );
        $stmt->execute([
            ':id' => $id,
            ':kode' => $alat->getKode(),
            ':nama' => $alat->getNama(),
            ':jenis' => $alat->getJenis(),
            ':tarif_harian' => $alat->getTarifHarian(),
            ':stok' => $alat->getStok(),
            ':spesifikasi_angka' => $alat->getSpesifikasiAngka(),
            ':deskripsi' => $alat->getDeskripsi(),
        ]);

        return $alat;
    }

    /**
     * Menghapus alat outdoor jika tidak memiliki riwayat transaksi.
     */
    public function hapusAlat(int $id): void
    {
        $existing = $this->cariAlatById($id, true);
        if ($existing === null) {
            throw new OutOfBoundsException('Data alat tidak ditemukan.');
        }

        $cekRelasi = $this->pdo->prepare(
            'SELECT COUNT(*) FROM rentals WHERE equipment_id = :id'
        );
        $cekRelasi->execute([':id' => $id]);
        if ((int) $cekRelasi->fetchColumn() > 0) {
            throw new DomainException(
                'Alat tidak dapat dihapus karena sudah memiliki riwayat transaksi sewa.'
            );
        }

        $stmt = $this->pdo->prepare('DELETE FROM equipment WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    /**
     * Kalkulasi polimorfik berbasis kontrak KontrakSewa (DIP).
     */
    public function hitungEstimasiTarif(KontrakSewa $alat, int $lamaHari, int $jumlahUnit = 1): int
    {
        return $alat->hitungTarifSewa($lamaHari, $jumlahUnit);
    }

    /**
     * Kalkulasi denda kerusakan polimorfik berbasis kontrak KontrakSewa (DIP).
     */
    public function hitungDendaPengembalian(
        KontrakSewa $alat,
        string $kondisi,
        int $hariTerlambat = 0,
        int $jumlahUnit = 1
    ): array {
        $dendaKerusakan = $alat->hitungDendaKerusakan($kondisi, $jumlahUnit);
        $dendaTerlambat = $alat->hitungDendaTerlambat($hariTerlambat, $jumlahUnit);

        return [
            'denda_kerusakan' => $dendaKerusakan,
            'denda_terlambat' => $dendaTerlambat,
            'total_denda' => $dendaKerusakan + $dendaTerlambat,
        ];
    }

    /**
     * Membuat transaksi sewa baru.
     * Pemanggil (api.php) diharapkan mengelola transaksi PDO (beginTransaction/commit/rollBack).
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function buatSewa(array $input): array
    {
        $equipmentId = $this->validasiBilanganBulatPositif(
            $input['equipment_id'] ?? null,
            'equipment_id'
        );
        $namaPenyewa = trim((string) ($input['nama_penyewa'] ?? ''));
        $noTelepon = trim((string) ($input['no_telepon'] ?? ''));
        $jumlahUnit = $this->validasiBilanganBulatPositif(
            $input['jumlah_unit'] ?? 1,
            'jumlah_unit'
        );
        $lamaHari = $this->validasiBilanganBulatPositif(
            $input['lama_hari'] ?? null,
            'lama_hari'
        );
        $tanggalSewaStr = trim((string) ($input['tanggal_sewa'] ?? date('Y-m-d')));
        $catatan = trim((string) ($input['catatan'] ?? ''));

        if ($namaPenyewa === '' || strlen($namaPenyewa) > 120) {
            throw new InvalidArgumentException('Nama penyewa wajib diisi (maksimal 120 karakter).');
        }
        if ($noTelepon === '' || strlen($noTelepon) > 30) {
            throw new InvalidArgumentException('Nomor telepon wajib diisi (maksimal 30 karakter).');
        }

        $tanggalSewa = $this->parseTanggal($tanggalSewaStr, 'tanggal_sewa');
        $tanggalRencana = (clone $tanggalSewa)->modify(sprintf('+%d days', $lamaHari));

        // Lock baris equipment agar pengurangan stok aman dari race condition.
        $alat = $this->cariAlatById($equipmentId, true);
        if ($alat === null) {
            throw new OutOfBoundsException('Alat outdoor yang dipilih tidak ditemukan.');
        }

        if ($alat->getStok() < $jumlahUnit) {
            throw new DomainException(
                sprintf(
                    'Stok "%s" tidak mencukupi. Tersedia: %d unit, diminta: %d unit.',
                    $alat->getNama(),
                    $alat->getStok(),
                    $jumlahUnit
                )
            );
        }

        $totalTarif = $this->hitungEstimasiTarif($alat, $lamaHari, $jumlahUnit);
        $kodeTransaksi = $this->buatKodeTransaksi();

        $stmtInsert = $this->pdo->prepare(
            'INSERT INTO rentals (
                kode_transaksi, equipment_id, nama_penyewa, no_telepon, jumlah_unit,
                lama_hari, tanggal_sewa, tanggal_kembali_rencana, total_tarif,
                denda_terlambat, denda_kerusakan, total_bayar, status, catatan
            ) VALUES (
                :kode_transaksi, :equipment_id, :nama_penyewa, :no_telepon, :jumlah_unit,
                :lama_hari, :tanggal_sewa, :tanggal_kembali_rencana, :total_tarif,
                0, 0, :total_bayar, :status, :catatan
            )'
        );
        $stmtInsert->execute([
            ':kode_transaksi' => $kodeTransaksi,
            ':equipment_id' => $equipmentId,
            ':nama_penyewa' => $namaPenyewa,
            ':no_telepon' => $noTelepon,
            ':jumlah_unit' => $jumlahUnit,
            ':lama_hari' => $lamaHari,
            ':tanggal_sewa' => $tanggalSewa->format('Y-m-d'),
            ':tanggal_kembali_rencana' => $tanggalRencana->format('Y-m-d'),
            ':total_tarif' => $totalTarif,
            ':total_bayar' => $totalTarif,
            ':status' => 'disewa',
            ':catatan' => $catatan,
        ]);

        $rentalId = (int) $this->pdo->lastInsertId();

        $stmtStok = $this->pdo->prepare(
            'UPDATE equipment SET stok = stok - :jumlah WHERE id = :id'
        );
        $stmtStok->execute([
            ':jumlah' => $jumlahUnit,
            ':id' => $equipmentId,
        ]);

        return $this->cariSewaById($rentalId) ?? [];
    }

    /**
     * Memproses pengembalian alat outdoor dan menghitung denda terlambat + kerusakan.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function prosesPengembalian(int $rentalId, array $input): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM rentals WHERE id = :id FOR UPDATE');
        $stmt->execute([':id' => $rentalId]);
        $rental = $stmt->fetch();

        if (!$rental) {
            throw new OutOfBoundsException('Transaksi sewa tidak ditemukan.');
        }

        if ($rental['status'] === 'dikembalikan') {
            throw new DomainException('Transaksi ini sudah dikembalikan sebelumnya.');
        }

        $kondisi = AlatOutdoor::validasiKondisi((string) ($input['kondisi_kembali'] ?? 'baik'));
        $tanggalAktualStr = trim((string) ($input['tanggal_kembali_aktual'] ?? date('Y-m-d')));
        $tanggalAktual = $this->parseTanggal($tanggalAktualStr, 'tanggal_kembali_aktual');
        $tanggalRencana = new DateTimeImmutable((string) $rental['tanggal_kembali_rencana']);
        $catatanTambahan = trim((string) ($input['catatan'] ?? ''));

        $selisihHari = (int) $tanggalRencana->diff($tanggalAktual)->format('%r%a');
        $hariTerlambat = max(0, $selisihHari);

        $alat = $this->cariAlatById((int) $rental['equipment_id'], true);
        if ($alat === null) {
            throw new OutOfBoundsException('Data alat terkait transaksi tidak ditemukan.');
        }

        $jumlahUnit = (int) $rental['jumlah_unit'];
        $rincianDenda = $this->hitungDendaPengembalian($alat, $kondisi, $hariTerlambat, $jumlahUnit);
        $totalBayar = (int) $rental['total_tarif'] + $rincianDenda['total_denda'];

        $catatanFinal = trim((string) ($rental['catatan'] ?? ''));
        if ($catatanTambahan !== '') {
            $catatanFinal = $catatanFinal !== ''
                ? $catatanFinal . ' | Kembali: ' . $catatanTambahan
                : 'Kembali: ' . $catatanTambahan;
        }

        $stmtUpdate = $this->pdo->prepare(
            'UPDATE rentals
             SET tanggal_kembali_aktual = :tanggal_aktual,
                 kondisi_kembali = :kondisi,
                 denda_terlambat = :denda_terlambat,
                 denda_kerusakan = :denda_kerusakan,
                 total_bayar = :total_bayar,
                 status = :status,
                 catatan = :catatan
             WHERE id = :id'
        );
        $stmtUpdate->execute([
            ':id' => $rentalId,
            ':tanggal_aktual' => $tanggalAktual->format('Y-m-d'),
            ':kondisi' => $kondisi,
            ':denda_terlambat' => $rincianDenda['denda_terlambat'],
            ':denda_kerusakan' => $rincianDenda['denda_kerusakan'],
            ':total_bayar' => $totalBayar,
            ':status' => 'dikembalikan',
            ':catatan' => $catatanFinal,
        ]);

        // Kembalikan stok hanya jika alat tidak hilang.
        if ($kondisi !== AlatOutdoor::KONDISI_HILANG) {
            $stmtStok = $this->pdo->prepare(
                'UPDATE equipment SET stok = stok + :jumlah WHERE id = :id'
            );
            $stmtStok->execute([
                ':jumlah' => $jumlahUnit,
                ':id' => (int) $rental['equipment_id'],
            ]);
        }

        return $this->cariSewaById($rentalId) ?? [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function daftarSewa(?string $filterStatus = null): array
    {
        $sql = 'SELECT r.*, e.kode AS equipment_kode, e.nama AS equipment_nama,
                       e.jenis AS equipment_jenis, e.spesifikasi_angka AS equipment_spesifikasi
                FROM rentals r
                INNER JOIN equipment e ON e.id = r.equipment_id';

        if ($filterStatus !== null && trim($filterStatus) !== '') {
            $status = strtolower(trim($filterStatus));
            if (!in_array($status, ['disewa', 'dikembalikan'], true)) {
                throw new InvalidArgumentException('Status filter harus "disewa" atau "dikembalikan".');
            }
            $sql .= ' WHERE r.status = :status ORDER BY r.id DESC';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':status' => $status]);
        } else {
            $sql .= ' ORDER BY r.id DESC';
            $stmt = $this->pdo->query($sql);
        }

        return array_map([$this, 'formatBarisSewa'], $stmt->fetchAll());
    }

    /**
     * @return array<string, mixed>|null
     */
    public function cariSewaById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT r.*, e.kode AS equipment_kode, e.nama AS equipment_nama,
                    e.jenis AS equipment_jenis, e.spesifikasi_angka AS equipment_spesifikasi
             FROM rentals r
             INNER JOIN equipment e ON e.id = r.equipment_id
             WHERE r.id = :id'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row ? $this->formatBarisSewa($row) : null;
    }

    /**
     * Ringkasan statistik untuk dashboard presentasi.
     *
     * @return array<string, int>
     */
    public function ringkasan(): array
    {
        $eq = $this->pdo->query(
            'SELECT COUNT(*) AS total_jenis, COALESCE(SUM(stok), 0) AS total_stok FROM equipment'
        )->fetch();

        $rn = $this->pdo->query(
            "SELECT
                SUM(CASE WHEN status = 'disewa' THEN 1 ELSE 0 END) AS sewa_aktif,
                SUM(CASE WHEN status = 'dikembalikan' THEN 1 ELSE 0 END) AS sewa_selesai,
                COALESCE(SUM(total_bayar), 0) AS total_pendapatan
             FROM rentals"
        )->fetch();

        return [
            'total_jenis_alat' => (int) ($eq['total_jenis'] ?? 0),
            'total_stok_tersedia' => (int) ($eq['total_stok'] ?? 0),
            'sewa_aktif' => (int) ($rn['sewa_aktif'] ?? 0),
            'sewa_selesai' => (int) ($rn['sewa_selesai'] ?? 0),
            'total_pendapatan' => (int) ($rn['total_pendapatan'] ?? 0),
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function formatBarisSewa(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'kode_transaksi' => (string) $row['kode_transaksi'],
            'equipment_id' => (int) $row['equipment_id'],
            'equipment_kode' => (string) $row['equipment_kode'],
            'equipment_nama' => (string) $row['equipment_nama'],
            'equipment_jenis' => (string) $row['equipment_jenis'],
            'equipment_spesifikasi' => (int) $row['equipment_spesifikasi'],
            'nama_penyewa' => (string) $row['nama_penyewa'],
            'no_telepon' => (string) $row['no_telepon'],
            'jumlah_unit' => (int) $row['jumlah_unit'],
            'lama_hari' => (int) $row['lama_hari'],
            'tanggal_sewa' => (string) $row['tanggal_sewa'],
            'tanggal_kembali_rencana' => (string) $row['tanggal_kembali_rencana'],
            'tanggal_kembali_aktual' => $row['tanggal_kembali_aktual'],
            'total_tarif' => (int) $row['total_tarif'],
            'kondisi_kembali' => $row['kondisi_kembali'],
            'denda_terlambat' => (int) $row['denda_terlambat'],
            'denda_kerusakan' => (int) $row['denda_kerusakan'],
            'total_bayar' => (int) $row['total_bayar'],
            'status' => (string) $row['status'],
            'catatan' => (string) ($row['catatan'] ?? ''),
        ];
    }

    private function buatKodeTransaksi(): string
    {
        return sprintf('SW-%s-%s', date('Ymd'), strtoupper(substr(bin2hex(random_bytes(3)), 0, 6)));
    }

    private function parseTanggal(string $value, string $field): DateTimeImmutable
    {
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();
        if (
            $dt === false
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $dt->format('Y-m-d') !== $value
        ) {
            throw new InvalidArgumentException(
                sprintf('Format %s tidak valid. Gunakan format YYYY-MM-DD.', $field)
            );
        }

        return $dt;
    }

    private function validasiBilanganBulatPositif(mixed $value, string $field): int
    {
        if (filter_var($value, FILTER_VALIDATE_INT) === false || (int) $value <= 0) {
            throw new InvalidArgumentException(
                sprintf('%s harus berupa bilangan bulat lebih besar dari 0.', $field)
            );
        }

        return (int) $value;
    }

    private function validasiBilanganBulatNonNegatif(mixed $value, string $field): int
    {
        if (filter_var($value, FILTER_VALIDATE_INT) === false || (int) $value < 0) {
            throw new InvalidArgumentException(
                sprintf('%s harus berupa bilangan bulat >= 0.', $field)
            );
        }

        return (int) $value;
    }
}
