<?php

declare(strict_types=1);

/**
 * CafeOrderViewModel
 * Menghubungkan CafeOrderModel dan RoastBatchModel dengan template HTML murni.
 */
class CafeOrderViewModel
{
    private const ORDER_STATUSES = ['Pending', 'Shipped', 'Delivered'];

    private CafeOrderModel $orderModel;
    private RoastBatchModel $batchModel;
    private string $viewsDir;

    public function __construct(
        CafeOrderModel $orderModel,
        RoastBatchModel $batchModel,
        string $viewsDir
    ) {
        $this->orderModel = $orderModel;
        $this->batchModel = $batchModel;
        $this->viewsDir = rtrim($viewsDir, '/');
    }

    /**
     * Mengikat array placeholder ke template HTML murni.
     */
    private function renderTemplate(string $templatePath, array $bindings): string
    {
        $html = file_get_contents($templatePath);
        if ($html === false) {
            throw new RuntimeException('Template tidak ditemukan: ' . $templatePath);
        }

        return str_replace(array_keys($bindings), array_values($bindings), $html);
    }

    /**
     * Mengamankan output HTML dari serangan XSS.
     */
    private function e(mixed $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Mengembalikan class CSS badge sesuai status pesanan kafe.
     */
    private function getStatusBadgeClass(string $status): string
    {
        return match ($status) {
            'Pending' => 'badge-status-pending',
            'Shipped' => 'badge-status-shipped',
            'Delivered' => 'badge-status-delivered',
            default => 'badge-process',
        };
    }

    /**
     * Merender halaman daftar cafe_orders ke dalam template order_list.html.
     */
    public function renderList(): string
    {
        $orders = $this->orderModel->getAll();
        $rowsHtml = '';

        if ($orders === []) {
            $rowsHtml = '<tr>
                <td colspan="6" class="empty-cell">
                    <div class="empty-state">
                        <p class="empty-title">Belum ada data pesanan kafe.</p>
                        <a href="index.php?entity=orders&amp;action=create" class="btn btn-primary">Tambah Pesanan</a>
                    </div>
                </td>
            </tr>';
        } else {
            foreach ($orders as $order) {
                $id = (int)$order['id'];
                $cafeName = $this->e($order['cafe_name']);
                $batchCode = $this->e($order['batch_code']);
                $regionName = $this->e($order['region_name']);
                $roastLevel = $this->e($order['roast_level']);
                $quantityFormatted = $this->e(number_format((float)$order['quantity_kg'], 2, ',', '.'));
                $status = (string)$order['order_status'];
                $badgeClass = $this->getStatusBadgeClass($status);
                $orderDate = $this->e($order['order_date']);

                $rowsHtml .= '<tr>
                    <td data-label="Nama Kafe" class="cell-primary">' . $cafeName . '</td>
                    <td data-label="Batch">
                        <div class="cell-stack">
                            <span class="cell-mono">' . $batchCode . '</span>
                            <span class="cell-secondary">' . $regionName . ' · ' . $roastLevel . '</span>
                        </div>
                    </td>
                    <td data-label="Jumlah" class="cell-num">' . $quantityFormatted . ' kg</td>
                    <td data-label="Status"><span class="badge ' . $badgeClass . '">' . $this->e($status) . '</span></td>
                    <td data-label="Tanggal" class="cell-num">' . $orderDate . '</td>
                    <td data-label="Aksi" class="col-actions">
                        <div class="actions-cell">
                            <a href="index.php?entity=orders&amp;action=edit&amp;id=' . $id . '" class="btn-action">Edit</a>
                            <form method="post" action="index.php?entity=orders&amp;action=delete&amp;id=' . $id . '" class="inline-delete-form js-delete-form" data-item-label="' . $cafeName . ' (' . $batchCode . ')">
                                <button type="submit" class="btn-action btn-action-danger">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>';
            }
        }

        return $this->renderTemplate($this->viewsDir . '/order_list.html', [
            '{{TOTAL_RECORDS}}' => $this->e(count($orders)),
            '{{TABLE_ROWS}}' => $rowsHtml,
        ]);
    }

    /**
     * Merender form tambah atau edit cafe_orders beserta opsi dropdown FK dan ENUM.
     */
    public function renderForm(?int $id = null, ?array $overrideData = null): string
    {
        $isEdit = $id !== null;
        $record = null;

        if ($isEdit) {
            $record = $this->orderModel->getById($id);
            if ($record === null) {
                throw new InvalidArgumentException('Data pesanan kafe dengan ID tersebut tidak ditemukan.');
            }
        }

        $source = $overrideData ?? $record ?? [];
        $selectedBatchId = (string)($source['batch_id'] ?? '');
        $selectedStatus = (string)($source['order_status'] ?? 'Pending');

        $batches = $this->batchModel->getAll();
        $batchOptions = $batches === []
            ? '<option value="">Belum ada data Roast Batch (tambahkan batch terlebih dahulu)</option>'
            : '<option value="">Pilih batch produksi sangrai</option>';
        foreach ($batches as $batch) {
            $optValue = (string)$batch['id'];
            $selectedAttr = $selectedBatchId === $optValue ? ' selected' : '';
            $label = $batch['batch_code'] . ' (' . $batch['region_name'] . ' - ' . $batch['roast_level'] . ')';
            $batchOptions .= '<option value="' . $this->e($optValue) . '"' . $selectedAttr . '>' . $this->e($label) . '</option>';
        }

        $statusOptions = '';
        foreach (self::ORDER_STATUSES as $status) {
            $selectedAttr = $selectedStatus === $status ? ' selected' : '';
            $statusOptions .= '<option value="' . $this->e($status) . '"' . $selectedAttr . '>' . $this->e($status) . '</option>';
        }

        $formAction = $isEdit
            ? 'index.php?entity=orders&amp;action=update&amp;id=' . $id
            : 'index.php?entity=orders&amp;action=store';

        return $this->renderTemplate($this->viewsDir . '/order_form.html', [
            '{{FORM_TITLE}}' => $isEdit ? 'Edit Pesanan Kafe Mitra' : 'Catat Pesanan Kafe Mitra',
            '{{FORM_ACTION}}' => $formAction,
            '{{SUBMIT_LABEL}}' => $isEdit ? 'Perbarui Pesanan' : 'Simpan Pesanan',
            '{{CAFE_NAME}}' => $this->e($source['cafe_name'] ?? ''),
            '{{BATCH_OPTIONS}}' => $batchOptions,
            '{{QUANTITY_KG}}' => $this->e($source['quantity_kg'] ?? ''),
            '{{ORDER_STATUS_OPTIONS}}' => $statusOptions,
            '{{ORDER_DATE}}' => $this->e($source['order_date'] ?? ''),
        ]);
    }

    /**
     * Memvalidasi dan menyimpan pesanan kafe baru.
     */
    public function store(array $input): bool
    {
        $data = $this->validateInput($input);

        return $this->orderModel->create($data);
    }

    /**
     * Memvalidasi dan memperbarui pesanan kafe berdasarkan ID.
     */
    public function update(int $id, array $input): bool
    {
        if ($this->orderModel->getById($id) === null) {
            throw new InvalidArgumentException('Data pesanan kafe yang akan diperbarui tidak ditemukan.');
        }

        $data = $this->validateInput($input);

        return $this->orderModel->update($id, $data);
    }

    /**
     * Menghapus pesanan kafe berdasarkan ID.
     */
    public function delete(int $id): bool
    {
        if ($this->orderModel->getById($id) === null) {
            throw new InvalidArgumentException('Data pesanan kafe yang akan dihapus tidak ditemukan.');
        }

        return $this->orderModel->delete($id);
    }

    /**
     * Memvalidasi input form pesanan kafe sebelum dikirim ke Model.
     */
    private function validateInput(array $input): array
    {
        $cafeName = trim((string)($input['cafe_name'] ?? ''));
        $batchId = (int)($input['batch_id'] ?? 0);
        $quantityRaw = trim((string)($input['quantity_kg'] ?? ''));
        $orderStatus = trim((string)($input['order_status'] ?? ''));
        $orderDate = trim((string)($input['order_date'] ?? ''));

        if ($cafeName === '') {
            throw new InvalidArgumentException('Nama kafe pemesan wajib diisi.');
        }

        if ($batchId <= 0 || $this->batchModel->getById($batchId) === null) {
            throw new InvalidArgumentException('Batch sangrai yang dipilih tidak valid.');
        }

        if (!is_numeric($quantityRaw) || (float)$quantityRaw <= 0 || (float)$quantityRaw > 9999.99) {
            throw new InvalidArgumentException('Jumlah pesanan harus lebih dari 0 hingga 9999.99 kg.');
        }

        if (!in_array($orderStatus, self::ORDER_STATUSES, true)) {
            throw new InvalidArgumentException('Status pengiriman pesanan tidak valid.');
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $orderDate)) {
            throw new InvalidArgumentException('Format tanggal pesanan tidak valid.');
        }

        return [
            'cafe_name' => $cafeName,
            'batch_id' => $batchId,
            'quantity_kg' => round((float)$quantityRaw, 2),
            'order_status' => $orderStatus,
            'order_date' => $orderDate,
        ];
    }

