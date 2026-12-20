<?php
$allProducts = $productModel->getCatalog();
$poProducts  = $productModel->getCatalog('pre_order');
$allOrders   = $orderModel->getOrders();
$editProduct = isset($_GET['edit_id']) ? $productModel->getProductById((int)$_GET['edit_id']) : null;

$omzetLunas = array_sum(array_map(fn($o) => $o['status_bayar'] === 'Lunas' ? (float)$o['total_harga'] : 0, $allOrders));
$perluVerif = count(array_filter($allOrders, fn($o) => $o['status_bayar'] === 'MenungguVerifikasi'));

// Helper escape XSS untuk PHP 8+
$e = fn($val): string => htmlspecialchars((string)($val ?? ''), ENT_QUOTES, 'UTF-8');
?>

<div class="page-header no-print">
    <h2>Dashboard Admin Merch</h2>
    <p>Kelola katalog produk, verifikasi bukti transfer mahasiswa, dan rekap produksi vendor</p>
</div>

<!-- 4 KARTU STATISTIK ADMIN -->
<div class="stats-grid no-print">
    <div class="stat-card">
        <div class="stat-icon icon-blue">&#128230;</div>
        <div class="stat-info">
            <span class="label">Total Produk Katalog</span>
            <strong><?= count($allProducts) ?></strong>
            <small class="text-blue"><?= count($poProducts) ?> item Pre-Order</small>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon icon-indigo">&#128203;</div>
        <div class="stat-info">
            <span class="label">Total Pesanan Masuk</span>
            <strong><?= count($allOrders) ?></strong>
            <small class="text-green">Semua transaksi</small>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon icon-green">&#128176;</div>
        <div class="stat-info">
            <span class="label">Pemasukan Lunas</span>
            <strong>Rp <?= number_format($omzetLunas, 0, ',', '.') ?></strong>
            <small class="text-green">Terverifikasi</small>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon icon-orange">&#128276;</div>
        <div class="stat-info">
            <span class="label">Perlu Verifikasi</span>
            <strong><?= $perluVerif ?></strong>
            <small class="text-orange">Menunggu cek mutasi</small>
        </div>
    </div>
</div>

<!-- 1. UPDATE PRODUKSI PO MASSAL & CETAK REKAP VENDOR -->
<div class="grid-2">
    <?php foreach ($poProducts as $po):
        $rekap = $orderModel->getRekapUkuranVendor();
    ?>
    <div class="card">
        <div class="card-header">
            <div>
                <h4>Batch PO: <?= $e($po['nama_produk']) ?></h4>
                <small>Rekap ukuran lunas siap cetak untuk vendor</small>
            </div>
            <button type="button" onclick="window.print()" class="btn btn-outline btn-sm">Cetak Rekap</button>
        </div>
        <div class="card-body">
            <div class="form-row mb-15">
                <?php if (empty($rekap)): ?>
                    <span class="text-muted">Belum ada pesanan lunas untuk direkap.</span>
                <?php else: ?>
                    <?php foreach ($rekap as $r): ?>
                        <span class="badge badge-info"><?= $e($r['nama_produk']) ?> &bull; Size <?= $e($r['ukuran']) ?>: <?= (int)$r['total_qty'] ?> pcs</span>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <form method="POST" class="inline-form">
                <input type="hidden" name="action" value="update_batch_po">
                <input type="hidden" name="product_id" value="<?= (int)$po['id'] ?>">
                <select name="new_status">
                    <option value="ProsesProduksi">Tutup Masa PO &rarr; Proses Produksi</option>
                    <option value="SiapDiambilDikirim">Selesai QC &rarr; Siap Diambil/Dikirim</option>
                </select>
                <button type="submit" class="btn btn-orange btn-sm">Update Massal</button>
            </form>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- 2. VERIFIKASI PEMBAYARAN MAHASISWA -->
