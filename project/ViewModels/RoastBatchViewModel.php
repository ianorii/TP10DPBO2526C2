<?php

declare(strict_types=1);

/**
 * RoastBatchViewModel
 * Menghubungkan RoastBatchModel, OriginModel, dan RoasterModel dengan template HTML murni.
 */
class RoastBatchViewModel
{
    private const ROAST_LEVELS = ['Light', 'Medium', 'Medium-Dark', 'Dark'];

    private RoastBatchModel $batchModel;
    private OriginModel $originModel;
    private RoasterModel $roasterModel;
    private string $viewsDir;

    public function __construct(
        RoastBatchModel $batchModel,
        OriginModel $originModel,
        RoasterModel $roasterModel,
        string $viewsDir
    ) {
        $this->batchModel = $batchModel;
        $this->originModel = $originModel;
        $this->roasterModel = $roasterModel;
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
     * Mengembalikan class CSS badge sesuai tingkat sangrai.
     */
    private function getRoastBadgeClass(string $roastLevel): string
    {
        return match ($roastLevel) {
            'Light' => 'badge-roast-light',
            'Medium' => 'badge-roast-medium',
            'Medium-Dark' => 'badge-roast-medium-dark',
            'Dark' => 'badge-roast-dark',
            default => 'badge-process',
        };
    }

    /**
     * Merender halaman daftar roast_batches ke dalam template batch_list.html.
     */
    public function renderList(): string
    {
        $batches = $this->batchModel->getAll();
        $rowsHtml = '';

        if ($batches === []) {
            $rowsHtml = '<tr>
                <td colspan="7" class="empty-cell">
                    <div class="empty-state">
                        <p class="empty-title">Belum ada data batch sangrai.</p>
                        <a href="index.php?entity=batches&amp;action=create" class="btn btn-primary">Tambah Batch</a>
                    </div>
                </td>
            </tr>';
        } else {
            foreach ($batches as $batch) {
                $id = (int)$batch['id'];
                $batchCode = $this->e($batch['batch_code']);
                $regionName = $this->e($batch['region_name']);
                $variety = $this->e($batch['variety']);
                $processMethod = $this->e($batch['process_method']);
                $roasterName = $this->e($batch['full_name']);
                $roastLevel = (string)$batch['roast_level'];
                $badgeClass = $this->getRoastBadgeClass($roastLevel);
                $stockFormatted = $this->e(number_format((float)$batch['stock_kg'], 2, ',', '.'));
                $roastDate = $this->e($batch['roast_date']);

                $rowsHtml .= '<tr>
                    <td data-label="Kode Batch" class="cell-mono">' . $batchCode . '</td>
                    <td data-label="Asal Kopi">
                        <div class="cell-stack">
                            <span class="cell-primary">' . $regionName . '</span>
                            <span class="cell-secondary">' . $variety . ' · ' . $processMethod . '</span>
                        </div>
                    </td>
                    <td data-label="Roaster">' . $roasterName . '</td>
                    <td data-label="Tingkat Sangrai"><span class="badge ' . $badgeClass . '">' . $this->e($roastLevel) . '</span></td>
                    <td data-label="Stok" class="cell-num">' . $stockFormatted . ' kg</td>
                    <td data-label="Tanggal" class="cell-num">' . $roastDate . '</td>
                    <td data-label="Aksi" class="col-actions">
                        <div class="actions-cell">
                            <a href="index.php?entity=batches&amp;action=edit&amp;id=' . $id . '" class="btn-action">Edit</a>
                            <form method="post" action="index.php?entity=batches&amp;action=delete&amp;id=' . $id . '" class="inline-delete-form js-delete-form" data-item-label="' . $batchCode . '">
                                <button type="submit" class="btn-action btn-action-danger">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>';
            }
        }

        return $this->renderTemplate($this->viewsDir . '/batch_list.html', [
            '{{TOTAL_RECORDS}}' => $this->e(count($batches)),
            '{{TABLE_ROWS}}' => $rowsHtml,
        ]);
    }

    /**
     * Merender form tambah atau edit roast_batches beserta opsi dropdown FK dan ENUM.
     */
    public function renderForm(?int $id = null, ?array $overrideData = null): string
    {
        $isEdit = $id !== null;
        $record = null;

        if ($isEdit) {
            $record = $this->batchModel->getById($id);
            if ($record === null) {
                throw new InvalidArgumentException('Data batch sangrai dengan ID tersebut tidak ditemukan.');
            }
        }

        $source = $overrideData ?? $record ?? [];
        $selectedOriginId = (string)($source['origin_id'] ?? '');
        $selectedRoasterId = (string)($source['roaster_id'] ?? '');
        $selectedRoastLevel = (string)($source['roast_level'] ?? '');

        $origins = $this->originModel->getAll();
        $originOptions = $origins === []
            ? '<option value="">Belum ada data Origin (tambahkan Origin terlebih dahulu)</option>'
            : '<option value="">Pilih asal biji kopi</option>';
        foreach ($origins as $origin) {
            $optValue = (string)$origin['id'];
            $selectedAttr = $selectedOriginId === $optValue ? ' selected' : '';
            $label = $origin['region_name'] . ' - ' . $origin['variety'] . ' (' . $origin['process_method'] . ')';
            $originOptions .= '<option value="' . $this->e($optValue) . '"' . $selectedAttr . '>' . $this->e($label) . '</option>';
        }

        $roasters = $this->roasterModel->getAll();
        $roasterOptions = $roasters === []
            ? '<option value="">Belum ada data Roaster (tambahkan Roaster terlebih dahulu)</option>'
            : '<option value="">Pilih staff roaster</option>';
        foreach ($roasters as $roaster) {
            $optValue = (string)$roaster['id'];
            $selectedAttr = $selectedRoasterId === $optValue ? ' selected' : '';
            $label = $roaster['full_name'] . ' (' . $roaster['certification_level'] . ')';
            $roasterOptions .= '<option value="' . $this->e($optValue) . '"' . $selectedAttr . '>' . $this->e($label) . '</option>';
        }

        $roastLevelOptions = '<option value="">Pilih tingkat sangrai</option>';
        foreach (self::ROAST_LEVELS as $level) {
            $selectedAttr = $selectedRoastLevel === $level ? ' selected' : '';
            $roastLevelOptions .= '<option value="' . $this->e($level) . '"' . $selectedAttr . '>' . $this->e($level) . '</option>';
        }

        $formAction = $isEdit
            ? 'index.php?entity=batches&amp;action=update&amp;id=' . $id
            : 'index.php?entity=batches&amp;action=store';

        return $this->renderTemplate($this->viewsDir . '/batch_form.html', [
            '{{FORM_TITLE}}' => $isEdit ? 'Edit Batch Produksi Sangrai' : 'Tambah Batch Produksi Sangrai',
            '{{FORM_ACTION}}' => $formAction,
            '{{SUBMIT_LABEL}}' => $isEdit ? 'Perbarui Batch Sangrai' : 'Simpan Batch Sangrai',
            '{{BATCH_CODE}}' => $this->e($source['batch_code'] ?? ''),
            '{{ORIGIN_OPTIONS}}' => $originOptions,
            '{{ROASTER_OPTIONS}}' => $roasterOptions,
            '{{ROAST_LEVEL_OPTIONS}}' => $roastLevelOptions,
            '{{STOCK_KG}}' => $this->e($source['stock_kg'] ?? ''),
            '{{ROAST_DATE}}' => $this->e($source['roast_date'] ?? ''),
        ]);
    }

    /**
     * Memvalidasi dan menyimpan batch sangrai baru.
     */
    public function store(array $input): bool
    {
        $data = $this->validateInput($input);

        return $this->batchModel->create($data);
    }

    /**
     * Memvalidasi dan memperbarui batch sangrai berdasarkan ID.
     */
    public function update(int $id, array $input): bool
    {
        if ($this->batchModel->getById($id) === null) {
            throw new InvalidArgumentException('Data batch sangrai yang akan diperbarui tidak ditemukan.');
        }

        $data = $this->validateInput($input);

        return $this->batchModel->update($id, $data);
    }

    /**
     * Menghapus batch sangrai berdasarkan ID.
     */
    public function delete(int $id): bool
    {
        if ($this->batchModel->getById($id) === null) {
            throw new InvalidArgumentException('Data batch sangrai yang akan dihapus tidak ditemukan.');
        }

        return $this->batchModel->delete($id);
    }

    /**
     * Memvalidasi input form batch sangrai sebelum dikirim ke Model.
     */
    private function validateInput(array $input): array
    {
        $batchCode = trim((string)($input['batch_code'] ?? ''));
        $originId = (int)($input['origin_id'] ?? 0);
        $roasterId = (int)($input['roaster_id'] ?? 0);
        $roastLevel = trim((string)($input['roast_level'] ?? ''));
        $stockRaw = trim((string)($input['stock_kg'] ?? ''));
        $roastDate = trim((string)($input['roast_date'] ?? ''));

        if ($batchCode === '') {
            throw new InvalidArgumentException('Kode batch wajib diisi.');
        }

        if ($originId <= 0 || $this->originModel->getById($originId) === null) {
            throw new InvalidArgumentException('Asal biji kopi (Origin) tidak valid.');
        }

        if ($roasterId <= 0 || $this->roasterModel->getById($roasterId) === null) {
            throw new InvalidArgumentException('Staff roaster tidak valid.');
        }

        if (!in_array($roastLevel, self::ROAST_LEVELS, true)) {
            throw new InvalidArgumentException('Tingkat sangrai tidak valid.');
        }

        if (!is_numeric($stockRaw) || (float)$stockRaw < 0 || (float)$stockRaw > 9999.99) {
            throw new InvalidArgumentException('Stok hasil sangrai harus bernilai antara 0 hingga 9999.99 kg.');
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $roastDate)) {
            throw new InvalidArgumentException('Format tanggal sangrai tidak valid.');
        }

        return [
            'batch_code' => $batchCode,
            'origin_id' => $originId,
            'roaster_id' => $roasterId,
            'roast_level' => $roastLevel,
            'stock_kg' => round((float)$stockRaw, 2),
            'roast_date' => $roastDate,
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
