# IWRS Developer Architecture Guide

This document explains the current code structure of the IWRS project in a practical way so a developer can quickly understand:

- where routes live
- how a page is built
- where page data comes from
- where business actions live
- how to add a new module page

## 1. High-level pattern

The IWRS module pages now follow this pattern:

```text
Route
-> Controller
-> Page Data Service
-> Dedicated Blade View
```

This is the intended structure for most operational pages.

### Why this pattern is used

It keeps responsibilities clearer:

- `routes` decide URL, permission, controller
- `controllers` stay thin
- `page data services` build page-specific data
- `Blade views` render the page explicitly

This is easier to understand than the earlier generic module renderer approach.

---

## 2. Main folders

### Routes

- [routes/web.php](</c:/laragon/www/iwrs/routes/web.php>)
- [routes/api.php](</c:/laragon/www/iwrs/routes/api.php>)

Use:
- `web.php` for portal pages and form posts
- `api.php` for EDC <-> IWRS integration endpoints

---

### Controllers

Located in:

- [app/Http/Controllers/Iwrs](</c:/laragon/www/iwrs/app/Http/Controllers/Iwrs>)
- [app/Http/Controllers/Sponsor](</c:/laragon/www/iwrs/app/Http/Controllers/Sponsor>)
- [app/Http/Controllers/Api](</c:/laragon/www/iwrs/app/Http/Controllers/Api>)

#### IWRS module controllers

These should now stay thin and mostly coordinate request -> service -> view:

- [StudySetupModuleController.php](</c:/laragon/www/iwrs/app/Http/Controllers/Iwrs/StudySetupModuleController.php>)
- [SupplyModuleController.php](</c:/laragon/www/iwrs/app/Http/Controllers/Iwrs/SupplyModuleController.php>)
- [ShipmentModuleController.php](</c:/laragon/www/iwrs/app/Http/Controllers/Iwrs/ShipmentModuleController.php>)
- [OversightModuleController.php](</c:/laragon/www/iwrs/app/Http/Controllers/Iwrs/OversightModuleController.php>)

#### Operational action controller

- [DashboardController.php](</c:/laragon/www/iwrs/app/Http/Controllers/Iwrs/DashboardController.php>)

This controller is now a mixed coordinator:
- dashboard read-side rendering still lives here
- some subject-heavy operational actions still live here directly
- several write-side families now delegate into workflow services

So think of it as a transition controller, not the long-term home for every workflow.

#### Other controllers

- [AccessControlController.php](</c:/laragon/www/iwrs/app/Http/Controllers/Iwrs/AccessControlController.php>)
- [DeveloperToolsController.php](</c:/laragon/www/iwrs/app/Http/Controllers/Iwrs/DeveloperToolsController.php>)
- [SponsorPortalSettingsController.php](</c:/laragon/www/iwrs/app/Http/Controllers/Iwrs/SponsorPortalSettingsController.php>)
- [ProfileController.php](</c:/laragon/www/iwrs/app/Http/Controllers/Iwrs/ProfileController.php>)

---

### Page data services

Located in:

- [app/Services/Iwrs/PageData](</c:/laragon/www/iwrs/app/Services/Iwrs/PageData>)

Current services:

- [BaseModulePageDataService.php](</c:/laragon/www/iwrs/app/Services/Iwrs/PageData/BaseModulePageDataService.php>)
- [StudySetupPageDataService.php](</c:/laragon/www/iwrs/app/Services/Iwrs/PageData/StudySetupPageDataService.php>)
- [SupplyPageDataService.php](</c:/laragon/www/iwrs/app/Services/Iwrs/PageData/SupplyPageDataService.php>)
- [ShipmentPageDataService.php](</c:/laragon/www/iwrs/app/Services/Iwrs/PageData/ShipmentPageDataService.php>)
- [OversightPageDataService.php](</c:/laragon/www/iwrs/app/Services/Iwrs/PageData/OversightPageDataService.php>)

### What belongs here

These services build page data like:

