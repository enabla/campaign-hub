# campaign-hub: step 6 (broken screens)

Not applied to your project and not run. All changed PHP files pass a syntax check. `broken-screens-fixes.patch` applies cleanly **after** the access-control, vote-tally and privacy patches, in that order (`patch -p1 < file.patch` from the project root).

| Finding | Change |
|---|---|
| B7, P1, P2 | The campaign desk now reads issues from `citizen_views` (the table that exists) instead of `citizen_view_submissions`. Issues are limited to the user's own area by the same rule as the admin panel. Names and phone numbers are only sent to the page when the user may see contacts. Setting a flag checks the issue is inside the user's area. New migration `2026_12_07_000003` adds `triage_flag`, `flagged_by_user_id` and `flagged_at` to `citizen_views`. |
| W1 | New article page (`post-show.blade.php`): title, banner image or video, and all block types. Rich text is cleaned with Symfony's HTML sanitiser; only YouTube and Vimeo links become embeds. |
| W2 | The homepage hero uses the real slide methods and column names (`headline`, `subheadline`, `cta_primary_*`, `posterUrl()`). |
| F4 | The HQ dashboard has a new list of pending ward campaigner suggestions and social group leaders, with Confirm and Reject. Reject deletes the suggestion after a confirmation prompt. Chiefs still can't see the status of their own suggestions. |
| K6 | Creating a speech brief by hand now sets `created_by` on the server. |

## Before and after you apply it
- Run `php artisan migrate` on a backup first, then `php artisan test`. New tests: `tests/Feature/BrokenScreensPatchTest.php`.
- Old rows in `citizen_view_submissions`, if you ever used that table, are not copied across. It was never created by a migration, so there is probably nothing in it.
- Flags set before this change were never saved, so there is nothing to carry over.
- The campaign desk page still lets any signed-in user open it; users without a profile simply see no issues. Restricting the page itself is not part of this patch.
- Not covered: B10 to B13 (settings flag, role name mismatches, contact permission), P1's other branches, and showing the chief the status of their suggestions.
