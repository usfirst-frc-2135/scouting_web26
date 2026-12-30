<?php
$title = 'Picklist';
require 'inc/header.php';
?>

<style>
  .picklist-stack { min-height: 10rem; }
  .picklist-team-row { user-select: none; }
  .picklist-team-row.alliance-selected { opacity: 0.45; }
  .picklist-team-entry.sortable-ghost { opacity: 0.35; }
  .picklist-team-row .team-number { font-weight: 700; }
  .picklist-grid-header-content,
  .picklist-team-row {
    display: grid;
    align-items: center;
    gap: 0.4rem;
    min-width: max-content;
    width: 100%;
  }
  .picklist-grid-header {
    display: grid;
    grid-template-columns: 2.5rem minmax(max-content, 1fr);
    align-items: center;
    gap: 0.4rem;
    min-width: max-content;
    width: 100%;
    padding: 0.4rem 0.75rem;
    color: var(--bs-secondary-color);
    font-size: 0.8rem;
    font-weight: 700;
    border-bottom: 1px solid var(--bs-border-color);
  }
  .picklist-team-entry {
    display: grid;
    grid-template-columns: 2.5rem minmax(max-content, 1fr);
    align-items: stretch;
    gap: 0.4rem;
    min-width: max-content;
    width: 100%;
  }
  .picklist-row-number {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    padding-right: 0.25rem;
    color: var(--bs-secondary-color);
    font-variant-numeric: tabular-nums;
  }
  .picklist-scroll { overflow-x: auto; }
  .picklist-stack { padding-inline: 0 !important; }
  .picklist-sort-button {
    padding: 0;
    border: 0;
    background: transparent;
    color: inherit;
    font: inherit;
    text-align: left;
    white-space: normal;
    line-height: 1.1;
    cursor: pointer;
  }
  .picklist-sort-button:hover { color: var(--bs-primary); text-decoration: underline; }
  .picklist-sort-button:focus-visible { outline: 2px solid var(--bs-primary); outline-offset: 2px; }
  .picklist-sort-button:disabled { cursor: default; opacity: 0.55; }
  .sort-indicator { margin-left: 0.2rem; }
  .picklist-team-row {
    padding: 0.4rem 0.75rem;
    border-bottom: 1px solid var(--bs-border-color);
    white-space: nowrap;
  }
  .picklist-team-entry:last-child .picklist-team-row { border-bottom: 0; }
  .picklist-team-row .form-check { min-height: 0; margin: 0; }
  .picklist-team-row .form-check-label { display: none; }
  .picklist-team-row .team-number-cell { display: flex; align-items: center; min-width: 0; }
  .picklist-team-row .mobile-label { display: none; }
  .team-controls {
    display: flex;
    align-items: center;
    gap: 0.25rem;
  }
  .flag-toggle {
    position: relative;
    display: inline-flex;
    flex: 0 0 1.35rem;
    width: 1.35rem;
    height: 1.6rem;
    margin: 0;
    cursor: pointer;
  }
  .flag-toggle span {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    border: 1px solid var(--bs-border-color);
    border-radius: 0.2rem;
    color: var(--bs-secondary-color);
    font-size: 0.75rem;
    font-weight: 700;
  }
  .flag-toggle input {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    margin: 0;
    opacity: 0;
    cursor: pointer;
  }
  .flag-toggle input:checked + span {
    border-color: var(--bs-primary);
    background: var(--bs-primary);
    color: var(--bs-white);
  }
  .flag-toggle input:focus-visible + span {
    outline: 2px solid var(--bs-primary);
    outline-offset: 1px;
  }
  .flag-toggle.is-disabled { opacity: 0.5; cursor: not-allowed; }
  .flag-toggle.is-disabled input { cursor: not-allowed; }
  .drag-handle {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex: 0 0 auto;
    width: 1.25rem;
    height: 1.5rem;
    cursor: grab;
    touch-action: none;
    color: var(--bs-secondary-color);
    border: 0;
    background: transparent;
    box-shadow: none;
  }
  .drag-handle .bi { font-size: 1rem; }
  .drag-handle:active { cursor: grabbing; }
  .drag-handle:focus-visible { outline: 2px solid var(--bs-primary); outline-offset: 1px; }
  .move-control { width: 3.4rem; min-height: 1.6rem; padding: 0.1rem 1rem 0.1rem 0.25rem; font-size: 0.75rem; }
  .move-button { width: 1.6rem; height: 1.6rem; padding: 0; line-height: 1; }
  .settings-json { min-height: 16rem; font-family: monospace; }

  @media (min-width: 992px) {
    .picklist-team-row {
      padding-block: 0.25rem;
      margin-block: 0.1rem;
      border: 1px solid var(--bs-border-color);
      border-radius: 0.25rem;
    }
    .picklist-team-entry:last-child .picklist-team-row { border-bottom: 1px solid var(--bs-border-color); }
    .picklist-team-entry:not(.sortable-ghost):hover .picklist-team-row { background: var(--bs-tertiary-bg); }
  }

  @media (max-width: 991.98px) {
    .picklist-grid-header { display: none; }
    .picklist-scroll { overflow: visible; }
    .picklist-stack { padding-inline: 1rem !important; }
    .picklist-team-entry {
      display: flex;
      gap: 0.5rem;
      min-width: 0;
      margin-bottom: 0.75rem;
    }
    .picklist-row-number {
      flex: 0 0 1.5rem;
      align-self: flex-start;
      margin-top: 0.75rem;
    }
    .picklist-team-row {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 0.5rem;
      min-width: 0;
      flex: 1 1 auto;
      padding: 0.75rem;
      white-space: normal;
      border: 1px solid var(--bs-border-color);
      border-radius: var(--bs-border-radius);
      background: var(--bs-tertiary-bg);
    }
    .picklist-team-row .team-controls-cell,
    .picklist-team-row .team-number-cell { grid-column: 1 / -1; }
    .picklist-team-row .mobile-label {
      display: block;
      color: var(--bs-secondary-color);
      font-size: 0.75rem;
      font-weight: 600;
    }
  }
</style>

