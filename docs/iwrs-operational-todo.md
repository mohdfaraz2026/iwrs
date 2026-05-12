# IWRS Operational Execution Tracker

## Purpose

This document is the working execution tracker for the IWRS role model, operational portal, and sponsor portal.

It is meant to answer:

- what is already done
- what is partially done
- what is still pending
- what should be built next

Target business users covered here:

- Admin
- Sponsor
- Study Manager
- Investigator
- Site Coordinator
- Pharmacist (Unblinded)
- Monitor (CRA)
- Supply Manager (Unblinded)
- Auditor

Current technical roles already supported in the software:

- super-admin
- admin
- study-manager
- sponsor
- cra
- monitor
- hospital
- site-coordinator
- pharmacist
- pi
- investigator
- supply-manager
- auditor

---

## 1. Status Legend

- `Done` = implemented and usable
- `Partial` = present, but not complete enough for production workflow
- `Pending` = not yet implemented
- `Blocked / Decision Needed` = cannot finish cleanly until business rules are confirmed

---

## 2. Overall Project Status

Current operational IWRS maturity:

- Foundation / architecture: `Done`
- Authentication and permission base: `Done`
- Role-specific operational completion: `Partial`
- Core randomization workflow: `Partial`
- Core supply workflow: `Partial`
- Shipments / resupply: `Partial`
- Emergency unblinding: `Partial`
- Full audit compliance behavior: `Partial`
- Notification workflow: `Partial`
- Production API integration: `Partial`

Bottom line:

The project is a **working foundation and demo**, but the non-sponsor operational portal is **not yet production-complete**.

---

## 2.1 Business Role Mapping

The client-facing business roles now exist as first-class stored role values in the codebase.

Current role mapping:

| Business Role | Current Technical Role | Current Status |
| --- | --- | --- |
| Admin | `admin` | working |
| Sponsor | `sponsor` | working |
| Study Manager | `study-manager` | working |
| Investigator | `investigator` | working |
| Site Coordinator | `site-coordinator` | working |
| Pharmacist (Unblinded) | `pharmacist` | working |
| Monitor (CRA) | `monitor` | working |
| Supply Manager (Unblinded) | `supply-manager` | working |
| Auditor | `auditor` | working |

What this means:

- users can log in using real stored roles now
- default permissions are now role-specific
- dashboards now route through real role identities, even though several dashboards still share common layouts in this first pass
- deeper per-role dashboard refinement is still pending

### TODO

- [x] Add first-class stored roles for Study Manager, Site Coordinator, Pharmacist, Supply Manager, and Auditor
- [x] Separate business-role identities from temporary technical-role mappings
- [ ] Build dedicated dashboard entry points for each target business role
- [ ] Decide which roles are blinded vs unblinded in the final client design

---

## 2.2 Demo Users Created

The following demo users were created in the shared EDC user table so they can be used by both EDC and IWRS:

| Demo User | Email | Current Technical Role |
| --- | --- | --- |
| Demo Admin User | `demo.admin@cdms.test` | `admin` |
| Demo Sponsor User | `demo.sponsor@cdms.test` | `sponsor` |
| Demo Study Manager | `demo.study-manager@cdms.test` | `study-manager` |
| Demo Investigator | `demo.investigator@cdms.test` | `investigator` |
| Demo Site Coordinator | `demo.site-coordinator@cdms.test` | `site-coordinator` |
| Demo Pharmacist Unblinded | `demo.pharmacist@cdms.test` | `pharmacist` |
| Demo Monitor CRA | `demo.monitor-cra@cdms.test` | `monitor` |
| Demo Supply Manager Unblinded | `demo.supply-manager@cdms.test` | `supply-manager` |
| Demo Auditor User | `demo.auditor@cdms.test` | `auditor` |

Temporary demo password for all demo users:

- `Password@123`

### TODO

- [ ] Assign demo users to studies and sites for full UAT walkthrough coverage
- [x] Replace temporary mappings with final business-role assignments for seeded demo users

---

## 2.3 Target Dashboard Tracker

Every user type should have a clearly defined landing page and working dashboard.

