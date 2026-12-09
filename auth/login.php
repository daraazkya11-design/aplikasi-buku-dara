<?php
/**
 * Halaman Login PinkBook Store
 * Mendukung login dengan username atau email + password_verify().
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

// Jika sudah login, arahkan ke dashboard masing-masing role
if (!empty($_SESSION['user']['id_user'])) {
    if (($_SESSION['user']['role'] ?? '') === 'admin') {
        redirect('admin/dashboard.php');
    }
    redirect('kasir/dashboard.php');
}

$error = '';
$identity = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } else {
        $identity = trim($_POST['identity'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($identity === '' || $password === '') {
            $error = 'Username/Email dan Password wajib diisi.';
        } elseif ($pdo === null) {
            $error = 'Koneksi database gagal. Pastikan MySQL aktif dan database db_pinkbook sudah diimport.';
        } else {
            $stmt = $pdo->prepare('SELECT id_user, nama, username, email, password, role, status FROM users WHERE username = ? OR email = ? LIMIT 1');
            $stmt->execute([$identity, $identity]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                if ($user['status'] !== 'aktif') {
                    $error = 'Akun Anda sedang dinonaktifkan. Hubungi Admin.';
                } else {
                    session_regenerate_id(true);
                    $_SESSION['user'] = [
                        'id_user'  => (int) $user['id_user'],
                        'nama'     => $user['nama'],
                        'username' => $user['username'],
                        'email'    => $user['email'],
                        'role'     => $user['role'],
                    ];

                    set_flash('success', 'Login Berhasil', 'Selamat datang kembali, ' . $user['nama'] . '!');
                    if ($user['role'] === 'admin') {
                        redirect('admin/dashboard.php');
                    }
                    redirect('kasir/dashboard.php');
                }
            } else {
                $error = 'Username/Email atau Password salah.';
            }
        }
    }
}

$pageTitle = 'Login';
$isStandalonePage = true;
require_once __DIR__ . '/../includes/header.php';
?>

<div class="login-wrapper">
    <div class="login-card">
        <div class="login-card-header">
            <div class="d-inline-flex align-items-center justify-content-center bg-white rounded-4 p-2 shadow-sm mb-3">
                <img src="<?= e(base_url('assets/images/logo.svg')) ?>" alt="PinkBook Store" width="46" height="46">
            </div>
            <h4 class="fw-bold mb-1">
                <i class="bi bi-book-half me-1"></i> PinkBook Store
            </h4>
            <p class="mb-0 small opacity-90"><?= e(APP_TAGLINE) ?></p>
        </div>

        <div class="p-4">
            <?php
            $flash = get_flash();
            if ($flash):
                $_SESSION['_render_swal_flash'] = $flash;
                $alertClass = $flash['type'] === 'success' ? 'alert-success' : ($flash['type'] === 'warning' ? 'alert-warning' : 'alert-danger');
            ?>
                <div class="alert <?= e($alertClass) ?> rounded-3 small">
                    <strong><?= e($flash['title']) ?>:</strong> <?= e($flash['message']) ?>
                </div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger rounded-3 small d-flex align-items-center gap-2">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <span><?= e($error) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="" novalidate>
                <?= csrf_field() ?>

                <div class="mb-3">
                    <label for="identity" class="form-label fw-medium small">Username atau Email</label>
                    <div class="input-group">
                        <span class="input-group-text bg-pink-subtle border-end-0" style="border-color: #F2C9DC; border-radius: 12px 0 0 12px;">
                            <i class="bi bi-person-heart text-pink"></i>
                        </span>
                        <input type="text" id="identity" name="identity" class="form-control border-start-0"
                               style="border-radius: 0 12px 12px 0;"
                               placeholder="Masukkan username atau email" value="<?= e($identity) ?>" required autofocus>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label fw-medium small">Password</label>
                    <div class="input-group">
                        <span class="input-group-text bg-pink-subtle border-end-0" style="border-color: #F2C9DC; border-radius: 12px 0 0 12px;">
                            <i class="bi bi-lock-fill text-pink"></i>
                        </span>
                        <input type="password" id="password" name="password" class="form-control border-start-0 border-end-0"
                               placeholder="Masukkan password" required>
                        <button type="button" id="togglePassword" class="btn btn-outline-secondary border-start-0"
                                style="border-color: #F2C9DC; border-radius: 0 12px 12px 0;" title="Lihat Password">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-pink w-100 py-2 mt-2 fw-semibold">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Login Sekarang
                </button>
            </form>

            <div class="mt-4 p-3 rounded-4 bg-pink-soft-gradient border" style="border-color: #F8D3E4 !important;">
                <div class="small fw-semibold text-pink mb-1">
                    <i class="bi bi-info-circle me-1"></i> Akun Demo Pengujian:
                </div>
                <div class="small text-muted">
                    <div><strong>Admin:</strong> <code>admin@pinkbook.com</code> / <code>admin123</code></div>
                    <div><strong>Kasir:</strong> <code>kasir@pinkbook.com</code> / <code>kasir123</code></div>
                </div>
            </div>

            <div class="text-center mt-3">
                <a href="<?= e(base_url('index.php')) ?>" class="small text-pink fw-medium">
                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Beranda
                </a>
            </div>
        </div>
    </div>
</div>

<?php
$extraScripts = <<<'HTML'
<script>
document.getElementById('togglePassword')?.addEventListener('click', function () {
    const pwd = document.getElementById('password');
    const icon = this.querySelector('i');
    if (pwd.type === 'password') {
        pwd.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        pwd.type = 'password';
        icon.className = 'bi bi-eye';
    }
});
</script>
HTML;

if ($error !== '') {
    $errJson = json_encode($error);
    $extraScripts .= "<script>document.addEventListener('DOMContentLoaded',function(){ if(typeof Swal!=='undefined'){ Swal.fire({icon:'error',title:'Login Gagal',text:{$errJson},confirmButtonColor:'#FF69B4'}); } });</script>";
}

require_once __DIR__ . '/../includes/footer.php';
?>

