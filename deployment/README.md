# Upload and PHP deployment hardening

These are repository changes and examples, **not an activated deployment**.
The repository is plain PHP, with a documented `php -S` local workflow and no
identified production web server configuration. Confirm the real server, PHP
SAPI, document root, URL prefix, aliases, filesystem paths and existing rules
before adapting these examples. Do not publish this deployment directory;
keep server configuration and logs outside the document root.

Database and mail credentials remain in source. See
`deployment/credential-rotation.md` for the required migration and provider-side
rotation; these examples do not rotate credentials or load environment secrets.

## Inventory and scope

The current media manager writes under `php/uploads/`; submissions use
`submissions_files/`. Profile handlers use the relative path
`images/profilepictures/`: depending on the script and working directory this
can resolve under the site root or `php/functions/`. Legacy profile handlers
may resolve it under `old-site/` or `old-site/php/`. Legacy media paths include
`episodes/` and `songs/weeklyplaylist/`. Verify actual working directories,
database paths and web-server mappings, including symlinks, in the deployment;
these lists cannot discover custom or historical locations. Repeat the policy
for every externally reachable upload location, including aliases and alternate
virtual hosts. Move private submissions outside the document root or authorize
downloads if confidentiality is required: these examples do **not** make them
private.

The legacy admin services also contain a rename operation using `$uploadDir`
without a local assignment. Its effective destination depends on the including
scope and working directory and is not covered automatically. Audit or disable
that legacy operation and inventory any existing files it may have moved;
never assume these upload-tree rules protect files elsewhere in the site.

The policy permits only single-extension JPEG, PNG, GIF, WebP, MP3, WAV, M4A,
MP4, MOV, AAC, OGG and OGV files within non-hidden directory names. Existing
media with additional dots or other extensions will be denied until renamed or
explicitly and safely accounted for. It does not validate content or protect
uploads stored elsewhere. Keep application-level validation. Public media
should remain readable and support normal range requests, provided the server
serves it as a static file. Review MIME types and avoid active content such as
HTML or SVG in writable directories.

## Apache 2.4

The root `.htaccess` is a conditional fallback: it needs `mod_rewrite` and
`AllowOverride FileInfo` (or equivalent `AllowOverrideList` permission) at the
application root. It rejects non-media requests only in the listed URL trees;
it does not disable PHP or CGI handlers on its own. It has no effect on Nginx
or PHP's development server. Test configuration before enabling it: unsupported
directives or missing modules can produce HTTP 500 responses.

For a real security boundary, adapt `apache-upload-directories.conf.example`
in administrator-controlled Apache virtual-host/server configuration, not
writable upload directories.
For **each actual filesystem upload directory**, configure a matching
`<Directory "/absolute/path/to/upload-directory">` block with
`AllowOverride None`, `Options -ExecCGI -Indexes -Includes -MultiViews`, and
`SetHandler default-handler`. This prevents child `.htaccess` overrides and
forces static handling even for allowed filenames. Ensure the parent directory
and root `.htaccess` cannot be replaced by the web/PHP user; uploaded files and
subdirectories must not be able to modify server configuration. Disable other
script/handler mappings, content negotiation (`MultiViews`), rewrites, CGI,
SSI, and proxying for these trees, and confirm later `<FilesMatch>`,
`<Location>`, `Alias`, and handler rules cannot supersede the policy. A more
specific block for an upload tree can use `AllowOverride None` while the root
still permits its `.htaccess`. Alternatively enforce the URL allowlist in the
vhost itself and use `AllowOverride None` throughout. Account for all aliases
and physical paths, not just URLs. Do not use a blanket upload policy on the
whole document root: application PHP endpoints must continue to work.

## Nginx

Adapt `nginx-upload-locations.conf.example` into the actual `server` block; it
assumes a root-mounted site using `root`, not `alias`. Place both regex
locations before PHP and all other regex locations. Nginx selects `^~` prefix
locations before regexes; remove or adapt any that would bypass these rules.
Also audit exact locations, nested locations, rewrites, internal redirects,
error pages, aliases, symlinks, other servers and URL prefixes. Ensure allowed
media goes only to static serving, never FastCGI or another executor. Configure
the server's normal MIME types and leave range support enabled. Nginx ignores
`.htaccess`. Run `nginx -t`, reload only after review, then perform the checks
below against the real virtual host.

## PHP error handling

Merge `php-production.ini.example` into the **active production SAPI's**
configuration or use equivalent FPM pool `php_admin_flag` settings for
`display_errors`, `display_startup_errors` and `log_errors`. Configure a
protected error log separately. Apply settings before PHP starts; a runtime
`ini_set` cannot hide startup or parse errors that already occurred. Check the
actual FPM pool or Apache module, not only CLI `php --ini`; restart/reload the
appropriate PHP service after validation. Audit per-directory `.user.ini`,
pool and application overrides; use administrative settings where available to
prevent re-enabling display. Never expose a diagnostic `phpinfo()` endpoint.
The example does not change current deployment settings.

## Validation and limitations

Run `node --test tests/upload-server-config.test.js` for repository policy and,
where a compatible Apache is available, isolated local HTTP checks. These are
not proof of your deployed configuration. In staging, create administrator-
controlled harmless fixtures in **each actual mapped tree** and remove them
afterwards. Verify a normal image/audio file returns 200 with correct MIME and
an audio range request returns 206; a known application PHP endpoint outside
the trees still executes normally. Request `.php`, mixed-case `.pHp`, `.phtml`,
`.php.jpg`, `.jpg.php`, a dotfile, nested variants, and `/file.php/extra`:
each must return 403/404, never source or executed output. Check directory
listings are disabled. Verify an attempted uploaded child `.htaccess` cannot
change this behavior; never test this by placing dangerous files on production.
Test all public aliases and URL prefixes, not just the canonical path.

Verify effective startup/error settings through a protected administrative
channel for the running SAPI, and in staging cause a controlled startup or
parse failure: no diagnostics should reach the client, while the protected log
records the failure. A reverse proxy's own error pages/logging require separate
review. PHP's built-in `php -S` ignores Apache/Nginx rules and can execute PHP
under upload directories; use it only in a trusted local environment, never as
the production security boundary. These examples do not change a running server.