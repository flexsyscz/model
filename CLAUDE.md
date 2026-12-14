# CLAUDE.md

Knihovna `flexsyscz/model`: základ modelu nad Nextras ORM. Abstraktní `Entity` (časové značky, `fromValues()`, `Nette\Security\Resource`), generická `Facade` (dohledá repozitář podle názvu), rozhraní `Values`, wrappery vlastností (enum, JSON, serializace) a typové základy uživatele (`Users\User`, `Users\UsersFacade`) pro `flexsyscz/security`.

Společná pravidla knihoven (PHP verze, DressCode, CI, konvence, vydávání) jsou v nadřazeném `../CLAUDE.md`. Tady je jen to, co je specifické pro tento balíček.

Převod na DressCode je hotový (krok 1 plánu), GitHub CI zatím chybí (krok 2).

## Prostředí

- Závislosti: `nextras/orm ^5.0`, `nette/database ^3.2` (jen kvůli `ConsistencyChecker`, který se ruší), `nette/security ^3.2`, `nette/utils ^4.0`, `flexsyscz/date-time ^2.0`. Dev: `nette/tester`, `phpstan/phpstan-nette` (PHPStan 2), `nette/bootstrap` (DI kontejner v testech).
- Autoload: `classmap` nad `src/` (po přidání třídy `composer dump-autoload`). Namespace odpovídá adresářům, přechod na PSR-4 je v plánu.
- Používají ho `framework` (entity, fasády, služba `Checker` v `config/model.neon`) a `security` (`LoggedUser` pracuje s `Users\User` a `Users\UsersFacade`).

### Testovací databáze (Docker)

Testy jsou integrační, potřebují databázi. `compose.yaml` spouští tři servery, data jsou v tmpfs (po `down` zmizí):

| Služba | Obraz | Adresa z hostitele | Driver (Nextras DBAL) | Konfigurace |
|---|---|---|---|---|
| `mariadb` | `mariadb:11.4` | `127.0.0.1:33306` | `mysqli` | `tests/config/databases/mariadb.neon` |
| `mysql` | `mysql:8.4` | `127.0.0.1:33307` | `mysqli` | `tests/config/databases/mysql.neon` |
| `postgres` | `postgres:17` | `127.0.0.1:54320` | `pgsql` | `tests/config/databases/pgsql.neon` |

- Databáze `model_test`, uživatel `test` / heslo `test` (root u MariaDB/MySQL: `root`). Porty jdou přepsat proměnnými `MARIADB_PORT`, `MYSQL_PORT`, `POSTGRES_PORT`.
- `docker compose up -d --wait` (počká na healthcheck), `docker compose down`.
- Brew PHP 8.1–8.4 má `mysqli`, `pgsql`, `pdo_mysql` i `pdo_pgsql`.
- Testy zatím čtou připojení z `tests/config/local.neon` (verzovaný, s heslem k lokálnímu MySQL). Napojení na `tests/config/databases/*.neon` je krok 2 plánu. Ručně: obsah `databases/<db>.neon` + `autowired: true` do `local.neon`.
- Testy sdílí jednu databázi a v `setUp()` mažou a zakládají tabulku `users`, **paralelně padají**. Spouštět s `-j 1`.

## Příkazy

```sh
docker compose up -d --wait

# testy (sériově, viz výše)
for v in 8.1 8.2 8.3 8.4; do
  PHP="$(brew --prefix)/opt/php@$v/bin/php"
  echo "== PHP $v"; "$PHP" vendor/bin/tester -j 1 -p "$PHP" -C tests -s || break
done

# statická analýza (level 9, src/ i tests/)
"$(brew --prefix)/opt/php@8.1/bin/php" vendor/bin/phpstan analyse

./run-tests.sh           # docker compose up + PHPStan + testy na 8.1–8.4 (zatím jen DB z local.neon)
./check-cs.sh            # DressCode kontrola
./fix-cs.sh              # DressCode oprava
```

- `@` musí mít komentář s důvodem na stejném řádku: `// @ - důvod`.

