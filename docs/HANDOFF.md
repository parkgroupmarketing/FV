# Featured Voices - Local Build Handoff

## Theme status (as of the v2 frontend redesign)

The public theme was rebuilt from scratch as **`featured-voices-experience`**
(the active theme) per the v2 art-direction brief. The original first-pass
theme is preserved, deactivated, as **`featured-voices-legacy`** for
reference/backup only - do not activate it in production.

`featured-voices-core` (the plugin - data model, submissions, AI pipeline,
approval workflow, REST API) was **not** rearchitected; it received only two
small, additive endpoints/params (documented in section 8 below) so the new
frontend could preview not-yet-published seed content in Development Mode.
The hard publishing rule (only Approve & Publish makes anything public) is
unchanged.

Build order agreed with the client: **Home, People, and an individual
Profile page were redesigned and approved first.** Companies, Get Featured
and Update Profile still use the previous (`featured-voices-legacy`) visual
treatment for now - their pages still work (same AJAX backend), they just
haven't been through the new visual pass yet. See section 9 below.


Status: **local development build**, not deployed to production. Production
DNS must not be pointed at this build until the full
submit -> AI -> approval -> publish workflow has been tested end to end
(it has been, locally - see "What has been tested" below).

## 1. Local URLs

| | |
|---|---|
| Public site | `http://localhost:8080/` |
| Admin (Featured Voices Control Room) | `http://localhost:8080/wp-admin/admin.php?page=featured-voices` |
| WordPress login | `http://localhost:8080/wp-login.php` |

## 2. Development credentials

```
Admin username: admin
Admin password: FV-Dev-2026!ChangeMe
Admin email:    admin@featuredvoices.local
```

This is a **development-only seed account**. `featured-voices-core` also
creates it automatically on activation (`FV_Schema::maybe_create_dev_admin()`)
whenever the site's `WP_ENVIRONMENT_TYPE` is not `production`, and flags the
account with `fv_force_password_change` user meta so the admin dashboard
shows a persistent reminder banner. **Do not deploy this password to
production.** Before going live: change the password (or delete this account
and create a real one), and set real credentials via environment/secure
setup as required by section 10 of the spec.

No production credentials are hardcoded anywhere in the codebase.

## 3. How the local build is put together

* WordPress core lives in `./wordpress/` (downloaded by `bin/setup.sh`,
  **not committed to git** - see `.gitignore`).
* The actual product code lives in this repo, at:
  * `wp-content/plugins/featured-voices-core/` - all data models, the AI
    pipeline, submission/approval workflow, REST API and the Admin Control
    Room.
  * `wp-content/themes/featured-voices/` - the public-facing theme (no
    Elementor/Divi/WPBakery/page builder - plain PHP templates + vanilla JS
    + hand-written CSS).
* `wordpress/wp-config.php` points `WP_CONTENT_DIR`/`WP_CONTENT_URL` at this
  repo's `wp-content/` directory, so WordPress core and the custom code stay
  in separate, independently-versioned locations.
* Run `bash bin/setup.sh` to reproduce the entire local build from scratch
  (downloads WP core, creates the DB, installs WordPress, activates the
  plugin/theme, imports the seed content). It is idempotent.
* `.cursor/environment.json` includes a `start` hook that (re)starts MariaDB
  and Apache on every Cloud Agent boot/resume. This container has no
  systemd/persistent init managing those services, so if the VM is ever
  restarted without this hook, both services stay down until something
  restarts them - if the local site ever looks unstyled/broken (e.g. a
  giant unstyled logo mark instead of the normal layout), that almost
  always means Apache/MariaDB simply aren't running; run
  `sudo service mariadb start && sudo service apache2 start` to recover.
