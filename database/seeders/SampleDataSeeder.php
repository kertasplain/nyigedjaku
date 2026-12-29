<?php

namespace Database\Seeders;

use App\Models\BlackoutDate;
use App\Models\Faq;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\SiteSetting;
use App\Models\Testimonial;
use App\Models\User;
use App\Models\VisitSchedule;
use App\Services\SiteSettingService;
use Illuminate\Database\Seeder;

class SampleDataSeeder extends Seeder
{
    public function run(): void
    {
        $superadmin = User::where('email', 'superadmin@dispuspa.magelangkab.go.id')->first();
        $today = now();

        $rooms = collect([
            [
                'name' => 'Aula Utama Literasi',
                'code' => 'AUL-01',
                'capacity' => 150,
                'location' => 'Lantai 2 Gedung Utama DISPUSPA',
                'facilities' => ['AC Sentral', 'Videotron & Proyektor', 'Sound System', 'Podium', 'Wi-Fi', 'Kursi Auditorium'],
                'description' => 'Aula representatif untuk seminar, sosialisasi, bedah buku, dan kegiatan masyarakat skala besar.',
                'is_active' => true,
            ],
            [
                'name' => 'Ruang Rapat Borobudur',
                'code' => 'RPT-01',
                'capacity' => 35,
                'location' => 'Lantai 1 Sayap Timur',
                'facilities' => ['AC', 'Smart TV 75"', 'Papan Tulis Kaca', 'Sound System Meeting', 'Wi-Fi'],
                'description' => 'Ruang rapat nyaman untuk koordinasi instansi, diskusi komunitas, dan rapat teknis.',
                'is_active' => true,
            ],
            [
                'name' => 'Ruang Kegiatan Literasi & Anak',
                'code' => 'LIT-01',
                'capacity' => 60,
                'location' => 'Lantai 1 Area Layanan Anak',
                'facilities' => ['AC', 'Karpet Baca', 'Proyektor', 'Sudut Dongeng', 'Wi-Fi'],
                'description' => 'Ruang edukatif ramah anak untuk mendongeng, lokakarya literasi, dan kunjungan sekolah dasar.',
                'is_active' => true,
            ],
            [
                'name' => 'Galeri Arsip & Diskusi Sumbing',
                'code' => 'GLR-01',
                'capacity' => 45,
                'location' => 'Lantai 2 Sayap Barat',
                'facilities' => ['AC', 'Display Panel Arsip', 'Proyektor', 'Kursi Fleksibel', 'Wi-Fi'],
                'description' => 'Ruang pameran mini kearsipan dan diskusi terbatas bagi pelajar, mahasiswa, dan peneliti.',
                'is_active' => true,
            ],
        ])->map(fn (array $data) => Room::firstOrCreate(['code' => $data['code']], $data));

        $aula = $rooms->firstWhere('code', 'AUL-01');
        $rapat = $rooms->firstWhere('code', 'RPT-01');
        $literasi = $rooms->firstWhere('code', 'LIT-01');

        $bookings = [
            [
                'booking_code' => 'BK-'.$today->format('Ymd').'-0001',
                'room_id' => $aula->id,
                'borrower_name' => 'Budi Santoso',
                'organization' => 'Dinas Pendidikan dan Kebudayaan Kab. Magelang',
                'phone' => '6281234567890',
                'event_title' => 'Workshop Peningkatan Literasi Guru SD',
                'booking_date' => $today->toDateString(),
                'start_time' => '08:30:00',
                'end_time' => '12:00:00',
                'status' => RoomBooking::STATUS_APPROVED,
                'notes' => 'Membutuhkan 100 kursi dan 2 mikrofon nirkabel.',
                'approved_by' => $superadmin?->id,
            ],
            [
                'booking_code' => 'BK-'.$today->copy()->addDays(2)->format('Ymd').'-0001',
                'room_id' => $rapat->id,
                'borrower_name' => 'Rina Kartika',
                'organization' => 'Forum Taman Bacaan Masyarakat Magelang',
                'phone' => '6281298765432',
                'event_title' => 'Rapat Koordinasi Festival Literasi 2027',
                'booking_date' => $today->copy()->addDays(2)->toDateString(),
                'start_time' => '09:00:00',
                'end_time' => '11:30:00',
                'status' => RoomBooking::STATUS_APPROVED,
                'notes' => 'Tata meja model U-shape.',
                'approved_by' => $superadmin?->id,
            ],
            [
                'booking_code' => 'BK-'.$today->copy()->addDays(5)->format('Ymd').'-0001',
                'room_id' => $aula->id,
                'borrower_name' => 'Agus Wijaya',
                'organization' => 'Karang Taruna Kabupaten Magelang',
                'phone' => '6285611223344',
                'event_title' => 'Talkshow Pemuda dan Kewirausahaan Digital',
                'booking_date' => $today->copy()->addDays(5)->toDateString(),
                'start_time' => '13:00:00',
                'end_time' => '16:00:00',
                'status' => RoomBooking::STATUS_PENDING,
                'notes' => 'Surat permohonan resmi akan dibawa saat verifikasi.',
                'approved_by' => null,
            ],
            [
                'booking_code' => 'BK-'.$today->copy()->addDays(7)->format('Ymd').'-0001',
                'room_id' => $literasi->id,
                'borrower_name' => 'Dewi Lestari',
                'organization' => 'HIMPAUDI Kabupaten Magelang',
                'phone' => '6281322334455',
                'event_title' => 'Pelatihan Dongeng Kreatif bagi Pendidik PAUD',
                'booking_date' => $today->copy()->addDays(7)->toDateString(),
                'start_time' => '08:00:00',
                'end_time' => '11:00:00',
                'status' => RoomBooking::STATUS_APPROVED,
                'notes' => null,
                'approved_by' => $superadmin?->id,
            ],
        ];

        foreach ($bookings as $booking) {
            RoomBooking::firstOrCreate(['booking_code' => $booking['booking_code']], $booking);
        }

        $visits = [
            [
                'visit_code' => 'KJ-'.$today->format('Ymd').'-0001',
                'institution_name' => 'SDN Mungkid 1',
                'pic_name' => 'Siti Aminah, S.Pd.',
                'phone' => '6281577889900',
                'visit_date' => $today->toDateString(),
                'start_time' => '09:00:00',
                'end_time' => '11:00:00',
                'estimated_visitors' => 45,
                'actual_visitors' => null,
                'purpose' => 'Wisata literasi kelas 4, membaca bersama, dan tur ruang anak.',
                'status' => VisitSchedule::STATUS_APPROVED,
                'approved_by' => $superadmin?->id,
            ],
            [
                'visit_code' => 'KJ-'.$today->copy()->subDays(4)->format('Ymd').'-0001',
                'institution_name' => 'SMPN 1 Mertoyudan',
                'pic_name' => 'Drs. Hendra Gunawan',
                'phone' => '6281677889911',
                'visit_date' => $today->copy()->subDays(4)->toDateString(),
                'start_time' => '08:30:00',
                'end_time' => '10:30:00',
                'estimated_visitors' => 60,
                'actual_visitors' => 58,
                'purpose' => 'Pengenalan katalog OPAC dan literasi digital untuk OSIS.',
                'status' => VisitSchedule::STATUS_APPROVED,
                'checked_in_at' => $today->copy()->subDays(4)->setTime(8, 25),
                'checked_out_at' => $today->copy()->subDays(4)->setTime(10, 35),
                'security_notes' => 'Rombongan hadir tepat waktu dan tertib.',
                'approved_by' => $superadmin?->id,
            ],
            [
                'visit_code' => 'KJ-'.$today->copy()->addDays(3)->format('Ymd').'-0001',
                'institution_name' => 'TK Pertiwi Sawitan',
                'pic_name' => 'Sri Wahyuni',
                'phone' => '6281788990022',
                'visit_date' => $today->copy()->addDays(3)->toDateString(),
                'start_time' => '08:00:00',
                'end_time' => '09:30:00',
                'estimated_visitors' => 30,
                'actual_visitors' => null,
                'purpose' => 'Sesi mendongeng dan pengenalan buku bergambar.',
                'status' => VisitSchedule::STATUS_APPROVED,
                'approved_by' => $superadmin?->id,
            ],
            [
                'visit_code' => 'KJ-'.$today->copy()->addDays(6)->format('Ymd').'-0001',
                'institution_name' => 'SMAN 1 Kota Mungkid',
                'pic_name' => 'Fajar Nugroho, M.Pd.',
                'phone' => '6281899001133',
                'visit_date' => $today->copy()->addDays(6)->toDateString(),
                'start_time' => '10:00:00',
                'end_time' => '12:00:00',
                'estimated_visitors' => 40,
                'actual_visitors' => null,
                'purpose' => 'Kunjungan ekstrakurikuler jurnalistik dan riset arsip daerah.',
                'status' => VisitSchedule::STATUS_PENDING,
                'approved_by' => null,
            ],
        ];

        foreach ($visits as $visit) {
            VisitSchedule::firstOrCreate(['visit_code' => $visit['visit_code']], $visit);
        }

        $blackouts = [
            [
                'date' => $today->copy()->addDays(14)->toDateString(),
                'reason' => 'Pemeliharaan Jaringan Listrik dan AC Gedung Utama',
                'scope' => BlackoutDate::SCOPE_ALL,
            ],
            [
                'date' => $today->copy()->addDays(21)->toDateString(),
                'reason' => 'Stock Opname Koleksi Perpustakaan',
                'scope' => BlackoutDate::SCOPE_VISIT,
            ],
        ];

        foreach ($blackouts as $blackout) {
            BlackoutDate::firstOrCreate(['date' => $blackout['date']], $blackout);
        }

        if (Testimonial::count() === 0) {
            Testimonial::insert([
                [
                    'sender_name' => 'Siti Aminah, S.Pd.',
                    'institution_name' => 'SDN Mungkid 1',
                    'rating' => 5,
                    'message' => 'Anak-anak sangat antusias mengikuti sesi wisata literasi di DISPUSPA. Fasilitas ruang baca anak bersih, nyaman, dan petugasnya ramah sekali.',
                    'is_published' => true,
                    'sort_order' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'sender_name' => 'Drs. Hendra Gunawan',
                    'institution_name' => 'SMPN 1 Mertoyudan',
                    'rating' => 5,
                    'message' => 'Penjadwalan kunjungan sangat mudah dan transparan. Kami bisa langsung mengecek tanggal kosong dari kalender publik sebelum mengajukan surat.',
                    'is_published' => true,
                    'sort_order' => 2,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'sender_name' => 'Rina Kartika',
                    'institution_name' => 'Forum TBM Kabupaten Magelang',
                    'rating' => 5,
                    'message' => 'Ruang Rapat Borobudur sangat mendukung kegiatan koordinasi komunitas literasi kami. AC dingin, proyektor jernih, dan proses persetujuannya cepat.',
                    'is_published' => true,
                    'sort_order' => 3,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'sender_name' => 'Budi Santoso',
                    'institution_name' => 'Disdikbud Kab. Magelang',
                    'rating' => 4,
                    'message' => 'Aula Utama Literasi memadai untuk kegiatan workshop guru se-kabupaten. Notifikasi WhatsApp sangat membantu konfirmasi jadwal.',
                    'is_published' => true,
                    'sort_order' => 4,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }

        if (Faq::count() === 0) {
            Faq::insert([
                [
                    'question' => 'Siapa saja yang dapat mengajukan peminjaman gedung/ruangan di DISPUSPA Kabupaten Magelang?',
                    'answer' => 'Instansi pemerintah, satuan pendidikan, organisasi kemasyarakatan, komunitas literasi, maupun masyarakat umum yang menyelenggarakan kegiatan edukatif, literasi, sosial, atau non-komersial sesuai ketentuan berlaku.',
                    'is_published' => true,
                    'sort_order' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'question' => 'Apakah ada biaya untuk peminjaman gedung dan kunjungan perpustakaan?',
                    'answer' => 'Seluruh layanan kunjungan perpustakaan dan peminjaman ruangan untuk kegiatan literasi serta pendidikan yang disetujui oleh DISPUSPA Kabupaten Magelang tidak dipungut biaya (gratis).',
                    'is_published' => true,
                    'sort_order' => 2,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'question' => 'Berapa hari sebelumnya pengajuan harus dilakukan?',
                    'answer' => 'Pengajuan peminjaman gedung atau jadwal kunjungan sebaiknya dilakukan minimal 3 hingga 7 hari kerja sebelum tanggal kegiatan agar petugas memiliki waktu memverifikasi ketersediaan ruangan.',
                    'is_published' => true,
                    'sort_order' => 3,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'question' => 'Bagaimana cara mengetahui apakah pengajuan saya sudah disetujui?',
                    'answer' => 'Sistem akan mengirimkan notifikasi WhatsApp otomatis ke nomor pemohon/PIC setelah pengajuan diverifikasi (disetujui, ditolak, atau dibatalkan), lengkap dengan kode booking/kunjungan unik. Jadwal yang disetujui juga tampil pada kalender publik.',
                    'is_published' => true,
                    'sort_order' => 4,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'question' => 'Apa saja tata tertib saat menggunakan ruangan atau berkunjung?',
                    'answer' => 'Peserta wajib melapor ke petugas keamanan (check-in) saat kedatangan dan melapor kembali (check-out) saat selesai, menjaga kebersihan, ketertiban, keamanan fasilitas ruangan, serta dilarang merokok di dalam area gedung.',
                    'is_published' => true,
                    'sort_order' => 5,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }

        if (SiteSetting::count() === 0) {
            foreach (SiteSettingService::defaults() as $key => $value) {
                SiteSetting::firstOrCreate(['key' => $key], ['value' => $value]);
            }
        }
    }
}
