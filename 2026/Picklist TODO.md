# Picklist Implementation TODO

Implementation progress: local database migration and initial multi-browser collaboration testing are complete. The column contract, TBA mapping, selectable-column rendering/settings, header sorting, manual/automatic mode, shared horizontal scrolling, directional moves, reversible picklist archiving, and per-sublist row-number gutter are implemented. Row numbers are assigned from each sublist's render order and do not require database storage. Visual/browser tests, complete CSV verification, source-refresh verification, and production deployment remain.

## Recommended next steps

1. Apply migration 002 to an existing database; verify archived lists.
2. Verify the row-number gutter stays aligned with cards and resets to 1 for each sublist.
3. Test directional moves and manual drag placement, including the displayed ordinal sequence.
4. Test refresh behavior and CSV schema/order, then complete conflict and deployment checks.

## 1. Finalize decisions

- [x] Set the initial settings JSON version to schema version 1.
- [x] Confirm fixed columns and their order: grabber, drafter, watch, target sublist, move button, team number, Team Alias when the event has aliases, and Scouted Matches. Show each row number in a separate gutter outside the team card.
- [x] Confirm selectable columns and order: TBA Matches, RP, Ranking Score, Rank, W-L-T, COPR, Died, No Show, Total Points, Auton Points, Teleop Points, and all other available scouted-data columns. Point values display to one decimal place.
- [ ] Finalize and validate settings schema for per-sublist column visibility/order, sort, and tie-break fields. Team controls, team number, alias (when available), and Scouted Matches are fixed; the remaining metrics are selectable.
- [x] Define sort behavior: per-sublist Manual or Sorted by column; metric sorts start descending, while Team number sorts numerically by root digits then alphabetically by suffix; confirming a metric sort persists the new order; dragging switches that sublist to Manual; successful source refreshes reapply active sorts; use natural team number as a deterministic tie-breaker.
- [x] Define move behavior: selector moves down the list order insert at the destination top, selector moves up insert at the destination bottom, selecting the current sublist is a no-op, and drag-and-drop always honors the user's drop position.
- [x] Define row-number behavior: enumerate rendered team cards from 1 independently in each sublist; sorting, moving, and dragging update the numbers by changing render order; do not persist them.
- [x] Archive old picklists instead of permanently deleting them: hide them from the normal picker, provide a restore path, and prevent archiving the master until another list is designated master.
- [x] Confirm mobile team cards and a team-detail modal; laptop/desktop uses spreadsheet rows.
- [ ] Test SSE on the actual GoDaddy hosting plan.
- [x] Use 3-second revision polling and reload the latest snapshot; test production hosting behavior separately.

## 2. Freeze the first-release scope

- [x] Initialize the roster for the selected event from match and pit rows, resolving mapped aliases.
- [x] Implement create, copy, load, and master designation.
- [x] Implement team movement/reordering, watch-list, and alliance-draft selection.
- [ ] Verify directional selector moves, same-list no-op behavior, and drag-and-drop placement across and within sublists.
- [ ] Verify archive, restore, normal-picker hiding, and server-side prevention of archiving the master or editing archived lists.
- [ ] Verify row numbers enumerate displayed cards after header sorts, moves, and manual ordering changes.
- [ ] Verify authentication survives a page reload and expires after 15 minutes without authenticated API activity.
- [ ] Verify existing Picklist access before and after applying migration 002.
- [ ] Verify Scouting and TBA refreshes using changed source data. The controls appear to run, but the current static data does not confirm that updated values are loaded or that active sorts are reapplied.
- [x] Implement shared lock behavior, allowing alliance-draft updates while locked.
- [ ] Confirm CSV contract: preserve team order within 1P, 2P, OT, DNP (in that sublist order) and include all TBA and Scouting/Event Averages fields.
- [x] Defer JSON backup/restore until there is an implementation need.

## 3. Design and add the database migration

