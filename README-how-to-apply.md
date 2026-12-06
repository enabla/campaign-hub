# How to apply the campaign-hub fixes (steps 2 to 6)

Use **one** of these two ways, not both. Work on your backed-up copy first.

## Way A (easiest, no tools): the overlay ZIP
1. Make sure your backup folder is the same project as the ZIP you sent me.
2. Unzip `campaign-hub-changed-files-overlay.zip`.
3. Copy the folders inside it (`app`, `database`, `resources`, `routes`, `tests`, `public`, `bootstrap`) into your project folder and choose "Replace" for files that already exist. It also adds new files.
4. Check that these new files now exist: `app/Support/EnforcesCanDelete.php`, `app/Support/PreparesTallyData.php`, `app/Http/Middleware/EnsureUserIsActive.php`, `app/Http/Controllers/TallyFormController.php`, `public/uploads/.htaccess` (a hidden file) and three migrations dated `2026_12_07`.

## Way B (if you use Git): the single patch
From the project folder: `git apply --check campaign-hub-all-fixes.patch`, then `git apply campaign-hub-all-fixes.patch`. If the check prints errors, stop and send them to me.

## After either way
1. Read the "fix notes" files, especially "Before and after you apply it".
2. Set your candidate's `team_role` to `aspirant` (step 2 note).
3. `php artisan migrate` (on the backup database first).
4. `php artisan test`, and send me any failures.
5. Update the packages as described in the notes for steps 3 and 4.
