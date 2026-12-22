# Changelog

All notable changes to this **template** are documented in this file, so that projects created from
it know what `make template-sync` imports. Changes merged from `dunglas/symfony-docker` are not
listed: see the upstream history.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [Unreleased]

### Changed

Conventions decided in Compliance Store since the template was created (2026-11-27), issue #3. A
project that imports them with `make template-sync` should expect `make test` to fail until it has
applied them: all but the single-migration rule are checked, and each ADR below says what to move.

- **Ports live in the layer that calls them**: the event publisher, the ID generator, the transaction
  and the workflow engine move from `Domain/Port/` to `Application/Port/<Concern>/`; `Domain/Port/`
  keeps the repositories and `IdValidatorInterface` (ADR T0018).
- **Read models belong to the Application layer** (`Application/ReadModel/<Feature>/`) and expose
  primitives only; the Presentation no longer depends on the Domain (ADR T0019).
- **Deptrac**: one layer per adapter and per library, a catch-all layer refusing undeclared
  libraries, `--fail-on-uncovered`, and `debug:unassigned` so that no class of `src/` escapes the
  analysis (ADR T0021).
- **Value Objects** have a private constructor, a public static `make()` and no public property
  (ADR T0022).
- **Doctrine migrations** move from `migrations/` to
  `src/Infrastructure/Persistence/Doctrine/Migrations/`; `frankenphp/docker-entrypoint.sh` looks
  there before migrating, so the image must be rebuilt (ADR T0023).
- **A single migration until v1**, edited in place (ADR T0024).
- **Doctrine types mirror the Value Object tree**: `Type/<Feature>/<ValueObject>Type` (ADR T0025).
- New template ADRs are numbered `T0018`, `T0019`... so that they never collide with the ADRs a
  project numbers from 0018.

### Removed

- `UseCaseInterface`, `UseCaseRequestInterface` and `UseCaseResponseInterface`: `execute()` is
  natively typed with the use case's own Request and Response (ADR T0020).

### Added

- Architecture tests for the conventions above: read models, use case contract, Value Objects,
  migrations directory, Doctrine types. They share `tests/Unit/Architecture/Sources`, which lists the
  files or the classes of a folder of `src/`.
- `make db-reset`: drops the development database and rebuilds it from the migrations (refuses to run
  when `APP_ENV` is not `dev`).
- Installed Symfony 8.1 application: API Platform 5, Doctrine ORM 3 with PostgreSQL, Workflow, Uid,
  Validator; PHPUnit, PHPStan (level max), Deptrac, Doctrine fixtures.
- Clean Architecture layers (`src/Domain`, `src/Application`, `src/Infrastructure`) with the shared
  building blocks: business exception categories, identifier trait, domain events, ports for event
  publishing, identity, transactions and workflows, and their Symfony / Doctrine adapters.
- Reference use case `CheckSystemStatus`, exposed as `GET /api/v1/health`, tested at unit, API and CI
  level.
- Architecture tests: business exceptions are categorised, no generic SPL argument exception in the core.
- `Makefile`, shared pre-commit hook, CI steps (health check, Deptrac, PHPStan, migrations, PHPUnit,
  schema validation), issue and pull request templates, labels as code.
- Documentation: template approach, update guide, architecture guide and 17 agnostic ADRs distilled
  from the Compliance Store project, with the inconsistencies of the original documentation fixed.
