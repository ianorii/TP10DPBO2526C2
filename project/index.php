<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/Models/OriginModel.php';
require_once __DIR__ . '/Models/RoasterModel.php';
require_once __DIR__ . '/Models/RoastBatchModel.php';
require_once __DIR__ . '/Models/CafeOrderModel.php';
require_once __DIR__ . '/ViewModels/OriginViewModel.php';
require_once __DIR__ . '/ViewModels/RoasterViewModel.php';
require_once __DIR__ . '/ViewModels/RoastBatchViewModel.php';
require_once __DIR__ . '/ViewModels/CafeOrderViewModel.php';

/**
 * Membangun HTML banner alert yang aman dari XSS untuk slot {{ALERT_MESSAGE}}.
 */
function buildAlertHtml(string $type, string $title, string $message): string
{
    $safeClass = $type === 'success' ? 'alert-success' : 'alert-error';
    $role = $type === 'success' ? 'status' : 'alert';
    $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    $safeMessage = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');

    return '<div class="alert ' . $safeClass . '" role="' . $role . '">
        <div class="alert-body">
            <strong class="alert-title">' . $safeTitle . '</strong>
            <p class="alert-text">' . $safeMessage . '</p>
        </div>
        <button type="button" class="alert-close js-alert-close" aria-label="Tutup pemberitahuan">&times;</button>
    </div>';
}

/**
 * Mengubah PDOException menjadi pesan kesalahan yang mudah dipahami pengguna.
 */
function formatPdoErrorMessage(PDOException $e, string $entity, string $action): string
{
    $errorInfo = $e->errorInfo ?? [];
    $driverCode = (int)($errorInfo[1] ?? 0);

    if ($driverCode === 1451 || $e->getCode() === '23000' && $action === 'delete') {
        return match ($entity) {
            'origins' => 'Data asal kopi tidak dapat dihapus karena masih digunakan oleh satu atau lebih Batch Produksi Sangrai.',
            'roasters' => 'Data staff roaster tidak dapat dihapus karena masih tercatat pada satu atau lebih Batch Produksi Sangrai.',
            'batches' => 'Data batch sangrai tidak dapat dihapus karena masih direferensikan oleh satu atau lebih Pesanan Kafe.',
            default => 'Data tidak dapat dihapus karena masih direferensikan oleh data lain.',
        };
    }

    if ($driverCode === 1062) {
        return 'Kode batch sudah terdaftar. Gunakan kode batch lain yang unik.';
    }

    return 'Terjadi kesalahan pada basis data. Pastikan koneksi MySQL aktif dan data yang dimasukkan valid.';
}

$viewsDir = __DIR__ . '/Views';

$allowedEntities = ['batches', 'orders', 'origins', 'roasters'];
$entity = (string)($_GET['entity'] ?? 'batches');
if (!in_array($entity, $allowedEntities, true)) {
    $entity = 'batches';
}

$allowedActions = ['list', 'create', 'store', 'edit', 'update', 'delete'];
$action = (string)($_GET['action'] ?? 'list');
if (!in_array($action, $allowedActions, true)) {
    $action = 'list';
}

$id = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : null;

$alertHtml = '';
if (isset($_SESSION['flash_alert']) && is_array($_SESSION['flash_alert'])) {
    $flash = $_SESSION['flash_alert'];
    $alertHtml = buildAlertHtml(
        (string)($flash['type'] ?? 'success'),
        (string)($flash['title'] ?? 'Informasi'),
        (string)($flash['message'] ?? '')
    );
    unset($_SESSION['flash_alert']);
}

try {
    $database = new Database();
    $pdo = $database->getConnection();
} catch (PDOException $e) {
    $fallbackHtml = file_get_contents($viewsDir . '/layout.html');
    $errorBanner = buildAlertHtml(
        'error',
        'Koneksi Database Gagal',
        'Tidak dapat terhubung ke database db_roastery_mvvm. Pastikan layanan MySQL aktif dan file project/database/roastery.sql sudah diimpor.'
    );
    $emptyContent = '<section class="form-card">
        <h1 class="form-title">Layanan Database Belum Tersedia</h1>
        <p class="empty-title">Silakan jalankan server MySQL dan impor skema database terlebih dahulu.</p>
    </section>';

    echo str_replace(
        [
            '{{PAGE_TITLE}}',
            '{{NAV_BATCHES_ACTIVE}}',
            '{{NAV_ORDERS_ACTIVE}}',
            '{{NAV_ORIGINS_ACTIVE}}',
            '{{NAV_ROASTERS_ACTIVE}}',
            '{{NAV_BATCHES_CURRENT}}',
            '{{NAV_ORDERS_CURRENT}}',
            '{{NAV_ORIGINS_CURRENT}}',
            '{{NAV_ROASTERS_CURRENT}}',
            '{{ALERT_MESSAGE}}',
            '{{CONTENT}}',
        ],
        ['Koneksi Gagal', '', '', '', '', '', '', '', '', $errorBanner, $emptyContent],
        (string)$fallbackHtml
    );
    exit;
}

$originModel = new OriginModel($pdo);
$roasterModel = new RoasterModel($pdo);
$batchModel = new RoastBatchModel($pdo);
$orderModel = new CafeOrderModel($pdo);

