# Panduan Maintenance — Yara Footwear

Dokumen ini berisi langkah-langkah operasional dan maintenance harian, mingguan, deployment, serta penanganan masalah untuk projek **Yara Footwear** (Laravel 13, Livewire 3, Filament, PostgreSQL, Redis, Midtrans, Biteship).

---

## 1. Arsitektur Container (Docker)

Berdasarkan `docker-compose.yml`, layanan yang berjalan adalah:

| Container | Fungsi |
| :--- | :--- |
| `yara_app` | PHP-FPM / aplikasi Laravel |
| `yara_queue` | Queue worker (`php artisan queue:work --tries=3 --timeout=90`) untuk job Biteship & listener |
| `yara_nginx` | Web server (port `8000` pada environment lokal) |
| `yara_db` | PostgreSQL 17 (`yara_footwear`) |
| `yara_redis` | Session, cache, dan antrean queue |
| `yara_ngrok` | Tunnel webhook untuk development lokal (inspector di `http://localhost:4040`) |

### Perintah Dasar Docker
```bash
# Cek status semua container
docker compose ps

# Menyalakan / menghentikan semua container
docker compose up -d
docker compose down

# Restart container tertentu (wajib setelah ubah .env atau deploy kode baru)
docker compose restart app queue
```

---

## 2. Checklist Deployment / Update Kode & `.env`

Setiap kali menarik update kode (`git pull`) atau mengubah `.env`:

1. **Clear & rebuild cache Laravel**
   ```bash
   docker compose exec -T app php artisan config:clear
   docker compose exec -T app php artisan view:clear
   docker compose exec -T app php artisan route:clear
   ```
   *(Di production, setelah `config:clear` bisa jalankan `php artisan optimize` jika diperlukan).*

2. **Jalankan migrasi database (jika ada)**
   ```bash
   docker compose exec -T app php artisan migrate --force
   ```

3. **Build ulang asset Vite / Tailwind (jika ada perubahan CSS/JS/Blade)**
   ```bash
   docker run --rm -u $(id -u):$(id -g) -v "$PWD":/app -w /app node:22 sh -c "npm ci && npm run build"
   ```

4. **Restart queue worker (WAJIB)**
   `yara_queue` menjalankan `queue:work` yang menyimpan kode & `.env` di memori. Selalu restart setelah update:
   ```bash
   docker compose exec -T app php artisan queue:restart
   # atau restart containernya langsung:
   docker compose restart queue app
   ```

---

## 3. Maintenance Berkala

### A. Cek Log & Queue Error
```bash
# Pantau log worker queue secara real-time
docker compose logs -f queue

# Pantau log Laravel
docker compose exec -T app tail -n 100 storage/logs/laravel.log

# Cek job yang gagal di database
docker compose exec -T app php artisan queue:failed

# Retry semua failed jobs (jika error bersifat sementara, mis. API timeout)
docker compose exec -T app php artisan queue:retry all
```

### B. Pembersihan Gambar Produk Yatim (`CleanOrphanedProductImages`)
Menghapus file gambar produk di storage yang sudah tidak terhubung ke produk manapun:
```bash
docker compose exec -T app php artisan products:cleanup-orphaned-images
```
*(Jalankan secara berkala, misal sebulan sekali, atau cek opsi command dengan `--help`).*

### C. Pelepasan Stok Order Kedaluwarsa (`orders:release-expired`)
Di `routes/console.php`, command `orders:release-expired` dijadwalkan setiap 5 menit untuk melepas stok order `pending` yang melewati `expires_at`.
- Pastikan cron/scheduler berjalan di server production:
  ```cron
  * * * * * cd /path/to/yara-footwear && php artisan schedule:run >> /dev/null 2>&1
  ```
- Untuk menjalankan manual:
  ```bash
  docker compose exec -T app php artisan orders:release-expired
  ```

