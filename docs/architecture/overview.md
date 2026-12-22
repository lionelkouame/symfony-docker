# Guide d'architecture (Clean Architecture & DDD)

Ce guide décrit **comment le code est organisé et pourquoi**. Chaque règle renvoie à l'ADR qui la
justifie ; les outils qui la vérifient sont listés en fin de document.

---

## 🏗️ Les couches

Le code est rangé **par couche**, puis **par fonctionnalité** (`<Feature>` = une capacité métier :
`Order`, `Customer`...). Le template livre la fonctionnalité `System` (health check) comme exemple
de référence.

```text
src/
├── Domain/                         # MÉTIER PUR — aucune dépendance (ni Symfony, ni Doctrine)
│   ├── Entity/                     # Entités & agrégats, n'exposent que des Value Objects
│   ├── ValueObject/<Feature>/      # Valeurs immuables : constructeur privé, fabrique make()
│   │   └── IdentifierInterface + IdentifierTrait   # base de tous les identifiants
│   ├── Event/<Feature>/            # Événements métier au passé (DomainEvent)
│   ├── Exception/                  # Catégories d'exceptions + Exception/<Feature>/
│   └── Port/                       # Ports appelés par le Domain ou faisant partie du modèle
│       ├── Identity/               # IdValidatorInterface
│       └── Repository/             # <Aggregate>RepositoryInterface
│
├── Application/                    # ORCHESTRATION
│   ├── UseCase/<Feature>/<Action>/ # <Action>Request, <Action>Response, <Action>UseCase
│   ├── ReadModel/<Feature>/        # Projections en primitifs renvoyées par les use cases
│   ├── Port/<Concern>/             # Ports appelés par les use cases (ADR T0018)
│   │   ├── Event/                  # DomainEventPublisherInterface
│   │   ├── Identity/               # IdGeneratorInterface
│   │   ├── Persistence/            # TransactionInterface
│   │   └── Workflow/               # WorkflowEngineInterface
│   └── Service/<Feature>/          # Logique partagée par plusieurs use cases (ADR 0012)
│
└── Infrastructure/                 # TECHNIQUE — <Responsabilité>/<Technologie>/ (ADR 0010)
    ├── Event/Symfony/              # SymfonyDomainEventPublisher + Listener/<Feature>/
    ├── Identity/SymfonyUid/        # UUID v7
    ├── Persistence/Doctrine/       # DoctrineTransaction, Repository/, Mapping/ (XML), Fixtures/,
    │                               # Type/<Feature>/ (miroir de ValueObject/), Migrations/
    ├── Presentation/ApiPlatform/V1/
    │   ├── Resource/<Feature>/     # <Feature>Resource + <Action>Input / <Action>Output
    │   └── State/{Processor,Provider}/<Feature>/
    └── Workflow/Symfony/           # SymfonyWorkflowEngine
```

Les dossiers vides contiennent un `.gitkeep` : ils matérialisent l'emplacement attendu.

## 🎯 La règle de dépendance

```text
 adaptateurs (Infrastructure) ──► Application ──► Domain
```

- `Domain` ne dépend de **rien** d'autre que PHP.
- `Application` dépend du `Domain`. Dans `Application`, seuls les `UseCase` appellent les `Service`.
- Chaque **adaptateur** d'`Infrastructure` (`Persistence`, `Identity`, `Event`, `Workflow`...) dépend
  du `Domain` et de l'`Application` (hors `Service`), **jamais d'un autre adaptateur**, et n'utilise
  que les bibliothèques qui lui sont accordées.
- La `Presentation` ne voit que l'`Application` (use cases et read models) : ni entité, ni Value
  Object — [ADR T0019](adr/T0019-read-models-belong-to-the-application-layer.md).
- Un **port** est déclaré dans la couche qui l'appelle : `Application/Port/` pour ceux qu'appellent
  les use cases, `Domain/Port/` pour les repositories et ceux que le Domain appelle lui-même —
  [ADR T0018](adr/T0018-ports-live-in-the-layer-that-calls-them.md). L'Infrastructure fournit les
  **adapters** ; `config/services.yaml` les relie (une seule « composition root »).

