# IWRS Client Presentation Guide

This document explains the IWRS project in client-friendly language. Use it as a speaking guide during the demo.

## 1. Project Overview

IWRS means Interactive Web Response System. In this project it manages randomization, treatment assignment, drug kit supply, dispensing, returns, replacement kits, shipments, notifications, audit trail, and emergency unblinding.

The EDC system provides study, site, subject, and visit data. IWRS uses that data to perform operational actions such as assigning a randomization number, selecting the correct treatment arm, assigning a kit, and keeping audit records.

Simple client explanation:

> The EDC stores clinical subject data. The IWRS controls randomization and investigational product supply. It makes sure each subject receives the correct assignment, each kit is tracked, and every important action is auditable.

## 2. Basic Demo Flow

Use this order when presenting the project:

1. Show Dashboard.
2. Show Study Setup.
3. Configure Study Settings.
4. Configure Treatment Arms.
5. Configure Randomization Scheme.
6. Configure Strata & Blocks.
7. Execute subject randomization.
8. Dispense kit.
9. Show drug supply and inventory.
10. Show shipments and resupply.
11. Show returns and replacements.
12. Show emergency unblinding.
13. Show audit trail, notifications, and API logs.
14. Show access control and role-based permissions.

## 3. Dashboard

Purpose:

The dashboard gives each user a summary of operational activity based on their role.

What to show:

1. Open the IWRS dashboard.
2. Show summary cards such as randomization schemes, treatment arms, randomized subjects, dispensed subjects, pending resupply, and open shipments.
3. Open dashboard tabs: Overview, Activity, Supply, and Oversight.
4. Explain that users see only the studies and sites they are allowed to access.

Client explanation:

> The dashboard is the control center. It gives study teams, pharmacists, supply managers, monitors, and auditors a quick view of the current study status.

## 4. Profile

Purpose:

The profile module lets a user manage their own account details and password.

What to show:

1. Open Profile.
2. Show update details.
3. Show update password.

Client explanation:

> Each user can manage their profile, while system permissions are controlled separately by administrators.

## 5. Study Setup

Purpose:

Study Setup contains the main configuration needed before randomization can run.

The setup sections are:

- Study Settings
- Schemes
- Randomization Design
- Strata & Blocks
- Treatment Arms

Client explanation:

> This area is used before the study goes live. It defines how randomization numbers are generated, which treatment arms exist, how subjects are stratified, and how the allocation list is prepared.

## 6. Study Settings

Purpose:

Study Settings stores study-level IWRS configuration.

Fields:

- Study
- Blinded or not blinded
- Randomization number prefix
- Next randomization number
- Kit number prefix
- Status

Example:

```text
Study: CDMS-001
Blinded: Yes
Randomization Number Prefix: R
Next Randomization Number: 1
Kit Number Prefix: KIT
Status: Active
```

How to insert:

1. Go to Study Setup > Study Settings.
2. Select the study.
3. Choose whether the study is blinded.
4. Enter randomization number prefix.
5. Enter next randomization number.
6. Enter kit number prefix if required.
7. Set status to Active or Approved.
8. Save.

Use:

When a subject is randomized, IWRS uses these settings to generate the randomization number.

Client explanation:

> Study Settings define the basic IWRS behavior for the study, especially numbering and blinding rules.

## 7. Treatment Arms

Purpose:

Treatment Arms define the treatment groups used in randomization.

Examples:

```text
Arm 1
Name: Active
Code: A
Blinded Label: Treatment A
Ratio: 1
Status: Active

Arm 2
Name: Placebo
Code: B
Blinded Label: Treatment B
Ratio: 1
Status: Active
```

How to insert:

1. Go to Study Setup > Treatment Arms.
2. Select study.
3. Enter arm name.
4. Enter arm code.
5. Enter blinded label if the study is blinded.
6. Enter ratio.
7. Mark active.
8. Save.

Use:

Treatment arms are used by the randomization engine and list entries. A subject is eventually assigned to one of these arms.

Client explanation:

> Treatment Arms are the possible groups a subject can be assigned to, such as active treatment and placebo.

## 8. Schemes

Purpose:

Schemes define the randomization design for a study.

Fields:

- Study
- Scheme name
- Method
- Block sizes
- Stratification factors
- Allocation mode
- Blinded or not
- Status

Example:

```text
Name: Default Block Stratified Scheme
Method: block_stratified
Block Sizes: 4
Stratification Factors: site_id
Allocation Mode: pre_generated_list
Blinded: Yes
Status: Active
```

How to insert:

