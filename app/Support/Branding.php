<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class Branding
{
    public const KUNCI = 'logo_path';

    private const CACHE = 'pengaturan.logo_path';

    public static function logo(): string
    {
        $path = self::pathAktif();

        if ($path !== null && ($url = FotoAlat::url($path)) !== null) {
            return $url;
        }

        return asset('images/logo.png');
    }

    public static function pathAktif(): ?string
    {
        try {
            $nilai = Cache::rememberForever(self::CACHE, fn () => (string) DB::table('pengaturan')
                ->where('kunci', self::KUNCI)->value('nilai'));
        } catch (\Throwable) {
            return null; // tabel belum dimigrasi
        }

        return $nilai !== '' ? $nilai : null;
    }

    public static function simpanPath(?string $path): void
    {
        DB::table('pengaturan')->updateOrInsert(
            ['kunci' => self::KUNCI],
            ['nilai' => $path ?? '', 'updated_at' => now()]
        );

        Cache::forget(self::CACHE);
    }
}