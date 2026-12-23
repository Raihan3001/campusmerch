<?php

class Database {
    private string $host;
    private string $db_name;
    private string $username;
    private string $password;
    private string $app_env;

    // [BASIS DATA & PERFORMA] Koneksi static agar 1 request hanya membuka 1 koneksi MySQL
    private static ?PDO $conn = null;

    public function __construct() {
        $this->loadEnv(__DIR__ . '/../.env');

        $this->app_env  = $_ENV['APP_ENV'] ?? 'local';
        $this->host     = $_ENV['DB_HOST'] ?? 'localhost';
        $this->db_name  = $_ENV['DB_NAME'] ?? 'db_campusmerch';
        $this->username = $_ENV['DB_USER'] ?? 'root';
        $this->password = $_ENV['DB_PASS'] ?? '';
    }

    // Membaca konfigurasi dari file .env jika tersedia (opsional untuk hosting)
    private function loadEnv(string $path): void {
        if (!file_exists($path)) {
            return;
        }
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
                continue;
            }
            [$key, $val] = explode('=', $trimmed, 2);
            $_ENV[trim($key)] = trim($val);
        }
    }

    public function getConnection(): PDO {
        if (self::$conn === null) {
            try {
                // CREATE DATABASE hanya dijalankan di environment lokal (di hosting DB sudah dibuat via panel)
                if ($this->app_env === 'local') {
                    $pdoInit = new PDO(
                        "mysql:host={$this->host};charset=utf8mb4",
                        $this->username,
                        $this->password,
                        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
                    );
                    $pdoInit->exec("CREATE DATABASE IF NOT EXISTS `{$this->db_name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                    $pdoInit = null;
                }

                $dsn = "mysql:host={$this->host};dbname={$this->db_name};charset=utf8mb4";
                self::$conn = new PDO($dsn, $this->username, $this->password, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);

                $this->autoMigrate();
            } catch (PDOException $e) {
                error_log('Database Connection Error: ' . $e->getMessage());
                if ($this->app_env === 'local') {
                    die('Koneksi Database Gagal: ' . htmlspecialchars($e->getMessage()));
                }
                die('Koneksi database sedang bermasalah. Silakan coba beberapa saat lagi.');
            }
        }
        return self::$conn;
    }

    private function autoMigrate(): void {
        $check = self::$conn->query("SHOW TABLES LIKE 'users'")->fetch();
        if ($check) {
            return;
        }

        $sql = "
        CREATE TABLE users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nama_lengkap VARCHAR(100) NOT NULL,
            nim VARCHAR(20) UNIQUE NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            no_wa VARCHAR(20) NOT NULL,
            password VARCHAR(255) NOT NULL,
            role ENUM('mahasiswa', 'admin') DEFAULT 'mahasiswa',
            foto VARCHAR(255) NULL
        );

        CREATE TABLE products (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nama_produk VARCHAR(150) NOT NULL,
            deskripsi TEXT,
            kategori VARCHAR(50),
            tipe ENUM('ready_stock', 'pre_order') NOT NULL,
            harga DECIMAL(12,2) NOT NULL,
            target_kuota_po INT DEFAULT 0,
            tgl_tutup_po DATE NULL,
            foto VARCHAR(255) NULL
        );

        CREATE TABLE product_variants (
            id INT AUTO_INCREMENT PRIMARY KEY,
            product_id INT NOT NULL,
            ukuran VARCHAR(15) NOT NULL,
            stok INT DEFAULT 0,
            kuota_terkumpul INT DEFAULT 0,
            FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
        );

        CREATE TABLE orders (
            id INT AUTO_INCREMENT PRIMARY KEY,
            kode_order VARCHAR(30) UNIQUE NOT NULL,
            user_id INT NOT NULL,
            metode_ambil ENUM('ambil_kampus', 'kirim_kurir') NOT NULL,
            alamat_pengiriman TEXT NULL,
            total_harga DECIMAL(12,2) NOT NULL,
            bukti_bayar VARCHAR(255) NULL,
            status_bayar VARCHAR(50) NOT NULL DEFAULT 'BelumBayar',
            status_pesanan VARCHAR(50) NOT NULL DEFAULT 'MenungguPembayaran',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_status_bayar (status_bayar),
            INDEX idx_status_pesanan (status_pesanan),
            FOREIGN KEY (user_id) REFERENCES users(id)
        );

        CREATE TABLE order_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_id INT NOT NULL,
            variant_id INT NOT NULL,
            qty INT NOT NULL,
            subtotal DECIMAL(12,2) NOT NULL,
            FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
            FOREIGN KEY (variant_id) REFERENCES product_variants(id)
        );
        ";
        self::$conn->exec($sql);

        $passHash = password_hash('123456', PASSWORD_BCRYPT);
        $stmtUser = self::$conn->prepare("INSERT INTO users (nama_lengkap, nim, email, no_wa, password, role) VALUES (?, ?, ?, ?, ?, ?)");
        $stmtUser->execute(['Admin BEM Merch', '00000000', 'admin@campus.ac.id', '081200000001', $passHash, 'admin']);
        $stmtUser->execute(['Budi Santoso', '2201020304', 'budi@student.ac.id', '081200000002', $passHash, 'mahasiswa']);

        self::$conn->exec("
            INSERT INTO products (nama_produk, deskripsi, kategori, tipe, harga, target_kuota_po, tgl_tutup_po) VALUES 
            ('PDH Angkatan FIK 2026', 'Bahan American Drill kuat, anti kusut, potongan rapih', 'Apparel', 'pre_order', 200000, 100, '2027-01-31'),
            ('Lanyard & Card Holder Kampus', 'Bahan tisu lembut printing 2 sisi', 'Aksesoris', 'ready_stock', 25000, 0, NULL);

            INSERT INTO product_variants (product_id, ukuran, stok, kuota_terkumpul) VALUES 
            (1, 'M', 0, 12), (1, 'L', 0, 15), (1, 'XL', 0, 2),
            (2, 'All Size', 50, 0);
        ");
    }
}