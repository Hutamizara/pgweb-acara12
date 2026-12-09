<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
require_once __DIR__ . '/../db.php';

try {
    $pdo = db();
    $search = trim($_GET['q'] ?? '');
    if ($search !== '') {
        $stmt = $pdo->prepare(
            "SELECT id_objek, nama_badan_usaha, jns_usaha, status_kondisi,
                    kode_wilayah, desa_kelurahan, kecamatan, longitude, latitude
             FROM data_bumdes
             WHERE nama_badan_usaha LIKE :q OR kecamatan LIKE :q
                OR desa_kelurahan LIKE :q OR status_kondisi LIKE :q
             ORDER BY nama_badan_usaha"
        );
        $stmt->execute(['q' => "%{$search}%"]);
        $rows = $stmt->fetchAll();
    } else {
        $stmt = $pdo->query(
            "SELECT id_objek, nama_badan_usaha, jns_usaha, status_kondisi,
                    kode_wilayah, desa_kelurahan, kecamatan, longitude, latitude
             FROM data_bumdes ORDER BY nama_badan_usaha"
        );
        $rows = $stmt->fetchAll();
    }
    echo json_encode(['success' => true, 'count' => count($rows), 'data' => $rows],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Koneksi database gagal. Periksa config.php dan tabel data_bumdes.']);
}
