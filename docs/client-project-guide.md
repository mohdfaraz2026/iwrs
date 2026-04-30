# IWRS + EDC Client Project Guide

## 1. Purpose

This document explains, in plain business language, how the current solution works.

It is intended for:

- sponsor users
- study teams
- client stakeholders
- QA / validation reviewers
- project managers
- support and onboarding users

It answers four common questions:

1. What is EDC doing?
2. What is IWRS doing?
3. Where does each report get its data from?
4. Which data is live operational data, and which data is currently demo-only?

---

## 2. Executive Summary

This solution is built as **two connected Laravel applications**:

- **EDC (Electronic Data Capture)** for core clinical data
- **IWRS (Interactive Web Response System)** for randomization, kit supply, shipments, returns, and sponsor oversight

Both applications are separate, but they are linked through shared study, site, and subject identifiers.

In simple terms:

- **EDC owns the clinical master data**
- **IWRS owns the operational RTSM/IWRS workflows**
- **Sponsor reports inside IWRS read from both systems**

---

## 3. System Landscape

## 3.1 EDC Application

Application folder:

- `clinical-data-management`

Business purpose:

- create and manage studies
- create and manage sites
- create and manage subjects
- record visit activity
- manage users
- assign sponsor users to studies

EDC is the master source for:

- `study_id`
- `site_id`
- `subject_id`
- visit structure
- study-user assignment

## 3.2 IWRS Application

Application folder:

- `iwrs`

Business purpose:

- subject randomization
- treatment arm assignment
- drug kit inventory
- shipment management
- returns and replacements
- resupply requests
- audit trail
- sponsor dashboard and sponsor reports

IWRS is the master source for:

- randomization transactions
- kit operational status
- shipment activity
- kit assignments
- return / replacement activity
- operational audit history

---

## 4. Database Architecture

The solution uses **two separate databases**.

## 4.1 EDC Database

Typical business data stored here:

- studies
- sites
- subjects
- visits
- users
- study-user mapping

## 4.2 IWRS Database

Typical business data stored here:

- randomization records
- randomization arms
- randomization schemes / setup
- drug kits
- kit inventory
- kit assignments
- kit returns
- replacement requests
- shipments
- shipment items
- resupply requests
- notification / API / audit history

## 4.3 Shared Link Between EDC and IWRS

The two systems stay connected by using the same identifiers:

- `study_id`
- `site_id`
- `subject_id`
- in some flows, `visit_id`

This means:

- the subject is not recreated separately in both systems
- the sponsor reports can combine data safely
- EDC remains the source of truth for study structure
- IWRS remains the source of truth for randomization and supply operations

---

## 5. User Areas

There are two main user-facing areas in IWRS.

## 5.1 Operational IWRS Portal

Used by:

- super-admin
- admin
- CRA
- hospital
- PI

Main purpose:

- setup
- randomization
- supply operations
- shipments
- access control

This is the area where operational IWRS activity happens.

## 5.2 Sponsor Portal

Used by:

- sponsor users
- super-admin for review or demonstration

Main purpose:

- view study list
- open sponsor dashboard
- review sponsor reports
- review visit schedule
- review audit trail
- review DCF-style events

This is primarily an **oversight and reporting area**, not the main data-entry area.

---

## 6. End-to-End Business Flow

The easiest way to understand the project is to follow one subject through the system.

## 6.1 Step 1: Study Setup Happens in EDC

The study is created in EDC.

Typical items created in EDC:

- study
- sites
- subjects
- visits
- sponsor study assignment

## 6.2 Step 2: Sponsor Access is Controlled in EDC

A sponsor user can only see studies assigned to that user in EDC.

So if a study is missing in sponsor portal, the first business check is:

- is the sponsor user assigned to that study in EDC?

## 6.3 Step 3: Operational IWRS Activity Happens in IWRS

Once the subject exists in EDC, IWRS can use the same subject identifiers for:

- randomization
- treatment assignment
- kit assignment
- shipment tracking
- kit return / replacement workflows

## 6.4 Step 4: Sponsor Portal Reads a Combined View

The sponsor portal then combines:

- study / site / subject / visit information from EDC
- randomization / kit / shipment / return / audit information from IWRS

That is why sponsor reports look unified even though the data comes from two systems.

---

## 7. Where Data Is Entered

This section is especially important for client training.

## 7.1 Data Entered in EDC

Entered or maintained in EDC:

- study setup
- site setup
- subject creation
- subject identifiers
- screening numbers
- subject status values
- visit creation
- visit dates
- sponsor-to-study assignment

## 7.2 Data Entered in IWRS

Entered or maintained in IWRS:

- randomization setup
- randomization event execution
- treatment arm setup
- kit creation
- inventory state
- shipment creation
- shipment item tracking
- kit assignment / dispensation
- kit return / transfer / replacement
- resupply request tracking
- operational audit trail

## 7.3 Data Seen in Sponsor Portal

The sponsor portal is mainly a **read-only reporting and oversight layer**.

It does not replace:

- EDC data entry
- operational IWRS processing

Instead, it displays the combined result of those activities.

---

