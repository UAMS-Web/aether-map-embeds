# Decision log

The canonical record of **why** this repository is the way it is: the reasoning and the **rejected alternatives** behind decisions that have closed. It is the guard against silently relitigating a settled decision.

**Consult it before acting.** Before proposing a change, reopening a question, or picking an approach, check here first: the path under consideration may already be a decided-and-recorded one, or an explicitly rejected one. If it is, follow the record (or make the case to revisit it); do not quietly re-decide.

**When a seam closes, record the verdict in both places.** Capture the *what*, *why* and rejected alternatives **here** (the cross-ticket index) **and** in the GitHub issue's `## Decision` section (the per-ticket record), keeping the two in sync. This file does not replace the issue tracker, which stays the system of record for a single ticket's status.

See the [`design-decision-forks`](../.claude/rules/design-decision-forks.md) rule for how a fork is surfaced and driven to resolution before its verdict lands here.

## How to add an entry

Oldest first, one entry per closed decision, so **a new entry is appended to the end of the file**. Keep it terse; the issue carries the depth. Each entry is preceded by exactly one blank line, which `.claude/skills/decision-log/scripts/check-decision-log-order.mjs` enforces along with the date order. The file is marked `merge=union` in `.gitattributes`, so two branches that each append an entry merge without a conflict.

```markdown
## YYYY-MM-DD: <short decision title> (<#issue or area>)

**Decision.** <what was decided, in a sentence or two>

**Why.** <the reasoning that settled it>

**Rejected.** <the alternatives considered, and why each lost>

**Companion.** <link to the GitHub issue holding the full reasoning>
```

---

## 2026-10-14: Started from the add-on template (repository setup)

**Decision.** This repository started from `UAMS-Web/statamic-addon-template`. It starts with the template's copy of the synced files, which gets no updates until the repository is added to the sync in `UAMS-Web/uams-claude-skills`. It has no `LICENSE`, and `composer.json` has no `license` field.

**Why.** The template is itself a sync target (`UAMS-Web/uams-claude-skills#466`), so "Use this template" copies what its last sync left, and the first sync of the new repository brings those copies up to date. The license waits on the general decision from UAMS legal in `UAMS-Web/uams-statamic#261`.

**Rejected.** Copying a license from an existing add-on: legal has not decided which license applies.

**Companion.** `UAMS-Web/uams-statamic#261`.

## 2026-12-05: A template repository skips the wiki currency check (#134)

**Decision.** `publish-wiki.yml` runs `check-wiki-current.mjs` before publishing, except where `github.event.repository.is_template` is true.

**Why.** The template's `docs/wiki/` pages are skeletons that hold placeholder text on purpose, so the check would fail every publish there. A generated repository is not a template, so its copy of the workflow runs the check with no edit. If the field were ever absent from the event, the check would run, which fails the publish and leaves the wiki as it was.

**Rejected.** A condition on the repository name: a rename of the template's name through a generated repository's files could carry the skip into it. Filling in the skeletons so that they pass: the placeholder text is what an add-on replaces. Removing the step from the template's copy: the add-ons would not inherit it.

**Companion.** `UAMS-Web/statamic-addon-template#134`.

## 2026-12-14: The `statamic/cms` floor is `^6.43.2` (#197)

**Decision.** `composer.json` requires `statamic/cms` `^6.43.2`, as every repository of the organization does.

**Why.** `uams-web/patches-statamic-cms` pins an exact 6.43 release and the version in use is 6.43 or later. Under `^6.35`, only the `Compatibility (lowest statamic/cms)` job installed the older releases, resolving to the oldest one the constraint allowed; every other job and `composer.lock` ran 6.43.

**Rejected.** Keeping `^6.35`: it promised compatibility with 6.35 through 6.42, which only the lowest-version job installed and no site of the organization runs, while the patched and deployed releases are 6.43 or later.

**Companion.** `UAMS-Web/statamic-addon-template#197`.

## 2026-12-14: Pest also runs on Windows (#201)

**Decision.** The chain's `pest` job runs on `windows-latest` as well as `ubuntu-latest` (`windows-jobs: pest`). No job runs on macOS, and every other job stays on Linux. Add-ons already generated from the template keep their own workflow.

**Why.** Two failures of parallel Pest workers happen only on Windows (`UAMS-Web/aether-logo-list#89`, `UAMS-Web/aether-multisite-forms#126`), and Ubuntu cannot reproduce either.

**Rejected.** Linux only, which leaves both guards untested where they matter. Windows and macOS legs: no failure that only macOS shows is on record.

**Companion.** `UAMS-Web/statamic-addon-template#201`.

## 2026-12-23: Started from the add-on template at `1c96701` (#1)

