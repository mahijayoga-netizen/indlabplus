
<?php
require_once __DIR__ . '/auth.php';

$role = 'mahasiswa';
$flash = take_flash();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account | IndLab+</title>
    <link rel="stylesheet" href="register.css?v=<?= (int) filemtime(__DIR__ . '/register.css') ?>">
    <link rel="stylesheet" href="dashboard.css?v=<?= (int) filemtime(__DIR__ . '/dashboard.css') ?>">
    <script src="assets/password-toggle.js?v=<?= (int) filemtime(__DIR__ . '/assets/password-toggle.js') ?>" defer></script>
</head>

<body>

<div class="register-page">

    <div class="orange-circle"></div>
    <div class="yellow-circle"></div>

    <!-- HEADER -->
    <header class="header">
        <div class="header-logos">
            <img src="assets/logo-industri.png" alt="Logo Teknik Industri">
            <img src="assets/logo-uny.png" alt="Logo UNY">
        </div>

        <div class="header-text">
            <p>Industrial Engineering Laboratory</p>
            <strong>Universitas Negeri Yogyakarta</strong>
        </div>
    </header>

    <main class="main-content">

        <!-- BAGIAN KIRI -->
        <section class="left-section">

            <div class="brand">
                <h1>IndLab<span>+</span></h1>

                <p>
                    Little Tools,<br>
                    Big Ideas
                </p>
            </div>

            <!-- ILUSTRASI WAJAH -->
            <div class="face">

                <div class="eye eye-left">
                    <div class="pupil"></div>
                </div>

                <div class="eye eye-right">
                    <div class="pupil"></div>
                </div>

                <div class="smile"></div>

            </div>

        </section>

        <!-- BAGIAN KANAN -->
        <section class="right-section">

            <!-- MASKOT KHUSUS CREATE ACCOUNT -->
            <img
                src="assets/maskot-1.png"
                alt="Maskot Create Account IndLab+"
                class="top-mascot"
            >

            <div class="register-card">

                <h2>Create account</h2>

                <p class="subtitle">
                    Join indlab+ and make your lab experience easier!
                </p>

                <?php if ($flash): ?>
                    <div class="notice notice-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
                <?php endif; ?>

                <form action="proses_register.php" method="POST">
                    <?= csrf_input() ?>

                    <input
                        type="hidden"
                        name="role"
                        value="<?php echo htmlspecialchars($role); ?>"
                    >

                    <!-- NAME -->
                    <div class="form-group">
                        <label for="nama">Name</label>
                        <input
                            type="text"
                            id="nama"
                            name="nama"
                            placeholder="Enter your name"
                            required
                        >
                    </div>

<div class="form-group">
    <label for="nim_pengguna">NIM</label>
    <input
        type="text"
        id="nim_pengguna"
        name="nim_pengguna"
        placeholder="Enter your NIM"
        maxlength="30"
        required
    >
</div>

                    <!-- EMAIL -->
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder="Enter your email"
                            required
                        >
                    </div>

                    <!-- PASSWORD -->
                    <div class="form-group">
                        <label for="password">Password</label>

                        <div class="password-wrapper">
                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Enter your password"
                                minlength="8"
                                required
                                autocomplete="new-password"
                            >
                            <button class="password-toggle" type="button" data-password-toggle aria-controls="password" aria-label="Tampilkan password" aria-pressed="false">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z"></path><circle cx="12" cy="12" r="2.5"></circle><path data-eye-slash d="m4 4 16 16" hidden></path></svg>
                            </button>
                        </div>
                    </div>

                    <!-- CONFIRM PASSWORD -->
                    <div class="form-group">
                        <label for="confirm_password">Confirm</label>

                        <div class="password-wrapper">
                            <input
                                type="password"
                                id="confirm_password"
                                name="confirm_password"
                                placeholder="Confirm your password"
                                minlength="8"
                                required
                                autocomplete="new-password"
                            >
                            <button class="password-toggle" type="button" data-password-toggle aria-controls="confirm_password" aria-label="Tampilkan password" aria-pressed="false">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z"></path><circle cx="12" cy="12" r="2.5"></circle><path data-eye-slash d="m4 4 16 16" hidden></path></svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="register-button">
                        Create account
                    </button>

                </form>
                <p class="auth-secondary">Sudah punya akun? <a href="login.php?role=mahasiswa">Masuk</a></p>

            </div>

        </section>

    </main>

</div>

</body>
</html>
