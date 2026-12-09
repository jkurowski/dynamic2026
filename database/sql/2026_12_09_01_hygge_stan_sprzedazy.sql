-- Dom Hygge Twin: stan sprzedaży wg hyggemokotow.pl/apartamenty i /lokale (09.12.2026)
-- rezerwacje: B.7, C.1, C.6, C.8; sprzedane (zniknęły z oferty): A.18, B.10, B.11, C.11;
-- C.9 - aktualna cena 917 473 zł (zmiana z 06.05.2026 jest już w historii cen); U.1 - powierzchnia 529,79 m².

UPDATE properties p JOIN investments i ON i.id = p.investment_id
SET p.status = 2, p.updated_at = NOW()
WHERE i.slug = 'dom-hygge-twin' AND p.number IN ('B.7', 'C.1', 'C.6', 'C.8');

UPDATE properties p JOIN investments i ON i.id = p.investment_id
SET p.status = 3, p.updated_at = NOW()
WHERE i.slug = 'dom-hygge-twin' AND p.number IN ('A.18', 'B.10', 'B.11', 'C.11');

UPDATE properties p JOIN investments i ON i.id = p.investment_id
SET p.price_brutto = '917473', p.price = '917473', p.updated_at = NOW()
WHERE i.slug = 'dom-hygge-twin' AND p.number = 'C.9';

UPDATE properties p JOIN investments i ON i.id = p.investment_id
SET p.area = '529.79', p.area_search = 530, p.updated_at = NOW()
WHERE i.slug = 'dom-hygge-twin' AND p.number = 'U.1';
