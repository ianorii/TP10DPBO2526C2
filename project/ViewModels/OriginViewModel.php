<?php

declare(strict_types=1);

/**
 * OriginViewModel
 * Menghubungkan OriginModel dengan template HTML murni untuk entitas origins.
 */
class OriginViewModel
{
    private const PROCESS_METHODS = ['Washed', 'Natural', 'Honey', 'Anaerobic'];

    private OriginModel $originModel;
    private string $viewsDir;

    public function __construct(OriginModel $originModel, string $viewsDir)
    {
        $this->originModel = $originModel;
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
     * Merender halaman daftar origins ke dalam template origin_list.html.
     */
    public function renderList(): string
    {
        $origins = $this->originModel->getAll();
        $rowsHtml = '';

        if ($origins === []) {
            $rowsHtml = '<tr>
                <td colspan="6" class="empty-cell">
                    <div class="empty-state">
                        <p class="empty-title">Belum ada data asal biji kopi.</p>
                        <a href="index.php?entity=origins&amp;action=create" class="btn btn-primary">Tambah Origin</a>
                    </div>
                </td>
            </tr>';
        } else {
            $no = 1;
            foreach ($origins as $origin) {
                $id = (int)$origin['id'];
                $regionName = $this->e($origin['region_name']);
                $variety = $this->e($origin['variety']);
                $processMethod = $this->e($origin['process_method']);
                $altitude = $this->e(number_format((int)$origin['altitude_masl'], 0, ',', '.'));

                $rowsHtml .= '<tr>
                    <td data-label="No" class="cell-num cell-muted">' . $no . '</td>
                    <td data-label="Daerah Asal" class="cell-primary">' . $regionName . '</td>
                    <td data-label="Varietas">' . $variety . '</td>
                    <td data-label="Proses"><span class="badge badge-process">' . $processMethod . '</span></td>
                    <td data-label="Ketinggian" class="cell-num">' . $altitude . ' mdpl</td>
                    <td data-label="Aksi" class="col-actions">
                        <div class="actions-cell">
                            <a href="index.php?entity=origins&amp;action=edit&amp;id=' . $id . '" class="btn-action">Edit</a>
                            <form method="post" action="index.php?entity=origins&amp;action=delete&amp;id=' . $id . '" class="inline-delete-form js-delete-form" data-item-label="' . $regionName . ' (' . $variety . ')">
                                <button type="submit" class="btn-action btn-action-danger">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>';
                $no++;
            }
        }

        return $this->renderTemplate($this->viewsDir . '/origin_list.html', [
            '{{TOTAL_RECORDS}}' => $this->e(count($origins)),
            '{{TABLE_ROWS}}' => $rowsHtml,
        ]);
    }

    /**
     * Merender form tambah atau edit origins.
     */
    public function renderForm(?int $id = null, ?array $overrideData = null): string
    {
        $isEdit = $id !== null;
        $record = null;

        if ($isEdit) {
            $record = $this->originModel->getById($id);
            if ($record === null) {
                throw new InvalidArgumentException('Data asal kopi dengan ID tersebut tidak ditemukan.');
            }
        }

        $source = $overrideData ?? $record ?? [];
        $selectedMethod = (string)($source['process_method'] ?? '');

        $methodOptions = '<option value="">Pilih metode pascapanen</option>';
        foreach (self::PROCESS_METHODS as $method) {
            $selectedAttr = $selectedMethod === $method ? ' selected' : '';
            $methodOptions .= '<option value="' . $this->e($method) . '"' . $selectedAttr . '>' . $this->e($method) . '</option>';
        }

        $formAction = $isEdit
            ? 'index.php?entity=origins&amp;action=update&amp;id=' . $id
            : 'index.php?entity=origins&amp;action=store';

        return $this->renderTemplate($this->viewsDir . '/origin_form.html', [
            '{{FORM_TITLE}}' => $isEdit ? 'Edit Data Asal Kopi' : 'Tambah Data Asal Kopi',
            '{{FORM_ACTION}}' => $formAction,
            '{{SUBMIT_LABEL}}' => $isEdit ? 'Perbarui Asal Kopi' : 'Simpan Asal Kopi',
            '{{REGION_NAME}}' => $this->e($source['region_name'] ?? ''),
            '{{VARIETY}}' => $this->e($source['variety'] ?? ''),
            '{{PROCESS_METHOD_OPTIONS}}' => $methodOptions,
            '{{ALTITUDE_MASL}}' => $this->e($source['altitude_masl'] ?? ''),
        ]);
    }

    /**
     * Memvalidasi dan menyimpan data origin baru.
     */
    public function store(array $input): bool
    {
        $data = $this->validateInput($input);

        return $this->originModel->create($data);
    }

    /**
     * Memvalidasi dan memperbarui data origin berdasarkan ID.
     */
    public function update(int $id, array $input): bool
    {
        if ($this->originModel->getById($id) === null) {
            throw new InvalidArgumentException('Data asal kopi yang akan diperbarui tidak ditemukan.');
        }

        $data = $this->validateInput($input);

        return $this->originModel->update($id, $data);
    }

    /**
     * Menghapus data origin berdasarkan ID.
     */
    public function delete(int $id): bool
    {
        if ($this->originModel->getById($id) === null) {
            throw new InvalidArgumentException('Data asal kopi yang akan dihapus tidak ditemukan.');
        }

        return $this->originModel->delete($id);
    }

    /**
     * Memvalidasi input form origin sebelum dikirim ke Model.
     */
    private function validateInput(array $input): array
    {
        $regionName = trim((string)($input['region_name'] ?? ''));
        $variety = trim((string)($input['variety'] ?? ''));
        $processMethod = trim((string)($input['process_method'] ?? ''));
        $altitudeRaw = trim((string)($input['altitude_masl'] ?? ''));

        if ($regionName === '' || $variety === '') {
            throw new InvalidArgumentException('Nama daerah dan varietas kopi wajib diisi.');
        }

        if (!in_array($processMethod, self::PROCESS_METHODS, true)) {
            throw new InvalidArgumentException('Metode pascapanen tidak valid.');
        }

        if (!ctype_digit($altitudeRaw) || (int)$altitudeRaw < 100 || (int)$altitudeRaw > 3500) {
            throw new InvalidArgumentException('Ketinggian tanam harus berupa bilangan bulat antara 100 hingga 3500 mdpl.');
        }

        return [
            'region_name' => $regionName,
            'variety' => $variety,
            'process_method' => $processMethod,
            'altitude_masl' => (int)$altitudeRaw,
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
