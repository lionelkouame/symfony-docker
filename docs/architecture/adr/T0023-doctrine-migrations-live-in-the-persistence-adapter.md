# ADR T0023: Doctrine Migrations Live in the Persistence Adapter

- **Status**: Accepted
- **Date**: 2026-12-22
- **Origin**: Compliance Store issue #98 ("move Doctrine migrations into Infrastructure/Persistence/Doctrine"), issue #3
- **Amends**: ADR 0015 §5, ADR 0001 §2

---

## Context

Migrations sat in `migrations/` at the root of the project, where the Symfony recipe puts them. They
are Doctrine code describing a Doctrine schema: everything else Doctrine owns (mapping, types,
repositories, fixtures) already lives in `src/Infrastructure/Persistence/Doctrine/` (ADR 0010,
ADR 0015). Replacing the persistence technology meant remembering one more folder outside the adapter.

## Decision

1. Migrations live in **`src/Infrastructure/Persistence/Doctrine/Migrations/`**.
2. Their namespace stays **`DoctrineMigrations`**: the `doctrine_migration_versions` table stores the
   class name of every executed migration, so a move changes nothing in an existing database.
3. They are not application code, and five places say so:

| File                                       | Change                                                                       |
| ------------------------------------------ | ---------------------------------------------------------------------------- |
| `config/packages/doctrine_migrations.yaml` | `migrations_paths` points to the new directory                               |
| `config/services.yaml`                     | the directory is excluded from the `App\` service registration               |
| `composer.json`                            | `exclude-from-classmap`: an optimised autoload does not report them          |
| `deptrac.yaml`                             | `exclude_files`: they belong to no layer                                     |
| `frankenphp/docker-entrypoint.sh`          | the `find` deciding whether to migrate at start looks into the new directory |

4. `frankenphp/docker-entrypoint.sh` is a file of dunglas/symfony-docker, edited outside the
   extension points ADR 0001 relies on, because the path is hardcoded in it. The edit is one line,
   listed in `docs/template/updating.md`.

`tests/Unit/Architecture/MigrationsLiveInThePersistenceAdapterTest` checks that Doctrine and the
entrypoint read the same directory, and that no migration is left in `migrations/`. Without it, an
upstream merge bringing `./migrations` back would make the production container start **without
migrating and without any error**.

### Bringing an existing project up to date

```console
git mv migrations/*.php src/Infrastructure/Persistence/Doctrine/Migrations/
make build   # the entrypoint is part of the image
make test
```

Nothing to do in the databases: class names are unchanged.

## Consequences

### Positive

- Everything Doctrine owns is in one folder; the root of the project loses a directory.
- The path the container checks at start is covered by a test.

### Negative

- One upstream file is no longer byte-identical: a conflict is possible on that line at each
  `make upstream-merge`.
- PHPStan now analyses migrations, since they are under `src/`.
- A project that takes the configuration without moving its files stops migrating; the test above
  turns that into a failing build.

## Changes from the original

- The guard test is added: Compliance Store has no upstream to merge, the template does.
- Migrations are excluded from Deptrac in the same change; Compliance Store did it when it gave each
  adapter its own layer.
