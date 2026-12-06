<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.html');
    exit;
}

verify_csrf();

$name = trim((string) ($_POST['nama'] ?? ''));
$nim = trim((string) ($_POST['nim_pengguna'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$confirmation = (string) ($_POST['confirm_password'] ?? '');

if ($name === '' || mb_strlen($name) > 100 || $nim === '' || mb_strlen($nim) > 30) {
    set_flash('error', 'Nama dan NIM wajib diisi. Periksa kembali panjang datanya.');
    header('Location: register.php');
    exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100) {
    set_flash('error', 'Format email tidak valid.');
    header('Location: register.php');
    exit;
}
if (strlen($password) < 8) {
    set_flash('error', 'Password harus berisi minimal 8 karakter.');
    header('Location: register.php');
    exit;
}
if ($password !== $confirmation) {
    set_flash('error', 'Password dan konfirmasi password tidak sama.');
    header('Location: register.php');
    exit;
}

try {
    $statement = $pdo->prepare(
        'INSERT INTO pengguna (email, password, role, nama, nim_pengguna)
         VALUES (:email, :password, :role, :nama, :nim)'
    );
    $statement->execute([
        'email' => $email,
        'password' => password_hash($password, PASSWORD_DEFAULT),
        'role' => 'mahasiswa',
        'nama' => $name,
        'nim' => $nim,
    ]);
} catch (PDOException $exception) {
    error_log('IndLab+ student registration failed: ' . $exception->getMessage());
    set_flash('error', $exception->getCode() === '23000'
        ? 'Email tersebut sudah terdaftar.'
        : 'Pendaftaran gagal. Periksa koneksi database dan coba lagi.');
    header('Location: register.php');
    exit;
}

set_flash('success', 'Pendaftaran berhasil. Silakan masuk.');
header('Location: login.php?role=mahasiswa');
exit;
