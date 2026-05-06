# Route Flow: `/portal/randomization-design`

This note explains the full code flow for this route:

```php
Route::get('/randomization-design', [StudySetupModuleController::class, 'randomizationDesign'])
    ->middleware('iwrs.permission:randomization.view')
    ->name('iwrs.modules.randomization-design');
```

Because it sits inside the `prefix($adminPrefix)` group in `routes/web.php`, the real URL is usually:

```text
/portal/randomization-design
```

if `admin_prefix()` returns `portal`.

## Why this page was refactored

Earlier, this page used a generic module renderer:

```text
route -> controller -> generic page helper -> shared module blade -> partial blade
```

That worked, but it was harder to trace and customize.

Now this page is more explicit:

```text
route -> controller -> dedicated blade view
```

This is easier for developers to read and easier to customize later.

## Flow of this route

### 1. Request comes in
User opens:

```text
/portal/randomization-design
```

Laravel matches it in [routes/web.php](</c:/laragon/www/iwrs/routes/web.php>).

That route says:
- HTTP method: `GET`
- controller: `StudySetupModuleController`
- method: `randomizationDesign()`
- route name: `iwrs.modules.randomization-design`

### 2. Middleware runs first
Before the controller runs, middleware is checked.

This route is already inside the big `AdminLoggedIn` group in [routes/web.php](</c:/laragon/www/iwrs/routes/web.php>), so first the user must be logged in.

Then this route also has:

```php
->middleware('iwrs.permission:randomization.view')
```

That goes to [IwrsPermission.php](</c:/laragon/www/iwrs/app/Http/Middleware/IwrsPermission.php>).

Its logic is:

```php
if (! iwrs_can($permission)) {
    abort(403, 'You do not have permission to access this IWRS module.');
}
```

So if the logged-in user does not have `randomization.view`, request stops there with `403`.

### 3. Controller method runs
If permission passes, Laravel calls:

[StudySetupModuleController.php](</c:/laragon/www/iwrs/app/Http/Controllers/Iwrs/StudySetupModuleController.php>)

method:

```php
public function randomizationDesign(): View
```

Inside it:

```php
$user = Auth::user();
```

So now the page is built for the current logged-in user.

### 4. It loads the main page data explicitly
This page is now more direct than before.

The controller explicitly loads:
- accessible studies
- eligible subjects for randomization
- active schemes
- study settings table data
- schemes table data
- randomizations table data

That happens in the same controller method, so the page flow is easier to follow.

### 5. It scopes data by user access
Queries use:

```php
$this->scopeIwrsQueryForUser(...)
```

That comes from the `ResolvesIwrsAccess` trait, which is now used inside the IWRS page-data service layer.

This means:
- super-admin may see all
- CRA may see only assigned studies/sites
- PI may see limited site data
- and so on

So the route is not just “show randomization data” — it is “show only the randomization data this user is allowed to see.”

### 6. It filters already-randomized subjects out of the form
The controller builds the subject dropdown directly and excludes:
- subjects already present in IWRS `randomizations`
- subjects that already have an EDC `randomization_number`

This is the key part:

```php
->whereNotIn('id', $randomizedSubjectIds)
->where(function ($query) {
    $query->whereNull('randomization_number')
          ->orWhere('randomization_number', '');
})
```

So the UI itself avoids showing already-randomized subjects.

### 7. It prepares the sub-navigation
The controller still uses:

```php
$this->studySetupSubnav('randomization-design')
```

That method is now provided by the shared page-data service base:

[BaseModulePageDataService.php](</c:/laragon/www/iwrs/app/Services/Iwrs/PageData/BaseModulePageDataService.php>)

It builds the tabs:
- Randomization Design
- Strata & Blocks
- Treatment Arms

and marks `Randomization Design` as active.

### 8. It returns a dedicated Blade view
Instead of going through the generic module renderer, this route now returns:

[randomization-design.blade.php](</c:/laragon/www/iwrs/resources/views/iwrs/study-setup/randomization-design.blade.php>)

That Blade file directly renders:
- page header
- breadcrumb
- sub-navigation
- randomization form
- design notes
- deactivate scheme form
- three tables:
  - Study Settings
  - Schemes
  - Randomizations

## Real mental model

This route now works like this:

```text
URL
-> permission check
-> controller method
-> load scoped data
-> return dedicated Blade view
-> Blade renders forms and tables explicitly
```

That is much easier to understand than the earlier generic-page flow.

## Files involved now

For this page, the main files are:

1. [routes/web.php](</c:/laragon/www/iwrs/routes/web.php>)
2. [StudySetupModuleController.php](</c:/laragon/www/iwrs/app/Http/Controllers/Iwrs/StudySetupModuleController.php>)
3. [StudySetupPageDataService.php](</c:/laragon/www/iwrs/app/Services/Iwrs/PageData/StudySetupPageDataService.php>)
4. [BaseModulePageDataService.php](</c:/laragon/www/iwrs/app/Services/Iwrs/PageData/BaseModulePageDataService.php>)
5. [IwrsPermission.php](</c:/laragon/www/iwrs/app/Http/Middleware/IwrsPermission.php>)
6. [randomization-design.blade.php](</c:/laragon/www/iwrs/resources/views/iwrs/study-setup/randomization-design.blade.php>)

## Best way to understand similar routes

Use this order every time:

1. `routes/web.php`  
   Find URL, controller, middleware, route name

2. Controller method  
   See exactly what variables it loads

3. Shared trait/helper only if needed  
   Usually for access scoping or navigation

4. Dedicated Blade view  
   See the actual forms and tables

## In one sentence

This route is now simpler because it no longer depends on the generic page renderer; the controller loads the exact data for this page and sends it to a dedicated Blade view.
