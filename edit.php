<?php
session_start();

if (!isset($_SESSION['email'])) {
    header('Location: login.php');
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
    echo 'Connection failed: ' . htmlspecialchars($e->getMessage());
    exit;
}

$email = $_SESSION['email'];

// Fetch data
$stmt = $pdo->prepare("SELECT * FROM formulir WHERE email = ?");
$stmt->execute([$email]);
$data = $stmt->fetch();

if (!$data) {
    echo 'Data tidak ditemukan';
    exit;
}

// Fetch provinces
$provinces = [];
try {
    $stmt = $pdo->query("SELECT id_wilayah, nama_wilayah FROM wilayah WHERE id_level_wil = 1 ORDER BY nama_wilayah ASC");
    $provinces = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Provinces query error: " . $e->getMessage());
}

// Fetch operators from staff table
$operators = [];
try {
    $stmt = $pdo->query("SELECT id, name FROM staff WHERE role = 'operator' ORDER BY name ASC");
    $operators = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Operators query error: " . $e->getMessage());
}

// Prepare operator options for select
$operatorOptions = [];
foreach ($operators as $op) {
    $operatorOptions[$op['id']] = $op['name'];
}

// Fetch kabupaten for main address if propinsi exists
$kabupaten_main = [];
if (!empty($data['propinsi'])) {
    try {
        $stmt = $pdo->prepare("SELECT id_wilayah, nama_wilayah FROM wilayah WHERE id_level_wil = 2 AND id_induk_wilayah = ? ORDER BY nama_wilayah ASC");
        $stmt->execute([$data['propinsi']]);
        $kabupaten_main = $stmt->fetchAll();
    } catch (Exception $e) {
        error_log("Kabupaten main query error: " . $e->getMessage());
    }
}

// Fetch kecamatan for main address if kabupaten exists
$kecamatan_main = [];
if (!empty($data['kabupaten_kota'])) {
    try {
        $stmt = $pdo->prepare("SELECT id_wilayah, nama_wilayah FROM wilayah WHERE id_level_wil = 3 AND id_induk_wilayah = ? ORDER BY nama_wilayah ASC");
        $stmt->execute([$data['kabupaten_kota']]);
        $kecamatan_main = $stmt->fetchAll();
    } catch (Exception $e) {
        error_log("Kecamatan main query error: " . $e->getMessage());
    }
}

// Fetch kabupaten for ayah_wali if propinsi_ayah_wali exists
$kabupaten_ayah_wali = [];
if (!empty($data['propinsi_ayah_wali'])) {
    try {
        $stmt = $pdo->prepare("SELECT id_wilayah, nama_wilayah FROM wilayah WHERE id_level_wil = 2 AND id_induk_wilayah = ? ORDER BY nama_wilayah ASC");
        $stmt->execute([$data['propinsi_ayah_wali']]);
        $kabupaten_ayah_wali = $stmt->fetchAll();
    } catch (Exception $e) {
        error_log("Kabupaten ayah_wali query error: " . $e->getMessage());
    }
}

// Fetch kecamatan for ayah_wali if kabupaten_kota_ayah_wali exists
$kecamatan_ayah_wali = [];
if (!empty($data['kabupaten_kota_ayah_wali'])) {
    try {
        $stmt = $pdo->prepare("SELECT id_wilayah, nama_wilayah FROM wilayah WHERE id_level_wil = 3 AND id_induk_wilayah = ? ORDER BY nama_wilayah ASC");
        $stmt->execute([$data['kabupaten_kota_ayah_wali']]);
        $kecamatan_ayah_wali = $stmt->fetchAll();
    } catch (Exception $e) {
        error_log("Kecamatan ayah_wali query error: " . $e->getMessage());
    }
}