* For local serving, **use Apache with mod_php + mod_rewrite** (or PHP-FPM),
  not `wp server` (the PHP built-in server processes one request at a time
  and real browsers loading many CSS/JS files in parallel will see
  intermittent failures). A minimal vhost:

  ```apache
  <VirtualHost *:8080>
      DocumentRoot /path/to/repo/wordpress
      Alias /wp-content /path/to/repo/wp-content
      <Directory /path/to/repo/wordpress>
          AllowOverride All
          Require all granted
      </Directory>
      <Directory /path/to/repo/wp-content>
          AllowOverride All
          Require all granted
      </Directory>
  </VirtualHost>
  ```

  A `.htaccess` with the standard WordPress pretty-permalink rules is
  required inside `wordpress/` (generate with `wp rewrite flush --hard` on a
  host where WP-CLI can detect Apache, or copy the standard WP rewrite block).

* **Namecheap deployment note:** typical shared hosting expects `wp-content`
  to live *inside* the WordPress install directory, not as a sibling. When
  deploying, either (a) copy this repo's `wp-content/` into the WordPress
  install's `wp-content/` (simplest, standard layout), or (b) keep them
  separate and add the equivalent of the `Alias` directive above if your
  host's control panel allows custom Apache config. Do not point the
  production domain at Namecheap until Phase 9 QA is complete, per the
  spec's deployment strategy.

## 4. Modules implemented

* **Data model**: Person, Company, Article/Story, Submission, Profile
  Update Request custom post types; `fv_person_category`, `fv_expertise`,
  `fv_market`, `fv_company_type` taxonomies; a dedicated `wp_fv_audit_log`
  table. All relationships are queried live (company <-> people <-> articles)
  - no duplicate admin data entry.
* **Get Featured**: full 7-step AJAX form (Identity, Journey, Achievements,
  Philosophy, Media, Expertise, Declaration), client-side + best-effort
  server-side autosave, per-file upload validation (type/MIME/size/
  dimensions, safe renaming), inline validation, reference number on
  success.
* **Update Profile**: AJAX change-request form resolving the existing
  profile from its public URL, never editing the live record directly.
* **AI profiling engine**: pluggable provider architecture
  (`FV_AI_Provider_Interface`). Ships with a fully offline, zero-API-key
  "rules engine" provider (`FV_AI_Provider_Mock`) that assembles every
  output field (summary, bio, article, hook, 10 headline options +
  recommendation, timeline, achievements, quotes, philosophy, personal
  note, social captions, SEO/OG) exclusively from the submitter's own
  answers - it is structurally incapable of inventing figures, employers,
  dates or awards. An optional `FV_AI_Provider_OpenAI` provider can be
  turned on from Admin > Settings once a server-side API key is configured;
  any provider failure automatically falls back to the offline engine so AI
  outages never block manual operation. Editorial prompts are stored in
  `wp_options` and editable from Admin > Settings without code changes.
* **Quality control**: completeness score, editorial strength
  (strong/medium/weak), verification risk (low/medium/high, driven by
  numeric claims without a supplied evidence URL), missing-item list, and a
  duplicate-person/company check surfaced before publishing.
* **Final Approval**: one screen per submission showing the entire package
  (portrait, identity, headline + alternatives, summary, full article,
  achievements, timeline, quotes, SEO, social captions, QC flags). Actions:
  Preview/Edit, Request AI Revision, Approve, Approve & Publish, Schedule,
  Reject. **Approve & Publish is the only path that can make content public**
  - it creates/updates the Person and Company records, publishes the
  Article, assigns taxonomies, sets homepage-eligibility, writes SEO/OG
  metadata, marks the social package "ready for distribution," and writes
  an audit-log entry with approver/timestamp/version.
* **Admin Control Room**: Dashboard, Submissions, Final Approval, People,
  Companies, Articles/Stories, Profile Updates, Media (native WP Media
  Library), AI Processing, Automation (seed import trigger), Audit Log,
  Settings (AI provider + prompts). Every AI-generated field is manually
  editable via meta boxes on the native Person/Company/Article edit screens,
  and the system is fully operable with AI effectively "disabled" (the
  offline engine).
* **People / Companies discovery**: instant AJAX/fetch filtering (category,
  company, expertise, verification status for People; type for Companies),
  debounced search with client-side caching, server-side pagination, and
  filter state kept in the URL query string for shareable links and working
  back/forward navigation. No full page reloads, no full-page spinner.
