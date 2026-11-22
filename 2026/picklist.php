<?php
$title = 'Picklist';
require 'inc/header.php';
?>

<div class="container-fluid">
  <style>
    .picklist-drag-handle {
      cursor: grab;
      display: inline-block;
      padding: 0 0.25rem;
      touch-action: none;
    }

    .picklist-list {
      min-width: 0;
    }

    .picklist-list > .overflow-auto {
      width: 100%;
      min-width: 0;
      max-width: 100%;
    }

    .picklist-list .picklist-table {
      margin-left: 0;
      margin-right: 0;
    }

    .picklist-table tbody tr.picklist-dragging .picklist-drag-handle {
      cursor: grabbing;
    }

    .picklist-table tbody tr.team-unavailable {
      opacity: 0.45;
      text-decoration: line-through;
    }

    .picklist-table tbody tr {
      cursor: pointer;
    }

    .picklist-table tbody tr.picklist-empty-state {
      cursor: default;
      opacity: 0.65;
    }

    .picklist-table tbody tr.picklist-empty-state td {
      height: 3rem;
    }
  </style>

  <div class="row pt-3 mb-3 align-items-start">
    <h2 class="col-auto text-nowrap mb-3 me-3"><?php echo $title; ?></h2>
    <div class="col-auto mb-3 me-3">
      <div id="customMatch" class="accordion accordion-flush">
        <div class="accordion-item bg-secondary-subtle">
          <h2 class="accordion-header">
            <button class="accordion-button text-nowrap text-light bg-secondary" type="button" data-bs-toggle="collapse"
              data-bs-target="#filterEntry" aria-expanded="false" aria-controls="filterEntry">Match Range Filter</button>
          </h2>
          <div id="filterEntry" class="accordion-collapse collapse" data-bs-parent="#customMatch">
            <div class="input-group pt-3">
              <select id="startCompLevel" class="form-select w-auto flex-grow-0 ms-2 mb-3" aria-label="Start competition level">
                <option value="p">P</option>
                <option value="qm" selected>QM</option>
                <option value="sf">SF</option>
                <option value="f">F</option>
              </select>
              <input id="startMatchNum" class="form-control me-2 mb-3" type="text" placeholder="Start"
                aria-label="Start match number">
            </div>
            <div class="input-group">
              <select id="endCompLevel" class="form-select w-auto flex-grow-0 ms-2 mb-3" aria-label="End competition level">
                <option value="p">P</option>
                <option value="qm" selected>QM</option>
                <option value="sf">SF</option>
                <option value="f">F</option>
              </select>
              <input id="endMatchNum" class="form-control me-2 mb-3" type="text" placeholder="End"
                aria-label="End match number">
            </div>
            <button id="filterData" class="btn btn-primary btn-sm ms-2 mb-3" type="button" disabled>Filter Data</button>
          </div>
        </div>
      </div>
    </div>
    <div id="spinner" class="col-auto spinner-border ms-3 mb-3" role="status" aria-label="Loading picklist data"></div>
    <p class="col-12 text-body-secondary">Rank Available Teams by a statistic, then choose a cutoff to move that team and all lower-ranked teams into 1P. Drag teams between lists as you vet them. Click a row to mark a team unavailable during alliance selection; click it again to restore it.</p>
    <div id="loadError" class="col-12 alert alert-danger d-none" role="alert"></div>
  </div>

  <div class="row align-items-end mb-3">
    <div class="col-12 col-md-4 mb-3">
      <label for="rankBy" class="form-label">Rank Available Teams by</label>
      <select id="rankBy" class="form-select">
        <option value="totalAvg" selected>Total Points Average</option>
        <option value="totalMax">Total Points Maximum</option>
        <option value="autonAvg">Auton Points Average</option>
        <option value="teleopAvg">Teleop Points Average</option>
        <option value="autonFuelAvg">Auton Estimated Fuel Points Average</option>
        <option value="autonClimbAvg">Auton Climb Points Average</option>
        <option value="teleopFuelAvg">Teleop Estimated Fuel Points Average</option>
        <option value="defenseAvg">Defense Average</option>
      </select>
    </div>
    <div class="col-12 col-md-5 mb-3">
      <label for="cutoffTeam" class="form-label">Move this team and lower-ranked teams to 1P</label>
      <select id="cutoffTeam" class="form-select" disabled>
        <option value="">Choose cutoff team ...</option>
      </select>
    </div>
    <div class="col-12 col-md-auto mb-3">
      <button id="applyCutoff" class="btn btn-primary" type="button" disabled>Move to 1P</button>
    </div>
  </div>

  <div class="row mb-4">
    <section class="col-12" aria-labelledby="availableTeamsHeading">
      <h3 id="availableTeamsHeading">Available Teams</h3>
      <div class="overflow-auto">
        <table id="availableTeamsTable" class="picklist-table table table-striped table-bordered table-hover table-sm border-secondary text-center">
          <thead class="z-3"></thead>
          <tbody class="table-group-divider"></tbody>
        </table>
      </div>
    </section>
  </div>

  <div class="row mb-4">
    <section class="picklist-list col-12 col-xl-4 mb-4" aria-labelledby="firstPickHeading">
      <h3 id="firstPickHeading">1st Pick (1P)</h3>
      <div class="overflow-auto">
        <table id="firstPickTable" class="picklist-table table table-striped table-bordered table-hover table-sm border-secondary text-center text-nowrap">
          <thead class="z-3"></thead>
          <tbody class="table-group-divider"></tbody>
        </table>
      </div>
    </section>
    <section class="picklist-list col-12 col-xl-4 mb-4" aria-labelledby="secondPickHeading">
      <h3 id="secondPickHeading">2nd Pick (2P)</h3>
      <div class="overflow-auto">
        <table id="secondPickTable" class="picklist-table table table-striped table-bordered table-hover table-sm border-secondary text-center text-nowrap">
          <thead class="z-3"></thead>
          <tbody class="table-group-divider"></tbody>
        </table>
      </div>
    </section>
    <section class="picklist-list col-12 col-xl-4 mb-4" aria-labelledby="dnpHeading">
      <h3 id="dnpHeading">Do Not Pick (DNP)</h3>
      <div class="overflow-auto">
        <table id="dnpTable" class="picklist-table table table-striped table-bordered table-hover table-sm border-secondary text-center text-nowrap">
          <thead class="z-3"></thead>
          <tbody class="table-group-divider"></tbody>
        </table>
      </div>
    </section>
  </div>
