# Knihovna – evidence knih

Veřejný katalog knih a administrace. PHP 8.5 (od 8.3), Nette 3, dibi, MariaDB, Docker.

![Katalog knih](docs/screenshots/catalog.png)

## Spuštění

```bash
git clone https://github.com/petrf89/24u-knihovna.git knihovna
cd knihovna
docker compose up --build
```

- Katalog: http://localhost:8080
- Administrace: http://localhost:8080/admin (`admin` / `knihovna`)

Databáze, administrátor a šest ukázkových knih vzniknou při startu samy.
[`data/books.json`](data/books.json) naimportujete v administraci tlačítkem
**Použít připravený soubor books.json**, vlastní soubor ve stejném formátu nahrajete tamtéž.

Port, přihlašovací údaje a ukázková data lze změnit v nepovinném souboru `.env` v kořeni projektu
(`APP_PORT`, `ADMIN_USERNAME`, `ADMIN_PASSWORD`, `DEMO_DATA`, `APP_DEBUG`), například když je port
obsazený: `APP_PORT=8090`. Čistá databáze: `docker compose down -v`.

## Funkce

**Katalog:** řazení a stránkování, hledání během psaní bez ohledu na diakritiku,
detail knihy, tisk seznamu, mobilní zobrazení. Funguje i bez JavaScriptu.

**Administrace:** přihlášení s limitem pokusů, přidání, úprava a mazání knih, validace
u polí včetně kontroly duplicit, import s náhledem (*Nová* / *Duplicita* / *Chyba*),
který uloží jen nové knihy.

| Detail knihy | Formulář |
|---|---|
| ![Detail](docs/screenshots/detail.png) | ![Formulář](docs/screenshots/form.png) |

| Náhled importu | Mobil |
|---|---|
| ![Import](docs/screenshots/import.png) | ![Mobil](docs/screenshots/mobile.png) |

## Import

JSON v UTF-8 do 5 MB: pole knih nebo objekt s klíčem `books`. Povinný je název, autor a rok.

```json
[{"title": "Saturnin", "author": "Zdeněk Jirotka", "year": 1942, "rating": 5}]
```

Zadávací soubor nebyl k dispozici, proto import přijímá i české klíče s diakritikou i bez (`nazev`,
`autor`, `rok_vydani` …), více autorů a rok jako datum. Duplicita je stejný název, autor a rok.
Chybné záznamy ukazuje [`data/books-with-errors.json`](data/books-with-errors.json).

## Rozhodnutí

- **Nette + dibi:** tenké presentery, SQL v modelu, validace knihy na jednom místě (`BookRules`).
- **Bez frontendového frameworku:** jeden `app.js`, zkompilované CSS v repozitáři (Node.js
  není ke spuštění potřeba).
- **Kolace `utf8mb4_czech_ci`** kvůli českému řazení.
- **Bezpečnost:** bcrypt, ochrana proti CSRF, změny jen přes POST, parametrizované SQL.

## FileMaker

Databáze [`filemaker/Knihovna.fmp12`](filemaker/Knihovna.fmp12) (FileMaker Pro 26), otevírá se bez hesla
účtem `Admin`. Obsahuje tabulky Knihy, Autoři a Žánry s relacemi, rozvržení Seznam knih, Detail knihy,
Autoři (portál s knihami autora) a Žánry.

- Řazení seznamu kliknutím na záhlaví, druhé kliknutí otočí směr (▲/▼).
- Nová kniha, smazání s potvrzením, návrat na seznam bez uložení rozpracovaného záznamu.
- Výběr autora a žánru z rozbalovacího seznamu, validace s českými hláškami.
- Tisk seznamu knih.

## Vývoj

```bash
npm install && npm run build                              # styly
docker compose exec -u www-data app composer test         # testy
docker compose exec -u www-data app composer phpstan      # PHPStan, level max
docker compose exec -u www-data app composer cs           # PSR-12 (cs-fix opraví)
```

Bez Dockeru: PHP 8.3+ s `mysqli` a `mbstring`, Apache s `mod_rewrite`, MySQL/MariaDB.
Připojení k databázi v proměnných `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`,
pak `composer install --no-dev` a `php bin/setup.php`. Document root je `www/`.