* **Homepage live filtration engine**: a `requestAnimationFrame`-driven,
  DOM-node-recycling animation (16 stream nodes + 3-6 output slots depending
  on viewport) with controlled randomized timings, a breathing/pulsing
  central screening node using the Featured Voices bookmark mark (never
  "FV" letters), and blue-check "graduation" into the output slots. Pauses
  automatically when the tab is hidden, respects
  `prefers-reduced-motion`, and is driven by real published, homepage-
  eligible profiles via `/wp-json/fv/v1/hero-pool` (falling back to a
  generated dummy pool only while the directory is empty).
* **Sound**: a single reusable `FVAudioManager` (Web Audio API). Ambient
  bed + VFX (enter/approach/screening/verified/exit/filter-change) are
  synthesized in-browser (oscillators + filtered noise) rather than shipped
  as audio files, so there is zero extra network weight. It attempts to
  initialize on load and silently resumes on first gesture with no visible
  control or permission prompt; the site is fully usable with sound blocked
  or absent.
* **SEO**: per-record title/description/canonical/OG tags, Person /
  Organization / Article JSON-LD, and an `/fv-sitemap.xml` covering all
  published People, Companies and Articles.
* **Security**: capability-gated admin actions (`fv_final_approve`,
  `fv_manage_ai_settings`, etc.), WP REST nonces on every public mutation,
  recursive input sanitization, upload validation (type/MIME/size/
  dimensions + safe renaming), per-route rate limiting on the public
  submission endpoints, and an append-only audit log for creation, AI
  generation, approval, update and publish events.
* **Seed content**: all 11 profiles from the Featured Voices Profile &
  Article Master (Jodi Thompson, Muhammad Ather Khawaja, Faiz Riza, Khaldoun
  A. Shindi, Tahir Majithia, Farhan Ali, Fabio Lombardi, Vinay Patel, Mariam
  Mansi, Omar Hegab, Arash Zad) are imported by `wp fv seed` as
  `needs_review` Submissions carrying the approved headlines, quotes and
  article drafts verbatim (see
  `wp-content/plugins/featured-voices-core/includes/data/seed-profiles.php`)
  - nothing is invented, and nothing publishes until an admin runs it
  through Final Approval.

## 5. Modules intentionally simplified / remaining for a production pass

* **AI provider**: only a rules-based offline engine and an optional OpenAI
  HTTP integration are implemented. No AI credentials were available in
  this environment, so live-LLM output could not be exercised end to end;
  the offline engine is a safe, fully functional default rather than a
  placeholder, but a real deployment should evaluate whether the OpenAI (or
  another) integration meets the desired editorial voice before enabling it.
* **Company de-duplication** on Approve & Publish is exact-title match; a
  production pass may want fuzzy matching similar to the person duplicate
  check.
* **Scheduling** uses WP-Cron (`wp_schedule_single_event`), which depends on
  site traffic to fire on schedule unless a real system cron hits
  `wp-cron.php` - standard WordPress caveat, worth wiring a server cron on
  Namecheap.
* **Secondary People filters** for years-of-experience/seniority ranges are
  not implemented as dedicated range sliders (the underlying data - free
  text experience labels - would need to be normalized into structured
  numeric fields first); category, company, expertise and verification
  status filters are fully implemented.
