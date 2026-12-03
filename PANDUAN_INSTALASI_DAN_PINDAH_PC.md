# Panduan Instalasi, Pindah PC Server, dan Operasional Harian
**Sistem Informasi PROLANIS & PRB — Puskesmas Kalijudan**

Dokumen ini berisi panduan lengkap urutan instalasi di PC baru, cara pindah PC server dengan data backup, serta urutan menjalankan file `.bat` sehari-hari.

---

## 1. Penjelasan Fungsi File `.bat` di Folder Project

Di dalam folder utama project terdapat 3 file `.bat`:

| Nama File | Fungsi | Kapan Dijalankan |
| :--- | :--- | :--- |
| **`MULAI_SERVER.bat`** | Menyalakan MySQL Laragon (jika belum nyala), mendeteksi IP LAN, dan menjalankan web server di port `8000`. | **Setiap hari** saat jam pelayanan dimulai. |
| **`UPDATE_APLIKASI.bat`** | Mengambil kode terbaru dari GitHub (`origin/main`), menjalankan `php artisan migrate --force`, dan membersihkan cache. | **Saat ada update aplikasi** baru dari GitHub *(butuh internet)*. |
| **`BERSIHKAN_DATA_PASIEN.bat`** | **PERINGATAN:** Menghapus **SEMUA** data pasien, riwayat, & resep uji coba (akun login petugas tetap aman). | **HANYA** saat awal instalasi baru jika ingin mengosongkan data dummy/uji coba. **JANGAN PERNAH dijalankan** jika sudah ada data pasien asli! |

---

## 2. Langkah Instalasi di PC Baru / Pindah PC Server

### Tahap A: Siapkan Software Pendukung
1. Install **Laragon** di `C:\laragon` (pastikan sudah termasuk **PHP 8.3+**, **MySQL**, dan **Git**).
2. Buka **Laragon** → klik **Start All** (pastikan service **MySQL** menyala).
3. Pastikan Windows Firewall mengizinkan akses masuk ke **port `8000`** (atau izinkan `php.exe` pada *Private Network*) agar komputer Poli/Farmasi bisa mengakses lewat LAN.

### Tahap B: Ambil Kode Aplikasi
1. Buka Terminal / CMD Laragon, masuk ke folder tujuan (misal `C:\PROLANIS` atau `C:\laragon\www\PROLANIS`).
2. Clone repository dari GitHub:
   ```bash
   git clone <URL_REPO_GITHUB> .
   ```
   *(Atau copy seluruh folder project dari flashdisk, lalu pastikan folder tersembunyi `.git` ikut terbawa agar `UPDATE_APLIKASI.bat` tetap berfungsi).*
3. Jika folder `vendor/` belum ada, jalankan:
   ```bash
   composer install
   ```

### Tahap C: Konfigurasi File `.env`
1. Jika file `.env` belum ada, salin dari `.env.example`:
   ```bash
   copy .env.example .env
   php artisan key:generate
   ```
2. Buka file `.env` (pakai Notepad) dan sesuaikan bagian berikut:
   ```env
   APP_NAME="PKM Kalijudan"
   APP_ENV=local
   APP_DEBUG=false

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=prolanis
   DB_USERNAME=root
   DB_PASSWORD=
   ```
3. Pastikan file `storage` link jika diperlukan:
   ```bash
   php artisan storage:link
   ```

### Tahap D: Siapkan Database (Pilih Salah Satu)

#### Opsi 1 — Pindah PC dengan Data Pasien Asli (Restore Backup `.sql`)
1. Buka **phpMyAdmin** (atau **HeidiSQL** di Laragon).
2. Buat database baru dengan nama yang **sama persis** dengan `DB_DATABASE` di `.env` (misal: `prolanis`).
3. Pilih database `prolanis` → buka tab **Import** → pilih file `.sql` hasil download dari tombol **Backup Database (.sql)** → klik **Go / Import**.
   - *Catatan:* Jika ukuran file `.sql` sudah terlalu besar untuk batas upload phpMyAdmin, import lewat **HeidiSQL** atau Terminal Laragon:
     ```bash
     mysql -u root prolanis < Backup_Database_PKM_Kalijudan_YYYYMMDD_HHMMSS.sql
     ```