- [x] Back up the existing MySQL database.
- [x] Add `createPicklistsTable()` to `api/dbHandler.php`.
- [x] Add `createPicklistTeamsTable()` to `api/dbHandler.php`.
- [x] Add `createPicklistOperationsTable()` to `api/dbHandler.php`.
- [x] Use `CREATE TABLE IF NOT EXISTS` for repeatable setup.
- [x] Add the three table names to database configuration generation.
- [x] Add the three create calls to the existing `createTables` branch in `api/dbAPI.php`.
- [x] Add `picklistsTableExists`, `picklistTeamsTableExists`, and `picklistOperationsTableExists` status fields.
- [x] Add status checks for all three tables to `getDBStatus()`.
- [x] Add one status badge and status-key mapping for each table in `index.php`.
- [x] Add versioned migration `migrations/001_add_picklists.sql`.
- [x] Add idempotent migration `migrations/002_archive_picklists.sql` for existing databases.
- [ ] Apply migration 002 to an existing database and verify the archived timestamp column.
- [x] Verify existing database tables and data remain unchanged.

## 4. Prepare database constraints and revisions

- [x] Use `picklist_id` as the primary key in `scouting2026_picklists`.
- [x] Use `(picklist_id, eventcode, teamnumber)` as the primary key in `scouting2026_picklistteams`.
- [x] Add indexes for event-code filtering and team/sublist ordering.
- [x] Enforce a unique position per `(picklist_id, sublist_code)`.
- [x] Store `is_master` and designate one master per event through the API.
- [x] Add a settings schema version to `scouting2026_picklists`.
- [x] Add a list revision and team-row revisions for optimistic concurrency.
- [x] Record operations inside the same transaction so rolled-back changes have no operation record.
- [x] Validate team identities and sublist codes server-side.

## 5. Define the API contract

- [x] Add authenticated shared-passphrase verification for Picklist endpoints.
- [x] Add protected sessions, CSRF, secure-cookie flags, reload restoration, and a 15-minute idle timeout; retain the separate 15-minute cooldown after five failed attempts.
- [x] Define create/copy list operations.
- [x] Define archive/restore operations; archived picklists are hidden by default and cannot be loaded or modified until restored.
- [x] Define list selection and event-filtered load operations.
- [x] Define team move and sublist reorder operations.
- [x] Define archive/restore behavior for picklists; defer permanent purge and do not allow archiving the current master.
- [x] Add an archived timestamp to picklists and preserve team and operation rows for restoration/audit.
- [x] Define the row number as a display-only counter assigned while rendering each sublist.
- [x] Define watch-list and alliance-draft-selection operations.
- [x] Add cached TBA event rankings support through `/event/{eventCode}/rankings`; map `qual_average` or the first `sort_orders` value as Ranking Score, plus `rank`, `record`, and `matches_played`; calculate RP as rounded `matches_played * Ranking Score`. Confirmed working against the live event data.
- [ ] Complete settings validation for all Event Averages columns, column order/visibility, and sort/tie-break values.
- [x] Define lock/unlock operations.
- [ ] Verify source-specific refresh semantics and truthful last-success status. Reapply persisted metric sorts only after a successful source refresh; preserve Manual order.
- [x] Define conflict responses that return the latest state and require refresh-and-retry.
- [x] Define idempotency and request-ID handling for retryable writes.
- [ ] Finalize the CSV schema with every TBA and Scouting/Event Averages column plus Picklist state, in 1P, 2P, OT, DNP order while preserving each sublist's team order.

## 6. Implement database and API first

- [x] Run the database migration on a local backup.
- [x] Create the first default Picklist for a known event.
- [x] Copy an alternate Picklist and verify it is independent.
- [x] Load lists only for the selected event code.
- [x] Implement transactional team moves and renumbering.
- [x] Apply directional selector placement rules while preserving explicit drag positions.
- [x] Assign row numbers from each sublist's render order so sorts and manual moves update the enumeration automatically.
- [x] Replace the global Settings button with a gear button in each sublist header; open settings scoped to that sublist.
- [ ] Complete settings validation and updates for selectable scouting/TBA columns, configurable visibility/order, and per-sublist sort mode/column/direction.
- [x] Persist metric-sorted team positions and sort mode atomically; a manual drag switches affected sublists to Manual.
- [x] Implement shared lock enforcement in the API.
- [ ] Verify that source-specific refreshes load changed Scouting/TBA values and persist truthful last-success status; current data is static and either refresh action reloads both sources.
- [x] Implement revision/conflict responses.
- [x] Implement reversible archive/restore with operation-history retention.

