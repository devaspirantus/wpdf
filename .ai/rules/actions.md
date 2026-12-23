---
paths:
  - 'app/Actions/**'
---

# Actions

## Action classes use handle()
Business actions are plain classes in app/Actions with a public handle() method taking fully typed parameters and a typed return value. Do not use __invoke or execute. Multi-row writes inside an action belong in a DB::transaction(function () ...) closure.