## 8. Sponsor Portal Navigation

The sponsor area currently includes:

- Study List
- Study Dashboard
- Reports
- Visit Schedule
- Audit Trail
- Data Correction Form (DCF)
- Help
- Profile

The report menu currently includes:

- Screening Report
- Randomization Report
- Screen Failure Report
- End of Treatment Report
- End of Study Report
- IP Dispensing Report
- IP Transfer/IP Return Report
- IP Shipment Report
- IP Acknowledgment Report
- Kit Request Report
- Follow Up Visits Report
- IP Transfer Report
- IP Return Report
- Kit Re-dispensing Report
- Damaged/Expired Kit Report
- Kit Status Report

---

## 9. How Sponsor Study Access Works

Sponsor access is study-based.

Business rule:

- if the sponsor user is linked to a study in EDC, that study appears in sponsor portal
- if the sponsor user is not linked to a study in EDC, that study will not appear

This is important because sponsor visibility is not manually maintained inside IWRS; it is inherited from the EDC study assignment model.

---

## 10. Sponsor Dashboard Logic

The sponsor study dashboard is a combined summary view.

## 10.1 Dashboard Cards

These values are mostly derived from EDC subject and visit data:

- total sites
- active sites
- total screened subjects
- total screen fail subjects
- total enrolled subjects
- Visit 3 count
- Visit 4 count
- EOT count
- subject withdrawn
- total completed

## 10.2 IP Status Table

These values are mostly derived from IWRS operational data:

- total shipped kits
- available kits
- used kits
- damaged kits
- lost kits
- returned to depot
- quarantined at site
- expired at site

In practical terms:

- dashboard cards answer "how is the study progressing clinically?"
- IP status answers "how is the investigational product moving operationally?"

---

## 11. How Reports Work

Each sponsor report is built by combining records from EDC and IWRS according to business purpose.

The report page does three things:

1. reads the selected study context
2. gathers matching EDC and/or IWRS data
3. formats the result into sponsor-facing columns

This means the report table is not usually a direct display of one database table. It is a business report assembled from related records.

---

## 12. Report-by-Report Data Source Matrix

The table below explains, for each report:

- what the report shows
- which system provides the main data
- whether any current fields are derived or demo-generated

## 12.1 Screening Report

Business purpose:

- show screened subjects and their baseline screening details

Main columns:

- Site ID
- Screening Number
- Subject Initials
- Date of Informed Consent
- Time of Informed Consent
- Screening Date
- BirthDate
- Age
- Gender

Primary data source:

- EDC subjects
- EDC sites

Current note:

The following values are currently presentation/demo-derived in the current build because they are not yet stored in structured form in the EDC schema:

- informed consent date/time
- birth date
- age
- gender

## 12.2 Randomization Report

Business purpose:

- show which screened subjects were randomized and which kit was linked

Main columns:

- Site ID
- Screening Number
- Subject Initials
- Date of Screening
- Date of Randomization
- Age
- Is the subject eligible for randomization
- Randomization number
- Kit Code number

Primary data source:

- EDC subjects
- EDC sites
- IWRS randomization records
- IWRS kit assignments
- IWRS drug kits

Current note:

- age is currently derived for display in the demo build

## 12.3 Screen Failure Report

Business purpose:

- show subjects who did not proceed to randomization

Main columns:

- Site ID
- Screening Number
- Subject Initials
- Date of Screening visit
- Date of Screen Failure
- Age
- Is the subject eligible for randomization
- Screen Failure Reason

Primary data source:

- EDC subjects
- EDC sites

Current note:

The following values are currently demo-derived for presentation:

- screen failure date
- screen failure reason
- age

## 12.4 End of Treatment Report

Business purpose:

- show end-of-treatment visit completion status

Main columns:

- Site ID
- Screening Number
- Visit Date
- Reason if not done

Primary data source:

- EDC visits
- EDC subjects
- EDC sites

Business logic:

- report uses visit rows matching EOT / End of Treatment type visit activity

## 12.5 End of Study Report

Business purpose:

- show end-of-study completion status

Main columns:

- Site ID
- Screening Number
- Visit Date
- Status
- Reason if not done

Primary data source:

- EDC visits
- EDC subjects
- EDC sites

Business logic:

- report uses end-of-study style visit activity

## 12.6 Follow Up Visits Report

Business purpose:

- show post-randomization follow-up visit progress

Main columns:

- Site ID
- Screening Number
- Subject Eligibility Status
- Visit Date
- Visit Number
- Reason if not done

Primary data source:

- EDC visits
- EDC subjects
- EDC sites

## 12.7 IP Shipment Report

Business purpose:

- show sponsor-facing shipment dispatch history at kit level

Main columns:

- Site ID
- Shipment Number
- Kit Code Number
- Shipped By
- Shipment Date
- Status

Primary data source:

- IWRS shipments
- IWRS shipment items
- IWRS drug kits
- EDC sites
- user reference data

## 12.8 IP Acknowledgment Report

Business purpose:

- show sponsor-facing shipment receipt / acknowledgment history

Main columns:

