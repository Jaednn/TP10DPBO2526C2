<?php

declare(strict_types=1);

// Memuat seluruh dependency Model dan ViewModel
require_once __DIR__ . '/Models/GenreModel.php';
require_once __DIR__ . '/Models/ArtistModel.php';
require_once __DIR__ . '/Models/AlbumModel.php';
require_once __DIR__ . '/Models/TrackModel.php';
require_once __DIR__ . '/ViewModels/HomeViewModel.php';
require_once __DIR__ . '/ViewModels/GenreViewModel.php';
require_once __DIR__ . '/ViewModels/ArtistViewModel.php';
require_once __DIR__ . '/ViewModels/AlbumViewModel.php';
require_once __DIR__ . '/ViewModels/TrackViewModel.php';

// Membuka koneksi database PDO dan menangani kegagalan koneksi dengan aman
try {
    require_once __DIR__ . '/config/database.php';
} catch (PDOException $e) {
    http_response_code(500);
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Database Error</title></head>'
        . '<body style="font-family: -apple-system, BlinkMacSystemFont, sans-serif; padding: 40px; background: #1f1f1f; color: #f5f5f7;">'
        . '<h1>Koneksi Database Gagal</h1>'
        . '<p>Pastikan MySQL berjalan dan database <code>db_music_catalog</code> sudah di-import dari <code>database/music_catalog.sql</code>.</p>'
        . '<p style="color:#98989d;">Detail: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>'
        . '</body></html>';
    exit;
}

// Inisialisasi seluruh Model dan parameter request dari URL
$genreModel = new GenreModel($pdo);
$artistModel = new ArtistModel($pdo);
$albumModel = new AlbumModel($pdo);
$trackModel = new TrackModel($pdo);

$entity = $_GET['entity'] ?? 'home';
$action = $_GET['action'] ?? 'list';
$flashCode = (string) ($_GET['msg'] ?? '');

// Helper redirect untuk pola Post-Redirect-Get (PRG)
$redirect = static function (string $targetEntity, string $targetAction = 'list', string $msg = '', array $params = []): never {
    $query = array_merge([
        'entity' => $targetEntity,
        'action' => $targetAction,
    ], $params);

    if ($msg !== '') {
        $query['msg'] = $msg;
    }

    header('Location: index.php?' . http_build_query($query));
    exit;
};

// Mengambil ringkasan jumlah koleksi untuk badge sidebar
$libraryCounts = [
    'tracks' => $trackModel->countAll(),
    'albums' => $albumModel->countAll(),
    'artists' => $artistModel->countAll(),
    'genres' => $genreModel->countAll(),
];

