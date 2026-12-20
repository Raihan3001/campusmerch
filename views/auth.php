<?php
$mode = $_GET['mode'] ?? 'login';
?>

<style>
    .auth-container {
        max-width: 440px;
        margin: 30px auto;
    }
    .auth-card {
        background: #131c2e;
        border: 1px solid #1e293b;
        border-radius: 14px;
        padding: 28px;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.35);
    }
    .auth-header {
        font-size: 1.25rem;
        font-weight: 700;
        color: #f8fafc;
        padding-bottom: 16px;
        margin-bottom: 20px;
        border-bottom: 1px solid #1e293b;
    }
    .auth-group {
        margin-bottom: 16px;
    }
    .auth-group label {
        display: block;
        font-size: 0.9rem;
        color: #94a3b8;
        margin-bottom: 8px;
    }
    .auth-input {
        width: 100%;
        padding: 11px 14px;
        background: #0b1120;
        border: 1px solid #26334d;
        border-radius: 8px;
        color: #f8fafc;
        font-size: 0.95rem;
        box-sizing: border-box;
        transition: border-color 0.2s, box-shadow 0.2s;
    }
    .auth-input:focus {
        outline: none;
        border-color: #3b82f6;
        box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.25);
    }
    .password-wrapper {
        position: relative;
        display: flex;
        align-items: center;
    }
    .password-wrapper .auth-input {
        padding-right: 44px;
    }
    .toggle-password-btn {
        position: absolute;
        right: 12px;
        background: none;
        border: none;
        color: #94a3b8;
        cursor: pointer;
        padding: 4px;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: color 0.2s;
    }
    .toggle-password-btn:hover {
        color: #f8fafc;
    }
    .auth-btn {
        width: 100%;
        padding: 12px;
        margin-top: 6px;
        background: #2563eb;
        color: #ffffff;
        font-weight: 600;
        font-size: 0.95rem;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        transition: background 0.2s;
    }
    .auth-btn:hover {
        background: #1d4ed8;
    }
    .auth-switch {
        text-align: center;
        margin-top: 18px;
        font-size: 0.9rem;
        color: #94a3b8;
    }
    .auth-switch a {
        color: #3b82f6;
        font-weight: 600;
        text-decoration: none;
    }
    .auth-switch a:hover {
        text-decoration: underline;
    }
</style>

<div class="auth-container">
    <!-- FORM LOGIN -->
    <div id="loginBox" class="auth-card" style="display: <?= $mode === 'register' ? 'none' : 'block' ?>;">
        <div class="auth-header">Login Akun</div>

        <form method="POST" action="index.php?page=auth">
            <input type="hidden" name="action" value="login">

            <div class="auth-group">
                <label for="loginEmail">Email Kampus</label>
                <input type="email" id="loginEmail" name="email" class="auth-input" placeholder="nama@campus.ac.id" required>
            </div>

            <div class="auth-group">
                <label for="loginPassword">Password</label>
                <div class="password-wrapper">
                    <input type="password" id="loginPassword" name="password" class="auth-input" placeholder="Masukkan password" required>
                    <button type="button" class="toggle-password-btn" onclick="togglePassword('loginPassword', this)" title="Lihat / Sembunyikan Password" aria-label="Lihat Password">
                        <!-- Ikon Mata Terbuka -->
                        <svg class="icon-eye" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                        <!-- Ikon Mata Dicoret (Tersembunyi Awal) -->
                        <svg class="icon-eye-off" style="display:none;" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                            <line x1="1" y1="1" x2="23" y2="23"></line>
                        </svg>
                    </button>
                </div>
            </div>

            <button type="submit" class="auth-btn">Login</button>
        </form>

        <div class="auth-switch">
            Belum punya akun? <a href="javascript:void(0)" onclick="switchAuth('register')">Daftar dulu di sini</a>
        </div>
    </div>

    <!-- FORM DAFTAR (REGISTER) -->
    <div id="registerBox" class="auth-card" style="display: <?= $mode === 'register' ? 'block' : 'none' ?>;">
        <div class="auth-header">Daftar Akun Mahasiswa</div>

        <form method="POST" action="index.php?page=auth">
            <input type="hidden" name="action" value="register">

            <div class="auth-group">
                <label for="regNama">Nama Lengkap</label>
                <input type="text" id="regNama" name="nama_lengkap" class="auth-input" placeholder="Contoh: Budi Santoso" required>
            </div>

            <div class="auth-group">
                <label for="regNim">NIM</label>
                <input type="text" id="regNim" name="nim" class="auth-input" placeholder="Contoh: 202301001" required>
            </div>

            <div class="auth-group">
                <label for="regEmail">Email Kampus</label>
                <input type="email" id="regEmail" name="email" class="auth-input" placeholder="nama@campus.ac.id" required>
            </div>

            <div class="auth-group">
                <label for="regWa">Nomor WhatsApp</label>
                <input type="text" id="regWa" name="no_wa" class="auth-input" placeholder="Contoh: 081234567890" required>
            </div>

            <div class="auth-group">
                <label for="regPassword">Password</label>
                <div class="password-wrapper">
                    <input type="password" id="regPassword" name="password" class="auth-input" placeholder="Buat password akun" required>
                    <button type="button" class="toggle-password-btn" onclick="togglePassword('regPassword', this)" title="Lihat / Sembunyikan Password" aria-label="Lihat Password">
                        <svg class="icon-eye" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                        <svg class="icon-eye-off" style="display:none;" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                            <line x1="1" y1="1" x2="23" y2="23"></line>
                        </svg>
                    </button>
                </div>
            </div>

            <button type="submit" class="auth-btn">Daftar Sekarang</button>
        </form>

        <div class="auth-switch">
            Sudah punya akun? <a href="javascript:void(0)" onclick="switchAuth('login')">Login di sini</a>
        </div>
    </div>
</div>

<script>
function togglePassword(inputId, btn) {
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

function switchAuth(target) {
    document.getElementById('loginBox').style.display = target === 'login' ? 'block' : 'none';
    document.getElementById('registerBox').style.display = target === 'register' ? 'block' : 'none';
}
</script>