1. Go to Study Setup > Schemes.
2. Select study.
3. Enter scheme name.
4. Select method, for example block stratified.
5. Enter block sizes, for example `4` or `4,6`.
6. Enter stratification factors, for example `site_id`.
7. Select allocation mode.
8. Set blinded and status.
9. Save.

Use:

During randomization, IWRS finds the active scheme for the study and uses it to decide how the subject should be allocated.

Client explanation:

> A Scheme is the randomization plan. It tells the system whether to use simple randomization, block randomization, or stratified block randomization.

## 9. Strata & Blocks

Purpose:

Strata & Blocks is the setup layer underneath a randomization scheme.

Simple meaning:

- Scheme = randomization plan for a study.
- Stratum = a patient group inside that plan, like Site 1, Female patients, or Site 1 + Female.
- Block = a batch of allocation slots inside that stratum.
- List Entry = the actual next treatment assignment, for example Treatment A or Treatment B.

### What to insert in Stratum Key

The `stratum_key` is the important matching value. The system uses it during subject randomization.

If the scheme has this stratification factor:

```text
site_id
```

Then create a stratum key like:

```text
site_id:1
```

This fallback key also works in the current code:

```text
site:1
```

If the scheme has:

```text
site_id,gender
```

Then the key should be:

```text
site_id:1|gender:Female
```

Important:

The key names must match the scheme's Stratification Factors. If the scheme says `site_id`, do not use `site_code` as the main matching key.

### What to insert in Factors

Factors are entered one per line:

```text
site_id: 1
gender: Female
```

In the current code, actual matching is done mainly by `stratum_key`. The `factors` field is saved as readable detail data for the stratum.

### How to insert Strata

1. Go to Study Setup > Schemes.
2. Set Stratification Factors, for example:

```text
site_id
```

3. Go to Study Setup > Strata & Blocks > Strata.
4. Select the scheme.
5. Enter:

```text
Stratum Key: site_id:1
Factors:
site_id: 1
Status: Active
```

6. Save.

### How to insert Blocks

1. Go to Strata & Blocks > Blocks.
2. Select the stratum.
3. Enter:

```text
Block Number: 1
Block Size: 4
Status: Active
```

4. Save.

### How to insert List Entries

1. Go to Strata & Blocks > List Entries.
2. Select block.
3. Add sequence rows:

```text
Sequence 1 -> Arm A
Sequence 2 -> Arm B
Sequence 3 -> Arm A
Sequence 4 -> Arm B
```

4. Save each list entry.

Use:

When a subject is randomized, IWRS:

1. Reads the subject's study and site.
2. Finds the active randomization scheme.
3. Builds stratification values, for example `site_id = 1`.
4. Finds the matching stratum, for example `site_id:1`.
5. Finds the next open block.
6. Picks the next available list entry.
7. Assigns the treatment arm from that list entry.

Client explanation:

> Strata & Blocks ensures balanced randomization within important patient groups. For example, if Site 1 and Site 2 should each have balanced treatment allocation, we create separate strata for each site. When a subject is randomized, IWRS identifies the subject's stratum, picks the next available list entry from that stratum's block, and assigns the correct treatment arm.

Practical demo example:

```text
Scheme factor: site_id

Stratum 1:
Key: site_id:1
Factors:
site_id: 1

Stratum 2:
Key: site_id:2
Factors:
site_id: 2
```

Then subjects from Site 1 use Site 1's allocation list, and subjects from Site 2 use Site 2's allocation list.

## 10. Randomization Design

Purpose:

Randomization Design shows the setup and activity around randomization.

What to show:

1. Open Study Setup > Randomization Design.
2. Show configured study settings.
3. Show schemes.
4. Show randomization records.
5. Explain that this page connects setup with actual subject randomization.

Use:

It is used to review whether randomization configuration and randomization activity are ready and visible.

Client explanation:

> This screen gives the study team a view of the randomization design and current randomization activity.

## 11. Subject Randomization

Purpose:

Subject Randomization assigns an eligible subject to a treatment arm and creates a randomization record.

How to perform:

1. Go to Randomization or Randomization Design.
2. Select an eligible subject.
3. Click randomize.
4. IWRS validates that the subject can be randomized.
5. IWRS finds the scheme, stratum, block, and next list entry.
6. IWRS assigns treatment arm.
7. IWRS generates randomization number.
8. IWRS stores the randomization record.
9. IWRS marks the list entry allocated.
10. IWRS writes audit trail and notification records.

Use:

This is the main clinical action of the IWRS system.

Client explanation:

