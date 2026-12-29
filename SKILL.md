---

### 2. File `SKILL.md` (Versi Final Lengkap)

```markdown
# SKILL — Standar Pengembangan Aplikasi Peminjaman Gedung & Kunjungan DISPUSPA Kabupaten Magelang

Gunakan skill ini setiap kali merancang, menulis kode, atau memodifikasi aplikasi **Peminjaman Gedung & Penjadwalan Kunjungan DISPUSPA Kabupaten Magelang**.

## 1. Prinsip Arsitektur (Wajib)
- **Framework & Stack:** Laravel (terbaru), PostgreSQL (`pgsql`), Redis (`predis` atau `phpredis`), Blade + Tailwind CSS + Alpine.js + FullCalendar.js.
- **Pola MVC Ketat:**
  - `Controller` harus ramping: hanya menerima `FormRequest`, memanggil `Service` (jika ada logika bisnis/anti-bentrok/notif), dan mengembalikan `View` atau `JsonResponse`.
  - Logika bisnis pengecekan bentrok jadwal, generate kode unik (`BK-YYYYMMDD-XXXX` / `KJ-YYYYMMDD-XXXX`), agregasi statistik, dan pengiriman WA **wajib** diletakkan di `app/Services/`.
  - Semua validasi input **wajib** di `app/Http/Requests/`.

## 2. Aturan RBAC & Keamanan
- Gunakan `spatie/laravel-permission` dengan tepat dua role utama:
  - `superadmin`
  - `satpam` (Admin Pencatatan)
- **Route Separation:**
  - `/` dan endpoint JSON kalender publik → tanpa middleware auth, hanya mengembalikan data berstatus `approved` / `is_published = true` (jangan pernah membocorkan nomor HP pribadi atau catatan internal satpam di endpoint publik).
  - `/admin/*` → `middleware(['auth', 'role:superadmin'])`.
  - `/pencatatan/*` → `middleware(['auth', 'role:superadmin|satpam'])`.
- Satpam **dilarang keras** diberi akses hapus data, ubah master ruangan, ubah status approval, atau melihat/mengubah konfigurasi notifikasi WA.

## 3. Aturan Validasi Anti-Bentrok Jadwal (PostgreSQL)
Saat membuat atau menyetujui `room_bookings`:
- Cek apakah `booking_date` ada di `blackout_dates` dengan `scope IN ('all', 'booking')`.
- Cek overlap waktu pada `room_id` dan `booking_date` yang sama dengan status `approved`:
  ```sql
  start_time < :new_end_time AND end_time > :new_start_time