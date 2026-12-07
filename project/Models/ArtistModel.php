<?php

// Model untuk mengelola data artis menggunakan PDO prepared statements
class ArtistModel
{
    public function __construct(private PDO $db) {}

    // Mengambil seluruh data artis beserta jumlah album dan lagu
    public function getAll(): array
    {
        $sql = 'SELECT ar.id, ar.name, ar.country, ar.debut_year, ar.bio, ar.image_file,
                       COUNT(DISTINCT al.id) AS album_count,
                       COUNT(DISTINCT t.id) AS track_count
                FROM artists ar
                LEFT JOIN albums al ON al.artist_id = ar.id
                LEFT JOIN tracks t ON t.album_id = al.id
                GROUP BY ar.id, ar.name, ar.country, ar.debut_year, ar.bio, ar.image_file
                ORDER BY ar.name ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    // Mengambil profil artis beserta agregat jumlah album dan lagu berdasarkan ID
    public function getById(int $id): ?array
    {
        $sql = 'SELECT ar.id, ar.name, ar.country, ar.debut_year, ar.bio, ar.image_file,
                       COUNT(DISTINCT al.id) AS album_count,
                       COUNT(DISTINCT t.id) AS track_count
                FROM artists ar
                LEFT JOIN albums al ON al.artist_id = ar.id
                LEFT JOIN tracks t ON t.album_id = al.id
                WHERE ar.id = :id
                GROUP BY ar.id, ar.name, ar.country, ar.debut_year, ar.bio, ar.image_file';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    // Menghitung total seluruh artis di database
    public function countAll(): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM artists');
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    // Menambahkan data artis baru ke database
    public function create(
        string $name,
        string $country,
        int $debutYear,
        ?string $bio,
        ?string $imageFile
    ): bool {
        $stmt = $this->db->prepare(
            'INSERT INTO artists (name, country, debut_year, bio, image_file)
             VALUES (:name, :country, :debut_year, :bio, :image_file)'
        );

        return $stmt->execute([
            ':name' => $name,
            ':country' => $country,
            ':debut_year' => $debutYear,
            ':bio' => $bio !== '' ? $bio : null,
            ':image_file' => $imageFile !== '' ? $imageFile : null,
        ]);
    }

    // Memperbarui data artis berdasarkan ID
    public function update(
        int $id,
        string $name,
        string $country,
        int $debutYear,
        ?string $bio,
        ?string $imageFile
    ): bool {
        $stmt = $this->db->prepare(
            'UPDATE artists
             SET name = :name, country = :country, debut_year = :debut_year, bio = :bio, image_file = :image_file
             WHERE id = :id'
        );

        return $stmt->execute([
            ':id' => $id,
            ':name' => $name,
            ':country' => $country,
            ':debut_year' => $debutYear,
            ':bio' => $bio !== '' ? $bio : null,
            ':image_file' => $imageFile !== '' ? $imageFile : null,
        ]);
    }

    // Menghapus data artis berdasarkan ID
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM artists WHERE id = :id');

        return $stmt->execute([':id' => $id]);
    }
}