## Struktura

- `src/Entity.php`: abstraktní entita nad `Nextras\Orm\Entity\Entity`, implementuje `Nette\Security\Resource` (`getResourceId()` = název třídy). `fromValues(array)` vytvoří entitu a nastaví hodnoty. `onCreate()` nastaví `createdAt`, `onBeforeUpdate()` `updatedAt` (přes `DateTimeProvider::now()`); když vlastnost neexistuje, výjimku tiše spolkne.
- `src/Facade.php`: abstraktní generická fasáda (`@template E`). `getRepository()` odvodí třídu repozitáře nahrazením přípony `Facade` → `Repository` (stejný namespace). Abstraktní `create(Values)`, `update(IEntity, Values)`, `delete(IEntity)`, `flush()`.
- `src/Values.php`: prázdné rozhraní pro hodnotové objekty (`*Values` v aplikaci jsou `readonly` třídy).
- `src/Wrappers/`: `EnumWrapper` (backed enum ↔ string), `JsonWrapper` (`Json::encode`/`decode`, dekóduje do `stdClass`), `SerializationWrapper` (`serialize`/`unserialize` pole).
- `src/Users/`: prázdné abstraktní `User` a `UsersFacade` jako společný typ pro `flexsyscz/security`.
- `src/ConsistencyChecker/Checker.php`: porovnání struktury DB přes `Nette\Database\Structure`. **Ruší se**, nahrazuje ho `framework/bin/deploy/db-checker.sh` (porovnává i indexy, cizí klíče, pohledy, PostgreSQL).
- `tests/`: Nette Tester, `tests/bootstrap.php` ručně načítá `tests/Resources` (testovací `Orm`, `User`, `UserType`, mapper s `refresh()` nad `tests/config/setup.sql`, repozitář, fasáda). Konfigurace DI v `tests/config/dbal.neon`.

## Stav projektu

- Aktuální verze **v2.0.1** (tag na `main`, `bb6f1ed`, 2025-01-21). Větev `release/2.0` neexistuje, stará řada 1.x má větev `v1.0`. `branch-alias` je zastaralý `dev-master: 2.0-dev`.
- Remote jen `gitlab-docker`. Repozitář `flexsyscz/model` na GitHubu a remote `github-model` zatím nejsou.
- 2026-12-14: krok 1 plánu hotov (necommitováno): `composer.json` (`php: 8.1 - 8.4`, `nette/utils`, bez `nette/coding-standard`, `dev-main: 2.1-dev`), DressCode (`dresscode.neon`, skripty z `file-system`, `fix-cs.sh` nad `src/` i `tests/`), `.gitattributes`, `.gitignore`, `LICENSE`, `CHANGELOG.md`, PHPStan nad `tests/` bez chyb (výjimka jen pro `ConsistencyChecker`, `tests/temp` vyřazen). Testovací enum `UserType` má případy v PascalCase. `UsersMapper::refresh()` posílá SQL přímo driveru (bez zdvojování `[`/`]`). Testy entit OK na PHP 8.1–8.4 s MariaDB i MySQL.
- 2026-12-14: založen `CLAUDE.md`, Docker prostředí (`compose.yaml`, `tests/config/databases/`), analýza kódu a plán níže. Ověřeno: připojení ke všem třem DB přes Nextras DBAL na PHP 8.1 i 8.4; testy entit (`tests/Model`) procházejí na MariaDB i MySQL s `-j 1`. PostgreSQL zatím nemá schéma (`setup.sql` je MySQL syntaxe).

## Analýza (2026-12-14)

### Chyby

