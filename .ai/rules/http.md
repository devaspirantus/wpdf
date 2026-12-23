---
paths:
  - 'app/Http/**'
---

# Http

## Authorization via custom middleware and inline role checks
There are no Gates or Policies. Station/admin/auditor access is enforced by the station, admin, and auditor middleware aliases registered in bootstrap/app.php, plus inline role checks (Role::allowsAllStations() / Role::auditor) with abort(403, '...') carrying the Arabic message. Extend that pattern; do not introduce Gates or Policies.
