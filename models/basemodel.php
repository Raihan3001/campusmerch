<?php
require_once __DIR__ . '/../config/database.php';

// =========================================================================
// [PBO - ABSTRACTION] Abstract Class sebagai kerangka dasar semua Model
// Class ini tidak bisa diinstansiasi langsung (harus diwariskan ke child class)
// =========================================================================
abstract class BaseModel {
    // [PBO - ENCAPSULATION] Properti protected hanya bisa diakses oleh class ini dan turunannya
    protected PDO $conn;
    protected string $table = '';

    // [PBO - CONSTRUCTOR] Otomatis dipanggil saat objek dibuat untuk inisialisasi koneksi DB
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // [PBO - POLYMORPHISM] Abstract method yang wajib di-override (diimplementasikan ulang)
    // dengan perilaku berbeda oleh setiap class turunan (Product, Order, User)
    abstract public function getSummary(): array;

    // [PBO - REUSABILITY] Method umum yang diwariskan ke semua child class untuk hapus data
    public function deleteById(int $id): bool {
        if ($this->table === '' || $id <= 0) {
            return false;
        }

        try {
            $stmt = $this->conn->prepare("DELETE FROM {$this->table} WHERE id = :id");
            return $stmt->execute([':id' => $id]);
        } catch (PDOException $e) {
            // Mengembalikan false jika gagal (misalnya terikat foreign key di order_items)
            return false;
        }
    }
}