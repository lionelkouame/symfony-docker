# ADR T0020: Use Cases Share No Interface

- **Status**: Accepted
- **Date**: 2026-12-22
- **Origin**: Compliance Store ("harden the Clean Architecture boundaries", 2026-12-04), issue #3
- **Amends**: ADR 0003 §2, which it supersedes

---

## Context

ADR 0003 gave every use case a generic contract, `UseCaseInterface<TRequest, TResponse>`, plus two
marker interfaces for Requests and Responses. PHP cannot narrow a parameter type in an
implementation, so every `execute()` had to be declared with `UseCaseRequestInterface $request`: the
real Request type only existed in a PHPDoc `@implements`. Calling a use case with the wrong Request
was not a PHP error, and nothing consumed use cases through the interface anyway: providers,
processors and tests inject the concrete class.

## Decision

1. A use case exposes **one public method, `execute()`, natively typed with its own Request and its
   own Response**. It implements no interface.

```php
final readonly class PlaceOrderUseCase
{
    public function __construct(
        private OrderRepositoryInterface $orders,
        private IdGeneratorInterface $ids,
    ) {}

    /**
     * @throws InvalidValueException
     */
    public function execute(PlaceOrderRequest $request): PlaceOrderResponse
    {
        $order = Order::place(OrderId::make($this->ids->generate()), Quantity::make($request->quantity));
        $this->orders->add($order);

        return new PlaceOrderResponse(PlacedOrder::fromEntity($order));
    }
}
```

2. `UseCaseInterface`, `UseCaseRequestInterface` and `UseCaseResponseInterface` are removed. Requests
   and Responses are plain `final readonly` classes.
3. The rest of ADR 0003 stands: one folder per action holding the three classes, a Request even when
   there is no parameter, never `null`, business exceptions declared with `@throws`.

`tests/Unit/Architecture/UseCaseContractTest` replaces the generics PHPStan used to check: every
`<Action>UseCase` sits in a folder named `<Action>/`, implements nothing, and has `execute()` as its
only public method, taking one `<Action>Request` and returning a non-nullable `<Action>Response`
from the same folder.

## Consequences

### Positive

- PHP itself rejects a wrong Request, and the IDE completes its properties without any annotation.
- Three interfaces and one `@implements` per use case disappear.

### Negative

- No common type to decorate or dispatch use cases generically (a bus, a logging decorator).
- The shape of a use case is guaranteed by a test rather than by the type system.

## Alternatives Considered

- **Keep the generic interface.** Rejected: its signature erases the very types the contract is about.
- **An abstract base class declaring `execute()`.** Rejected: same erasure, plus inheritance in every
  use case.

## Changes from the original

- The contract is checked by an architecture test; Compliance Store relies on review.
