# campaign-hub: steps 3 and 4

Nothing was applied to your project and nothing was run. All changed PHP files pass a syntax check. `vote-tally-fixes.patch` applies cleanly **after** `access-control-fixes.patch` (from the project root: `patch -p1 < file.patch`).

## Step 3: package updates (K1, K3, K4)
I can't run these from here (Packagist is blocked), so these are the steps for your machine. Do them on a copy or a Git branch.

1. Use PHP 8.4.1 or later locally and on the server (`php -v`). In `composer.json` change `"php": "^8.3"` to `"php": "^8.4"` (K3).
2. Back up `composer.lock`, then run:
   `composer update "filament/*" "symfony/*" --with-all-dependencies`
3. Run `composer audit`. The goal is no Filament advisory (5.12.2 or later) and Symfony 8.1.12 or later.
4. Run `php artisan filament:upgrade`, then `npm run build`.
5. Run `php artisan test`, then open the admin panel and check login, a rich text editor, and one delete action.
6. Commit `composer.json` and `composer.lock` together.

## Step 4: vote tally fixes (V1 to V5, partly V6 and V8)
| Finding | Change |
|---|---|
| V1 | The report's totals, share, margin and standings and the dashboard widget now include competitors' votes from `other_aspirants`. |
| V2 | New migration adds `is_verified`. `is_verified`, `verified_by` and `verified_at` are now fillable and cast, so Verify and Unverify work. The entry forms can no longer set them. After this migration, the test checks that were skipped (N2) start running. |
| V3 | Create and edit refuse a second tally for the same station (code, or name and ward), level and candidate, with a message. This is an app check only. A database unique key isn't safe here because code and ward can be empty, and existing duplicates would need review first. |
| V4 | The edit page fills the competitor boxes from saved data, and saves them. Competitors no longer in the active list are kept. |
| V5 | A shared server-side step (`app/Support/PreparesTallyData.php`) is used on create and edit: it re-applies an agent's assigned location, ignores verification and author fields, and recalculates totals. |
| V6, V8 | The widget counts station-level rows only. The report's anomaly check now includes competitors' votes. The report page itself still mixes levels (V6) and groups stations by name (V7). |

## Before and after you apply it
- Run `php artisan migrate` on a backup first, then `php artisan test`. New tests: `tests/Feature/VoteTallyPatchTest.php`.
- Check existing tally data for duplicates and for rows where competitors' votes were entered in the wrong place.
- Not covered: V7, the rest of V6, V8's save-time validation, and Batch 2 potential bugs.
