# ADR T0021: One Deptrac Layer per Adapter, and Nothing Escapes the Analysis

- **Status**: Accepted
- **Date**: 2026-12-22
- **Origin**: Compliance Store ("harden the Clean Architecture boundaries", 2026-12-04), issue #3
- **Amends**: ADR 0002 §2 and §3, ADR 0010 §1, ADR 0012 §4, ADR 0016 §1

---

## Context

`deptrac.yaml` declared one `Infrastructure` layer and one `Vendor` layer. Three things went unchecked:

- an adapter could depend on another adapter (a Doctrine repository calling the workflow adapter),
  although each one is meant to be replaceable on its own (ADR 0010);
- any adapter could use any library: API Platform in a repository, Doctrine in a Provider;
- a library missing from the `Vendor` layer was only _reported_ as uncovered: the build stayed green.

## Decision

### 1. Each adapter is a layer

`Presentation`, `Persistence`, `Identity`, `Event`, `Workflow`, `Validation`, plus `Kernel`. An
adapter depends on the Domain and on the Application (application services excepted, ADR 0012),
**never on another adapter**.

The Presentation is narrower: it sees use cases and read models only (ADR T0019). It is also the one
adapter allowed to depend on another, `Validation`, whose constraints its Input DTOs carry (ADR 0007).

### 2. Each library is a layer, granted adapter by adapter

| Layer                          | May depend on                                                  | Libraries                     |
| ------------------------------ | -------------------------------------------------------------- | ----------------------------- |
| `Domain`                       | nothing                                                        | none                          |
| `ApplicationPort`, `ReadModel` | `Domain`                                                       | none                          |
| `UseCase`                      | `Domain`, `ApplicationPort`, `ReadModel`, `ApplicationService` | none                          |
| `ApplicationService`           | `Domain`, `ApplicationPort`, `ReadModel`                       | none                          |
| `Presentation`                 | `UseCase`, `ReadModel`, `Validation`                           | API Platform, Symfony, Assert |
| `Persistence`                  | `Domain`, `ApplicationPort`, `ReadModel`, `UseCase`            | Doctrine, Assert              |
| `Identity`                     | `Domain`, `ApplicationPort`, `ReadModel`, `UseCase`            | Symfony                       |
| `Event`, `Workflow`            | `Domain`, `ApplicationPort`, `ReadModel`, `UseCase`            | Symfony, PSR                  |
| `Validation`                   | `Domain`                                                       | Symfony                       |
| `Kernel`                       | nothing                                                        | Symfony                       |

A library without a layer is allowed nowhere: the catch-all `OtherVendor` layer collects every
namespace that is neither `App\` nor a declared library, and no rule grants it.

### 3. Nothing escapes the analysis

`make deptrac`, `composer deptrac` and the CI run two commands:

- `deptrac analyse --fail-on-uncovered`: a dependency on a class that belongs to no layer fails;
- `deptrac debug:unassigned`: a class of `src/` that belongs to no layer fails. Without it, a new
  `Infrastructure/<Concern>/` folder would go unchecked, since its layer does not exist yet.

Adding an adapter or a library therefore starts in `deptrac.yaml`: declare its layer, then list who
may depend on it.

## Consequences

### Positive

- Replacing one adapter cannot break another: the build proves they do not know each other.
- A new library is a visible decision (one layer, one line per adapter that may use it).
- An adapter or a library added without its layer fails the build instead of escaping the rule.

### Negative

- More configuration: one layer per adapter and per library.
- Stricter than before for Persistence, which loses Symfony: a Doctrine adapter that needs a Symfony
  class (a bridge type, a `Uuid`) must be granted it explicitly in the project.

## Changes from the original

- The Application stays split into four layers, so ADR 0012 is still enforced and the Presentation is
  limited to use cases and read models; Compliance Store lets it see the whole Application.
- `Validation` is declared ahead of the first custom constraint, with the one adapter-to-adapter
  permission it needs.
- `debug:unassigned` is added, and `--fail-on-uncovered` also goes into the Composer script;
  Compliance Store runs `analyse --fail-on-uncovered` in its Makefile and CI only.
- `Storage` and `Encryption` are not declared: the template ships no such adapter.