**Decision.** This repository is the home of the map embeds that move here from `UAMS-Web/uams-statamic`: the viewer partial and script, the `maps.viewer` configuration group, the `static_map_url` tag, and the Map block and Bard set. It started from `UAMS-Web/statamic-addon-template` at `1c96701`, under the namespace `UAMSWeb\Aether\MapEmbeds` and the package name `uams-web/aether-map-embeds`, with no `LICENSE` yet. The template-only assertions in `tests/Unit/ReadmeTest.php` (the rename steps, the sync and settings sections, the namespace convention, and the in-page anchor check, which asserts nothing on a README with no in-page links) are removed with the template's README; the assertions that hold for any add-on stay.

**Why.** Every Aether add-on sits under `UAMSWeb\Aether\`, and the product needs no family level. The removed assertions pin text that only the template's README carries, and `UAMS-Web/aether-schema` made the same cut when it started from the template.

**Rejected.** Keeping the template's README text so its assertions pass: it describes the template, not this add-on. A family level such as `UAMSWeb\Aether\Maps\Embeds`: no second maps package exists to share it.

**Companion.** `UAMS-Web/aether-map-embeds#1`.

## 2026-12-23: The add-on is MIT licensed, ahead of UAMS legal's decision

**Decision.** `aether-map-embeds` is MIT licensed: a `LICENSE` file with the MIT text, copyright 2026 UAMS Web Services (the `authors` entry in `composer.json`), and `"license": "MIT"` in `composer.json`. The README's License section names it and links the file, and `tests/Unit/ReadmeTest.php` and `tests/Unit/SubmissionReadinessTest.php` pin both.

**Why.** Josh ruled on 2026-12-23 that the Aether add-ons are MIT licensed, and a public package needs a declared license. The file can change if UAMS legal decides otherwise in `UAMS-Web/uams-statamic#261`, which no longer gates this.

**Rejected.** Waiting for UAMS legal before declaring a license.

**Companion.** `UAMS-Web/aether-map-embeds#20`.

## 2026-12-23: Directions links are built by a tag and rewritten for the platform in the browser (#12)

**Decision.** The `directions_url` tag turns a stored coordinate into Google's universal directions URL, and a small module script shipped by the add-on rewrites marked links to `geo:` on Android and to Apple Maps on iOS. A caller uses the coordinate when there is one and keeps its address link otherwise. `aether-clinical`'s directions partial adopts the tag (`UAMS-Web/aether-clinical#303`). The script is a hand-written file published through the add-on's install tag, with no build step; the Leaflet viewer of #6 is the case that needs Vite.

**Why.** A server cannot know the device, and a choice made from the user agent would be cached for every visitor of a statically cached page; the universal URL works with no JavaScript, and the script adds the platform's own app where one is set. The coordinate is stored only for standalone locations, so dropping the address link would remove directions from every other location. The clinical partial reads clinical-only fields, so it stays in `aether-clinical`.

**Rejected.** The Google URL alone (no Android chooser, no Apple Maps); a server-side user-agent pick (wrong for a cached page); coordinates only, hiding the link otherwise; moving the clinical partial into this add-on.

**Companion.** `UAMS-Web/aether-map-embeds#12`.

## 2026-12-23: The viewer script and Leaflet ship as a prebuilt asset in the add-on (#6)

**Decision.** The interactive viewer is built by the add-on and its output committed: a script with Leaflet bundled in, and a stylesheet with Leaflet's styles, written under `resources/dist` by `npm run build` and published to the host by the add-on. The `partials/map` partial emits the script and stylesheet tags itself, so they reach a page only when the partial renders a map; a page without a map loads neither the script nor Leaflet, and the script stays out of every site bundle. Whoever changes the viewer's sources or the Leaflet version runs `npm run build` and commits the output in the same pull request; an npm bump that moves Leaflet is rebuilt and pushed to its branch before it merges. The `Built assets` job already gates this: it runs `npm run build` on a fresh checkout and fails when `resources/dist` differs from what is committed, so the viewer build is checked as long as it is part of `npm run build` and writes under `resources/dist`. That job is this repository's own, so no follow-up for the shared chain is needed.

**Why.** It works on any site with no host build change, matches how the other add-ons deliver their Control Panel assets, and keeps upkeep in one place (Josh, 2026-12-23). The viewer is a small progressive enhancement, so tying it to the partial keeps pages without a map free of it.

**Rejected.** Publishing the source for the host's Vite to import: every host must wire the import, and a published copy can drift. An npm package: a second distribution channel and registry to maintain. Leaving the build to the release instead of each pull request: a pull request could then merge with a stale build that the gate would only catch later. A host that already loads its own Leaflet carries a second copy on map pages; that cost is accepted.

**Companion.** `UAMS-Web/aether-map-embeds#6`; the port is `UAMS-Web/aether-map-embeds#9`.
