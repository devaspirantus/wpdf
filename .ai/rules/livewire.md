---
paths:
  - 'app/Livewire/**'
---

# Livewire

## Pass Actions as typed method parameters
Livewire methods that run an action receive it as a type-hinted parameter (e.g. public function save(SaveEvaluation $action): void) and call $action->handle(...). Do not resolve actions with app(Action::class) inside Livewire components.

## Authorization via route middleware and inline role checks
Components rely on the station/admin/auditor route middleware plus inline checks (CaseStationAccess::canOpen(...), Role::allowsAllStations(), abort_if(...) === Role::auditor) with Arabic abort messages. Do not introduce Gates or Policies.

## Inline validation with inline Arabic messages
Validate inside Livewire methods with $this->validate([...]) and pass custom messages as the second argument as raw Arabic sentences (e.g. 'required' => 'الحقل مطلوب'). Do not create Form Requests for Livewire forms and do not add a messages()/attributes() method or new lang entries; Form Requests exist only for the Breeze-generated auth and profile flows.
