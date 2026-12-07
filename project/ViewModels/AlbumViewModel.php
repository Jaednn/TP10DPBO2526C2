<?php

require_once __DIR__ . '/BaseViewModel.php';

// ViewModel untuk mengelola halaman daftar, detail, form, dan CRUD entitas Album
class AlbumViewModel extends BaseViewModel
{
    public function __construct(
        private AlbumModel $albumModel,
        private ArtistModel $artistModel,
        private TrackModel $trackModel
    ) {}

    // Menampilkan grid album dengan filter opsional berdasarkan artis
    public function renderList(string $viewPath, ?int $artistId = null): string
    {
        $selectedArtistId = ($artistId !== null && $artistId > 0) ? $artistId : null;
        $albums = $this->albumModel->getAll($selectedArtistId);
        $artists = $this->artistModel->getAll();

        $artistOptions = '';
        foreach ($artists as $artist) {
            $aId = (int) $artist['id'];
            $selected = $aId === $selectedArtistId ? ' selected' : '';
            $label = $this->escape((string) $artist['name']);
            $artistOptions .= "<option value=\"{$aId}\"{$selected}>{$label}</option>";
        }

        $cardsHtml = '';
        foreach ($albums as $album) {
            $id = (int) $album['id'];
            $rawTitle = (string) $album['title'];
            $escapedTitle = $this->escape($rawTitle);
            $artistName = $this->escape((string) $album['artist_name']);
            $releaseYear = (int) $album['release_year'];
            $trackCount = (int) $album['track_count'];

            $coverHtml = $this->renderArtwork(
                'albums',
                $album['cover_file'] ?? null,
                $rawTitle,
                'media-artwork-img'
            );

            $actionsHtml = "<a class=\"btn-chip\" href=\"index.php?entity=albums&action=edit&id={$id}\">Edit</a>
                <button type=\"button\" class=\"btn-chip btn-chip-danger\"
                    data-delete-trigger
                    data-delete-url=\"index.php?entity=albums&action=delete&id={$id}\"
                    data-delete-name=\"{$escapedTitle}\">Delete</button>";

            $cardsHtml .= $this->renderMediaCard(
                "index.php?entity=albums&action=detail&id={$id}",
                $coverHtml,
                $rawTitle,
                "{$artistName} &bull; {$releaseYear} &bull; {$trackCount} lagu",
                $actionsHtml
            );
        }

        if ($cardsHtml === '') {
            $cardsHtml = '<div class="empty-state"><p>Tidak ada album yang ditemukan.</p></div>';
        }

        $pageTitle = 'Albums';

        return $this->renderView($viewPath, $pageTitle, 'albums', [
            '{{page_heading}}' => $this->escape($pageTitle),
            '{{total_albums}}' => (string) count($albums),
            '{{artist_filter_options}}' => $artistOptions,
            '{{album_cards}}' => $cardsHtml,
        ]);
    }

    // Menampilkan halaman detail album beserta daftar lagu yang dapat diklik untuk membaca lirik
    public function renderDetail(string $viewPath, int $id): string
    {
        $album = $this->albumModel->getById($id);
        if ($album === null) {
            return '';
        }

        $rawTitle = (string) $album['title'];
        $artistId = (int) $album['artist_id'];
        $artistName = (string) $album['artist_name'];
        $releaseYear = (int) $album['release_year'];
        $tracks = $this->trackModel->getAll('', null, $id, null);

        $coverHtml = $this->renderArtwork(
            'albums',
            $album['cover_file'] ?? null,
            $rawTitle,
            'detail-artwork-img'
        );

        $albumLabel = "{$rawTitle} ({$releaseYear})";
        $genres = [];
        $rowsHtml = '';
        foreach ($tracks as $track) {
            $trackNum = (int) $track['track_number'];
            $trackTitle = $this->escape((string) $track['title']);
            $genreNameRaw = (string) $track['genre_name'];
            if ($genreNameRaw !== '' && !in_array($genreNameRaw, $genres, true)) {
                $genres[] = $genreNameRaw;
            }
            $genreName = $this->escape($genreNameRaw);
            $genreId = (int) $track['genre_id'];
            $duration = $this->escape((string) $track['duration']);
            $topRank = isset($track['top_rank']) ? (int) $track['top_rank'] : null;
            $topStar = $this->renderTopBadge($topRank);
            $lyricsAttrs = $this->buildLyricsTriggerAttrs($track, $albumLabel);
            $lyricsPayload = $this->renderLyricsPayload($track);

            $rowsHtml .= "<tr class=\"track-row-clickable\" {$lyricsAttrs}>
                <td class=\"col-num\">{$trackNum}</td>
                <td class=\"col-title\">
                    <span class=\"track-name\">{$trackTitle} {$topStar}</span>
                    {$lyricsPayload}
                </td>
                <td class=\"col-genre\">
                    <a class=\"genre-tag\" href=\"index.php?entity=tracks&action=list&genre_id={$genreId}\">{$genreName}</a>
                </td>
                <td class=\"col-duration\">{$duration}</td>
            </tr>";
        }

        if ($rowsHtml === '') {
            $rowsHtml = '<tr><td colspan="4" class="empty-cell">Belum ada lagu di dalam album ini.</td></tr>';
        }

        $genreLabel = $genres !== [] ? $this->escape(implode(', ', $genres)) : 'Musik';

        return $this->renderView($viewPath, $rawTitle, 'albums', [
            '{{album_cover}}' => $coverHtml,
            '{{album_title}}' => $this->escape($rawTitle),
            '{{artist_id}}' => (string) $artistId,
            '{{artist_name}}' => $this->escape($artistName),
            '{{album_meta}}' => "{$genreLabel} &bull; {$releaseYear} &bull; " . count($tracks) . ' lagu',
            '{{track_rows}}' => $rowsHtml,
        ]);
    }

