---
paths:
  - 'app/Queries/**'
---

# Queries

## Query objects expose static methods over a private builder
List/aggregate queries are plain classes in app/Queries with public static methods (paginate(), count(), collection(), summary(...)) built on top of a private static query(): Builder base. Call them statically, e.g. PendingTheoryCases::paginate($search).
