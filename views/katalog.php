<?php
$allProducts = $productModel->getCatalog();
$keyword = trim($_GET['q'] ?? '');
$sortBy  = $_GET['sort'] ?? '';

$products = $keyword !== ''
    ? array_filter($allProducts, fn($item) =>
        stripos((string)($item['nama_produk'] ?? ''), $keyword) !== false ||
        stripos((string)($item['kategori'] ?? ''), $keyword) !== false
    )
    : $allProducts;

// [DAA - PEMANGGILAN BUBBLE SORT] Mengurutkan produk sesuai pilihan dropdown user
if ($sortBy !== '') {
    $products = $productModel->bubbleSortCatalog($products, $sortBy);
}

$poOnly = $productModel->getCatalog('pre_order');
$readyOnly = $productModel->getCatalog('ready_stock');
$myOrders = $user ? $orderModel->getOrders($user['id']) : [];
$cart = $_SESSION['cart'] ?? [];

$totalBelanja = array_sum(array_map(fn($o) => $o['status_bayar'] === 'Lunas' ? $o['total_harga'] : 0, $myOrders));
$menungguBayar = count(array_filter($myOrders, fn($o) => $o['status_bayar'] === 'BelumBayar'));

// Helper escape XSS untuk PHP 8+
$e = fn($val): string => htmlspecialchars((string)($val ?? ''), ENT_QUOTES, 'UTF-8');
?>