1. **`JsonWrapper` ztrácí data objektů.** `convertFromRawValue()` dekóduje do `stdClass`, ale `convertToRawValue()` kóduje jen skalár nebo pole, objekt převede na `null`. Entita s hodnotou načtenou z DB nebo nastavenou jako objekt (`JsonSerializable`, `stdClass`) se při zápisu té vlastnosti uloží jako `NULL` (u `NOT NULL` sloupce chyba). Řetězec se navíc kóduje znovu (`'{"a":1}'` → `"{\"a\":1}"`), což neodpovídá phpDocu `string|array`.
2. **`SerializationWrapper` volá `unserialize()` bez `allowed_classes`.** Data z DB mohou vytvořit libovolný objekt (object injection). Chyby potlačuje `@` bez komentáře, neplatná data tiše vrátí `null`.
3. **`EnumWrapper` tiše zahazuje neplatné hodnoty.** Cokoli, co není `BackedEnum`, uloží jako `NULL`; nekontroluje, že jde o enum dané třídy (`class_exists` místo `is_subclass_of(…, BackedEnum)`). Int-backed enum převádí na string. Nextras ORM 5 přitom backed enumy podporuje nativně (`BackedEnumWrapper` se přiřadí automaticky podle typu), vlastní wrapper je zbytečný.
4. **`Entity::onCreate()`/`onBeforeUpdate()` polykají všechny `InvalidArgumentException`.** Kromě chybějící vlastnosti tiše skryjí i špatný typ (`createdAt` jako `string`) a nevolají `parent::`. Správně: zjistit existenci přes `getMetadata()->hasProperty()` a pak nastavit bez try/catch.
5. **`Facade::getRepository()`** hází `InvalidArgumentException` pro chybu konfigurace (logická chyba, ne argument). Generika nejsou dotažená: `create()` vrací `IEntity` místo `E`, `update()`/`delete()` berou `IEntity`, aplikace to obchází `@method` a `instanceof`.
6. **`ConsistencyChecker`**: PHPStan level 9 hlásí chybu (`report()` vrací `mixed` hodnoty), porovnává jen sloupce a kolace a v `tests/config/dbal.neon` je DSN natvrdo `mysql:` bez portu. Ruší se, neopravovat.
7. **Testy:**
   - sdílí jednu DB a v `setUp()` ji mažou → paralelně padají (`Table 'users' already exists`);
   - v gitu je `tests/config/local.neon` s heslem uživatele `root` k lokálnímu MySQL (pokud se heslo používá i jinde, změnit);
   - asserty v cyklech `foreach … if instanceof` projdou i bez jediného řádku (nic neověří);
   - `UsersMapper::refresh()` dělí SQL podle `";\n"` a zdvojuje `[`/`]` kvůli modifikátorům DBAL; `setup.sql` je jen pro MySQL;
   - `CheckerTest` nejde spustit proti jinému portu než 3306.
8. **`composer.json`:** `php: >=8.1` (má být `8.1 - 8.4`), chybí přímá závislost `nette/utils` (používají ji wrappery), v dev je opuštěný `nette/coding-standard`, `branch-alias` pro `dev-master`, `allow-plugins` jen kvůli CS. Nainstalovaný `vendor/` byl pro PHP 8.2+ (přeinstalováno pod 8.1).

### Chybí oproti ostatním knihovnám

`.gitattributes`, `LICENSE`, `CHANGELOG.md`, `dresscode.neon`, POSIX skripty, GitHub Actions, PHPStan nad `tests/`, dokumentace v `readme.md` (teď 3 řádky).

## Plán

Pořadí kroků, každý krok odsouhlasí uživatel. Kroky 1–4 nemění API → **v2.1**. Odebrání `ConsistencyChecker` je změna rozbíjející kompatibilitu → **v3.0**.