> Randomization is controlled, traceable, and based on the configured study design. The user does not manually choose the treatment. IWRS selects it according to the approved setup.

## 12. Supply Management

Purpose:

Supply Management controls drug kits and kit inventory.

Sections:

- Overview
- Kits & Inventory
- Dispensing
- Returns & Replacements
- Reconciliation

Client explanation:

> Supply Management tracks each kit from creation to site inventory, dispensing, return, replacement, quarantine, or reconciliation.

## 13. Kits & Inventory

Purpose:

This section manages drug kit records and inventory location/status.

What to show:

1. Open Drug Supply > Kits & Inventory.
2. Show kit number, kit type, blinded label, lot number, batch number, expiry date, and status.
3. Show inventory location such as depot or site.
4. Show status changes such as available, quarantined, damaged, expired, or dispensed.

Use:

This helps the supply team know which kits exist, where they are, and whether they can be used.

Client explanation:

> Every kit has a status and location. The system prevents blind spots in kit accountability.

## 14. Dispensing

Purpose:

Dispensing assigns a kit to a randomized subject.

How to perform:

1. Randomize the subject first.
2. Go to Drug Supply > Dispensing.
3. Select the randomized subject or randomization record.
4. Select an available kit.
5. Confirm dispensing.
6. IWRS creates kit assignment.
7. IWRS updates kit and inventory status.
8. IWRS writes audit trail and notifications.

Use:

Dispensing links subject, visit, randomization, treatment arm, and kit.

Client explanation:

> After randomization, the system dispenses the correct kit while maintaining blinding and inventory control.

## 15. Returns & Replacements

Purpose:

This section handles returned kits and replacement kit requests.

Return flow:

1. Open Drug Supply > Returns & Replacements.
2. Select kit assignment.
3. Enter return condition and quantity returned.
4. Save return.
5. IWRS updates accountability records.

Replacement flow:

1. Select kit assignment.
2. Enter replacement reason.
3. Select replacement kit if available.
4. Submit request.
5. Approve or cancel based on workflow.

Use:

Returns and replacements help handle damaged, lost, expired, or clinically required replacement kits.

Client explanation:

> The system does not stop at dispensing. It also tracks what happens afterward, including returns and replacement requests.

## 16. Reconciliation

Purpose:

Reconciliation compares kit, inventory, assignment, shipment, and return records to identify issues.

What to show:

1. Open Drug Supply > Reconciliation.
2. Show rows marked OK.
3. Show exception rows such as missing inventory, status mismatch, or returned kit mismatch.

Use:

It supports monitoring, pharmacy review, and study closeout.

Client explanation:

> Reconciliation helps the sponsor and operations team confirm that kit records are complete and consistent.

## 17. Shipments & Resupply

Purpose:

Shipments & Resupply manages movement of kits from depot to sites and site stock replenishment.

Sections:

- Overview
- Shipment Lifecycle
- Resupply Management
- Threshold Watch

Client explanation:

> This module manages the supply chain side of IWRS: sending kits to sites, receiving them, acknowledging shipments, and generating resupply when stock is low.

## 18. Shipment Lifecycle

Purpose:

This section manages shipment creation, dispatch, receipt, and acknowledgment.

How to perform:

1. Open Shipments & Resupply > Shipment Lifecycle.
2. Create shipment.
3. Select study and site.
4. Add shipment number, from location, to location, carrier, and tracking number.
5. Dispatch shipment.
6. Receive shipment at site.
7. Acknowledge shipment.

Use:

It creates traceability for kit movement between depot and sites.

Client explanation:

> Shipment Lifecycle gives a controlled chain of custody for kits.

## 19. Resupply Management

Purpose:

Resupply Management creates and approves requests for more stock at a site.

How to perform:

1. Open Shipments & Resupply > Resupply Management.
2. Create resupply request.
3. Select study and site.
4. Enter requested quantity.
5. Approve quantity.
6. Fulfill the request through shipment.

Use:

It helps avoid site stockouts.

Client explanation:

> Resupply keeps sites stocked so eligible subjects can continue to receive kits without delay.

## 20. Threshold Watch

Purpose:

Threshold Watch identifies sites where kit stock is low.

What to show:

1. Open Shipments & Resupply > Threshold Watch.
2. Show sites below stock threshold.
3. Generate threshold-based resupply requests.

Use:

It supports proactive supply planning.

Client explanation:

> Instead of waiting for sites to run out of kits, IWRS can detect low stock and help generate resupply requests.

## 21. Subject Services

Purpose:

Subject Services includes operational subject actions such as randomization, dispensing, returns, and replacements.