<?php if ($page === 'dashboard'): ?>
    <div class="page-header">
        <h2><?= $user ? 'Dashboard Mahasiswa' : 'Beranda CampusMerch' ?></h2>
        <p><?= $user
            ? 'Ringkasan katalog merchandise kampus, status pre-order, dan transaksi Anda'
            : 'Pusat informasi penjualan dan pre-order merchandise resmi kampus' ?></p>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon icon-blue">&#128230;</div>
            <div class="stat-info">
                <span class="label">Pre-Order Dibuka</span>
                <strong><?= count($poOnly) ?></strong>
                <small class="text-green">&uarr; <?= count($poOnly) ?> kloter aktif</small>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon icon-indigo">&#127991;</div>
            <div class="stat-info">
                <span class="label">Ready Stock</span>
                <strong><?= count($readyOnly) ?></strong>
                <small class="text-blue">&bull; Siap diambil</small>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon icon-green">&#128176;</div>
            <div class="stat-info">
                <span class="label">Total Transaksi Lunas</span>
                <strong>Rp <?= number_format($totalBelanja, 0, ',', '.') ?></strong>
                <small class="text-green">
                    <?= count($myOrders) > 0 ? '+' . count($myOrders) . ' total order' : '0 total order' ?>
                </small>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon icon-orange">&#9203;</div>
            <div class="stat-info">
                <span class="label">Menunggu Pembayaran</span>
                <strong><?= $menungguBayar ?></strong>
                <small class="text-orange"><?= count($cart) ?> item di keranjang</small>
            </div>
        </div>
    </div>

    <div class="hero-banner">
        <div class="hero-text">
            <h3>Sistem Informasi Penjualan dan Pre-Order Merchandise Kampus</h3>
            <p>Pesan jaket angkatan, hoodie, dan atribut resmi kampus secara transparan. Pantau kuota produksi pre-order hingga barang siap diambil di sekretariat.</p>
            <a href="index.php?page=katalog" class="btn btn-orange">Mulai Pesan Sekarang &rarr;</a>
        </div>
        <div class="hero-badge-art">
            <span>Official Store</span>
            <strong>CAMPUS MERCH</strong>
            <small class="text-muted" style="display:block; margin-top:4px;">Verifikasi Transfer &bull; Rekap PO</small>
        </div>
    </div>

    <div class="grid-dashboard-bottom">
        <div class="card">
            <div class="card-header">
                <div>
                    <h4>Pesanan Terbaru Saya</h4>
                    <small>Ringkasan status transaksi Anda</small>
                </div>
                <a href="index.php?page=pesanan" class="btn btn-outline btn-sm">Lihat Semua</a>
            </div>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Kode &amp; Item</th>
                            <th>Status</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$user): ?>
                            <tr>
                                <td colspan="3" class="text-muted" style="text-align:center; padding: 24px 12px;">
                                    <p style="margin-bottom: 10px;">Silakan login untuk melihat riwayat pesanan Anda.</p>
                                    <a href="index.php?page=auth" class="btn btn-primary btn-sm">Login Sekarang</a>
                                </td>
                            </tr>
                        <?php elseif (empty($myOrders)): ?>
                            <tr><td colspan="3" class="text-muted" style="text-align:center;">Belum ada transaksi pesanan.</td></tr>
                        <?php else: ?>
                            <?php foreach (array_slice($myOrders, 0, 4) as $o):
                                $statusBadge = in_array($o['status_pesanan'], ['Dibatalkan', 'dibatalkan', 'ditolak'], true)
                                    ? 'badge-danger'
                                    : ($o['status_pesanan'] === 'Selesai' ? 'badge-ready' : 'badge-info');
                            ?>
                            <tr>
                                <td>
                                    <b style="color:#fff;"><?= $e($o['kode_order']) ?></b><br>
                                    <small class="text-muted"><?= $e($o['rincian_item']) ?></small>
                                </td>
                                <td><span class="badge <?= $statusBadge ?>">&bull; <?= $e($o['status_pesanan']) ?></span></td>
                                <td><b>Rp <?= number_format($o['total_harga'], 0, ',', '.') ?></b></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div>
                    <h4>Progres Kuota Pre-Order</h4>
                    <small>Target minimum produksi massal vendor</small>
                </div>
                <span class="badge badge-info">&bull; <?= count($poOnly) ?></span>
            </div>
            <div class="card-body">
                <?php if (empty($poOnly)): ?>
                    <p class="text-muted" style="text-align:center;">Belum ada kloter Pre-Order aktif.</p>
                <?php endif; ?>
                <?php foreach ($poOnly as $poItem):
                    $pct = ($poItem['target_kuota_po'] > 0) ? min(100, round(($poItem['kuota_terkumpul'] / $poItem['target_kuota_po']) * 100)) : 0;
                ?>
                <div class="feed-item" style="display: block;">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px;">
                        <div>
                            <div class="feed-title"><?= $e($poItem['nama_produk']) ?></div>
                            <div class="feed-sub">Terkumpul <?= (int)$poItem['kuota_terkumpul'] ?> dari <?= (int)$poItem['target_kuota_po'] ?> pcs &bull; Tutup: <?= $e($poItem['tgl_tutup_po']) ?></div>
                        </div>
                        <span class="badge badge-po">&bull; <?= $pct ?>%</span>
                    </div>
                    <div class="progress-bar-bg" style="margin-top: 8px; height: 6px;">
                        <div class="progress-bar-fill" style="width: <?= $pct ?>%;"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

