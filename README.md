# TP10DPBO2526C2

Aplikasi web **PHP Native + MySQL** dengan arsitektur **Model–View–ViewModel (MVVM)** untuk mengelola **Katalog & Library Musik** (*Apple Music Dark Mode UI*), lengkap dengan eksplorasi showcase Beranda, halaman detail artis/album, serta lirik lagu offline yang tersimpan langsung di database.

### 📄 Janji

Saya Afzaal Zaidan Febryanto dengan NIM 2508692 mengerjakan Tugas Praktikum 10 dalam mata kuliah Desain dan Pemrograman Berbasis Objek untuk keberkahanNya maka saya tidak melakukan kecurangan seperti yang telah dispesifikasikan. Aamiin.

---

## 🚀 Fitur Utama

| Modul | Fitur |
|-------|-------|
| **Beranda (Home)** | Halaman utama showcase (tanpa tombol CRUD) menampilkan grid card persegi artis bergaya Apple Music Dark Mode yang mengarah ke Detail Artis. |
| **Detail Artis** | Halaman profil artis dengan *dynamic blurred backdrop* foto artis, foto lingkaran, info lengkap, **Latest Release**, **Top 5 Songs** (klik lagu untuk membaca lirik), dan grid **Albums** tanpa kotak pembungkus berat. |
| **Detail Album** | Halaman detail album bergaya Apple Music *frameless* (cover, artis, genre, tahun, jumlah lagu, tabel lagu dengan header kolom `#`, `Judul Lagu`, `Genre`, `Durasi`, indikator `★` untuk Top Song; klik lagu untuk membuka modal **Lyrics**). |
| **Tracks (Songs)** | CRUD lengkap (daftar, tambah, edit prefill termasuk pilihan **Top Song Rank #1–#5**, hapus dengan konfirmasi), pencarian judul/artis/album, filter dinamis berdasarkan Artist/Album/Genre, serta modal pembaca lirik offline. |
| **Albums** | Grid card persegi rounded dark mode (`aspect-ratio: 1 / 1`) + fallback gradient otomatis, filter Artis, klik menuju Detail Album, serta CRUD lengkap (`+ Tambah Album`, `Edit`, `Delete`). |
| **Artists** | Grid card persegi rounded konsisten dengan Beranda, klik menuju Detail Artis, serta CRUD lengkap (`+ Tambah Artist`, `Edit`, `Delete`). |
| **Genres** | Katalog kategori genre dengan jumlah lagu per genre, tautan filter lagu berdasarkan genre, serta CRUD lengkap. |
| **Integritas Data & Keamanan** | Koneksi PDO `charset=utf8mb4` dengan prepared statements pada seluruh query, sanitasi `htmlspecialchars()`, pola Post-Redirect-Get (PRG), dan penanganan aman constraint `ON DELETE RESTRICT`. |

---

## 📂 Struktur Folder

```
TP10DPBO2526C2/
├── project/
│   ├── config/
│   │   └── database.php               ← Koneksi PDO MySQL (charset=utf8mb4)
│   ├── database/
│   │   └── music_catalog.sql          ← Skema tabel + seed data (5 genres, 5 artists, 9 albums, 90 tracks + top_rank + lirik)
│   ├── Models/
│   │   ├── GenreModel.php             ← Query CRUD tabel genres
│   │   ├── ArtistModel.php            ← Query CRUD tabel artists
│   │   ├── AlbumModel.php             ← Query CRUD tabel albums + JOIN artists
│   │   └── TrackModel.php             ← Query CRUD tabel tracks + filter & JOIN
│   ├── ViewModels/
│   │   ├── BaseViewModel.php          ← Data binding HTML, escape XSS, flash banner, media card & artwork fallback
│   │   ├── HomeViewModel.php          ← Halaman Beranda showcase artis (tanpa CRUD)
│   │   ├── GenreViewModel.php         ← Mediator Model–View untuk Genres
│   │   ├── ArtistViewModel.php        ← Mediator Model–View untuk Artists & Detail Artis
│   │   ├── AlbumViewModel.php         ← Mediator Model–View untuk Albums & Detail Album
│   │   └── TrackViewModel.php         ← Mediator Model–View untuk Tracks & lirik
│   ├── Views/
│   │   ├── layout.html                ← Shell Dark Mode (sidebar Beranda + Library, modal lirik, modal hapus)
│   │   ├── home.html                  ← Template halaman Beranda showcase artis
│   │   ├── track_list.html            ← Template daftar & filter Songs
│   │   ├── track_form.html            ← Template form tambah/edit Track & lirik
│   │   ├── album_list.html            ← Template grid Albums
│   │   ├── album_detail.html          ← Template Detail Album frameless & daftar lagu album
│   │   ├── album_form.html            ← Template form tambah/edit Album
│   │   ├── artist_list.html           ← Template grid Artists
│   │   ├── artist_detail.html         ← Template Detail Artis (hero blur, Latest Release, Top Songs, Albums)
│   │   ├── artist_form.html           ← Template form tambah/edit Artist
│   │   ├── genre_list.html            ← Template daftar Genres
│   │   └── genre_form.html            ← Template form tambah/edit Genre
│   ├── assets/
│   │   ├── css/
│   │   │   └── style.css              ← Stylesheet Dark Mode terinspirasi Apple Music
│   │   ├── js/
│   │   │   └── app.js                 ← Interaksi modal lirik, konfirmasi hapus, drawer responsif
│   │   └── images/
│   │       ├── artists/               ← Folder aset foto artis (isi manual)
│   │       └── albums/                ← Folder aset cover album (isi manual)
│   └── index.php                      ← Entry point & router berbasis entity & action
├── dokumentasi/                       ← Folder penyimpanan screenrecord demo
└── README.md
```

---

## 🗄 Struktur Database

Database: **`db_music_catalog`** (`CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci`)

### 1. Tabel `genres`

| Kolom | Tipe Data | Keterangan |
|-------|-----------|------------|
| `id` | `INT NOT NULL AUTO_INCREMENT` | **Primary Key (PK)** — ID unik genre |
| `name` | `VARCHAR(100) NOT NULL` | Nama genre |
| `description` | `TEXT NULL` | Deskripsi karakteristik genre |

### 2. Tabel `artists`

| Kolom | Tipe Data | Keterangan |
|-------|-----------|------------|
| `id` | `INT NOT NULL AUTO_INCREMENT` | **Primary Key (PK)** — ID unik artis |
| `name` | `VARCHAR(150) NOT NULL` | Nama artis atau grup musik |
| `country` | `VARCHAR(100) NOT NULL` | Negara asal |
| `debut_year` | `INT NOT NULL` | Tahun debut |
| `bio` | `TEXT NULL` | Biografi singkat artis |
| `image_file` | `VARCHAR(255) NULL` | Nama file foto di `assets/images/artists/` |

### 3. Tabel `albums`

| Kolom | Tipe Data | Keterangan |
|-------|-----------|------------|
| `id` | `INT NOT NULL AUTO_INCREMENT` | **Primary Key (PK)** — ID unik album |
| `title` | `VARCHAR(150) NOT NULL` | Judul album |
| `release_year` | `INT NOT NULL` | Tahun rilis album |
| `cover_file` | `VARCHAR(255) NULL` | Nama file cover di `assets/images/albums/` |
| `artist_id` | `INT NOT NULL` | **Foreign Key (FK)** → `artists(id)` (`ON UPDATE CASCADE ON DELETE RESTRICT`) |

### 4. Tabel `tracks`

| Kolom | Tipe Data | Keterangan |
|-------|-----------|------------|
| `id` | `INT NOT NULL AUTO_INCREMENT` | **Primary Key (PK)** — ID unik lagu |
| `title` | `VARCHAR(150) NOT NULL` | Judul lagu |
| `track_number` | `INT NOT NULL` | Nomor urut lagu pada album |
| `duration` | `VARCHAR(10) NOT NULL` | Durasi lagu format `MM:SS` |
| `lyrics` | `MEDIUMTEXT NULL` | Teks lirik lagu yang tersimpan offline di database |
| `top_rank` | `TINYINT NULL DEFAULT NULL` | Peringkat Top 5 lagu artis (`1`–`5`), atau `NULL` jika bukan Top Song |
| `album_id` | `INT NOT NULL` | **Foreign Key (FK)** → `albums(id)` (`ON UPDATE CASCADE ON DELETE RESTRICT`) |
| `genre_id` | `INT NOT NULL` | **Foreign Key (FK)** → `genres(id)` (`ON UPDATE CASCADE ON DELETE RESTRICT`) |

### Relasi Antar Tabel (3 Relasi PK–FK)

1. **`artists (1) ───< albums (N)`**: Satu artis dapat memiliki banyak album melalui `albums.artist_id → artists.id`.
2. **`albums (1) ───< tracks (N)`**: Satu album memuat banyak lagu melalui `tracks.album_id → albums.id`.
3. **`genres (1) ───< tracks (N)`**: Satu genre dapat digunakan oleh banyak lagu melalui `tracks.genre_id → genres.id`.

Ketiga relasi memakai aturan `ON UPDATE CASCADE ON DELETE RESTRICT`, sehingga penghapusan data induk (`artists`, `albums`, atau `genres`) yang masih memiliki data anak akan ditolak oleh database dan ditangkap ViewModel untuk ditampilkan sebagai pesan peringatan ramah di UI.

```mermaid
erDiagram
    ARTISTS ||--o{ ALBUMS : memiliki
    ALBUMS ||--o{ TRACKS : berisi
    GENRES ||--o{ TRACKS : mengkategorikan

    GENRES {
        int id PK
        varchar name
        text description
    }
    ARTISTS {
        int id PK
        varchar name
        varchar country
        int debut_year
        text bio
        varchar image_file
    }
    ALBUMS {
        int id PK
        varchar title
        int release_year
        varchar cover_file
        int artist_id FK
    }
    TRACKS {
        int id PK
        varchar title
        int track_number
        varchar duration
        mediumtext lyrics
        tinyint top_rank
        int album_id FK
        int genre_id FK
    }
```

---

## 🧩 Arsitektur MVVM PHP Native (Pure HTML View)

Setiap lapisan dipisahkan sesuai tanggung jawabnya tanpa mencampurkan SQL atau tag PHP ke dalam lapisan tampilan:

1. **Model (`Models/*.php`)**: Menangani seluruh query `SELECT`, `INSERT`, `UPDATE`, dan `DELETE` ke MySQL menggunakan PDO prepared statements. Tidak mengenal HTML maupun request HTTP.
2. **View (`Views/*.html`)**: Template HTML murni (`.html`) tanpa tag `<?php ... ?>` maupun `<?= ... ?>`. Berisi struktur antarmuka dan placeholder `{{...}}`.
3. **ViewModel (`ViewModels/*.php`)**: Menjadi mediator antara Model dan View—memvalidasi input, menangani exception FK `ON DELETE RESTRICT`, memformat tampilan (termasuk cek file gambar manual dan fallback gradient/inisial), melakukan sanitasi XSS dengan `htmlspecialchars($value, ENT_QUOTES, 'UTF-8')`, memuat template via `file_get_contents()`, lalu mengikat data ke placeholder menggunakan `str_replace()`.
4. **Router (`index.php`)**: Entry point aplikasi yang membaca parameter `entity` (`home` sebagai default, `tracks`, `albums`, `artists`, `genres`) dan `action` (`list`, `detail`, `add`, `edit`, `save`, `update`, `delete`), meneruskannya ke ViewModel terkait, dan menerapkan **Post-Redirect-Get (PRG)** setelah aksi mutasi data.

```mermaid
flowchart LR
    U[Browser] <-->|HTTP Request / HTML| R[index.php Router]
    R <-->|Aksi & Hasil Render| VM[ViewModels]
    VM <-->|CRUD & Filter| M[Models PDO]
    M <-->|Prepared Statements| DB[(MySQL db_music_catalog)]
    VM -->|file_get_contents + str_replace + htmlspecialchars| V[Views Pure .html]
```

---


## 📸 Dokumentasi

Screenrecord demonstrasi program tersimpan di folder `dokumentasi/`:

### view

https://github.com/user-attachments/assets/01b696c3-3da6-4e28-a855-9fc2ad6030e5



### Crud
https://github.com/user-attachments/assets/458cfe26-b4f7-42ec-8013-e8320a9d7585


