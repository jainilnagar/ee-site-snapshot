# Changelog

All notable changes to Site Snapshot are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project uses [Semantic Versioning](https://semver.org/).

## [1.0.0] - 22/06/2026

Initial build.

### Added
- CP module to generate read-only technical snapshots of an EE site: environment info, safe config values, sites, channels, channel fields, status groups, category groups, upload directories, templates (hashed, not raw), template groups, global variables (hashed), snippets (hashed), installed modules/extensions/fieldtypes, member groups/roles, and database row counts.
- Snapshot storage in a dedicated `site_snapshot_snapshots` table.
- Snapshot detail view with summary/environment tables and a truncated raw JSON preview.
- Download formats: JSON, Markdown, HTML.
- Snapshot deletion from the dashboard.
- Defensive `tableExists()`/`availableFields()` checks throughout the builder so the snapshot degrades gracefully on installs missing optional tables/columns, with collected warnings surfaced in the output.
- Data-reduction approach: template/snippet/global-variable bodies are hashed (SHA-1) and sized rather than stored verbatim, to reduce the sensitivity of exported snapshots.
