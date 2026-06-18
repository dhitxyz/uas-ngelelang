# Ngelelang - Platform Lelang Barang Seni Realtime (Bali)

Aplikasi lelang daring realtime untuk komunitas kolektor barang seni di Bali. Proyek ini memisahkan secara penuh **Backend (Laravel REST API)** dan **Frontend (Vue 3 Single Page Application)** dengan komunikasi dua arah secara realtime menggunakan WebSocket (Laravel Reverb).

---

## 👥 Identitas Kelompok
* **Anggota 1**: [2401010027] - [I Kadek Panji Pramandhita]
* **Anggota 2**: [2401010029] - [I Putu Rezya Arisiana Satya]
* **Anggota 3**: [2401010031] - [Dhiemaz Kayana]

---

## ⚙️ Fitur Aplikasi

### 1. Fitur Wajib (Core Features)
* **Autentikasi & Akun**: Registrasi, Login, dan Logout berbasis Laravel Sanctum. Peran ganda pengguna sebagai penjual dan penawar.
* **Manajemen Lelang**: Pembuatan lelang (Judul, deskripsi, starting price, kelipatan bid, starts_at, ends_at, upload foto). Pengubahan dan penghapusan hanya diizinkan sebelum lelang dimulai.
* **Sistem Penawaran (Bidding)**: Validasi server-side lengkap untuk kelipatan bid, pembatasan menawar barang sendiri, pembatasan waktu lelang aktif, dan status outbid otomatis.
* **Realtime Updates**: Broadcast WebSocket via Laravel Reverb + Echo untuk pembaruan bid secara instan, hitung mundur (countdown) reaktif, status outbid, dan pengumuman pemenang.
* **Scheduler Background**: Pengaktifan (`scheduled` -> `active`) dan penutupan otomatis (`active` -> `ended`) dikelola oleh scheduler Laravel.

### 2. Fitur Bonus (Nilai Tambah)
* **⚡ Beli Sekarang (Buy Now)**: Menutup lelang seketika dan mendeklarasikan pemenang jika pengguna membayar harga buy-now.
* **🟢 Presence Channel**: Menampilkan jumlah pengguna/peserta aktif yang sedang melihat lelang secara realtime.
* **🖼️ Multiple Image Upload**: Mendukung unggah banyak gambar sekaligus untuk detail barang seni.
* **📝 Scribe API Documentation**: Dokumentasi REST API otomatis interaktif yang di-generate langsung dari Laravel Controller.
* **🧪 Automated Tests**: Unit/Feature testing PHPUnit komprehensif untuk validasi alur dan aturan bisnis penawaran.
* **🐳 Docker & Docker-Compose Configuration**: Setup kontainerisasi siap pakai untuk MySQL, Backend, Reverb, Scheduler, dan Nginx Frontend.

---

## 🛠️ Prasyarat (Prerequisites)
Sebelum menjalankan proyek ini, pastikan mesin Anda telah terpasang:
* **PHP 8.2+** & **Composer**
* **Node.js v20+** & **NPM**
* **MySQL 8** (atau PostgreSQL)
* **Docker & Docker Compose** *(Opsional, jika ingin dideploy lewat Docker)*

---

## 🚀 Langkah Instalasi & Konfigurasi (Lokal / Tanpa Docker)

### 1. Kloning Repository
```bash
git clone <repository_url>
cd ngelelang
```

### 2. Konfigurasi Backend (Laravel)
1. Masuk ke folder backend:
   ```bash
   cd backend
   ```
2. Pasang dependensi PHP:
   ```bash
   composer install
   ```
3. Salin file `.env` dan konfigurasikan basis data Anda:
   ```bash
   cp .env.example .env
   ```
   Sesuaikan variabel berikut di `.env`:
   ```env
   DB_DATABASE=db_ngelelang
   DB_USERNAME=root
   DB_PASSWORD=your_password

   BROADCAST_CONNECTION=reverb
   QUEUE_CONNECTION=database

   REVERB_APP_ID=my-app
   REVERB_APP_KEY=4izj854angz7wvff1oes
   REVERB_APP_SECRET=my-app-secret
   REVERB_HOST=127.0.0.1
   REVERB_PORT=8080
   REVERB_SCHEME=http
   ```
4. Generate key aplikasi:
   ```bash
   php artisan key:generate
   ```
5. Buat database baru di MySQL dengan nama `db_ngelelang`.
6. Jalankan migrasi dan seeder untuk membuat tabel & akun demo:
   ```bash
   php artisan migrate:fresh --seed
   ```
7. Buat link symlink storage agar gambar yang diupload bisa diakses:
   ```bash
   php artisan storage:link
   ```

### 3. Konfigurasi Frontend (Vue 3)
1. Masuk ke folder frontend:
   ```bash
   cd ../frontend
   ```
2. Pasang dependensi JavaScript:
   ```bash
   npm install
   ```
3. Bangun/uji kompilasi aset untuk memastikan tidak ada error:
   ```bash
   npm run build
   ```

---

## 🖥️ Cara Menjalankan Layanan (Lokal / Development)

Buka terminal terpisah untuk menjalankan layanan berikut secara bersamaan:

### 1. Jalankan Server HTTP Backend (Port 8000)
```bash
cd backend
php artisan serve
```

