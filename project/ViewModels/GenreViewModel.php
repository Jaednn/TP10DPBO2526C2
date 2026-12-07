<?php

require_once __DIR__ . '/BaseViewModel.php';

// ViewModel untuk mengelola tampilan dan operasi CRUD entitas Genre
class GenreViewModel extends BaseViewModel
{
    public function __construct(private GenreModel $model) {}

    // Menampilkan daftar kartu genre beserta jumlah lagu terkait
    public function renderList(string $viewPath): string
    {
        $genres = $this->model->getAll();
        $cardsHtml = '';

        foreach ($genres as $genre) {
            $id = (int) $genre['id'];
            $name = $this->escape((string) $genre['name']);
            $rawName = (string) $genre['name'];
            $description = trim((string) ($genre['description'] ?? ''));
            $escapedDesc = $description !== ''
                ? $this->escape($description)
                : 'Belum ada deskripsi genre.';
            $trackCount = (int) $genre['track_count'];
            $paletteIndex = abs(crc32($rawName)) % 8;

            $cardsHtml .= "<article class=\"genre-card\">
                <div class=\"genre-card-top\">
                    <span class=\"genre-pill grad-{$paletteIndex}\">{$name}</span>
                    <span class=\"genre-count\">{$trackCount} lagu</span>
                </div>
                <p class=\"genre-desc\">{$escapedDesc}</p>
                <div class=\"card-actions\">
                    <a class=\"btn-link\" href=\"index.php?entity=tracks&action=list&genre_id={$id}\">Lihat Lagu</a>
                    <div class=\"action-group\">
                        <a class=\"btn-chip\" href=\"index.php?entity=genres&action=edit&id={$id}\">Edit</a>
                        <button type=\"button\" class=\"btn-chip btn-chip-danger\"
                            data-delete-trigger
                            data-delete-url=\"index.php?entity=genres&action=delete&id={$id}\"
                            data-delete-name=\"{$name}\">Delete</button>
                    </div>
                </div>
            </article>";
        }

        if ($cardsHtml === '') {
            $cardsHtml = '<div class="empty-state"><p>Belum ada genre di library.</p></div>';
        }

        $totalGenres = count($genres);
        $pageTitle = 'Genres';

        return $this->renderView($viewPath, $pageTitle, 'genres', [
            '{{page_heading}}' => $this->escape($pageTitle),
            '{{total_genres}}' => (string) $totalGenres,
            '{{genre_cards}}' => $cardsHtml,
        ]);
    }

    // Memeriksa ketersediaan data genre berdasarkan ID
    public function exists(int $id): bool
    {
        return $id > 0 && $this->model->getById($id) !== null;
    }

    // Menampilkan form tambah atau edit genre dengan data prefill
    public function renderForm(string $viewPath, ?int $id = null): string
    {
        $genre = $id !== null ? $this->model->getById($id) : null;
        $isEdit = $genre !== null;

        $formTitle = $isEdit ? 'Edit Genre' : 'Tambah Genre';
        $formAction = $isEdit
            ? 'index.php?entity=genres&action=update&id=' . (int) $genre['id']
            : 'index.php?entity=genres&action=save';

        return $this->renderView($viewPath, $formTitle, 'genres', [
            '{{form_title}}' => $this->escape($formTitle),
            '{{form_subtitle}}' => $this->escape(
                $isEdit ? 'Perbarui informasi genre musik.' : 'Tambahkan kategori genre baru ke library.'
            ),
            '{{form_action}}' => $this->escape($formAction),
            '{{name}}' => $isEdit ? $this->escape((string) $genre['name']) : '',
            '{{description}}' => $isEdit ? $this->escape((string) ($genre['description'] ?? '')) : '',
        ]);
    }

    // Memvalidasi input lalu menambahkan data genre baru
    public function addGenre(string $name, string $description): string
    {
        $name = trim($name);
        $description = trim($description);

        if ($name === '' || mb_strlen($name) > 100) {
            return 'invalid_input';
        }

        $this->model->create($name, $description);

        return 'created';
    }

    // Memvalidasi input lalu memperbarui data genre yang ada
    public function updateGenre(int $id, string $name, string $description): string
    {
        $name = trim($name);
        $description = trim($description);

        if ($id <= 0 || $name === '' || mb_strlen($name) > 100) {
            return 'invalid_input';
        }

        if ($this->model->getById($id) === null) {
            return 'not_found';
        }

        $this->model->update($id, $name, $description);

        return 'updated';
    }

    // Menghapus genre dengan proteksi constraint Foreign Key
    public function deleteGenre(int $id): string
    {
        if ($id <= 0 || $this->model->getById($id) === null) {
            return 'not_found';
        }

        try {
            $this->model->delete($id);

            return 'deleted';
        } catch (PDOException $e) {
            if ($this->isForeignKeyConstraintError($e)) {
                return 'fk_genre';
            }

            return 'db_error';
        }
    }
}
