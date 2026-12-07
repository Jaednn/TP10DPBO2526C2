<?php

// Base ViewModel untuk data binding HTML murni, sanitasi XSS, rendering artwork, dan flash banner
abstract class BaseViewModel
{
    private const FLASH_MESSAGES = [
        'created' => ['type' => 'success', 'text' => 'Data berhasil ditambahkan ke library.'],
        'updated' => ['type' => 'success', 'text' => 'Perubahan data berhasil disimpan.'],
        'deleted' => ['type' => 'success', 'text' => 'Data berhasil dihapus dari library.'],
        'fk_artist' => [
            'type' => 'error',
            'text' => 'Artis tidak dapat dihapus karena masih memiliki album terkait (ON DELETE RESTRICT). Hapus album terkait terlebih dahulu.',
        ],
        'fk_album' => [
            'type' => 'error',
            'text' => 'Album tidak dapat dihapus karena masih memiliki lagu terkait (ON DELETE RESTRICT). Hapus lagu di album ini terlebih dahulu.',
        ],
        'fk_genre' => [
            'type' => 'error',
            'text' => 'Genre tidak dapat dihapus karena masih digunakan oleh lagu di library (ON DELETE RESTRICT). Ubah genre lagu terkait terlebih dahulu.',
        ],
        'invalid_input' => [
            'type' => 'error',
            'text' => 'Input tidak valid. Pastikan seluruh kolom wajib terisi dengan format yang benar.',
        ],
        'not_found' => [
            'type' => 'error',
            'text' => 'Data yang diminta tidak ditemukan di database.',
        ],
        'db_error' => [
            'type' => 'error',
            'text' => 'Terjadi kesalahan saat memproses permintaan database.',
        ],
    ];

    protected array $libraryCounts = [
        'tracks' => 0,
        'albums' => 0,
        'artists' => 0,
        'genres' => 0,
    ];

    protected string $flashCode = '';

    // Mengatur jumlah koleksi pada menu Library di sidebar
    public function setLibraryCounts(array $counts): void
    {
        foreach ($this->libraryCounts as $key => $default) {
            $this->libraryCounts[$key] = (int) ($counts[$key] ?? $default);
        }
    }

    // Mengatur kode pesan status atau error yang akan ditampilkan di banner
    public function setFlashCode(string $code): void
    {
        $this->flashCode = trim($code);
    }

    // Memuat template HTML murni dan melakukan data binding placeholder ke layout utama
    protected function renderView(
        string $viewPath,
        string $pageTitle,
        string $activeEntity,
        array $bindings
    ): string {
        $template = (string) file_get_contents($viewPath);
        $content = str_replace(array_keys($bindings), array_values($bindings), $template);

        $layoutPath = dirname($viewPath) . '/layout.html';
        $layoutTemplate = (string) file_get_contents($layoutPath);

        $layoutBindings = [
            '{{page_title}}' => $this->escape($pageTitle),
            '{{nav_home_active}}' => $activeEntity === 'home' ? 'active' : '',
            '{{nav_tracks_active}}' => $activeEntity === 'tracks' ? 'active' : '',
            '{{nav_albums_active}}' => $activeEntity === 'albums' ? 'active' : '',
            '{{nav_artists_active}}' => $activeEntity === 'artists' ? 'active' : '',
            '{{nav_genres_active}}' => $activeEntity === 'genres' ? 'active' : '',
            '{{count_tracks}}' => (string) $this->libraryCounts['tracks'],
            '{{count_albums}}' => (string) $this->libraryCounts['albums'],
            '{{count_artists}}' => (string) $this->libraryCounts['artists'],
            '{{count_genres}}' => (string) $this->libraryCounts['genres'],
            '{{flash_banner}}' => $this->buildFlashBannerHtml(),
            '{{content}}' => $content,
        ];

        return str_replace(
            array_keys($layoutBindings),
            array_values($layoutBindings),
            $layoutTemplate
        );
    }