Vérifiée par **Deptrac** (`make deptrac`) : une couche par adaptateur et par bibliothèque, et une
classe ou une bibliothèque sans couche fait échouer l'analyse —
[ADR 0002](adr/0002-clean-architecture-layers-and-dependency-rule.md),
[ADR T0021](adr/T0021-one-deptrac-layer-per-adapter.md).

> Ajouter un adaptateur (`Infrastructure/<Responsabilité>/`) ou une bibliothèque commence donc dans
> `deptrac.yaml` : déclarer sa couche, puis lister qui a le droit d'en dépendre.

---

## 🔁 Le cycle d'une requête

```text
 HTTP (JSON)
    │
    ▼
 <Action>Input            DTO HTTP, contraintes #[Assert] déclaratives       (ADR 0007)
    │
    ▼
 Processor / Provider     adaptateur : convertit, ne décide rien, aucun try/catch  (ADR 0004)
    │
    ▼
 <Action>Request          primitives uniquement
    │
    ▼
 <Action>UseCase          construit les Value Objects, applique les règles, appelle les ports
    │
    ▼
 <Action>Response         enveloppe un ReadModel en primitifs (ni entité ni Value Object)  (ADR T0019)
    │
    ▼
 <Action>Output           DTO HTTP, primitives → JSON / JSON-LD
```

L'exemple complet est le health check :

| Étape                        | Fichier                                                                                                          |
| ---------------------------- | ---------------------------------------------------------------------------------------------------------------- |
| Resource                     | `Infrastructure/Presentation/ApiPlatform/V1/Resource/System/HealthCheckResource.php`                             |
| Provider                     | `Infrastructure/Presentation/ApiPlatform/V1/State/Provider/System/HealthCheckProvider.php`                       |
| Request / UseCase / Response | `Application/UseCase/System/CheckSystemStatus/`                                                                  |
| Read model                   | `Application/ReadModel/System/SystemStatus.php`                                                                  |
| Output                       | `Infrastructure/Presentation/ApiPlatform/V1/Resource/System/HealthCheckOutput.php`                               |
| Tests                        | `tests/Unit/Application/UseCase/System/`, `tests/Api/HealthCheckApiTest.php`, `tests/http/v1/system/health.http` |

---

## 📐 Conventions par couche

### Domain

- Classes `final` (entités) ou `final readonly` (Value Objects, événements).
- Les entités se construisent par des **constructeurs nommés** (`Order::place(...)`) qui garantissent
  leurs invariants ; pas de setter public sans règle métier.
- Chaque propriété scalaire métier est un **Value Object** ; une liste est une collection
  (`IteratorAggregate` + `Countable`) — [ADR 0005](adr/0005-value-objects-instead-of-primitives.md).
- Un Value Object a un **constructeur privé** et se crée par **`make()`** (ou une fabrique nommée
  `from...()` en plus) ; son état se lit par des accesseurs (`value()`), jamais par une propriété
  publique — [ADR T0022](adr/T0022-value-objects-are-built-through-make.md).
- Un Value Object n'est jamais nul ; l'optionalité est portée par l'entité (`?PhoneNumber`) —
  [ADR 0006](adr/0006-strict-non-nullable-value-objects.md).
- Les identifiants utilisent `IdentifierTrait` : `OrderId::make($value, $validator)`.
- Les Value Objects lèvent `InvalidValueException` ; jamais l'exception SPL d'argument invalide.

### Application

- Un use case par action, trois classes — [ADR 0003](adr/0003-use-case-contract.md). `execute()` est
  sa seule méthode publique, typée par sa propre Request et sa propre Response, sans interface
  commune — [ADR T0020](adr/T0020-use-cases-share-no-interface.md).
- La Response enveloppe un **read model** (`Application/ReadModel/<Feature>/`, `final readonly`) fait
  de primitifs : la Présentation le convertit en Output sans connaître le Domain —
  [ADR T0019](adr/T0019-read-models-belong-to-the-application-layer.md).
