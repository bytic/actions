# AGENTS.md

## Purpose
- `bytic/actions` is a lightweight PHP 8.1+ library for implementing reusable "actions" with trait-based composition (`src/Action.php`, `src/Behaviours/AsAction.php`).
- `Action` classes are intentionally thin; behavior is added via traits (`Runnable`, `HasAttributes`, optional entity/observer traits).

## Core Architecture
- Entry points are static: `YourAction::run(...$args)` creates an instance via `make()` and delegates to `handle()` or `__invoke()` (`src/Behaviours/Runnable.php`).
- `make()` integrates with DI when global `app()` exists; otherwise it uses `new static()` (`src/Behaviours/Runnable.php`).
- Attribute state lives on the action instance (`$attributes`) with fluent setters/getters (`src/Behaviours/HasAttributes.php`).
- Observable actions extend `ObservableAction`, implementing `SplSubject` semantics through `ObservableBehavior` (`src/ObservableAction.php`, `src/Observers/Subject/ObservableBehavior.php`).
- Observer dispatch is state-name driven: observer method matching state name is called if present, then optional `onStateChange()` (`src/Observers/Observers/ObserverBehavior.php`).

## Data and Entity-Oriented Traits
- Record fetching traits depend on Nip ORM repositories (`RecordManager`) and query generation from params (`src/Behaviours/Entities/HasRepository.php`, `src/Behaviours/Entities/HasSelectQuery.php`).
- `FindRecord`/`FindRecords` provide reusable `fetch()` flows and optional fallback behavior via `orReturn()` (`src/Behaviours/Entities/FindRecord.php`, `src/Behaviours/HasReturn/HasDefaultReturn.php`).
- `HasReturn` lazily builds a cached return value through `generateNewReturn()` + `populateReturn()` hooks (`src/Behaviours/HasReturn/HasReturn.php`).

## Logging + State Flow
- `ObservableLogBehavior` maps PSR-3 methods (`info`, `warning`, etc.) into `State` objects and calls `setState()` (`src/Observers/Subject/ObservableLogBehavior.php`).
- `setState()` normalizes strings/objects through `State::from(...)` and immediately notifies all attached observers (`src/Observers/Subject/ObservableBehavior.php`, `src/Observers/State/State.php`).
- Console integration is provided by `ObserverConsoleOutput`, which writes tagged Symfony console messages (`src/Observers/Observers/ObserverConsoleOutput.php`).

## Test and Quality Workflow
- Install deps with Composer: `composer install --no-interaction --prefer-dist` (from CI in `.github/workflows/tests.yml`).
- Run tests with PHPUnit: `vendor/bin/phpunit` (configured by `phpunit.xml.dist`, bootstrap in `tests/bootstrap.php`).
- Static analysis config exists for both PHPStan and Psalm (`phpstan.neon`, `psalm.xml`); code style uses Bytic phpqa config via `.php-cs-fixer.dist.php`.
- Current CI matrix targets PHP `8.1`, `8.2`, `8.3` (`.github/workflows/tests.yml`); `.travis.yml` is present but reflects older historical versions.

## Project-Specific Conventions to Follow
- Prefer trait composition over deep inheritance when adding capabilities to an action (`src/Behaviours/*`).
- Keep action surface minimal: implement `handle()` for `run()` compatibility (see `tests/fixtures/BasicAction.php`).
- For observable behavior, assert emitted `State` values and context keys in tests (see `tests/src/ObservableActionTest.php`).
- Tests are organized by feature under `tests/src` with small fixture classes under `tests/fixtures`.

