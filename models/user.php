<?php
require_once __DIR__ . '/basemodel.php';

// =========================================================================
// [PBO - INHERITANCE] Class User mewarisi properti & method dari BaseModel
// =========================================================================
class User extends BaseModel {
    // [PBO - ENCAPSULATION] Menentukan nama tabel khusus untuk entitas User
    protected string $table = 'users';

    // [PBO - METHOD / BEHAVIOR] Proses autentikasi login dengan verifikasi hash password
    public function login(string $email, string $password): ?array {
        $stmt = $this->conn->prepare("SELECT * FROM {$this->table} WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => trim($email)]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            unset($user['password']);
            return $user;
        }
        return null;
    }

    // [PBO - METHOD / BEHAVIOR] Registrasi akun mahasiswa baru
    public function register(array $data): array {
        $nama     = trim($data['nama_lengkap'] ?? '');
        $nim      = trim($data['nim'] ?? '');
        $email    = trim($data['email'] ?? '');
        $wa       = trim($data['no_wa'] ?? '');
        $password = $data['password'] ?? '';

        if ($nama === '' || $nim === '' || $email === '' || $wa === '' || $password === '') {
            return ['status' => false, 'message' => 'Semua field wajib diisi!'];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['status' => false, 'message' => 'Format email tidak valid!'];
        }

        if (strlen($password) < 6) {
            return ['status' => false, 'message' => 'Password minimal 6 karakter!'];
        }

        $cek = $this->conn->prepare("SELECT id FROM {$this->table} WHERE email = :email OR nim = :nim LIMIT 1");
        $cek->execute([':email' => $email, ':nim' => $nim]);
        if ($cek->fetch()) {
            return ['status' => false, 'message' => 'Email atau NIM sudah terdaftar!'];
        }

        $stmt = $this->conn->prepare("
            INSERT INTO {$this->table} (nama_lengkap, nim, email, no_wa, password, role)
            VALUES (:nama, :nim, :email, :wa, :pass, 'mahasiswa')
        ");
        $ok = $stmt->execute([
            ':nama'  => $nama,
            ':nim'   => $nim,
            ':email' => $email,
            ':wa'    => $wa,
            ':pass'  => password_hash($password, PASSWORD_DEFAULT)
        ]);

        return [
            'status'  => $ok,
            'message' => $ok ? 'Registrasi berhasil! Silakan login.' : 'Gagal mendaftarkan akun.'
        ];
    }

    // [PBO - METHOD / BEHAVIOR] Upload dan perbarui foto profil pengguna secara aman
    public function updateAvatar(int $userId, array $file): array {
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            return ['status' => false, 'message' => 'Pilih file foto terlebih dahulu.'];
        }

        // Batas ukuran file maksimal 2 MB
        if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
            return ['status' => false, 'message' => 'Ukuran foto maksimal 2 MB.'];
        }

        // Validasi MIME type asli file (bukan hanya ekstensi)
        $allowedMimes = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($file['tmp_name']);
        if (!isset($allowedMimes[$mime])) {
            return ['status' => false, 'message' => 'Format foto harus JPG, PNG, atau WEBP.'];
        }

        $dir = __DIR__ . '/../uploads/profiles/';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $fileName = "AVATAR_" . $userId . "_" . time() . "_" . bin2hex(random_bytes(4)) . "." . $allowedMimes[$mime];
        if (move_uploaded_file($file['tmp_name'], $dir . $fileName)) {
            $stmt = $this->conn->prepare("UPDATE {$this->table} SET foto = :foto WHERE id = :id");
            $stmt->execute([':foto' => $fileName, ':id' => $userId]);
            return ['status' => true, 'foto' => $fileName, 'message' => 'Foto profil berhasil diperbarui!'];
        }
        return ['status' => false, 'message' => 'Gagal mengunggah foto profil.'];
    }

    // [PBO - METHOD / BEHAVIOR] Memperbarui data profil pengguna (nama, WA, foto, opsional password)
    public function updateProfile(int $userId, array $data, ?array $file = null): array {
        $nama = trim($data['nama_lengkap'] ?? '');
        $wa   = trim($data['no_wa'] ?? '');
        $pass = $data['password_baru'] ?? '';

        if ($nama === '' || $wa === '') {
            return ['status' => false, 'message' => 'Nama lengkap dan nomor WhatsApp wajib diisi!'];
        }

        if ($pass !== '' && strlen($pass) < 6) {
            return ['status' => false, 'message' => 'Password baru minimal 6 karakter!'];
        }

        // Ambil data user terbaru saat ini
        $stmtGet = $this->conn->prepare("SELECT id, nama_lengkap, nim, email, no_wa, role, foto FROM {$this->table} WHERE id = :id LIMIT 1");
        $stmtGet->execute([':id' => $userId]);
        $current = $stmtGet->fetch();
        if (!$current) {
            return ['status' => false, 'message' => 'Akun tidak ditemukan.'];
        }

        // Jika user juga mengunggah foto baru
        $fotoName = $current['foto'];
        if ($file && isset($file['error']) && $file['error'] === UPLOAD_ERR_OK) {
            $upload = $this->updateAvatar($userId, $file);
            if (!$upload['status']) {
                return $upload;
            }
            $fotoName = $upload['foto'];
        }

        // Susun query update (password hanya diubah jika diisi)
        if ($pass !== '') {
            $stmt = $this->conn->prepare("
                UPDATE {$this->table}
                SET nama_lengkap = :nama, no_wa = :wa, password = :pass
                WHERE id = :id
            ");
            $ok = $stmt->execute([
                ':nama' => $nama,
                ':wa'   => $wa,
                ':pass' => password_hash($pass, PASSWORD_DEFAULT),
                ':id'   => $userId
            ]);
        } else {
            $stmt = $this->conn->prepare("
                UPDATE {$this->table}
                SET nama_lengkap = :nama, no_wa = :wa
                WHERE id = :id
            ");
            $ok = $stmt->execute([
                ':nama' => $nama,
                ':wa'   => $wa,
                ':id'   => $userId
            ]);
        }

        if (!$ok) {
            return ['status' => false, 'message' => 'Gagal menyimpan perubahan profil.'];
        }

        // Kembalikan data terbaru untuk disinkronkan ke $_SESSION['user']
        $current['nama_lengkap'] = $nama;
        $current['no_wa']        = $wa;
        $current['foto']         = $fotoName;

        return [
            'status'  => true,
            'user'    => $current,
            'message' => 'Profil berhasil diperbarui!'
        ];
    }

    // [PBO - POLYMORPHISM] Implementasi spesifik dari abstract method getSummary() milik BaseModel
    public function getSummary(): array {
        $stmt = $this->conn->query("SELECT role, COUNT(*) as total FROM {$this->table} GROUP BY role");
        return $stmt->fetchAll();
    }
}   