- Un use case ne renvoie jamais `null` et déclare ses exceptions métier avec `@throws`.
- Plusieurs écritures → `TransactionInterface::run()`, sans appel réseau à l'intérieur —
  [ADR 0014](adr/0014-transactions-through-a-domain-port.md).
- Publication des événements après la persistance, via `DomainEventPublisherInterface` —
  [ADR 0013](adr/0013-domain-events-through-a-port.md).

### Infrastructure

- `<Responsabilité>/<Technologie>/`, jamais de dossier `Service`, `Gateway`, `Utils`, `Helper` —
  [ADR 0010](adr/0010-infrastructure-by-concern-then-technology.md).
- Un adapter s'appelle `<Technologie><Port>` (`DoctrineTransaction`, `SymfonyUuidGenerator`).
- Les entités sont mappées en **XML** (`Persistence/Doctrine/Mapping/<Entity>.orm.xml`), un type DBAL
  par Value Object stocké, l'unicité garantie par une contrainte en base et traduite en
  `AlreadyExistException` — [ADR 0015](adr/0015-persistence-doctrine-xml-mapping.md).
- Un type DBAL est rangé comme son Value Object : `ValueObject/Order/OrderId` ↔
  `Type/Order/OrderIdType` — [ADR T0025](adr/T0025-doctrine-types-mirror-the-value-object-tree.md).
- Les migrations vivent dans `Persistence/Doctrine/Migrations/` —
  [ADR T0023](adr/T0023-doctrine-migrations-live-in-the-persistence-adapter.md). **Jusqu'à la v1, il
  n'y en a qu'une** : chaque évolution du mapping s'y ajoute (`up()` et `down()`), puis
  `make db-reset` — [ADR T0024](adr/T0024-one-migration-until-v1.md).
- API Platform : une Resource par fonctionnalité qui ne fait que déclarer, un Input par écriture,
  un Output par représentation, `$uriVariables` décrits en PHPDoc shape —
  [ADR 0004](adr/0004-api-platform-confined-to-presentation.md),
  [ADR 0008](adr/0008-uri-variables-contract-in-providers.md).

### Nommage

| Élément                     | Convention                               | Exemple                            |
| --------------------------- | ---------------------------------------- | ---------------------------------- |
| Use case                    | `<Verbe><Nom>UseCase`                    | `PlaceOrderUseCase`                |
| Entrée / sortie de use case | `<Action>Request` / `<Action>Response`   | `PlaceOrderRequest`                |
| Read model                  | nom métier, pas de suffixe technique     | `PlacedOrder`, `OrderDetails`      |
| Port                        | `<Rôle>Interface`                        | `OrderRepositoryInterface`         |
| Adapter                     | `<Technologie><Rôle>`                    | `DoctrineOrderRepository`          |
| Événement                   | participe passé                          | `OrderPlaced`                      |
| Exception                   | fait métier + catégorie                  | `OrderNotFoundException::withId()` |
| DTO HTTP                    | `<Action>Input` / `<Action>Output`       | `PlaceOrderInput`                  |
| Provider / Processor        | `<Action>Provider` / `<Action>Processor` | `GetOrderProvider`                 |
| Service applicatif          | ce qu'il fait, jamais `XxxService`       | `InvoiceNumberer`                  |

---

## 🚨 Gestion des erreurs

Les erreurs métier sont **classées par catégorie** dans le Domain et **traduites en HTTP une seule
fois**, par configuration (`config/packages/api_platform.yaml`) —
[ADR 0009](adr/0009-business-exceptions-translated-once.md).

| Catégorie (`Domain/Exception/`) | Statut HTTP | Exemple                                                  |
| ------------------------------- | ----------- | -------------------------------------------------------- |
| `NotFoundException`             | 404         | `OrderNotFoundException`                                 |
| `AlreadyExistException`         | 409         | `OrderReferenceAlreadyExistsException`                   |
| `InvalidDataException`          | 422         | `InvalidValueException`, `TransitionNotAllowedException` |

- Une nouvelle exception métier hérite de la bonne catégorie : aucun changement côté HTTP.
- Les adapters ne contiennent **aucun `try/catch`** d'exception métier.
- Les messages partent au client : **jamais** de donnée personnelle dedans.

