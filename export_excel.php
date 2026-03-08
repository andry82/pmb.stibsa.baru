<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

require 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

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

// Fetch applicants based on role
$applicants = [];
try {
    $baseQuery = "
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
    ";

    if ($admin_role === 'admin') {
        // Admin sees all applicants
        $stmt = $pdo->query($baseQuery . " ORDER BY f.id DESC");
    } else {
        // Operator sees only assigned applicants
        $stmt = $pdo->prepare($baseQuery . " WHERE a.staff_id = ? ORDER BY f.id DESC");
        $stmt->execute([$_SESSION['admin_id']]);
    }
    $applicants = $stmt->fetchAll();
} catch (Exception $e) {
    die('Query error: ' . $e->getMessage());
}

// Create new Spreadsheet object
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Add title
$sheet->setCellValue('A1', 'DAFTAR MAHASISWA BARU');
$sheet->mergeCells('A1:AO1'); // Merge across all columns

// Style the title
$titleStyle = [
    'font' => [
        'bold' => true,
        'size' => 16,
        'color' => ['rgb' => '000000'],
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
        'vertical' => Alignment::VERTICAL_CENTER,
    ],
];
$sheet->getStyle('A1:AO1')->applyFromArray($titleStyle);
$sheet->getRowDimension(1)->setRowHeight(30);

// Add headers
$headers = [
    'A2' => 'ID',
    'B2' => 'Nama Lengkap',
    'C2' => 'Nama Ibu Kandung',
    'D2' => 'Tempat/Tanggal Lahir',
    'E2' => 'Jenis Kelamin',
    'F2' => 'Agama',
    'G2' => 'Alamat Lengkap',
    'H2' => 'Propinsi',
    'I2' => 'Kabupaten/Kota',
    'J2' => 'Kecamatan',
    'K2' => 'Nomor HP',
    'L2' => 'Nomor WhatsApp',
    'M2' => 'Email',
    'N2' => 'Jenis Pendaftaran',
    'O2' => 'Nama Asal Sekolah',
    'P2' => 'Tingkat Pendidikan',
    'Q2' => 'Jurusan',
    'R2' => 'Tahun Lulus',
    'S2' => 'Nama Perguruan Tinggi',
    'T2' => 'Jurusan Perguruan Tinggi',
    'U2' => 'Pilihan Jurusan',
    'V2' => 'Nama Lengkap Ayah/Wali',
    'W2' => 'Nomor HP Ayah/Wali',
    'X2' => 'Nomor WhatsApp Ayah/Wali',
    'Y2' => 'Alamat Lengkap Ayah/Wali',
    'Z2' => 'Propinsi Ayah/Wali',
    'AA2' => 'Kabupaten/Kota Ayah/Wali',
    'AB2' => 'Kecamatan Ayah/Wali',
    'AC2' => 'Pekerjaan Ayah/Wali',
    'AD2' => 'Penghasilan Ayah/Wali',
    'AE2' => 'Nama Lengkap Ibu',
    'AF2' => 'Nomor HP Ibu',
    'AG2' => 'Nomor WhatsApp Ibu',
    'AH2' => 'Alamat Lengkap Ibu',
    'AI2' => 'Propinsi Ibu',
    'AJ2' => 'Kabupaten/Kota Ibu',
    'AK2' => 'Kecamatan Ibu',
    'AL2' => 'Pekerjaan Ibu',
    'AM2' => 'Penghasilan Ibu',
    'AN2' => 'Mengetahui STIBSA dari',
    'AO2' => 'Operator yang Menangani'
];

foreach ($headers as $cell => $header) {
    $sheet->setCellValue($cell, strtoupper($header));
}

// Style headers
$headerStyle = [
    'font' => [
        'bold' => true,
        'color' => ['rgb' => '000000'],
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
        'vertical' => Alignment::VERTICAL_CENTER,
    ],
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
            'color' => ['rgb' => '000000'],
        ],
    ],
];
$sheet->getStyle('A2:AO2')->applyFromArray($headerStyle);
$sheet->getRowDimension(2)->setRowHeight(25);

// Add data
$row = 3;
foreach ($applicants as $app) {
    $data = [
        $app['id'],
        $app['nama_lengkap'],
        $app['nama_ibu_kandung'],
        $app['tempat_tanggal_lahir'],
        $app['jenis_kelamin'],
        $app['agama'],
        $app['alamat_lengkap'],
        $app['propinsi_nama'],
        $app['kabupaten_kota_nama'],
        $app['kecamatan_nama'],
        $app['nomor_hanphone'],
        $app['nomor_whatsapp'],
        $app['email'],
        $app['jenis_pendaftaran'],
        $app['nama_asal_sekolah'],
        $app['tingkat_pendidikan'],
        $app['jurusan'],
        $app['tahun_lulus'],
        $app['nama_perguruan_tinggi'],
        $app['jurusan_perguruan_tinggi'],
        $app['pilihan_jurusan'],
        $app['nama_lengkap_ayah_wali'],
        $app['nomor_handphone_ayah_wali'],
        $app['nomor_whatsapp_ayah_wali'],
        $app['alamat_lengkap_ayah_wali'],
        $app['propinsi_ayah_wali_nama'],
        $app['kabupaten_kota_ayah_wali_nama'],
        $app['kecamatan_ayah_wali_nama'],
        $app['pekerjaan_ayah_wali'],
        $app['penghasilan_ayah_wali'],
        $app['nama_lengkap_ibu'],
        $app['nomor_hanphone_ibu'],
        $app['nomor_whatsapp_ibu'],
        $app['alamat_lengkap_ibu'],
        $app['propinsi_ibu_nama'],
        $app['kabupaten_kota_ibu_nama'],
        $app['kecamatan_ibu_nama'],
        $app['pekerjaan_ibu'],
        $app['penghasilan_ibu'],
        $app['mengetahui_informasi_STIB'],
        $app['operator_name'] ?? 'Belum ditugaskan'
    ];

    for ($col = 1; $col <= 41; $col++) {
        $sheet->setCellValueByColumnAndRow($col, $row, $data[$col - 1]);
    }

    $row++;
}

// Style data rows
$dataStyle = [
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
            'color' => ['rgb' => '000000'],
        ],
    ],
    'alignment' => [
        'vertical' => Alignment::VERTICAL_TOP,
    ],
];
$sheet->getStyle('A3:AO' . ($row - 1))->applyFromArray($dataStyle);

// Auto-size columns based on content
foreach (range('A', 'AO') as $column) {
    $sheet->getColumnDimension($column)->setAutoSize(true);
}

// Calculate column widths to ensure auto-sizing is applied
$sheet->calculateColumnWidths();


// Create Excel file
$filename = 'daftar_mahasiswa_baru_' . date('Y-m-d_H-i-s') . '.xlsx';

// Set headers for download
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');

// Create writer and output
$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
?>