<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\Models\Activity;

class Slider extends Model
{
    use LogsActivity;

    /** Zdjęcia slajdów: {KATALOG}{szerokosc}/plik.jpg, {KATALOG}{szerokosc}/webp/plik.webp, {KATALOG}thumbs/plik.jpg */
    public const KATALOG = 'uploads/slider/';

    /**
     * Slajdy domyślne - pokazywane, dopóki w panelu nie ma żadnego aktywnego slajdu: [lokalizacja, tytuł, przedrostek
     * plików img/{przedrostek}-{768,1280,1920}.{jpg,webp}]. Od 02.12 wizualizacje od klienta (pCloud „KRH”, „LV i ZP”)
     * zamiast zdjęć z kart (~835 px) - kadr 5:3 jak slajdy z panelu.
     */
    private const SLAJDY_MAKIETY = [
        ['WARSZAWA · MOKOTÓW', 'Dom Hygge Twin', 'hero'],
        ['CHYLICE · KONSTANCIN-JEZIORNA', 'Konstancin Riverside House', 'slider-konstancin-riverside-house'],
        ['NOWA WOLA · GM. LESZNOWOLA', 'Segmenty Lake Village', 'slider-segmenty-lake-village'],
        ['NOWA WOLA · GM. LESZNOWOLA', 'Zespół willowy Zielona Polana', 'slider-zespol-willowy-zielona-polana'],
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'title',
        'text',
        'file',
        'file_alt',
        'link',
        'link_button',
        'link_target',
        'opacity',
        'color',
        'active',
        'sort'
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('Slider')
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn (string $eventName) => match ($eventName) {
                'created' => 'Dodano slajd',
                'updated' => 'Zaktualizowano slajd',
                'deleted' => 'Usunięto slajd',
                default => $eventName,
            });
    }

    /** Nazwa obiektu zapisana przy wpisie - zostaje w dzienniku także po usunięciu obiektu */
    public function tapActivity(Activity $activity, string $eventName)
    {
        $activity->properties = $activity->properties->merge(['subject_title' => $this->title]);
    }

    /**
     * Slajdy hero na stronę główną (pierwszy renderuje Blade, całą listę dostaje js/slider.js).
     * Aktywne slajdy z panelu (active = 1) wg kolejności; gdy żadnego nie ma - slajdy z makiety.
     */
    public static function slajdyHero(): array
    {
        $slajdy = static::where('active', 1)->whereNotNull('file')->orderBy('sort')->orderBy('id')->get()
            ->map(fn (Slider $s) => $s->doHero())
            ->all();

        return $slajdy ?: static::slajdyMakiety();
    }

    /** Dane jednego slajdu dla hero */
    public function doHero(): array
    {
        $srcset = fn (string $format) => collect(config('images.slider.rozmiary'))
            ->map(fn ($h, $w) => $this->zdjecie($w, $format === 'webp') . ' ' . $w . 'w')
            ->implode(', ');

        return [
            'lokalizacja' => (string) $this->text,
            'tytul' => $this->title,
            'link' => $this->link ?: static::linkInwestycji($this->title),
            'przycisk' => $this->link_button ?: 'Zobacz inwestycję',
            'cel' => $this->link_target ?: null,
            'alt' => $this->file_alt ?: 'Wizualizacja inwestycji ' . $this->title,
            'zdjecieJpg' => $this->zdjecie(1920),
            'srcsetJpg' => $srcset('jpg'),
            'srcsetWebp' => $srcset('webp'),
            'szerokosc' => 1920,
            'wysokosc' => config('images.slider.rozmiary')[1920],
        ];
    }

    public function zdjecie(int $szerokosc = 1920, bool $webp = false): string
    {
        $base = pathinfo($this->file, PATHINFO_FILENAME);

        return asset(self::KATALOG . $szerokosc . '/' . ($webp ? 'webp/' . $base . '.webp' : $base . '.jpg'));
    }

    /**
     * Przycisk slajdu bez adresu z panelu: inwestycja o tej samej nazwie co tytuł slajdu
     * (podstrona, strona zewnętrzna albo jej karta na liście), inaczej lista inwestycji.
     */
    private static function linkInwestycji(?string $tytul): string
    {
        $inwestycja = Investment::frontu()->first(fn (Investment $i) => mb_strtolower(trim($i->name)) === mb_strtolower(trim((string) $tytul)));

        return $inwestycja ? $inwestycja->linkMenu() : route('inwestycje.index');
    }

    private static function slajdyMakiety(): array
    {
        return array_map(function ($s) {
            [$lokalizacja, $tytul, $plik] = $s;
            $srcset = fn ($ext) => asset("img/{$plik}-768.$ext") . ' 768w, ' . asset("img/{$plik}-1280.$ext") . ' 1280w, ' . asset("img/{$plik}-1920.$ext") . ' 1920w';

            $link = static::linkInwestycji($tytul);

            return [
                'lokalizacja' => $lokalizacja,
                'tytul' => $tytul,
                'link' => $link,
                'przycisk' => 'Zobacz inwestycję',
                // strona inwestycji poza serwisem - w nowej karcie
                'cel' => str_starts_with($link, url('/')) ? null : '_blank',
                'alt' => 'Wizualizacja inwestycji ' . $tytul,
                'zdjecieJpg' => asset("img/{$plik}-1920.jpg"),
                'srcsetJpg' => $srcset('jpg'),
                'srcsetWebp' => $srcset('webp'),
                'szerokosc' => 1925,
                'wysokosc' => 1155,
            ];
        }, self::SLAJDY_MAKIETY);
    }

    /** Usuwa wszystkie pliki zdjęcia slajdu (każdy rozmiar JPG + WebP, miniaturę i pliki starego formatu) */
    public function usunPliki(): void
    {
        if (!$this->file) {
            return;
        }

        $base = pathinfo($this->file, PATHINFO_FILENAME);
        $pliki = [self::KATALOG . $this->file, self::KATALOG . 'thumbs/' . $this->file,
            self::KATALOG . 'webp/' . $base . '.webp', self::KATALOG . 'mobile/' . $base . '.webp'];

        foreach (array_keys(config('images.slider.rozmiary')) as $w) {
            $pliki[] = self::KATALOG . $w . '/' . $base . '.jpg';
            $pliki[] = self::KATALOG . $w . '/webp/' . $base . '.webp';
        }

        foreach ($pliki as $plik) {
            if (File::isFile(public_path($plik))) {
                File::delete(public_path($plik));
            }
        }
    }
}