* **PJAX-style full-page transitions** between distinct WordPress page
  loads (e.g. People -> a person's page) are standard link navigations
  rather than a Barba.js-style partial-navigation layer; audio state is
  preserved by the AudioManager only within a given page's own JS runtime,
  not across a full document navigation (a follow-up could add a
  lightweight PJAX layer if that continuity is a priority - the current
  build meets the actual acceptance test list without it).
* **Automated tests** (unit/integration) are not included; this build was
  validated through live manual/browser end-to-end testing (see below), not
  an automated suite.
* Real portrait imagery: seed profiles carry no portraits (none were
  supplied in the source document), so their cards render an empty
  portrait placeholder and are excluded from the homepage hero pool by
  default until an admin uploads real images and marks them homepage-
  eligible.

## 6. What has been tested (this build)

* WordPress + plugin + theme boot cleanly with no PHP notices/warnings/
  fatals in `wp-content/debug.log` across every flow below.
* Homepage renders the continuous filtration animation (verified visually
  in a real browser): incoming faded nodes moving toward the central
  bookmark-mark screening node with pulsing rings, and full-color verified
  cards appearing in the output slots on the right, on the warm ivory/
  charcoal/red palette (no purple/neon/cyberpunk look).
* People and Companies pages: filter bar renders, tag/category filtering
  updates the grid via `fetch` with no full-page reload, verified in a real
  browser.
* Person detail pages render portrait area, name/title/company, headline,
  profile summary, long-form story, quotes, career timeline and
  achievements.
* Get Featured form: confirmed as an actual step-by-step wizard (only the
  active step's DOM node is visible, `Continue` advances state, progress
  bar segments update) - a full submission was completed end to end.
* Full pipeline test performed live: submitted a new profile through
  `/get-featured/` -> AI engine produced a Draft package (completeness
  score, editorial strength, verification risk all populated) -> reviewed
  in Featured Voices > Final Approval -> **Approve & Publish** -> profile
  immediately live and publicly viewable at its `/people/<slug>/` URL with
  all submitted content correctly rendered.
* All custom Admin Control Room pages (Dashboard, Submissions, Profile
  Updates, AI Processing, Automation, Audit Log, Settings) and the native
  People/Companies/Articles edit screens (including the custom "Featured
  Voices Profile Details" meta box) load without errors.
* Mobile layout (~390px width) checked for the homepage, People page and
  the header's hamburger navigation - all functional, no overlapping/
  broken layout observed.
* `fv-sitemap.xml` returns valid XML listing every published Person,
  Company and Article URL.

## 7. Testing instructions for a reviewer

1. `bash bin/setup.sh` (see requirements at the top of that script), then
   serve `./wordpress` via Apache as described in section 3 above.
2. Visit `/` and confirm the homepage animation runs continuously.
3. Visit `/people/` and `/companies/`, try the filters and search.
4. Visit `/get-featured/`, complete the multi-step form with test data, and
   submit. Note the reference number shown.
5. Log into `/wp-admin/` with the credentials above, open **Featured
   Voices > Submissions** to find your test entry, then **Featured Voices >
   Final Approval** to review the AI-generated package and click **Approve
   & Publish**.
6. Confirm the new profile is live at `/people/<slug>/` and appears in the
   `/people/` filtered results.
7. Visit `/update-profile/`, submit a change request against an existing
   profile URL (e.g. `/people/farhan-ali/`), then approve it from **Featured
   Voices > Profile Updates** and confirm the live profile updates.
8. Run `wp fv seed` (or click "Run seed import" under **Featured Voices >
   Automation**) to (re-)import the Profile & Article Master content as
   Draft submissions for review.

## 8. Frontend v2: Development Mode preview endpoints (additive backend change)

To let the new frontend be art-directed against real-looking content before
anything is formally Approved & Published, two existing endpoints gained an
optional `?preview=1` parameter, implemented in the new
`FV_Dev_Preview` class (`includes/class-fv-dev-preview.php`):

* `GET /wp-json/fv/v1/hero-pool?preview=1`
* `GET /wp-json/fv/v1/people?preview=1`

When `preview=1` is passed **and** the site is not flagged
`WP_ENVIRONMENT_TYPE=production`, these endpoints supplement the normal
published results with read-only, clearly-flagged (`"preview": true`)
projections of `fv_submission` records that are not yet published (e.g. the
seeded Profile & Article Master content awaiting Final Approval). This is
purely additive:

* It never changes a Submission's status or touches the publish pipeline.
* Without the query param (i.e. everything a normal visitor loads), behavior
  is byte-for-byte identical to before.
* On a production environment it is a no-op regardless of the query param.

The theme only sends `preview=1` when `FVX.devMode` is true, which itself
only turns on when the environment isn't production **and** the page was
loaded with `?fv_preview=1` (see `fvx_is_dev_mode()` in
`featured-voices-experience/functions.php`) - so preview content never
appears by default even in development.

## 9. Frontend v2: what's redesigned vs. still pending

| Screen | Status |
|---|---|
| Homepage | Rebuilt - live screening engine (see section 10) |
| People directory | Rebuilt - editorial intelligence interface |
| Person profile | Rebuilt - premium interactive editorial page |
| Companies directory/detail | **Not yet redesigned** - serving `featured-voices-legacy` markup/CSS under the new theme's header/footer, per the agreed build order |
| Get Featured | **Not yet redesigned** - same legacy treatment; backend workflow unchanged |
| Update Profile | **Not yet redesigned** - same legacy treatment; backend workflow unchanged |
| Article/story detail | **Not yet redesigned** - same legacy treatment |

These "not yet redesigned" templates were intentionally copied byte-for-byte
from `featured-voices-legacy` into `featured-voices-experience` (see
`page-get-featured.php`, `page-update-profile.php`, `archive-fv_company.php`,
`single-fv_company.php`, `single-fv_article.php`,
`template-parts/card-company.php`) so every route keeps working end to end
while only Home/People/Profile get the new visual treatment. Their legacy
CSS/JS is loaded directly from the `featured-voices-legacy` theme folder by
`fvx_enqueue_legacy_carryover_assets()` in `functions.php` - remove that
bridge once those routes get their own redesign pass.

## 10. Frontend v2: the homepage screening engine, in brief

* Real choreography via GSAP (`assets/js/hero-experience.js`): each incoming
  "signal" node follows an individually-timed, multi-waypoint curve toward
  the central bookmark mark (no CSS-orbit, no MotionPath/Bezier plugin
  dependency - hand-chained eased tweens). ~16 recycled DOM nodes on
  desktop, ~9 on mobile, fewer with `prefers-reduced-motion`.
* A random ~24% of arriving signals "graduate": the core plays a scan/pulse
  animation (`profileScreen`), a verification chime plays, and the profile
  fills one of 3-5 output slots (`profileVerify`), which have independent
  dwell timers so they don't read as a static permanent row.
* Output data comes from the existing `/fv/v1/hero-pool` endpoint (real
  published, homepage-eligible profiles) with `?preview=1` support (see
  section 8) and a last-resort hardcoded fallback list of real, already-
  published Featured Voices names (never generic placeholder names) if the
  REST call fails outright.
* Placeholder "portraits" (`fvx_placeholder_portrait_uri()` in
  `inc/template-helpers.php`, mirrored in JS) are generated SVG bust
  silhouettes on a warm tonal gradient - never flat grey circles - and are
  automatically replaced once a real portrait is uploaded via
  `set_post_thumbnail()`.
* Sound (`assets/js/audio-experience.js`) is entirely synthesized (no audio
  files): a very low-volume ambient pad plus short accent sounds for
  incoming/approach/screening/verified/selected/filter events. No visible
  control; arms on page load and activates silently on first interaction.
* Mobile reflows the same engine top-to-bottom (signals enter from the top,
  converge toward a point ~1/3 down the screen, output cards appear in a
  horizontally-scrollable row near the bottom) rather than shrinking the
  desktop layout.

### Known non-blocking notes for this pass

* The official Featured Voices logo binary asset was not available in this
  environment; `inc/logo.php` builds a faithful HTML/CSS+SVG reconstruction
  of the lockup instead. Drop real exported files into
  `featured-voices-experience/assets/images/` as `logo-mark.svg`,
  `logo-lockup-light.svg`, `logo-lockup-dark.svg` and they will be used
  automatically (see the comment at the top of `inc/logo.php`).
* `esc_url()` strips `data:` URIs by default (not on WordPress' allowed
  protocol list) - this silently blanked every placeholder portrait until
  fixed. Any future template printing a portrait `src` must use the new
  `fvx_portrait_src()` helper (`inc/template-helpers.php`), not `esc_url()`
  directly, since portraits can be either a real uploaded URL or a
  generated `data:image/svg+xml;base64,...` placeholder.
