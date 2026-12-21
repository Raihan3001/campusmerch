<?php
require_once __DIR__ . '/basemodel.php';

// =========================================================================
// [PBO - INHERITANCE] Class Order mewarisi properti & method dasar dari BaseModel
// =========================================================================
class Order extends BaseModel {
    // [PBO - ENCAPSULATION] Override properti $table untuk tabel orders
    protected string $table = 'orders';

    // Menyimpan deteksi nama kolom tabel orders secara otomatis
    private bool $isSchemaV2 = false;

    // [PBO - CONSTRUCTOR OVERRIDING] Deteksi otomatis struktur kolom tabel orders yang aktif
    public function __construct() {
        parent::__construct();
        $cols = $this->conn->query("SHOW COLUMNS FROM {$this->table}")->fetchAll(PDO::FETCH_COLUMN);
        if (in_array('kode_invoice', $cols, true)) {
            $this->isSchemaV2 = true;
        }
    }

    // [PBO - ENCAPSULATION] Membuat nomor Virtual Account unik otomatis berdasarkan bank
    private function generateNomorVA(string $metodeBayar): ?string {
        $prefixMap = [
            'va_bca'     => '88010',
            'va_mandiri' => '89020',
            'va_bni'     => '98810',
            'va_bri'     => '26215',
        ];

        if (!isset($prefixMap[$metodeBayar])) {
            return null;
        }

        // Contoh hasil: 8801026122148392
        return $prefixMap[$metodeBayar] . date('ymd') . str_pad((string)random_int(0, 99999), 5, '0', STR_PAD_LEFT);
    }