<?php elseif ($page === 'katalog'): ?>
    <div class="page-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
        <div>
            <h2>Katalog Merchandise Kampus</h2>
            <p>Pilih produk Pre-Order atau Ready Stock beserta varian ukuran yang tersedia</p>
        </div>

        <!-- Dropdown Sorting Bubble Sort (DAA) -->
        <form method="GET" action="index.php" class="inline-form">
            <input type="hidden" name="page" value="katalog">
            <?php if ($keyword !== ''): ?>
                <input type="hidden" name="q" value="<?= $e($keyword) ?>">
            <?php endif; ?>
            <select name="sort" onchange="this.form.submit()" style="min-width: 230px;">
                <option value="">Urutkan: Terbaru (Default)</option>
                <option value="harga_asc" <?= $sortBy === 'harga_asc' ? 'selected' : '' ?>>Harga: Termurah &rarr; Termahal</option>
                <option value="harga_desc" <?= $sortBy === 'harga_desc' ? 'selected' : '' ?>>Harga: Termahal &rarr; Termurah</option>
                <option value="nama_asc" <?= $sortBy === 'nama_asc' ? 'selected' : '' ?>>Nama Produk: A &rarr; Z</option>
                <option value="nama_desc" <?= $sortBy === 'nama_desc' ? 'selected' : '' ?>>Nama Produk: Z &rarr; A</option>
            </select>
        </form>
    </div>

    <?php if (empty($products)): ?>
        <div class="card">
            <div class="card-body" style="text-align: center; padding: 36px;">
                <p class="text-muted mb-15">
                    <?= $keyword !== ''
                        ? 'Produk dengan kata kunci "' . $e($keyword) . '" tidak ditemukan.'
                        : 'Belum ada produk merchandise yang tersedia saat ini.' ?>
                </p>
                <?php if ($keyword !== ''): ?>
                    <a href="index.php?page=katalog" class="btn btn-outline btn-sm">Reset Pencarian</a>
                <?php endif; ?>
            </div>
        </div>
    <?php else: ?>
    <div class="grid-2">
        <?php foreach ($products as $p):
            $variants = $productModel->getVariants($p['id']);
            $persen = ($p['target_kuota_po'] > 0) ? min(100, round(($p['kuota_terkumpul'] / $p['target_kuota_po']) * 100)) : 0;

            $fotoUrl = '';
            $namaFileFoto = !empty($p['foto']) ? basename((string)$p['foto']) : '';

            // 1. Cek di folder uploads/products/ (aman meski di DB tersimpan path lengkap)
            if ($namaFileFoto !== '' && file_exists(__DIR__ . '/../uploads/products/' . $namaFileFoto)) {
                $fotoUrl = 'uploads/products/' . rawurlencode($namaFileFoto);
            }
            // 2. Jika file tersimpan langsung di folder assets/
            elseif ($namaFileFoto !== '' && file_exists(__DIR__ . '/../assets/' . $namaFileFoto)) {
                $fotoUrl = 'assets/' . rawurlencode($namaFileFoto);
            }
            // 3. Fallback otomatis berdasarkan nama produk & berbagai ekstensi gambar
            else {
                $namaLower = strtolower((string)$p['nama_produk']);
                $kandidat = [];

                if (strpos($namaLower, 'kaos') !== false) {
                    $kandidat = ['kaos'];
                } elseif (strpos($namaLower, 'hoodie') !== false) {
                    $kandidat = ['hoodie'];
                } elseif (strpos($namaLower, 'lanyard') !== false) {
                    $kandidat = ['lanyard'];
                } elseif (strpos($namaLower, 'pdh') !== false) {
                    $kandidat = ['pdh', 'kemeja_pdh'];
                }

                foreach ($kandidat as $nama) {
                    foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
                        if (file_exists(__DIR__ . '/../assets/' . $nama . '.' . $ext)) {
                            $fotoUrl = 'assets/' . $nama . '.' . $ext;
                            break 2;
                        }
                    }
                }
            }
        ?>
        <div class="card product-card">
            <?php if ($fotoUrl !== ''): ?>
                <div class="product-img-wrapper clickable" onclick="openZoom('<?= $e($fotoUrl) ?>', '<?= $e($p['nama_produk']) ?>')">
                    <img src="<?= $e($fotoUrl) ?>" alt="<?= $e($p['nama_produk']) ?>">
                </div>
            <?php else: ?>
                <div class="product-img-wrapper">
                    <div class="product-img-placeholder">[Foto <?= $e($p['nama_produk']) ?>]</div>
                </div>
            <?php endif; ?>

            <div class="card-body">
                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 10px;">
                    <span class="badge <?= $p['tipe'] === 'pre_order' ? 'badge-po' : 'badge-ready' ?>">
                        <?= $p['tipe'] === 'pre_order' ? 'Pre-Order' : 'Ready Stock' ?>
                    </span>
                    <span class="badge-category"><?= $e($p['kategori']) ?></span>
                </div>

                <h4 style="color:#fff; font-size: 1.15rem; margin-bottom: 4px;"><?= $e($p['nama_produk']) ?></h4>
                <div class="price" style="font-size: 1.25rem; margin: 4px 0 8px;">Rp <?= number_format($p['harga'], 0, ',', '.') ?></div>
                <p class="text-muted" style="margin-bottom: 14px;"><?= $e($p['deskripsi']) ?></p>

                <?php if ($p['tipe'] === 'pre_order'): ?>
                    <div class="progress-wrapper" style="margin-bottom: 14px;">
                        <small class="text-muted">Kuota Terkumpul: <b style="color:#fff;"><?= (int)$p['kuota_terkumpul'] ?> / <?= (int)$p['target_kuota_po'] ?> pcs</b> (Tutup: <?= $e($p['tgl_tutup_po']) ?>)</small>
                        <div class="progress-bar-bg">
                            <div class="progress-bar-fill" style="width: <?= $persen ?>%"></div>
                        </div>
                    </div>
                <?php endif; ?>

                <div style="margin-top: auto;">
                    <?php if ($user && $user['role'] === 'mahasiswa'): ?>
                        <form method="POST" style="border-top: 1px solid #24324d; padding-top: 14px;" onsubmit="const btns = this.querySelectorAll('button[type=submit]'); setTimeout(() => btns.forEach(b => b.disabled = true), 0);">
                            <div class="form-row">
                                <div class="form-col">
                                    <label class="form-label">Varian Ukuran</label>
                                    <select name="variant_id" required>
                                        <?php foreach ($variants as $v): ?>
                                            <option value="<?= (int)$v['id'] ?>">
                                                <?= $e($v['ukuran']) ?> <?= $p['tipe'] === 'ready_stock' ? '(Stok: ' . (int)$v['stok'] . ')' : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-col">
                                    <label class="form-label">Jumlah (Qty)</label>
                                    <input type="number" name="qty" value="1" min="1" required>
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-col">
                                    <label class="form-label">Metode Pengambilan</label>
                                    <select name="metode_ambil">
                                        <option value="ambil_kampus">Ambil di Kampus</option>
                                        <option value="kirim_kurir">Kirim Kurir</option>
                                    </select>
                                </div>
                                <div class="form-col">
                                    <label class="form-label">Metode Pembayaran</label>
                                    <select name="metode_bayar" required>
                                        <option value="qris">QRIS (Semua Bank / E-Wallet)</option>
                                        <optgroup label="Virtual Account">
                                            <option value="va_bca">Virtual Account BCA</option>
                                            <option value="va_mandiri">Virtual Account Mandiri</option>
                                            <option value="va_bni">Virtual Account BNI</option>
                                            <option value="va_bri">Virtual Account BRI</option>
                                        </optgroup>
                                        <option value="dana">DANA</option>
                                        <option value="tunai">Tunai (Bayar di Sekretariat)</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-col">
                                    <input type="text" name="alamat_pengiriman" placeholder="Alamat (wajib jika pilih Kirim Kurir)">
                                </div>
                            </div>
                            <div class="form-row" style="margin-bottom: 0;">
                                <button type="submit" name="action" value="checkout_direct" class="btn btn-primary form-col-2">Pesan Sekarang</button>
                                <button type="submit" name="action" value="add_to_cart" class="btn btn-outline form-col">+ Keranjang</button>
                            </div>
                        </form>
                    <?php elseif (!$user): ?>
                        <a href="index.php?page=auth" class="btn btn-primary btn-block">Lihat Detail &amp; Pilih Ukuran (Login)</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- MODAL LIGHTBOX ZOOM FOTO PRODUK -->
    <div id="zoomModal" class="zoom-modal" onclick="if(event.target === this || event.target.id === 'zoomStage') closeZoom()">
        <div id="zoomStage" class="zoom-stage">
            <img id="zoomImg" src="" alt="Preview Produk" onclick="toggleClickZoom()">
        </div>
        <div class="zoom-controls">
            <span id="zoomCaption" class="zoom-caption"></span>
            <button type="button" class="btn btn-outline btn-sm" onclick="changeZoom(-0.3)">&minus; Perkecil</button>
            <button type="button" class="btn btn-outline btn-sm" onclick="resetZoom()">100%</button>
            <button type="button" class="btn btn-primary btn-sm" onclick="changeZoom(0.3)">+ Perbesar</button>
            <button type="button" class="btn btn-danger btn-sm" onclick="closeZoom()">Tutup &times;</button>
        </div>
    </div>

    <script>
        let currentScale = 1;
        const zoomModal = document.getElementById('zoomModal');
        const zoomImg = document.getElementById('zoomImg');
        const zoomCaption = document.getElementById('zoomCaption');

        function openZoom(src, title) {
            currentScale = 1;
            zoomImg.src = src;
            zoomCaption.textContent = title;
            applyZoom();
            zoomModal.classList.add('open');
        }

        function closeZoom() {
            zoomModal.classList.remove('open');
        }

        function changeZoom(delta) {
            currentScale = Math.min(3, Math.max(0.7, currentScale + delta));
            applyZoom();
        }

        function resetZoom() {
            currentScale = 1;
            applyZoom();
        }

        function toggleClickZoom() {
            currentScale = currentScale > 1 ? 1 : 2;
            applyZoom();
        }

        function applyZoom() {
            zoomImg.style.transform = `scale(${currentScale})`;
            zoomImg.style.cursor = currentScale > 1 ? 'zoom-out' : 'zoom-in';
        }

        zoomModal.addEventListener('wheel', function(e) {
            e.preventDefault();
            changeZoom(e.deltaY < 0 ? 0.2 : -0.2);
        }, { passive: false });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeZoom();
        });
    </script>

