# ADR T0025: Doctrine Types Mirror the Value Object Tree

- **Status**: Accepted
- **Date**: 2026-12-22
- **Origin**: Compliance Store issue #100 ("organize Doctrine types by value object context"), issue #3
- **Amends**: ADR 0015 §2

---

## Context

ADR 0015 puts one DBAL type per stored Value Object in `Persistence/Doctrine/Type/`, a flat folder.
Value Objects are grouped by feature (`ValueObject/<Feature>/`), their types were not: a project
soon has dozens of files side by side, the type of a Value Object is found by scanning the list, and
two features cannot both have a `StatusType`.

## Decision

1. **A type lives in the same sub-folder as the Value Object it stores**:
   `Domain/ValueObject/<Path>/<Name>.php` ↔ `Persistence/Doctrine/Type/<Path>/<Name>Type.php`.

```text
Domain/ValueObject/                 Infrastructure/Persistence/Doctrine/Type/
├── Customer/                       ├── Customer/
│   └── CustomerName.php            │   └── CustomerNameType.php
└── Order/                          └── Order/
    ├── OrderId.php                     ├── OrderIdType.php
    └── Quantity.php                    └── QuantityType.php
```

2. **The DBAL name of a type (`order_id`) does not move with it.** The mapping and the schema only
   know that name: moving a type needs no migration, only its class name in
   `config/packages/doctrine.yaml`.
3. A type named after no Value Object (an abstract base shared by several types, a helper) is not
   concerned.
4. PHPStan's relaxed checked-exception rule (ADR 0015 §2) covers the whole `Type/` tree.

`tests/Unit/Architecture/DoctrineTypesMirrorValueObjectsTest` reports every `<Name>Type.php` that is
not in the folder of the Value Object `<Name>`.

## Consequences

### Positive

- The type of a Value Object is found from its path, and the reverse.
- Two features may each have a type of the same name.

### Negative

- Moving a Value Object to another feature moves its type as well; the test says so.
- Bringing an existing project up to date renames every type class (`git mv`, namespace,
  `doctrine.yaml`), without touching the database.

## Changes from the original

- The guard test is added, and limited to the types named after a Value Object so that base types
  keep their place.