| Role | Dedicated Dashboard Needed | Current State |
| --- | --- | --- |
| Admin | Yes | partial |
| Sponsor | Yes | partial, sponsor dashboard exists |
| Study Manager | Yes | partial, dedicated dashboard slice exists |
| Investigator | Yes | pending |
| Site Coordinator | Yes | partial, dedicated dashboard slice exists |
| Pharmacist (Unblinded) | Yes | partial, dedicated dashboard slice exists |
| Monitor (CRA) | Yes | partial, dedicated dashboard slice exists |
| Supply Manager (Unblinded) | Yes | partial, dedicated dashboard slice exists |
| Auditor | Yes | pending |

### TODO

- [ ] Build Admin operational dashboard with workflow queue, alerts, and API/notification health
- [ ] Build Sponsor oversight dashboard refinements and report shortcuts
- [x] Build first Study Manager dashboard slice with setup, randomization, and resupply summary widgets
- [ ] Expand Study Manager dashboard with deeper enrollment, site activation, and issue tracking
- [ ] Build Investigator dashboard with subject status, visit progress, unblinding, and exception alerts
- [x] Build Site Coordinator dashboard with daily subject actions, dispensation, returns, and pending visit work
- [x] Build first Pharmacist dashboard slice with inventory, receipt, quarantine, expiry, and acknowledgment widgets
- [ ] Expand Pharmacist dashboard with deeper accountability and site-level action queues
- [x] Build first Monitor (CRA) dashboard slice with site follow-up, shipment follow-up, safety, and notification monitoring
- [ ] Expand Monitor (CRA) dashboard with reconciliation exceptions, issue aging, and monitoring action queues
- [x] Build first Supply Manager dashboard slice with depot stock, shipments, resupply approvals, and threshold alerts
- [ ] Expand Supply Manager dashboard with packing queues, fulfillment workload, and acknowledgment follow-up
- [ ] Build Auditor dashboard with audit trail filters, traceability reports, and read-only operational review

---

## 2.4 Business Role Coverage Tracker

This section captures the intended end-state responsibilities for the client-facing roles.

### Admin

- [ ] Dedicated admin dashboard
- [ ] Full operational control across randomization, supply, shipments, unblinding, audit, and API monitoring
- [ ] Admin exception queue and retry tools

### Sponsor

- [ ] Sponsor dashboard refinement
- [ ] Study-level oversight widgets
- [ ] Report export and trend summaries

### Study Manager

- [x] Dedicated dashboard
- [ ] Study setup oversight
- [ ] Enrollment/randomization progress monitoring
- [ ] Site activation and supply readiness tracking

### Investigator

- [ ] Dedicated dashboard
- [ ] Subject eligibility and randomization oversight
- [ ] Visit-linked dispensation review
- [ ] Site-level unblinding and exception handling workflow

### Site Coordinator

- [x] Dedicated dashboard
- [x] Subject task list for visits, dispensation, returns, and replacements
- [ ] Pending documentation and accountability prompts

### Pharmacist (Unblinded)

- [x] Dedicated dashboard
- [ ] Unblinded inventory and shipment receipt workflow
- [ ] Kit quarantine, damage, expiry, and return handling
- [ ] Kit accountability and reconciliation review

### Monitor (CRA)

- [x] Dedicated dashboard
- [ ] Study/site monitoring queue
- [ ] Randomization, supply, and reconciliation exceptions
- [ ] Oversight reports and aging indicators

### Supply Manager (Unblinded)

- [x] Dedicated dashboard
- [ ] Depot inventory, shipments, resupply approvals, and threshold alerts
- [ ] Shipment packing, fulfillment, and acknowledgment oversight

### Auditor

- [ ] Dedicated dashboard
- [ ] Read-only traceability across subject, kit, shipment, and unblinding history
- [ ] Exportable audit review workspace

---

## 3. Role Readiness Tracker

## 3.1 Super-Admin

Overall readiness: `Partial`

### Done

- can log in
- can access operational IWRS modules
- can access sponsor portal
- can manage role defaults
- can manage user permission overrides
- can access hidden developer page