<?php elseif ($page === 'keranjang'): ?>
    <div class="page-header">
        <h2>Keranjang Belanja</h2>
        <p>Kelola item merchandise yang ingin Anda checkout secara bersamaan</p>
    </div>

    <?php if (!$user || $user['role'] !== 'mahasiswa'): ?>
        <div class="card">
            <div class="card-body" style="text-align: center; padding: 30px;">
                <p class="text-muted mb-15">Silakan login menggunakan akun Mahasiswa untuk mengakses keranjang belanja.</p>
                <a href="index.php?page=auth" class="btn btn-primary">Login Sekarang</a>
            </div>
        </div>
    <?php elseif (empty($cart)): ?>
        <div class="card">
            <div class="card-body" style="text-align: center; padding: 30px;">
                <p class="text-muted mb-15">Keranjang belanja Anda masih kosong.</p>
                <a href="index.php?page=katalog" class="btn btn-orange">Lihat Katalog Merchandise</a>
            </div>
        </div>
    <?php else: ?>
        <div class="card">
            <div class="card-header">
                <div>
                    <h4>Daftar Item di Keranjang</h4>
                    <small>Periksa varian ukuran sebelum melakukan checkout</small>
                </div>
                <span class="badge badge-pill-orange"><?= count($cart) ?> Item</span>
            </div>
            <div class="card-body">
                <div class="table-responsive mb-15">
                    <table>
                        <thead>
                            <tr><th>Produk</th><th>Ukuran</th><th>Harga</th><th>Qty</th><th>Subtotal</th><th>Aksi</th></tr>
                        </thead>
                        <tbody>
                            <?php $grandTotal = 0; foreach ($cart as $vid => $qty):
                                $det = $productModel->getVariantDetail((int)$vid);
                                if (!$det) continue;
                                $qty = (int)$qty;
                                $sub = $det['harga'] * $qty;
                                $grandTotal += $sub;
                            ?>
                            <tr>
                                <td><b><?= $e($det['nama_produk']) ?></b></td>
                                <td><?= $e($det['ukuran']) ?></td>
                                <td>Rp <?= number_format($det['harga'], 0, ',', '.') ?></td>
                                <td><?= $qty ?></td>
                                <td>Rp <?= number_format($sub, 0, ',', '.') ?></td>
                                <td><a href="index.php?remove_cart=<?= (int)$vid ?>" class="btn btn-danger btn-sm">Hapus</a></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <form method="POST" onsubmit="const btn = this.querySelector('button[type=submit]'); if (btn) setTimeout(() => btn.disabled = true, 0);">
                    <input type="hidden" name="action" value="checkout_cart">
                    <div class="form-row">
                        <div class="form-col">
                            <select name="metode_ambil">
                                <option value="ambil_kampus">Ambil di Sekretariat Kampus</option>
                                <option value="kirim_kurir">Kirim Kurir</option>
                            </select>
                        </div>
                        <div class="form-col">
                            <select name="metode_bayar" required>
                                <option value="qris">QRIS (Semua Bank / E-Wallet)</option>
                                <optgroup label="Virtual Account">
                                    <option value="va_bca">Virtual Account BCA</option>
                                    <option value="va_mandiri">Virtual Account Mandiri</option>
                                    <option value="va_bni">Virtual Account BNI</option>
                                    <option value="va_bri">Virtual Account BRI</option>
                                </optgroup>
                                <option value="dana">DANA</option>
                                <option value="tunai">Tunai (Bayar di Sekretariat)</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-row" style="align-items: center; margin-bottom: 0;">
                        <div class="form-col-2">
                            <input type="text" name="alamat_pengiriman" placeholder="Alamat pengiriman (wajib jika pilih Kirim Kurir)">
                        </div>
                        <div class="form-col" style="text-align: right;">
                            <span style="margin-right:10px; font-weight:bold;">Total: Rp <?= number_format($grandTotal, 0, ',', '.') ?></span>
                            <button type="submit" class="btn btn-success btn-sm">Checkout Semua</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