<div class="container-fluid">
  <div class="row pt-3 mb-3 align-items-center">
    <h2 class="col-auto text-nowrap mb-2"><?php echo $title; ?></h2>
    <div class="col-auto mb-2">
      <select id="picklistSelect" class="form-select" aria-label="Select Picklist">
        <option value="">Select a Picklist...</option>
      </select>
    </div>
    <div class="col-auto mb-2">
      <label class="form-check-label">
        <input id="showArchivedPicklists" class="form-check-input" type="checkbox">
        Show archived
      </label>
      <small id="archiveMigrationNotice" class="text-body-secondary ms-1"></small>
    </div>
    <div class="col-auto mb-2">
      <button id="newPicklist" class="btn btn-primary" type="button">New</button>
      <button id="copyPicklist" class="btn btn-outline-primary" type="button">Copy</button>
      <button id="masterPicklist" class="btn btn-outline-success" type="button">Make Master</button>
      <button id="archivePicklist" class="btn btn-outline-danger" type="button" disabled>Archive</button>
      <button id="restorePicklist" class="btn btn-outline-secondary" type="button" disabled>Restore</button>
    </div>
    <div class="col-auto mb-2">
      <button id="lockPicklist" class="btn btn-outline-warning" type="button">Lock</button>
      <button id="exportCsv" class="btn btn-outline-secondary" type="button">CSV</button>
    </div>
  </div>

  <div class="row mb-3">
    <div class="col-auto">
      <button id="refreshScouting" class="btn btn-sm btn-outline-primary" type="button">
        Refresh Scouting
      </button>
      <span id="scoutingRefreshStatus" class="text-body-secondary ms-2"></span>
    </div>
    <div class="col-auto">
      <button id="refreshTba" class="btn btn-sm btn-outline-primary" type="button">
        Refresh TBA
      </button>
      <span id="tbaRefreshStatus" class="text-body-secondary ms-2"></span>
    </div>
    <div class="col-auto ms-auto">
      <span id="saveStatus" class="badge bg-secondary">Not loaded</span>
    </div>
  </div>

  <div id="loadError" class="alert alert-danger d-none" role="alert"></div>

  <div class="row g-3">
    <section class="picklist-list col-12" data-sublist="1P">
      <div class="card h-100">
        <div class="card-header d-flex justify-content-between">
          <strong>1P</strong>
          <span class="d-flex align-items-center gap-2">
            <span id="mode1P" class="badge bg-secondary">Manual</span><span id="count1P" class="badge bg-secondary">0</span>
            <button class="btn btn-sm btn-outline-secondary sublist-settings-button" data-sublist="1P" type="button" aria-label="Settings for 1P" title="Settings for 1P" disabled><i class="bi bi-gear" aria-hidden="true"></i></button>
          </span>
        </div>
        <div class="picklist-scroll">
          <div class="picklist-grid-header" role="row">
            <span class="picklist-row-number" role="columnheader" aria-label="Team order">#</span>
            <div class="picklist-grid-header-content"><span role="columnheader" aria-label="Controls">Controls</span><span role="columnheader">Team</span></div>
          </div>
          <div id="stack1P" class="card-body picklist-stack" role="rowgroup"></div>
        </div>
      </div>
    </section>
    <section class="picklist-list col-12" data-sublist="2P">
      <div class="card h-100">
        <div class="card-header d-flex justify-content-between">
          <strong>2P</strong>
          <span class="d-flex align-items-center gap-2">
            <span id="mode2P" class="badge bg-secondary">Manual</span><span id="count2P" class="badge bg-secondary">0</span>
            <button class="btn btn-sm btn-outline-secondary sublist-settings-button" data-sublist="2P" type="button" aria-label="Settings for 2P" title="Settings for 2P" disabled><i class="bi bi-gear" aria-hidden="true"></i></button>
          </span>
        </div>
        <div class="picklist-scroll">
          <div class="picklist-grid-header" role="row">
            <span class="picklist-row-number" role="columnheader" aria-label="Team order">#</span>
            <div class="picklist-grid-header-content"><span role="columnheader" aria-label="Controls">Controls</span><span role="columnheader">Team</span></div>
          </div>
          <div id="stack2P" class="card-body picklist-stack" role="rowgroup"></div>
        </div>
      </div>
    </section>
    <section class="picklist-list col-12" data-sublist="OT">
      <div class="card h-100">
        <div class="card-header d-flex justify-content-between">
          <strong>Other Teams</strong>
          <span class="d-flex align-items-center gap-2">
            <span id="modeOT" class="badge bg-secondary">Manual</span><span id="countOT" class="badge bg-secondary">0</span>
            <button class="btn btn-sm btn-outline-secondary sublist-settings-button" data-sublist="OT" type="button" aria-label="Settings for OT" title="Settings for OT" disabled><i class="bi bi-gear" aria-hidden="true"></i></button>
          </span>
        </div>
        <div class="picklist-scroll">
          <div class="picklist-grid-header" role="row">
            <span class="picklist-row-number" role="columnheader" aria-label="Team order">#</span>
            <div class="picklist-grid-header-content"><span role="columnheader" aria-label="Controls">Controls</span><span role="columnheader">Team</span></div>
          </div>
          <div id="stackOT" class="card-body picklist-stack" role="rowgroup"></div>
        </div>
      </div>
    </section>
    <section class="picklist-list col-12" data-sublist="DNP">
      <div class="card h-100">
        <div class="card-header d-flex justify-content-between">
          <strong>DNP</strong>
          <span class="d-flex align-items-center gap-2">
            <span id="modeDNP" class="badge bg-secondary">Manual</span><span id="countDNP" class="badge bg-secondary">0</span>
            <button class="btn btn-sm btn-outline-secondary sublist-settings-button" data-sublist="DNP" type="button" aria-label="Settings for DNP" title="Settings for DNP" disabled><i class="bi bi-gear" aria-hidden="true"></i></button>
          </span>
        </div>
        <div class="picklist-scroll">
          <div class="picklist-grid-header" role="row">
            <span class="picklist-row-number" role="columnheader" aria-label="Team order">#</span>
            <div class="picklist-grid-header-content"><span role="columnheader" aria-label="Controls">Controls</span><span role="columnheader">Team</span></div>
          </div>
          <div id="stackDNP" class="card-body picklist-stack" role="rowgroup"></div>
        </div>
      </div>
    </section>
  </div>
</div>

<div class="modal fade" id="authModal" tabindex="-1" aria-labelledby="authTitle" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 id="authTitle" class="modal-title">Picklist Authentication</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close authentication dialog"></button>
      </div>
      <div class="modal-body">
        <p>Authenticate to access Picklist data. Your session survives page reloads and expires after 15 minutes of inactivity.</p>
        <div class="mb-3">
          <label for="authUsername" class="form-label">Username or student tag</label>
          <input id="authUsername" class="form-control" autocomplete="username">
        </div>
        <div class="mb-3">
          <label for="authPassphrase" class="form-label">Shared passphrase</label>
          <input id="authPassphrase" type="password" class="form-control" autocomplete="current-password">
        </div>
        <div id="authError" class="alert alert-danger d-none"></div>
      </div>
      <div class="modal-footer">
        <a class="btn btn-outline-secondary me-auto" href="./index.php">Return to scouting</a>
        <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Close</button>
        <button id="authSubmit" class="btn btn-primary" type="button">Authenticate</button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="settingsModal" tabindex="-1" aria-labelledby="settingsTitle" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 id="settingsTitle" class="modal-title">Picklist Columns</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div id="settingsColumns"></div>
        <div id="settingsError" class="alert alert-danger d-none mt-3"></div>
      </div>
      <div class="modal-footer">
        <button id="saveSettings" class="btn btn-primary" type="button">Save Settings</button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="teamModal" tabindex="-1" aria-labelledby="teamModalTitle" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 id="teamModalTitle" class="modal-title">Team</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div id="teamModalBody" class="modal-body"></div>
    </div>
  </div>
</div>

<?php include 'inc/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.6/Sortable.min.js"
  integrity="sha384-HZZ/fukV+9G8gwTNjN7zQDG0Sp7MsZy5DDN6VfY3Be7V9dvQpEpR2jF2HlyFUUjU"
  crossorigin="anonymous"></script>