### D. Backup Database PostgreSQL
Disarankan backup harian sebelum deploy atau secara terjadwal:
```bash
# Backup ke file .sql
docker compose exec -T db pg_dump -U yara_user yara_footwear > backup_$(date +%Y%m%d_%H%M%S).sql

# Restore dari file .sql (hati-hati, menimpa data)
cat backup_file.sql | docker compose exec -T db psql -U yara_user yara_footwear
```

---

## 4. Maintenance Integrasi Pengiriman (Biteship)

### Variabel `.env` Penting
- **Production:**
  - `APP_ENV=production`
  - `BITESHIP_API_KEY=biteship_live....`
  - `BITESHIP_MOCK=false` *(Catatan: di `AppServiceProvider`, `MockBiteshipClient` juga sudah dikunci mati saat `APP_ENV=production`)*
  - `BITESHIP_COURIER_FILTER=jne,jnt` *(sesuaikan dengan kurir yang aktif di Dashboard Biteship)*
  - `BITESHIP_WEBHOOK_SIGNATURE_KEY` & `BITESHIP_WEBHOOK_SIGNATURE_SECRET` *(harus sama persis dengan Dashboard Biteship)*
- **Origin Toko:** `BITESHIP_ORIGIN_AREA_ID`, `BITESHIP_ORIGIN_CONTACT_NAME`, `BITESHIP_ORIGIN_CONTACT_PHONE`, `BITESHIP_ORIGIN_ADDRESS`.

### Jika Order Sudah `paid` Tetapi Resi Belum Muncul
1. **Cek apakah `yara_queue` berjalan** (`docker compose ps`) dan cek `docker compose logs --tail=50 queue`.
2. **Cek failed jobs**: `docker compose exec -T app php artisan queue:failed`.
   - Penyebab umum: saldo Biteship habis, API key salah/kedaluwarsa, atau `destination_area_id` tidak valid.
3. **Pemulihan via Admin Panel (`/admin/orders`)**:
   - Untuk order `paid` yang belum memiliki `biteshipOrder`, klik aksi **Buat Resi Biteship**.
   - Jika order Biteship sudah terbuat tetapi resi belum masuk, customer bisa membuka halaman **Lacak Pesanan** (`/pesanan/{order_code}/lacak`) yang otomatis memanggil `syncMissingWaybill()` sebagai fallback webhook.
4. **Cek Webhook Biteship**:
   - Endpoint: `POST /biteship/webhook`
   - Lokal: cek inspector ngrok di `http://localhost:4040` (pastikan respons `200 OK`, bukan `401` signature mismatch).

---

## 5. Maintenance Integrasi Pembayaran (Midtrans)

- **Production:**
  - `MIDTRANS_IS_PRODUCTION=true`
  - Gunakan `MIDTRANS_SERVER_KEY` dan `MIDTRANS_CLIENT_KEY` production (bukan `SB-Mid-...`).
- **Webhook Midtrans:**
  - Endpoint: `POST /midtrans/callback`
  - Pastikan Notification URL di Dashboard Midtrans mengarah ke domain production `https://domain-kamu.com/midtrans/callback`.
- **Fallback jika webhook Midtrans terlambat:**
  - Halaman `/checkout/finish` memanggil `MidtransService::refreshOrderStatus($order)` langsung ke API Midtrans.

---

## 6. Menambah Kurir Baru

1. Aktifkan kurir di **Dashboard Biteship**.
2. Tambahkan kode kurir ke `.env` pada `BITESHIP_COURIER_FILTER` (mis. `jne,jnt,anteraja`).
3. Simpan logo kurir di `public/img/logo-<kurir>.png` dan daftarkan di array kurir pada `resources/views/livewire/checkout.blade.php`.
4. Jalankan `docker compose exec -T app php artisan config:clear && docker compose restart app queue`.

---

## 7. Pengujian Sebelum Rilis

```bash
# Jalankan feature test Biteship (menggunakan MockBiteshipClient)
docker compose exec -T app php artisan test tests/Feature/BiteshipShipmentTest.php

# Jalankan seluruh test suite
docker compose exec -T app php artisan test
```