- section tables
- dropdown options
- summary cards
- sub-navigation
- filtered/scoped datasets for the logged-in user

### What should not go here

These services should not perform heavy write-side business actions like:

- randomization execution
- shipment creation
- return processing
- unblinding submission

That logic belongs in workflow/action services or controllers for now.

---

### Workflow services

Located in:

- [app/Services/Iwrs/Workflow](</c:/laragon/www/iwrs/app/Services/Iwrs/Workflow>)

Current services:

- [BaseWorkflowService.php](</c:/laragon/www/iwrs/app/Services/Iwrs/Workflow/BaseWorkflowService.php>)
- [StudySetupWorkflowService.php](</c:/laragon/www/iwrs/app/Services/Iwrs/Workflow/StudySetupWorkflowService.php>)
- [ShipmentWorkflowService.php](</c:/laragon/www/iwrs/app/Services/Iwrs/Workflow/ShipmentWorkflowService.php>)
- [NotificationWorkflowService.php](</c:/laragon/www/iwrs/app/Services/Iwrs/Workflow/NotificationWorkflowService.php>)
- [SubjectWorkflowService.php](</c:/laragon/www/iwrs/app/Services/Iwrs/Workflow/SubjectWorkflowService.php>)

### What belongs here

These services handle write-side behavior such as:

- study setup mutations
- shipment lifecycle actions
- resupply workflow steps
- notification processing and retry
- subject randomization and dispensation
- returns, replacements, and emergency unblinding

### Why this layer exists

It gives us a cleaner flow for writes:

```text
Route
-> Controller
-> Workflow Service
-> Redirect / status message
```

That keeps the controller lighter and makes each workflow family easier to own.

---

### Blade views

#### IWRS pages

Located in:

- [resources/views/iwrs](</c:/laragon/www/iwrs/resources/views/iwrs>)

Main page folders:

- [study-setup](</c:/laragon/www/iwrs/resources/views/iwrs/study-setup>)
- [supply](</c:/laragon/www/iwrs/resources/views/iwrs/supply>)
- [shipments](</c:/laragon/www/iwrs/resources/views/iwrs/shipments>)
- [oversight](</c:/laragon/www/iwrs/resources/views/iwrs/oversight>)

#### Shared partials

- [resources/views/iwrs/partials](</c:/laragon/www/iwrs/resources/views/iwrs/partials>)

Important shared partials:

- [module-page-start.blade.php](</c:/laragon/www/iwrs/resources/views/iwrs/partials/module-page-start.blade.php>)
- [section-table.blade.php](</c:/laragon/www/iwrs/resources/views/iwrs/partials/section-table.blade.php>)

These are intentionally small shared pieces.

#### Reusable form fragments

Some form-heavy blocks still live in:

- [resources/views/iwrs/modules/partials](</c:/laragon/www/iwrs/resources/views/iwrs/modules/partials>)

These are reusable chunks, not the main page shell anymore.

That is okay for now.

---

## 3. Access and permission flow

### Route-level permission

Most portal routes use middleware like:

```php
->middleware('iwrs.permission:randomization.view')
```

This is handled by:

- [IwrsPermission.php](</c:/laragon/www/iwrs/app/Http/Middleware/IwrsPermission.php>)

This checks:

```php
iwrs_can('some.permission')
```

### Data scoping

User-specific study/site scoping comes from:

- [ResolvesIwrsAccess.php](</c:/laragon/www/iwrs/app/Http/Controllers/Concerns/ResolvesIwrsAccess.php>)

This is used inside the page-data service base and helps enforce:

- study access
- site access
- PI-like restrictions
- CRA/study-level restrictions

So:

- route permission controls access to the page
- scoped queries control which data the user can actually see

---

## 4. Current architectural split

### Read-side pages

These are now mostly structured as:

```text
Controller -> PageDataService -> Blade
```

Examples:

- `/portal/randomization-design`
- `/portal/drug-supply`
- `/portal/shipments/lifecycle`
- `/portal/notifications`

