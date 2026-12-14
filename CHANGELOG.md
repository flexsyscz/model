Changelog
=========

2.1 (2026-12-14)
----------------

**Upgrade notes**

- PHP is limited to 8.1 - 8.4.
- `nette/utils` 4.0 is a direct dependency (used by the wrappers).
- **`SerializationWrapper` does not restore objects any more** (`unserialize()` with `allowed_classes => false`), data from the database cannot create instances of application classes. Objects stored inside the array are read as `__PHP_Incomplete_Class`. Store plain arrays, or use `JsonWrapper`.
- `EnumWrapper` throws `InvalidArgumentException` when a value other than the enum of the property is assigned, and `Nextras\Orm\Exception\NullValueException` for `null` in a non-nullable property. Previously such a value was silently stored as `NULL`.
- `Entity::onCreate()` and `onBeforeUpdate()` set `createdAt`/`updatedAt` only when the entity declares them and do not hide errors any more, e.g. `createdAt` of a wrong type throws an exception. Entities overriding the hooks should call `parent::`.

**Added**

- Documentation, license, changelog and continuous integration.
- Tests run on MariaDB 10.6 – 11.8, MySQL 8.0 – 9 and PostgreSQL 14 – 18, locally in Docker (`compose.yaml`).

**Changed**

- `Facade` generics: `create()` returns `E`, `update()` and `delete()` accept `E` (phpDoc only). `Entity::fromValues()` returns `static` (phpDoc only).
- Autoloading by PSR-4 instead of a classmap.
- Coding standard checked by DressCode instead of the abandoned `nette/coding-standard`, which was removed from the dev dependencies.

**Fixed**

- `JsonWrapper` stored objects (`stdClass` read from the database, `JsonSerializable`) as `NULL`, so writing a changed JSON object lost the data.
- `EnumWrapper` supports int-backed enums stored in string columns and vice versa.

**Deprecated**

- `ConsistencyChecker\Checker`, it will be removed in 3.0. Use `bin/deploy/db-checker.sh` of `flexsyscz/framework`, which compares indexes, foreign keys and PostgreSQL databases too.
- `Wrappers\EnumWrapper`, Nextras ORM 5 supports backed enums natively. Remove the `{wrapper EnumWrapper}` modifier.


Older versions
--------------

See the tags `v2.0.1`, `v2.0`, `v1.0.2`, `v1.0.1` and `v1.0` in the git history.
