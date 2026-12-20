<?php
$e = fn($val): string => htmlspecialchars((string)($val ?? ''), ENT_QUOTES, 'UTF-8');
$avatarProfil = (!empty($user['foto']) && file_exists(__DIR__ . '/../uploads/profiles/' . $user['foto']))
    ? 'uploads/profiles/' . rawurlencode($user['foto'])
    : '';
$inisialProfil = strtoupper(substr($user['nama_lengkap'] ?? 'U', 0, 2));
?>

<div class="page-header">
    <h2>Pengaturan Profil</h2>
    <p>Perbarui foto profil, nama tampilan, nomor WhatsApp, dan password akun Anda</p>
</div>

<div class="grid-dashboard-bottom">
    <!-- FORM EDIT PROFIL -->
    <div class="card">
        <div class="card-header">
            <div>
                <h4>Edit Data Akun</h4>
                <small>Perubahan akan langsung diterapkan pada sesi aktif Anda</small>
            </div>
            <span class="badge badge-info"><?= $e(ucfirst($user['role'] ?? 'mahasiswa')) ?></span>
        </div>
        <div class="card-body">
            <form method="POST" action="index.php?page=profil" enctype="multipart/form-data">
                <input type="hidden" name="action" value="update_profile">

                <div class="form-row" style="align-items: center; margin-bottom: 18px;">
                    <?php if ($avatarProfil !== ''): ?>
                        <img src="<?= $e($avatarProfil) ?>" alt="Foto Profil" class="brand-avatar" style="width: 68px; height: 68px;">
                    <?php else: ?>
                        <div class="brand-icon" style="width: 68px; height: 68px; border-radius: 50%; font-size: 1.4rem;">
                            <?= $e($inisialProfil) ?>
                        </div>
                    <?php endif; ?>
                    <div class="form-col-2">
                        <label class="form-label" for="avatarInput">Ganti Foto Profil (opsional, maks. 2 MB)</label>
                        <input type="file" id="avatarInput" name="avatar" accept=".jpg,.jpeg,.png,.webp">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="profilNama">Nama Lengkap</label>
                    <input type="text" id="profilNama" name="nama_lengkap" value="<?= $e($user['nama_lengkap']) ?>" required>
                </div>

                <div class="form-row">
                    <div class="form-col">
                        <label class="form-label">Email Kampus</label>
                        <input type="email" value="<?= $e($user['email']) ?>" disabled style="opacity: 0.65; cursor: not-allowed;">
                    </div>
                    <div class="form-col">
                        <label class="form-label">NIM</label>
                        <input type="text" value="<?= $e($user['nim']) ?>" disabled style="opacity: 0.65; cursor: not-allowed;">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="profilWa">Nomor WhatsApp</label>
                    <input type="tel" id="profilWa" name="no_wa" value="<?= $e($user['no_wa'] ?? '') ?>"
                           style="width: 100%; padding: 8px 11px; background-color: #0f172a; border: 1px solid #2c3e5e; border-radius: 8px; color: #f1f5f9; font-size: 0.86rem;" required>
                </div>

                <div class="form-group" style="border-top: 1px solid #24324d; padding-top: 14px; margin-top: 16px;">
                    <label class="form-label" for="profilPass">Password Baru <small class="text-muted">(kosongkan jika tidak ingin mengganti)</small></label>
                    <div style="position: relative; display: flex; align-items: center;">
                        <input type="password" id="profilPass" name="password_baru" minlength="6" placeholder="Minimal 6 karakter" autocomplete="new-password" style="padding-right: 44px;">
                        <button type="button" onclick="toggleProfilPassword('profilPass', this)" title="Lihat / Sembunyikan Password" aria-label="Lihat Password"
                                style="position: absolute; right: 12px; background: none; border: none; color: #94a3b8; cursor: pointer; padding: 4px; display: flex; align-items: center; justify-content: center;">
                            <!-- Ikon Mata Terbuka -->
                            <svg class="icon-eye" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                            <!-- Ikon Mata Dicoret -->
                            <svg class="icon-eye-off" style="display: none;" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                                <line x1="1" y1="1" x2="23" y2="23"></line>
                            </svg>
                        </button>
                    </div>
                </div>

                <div style="display: flex; gap: 10px; margin-top: 18px;">
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    <a href="index.php?page=dashboard" class="btn btn-outline">Kembali</a>
                </div>
            </form>
        </div>
    </div>

    <!-- KARTU RINGKASAN AKUN -->
    <div class="card" style="height: fit-content;">
        <div class="card-header">
            <div>
                <h4>Informasi Akun</h4>
                <small>Data identitas yang terdaftar di sistem</small>
            </div>
        </div>
        <div class="card-body">
            <div class="feed-item">
                <div>
                    <div class="feed-title">Nama Saat Ini</div>
                    <div class="feed-sub"><?= $e($user['nama_lengkap']) ?></div>
                </div>
            </div>
            <div class="feed-item">
                <div>
                    <div class="feed-title">Role / Hak Akses</div>
                    <div class="feed-sub"><?= $user['role'] === 'admin' ? 'Administrator BEM Merch' : 'Mahasiswa' ?></div>
                </div>
            </div>
            <div class="feed-item">
                <div>
                    <div class="feed-title">Email & NIM</div>
                    <div class="feed-sub"><?= $e($user['email']) ?> &bull; <?= $e($user['nim']) ?></div>
                </div>
            </div>
            <p class="text-muted" style="margin-top: 12px; font-size: 0.78rem;">
                Email dan NIM dikunci untuk menjaga keaslian riwayat transaksi. Hubungi admin jika ada kesalahan data NIM.
            </p>
        </div>
    </div>
</div>

<script>
function toggleProfilPassword(inputId, btn) {
    const input = document.getElementById(inputId);
    const eyeOpen = btn.querySelector('.icon-eye');
    const eyeOff = btn.querySelector('.icon-eye-off');

    if (input.type === 'password') {
        input.type = 'text';
        eyeOpen.style.display = 'none';
        eyeOff.style.display = 'block';
    } else {
        input.type = 'password';
        eyeOpen.style.display = 'block';
        eyeOff.style.display = 'none';
    }
}
</script>