4. Jalankan perintah berikut untuk memastikan struktur tabel terbaru sinkron:
   ```bash
   php artisan migrate --force
   php artisan optimize:clear
   ```
5. **JANGAN** menjalankan `BERSIHKAN_DATA_PASIEN.bat`.

#### Opsi 2 — Instalasi Baru dari Nol (Tanpa Data Lama)
1. Buat database kosong `prolanis` di phpMyAdmin / HeidiSQL.
2. Jalankan migrasi & seeder:
   ```bash
   php artisan migrate --force
   php artisan db:seed
   php artisan optimize:clear
   ```
3. *(Opsional)* Jika ingin menghapus data pasien uji coba saja dan menyisakan akun petugas, jalankan **`BERSIHKAN_DATA_PASIEN.bat`**.

### Tahap E: Jalankan Aplikasi
1. Klik 2x **`MULAI_SERVER.bat`**.
2. Jangan tutup jendela CMD hitam tersebut selama jam pelayanan (cukup klik **Minimize**).
3. Cek alamat yang tampil di jendela CMD:
   - Di PC Server: buka `http://localhost:8000`
   - Di PC Dokter / Farmasi / Pendaftaran (via Wi-Fi/LAN yang sama): buka `http://<IP_LOKAL_SERVER>:8000`

---

## 3. Urutan Menjalankan File `.bat` Sehari-hari

### A. Operasional Harian (Setiap Pagi)
1. Nyalakan PC Server.
2. Klik 2x **`MULAI_SERVER.bat`** (otomatis menyalakan Laragon MySQL jika belum aktif).
3. Minimize jendela server dan aplikasi siap dipakai.

### B. Saat Ada Update Fitur / Perbaikan dari GitHub
1. **Tutup dulu** jendela `MULAI_SERVER.bat` yang sedang berjalan (tekan `Ctrl+C` atau klik `X`).
2. Pastikan PC Server terhubung ke internet.
3. Klik 2x **`UPDATE_APLIKASI.bat`** dan tunggu hingga muncul pesan `PEMBARUAN BERHASIL SELESAI!`.
4. Klik 2x **`MULAI_SERVER.bat`** kembali untuk menyalakan server.
5. Minta petugas lain menekan **`F5` / Refresh** di browser.

---

## 4. Cara Backup Rutin (Wajib Dilakukan Berkala)
1. Login sebagai **Admin**.
2. Buka menu **Log Aktivitas** di sidebar.
3. Klik tombol **`Backup Database (.sql)`** di kanan atas.
4. Simpan file `.sql` yang terunduh ke **flashdisk, laptop Admin, atau Google Drive** (jangan hanya disimpan di PC server).

---

## 5. Penanganan Masalah Umum (Troubleshooting)

- **Menu dropdown sidebar tidak bisa diklik / halaman error setelah update:**
  Jalankan di Terminal folder project:
  ```bash
  php artisan optimize:clear
  ```
- **PC lain di LAN tidak bisa membuka `http://<IP_SERVER>:8000`:**
  1. Pastikan PC Server dan PC klien terhubung di jaringan Wi-Fi/LAN yang sama.
  2. Cek apakah jendela `MULAI_SERVER.bat` masih menyala.
  3. Pastikan Windows Firewall di PC Server tidak memblokir port `8000` (profil jaringan diset ke *Private*).
- **Error `SQLSTATE[HY000] [2002] No connection could be made`:**
  Artinya **MySQL di Laragon belum menyala**. Buka Laragon lalu klik **Start All**, kemudian refresh browser.
