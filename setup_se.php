<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

$remoteAddress = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($remoteAddress, ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('Setup awal hanya dapat dibuka dari komputer yang menjalankan XAMPP.');
}

$existingSe = (int) $pdo->query("SELECT COUNT(*) FROM pengguna WHERE role = 'se'")->fetchColumn();
if ($existingSe > 0) {
    set_flash('info', 'Setup SE sudah ditutup karena akun SE telah tersedia.');
    header('Location: login.php?role=se');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string) ($_POST['nama'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirmation = (string) ($_POST['confirm_password'] ?? '');

    if ($name === '' || mb_strlen($name) > 100) {
        $error = 'Nama wajib diisi (maksimal 100 karakter).';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100) {
        $error = 'Alamat email tidak valid.';
    } elseif (strlen($password) < 10) {
        $error = 'Password harus berisi minimal 10 karakter.';
    } elseif ($password !== $confirmation) {
        $error = 'Konfirmasi password tidak sama.';
    } else {
        $lock = $pdo->query("SELECT GET_LOCK('indlab_plus_initial_se', 5)")->fetchColumn();
        if ((int) $lock !== 1) {
            $error = 'Setup sedang digunakan. Tunggu sebentar lalu coba lagi.';
        } else {
            try {
                $existingSe = (int) $pdo->query("SELECT COUNT(*) FROM pengguna WHERE role = 'se'")->fetchColumn();
                if ($existingSe > 0) {
                    $error = 'Akun SE sudah dibuat. Silakan masuk.';
                } else {
                    $statement = $pdo->prepare(
                        'INSERT INTO pengguna (email, password, role, nama, nim_pengguna)
                         VALUES (:email, :password, :role, :nama, NULL)'
                    );
                    $statement->execute([
                        'email' => $email,
                        'password' => password_hash($password, PASSWORD_DEFAULT),
                        'role' => 'se',
                        'nama' => $name,
                    ]);
                    set_flash('success', 'Akun SE berhasil dibuat. Silakan masuk.');
                    header('Location: login.php?role=se');
                    exit;
                }
            } catch (PDOException $exception) {
                error_log('IndLab+ initial SE setup failed: ' . $exception->getMessage());
                $error = $exception->getCode() === '23000'
                    ? 'Email tersebut sudah digunakan.'
                    : 'Akun SE tidak dapat dibuat. Periksa koneksi database dan coba lagi.';
            } finally {
                $pdo->query("SELECT RELEASE_LOCK('indlab_plus_initial_se')");
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Setup Student Employment | IndLab+</title>
    <link rel="stylesheet" href="dashboard.css?v=<?= (int) filemtime(__DIR__ . '/dashboard.css') ?>">
    <script src="assets/password-toggle.js?v=<?= (int) filemtime(__DIR__ . '/assets/password-toggle.js') ?>" defer></script>
</head>
<body class="auth-page">
    <main class="auth-card">
        <a class="brand-mark" href="index.html">IndLab<span>+</span></a>
        <p class="eyebrow">PENYIAPAN AWAL</p>
        <h1>Buat akun Student Employment</h1>
        <p class="muted">Form ini hanya aktif sekali, selama belum ada akun SE. Gunakan password kuat.</p>
        <?php if ($error !== ''): ?><div class="notice notice-error"><?= e($error) ?></div><?php endif; ?>
        <form method="post" class="stack-form">
            <?= csrf_input() ?>
            <label>Nama
                <input type="text" name="nama" maxlength="100" required value="<?= e($_POST['nama'] ?? '') ?>">
            </label>
            <label>Email
                <input type="email" name="email" maxlength="100" required value="<?= e($_POST['email'] ?? '') ?>">
            </label>
            <label>Password (minimal 10 karakter)
                <span class="password-wrapper">
                    <input id="setup-password" type="password" name="password" minlength="10" required autocomplete="new-password">
                    <button class="password-toggle" type="button" data-password-toggle aria-controls="setup-password" aria-label="Tampilkan password" aria-pressed="false">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z"></path><circle cx="12" cy="12" r="2.5"></circle><path data-eye-slash d="m4 4 16 16" hidden></path></svg>
                    </button>
                </span>
            </label>
            <label>Konfirmasi password
                <span class="password-wrapper">
                    <input id="setup-confirm-password" type="password" name="confirm_password" minlength="10" required autocomplete="new-password">
                    <button class="password-toggle" type="button" data-password-toggle aria-controls="setup-confirm-password" aria-label="Tampilkan password" aria-pressed="false">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z"></path><circle cx="12" cy="12" r="2.5"></circle><path data-eye-slash d="m4 4 16 16" hidden></path></svg>
                    </button>
                </span>
            </label>
            <button class="button button-primary" type="submit">Buat akun SE</button>
        </form>
        <a class="back-link" href="index.html">Kembali ke halaman awal</a>
    </main>
</body>
</html>
