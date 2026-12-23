---
paths:
  - 'tests/**'
---

# Tests

## PHPUnit feature tests, RefreshDatabase, User factory only
Tests are PHPUnit classes extending Tests\TestCase using RefreshDatabase (mostly feature tests; Livewire flows via the Livewire facade). Use User::factory() for acting users; domain models such as WorkerCase have no factory, so create them with Model::create([...]) in tests. Do not introduce Pest, DatabaseMigrations, or Mockery spies against app services.
