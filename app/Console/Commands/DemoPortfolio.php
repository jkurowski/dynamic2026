<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\ZdjeciaPortfolio;
use App\Models\Investment;
use App\Models\Property;
use App\Models\PropertyPrice;
use App\Models\PropertyPriceComponent;
use App\Services\InvestmentService;
use App\Services\PropertyService;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Materiały klienta z 1-2.12.2026 (pCloud „KRH” + „LV i ZP”, dane z konstancinriversidehouse.pl):
 *  - Konstancin Riverside House: podstrona u nas zamiast „WKRÓTCE” - 4 wille (2 bliźniaki, etap I, ul. Nadrzeczna)
 *    z cenami, statusami, działkami, historią cen, rzutami i kartami PDF, plan osiedla z obrysami domów
 *    (z mapy na konstancinriversidehouse.pl/wybierz-wille/);
 *  - Zespół willowy Falenty i Mysiadło - „w przygotowaniu” (status 3), bez sprzedaży (decyzja klienta 29.11);
 *  - Zielona Polana - nowe zdjęcie karty.
 *
 *   php artisan demo:portfolio     (po demo:hygge)
 *
 * Można puścić ponownie - inwestycje szuka po slugu, domy po numerze. Bez zdarzeń modeli (jak demo:hygge).
 */
class DemoPortfolio extends Command
{
    use ZdjeciaPortfolio;

    protected $signature = 'demo:portfolio';

    protected $description = 'Demo: Konstancin Riverside House (4 wille + plan), Falenty i Mysiadło w przygotowaniu (database/demo)';

    private const KATALOG = 'database/demo/konstancin/';

    private const SLUG = 'konstancin-riverside-house';

    /**
     * Wille z konstancinriversidehouse.pl/wybierz-wille/ (stan 02.12.2026): numer => [status, działka, cena, historia cen
     * od najnowszej]. Status: 1 wolne, 2 rezerwacja, 3 sprzedane. Pow. sprzedaży 173,2 m² (użytkowa 141,8 m²),
     * 5 pokoi (salon z kuchnią + 4 pokoje), balkon 6 m², garaż - z kart lokali.
     */
    private const WILLE = [
        '1/1' => [2, 498, 2390000, [['2025-09-10 19:39:30', 2390000], ['2025-09-10 19:39:00', 2590000]]],
        '1/2' => [1, 478, 2440000, [['2025-09-10 19:51:00', 2440000], ['2025-09-10 19:50:00', 2690000]]],
        '2/1' => [1, 476, 2490000, [['2025-09-10 20:00:00', 2490000], ['2025-09-10 19:59:00', 2790000]]],
        '2/2' => [1, 548, 2540000, [['2025-09-10 20:06:00', 2540000], ['2025-09-10 20:05:00', 2890000]]],
    ];

    public function handle(PropertyService $propertyService, InvestmentService $investmentService): int
    {
        if (!Investment::where('slug', self::SLUG)->exists()) {
            $this->error('Brak inwestycji ' . self::SLUG . ' - najpierw php artisan demo:hygge');

            return self::FAILURE;
        }

        $obrysy = json_decode(File::get(base_path(self::KATALOG . 'obrysy.json')), true);

        Property::withoutEvents(function () use ($propertyService, $obrysy) {
            Investment::withoutEvents(function () use ($propertyService, $obrysy) {
                DB::transaction(function () use ($propertyService, $obrysy) {
                    $konstancin = $this->konstancin();
                    $this->wille($konstancin, $obrysy, $propertyService);
                    $this->wPrzygotowaniu();

                    $zielonaPolana = Investment::where('slug', 'zespol-willowy-zielona-polana')->first();
                    if ($zielonaPolana && ($karta = $this->kartaZPortfolio($zielonaPolana->slug))) {
                        $zielonaPolana->file_thumb = $karta;
                        $zielonaPolana->save();
                    }
                });
            });
        });

        // plan osiedla - jak „Plan inwestycji” w panelu (stary plik usuwa sam serwis)
        $konstancin = Investment::where('slug', self::SLUG)->first();
        $plan = base_path(self::KATALOG . 'plan.jpg');
        $investmentService->uploadPlan($konstancin, new UploadedFile($plan, 'plan-konstancin-riverside-house.jpg', 'image/jpeg', null, true));

        $this->info('Gotowe.');

        return self::SUCCESS;
    }

    private function konstancin(): Investment
    {
        $inwestycja = Investment::where('slug', self::SLUG)->first();
        $inwestycja->fill([
            'status' => 1,
            'type' => 3,
            'external_url' => null,
            'show_prices' => 1,
            'location_label' => 'CHYLICE',
            'address' => 'ul. Nadrzeczna, Konstancin-Jeziorna',
            'entry_content' => 'Wille w otoczeniu zieleni nad rzeką',
            'lat' => 52.081487,
            'lng' => 21.060961,
            'meta_title' => 'Konstancin Riverside House - wille w Chylicach, Konstancin-Jeziorna',
            'meta_description' => 'Kameralne osiedle willowe nad rzeką przy ul. Nadrzecznej w Chylicach (Konstancin-Jeziorna). Domy 173,2 m² z ogrodem, garażem i balkonem.',
        ]);
        $inwestycja->file_thumb = $this->kartaZPortfolio(self::SLUG) ?? $inwestycja->file_thumb;
        $inwestycja->file_header = $this->naglowekZPortfolio(self::SLUG) ?? $inwestycja->file_header;
        $inwestycja->save();

        $this->line('inwestycja: Konstancin Riverside House (podstrona)');

        return $inwestycja;
    }