1. ✅ **Převod na standard knihoven** (vzor `file-system`): `composer.json` (`php: 8.1 - 8.4`, `nette/utils`, bez `nette/coding-standard` a `allow-plugins`, `dev-main: 2.1-dev`), `dresscode.neon` + `check-cs.sh`/`fix-cs.sh`/`run-tests.sh` z `file-system` (`run-tests.sh` navíc `docker compose up -d --wait` a běh přes všechny DB), `.gitattributes` (včetně `compose.yaml`), `.gitignore` (`/temp`), `LICENSE`, `CHANGELOG.md`, PHPStan i nad `tests/`, `fix-cs.sh` nad celým kódem.
2. **Testy nad všemi DB** (další krok): výběr DB proměnnou prostředí (`DB=mariadb|mysql|pgsql`, výchozí `mariadb`) a konfigurací z `tests/config/databases/`; `local.neon` z gitu odstranit (volitelný lokální override ignorovaný gitem); schéma `setup.mysql.sql` a `setup.pgsql.sql`; serializace přístupu k DB (`Tester\Environment::lock()`) nebo vlastní schéma/DB na proces; asserty na počet řádků; `autoload-dev` místo ručních `require`; testy wrapperů bez DB (unit) + roundtrip přes DB. GitHub Actions: matice PHP × DB přes service kontejnery (MariaDB 11.4, MySQL 8.4, PostgreSQL 17), lowest deps na PHP 8.1, PHPStan, DressCode. Založit GitHub repozitář a remote `github-model`.
3. **Opravy bez změny API** (s regresními testy):
   - `JsonWrapper`: kódovat i objekty (`stdClass`, `JsonSerializable`), oprava phpDocu; řetězec dál kódovat jako JSON hodnotu (změna by byla BC break).
   - `SerializationWrapper`: odstranit `@`, chyba dekódování → výjimka nebo log místo tichého `null` (rozhodnout), `allowed_classes => false`.
   - `EnumWrapper`: kontrola `BackedEnum` dané třídy, neplatná hodnota → výjimka, int-backed enum bez převodu na string; označit `@deprecated` ve prospěch nativní podpory Nextras (jen vynechat `{wrapper …}`).
   - `Entity`: `hasProperty()` místo try/catch, volat `parent::`, `fromValues()` s phpDoc `@return static`.
   - `Facade`: phpDoc generika (`@return E`, `@param E`), aby aplikace nepotřebovaly `@method` a `instanceof`; volitelně cache repozitáře.
4. **Přechod na PSR-4** a dokumentace v `readme.md` (entita, fasáda, wrappery, testovací DB). Vydat **v2.1**, zvednout závislost ve `framework` a `security`.
5. **`ConsistencyChecker` pryč** (v3.0): ve v2.1 označit `@deprecated` (odkaz na `framework/bin/deploy/db-checker.sh`) a ve `framework` odstranit službu z `config/model.neon`; ve v3.0 smazat `src/ConsistencyChecker`, test, `database:` z `tests/config/dbal.neon` a závislost `nette/database` (framework ji má vlastní).

### Rozhodnutí (2026-12-14)

- `ConsistencyChecker`: ve 2.1 `@deprecated`, ve 3.0 se odstraní úplně.
- `SerializationWrapper`: obnova objektů se zakáže rovnou ve 2.1 (`allowed_classes => false`), jde o bezpečnostní opravu. Objekty uvnitř uložených polí se pak načtou jako `__PHP_Incomplete_Class`, uvést v upgrade notes.
- Verze DB: testovat i starší verze z období PHP 8.1–8.4 (2021–2024) a novější: MariaDB 10.6, 10.11, 11.4, 11.8; MySQL 8.0, 8.4, 9.x; PostgreSQL 14–18.

### Plán pro 3.0 (mění API)

- Odstranit `ConsistencyChecker` a závislost `nette/database`.
- Odstranit `EnumWrapper` (nativní podpora Nextras).
- `JsonWrapper`: zvážit dekódování do polí místo `stdClass` (immutable wrapper nepozná změnu uvnitř objektu) a nejednoznačné zacházení s řetězcem.
- `Facade`: abstraktní `create`/`update`/`delete` vynucují implementaci i tam, kde nedává smysl (framework má prázdná těla) → zvážit samostatná rozhraní; typy `E` v nativní signatuře nejdou, zůstanou generika.
- `Facade::getRepository()` vyhodí `LogicException`/vlastní `InvalidStateException`.
- `Entity::onCreate()` nastavuje `createdAt` už při `new` (Nextras volá `onCreate()` v konstruktoru), ne při vložení do DB → zvážit `onBeforeInsert()`.