<?php elseif ($page === 'pesanan'): ?>
    <div class="page-header">
        <h2>Pesanan &amp; Pembayaran</h2>
        <p>Ikuti instruksi pembayaran sesuai metode yang dipilih dan pantau progres Pre-Order hingga siap diambil</p>
    </div>

    <?php if (!$user || $user['role'] !== 'mahasiswa'): ?>
        <div class="card">
            <div class="card-body" style="text-align: center; padding: 30px;">
                <p class="text-muted mb-15">Silakan login menggunakan akun Mahasiswa untuk melihat riwayat pesanan Anda.</p>
                <a href="index.php?page=auth" class="btn btn-primary">Login Sekarang</a>
            </div>
        </div>
    <?php else: ?>
        <?php
        $infoBayarMap = [
            'qris'       => ['label' => 'QRIS CampusMerch',        'detail' => 'Scan QRIS lalu unggah bukti bayar'],
            'va_bca'     => ['label' => 'BCA Virtual Account',     'detail' => ''],
            'va_mandiri' => ['label' => 'Mandiri Virtual Account', 'detail' => ''],
            'va_bni'     => ['label' => 'BNI Virtual Account',     'detail' => ''],
            'va_bri'     => ['label' => 'BRI Virtual Account',     'detail' => ''],
            'dana'       => ['label' => 'DANA',                    'detail' => '0812-3456-7890 a.n. Bendahara BEM'],
            'tunai'      => ['label' => 'Tunai',                   'detail' => 'Bayar langsung di Sekretariat Kampus'],
        ];
        ?>
        <div class="card">
            <div class="card-header">
                <div>
                    <h4>Riwayat Transaksi Saya</h4>
                    <small>Selesaikan pembayaran sesuai instruksi pada masing-masing pesanan (QRIS, VA, DANA, atau Tunai)</small>
                </div>
                <span class="badge badge-pill-orange">&bull; <?= count($myOrders) ?> Order</span>
            </div>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Kode Order</th>
                            <th>Rincian Item</th>
                            <th>Metode</th>
                            <th>Total</th>
                            <th>Status Pesanan</th>
                            <th>Pembayaran / Konfirmasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($myOrders)): ?>
                            <tr><td colspan="6" class="text-muted" style="text-align:center;">Belum ada transaksi pesanan.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($myOrders as $o):
                            $statusBadge = in_array($o['status_pesanan'], ['Dibatalkan', 'dibatalkan', 'ditolak'], true)
                                ? 'badge-danger'
                                : ($o['status_pesanan'] === 'Selesai' ? 'badge-ready' : 'badge-info');
                            $mb   = $o['metode_bayar'] ?? 'qris';
                            $info = $infoBayarMap[$mb] ?? $infoBayarMap['qris'];
                        ?>
                        <tr>
                            <td><b style="color:#fff;"><?= $e($o['kode_order']) ?></b></td>
                            <td><?= $e($o['rincian_item']) ?></td>
                            <td>
                                <small class="text-muted" style="display:block;"><?= $o['metode_ambil'] === 'ambil_kampus' ? 'Ambil di Kampus' : 'Kirim Kurir' ?></small>
                                <small style="color:#60a5fa;"><?= $e($info['label']) ?></small>
                            </td>
                            <td><b>Rp <?= number_format($o['total_harga'], 0, ',', '.') ?></b></td>
                            <td><span class="badge <?= $statusBadge ?>">&bull; <?= $e($o['status_pesanan']) ?></span></td>
                            <td>
                                <?php if ($o['status_bayar'] === 'BelumBayar' || $o['status_bayar'] === 'Ditolak' || $o['status_bayar'] === 'menunggu_bayar'): ?>
                                    <!-- Instruksi sesuai metode bayar -->
                                    <div style="margin-bottom: 6px; font-size: 0.82rem;">
                                        <strong><?= $e($info['label']) ?></strong><br>
                                        <?php if (!empty($o['nomor_va'])): ?>
                                            <div style="display:inline-flex; align-items:center; gap:6px; margin-top:2px;">
                                                <code style="background:#1a253b; color:#60a5fa; padding:2px 6px; border-radius:4px;">
                                                    <?= $e($o['nomor_va']) ?>
                                                </code>
                                                <button type="button" class="btn btn-outline btn-sm" style="padding:1px 6px; font-size:0.72rem;"
                                                    onclick="navigator.clipboard.writeText('<?= $e($o['nomor_va']) ?>'); this.textContent='Tersalin'; setTimeout(() => this.textContent='Salin', 1500);">
                                                    Salin
                                                </button>
                                            </div>
                                        <?php elseif ($mb === 'qris'): ?>
                                            <a href="assets/qris.jpeg" target="_blank" style="color:#60a5fa; text-decoration:underline;">Lihat Gambar QRIS</a>
                                        <?php else: ?>
                                            <span class="text-muted"><?= $e($info['detail']) ?></span>
                                        <?php endif; ?>
                                    </div>

                                    <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                        <?php if ($mb !== 'tunai'): ?>
                                            <form method="POST" enctype="multipart/form-data" class="inline-form">
                                                <input type="hidden" name="action" value="upload_bukti">
                                                <input type="hidden" name="kode_order" value="<?= $e($o['kode_order']) ?>">
                                                <input type="file" name="bukti_bayar" accept=".jpg,.jpeg,.png,.webp,.pdf" style="max-width:170px;" required>
                                                <button type="submit" class="btn btn-success btn-sm">Upload</button>
                                            </form>
                                        <?php endif; ?>

                                        <?php if ($o['status_pesanan'] === 'MenungguPembayaran' || $o['status_pesanan'] === 'menunggu_bayar'): ?>
                                            <form method="POST" action="index.php?page=pesanan" style="display:inline;" onsubmit="return confirm('Yakin ingin membatalkan pesanan ini?');">
                                                <input type="hidden" name="action" value="cancel_order">
                                                <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                                                <button type="submit" class="btn btn-danger btn-sm">Batalkan</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                <?php elseif ($o['status_bayar'] === 'Lunas'): ?>
                                    <span class="badge badge-ready">&check; Lunas</span>
                                    <?php if (!empty($o['bukti_bayar'])): ?>
                                        <a href="uploads/payments/<?= $e(rawurlencode($o['bukti_bayar'])) ?>" target="_blank" class="btn btn-outline btn-sm" style="margin-left:6px;">Lihat Bukti</a>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="badge badge-info">&bull; <?= $e($o['status_bayar']) ?></span>
                                    <?php if (!empty($o['bukti_bayar'])): ?>
                                        <a href="uploads/payments/<?= $e(rawurlencode($o['bukti_bayar'])) ?>" target="_blank" class="btn btn-outline btn-sm" style="margin-left:6px;">Lihat Bukti</a>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>