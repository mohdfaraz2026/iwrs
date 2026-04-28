# IWRS Phase 1 Architecture

## Database Boundaries

The IWRS application is a separate Laravel project. It reads EDC master identifiers through the `edc` connection and owns operational IWRS records through the `iwrs` connection.

Shared identifiers are stored as scalar IDs, not cross-database foreign keys:

- `study_id`
- `site_id`
- `subject_id`
- optional `visit_id`

This keeps EDC and IWRS deployable independently while still preserving deterministic traceability.

## Core Tables

Randomization:

- `iwrs_study_settings`
- `randomization_schemes`
- `randomization_strata`
- `randomization_blocks`
- `randomization_list_entries`
- `randomization_arms`
- `randomizations`

Drug supply:

- `drug_kits`
- `kit_inventory`
- `kit_assignments`
- `kit_returns`
- `replacement_kit_requests`
- `shipments`
- `shipment_items`
- `resupply_requests`

Compliance and integration:

- `unblinding_events`
- `iwrs_audit_trails`
- `iwrs_notification_outbox`
- `iwrs_api_requests`

## Commercial RTSM/IWRS Module Model

The IWRS should be treated as a modular RTSM platform rather than a single randomization screen. The working domains are:

### Study Setup

Protocol-level configuration owned in IWRS and linked back to EDC by shared identifiers. This domain controls whether a study is blinded, which randomization scheme is active, numbering prefixes, approval state, and study-level RTSM settings.

Primary tables:

- `iwrs_study_settings`
- `randomization_schemes`
- `randomization_strata`
- `randomization_blocks`
- `randomization_list_entries`
- `randomization_arms`

### Randomization Services

Allocation engine domain. This should expose service methods and API endpoints rather than allowing controllers to directly choose arms. The engine should support block randomization, stratification, list allocation, idempotent EDC calls, and blinded responses.

Primary tables:

- `randomizations`
- `randomization_list_entries`
- `iwrs_api_requests`
- `iwrs_audit_trails`

### Supply Management

Drug supply chain domain covering depot inventory, site inventory, kit status transitions, shipment receipt, returns, replacements, and resupply triggers.

Primary tables:

- `drug_kits`
- `kit_inventory`
- `shipments`
- `shipment_items`
- `resupply_requests`
- `kit_assignments`
- `kit_returns`
- `replacement_kit_requests`

### Subject Services

Subject-facing RTSM workflows invoked from EDC or by authorized users: randomize subject, dispense kit at visit, record return, replace damaged/lost kit, and emergency unblind.

Primary tables:

- `randomizations`
- `kit_assignments`
- `kit_returns`
- `replacement_kit_requests`
- `unblinding_events`

### Oversight & Compliance

Inspection-ready records, operational notifications, and full audit views. This domain should remain append-oriented wherever possible.

Primary tables:

- `iwrs_audit_trails`
- `iwrs_notification_outbox`
- `unblinding_events`

### Integrations

Boundary layer for EDC and future external systems. EDC calls should be idempotent and logged with request/response payloads. IWRS should return only blinded data unless an explicitly authorized emergency unblinding workflow is used.

Primary tables:

- `iwrs_api_requests`
- `iwrs_notification_outbox`

## Intended EDC to IWRS Flow

1. EDC confirms subject eligibility and enrollment.
2. EDC sends `study_id`, `site_id`, `subject_id`, and stratification values to IWRS.
3. IWRS validates study settings and active randomization scheme.
4. IWRS allocates the next available list entry for the subject stratum.
5. IWRS creates `randomizations`, marks the list entry allocated, and assigns a blinded kit when available.
6. IWRS writes an immutable-style audit record and queues notifications.
7. IWRS returns randomization number, blinded assignment metadata, and kit number to EDC.

## Blinding Principles

Treatment arm fields are stored in restricted IWRS tables for allocation integrity, but UI/API responses should expose only blinded labels unless the caller has emergency unblinding permission.

Emergency unblinding must always capture:

- user ID and role
- date/time
- subject/randomization
- reason
- medical necessity confirmation
- revealed payload
- audit hash/signature metadata

## Audit Principles

The schema supports GCP and 21 CFR Part 11 style controls by capturing who, what, when, source system, old/new values, reason, IP/user agent, and record hash. Application services in later phases should write audit rows in the same transaction as the business action whenever possible.
