# campaign-hub: step 5 (privacy)

Not applied to your project and not run. All changed PHP files pass a syntax check. `privacy-fixes.patch` applies cleanly **after** the access-control and vote-tally patches (`patch -p1 < privacy-fixes.patch` from the project root).

| Finding | Change |
|---|---|
| K2 | `LlmClient::sanitizeText()` now removes emails and any run of 7 or more digits (phone and ID formats such as `+254-712-345-678`, `0712.345.678`, `712345678`). The speech generator now also cleans and shortens the custom topic, cluster, sentiment, message and target group. The prompt no longer says "anonymized", because names can still get through; it tells the AI not to repeat names. |
| W5 | New citizen views no longer pre-fill the staff member's name and phone. Consent defaults to off, and saving a name or phone requires consent to be ticked. |
| Q1 | New route `/tally-forms/{tally}` (`TallyFormController`) serves Form 34A / 38A scans only to signed-in, active users who may see that tally. The vote tally table and the breakdown page link to it instead of public storage. |
| X1 | Image uploads in posts, projects, sectors, meetings and tally forms accept only JPEG, PNG and WebP. New `public/uploads/.htaccess` blocks PHP, HTML, SVG and JavaScript files there (Apache). |

## Before and after you apply it
- **Still not solved (K2):** people's names can still reach the AI service. Consider having a person pick which issues go into a speech, and check the provider's data terms and your privacy notice (M1).
- **Q1:** this assumes scans are stored on the default private disk. If your server's `.env` sets `FILESYSTEM_DISK=public`, existing scans may already be reachable by direct link; set it to `local` and move `storage/app/public/tally-forms` to `storage/app/private/tally-forms` (or the folder your local disk uses).
- **X1:** SVG files already uploaded will stop displaying. Replace them with PNG or WebP. If you use nginx, add an equivalent rule, since `.htaccess` only works on Apache.
- The existing test that expected the staff name pre-filled (`FilamentResourceUiFlowsTest.php:162`) is updated to match.
- Run the tests. New ones are in `tests/Feature/PrivacyPatchTest.php`.
