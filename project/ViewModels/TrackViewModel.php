<?php

require_once __DIR__ . '/BaseViewModel.php';

// ViewModel untuk mengelola daftar lagu, filter, form CRUD, dan peringkat Top Song
class TrackViewModel extends BaseViewModel
{
    public function __construct(
        private TrackModel $trackModel,
        private AlbumModel $albumModel,
        private ArtistModel $artistModel,
        private GenreModel $genreModel
    ) {}

    // Menampilkan daftar lagu beserta filter pencarian, artis, album, dan genre
    public function renderList(
        string $viewPath,
        string $search = '',
        ?int $artistId = null,
        ?int $albumId = null,
        ?int $genreId = null
    ): string {
        $search = trim($search);
        $selectedArtistId = ($artistId !== null && $artistId > 0) ? $artistId : null;
        $selectedAlbumId = ($albumId !== null && $albumId > 0) ? $albumId : null;
        $selectedGenreId = ($genreId !== null && $genreId > 0) ? $genreId : null;

        $tracks = $this->trackModel->getAll($search, $selectedArtistId, $selectedAlbumId, $selectedGenreId);
        $rowsHtml = '';

        foreach ($tracks as $track) {
            $id = (int) $track['id'];
            $trackNumber = (int) $track['track_number'];
            $rawTitle = (string) $track['title'];
            $title = $this->escape($rawTitle);
            $rawArtist = (string) $track['artist_name'];
            $artistName = $this->escape($rawArtist);
            $rawAlbum = (string) $track['album_title'];
            $albumTitle = $this->escape($rawAlbum);
            $releaseYear = (int) $track['release_year'];
            $genreName = $this->escape((string) $track['genre_name']);
            $duration = $this->escape((string) $track['duration']);
            $trackArtistId = (int) $track['artist_id'];
            $trackAlbumId = (int) $track['album_id'];
            $trackGenreId = (int) $track['genre_id'];
            $topRank = isset($track['top_rank']) ? (int) $track['top_rank'] : null;
            $topStar = $this->renderTopBadge($topRank);

            $coverThumbHtml = $this->renderArtwork(
                'albums',
                $track['cover_file'] ?? null,
                $rawAlbum,
                'track-thumb'
            );
            $lyricsAttrs = $this->buildLyricsTriggerAttrs($track, "{$rawAlbum} ({$releaseYear})");
            $lyricsPayload = $this->renderLyricsPayload($track);

            $rowsHtml .= "<tr class=\"track-row-clickable\" {$lyricsAttrs}>
                <td class=\"col-num\">{$trackNumber}</td>
                <td class=\"col-title\">
                    <div class=\"track-cell\">
                        {$coverThumbHtml}
                        <div class=\"track-info\">
                            <div class=\"track-name\">{$title} {$topStar}</div>
                            <div class=\"track-artist\">
                                <a href=\"index.php?entity=artists&action=detail&id={$trackArtistId}\">{$artistName}</a>
                            </div>
                        </div>
                    </div>
                    {$lyricsPayload}
                </td>
                <td class=\"col-album\">
                    <a class=\"subtle-link\" href=\"index.php?entity=albums&action=detail&id={$trackAlbumId}\">{$albumTitle}</a>
                    <span class=\"album-year\">({$releaseYear})</span>
                </td>
                <td class=\"col-genre\">
                    <a class=\"genre-tag\" href=\"index.php?entity=tracks&action=list&genre_id={$trackGenreId}\">{$genreName}</a>
                </td>
                <td class=\"col-duration\">{$duration}</td>
                <td class=\"col-actions\">
                    <div class=\"row-actions\">
                        <a class=\"btn-chip\" href=\"index.php?entity=tracks&action=edit&id={$id}\">Edit</a>
                        <button type=\"button\" class=\"btn-chip btn-chip-danger\"
                            data-delete-trigger
                            data-delete-url=\"index.php?entity=tracks&action=delete&id={$id}\"
                            data-delete-name=\"{$title}\">Delete</button>
                    </div>
                </td>
            </tr>";
        }

        if ($rowsHtml === '') {
            $rowsHtml = '<tr><td colspan="6" class="empty-cell">Tidak ada lagu yang sesuai dengan filter saat ini.</td></tr>';
        }

        $artistOptions = $this->buildSelectOptions(
            $this->artistModel->getAll(),
            'id',
            'name',
            $selectedArtistId
        );
        $albumOptions = $this->buildAlbumOptions($this->albumModel->getAll(), $selectedAlbumId);
        $genreOptions = $this->buildSelectOptions(
            $this->genreModel->getAll(),
            'id',
            'name',
            $selectedGenreId
        );

        $pageTitle = 'Songs';

        return $this->renderView($viewPath, $pageTitle, 'tracks', [
            '{{page_heading}}' => $this->escape($pageTitle),
            '{{total_tracks_shown}}' => (string) count($tracks),
            '{{search_query}}' => $this->escape($search),
            '{{artist_filter_options}}' => $artistOptions,
            '{{album_filter_options}}' => $albumOptions,
            '{{genre_filter_options}}' => $genreOptions,
            '{{track_rows}}' => $rowsHtml,
        ]);
    }