// Routing halaman Beranda (showcase tanpa CRUD)
if ($entity === 'home') {
    $vm = new HomeViewModel($artistModel);
    $vm->setLibraryCounts($libraryCounts);
    $vm->setFlashCode($flashCode);

    echo $vm->renderHome(__DIR__ . '/Views/home.html');
// Routing entitas Tracks (Songs) dan seluruh aksi CRUD
} elseif ($entity === 'tracks') {
    $vm = new TrackViewModel($trackModel, $albumModel, $artistModel, $genreModel);
    $vm->setLibraryCounts($libraryCounts);
    $vm->setFlashCode($flashCode);

    switch ($action) {
        case 'list':
            $search = trim((string) ($_GET['q'] ?? ''));
            $artistId = isset($_GET['artist_id']) && $_GET['artist_id'] !== '' ? (int) $_GET['artist_id'] : null;
            $albumId = isset($_GET['album_id']) && $_GET['album_id'] !== '' ? (int) $_GET['album_id'] : null;
            $genreId = isset($_GET['genre_id']) && $_GET['genre_id'] !== '' ? (int) $_GET['genre_id'] : null;
            echo $vm->renderList(__DIR__ . '/Views/track_list.html', $search, $artistId, $albumId, $genreId);
            break;

        case 'add':
            echo $vm->renderForm(__DIR__ . '/Views/track_form.html');
            break;

        case 'edit':
            $id = (int) ($_GET['id'] ?? 0);
            if (!$vm->exists($id)) {
                $redirect('tracks', 'list', 'not_found');
            }
            echo $vm->renderForm(__DIR__ . '/Views/track_form.html', $id);
            break;

        case 'save':
            $rawTopRank = trim((string) ($_POST['top_rank'] ?? ''));
            $topRank = $rawTopRank === '' ? null : (int) $rawTopRank;
            $msg = $vm->addTrack(
                (string) ($_POST['title'] ?? ''),
                (int) ($_POST['track_number'] ?? 0),
                (string) ($_POST['duration'] ?? ''),
                (string) ($_POST['lyrics'] ?? ''),
                (int) ($_POST['album_id'] ?? 0),
                (int) ($_POST['genre_id'] ?? 0),
                $topRank
            );
            if ($msg !== 'created') {
                $redirect('tracks', 'add', $msg);
            }
            $redirect('tracks', 'list', $msg);

        case 'update':
            $id = (int) ($_GET['id'] ?? 0);
            $rawTopRank = trim((string) ($_POST['top_rank'] ?? ''));
            $topRank = $rawTopRank === '' ? null : (int) $rawTopRank;
            $msg = $vm->updateTrack(
                $id,
                (string) ($_POST['title'] ?? ''),
                (int) ($_POST['track_number'] ?? 0),
                (string) ($_POST['duration'] ?? ''),
                (string) ($_POST['lyrics'] ?? ''),
                (int) ($_POST['album_id'] ?? 0),
                (int) ($_POST['genre_id'] ?? 0),
                $topRank
            );
            if ($msg === 'invalid_input') {
                $redirect('tracks', 'edit', $msg, ['id' => $id]);
            }
            $redirect('tracks', 'list', $msg);

        case 'delete':
            $id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
            $msg = $vm->deleteTrack($id);
            $redirect('tracks', 'list', $msg);

        default:
            $redirect('tracks', 'list');
    }
// Routing entitas Albums, halaman detail album, dan aksi CRUD
} elseif ($entity === 'albums') {
    $vm = new AlbumViewModel($albumModel, $artistModel, $trackModel);
    $vm->setLibraryCounts($libraryCounts);
    $vm->setFlashCode($flashCode);

    switch ($action) {
        case 'list':
            $artistId = isset($_GET['artist_id']) && $_GET['artist_id'] !== '' ? (int) $_GET['artist_id'] : null;
            echo $vm->renderList(__DIR__ . '/Views/album_list.html', $artistId);
            break;

        case 'detail':
            $id = (int) ($_GET['id'] ?? 0);
            if (!$vm->exists($id)) {
                $redirect('albums', 'list', 'not_found');
            }
            echo $vm->renderDetail(__DIR__ . '/Views/album_detail.html', $id);
            break;

        case 'add':
            echo $vm->renderForm(__DIR__ . '/Views/album_form.html');
            break;

        case 'edit':
            $id = (int) ($_GET['id'] ?? 0);
            if (!$vm->exists($id)) {
                $redirect('albums', 'list', 'not_found');
            }
            echo $vm->renderForm(__DIR__ . '/Views/album_form.html', $id);
            break;

        case 'save':
            $msg = $vm->addAlbum(
                (string) ($_POST['title'] ?? ''),
                (int) ($_POST['release_year'] ?? 0),
                (string) ($_POST['cover_file'] ?? ''),
                (int) ($_POST['artist_id'] ?? 0)
            );
            if ($msg !== 'created') {
                $redirect('albums', 'add', $msg);
            }
            $redirect('albums', 'list', $msg);

        case 'update':
            $id = (int) ($_GET['id'] ?? 0);
            $msg = $vm->updateAlbum(
                $id,
                (string) ($_POST['title'] ?? ''),
                (int) ($_POST['release_year'] ?? 0),
                (string) ($_POST['cover_file'] ?? ''),
                (int) ($_POST['artist_id'] ?? 0)
            );
            if ($msg === 'invalid_input') {
                $redirect('albums', 'edit', $msg, ['id' => $id]);
            }
            $redirect('albums', 'list', $msg);

        case 'delete':
            $id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
            $msg = $vm->deleteAlbum($id);
            $redirect('albums', 'list', $msg);

        default:
            $redirect('albums', 'list');
    }
// Routing entitas Artists, halaman detail artis, dan aksi CRUD
} elseif ($entity === 'artists') {
    $vm = new ArtistViewModel($artistModel, $albumModel, $trackModel);
    $vm->setLibraryCounts($libraryCounts);
    $vm->setFlashCode($flashCode);

    switch ($action) {
        case 'list':
            echo $vm->renderList(__DIR__ . '/Views/artist_list.html');
            break;

        case 'detail':
            $id = (int) ($_GET['id'] ?? 0);
            if (!$vm->exists($id)) {
                $redirect('artists', 'list', 'not_found');
            }
            echo $vm->renderDetail(__DIR__ . '/Views/artist_detail.html', $id);
            break;

        case 'add':
            echo $vm->renderForm(__DIR__ . '/Views/artist_form.html');
            break;

        case 'edit':
            $id = (int) ($_GET['id'] ?? 0);
            if (!$vm->exists($id)) {
                $redirect('artists', 'list', 'not_found');
            }
            echo $vm->renderForm(__DIR__ . '/Views/artist_form.html', $id);
            break;

        case 'save':
            $msg = $vm->addArtist(
                (string) ($_POST['name'] ?? ''),
                (string) ($_POST['country'] ?? ''),
                (int) ($_POST['debut_year'] ?? 0),
                (string) ($_POST['bio'] ?? ''),
                (string) ($_POST['image_file'] ?? '')
            );
            if ($msg !== 'created') {
                $redirect('artists', 'add', $msg);
            }
            $redirect('artists', 'list', $msg);

        case 'update':
            $id = (int) ($_GET['id'] ?? 0);
            $msg = $vm->updateArtist(
                $id,
                (string) ($_POST['name'] ?? ''),
                (string) ($_POST['country'] ?? ''),
                (int) ($_POST['debut_year'] ?? 0),
                (string) ($_POST['bio'] ?? ''),
                (string) ($_POST['image_file'] ?? '')
            );
            if ($msg === 'invalid_input') {
                $redirect('artists', 'edit', $msg, ['id' => $id]);
            }
            $redirect('artists', 'list', $msg);

        case 'delete':
            $id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
            $msg = $vm->deleteArtist($id);
            $redirect('artists', 'list', $msg);

        default:
            $redirect('artists', 'list');
    }
// Routing entitas Genres dan seluruh aksi CRUD
} elseif ($entity === 'genres') {
    $vm = new GenreViewModel($genreModel);
    $vm->setLibraryCounts($libraryCounts);
    $vm->setFlashCode($flashCode);

    switch ($action) {
        case 'list':
            echo $vm->renderList(__DIR__ . '/Views/genre_list.html');
            break;

        case 'add':
            echo $vm->renderForm(__DIR__ . '/Views/genre_form.html');
            break;

        case 'edit':
            $id = (int) ($_GET['id'] ?? 0);
            if (!$vm->exists($id)) {
                $redirect('genres', 'list', 'not_found');
            }
            echo $vm->renderForm(__DIR__ . '/Views/genre_form.html', $id);
            break;

        case 'save':
            $msg = $vm->addGenre(
                (string) ($_POST['name'] ?? ''),
                (string) ($_POST['description'] ?? '')
            );
            if ($msg !== 'created') {
                $redirect('genres', 'add', $msg);
            }
            $redirect('genres', 'list', $msg);

        case 'update':
            $id = (int) ($_GET['id'] ?? 0);
            $msg = $vm->updateGenre(
                $id,
                (string) ($_POST['name'] ?? ''),
                (string) ($_POST['description'] ?? '')
            );
            if ($msg === 'invalid_input') {
                $redirect('genres', 'edit', $msg, ['id' => $id]);
            }
            $redirect('genres', 'list', $msg);

        case 'delete':
            $id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
            $msg = $vm->deleteGenre($id);
            $redirect('genres', 'list', $msg);

        default:
            $redirect('genres', 'list');
    }
} else {
    $redirect('home');
}