### Partial

- operational visibility exists, but not all workflows are actionable
- oversight exists, but admin troubleshooting is still thin

### Pending

- full study setup workflow
- full shipment / return / replacement workflow
- full unblinding workflow
- queue / API retry tooling

### TODO

- [ ] Build full study configuration screens
- [x] Build shipment create / receive / acknowledge workflow
- [ ] Build inventory adjustment workflow
- [ ] Build return / replacement workflow
- [ ] Build unblinding approval and reveal workflow
- [ ] Build admin troubleshooting tools for API logs and notifications

---

## 3.2 Admin

Overall readiness: `Partial`

### Done

- can log in
- can access dashboard
- can open study setup pages
- can add treatment arms
- can add kits
- can randomize subjects
- can dispense kits
- can view audit / notification / API areas

### Partial

- can perform basic operations, and now has shipment create/receive plus return/replacement actions, but cannot yet complete all end-to-end IWRS workflows

### Pending

- create/manage randomization schemes
- create/manage strata and blocks
- generate randomization lists
- create/manage shipments
- process resupply, returns, and replacements
- perform structured unblinding
- act on notifications and API logs

### TODO

- [ ] Add create/edit forms for randomization schemes
- [ ] Add create/edit forms for strata and blocks
- [ ] Add randomization list generation action
- [ ] Add shipment creation and shipment item workflow
- [ ] Add resupply review and approval screens
- [x] Add return / replacement transaction screens
- [ ] Add notification retry / resend actions
- [ ] Add API replay or manual reprocessing tools

---

## 3.3 CRA

Overall readiness: `Partial`

### Done

- can log in
- can view dashboard
- can view study setup
- can view randomization
- can view supply
- can view shipments
- can view audit
- can view notifications

### Partial

- observation access exists, and study-level scoping is now applied, but CRA-specific operational oversight is still missing

### Pending

- study/site-scoped visibility
- CRA dashboard
- subject follow-up monitoring
- low stock and shipment exception monitoring

### TODO

- [ ] Restrict CRA visibility by assigned study/site
- [ ] Add CRA dashboard cards and operational alerts
- [ ] Add subject monitoring list for randomization/dispensation follow-up
- [ ] Add low-inventory and shipment exception monitoring
- [ ] Add CRA operational exception view

---

## 3.4 Hospital

Overall readiness: `Partial`

### Done

- can log in
- can view dashboard
- can view randomization
- can view supply
- can randomize subjects
- can dispense kits
- can record kit returns
- can submit replacement requests

### Partial

- can perform basic actions, and study-level scoping is now applied, including visit-linked dispensation, but site-specific restrictions are still incomplete

### Pending

- site-only data restriction
- eligibility verification before randomization
- emergency unblinding request

### TODO

- [ ] Restrict hospital users to their own site only
- [ ] Add pre-randomization eligibility checks from EDC
- [ ] Add subject timeline with kit accountability
- [ ] Add emergency unblinding request submission flow

---

## 3.5 PI

Overall readiness: `Partial`

### Done

- can log in
- can view dashboard
- can view randomization
- can view supply
- can randomize subjects
- can dispense kits
- can record kit returns
- can submit replacement requests
- can perform emergency unblinding

### Partial

- current PI behavior is almost the same as hospital behavior, but PI site-level scoping plus return/replacement entry and emergency unblinding are now applied

### Blocked / Decision Needed

- confirm PI vs hospital responsibility split
- confirm whether PI should approve sensitive actions

### Pending

- PI-specific oversight workflow
- site-level review screens
- return/replacement review
- refined unblinding request/approval flow

### TODO

- [ ] Restrict PI to own site or assigned study/site scope
- [ ] Confirm PI vs hospital responsibility split
- [ ] Add PI review screen for all site subjects
- [ ] Add PI signoff for sensitive actions if required
- [ ] Add PI-level return and replacement review workflow
- [ ] Add PI multi-step unblinding request or approval workflow if required

---

## 4. Module Status Tracker

## 4.1 Dashboard

Status: `Partial`

