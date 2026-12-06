# campaign-hub: step 2 fixes (access control)

Not applied to your project. `access-control-fixes.patch` was prepared on a copy of your ZIP. It applies cleanly to that ZIP (`patch -p1 < access-control-fixes.patch` from the project root). All changed PHP files pass a syntax check. **Nothing was run**: the ZIP has no `vendor` folder and no database, so the new tests and your existing tests are untested.

| Finding | Change |
|---|---|
| B1 | `CampaignTeamAccess::isAspirant()` no longer accepts every executive. Aspirant means team_role/role of `aspirant`, `leader`, `governor`, `candidate`, `admin`, `super_admin`. `UserResource::canEdit()` stops a non-aspirant editing aspirant or admin accounts. |
| B6 (needed for B1) | New `User::systemRoleFor()`; the create and edit user pages now write a valid `users.role` (`aspirant` and `admin` become `chief_campaigner`, PA becomes `pa`). The exact title stays in `team_role`. |
| B2 | New trait `app/Support/EnforcesCanDelete.php` makes each resource's `canDelete()` the rule for Delete buttons. Used by `ScopedFieldResource` (citizen views, social events, meetings, action items), `UserResource`, `CampaignerProfileResource`, `VoteTallyResource`. |
| B3 | `scopeFieldQueryToCampaigner()` limits by the user's own level (new `fieldScopeLevel()`); a ward or village no longer expands to constituency or county. |
| B4 | `campaignerProfiles()` returns active profiles only. |
| B5 | On a constituency-level profile only the Aspirant can set "Chief Ward Campaigner" (field disabled and not saved otherwise). |
| B8, B9 | New `EnsureUserIsActive` middleware (alias `active`) on the campaign desk routes; guests are redirected to the Filament sign-in page. |
| F1 | `getHqVillageLeaderData()` and `getConstituencyChiefData()` check the role and return empty data otherwise; `getUnsettledCounts()` is now protected. |
| F2 | Chief ward status depends only on `is_chief_ward_campaigner`. Form default for `can_manage_ward_villages` is now off, with a new migration that changes the column default. |

## Before and after you apply it
1. **Set your Aspirant account.** Only `team_role` = `aspirant` (or role `leader`/`admin`) now has aspirant powers. Check your candidate's account: if `team_role` is empty, set it to `aspirant` in the database before deploying, or that account will lose those powers.
2. **Run the migration** (`php artisan migrate`) on a backup first. It changes one column default only; it does not alter existing profile rows. Review existing profiles that have "Can record village names" on and decide which should be chief campaigners (F2).
3. **Run the whole test suite** (`php artisan test`). Some existing tests may assume the old behaviour (for example that a PA or chief campaigner counts as an aspirant). `tests/Feature/FieldCampaignerTerritoryAndContactsTest.php:170-173` should now pass. New tests are in `tests/Feature/AccessControlPatchTest.php`.
4. Not covered here: B7, B10 to B13, P1, P2, and delete rules for resources that never had a `canDelete()` (wards, sectors, posts, projects, speech briefs, glossary, election agent assignments). Those are later steps.
