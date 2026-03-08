<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

$admin_name = $_SESSION['admin_name'];
$admin_role = $_SESSION['role'] ?? 'admin'; // Default to admin if not set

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

// If role not in session, get it from database
if (!isset($_SESSION['role'])) {
    try {
        $stmt = $pdo->prepare("SELECT role FROM staff WHERE id = ?");
        $stmt->execute([$_SESSION['admin_id']]);
        $staff = $stmt->fetch();
        if ($staff) {
            $admin_role = $staff['role'];
            $_SESSION['role'] = $admin_role;
        }
    } catch (Exception $e) {
        error_log("Role fetch error: " . $e->getMessage());
    }
}

// Fetch applicants based on role
$applicants = [];
try {
    if ($admin_role === 'admin') {
        // Admin sees all applicants with operator info
        $stmt = $pdo->query("
            SELECT f.*, s.name as operator_name
            FROM formulir f
            LEFT JOIN assessments a ON f.id = a.formulir_id
            LEFT JOIN staff s ON a.staff_id = s.id
            ORDER BY f.id DESC
        ");
    } else {
        // Operator sees only assigned applicants
        $stmt = $pdo->prepare("
            SELECT f.*, s.name as operator_name
            FROM formulir f
            INNER JOIN assessments a ON f.id = a.formulir_id
            INNER JOIN staff s ON a.staff_id = s.id
            WHERE a.staff_id = ?
            ORDER BY f.id DESC
        ");
        $stmt->execute([$_SESSION['admin_id']]);
    }
    $applicants = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Applicants query error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - STIBSA PMB</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <style>body { padding-top: 70px; }</style>
</head>
<body>
<nav class="navbar navbar-default navbar-fixed-top">
  <div class="container">
    <div class="navbar-header">
      <a class="navbar-brand" href="#">STIBSA PMB - Admin</a>
    </div>
    <ul class="nav navbar-nav navbar-right">
      <li><a href="#">Welcome, <?= htmlspecialchars($admin_name) ?> (<?= htmlspecialchars(ucfirst($admin_role)) ?>)</a></li>
      <li><a href="admin_logout.php">Logout</a></li>
    </ul>
  </div>
</nav>

<div class="container">
    <div class="row">
        <div class="col-md-12">
            <h2>Daftar Pendaftar</h2>
            <div class="mb-3">
                <a href="export_excel.php" class="btn btn-success btn-xs">Export to Excel (.xlsx)</a>
            </div>
            <br/>
                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nama Lengkap</th>
                                <th>Email</th>
                                <th>Nomor HP</th>
                                <th>Jenis Pendaftaran</th>
                                <th>Pilihan Jurusan</th>
                                <th>Operator</th>
                                <th>ID Pendaftaran</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($applicants as $app): ?>
                                <tr>
                                    <td><?= htmlspecialchars($app['id']) ?></td>
                                    <td><?= htmlspecialchars($app['nama_lengkap']) ?></td>
                                    <td><?= htmlspecialchars($app['email']) ?></td>
                                    <td><?= htmlspecialchars($app['nomor_hanphone']) ?></td>
                                    <td><?= htmlspecialchars($app['jenis_pendaftaran']) ?></td>
                                    <td><?= htmlspecialchars($app['pilihan_jurusan']) ?></td>
                                    <td>
                                        <?= htmlspecialchars($app['operator_name'] ?? 'Belum ditugaskan') ?>
                                    </td>
                                    <td><?= htmlspecialchars($app['id']) ?></td>
                                    <td>
                                        <a href="applicant_detail.php?id=<?= htmlspecialchars($app['id']) ?>" class="btn btn-xs btn-info">DETAIL</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p>Total pendaftar: <?= count($applicants) ?></p>
        </div>
    </div>
</div>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>
</body>
</html>