    /**
     * Merender halaman lengkap dengan membungkus konten ke dalam layout.html.
     */
    public function renderLayout(string $pageTitle, string $activeEntity, string $alertHtml, string $contentHtml): string
    {
        return $this->renderTemplate($this->viewsDir . '/layout.html', [
            '{{PAGE_TITLE}}' => $this->e($pageTitle),
            '{{NAV_BATCHES_ACTIVE}}' => $activeEntity === 'batches' ? 'is-active' : '',
            '{{NAV_ORDERS_ACTIVE}}' => $activeEntity === 'orders' ? 'is-active' : '',
            '{{NAV_ORIGINS_ACTIVE}}' => $activeEntity === 'origins' ? 'is-active' : '',
            '{{NAV_ROASTERS_ACTIVE}}' => $activeEntity === 'roasters' ? 'is-active' : '',
            '{{NAV_BATCHES_CURRENT}}' => $activeEntity === 'batches' ? 'aria-current="page"' : '',
            '{{NAV_ORDERS_CURRENT}}' => $activeEntity === 'orders' ? 'aria-current="page"' : '',
            '{{NAV_ORIGINS_CURRENT}}' => $activeEntity === 'origins' ? 'aria-current="page"' : '',
            '{{NAV_ROASTERS_CURRENT}}' => $activeEntity === 'roasters' ? 'aria-current="page"' : '',
            '{{ALERT_MESSAGE}}' => $alertHtml,
            '{{CONTENT}}' => $contentHtml,
        ]);
    }
}
