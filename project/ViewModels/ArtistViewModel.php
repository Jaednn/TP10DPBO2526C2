<?php

require_once __DIR__ . '/BaseViewModel.php';

// ViewModel untuk mengelola halaman daftar, detail, form, dan CRUD entitas Artist
class ArtistViewModel extends BaseViewModel
{
    public function __construct(
        private ArtistModel $model,
        private AlbumModel $albumModel,
        private TrackModel $trackModel
    ) {}

    // Menampilkan daftar artis dalam format card persegi bergaya Apple Music
    public function renderList(string $viewPath): string
    {
        $artists = $this->model->getAll();
        $cardsHtml = '';

        foreach ($artists as $artist) {
            $id = (int) $artist['id'];
            $rawName = (string) $artist['name'];
            $escapedName = $this->escape($rawName);
            $albumCount = (int) $artist['album_count'];
            $trackCount = (int) $artist['track_count'];

            $artworkHtml = $this->renderArtwork(
                'artists',
                $artist['image_file'] ?? null,
                $rawName,
                'media-artwork-img'
            );

            $actionsHtml = "<a class=\"btn-chip\" href=\"index.php?entity=artists&action=edit&id={$id}\">Edit</a>
                <button type=\"button\" class=\"btn-chip btn-chip-danger\"
                    data-delete-trigger
                    data-delete-url=\"index.php?entity=artists&action=delete&id={$id}\"
                    data-delete-name=\"{$escapedName}\">Delete</button>";

            $cardsHtml .= $this->renderMediaCard(
                "index.php?entity=artists&action=detail&id={$id}",
                $artworkHtml,
                $rawName,
                "{$albumCount} album &bull; {$trackCount} lagu",
                $actionsHtml
            );
        }

        if ($cardsHtml === '') {
            $cardsHtml = '<div class="empty-state"><p>Belum ada artis di library.</p></div>';
        }

        $pageTitle = 'Artists';

        return $this->renderView($viewPath, $pageTitle, 'artists', [
            '{{page_heading}}' => $this->escape($pageTitle),
            '{{total_artists}}' => (string) count($artists),
            '{{artist_cards}}' => $cardsHtml,
        ]);
    }

    // Menampilkan halaman detail artis beserta Latest Release, Top Songs, dan daftar album
    public function renderDetail(string $viewPath, int $id): string
    {
        $artist = $this->model->getById($id);
        if ($artist === null) {
            return '';
        }

        $rawName = (string) $artist['name'];
        $country = $this->escape((string) $artist['country']);
        $debutYear = (int) $artist['debut_year'];
        $albumCount = (int) ($artist['album_count'] ?? 0);
        $trackCount = (int) ($artist['track_count'] ?? 0);
        $bio = trim((string) ($artist['bio'] ?? ''));
        $escapedBio = $bio !== '' ? $this->escape($bio) : 'Biografi artis belum tersedia.';

        $heroBackdropHtml = $this->renderBlurredBackdrop(
            'artists',
            $artist['image_file'] ?? null,
            $rawName
        );
        $artistAvatarHtml = $this->renderArtwork(
            'artists',
            $artist['image_file'] ?? null,
            $rawName,
            'hero-circle-img'
        );

        // Mengambil 1 album rilisan terbaru untuk section Latest Release
        $latestAlbum = $this->albumModel->getLatestByArtist($id);
        if ($latestAlbum !== null) {
            $latestId = (int) $latestAlbum['id'];
            $latestTitle = (string) $latestAlbum['title'];
            $latestYear = (int) $latestAlbum['release_year'];
            $latestTracks = (int) $latestAlbum['track_count'];
            $latestCover = $this->renderArtwork(
                'albums',
                $latestAlbum['cover_file'] ?? null,
                $latestTitle,
                'media-artwork-img'
            );
            $latestHtml = $this->renderMediaCard(
                "index.php?entity=albums&action=detail&id={$latestId}",
                $latestCover,
                $latestTitle,
                "{$latestYear} &bull; {$latestTracks} lagu"
            );
        } else {
            $latestHtml = '<p class="muted-empty">Belum ada rilisan album.</p>';
        }

        // Mengambil maksimal 5 Top Songs milik artis dan merakit item klik lirik
        $topTracks = $this->trackModel->getTopTracksByArtist($id, 5);
        $topSongsHtml = '';
        foreach ($topTracks as $track) {
            $rank = (int) $track['top_rank'];
            $trackTitle = $this->escape((string) $track['title']);
            $albumId = (int) $track['album_id'];
            $rawAlbumTitle = (string) $track['album_title'];
            $albumTitle = $this->escape($rawAlbumTitle);
            $releaseYear = (int) $track['release_year'];
            $thumbHtml = $this->renderArtwork(
                'albums',
                $track['cover_file'] ?? null,
                $rawAlbumTitle,
                'track-thumb'
            );
            $topStar = $this->renderTopBadge($rank);
            $duration = $this->escape((string) $track['duration']);
            $lyricsAttrs = $this->buildLyricsTriggerAttrs($track, "{$rawAlbumTitle} ({$releaseYear})");
            $lyricsPayload = $this->renderLyricsPayload($track);

            $topSongsHtml .= "<div class=\"top-song-item track-row-clickable\" {$lyricsAttrs}>
                <span class=\"top-song-rank\">{$rank}</span>
                {$thumbHtml}
                <div class=\"top-song-info\">
                    <div class=\"top-song-title\">{$trackTitle} {$topStar}</div>
                    <div class=\"top-song-sub\">
                        <a href=\"index.php?entity=albums&action=detail&id={$albumId}\">{$albumTitle}</a> &bull; {$releaseYear}
                    </div>
                </div>
                <span class=\"top-song-duration\">{$duration}</span>
                {$lyricsPayload}
            </div>";
        }
        if ($topSongsHtml === '') {
            $topSongsHtml = '<p class="muted-empty">Belum ada Top Songs untuk artis ini.</p>';
        }

        // Mengambil seluruh daftar album milik artis
        $albums = $this->albumModel->getAll($id);
        $albumCardsHtml = '';
        foreach ($albums as $album) {
            $albumId = (int) $album['id'];
            $albumTitle = (string) $album['title'];
            $releaseYear = (int) $album['release_year'];
            $albTrackCount = (int) $album['track_count'];
            $coverHtml = $this->renderArtwork(
                'albums',
                $album['cover_file'] ?? null,
                $albumTitle,
                'media-artwork-img'
            );

            $albumCardsHtml .= $this->renderMediaCard(
                "index.php?entity=albums&action=detail&id={$albumId}",
                $coverHtml,
                $albumTitle,
                "{$releaseYear} &bull; {$albTrackCount} lagu"
            );
        }

        if ($albumCardsHtml === '') {
            $albumCardsHtml = '<div class="empty-state"><p>Artis ini belum memiliki album di katalog.</p></div>';
        }

        return $this->renderView($viewPath, $rawName, 'artists', [
            '{{hero_backdrop}}' => $heroBackdropHtml,
            '{{artist_avatar}}' => $artistAvatarHtml,
            '{{artist_name}}' => $this->escape($rawName),
            '{{artist_meta}}' => "{$country} &bull; Debut {$debutYear} &bull; {$albumCount} album &bull; {$trackCount} lagu",
            '{{artist_bio}}' => $escapedBio,
            '{{latest_release}}' => $latestHtml,
            '{{top_songs}}' => $topSongsHtml,
            '{{album_cards}}' => $albumCardsHtml,
        ]);
    }

