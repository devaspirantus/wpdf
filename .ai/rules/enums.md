---
paths:
  - 'app/Enums/**'
---

# Enums

## String-backed enums with Arabic label methods
Enums are string-backed with lowercase case names whose values match the database enum column literally. Arabic display names come from match-based instance methods such as arabicName() and label(); do not add translatable enum packages or other label mechanisms.
