# Featured Voices

Featured Voices is a curated Dubai real estate people intelligence and
editorial platform: a simple, cinematic public site backed by an advanced
AI-assisted profiling, review and publishing engine.

* **Public site**: a full-screen live "screening" homepage, instant
  AJAX People/Companies discovery, and AJAX Get Featured / Update Profile
  intake forms.
* **Backend**: WordPress as the CMS/admin/database foundation, plus two
  custom packages that hold all of the actual product logic:
  * `wp-content/plugins/featured-voices-core/` - data models, the AI
    profiling pipeline, submission/approval workflow, REST API and the
    Admin Control Room.
  * `wp-content/themes/featured-voices/` - the public-facing theme (no
    page builder).

## Quick start

```bash
bash bin/setup.sh
```

This downloads WordPress core (not committed to this repo), creates the
local database, installs WordPress, activates the plugin/theme, and imports
the Featured Voices Profile & Article Master seed content. See
[`docs/HANDOFF.md`](docs/HANDOFF.md) for local URLs, development
credentials, how to serve the site locally, the full list of implemented
modules, known limitations, and step-by-step testing instructions.

## Repository layout

```
bin/setup.sh                                Local environment bootstrap
docs/HANDOFF.md                             Full handoff documentation
wp-content/plugins/featured-voices-core/    Custom plugin (data + workflow + AI + REST + admin)
wp-content/themes/featured-voices/          Custom public theme
wordpress/                                  WordPress core (downloaded locally, gitignored)
```
