<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.html');
    exit;
}

verify_csrf();

$email = trim((string) ($_POST['email'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$role = (string) ($_POST['role'] ?? '');
$allowedRoles = ['mahasiswa', 'aslab', 'se'];

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '' || !in_array($role, $allowedRoles, true)) {
    set_flash('error', 'Email, password, atau role tidak valid.');
    header('Location: login.php?role=' . rawurlencode(in_array($role, $allowedRoles, true) ? $role : 'mahasiswa'));
    exit;
}

$statement = $pdo->prepare(
    'SELECT id_pengguna, email, password, role, nama
     FROM pengguna
     WHERE email = :email AND role = :role
     LIMIT 1'
);
$statement->execute(['email' => $email, 'role' => $role]);
$user = $statement->fetch();

if (!$user || !is_string($user['password']) || !password_verify($password, $user['password'])) {
    set_flash('error', 'Email atau password salah untuk role yang dipilih.');
    header('Location: login.php?role=' . rawurlencode($role));
    exit;
}

session_regenerate_id(true);
$_SESSION['user'] = [
    'id_pengguna' => (int) $user['id_pengguna'],
    'email' => $user['email'],
    'role' => $user['role'],
    'nama' => $user['nama'],
];

redirect_dashboard();