    // Memeriksa ketersediaan data artis berdasarkan ID
    public function exists(int $id): bool
    {
        return $id > 0 && $this->model->getById($id) !== null;
    }

    // Menampilkan form tambah atau edit artis dengan data prefill
    public function renderForm(string $viewPath, ?int $id = null): string
    {
        $artist = $id !== null ? $this->model->getById($id) : null;
        $isEdit = $artist !== null;

        $formTitle = $isEdit ? 'Edit Artist' : 'Tambah Artist';
        $formAction = $isEdit
            ? 'index.php?entity=artists&action=update&id=' . (int) $artist['id']
            : 'index.php?entity=artists&action=save';

        return $this->renderView($viewPath, $formTitle, 'artists', [
            '{{form_title}}' => $this->escape($formTitle),
            '{{form_subtitle}}' => $this->escape(
                $isEdit
                    ? 'Perbarui profil artis dan nama file foto pada assets/images/artists/.'
                    : 'Tambahkan artis baru ke dalam library musik.'
            ),
            '{{form_action}}' => $this->escape($formAction),
            '{{name}}' => $isEdit ? $this->escape((string) $artist['name']) : '',
            '{{country}}' => $isEdit ? $this->escape((string) $artist['country']) : 'Indonesia',
            '{{debut_year}}' => $isEdit ? $this->escape((string) $artist['debut_year']) : date('Y'),
            '{{image_file}}' => $isEdit ? $this->escape((string) ($artist['image_file'] ?? '')) : '',
            '{{bio}}' => $isEdit ? $this->escape((string) ($artist['bio'] ?? '')) : '',
        ]);
    }

    // Memvalidasi input lalu menambahkan artis baru ke database
    public function addArtist(
        string $name,
        string $country,
        int $debutYear,
        string $bio,
        string $imageFile
    ): string {
        $name = trim($name);
        $country = trim($country);
        $bio = trim($bio);
        $imageFile = $this->sanitizeFilename($imageFile);

        if (!$this->isValidArtistInput($name, $country, $debutYear)) {
            return 'invalid_input';
        }

        $this->model->create($name, $country, $debutYear, $bio, $imageFile);

        return 'created';
    }

    // Memvalidasi input lalu memperbarui profil artis yang ada
    public function updateArtist(
        int $id,
        string $name,
        string $country,
        int $debutYear,
        string $bio,
        string $imageFile
    ): string {
        $name = trim($name);
        $country = trim($country);
        $bio = trim($bio);
        $imageFile = $this->sanitizeFilename($imageFile);

        if ($id <= 0 || !$this->isValidArtistInput($name, $country, $debutYear)) {
            return 'invalid_input';
        }

        if ($this->model->getById($id) === null) {
            return 'not_found';
        }

        $this->model->update($id, $name, $country, $debutYear, $bio, $imageFile);

        return 'updated';
    }

    // Menghapus artis dengan penanganan aman constraint Foreign Key
    public function deleteArtist(int $id): string
    {
        if ($id <= 0 || $this->model->getById($id) === null) {
            return 'not_found';
        }

        try {
            $this->model->delete($id);

            return 'deleted';
        } catch (PDOException $e) {
            if ($this->isForeignKeyConstraintError($e)) {
                return 'fk_artist';
            }

            return 'db_error';
        }
    }

    // Memvalidasi kelengkapan nama, negara asal, dan rentang tahun debut artis
    private function isValidArtistInput(string $name, string $country, int $debutYear): bool
    {
        return $name !== ''
            && mb_strlen($name) <= 150
            && $country !== ''
            && mb_strlen($country) <= 100
            && $debutYear >= 1900
            && $debutYear <= 2100;
    }
}
