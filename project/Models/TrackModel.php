<?php

// Model untuk mengelola data lagu beserta relasi album, artis, genre, dan peringkat top_rank
class TrackModel
{
    public function __construct(private PDO $db) {}

    // Mengambil semua data lagu beserta filter pencarian, artis, album, dan genre
    public function getAll(
        string $search = '',
        ?int $artistId = null,
        ?int $albumId = null,
        ?int $genreId = null
    ): array {
        $sql = 'SELECT t.id, t.title, t.track_number, t.duration, t.lyrics, t.top_rank, t.album_id, t.genre_id,
                       al.title AS album_title, al.release_year, al.cover_file,
                       ar.id AS artist_id, ar.name AS artist_name,
                       g.name AS genre_name
                FROM tracks t
                JOIN albums al ON t.album_id = al.id
                JOIN artists ar ON al.artist_id = ar.id
                JOIN genres g ON t.genre_id = g.id';

        $conditions = [];
        $params = [];

        if ($search !== '') {
            $like = '%' . $search . '%';
            $conditions[] = '(t.title LIKE :search_title OR ar.name LIKE :search_artist OR al.title LIKE :search_album)';
            $params[':search_title'] = $like;
            $params[':search_artist'] = $like;
            $params[':search_album'] = $like;
        }

        if ($artistId !== null && $artistId > 0) {
            $conditions[] = 'ar.id = :artist_id';
            $params[':artist_id'] = $artistId;
        }

        if ($albumId !== null && $albumId > 0) {
            $conditions[] = 't.album_id = :album_id';
            $params[':album_id'] = $albumId;
        }

        if ($genreId !== null && $genreId > 0) {
            $conditions[] = 't.genre_id = :genre_id';
            $params[':genre_id'] = $genreId;
        }

        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY ar.name ASC, al.release_year ASC, al.id ASC, t.track_number ASC, t.id ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    // Mengambil daftar Top Songs milik artis berdasarkan urutan top_rank
    public function getTopTracksByArtist(int $artistId, int $limit = 5): array
    {
        $sql = 'SELECT t.id, t.title, t.track_number, t.duration, t.lyrics, t.top_rank,
                       t.album_id, t.genre_id,
                       al.title AS album_title, al.release_year, al.cover_file,
                       ar.id AS artist_id, ar.name AS artist_name,
                       g.name AS genre_name
                FROM tracks t
                JOIN albums al ON t.album_id = al.id
                JOIN artists ar ON al.artist_id = ar.id
                JOIN genres g ON t.genre_id = g.id
                WHERE ar.id = :artist_id AND t.top_rank IS NOT NULL
                ORDER BY t.top_rank ASC, t.id ASC
                LIMIT :limit';

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':artist_id', $artistId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    // Mengambil satu data lagu berdasarkan ID
    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, title, track_number, duration, lyrics, top_rank, album_id, genre_id FROM tracks WHERE id = :id'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    // Menghitung total seluruh lagu di database
    public function countAll(): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM tracks');
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    // Menambahkan lagu baru beserta lirik dan top_rank ke database
    public function create(
        string $title,
        int $trackNumber,
        string $duration,
        ?string $lyrics,
        int $albumId,
        int $genreId,
        ?int $topRank = null
    ): bool {
        $stmt = $this->db->prepare(
            'INSERT INTO tracks (title, track_number, duration, lyrics, top_rank, album_id, genre_id)
             VALUES (:title, :track_number, :duration, :lyrics, :top_rank, :album_id, :genre_id)'
        );

        return $stmt->execute([
            ':title' => $title,
            ':track_number' => $trackNumber,
            ':duration' => $duration,
            ':lyrics' => $lyrics !== '' ? $lyrics : null,
            ':top_rank' => $topRank,
            ':album_id' => $albumId,
            ':genre_id' => $genreId,
        ]);
    }

    // Memperbarui data lagu berdasarkan ID
    public function update(
        int $id,
        string $title,
        int $trackNumber,
        string $duration,
        ?string $lyrics,
        int $albumId,
        int $genreId,
        ?int $topRank = null
    ): bool {
        $stmt = $this->db->prepare(
            'UPDATE tracks
             SET title = :title, track_number = :track_number, duration = :duration,
                 lyrics = :lyrics, top_rank = :top_rank, album_id = :album_id, genre_id = :genre_id
             WHERE id = :id'
        );

        return $stmt->execute([
            ':id' => $id,
            ':title' => $title,
            ':track_number' => $trackNumber,
            ':duration' => $duration,
            ':lyrics' => $lyrics !== '' ? $lyrics : null,
            ':top_rank' => $topRank,
            ':album_id' => $albumId,
            ':genre_id' => $genreId,
        ]);
    }

    // Menghapus data lagu berdasarkan ID
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM tracks WHERE id = :id');

        return $stmt->execute([':id' => $id]);
    }
}