    // Memeriksa ketersediaan data lagu berdasarkan ID
    public function exists(int $id): bool
    {
        return $id > 0 && $this->trackModel->getById($id) !== null;
    }

    // Menampilkan form tambah atau edit lagu beserta dropdown album, genre, dan top_rank
    public function renderForm(string $viewPath, ?int $id = null): string
    {
        $track = $id !== null ? $this->trackModel->getById($id) : null;
        $isEdit = $track !== null;

        $selectedAlbumId = $isEdit ? (int) $track['album_id'] : null;
        $selectedGenreId = $isEdit ? (int) $track['genre_id'] : null;
        $selectedTopRank = ($isEdit && $track['top_rank'] !== null) ? (int) $track['top_rank'] : null;

        $albumOptions = $this->buildAlbumOptions($this->albumModel->getAll(), $selectedAlbumId);
        $genreOptions = $this->buildSelectOptions(
            $this->genreModel->getAll(),
            'id',
            'name',
            $selectedGenreId
        );
        $topRankOptions = $this->buildTopRankOptions($selectedTopRank);

        $formTitle = $isEdit ? 'Edit Track' : 'Tambah Track';
        $formAction = $isEdit
            ? 'index.php?entity=tracks&action=update&id=' . (int) $track['id']
            : 'index.php?entity=tracks&action=save';

        return $this->renderView($viewPath, $formTitle, 'tracks', [
            '{{form_title}}' => $this->escape($formTitle),
            '{{form_subtitle}}' => $this->escape(
                $isEdit
                    ? 'Perbarui metadata lagu, relasi album/genre, peringkat Top Song, serta lirik di database.'
                    : 'Tambahkan lagu baru beserta liriknya ke dalam catalog.'
            ),
            '{{form_action}}' => $this->escape($formAction),
            '{{title}}' => $isEdit ? $this->escape((string) $track['title']) : '',
            '{{track_number}}' => $isEdit ? $this->escape((string) $track['track_number']) : '1',
            '{{duration}}' => $isEdit ? $this->escape((string) $track['duration']) : '03:30',
            '{{album_options}}' => $albumOptions,
            '{{genre_options}}' => $genreOptions,
            '{{top_rank_options}}' => $topRankOptions,
            '{{lyrics}}' => $isEdit ? $this->escape((string) ($track['lyrics'] ?? '')) : '',
        ]);
    }

    // Memvalidasi input lalu menambahkan lagu baru ke database
    public function addTrack(
        string $title,
        int $trackNumber,
        string $duration,
        string $lyrics,
        int $albumId,
        int $genreId,
        ?int $topRank = null
    ): string {
        $title = trim($title);
        $duration = $this->normalizeDuration($duration);
        $lyrics = trim($lyrics);

        if (!$this->isValidTrackInput($title, $trackNumber, $duration, $albumId, $genreId, $topRank)) {
            return 'invalid_input';
        }

        $this->trackModel->create($title, $trackNumber, $duration, $lyrics, $albumId, $genreId, $topRank);

        return 'created';
    }

