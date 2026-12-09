# Knihovna – evidence knih

Webová aplikace pro evidenci knih s veřejným katalogem a administrací.
Postavená na **PHP 8.3, Nette 3, dibi a MariaDB**, spouští se v Dockeru (Apache + PHP).

![Katalog knih](docs/screenshots/catalog.png)

## Spuštění

Potřebujete jen Docker (s Docker Compose).

```bash
git clone <url-repozitáře> knihovna
cd knihovna
docker compose up --build
```

Po prvním startu (stažení knihoven trvá zhruba minutu) běží aplikace na **http://localhost:8080**.

| Co | Kde |
|---|---|
| Veřejný katalog | http://localhost:8080 |
| Administrace | http://localhost:8080/admin |
| Přihlášení | jméno `admin`, heslo `knihovna` |

Kontejner při startu sám nainstaluje závislosti (Composer), vytvoří tabulky, založí administrátora
a vloží šest ukázkových knih. Nic dalšího se spouštět nemusí. Připravený soubor
[`data/books.json`](data/books.json) se pak dá naimportovat v administraci tlačítkem
**Použít připravený soubor books.json**.

Aplikace poslouchá jen na `localhost`, z jiných počítačů v síti dostupná není.
Port, heslo a další volby lze změnit v souboru `.env` vedle `docker-compose.yml`
a projeví se po `docker compose up -d`:

```dotenv
APP_PORT=8080          # port na hostu
ADMIN_USERNAME=admin   # nové jméno založí další účet, starý zůstane
ADMIN_PASSWORD=knihovna # nastaví se při každém startu kontejneru
DEMO_DATA=1            # 0 = začít s prázdným katalogem
APP_DEBUG=0            # 1 = ladicí lišta Tracy a podrobné chyby
```

Začít znovu s čistou databází: `docker compose down -v && docker compose up`.

## Co aplikace umí

### Veřejná část

- **Seznam knih** (název, autor, rok vydání, hodnocení) s řazením podle libovolného sloupce
  a stránkováním po 20 knihách.
- **Vyhledávání** podle názvu, autora nebo žánru. Výsledky se mění už během psaní,
  na velikosti písmen ani diakritice nezáleží („capek“ najde „Čapek“). Bez JavaScriptu funguje
  jako běžný formulář a stav hledání je vždy v URL, takže jde sdílet i vrátit tlačítkem Zpět.
- **Detail knihy** po kliknutí kamkoli na řádek: anotace, hodnocení, žánr, ISBN.
  „Zpět na katalog“ vrací na stejné hledání, řazení i stránku (s JavaScriptem).
- **Tisk seznamu**: tiskový náhled se otevře s dialogem tisku a respektuje aktuální hledání
  i řazení. Tisk se zobrazí i při Ctrl+P na kterékoli stránce (navigace a ovládací prvky
  se schovají).
- Na mobilu se tabulka mění na karty.

### Administrace

- **Přihlášení** s volbou „zůstat přihlášen“. Po přihlášení se uživatel vrátí na stránku,
  kterou chtěl otevřít. Po delší nečinnosti se odhlásí a dostane o tom zprávu.
  Po pěti neúspěšných pokusech z jedné IP adresy se přihlášení na 15 minut zablokuje.
- **Přidání a úprava knihy** s validací na klientu i na serveru (duplicity hlídá server).
  Chyby se zobrazují přímo u polí a mizí už během opravy. Nepovinná pole jsou viditelně označená.
  Formulář dále nabízí:
  - našeptávání autorů a žánrů, které už v katalogu jsou,
  - hodnocení hvězdičkami (lze ovládat i klávesnicí),
  - počítadlo znaků u anotace,
  - kontrolu ISBN včetně kontrolního součtu,
  - kontrolu duplicit,
  - tlačítko „Přidat a založit další“ pro rychlé zadávání více knih.
- **Mazání** s potvrzením.
- **Import z `books.json`** ve dvou krocích:
  1. Nahrání souboru přetažením nebo výběrem, případně použití připraveného souboru.
  2. Náhled všech záznamů se stavem *Nová* / *Už v evidenci* / *Chyba* a důvodem u každého
     záznamu, s filtrem podle stavu. Uloží se jen nové knihy, v jedné transakci. Před uložením
     se náhled znovu porovná s katalogem, takže mezitím přidané knihy se nezdvojí.

| Detail knihy | Formulář s validací |
|---|---|
| ![Detail](docs/screenshots/detail.png) | ![Formulář](docs/screenshots/form.png) |

| Náhled importu | Mobil |
|---|---|
| ![Import](docs/screenshots/import.png) | ![Mobil](docs/screenshots/mobile.png) |

### Formát souboru pro import

Pole objektů, objekt s klíčem `books` (případně `knihy`, `items`, `data`, `records`),
nebo jediný objekt knihy. Soubor musí být v kódování UTF-8 a mít nejvýše 5 MB:

