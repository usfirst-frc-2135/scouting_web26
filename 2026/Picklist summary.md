# Picklist Page Plan

## Purpose

Add a Picklist page as the final item in the Event menu. It will combine scouting averages and The Blue Alliance data, rank teams, organize teams into sublists, and support alliance-draft selection.

Each event will have one team-agreed master Picklist and may have multiple alternate Picklists for practice or training. Multiple users may edit the same Picklist concurrently. Each Picklist is identified by an event code, display name, creator username tag, and timestamps. The username tag provides attribution only; it does not provide authentication or ownership.

This plan replaces the earlier Picklist prototype.

## Event data

- **Scouting database:** use Event Averages data collected for the selected event. Refresh updates values without changing sublist assignments or row order.
- **The Blue Alliance:** include rank, total ranking points, win-loss-tie record, and COPRs when available.
- TBA rank is display-only. Convert win-loss-tie records to win percentage using `(wins + 0.5 * ties) / (wins + losses + ties)`. Missing values contribute zero.
- Match data by exact event team identity. Preserve letter-suffix identities. Temporary radio aliases use 9970-9999; when an alias mapping is available, use it only to identify the suffixed robot. Do not query TBA with a radio alias as an official team number.
- Letter-suffixed team numbers can have TBA ranking, win percentage, and COPR values. Use available values in scoring.
- The roster is established before match play from Event Averages and is not changed by source refreshes.
- Scouting and TBA refreshes are independent, manually triggered actions. They are disabled while the Picklist is locked. Each source has a separate last-successful-refresh status.
- Refresh updates source data without reapplying sorting, changing assignments, or changing row order. Clicking a column header applies sorting to that sublist.

## Sublist workflow

- Initialize every event team in 1P.
- Provide 1P, 2P, Other Teams (OT), and Do Not Pick (DNP) sublists.
- Allow teams to move directly among sublists by drag-and-drop or a destination selector with a move action.
- Show the number of teams in each sublist.
- Keep independent column visibility, column order, weights, sort, and tie-break settings for each sublist.
- Move a team by applying the destination sublist's display and sort configuration; the team's source data does not change.
- Provide a checkbox to mark a team as alliance-draft selected. Selected teams are grayed out and can be reverted live, even while the Picklist is locked.
- Maintain a separate watch list for team numbers without changing sublist assignment.

## Scoring

- Min-max normalize each selected numeric scoring column across all available event teams.
- Exclude missing values from each column's minimum and maximum. Missing values contribute zero.
- Use zero normalized values for every team when all available values in a column are equal.
- Assume higher values are better. TBA rank is display-only.
- Multiply each normalized value by its nonnegative weight and sum the weighted values. Weights do not need to sum to one because scores are used only to rank teams within a sublist.
- If scores tie, use the unweighted value of a per-sublist tie-break column, highest first.
- If teams remain tied, sort integer-only team numbers first in ascending order, then letter-suffix team numbers in natural ascending order.

## Responsive layout

- On laptop/desktop screens, show the four sublists vertically, each full-width with one spreadsheet-style row per team. Rows remain draggable between sublists and use horizontal overflow when their columns exceed the viewport.
- On small screens, use condensed team cards with the same data and controls.
- Tapping the card opens a popover/dialog with additional team data and replaces the Team Lookup link behavior on the Picklist page.
- Alliance-selection controls remain independently usable and do not trigger card expansion.

## Persistence and database model

Use MySQL as the authoritative shared state. All Picklist queries for the selected event use `WHERE eventcode = ?`, following the existing scouting database pattern.

### Tables

- **`scouting2026_picklists`**
  - `picklist_id`
  - `eventcode`
  - display name
  - creator username tag
  - `is_master`
  - created/updated timestamps
  - revision
  - shared lock state
  - source refresh timestamps/status
  - settings JSON
- **`scouting2026_picklistteams`**
  - `picklist_id`
  - `eventcode`
  - exact `teamnumber`
  - sublist code
  - integer position within the sublist
  - watch-list flag
  - alliance-draft selected flag
  - team-row revision
- **`scouting2026_picklistops`**
  - `picklist_id`
  - `eventcode`
  - operation ID
  - revision
  - username tag
  - timestamp
  - operation type
  - JSON change details

### Database status dashboard