### Write-side workflows

These are now split between:

- [DashboardController.php](</c:/laragon/www/iwrs/app/Http/Controllers/Iwrs/DashboardController.php>)
- [app/Services/Iwrs/Workflow](</c:/laragon/www/iwrs/app/Services/Iwrs/Workflow>)

Current write-side split:

- study setup writes -> workflow service
- shipment/resupply writes -> workflow service
- notification processing -> workflow service
- subject operations -> workflow service
- kit creation and inventory actions -> still in `DashboardController`

So the main remaining write-side cleanup target is the supply inventory family.

---

## 5. How to trace a page

When you want to understand a page, use this order:

### Step 1: find the route

Check:

- [routes/web.php](</c:/laragon/www/iwrs/routes/web.php>)

Identify:

- URL
- route name
- middleware
- controller method

### Step 2: open the controller method

Look at the module controller and see:

- which page-data service is called
- which Blade view is returned

### Step 3: open the page-data service

This shows:

- which queries feed the page
- which dropdowns / cards / sections are built
- how user scoping is applied

### Step 4: open the Blade view

This shows:

- page layout
- explicit form includes
- section tables
- page-specific presentation

### Step 5: open reusable partials only if needed

For forms or table blocks, check:

- `resources/views/iwrs/modules/partials`
- `resources/views/iwrs/partials`

---

## 6. How to add a new module page

Use this workflow.

### 1. Add route

In [routes/web.php](</c:/laragon/www/iwrs/routes/web.php>):

```php
Route::get('/example-page', [SomeModuleController::class, 'examplePage'])
    ->middleware('iwrs.permission:some.permission')
    ->name('iwrs.modules.example-page');
```

### 2. Add controller method

Keep it thin:

```php
public function examplePage(SomePageDataService $pageData): View
{
    return view('iwrs.some-folder.example-page', $pageData->examplePage(Auth::user()));
}
```

### 3. Add page-data method

In a page-data service:

```php
public function examplePage(User $user): array
{
    return [
        'title' => 'Example Page',
        'description' => '...',
        'subnav' => ...,
        'sections' => [...],
        ...
    ];
}
```

### 4. Add Blade page

Create:

```text
resources/views/iwrs/some-folder/example-page.blade.php
```

Use:

- `module-page-start`
- `section-table`
- small reusable partials if useful

### 5. Add forms only where needed

If form UI is large and reusable, place it in:

```text
resources/views/iwrs/modules/partials
```

Otherwise keep it directly in the page Blade.

---

## 7. What is good practice in this project now

### Good

- thin controllers
- explicit dedicated page views
- route-level permission
- centralized scoped query helpers
- page-data services per module family

### Not ideal but acceptable for now

- a few supply/inventory writes still live in one action controller
- some reusable form partials still sit in the old `modules/partials` folder
- some table rendering is still generic

### Recommended future refactor direction

Over time, move operational write-side workflows into dedicated services such as:

- `InventoryWorkflowService`

That would finish the same cleanup pattern we already applied to study setup, shipment/resupply, notifications, and subject workflows.

---

## 8. Mental model for developers

Use this simple mental model:

```text
Routes decide access
Controllers coordinate
Page-data services prepare page data
Blades render UI
Workflow services own several write-side families
DashboardController still owns some supply/inventory writes
Models persist data
```

If you keep that model in mind, the codebase becomes much easier to navigate.

---

## 9. If something feels hard to trace

Usually the answer is one of these:

1. The page data is coming from a page-data service
2. The access filter is coming from `ResolvesIwrsAccess`
3. The UI is using a reusable Blade partial
4. The actual write action is either in a workflow service or `DashboardController`

That’s the fastest debugging shortcut for this project.

---

## 10. Current recommendation

For new development in IWRS:

- follow the new `controller -> page data service -> dedicated blade` pattern
- avoid reintroducing a generic page renderer
- keep shared helpers small and obvious
- prefer explicit page code over “magic” abstractions

That balance gives the project reuse without making it confusing again.
