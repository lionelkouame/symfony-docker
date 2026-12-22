# ADR T0018: A Port Lives in the Layer That Calls It

- **Status**: Accepted
- **Date**: 2026-12-22
- **Origin**: Compliance Store ("Port and adapter" refactoring, 2026-12-04), issue #3
- **Amends**: ADR 0002 §2, ADR 0010 §2, ADR 0011 §3, ADR 0012 §2, ADR 0013 §2, ADR 0014 §1

---

## Context

Every port was declared in `Domain/Port/`, whoever called it. Most of them (the event publisher, the
ID generator, the transaction, the workflow engine) are never called by the Domain: only use cases
use them. Keeping them in the Domain made it describe orchestration concerns that are not business
rules, and hid which abstractions the model itself relies on.

## Decision

**A port is declared in the layer that calls it.**

```text
src/
├── Domain/Port/<Concern>/          # called by the Domain, or part of the model
│   ├── Identity/IdValidatorInterface.php               # called by IdentifierTrait
│   └── Repository/<Aggregate>RepositoryInterface.php   # aggregates in, aggregates out
│
└── Application/Port/<Concern>/     # called by use cases and application services only
    ├── Event/DomainEventPublisherInterface.php
    ├── Identity/IdGeneratorInterface.php
    ├── Persistence/TransactionInterface.php
    └── Workflow/WorkflowEngineInterface.php
```

1. `Domain/Port/` keeps the ports that an entity, a Value Object or a Domain service calls
   (`IdValidatorInterface`, used by `IdentifierTrait`) and the **repositories**, which belong to the
   model: they speak its language.
2. `Application/Port/` holds the ports that only use cases and application services call: publishing
   events, generating identifiers, transactions, workflows, and the gateways to external systems
   (object storage, encryption, mail, payment...).
3. When in doubt: if no class of `src/Domain` would ever call the port, it is an Application port.
4. Nothing else changes. Folders are named after a concern, never after a pattern or a catch-all
   (ADR 0010); every port ends with `Interface`; adapters stay in
   `Infrastructure/<Concern>/<Technology>/` and are bound in `config/services.yaml`.

Deptrac checks it: `ApplicationPort` is a layer that may depend on the Domain, while the Domain may
depend on nothing. A Domain class calling an Application port fails the build.

## Consequences

### Positive

- Reading `Domain/Port/` tells what the business rules depend on, and nothing else.
- Orchestration abstractions sit next to the use cases that call them.

### Negative

- Two places to look for a port: "who calls it?" must be answered each time one is added.
- A port that the Domain starts calling has to move to `Domain/Port/`.

## Changes from the original

- The concern folders and names of the template are kept (`Port/Identity/`, the `Interface` suffix):
  Compliance Store still uses `Port/Service/` and `DomainEventPublisher` (see ADR 0010).
