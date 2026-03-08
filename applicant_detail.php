<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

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
    die('Connection failed: ' . $e->getMessage());
}

// Get user role
$admin_role = $_SESSION['role'] ?? 'admin';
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
        die('Role fetch error: ' . $e->getMessage());
    }
}

// Check if ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die('Invalid applicant ID');
}

$applicant_id = (int)$_GET['id'];

// Fetch applicant details
$applicant = null;
try {
    $query = "
        SELECT
            f.*,
            s.name as operator_name,
            w1.nama_wilayah as propinsi_nama,
            w2.nama_wilayah as kabupaten_kota_nama,
            w3.nama_wilayah as kecamatan_nama,
            w4.nama_wilayah as propinsi_ayah_wali_nama,
            w5.nama_wilayah as kabupaten_kota_ayah_wali_nama,
            w6.nama_wilayah as kecamatan_ayah_wali_nama,
            w7.nama_wilayah as propinsi_ibu_nama,
            w8.nama_wilayah as kabupaten_kota_ibu_nama,
            w9.nama_wilayah as kecamatan_ibu_nama
        FROM formulir f
        LEFT JOIN assessments a ON f.id = a.formulir_id
        LEFT JOIN staff s ON a.staff_id = s.id
        LEFT JOIN wilayah w1 ON f.propinsi = w1.id_wilayah
        LEFT JOIN wilayah w2 ON f.kabupaten_kota = w2.id_wilayah
        LEFT JOIN wilayah w3 ON f.kecamatan = w3.id_wilayah
        LEFT JOIN wilayah w4 ON f.propinsi_ayah_wali = w4.id_wilayah
        LEFT JOIN wilayah w5 ON f.kabupaten_kota_ayah_wali = w5.id_wilayah
        LEFT JOIN wilayah w6 ON f.kecamatan_ayah_wali = w6.id_wilayah
        LEFT JOIN wilayah w7 ON f.propinsi_ibu = w7.id_wilayah
        LEFT JOIN wilayah w8 ON f.kabupaten_kota_ibu = w8.id_wilayah
        LEFT JOIN wilayah w9 ON f.kecamatan_ibu = w9.id_wilayah
        WHERE f.id = ?
    ";

    $stmt = $pdo->prepare($query);
    $stmt->execute([$applicant_id]);
    $applicant = $stmt->fetch();

    if (!$applicant) {
        die('Applicant not found');
    }

    // Check if operator can access this applicant
    if ($admin_role !== 'admin' && $applicant['operator_name'] !== $_SESSION['admin_name']) {
        die('Access denied');
    }

} catch (Exception $e) {
    die('Query error: ' . $e->getMessage());
}