<script src="./scripts/compareTeamNumbers.js"></script>
<script src="./scripts/compareMatchNumbers.js"></script>
<script src="./scripts/rebuiltFuelEstimates.js"></script>
<script src="./scripts/matchDataProcessor.js"></script>
<script>
  document.addEventListener("DOMContentLoaded", function () {
    const sublistNames = ["1P", "2P", "OT", "DNP"];
    const sublistStacks = {
      "1P": "stack1P",
      "2P": "stack2P",
      "OT": "stackOT",
      "DNP": "stackDNP"
    };
    const selectableColumnDefinitions = [
      { id: "tba_matches", label: "TBA Matches" },
      { id: "rp", label: "RP" },
      { id: "ranking_score", label: "Ranking Score" },
      { id: "rank", label: "Rank" },
      { id: "record", label: "W-L-T" },
      { id: "copr", label: "COPR" },
      { id: "died", label: "Died" },
      { id: "no_show", label: "No Show" },
      { id: "total_points", label: "Total Points" },
      { id: "auton_points", label: "Auton Points" },
      { id: "teleop_points", label: "Teleop Points" }
    ];
    const standardScoutingKeys = new Set([
      "died", "other2", "totalMatchPoints", "autonTotalPoints", "teleopTotalPoints"
    ]);
    let csrf = "";
    let state = null;
    let archiveSupported = false;
    let includeArchivedPicklists = false;
    let picklistsById = new Map();
    let selectedArchivedPicklistId = "";
    let eventAverages = {};
    let climbAverages = {};
    let teamAliases = {};
    let coprs = {};
    let tbaRankings = {};
    let hasAliases = false;
    let settingsSublist = null;
    let pollTimer = null;
    const sortables = {};

    const authModal = new bootstrap.Modal(document.getElementById("authModal"));

    function setStatus(message, type) {
      const status = document.getElementById("saveStatus");
      status.className = "badge bg-" + (type || "secondary");
      status.textContent = message;
    }

    function showError(message) {
      const error = document.getElementById("loadError");
      error.textContent = message;
      error.classList.remove("d-none");
    }

    async function api(action, data = {}, authenticated = false) {
      const payload = { ...data, action };
      const headers = { "Content-Type": "application/json" };
      if (authenticated) {
        headers["X-CSRF-Token"] = csrf;
      }
      const response = await fetch("api/picklistAPI.php", {
        method: "POST",
        headers,
        credentials: "same-origin",
        body: JSON.stringify(payload)
      });
      const result = await response.json();
      if (!response.ok) {
        const error = new Error(result.error || "request_failed");
        error.status = response.status;
        error.result = result;
        if (response.status === 401 && action !== "auth" && action !== "session") {
          authModal.show();
        }
        throw error;
      }
      return result;
    }

    async function authenticate() {
      const username = document.getElementById("authUsername").value.trim();
      const passphrase = document.getElementById("authPassphrase").value;
      const errorBox = document.getElementById("authError");
      errorBox.classList.add("d-none");
      let result;
      try {
        result = await api("auth", { username, passphrase });
      } catch (error) {
        if (error.status === 429) {
          errorBox.textContent = "Too many failed attempts. Try again in " +
            Math.ceil((error.result.retry_after || 900) / 60) + " minutes.";
        } else if (error.status === 503) {
          errorBox.textContent = "Picklist authentication is unavailable. Check the server configuration and PHP error log.";
        } else {
          errorBox.textContent = "Authentication failed.";
        }
        errorBox.classList.remove("d-none");
        return;
      }

      csrf = result.csrf;
      authModal.hide();
      try {
        await refreshListSelector();
        await refreshSourceData();
      } catch (error) {
        showError("Authenticated, but Picklist data could not be loaded: " + error.message);
        setStatus("Load error", "danger");
      }
    }

    async function restorePicklistSession() {
      try {
        const session = await api("session");
        if (!session.authenticated) {
          authModal.show();
          return;
        }
        csrf = session.csrf;
        try {
          await refreshListSelector();
          await refreshSourceData();
        } catch (error) {
          showError("Authenticated, but Picklist data could not be loaded: " + error.message);
          setStatus("Load error", "danger");
        }
      } catch (error) {
        showError("Could not verify the Picklist session: " + error.message);
        setStatus("Load error", "danger");
      }
    }

    async function refreshListSelector() {
      const result = await api("list", { include_archived: includeArchivedPicklists });
      archiveSupported = result.archive_supported === true;
      if (!archiveSupported) {
        includeArchivedPicklists = false;
        document.getElementById("showArchivedPicklists").checked = false;
      }
      const select = document.getElementById("picklistSelect");
      const previous = select.value;
      picklistsById = new Map(result.lists.map(item => [item.picklist_id, item]));
      select.innerHTML = '<option value="">Select a Picklist...</option>';
      for (const item of result.lists) {
        const option = document.createElement("option");
        option.value = item.picklist_id;
        option.textContent = item.display_name +
          (Number(item.is_master) === 1 ? " (Master)" : "") +
          (item.archived_at ? " (Archived)" : "");
        select.appendChild(option);
      }
      if (previous && picklistsById.has(previous)) {
        select.value = previous;
      } else {
        select.value = "";
      }
      if (select.value) {
        const selected = picklistsById.get(select.value);
        selectedArchivedPicklistId = selected?.archived_at ? select.value : "";
      } else if (previous) {
        state = null;
        selectedArchivedPicklistId = "";
        render();
      }
      updatePicklistActions();
    }

    async function loadPicklist(picklistId) {
      if (!picklistId) {
        state = null;
        selectedArchivedPicklistId = "";
        render();
        return;
      }
      const selected = picklistsById.get(picklistId);
      if (selected?.archived_at) {
        state = null;
        selectedArchivedPicklistId = picklistId;
        render();
        setStatus("Archived — restore before using", "warning");
        return;
      }
      selectedArchivedPicklistId = "";
      setStatus("Loading...", "warning");
      try {
        state = await api("load", { picklist_id: picklistId });
        setStatus("Saved", "success");
        render();
      } catch (error) {
        if (error.status === 410) {
          handleArchivedPicklist();
        } else {
          showError(error.message);
          setStatus("Error", "danger");
        }
      }
    }

    function updatePicklistActions() {
      const archive = document.getElementById("archivePicklist");
      const restore = document.getElementById("restorePicklist");
      const archivedToggle = document.getElementById("showArchivedPicklists");
      const archiveNotice = document.getElementById("archiveMigrationNotice");
      for (const button of document.querySelectorAll(".sublist-settings-button")) {
        button.disabled = !state || Boolean(state.picklist.is_locked);
      }
      archivedToggle.disabled = !archiveSupported;
      archivedToggle.title = archiveSupported
        ? "Include archived Picklists in the selector."
        : "Apply migration 002 to enable Picklist archiving.";
      archiveNotice.textContent = archiveSupported
        ? ""
        : "Archiving requires migration 002.";
      archive.disabled = !archiveSupported || !state ||
        Number(state.picklist.is_master) === 1 || Boolean(state.picklist.archived_at);
      archive.title = !archiveSupported
        ? "Apply migration 002 to enable Picklist archiving."
        : state && Number(state.picklist.is_master) === 1
          ? "Make another Picklist the master before archiving this one."
          : "Archive this Picklist. It can be restored later.";
      restore.disabled = !archiveSupported || !selectedArchivedPicklistId;
    }

    async function refreshSourceData() {
      try {
        const [matchData, coprResponse, rankingResponse, aliasList, pitData, hopperCaps, eventMatchResponse] = await Promise.all([
          fetch("api/dbReadAPI.php?getAllMatchData=true").then(response => response.json()),
          fetch("api/tbaAPI.php?getCOPRs=true").then(response => response.json()),
          fetch("api/tbaAPI.php?getEventRankings=true").then(response => response.json()),
          fetch("api/dbReadAPI.php?getEventAliasNames=true").then(response => response.json()),
          fetch("api/dbReadAPI.php?getAllPitData=true").then(response => response.json()),
          fetch("api/dbReadAPI.php?getEventHopperCaps=true").then(response => response.json()),
          fetch("api/tbaAPI.php?getEventMatches=true").then(response => response.json())
        ]);
        if (!Array.isArray(matchData) || !Array.isArray(aliasList) || !Array.isArray(hopperCaps) ||
            !eventMatchResponse || !Array.isArray(eventMatchResponse.response)) {
          throw new Error("Unexpected Event Averages source data.");
        }

        climbAverages = {};
        for (const row of matchData) {
          const team = String(row.teamnumber);
          if (!climbAverages[team]) {
            climbAverages[team] = { matches: 0, total: 0 };
          }
          climbAverages[team].matches++;
          climbAverages[team].total += Number(row.endgameClimbLevel || 0);
        }
        for (const team in climbAverages) {
          climbAverages[team].average = climbAverages[team].matches
            ? climbAverages[team].total / climbAverages[team].matches
            : 0;
        }

        teamAliases = {};
        for (const alias of aliasList) {
          if (alias && alias.teamnumber != null && alias.aliasnumber != null) {
            teamAliases[String(alias.teamnumber)] = String(alias.aliasnumber).trim();
          }
        }
        hasAliases = Object.keys(teamAliases).length > 0;
        coprs = coprResponse && coprResponse.data && typeof coprResponse.data === "object"
          ? coprResponse.data
          : {};

        tbaRankings = {};
        const rankingRows = rankingResponse?.response?.rankings;
        if (Array.isArray(rankingRows)) {
          for (const ranking of rankingRows) {
            const teamKey = typeof ranking?.team_key === "string" ? ranking.team_key : "";
            const teamNumber = teamKey.replace(/^frc/i, "");
            if (teamNumber !== "") {
              tbaRankings[teamNumber] = ranking;
            }
          }
        } else {
          showError("TBA event rankings are unavailable; RP and ranking fields cannot be shown.");
        }

        const processor = new matchDataProcessor(matchData, eventMatchResponse.response, pitData, hopperCaps);
        await new Promise((resolve, reject) => {
          const request = processor.getSiteFilteredAverages(async (filteredMatches, averages) => {
            try {
              eventAverages = averages || {};
              await applyActiveSorts();
              render();
              resolve();
            } catch (error) {
              reject(error);
            }
          });
          if (request && typeof request.fail === "function") {
            request.fail(() => reject(new Error("Could not calculate Event Averages source data.")));
          }
        });
      } catch (error) {
        showError("Could not refresh scouting/TBA source data.");
      }
    }

    function naturalTeamCompare(a, b) {
      const teamA = String(a).trim().match(/^(\d+)([A-Za-z]*)$/);
      const teamB = String(b).trim().match(/^(\d+)([A-Za-z]*)$/);
      if (!teamA || !teamB) {
        return String(a).localeCompare(String(b), undefined, { numeric: true, sensitivity: "base" });
      }
      const rootA = teamA[1].replace(/^0+(?=\d)/, "");
      const rootB = teamB[1].replace(/^0+(?=\d)/, "");
      const rootCompare = rootA.length - rootB.length || rootA.localeCompare(rootB);
      if (rootCompare !== 0) return rootCompare;
      return teamA[2].toUpperCase().localeCompare(teamB[2].toUpperCase()) ||
        teamA[2].localeCompare(teamB[2]);
    }

    function getTeamScore(team) {
      const average = climbAverages[team];
      return average ? average.average : null;
    }

    function getAverageStat(averages, key) {
      const rawValue = averages?.[key]?.avg;
      if (rawValue === null || rawValue === undefined || rawValue === "") return "-";
      const value = Number(rawValue);
      return Number.isFinite(value) ? value.toFixed(1) : "-";
    }

    function getSumStat(averages, key) {
      const rawValue = averages?.[key]?.sum;
      if (rawValue === null || rawValue === undefined || rawValue === "") return "-";
      const value = Number(rawValue);
      return Number.isFinite(value) ? String(value) : "-";
    }

    function getDiedCount(averages) {
      const diedValues = averages?.died?.arr;
      if (!Array.isArray(diedValues)) {
        return "-";
      }
      return String(diedValues.slice(1).reduce((total, value) => total + (Number(value?.sum) || 0), 0));
    }

    function getTbaRanking(teamNumber) {
      return tbaRankings[String(teamNumber)] ?? tbaRankings["frc" + teamNumber] ?? null;
    }

    function getTbaNumber(teamNumber, field, decimalPlaces = 0) {
      const value = getTbaRanking(teamNumber)?.[field];
      if (value === null || value === undefined || value === "") {
        return "-";
      }
      const number = Number(value);
      return Number.isFinite(number) ? number.toFixed(decimalPlaces) : "-";
    }

    function getTbaRankingScore(teamNumber) {
      const ranking = getTbaRanking(teamNumber);
      const value = ranking?.qual_average ?? ranking?.sort_orders?.[0];
      if (value === null || value === undefined || value === "") {
        return null;
      }
      const score = Number(value);
      return Number.isFinite(score) ? score : null;
    }

    function getTbaRankingPoints(teamNumber) {
      const ranking = getTbaRanking(teamNumber);
      const matchesPlayed = Number(ranking?.matches_played);
      const rankingScore = getTbaRankingScore(teamNumber);
      return Number.isFinite(matchesPlayed) && rankingScore !== null &&
          ranking?.matches_played != null
        ? String(Math.round(matchesPlayed * rankingScore))
        : "-";
    }

    function getTbaRecord(teamNumber) {
      const record = getTbaRanking(teamNumber)?.record;
      const qualificationRecord = record?.qual ?? record?.overall ?? record;
      if (!qualificationRecord) {
        return "-";
      }
      const values = [qualificationRecord.wins, qualificationRecord.losses, qualificationRecord.ties];
      const numbers = values.map(value => value === null || value === undefined ? NaN : Number(value));
      return numbers.every(Number.isFinite) ? numbers.join("-") : "-";
    }

    function getTeamOpr(teamNumber) {
      const teamCopr = coprs[teamNumber] ?? coprs["frc" + teamNumber];
      const opr = teamCopr && typeof teamCopr === "object" ? teamCopr.totalPoints : null;
      return opr !== null && opr !== undefined && Number.isFinite(Number(opr))
        ? Number(opr)
        : null;
    }

    function getSelectableColumns() {
      const columns = [...selectableColumnDefinitions];
      const scoutingKeys = new Map();
      for (const averageData of Object.values(eventAverages)) {
        for (const [key, value] of Object.entries(averageData || {})) {
          if (standardScoutingKeys.has(key) || !value) continue;
          const metric = scoutingKeys.get(key) || { count: 0, array: false };
          if (Array.isArray(value.arr)) {
            metric.array = true;
            metric.count = Math.max(metric.count, value.arr.length);
          } else if (value.avg !== null && value.avg !== undefined && value.avg !== "" &&
              Number.isFinite(Number(value.avg))) {
            metric.count = Math.max(metric.count, 1);
          }
          scoutingKeys.set(key, metric);
        }
      }
      for (const [key, metric] of [...scoutingKeys].sort(([a], [b]) => a.localeCompare(b))) {
        const label = key.replace(/([a-z0-9])([A-Z])/g, "$1 $2")
          .replace(/_/g, " ")
          .replace(/\b\w/g, character => character.toUpperCase());
        for (let index = 0; index < metric.count; index++) {
          columns.push({
            id: "scout_" + key + (metric.array ? "_arr_" + index : ""),
            label: metric.array ? `${label} (${index})` : label,
            scoutingKey: key,
            arrayIndex: metric.array ? index : null
          });
        }
      }
      return columns;
    }

    function getPicklistSettings() {
      try {
        const settings = JSON.parse(state?.picklist?.settings_json || "{}");
        if (settings.schemaVersion !== 1 || !settings.sublists) return {};
        for (const code of sublistNames) {
          const sublist = settings.sublists[code];
          if (!sublist) continue;
          sublist.sortMode = sublist.sortMode === "sorted" ? "sorted" : "manual";
          sublist.sortDirection = sublist.sortDirection === "asc" ? "asc" : "desc";
          if (!validSortColumnId(sublist.sort)) sublist.sort = "rp";
          if (Array.isArray(sublist.visibleColumns)) {
            const supported = new Set(getSelectableColumns().map(column => column.id));
            const visible = sublist.visibleColumns.filter(column => supported.has(column));
            if (visible.length === 0 && sublist.visibleColumns.some(column =>
              column === "teamnumber" || column === "score")) {
              sublist.visibleColumns = getSelectableColumns().map(column => column.id);
              sublist.columnOrder = [...sublist.visibleColumns];
            } else {
              sublist.visibleColumns = visible;
            }
          }
        }
        return settings;
      } catch (error) {
        showError("Picklist settings are invalid; using the default visible columns.");
        return {};
      }
    }

    function validSortColumnId(columnId) {
      return ["teamnumber", "alias", "scouting_matches"].includes(columnId) ||
        getSelectableColumns().some(column => column.id === columnId);
    }

    function getSublistSortState(code) {
      const settings = getPicklistSettings();
      const sublist = settings?.sublists?.[code] || {};
      return {
        mode: sublist.sortMode === "sorted" ? "sorted" : "manual",
        column: validSortColumnId(sublist.sort) ? sublist.sort : "rp",
        direction: sublist.sortDirection === "asc" ? "asc" : "desc"
      };
    }

    function getVisibleColumns(code) {
      const available = getSelectableColumns();
      const settings = getPicklistSettings();
      const sublist = settings?.sublists?.[code];
      const configured = sublist?.visibleColumns;
      if (!Array.isArray(configured)) {
        return available;
      }
      const selected = new Set(configured);
      const order = Array.isArray(sublist.columnOrder) ? sublist.columnOrder : [];
      const byId = new Map(available.filter(column => selected.has(column.id))
        .map(column => [column.id, column]));
      return [
        ...order.filter(id => byId.has(id)).map(id => byId.get(id)),
        ...available.filter(column => byId.has(column.id) && !order.includes(column.id))
      ];
    }

    function getColumnValue(column, team, averageData) {
      switch (column.id) {
        case "tba_matches": return getTbaNumber(team.teamnumber, "matches_played");
        case "rp": return getTbaRankingPoints(team.teamnumber);
        case "ranking_score": return getTbaRankingScore(team.teamnumber)?.toFixed(2) ?? "-";
        case "rank": return getTbaNumber(team.teamnumber, "rank");
        case "record": return getTbaRecord(team.teamnumber);
        case "copr": {
          const value = getTeamOpr(team.teamnumber);
          return value === null ? "-" : value.toFixed(1);
        }
        case "died": return getDiedCount(averageData);
        case "no_show": return getSumStat(averageData, "other2");
        case "total_points": return getAverageStat(averageData, "totalMatchPoints");
        case "auton_points": return getAverageStat(averageData, "autonTotalPoints");
        case "teleop_points": return getAverageStat(averageData, "teleopTotalPoints");
        default: {
          if (!column.scoutingKey) return "-";
          if (column.arrayIndex !== null) {
            const rawValue = averageData?.[column.scoutingKey]?.arr?.[column.arrayIndex]?.avg;
            if (rawValue === null || rawValue === undefined || rawValue === "") return "-";
            const value = Number(rawValue);
            return Number.isFinite(value) ? String(value) : "-";
          }
          const key = column.scoutingKey;
          const rawValue = averageData?.[key]?.avg;
          if (rawValue === null || rawValue === undefined || rawValue === "") return "-";
          const value = Number(rawValue);
          if (!Number.isFinite(value)) return "-";
          return /point/i.test(key) ? value.toFixed(1) : String(value);
        }
      }
    }

    function getSortableColumnLabel(columnId) {
      if (columnId === "teamnumber") return "Team";
      if (columnId === "alias") return "Team Alias";
      if (columnId === "scouting_matches") return "Scouted Matches";
      return getSelectableColumns().find(column => column.id === columnId)?.label || columnId;
    }

    function getSortValue(columnId, team) {
      const averageData = eventAverages[String(team.teamnumber)];
      if (columnId === "teamnumber") return String(team.teamnumber);
      if (columnId === "alias") return teamAliases[String(team.teamnumber)] || null;
      if (columnId === "scouting_matches") {
        const value = Number(averageData?.totalMatches);
        return Number.isFinite(value) ? value : null;
      }
      if (columnId === "record") {
        const record = getTbaRecord(team.teamnumber);
        if (record === "-") return null;
        const [wins, losses, ties] = record.split("-").map(Number);
        return [wins, losses, ties];
      }
      const column = getSelectableColumns().find(item => item.id === columnId);
      if (!column) return null;
      const value = getColumnValue(column, team, averageData);
      if (value === "-") return null;
      const number = Number(value);
      return Number.isFinite(number) ? number : value;
    }

    function sortTeams(teams, columnId, direction) {
      const factor = direction === "asc" ? 1 : -1;
      return [...teams].sort((a, b) => {
        if (columnId === "teamnumber") {
          return naturalTeamCompare(a.teamnumber, b.teamnumber) * factor;
        }
        const valueA = getSortValue(columnId, a);
        const valueB = getSortValue(columnId, b);
        if (valueA === null && valueB !== null) return 1;
        if (valueB === null && valueA !== null) return -1;
        let comparison = 0;
        if (valueA !== null && valueB !== null) {
          if (Array.isArray(valueA) && Array.isArray(valueB)) {
            comparison = (valueA[0] - valueB[0]) ||
              (valueB[1] - valueA[1]) || (valueA[2] - valueB[2]);
          } else if (typeof valueA === "string" && typeof valueB === "string") {
            comparison = valueA.localeCompare(valueB, undefined, { numeric: true, sensitivity: "base" });
          } else {
            comparison = valueA - valueB;
          }
        }
        return (comparison * factor) || naturalTeamCompare(a.teamnumber, b.teamnumber);
      });
    }

    async function sortSublist(code, columnId) {
      if (!state || state.picklist.is_locked) return;
      const currentSort = getSublistSortState(code);
      const direction = currentSort.mode === "sorted" && currentSort.column === columnId
        ? (currentSort.direction === "desc" ? "asc" : "desc")
        : (columnId === "teamnumber" ? "asc" : "desc");
      const label = getSortableColumnLabel(columnId);
      if (currentSort.mode === "manual" &&
          !window.confirm(`Sort ${code} by ${label} ${direction === "desc" ? "descending" : "ascending"}? This will replace the manual order.`)) {
        return;
      }
      const teams = state.teams.filter(team => team.sublist_code === code);
      if (teams.length === 0) return;
      const teamOrder = sortTeams(teams, columnId, direction).map(team => team.teamnumber);
      setStatus("Sorting...", "warning");
      try {
        await saveSortedOrder(code, columnId, direction, teamOrder);
        render();
      } catch (error) {
        handleConflict(error);
      }
    }

    async function saveSortedOrder(code, columnId, direction, teamOrder) {
      state = await api("sort", {
        picklist_id: state.picklist.picklist_id,
        revision: state.picklist.revision,
        sublist_code: code,
        sort: columnId,
        sort_direction: direction,
        team_order: teamOrder
      }, true);
    }

    async function applyActiveSorts() {
      if (!state || state.picklist.is_locked) return;
      for (const code of sublistNames) {
        const sort = getSublistSortState(code);
        if (sort.mode !== "sorted") continue;
        const teams = state.teams.filter(team => team.sublist_code === code);
        if (!teams.length) continue;
        const teamOrder = sortTeams(teams, sort.column, sort.direction)
          .map(team => team.teamnumber);
        await saveSortedOrder(code, sort.column, sort.direction, teamOrder);
      }
    }

    function configureGrid(grid, visibleColumns) {
      if (window.matchMedia("(max-width: 991.98px)").matches) {
        grid.style.gridTemplateColumns = "";
        return;
      }
      const tracks = [
        "minmax(11rem,max-content)",
        "minmax(5.5rem,max-content)"
      ];
      if (hasAliases) tracks.push("minmax(6rem,max-content)");
      tracks.push("minmax(6rem,max-content)");
      tracks.push(...visibleColumns.map(() => "minmax(6rem,max-content)"));
      grid.style.gridTemplateColumns = tracks.join(" ");
    }

    function renderColumnHeaders(code) {
      const header = document.querySelector(`[data-sublist="${code}"] .picklist-grid-header`);
      const columns = getVisibleColumns(code);
      const sortState = getSublistSortState(code);
      header.replaceChildren();
      const rowNumberHeader = document.createElement("span");
      rowNumberHeader.className = "picklist-row-number";
      rowNumberHeader.setAttribute("role", "columnheader");
      rowNumberHeader.setAttribute("aria-label", "Team order");
      rowNumberHeader.textContent = "#";
      header.appendChild(rowNumberHeader);
      const headerContent = document.createElement("div");
      headerContent.className = "picklist-grid-header-content";
      header.appendChild(headerContent);
      const controlsHeader = document.createElement("span");
      controlsHeader.setAttribute("role", "columnheader");
      controlsHeader.textContent = "Controls";
      headerContent.appendChild(controlsHeader);
      for (const [label, id] of [["Team", "teamnumber"]]) {
        const cell = document.createElement("span");
        cell.setAttribute("role", "columnheader");
        appendSortButton(cell, label, id, sortState, code);
        headerContent.appendChild(cell);
      }
      if (hasAliases) {
        const aliasHeader = document.createElement("span");
        aliasHeader.setAttribute("role", "columnheader");
        appendSortButton(aliasHeader, "Team Alias", "alias", sortState, code);
        headerContent.appendChild(aliasHeader);
      }
      const matchesHeader = document.createElement("span");
      matchesHeader.setAttribute("role", "columnheader");
      appendSortButton(matchesHeader, "Scouted Matches", "scouting_matches", sortState, code);
      headerContent.appendChild(matchesHeader);
      for (const column of columns) {
        const cell = document.createElement("span");
        cell.setAttribute("role", "columnheader");
        appendSortButton(cell, column.label, column.id, sortState, code);
        headerContent.appendChild(cell);
      }
      configureGrid(headerContent, columns);
      return columns;
    }

    function appendSortButton(container, label, columnId, sortState, code) {
      const button = document.createElement("button");
      button.type = "button";
      button.className = "picklist-sort-button";
      button.disabled = Boolean(state?.picklist.is_locked);
      button.setAttribute("aria-label", `Sort ${code} by ${label}`);
      const words = label.trim().split(/\s+/);
      words.forEach((word, index) => {
        if (index > 0) button.appendChild(document.createElement("br"));
        button.appendChild(document.createTextNode(word));
      });
      if (sortState.mode === "sorted" && sortState.column === columnId) {
        const indicator = document.createElement("span");
        indicator.className = "sort-indicator";
        indicator.setAttribute("aria-hidden", "true");
        indicator.textContent = sortState.direction === "desc" ? "↓" : "↑";
        button.appendChild(indicator);
        button.setAttribute("aria-sort", sortState.direction === "desc" ? "descending" : "ascending");
      }
      button.addEventListener("click", () => sortSublist(code, columnId));
      container.appendChild(button);
    }

    function alignSublistColumns(code) {
      const section = document.querySelector(`[data-sublist="${code}"]`);
      const header = section.querySelector(".picklist-grid-header-content");
      const rows = [...section.querySelectorAll(".picklist-team-row")];
      const grids = [header, ...rows];
      if (window.matchMedia("(max-width: 991.98px)").matches) {
        for (const grid of grids) grid.style.gridTemplateColumns = "";
        return;
      }
      const columnCount = header.children.length;
      const minimumWidths = [176, 88, ...Array(Math.max(0, columnCount - 2)).fill(96)];
      const widths = Array.from({ length: columnCount }, (_, index) =>
        Math.ceil(Math.max(minimumWidths[index] || 96, ...grids.map(grid => Math.max(
          grid.children[index]?.scrollWidth || 0,
          grid.children[index]?.getBoundingClientRect().width || 0
        ))))
      );
      const template = widths.map(width => `${width}px`).join(" ");
      for (const grid of grids) grid.style.gridTemplateColumns = template;
    }

    function renderTeamCard(team, columns, rowNumber) {
      const entry = document.createElement("div");
      entry.className = "picklist-team-entry";
      entry.dataset.team = team.teamnumber;
      entry.setAttribute("role", "row");
      const numberCell = document.createElement("span");
      numberCell.className = "picklist-row-number";
      numberCell.setAttribute("role", "cell");
      numberCell.textContent = String(rowNumber);
      entry.appendChild(numberCell);

      const row = document.createElement("div");
      row.className = "picklist-team-row";
      row.setAttribute("role", "presentation");
      row.dataset.teamRevision = team.team_revision;
      if (team.alliance_selected) {
        row.classList.add("alliance-selected");
      }

      const averageData = eventAverages[String(team.teamnumber)];
      const isLocked = Boolean(state?.picklist.is_locked);
      row.innerHTML =
        '<span class="team-controls-cell" role="cell"><div class="team-controls">' +
          '<button class="btn drag-handle p-0" type="button" aria-label="Drag team row" title="Drag team row"><i class="bi bi-grip-vertical" aria-hidden="true"></i></button>' +
          '<label class="flag-toggle" title="Drafted"><input class="alliance-control" type="checkbox" aria-label="Drafted"><span aria-hidden="true">D</span></label>' +
          '<label class="flag-toggle' + (isLocked ? " is-disabled" : "") + '" title="Watchlist"><input class="watch-control" type="checkbox" aria-label="Watchlist" ' + (isLocked ? "disabled" : "") + '><span aria-hidden="true">W</span></label>' +
          '<select class="form-select form-select-sm move-control" aria-label="Move team to sublist" title="Move team to sublist">' +
            sublistNames.map(code => '<option value="' + code + '"' + (code === team.sublist_code ? " selected" : "") + '>' + code + '</option>').join("") +
          '</select><button class="btn btn-sm btn-outline-secondary move-button" type="button" aria-label="Move team" title="Move team" ' + (isLocked ? "disabled" : "") + '><i class="bi bi-arrow-right" aria-hidden="true"></i></button>' +
        '</div></span>';
      const teamNumberCell = document.createElement("span");
      teamNumberCell.className = "team-number-cell";
      teamNumberCell.setAttribute("role", "cell");
      teamNumberCell.innerHTML = '<button class="btn btn-link p-0 team-number" type="button"></button>';
      row.appendChild(teamNumberCell);
      row.querySelector(".team-number").textContent = team.teamnumber;
      if (hasAliases) {
        appendTeamCell(row, "Team Alias", teamAliases[String(team.teamnumber)] || "-");
      }
      appendTeamCell(row, "Scouted Matches", averageData?.totalMatches ?? "-");
      for (const column of columns) {
        appendTeamCell(row, column.label, getColumnValue(column, team, averageData));
      }
      configureGrid(row, columns);
      row.querySelector(".alliance-control").checked = team.alliance_selected;
      row.querySelector(".watch-control").checked = team.watch_list;

      row.querySelector(".team-number").addEventListener("click", () => showTeam(team.teamnumber));
      row.querySelector(".alliance-control").addEventListener("click", event => {
        event.stopPropagation();
        toggleTeamFlag("alliance", team, event.target.checked);
      });
      row.querySelector(".watch-control").addEventListener("click", event => {
        event.stopPropagation();
        toggleTeamFlag("watch", team, event.target.checked);
      });
      row.querySelector(".move-button").addEventListener("click", event => {
        event.stopPropagation();
        const sublist = row.querySelector(".move-control").value;
        moveTeam(team.teamnumber, sublist, 0, "directional");
      });
      entry.appendChild(row);
      return entry;
    }

    function appendTeamCell(row, label, value) {
      const cell = document.createElement("span");
      cell.className = "picklist-cell";
      cell.setAttribute("role", "cell");
      const mobileLabel = document.createElement("span");
      mobileLabel.className = "mobile-label";
      mobileLabel.textContent = label;
      cell.append(mobileLabel, document.createTextNode(String(value)));
      row.appendChild(cell);
    }

    function showColumnSettings(code) {
      if (!state || !sublistNames.includes(code)) return;
      settingsSublist = code;
      const settings = getPicklistSettings();
      const available = getSelectableColumns();
      const container = document.getElementById("settingsColumns");
      container.replaceChildren();
      const fieldset = document.createElement("fieldset");
      fieldset.className = "border rounded p-3 mb-3";
      const legend = document.createElement("legend");
      legend.className = "float-none w-auto px-2 fs-6 fw-bold";
      legend.textContent = code + " selectable columns";
      fieldset.appendChild(legend);
      const sublistSettings = settings.sublists?.[code] || {};
      const configured = Array.isArray(sublistSettings.visibleColumns)
        ? new Set(sublistSettings.visibleColumns)
        : new Set(available.map(column => column.id));
      for (const column of available) {
        const wrapper = document.createElement("div");
        wrapper.className = "form-check";
        const input = document.createElement("input");
        input.className = "form-check-input";
        input.type = "checkbox";
        input.value = column.id;
        input.checked = configured.has(column.id);
        input.dataset.sublist = code;
        input.id = `column-${code}-${column.id}`;
        const label = document.createElement("label");
        label.className = "form-check-label";
        label.htmlFor = input.id;
        label.textContent = column.label;
        wrapper.append(input, label);
        fieldset.appendChild(wrapper);
      }
      container.appendChild(fieldset);
      document.getElementById("settingsTitle").textContent = `${code} Settings`;
      document.getElementById("saveSettings").textContent = `Save ${code} Settings`;
      document.getElementById("settingsError").classList.add("d-none");
      new bootstrap.Modal(document.getElementById("settingsModal")).show();
    }

    function render() {
      updatePicklistActions();
      for (const code of sublistNames) {
        document.getElementById(sublistStacks[code]).replaceChildren();
        document.getElementById("count" + code).textContent = "0";
      }
      if (!state) {
        setStatus("Not loaded", "secondary");
        return;
      }

      const teamsBySublist = { "1P": [], "2P": [], "OT": [], "DNP": [] };
      for (const team of state.teams) {
        if (teamsBySublist[team.sublist_code]) {
          teamsBySublist[team.sublist_code].push(team);
        }
      }

      for (const code of sublistNames) {
        const stack = document.getElementById(sublistStacks[code]);
        const columns = renderColumnHeaders(code);
        teamsBySublist[code].forEach((team, index) => {
          stack.appendChild(renderTeamCard(team, columns, index + 1));
        });
        document.getElementById("count" + code).textContent = String(teamsBySublist[code].length);
        const sortState = getSublistSortState(code);
        const mode = document.getElementById("mode" + code);
        mode.textContent = sortState.mode === "sorted"
          ? `Sorted: ${getSortableColumnLabel(sortState.column)} ${sortState.direction === "desc" ? "↓" : "↑"}`
          : "Manual";
        mode.className = sortState.mode === "sorted" ? "badge bg-primary" : "badge bg-secondary";
        alignSublistColumns(code);
      }

      const picklist = state.picklist;
      document.getElementById("lockPicklist").textContent = picklist.is_locked ? "Unlock" : "Lock";
      document.getElementById("lockPicklist").className = picklist.is_locked
        ? "btn btn-warning"
        : "btn btn-outline-warning";
      document.getElementById("scoutingRefreshStatus").textContent = picklist.scouting_last_refresh
        ? "Last: " + picklist.scouting_last_refresh : "Never";
      document.getElementById("tbaRefreshStatus").textContent = picklist.tba_last_refresh
        ? "Last: " + picklist.tba_last_refresh : "Never";
      setStatus(picklist.is_locked ? "Locked" : "Saved", picklist.is_locked ? "warning" : "success");
      setupSortable();
    }

    function setupSortable() {
      if (!window.Sortable) {
        return;
      }
      for (const code of sublistNames) {
        const stack = document.getElementById(sublistStacks[code]);
        if (sortables[code]) {
          sortables[code].destroy();
        }
        sortables[code] = Sortable.create(stack, {
          group: "picklist",
          handle: ".drag-handle",
          animation: 150,
          ghostClass: "sortable-ghost",
          disabled: Boolean(state?.picklist.is_locked),
          onEnd: function (event) {
            if (!state) {
              return;
            }
            renumberStackRows(event.from);
            if (event.to !== event.from) {
              renumberStackRows(event.to);
            }
            const destinationCode = event.to.closest("[data-sublist]").dataset.sublist;
            const teamNumber = event.item.dataset.team;
            moveTeam(teamNumber, destinationCode, event.newIndex, "manual");
          }
        });
      }
    }

    function currentTeam(teamNumber) {
      return state ? state.teams.find(team => team.teamnumber === teamNumber) : null;
    }

    function renumberStackRows(stack) {
      Array.from(stack.children).forEach((entry, index) => {
        const numberCell = entry.querySelector(".picklist-row-number");
        if (numberCell) numberCell.textContent = String(index + 1);
      });
    }

    async function moveTeam(teamNumber, destinationCode, position, placementMode = "manual") {
      if (!state) {
        return;
      }
      const team = currentTeam(teamNumber);
      if (!team) {
        return;
      }
      if (placementMode === "directional" && team.sublist_code === destinationCode) {
        return;
      }
      setStatus("Saving...", "warning");
      try {
        state = await api("move", {
          picklist_id: state.picklist.picklist_id,
          teamnumber: teamNumber,
          sublist_code: destinationCode,
          position,
          placement_mode: placementMode,
          revision: state.picklist.revision,
          team_revision: team.team_revision
        }, true);
        setStatus("Saved", "success");
        render();
      } catch (error) {
        handleConflict(error);
      }
    }

    async function toggleTeamFlag(action, team, selected) {
      if (!state) {
        return;
      }
      setStatus("Saving...", "warning");
      try {
        state = await api(action, {
          picklist_id: state.picklist.picklist_id,
          teamnumber: team.teamnumber,
          selected,
          revision: state.picklist.revision,
          team_revision: team.team_revision
        }, true);
        setStatus("Saved", "success");
        render();
      } catch (error) {
        handleConflict(error);
      }
    }

    function handleConflict(error) {
      if (error.status === 409 && error.result.latest) {
        state = error.result.latest;
        render();
        showError("The Picklist changed while you were editing. Refresh and retry your change.");
        setStatus("Conflict", "danger");
      } else if (error.status === 410) {
        handleArchivedPicklist();
      } else if (error.status === 423) {
        showError("The Picklist is locked.");
        setStatus("Locked", "warning");
      } else {
        showError(error.message);
        setStatus("Error", "danger");
      }
    }

    function handleArchivedPicklist() {
      state = null;
      selectedArchivedPicklistId = "";
      document.getElementById("picklistSelect").value = "";
      render();
      setStatus("Picklist archived", "warning");
      refreshListSelector().catch(error => showError(error.message));
    }

    function showTeam(teamNumber) {
      const team = currentTeam(teamNumber);
      document.getElementById("teamModalTitle").textContent = "Team " + teamNumber;
      const score = getTeamScore(teamNumber);
      const opr = getTeamOpr(teamNumber);
      document.getElementById("teamModalBody").innerHTML =
        '<dl class="row mb-0">' +
          '<dt class="col-5">Sublist</dt><dd class="col-7">' + (team ? team.sublist_code : "-") + '</dd>' +
          '<dt class="col-5">Average climb</dt><dd class="col-7">' + (score === null ? "-" : score.toFixed(2)) + '</dd>' +
          '<dt class="col-5">TBA OPR</dt><dd class="col-7">' + (opr === null ? "-" : opr.toFixed(2)) + '</dd>' +
          '<dt class="col-5">Watch list</dt><dd class="col-7">' + (team && team.watch_list ? "Yes" : "No") + '</dd>' +
          '<dt class="col-5">Alliance selected</dt><dd class="col-7">' + (team && team.alliance_selected ? "Yes" : "No") + '</dd>' +
        '</dl>';
      new bootstrap.Modal(document.getElementById("teamModal")).show();
    }

    function csvEscape(value) {
      const text = value === null || value === undefined ? "" : String(value);
      return '"' + text.replace(/"/g, '""') + '"';
    }

    function downloadCsv() {
      if (!state) {
        return;
      }
      const columns = getSelectableColumns();
      const fixedHeader = ["Team", "Sublist", "Watch", "Drafted", "Average Climb"];
      if (hasAliases) fixedHeader.push("Team Alias");
      fixedHeader.push("Scouted Matches");
      const header = [...fixedHeader, ...columns.map(column => column.label)];
      const rows = [header];
      for (const code of sublistNames) {
        const teams = state.teams.filter(team => team.sublist_code === code);
        for (const team of teams) {
          const averageData = eventAverages[String(team.teamnumber)];
          const row = [
            team.teamnumber,
            code,
            team.watch_list ? "Yes" : "No",
            team.alliance_selected ? "Yes" : "No",
            getTeamScore(team.teamnumber) ?? ""
          ];
          if (hasAliases) row.push(teamAliases[String(team.teamnumber)] || "");
          row.push(averageData?.totalMatches ?? "");
          row.push(...columns.map(column => {
            const value = getColumnValue(column, team, averageData);
            return value === "-" ? "" : value;
          }));
          rows.push(row);
        }
      }
      const csv = rows.map(row => row.map(csvEscape).join(",")).join("\r\n");
      const blob = new Blob([csv], { type: "text/csv;charset=utf-8" });
      const link = document.createElement("a");
      link.href = URL.createObjectURL(blob);
      link.download = (frcEventCode || "event") + "_picklist.csv";
      link.click();
      URL.revokeObjectURL(link.href);
    }

    document.getElementById("authSubmit").addEventListener("click", authenticate);
    document.getElementById("authPassphrase").addEventListener("keydown", event => {
      if (event.key === "Enter") {
        authenticate();
      }
    });
    document.getElementById("picklistSelect").addEventListener("change", event => loadPicklist(event.target.value));
    document.getElementById("showArchivedPicklists").addEventListener("change", async event => {
      includeArchivedPicklists = event.target.checked;
      try {
        await refreshListSelector();
      } catch (error) {
        showError(error.message);
      }
    });

    document.getElementById("newPicklist").addEventListener("click", async () => {
      const name = prompt("New Picklist name:");
      if (!name) return;
      try {
        setStatus("Saving...", "warning");
        state = await api("create", { display_name: name }, true);
        await refreshListSelector();
        document.getElementById("picklistSelect").value = state.picklist.picklist_id;
        setStatus("Saved", "success");
        render();
      } catch (error) {
        showError(error.message);
      }
    });

    document.getElementById("copyPicklist").addEventListener("click", async () => {
      if (!state) return;
      const name = prompt("Copied Picklist name:");
      if (!name) return;
      try {
        state = await api("copy", {
          display_name: name,
          source_picklist_id: state.picklist.picklist_id
        }, true);
        await refreshListSelector();
        document.getElementById("picklistSelect").value = state.picklist.picklist_id;
        render();
      } catch (error) {
        showError(error.message);
      }
    });

    document.getElementById("masterPicklist").addEventListener("click", async () => {
      if (!state) return;
      try {
        state = await api("master", {
          picklist_id: state.picklist.picklist_id,
          revision: state.picklist.revision
        }, true);
        await refreshListSelector();
        render();
      } catch (error) {
        handleConflict(error);
      }
    });

    document.getElementById("archivePicklist").addEventListener("click", async () => {
      if (!state || Number(state.picklist.is_master) === 1) return;
      if (!window.confirm(`Archive "${state.picklist.display_name}"? It will be hidden from the normal Picklist list and can be restored later.`)) {
        return;
      }
      try {
        await api("archive", {
          picklist_id: state.picklist.picklist_id,
          revision: state.picklist.revision
        }, true);
        state = null;
        await refreshListSelector();
        render();
        setStatus("Picklist archived", "success");
      } catch (error) {
        if (error.status === 409 && error.result.latest) {
          state = error.result.latest;
          render();
        }
        showError(error.message === "master_picklist_cannot_be_archived"
          ? "Make another Picklist the master before archiving this one."
          : error.message);
      }
    });

    document.getElementById("restorePicklist").addEventListener("click", async () => {
      const archived = picklistsById.get(selectedArchivedPicklistId);
      if (!archived) return;
      try {
        state = await api("restore", {
          picklist_id: archived.picklist_id,
          revision: Number(archived.revision)
        }, true);
        selectedArchivedPicklistId = "";
        await refreshListSelector();
        document.getElementById("picklistSelect").value = state.picklist.picklist_id;
        render();
      } catch (error) {
        showError(error.message);
        try {
          await refreshListSelector();
        } catch (refreshError) {
          showError(refreshError.message);
        }
      }
    });

    document.getElementById("lockPicklist").addEventListener("click", async () => {
      if (!state) return;
      try {
        state = await api("lock", {
          picklist_id: state.picklist.picklist_id,
          locked: !state.picklist.is_locked,
          revision: state.picklist.revision
        }, true);
        render();
      } catch (error) {
        handleConflict(error);
      }
    });

    document.querySelectorAll(".sublist-settings-button").forEach(button => {
      button.addEventListener("click", () => {
        showColumnSettings(button.dataset.sublist);
      });
    });

    document.getElementById("saveSettings").addEventListener("click", async () => {
      if (!state || !settingsSublist) return;
      try {
        const settings = getPicklistSettings();
        settings.schemaVersion = 1;
        settings.sublists = settings.sublists || {};
        for (const code of sublistNames) {
          const sublist = settings.sublists[code] || {};
          const selected = code === settingsSublist
            ? [...document.querySelectorAll(
                `#settingsColumns input[data-sublist="${code}"]:checked`
              )].map(input => input.value)
            : Array.isArray(sublist.visibleColumns)
              ? sublist.visibleColumns
              : getSelectableColumns().map(column => column.id);
          const previousOrder = Array.isArray(sublist.columnOrder)
            ? sublist.columnOrder.filter(column => selected.includes(column))
            : [];
          sublist.visibleColumns = selected;
          sublist.columnOrder = [
            ...previousOrder.filter(column => selected.includes(column)),
            ...selected.filter(column => !previousOrder.includes(column))
          ];
          sublist.weights = sublist.weights || {};
          sublist.sort = typeof sublist.sort === "string" ? sublist.sort : "rp";
          sublist.sortMode = sublist.sortMode === "sorted" ? "sorted" : "manual";
          sublist.sortDirection = sublist.sortDirection === "asc" ? "asc" : "desc";
          sublist.tieBreak = sublist.tieBreak ?? null;
          settings.sublists[code] = sublist;
        }
        state = await api("settings", {
          picklist_id: state.picklist.picklist_id,
          revision: state.picklist.revision,
          settings
        }, true);
        bootstrap.Modal.getInstance(document.getElementById("settingsModal")).hide();
        render();
      } catch (error) {
        const errorBox = document.getElementById("settingsError");
        errorBox.textContent = error.message || "Invalid settings.";
        errorBox.classList.remove("d-none");
      }
    });

    document.getElementById("exportCsv").addEventListener("click", downloadCsv);
    document.getElementById("refreshScouting").addEventListener("click", async () => {
      if (!state) return;
      try {
        state = await api("refresh", {
          picklist_id: state.picklist.picklist_id,
          revision: state.picklist.revision,
          source: "scouting"
        }, true);
        await refreshSourceData();
        render();
      } catch (error) {
        handleConflict(error);
      }
    });
    document.getElementById("refreshTba").addEventListener("click", async () => {
      if (!state) return;
      try {
        state = await api("refresh", {
          picklist_id: state.picklist.picklist_id,
          revision: state.picklist.revision,
          source: "tba"
        }, true);
        await refreshSourceData();
        render();
      } catch (error) {
        handleConflict(error);
      }
    });

    window.addEventListener("resize", () => {
      for (const code of sublistNames) alignSublistColumns(code);
    });

    restorePicklistSession();
    pollTimer = window.setInterval(async () => {
      if (!csrf || !state) {
        return;
      }
      try {
        const selectedId = state.picklist.picklist_id;
        const latest = await api("load", { picklist_id: selectedId });
        if (latest.picklist.revision !== state.picklist.revision) {
          state = latest;
          setStatus("Updated live", "info");
          render();
        }
      } catch (error) {
        if (error.status === 401) {
          authModal.show();
        } else if (error.status === 410) {
          handleArchivedPicklist();
        }
      }
    }, 3000);
  });
</script>
