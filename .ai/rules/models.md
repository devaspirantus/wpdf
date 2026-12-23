---
paths:
  - 'app/Models/**'
---

# Models

## Models use the Fillable attribute and a casts() method
Models declare mass assignment with the #[Fillable([...])] attribute and casts in protected function casts(): array. Do not use $fillable/$casts properties, accessors/mutators, $with defaults, or HasUuids/HasUlids (auto-increment ids).
