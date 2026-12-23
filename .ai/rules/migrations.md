---
paths:
  - 'database/migrations/**'
---

# Migrations

## foreignId()+constrained, real down(), DB enum columns
Foreign keys are $table->foreignId('x_id')->constrained(); never foreignIdFor(). Every migration implements a real reverse down(). Enum-like columns are native $table->enum(...) whose values match the PHP string enum exactly.