$viewModels = [
    'origins' => new OriginViewModel($originModel, $viewsDir),
    'roasters' => new RoasterViewModel($roasterModel, $viewsDir),
    'batches' => new RoastBatchViewModel($batchModel, $originModel, $roasterModel, $viewsDir),
    'orders' => new CafeOrderViewModel($orderModel, $batchModel, $viewsDir),
];

$pageTitles = [
    'batches' => 'Batch Produksi Sangrai',
    'orders' => 'Pesanan Kafe Mitra',
    'origins' => 'Asal Biji Kopi',
    'roasters' => 'Staff Roaster',
];

$activeViewModel = $viewModels[$entity];
$pageTitle = $pageTitles[$entity];
$contentHtml = '';

switch ($action) {
    case 'create':
        $pageTitle = 'Tambah ' . $pageTitles[$entity];
        $contentHtml = $activeViewModel->renderForm(null);
        break;

    case 'store':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?entity=' . urlencode($entity) . '&action=create');
            exit;
        }
        try {
            $activeViewModel->store($_POST);
            $_SESSION['flash_alert'] = [
                'type' => 'success',
                'title' => 'Berhasil Disimpan',
                'message' => 'Data baru pada menu ' . $pageTitles[$entity] . ' berhasil ditambahkan.',
            ];
            header('Location: index.php?entity=' . urlencode($entity) . '&action=list');
            exit;
        } catch (InvalidArgumentException $e) {
            $alertHtml = buildAlertHtml('error', 'Validasi Gagal', $e->getMessage());
            $pageTitle = 'Tambah ' . $pageTitles[$entity];
            $contentHtml = $activeViewModel->renderForm(null, $_POST);
        } catch (PDOException $e) {
            $alertHtml = buildAlertHtml('error', 'Gagal Menyimpan Data', formatPdoErrorMessage($e, $entity, 'store'));
            $pageTitle = 'Tambah ' . $pageTitles[$entity];
            $contentHtml = $activeViewModel->renderForm(null, $_POST);
        }
        break;

    case 'edit':
        if ($id === null) {
            $_SESSION['flash_alert'] = [
                'type' => 'error',
                'title' => 'Parameter Tidak Valid',
                'message' => 'ID data yang akan diubah tidak ditemukan.',
            ];
            header('Location: index.php?entity=' . urlencode($entity) . '&action=list');
            exit;
        }
        try {
            $pageTitle = 'Edit ' . $pageTitles[$entity];
            $contentHtml = $activeViewModel->renderForm($id);
        } catch (InvalidArgumentException $e) {
            $_SESSION['flash_alert'] = [
                'type' => 'error',
                'title' => 'Data Tidak Ditemukan',
                'message' => $e->getMessage(),
            ];
            header('Location: index.php?entity=' . urlencode($entity) . '&action=list');
            exit;
        }
        break;

    case 'update':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $id === null) {
            header('Location: index.php?entity=' . urlencode($entity) . '&action=list');
            exit;
        }
        try {
            $activeViewModel->update($id, $_POST);
            $_SESSION['flash_alert'] = [
                'type' => 'success',
                'title' => 'Berhasil Diperbarui',
                'message' => 'Perubahan data pada menu ' . $pageTitles[$entity] . ' telah disimpan.',
            ];
            header('Location: index.php?entity=' . urlencode($entity) . '&action=list');
            exit;
        } catch (InvalidArgumentException $e) {
            $alertHtml = buildAlertHtml('error', 'Validasi Gagal', $e->getMessage());
            $pageTitle = 'Edit ' . $pageTitles[$entity];
            $contentHtml = $activeViewModel->renderForm($id, $_POST);
        } catch (PDOException $e) {
            $alertHtml = buildAlertHtml('error', 'Gagal Memperbarui Data', formatPdoErrorMessage($e, $entity, 'update'));
            $pageTitle = 'Edit ' . $pageTitles[$entity];
            $contentHtml = $activeViewModel->renderForm($id, $_POST);
        }
        break;

    case 'delete':
        if ($id === null) {
            $_SESSION['flash_alert'] = [
                'type' => 'error',
                'title' => 'Parameter Tidak Valid',
                'message' => 'ID data yang akan dihapus tidak valid.',
            ];
            header('Location: index.php?entity=' . urlencode($entity) . '&action=list');
            exit;
        }
        try {
            $activeViewModel->delete($id);
            $_SESSION['flash_alert'] = [
                'type' => 'success',
                'title' => 'Berhasil Dihapus',
                'message' => 'Data pada menu ' . $pageTitles[$entity] . ' berhasil dihapus.',
            ];
        } catch (InvalidArgumentException $e) {
            $_SESSION['flash_alert'] = [
                'type' => 'error',
                'title' => 'Data Tidak Ditemukan',
                'message' => $e->getMessage(),
            ];
        } catch (PDOException $e) {
            $_SESSION['flash_alert'] = [
                'type' => 'error',
                'title' => 'Penghapusan Ditolak (Relasi Foreign Key)',
                'message' => formatPdoErrorMessage($e, $entity, 'delete'),
            ];
        }
        header('Location: index.php?entity=' . urlencode($entity) . '&action=list');
        exit;

    case 'list':
    default:
        $contentHtml = $activeViewModel->renderList();
        break;
}

echo $activeViewModel->renderLayout($pageTitle, $entity, $alertHtml, $contentHtml);
