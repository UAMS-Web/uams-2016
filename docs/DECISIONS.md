<!-- cspell:ignore cuztom googleapps mediacredit -->
# Decision log

The canonical record of why the project is the way it is: the reasoning and the rejected alternatives behind decisions that have closed. It guards against silently reopening a settled decision.

**Consult it before acting.** Before proposing a change, reopening a question or picking an approach, check here first. The path under consideration may already be a decided-and-recorded one, or an explicitly rejected one. If it is, follow the record, or make the case to revisit it.

**When a decision closes, record the verdict in both places.** Capture the what, the why and the rejected alternatives here (the cross-ticket index) and in the GitHub issue's `## Decision` section (the per-ticket record), keeping the two consistent. Put the full reasoning in the relevant `docs/` companion when the decision touches a documented area. The issue tracker stays the system of record for a single ticket's status.

## How to add an entry

Entries run oldest first, one per closed decision, so a new entry is appended to the end of the file. Keep it terse; the companion or the issue carries the depth.

Every entry heading is `## YYYY-MM-DD`, a space, and a short title. Leave exactly one blank line above each heading. The check (`decision-log` skill) fails on a heading dated earlier than the one before it, and on a heading that sits directly under the previous line.

```markdown
## YYYY-MM-DD <short decision title> (<#issue or area>)

**Decision.** <what was decided, in a sentence or two>

**Why.** <the reasoning that settled it>

**Rejected.** <the alternatives considered, and why each lost>

**Companion.** <link to the docs/ companion or the GitHub issue holding the full reasoning>
```

---

## 2026-11-24 Five theme behaviors that disagreed with their names (#192)

**Decision.** `[iframe]` refuses a source with no host; the unloaded "Documentation and FAQs" dashboard widget is deleted; `[button]` drops the `go` type; the UAMS Intro Text widget description is corrected and the block stays as it is; `[googleapps]` drops its `domain` attribute.

**Why.** Each behavior contradicted its own name or description, and in two cases (`domain`, an iframe source with no host) the mismatch let an editor value influence the iframe host.

**Rejected.** Allowing iframe sources with no host, or limiting them to same-site paths; loading the widget with rewritten content; styling `.btn-go`; italicizing the intro (it would change every live block and `.lead`); using `domain` in the host (it needs its own host allow-list).

**Companion.** #192 holds the full reasoning; the builds are #199, #200, #201, #202 and #203.

## 2026-12-08 Widget Visibility under the block widget editor (#219)

**Decision.** The theme opts out of the block widget editor (`use_widgets_block_editor` returns `false`), so the Visibility control works on every site that runs the theme and the 23 saved rules stay editable.

**Why.** The control is registered only when `is_admin()` is true, and the block widget editor renders a widget form through a REST request, so the control never appears there. On the 11 theme sites, 23 widgets carry a rule (4 sites) and all 11 use the block widget editor.

**Rejected.** Rebuilding the control for the block widget editor (new JavaScript, storage and a migration of the 23 rules, for 4 sites' use); leaving it unavailable (saved rules could no longer be edited).

**Companion.** #219 holds the measurements and the comparison; the build is #224.

## 2026-12-08 Media credit for block-editor images (#220)

**Decision.** A render-time filter adds the media credit to a block image that has neither a caption nor a `[mediacredit]` wrapper.

**Why.** The existing credit paths act only on the classic editor and on `[caption]` shortcodes. Of 1,140 credited images in published content on the 11 theme sites, 1,090 sit under `[caption]`, 49 under a wrapper, 1 is bare and 0 sit under a block caption, so the filter changes no saved content and covers block-editor posts from now on.

**Rejected.** Inserting the credit into the caption at insert time (it bakes the credit into saved content); accepting manual credits (a missing credit fails silently).

**Companion.** #220 holds the measurements and the comparison; the build is #225.

## 2026-12-17 Vendored libraries under the WordPress security sniffs (#255)

**Decision.** Cuztom (`setup/cuztom/`) stays inside the `phpcs` paths, and its findings are fixed or annotated. TGM Plugin Activation (`setup/class-tgm-plugin-activation.php`) and ACF Pro (`_includes/acf-pro/`) are excluded, each with its reason stated beside the exclusion. Whether to update or unbundle ACF Pro `5.9.9` is a separate question with its own ticket.

**Why.** The theme changed all 38 of Cuztom's PHP files for PHP 8 (`88f4800`), so it is theme code and no upstream release will fix it. TGM Plugin Activation is identical to the upstream `2.6.1` release, the latest, so an edit here would only create a fork to maintain. ACF Pro is replaced as a whole when it is updated, so an edit here would be lost at the next update.

**Rejected.** Keeping all three inside (530 more findings to fix or annotate, in code maintained elsewhere); excluding all three (Cuztom's 59 errors, in code the theme maintains, would go unreported).

**Companion.** #255 holds the decision and the measurements behind it are on #248. The builds are #257 (Cuztom) and #256 (the ruleset and its exclusions); the ACF Pro question is #258.

## 2026-12-25 Stop bundling ACF Pro (#258)

**Decision.** The theme stops shipping `_includes/acf-pro/` and loads ACF only from an active plugin. On a site with no ACF plugin active the theme shows an administrator notice naming what is missing, instead of failing silently. ACF Pro is installed as a plugin on every site that runs the theme before the theme change merges.

**Why.** The plugin updates through ACF's own updater, which the 2021 bundled copy (`5.9.9`) never did. The 146 third-party files leave the public repository, which also ends the redistribution question. The theme registers two `repeater` fields, a type only ACF Pro has, so the free plugin is not a substitute. On the 2026-12-25 reading, 11 of 292 read sites run the theme, all on the bundled copy and none with an ACF plugin active.

**Rejected.** Updating the bundled copy (keeps the maintenance burden and the redistribution question); keeping `5.9.9` (stale and unpatched).

**Residual.** Six accounts, must-use plugins and ACF loaded through another theme were not read, so the site count may rise. ACF Pro license keys are a purchase and credential matter for the repository owner.

**Companion.** #258 holds the decision and the measurements. The builds are #265 (this repository: remove the bundle, add the notice, update the `Shortcodes` wiki page) and UAMS-Web/uams-operations#360 (install the plugin on each site first; no `uams-2016` wiki page changes).
