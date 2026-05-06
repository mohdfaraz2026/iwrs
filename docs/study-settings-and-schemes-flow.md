# Study Settings and Schemes Flow

This note explains what the `Study Settings` and `Schemes` sections are in IWRS, where their data comes from, where the insert points are, and how the records are used later in randomization.

## What these two sections are

The `Randomization Design` area shows two different kinds of setup records:

1. `Study Settings`
2. `Schemes`

These are both stored in the IWRS database, not in the EDC database.

EDC provides the shared identifiers:

- `study_id`
- `site_id`
- `subject_id`

IWRS uses those IDs and stores its own RTSM/IWRS setup and execution records around them.

---

## 1. Study Settings

### What it is

`Study Settings` is the study-level IWRS configuration row.

It stores things such as:

- study
- blinded or not
- randomization number prefix
- next randomization number
- kit number prefix
- status

### Data source

- model: [IwrsStudySetting.php](</c:/laragon/www/iwrs/app/Models/IwrsStudySetting.php>)
- table: `iwrs_study_settings`
- schema: [2026_04_28_010000_phase_1_iwrs_clinical_schema.php](</c:/laragon/www/iwrs/database/migrations/2026_04_28_010000_phase_1_iwrs_clinical_schema.php>)

### Where the page loads it

- [StudySetupPageDataService.php](</c:/laragon/www/iwrs/app/Services/Iwrs/PageData/StudySetupPageDataService.php>)

Query used:

```php
$studySettingsQuery = $this->scopeIwrsQueryForUser($user, IwrsStudySetting::query(), 'study_id', null)->latest();
```

### Current meaning of the fields

Example:

- `Study = CDMS-001`
- `Status = Approved`
- `Blinded = Yes`
- `Number Prefix = R1`
- `Next Number = 2`

That means:

- this study is configured for blinded randomization
- generated randomization numbers will use prefix `R1`
- the next randomization will consume sequence `2`

### Insert point

There are now two insert/update paths:

1. developer/demo path
   - [DeveloperToolsController.php](</c:/laragon/www/iwrs/app/Http/Controllers/Iwrs/DeveloperToolsController.php>)
   - method: `createSampleData()`

2. proper UI path
   - study setup page:
     - `/portal/study-settings`
   - controller:
     - [StudySetupModuleController.php](</c:/laragon/www/iwrs/app/Http/Controllers/Iwrs/StudySetupModuleController.php>)
   - workflow service:
     - [StudySetupWorkflowService.php](</c:/laragon/www/iwrs/app/Services/Iwrs/Workflow/StudySetupWorkflowService.php>)

### Where it is used later

Study settings are used during randomization number generation:

- [SubjectWorkflowService.php](</c:/laragon/www/iwrs/app/Services/Iwrs/Workflow/SubjectWorkflowService.php>)
- method: `nextRandomizationNumber()`

Flow:

```text
Study Settings saved
-> row stored in iwrs_study_settings
-> Randomization Design / Study Settings page can show it
-> subject randomization reads prefix and next number
-> randomization number is generated
```

---

## 2. Schemes

### What it is

`Schemes` is the randomization design definition for a study.

It stores things such as:

- study
- scheme name
- method
- block sizes
- stratification factors
- allocation mode
- blinded or not
- status

### Data source

- model: [RandomizationScheme.php](</c:/laragon/www/iwrs/app/Models/RandomizationScheme.php>)
- table: `randomization_schemes`
- schema: [2026_04_28_010000_phase_1_iwrs_clinical_schema.php](</c:/laragon/www/iwrs/database/migrations/2026_04_28_010000_phase_1_iwrs_clinical_schema.php>)

### Where the page loads it

- [StudySetupPageDataService.php](</c:/laragon/www/iwrs/app/Services/Iwrs/PageData/StudySetupPageDataService.php>)

Query used:

```php
$schemesQuery = $this->scopeIwrsQueryForUser($user, RandomizationScheme::query(), 'study_id', null)->latest();
```

### Current meaning of the fields

Example:

- `Name = Default Block Stratified Scheme`
- `Method = Block Stratified`
- `Status = Inactive`
- `Blinded = Yes`

That means:

- the study has a block-stratified design
- the scheme is currently not the active one
- the study is still configured as blinded

### Insert point

There are now two insert/update paths:

1. developer/demo path
   - [DeveloperToolsController.php](</c:/laragon/www/iwrs/app/Http/Controllers/Iwrs/DeveloperToolsController.php>)
   - method: `createSampleData()`

2. proper UI path
   - scheme setup page:
     - `/portal/schemes`
   - controller:
     - [StudySetupModuleController.php](</c:/laragon/www/iwrs/app/Http/Controllers/Iwrs/StudySetupModuleController.php>)
   - workflow service:
     - [StudySetupWorkflowService.php](</c:/laragon/www/iwrs/app/Services/Iwrs/Workflow/StudySetupWorkflowService.php>)

### Where it is used later

Schemes are used during allocation resolution:

- [SubjectWorkflowService.php](</c:/laragon/www/iwrs/app/Services/Iwrs/Workflow/SubjectWorkflowService.php>)
- method: `resolveRandomizationAllocation()`

Flow:

```text
Scheme saved
-> row stored in randomization_schemes
-> related strata / blocks / list entries connect to it
-> Randomization Design / Schemes page can show it
-> subject randomization reads the scheme
-> subject is allocated through stratum/block/list logic
```

---

## 3. Why this was confusing before

The older page showed `Study Settings` and `Schemes`, but there was no normal setup form on that page for creating them.

So the records often came from:

- developer sample data
- direct database insert
- partial technical setup

That made the page look more complete than the actual insert flow was.

---

## 4. Current intended setup flow

The intended operational setup flow is now:

```text
Study Settings page
-> configure study-level RTSM numbering and blinding

Schemes page
-> define randomization scheme

Strata & Blocks page
-> define strata, blocks, and pre-generated list entries

Treatment Arms page
-> define arms and ratios

Randomization Design page
-> execute randomization and review resulting randomization activity
```

---

## 5. Short practical answer

### Study Settings

- comes from: `iwrs_study_settings`
- insert point:
  - developer sample data
  - `/portal/study-settings`
- used later for:
  - randomization number generation

### Schemes

- comes from: `randomization_schemes`
- insert point:
  - developer sample data
  - `/portal/schemes`
- used later for:
  - randomization allocation logic

---

## 6. Related files

- [StudySetupPageDataService.php](</c:/laragon/www/iwrs/app/Services/Iwrs/PageData/StudySetupPageDataService.php>)
- [StudySetupWorkflowService.php](</c:/laragon/www/iwrs/app/Services/Iwrs/Workflow/StudySetupWorkflowService.php>)
- [SubjectWorkflowService.php](</c:/laragon/www/iwrs/app/Services/Iwrs/Workflow/SubjectWorkflowService.php>)
- [DeveloperToolsController.php](</c:/laragon/www/iwrs/app/Http/Controllers/Iwrs/DeveloperToolsController.php>)
- [IwrsStudySetting.php](</c:/laragon/www/iwrs/app/Models/IwrsStudySetting.php>)
- [RandomizationScheme.php](</c:/laragon/www/iwrs/app/Models/RandomizationScheme.php>)
- [2026_04_28_010000_phase_1_iwrs_clinical_schema.php](</c:/laragon/www/iwrs/database/migrations/2026_04_28_010000_phase_1_iwrs_clinical_schema.php>)
