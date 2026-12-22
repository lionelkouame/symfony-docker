# ADR T0019: Read Models Belong to the Application Layer and Expose Primitives Only

- **Status**: Accepted
- **Date**: 2026-12-22
- **Origin**: Compliance Store ("harden the Clean Architecture boundaries", 2026-12-04), issue #3
- **Amends**: ADR 0001 §5, ADR 0002 §1 and §2, ADR 0003 §1 and §3

---

## Context

Read models lived in `Domain/ReadModel/` and could carry Value Objects. The Presentation therefore
imported Domain classes: an Output DTO called `->value()` on a Value Object, a change in the Domain
rippled to the HTTP contract, and Deptrac had to let every adapter see the whole Domain. A read model
is not a business concept either: it is the shape a use case answers with.

## Decision

1. Read models live in **`src/Application/ReadModel/<Feature>/`**, `final readonly`, with public
   promoted properties.
2. Their public properties are **primitives only**: scalars, `\DateTimeImmutable`, lists of those,
   or other read models. Never an entity, a Value Object or a Domain enum.
3. A read model may receive a Domain object to build itself (`fromEntity()`); it never exposes it.
4. **The Presentation depends on the Application only**: use cases, their Request and Response, and
   read models. No `use App\Domain\...` under `Infrastructure/Presentation/`. The other adapters
   implement ports and still see the Domain.

```php
namespace App\Application\ReadModel\Order;

final readonly class OrderDetails
{
    public function __construct(
        public string $id,
        public string $status,
        public int $quantity,
        public \DateTimeImmutable $placedAt,
    ) {}

    public static function fromEntity(Order $order): self
    {
        return new self(
            id: $order->id()->value(),
            status: $order->status()->value,
            quantity: $order->quantity()->value(),
            placedAt: $order->placedAt(),
        );
    }
}
```

Two checks enforce it:

- **Deptrac**: `ReadModel` and `Presentation` are layers; `Presentation` may depend on `UseCase` and
  `ReadModel`, not on `Domain`.
- **`tests/Unit/Architecture/ReadModelsExposePrimitivesOnlyTest`**: no public property of a read model
  is typed with a class of `App\Domain`.

## Consequences

### Positive

- The HTTP contract no longer moves when a Value Object is renamed or reshaped.
- The dependency rule of the Presentation fits in one line and is checked.

### Negative

- Each read model maps Value Objects to their value by hand.
- A Domain enum reaches the Output as its backed value, not as a type.

## Changes from the original

- Rule 2 is checked by an architecture test; Compliance Store relies on Deptrac and on review.