### Done

- summary cards
- recent randomizations
- quick navigation
- dashboard data now respects operational user access scope

### Pending

- role-aware dashboards
- study/site filters
- operational alerts
- pending task widgets

### TODO

- [ ] Create role-aware dashboards
- [ ] Add study/site filters
- [ ] Add operational alerts
- [ ] Add pending task widgets

---

## 4.2 Study Setup

Status: `Partial`

### Done

- treatment arms can be added
- scheme / strata / block / list data structures exist
- records can be viewed

### Pending

- scheme create/edit UI
- strata create/edit UI
- block create/edit UI
- list generation
- versioning / approval

### TODO

- [ ] Add scheme creation/edit page
- [ ] Add strata creation/edit page
- [ ] Add block creation/edit page
- [ ] Add allocation list generator
- [ ] Add versioning / approval flow for study setup

---

## 4.3 Subject Randomization

Status: `Partial`

### Done

- subject can be randomized
- randomization number is generated
- EDC subject is updated after randomization
- configured list entries are now used for allocation when an approved IWRS setup exists
- dispensation can now be linked to an EDC visit
- subject status, enrollment state, screening visit state, and basic dispensation visit rules are now validated before action

### Pending

- true block randomization
- true stratified randomization
- rerandomization rules
- stronger blinding behavior

### TODO

- [ ] Implement true block randomization
- [ ] Implement true stratified randomization
- [ ] Add rerandomization / duplicate prevention rules
- [ ] Add blinded vs unblinded view separation

---

## 4.4 Drug Supply

Status: `Partial`

### Done

- kit can be added
- available kit can be dispensed
- inventory data is visible
- kit return entry is available
- replacement request / replacement assignment entry is available
- inventory action workflow exists
- quarantine, damage, expiry, loss, transit, and depot-return status updates are available
- accountability reconciliation view exists

### Pending

- exportable / deeper accountability reconciliation workflow

### TODO

- [ ] Add exportable accountability reconciliation report for operations

---

## 4.5 Shipments and Resupply

Status: `Partial`

### Done

- shipment and resupply tables exist
- data can be viewed
- shipment create workflow exists
- shipment receive workflow exists
- shipment acknowledgment workflow exists
- resupply request workflow exists
- resupply approval workflow exists
- approved resupply requests can now be fulfilled into linked shipments
- low-stock watch exists
- threshold-based resupply generation exists

### Pending

- richer threshold rule configuration

### TODO

- [ ] Improve shipment item packing flow with better selection and validation
- [x] Add acknowledgment tracking
- [ ] Add configurable threshold-based auto-resupply rules
- [x] Add deeper site request / approval / fulfillment flow

---

## 4.6 Emergency Unblinding

Status: `Partial`

### Done

- unblinding data structures exist
- unblinding page exists
- emergency unblinding action form exists
- reason capture is required
- executed unblinding writes an audit trail record

### Pending

- confirmation workflow
- subject-level reveal log UI
- broader approval workflow if client requires multi-step control

### TODO

- [ ] Log all reveal events in audit trail
- [ ] Add sponsor-safe masking and operational reveal control
- [ ] Add confirmation / dual-control workflow if required

---

## 4.7 Audit Trail

Status: `Partial`

### Done

- audit table exists
- some events are logged

### Pending

- comprehensive event coverage
- before/after change capture
- filters
- export

### TODO

- [ ] Audit all create/update/dispense/randomize/unblind actions
- [ ] Add before/after change capture where relevant
- [ ] Add filters by study/site/subject/user/event type
- [ ] Add export for audit review

---

## 4.8 Notifications

Status: `Partial`

### Done

- outbox exists
- notification records can be viewed
- event-driven notification records are now queued from operational workflows
- manual notification processing action exists
- failed notification retry action exists
- notifications page now shows operational exception alerts

### Pending

- queue wiring
- templates
- role-aware routing refinement
- escalation rules for unresolved exceptions

### TODO