- Site ID
- Shipment Number
- Kit Code Number
- Shipment Received By
- Shipment Received Date
- IP Status

Primary data source:

- IWRS shipments
- IWRS shipment items
- IWRS drug kits
- EDC sites
- user reference data

## 12.9 IP Transfer/IP Return Report

Business purpose:

- show movement of kits between shipment and return states

Main columns:

- From Site
- To Site
- Shipment Number
- Kit Code Number
- IP Status
- Transferred/Returned by
- Date Time

Primary data source:

- IWRS shipments
- IWRS shipment items
- IWRS kit returns
- IWRS drug kits
- EDC sites
- user reference data

## 12.10 Kit Request Report

Business purpose:

- show site resupply / kit request activity

Main columns:

- Sequence ID
- Site ID
- IP Shipment Code
- Total Requested Kits
- Kit Request Date
- Requested By
- Approved/Declined Date
- Approved/Declined By
- Status
- Reason for Decline

Primary data source:

- IWRS resupply requests
- EDC sites
- user reference data

## 12.11 Kit Status Report

Business purpose:

- show the life-cycle of each kit across shipment, acknowledgment, transfer, and return

Main columns:

- Site ID
- Kit Number
- IP Shipment by
- IP Shipment date
- IP Acknowledged by
- IP Acknowledged date
- IP Transferred by
- IP Transferred date
- IP Returned by
- IP Return date

Primary data source:

- IWRS kit inventory
- IWRS shipments
- IWRS shipment items
- IWRS kit returns
- IWRS drug kits
- EDC sites
- user reference data

---

## 13. Why Some Report Values Look Calculated

Some sponsor report columns are not yet stored as structured fields in the current EDC schema.

For the current demo environment, those values are generated or derived so the client can review the final report layout.

Examples:

- birth date
- age
- gender
- informed consent date/time
- screen failure date
- screen failure reason

These should currently be understood as:

- **demo presentation fields**

not yet as:

- **fully persisted clinical source data**

This is normal in a staged implementation where report layout approval comes before final schema extension.

---

## 14. What Is Real Data vs Demo Data

## 14.1 Real Operational Data

The following areas are already driven by real application tables:

- studies
- sites
- subjects
- visits
- sponsor study assignments
- randomization rows
- kits
- kit inventory
- shipments
- shipment items
- kit assignments
- kit returns
- resupply requests
- audit activity

## 14.2 Demo / Placeholder Data

Some report fields currently exist only for client review and formatting:

- birth date
- age
- gender
- consent date/time
- some screen-failure values

These can be converted into true source-controlled fields later if the client confirms they must be captured operationally.

---

## 15. Sample Demo Study

To make the sponsor portal reviewable, sample/demo data has been inserted for one sponsor study.

Current demo study:

- `ONC-2026-102`

Demo sponsor user:

- `sponsor@cdms.test`

Demo records include:

- subjects
- visits
- randomizations
- kits
- inventory
- shipments
- kit assignments
- returns
- replacement requests
- resupply requests
- audit events

This is why the sponsor reports currently show visible example records during review.

---

## 16. Support and Troubleshooting Guide

When a user says something is missing, the fastest first check is usually:

## 16.1 "My study is not visible"

Check:

- sponsor user assignment to study in EDC

## 16.2 "Subject is in EDC but not reflected in sponsor reports"

Check:

- does the subject belong to the selected study?
- does the subject have required visit / status context in EDC?
- does the report depend on IWRS activity that has not happened yet?

## 16.3 "Shipment or kit report is empty"

Check:

- were shipment records created in IWRS?
- were shipment items linked to kits?
- was inventory updated for that study/site?

## 16.4 "A value appears in report but not in EDC screen"

Check:

- is the value a demo-derived report field?

---

## 17. Recommended Next Steps for Production Readiness

Before go-live, the following steps are recommended:

1. Freeze the final sponsor report list with the client.
2. Mark each report column as:
   - EDC-sourced
   - IWRS-sourced
   - derived
   - demo-only
3. Extend EDC schema wherever a currently derived field must become a true stored field.
4. Confirm subject status and visit naming conventions for reporting.
5. Validate each sponsor report with UAT signoff.
6. Finalize export format expectations for each report.
7. Prepare SOP and training material by role.

---

## 18. Useful URLs

IWRS login:

- `http://127.0.0.1:8012/portal/login`

Sponsor study list:

- `http://127.0.0.1:8012/sponsor/dashboard`

Sample sponsor study dashboard:

- `http://127.0.0.1:8012/sponsor/studies/2`

---

## 19. Final Summary

The project currently works as a two-system model:

- **EDC** manages the clinical master data
- **IWRS** manages randomization and supply operations
- **Sponsor Portal in IWRS** provides the oversight and reporting layer

So when a sponsor opens a report, the data may come from:

- EDC only
- IWRS only
- or a controlled combination of both

That combined design is intentional and is the main architectural principle of the solution.

If this guide is shared with client stakeholders, it should give them a clear understanding of:

- what the software does
- where information is maintained
- how sponsor reports are populated
- what is currently live data
- what is still demo-oriented in the current phase