---

## ➕ Ajouter une fonctionnalité (pas à pas)

Exemple : « passer une commande » (`POST /api/v1/orders`).

1. **Issue** (template User Story) puis branche `feature/<n>-place-order` — [ADR 0017](adr/0017-issue-driven-delivery-workflow.md).
2. **Domain** : `ValueObject/Order/{OrderId,OrderReference,Quantity}` (constructeur privé, `make()`),
   `Entity/Order` (constructeur nommé), `Exception/Order/OrderReferenceAlreadyExistsException`
   (extends `AlreadyExistException`), `Port/Repository/OrderRepositoryInterface`,
   `Event/Order/OrderPlaced`. Tests unitaires des Value Objects et de l'entité.
3. **Application** : `ReadModel/Order/PlacedOrder` (primitifs),
   `UseCase/Order/PlaceOrder/{PlaceOrderRequest,PlaceOrderResponse,PlaceOrderUseCase}`, `@throws`
   déclarés. Test unitaire avec des fakes des ports.
4. **Persistence** : `Persistence/Doctrine/Mapping/Order.orm.xml`, `Type/Order/OrderIdType`
   (+ déclaration dans `doctrine.yaml`), `Repository/DoctrineOrderRepository` (traduction de la
   violation d'unicité), binding du port dans `config/services.yaml`. Schéma : `make migration-diff`
   puis, avant la v1, report dans la migration unique et `make db-reset`.
5. **Présentation** : `V1/Resource/Order/{OrderResource,PlaceOrderInput,OrderOutput}`,
   `V1/State/Processor/Order/PlaceOrderProcessor`. Tests API : 201, 409, 422. Requête manuelle dans
   `tests/http/v1/orders/`.
6. `make test`, pull request avec le template, ADR si une convention a changé.

---

## ✅ Qualité

| Outil    | Commande       | Vérifie                                                                      |
| -------- | -------------- | ---------------------------------------------------------------------------- |
| Deptrac  | `make deptrac` | Règle de dépendance entre couches et adaptateurs ; aucune classe hors couche |
| PHPStan  | `make phpstan` | Niveau max sur `src/` et `tests/`, exceptions métier déclarées               |
| PHPUnit  | `make phpunit` | Tests unitaires, d'architecture, d'intégration et API                        |
| Doctrine | `make test-db` | Base de test reconstruite par les migrations + `doctrine:schema:validate`    |
| Tout     | `make test`    | Les quatre ci-dessus — lancé aussi par le hook pre-commit et la CI           |

Les conventions que ni Deptrac ni PHPStan ne voient sont des **tests d'architecture**
(`tests/Unit/Architecture/`) :

| Test                                        | Convention                                                                |
| ------------------------------------------- | ------------------------------------------------------------------------- |
| `BusinessExceptionsAreCategorisedTest`      | Toute exception métier appartient à une catégorie (ADR 0009)              |
| `NoInvalidArgumentExceptionInCoreTest`      | Pas d'exception SPL d'argument invalide dans le cœur (ADR 0009)           |
| `ReadModelsExposePrimitivesOnlyTest`        | Un read model n'expose aucun type du Domain (ADR T0019)                   |
| `UseCaseContractTest`                       | Forme d'un use case : `execute(Request): Response` (ADR T0020)            |
| `ValueObjectsFollowTheConventionTest`       | Constructeur privé, `make()`, pas de propriété publique (ADR T0022)       |
| `MigrationsLiveInThePersistenceAdapterTest` | Doctrine et le conteneur lisent le même dossier de migrations (ADR T0023) |
| `DoctrineTypesMirrorValueObjectsTest`       | Un type DBAL est rangé comme son Value Object (ADR T0025)                 |

Un nouveau test liste les fichiers ou les classes d'un dossier de `src/` avec `Sources` (même
dossier) : le parcours n'est écrit qu'une fois, et un dossier introuvable fait échouer le test au
lieu de le laisser passer à vide.

Détails : [ADR 0016](adr/0016-quality-gate.md).