```json
[
  {
    "title": "Saturnin",
    "author": "Zdeněk Jirotka",
    "year": 1942,
    "genre": "humoristický román",
    "isbn": "978-80-...",
    "rating": 5,
    "annotation": "…"
  }
]
```

Povinné jsou název, autor a rok vydání. Přesný formát zadávacího souboru nebyl k dispozici,
import proto přijímá běžné varianty:

- **Názvy klíčů:** anglické i české (`nazev`, `autor`, `rok_vydani`, `hodnoceni`, `anotace`),
  camelCase i snake_case (`published_year`, `publishedYear`, `rok_vydani` …).
- **Autoři** jako text, jako pole (`["Terry Pratchett", "Neil Gaiman"]`) nebo jako objekty
  s klíčem `name`.
- **Rok** jako číslo, text nebo datum (`"1990-05-01"`).
- **Hodnocení** 1–5, i desetinné (zaokrouhlí se). Hodnota 0 znamená bez hodnocení.

Za duplicitu se považuje kniha se stejným názvem, autorem a rokem (bez ohledu na velikost
písmen), nebo se stejným ISBN, a to v databázi i uvnitř importovaného souboru.
Soubor [`data/books-with-errors.json`](data/books-with-errors.json) ukazuje, jak se zobrazují
chybné záznamy.

## Struktura projektu

```
app/
  Bootstrap.php              načtení konfigurace, proměnné prostředí
  Core/RouterFactory.php     české URL (/kniha/12, /tisk, /admin/import …)
  Model/
    Book/                    BookRepository (dibi), BookData, BookRules (validační limity),
                             BookQuery (hledání + řazení z URL), Isbn
    Book/Import/             BookRecordParser (čtení JSON), BookImporter (náhled + uložení)
    User/                    Authenticator, UserRepository
    Setup/DatabaseSetup.php  migrace, admin účet a demo data při startu kontejneru
  Presentation/              presentery a jejich Latte šablony vedle sebe
    @layout.latte            společný layout, @components.latte = sdílené bloky
    Front/Book/              katalog, detail, tisk
    Admin/                   Sign (přihlášení), Book (správa a formulář), Import
    Error/                   stránky 404 a 500
assets/scss/                 zdrojové styly (tokens, komponenty, tisk)
www/                         document root: index.php, zkompilované CSS a JS
database/migrations/         SQL migrace (spouští je bin/setup.php)
data/books.json              připravený soubor pro import
tests/                       jednotkové testy (Nette Tester)
docker/                      Dockerfile a vstupní skript pro Apache + PHP
```

Hlavní rozhodnutí:

- **Nette + dibi.** Presentery jsou tenké, SQL je v repozitářích, validační limity jsou
  na jednom místě (`BookRules`) a sdílí je formulář i import.
- **Progresivní vylepšení.** Hledání, řazení, formuláře i import fungují i bez JavaScriptu.
  JS přidává živé hledání (přes snippety Nette), validaci u polí, přetahování souboru,
  filtr náhledu importu a potvrzení mazání.
- **Bez frontendového frameworku a bundleru.** Jeden malý `app.js` a SCSS kompilované do
  `www/assets/css/app.css`. Zkompilované CSS je v repozitáři, takže Node.js k spuštění
  aplikace není potřeba.
- **Kolace `utf8mb4_czech_ci`** kvůli správnému českému řazení (Č po C, Ch po H).
  Hledání používá kolaci, která ignoruje diakritiku.
- **Bezpečnost:**
  - hesla jsou uložená jako bcrypt hash (`Nette\Security\Passwords`),
  - formuláře a mazání chrání kontrola stejného původu (SameSite) proti CSRF,
  - mazání a ostatní změny dat jdou jen přes POST,
  - přihlášení má omezený počet pokusů,
  - výstup escapuje Latte podle kontextu,
  - uživatelské hodnoty jdou do SQL výhradně přes zástupné znaky dibi,
  - náhled importu leží v dočasném souboru, v session je jen náhodný token.

## Vývoj

```bash
# styly (Node.js 18+)
npm install
npm run build        # jednorázově
npm run watch        # při vývoji

# kontroly v kontejneru
docker compose exec -u www-data app composer test      # Nette Tester
docker compose exec -u www-data app composer phpstan   # PHPStan, level 8
```

### Bez Dockeru (Apache + PHP)

Potřebujete PHP 8.3+ s rozšířeními `mysqli` a `mbstring`, Apache s `mod_rewrite` a MySQL/MariaDB.

1. `composer install --no-dev`
2. Nastavte proměnné prostředí `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`
   (např. `SetEnv` ve virtualhostu), nebo je zapište do `config/local.neon`.
3. `php bin/setup.php` (vytvoří tabulky, admin účet a demo data).
4. Document root nasměrujte do `www/`. Pokud to hosting neumí, přesměruje požadavky
   do `www/` soubor `.htaccess` v kořeni projektu.
5. Složky `temp/` a `log/` musí být zapisovatelné pro webový server.
