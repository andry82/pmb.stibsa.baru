<?php
session_start();

$host = '127.0.0.1';
$db   = 'stibsa_pmb';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (Exception $e) {
    echo 'Connection failed: ' . htmlspecialchars($e->getMessage());
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter';
    } else {
        try {
            // Check if email exists in formulir
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM formulir WHERE email = ?");
            $stmt->execute([$email]);
            $result = $stmt->fetch();
            if ($result['count'] == 0) {
                $error = 'Email tidak terdaftar sebagai pendaftar';
            } else {
                // Check if already registered
                $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM users WHERE email = ?");
                $stmt->execute([$email]);
                $result = $stmt->fetch();
                if ($result['count'] > 0) {
                    $error = 'Email sudah terdaftar untuk login';
                } else {
                    // Register
                    $password_hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("INSERT INTO users (email, password_hash) VALUES (?, ?)");
                    $stmt->execute([$email, $password_hash]);
                    $success = 'Registrasi berhasil! Silakan login.';
                }
            }
        } catch (Exception $e) {
            $error = 'Error: ' . htmlspecialchars($e->getMessage());
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Registrasi Pendaftar</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <style>body { padding-top: 70px; padding-bottom: 70px; }</style>
</head>
<body>
<nav class="navbar navbar-default navbar-fixed-top">
  <div class="container">
    <div class="navbar-header">
      <a class="navbar-brand" href="#">STIBSA PMB</a>
    </div>
    <ul class="nav navbar-nav">
      <li><a href="index.php">Pendaftaran</a></li>
      <li class="active"><a href="#">Registrasi</a></li>
      <li><a href="login.php">Login</a></li>
    </ul>
  </div>
</nav>

<div class="container">
    <div class="row">
        <div class="col-md-4 col-md-offset-4">
            <div class="panel panel-default">
                <div class="panel-heading"><h3 class="panel-title">Registrasi untuk Edit Data</h3></div>
                <div class="panel-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                    <?php endif; ?>
                    <form method="post">
                        <div class="form-group">
                            <label for="email">Email Terdaftar</label>
                            <input type="email" class="form-control" id="email" name="email" required placeholder="Masukkan email Anda">
                        </div>
                        <div class="form-group">
                            <label for="password">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required placeholder="Buat password (min 6 karakter)">
                        </div>
                        <button type="submit" class="btn btn-primary">Registrasi</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>