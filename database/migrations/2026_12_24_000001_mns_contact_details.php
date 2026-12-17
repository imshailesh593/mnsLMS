<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Real MNS Institute contact details (as published on mnsinstitutejobs.com/contact).
 * Only replaces values that are still the original stock placeholders.
 */
return new class extends Migration
{
    private const EMAIL = 'info@mnsinstitute.com';
    private const PHONE = '+91 87008 25077';
    private const ADDRESS = 'Auckland, New Zealand & New Delhi, India';

    public function up(): void
    {
        if (DB::getSchemaBuilder()->hasTable('settings')) {
            $this->setting('system_email', self::EMAIL, ['sandipani@gmail.com']);
            $this->setting('phone', self::PHONE, ['+143-52-9933631']);
            $this->setting('address', self::ADDRESS, ['Sydney, Australia']);
        }

        if (DB::getSchemaBuilder()->hasTable('frontend_settings')) {
            $row = DB::table('frontend_settings')->where('key', 'contact_info')->value('value');
            $info = json_decode((string) $row, true) ?: [];
            if (($info['email'] ?? '') === '' || str_contains($info['email'] ?? '', 'sandipani') || ($info['phone'] ?? '') === '67564345676') {
                $info = array_merge($info, [
                    'email' => self::EMAIL, 'phone' => self::PHONE, 'address' => self::ADDRESS,
                    'location' => 'Auckland, New Zealand',
                ]);
                $this->front('contact_info', json_encode($info, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            }
            // Generic placeholder social links -> real ones (or blank to hide the icon)
            foreach (['facebook' => 'https://facebook.com', 'twitter' => 'https://twitter.com', 'linkedin' => 'https://linkedin.com'] as $k => $stock) {
                if (DB::table('frontend_settings')->where('key', $k)->value('value') === $stock) {
                    $this->front($k, '');
                }
            }
            if (!DB::table('frontend_settings')->where('key', 'instagram')->exists()) {
                $this->front('instagram', 'https://www.instagram.com/mnsinstitute');
            }
            if (!DB::table('frontend_settings')->where('key', 'youtube')->exists()) {
                $this->front('youtube', 'https://youtube.com/@mednursingsolution');
            }
            if (!DB::table('frontend_settings')->where('key', 'whatsapp')->exists()) {
                $this->front('whatsapp', 'https://wa.me/918700825077');
            }
        }
    }

    public function down(): void
    {
    }

    private function setting(string $type, string $value, array $stock): void
    {
        $current = DB::table('settings')->where('type', $type)->value('description');
        if ($current === null) {
            DB::table('settings')->insert(['type' => $type, 'description' => $value]);
        } elseif (in_array($current, $stock, true) || trim((string) $current) === '') {
            DB::table('settings')->where('type', $type)->update(['description' => $value]);
        }
    }

    private function front(string $key, string $value): void
    {
        DB::table('frontend_settings')->where('key', $key)->exists()
            ? DB::table('frontend_settings')->where('key', $key)->update(['value' => $value])
            : DB::table('frontend_settings')->insert(['key' => $key, 'value' => $value]);
    }
};