## 7. Implement live updates

- [x] Implement revision polling at a 3-second interval.
- [ ] Apply updates monotonically by revision; polling currently reloads the latest snapshot.
- [x] Fetch current state on each poll, including after reconnects.
- [ ] Do not resort on routine collaboration polls; resort only after successful source refreshes when a sublist is in Sorted mode.
- [ ] Detect and reconcile duplicate or out-of-order events.
- [x] Show pending, saved, conflict, and error status in the UI.
- [x] Retain transactional operation records for debugging.

## 8. Implement and verify the page

- [x] Match existing page/navigation/style patterns.
- [x] Render 1P, 2P, OT, and DNP sublists with team counts.
- [x] Implement drag-and-drop using a visible grab handle and destination-selector movement.
- [x] Make available scouted Event Averages scalar and choice/array metrics selectable per sublist; render selected metrics dynamically.
- [x] Implement column-header sorting with descending numeric defaults, a visible direction/mode indicator, and confirmation when a sort replaces Manual order.
- [x] Implement watch-list controls.
- [x] Add archived-list filtering, restore, and confirmation-gated archive controls.
- [x] Implement alliance-draft selection and live gray-out behavior.
- [x] Add separate Scouting and TBA refresh controls.
- [ ] Confirm each refresh updates displayed data when its source changes and reports the actual last-success time.
- [x] After a successful source-data refresh, reapply active metric sorts; do not reorder sublists in Manual mode or on routine polling.
- [x] Implement the mobile team-card detail modal.
- [ ] Export all TBA and Scouting/Event Averages columns plus Picklist state, with sublists ordered 1P, 2P, OT, DNP and teams kept in their current order within each sublist.

## 9. Test

- [x] Test passphrase success, failure, and five-failure cooldown responses over HTTP.
- [x] Run PHP syntax and embedded JavaScript syntax checks.
- [x] Test one, two, and concurrent three-user editing.
- [x] Test independent edits to different teams.
- [ ] Reproduce stale-edit conflicts; lists remained synchronized during testing, so no conflict was observed.
- [ ] Test stale edits to the same team.
- [ ] Test stale settings and whole-list reorder conflicts.
- [ ] Test refresh-and-retry after a conflict.
- [x] Test shared lock behavior, including live alliance selection.
- [ ] Test master/alternate selection and event filtering.
- [x] Test page reload, reconnect, and missed revisions.
- [ ] Test integer and letter-suffix team identities.
- [ ] Test selector moves in both directions, same-list selector no-op, and manual drag placement.
- [ ] Test archive/restore behavior and master protection against a migrated database.
- [ ] Test the row-number sequence on create/copy, sorting, drag, and sublist moves.
- [ ] Test temporary alias mappings.
- [ ] Test missing scouting/TBA values and constant columns.
- [ ] Verify fixed-column order, multiword header wrapping, TBA Matches-before-RP order, alias-column conditional visibility, per-sublist selectable columns, and one-decimal point formatting.
- [ ] Verify each sublist gear opens the correct settings and saving it preserves the other sublists' visibility/order.
- [x] Verify TBA rankings field mapping, record nesting, RP calculation, and live event response.
- [ ] Test header sorting for every column, descending defaults, direction changes, confirmation, persisted order, and drag-to-Manual behavior.
- [ ] Test refreshes against changed Scouting and TBA data: verify displayed values, last-success timestamps, resort in Sorted mode, and unchanged order in Manual mode.
- [ ] Test CSV escaping, all data columns, exact sublist order, and preserved team order within each sublist.
- [ ] Test invalid settings JSON and unknown sublist codes.
- [ ] Test passphrase rotation, reload restoration, and 15-minute idle session expiry.

## 10. Deploy

- [ ] Back up the production database.
- [ ] Deploy PHP/API/database-migration code together.
- [ ] Run the migration through the existing database setup interface.
- [ ] Apply `migrations/002_archive_picklists.sql` on databases that already have the Picklists tables.
- [ ] Verify the three new database-status badges.
- [ ] Create and load a test Picklist for a known event.
- [x] Verify live collaboration locally on two browsers.
- [ ] Verify GoDaddy/SSE behavior or polling fallback.
- [ ] Verify CSV export and database backup procedure.