    // Memvalidasi input lalu memperbarui data lagu yang ada
    public function updateTrack(
        int $id,
        string $title,
        int $trackNumber,
        string $duration,
        string $lyrics,
        int $albumId,
        int $genreId,
        ?int $topRank = null
    ): string {
        $title = trim($title);
        $duration = $this->normalizeDuration($duration);
        $lyrics = trim($lyrics);

        if ($id <= 0 || !$this->isValidTrackInput($title, $trackNumber, $duration, $albumId, $genreId, $topRank)) {
            return 'invalid_input';
        }

        if ($this->trackModel->getById($id) === null) {
            return 'not_found';
        }

        $this->trackModel->update($id, $title, $trackNumber, $duration, $lyrics, $albumId, $genreId, $topRank);

        return 'updated';
    }

    // Menghapus lagu berdasarkan ID dari database
    public function deleteTrack(int $id): string
    {
        if ($id <= 0 || $this->trackModel->getById($id) === null) {
            return 'not_found';
        }

        try {
            $this->trackModel->delete($id);

            return 'deleted';
        } catch (PDOException) {
            return 'db_error';
        }
    }

    // Menyusun tag <option> dinamis untuk dropdown filter dan relasi FK
    private function buildSelectOptions(
        array $items,
        string $valueKey,
        string $labelKey,
        ?int $selectedId
    ): string {
        $options = '';

        foreach ($items as $item) {
            $itemId = (int) $item[$valueKey];
            $selected = $itemId === $selectedId ? ' selected' : '';
            $label = $this->escape((string) $item[$labelKey]);
            $options .= "<option value=\"{$itemId}\"{$selected}>{$label}</option>";
        }

        return $options;
    }

    // Menyusun tag <option> album beserta nama artis dan tahun rilis
    private function buildAlbumOptions(array $albums, ?int $selectedAlbumId): string
    {
        $options = '';

        foreach ($albums as $album) {
            $albumId = (int) $album['id'];
            $selected = $albumId === $selectedAlbumId ? ' selected' : '';
            $label = $this->escape(
                (string) $album['title'] . ' — ' . (string) $album['artist_name'] . ' (' . (int) $album['release_year'] . ')'
            );
            $options .= "<option value=\"{$albumId}\"{$selected}>{$label}</option>";
        }

        return $options;
    }

    // Menyusun pilihan peringkat Top Song (#1 sampai #5) untuk form Track
    private function buildTopRankOptions(?int $selectedTopRank): string
    {
        $noneSelected = $selectedTopRank === null ? ' selected' : '';
        $options = "<option value=\"\"{$noneSelected}>Bukan Top Song</option>";

        for ($rank = 1; $rank <= 5; $rank++) {
            $selected = $rank === $selectedTopRank ? ' selected' : '';
            $options .= "<option value=\"{$rank}\"{$selected}>Top #{$rank}</option>";
        }

        return $options;
    }

    // Memastikan format durasi MM:SS valid dan menormalkan menjadi dua digit menit
    private function normalizeDuration(string $duration): string
    {
        $duration = trim($duration);
        if (!preg_match('/^(\d{1,2}):([0-5]\d)$/', $duration, $matches)) {
            return '';
        }

        return str_pad($matches[1], 2, '0', STR_PAD_LEFT) . ':' . $matches[2];
    }

    // Memvalidasi seluruh input track dan memastikan relasi album serta genre valid
    private function isValidTrackInput(
        string $title,
        int $trackNumber,
        string $duration,
        int $albumId,
        int $genreId,
        ?int $topRank
    ): bool {
        $validRank = $topRank === null || ($topRank >= 1 && $topRank <= 5);

        return $title !== ''
            && mb_strlen($title) <= 150
            && $trackNumber >= 1
            && $duration !== ''
            && $albumId > 0
            && $genreId > 0
            && $validRank
            && $this->albumModel->getById($albumId) !== null
            && $this->genreModel->getById($genreId) !== null;
    }
}