    // Melakukan sanitasi string agar aman dari serangan XSS
    protected function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }

    // Membersihkan nama file aset untuk mencegah path traversal
    protected function sanitizeFilename(?string $filename): string
    {
        if ($filename === null) {
            return '';
        }

        $base = basename(trim($filename));
        if ($base === '' || $base === '.' || $base === '..') {
            return '';
        }

        return preg_replace('/[^A-Za-z0-9._-]/', '_', $base) ?? '';
    }

    // Menampilkan gambar aset jika file tersedia atau fallback gradient inisial
    protected function renderArtwork(
        string $folder,
        ?string $filename,
        string $label,
        string $extraClass = ''
    ): string {
        $safeFile = $this->sanitizeFilename($filename);
        $diskPath = dirname(__DIR__) . '/assets/images/' . $folder . '/' . $safeFile;
        $escapedLabel = $this->escape($label);
        $escapedClass = $this->escape(trim($extraClass));

        if ($safeFile !== '' && is_file($diskPath)) {
            $src = $this->escape("assets/images/{$folder}/{$safeFile}");

            return "<img src=\"{$src}\" alt=\"{$escapedLabel}\" class=\"artwork-img {$escapedClass}\" loading=\"lazy\">";
        }

        $initials = $this->escape($this->extractInitials($label));
        $paletteIndex = abs(crc32($label)) % 8;

        return "<div class=\"artwork-placeholder grad-{$paletteIndex} {$escapedClass}\" role=\"img\" aria-label=\"{$escapedLabel}\"><span>{$initials}</span></div>";
    }

    // Merender layer ambient blur hero dari foto artis atau gradient fallback
    protected function renderBlurredBackdrop(string $folder, ?string $filename, string $label): string
    {
        $safeFile = $this->sanitizeFilename($filename);
        $diskPath = dirname(__DIR__) . '/assets/images/' . $folder . '/' . $safeFile;

        if ($safeFile !== '' && is_file($diskPath)) {
            $url = $this->escape("assets/images/{$folder}/{$safeFile}");

            return "<div class=\"hero-blur-media\" style=\"background-image: url('{$url}');\"></div>";
        }

        $paletteIndex = abs(crc32($label)) % 8;

        return "<div class=\"hero-blur-media hero-blur-fallback grad-{$paletteIndex}\"></div>";
    }

    // Merakit indikator bintang untuk lagu berperingkat top_rank
    protected function renderTopBadge(?int $topRank): string
    {
        if ($topRank === null || $topRank < 1 || $topRank > 5) {
            return '';
        }

        return "<span class=\"top-star\" title=\"Top #{$topRank}\" aria-label=\"Top #{$topRank}\">&#9733;</span>";
    }

    // Merakit card media persegi rounded ala Apple Music secara seragam
    protected function renderMediaCard(
        string $href,
        string $artworkHtml,
        string $title,
        string $subtitleHtml,
        string $actionsHtml = ''
    ): string {
        $escapedHref = $this->escape($href);
        $escapedTitle = $this->escape($title);

        $footerHtml = $actionsHtml !== ''
            ? "<div class=\"media-card-actions\">{$actionsHtml}</div>"
            : '';

        return "<article class=\"media-card\">
            <a class=\"media-artwork-wrap\" href=\"{$escapedHref}\" title=\"{$escapedTitle}\">
                {$artworkHtml}
            </a>
            <div class=\"media-card-meta\">
                <h3 class=\"media-card-title\"><a href=\"{$escapedHref}\">{$escapedTitle}</a></h3>
                <p class=\"media-card-subtitle\">{$subtitleHtml}</p>
            </div>
            {$footerHtml}
        </article>";
    }

    // Merakit atribut data-* pemicu modal lirik untuk ditempelkan pada baris lagu
    protected function buildLyricsTriggerAttrs(array $track, string $albumLabel): string
    {
        $id = (int) $track['id'];
        $title = $this->escape((string) $track['title']);
        $artist = $this->escape((string) $track['artist_name']);
        $duration = $this->escape((string) $track['duration']);
        $escapedAlbum = $this->escape($albumLabel);

        return "data-lyrics-trigger
            data-lyrics-target=\"lyrics-payload-{$id}\"
            data-track-title=\"{$title}\"
            data-track-artist=\"{$artist}\"
            data-track-album=\"{$escapedAlbum}\"
            data-track-duration=\"{$duration}\"
            data-track-edit=\"index.php?entity=tracks&action=edit&id={$id}\"
            tabindex=\"0\"
            title=\"Klik lagu untuk melihat lirik\"";
    }

    // Merakit elemen payload lirik tersembunyi yang sudah disanitasi
    protected function renderLyricsPayload(array $track): string
    {
        $id = (int) $track['id'];
        $rawLyrics = trim((string) ($track['lyrics'] ?? ''));
        $displayLyrics = $rawLyrics !== ''
            ? $rawLyrics
            : 'Lirik belum tersedia di database. Silakan lengkapi melalui menu Edit Track.';
        $escapedLyrics = $this->escape($displayLyrics);

        return "<div id=\"lyrics-payload-{$id}\" class=\"lyrics-payload\" hidden>{$escapedLyrics}</div>";
    }

    // Mengambil maksimal 2 huruf inisial dari nama artis atau judul album
    protected function extractInitials(string $text): string
    {
        $words = preg_split('/\s+/', trim($text)) ?: [];
        $initials = '';

        foreach ($words as $word) {
            $cleaned = preg_replace('/[^A-Za-z0-9]/', '', $word) ?? '';
            if ($cleaned !== '') {
                $initials .= strtoupper(substr($cleaned, 0, 1));
            }
            if (strlen($initials) >= 2) {
                break;
            }
        }

        return $initials !== '' ? $initials : 'M';
    }

    // Mendeteksi error constraint Foreign Key saat menghapus data induk
    protected function isForeignKeyConstraintError(PDOException $e): bool
    {
        return (string) $e->getCode() === '23000' || (int) ($e->errorInfo[1] ?? 0) === 1451;
    }

    // Merakit HTML banner notifikasi berdasarkan kode flash yang aktif
    private function buildFlashBannerHtml(): string
    {
        if ($this->flashCode === '' || !isset(self::FLASH_MESSAGES[$this->flashCode])) {
            return '';
        }

        $flash = self::FLASH_MESSAGES[$this->flashCode];
        $type = $this->escape($flash['type']);
        $text = $this->escape($flash['text']);
        $badge = $type === 'success' ? 'Berhasil' : 'Perhatian';

        return "<div class=\"flash-banner flash-{$type}\" role=\"alert\" data-flash-banner>
            <div class=\"flash-content\">
                <span class=\"flash-badge\">{$badge}</span>
                <span>{$text}</span>
            </div>
            <button type=\"button\" class=\"flash-close\" aria-label=\"Tutup pesan\" data-flash-close>&times;</button>
        </div>";
    }
}
