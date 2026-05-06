## Strata & Blocks Flow

This page is the setup layer underneath a randomization scheme.

### Data shown here

- `Strata`
  - table: `randomization_strata`
  - model: `App\Models\RandomizationStratum`
- `Blocks`
  - table: `randomization_blocks`
  - model: `App\Models\RandomizationBlock`
- `List Entries`
  - table: `randomization_list_entries`
  - model: `App\Models\RandomizationListEntry`

### What these records do

1. A `Scheme` defines the randomization method for a study.
2. A `Stratum` defines a stratified branch inside that scheme, for example site or gender grouping.
3. A `Block` groups a fixed-size allocation batch inside a stratum.
4. A `List Entry` is the actual pre-generated allocation row that points to a treatment arm.

### Entry points

This is now a real setup page, not just a display page.

- Create / edit `Stratum`
- Create / edit `Block`
- Create / edit `List Entry`

Routes:

- `GET /portal/strata-blocks`
- `POST /portal/strata`
- `POST /portal/strata/deactivate`
- `POST /portal/blocks`
- `POST /portal/blocks/delete`
- `POST /portal/list-entries`
- `POST /portal/list-entries/delete`

### Code flow

Route
-> `StudySetupModuleController`
-> `StudySetupPageDataService::strataBlocks()`
-> `resources/views/iwrs/study-setup/strata-blocks.blade.php`

Write actions:

Route
-> `StudySetupModuleController`
-> `StudySetupWorkflowService`
-> model save/delete
-> audit trail

### Safety rules

- duplicate stratum keys in the same scheme are blocked
- duplicate block numbers in the same stratum are blocked
- duplicate sequence numbers in the same block are blocked
- duplicate assignment codes in the same block are blocked
- allocated list entries cannot be edited or deleted
- blocks with list entries cannot be deleted
- active strata can be deactivated

### Why this matters

These records are consumed later by subject randomization:

- `SubjectWorkflowService`
  - resolves scheme
  - resolves stratum
  - resolves next available list entry
  - assigns treatment arm

So this page is the setup layer that feeds the actual IWRS randomization engine.
