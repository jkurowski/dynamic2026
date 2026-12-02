<?php

namespace App\Console\Commands\Concerns;

use App\Models\Investment;
use Illuminate\Support\Facades\File;

/**
 * Zdjęcia kart i nagłówków inwestycji z materiałów klienta (database/demo/portfolio, przygotowane
 * 2026-12-02: karta 1686x928, nagłówek do 2038x1300, JPG + WebP) - kopiowane tam, skąd czyta je front.
 */
trait ZdjeciaPortfolio
{
    private function kartaZPortfolio(string $slug): ?string
    {
        return $this->kopiujZPortfolio("{$slug}-karta", Investment::KATALOG_KART, "demo-{$slug}");
    }

    private function naglowekZPortfolio(string $slug): ?string
    {
        return $this->kopiujZPortfolio("{$slug}-naglowek", 'investment/header/', "demo-{$slug}");
    }

    private function kopiujZPortfolio(string $zrodlo, string $katalog, string $nazwa): ?string
    {
        $jpg = base_path("database/demo/portfolio/{$zrodlo}.jpg");
        if (!File::isFile($jpg)) {
            return null;
        }

        File::ensureDirectoryExists(public_path($katalog . 'webp'));
        File::copy($jpg, public_path($katalog . $nazwa . '.jpg'));
        File::copy(base_path("database/demo/portfolio/{$zrodlo}.webp"), public_path($katalog . 'webp/' . $nazwa . '.webp'));

        return $nazwa . '.jpg';
    }
}
