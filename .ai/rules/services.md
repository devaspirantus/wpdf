---
paths:
  - 'app/Services/**'
---

# Services

## Services expose static methods; stateful deps via constructor
Services in app/Services are called statically for pure/domain logic (CaseBranchAccess::scope(), StationCompletion::photoLabels(), CaseStationAccess::canOpen()). A service that depends on other services is constructor-injected and resolved via app(Service::class). Do not create a repository layer; query Eloquent directly from Actions, Services, and Queries.