Main actions:

- Randomize subject
- Dispense kit
- Record return
- Request replacement

Client explanation:

> Subject Services are the day-to-day site and pharmacy actions around enrolled subjects.

## 22. Emergency Unblinding

Purpose:

Emergency Unblinding reveals treatment information only when medically necessary and allowed by role.

How to perform:

1. Open Emergency Unblinding.
2. Select study, site, subject, or randomization record.
3. Enter reason.
4. Confirm medical necessity.
5. Submit.
6. IWRS records who unblinded, when, why, and what was revealed.

Use:

This supports patient safety while preserving auditability.

Client explanation:

> Emergency Unblinding is controlled and fully audited. It is available for safety situations, not routine use.

## 23. Audit Trail

Purpose:

Audit Trail records important actions in the system.

What it captures:

- Event type
- User
- Role
- Study
- Site
- Subject
- Old values
- New values
- IP address
- User agent
- Occurred date and time

What to show:

1. Open Audit Trail.
2. Filter or review recent activity.
3. Show setup events, randomization events, supply events, and unblinding events.

Use:

Audit Trail supports compliance, monitoring, and inspection readiness.

Client explanation:

> Every important action is recorded so the study team can prove who did what, when, and why.

## 24. Notifications

Purpose:

Notifications track operational messages and alerts.

Sections:

- Overview
- Outbox Queue
- Exception Alerts

What to show:

1. Open Notifications > Overview.
2. Show pending, sent, and failed notifications.
3. Open Outbox Queue.
4. Process or retry notifications.
5. Open Exception Alerts.
6. Show alerts such as failed notifications, low stock, open threshold requests, or pending acknowledgments.

Use:

Notifications help operational teams respond to important events.

Client explanation:

> The notification module keeps operational communication visible and traceable.

## 25. EDC API Logs

Purpose:

EDC API Logs store requests and responses between EDC and IWRS.

What to show:

1. Open EDC API Logs.
2. Show request ID, source system, endpoint, method, study, site, subject, response status, and timestamps.
3. Explain that this helps troubleshoot integrations.

Use:

It supports integration monitoring and issue investigation.

Client explanation:

> API Logs show how EDC and IWRS communicate, which helps diagnose integration issues quickly.

## 26. Access Control

Purpose:

Access Control defines what each role can view or manage.

Roles include:

- Admin
- Study Manager
- CRA
- Monitor
- Hospital
- Site Coordinator
- Pharmacist
- PI
- Investigator
- Supply Manager
- Auditor

What to show:

1. Open Access Control if available for admin.
2. Show module permissions.
3. Explain that permissions are role-based.
4. Explain that users only see permitted modules and scoped study/site data.

Client explanation:

> Access Control protects blinded data and limits each user to the actions required for their role.

## 27. Full Setup Example For Demo

Use this simple demo setup:

### Study Settings

```text
Study: Demo Study
Blinded: Yes
Randomization Prefix: R
Next Number: 1
Kit Prefix: KIT
Status: Active
```

### Treatment Arms

```text
Active Arm:
Name: Active
Code: A
Blinded Label: Treatment A
Ratio: 1
Status: Active

Placebo Arm:
Name: Placebo
Code: B
Blinded Label: Treatment B
Ratio: 1
Status: Active
```

### Scheme

```text
Name: Default Block Stratified Scheme
Method: block_stratified
Block Sizes: 4
Stratification Factors: site_id
Allocation Mode: pre_generated_list
Blinded: Yes
Status: Active
```

### Stratum

```text
Stratum Key: site_id:1
Factors:
site_id: 1
Status: Active
```

### Block

```text
Block Number: 1
Block Size: 4
Status: Active
```

### List Entries

```text
Sequence 1: Treatment A
Sequence 2: Treatment B
Sequence 3: Treatment A
Sequence 4: Treatment B
```

### Expected Randomization Result

When an eligible subject from Site 1 is randomized:

1. IWRS finds the scheme.
2. IWRS builds `site_id:1`.
3. IWRS finds matching stratum.
4. IWRS uses the next list entry.
5. IWRS assigns the treatment arm.
6. IWRS generates randomization number.
7. IWRS records audit trail.

## 28. Short Closing Statement For Client

Use this at the end of the demo:

> This IWRS provides controlled randomization, blinded treatment assignment, drug kit accountability, supply tracking, emergency unblinding, notifications, API traceability, and audit-ready records. The system connects clinical subject data from EDC with operational IWRS workflows so study teams can manage randomization and investigational product supply in a compliant and traceable way.
