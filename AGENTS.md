<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>

---

# Project Notes — DDD API Boilerplate

This project ports the Yii3-API-HR layered DDD architecture to Laravel 13
(API-only). Structure: `app/Domain` (entities, repository interfaces, domain
services), `app/Application` (commands, DTOs, application services),
`app/Infrastructure` (query-builder repositories, MongoDB sync, security),
`app/Http` (controllers, form requests, input validators, middleware),
`app/Shared` (exceptions, request params, value objects).

Key conventions (inherited from the source project — keep them):

- Repository interfaces use `$entity` as the param name for insert/update/delete.
- All repositories expose `verifyLockVersion(object $entity, ?int $version): void`
  backed by the `Infrastructure\Concerns\ManagesPersistence` trait.
- `DetailInfoFactory::build()` throws if uninitialized — always chain
  create/update/delete/restore before build.
- Username fallback convention: actor username or `'system'`.
- Detail-info embedding uses `Entity::toPersistence()` for references.
- `ResourceStatus` is a state machine — do NOT replace with Laravel `SoftDeletes`.
- Do NOT use Eloquent models for domain logic; repositories use the query builder.
- Translation files live in `lang/{locale}/messages/` — the `messages/`
  subdirectory avoids collision with Laravel's own translation groups
  (never create `lang/en/validation.php` at top level, it breaks validator messages).
- Access map closures live in `app/Infrastructure/Security/access-map.php`,
  NOT in `config/` (closures break `config:cache`).
- Controllers read validated input per-key: `$request->validated('name')`.
  For optional typed fields NEVER cast unconditionally (`(int) null` is 0,
  silently turning "not sent" into a real value) — use the null-safe
  `App\Shared\Utility\Cast`: `Cast::intOrNull($request->validated('status'))`.

## The Example module — reference implementation

`Example` is the ONLY module in this boilerplate — it exists as the living
reference for building new modules. Beyond the standard fields
(id, name, status, detail_info) it demonstrates the JSON-column pattern:
`contact` is a JSON column backed by `App\Domain\Example\ValueObject\Contact`.

Follow that pattern for new JSON columns — never raw `json_decode` arrays
in entities:

- VO with private constructor + validating `fromArray()` + `toArray()`
- domain validation errors thrown from inside the VO (translated messages)
- repository decodes in `reconstituteFromRow()` (via `castToArray`) and
  encodes in `mapEntityToTable()` (via `encodeJson`)
- override `listJsonKeys()` so list responses return decoded arrays
- form request validates shape only (`array`, item types); format rules
  belong to the VO

## Validation layer — InputValidator per module

Ported from Yii3's `Api/V1/{Module}/Validation` split. Each module has ONE
input validator at `app/Http/Validation/V1/{Module}/{Module}InputValidator.php`
containing ALL validation rules for that module, selected by context via
`match($context)` — the single source of truth:

- `app/Shared/Validation/ValidationContext.php` — context constants
  (SEARCH/CREATE/UPDATE/DELETE/RESTORE/APPROVE/REJECT; add custom
  business contexts there as needed — e.g. approve/payment workflows)
- `app/Shared/Validation/AbstractInputValidator.php` — base class;
  failures throw `Illuminate\Validation\ValidationException`, so the
  422 envelope is identical to form request validation
- Form requests stay thin: whitelist + sanitize only, `rules()` delegates:
  `return $this->inputValidator->rulesFor(ValidationContext::CREATE, $this->all());`
- For non-CRUD custom contexts, invoke the validator directly from a
  controller or application service:
  `$this->inputValidator->validate(ValidationContext::APPROVE, $data);`
  (see `tests/Unit/Validation/ExampleInputValidatorTest.php` for proof
  this works outside the HTTP cycle)
- Rule mapping from Yii3: `Required/StringValue/Length/In` → native Laravel
  rules; `UniqueValue` → `Rule::unique()`; conditional `when:` (lock_version)
  → plain PHP condition in the match arm; `HasNoDependencies` is ported at
  `app/Shared/Validation/Rules/HasNoDependencies.php`
- 46 translation keys referenced by inherited shared code (e.g.
  `user.not_found`) have never been defined — if a response ever shows a
  raw key, that's why; define the key deliberately, don't assume it exists

## Verification commands

```bash
# Tests (PHPUnit) — uses PostgreSQL test database dev_laravel_boilerplate_test
./vendor/bin/phpunit

# Code style
./vendor/bin/pint --test

# Smoke test
php artisan route:list
php artisan migrate:fresh --seed
```


## Module generator — `make:module`

Generate a complete simple module (archetype: `id`, `name`, `status`,
`detail_info`) across all layers — Domain, Application, Infrastructure,
Presentation — plus migration, feature test, and automatic wiring:

```bash
php artisan make:module Customer        # or: composer module-generate Customer
```

What it produces (~21 files): entity, repository interface, domain service,
create/update commands, DTO response, application service, repository +
MongoDB schema, migration, input validator (context-based rules), 3 thin
form requests delegating to it, 6 invokable controllers,
feature test (16 tests covering auth/RBAC/validation/locking/lifecycle).

Wiring is inserted automatically into three files at marker comments —
do NOT remove these markers, the generator depends on them:

- `app/Providers/RepositoryServiceProvider.php` —
  `// [module-generator:imports]` and `// [module-generator:bindings]`
- `routes/api.php` —
  `// [module-generator:imports]` and `// [module-generator:routes]`
- `app/Infrastructure/Security/access-map.php` —
  `// [module-generator:permissions]`

After generating: `php artisan migrate`, then run the module's test.
Generated files are pint-clean out of the box (stubs in `stubs/module/`
are maintained to match pint output byte-for-byte — if you edit a stub,
re-render and diff against a pint-clean generated file to verify).

Permissions default to the master-data pattern: kasir for CRUD,
superadmin for restore — adjust `access-map.php` if the module differs.

Complex modules (extra columns, relations, embedding) are
NOT in generator scope — write them manually using Example as reference.
