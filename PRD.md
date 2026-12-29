# PRD — Sistem Peminjaman Gedung & Penjadwalan Kunjungan DISPUSPA Kabupaten Magelang

## 1. Tujuan & Gambaran Umum
Membangun aplikasi web terpadu untuk **Dinas Perpustakaan dan Kearsipan Kabupaten Magelang (DISPUSPA)** yang mengelola:
- **Peminjaman Gedung/Ruangan** (aula, ruang rapat, ruang kegiatan literasi, dll.).
- **Penjadwalan Kunjungan Perpustakaan** (kunjungan sekolah, instansi, komunitas, wisata literasi).

Aplikasi menyediakan **halaman publik (tanpa login)** agar masyarakat bisa melihat kalender ketersediaan secara terpisah, data statistik kunjungan, testimoni, serta FAQ peminjaman gedung, dan **panel internal berbasis RBAC** untuk pengelolaan, notifikasi WhatsApp otomatis, serta pencatatan kehadiran di lapangan.

---

## 2. Tech Stack & Arsitektur
- **Framework:** Laravel (versi terbaru) — pola arsitektur **MVC** ketat (`Model` → `Controller` → `View` + `FormRequest` & `Service`).
- **Database Utama:** PostgreSQL (`pdo_pgsql`) dengan constraint/index anti-bentrok jadwal.
- **Cache, Session & Queue:** Redis (cache statistik publik, cache kalender, session, dan **queue async** untuk notifikasi WhatsApp).
- **Frontend:** Blade + Tailwind CSS + Alpine.js + FullCalendar.js (dua instance kalender terpisah).
- **RBAC:** `spatie/laravel-permission` (2 role inti: `superadmin` dan `satpam`).
- **Notifikasi:** HTTP Client Laravel ke Gateway WhatsApp pilihan (Fonnte / Wablas / WAHA self-hosted / API resmi) yang dikonfigurasi lewat `.env`.

---

## 3. Role & Hak Akses (RBAC)

| Role | Deskripsi | Hak Akses Utama |
|---|---|---|
| **Publik (Guest)** | Tanpa login | Melihat dashboard publik (tab Jadwal Kunjungan & tab Peminjaman Gedung), dua kalender terpisah, statistik kunjungan, testimoni kunjungan, dan FAQ peminjaman gedung. |
| **Superadmin** | Pengelola utama DISPUSPA | Full CRUD master ruangan/gedung, verifikasi/approve/reject pengajuan peminjaman & kunjungan, kelola blackout dates, kelola testimoni & FAQ, kelola akun satpam, pantau log notifikasi WA, dan lihat laporan/rekap. |
| **Admin Pencatatan (Satpam)** | Petugas lapangan/gerbang | **Read-only** jadwal kunjungan & peminjaman gedung yang sudah disetujui; **Create/Update** status check-in/check-out (kedatangan & selesai), catatan keamanan/kondisi gedung, serta jumlah realisasi peserta/pengunjung. Tidak dapat mengubah master data atau menghapus jadwal. |

---

## 4. Fitur Utama

### A. Frontend / Dashboard Publik (Tanpa Login)
1. **Navigasi Tab Terpisah di Dashboard:**
   - **Tab 1 — Jadwal Kunjungan:** Menampilkan ringkasan jadwal kunjungan mendatang & **Kalender Penjadwalan Kunjungan** sendiri.
   - **Tab 2 — Peminjaman Gedung:** Menampilkan daftar ruang/gedung tersedia & **Kalender Peminjaman Gedung** sendiri.
2. **Statistik & Data Kunjungan:**
   - Total kunjungan bulan ini / tahun ini, total pengunjung/peserta, dan jumlah peminjaman gedung aktif (di-cache di Redis).
3. **Testimoni Kunjungan:**
   - Daftar testimoni terpilih dari sekolah/instansi/komunitas yang pernah berkunjung (dikelola Superadmin).
4. **FAQ Peminjaman Gedung:**
   - Accordion tanya-jawab seputar syarat, prosedur, kapasitas, dan aturan peminjaman gedung DISPUSPA.

### B. Panel Internal (Wajib Login)
1. **Manajemen Gedung/Ruang (Superadmin):** CRUD ruangan, kapasitas, fasilitas, dan status aktif.
2. **Manajemen Peminjaman Gedung:** Pengajuan/input jadwal, **validasi anti-bentrok** (`tanggal` + `rentang jam` + `room_id`), persetujuan (`pending` / `approved` / `rejected` / `cancelled`), dan kode booking unik (`BK-YYYYMMDD-XXXX`).
3. **Manajemen Jadwal Kunjungan:** Input/verifikasi kunjungan (instansi/sekolah, PIC, nomor kontak, estimasi peserta, tanggal & sesi jam), serta kode kunjungan unik (`KJ-YYYYMMDD-XXXX`).
4. **Tanggal Libur / Blackout Dates (Superadmin):** Blokir tanggal tertentu agar tidak bisa dijadwalkan.
5. **Pencatatan Lapangan (Satpam):**
   - Daftar jadwal hari ini (kunjungan & peminjaman gedung).
   - Tombol cepat **Check-in** (tiba) & **Check-out** (selesai), input realisasi jumlah peserta, dan catatan lapangan/kondisi ruang.
