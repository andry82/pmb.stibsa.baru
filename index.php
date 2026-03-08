<?php
session_start();
// generate simple math captcha question for form
// only create a new question when not submitting form or if none exists
if (!isset($_SESSION['captcha_answer']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $a = rand(1, 9);
    $b = rand(1, 9);
    $_SESSION['captcha_answer'] = $a + $b;
    $_SESSION['captcha_question'] = "Berapa $a + $b?";
}
// after a successful POST we will regenerate later down when $_POST cleared

// Simple form and submit handler for `formulir` table using Bootstrap 3

$host = '127.0.0.1';
$db   = 'stibsa_pmb';
$user = 'root';
$pass = ''; // adjust as needed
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

function old($name) {
    return isset($_POST[$name]) ? htmlspecialchars($_POST[$name]) : '';
}

// Fetch provinces (level 1) from wilayah table
$provinces = [];
try {
    $stmt = $pdo->query("SELECT id_wilayah, nama_wilayah FROM wilayah WHERE id_level_wil = 1 ORDER BY nama_wilayah ASC");
    $provinces = $stmt->fetchAll();
} catch (Exception $e) {
    // If table doesn't exist, provinces will be empty
    error_log("Provinces query error: " . $e->getMessage());
}

// Fetch konsentrasi from konsentrasi table
$konsentrasi = [];
try {
    $stmt = $pdo->query("SELECT kdkonsen, jenjang, nmkonsen FROM konsentrasi WHERE BARUTRANSF='B' ORDER BY jenjang, nmkonsen ASC");
    $konsentrasi = $stmt->fetchAll();
} catch (Exception $e) {
    // If table doesn't exist, konsentrasi will be empty
    error_log("Konsentrasi query error: " . $e->getMessage());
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
    $operatorOptions[] = ['value' => $op['id'], 'label' => $op['name']];
}

// Handle AJAX request for email uniqueness check
if (isset($_GET['action']) && $_GET['action'] === 'check_email' && isset($_GET['email'])) {
    header('Content-Type: application/json');
    try {
        $email = trim($_GET['email']);
        
        // Validate email format
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'exists' => false, 'message' => 'Format email tidak valid']);
        } else {
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM formulir WHERE email = ?");
            $stmt->execute([$email]);
            $result = $stmt->fetch();
            $exists = $result['count'] > 0;
            
            echo json_encode([
                'success' => true,
                'exists' => $exists,
                'message' => $exists ? 'Email sudah terdaftar' : 'Email tersedia'
            ]);
        }
    } catch (Exception $e) {
        error_log("Email check AJAX Error: " . $e->getMessage());
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// Handle AJAX request for kecamatan
if (isset($_GET['action']) && $_GET['action'] === 'get_kecamatan' && isset($_GET['parent_id'])) {
    header('Content-Type: application/json');
    try {
        $parent_id = intval($_GET['parent_id']);
        
        // Debug: Log the parent_id being requested
        error_log("DEBUG: Requesting kecamatan for parent_id = $parent_id");
        
        // Query for kecamatan (level 3) based on kabupaten/kota parent
        $stmt = $pdo->prepare("SELECT id_wilayah, nama_wilayah FROM wilayah WHERE id_level_wil = 3 AND id_induk_wilayah = ? ORDER BY nama_wilayah ASC");
        $stmt->execute([$parent_id]);
        $kecamatan = $stmt->fetchAll();
        
        error_log("DEBUG: Found " . count($kecamatan) . " kecamatan for kabupaten_id = $parent_id");
        
        echo json_encode([
            'success' => true, 
            'data' => $kecamatan,
            'debug' => [
                'parent_id' => $parent_id,
                'found_count' => count($kecamatan)
            ]
        ]);
    } catch (Exception $e) {
        error_log("DEBUG: Kecamatan AJAX Error: " . $e->getMessage());
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// Handle AJAX request for kabupaten/kota
if (isset($_GET['action']) && $_GET['action'] === 'get_kabupaten' && isset($_GET['parent_id'])) {
    header('Content-Type: application/json');
    try {
        $parent_id = intval($_GET['parent_id']);
        
        // Debug: Log the parent_id being requested
        error_log("DEBUG: Requesting kabupaten for parent_id = $parent_id");
        
        // Query for kabupaten (level 2) based on propinsi parent
        $stmt = $pdo->prepare("SELECT id_wilayah, nama_wilayah FROM wilayah WHERE id_level_wil = 2 AND id_induk_wilayah = ? ORDER BY nama_wilayah ASC");
        $stmt->execute([$parent_id]);
        $kabupaten = $stmt->fetchAll();
        
        error_log("DEBUG: Found " . count($kabupaten) . " kabupaten for propinsi_id = $parent_id");
        
        echo json_encode([
            'success' => true, 
            'data' => $kabupaten,
            'debug' => [
                'parent_id' => $parent_id,
                'found_count' => count($kabupaten)
            ]
        ]);
    } catch (Exception $e) {
        error_log("DEBUG: Kabupaten AJAX Error: " . $e->getMessage());
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

$errors = [];
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Base required fields (all must be filled)
    $required = [
        'nama_lengkap','nama_ibu_kandung','alamat_lengkap','propinsi','kabupaten_kota',
        'kecamatan','tempat_tanggal_lahir','nomor_hanphone','nomor_whatsapp','email',
        'jenis_kelamin','agama','pilihan_jurusan','jenis_pendaftaran',
        'nama_lengkap_ayah_wali','nomor_handphone_ayah_wali','nomor_whatsapp_ayah_wali',
        'propinsi_ayah_wali','kabupaten_kota_ayah_wali','kecamatan_ayah_wali','pekerjaan_ayah_wali',
        'penghasilan_ayah_wali','nama_lengkap_ibu','nomor_hanphone_ibu','nomor_whatsapp_ibu',
        'alamat_lengkap_ibu','propinsi_ibu','kabupaten_kota_ibu','kecamatan_ibu','pekerjaan_ibu',
        'penghasilan_ibu','mengetahui_informasi_STIB','operator_id'
    ];

    // Add conditional school fields based on jenis_pendaftaran
    $jenis_pendaftaran = trim($_POST['jenis_pendaftaran'] ?? '');
    if ($jenis_pendaftaran === 'Reguler') {
        $required = array_merge($required, ['nama_asal_sekolah', 'tingkat_pendidikan', 'jurusan', 'tahun_lulus']);
    } elseif ($jenis_pendaftaran === 'Transfer') {
        $required = array_merge($required, ['nama_perguruan_tinggi', 'jurusan_perguruan_tinggi']);
    }

    // captcha validation
    if (empty($_POST['captcha']) || intval($_POST['captcha']) !== ($_SESSION['captcha_answer'] ?? null)) {
        $errors['captcha'] = 'Jawaban captcha salah';
    }

    foreach ($required as $field) {
        $value = trim($_POST[$field] ?? '');
        if ($value === '') {
            $errors[$field] = 'This field is required';
        } else {
            // reject URL/domain or LTD
            if (preg_match('/(https?:\/\/|www\.)[\w\-]+\.[\w\-]+/i', $value) || stripos($value, 'ltd') !== false || stripos($value,'http://') !== false || stripos($value,'https://') !== false) {
                $errors[$field] = 'Tidak boleh mengandung URL, nama domain, atau "LTD"';
            }
            // Validasi format Tempat/Tanggal Lahir
            if ($field === 'tempat_tanggal_lahir') {
                $dateRegex = '/^[^,]+,\s+\d{1,2}\s+(Januari|Februari|Maret|April|Mei|Juni|Juli|Agustus|September|Oktober|November|Desember)\s+\d{4}$/';
                if (!preg_match($dateRegex, $value)) {
                    $errors[$field] = 'Format harus "Kota, 28 Juni 1982"';
                }
            }
            // Validasi email harus unik
            if ($field === 'email') {
                if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $errors[$field] = 'Format email tidak valid';
                } else {
                    try {
                        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM formulir WHERE email = ?");
                        $stmt->execute([$value]);
                        $result = $stmt->fetch();
                        if ($result['count'] > 0) {
                            $errors[$field] = 'Email sudah terdaftar';
                        }
                    } catch (Exception $e) {
                        error_log("Email uniqueness check error: " . $e->getMessage());
                    }
                }
            }
        }
    }

    if (empty($errors)) {
        // exclude captcha and operator_id from insert data (operator_id goes to assessments table)
        $data = $_POST;
        unset($data['captcha']);
        unset($data['operator_id']);
        $fields = array_keys($data);
        $placeholders = array_map(fn($f) => ':' . $f, $fields);
        $sql = 'INSERT INTO formulir (' . implode(',', $fields) . ') VALUES (' . implode(',', $placeholders) . ')';
        $stmt = $pdo->prepare($sql);
        foreach ($fields as $f) {
            $stmt->bindValue(':' . $f, $data[$f]);
        }
        $stmt->execute();
        $formulir_id = $pdo->lastInsertId();
        
        // Insert into assessments
        $operator_id = $_POST['operator_id'];
        $stmt2 = $pdo->prepare("INSERT INTO assessments (formulir_id, staff_id) VALUES (?, ?)");
        $stmt2->execute([$formulir_id, $operator_id]);
        
        $success_message = '<div class="alert alert-success">
            <strong>Formulir berhasil dikirim!</strong><br>
            <strong>Catatan:</strong> Untuk keperluan update dan perbaikan data, silakan lakukan registrasi terlebih dahulu melalui menu "Registrasi untuk Edit Data" di bagian atas halaman.
        </div>';
        // clear POST and generate new captcha question for next display
        $_POST = [];
        $a = rand(1, 9);
        $b = rand(1, 9);
        $_SESSION['captcha_answer'] = $a + $b;
        $_SESSION['captcha_question'] = "Berapa $a + $b?";
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Formulir PMB</title>
    <!-- Bootstrap 3 CDN -->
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
      <li><a href="https://stibsa.ac.id/">Website STIBSA</a></li>
      <li class="active"><a href="#">Pendaftaran</a></li>
    </ul>
  </div>
</nav>

<div class="container">
    <div class="row">
        <div class="col-md-8">
            <div class="panel panel-default">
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

                <?php if ($success_message): ?>
                    <?= $success_message ?>
                <?php endif; ?>

                <form method="post" class="form-horizontal">
                    <?php 
                    // Debug: Show list of provinces for troubleshooting
                    if (empty($provinces)) {
                        echo '<div class="alert alert-warning">Catatan: Propinsi tidak ditemukan. Tabel wilayah mungkin kosong atau struktur kolom berbeda.</div>';
                    }
                    // Uncomment line below to debug province data
                    // echo '<pre>Provinces: ' . print_r($provinces, true) . '</pre>';
                    ?>
                    <?php function field($label, $name, $type='text', $cols=7, $placeholder='', $example='', $options=null) { 
                        $required = true; // every field is required now
                        if (!$placeholder) $placeholder = $example; // use example as placeholder if placeholder is empty
                    ?>
                    <div class="form-group">
                        <label class="control-label col-sm-4"><?= $label ?></label>
                        <div class="col-sm-<?= $cols ?>">
                            <?php if ($type === 'textarea'): ?>
                                <textarea class="form-control" name="<?= $name ?>" placeholder="<?= $placeholder ?>" <?= $required ? 'data-required="1"' : '' ?>><?= old($name) ?></textarea>
                            <?php elseif ($type === 'select'): ?>
                                <select class="form-control" name="<?= $name ?>" data-required="1">
                                    <option value="">-- <?= $placeholder ?> --</option>
                                    <?php if ($options): ?>
                                        <?php foreach ($options as $key => $opt): ?>
                                            <?php if (is_array($opt)): ?>
                                                <option value="<?= htmlspecialchars($opt['value']) ?>" <?= old($name) === $opt['value'] ? 'selected' : '' ?>><?= htmlspecialchars($opt['label']) ?></option>
                                            <?php else: ?>
                                                <option value="<?= htmlspecialchars($opt) ?>" <?= old($name) === $opt ? 'selected' : '' ?>><?= htmlspecialchars($opt) ?></option>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                            <?php else: ?>
                                <input type="<?= $type ?>" class="form-control" name="<?= $name ?>" value="<?= old($name) ?>" placeholder="<?= $placeholder ?>" <?= $required ? 'data-required="1"' : '' ?> >
                            <?php endif; ?>
                            <span class="help-block text-danger field-error" style="display:none;"></span>
                        </div>
                    </div>
                    <?php } ?>
                    <div class="panel panel-default">
                    <!-- Personal data section -->
                    <div class="panel-heading" style="margin-bottom: 15px;">
                        <h4 class="panel-title">Data Pribadi</h4>
                    </div>
                    <?php field('Nama Lengkap', 'nama_lengkap', 'text', 7, '', 'Budi Santoso'); ?>
                    <?php field('Nama Ibu Kandung', 'nama_ibu_kandung', 'text', 7, '', 'Siti'); ?>
                    <?php field('Alamat Lengkap', 'alamat_lengkap', 'textarea', 7, '', 'Jl. Merdeka No. 123, Jakarta Pusat'); ?>
                    <?php $provinsi_options = array_map(fn($p) => $p['nama_wilayah'], $provinces); ?>
                    <?php 
                    // Render propinsi select with data-kabupaten-target attribute
                    $required = true;
                    ?>
                    <div class="form-group">
                        <label class="control-label col-sm-4">Propinsi</label>
                        <div class="col-sm-7">
                            <select class="form-control" id="propinsi" name="propinsi" data-required="1" data-kabupaten-target="kabupaten_kota">
                                <option value="">-- Pilih Propinsi --</option>
                                <?php foreach ($provinces as $prov): ?>
                                    <option value="<?= $prov['id_wilayah'] ?>" data-id="<?= $prov['id_wilayah'] ?>"><?= htmlspecialchars($prov['nama_wilayah']) ?></option>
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
                            </select>
                            <span class="help-block text-danger field-error" style="display:none;"></span>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="control-label col-sm-4">Kecamatan</label>
                        <div class="col-sm-7">
                            <select class="form-control" id="kecamatan" name="kecamatan" data-required="1">
                                <option value="">-- Pilih Kecamatan --</option>
                            </select>
                            <span class="help-block text-danger field-error" style="display:none;"></span>
                        </div>
                    </div>
                    <?php field('Tempat/Tanggal Lahir', 'tempat_tanggal_lahir', 'text', 7, '', 'Jakarta, 15 Januari 1995'); ?>
                    <?php field('Nomor Handphone', 'nomor_hanphone', 'text', 7, '', '081234567890'); ?>
                    <?php field('Nomor WhatsApp', 'nomor_whatsapp', 'text', 7, '', '081234567890'); ?>
                    <?php field('Email', 'email', 'email', 7, '', 'budi@gmail.com'); ?>
                    <?php field('Jenis Kelamin', 'jenis_kelamin', 'select', 7, 'Pilih Jenis Kelamin', '', ['Laki-laki', 'Perempuan']); ?>
                    <?php field('Agama', 'agama', 'select', 7, 'Pilih Agama', '', ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Budha']); ?>
                    </div>
                    <div class="panel panel-default">
                    <!-- School data section -->
                    <div class="panel-heading" style="margin-bottom: 15px;">
                        <h4 class="panel-title">Data Sekolah/Perguruan Tinggi</h4>
                    </div>
                    <div class="form-group">
                        <label class="control-label col-sm-4">Jenis Pendaftaran</label>
                        <div class="col-sm-7">
                            <select id="jenis_pendaftaran" class="form-control" name="jenis_pendaftaran" data-required="1">
                                <option value="">-- Pilih Jenis Pendaftaran --</option>
                                <option value="Reguler" <?= old('jenis_pendaftaran') === 'Reguler' ? 'selected' : '' ?>>Reguler</option>
                                <option value="Transfer" <?= old('jenis_pendaftaran') === 'Transfer' ? 'selected' : '' ?>>Transfer</option>
                            </select>
                            <span class="help-block text-danger field-error" style="display:none;"></span>
                        </div>
                    </div>
                    <div id="reguler-fields" style="display:none;">
                        <div class="form-group">
                            <label class="control-label col-sm-4">Nama Asal Sekolah</label>
                            <div class="col-sm-7">
                                <input type="text" class="form-control" name="nama_asal_sekolah" value="<?= old('nama_asal_sekolah') ?>" placeholder="SMA Negeri 1 Jakarta" data-required="0" >
                                <span class="help-block text-danger field-error" style="display:none;"></span>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="control-label col-sm-4">Tingkat Pendidikan</label>
                            <div class="col-sm-7">
                                <select class="form-control" name="tingkat_pendidikan" data-required="0">
                                    <option value="">-- Pilih Tingkat Pendidikan --</option>
                                    <option value="SMA" <?= old('tingkat_pendidikan') === 'SMA' ? 'selected' : '' ?>>SMA</option>
                                    <option value="SMK" <?= old('tingkat_pendidikan') === 'SMK' ? 'selected' : '' ?>>SMK</option>
                                    <option value="MA" <?= old('tingkat_pendidikan') === 'MA' ? 'selected' : '' ?>>MA</option>
                                    <option value="D3" <?= old('tingkat_pendidikan') === 'D3' ? 'selected' : '' ?>>D3</option>
                                    <option value="S1" <?= old('tingkat_pendidikan') === 'S1' ? 'selected' : '' ?>>S1</option>
                                </select>
                                <span class="help-block text-danger field-error" style="display:none;"></span>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="control-label col-sm-4">Jurusan</label>
                            <div class="col-sm-7">
                                <input type="text" class="form-control" name="jurusan" value="<?= old('jurusan') ?>" placeholder="IPA, IPS, AKL, atau lainnya" data-required="0" >
                                <span class="help-block text-danger field-error" style="display:none;"></span>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="control-label col-sm-4">Tahun Lulus</label>
                            <div class="col-sm-7">
                                <input type="text" class="form-control" name="tahun_lulus" value="<?= old('tahun_lulus') ?>" placeholder="2020" data-required="0" >
                                <span class="help-block text-danger field-error" style="display:none;"></span>
                            </div>
                        </div>
                    </div>
                    <div id="transfer-fields" style="display:none;">
                        <div class="form-group">
                            <label class="control-label col-sm-4">Nama Perguruan Tinggi</label>
                            <div class="col-sm-7">
                                <input type="text" class="form-control" name="nama_perguruan_tinggi" value="<?= old('nama_perguruan_tinggi') ?>" placeholder="Universitas Indonesia" data-required="0" >
                                <span class="help-block text-danger field-error" style="display:none;"></span>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="control-label col-sm-4">Jurusan Perguruan Tinggi</label>
                            <div class="col-sm-7">
                                <input type="text" class="form-control" name="jurusan_perguruan_tinggi" value="<?= old('jurusan_perguruan_tinggi') ?>" placeholder="Teknik Informatika" data-required="0" >
                                <span class="help-block text-danger field-error" style="display:none;"></span>
                            </div>
                        </div>
                    <!-- end school section -->
                    </div>
                    </div>
                    <div class="panel panel-default">
                    <!-- parent data section -->
                    <div class="panel-heading" style="margin-bottom: 15px;">
                        <h4 class="panel-title">Data Ayah/Wali</h4>
                    </div>
                    <?php field('Nama Lengkap', 'nama_lengkap_ayah_wali', 'text', 7, '', 'Bambang Sucipto'); ?>
                    <?php field('Nomor HP', 'nomor_handphone_ayah_wali', 'text', 7, '', '081234567890'); ?>
                    <?php field('Nomor WA', 'nomor_whatsapp_ayah_wali', 'text', 7, '', '081234567890'); ?>
                    <?php field('Alamat Lengkap', 'alamat_lengkap_ayah_wali', 'textarea', 7, '', 'Jl. Merdeka No. 123, Jakarta Pusat'); ?>
                    <div class="form-group">
                        <label class="control-label col-sm-4">Propinsi</label>
                        <div class="col-sm-7">
                            <select class="form-control" id="propinsi_ayah_wali" name="propinsi_ayah_wali" data-required="1" data-kabupaten-target="kabupaten_kota_ayah_wali">
                                <option value="">-- Pilih Propinsi --</option>
                                <?php foreach ($provinces as $prov): ?>
                                    <option value="<?= $prov['id_wilayah'] ?>" data-id="<?= $prov['id_wilayah'] ?>"><?= htmlspecialchars($prov['nama_wilayah']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <span class="help-block text-danger field-error" style="display:none;"></span>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="control-label col-sm-4">Kabupaten/Kota</label>
                        <div class="col-sm-7">
                            <select class="form-control" id="kabupaten_kota_ayah_wali" name="kabupaten_kota_ayah_wali" data-required="1" data-kecamatan-target="kecamatan_ayah_wali">
                                <option value="">-- Pilih Kabupaten/Kota --</option>
                            </select>
                            <span class="help-block text-danger field-error" style="display:none;"></span>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="control-label col-sm-4">Kecamatan</label>
                        <div class="col-sm-7">
                            <select class="form-control" id="kecamatan_ayah_wali" name="kecamatan_ayah_wali" data-required="1">
                                <option value="">-- Pilih Kecamatan --</option>
                            </select>
                            <span class="help-block text-danger field-error" style="display:none;"></span>
                        </div>
                    </div>
                    <?php field('Pekerjaan', 'pekerjaan_ayah_wali', 'text', 7, '', 'Pegawai Negeri Sipil, Swasta, Pengusaha, dll'); ?>
                    <?php field('Penghasilan', 'penghasilan_ayah_wali', 'select', 7, 'Pilih Penghasilan', '', ['Kurang dari Rp 1.000.000', 'Rp 1.000.000 - Rp 3.000.000', 'Rp 3.000.000 - Rp 5.000.000', 'Rp 5.000.000 - Rp 10.000.000', 'Lebih dari Rp 10.000.000']); ?>
                    </div>
                    <div class="panel panel-default">
                    <div class="panel-heading" style="margin-bottom: 15px;">
                        <h4 class="panel-title">Data Ibu</h4>
                    </div>
                    <?php field('Nama Lengkap', 'nama_lengkap_ibu', 'text', 7, '', 'Siyah Sucipto'); ?>
                    <?php field('Nomor HP', 'nomor_hanphone_ibu', 'text', 7, '', '081234567890'); ?>
                    <?php field('Nomor WA', 'nomor_whatsapp_ibu', 'text', 7, '', '081234567890'); ?>
                    <?php field('Alamat Lengkap', 'alamat_lengkap_ibu', 'textarea', 7, '', 'Jl. Merdeka No. 123, Jakarta Pusat'); ?>
                    <div class="form-group">
                        <label class="control-label col-sm-4">Propinsi</label>
                        <div class="col-sm-7">
                            <select class="form-control" id="propinsi_ibu" name="propinsi_ibu" data-required="1" data-kabupaten-target="kabupaten_kota_ibu">
                                <option value="">-- Pilih Propinsi --</option>
                                <?php foreach ($provinces as $prov): ?>
                                    <option value="<?= $prov['id_wilayah'] ?>" data-id="<?= $prov['id_wilayah'] ?>"><?= htmlspecialchars($prov['nama_wilayah']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <span class="help-block text-danger field-error" style="display:none;"></span>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="control-label col-sm-4">Kabupaten/Kota</label>
                        <div class="col-sm-7">
                            <select class="form-control" id="kabupaten_kota_ibu" name="kabupaten_kota_ibu" data-required="1" data-kecamatan-target="kecamatan_ibu">
                                <option value="">-- Pilih Kabupaten/Kota --</option>
                            </select>
                            <span class="help-block text-danger field-error" style="display:none;"></span>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="control-label col-sm-4">Kecamatan</label>
                        <div class="col-sm-7">
                            <select class="form-control" id="kecamatan_ibu" name="kecamatan_ibu" data-required="1">
                                <option value="">-- Pilih Kecamatan --</option>
                            </select>
                            <span class="help-block text-danger field-error" style="display:none;"></span>
                        </div>
                    </div>
                    <?php field('Pekerjaan', 'pekerjaan_ibu', 'text', 7, '', 'Guru, Pedagang, Pegawai Negeri Sipil, dll'); ?>
                    <?php field('Penghasilan', 'penghasilan_ibu', 'select', 7, 'Pilih Penghasilan', '', ['Kurang dari Rp 1.000.000', 'Rp 1.000.000 - Rp 3.000.000', 'Rp 3.000.000 - Rp 5.000.000', 'Rp 5.000.000 - Rp 10.000.000', 'Lebih dari Rp 10.000.000']); ?>
                    </div>
                    <div class="panel panel-default">
                    <div class="panel-heading" style="margin-bottom: 15px;">
                        <h4 class="panel-title">Peminatan</h4>
                    </div>
                    <div class="form-group">
                        <label class="control-label col-sm-4">Pilihan Jurusan</label>
                        <div class="col-sm-7">
                            <select class="form-control" name="pilihan_jurusan" data-required="1">
                                <option value="">-- Pilih Jurusan --</option>
                                <?php foreach ($konsentrasi as $kon): ?>
                                    <option value="<?= $kon['kdkonsen'] ?>" <?= old('pilihan_jurusan') == $kon['kdkonsen'] ? 'selected' : '' ?>><?= htmlspecialchars($kon['jenjang']) ?> - <?= htmlspecialchars($kon['nmkonsen']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <span class="help-block text-danger field-error" style="display:none;"></span>
                        </div>
                    </div>
                    <?php field('Mengetahui Informasi STIB', 'mengetahui_informasi_STIB', 'text', 7, '', 'Internet, Media Sosial, Teman, Keluarga, dll'); ?>
                    <?php field('CS yang menangani', 'operator_id', 'select', 7, 'Pilih CS', '', $operatorOptions); ?>
                    </div>

                    <div class="form-group">
                        <label class="control-label col-sm-4">Captcha</label>
                        <div class="col-sm-7">
                            <input type="text" class="form-control" name="captcha" placeholder="<?= htmlentities($_SESSION['captcha_question']) ?>" data-required="1">
                            <span class="help-block text-danger field-error" style="display:none;"></span>
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="col-sm-offset-4 col-sm-10">
                            <button type="submit" class="btn btn-primary">Kirim</button>
                        </div>
                    </div>
                </form>
                </div> <!-- panel-body -->
            </div> <!-- panel -->
        </div> <!-- col-md-7 -->
    <div class="col-md-4">
        <div class="panel panel-info">
            <div class="panel-heading"><h4 class="panel-title">Informasi PMB</h4></div>
            <div class="panel-body">
                <p>Selamat datang di halaman pendaftaran mahasiswa baru STIBSA! Silakan isi formulir di sebelah kiri dengan data yang benar dan lengkap. Pastikan untuk mengisi semua field yang wajib diisi. Setelah mengirimkan formulir, tim kami akan memproses data Anda dan menghubungi Anda melalui nomor WhatsApp atau email yang Anda berikan.</p>
            </div>
        </div>
    </div>
    </div>
</div>

<footer class="navbar navbar-default navbar-fixed-bottom">
  <div class="container">
    <p class="navbar-text">&copy; 2026 STIBSA</p>
  </div>
</footer>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/1.12.4/jquery.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>

<script>
// simple live validation
$(function(){
    console.log('live validation initialized');
    function validateField(el){
        var $el = $(el);
        var val = $el.val().trim();
        var req = $el.data('required');
        var type = $el.attr('type');
        var name = $el.attr('name');
        var ok = true;
        var msg = '';
        if(req && !val){
            ok = false; msg = 'Field ini wajib diisi';
        } else if(val && type==='email'){
            var re = /^[^@\s]+@[^@\s]+\.[^@\s]+$/;
            if(!re.test(val)){ ok=false; msg='Format email tidak valid'; }
        } else if(val && name === 'tempat_tanggal_lahir'){
            // Validasi format "Kota/Tempat, dd Bulan yyyy"
            var dateRegex = /^[^,]+,\s+\d{1,2}\s+(Januari|Februari|Maret|April|Mei|Juni|Juli|Agustus|September|Oktober|November|Desember)\s+\d{4}$/;
            if(!dateRegex.test(val)){ 
                ok=false; 
                msg='Format harus "Kota, 28 Juni 1982"'; 
            }
        }
        var errorSpan = $el.siblings('.field-error');
        // reject urls/domains or "LTD"
        if(ok && val){
            var lowered = val.toLowerCase();
            var urlRegex = /(https?:\/\/|www\.)[\w\-]+\.[\w\-]+/i;
            if(urlRegex.test(val) || lowered.indexOf('ltd') !== -1 || val.toLowerCase().indexOf('http://') !== -1 || val.toLowerCase().indexOf('https://') !== -1){
                ok = false;
                msg = 'Tidak boleh mengandung URL';
            }
        }
        if(!ok){
            $el.closest('.form-group').addClass('has-error');
            errorSpan.text(msg).show();
        } else {
            $el.closest('.form-group').removeClass('has-error');
            errorSpan.hide();
        }
        return ok;
    }
    $('input,textarea,select').on('blur input change', function(){ validateField(this); });
    
    // Real-time email uniqueness check on blur
    $('input[name="email"]').on('blur', function(){
        var $el = $(this);
        var val = $el.val().trim();
        
        if (!val) return;
        
        // Check if email format is valid first
        if (!filter_var_js(val)) {
            return; // validateField will handle the error
        }
        
        $.ajax({
            url: window.location.pathname,
            type: 'GET',
            data: { action: 'check_email', email: val },
            dataType: 'json',
            success: function(response){
                if (response.success) {
                    var errorSpan = $el.siblings('.field-error');
                    if (response.exists) {
                        $el.closest('.form-group').addClass('has-error');
                        errorSpan.text('Email sudah terdaftar').show();
                    } else {
                        $el.closest('.form-group').removeClass('has-error');
                        errorSpan.hide();
                    }
                }
            },
            error: function(xhr, status, error){
                console.error('Email check error:', status, error);
            }
        });
    });
    
    // Helper function to validate email format in JavaScript
    function filter_var_js(email) {
        var re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    }
    
    // Handle propinsi change to load kabupaten/kota
    $('[data-kabupaten-target]').on('change', function(){
        var $select = $(this);
        var selectedOption = $select.find('option:selected');
        var parentId = selectedOption.data('id');
        var targetSelector = $select.data('kabupaten-target');
        var $targetSelect = $('[name="' + targetSelector + '"]');
        
        // Determine the corresponding kecamatan field to reset
        var kecamatanSelector = '';
        if (targetSelector === 'kabupaten_kota') {
            kecamatanSelector = 'kecamatan';
        } else if (targetSelector === 'kabupaten_kota_ayah_wali') {
            kecamatanSelector = 'kecamatan_ayah_wali';
        } else if (targetSelector === 'kabupaten_kota_ibu') {
            kecamatanSelector = 'kecamatan_ibu';
        }
        
        console.log('Propinsi changed:', {
            selected: selectedOption.text(),
            parentId: parentId,
            targetSelector: targetSelector,
            kecamatanSelector: kecamatanSelector
        });
        
        if (!parentId) {
            // Reset if no selection
            $targetSelect.html('<option value="">-- Pilih Kabupaten/Kota --</option>');
            // Reset only the corresponding kecamatan field
            if (kecamatanSelector) {
                $('[name="' + kecamatanSelector + '"]').html('<option value="">-- Pilih Kecamatan --</option>');
            }
            return;
        }
        
        // Show loading state
        $targetSelect.html('<option value="">Loading...</option>');
        
        // Fetch kabupaten/kota data
        $.ajax({
            url: window.location.pathname,
            type: 'GET',
            data: { action: 'get_kabupaten', parent_id: parentId },
            dataType: 'json',
            success: function(response){
                console.log('AJAX Response:', response);
                
                if (response.success && response.data && response.data.length > 0) {
                    var html = '<option value="">-- Pilih Kabupaten/Kota --</option>';
                    $.each(response.data, function(i, item){
                        html += '<option value="' + item.id_wilayah + '" data-id="' + item.id_wilayah + '">' + htmlEscape(item.nama_wilayah) + '</option>';
                    });
                    $targetSelect.html(html);
                    // Reset only the corresponding kecamatan when kabupaten changes
                    if (kecamatanSelector) {
                        $('[name="' + kecamatanSelector + '"]').html('<option value="">-- Pilih Kecamatan --</option>');
                    }
                    console.log('Loaded ' + response.data.length + ' kabupaten');
                } else {
                    var errorMsg = 'Tidak ada data kabupaten ditemukan untuk propinsi ini';
                    $targetSelect.html('<option value="">-- ' + errorMsg + ' --</option>');
                    console.log('No data found. Debug info:', response.debug);
                }
            },
            error: function(xhr, status, error){
                console.error('AJAX Error:', status, error);
                $targetSelect.html('<option value="">Error loading data</option>');
            }
        });
    });
    
    // Handle kabupaten/kota change to load kecamatan
    $('[data-kecamatan-target]').on('change', function(){
        var $select = $(this);
        var selectedOption = $select.find('option:selected');
        var parentId = selectedOption.data('id');
        var targetSelector = $select.data('kecamatan-target');
        var $targetSelect = $('[name="' + targetSelector + '"]');
        
        console.log('Kabupaten changed:', {
            selected: selectedOption.text(),
            parentId: parentId,
            targetSelector: targetSelector
        });
        
        if (!parentId) {
            // Reset if no selection
            $targetSelect.html('<option value="">-- Pilih Kecamatan --</option>');
            return;
        }
        
        // Show loading state
        $targetSelect.html('<option value="">Loading...</option>');
        
        // Fetch kecamatan data
        $.ajax({
            url: window.location.pathname,
            type: 'GET',
            data: { action: 'get_kecamatan', parent_id: parentId },
            dataType: 'json',
            success: function(response){
                console.log('Kecamatan AJAX Response:', response);
                
                if (response.success && response.data && response.data.length > 0) {
                    var html = '<option value="">-- Pilih Kecamatan --</option>';
                    $.each(response.data, function(i, item){
                        html += '<option value="' + item.id_wilayah + '">' + htmlEscape(item.nama_wilayah) + '</option>';
                    });
                    $targetSelect.html(html);
                    console.log('Loaded ' + response.data.length + ' kecamatan');
                } else {
                    var errorMsg = 'Tidak ada data kecamatan ditemukan untuk kabupaten ini';
                    $targetSelect.html('<option value="">-- ' + errorMsg + ' --</option>');
                    console.log('No kecamatan data found. Debug info:', response.debug);
                }
            },
            error: function(xhr, status, error){
                console.error('Kecamatan AJAX Error:', status, error);
                $targetSelect.html('<option value="">Error loading data</option>');
            }
        });
    });
        // adjust visibility when jenis pendaftaran changes
    function updatePendaftaranVisibility() {
        var jenis = $('#jenis_pendaftaran').val();
        if (jenis === 'Reguler') {
            // Tampilkan reguler fields dan set data-required
            $('#reguler-fields').show();
            $('#reguler-fields').find('input, select, textarea').attr('data-required', '1');
            // Sembunyikan transfer fields dan hapus data-required
            $('#transfer-fields').hide();
            $('#transfer-fields').find('input, select, textarea').removeAttr('data-required');
        } else if (jenis === 'Transfer') {
            // Tampilkan transfer fields dan set data-required
            $('#transfer-fields').show();
            $('#transfer-fields').find('input, select, textarea').attr('data-required', '1');
            // Sembunyikan reguler fields dan hapus data-required
            $('#reguler-fields').hide();
            $('#reguler-fields').find('input, select, textarea').removeAttr('data-required');
        } else {
            // Sembunyikan keduanya jika tidak ada pilihan
            $('#reguler-fields').hide();
            $('#reguler-fields').find('input, select, textarea').removeAttr('data-required');
            $('#transfer-fields').hide();
            $('#transfer-fields').find('input, select, textarea').removeAttr('data-required');
        }
    }
    $('[name="jenis_pendaftaran"]').on('change', updatePendaftaranVisibility);
    // initialize on page load after DOM ready
    updatePendaftaranVisibility();
    // Helper function to escape HTML
    function htmlEscape(unsafe) {
        return unsafe
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }
    
    $('form').on('submit', function(){
        var valid = true;
        
        // Validasi jenis pendaftaran dipilih
        var jenisPendaftaran = $('#jenis_pendaftaran').val();
        if (!jenisPendaftaran) {
            $('#jenis_pendaftaran').closest('.form-group').addClass('has-error');
            $('#jenis_pendaftaran').siblings('.field-error').text('Field ini wajib diisi').show();
            valid = false;
        }
        
        // Validasi semua field yang required
        $(this).find('[data-required]').each(function(){ 
            if(!validateField(this)) valid=false; 
        });
        
        // Validasi captcha
        var $cap = $('[name="captcha"]');
        var capVal = $cap.val().trim();
        if (!capVal) {
            valid = false;
            $cap.closest('.form-group').addClass('has-error');
            $cap.siblings('.field-error').text('Field ini wajib diisi').show();
        } else if (!/^[0-9]+$/.test(capVal)) {
            valid = false;
            $cap.closest('.form-group').addClass('has-error');
            $cap.siblings('.field-error').text('Harus berupa angka').show();
        }
        
        // Validasi field sekolah/perguruan tinggi sesuai jenis pendaftaran
        if (jenisPendaftaran === 'Reguler') {
            var regulerFields = ['nama_asal_sekolah', 'tingkat_pendidikan', 'jurusan', 'tahun_lulus'];
            regulerFields.forEach(function(fieldName) {
                var $field = $('[name="' + fieldName + '"]');
                if ($field.is(':visible')) {
                    if (!validateField($field[0])) valid = false;
                }
            });
        } else if (jenisPendaftaran === 'Transfer') {
            var transferFields = ['nama_perguruan_tinggi', 'jurusan_perguruan_tinggi'];
            transferFields.forEach(function(fieldName) {
                var $field = $('[name="' + fieldName + '"]');
                if ($field.is(':visible')) {
                    if (!validateField($field[0])) valid = false;
                }
            });
        }
        
        return valid;
    });
});
</script>
</body>
</html>