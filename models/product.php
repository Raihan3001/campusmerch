<?php
require_once __DIR__ . '/basemodel.php';

// =========================================================================
// [PBO - INHERITANCE] Class Product mewarisi properti & method dari BaseModel
// =========================================================================
class Product extends BaseModel {
    // [PBO - ENCAPSULATION] Override nama tabel khusus untuk model Product
    protected string $table = 'products';

    // Mengambil seluruh daftar produk beserta total kuota PO secara dinamis dari pesanan Lunas
    public function getCatalog(string $tipe = ''): array {
        $sql = "SELECT p.*,
                       COALESCE((
                           SELECT SUM(oi.qty)
                           FROM order_items oi
                           INNER JOIN product_variants pv ON pv.id = oi.variant_id
                           INNER JOIN orders o ON o.id = oi.order_id
                           WHERE pv.product_id = p.id
                             AND o.status_bayar = 'Lunas'
                       ), 0) AS kuota_terkumpul
                FROM {$this->table} p ";
        if ($tipe !== '') {
            $sql .= "WHERE p.tipe = :tipe ";
        }
        $sql .= "ORDER BY p.id DESC";

        $stmt = $this->conn->prepare($sql);
        if ($tipe !== '') {
            $stmt->bindValue(':tipe', $tipe);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // =====================================================================
    // [DAA - ALGORITMA SORTING: BUBBLE SORT]
    // Mengurutkan array katalog produk berdasarkan harga atau nama (ASC/DESC)
    // Kompleksitas Waktu: Best Case O(n), Average/Worst Case O(n^2)
    // Kompleksitas Ruang: O(1) (In-Place Sorting)
    // =====================================================================
    public function bubbleSortCatalog(array $items, string $sortBy): array {
        // [DAA - INISIALISASI] Reset indeks array agar berurutan dari 0 sampai n-1
        $items = array_values($items);
        $n = count($items);

        // Jika data kosong, hanya 1 item, atau tidak ada filter sort, langsung kembalikan
        if ($n <= 1 || $sortBy === '') {
            return $items;
        }

        // [DAA - OUTER LOOP] Menentukan jumlah lintasan (pass) pengurutan
        for ($i = 0; $i < $n - 1; $i++) {
            // [DAA - OPTIMASI FLAG] Penanda apakah terjadi pertukaran pada lintasan ini
            $swapped = false;

            // [DAA - INNER LOOP] Membandingkan dua elemen bersebelahan (indeks $j dan $j + 1)
            for ($j = 0; $j < $n - $i - 1; $j++) {
                $shouldSwap = false;

                // [DAA - PERBANDINGAN (COMPARISON)] Menentukan syarat pertukaran sesuai pilihan user
                switch ($sortBy) {
                    case 'harga_asc': // Harga Termurah ke Termahal
                        $shouldSwap = (float)$items[$j]['harga'] > (float)$items[$j + 1]['harga'];
                        break;
                    case 'harga_desc': // Harga Termahal ke Termurah
                        $shouldSwap = (float)$items[$j]['harga'] < (float)$items[$j + 1]['harga'];
                        break;
                    case 'nama_asc': // Nama Produk A ke Z (case-insensitive)
                        $shouldSwap = strcasecmp($items[$j]['nama_produk'], $items[$j + 1]['nama_produk']) > 0;
                        break;
                    case 'nama_desc': // Nama Produk Z ke A (case-insensitive)
                        $shouldSwap = strcasecmp($items[$j]['nama_produk'], $items[$j + 1]['nama_produk']) < 0;
                        break;
                }

                // [DAA - PERTUKARAN (SWAP)] Menukar posisi elemen menggunakan variabel sementara ($temp)
                if ($shouldSwap) {
                    $temp = $items[$j];
                    $items[$j] = $items[$j + 1];
                    $items[$j + 1] = $temp;
                    $swapped = true;
                }
            }

            // [DAA - EARLY EXIT] Jika tidak ada pertukaran dalam 1 lintasan penuh, data sudah terurut (Best Case O(n))
            if (!$swapped) {
                break;
            }
        }

        return $items;
    }

    public function getProductById(int $id): ?array {
        $stmt = $this->conn->prepare("SELECT * FROM {$this->table} WHERE id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    // Kuota per varian juga dihitung dinamis dari pesanan Lunas
    public function getVariants(int $productId): array {
        $stmt = $this->conn->prepare("
            SELECT pv.*,
                   COALESCE((
                       SELECT SUM(oi.qty)
                       FROM order_items oi
                       INNER JOIN orders o ON o.id = oi.order_id
                       WHERE oi.variant_id = pv.id
                         AND o.status_bayar = 'Lunas'
                   ), 0) AS kuota_terkumpul
            FROM product_variants pv
            WHERE pv.product_id = :pid
            ORDER BY pv.id ASC
        ");
        $stmt->execute([':pid' => $productId]);
        return $stmt->fetchAll();
    }

    public function getVariantDetail(int $variantId): ?array {
        $stmt = $this->conn->prepare("
            SELECT pv.*, p.nama_produk, p.harga, p.tipe 
            FROM product_variants pv 
            JOIN {$this->table} p ON pv.product_id = p.id 
            WHERE pv.id = :vid
        ");
        $stmt->execute([':vid' => $variantId]);
        return $stmt->fetch() ?: null;
    }

    // [PBO - ENCAPSULATION] Helper private untuk upload gambar produk secara aman
    private function uploadFotoProduk(?array $file): ?string {
        if (!$file || !isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            return null;
        }

        // Batas ukuran file maksimal 2 MB
        if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
            return null;
        }

        // Validasi MIME type asli file (bukan hanya ekstensi nama file)
        $allowedMimes = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($file['tmp_name']);
        if (!isset($allowedMimes[$mime])) {
            return null;
        }

        $dir = __DIR__ . '/../uploads/products/';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $fileName = "PROD_" . time() . "_" . bin2hex(random_bytes(4)) . "." . $allowedMimes[$mime];
        return move_uploaded_file($file['tmp_name'], $dir . $fileName) ? $fileName : null;
    }

    public function createProduct(array $data, array $variants, ?array $file = null): bool {
        try {
            $this->conn->beginTransaction();
            $fotoName = $this->uploadFotoProduk($file);
            $tipe     = ($data['tipe'] ?? '') === 'pre_order' ? 'pre_order' : 'ready_stock';
            $tglTutup = ($tipe === 'pre_order' && !empty($data['tgl_tutup_po'])) ? $data['tgl_tutup_po'] : null;

            $stmt = $this->conn->prepare("
                INSERT INTO {$this->table} (nama_produk, deskripsi, kategori, tipe, harga, target_kuota_po, tgl_tutup_po, foto)
                VALUES (:nama, :deskripsi, :kategori, :tipe, :harga, :kuota, :tgl, :foto)
            ");
            $stmt->execute([
                ':nama'      => trim($data['nama_produk'] ?? ''),
                ':deskripsi' => trim($data['deskripsi'] ?? ''),
                ':kategori'  => trim($data['kategori'] ?? ''),
                ':tipe'      => $tipe,
                ':harga'     => (float)($data['harga'] ?? 0),
                ':kuota'     => $tipe === 'pre_order' ? max(0, (int)($data['target_kuota_po'] ?? 0)) : 0,
                ':tgl'       => $tglTutup,
                ':foto'      => $fotoName
            ]);
            $productId = (int)$this->conn->lastInsertId();

            $stmtVar = $this->conn->prepare("INSERT INTO product_variants (product_id, ukuran, stok) VALUES (:pid, :uk, :stok)");
            foreach ($variants as $v) {
                $ukuran = trim((string)($v['ukuran'] ?? ''));
                if ($ukuran !== '') {
                    $stmtVar->execute([
                        ':pid'  => $productId,
                        ':uk'   => $ukuran,
                        ':stok' => max(0, (int)($v['stok'] ?? 0))
                    ]);
                }
            }
            $this->conn->commit();
            return true;
        } catch (Exception $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            return false;
        }
    }

    public function updateProduct(int $id, array $data, ?array $file = null): bool {
        $fotoName = $this->uploadFotoProduk($file);
        $sqlFoto  = $fotoName ? ", foto = :foto" : "";
        $tipe     = ($data['tipe'] ?? '') === 'pre_order' ? 'pre_order' : 'ready_stock';
        $tglTutup = ($tipe === 'pre_order' && !empty($data['tgl_tutup_po'])) ? $data['tgl_tutup_po'] : null;

        $stmt = $this->conn->prepare("
            UPDATE {$this->table} 
            SET nama_produk = :nama, deskripsi = :deskripsi, kategori = :kategori, 
                tipe = :tipe, harga = :harga, target_kuota_po = :kuota, tgl_tutup_po = :tgl {$sqlFoto}
            WHERE id = :id
        ");
        $params = [
            ':nama'      => trim($data['nama_produk'] ?? ''),
            ':deskripsi' => trim($data['deskripsi'] ?? ''),
            ':kategori'  => trim($data['kategori'] ?? ''),
            ':tipe'      => $tipe,
            ':harga'     => (float)($data['harga'] ?? 0),
            ':kuota'     => $tipe === 'pre_order' ? max(0, (int)($data['target_kuota_po'] ?? 0)) : 0,
            ':tgl'       => $tglTutup,
            ':id'        => $id
        ];
        if ($fotoName) {
            $params[':foto'] = $fotoName;
        }

        return $stmt->execute($params);
    }

    public function addVariant(int $productId, string $ukuran, int $stok): bool {
        $stmt = $this->conn->prepare("INSERT INTO product_variants (product_id, ukuran, stok) VALUES (:pid, :uk, :stok)");
        return $stmt->execute([
            ':pid'  => $productId,
            ':uk'   => trim($ukuran),
            ':stok' => max(0, $stok)
        ]);
    }

    public function updateVariantStok(int $variantId, int $stok): bool {
        $stmt = $this->conn->prepare("UPDATE product_variants SET stok = :stok WHERE id = :vid");
        return $stmt->execute([
            ':stok' => max(0, $stok),
            ':vid'  => $variantId
        ]);
    }

    // [PBO - INHERITANCE USAGE] Memanggil method deleteById() milik parent class BaseModel
    public function deleteProduct(int $productId): bool {
        return $this->deleteById($productId);
    }

    // [PBO - POLYMORPHISM] Implementasi spesifik dari abstract method getSummary() milik BaseModel
    public function getSummary(): array {
        $stmt = $this->conn->query("SELECT tipe, COUNT(*) as total FROM {$this->table} GROUP BY tipe");
        return $stmt->fetchAll();
    }
}