<?php

// Model untuk mengelola data album beserta relasi artis menggunakan PDO prepared statements
class AlbumModel
{
    public function __construct(private PDO $db) {}

    // Mengambil daftar album beserta nama artis dan jumlah lagu, dengan filter opsional artis
    public function getAll(?int $artistId = null): array
    {
        $sql = 'SELECT al.id, al.title, al.release_year, al.cover_file, al.artist_id,
                       ar.name AS artist_name,
                       COUNT(t.id) AS track_count
                FROM albums al
                JOIN artists ar ON al.artist_id = ar.id
                LEFT JOIN tracks t ON t.album_id = al.id';
        $params = [];

        if ($artistId !== null && $artistId > 0) {
            $sql .= ' WHERE al.artist_id = :artist_id';
            $params[':artist_id'] = $artistId;
        }

        $sql .= ' GROUP BY al.id, al.title, al.release_year, al.cover_file, al.artist_id, ar.name
                  ORDER BY ar.name ASC, al.release_year ASC, al.title ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    // Mengambil detail satu album beserta nama artis dan jumlah lagu berdasarkan ID
    public function getById(int $id): ?array
    {
        $sql = 'SELECT al.id, al.title, al.release_year, al.cover_file, al.artist_id,
                       ar.name AS artist_name,
                       COUNT(t.id) AS track_count
                FROM albums al
                JOIN artists ar ON al.artist_id = ar.id
                LEFT JOIN tracks t ON t.album_id = al.id
                WHERE al.id = :id
                GROUP BY al.id, al.title, al.release_year, al.cover_file, al.artist_id, ar.name';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    // Mengambil 1 album rilisan terbaru milik artis untuk section Latest Release
    public function getLatestByArtist(int $artistId): ?array
    {
        $sql = 'SELECT al.id, al.title, al.release_year, al.cover_file, al.artist_id,
                       COUNT(t.id) AS track_count
                FROM albums al
                LEFT JOIN tracks t ON t.album_id = al.id
                WHERE al.artist_id = :artist_id
                GROUP BY al.id, al.title, al.release_year, al.cover_file, al.artist_id
                ORDER BY al.release_year DESC, al.id DESC
                LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':artist_id' => $artistId]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    // Menghitung total seluruh album di database
    public function countAll(): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM albums');
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    // Menambahkan data album baru ke database
    public function create(string $title, int $releaseYear, ?string $coverFile, int $artistId): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO albums (title, release_year, cover_file, artist_id)
             VALUES (:title, :release_year, :cover_file, :artist_id)'
        );

        return $stmt->execute([
            ':title' => $title,
            ':release_year' => $releaseYear,
            ':cover_file' => $coverFile !== '' ? $coverFile : null,
            ':artist_id' => $artistId,
        ]);
    }

    // Memperbarui data album berdasarkan ID
    public function update(int $id, string $title, int $releaseYear, ?string $coverFile, int $artistId): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE albums
             SET title = :title, release_year = :release_year, cover_file = :cover_file, artist_id = :artist_id
             WHERE id = :id'
        );

        return $stmt->execute([
            ':id' => $id,
            ':title' => $title,
            ':release_year' => $releaseYear,
            ':cover_file' => $coverFile !== '' ? $coverFile : null,
            ':artist_id' => $artistId,
        ]);
    }

    // Menghapus data album berdasarkan ID
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM albums WHERE id = :id');

        return $stmt->execute([':id' => $id]);
    }
}
