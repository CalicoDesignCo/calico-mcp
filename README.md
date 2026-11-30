# Calico MCP

Direct WordPress MCP tools for one configured administrator. Skills supply workflow instructions; the connector supplies authenticated site operations.

Version: **0.1.0-beta.39**, for staging evaluation. Install the **calico-mcp.zip** release asset, not GitHub's automatic source archive.

Beta39 extends Full Elementor to selected custom types, adds effective capability diagnostics, guarded single-item Yoast patches, targeted classic-widget repeater edits and style copying, and declared JetEngine attachment-ID galleries. Existing permissions and native rights remain required; upgrading does not enable editing.

## Included

- Full Elementor operations on explicitly selected CPTs with custom editing, native Elementor support and applicable status permissions.
- Effective server capability report with permission/dependency/grant explanations and optional comparison to client-visible tools.
- One guarded Yoast patch per item, validating all supplied fields, checking readback and retaining one Undo record; advanced fields keep their separate permission.
- Targeted existing classic-widget repeater text/rich-text cells and explicitly requested visual style copying with fresh source and target revisions.
- Declared JetEngine attachment-ID galleries, preserving order and attachments; empty arrays clear only the field value.

- WordPress posts/pages, media and metadata; creation and duplication remain drafts. Separate default-off permissions allow Publish, Schedule/reschedule and status changes to Draft, Pending Review or Private.
- Guarded CPT, repeater, taxonomy, Yoast and full Elementor edits across explicitly enabled statuses. Published editing remains a separate permission. Scheduled edits preserve dates/cron and refuse items due within two minutes.
- Separately gated native Trash and Restore to Draft, plus registered-template assignment on enabled existing-item statuses. No permanent-delete tool; site Trash retention still applies.
- Custom-field support explanations and simpler permission groups. Redundant aliases are hidden only when an authorized replacement is available; cached aliases retain their original access checks.
- Registered CPT/JetEngine field discovery, selected custom fields and taxonomies, optional Bridge selection import, standalone native dates and supported repeater operations.
- Duplication, registered page templates, categories/tags and supported WordPress draft revisions.
- Legacy Elementor content/style/layout tools, guarded edits and administrator Undo.
- Existing shared Elementor library, JetThemeCore and Essential Addons documents through full Elementor tools. Shared editing defaults off; published shared documents also need published-item permission. Assignment/display conditions are not exposed as editing tools.
- Yoast per-item metadata and advanced controls, plus separately enabled organization social-profile patches. Organization identity, logos and arbitrary options are not exposed.
- Deleted-account ownership recovery that preserves selections and leaves access disabled. Permission changes revoke codes/tokens while retaining durable client registrations for fresh login. Explicit Revoke removes the selected registration too.

Gravity Forms integration and Jet Engine Dynamic Calendar Post Repeater are excluded. No permanent deletion, user administration, theme-file editing, arbitrary REST execution or atomic Elementor layout editing tools are exposed.

## Install and connect

Requires WordPress6.9+ and PHP7.4+. Start on staging with a backup. Deactivate miniOrange MCP before activation because both use the same OAuth discovery paths. Install calico-mcp.zip through Plugins → Add Plugin → Upload Plugin. Enable access for the intended administrator and begin read-only. Select needed custom fields/taxonomies, copy the displayed Connection URL into the AI client, then complete WordPress login and consent.

Editing is optional. Select all/Clear all changes form choices only until Save access. Published-item editing affects live content immediately and requires its extra permission. Existing-item edits require a fresh expected_revision. Calico Undo retains recovery for30 days and refuses newer work. Native WordPress revision restoration refuses Elementor documents/revisions; use Calico Undo or Elementor History manually.

## Updates

Public GitHub checks require no token. Numbered beta releases are intentionally included. WordPress Plugins or Dashboard → Updates → Check again retrieves newer releases. Updates use an exact version-pinned asset and check its GitHub SHA256 digest. Automatic installation is not forced. Hosts must allow outbound HTTPS to GitHub; failed checks leave installed code usable.

Older installations without the updater need one manual beta28-or-newer installation. Settings/data survive code updates. Permission changes expire existing sessions; reconnect afterward. Explicitly revoking an app forgets its registration; already-deleted client registrations cannot be rebuilt automatically.

## Verification and limits

The exact beta39 installable ZIP passed 301 local integration checks: 44 new-operation checks, 212 retained-feature checks and 45 OAuth/core checks. Environment: disposable WordPress7.1.3/PHP8.3, official Elementor4.3.4 and Yoast28.7, archived licensed JetEngine3.8.9.1. Tests cover selected-CPT permissions, native builder requirements, stale edits, source/target preservation, scoped SEO rollback, addon-induced layout rollback, gallery ID storage, image preservation, Undo, publishing/status handling, authentication and updater regressions. All 94 production PHP files parsed on PHP8.3.

No hosted installation, live Dashboard upgrade into beta39, frontend rendering, search reindexing or AI-client catalog refresh is established by these local tests. Targeted repeater tools update existing classic-widget text cells, not atomic widget props or row creation. Gallery support requires a declared JetEngine ID format; URL/object/custom-table formats remain read-only. The existing updater and compatibility protections are retained. See verification-summary.json and CHANGELOG.md.

## License

Independent MIT/Expat-derived software. Preserve LICENSE and source/calico-mcp/UPSTREAM-NOTICES.md. No miniOrange gateway, account or license is required.