    private function wille(Investment $inwestycja, array $obrysy, PropertyService $propertyService): void
    {
        $notariusz = PropertyPriceComponent::firstOrCreate(['name' => 'Koszt aktu notarialnego'])->id;
        File::ensureDirectoryExists(public_path(Property::KATALOG_RZUTOW . 'pdf'));

        $kolejnosc = 0;
        foreach (self::WILLE as $numer => [$status, $dzialka, $cena, $historia]) {
            $nazwa = 'Dom ' . $numer;
            $plik = str_replace('/', '-', $numer);

            $lokal = Property::firstOrNew(['investment_id' => $inwestycja->id, 'number' => $numer]);
            $lokal->fill([
                'floor_id' => null,
                'building_id' => 0,
                'type' => Property::TYP_DOM,
                'status' => $status,
                'name' => $nazwa,
                'name_list' => $nazwa,
                'number_order' => ++$kolejnosc,
                'rooms' => 5,
                'cords' => $this->cords($obrysy[$plik]),
                'html' => $this->html($obrysy[$plik], $nazwa),
                'area' => 173.2,
                'area_search' => 173.2,
                'price' => $cena,
                'price_brutto' => $cena,
                'price_search' => $cena,
                'vat' => 0,
                'plot_area' => $dzialka,
                'balcony_area' => 6,
                'promotion_price_show' => 0,
                'active' => 1,
            ])->save();

            $tytul = 'konstancin-' . $plik;
            $rzut = base_path(self::KATALOG . "rzuty/{$plik}.jpg");
            $propertyService->upload($tytul, new UploadedFile($rzut, "{$plik}.jpg", 'image/jpeg', null, true), $lokal, true);
            $pdf = base_path(self::KATALOG . "pdf/{$plik}.pdf");
            $propertyService->uploadPdf($tytul, new UploadedFile($pdf, "{$plik}.pdf", 'application/pdf', null, true), $lokal, true);

            PropertyPrice::where('property_id', $lokal->id)->delete();
            for ($i = 0; $i < count($historia) - 1; $i++) {
                PropertyPrice::create([
                    'property_id' => $lokal->id,
                    'price_brutto' => $historia[$i + 1][1],
                    'new_price_brutto' => $historia[$i][1],
                    'area' => 173.2,
                    'promotion' => 0,
                    'changed_at' => $historia[$i][0],
                    'changed_by' => null,
                ]);
            }
            $lokal->priceComponents()->sync([$notariusz => ['category' => 1]]);

            $this->line(sprintf('  %-8s działka %3d m², %s zł', $nazwa, $dzialka, number_format($cena, 0, ',', ' ')));
        }
    }

    /** Falenty i Mysiadło - karty „w przygotowaniu” (status 3), bez podstrony i sprzedaży */
    private function wPrzygotowaniu(): void
    {
        $inwestycje = [
            ['zespol-willowy-falenty', 'Zespół willowy Falenty', 'FALENTY', 'gm. Raszyn', 52.1363889, 20.9238889],
            ['mysiadlo', 'Mysiadło', 'MYSIADŁO', 'gm. Lesznowola', 52.1016841, 21.0182398],
        ];
        $sort = (int) Investment::max('sort');

        foreach ($inwestycje as [$slug, $nazwa, $miejsce, $adres, $lat, $lng]) {
            $inwestycja = Investment::firstOrNew(['slug' => $slug]);
            $inwestycja->fill([
                'name' => $nazwa,
                'status' => 3,
                'type' => 3,
                'location_label' => $miejsce,
                'address' => $adres,
                'entry_content' => 'Inwestycja w przygotowaniu',
                'external_url' => null,
                'lat' => $lat,
                'lng' => $lng,
                'sort' => $inwestycja->exists ? $inwestycja->sort : ++$sort,
            ]);
            $inwestycja->slug = $slug;
            $inwestycja->file_thumb = $this->kartaZPortfolio($slug) ?? $inwestycja->file_thumb;
            $inwestycja->save();

            $this->line("inwestycja: {$nazwa} (w przygotowaniu)");
        }
    }

    /** Obrys w formacie edytora planu w panelu (mappa-backbone: getAreaTag) */
    private function cords(array $obrys): string
    {
        $punkty = implode(',', array_map(fn ($p) => '{"x":' . $p[0] . ',"y":' . $p[1] . '}', $obrys));

        return '{"shape": "poly","selected": false,"points":[' . $punkty . ']},' . "\n";
    }

    /** Obrys jako znacznik <area> (mappa-backbone: getHTMLAreaTag) - z niego czyta front */
    private function html(array $obrys, string $nazwa): string
    {
        $coords = implode(',', array_map(fn ($p) => $p[0] . ',' . $p[1], $obrys));

        return " <area\n shape=\"poly\"\n href=\"\"\n alt=\"" . e($nazwa) . "\"\n coords=\"" . $coords . "\"\n />\n";
    }
}
