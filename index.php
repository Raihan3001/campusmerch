<?php
session_start();
require_once __DIR__ . '/controllers/ordercontroller.php';
require_once __DIR__ . '/models/product.php';
require_once __DIR__ . '/models/order.php';

if (isset($_GET['logout'])) {
    $_SESSION = [];
    session_destroy();
    header("Location: index.php");
    exit;
}

$controller = new OrderController();

// Pola Post-Redirect-Get (PRG) agar refresh (F5) tidak mengirim ulang order/form POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $flash = $controller->handleRequest();
    if ($flash) {
        $_SESSION['flash'] = $flash;
    }

    if (isset($flash['kode_order'])) {
        header("Location: index.php?page=pesanan");
    } else {
        $redirect = $_SERVER['REQUEST_URI'] ?? 'index.php';
        header("Location: " . $redirect);
    }
    exit;
}

// Tetap jalankan untuk aksi GET (misalnya hapus item keranjang)
$getFlash = $controller->handleRequest();
$flash = $getFlash ?: ($_SESSION['flash'] ?? null);
unset($_SESSION['flash']);

$productModel = new Product();
$orderModel = new Order();

$user = $_SESSION['user'] ?? null;
$page = $_GET['page'] ?? 'dashboard';
$cartCount = array_sum($_SESSION['cart'] ?? []);

$avatarSrc = (!empty($user['foto']) && file_exists(__DIR__ . '/uploads/profiles/' . $user['foto']))
    ? 'uploads/profiles/' . rawurlencode($user['foto'])
    : '';

