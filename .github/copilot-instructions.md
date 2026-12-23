# Street A&R Mixshow: agent instructions

## Architecture and entry points
- Plain PHP/MySQL site with jQuery and inline JavaScript/CSS; there is no frontend build step. Many PHP includes output HTML, CSS and scripts, not just PHP functions.
- `new-new-one-page.php` composes public views from `php/pages/` and `php/structure/`; `php/structure/nav.php` switches pre-rendered `.page` elements and handles shared-post URLs. `one-page.php` and `new-one-page.php` are alternate shells using `php/pages/radio.php`; confirm the target shell before changing behavior.
- `gas.php` is an admin shell, including content management views from `php/gas/` and a test instance of `php/pages/radio-new.php`. `admin.php`, `new-admin.php`, and `old-site/` contain other/older implementations; do not assume they are interchangeable.
- `php/structure/databasetables.php` connects with mysqli to the existing `mixshow` database and runs `CREATE TABLE IF NOT EXISTS`; most loaders and endpoints open their own PDO connections. Table creation is not a migration for existing tables.

## Data flow and integration contracts
- `php/pages/radio-new.php` contains the newer player's state and logic inline, including playback lists and timestamps. Its included `php/functions/radio-load*.php` loaders emit JavaScript globals such as `episodes`, `playlist`, and `timestamps`; inspect each loader's mapped fields before changing the player.
- YouTube differs: `php/structure/youtube-player-new.php` loads the iframe API and fetches `php/functions/radio-loadvideos.php` asynchronously. Do not assume `videos` is populated on document ready; account for both the AJAX response and YouTube API readiness.
- Script/include order matters: load jQuery and emitted globals before consumers; public and admin shells both include the radio fragment. When changing a data shape, update the relevant loader, all consumers, and any affected admin views together.
- Media rows have both numeric `id` and `postid`: `postid` links media to posts, comments, favorites, shares, and timestamps; `position` controls list ordering and `cataloged` marks archived content. Do not substitute one identifier for another.
- `php/structure/comments.php` implements the comment UI and per-post cache; it calls `php/functions/comments-load.php` and related comment endpoints. Login state comes from `$_SESSION['profile']` in `php/structure/user-modals.php`, which emits `loggedIn`, `userProfile`, and `itpaa`; `php/functions/user-login.php` populates that session.
- Admin content views and handlers are paired, e.g. `php/gas/gas-youtube.php` posts to `php/gas/gas-youtube-functions.php`; Sortable sends `{table, order}` JSON to `php/functions/radio-reorder.php`. Check each endpoint's actual request and response format: some return JSON while loaders emit scripts.
- External browser dependencies are CDN-loaded, including jQuery, Dropzone, SortableJS, CropperJS and the YouTube iframe API. Preserve the relevant shell's loading order and compatibility when modifying a fragment.

## Local workflow and safety
- Start MySQL and create the `mixshow` database first; configure the existing connection settings for the local server. From the repository root run `php -S localhost:8000`, then open `/new-new-one-page.php` or the specific shell under test; use `/gas.php` for admin flows.
- No project test runner or build configuration is present. Use `php -l path/to/file.php` for PHP syntax checks; with a populated database, manually exercise playback, navigation, login, comments, and the affected admin operation. Check browser console/network and PHP output for failures.
- Empty data can expose existing loader edge cases: `radio-loadvideos.php` returns a script instead of JSON for an empty result, and some included loaders call `exit`, ending the containing page. Check empty and populated datasets when touching these paths.
- Database credentials and other secrets are hardcoded in multiple PHP files. Do not add or reproduce credentials in new code or documentation; before committing or pushing publicly, ask the owner about moving/removing them.