    // [PBO - TRANSACTIONAL BEHAVIOR] Membuat pesanan baru beserta detail item, metode bayar & update kuota/stok
    public function createOrder(
        int $userId,
        string $metodeAmbil,
        string $alamat,
        array $items,
        string $metodeBayar = 'qris'
    ): array {
        if (empty($items)) {
            return ['status' => false, 'message' => 'Keranjang pesanan masih kosong.'];
        }

        $allowedMetode = ['qris', 'va_bca', 'va_mandiri', 'va_bni', 'va_bri', 'dana', 'tunai'];
        if (!in_array($metodeBayar, $allowedMetode, true)) {
            $metodeBayar = 'qris';
        }

        try {
            $this->conn->beginTransaction();

            $totalHarga = 0;
            $validItems = [];

            foreach ($items as $item) {
                $stmtVar = $this->conn->prepare("
                    SELECT pv.*, p.nama_produk, p.harga, p.tipe 
                    FROM product_variants pv 
                    JOIN products p ON pv.product_id = p.id 
                    WHERE pv.id = :vid FOR UPDATE
                ");
                $stmtVar->execute([':vid' => (int)$item['variant_id']]);
                $variant = $stmtVar->fetch();

                if (!$variant) {
                    throw new Exception("Varian produk tidak ditemukan.");
                }

                $qty = (int)$item['qty'];
                if ($qty <= 0) {
                    throw new Exception("Jumlah pesanan minimal 1 pcs.");
                }

                if ($variant['tipe'] === 'ready_stock' && $variant['stok'] < $qty) {
                    throw new Exception("Stok {$variant['nama_produk']} ({$variant['ukuran']}) tidak mencukupi.");
                }

                $subtotal = $variant['harga'] * $qty;
                $totalHarga += $subtotal;

                $validItems[] = [
                    'variant_id' => $variant['id'],
                    'qty'        => $qty,
                    'harga'      => $variant['harga'],
                    'subtotal'   => $subtotal,
                    'tipe'       => $variant['tipe']
                ];
            }

            $kodeOrder = ($this->isSchemaV2 ? 'INV-' : 'ORD-') . date('Ymd') . '-' . random_int(1000, 9999);
            $nomorVa   = $this->generateNomorVA($metodeBayar);

            if ($this->isSchemaV2) {
                $metodeDb = ($metodeAmbil === 'kirim_kurir' || $metodeAmbil === 'ekspedisi') ? 'ekspedisi' : 'ambil_kampus';
                $stmtOrder = $this->conn->prepare("
                    INSERT INTO {$this->table} (kode_invoice, user_id, total_bayar, metode_ambil, metode_bayar, nomor_va, alamat_kirim, status)
                    VALUES (:kode, :uid, :total, :metode, :metode_bayar, :nomor_va, :alamat, 'menunggu_bayar')
                ");
                $stmtOrder->execute([
                    ':kode'         => $kodeOrder,
                    ':uid'          => $userId,
                    ':total'        => $totalHarga,
                    ':metode'       => $metodeDb,
                    ':metode_bayar' => $metodeBayar,
                    ':nomor_va'     => $nomorVa,
                    ':alamat'       => $metodeDb === 'ekspedisi' ? trim($alamat) : 'Ambil di Sekretariat Kampus'
                ]);
            } else {
                $stmtOrder = $this->conn->prepare("
                    INSERT INTO {$this->table} (kode_order, user_id, total_harga, metode_ambil, metode_bayar, nomor_va, alamat_pengiriman, status_pesanan, status_bayar)
                    VALUES (:kode, :uid, :total, :metode, :metode_bayar, :nomor_va, :alamat, 'MenungguPembayaran', 'BelumBayar')
                ");
                $stmtOrder->execute([
                    ':kode'         => $kodeOrder,
                    ':uid'          => $userId,
                    ':total'        => $totalHarga,
                    ':metode'       => $metodeAmbil,
                    ':metode_bayar' => $metodeBayar,
                    ':nomor_va'     => $nomorVa,
                    ':alamat'       => $metodeAmbil === 'kirim_kurir' ? trim($alamat) : 'Ambil di Sekretariat Kampus'
                ]);
            }

            $orderId = (int)$this->conn->lastInsertId();

            // Deteksi otomatis kolom di tabel order_items
            $itemCols = $this->conn->query("SHOW COLUMNS FROM order_items")->fetchAll(PDO::FETCH_COLUMN);
            $hasHargaSatuan = in_array('harga_satuan', $itemCols, true);
            $hasHarga       = in_array('harga', $itemCols, true);
            $hasSubtotal    = in_array('subtotal', $itemCols, true);

            foreach ($validItems as $vi) {
                if ($hasHargaSatuan && $hasSubtotal) {
                    $stmtDetail = $this->conn->prepare("INSERT INTO order_items (order_id, variant_id, qty, harga_satuan, subtotal) VALUES (:oid, :vid, :qty, :harga, :sub)");
                    $stmtDetail->execute([':oid' => $orderId, ':vid' => $vi['variant_id'], ':qty' => $vi['qty'], ':harga' => $vi['harga'], ':sub' => $vi['subtotal']]);
                } elseif ($hasHarga && $hasSubtotal) {
                    $stmtDetail = $this->conn->prepare("INSERT INTO order_items (order_id, variant_id, qty, harga, subtotal) VALUES (:oid, :vid, :qty, :harga, :sub)");
                    $stmtDetail->execute([':oid' => $orderId, ':vid' => $vi['variant_id'], ':qty' => $vi['qty'], ':harga' => $vi['harga'], ':sub' => $vi['subtotal']]);
                } elseif ($hasSubtotal) {
                    $stmtDetail = $this->conn->prepare("INSERT INTO order_items (order_id, variant_id, qty, subtotal) VALUES (:oid, :vid, :qty, :sub)");
                    $stmtDetail->execute([':oid' => $orderId, ':vid' => $vi['variant_id'], ':qty' => $vi['qty'], ':sub' => $vi['subtotal']]);
                } else {
                    $stmtDetail = $this->conn->prepare("INSERT INTO order_items (order_id, variant_id, qty) VALUES (:oid, :vid, :qty)");
                    $stmtDetail->execute([':oid' => $orderId, ':vid' => $vi['variant_id'], ':qty' => $vi['qty']]);
                }

                if ($vi['tipe'] === 'ready_stock') {
                    $this->conn->prepare("UPDATE product_variants SET stok = stok - :qty WHERE id = :vid")
                               ->execute([':qty' => $vi['qty'], ':vid' => $vi['variant_id']]);
                } else {
                    $this->conn->prepare("UPDATE product_variants SET kuota_terkumpul = kuota_terkumpul + :qty WHERE id = :vid")
                               ->execute([':qty' => $vi['qty'], ':vid' => $vi['variant_id']]);
                }
            }

            $this->conn->commit();
            return [
                'status'       => true,
                'kode_order'   => $kodeOrder,
                'metode_bayar' => $metodeBayar,
                'nomor_va'     => $nomorVa,
                'total_harga'  => $totalHarga,
                'message'      => 'Pesanan berhasil dibuat.'
            ];
        } catch (Exception $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            return ['status' => false, 'message' => $e->getMessage()];
        }
    }

    // [PBO - TRANSACTIONAL BEHAVIOR] Membatalkan pesanan milik user, kembalikan stok/kuota, lalu hapus permanen
    public function cancelOrder(int $orderId, int $userId): bool {
        try {
            $this->conn->beginTransaction();

            // Pastikan pesanan milik user ini dan masih menunggu pembayaran
            if ($this->isSchemaV2) {
                $stmtCheck = $this->conn->prepare("
                    SELECT id FROM {$this->table}
                    WHERE id = :oid AND user_id = :uid AND status = 'menunggu_bayar'
                    FOR UPDATE
                ");
            } else {
                $stmtCheck = $this->conn->prepare("
                    SELECT id FROM {$this->table}
                    WHERE id = :oid AND user_id = :uid AND status_pesanan = 'MenungguPembayaran'
                    FOR UPDATE
                ");
            }
            $stmtCheck->execute([':oid' => $orderId, ':uid' => $userId]);
            if (!$stmtCheck->fetch()) {
                $this->conn->rollBack();
                return false;
            }

            // Ambil item pesanan untuk mengembalikan stok / kuota
            $stmtItems = $this->conn->prepare("
                SELECT oi.variant_id, oi.qty, p.tipe
                FROM order_items oi
                JOIN product_variants pv ON oi.variant_id = pv.id
                JOIN products p ON pv.product_id = p.id
                WHERE oi.order_id = :oid
            ");
            $stmtItems->execute([':oid' => $orderId]);
            $items = $stmtItems->fetchAll();

            $stmtRestoreStok = $this->conn->prepare("
                UPDATE product_variants SET stok = stok + :qty WHERE id = :vid
            ");
            $stmtRestoreKuota = $this->conn->prepare("
                UPDATE product_variants SET kuota_terkumpul = GREATEST(0, kuota_terkumpul - :qty) WHERE id = :vid
            ");

            foreach ($items as $item) {
                if ($item['tipe'] === 'ready_stock') {
                    $stmtRestoreStok->execute([
                        ':qty' => (int)$item['qty'],
                        ':vid' => (int)$item['variant_id']
                    ]);
                } else {
                    $stmtRestoreKuota->execute([
                        ':qty' => (int)$item['qty'],
                        ':vid' => (int)$item['variant_id']
                    ]);
                }
            }

            // Hapus item pesanan terlebih dahulu agar tidak kena error foreign key
            $this->conn->prepare("DELETE FROM order_items WHERE order_id = :oid")
                       ->execute([':oid' => $orderId]);

            // Hapus pesanan utama dari tabel orders
            $this->conn->prepare("DELETE FROM {$this->table} WHERE id = :oid AND user_id = :uid")
                       ->execute([':oid' => $orderId, ':uid' => $userId]);

            $this->conn->commit();
            return true;
        } catch (Exception $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            return false;
        }
    }

    // Mengambil daftar pesanan (otomatis membersihkan pesanan Dibatalkan & menyesuaikan kedua versi kolom)
    public function getOrders(?int $userId = null): array {
        if ($this->isSchemaV2) {
            $this->conn->exec("
                DELETE FROM order_items
                WHERE order_id IN (SELECT id FROM {$this->table} WHERE status IN ('dibatalkan', 'Dibatalkan'))
            ");
            $this->conn->exec("DELETE FROM {$this->table} WHERE status IN ('dibatalkan', 'Dibatalkan')");
        } else {
            $this->conn->exec("
                DELETE FROM order_items
                WHERE order_id IN (SELECT id FROM {$this->table} WHERE status_pesanan = 'Dibatalkan' OR status_bayar = 'Dibatalkan')
            ");
            $this->conn->exec("DELETE FROM {$this->table} WHERE status_pesanan = 'Dibatalkan' OR status_bayar = 'Dibatalkan'");
        }

        $alias = $this->isSchemaV2
            ? "o.kode_invoice AS kode_order, o.total_bayar AS total_harga, o.alamat_kirim AS alamat_pengiriman, o.status AS status_pesanan, o.status AS status_bayar,"
            : "";

        $sql = "
            SELECT o.*, {$alias}
                   u.nama_lengkap, u.nim, u.no_wa,
                   GROUP_CONCAT(CONCAT(p.nama_produk, ' (', pv.ukuran, ' x', oi.qty, ')') SEPARATOR ', ') AS rincian_item
            FROM {$this->table} o
            JOIN users u ON o.user_id = u.id
            JOIN order_items oi ON o.id = oi.order_id
            JOIN product_variants pv ON oi.variant_id = pv.id
            JOIN products p ON pv.product_id = p.id
        ";
        if ($userId !== null) {
            $sql .= "WHERE o.user_id = :uid ";
        }
        $sql .= "GROUP BY o.id ORDER BY o.id DESC";

        $stmt = $this->conn->prepare($sql);
        if ($userId !== null) {
            $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // Unggah bukti transfer pembayaran oleh Mahasiswa (dengan validasi MIME & ukuran)
    public function uploadBuktiBayar(string $kodeOrder, array $file, ?int $userId = null): array {
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            return ['status' => false, 'message' => 'Pilih file gambar bukti transfer terlebih dahulu.'];
        }

        // Batas ukuran file maksimal 2 MB
        if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
            return ['status' => false, 'message' => 'Ukuran file maksimal 2 MB.'];
        }

        // Validasi MIME type asli file (bukan hanya ekstensi)
        $allowedMimes = [
            'image/jpeg'      => 'jpg',
            'image/png'       => 'png',
            'image/webp'      => 'webp',
            'application/pdf' => 'pdf',
        ];
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($file['tmp_name']);
        if (!isset($allowedMimes[$mime])) {
            return ['status' => false, 'message' => 'Format file harus JPG, PNG, WEBP, atau PDF.'];
        }

        $dir = __DIR__ . '/../uploads/payments/';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $safeKode = preg_replace('/[^A-Za-z0-9_-]/', '', $kodeOrder);
        $fileName = "PAY_" . $safeKode . "_" . bin2hex(random_bytes(4)) . "." . $allowedMimes[$mime];

        if (move_uploaded_file($file['tmp_name'], $dir . $fileName)) {
            if ($this->isSchemaV2) {
                $sql = "UPDATE {$this->table} SET bukti_bayar = :bukti, status = 'menunggu_verifikasi' WHERE kode_invoice = :kode";
            } else {
                $sql = "UPDATE {$this->table} SET bukti_bayar = :bukti, status_bayar = 'MenungguVerifikasi' WHERE kode_order = :kode";
            }

            $params = [':bukti' => $fileName, ':kode' => $kodeOrder];
            if ($userId !== null) {
                $sql .= " AND user_id = :uid";
                $params[':uid'] = $userId;
            }

            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return ['status' => true, 'message' => 'Bukti pembayaran berhasil diunggah. Menunggu verifikasi Admin.'];
        }
        return ['status' => false, 'message' => 'Gagal mengunggah bukti pembayaran.'];
    }

    // Verifikasi pembayaran oleh Admin
    public function verifikasiPembayaran(int $orderId, string $keputusan): bool {
        if (!in_array($keputusan, ['Lunas', 'Ditolak'], true)) {
            return false;
        }

        if ($this->isSchemaV2) {
            $statusBaru = $keputusan === 'Lunas' ? 'diproses' : 'ditolak';
            $stmt = $this->conn->prepare("UPDATE {$this->table} SET status = :st WHERE id = :id");
            return $stmt->execute([':st' => $statusBaru, ':id' => $orderId]);
        }

        $statusBayar = $keputusan === 'Lunas' ? 'Lunas' : 'Ditolak';
        $statusOrder = $keputusan === 'Lunas' ? 'DiprosesProduksi' : 'MenungguPembayaran';
        $stmt = $this->conn->prepare("UPDATE {$this->table} SET status_bayar = :sb, status_pesanan = :sp WHERE id = :id");
        return $stmt->execute([':sb' => $statusBayar, ':sp' => $statusOrder, ':id' => $orderId]);
    }

    // Update progres status pesanan (opsional filter user_id agar mahasiswa hanya bisa ubah miliknya)
    public function updateStatusPesanan(int $orderId, string $status, ?int $userId = null): bool {
        $col = $this->isSchemaV2 ? 'status' : 'status_pesanan';
        $sql = "UPDATE {$this->table} SET {$col} = :sp WHERE id = :id";
        $params = [':sp' => $status, ':id' => $orderId];

        if ($userId !== null) {
            $sql .= " AND user_id = :uid";
            $params[':uid'] = $userId;
        }

        $stmt = $this->conn->prepare($sql);
        return $stmt->execute($params);
    }

    // Rekap total produksi per produk dan ukuran untuk Vendor konveksi
    public function getRekapUkuranVendor(): array {
        $where = $this->isSchemaV2
            ? "o.status IN ('diproses', 'siap_diambil', 'selesai', 'DiprosesProduksi', 'SiapDiambil', 'Selesai', 'Lunas')"
            : "o.status_bayar = 'Lunas'";

        $stmt = $this->conn->query("
            SELECT p.nama_produk, p.tipe, pv.ukuran, SUM(oi.qty) AS total_qty
            FROM order_items oi
            JOIN {$this->table} o ON oi.order_id = o.id
            JOIN product_variants pv ON oi.variant_id = pv.id
            JOIN products p ON pv.product_id = p.id
            WHERE {$where}
            GROUP BY p.id, pv.id
            ORDER BY p.nama_produk ASC, pv.id ASC
        ");
        return $stmt->fetchAll();
    }

    // [PBO - POLYMORPHISM] Implementasi spesifik dari abstract method getSummary() milik BaseModel
    public function getSummary(): array {
        $col = $this->isSchemaV2 ? 'status' : 'status_pesanan';
        $stmt = $this->conn->query("SELECT {$col} AS status_pesanan, COUNT(*) as total FROM {$this->table} GROUP BY {$col}");
        return $stmt->fetchAll();
    }
}