$userInitial = $user ? strtoupper(substr($user['nama_lengkap'], 0, 2)) : '';
$e = fn($val): string => htmlspecialchars((string)($val ?? ''), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Campus Merch - Sistem Penjualan &amp; Pre-Order Kampus</title>
    <link rel="icon" type="image/png" href="assets/logo.png">
    <link rel="stylesheet" href="assets/style.css?v=8">
</head>
<body>

<div class="app-layout">
    <!-- SIDEBAR KIRI -->
    <aside class="sidebar">
        <div>
            <div class="brand-box">
                <img src="assets/logo.png" alt="Logo Campus Merch" class="sidebar-logo-img">
                <div style="overflow: hidden;">
                    <span class="brand-title">Campus Merch</span>
                    <span class="brand-sub">Penjualan &bull; Pre-Order</span>
                </div>
            </div>

            <ul class="sidebar-menu">
                <li>
                    <a href="index.php?page=dashboard" class="<?= $page === 'dashboard' ? 'active' : '' ?>">
                        &#127968; Dashboard
                    </a>
                </li>
                <li>
                    <a href="index.php?page=katalog" class="<?= $page === 'katalog' ? 'active' : '' ?>">
                        &#128230; Katalog Merchandise
                    </a>
                </li>
                <?php if (!$user || $user['role'] === 'mahasiswa'): ?>
                <li>
                    <a href="index.php?page=keranjang" class="<?= $page === 'keranjang' ? 'active' : '' ?>">
                        &#128722; Keranjang (<?= $cartCount ?>)
                    </a>
                </li>
                <li>
                    <a href="index.php?page=pesanan" class="<?= $page === 'pesanan' ? 'active' : '' ?>">
                        &#128179; Pesanan &amp; Pembayaran
                    </a>
                </li>
                <?php endif; ?>
                <?php if ($user && $user['role'] === 'admin'): ?>
                <li>
                    <a href="index.php?page=admin" class="<?= $page === 'admin' ? 'active' : '' ?>">
                        &#9881; Panel Admin Merch
                    </a>
                </li>
                <?php endif; ?>
                <?php if ($user): ?>
                <li>
                    <a href="index.php?page=profil" class="<?= $page === 'profil' ? 'active' : '' ?>">
                        &#128100; Pengaturan Profil
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </div>

        <div class="sidebar-footer">
            <div class="sidebar-illustration" style="line-height: 1.5;">
                <strong style="color:#93c5fd; display:block; margin-bottom:4px;">BEM &amp; Store Kampus</strong>
                Sistem Pre-Order &amp; Penjualan Merchandise Resmi<br>
                <small style="color:#94a3b8; display:block; margin-top:6px;">
                    Sekretariat: Sen&ndash;Jum, 09.00&ndash;16.00<br>
                    WA Admin: 0857-7028-4045
                </small>
            </div>

            <?php if ($user): ?>
                <a href="index.php?logout=1" class="btn btn-outline btn-block btn-sm">&#10162; Logout</a>
            <?php endif; ?>
        </div>
    </aside>

    <!-- KONTEN UTAMA KANAN -->
    <main class="main-content">
        <!-- TOPBAR -->
        <div class="topbar">
            <form method="GET" action="index.php" class="search-box">
                <input type="hidden" name="page" value="katalog">
                <input type="text" name="q" value="<?= $e($_GET['q'] ?? '') ?>" placeholder="&#128269; Cari merchandise atau produk PO...">
            </form>

            <?php if ($user): ?>
                <a href="index.php?page=profil" class="user-pill" style="text-decoration: none;" title="Buka Pengaturan Profil">
                    <?php if ($avatarSrc !== ''): ?>
                        <img src="<?= $e($avatarSrc) ?>" alt="Avatar" class="avatar-circle" style="object-fit: cover;">
                    <?php else: ?>
                        <div class="avatar-circle"><?= $e($userInitial) ?></div>
                    <?php endif; ?>
                    <div class="user-meta">
                        <strong><?= $e($user['nama_lengkap']) ?></strong>
                        <span><?= $user['role'] === 'admin' ? 'Administrator' : 'NIM: ' . $e($user['nim']) ?></span>
                    </div>
                </a>
            <?php else: ?>
                <a href="index.php?page=auth" class="btn btn-primary btn-sm">Login Mahasiswa / Admin</a>
            <?php endif; ?>
        </div>

        <?php if ($flash): ?>
            <div class="alert <?= $flash['status'] ? 'alert-success' : 'alert-danger' ?>">
                <?php if (isset($flash['kode_order'])): ?>
                    <?php
                    $mbFlash = $flash['metode_bayar'] ?? 'qris';
                    $labelFlash = [
                        'qris'       => 'QRIS Campus Merch',
                        'va_bca'     => 'BCA Virtual Account',
                        'va_mandiri' => 'Mandiri Virtual Account',
                        'va_bni'     => 'BNI Virtual Account',
                        'va_bri'     => 'BRI Virtual Account',
                        'dana'       => 'DANA (0812-3456-7890 a.n. Bendahara BEM)',
                        'tunai'      => 'Tunai di Sekretariat Kampus',
                    ][$mbFlash] ?? 'QRIS Campus Merch';
                    ?>
                    <strong>Order Berhasil Dibuat!</strong> Kode Order: <b><?= $e($flash['kode_order']) ?></b> |
                    Total Tagihan: <b>Rp <?= number_format((float)$flash['total_harga'], 0, ',', '.') ?></b>.<br>
                    <?php if (!empty($flash['nomor_va'])): ?>
                        Silakan bayar ke <b><?= $e($labelFlash) ?></b> nomor VA <b><?= $e($flash['nomor_va']) ?></b> lalu unggah bukti bayar di menu <b>Pesanan &amp; Pembayaran</b>.
                    <?php elseif ($mbFlash === 'tunai'): ?>
                        Silakan selesaikan pembayaran secara <b><?= $e($labelFlash) ?></b> saat mengambil pesanan atau kunjungi sekretariat.
                    <?php else: ?>
                        Silakan bayar melalui <b><?= $e($labelFlash) ?></b> lalu unggah bukti pembayaran di menu <b>Pesanan &amp; Pembayaran</b>.
                    <?php endif; ?>
                <?php else: ?>
                    <?= $e($flash['message'] ?? '') ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php
        if ($page === 'auth' && !$user) {
            include __DIR__ . '/views/auth.php';
        } elseif ($page === 'admin' && $user && $user['role'] === 'admin') {
            include __DIR__ . '/views/admin.php';
        } elseif ($page === 'profil' && $user) {
            include __DIR__ . '/views/profil.php';
        } else {
            include __DIR__ . '/views/katalog.php';
        }
        ?>
    </main>
</div>

</body>
</html>