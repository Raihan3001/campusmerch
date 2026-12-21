<?php
require_once __DIR__ . '/../models/user.php';
require_once __DIR__ . '/../models/product.php';
require_once __DIR__ . '/../models/order.php';

// =========================================================================
// [PBO - MVC CONTROLLER & COMPOSITION]
// Mengoordinasikan alur permintaan (request) antara View dan objek Model
// =========================================================================
class OrderController {
    // [PBO - ENCAPSULATION & COMPOSITION] Objek model disimpan sebagai properti private
    private User $userModel;
    private Product $productModel;
    private Order $orderModel;

    // [PBO - CONSTRUCTOR] Instansiasi seluruh objek Model saat Controller dibuat
    public function __construct() {
        $this->userModel    = new User();
        $this->productModel = new Product();
        $this->orderModel   = new Order();
    }

    // Menangani seluruh aksi form POST dan parameter GET
    public function handleRequest(): ?array {
        // Hapus item dari keranjang session
        if (isset($_GET['remove_cart'])) {
            $vid = (int)$_GET['remove_cart'];
            if (isset($_SESSION['cart'][$vid])) {
                unset($_SESSION['cart'][$vid]);
                return ['status' => true, 'message' => 'Item dihapus dari keranjang.'];
            }
            return null;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return null;
        }

        $action = $_POST['action'] ?? '';
        $user   = $_SESSION['user'] ?? null;

        // 1. Autentikasi (Login & Registrasi)
        if ($action === 'login') {
            $email    = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            if ($email === '' || $password === '') {
                return ['status' => false, 'message' => 'Email dan password wajib diisi!'];
            }

            $logged = $this->userModel->login($email, $password);
            if ($logged) {
                session_regenerate_id(true); // Cegah session fixation
                $_SESSION['user'] = $logged;
                header("Location: index.php?page=" . ($logged['role'] === 'admin' ? 'admin' : 'dashboard'));
                exit;
            }
            return ['status' => false, 'message' => 'Email atau password salah!'];
        }

        if ($action === 'register') {
            return $this->userModel->register($_POST);
        }

        // 2. Aksi Mahasiswa / Pengguna (Keranjang, Checkout, Upload Bukti, Batal, Konfirmasi Terima, Profil)
        if ($action === 'add_to_cart' && $user) {
            $vid = (int)($_POST['variant_id'] ?? 0);
            $qty = max(1, (int)($_POST['qty'] ?? 1));
            if ($vid <= 0) {
                return ['status' => false, 'message' => 'Varian produk tidak valid.'];
            }
            $_SESSION['cart'][$vid] = ($_SESSION['cart'][$vid] ?? 0) + $qty;
            return ['status' => true, 'message' => 'Produk berhasil ditambahkan ke keranjang!'];
        }

        if ($action === 'checkout_direct' && $user) {
            $vid = (int)($_POST['variant_id'] ?? 0);
            $qty = max(1, (int)($_POST['qty'] ?? 1));
            if ($vid <= 0) {
                return ['status' => false, 'message' => 'Varian produk tidak valid.'];
            }
            $items = [['variant_id' => $vid, 'qty' => $qty]];
            return $this->orderModel->createOrder(
                $user['id'],
                $_POST['metode_ambil'] ?? 'ambil_kampus',
                trim($_POST['alamat_pengiriman'] ?? ''),
                $items,
                $_POST['metode_bayar'] ?? 'qris'
            );
        }

        if ($action === 'checkout_cart' && $user) {
            if (empty($_SESSION['cart'])) {
                return ['status' => false, 'message' => 'Keranjang belanja masih kosong.'];
            }
            $items = [];
            foreach ($_SESSION['cart'] as $vid => $qty) {
                $vid = (int)$vid;
                $qty = (int)$qty;
                if ($vid > 0 && $qty > 0) {
                    $items[] = ['variant_id' => $vid, 'qty' => $qty];
                }
            }
            if (empty($items)) {
                return ['status' => false, 'message' => 'Tidak ada item valid di keranjang.'];
            }
            $res = $this->orderModel->createOrder(
                $user['id'],
                $_POST['metode_ambil'] ?? 'ambil_kampus',
                trim($_POST['alamat_pengiriman'] ?? ''),
                $items,
                $_POST['metode_bayar'] ?? 'qris'
            );
            if (!empty($res['status'])) {
                unset($_SESSION['cart']);
            }
            return $res;
        }

        if ($action === 'upload_bukti' && $user) {
            $kodeOrder = trim($_POST['kode_order'] ?? '');
            if ($kodeOrder === '') {
                return ['status' => false, 'message' => 'Kode order tidak valid.'];
            }
            return $this->orderModel->uploadBuktiBayar($kodeOrder, $_FILES['bukti_bayar'] ?? [], (int)$user['id']);
        }

        if ($action === 'cancel_order' && $user) {
            $orderId = (int)($_POST['order_id'] ?? 0);
            if ($orderId <= 0) {
                return ['status' => false, 'message' => 'ID pesanan tidak valid.'];
            }
            $ok = $this->orderModel->cancelOrder($orderId, (int)$user['id']);
            return [
                'status'  => $ok,
                'message' => $ok
                    ? 'Pesanan berhasil dibatalkan. Kuota & stok telah dikembalikan.'
                    : 'Pesanan gagal dibatalkan atau sudah diproses.'
            ];
        }

        if ($action === 'terima_barang' && $user) {
            $orderId = (int)($_POST['order_id'] ?? 0);
            if ($orderId <= 0) {
                return ['status' => false, 'message' => 'ID pesanan tidak valid.'];
            }
            $ok = $this->orderModel->updateStatusPesanan($orderId, 'Selesai', (int)$user['id']);
            return ['status' => $ok, 'message' => $ok ? 'Terima kasih! Pesanan telah dikonfirmasi selesai.' : 'Gagal memperbarui status.'];
        }

        if ($action === 'upload_avatar' && $user) {
            $res = $this->userModel->updateAvatar($user['id'], $_FILES['avatar'] ?? []);
            if (!empty($res['status'])) {
                $_SESSION['user']['foto'] = $res['foto']; // Langsung perbarui foto di session
            }
            return $res;
        }

        // [BARU] Update Profil Pengguna (nama, WA, foto profil, opsional password)
        if ($action === 'update_profile' && $user) {
            $res = $this->userModel->updateProfile(
                (int)$user['id'],
                $_POST,
                $_FILES['avatar'] ?? null
            );
            if (!empty($res['status']) && isset($res['user'])) {
                $_SESSION['user'] = $res['user']; // Sinkronkan data terbaru ke session aktif
            }
            return $res;
        }

        // 3. Aksi Admin (CRUD Produk, Verifikasi Bayar, Update Status Produksi)
        if ($user && $user['role'] === 'admin') {
            if ($action === 'create_product') {
                $variants = [];
                if (is_array($_POST['ukuran'] ?? null)) {
                    foreach ($_POST['ukuran'] as $i => $uk) {
                        $uk = trim((string)$uk);
                        if ($uk === '') continue;
                        $variants[] = ['ukuran' => $uk, 'stok' => max(0, (int)($_POST['stok'][$i] ?? 0))];
                    }
                }
                if (empty($variants)) {
                    return ['status' => false, 'message' => 'Minimal isi satu varian ukuran produk.'];
                }
                $ok = $this->productModel->createProduct($_POST, $variants, $_FILES['foto'] ?? null);
                return ['status' => $ok, 'message' => $ok ? 'Produk baru ditambahkan.' : 'Gagal menyimpan produk.'];
            }

            if ($action === 'update_product') {
                $productId = (int)($_POST['product_id'] ?? 0);
                if ($productId <= 0) {
                    return ['status' => false, 'message' => 'ID produk tidak valid.'];
                }
                $ok = $this->productModel->updateProduct($productId, $_POST, $_FILES['foto'] ?? null);
                return ['status' => $ok, 'message' => $ok ? 'Data produk berhasil diperbarui.' : 'Gagal memperbarui produk.'];
            }

            if ($action === 'add_variant') {
                $productId = (int)($_POST['product_id'] ?? 0);
                $ukuran    = trim($_POST['ukuran'] ?? '');
                $stok      = max(0, (int)($_POST['stok'] ?? 0));
                if ($productId <= 0 || $ukuran === '') {
                    return ['status' => false, 'message' => 'Data varian tidak lengkap.'];
                }
                $ok = $this->productModel->addVariant($productId, $ukuran, $stok);
                return ['status' => $ok, 'message' => $ok ? 'Varian ukuran ditambahkan.' : 'Gagal menambah varian.'];
            }

            if ($action === 'update_stok') {
                $variantId = (int)($_POST['variant_id'] ?? 0);
                $stok      = max(0, (int)($_POST['stok'] ?? 0));
                if ($variantId <= 0) {
                    return ['status' => false, 'message' => 'ID varian tidak valid.'];
                }
                $ok = $this->productModel->updateVariantStok($variantId, $stok);
                return ['status' => $ok, 'message' => $ok ? 'Stok berhasil diperbarui.' : 'Gagal memperbarui stok.'];
            }

            if ($action === 'delete_product') {
                $productId = (int)($_POST['product_id'] ?? 0);
                if ($productId <= 0) {
                    return ['status' => false, 'message' => 'ID produk tidak valid.'];
                }
                $ok = $this->productModel->deleteProduct($productId);
                return ['status' => $ok, 'message' => $ok ? 'Produk berhasil dihapus.' : 'Produk tidak dapat dihapus karena sudah ada riwayat order.'];
            }

            if ($action === 'verifikasi_bayar') {
                $orderId   = (int)($_POST['order_id'] ?? 0);
                $keputusan = $_POST['keputusan'] ?? '';
                if ($orderId <= 0 || $keputusan === '') {
                    return ['status' => false, 'message' => 'Data verifikasi tidak lengkap.'];
                }
                $ok = $this->orderModel->verifikasiPembayaran($orderId, $keputusan);
                return ['status' => $ok, 'message' => $ok ? 'Status pembayaran berhasil diperbarui.' : 'Gagal memverifikasi pembayaran.'];
            }

            if ($action === 'update_status') {
                $orderId = (int)($_POST['order_id'] ?? 0);
                $status  = $_POST['status_pesanan'] ?? '';
                if ($orderId <= 0 || $status === '') {
                    return ['status' => false, 'message' => 'Data status pesanan tidak lengkap.'];
                }
                $ok = $this->orderModel->updateStatusPesanan($orderId, $status);
                return ['status' => $ok, 'message' => $ok ? 'Status produksi/pengambilan diperbarui.' : 'Gagal memperbarui status.'];
            }
        }

        return null;
    }
}