- Add one status badge per new Picklist table to [index.php](/Applications/MAMP/htdocs/scouting_web26/2026/index.php:22).
- Add matching boolean fields such as `picklistsTableExists`, `picklistTeamsTableExists`, and `picklistOperationsTableExists` to `getDBStatus()` in [dbHandler.php](/Applications/MAMP/htdocs/scouting_web26/2026/api/dbHandler.php).
- Set those fields by attempting `SELECT 1 FROM` each table in the same database-status flow used by the existing Match, Pit, Strategic, TBA, Scout, Alias, Watch, and HopperCap statuses.
- Add each new status key to [index.php](/Applications/MAMP/htdocs/scouting_web26/2026/index.php:202) and call `setStatusBadge()` so the badge turns green when the table exists and remains warning/red when it does not.
- Include the new table names in database configuration generation and in the existing `createTables` action.

No separate event, sublist, source-refresh, or settings table is needed for the initial implementation.

The settings JSON on `scouting2026_picklists` contains independent 1P/2P/OT/DNP column visibility, column order, weights, sort, and tie-break settings. JSON is appropriate because the settings are one atomic, seldom queried unit. Store a settings schema version and validate the complete structure before saving.

Use a primary key on `(picklist_id, eventcode, teamnumber)` in `picklist_teams`. Use a unique or validated position for each `(picklist_id, sublist_code)` sequence. Renumber affected sublists in the same transaction as a move or reorder.

Store `is_master` on `scouting2026_picklists`; only one row should be master for an event. This designation reflects verbal team agreement and does not require an application approval process.

### Picklist operations

- Create a separate `scouting2026_picklists` row for each alternate and copy the source team's assignments/order and settings JSON.
- Load only the Picklists for the selected event.
- Persist each edit immediately through a small transaction-backed operation.
- Increment the Picklist revision and affected team revision.
- Independent team edits can succeed together.
- Reject stale edits that conflict with a newer team state, setting, or whole-list reorder. Return the latest state and require the user to refresh and retry intentionally.
- Retain operation history for debugging and conflict diagnostics.

Source scouting and TBA data remain in their existing event-filtered tables. Refresh updates source values and source freshness only; it does not change assignments or row order.

## Live collaboration

- Send committed updates to open browsers using Server-Sent Events (SSE) if GoDaddy hosting supports sustained HTTP streams.
- SSE is Server-Sent Events: the browser opens an `EventSource` connection and receives server-to-browser messages when changes commit.
- Clients apply updates in revision order and reload current state after reconnect or revision gaps.
- If SSE is buffered, disconnected, or exceeds PHP worker limits, use revision polling instead.

The page lock is shared and server-enforced. While locked, reject movement, reorder, configuration, watch-list changes, and source refresh; allow alliance selection and lock/unlock actions.

## Access

- The existing scouting-area password remains in place.
- Add a second shared passphrase for the Picklist page and every Picklist API endpoint.
- Store only a server-side verifier outside the web root and never expose the passphrase to client JavaScript.
- After verification, use a protected session. Use HTTPS, CSRF protection, secure session cookies, failed-attempt rate limiting with a 15-minute cooldown after five failed attempts, and a straightforward passphrase update process.
- The passphrase is suitable for confidential event use but is not individual authentication. Rotate it per event and when the authorized student/mentor group changes.

## Persistence and export

- Database persistence is the complete long-term record.
- JSON import/export is not required initially.
- Show pending, saved, and error save status, including a last successful save time.
- Keep detailed operation history for now.
- Use the existing database backup process for recovery.
- Export all teams in one CSV file with a fixed header containing all available data columns, calculated score, and sublist. Group rows 1P, 2P, OT, then DNP while preserving row order within each sublist. CSV is for offline analysis and is not a complete backup.

## Open decisions

- A local PHP 8.3 SSE probe returned HTTP 200 with `text/event-stream` and delivered five test events incrementally. This confirms the browser/PHP stream mechanics, but not buffering or worker behavior on GoDaddy.
- Test SSE on the actual GoDaddy hosting plan. If it supports incremental streaming and browser reconnects without blocking PHP workers, use SSE; otherwise use polling.
- Confirm whether settings JSON storage is adequate for the first implementation.
- Confirm the mobile popover/dialog content after the team-card data is finalized.