<div class="card no-print">
    <div class="card-header">
        <div>
            <h4>Verifikasi Pembayaran Mahasiswa</h4>
            <small>Cek mutasi transfer dan konfirmasi status lunas</small>
        </div>
        <span class="badge badge-pill-orange"><?= $perluVerif ?> Menunggu</span>
    </div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Kode Order</th>
                    <th>Mahasiswa (NIM)</th>
                    <th>Rincian Item</th>
                    <th>Bukti Transfer</th>
                    <th>Status</th>
                    <th>Verifikasi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($allOrders)): ?>
                    <tr><td colspan="6" class="text-muted" style="text-align:center;">Belum ada pesanan masuk.</td></tr>
                <?php endif; ?>
                <?php foreach ($allOrders as $o): ?>
                <tr>
                    <td><b style="color:#fff;"><?= $e($o['kode_order']) ?></b></td>
                    <td><?= $e($o['nama_lengkap']) ?><br><span class="text-muted"><?= $e($o['nim']) ?> | <?= $e($o['no_wa']) ?></span></td>
                    <td><?= $e($o['rincian_item']) ?></td>
                    <td>
                        <?php if (!empty($o['bukti_bayar'])): ?>
                            <a href="uploads/payments/<?= rawurlencode($o['bukti_bayar']) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm">Lihat Bukti</a>
                        <?php else: ?>
                            <span class="text-muted">Belum upload</span>
                        <?php endif; ?>
                    </td>
                    <td><span class="badge badge-info">&bull; <?= $e($o['status_pesanan']) ?></span></td>
                    <td>
                        <?php if ($o['status_bayar'] === 'MenungguVerifikasi'): ?>
                            <div class="inline-form">
                                <form method="POST">
                                    <input type="hidden" name="action" value="verifikasi_bayar">
                                    <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                                    <input type="hidden" name="keputusan" value="Lunas">
                                    <button type="submit" class="btn btn-success btn-sm">Valid (Lunas)</button>
                                </form>
                                <form method="POST">
                                    <input type="hidden" name="action" value="verifikasi_bayar">
                                    <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                                    <input type="hidden" name="keputusan" value="Ditolak">
                                    <button type="submit" class="btn btn-danger btn-sm">Tolak</button>
                                </form>
                            </div>
                        <?php else: ?>
                            <span class="text-muted"><?= $e($o['status_bayar']) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- 3. CRUD PRODUK & VARIAN UKURAN -->