</div>

<?php include 'inc/footer.php'; ?>

<script src="./scripts/aliasFunctions.js"></script>
<script src="./scripts/compareMatchNumbers.js"></script>
<script src="./scripts/compareTeamNumbers.js"></script>
<script src="./scripts/eventAveragesTable.js"></script>
<script src="./scripts/matchDataProcessor.js"></script>
<script src="./scripts/rebuiltFuelEstimates.js"></script>
<script src="./scripts/sortFrcTables.js"></script>
<script>
  function parseJsonResponse(response) {
    return (typeof response === "string") ? JSON.parse(response) : response;
  }

  function showLoadError(message) {
    const error = document.getElementById("loadError");
    error.textContent = message;
    error.classList.remove("d-none");
    document.getElementById("spinner").classList.add("d-none");
  }

  document.addEventListener("DOMContentLoaded", function() {
    const tableIds = {
      available: "availableTeamsTable",
      firstPick: "firstPickTable",
      secondPick: "secondPickTable",
      dnp: "dnpTable"
    };
    const bucketNames = ["firstPick", "secondPick", "dnp"];
    const sortColumnOffsets = {
      totalAvg: 5,
      totalMax: 6,
      autonAvg: 7,
      teleopAvg: 9,
      autonFuelAvg: 11,
      autonClimbAvg: 13,
      teleopFuelAvg: 15,
      defenseAvg: 17
    };
    const filterButton = document.getElementById("filterData");
    const cutoffSelect = document.getElementById("cutoffTeam");
    const cutoffButton = document.getElementById("applyCutoff");
    let bucketOrder = {
      firstPick: [],
      secondPick: [],
      dnp: []
    };
    const unavailableTeams = new Set();
    let draggedRow = null;
    let eventData;
    let latestRender = 0;

    function getTeamNumber(row) {
      return row.cells[0].querySelector("a")?.textContent.trim() || "";
    }

    function getAllVisibleTeamNumbers() {
      const teams = new Set();
      for (const tableId of Object.values(tableIds)) {
        for (const row of document.querySelectorAll(`#${tableId} tbody tr`)) {
          if (!row.classList.contains("picklist-empty-state")) {
            teams.add(getTeamNumber(row));
          }
        }
      }
      return teams;
    }

    function syncPicklistState() {
      const visibleTeams = getAllVisibleTeamNumbers();

      for (const tableId of Object.values(tableIds)) {
        for (const row of document.querySelectorAll(`#${tableId} tbody tr`)) {
          if (row.classList.contains("picklist-empty-state")) {
            continue;
          }

          const teamNum = getTeamNumber(row);
          if (row.classList.contains("team-unavailable")) {
            unavailableTeams.add(teamNum);
          } else {
            unavailableTeams.delete(teamNum);
          }
        }
      }

      for (const bucket of bucketNames) {
        const bucketRows = Array.from(
          document.querySelectorAll(`#${tableIds[bucket]} tbody tr:not(.picklist-empty-state)`),
          getTeamNumber
        );
        const hiddenRows = bucketOrder[bucket].filter(teamNum => !visibleTeams.has(teamNum));
        bucketOrder[bucket] = [...hiddenRows, ...bucketRows];

      }
    }

    function updateUnavailableState(row, isUnavailable) {
      const teamNum = getTeamNumber(row);
      row.classList.toggle("team-unavailable", isUnavailable);

      const checkbox = row.cells[0].querySelector("input[type=checkbox]");
      if (checkbox) {
        checkbox.checked = isUnavailable;
      }

      if (isUnavailable) {
        unavailableTeams.add(teamNum);
      } else {
        unavailableTeams.delete(teamNum);
      }
    }

    function addAvailabilityControls() {
      for (const tableId of Object.values(tableIds)) {
        const tbody = document.querySelector(`#${tableId} tbody`);
        for (const row of tbody.rows) {
          if (row.classList.contains("picklist-empty-state")) {
            continue;
          }

          const teamNum = getTeamNumber(row);
          if (!row.cells[0].querySelector(".picklist-drag-handle")) {
            const handle = document.createElement("span");
            handle.className = "picklist-drag-handle";
            handle.textContent = "↕";
            handle.setAttribute("aria-hidden", "true");
            handle.draggable = true;
            handle.title = "Drag to move team";
            row.cells[0].prepend(handle);
          }

          if (!row.cells[0].querySelector("input[type=checkbox]")) {
            const checkbox = document.createElement("input");
            checkbox.type = "checkbox";
            checkbox.className = "form-check-input me-2";
            checkbox.setAttribute("aria-label", `Mark team ${teamNum} unavailable`);
            row.cells[0].prepend(checkbox);
          }

          const unavailable = unavailableTeams.has(teamNum);
          row.classList.toggle("team-unavailable", unavailable);
          row.cells[0].querySelector("input[type=checkbox]").checked = unavailable;
        }
      }
    }

    function sortAvailableRows() {
      const tbody = document.querySelector(`#${tableIds.available} tbody`);
      const aliasOffset = eventData.aliases.length > 0 ? 1 : 0;
      const sortColumn = sortColumnOffsets[document.getElementById("rankBy").value] + aliasOffset;
      const rows = Array.from(tbody.rows);

      rows.sort((a, b) => {
        const valueA = Number.parseFloat(a.cells[sortColumn].textContent);
        const valueB = Number.parseFloat(b.cells[sortColumn].textContent);
        const validA = Number.isFinite(valueA);
        const validB = Number.isFinite(valueB);

        if (validA !== validB) {
          return validA ? -1 : 1;
        }
        return validA ? valueB - valueA : 0;
      });

      tbody.replaceChildren(...rows);
    }

    function updateCutoffOptions() {
      const previousValue = cutoffSelect.value;
      cutoffSelect.replaceChildren(new Option("Choose cutoff team ...", ""));
      const rows = document.querySelectorAll(`#${tableIds.available} tbody tr:not(.picklist-empty-state)`);

      for (const row of rows) {
        const teamNum = getTeamNumber(row);
        cutoffSelect.add(new Option(teamNum, teamNum));
      }

      cutoffSelect.disabled = rows.length === 0;
      cutoffSelect.value = Array.from(cutoffSelect.options).some(option => option.value === previousValue)
        ? previousValue
        : "";
      cutoffButton.disabled = !cutoffSelect.value;
    }

    function updateEmptyListRows() {
      const headers = document.querySelectorAll(`#${tableIds.available} thead tr:last-child th`).length;

      for (const [listName, tableId] of Object.entries(tableIds)) {
        const tbody = document.querySelector(`#${tableId} tbody`);
        const rows = Array.from(tbody.rows).filter(row => !row.classList.contains("picklist-empty-state"));
        const emptyRow = tbody.querySelector(".picklist-empty-state");

        if (rows.length === 0 && !emptyRow) {
          const row = tbody.insertRow();
          row.className = "picklist-empty-state";
          const cell = row.insertCell();
          cell.colSpan = headers || 1;
          cell.textContent = listName === "available"
            ? "No teams available"
            : "Drop teams here";
        } else if (rows.length > 0 && emptyRow) {
          emptyRow.remove();
        }
      }
    }

    function renderPicklistRows(filteredAverages) {
      syncPicklistState();
      insertEventAveragesBody(
        tableIds.available,
        filteredAverages,
        eventData.coprs,
        eventData.aliases,
        eventData.pit,
        [],
        false
      );

      const headerHtml = document.querySelector(`#${tableIds.available} thead`).innerHTML;
      const rowsByTeam = new Map();
      for (const row of document.querySelectorAll(`#${tableIds.available} tbody tr`)) {
        rowsByTeam.set(getTeamNumber(row), row);
      }

      for (const bucket of bucketNames) {
        const tbody = document.querySelector(`#${tableIds[bucket]} tbody`);
        document.querySelector(`#${tableIds[bucket]} thead`).innerHTML = headerHtml;
        tbody.replaceChildren();

        for (const teamNum of bucketOrder[bucket]) {
          const row = rowsByTeam.get(teamNum);
          if (row) {
            tbody.appendChild(row);
            rowsByTeam.delete(teamNum);
          }
        }
      }

      sortAvailableRows();
      addAvailabilityControls();
      updateCutoffOptions();
      updateEmptyListRows();
    }

    for (const [listName, tableId] of Object.entries(tableIds)) {
      const tbody = document.querySelector(`#${tableId} tbody`);
      tbody.addEventListener("dragstart", function(event) {
        if (!(event.target instanceof Element) || !event.target.closest(".picklist-drag-handle")) {
          event.preventDefault();
          return;
        }

        draggedRow = event.target.closest("tr");
        draggedRow.classList.add("picklist-dragging");
        event.dataTransfer.effectAllowed = "move";
        event.dataTransfer.setData("text/plain", getTeamNumber(draggedRow));
      });

      tbody.addEventListener("dragend", function() {
        draggedRow?.classList.remove("picklist-dragging");
        draggedRow = null;
      });

      tbody.addEventListener("dragover", function(event) {
        if (draggedRow) {
          event.preventDefault();
          event.dataTransfer.dropEffect = "move";
        }
      });

      tbody.addEventListener("drop", function(event) {
        if (!draggedRow) {
          return;
        }

        event.preventDefault();
        if (listName === "available" && draggedRow.parentElement === tbody) {
          return;
        }

        const targetRow = event.target instanceof Element ? event.target.closest("tr") : null;
        if (targetRow && targetRow !== draggedRow && !targetRow.classList.contains("picklist-empty-state")) {
          const targetBounds = targetRow.getBoundingClientRect();
          const insertBefore = event.clientY < targetBounds.top + targetBounds.height / 2;
          targetRow.parentElement.insertBefore(draggedRow, insertBefore ? targetRow : targetRow.nextSibling);
        } else {
          tbody.appendChild(draggedRow);
        }

        if (listName === "available") {
          sortAvailableRows();
        }

        syncPicklistState();
        updateEmptyListRows();
        updateCutoffOptions();
      });

      tbody.addEventListener("change", function(event) {
        if (event.target.matches("input[type=checkbox]")) {
          updateUnavailableState(event.target.closest("tr"), event.target.checked);
        }
      });

      tbody.addEventListener("click", function(event) {
        const row = event.target.closest("tr");
        if (!row || row.classList.contains("picklist-empty-state") || event.target.closest("a, input, .picklist-drag-handle")) {
          return;
        }

        updateUnavailableState(row, !row.classList.contains("team-unavailable"));
      });
    }

    Promise.all([
      $.get("api/dbReadAPI.php", { getEventAliasNames: true }).then(parseJsonResponse),
      $.get("api/tbaAPI.php", { getCOPRs: true }).then(parseJsonResponse),
      $.get("api/dbReadAPI.php", { getAllMatchData: true }).then(parseJsonResponse),
      $.get("api/dbReadAPI.php", { getAllPitData: true }).then(parseJsonResponse),
      $.get("api/dbReadAPI.php", { getEventHopperCaps: true }).then(parseJsonResponse),
      $.get("api/tbaAPI.php", { getEventMatches: true }).then(parseJsonResponse)
    ]).then(function([aliases, coprResponse, matchData, pitData, hopperCaps, eventMatches]) {
      if (!Array.isArray(aliases) ||
          !isJsonRecord(coprResponse) || !isJsonObjectOrArray(coprResponse.data) ||
          !Array.isArray(matchData) || !isJsonObjectOrArray(pitData) ||
          !Array.isArray(hopperCaps) ||
          !isJsonRecord(eventMatches) || !Array.isArray(eventMatches.response)) {
        throw new Error("The event averages response has an unexpected format. Check the database and TBA configuration, then reload.");
      }

      eventData = {
        aliases: aliases,
        coprs: coprResponse.data,
        matches: matchData,
        pit: pitData,
        hopperCaps: hopperCaps,
        tbaMatches: eventMatches.response
      };

      insertEventAveragesHeader(tableIds.available, eventData.aliases);
      for (const bucket of bucketNames) {
        document.querySelector(`#${tableIds[bucket]} thead`).innerHTML =
          document.querySelector(`#${tableIds.available} thead`).innerHTML;
      }

      filterButton.disabled = false;
      document.getElementById("rankBy").addEventListener("change", function() {
        syncPicklistState();
        sortAvailableRows();
        updateCutoffOptions();
        updateEmptyListRows();
      });
      cutoffSelect.addEventListener("change", function() {
        cutoffButton.disabled = !this.value;
      });
      cutoffButton.addEventListener("click", function() {
        const rows = Array.from(document.querySelectorAll(`#${tableIds.available} tbody tr`));
        const cutoffIndex = rows.findIndex(row => getTeamNumber(row) === cutoffSelect.value);
        if (cutoffIndex < 0) {
          return;
        }

        const firstPickBody = document.querySelector(`#${tableIds.firstPick} tbody`);
        for (const row of rows.slice(cutoffIndex)) {
          const teamNum = getTeamNumber(row);
          for (const bucket of bucketNames) {
            bucketOrder[bucket] = bucketOrder[bucket].filter(item => item !== teamNum);
          }

          firstPickBody.appendChild(row);
        }

        updateEmptyListRows();
        syncPicklistState();
        updateCutoffOptions();
      });
      renderAverages(null, null);
    }).catch(function(error) {
      console.error("Unable to load event averages:", error);
      showLoadError(error.message || "Unable to load event averages. Check the database and TBA connections, then reload.");
    });

    function renderAverages(startMatch, endMatch) {
      const renderId = ++latestRender;
      document.getElementById("loadError").classList.add("d-none");
      document.getElementById("spinner").classList.remove("d-none");

      const processor = new matchDataProcessor(
        eventData.matches,
        eventData.tbaMatches,
        eventData.pit,
        eventData.hopperCaps
      );

      if (startMatch !== null && endMatch !== null) {
        processor.filterMatchRange(startMatch, endMatch);
      }

      processor.getSiteFilteredAverages(function(filteredMatchData, filteredAverages) {
        if (renderId !== latestRender) {
          return;
        }

        renderPicklistRows(filteredAverages);
        document.getElementById("spinner").classList.add("d-none");
      }).fail(function(error) {
        if (renderId !== latestRender) {
          return;
        }

        console.error("Unable to load event match filters:", error);
        showLoadError("Unable to load the event match filters from the database. Check the connection and try again.");
      });
    }

    filterButton.addEventListener("click", function() {
      const startNumber = document.getElementById("startMatchNum").value.trim();
      const endNumber = document.getElementById("endMatchNum").value.trim();

      if (Boolean(startNumber) !== Boolean(endNumber)) {
        latestRender++;
        showLoadError("Enter both a start and end match number to filter the table.");
        return;
      }

      const startMatch = startNumber
        ? document.getElementById("startCompLevel").value + startNumber
        : null;
      const endMatch = endNumber
        ? document.getElementById("endCompLevel").value + endNumber
        : null;

      renderAverages(startMatch, endMatch);
    });
  });
</script>
<?php include 'inc/end.php'; ?>
