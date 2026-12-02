-- 02.12.2026: „Dostępne oferty” zamiast „Wybierz nieruchomość” (uwaga klienta 09.11, ponowiona 29.11).
-- Nowy adres /dostepne-oferty, stary /wybierz-nieruchomosc przekierowuje 301 (routes/web.php).
UPDATE pages
SET title = 'Dostępne oferty',
    uri = 'dostepne-oferty',
    slug = 'dostepne-oferty',
    meta_title = 'Dostępne oferty - Dynamic Development',
    meta_description = 'Mieszkania, domy, segmenty i lokale usługowe w sprzedaży - wszystkie inwestycje Dynamic Development w jednym miejscu.'
WHERE id = 8;