    // Memeriksa ketersediaan data album berdasarkan ID
    public function exists(int $id): bool
    {
        return $id > 0 && $this->albumModel->getById($id) !== null;
    }

    // Menampilkan form tambah atau edit album beserta pilihan dropdown artis
    public function renderForm(string $viewPath, ?int $id = null): string
    {
        $album = $id !== null ? $this->albumModel->getById($id) : null;
        $isEdit = $album !== null;
        $selectedArtistId = $isEdit ? (int) $album['artist_id'] : null;

        $artistOptions = '';
        foreach ($this->artistModel->getAll() as $artist) {
            $artistId = (int) $artist['id'];
            $selected = $artistId === $selectedArtistId ? ' selected' : '';
            $label = $this->escape((string) $artist['name']);
            $artistOptions .= "<option value=\"{$artistId}\"{$selected}>{$label}</option>";
        }

        $formTitle = $isEdit ? 'Edit Album' : 'Tambah Album';
        $formAction = $isEdit
            ? 'index.php?entity=albums&action=update&id=' . (int) $album['id']
            : 'index.php?entity=albums&action=save';

        return $this->renderView($viewPath, $formTitle, 'albums', [
            '{{form_title}}' => $this->escape($formTitle),
            '{{form_subtitle}}' => $this->escape(
                $isEdit
                    ? 'Perbarui detail album, artis pemilik, dan cover file pada assets/images/albums/.'
                    : 'Tambahkan album baru ke dalam library.'
            ),
            '{{form_action}}' => $this->escape($formAction),
            '{{title}}' => $isEdit ? $this->escape((string) $album['title']) : '',
            '{{release_year}}' => $isEdit ? $this->escape((string) $album['release_year']) : date('Y'),
            '{{cover_file}}' => $isEdit ? $this->escape((string) ($album['cover_file'] ?? '')) : '',
            '{{artist_options}}' => $artistOptions,
        ]);
    }

    // Memvalidasi input lalu menambahkan album baru ke database
    public function addAlbum(string $title, int $releaseYear, string $coverFile, int $artistId): string
    {
        $title = trim($title);
        $coverFile = $this->sanitizeFilename($coverFile);

        if (!$this->isValidAlbumInput($title, $releaseYear, $artistId)) {
            return 'invalid_input';
        }

        $this->albumModel->create($title, $releaseYear, $coverFile, $artistId);

        return 'created';
    }

    // Memvalidasi input lalu memperbarui data album yang ada
    public function updateAlbum(
        int $id,
        string $title,
        int $releaseYear,
        string $coverFile,
        int $artistId
    ): string {
        $title = trim($title);
        $coverFile = $this->sanitizeFilename($coverFile);

        if ($id <= 0 || !$this->isValidAlbumInput($title, $releaseYear, $artistId)) {
            return 'invalid_input';
        }

        if ($this->albumModel->getById($id) === null) {
            return 'not_found';
        }

        $this->albumModel->update($id, $title, $releaseYear, $coverFile, $artistId);

        return 'updated';
    }

    // Menghapus album dengan penanganan aman constraint Foreign Key
    public function deleteAlbum(int $id): string
    {
        if ($id <= 0 || $this->albumModel->getById($id) === null) {
            return 'not_found';
        }

        try {
            $this->albumModel->delete($id);

            return 'deleted';
        } catch (PDOException $e) {
            if ($this->isForeignKeyConstraintError($e)) {
                return 'fk_album';
            }

            return 'db_error';
        }
    }

    // Memvalidasi judul, tahun rilis, dan keberadaan artis pemilik album
    private function isValidAlbumInput(string $title, int $releaseYear, int $artistId): bool
    {
        return $title !== ''
            && mb_strlen($title) <= 150
            && $releaseYear >= 1900
            && $releaseYear <= 2100
            && $artistId > 0
            && $this->artistModel->getById($artistId) !== null;
    }
}
