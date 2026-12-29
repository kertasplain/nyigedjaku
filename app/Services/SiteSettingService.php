<?php

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

class SiteSettingService
{
    public const CACHE_KEY = 'public:site_settings';

    /**
     * @var array<string, mixed>|null
     */
    private ?array $memoized = null;

    /**
     * @return array<string, string|null>
     */
    public static function defaults(): array
    {
        return [
            'app_name' => 'DISPUSPA Kab. Magelang',
            'app_tagline' => 'Peminjaman Gedung & Jadwal Kunjungan',
            'institution_full_name' => 'Dinas Perpustakaan dan Kearsipan Kabupaten Magelang',
            'app_url' => rtrim((string) config('app.url', 'http://localhost:8000'), '/'),
            'address' => 'Jl. Letnan Tukiyat No. 2, Kota Mungkid, Kabupaten Magelang, Jawa Tengah',
            'contact_phone' => '',
            'contact_email' => 'dispuspa@magelangkab.go.id',
            'operating_hours' => 'Senin - Kamis: 08.00 - 15.30 WIB | Jumat: 08.00 - 11.30 WIB',
            'hero_badge' => 'Layanan Terpadu DISPUSPA Kabupaten Magelang',
            'hero_title' => 'Peminjaman Gedung & Penjadwalan Kunjungan Perpustakaan',
            'hero_description' => 'Cek ketersediaan jadwal kunjungan sekolah/instansi serta peminjaman aula dan ruang literasi secara real-time, transparan, dan tanpa login.',
            'calendar_section_title' => 'Kalender Ketersediaan Layanan',
            'calendar_section_subtitle' => 'Pilih tab di bawah untuk melihat jadwal kunjungan perpustakaan dan peminjaman gedung secara terpisah.',
            'monitoring_section_title' => 'Monitoring Status Pengajuan',
            'monitoring_section_subtitle' => 'Pantau progres verifikasi peminjaman gedung dan jadwal kunjungan secara transparan menggunakan kode pengajuan atau nama instansi.',
            'testimonial_section_title' => 'Testimoni Kunjungan & Peminjaman',
            'testimonial_section_subtitle' => 'Pengalaman sekolah, instansi, dan komunitas yang telah memanfaatkan layanan DISPUSPA Kabupaten Magelang.',
            'faq_section_title' => 'FAQ Peminjaman Gedung & Kunjungan',
            'faq_section_subtitle' => 'Pertanyaan yang sering diajukan seputar syarat, prosedur, dan tata tertib layanan.',
            'footer_note' => 'Layanan publik transparan & terpadu.',
            'login_title' => 'Panel Internal DISPUSPA',
            'login_subtitle' => 'Kabupaten Magelang — Khusus Petugas & Verifikator Internal',
            'wa_webhook_keywords' => (string) config('services.whatsapp.webhook_keywords', 'ajukan,pengajuan,pinjam,peminjaman,kunjungan,formulir,form,daftar'),
            'logo_path' => null,
            'logo_updated_at' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        if ($this->memoized !== null) {
            return $this->memoized;
        }

        $defaults = self::defaults();
        $stored = $this->loadStored();

        $merged = array_merge($defaults, $stored);

        foreach ($defaults as $key => $defaultValue) {
            if (! array_key_exists($key, $merged) || ($merged[$key] === null && $defaultValue !== null)) {
                $merged[$key] = $defaultValue;
            }
        }

        $logoPath = $merged['logo_path'] ?? null;
        $merged['logo_url'] = is_string($logoPath) && $logoPath !== ''
            ? route('branding.logo', ['v' => $merged['logo_updated_at'] ?? '1'])
            : null;
        $merged['favicon_url'] = $merged['logo_url'] ?? route('branding.favicon');

        $this->memoized = $merged;

        return $merged;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        return $all[$key] ?? $default;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function update(array $data, ?UploadedFile $logo = null, bool $removeLogo = false): array
    {
        $current = $this->all();
        $allowedKeys = array_keys(self::defaults());

        $updates = [];
        foreach ($allowedKeys as $key) {
            if (in_array($key, ['logo_path', 'logo_updated_at'], true)) {
                continue;
            }

            if (array_key_exists($key, $data)) {
                $value = $data[$key];
                if ($key === 'app_url' && is_string($value)) {
                    $value = rtrim(trim($value), '/');
                }
                $updates[$key] = is_string($value) ? trim($value) : $value;
            }
        }

        $oldLogoPath = is_string($current['logo_path'] ?? null) ? $current['logo_path'] : null;

        if ($logo !== null) {
            $newLogoPath = Storage::disk('local')->putFile('branding', $logo);
            $updates['logo_path'] = $newLogoPath;
            $updates['logo_updated_at'] = (string) now()->timestamp;

            if ($oldLogoPath && $oldLogoPath !== $newLogoPath && Storage::disk('local')->exists($oldLogoPath)) {
                Storage::disk('local')->delete($oldLogoPath);
            }
        } elseif ($removeLogo) {
            $updates['logo_path'] = null;
            $updates['logo_updated_at'] = null;

            if ($oldLogoPath && Storage::disk('local')->exists($oldLogoPath)) {
                Storage::disk('local')->delete($oldLogoPath);
            }
        }

        foreach ($updates as $key => $value) {
            SiteSetting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $value]
            );
        }

        $this->forgetCache();

        return $this->all();
    }

    public static function normalizeWebhookKeywords(string $raw): string
    {
        $parts = preg_split('/[,\r\n]+/', $raw) ?: [];
        $normalized = [];

        foreach ($parts as $part) {
            $keyword = mb_strtolower(trim($part));
            if ($keyword !== '' && ! in_array($keyword, $normalized, true)) {
                $normalized[] = $keyword;
            }
        }

        return implode(', ', $normalized);
    }

    public function getWebhookKeywords(): string
    {
        $stored = $this->loadStored();
        $value = trim((string) ($stored['wa_webhook_keywords'] ?? ''));

        if ($value !== '') {
            return $value;
        }

        return trim((string) config('services.whatsapp.webhook_keywords', 'ajukan,pengajuan,pinjam,peminjaman,kunjungan,formulir,form,daftar'));
    }

    public function forgetCache(): void
    {
        $this->memoized = null;
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return array<string, string|null>
     */
    private function loadStored(): array
    {
        try {
            $cached = Cache::remember(self::CACHE_KEY, now()->addHour(), function (): array {
                if (! Schema::hasTable('site_settings')) {
                    return [];
                }

                return SiteSetting::query()
                    ->pluck('value', 'key')
                    ->all();
            });

            if (! is_array($cached)) {
                $this->forgetCache();

                if (! Schema::hasTable('site_settings')) {
                    return [];
                }

                $cached = SiteSetting::query()
                    ->pluck('value', 'key')
                    ->all();

                Cache::put(self::CACHE_KEY, $cached, now()->addHour());
            }

            return $cached;
        } catch (Throwable) {
            return [];
        }
    }
}
