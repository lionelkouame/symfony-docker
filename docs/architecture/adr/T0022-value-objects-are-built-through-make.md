# ADR T0022: Value Objects Are Built Through `make()`, With a Private Constructor and No Public Property

- **Status**: Accepted
- **Date**: 2026-12-22
- **Origin**: Compliance Store issue #105 ("Uniformiser les value objects"), issue #3
- **Amends**: ADR 0005 §1

---

## Context

ADR 0005 let a Value Object validate "in its constructor (or a named constructor)". Two styles grew
side by side: `new Quantity(3)` with a `public readonly $value` read as `->value`, and
`OrderId::make($value)` with a private state read as `->value()`. A factory could be bypassed with
`new`, and a Value Object that needed two ways of being built (compute a hash, or rebuild it from a
stored digest) had a single constructor to do both.

## Decision

1. **The constructor is private.** It holds the invariant and throws `InvalidValueException`.
2. **`make()` is the entry point**: a public static factory, present on every Value Object. A second
   way of building it is a named factory next to `make()`: `FileHash::fromDigest()`,
   `BirthDate::fromDateTime()`.
3. **The state is private and read through accessors**: `value()` when there is one value, named
   accessors otherwise (`amount()`, `currency()`). No public property.
4. Enums are not concerned (no constructor), nor are interfaces and traits. `IdentifierTrait`
   already follows the rule, so identifiers do not change.

```php
final readonly class Quantity
{
    /**
     * Private: the invariant is checked here, whichever factory is used.
     *
     * @throws InvalidValueException when the quantity is lower than 1
     */
    private function __construct(
        private int $value,
    ) {
        if ($this->value < 1) {
            throw new InvalidValueException('A quantity must be at least 1.');
        }
    }

    /**
     * The entry point, present on every Value Object.
     *
     * @throws InvalidValueException when the quantity is lower than 1
     */
    public static function make(int $value): self
    {
        return new self($value);
    }

    public function value(): int
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
```

`tests/Unit/Architecture/ValueObjectsFollowTheConventionTest` checks the three rules on every class
of `src/Domain/ValueObject/`.

## Consequences

### Positive

- One way to build a Value Object: `new` is impossible outside the class, `->value` does not exist.
- A second factory can be added without touching the existing callers.
- The internal representation can change (a `\DateTimeImmutable` instead of a string) behind the
  accessors.

### Negative

- A factory and an accessor to write for each Value Object.
- Bringing an existing project up to date touches every `new <ValueObject>(...)` and every `->value`:
  use cases, Doctrine types, fixtures and tests.

## Changes from the original

- The guard test lives in `tests/Unit/Architecture/` with the other conventions. The template ships no
  concrete Value Object, so the check is proven on two fixtures, one that complies and one that does
  not.