### 2. Jalankan Laravel Reverb WebSocket Server (Port 8080)
```bash
cd backend
php artisan reverb:start
```

### 3. Jalankan Worker Queue (Database Queue)
```bash
cd backend
php artisan queue:work
```

### 4. Jalankan Laravel Scheduler (Pemicu Status Otomatis)
```bash
cd backend
php artisan schedule:work
```

### 5. Jalankan Server Frontend (Port 5173)
```bash
cd frontend
npm run dev
```
Akses aplikasi melalui browser di: `http://localhost:5173`

---

## ⚡ Cara Cepat dengan Start Script

Tersedia script starter di root proyek yang otomatis menjalankan seluruh layanan sekaligus — pilih sesuai sistem operasi:

**macOS / Linux:**
```bash
chmod +x run.sh
./run.sh
```

**Windows:**
```bat
run.bat
```

Kedua script akan menampilkan menu interaktif yang sama:

```
╔════════════════════════════╗
║     Ngelelang Starter    ║
╚════════════════════════════╝

  1) Docker   (semua service sekaligus)
  2) Manual   (buka terminal per service)
  3) Keluar
```

| Pilihan | Deskripsi |
|---|---|
| **1) Docker** | Menjalankan `docker compose up --build` — seluruh service berjalan dalam container |
| **2) Manual** | Memeriksa dependensi (PHP, Composer, Node), install jika belum ada, lalu membuka **jendela terminal terpisah** secara otomatis untuk setiap service (Backend, Reverb, Queue, Scheduler, Frontend) |
| **3) Keluar** | Membatalkan tanpa menjalankan apapun |

> **Catatan:** `run.sh` (Manual) menggunakan `osascript` sehingga hanya berjalan di **macOS**. `run.bat` membuka jendela CMD baru dan berjalan di **Windows**.

---

## 🐳 Cara Menjalankan via Docker Compose (Siap Deploy)
Anda dapat menjalankan seluruh ekosistem ini secara otomatis (Database, HTTP API, Reverb WebSockets, Background Scheduler, dan Nginx Frontend) hanya dengan satu langkah menggunakan Docker Compose di root direktori proyek:

```bash
docker-compose up --build -d
```
Layanan akan berjalan di:
* **Frontend SPA**: `http://localhost` (Port 80)
* **Backend API**: `http://localhost:8000`
* **Laravel Reverb WS**: `ws://localhost:8080`
* **Dokumentasi API Scribe**: `http://localhost:8000/docs`

---

## 🧪 Menjalankan Automated Tests
Untuk memvalidasi logika bisnis penawaran, jalankan PHPUnit di folder `backend`:
```bash
cd backend
php artisan test
```

---

## 🔑 Akun Demo (Hasil Seeder)
Gunakan akun di bawah ini untuk menguji fungsionalitas multi-user lelang:

### 1. Akun Penjual (Seller)
* **Email**: `kolektor1@demo.com`
* **Password**: `password`

### 2. Akun Penawar (Bidder)
* **Email**: `kolektor2@demo.com`
* **Password**: `password`

---

## 🗺️ Skema Basis Data (ERD)

=======
![ERD](docs/ngelelang-erd.png)
🔗 **[Lihat ERD di dbdiagram.io](https://dbdiagram.io/d/ngelelang-erd-6a2f9ea75c789b8acb82f889)**

> Diagram juga tersedia dalam format DBML.

### DBML Schema

```dbml
Table users {
  id bigint [pk, increment]
  name varchar
  email varchar [unique]
  password varchar
  email_verified_at timestamp [null]
  remember_token varchar [null]
  created_at timestamp
  updated_at timestamp
}

Table auctions {
  id bigint [pk, increment]
  user_id bigint [ref: > users.id]
  title varchar
  description text [null]
  image varchar [null]
  images json [null]
  starting_price decimal
  current_price decimal
  bid_increment decimal
  buy_now_price decimal [null]
  starts_at timestamp
  ends_at timestamp
  status enum('scheduled','active','ended') [default: 'scheduled']
  category varchar [null]
  winner_id bigint [null, ref: > users.id]
  is_archived boolean [default: false]
  created_at timestamp
  updated_at timestamp
}

Table bids {
  id bigint [pk, increment]
  auction_id bigint [ref: > auctions.id]
  user_id bigint [ref: > users.id]
  amount decimal
  is_winner boolean [default: false]
  created_at timestamp
  updated_at timestamp
}

Table chat_messages {
  id bigint [pk, increment]
  auction_id bigint [ref: > auctions.id]
  user_id bigint [ref: > users.id]
  sender_name varchar
  message text
  created_at timestamp
  updated_at timestamp
}
```

### Relasi
| Tabel Asal | Relasi | Tabel Tujuan | Keterangan |
|---|---|---|---|
| `users` | 1:N | `auctions` | Satu user membuat banyak lelang |
| `auctions` | 1:N | `bids` | Satu lelang punya banyak penawaran |
| `users` | 1:N | `bids` | Satu user dapat menempatkan banyak penawaran |
| `auctions.winner_id` | N:1 | `users` | Pemenang lelang |
| `auctions` | 1:N | `chat_messages` | Satu lelang punya banyak pesan chat |
| `users` | 1:N | `chat_messages` | Satu user dapat mengirim banyak pesan chat |