6. **Manajemen Konten Publik (Superadmin):** CRUD Testimoni Kunjungan & FAQ Peminjaman Gedung.

### C. Notifikasi WhatsApp (Async via Redis Queue)
- **Trigger Otomatis:**
  1. **Pengajuan Baru Masuk** → Kirim notif ke nomor/grup admin (`WA_ADMIN_PHONE`).
  2. **Status Disetujui / Ditolak / Dibatalkan** → Kirim notif ke pemohon/PIC (`phone`) lengkap dengan kode booking/kunjungan, tanggal, jam, dan lokasi ruangan.
  3. **Pengingat H-1 (Scheduled Command)** → Opsional, kirim pengingat otomatis sehari sebelum jadwal kunjungan atau peminjaman gedung.
- **Keandalan:** Pengiriman diproses melalui **Laravel Queue (Redis)** sehingga tidak memperlambat response web.
- **Provider-Agnostic:** Menggunakan HTTP client (`Http::`) yang mudah diarahkan ke gateway WA pilihan cukup lewat `.env`.

---

## 5. Skema Database Inti (PostgreSQL)

1. **`users`** — akun login (`id`, `name`, `email`, `password`, `is_active`, timestamps) + tabel Spatie Permission.
2. **`rooms`** — master gedung/ruangan (`id`, `name`, `code`, `capacity`, `location`, `facilities` JSONB, `is_active`, timestamps).
3. **`room_bookings`** — peminjaman gedung (`id`, `booking_code` unique, `room_id` FK, `borrower_name`, `organization`, `phone`, `event_title`, `booking_date`, `start_time`, `end_time`, `status`, `notes`, `checked_in_at`, `checked_out_at`, `security_notes`, `recorded_by` FK users nullable, `approved_by` FK users nullable, timestamps).
4. **`visit_schedules`** — jadwal kunjungan (`id`, `visit_code` unique, `institution_name`, `pic_name`, `phone`, `visit_date`, `start_time`, `end_time`, `estimated_visitors`, `actual_visitors` nullable, `purpose`, `status`, `checked_in_at`, `checked_out_at`, `security_notes`, `recorded_by` FK users nullable, `approved_by` FK users nullable, timestamps).
5. **`blackout_dates`** — tanggal tutup/libur (`id`, `date` unique, `reason`, `scope` [`all` | `booking` | `visit`], timestamps).
6. **`testimonials`** — testimoni kunjungan (`id`, `sender_name`, `institution_name`, `rating` 1-5, `message`, `is_published` bool, `sort_order`, timestamps).
7. **`faqs`** — FAQ peminjaman gedung (`id`, `question`, `answer`, `is_published` bool, `sort_order`, timestamps).
8. **`notification_logs`** — log notifikasi WhatsApp (`id`, `notifiable_type`, `notifiable_id`, `recipient_phone`, `event` [`submitted` | `approved` | `rejected` | `cancelled` | `reminder_h1`], `message` text, `status` [`pending` | `sent` | `failed`], `response_body` text nullable, `sent_at` timestamp nullable, timestamps).

*Indexing wajib di PostgreSQL:*
- Index komposit `(room_id, booking_date, start_time, end_time)` pada `room_bookings`.
- Index komposit `(visit_date, start_time, end_time)` pada `visit_schedules`.
- Index `(status, is_published)` untuk query cepat halaman publik.
- Index polymorphic `(notifiable_type, notifiable_id)` dan `(status)` pada `notification_logs`.

---

## 6. Strategi Caching & Queue (Redis)
- `public:stats`: statistik agregat kunjungan & peminjaman (TTL 10 menit, di-invalidate saat status berubah / check-in).
- `public:calendar:visits:{YYYY-MM}`: event JSON kalender kunjungan per bulan.
- `public:calendar:bookings:{YYYY-MM}`: event JSON kalender peminjaman gedung per bulan.
- `public:testimonials` & `public:faqs`: di-invalidate otomatis lewat Model Observer / Controller saat Superadmin menambah/mengubah data.
- `QUEUE_CONNECTION=redis`: memproses `SendWhatsAppNotificationJob`.

---

## 7. Konfigurasi `.env` Wajib
```env
DB_CONNECTION=pgsql
CACHE_STORE=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis

WA_ENABLED=true
WA_API_URL=https://api-gateway-wa-kamu/send
WA_API_TOKEN=your_token_here
WA_ADMIN_PHONE=628xxxxxxxxxx