- [x] Trigger notifications from real randomization and supply events
- [ ] Connect notifications to queue workers
- [x] Add failure/retry management
- [ ] Add template configuration per notification type
- [ ] Add role-aware notification routing rules
- [ ] Add escalation policy for unresolved alerts

---

## 4.9 API Integration

Status: `Partial`

### Done

- API log table exists
- demo logging exists
- production EDC -> IWRS randomize-and-dispense endpoint exists
- API authentication via shared key exists
- idempotency support exists
- request/response logging now captures live API processing
- return, replacement-request, and shipment-acknowledgment API endpoints now exist

### Pending

- response contract
- retry/error workflow
- broader endpoint coverage for all remaining workflows

### TODO
- [x] Build inbound EDC -> IWRS randomization endpoint
- [x] Add API authentication
- [x] Add idempotency support
- [ ] Add API replay / reprocessing action
- [x] Add return / replacement / shipment API endpoints
- [x] Build production EDC -> IWRS enrollment/randomization endpoint
- [x] Add EDC operational hook points for return, replacement, and shipment acknowledgment
- [ ] Add request authentication and authorization
- [ ] Enforce idempotency for repeat calls
- [ ] Return standardized success/error payloads
- [ ] Add retry/error handling and logging policy

---

## 5. Cross-Cutting Security and Data Scope Tracker

Status: `Partial`

### Done

- role-based access exists
- user and role permission overrides exist
- sponsor access is separated
- hidden developer page is restricted to super-admin
- study-level scoping is applied for CRA and hospital flows
- PI site-level scoping is applied where site ownership exists

### Pending

- hospital site-only scoping where no explicit hospital-site mapping exists in EDC
- blinded/unblinded data separation
- final admin scope decision

### TODO

- [ ] Add explicit hospital-to-site mapping if client requires true site-only hospital restriction
- [ ] Review whether admin should be global or study-limited
- [ ] Separate blinded vs unblinded data visibility
- [ ] Recheck hidden-tool exposure before UAT/production

---

## 6. GCP / Validation Readiness Tracker

Status: `Partial`

### Done

- core audit structure exists
- permission model exists
- separation between EDC and IWRS is defined

### Pending

- reason-required sensitive workflows
- stronger audit coverage
- optional e-sign / confirmation steps
- UAT scripts by role
- SOP/training by role

### TODO

- [ ] Add more complete audit event coverage
- [ ] Add reason-required workflows for sensitive actions
- [ ] Add e-sign or confirmation step if required by client process
- [ ] Document role responsibilities clearly
- [ ] Create UAT scripts per user role
- [ ] Create SOP/training documents for each operational user type

---

## 7. Priority Execution Plan

## Phase 1: Finish Core Operations

Status: `Pending`

- [ ] Implement true randomization engine
- [ ] Refine site-only scoping where business mapping exists
- [ ] Expand shipment workflow beyond create/receive
- [ ] Expand return and replacement workflow beyond basic entry, review, and reconciliation

## Phase 2: Finish Safety and Control

Status: `Pending`

- [ ] Build emergency unblinding workflow
- [ ] Complete audit trail coverage
- [ ] Build notification workflow
- [ ] Harden EDC <-> IWRS API integration

## Phase 3: Finish Usability and Oversight

Status: `Pending`

- [ ] Add role-specific dashboards
- [ ] Add exception monitoring screens
- [ ] Add operational exports
- [ ] Complete user and training documentation

---

## 8. Suggested Immediate Next Sprint

If we want the best completion momentum, the next sprint should focus on:

1. user scoping by study/site
2. deepen the randomization engine beyond scoped list-based allocation
3. add shipment acknowledgment and deeper resupply fulfillment
4. strengthen validation rules and operational exports

That sequence will turn the operational portal from demo-capable into meaningfully usable.

---

## 9. Final Conclusion

Current non-sponsor operational readiness:

- super-admin: `Partial`
- admin: `Partial`
- CRA: `Partial`
- hospital: `Partial`
- PI: `Partial`

The main message is simple:

The IWRS operational portal is **not yet complete**, but the foundation is strong and the missing work is now clearly identified.

This document should be treated as the active implementation tracker for completing the operational side of IWRS.
