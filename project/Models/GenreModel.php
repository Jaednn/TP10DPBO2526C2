<?php

// Model untuk mengelola data genre musik menggunakan PDO prepared statements
class GenreModel
{
    public function __construct(private PDO $db) {}

    // Mengambil seluruh data genre beserta jumlah lagu pada masing-masing genre
    public function getAll(): array
    {
        $sql = 'SELECT g.id, g.name, g.description, COUNT(t.id) AS track_count
                FROM genres g
                LEFT JOIN tracks t ON t.genre_id = g.id
                GROUP BY g.id, g.name, g.description
                ORDER BY g.name ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    // Mengambil satu data genre berdasarkan ID
    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, name, description FROM genres WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    // Menghitung total seluruh genre di database
    public function countAll(): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM genres');
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    // Menambahkan data genre baru ke database
    public function create(string $name, ?string $description): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO genres (name, description) VALUES (:name, :description)'
        );

        return $stmt->execute([
            ':name' => $name,
            ':description' => $description !== '' ? $description : null,
        ]);
    }

    // Memperbarui data genre berdasarkan ID
    public function update(int $id, string $name, ?string $description): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE genres SET name = :name, description = :description WHERE id = :id'
        );

        return $stmt->execute([
            ':id' => $id,
            ':name' => $name,
            ':description' => $description !== '' ? $description : null,
        ]);
    }

    // Menghapus data genre berdasarkan ID
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM genres WHERE id = :id');

        return $stmt->execute([':id' => $id]);
    }
}
