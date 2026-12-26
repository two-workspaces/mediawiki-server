# Deploy and Host MediaWiki on Railway

[![Deploy on Railway](https://railway.com/button.svg)](https://railway.com/deploy/mediawiki-server?referralCode=sLjDXb&utm_medium=integration&utm_source=button&utm_campaign=mediawiki-server)

[MediaWiki](https://github.com/wikimedia/mediawiki) is the open-source wiki software that Wikipedia runs on. People write pages together in a visual editor or in wikitext, every change is kept and can be undone, and search, categories, templates and discussions come with it. This template runs the official image of the long-term support release, pinned to 1.47.1, with its own MariaDB.

## About Hosting MediaWiki

- **Private until you open it.** Only people with an account can read or edit, and only an administrator can create accounts. Set `PUBLIC_READ` to `true` and anyone can read. Editing always needs an account, which keeps out the spam that open wikis attract.
- **Nobody else can claim it.** The wiki is installed with your own generated password before the site opens, and MediaWiki's web installer is removed.
- **Files are private too.** Uploads live on a volume and are handed out by MediaWiki itself, which first checks who is asking.
- **The visual editor works from the start.** So do formulas, syntax highlighting, Lua modules, discussions, notifications and two-factor sign-in, all from the extensions MediaWiki ships with.
- **Upkeep runs by itself.** The job queue is worked off inside the service, and the database is updated when a new version is deployed.
- **A clear page instead of a crash loop.** If a variable is wrong, or MariaDB doesn't answer, the domain says what to fix.

## Common Use Cases

- A team's internal handbook, with a history of who changed what
- Documentation for a product or an open-source project that anyone can read
- A knowledge base for a club, a school, a research group or a game
- A shared notebook or glossary for a project that outlives its members

## Dependencies for MediaWiki Hosting

- MariaDB (included)

### Deployment Dependencies

- [MediaWiki on GitHub](https://github.com/wikimedia/mediawiki)
- [MediaWiki user guide](https://www.mediawiki.org/wiki/Help:Contents)
- [MediaWiki configuration settings](https://www.mediawiki.org/wiki/Manual:Configuration_settings)
- [Template source on GitHub](https://github.com/two-workspaces/mediawiki-server)

### Implementation Details

**Before the first deploy.** Choose `WIKI_LANGUAGE`: the names of the first page and of the namespaces depend on it. `WIKI_NAME` can change at any time.

**Sign in.** Open the MediaWiki service's domain and sign in as `Admin` with `ADMIN_PASSWORD` from the service's **Variables** tab. A password you change in the wiki stays changed. Giving `ADMIN_PASSWORD` a new value resets it, which also helps if you are locked out.

**Add people.** As an administrator, open **Special pages → Create account**. Without email set up, hand over the first password yourself.

**Your own settings.** Put lines for `LocalSettings.php` into the variable `EXTRA_LOCAL_SETTINGS`, for example `$wgLocaltimezone = "Europe/Paris";`. They are read last, so they can change anything the template sets. If MediaWiki can't start with them, the domain shows the error.

**More extensions.** MediaWiki's bundled ones are switched on, apart from a few for fighting spam on open wikis (AbuseFilter, CheckUser, ConfirmEdit, SpamBlacklist, TitleBlacklist) and PdfHandler. For another one, unpack its version for MediaWiki 1.47 into `/data/extensions` on the volume with [`railway ssh`](https://docs.railway.com/cli/ssh), add `wfLoadExtension( "Name" );` to `EXTRA_LOCAL_SETTINGS` and redeploy. Its tables are created on start. An extension is code that runs with full access to your wiki, so add only ones you trust.

**Uploads.** Images, PDF, office documents, audio and video of up to 100 MB each. Thumbnails are made for JPEG, PNG, GIF, WebP and SVG. A PNG larger than 12.5 megapixels gets no thumbnail.

**Email.** Notifications and password resets by email need an SMTP server: set the `SMTP_` variables. [Railway allows outbound SMTP on the Pro plan and up](https://docs.railway.com/networking/outbound-networking).

**Custom domain.** Add it to the MediaWiki service, then set `WIKI_URL` to it, such as `https://wiki.example.com`.

**Backups.** Use [volume backups](https://docs.railway.com/volumes/backups) on both services: pages are in MariaDB, uploaded files on the MediaWiki volume. Keep a copy of `SECRET_KEY` as well, because two-factor sign-in depends on it.

**Updates.** When a new version of this template is deployed, the database is updated on start and most people have to sign in again. Take a backup first.

**Memory.** Measured on Railway with a limit of 0.5 GB for each service, eight people editing, reading and searching without a pause, and photos of up to 48 megapixels uploaded meanwhile: each service used under 0.2 GB and no request failed. With 1 GB each the result was the same.

## Why Deploy MediaWiki on Railway?

Railway gives the wiki an HTTPS address, keeps MariaDB on a private network, and redeploys without losing your pages. There is no price per user: you pay for the memory and storage the two services use.

This is an independent community template. It is not affiliated with or endorsed by the Wikimedia Foundation, whose trademark the name MediaWiki is. The wrapper is MIT licensed; MediaWiki is licensed under the GPL 2.0 or later, and its source is in the links above.