// Fetch kabupaten for ibu if propinsi_ibu exists
$kabupaten_ibu = [];
if (!empty($data['propinsi_ibu'])) {
    try {
        $stmt = $pdo->prepare("SELECT id_wilayah, nama_wilayah FROM wilayah WHERE id_level_wil = 2 AND id_induk_wilayah = ? ORDER BY nama_wilayah ASC");
        $stmt->execute([$data['propinsi_ibu']]);
        $kabupaten_ibu = $stmt->fetchAll();
    } catch (Exception $e) {
        error_log("Kabupaten ibu query error: " . $e->getMessage());
    }
}

// Fetch kecamatan for ibu if kabupaten_kota_ibu exists
$kecamatan_ibu = [];
if (!empty($data['kabupaten_kota_ibu'])) {
    try {
        $stmt = $pdo->prepare("SELECT id_wilayah, nama_wilayah FROM wilayah WHERE id_level_wil = 3 AND id_induk_wilayah = ? ORDER BY nama_wilayah ASC");
        $stmt->execute([$data['kabupaten_kota_ibu']]);
        $kecamatan_ibu = $stmt->fetchAll();
    } catch (Exception $e) {
        error_log("Kecamatan ibu query error: " . $e->getMessage());
    }
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $required = [
        'nama_lengkap','nama_ibu_kandung','alamat_lengkap','propinsi','kabupaten_kota',
        'kecamatan','tempat_tanggal_lahir','nomor_hanphone','nomor_whatsapp','email',
        'jenis_kelamin','agama','pilihan_jurusan','jenis_pendaftaran','nama_asal_sekolah',
        'tingkat_pendidikan','jurusan','tahun_lulus','nama_perguruan_tinggi','jurusan_sekolah',
        'nama_lengkap_ayah_wali','nomor_handphone_ayah_wali','nomor_whatsapp_ayah_wali',
        'propinsi_ayah_wali','kabupaten_kota_ayah_wali','kecamatan_ayah_wali','pekerjaan_ayah_wali',
        'penghasilan_ayah_wali','nama_lengkap_ibu','nomor_hanphone_ibu','nomor_whatsapp_ibu',
        'alamat_lengkap_ibu','propinsi_ibu','kabupaten_kota_ibu','kecamatan_ibu','pekerjaan_ibu',
        'penghasilan_ibu','mengetahui_informasi_STIB','operator_id'
    ];

    foreach ($required as $field) {
        $value = trim($_POST[$field] ?? '');
        if ($value === '') {
            $errors[$field] = 'This field is required';
        } else {
            if (preg_match('/(https?:\/\/|www\.)[\w\-]+\.[\w\-]+/i', $value) || stripos($value, 'ltd') !== false || stripos($value,'http://') !== false || stripos($value,'https://') !== false) {
                $errors[$field] = 'Tidak boleh mengandung URL, nama domain, atau "LTD"';
            }
        }
    }

    // Validasi format Tempat/Tanggal Lahir
    if (isset($_POST['tempat_tanggal_lahir'])) {
        $dateRegex = '/^[^,]+,\s+\d{1,2}\s+(Januari|Februari|Maret|April|Mei|Juni|Juli|Agustus|September|Oktober|November|Desember)\s+\d{4}$/';
        if (!preg_match($dateRegex, trim($_POST['tempat_tanggal_lahir']))) {
            $errors['tempat_tanggal_lahir'] = 'Format harus "Kota, 28 Juni 1982"';
        }
    }

    // Validasi email
    if (isset($_POST['email'])) {
        $new_email = trim($_POST['email']);
        if (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Format email tidak valid';
        } else {
            // Check if email is taken by another record
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM formulir WHERE email = ? AND email != ?");
            $stmt->execute([$new_email, $email]);
            $result = $stmt->fetch();
            if ($result['count'] > 0) {
                $errors['email'] = 'Email sudah digunakan oleh pendaftar lain';
            }
        }
    }

    if (empty($errors)) {
        $fields = array_keys($_POST);
        $set = implode(', ', array_map(fn($f) => "$f = :$f", $fields));
        $sql = "UPDATE formulir SET $set WHERE email = :old_email";
        $stmt = $pdo->prepare($sql);
        foreach ($fields as $f) {
            $stmt->bindValue(':' . $f, $_POST[$f]);
        }
        $stmt->bindValue(':old_email', $email);
        $stmt->execute();
        // Update session email if changed
        $_SESSION['email'] = $_POST['email'];
        echo '<p class="alert alert-success">Data berhasil diperbarui!</p>';
        // Refresh data
        $stmt = $pdo->prepare("SELECT * FROM formulir WHERE email = ?");
        $stmt->execute([$_SESSION['email']]);
        $data = $stmt->fetch();
    }
}

