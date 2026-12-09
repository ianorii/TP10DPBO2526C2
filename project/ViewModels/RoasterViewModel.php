<?php

declare(strict_types=1);

/**
 * RoasterViewModel
 * Menghubungkan RoasterModel dengan template HTML murni untuk entitas roasters.
 */
class RoasterViewModel
{
    private RoasterModel $roasterModel;
    private string $viewsDir;

    public function __construct(RoasterModel $roasterModel, string $viewsDir)
    {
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
     * Merender halaman daftar roasters ke dalam template roaster_list.html.
     */
    public function renderList(): string
    {
        $roasters = $this->roasterModel->getAll();
        $rowsHtml = '';

        if ($roasters === []) {
            $rowsHtml = '<tr>
                <td colspan="5" class="empty-cell">
                    <div class="empty-state">
                        <p class="empty-title">Belum ada data staff roaster.</p>
                        <a href="index.php?entity=roasters&amp;action=create" class="btn btn-primary">Tambah Roaster</a>
                    </div>
                </td>
            </tr>';
        } else {
            $no = 1;
            foreach ($roasters as $roaster) {
                $id = (int)$roaster['id'];
                $fullName = $this->e($roaster['full_name']);
                $certLevel = $this->e($roaster['certification_level']);
                $phone = $this->e($roaster['phone']);

                $rowsHtml .= '<tr>
                    <td data-label="No" class="cell-num cell-muted">' . $no . '</td>
                    <td data-label="Nama Lengkap" class="cell-primary">' . $fullName . '</td>
                    <td data-label="Sertifikasi">' . $certLevel . '</td>
                    <td data-label="Kontak" class="cell-mono">' . $phone . '</td>
                    <td data-label="Aksi" class="col-actions">
                        <div class="actions-cell">
                            <a href="index.php?entity=roasters&amp;action=edit&amp;id=' . $id . '" class="btn-action">Edit</a>
                            <form method="post" action="index.php?entity=roasters&amp;action=delete&amp;id=' . $id . '" class="inline-delete-form js-delete-form" data-item-label="' . $fullName . '">
                                <button type="submit" class="btn-action btn-action-danger">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>';
                $no++;
            }
        }

        return $this->renderTemplate($this->viewsDir . '/roaster_list.html', [
            '{{TOTAL_RECORDS}}' => $this->e(count($roasters)),
            '{{TABLE_ROWS}}' => $rowsHtml,
        ]);
    }

    /**
     * Merender form tambah atau edit roasters.
     */
    public function renderForm(?int $id = null, ?array $overrideData = null): string
    {
        $isEdit = $id !== null;
        $record = null;

        if ($isEdit) {
            $record = $this->roasterModel->getById($id);
            if ($record === null) {
                throw new InvalidArgumentException('Data roaster dengan ID tersebut tidak ditemukan.');
            }
        }

        $source = $overrideData ?? $record ?? [];
        $formAction = $isEdit
            ? 'index.php?entity=roasters&amp;action=update&amp;id=' . $id
            : 'index.php?entity=roasters&amp;action=store';

        return $this->renderTemplate($this->viewsDir . '/roaster_form.html', [
            '{{FORM_TITLE}}' => $isEdit ? 'Edit Data Staff Roaster' : 'Tambah Data Staff Roaster',
            '{{FORM_ACTION}}' => $formAction,
            '{{SUBMIT_LABEL}}' => $isEdit ? 'Perbarui Roaster' : 'Simpan Roaster',
            '{{FULL_NAME}}' => $this->e($source['full_name'] ?? ''),
            '{{CERTIFICATION_LEVEL}}' => $this->e($source['certification_level'] ?? ''),
            '{{PHONE}}' => $this->e($source['phone'] ?? ''),
        ]);
    }

    /**
     * Memvalidasi dan menyimpan data roaster baru.
     */
    public function store(array $input): bool
    {
        $data = $this->validateInput($input);

        return $this->roasterModel->create($data);
    }

    /**
     * Memvalidasi dan memperbarui data roaster berdasarkan ID.
     */
    public function update(int $id, array $input): bool
    {
        if ($this->roasterModel->getById($id) === null) {
            throw new InvalidArgumentException('Data roaster yang akan diperbarui tidak ditemukan.');
        }

        $data = $this->validateInput($input);

        return $this->roasterModel->update($id, $data);
    }

    /**
     * Menghapus data roaster berdasarkan ID.
     */
    public function delete(int $id): bool
    {
        if ($this->roasterModel->getById($id) === null) {
            throw new InvalidArgumentException('Data roaster yang akan dihapus tidak ditemukan.');
        }

        return $this->roasterModel->delete($id);
    }

    /**
     * Memvalidasi input form roaster sebelum dikirim ke Model.
     */
    private function validateInput(array $input): array
    {
        $fullName = trim((string)($input['full_name'] ?? ''));
        $certificationLevel = trim((string)($input['certification_level'] ?? ''));
        $phone = trim((string)($input['phone'] ?? ''));

        if ($fullName === '' || $certificationLevel === '' || $phone === '') {
            throw new InvalidArgumentException('Nama lengkap, tingkat sertifikasi, dan nomor kontak wajib diisi.');
        }

        if (!preg_match('/^[0-9+\-\s]{8,20}$/', $phone)) {
            throw new InvalidArgumentException('Format nomor kontak tidak valid (gunakan 8 hingga 20 digit angka).');
        }

        return [
            'full_name' => $fullName,
            'certification_level' => $certificationLevel,
            'phone' => $phone,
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