$admin_name = $_SESSION['admin_name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Detail Pendaftar - STIBSA PMB</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <style>
        body { padding-top: 70px; }
        .detail-section { margin-bottom: 30px; }
        .detail-label { font-weight: bold; }

        @media print {
            @page {
                size: A4;
                margin: 1cm;
            }

            body {
                padding-top: 0;
                font-size: 12pt;
                line-height: 1.4;
            }

            nav {
                display: none !important;
            }

            .btn, .btn-xs {
                display: none !important;
            }

            .container {
                width: 100% !important;
                max-width: none !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            .panel {
                border: 1px solid #000 !important;
                margin-bottom: 20px !important;
                page-break-inside: avoid;
            }

            .panel-heading {
                background-color: #f5f5f5 !important;
                border-bottom: 1px solid #000 !important;
            }

            .panel-title {
                font-size: 14pt !important;
                font-weight: bold !important;
            }

            .detail-label {
                font-weight: bold;
                display: inline-block;
                width: 200px;
            }

            h2 {
                font-size: 18pt !important;
                margin-bottom: 20px !important;
                text-align: center !important;
                border-bottom: 2px solid #000 !important;
                padding-bottom: 10px !important;
            }

            p {
                margin-bottom: 8px !important;
            }

            .row {
                margin: 0 !important;
            }

            .panel:nth-child(odd) {
                background-color: #f9f9f9 !important;
            }

            .panel:nth-child(even) {
                background-color: #ffffff !important;
            }

            .detail-section p:nth-child(odd) {
                background-color: #f8f8f8 !important;
                padding: 2px 4px !important;
                margin-bottom: 2px !important;
            }

            .detail-section p:nth-child(even) {
                background-color: #ffffff !important;
                padding: 2px 4px !important;
                margin-bottom: 2px !important;
            }
        }
    </style>
</head>
<body>
<nav class="navbar navbar-default navbar-fixed-top">
  <div class="container">
    <div class="navbar-header">
      <a class="navbar-brand" href="#">STIBSA PMB - Admin</a>
    </div>
    <ul class="nav navbar-nav navbar-right">
      <li><a href="#">Welcome, <?= htmlspecialchars($admin_name) ?> (<?= htmlspecialchars(ucfirst($admin_role)) ?>)</a></li>
      <li><a href="admin_dashboard.php">Dashboard</a></li>
      <li><a href="admin_logout.php">Logout</a></li>
    </ul>
  </div>
</nav>

<div class="container">
    <div class="row">
        <div class="col-md-12">
            <h2>Detail Pendaftar</h2>
            <p><strong>ID Pendaftaran:</strong> <?= htmlspecialchars($applicant['id']) ?></p>
            <p><strong>Operator yang Menangani:</strong> <?= htmlspecialchars($applicant['operator_name'] ?? 'Belum ditugaskan') ?></p>
            <br/>
                <a href="admin_dashboard.php" class="btn btn-primary btn-xs">Kembali ke Dashboard</a>
                <button onclick="window.print()" class="btn btn-info btn-xs">Print</button>
            <br/><br/>
            <div class="panel panel-default detail-section">
                <div class="panel-heading">
                    <h3 class="panel-title">Informasi Pribadi</h3>
                </div>
                <div class="panel-body">
                    <div class="row">
                        <div class="col-md-6">
                            <?php if (!empty($applicant['nama_lengkap'])): ?>
                            <p><span class="detail-label">Nama Lengkap:</span> <?= htmlspecialchars($applicant['nama_lengkap']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($applicant['nama_ibu_kandung'])): ?>
                            <p><span class="detail-label">Nama Ibu Kandung:</span> <?= htmlspecialchars($applicant['nama_ibu_kandung']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($applicant['tempat_tanggal_lahir'])): ?>
                            <p><span class="detail-label">Tempat/Tanggal Lahir:</span> <?= htmlspecialchars($applicant['tempat_tanggal_lahir']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($applicant['jenis_kelamin'])): ?>
                            <p><span class="detail-label">Jenis Kelamin:</span> <?= htmlspecialchars($applicant['jenis_kelamin']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($applicant['agama'])): ?>
                            <p><span class="detail-label">Agama:</span> <?= htmlspecialchars($applicant['agama']) ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <?php if (!empty($applicant['nomor_hanphone'])): ?>
                            <p><span class="detail-label">Nomor HP:</span> <?= htmlspecialchars($applicant['nomor_hanphone']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($applicant['nomor_whatsapp'])): ?>
                            <p><span class="detail-label">Nomor WhatsApp:</span> <?= htmlspecialchars($applicant['nomor_whatsapp']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($applicant['email'])): ?>
                            <p><span class="detail-label">Email:</span> <?= htmlspecialchars($applicant['email']) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="panel panel-default detail-section">
                <div class="panel-heading">
                    <h3 class="panel-title">Alamat Lengkap</h3>
                </div>
                <div class="panel-body">
                    <?php if (!empty($applicant['alamat_lengkap'])): ?>
                    <p><span class="detail-label">Alamat:</span> <?= htmlspecialchars($applicant['alamat_lengkap']) ?></p>
                    <?php endif; ?>
                    <?php if (!empty($applicant['propinsi_nama'])): ?>
                    <p><span class="detail-label">Provinsi:</span> <?= htmlspecialchars($applicant['propinsi_nama']) ?></p>
                    <?php endif; ?>
                    <?php if (!empty($applicant['kabupaten_kota_nama'])): ?>
                    <p><span class="detail-label">Kabupaten/Kota:</span> <?= htmlspecialchars($applicant['kabupaten_kota_nama']) ?></p>
                    <?php endif; ?>
                    <?php if (!empty($applicant['kecamatan_nama'])): ?>
                    <p><span class="detail-label">Kecamatan:</span> <?= htmlspecialchars($applicant['kecamatan_nama']) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="panel panel-default detail-section">
                <div class="panel-heading">
                    <h3 class="panel-title">Informasi Pendidikan</h3>
                </div>
                <div class="panel-body">
                    <div class="row">
                        <div class="col-md-6">
                            <?php if (!empty($applicant['jenis_pendaftaran'])): ?>
                            <p><span class="detail-label">Jenis Pendaftaran:</span> <?= htmlspecialchars($applicant['jenis_pendaftaran']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($applicant['nama_asal_sekolah'])): ?>
                            <p><span class="detail-label">Nama Asal Sekolah:</span> <?= htmlspecialchars($applicant['nama_asal_sekolah']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($applicant['tingkat_pendidikan'])): ?>
                            <p><span class="detail-label">Tingkat Pendidikan:</span> <?= htmlspecialchars($applicant['tingkat_pendidikan']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($applicant['jurusan'])): ?>
                            <p><span class="detail-label">Jurusan:</span> <?= htmlspecialchars($applicant['jurusan']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($applicant['tahun_lulus'])): ?>
                            <p><span class="detail-label">Tahun Lulus:</span> <?= htmlspecialchars($applicant['tahun_lulus']) ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <?php if (!empty($applicant['nama_perguruan_tinggi'])): ?>
                            <p><span class="detail-label">Nama Perguruan Tinggi:</span> <?= htmlspecialchars($applicant['nama_perguruan_tinggi']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($applicant['jurusan_perguruan_tinggi'])): ?>
                            <p><span class="detail-label">Jurusan Perguruan Tinggi:</span> <?= htmlspecialchars($applicant['jurusan_perguruan_tinggi']) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="panel panel-default detail-section">
                <div class="panel-heading">
                    <h3 class="panel-title">Informasi Ayah/Wali</h3>
                </div>
                <div class="panel-body">
                    <div class="row">
                        <div class="col-md-6">
                            <?php if (!empty($applicant['nama_lengkap_ayah_wali'])): ?>
                            <p><span class="detail-label">Nama Lengkap:</span> <?= htmlspecialchars($applicant['nama_lengkap_ayah_wali']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($applicant['nomor_handphone_ayah_wali'])): ?>
                            <p><span class="detail-label">Nomor HP:</span> <?= htmlspecialchars($applicant['nomor_handphone_ayah_wali']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($applicant['nomor_whatsapp_ayah_wali'])): ?>
                            <p><span class="detail-label">Nomor WhatsApp:</span> <?= htmlspecialchars($applicant['nomor_whatsapp_ayah_wali']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($applicant['pekerjaan_ayah_wali'])): ?>
                            <p><span class="detail-label">Pekerjaan:</span> <?= htmlspecialchars($applicant['pekerjaan_ayah_wali']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($applicant['penghasilan_ayah_wali'])): ?>
                            <p><span class="detail-label">Penghasilan:</span> <?= htmlspecialchars($applicant['penghasilan_ayah_wali']) ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <?php if (!empty($applicant['alamat_lengkap_ayah_wali'])): ?>
                            <p><span class="detail-label">Alamat Lengkap:</span> <?= htmlspecialchars($applicant['alamat_lengkap_ayah_wali']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($applicant['propinsi_ayah_wali_nama'])): ?>
                            <p><span class="detail-label">Provinsi:</span> <?= htmlspecialchars($applicant['propinsi_ayah_wali_nama']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($applicant['kabupaten_kota_ayah_wali_nama'])): ?>
                            <p><span class="detail-label">Kabupaten/Kota:</span> <?= htmlspecialchars($applicant['kabupaten_kota_ayah_wali_nama']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($applicant['kecamatan_ayah_wali_nama'])): ?>
                            <p><span class="detail-label">Kecamatan:</span> <?= htmlspecialchars($applicant['kecamatan_ayah_wali_nama']) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="panel panel-default detail-section">
                <div class="panel-heading">
                    <h3 class="panel-title">Informasi Ibu</h3>
                </div>
                <div class="panel-body">
                    <div class="row">
                        <div class="col-md-6">
                            <?php if (!empty($applicant['nama_lengkap_ibu'])): ?>
                            <p><span class="detail-label">Nama Lengkap:</span> <?= htmlspecialchars($applicant['nama_lengkap_ibu']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($applicant['nomor_hanphone_ibu'])): ?>
                            <p><span class="detail-label">Nomor HP:</span> <?= htmlspecialchars($applicant['nomor_hanphone_ibu']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($applicant['nomor_whatsapp_ibu'])): ?>
                            <p><span class="detail-label">Nomor WhatsApp:</span> <?= htmlspecialchars($applicant['nomor_whatsapp_ibu']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($applicant['pekerjaan_ibu'])): ?>
                            <p><span class="detail-label">Pekerjaan:</span> <?= htmlspecialchars($applicant['pekerjaan_ibu']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($applicant['penghasilan_ibu'])): ?>
                            <p><span class="detail-label">Penghasilan:</span> <?= htmlspecialchars($applicant['penghasilan_ibu']) ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <?php if (!empty($applicant['alamat_lengkap_ibu'])): ?>
                            <p><span class="detail-label">Alamat Lengkap:</span> <?= htmlspecialchars($applicant['alamat_lengkap_ibu']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($applicant['propinsi_ibu_nama'])): ?>
                            <p><span class="detail-label">Provinsi:</span> <?= htmlspecialchars($applicant['propinsi_ibu_nama']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($applicant['kabupaten_kota_ibu_nama'])): ?>
                            <p><span class="detail-label">Kabupaten/Kota:</span> <?= htmlspecialchars($applicant['kabupaten_kota_ibu_nama']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($applicant['kecamatan_ibu_nama'])): ?>
                            <p><span class="detail-label">Kecamatan:</span> <?= htmlspecialchars($applicant['kecamatan_ibu_nama']) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="panel panel-default detail-section">
                <div class="panel-heading">
                    <h3 class="panel-title">Informasi Peminatan</h3>
                </div>
                <div class="panel-body">
                    <?php if (!empty($applicant['pilihan_jurusan'])): ?>
                    <p><span class="detail-label">Pilihan Jurusan:</span> <?= htmlspecialchars($applicant['pilihan_jurusan']) ?></p>
                    <?php endif; ?>
                    <?php if (!empty($applicant['mengetahui_informasi_STIB'])): ?>
                    <p><span class="detail-label">Mengetahui STIBSA dari:</span> <?= htmlspecialchars($applicant['mengetahui_informasi_STIB']) ?></p>
                    <?php endif; ?>
                </div>
            </div>
            <br/><br/>
        </div>
    </div>
</div>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>
</body>
</html>