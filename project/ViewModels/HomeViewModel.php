<?php

require_once __DIR__ . '/BaseViewModel.php';

// ViewModel untuk halaman Beranda showcase artis tanpa aksi CRUD
class HomeViewModel extends BaseViewModel
{
    public function __construct(private ArtistModel $artistModel) {}

    // Menampilkan daftar card artis unggulan yang mengarah ke halaman Detail Artis
    public function renderHome(string $viewPath): string
    {
        $artists = $this->artistModel->getAll();
        $cardsHtml = '';

        foreach ($artists as $artist) {
            $id = (int) $artist['id'];
            $rawName = (string) $artist['name'];
            $country = $this->escape((string) $artist['country']);
            $albumCount = (int) $artist['album_count'];
            $artworkHtml = $this->renderArtwork(
                'artists',
                $artist['image_file'] ?? null,
                $rawName,
                'media-artwork-img'
            );

            $cardsHtml .= $this->renderMediaCard(
                "index.php?entity=artists&action=detail&id={$id}",
                $artworkHtml,
                $rawName,
                "{$country} &bull; {$albumCount} album"
            );
        }

        if ($cardsHtml === '') {
            $cardsHtml = '<div class="empty-state"><p>Belum ada artis di katalog.</p></div>';
        }

        return $this->renderView($viewPath, 'Beranda', 'home', [
            '{{page_heading}}' => $this->escape('Beranda'),
            '{{section_title}}' => $this->escape('Featured Artists'),
            '{{featured_artists}}' => $cardsHtml,
        ]);
    }
}
