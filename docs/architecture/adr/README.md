# Architecture Decision Records

Les ADR consignent les décisions d'architecture du template. Elles sont **agnostiques** : elles
s'appliquent à tout projet créé depuis ce template, quel que soit son métier. Les exemples
utilisent un domaine fictif (`Order`, `Customer`).

| ADR                                                           | Décision                                                                    | Vérifiée par                                                |
| ------------------------------------------------------------- | --------------------------------------------------------------------------- | ----------------------------------------------------------- |
| [0001](0001-template-built-on-dunglas-symfony-docker.md)      | Le template repose sur dunglas/symfony-docker et se personnalise par ajout  | `make upstream-merge`, liste des fichiers upstream modifiés |
| [0002](0002-clean-architecture-layers-and-dependency-rule.md) | Couches Domain / Application / Infrastructure, dépendances vers l'intérieur | Deptrac                                                     |
| [0003](0003-use-case-contract.md)                             | Contrat des use cases : Request, UseCase, Response + read model             | PHPStan (génériques)                                        |
| [0004](0004-api-platform-confined-to-presentation.md)         | API Platform confiné à la couche Présentation, versionné                    | Deptrac, revue                                              |
| [0005](0005-value-objects-instead-of-primitives.md)           | Value Objects plutôt que primitifs et tableaux                              | Revue, tests unitaires                                      |
| [0006](0006-strict-non-nullable-value-objects.md)             | Value Objects jamais nuls, l'optionalité est portée par l'entité            | Revue                                                       |
| [0007](0007-declarative-validation-and-domain-double-lock.md) | Validation déclarative des Input + double verrou du Domain                  | Tests API                                                   |
| [0008](0008-uri-variables-contract-in-providers.md)           | Contrat des `$uriVariables` en PHPDoc shapes                                | PHPStan                                                     |
| [0009](0009-business-exceptions-translated-once.md)           | Exceptions métier catégorisées, traduites en HTTP une seule fois            | Tests d'architecture, PHPStan                               |
| [0010](0010-infrastructure-by-concern-then-technology.md)     | Ports et adapters rangés par responsabilité puis par technologie            | Revue                                                       |
| [0011](0011-workflows-behind-a-domain-port.md)                | Workflows déclarés en configuration, pilotés par un port                    | Tests unitaires                                             |
| [0012](0012-application-services-shared-by-use-cases.md)      | Services applicatifs pour la logique partagée entre use cases               | Deptrac                                                     |
| [0013](0013-domain-events-through-a-port.md)                  | Événements du Domain publiés via un port                                    | Revue                                                       |
| [0014](0014-transactions-through-a-domain-port.md)            | Transactions via un port du Domain                                          | Test d'intégration                                          |
| [0015](0015-persistence-doctrine-xml-mapping.md)              | Mapping Doctrine XML, types personnalisés, unicité garantie par la base     | `doctrine:schema:validate`                                  |
| [0016](0016-quality-gate.md)                                  | Gate qualité : PHPStan max, Deptrac, PHPUnit, tests d'architecture          | CI, pre-commit                                              |
| [0017](0017-issue-driven-delivery-workflow.md)                | Issue → branche → commits conventionnels → pull request                     | Templates GitHub                                            |

## Origine

Ces décisions sont issues du projet Compliance Store. Les ADR propres à son métier (chiffrement
d'enveloppe, moteur réglementaire, réponses binaires...) n'ont pas été reprises. Chaque ADR indique
sa source et, en fin de document, ce qui a été **corrigé** par rapport à l'original lorsque la
documentation n'était plus alignée avec le code.

## Série `T` : les ADR ajoutés au template après la création des projets

Un projet créé depuis le template hérite des ADR 0001 à 0017, puis numérote ses propres décisions à
partir de 0018. Les ADR que le template ajoute ensuite portent donc le préfixe `T` (`T0018`,
`T0019`...) : `make template-sync` n'apporte jamais un second « ADR 0018 » dans un projet, et un
identifiant `T…` désigne la même décision dans tous les dépôts.

| ADR                                                                   | Décision                                                                                | Amende                             | Vérifiée par                      |
| --------------------------------------------------------------------- | --------------------------------------------------------------------------------------- | ---------------------------------- | --------------------------------- |
| [T0018](T0018-ports-live-in-the-layer-that-calls-them.md)             | Un port vit dans la couche qui l'appelle                                                | 0002, 0010, 0011, 0012, 0013, 0014 | Deptrac                           |
| [T0019](T0019-read-models-belong-to-the-application-layer.md)         | Read models dans l'Application, en primitifs ; Présentation → Application seule         | 0001, 0002, 0003                   | Deptrac, test d'architecture      |
| [T0020](T0020-use-cases-share-no-interface.md)                        | Pas d'interface commune aux use cases : `execute()` typée par sa Request et sa Response | 0003                               | Test d'architecture               |
| [T0021](T0021-one-deptrac-layer-per-adapter.md)                       | Une couche Deptrac par adaptateur et par bibliothèque ; aucune classe hors couche       | 0002, 0010, 0012, 0016             | Deptrac                           |
| [T0022](T0022-value-objects-are-built-through-make.md)                | Value Objects : constructeur privé, fabrique `make()`, aucune propriété publique        | 0005                               | Test d'architecture               |
| [T0023](T0023-doctrine-migrations-live-in-the-persistence-adapter.md) | Migrations Doctrine dans `Infrastructure/Persistence/Doctrine/Migrations/`              | 0001, 0015                         | Test d'architecture               |
| [T0024](T0024-one-migration-until-v1.md)                              | Une seule migration jusqu'à la v1, modifiée en place                                    | 0015                               | Revue, `doctrine:schema:validate` |
| [T0025](T0025-doctrine-types-mirror-the-value-object-tree.md)         | Types Doctrine rangés comme les Value Objects qu'ils stockent                           | 0015                               | Test d'architecture               |

## Rédiger un nouvel ADR

1. Copier [`template.md`](template.md) vers `NNNN-titre-en-kebab-case.md` (numéro suivant). **Dans le
   dépôt du template**, le fichier s'appelle `TNNNN-titre-en-kebab-case.md` et sa ligne va dans le
   tableau de la série `T`.
2. Remplir **Context**, **Decision**, **Consequences**, et si utile **Alternatives Considered**.
3. Statut `Proposed` tant que la pull request n'est pas fusionnée, puis `Accepted`.
4. Une décision qui en remplace une autre la marque `Superseded by ADR NNNN` : on ne réécrit pas
   l'histoire, on la complète. Une décision qui n'en change qu'une partie le dit dans son en-tête
   (`Amends`) ; l'ADR amendé passe à `Accepted, amended by ADR NNNN` et reçoit une note en tête qui
   résume ce qui change, sans que son texte soit réécrit.
5. Ajouter la ligne au tableau et mettre à jour le [guide d'architecture](../overview.md) si une
   convention change.