<div class="card no-print">
    <div class="card-header">
        <div>
            <h4><?= $editProduct ? 'Edit Produk: ' . $e($editProduct['nama_produk']) : 'Kelola Katalog Produk & Varian Ukuran' ?></h4>
            <small>Tambah atau perbarui item Pre-Order maupun Ready Stock beserta foto produk</small>
        </div>
        <?php if ($editProduct): ?>
            <a href="index.php?page=admin" class="btn btn-outline btn-sm">Batal Edit</a>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <?php if ($editProduct): ?>
            <form method="POST" enctype="multipart/form-data" class="mb-15" style="border-bottom: 1px solid #24324d; padding-bottom: 15px;">
                <input type="hidden" name="action" value="update_product">
                <input type="hidden" name="product_id" value="<?= (int)$editProduct['id'] ?>">
                <div class="form-row">
                    <div class="form-col-2"><input type="text" name="nama_produk" value="<?= $e($editProduct['nama_produk']) ?>" required></div>
                    <div class="form-col"><input type="text" name="kategori" value="<?= $e($editProduct['kategori']) ?>" required></div>
                    <div class="form-col">
                        <select name="tipe">
                            <option value="pre_order" <?= $editProduct['tipe'] === 'pre_order' ? 'selected' : '' ?>>Pre-Order</option>
                            <option value="ready_stock" <?= $editProduct['tipe'] === 'ready_stock' ? 'selected' : '' ?>>Ready Stock</option>
                        </select>
                    </div>
                    <div class="form-col"><input type="number" name="harga" value="<?= $e($editProduct['harga']) ?>" min="0" required></div>
                    <div class="form-col"><input type="number" name="target_kuota_po" value="<?= (int)$editProduct['target_kuota_po'] ?>" min="0"></div>
                </div>
                <div class="form-row">
                    <div class="form-col-2"><input type="text" name="deskripsi" value="<?= $e($editProduct['deskripsi']) ?>"></div>
                    <div class="form-col"><input type="date" name="tgl_tutup_po" value="<?= $e($editProduct['tgl_tutup_po']) ?>"></div>
                    <div class="form-col"><input type="file" name="foto" accept=".jpg,.jpeg,.png,.webp" title="Ganti Foto Produk"></div>
                    <div class="form-col"><button type="submit" class="btn btn-warning btn-block">Simpan Perubahan</button></div>
                </div>
            </form>

            <p class="mb-15"><b>Varian Ukuran & Stok Produk Ini:</b></p>
            <div class="form-row mb-15">
                <?php foreach ($productModel->getVariants($editProduct['id']) as $ev): ?>
                    <form method="POST" class="inline-form" style="background: #0f172a; padding: 6px 10px; border: 1px solid #2c3e5e; border-radius: 8px;">
                        <input type="hidden" name="action" value="update_stok">
                        <input type="hidden" name="variant_id" value="<?= (int)$ev['id'] ?>">
                        <b><?= $e($ev['ukuran']) ?></b>
                        <input type="number" name="stok" value="<?= (int)$ev['stok'] ?>" min="0" style="width: 70px;">
                        <button type="submit" class="btn btn-primary btn-sm">Set Stok</button>
                    </form>
                <?php endforeach; ?>
            </div>
            <form method="POST" class="form-row mb-15">
                <input type="hidden" name="action" value="add_variant">
                <input type="hidden" name="product_id" value="<?= (int)$editProduct['id'] ?>">
                <div class="form-col"><input type="text" name="ukuran" placeholder="Ukuran Baru (misal: XXL)" required></div>
                <div class="form-col"><input type="number" name="stok" placeholder="Stok Awal (0 jika PO)" value="0" min="0"></div>
                <div class="form-col"><button type="submit" class="btn btn-success btn-block">+ Tambah Varian</button></div>
            </form>
        <?php else: ?>
            <form method="POST" enctype="multipart/form-data" class="mb-15" style="border-bottom: 1px solid #24324d; padding-bottom: 15px;">
                <input type="hidden" name="action" value="create_product">
                <div class="form-row">
                    <div class="form-col-2"><input type="text" name="nama_produk" placeholder="Nama Produk" required></div>
                    <div class="form-col"><input type="text" name="kategori" placeholder="Kategori (Apparel/Aksesoris)" required></div>
                    <div class="form-col">
                        <select name="tipe">
                            <option value="pre_order">Pre-Order</option>
                            <option value="ready_stock">Ready Stock</option>
                        </select>
                    </div>
                    <div class="form-col"><input type="number" name="harga" placeholder="Harga (Rp)" min="0" required></div>
                    <div class="form-col"><input type="number" name="target_kuota_po" placeholder="Target Kuota PO" min="0"></div>
                </div>
                <div class="form-row">
                    <div class="form-col-2"><input type="text" name="deskripsi" placeholder="Deskripsi singkat produk"></div>
                    <div class="form-col"><input type="date" name="tgl_tutup_po" title="Tanggal Tutup PO"></div>
                    <div class="form-col"><input type="file" name="foto" accept=".jpg,.jpeg,.png,.webp" title="Upload Foto Merchandise"></div>
                </div>
                <div class="form-row">
                    <div class="form-col"><input type="text" name="ukuran[]" placeholder="Ukuran 1 (misal: M)" required></div>
                    <div class="form-col"><input type="number" name="stok[]" placeholder="Stok Ready" min="0"></div>
                    <div class="form-col"><input type="text" name="ukuran[]" placeholder="Ukuran 2 (misal: L)"></div>
                    <div class="form-col"><input type="number" name="stok[]" placeholder="Stok Ready" min="0"></div>
                    <div class="form-col"><button type="submit" class="btn btn-primary btn-block">+ Tambah Produk</button></div>
                </div>
            </form>
        <?php endif; ?>

        <div class="table-responsive">
            <table>
                <thead><tr><th>Foto</th><th>Produk</th><th>Tipe</th><th>Harga</th><th>Varian Ukuran</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php foreach ($allProducts as $ap):
                        $vars = $productModel->getVariants($ap['id']);
                        $varList = implode(', ', array_map(fn($v) => $v['ukuran'] . ($ap['tipe'] === 'ready_stock' ? " ({$v['stok']})" : ''), $vars));
                    ?>
                    <tr>
                        <td>
                            <?php if (!empty($ap['foto']) && file_exists(__DIR__ . '/../uploads/products/' . $ap['foto'])): ?>
                                <img src="uploads/products/<?= rawurlencode($ap['foto']) ?>" alt="Foto" style="width: 48px; height: 48px; object-fit: cover; border-radius: 6px;">
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td><b style="color:#fff;"><?= $e($ap['nama_produk']) ?></b></td>
                        <td><span class="badge <?= $ap['tipe'] === 'pre_order' ? 'badge-po' : 'badge-ready' ?>"><?= $e($ap['tipe']) ?></span></td>
                        <td>Rp <?= number_format($ap['harga'], 0, ',', '.') ?></td>
                        <td><?= $e($varList) ?></td>
                        <td>
                            <div class="inline-form">
                                <a href="index.php?page=admin&edit_id=<?= (int)$ap['id'] ?>" class="btn btn-warning btn-sm">Edit / Foto</a>
                                <form method="POST" onsubmit="return confirm('Hapus produk ini?')">
                                    <input type="hidden" name="action" value="delete_product">
                                    <input type="hidden" name="product_id" value="<?= (int)$ap['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>