function old($name, $data) {
    return isset($_POST[$name]) ? htmlspecialchars($_POST[$name]) : htmlspecialchars($data[$name] ?? '');
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Data Pendaftar</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <style>body { padding-top: 70px; padding-bottom: 70px; }</style>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
</head>
<body>
<nav class="navbar navbar-default navbar-fixed-top">
  <div class="container">
    <div class="navbar-header">
      <a class="navbar-brand" href="#">STIBSA PMB</a>
    </div>
    <ul class="nav navbar-nav">
      <li><a href="index.php">Pendaftaran</a></li>
      <li><a href="login.php">Login</a></li>
      <li class="active"><a href="#">Edit Data</a></li>
      <li><a href="logout.php">Logout</a></li>
    </ul>
  </div>
</nav>

<div class="container">
    <div class="row">
        <div class="col-md-8">
            <div class="panel panel-default">
                <div class="panel-heading"><h3 class="panel-title">Edit Data Pendaftar</h3></div>
                <div class="panel-body">
    <?php if ($errors): ?>
        <div class="alert alert-danger">
            <strong>Please fix the errors below:</strong>
            <ul>
                <?php foreach ($errors as $field => $msg): ?>
                    <li><?=htmlspecialchars($field)?>: <?=htmlspecialchars($msg)?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    <form method="post" class="form-horizontal">
        <?php function field($label, $name, $type='text', $cols=7, $placeholder='', $example='', $options=null, $data) { 
            $required = true;
            if (!$placeholder) $placeholder = $example;
        ?>
        <div class="form-group">
            <label class="control-label col-sm-4"><?= $label ?></label>
            <div class="col-sm-<?= $cols ?>">
                <?php if ($type === 'textarea'): ?>
                    <textarea class="form-control" name="<?= $name ?>" placeholder="<?= $placeholder ?>" <?= $required ? 'data-required="1"' : '' ?>><?= old($name, $data) ?></textarea>
                <?php elseif ($type === 'select'): ?>
                    <select class="form-control" name="<?= $name ?>" <?= $required ? 'data-required="1"' : '' ?>>
                        <option value="">-- <?= $placeholder ?> --</option>
                        <?php if ($options): ?>
                            <?php foreach ($options as $key => $opt): ?>
                                <?php if (is_array($opt)): ?>
                                    <option value="<?= htmlspecialchars($opt['value']) ?>" <?= old($name, $data) === $opt['value'] ? 'selected' : '' ?>><?= htmlspecialchars($opt['label']) ?></option>
                                <?php else: ?>
                                    <option value="<?= htmlspecialchars($opt) ?>" <?= old($name, $data) === $opt ? 'selected' : '' ?>><?= htmlspecialchars($opt) ?></option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                <?php else: ?>
                    <input type="<?= $type ?>" class="form-control" name="<?= $name ?>" value="<?= old($name, $data) ?>" placeholder="<?= $placeholder ?>" <?= $required ? 'data-required="1"' : '' ?> >
                <?php endif; ?>
                <span class="help-block text-danger field-error" style="display:none;"></span>
            </div>
        </div>
        <?php } ?>

        <?php field('Nama Lengkap', 'nama_lengkap', 'text', 7, '', 'Budi Santoso', null, $data); ?>
        <?php field('Nama Ibu Kandung', 'nama_ibu_kandung', 'text', 7, '', 'Siti Nurhaliza', null, $data); ?>
        <?php field('Alamat Lengkap', 'alamat_lengkap', 'textarea', 7, '', 'Jl. Merdeka No. 123, Jakarta Pusat', null, $data); ?>
        <?php $provinsi_options = array_map(fn($p) => $p['nama_wilayah'], $provinces); ?>
        <div class="form-group">
            <label class="control-label col-sm-4">Propinsi</label>
            <div class="col-sm-7">
                <select class="form-control" id="propinsi" name="propinsi" data-required="1" data-kabupaten-target="kabupaten_kota">
                    <option value="">-- Pilih Propinsi --</option>
                    <?php foreach ($provinces as $prov): ?>
                        <option value="<?= $prov['id_wilayah'] ?>" data-id="<?= $prov['id_wilayah'] ?>" <?= old('propinsi', $data) == $prov['id_wilayah'] ? 'selected' : '' ?>><?= htmlspecialchars($prov['nama_wilayah']) ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="help-block text-danger field-error" style="display:none;"></span>
            </div>
        </div>
        <div class="form-group">
            <label class="control-label col-sm-4">Kabupaten/Kota</label>
            <div class="col-sm-7">
                <select class="form-control" id="kabupaten_kota" name="kabupaten_kota" data-required="1" data-kecamatan-target="kecamatan">
                    <option value="">-- Pilih Kabupaten/Kota --</option>
                    <?php foreach ($kabupaten_main as $kab): ?>
                        <option value="<?= $kab['id_wilayah'] ?>" data-id="<?= $kab['id_wilayah'] ?>" <?= old('kabupaten_kota', $data) == $kab['id_wilayah'] ? 'selected' : '' ?>><?= htmlspecialchars($kab['nama_wilayah']) ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="help-block text-danger field-error" style="display:none;"></span>
            </div>
        </div>
        <div class="form-group">
            <label class="control-label col-sm-4">Kecamatan</label>
            <div class="col-sm-7">
                <select class="form-control" id="kecamatan" name="kecamatan" data-required="1">
                    <option value="">-- Pilih Kecamatan --</option>
                    <?php foreach ($kecamatan_main as $kec): ?>
                        <option value="<?= $kec['id_wilayah'] ?>" <?= old('kecamatan', $data) == $kec['id_wilayah'] ? 'selected' : '' ?>><?= htmlspecialchars($kec['nama_wilayah']) ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="help-block text-danger field-error" style="display:none;"></span>
            </div>
        </div>
        <?php field('Tempat/Tanggal Lahir', 'tempat_tanggal_lahir', 'text', 7, '', 'Jakarta, 28 Juni 1982', null, $data); ?>
        <?php field('Nomor Handphone', 'nomor_hanphone', 'text', 7, '', '08123456789', null, $data); ?>
        <?php field('Nomor WhatsApp', 'nomor_whatsapp', 'text', 7, '', '08123456789', null, $data); ?>
        <?php field('Email', 'email', 'email', 7, '', 'budi@example.com', null, $data); ?>
        <?php field('Jenis Kelamin', 'jenis_kelamin', 'select', 7, 'Pilih Jenis Kelamin', '', ['Laki-laki', 'Perempuan'], $data); ?>
        <?php field('Agama', 'agama', 'select', 7, 'Pilih Agama', '', ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Budha', 'Konghucu'], $data); ?>
        <?php field('Jenis Pendaftaran', 'jenis_pendaftaran', 'select', 7, 'Pilih Jenis Pendaftaran', '', ['Baru', 'Pindahan'], $data); ?>
        <?php field('Pilihan Jurusan', 'pilihan_jurusan', 'text', 7, '', 'Teknik Informatika', null, $data); ?>
        <?php field('Nama Asal Sekolah', 'nama_asal_sekolah', 'text', 7, '', 'SMA Negeri 1 Jakarta', null, $data); ?>
        <?php field('Tingkat Pendidikan', 'tingkat_pendidikan', 'select', 7, 'Pilih Tingkat Pendidikan', '', ['SMA', 'SMK', 'MA', 'D3', 'S1'], $data); ?>
        <?php field('Jurusan', 'jurusan', 'text', 7, '', 'IPA', null, $data); ?>
        <?php field('Tahun Lulus', 'tahun_lulus', 'number', 7, '', '2020', null, $data); ?>
        <?php field('Nama Perguruan Tinggi', 'nama_perguruan_tinggi', 'text', 7, '', 'Universitas Indonesia', null, $data); ?>
        <?php field('Jurusan Sekolah', 'jurusan_sekolah', 'text', 7, '', 'Teknik Elektro', null, $data); ?>
        <?php field('Nama Lengkap Ayah/Wali', 'nama_lengkap_ayah_wali', 'text', 7, '', 'Ahmad Santoso', null, $data); ?>
        <?php field('Nomor Handphone Ayah/Wali', 'nomor_handphone_ayah_wali', 'text', 7, '', '08123456789', null, $data); ?>
        <?php field('Nomor WhatsApp Ayah/Wali', 'nomor_whatsapp_ayah_wali', 'text', 7, '', '08123456789', null, $data); ?>
        <div class="form-group">
            <label class="control-label col-sm-4">Propinsi Ayah/Wali</label>
            <div class="col-sm-7">
                <select class="form-control" id="propinsi_ayah_wali" name="propinsi_ayah_wali" data-required="1" data-kabupaten-target="kabupaten_kota_ayah_wali">
                    <option value="">-- Pilih Propinsi --</option>
                    <?php foreach ($provinces as $prov): ?>
                        <option value="<?= $prov['id_wilayah'] ?>" data-id="<?= $prov['id_wilayah'] ?>" <?= old('propinsi_ayah_wali', $data) == $prov['id_wilayah'] ? 'selected' : '' ?>><?= htmlspecialchars($prov['nama_wilayah']) ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="help-block text-danger field-error" style="display:none;"></span>
            </div>
        </div>
        <div class="form-group">
            <label class="control-label col-sm-4">Kabupaten/Kota Ayah/Wali</label>
            <div class="col-sm-7">
                <select class="form-control" id="kabupaten_kota_ayah_wali" name="kabupaten_kota_ayah_wali" data-required="1" data-kecamatan-target="kecamatan_ayah_wali">
                    <option value="">-- Pilih Kabupaten/Kota --</option>
                    <?php foreach ($kabupaten_ayah_wali as $kab): ?>
                        <option value="<?= $kab['id_wilayah'] ?>" data-id="<?= $kab['id_wilayah'] ?>" <?= old('kabupaten_kota_ayah_wali', $data) == $kab['id_wilayah'] ? 'selected' : '' ?>><?= htmlspecialchars($kab['nama_wilayah']) ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="help-block text-danger field-error" style="display:none;"></span>
            </div>
        </div>
        <div class="form-group">
            <label class="control-label col-sm-4">Kecamatan Ayah/Wali</label>
            <div class="col-sm-7">
                <select class="form-control" id="kecamatan_ayah_wali" name="kecamatan_ayah_wali" data-required="1">
                    <option value="">-- Pilih Kecamatan --</option>
                    <?php foreach ($kecamatan_ayah_wali as $kec): ?>
                        <option value="<?= $kec['id_wilayah'] ?>" <?= old('kecamatan_ayah_wali', $data) == $kec['id_wilayah'] ? 'selected' : '' ?>><?= htmlspecialchars($kec['nama_wilayah']) ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="help-block text-danger field-error" style="display:none;"></span>
            </div>
        </div>
        <?php field('Pekerjaan Ayah/Wali', 'pekerjaan_ayah_wali', 'text', 7, '', 'Pegawai Swasta', null, $data); ?>
        <?php field('Penghasilan Ayah/Wali', 'penghasilan_ayah_wali', 'select', 7, 'Pilih Penghasilan', '', ['Kurang dari Rp 1.000.000', 'Rp 1.000.000 - Rp 3.000.000', 'Rp 3.000.000 - Rp 5.000.000', 'Rp 5.000.000 - Rp 10.000.000', 'Lebih dari Rp 10.000.000'], $data); ?>
        <?php field('Nama Lengkap Ibu', 'nama_lengkap_ibu', 'text', 7, '', 'Siti Nurhaliza', null, $data); ?>
        <?php field('Nomor Handphone Ibu', 'nomor_hanphone_ibu', 'text', 7, '', '08123456789', null, $data); ?>
        <?php field('Nomor WhatsApp Ibu', 'nomor_whatsapp_ibu', 'text', 7, '', '08123456789', null, $data); ?>
        <?php field('Alamat Lengkap Ibu', 'alamat_lengkap_ibu', 'textarea', 7, '', 'Jl. Merdeka No. 123, Jakarta Pusat', null, $data); ?>
        <div class="form-group">
            <label class="control-label col-sm-4">Propinsi Ibu</label>
            <div class="col-sm-7">
                <select class="form-control" id="propinsi_ibu" name="propinsi_ibu" data-required="1" data-kabupaten-target="kabupaten_kota_ibu">
                    <option value="">-- Pilih Propinsi --</option>
                    <?php foreach ($provinces as $prov): ?>
                        <option value="<?= $prov['id_wilayah'] ?>" data-id="<?= $prov['id_wilayah'] ?>" <?= old('propinsi_ibu', $data) == $prov['id_wilayah'] ? 'selected' : '' ?>><?= htmlspecialchars($prov['nama_wilayah']) ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="help-block text-danger field-error" style="display:none;"></span>
            </div>
        </div>
        <div class="form-group">
            <label class="control-label col-sm-4">Kabupaten/Kota Ibu</label>
            <div class="col-sm-7">
                <select class="form-control" id="kabupaten_kota_ibu" name="kabupaten_kota_ibu" data-required="1" data-kecamatan-target="kecamatan_ibu">
                    <option value="">-- Pilih Kabupaten/Kota --</option>
                    <?php foreach ($kabupaten_ibu as $kab): ?>
                        <option value="<?= $kab['id_wilayah'] ?>" data-id="<?= $kab['id_wilayah'] ?>" <?= old('kabupaten_kota_ibu', $data) == $kab['id_wilayah'] ? 'selected' : '' ?>><?= htmlspecialchars($kab['nama_wilayah']) ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="help-block text-danger field-error" style="display:none;"></span>
            </div>
        </div>
        <div class="form-group">
            <label class="control-label col-sm-4">Kecamatan Ibu</label>
            <div class="col-sm-7">
                <select class="form-control" id="kecamatan_ibu" name="kecamatan_ibu" data-required="1">
                    <option value="">-- Pilih Kecamatan --</option>
                    <?php foreach ($kecamatan_ibu as $kec): ?>
                        <option value="<?= $kec['id_wilayah'] ?>" <?= old('kecamatan_ibu', $data) == $kec['id_wilayah'] ? 'selected' : '' ?>><?= htmlspecialchars($kec['nama_wilayah']) ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="help-block text-danger field-error" style="display:none;"></span>
            </div>
        </div>
        <?php field('Pekerjaan Ibu', 'pekerjaan_ibu', 'text', 7, '', 'Ibu Rumah Tangga', null, $data); ?>
        <?php field('Penghasilan Ibu', 'penghasilan_ibu', 'select', 7, 'Pilih Penghasilan', '', ['Kurang dari Rp 1.000.000', 'Rp 1.000.000 - Rp 3.000.000', 'Rp 3.000.000 - Rp 5.000.000', 'Rp 5.000.000 - Rp 10.000.000', 'Lebih dari Rp 10.000.000'], $data); ?>
        <?php field('Mengetahui Informasi STIB', 'mengetahui_informasi_STIB', 'text', 7, '', 'Internet', null, $data); ?>
        <?php field('Operator yang menangani', 'operator_id', 'select', 7, 'Pilih operator', '', $operatorOptions, $data); ?>

        <div class="form-group">
            <div class="col-sm-offset-4 col-sm-7">
                <button type="submit" class="btn btn-primary">Update Data</button>
            </div>
        </div>
    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// AJAX for kabupaten and kecamatan, similar to index.php
$(document).ready(function() {
    // For main address
    $('#propinsi').change(function() {
        var propinsiId = $(this).val(); // Now value is id
        var target = $(this).data('kabupaten-target');
        if (propinsiId) {
            $.ajax({
                url: 'index.php?action=get_kabupaten&parent_id=' + propinsiId,
                type: 'GET',
                success: function(response) {
                    var data = response.data;
                    $('#' + target).empty().append('<option value="">-- Pilih Kabupaten/Kota --</option>');
                    $.each(data, function(index, item) {
                        $('#' + target).append('<option value="' + item.id_wilayah + '" data-id="' + item.id_wilayah + '">' + item.nama_wilayah + '</option>');
                    });
                }
            });
        }
    });

    $('#kabupaten_kota').change(function() {
        var kabupatenId = $(this).val(); // Now value is id
        var target = $(this).data('kecamatan-target');
        if (kabupatenId) {
            $.ajax({
                url: 'index.php?action=get_kecamatan&parent_id=' + kabupatenId,
                type: 'GET',
                success: function(response) {
                    var data = response.data;
                    $('#' + target).empty().append('<option value="">-- Pilih Kecamatan --</option>');
                    $.each(data, function(index, item) {
                        $('#' + target).append('<option value="' + item.id_wilayah + '">' + item.nama_wilayah + '</option>');
                    });
                }
            });
        }
    });

    // For ayah_wali
    $('#propinsi_ayah_wali').change(function() {
        var propinsiId = $(this).val();
        var target = $(this).data('kabupaten-target');
        if (propinsiId) {
            $.ajax({
                url: 'index.php?action=get_kabupaten&parent_id=' + propinsiId,
                type: 'GET',
                success: function(response) {
                    var data = response.data;
                    $('#' + target).empty().append('<option value="">-- Pilih Kabupaten/Kota --</option>');
                    $.each(data, function(index, item) {
                        $('#' + target).append('<option value="' + item.id_wilayah + '" data-id="' + item.id_wilayah + '">' + item.nama_wilayah + '</option>');
                    });
                }
            });
        }
    });

    $('#kabupaten_kota_ayah_wali').change(function() {
        var kabupatenId = $(this).val();
        var target = $(this).data('kecamatan-target');
        if (kabupatenId) {
            $.ajax({
                url: 'index.php?action=get_kecamatan&parent_id=' + kabupatenId,
                type: 'GET',
                success: function(response) {
                    var data = response.data;
                    $('#' + target).empty().append('<option value="">-- Pilih Kecamatan --</option>');
                    $.each(data, function(index, item) {
                        $('#' + target).append('<option value="' + item.id_wilayah + '">' + item.nama_wilayah + '</option>');
                    });
                }
            });
        }
    });

    // For ibu
    $('#propinsi_ibu').change(function() {
        var propinsiId = $(this).val();
        var target = $(this).data('kabupaten-target');
        if (propinsiId) {
            $.ajax({
                url: 'index.php?action=get_kabupaten&parent_id=' + propinsiId,
                type: 'GET',
                success: function(response) {
                    var data = response.data;
                    $('#' + target).empty().append('<option value="">-- Pilih Kabupaten/Kota --</option>');
                    $.each(data, function(index, item) {
                        $('#' + target).append('<option value="' + item.id_wilayah + '" data-id="' + item.id_wilayah + '">' + item.nama_wilayah + '</option>');
                    });
                }
            });
        }
    });

    $('#kabupaten_kota_ibu').change(function() {
        var kabupatenId = $(this).val();
        var target = $(this).data('kecamatan-target');
        if (kabupatenId) {
            $.ajax({
                url: 'index.php?action=get_kecamatan&parent_id=' + kabupatenId,
                type: 'GET',
                success: function(response) {
                    var data = response.data;
                    $('#' + target).empty().append('<option value="">-- Pilih Kecamatan --</option>');
                    $.each(data, function(index, item) {
                        $('#' + target).append('<option value="' + item.id_wilayah + '">' + item.nama_wilayah + '</option>');
                    });
                }
            });
        }
    });
});
</script>
</body>
</html>