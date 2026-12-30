<?php

declare(strict_types=1);

require_once "dbHandler.php";

const PICKLIST_SESSION_IDLE_TIMEOUT_SECONDS = 900;

header("Content-Type: application/json");

$db = new dbHandler();
$dbConfig = $db->readDbConfig();
$eventCode = $dbConfig["eventcode"];
$requestEventCode = $_GET["eventCode"] ?? $_POST["eventCode"] ?? null;
if (is_string($requestEventCode) && preg_match('/^[A-Za-z0-9_-]{1,10}$/', $requestEventCode))
{
  $eventCode = $requestEventCode;
}

$rawBody = file_get_contents("php://input");
$body = is_string($rawBody) && $rawBody !== "" ? json_decode($rawBody, true) : null;
if (!is_array($body))
{
  $body = $_POST;
}

session_set_cookie_params([
  "httponly" => true,
  "secure" => (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off"),
  "samesite" => "Strict"
]);
session_start();
if (empty($_SESSION["picklist_csrf"]))
{
  $_SESSION["picklist_csrf"] = bin2hex(random_bytes(32));
}

function respond(int $status, array $data): void
{
  http_response_code($status);
  echo json_encode($data);
  exit;
}

function tableName(array $dbConfig, string $key): string
{
  $name = $dbConfig[$key] ?? "";
  if (!preg_match('/^[A-Za-z0-9_]+$/', $name))
  {
    respond(500, ["error" => "missing_table_configuration", "key" => $key]);
  }
  return $name;
}

function requireAuthenticated(): void
{
  if (!refreshAuthenticatedSession())
  {
    respond(401, ["error" => "authentication_required", "csrf" => $_SESSION["picklist_csrf"]]);
  }
}

function refreshAuthenticatedSession(): bool
{
  if (empty($_SESSION["picklist_authenticated"]))
  {
    return false;
  }

  $lastActivity = (int) ($_SESSION["picklist_last_activity"] ?? 0);
  if ($lastActivity > 0 && time() - $lastActivity >= PICKLIST_SESSION_IDLE_TIMEOUT_SECONDS)
  {
    unset(
      $_SESSION["picklist_authenticated"],
      $_SESSION["picklist_username"],
      $_SESSION["picklist_last_activity"]
    );
    $_SESSION["picklist_csrf"] = bin2hex(random_bytes(32));
    return false;
  }

  $_SESSION["picklist_last_activity"] = time();
  return true;
}

function requireCsrf(): void
{
  $supplied = $_SERVER["HTTP_X_CSRF_TOKEN"] ?? ($_POST["csrf"] ?? null);
  if (!is_string($supplied) || !hash_equals((string) $_SESSION["picklist_csrf"], $supplied))
  {
    respond(403, ["error" => "csrf_validation_failed"]);
  }
}

function getPassphraseHash(): ?string
{
  $hash = getenv("PICKLIST_PASSPHRASE_HASH");
  if (is_string($hash) && $hash !== "")
  {
    if ((password_get_info($hash)["algo"] ?? null) === null)
    {
      error_log("Picklist authentication configuration error: PICKLIST_PASSPHRASE_HASH is not a recognized password hash.");
      return null;
    }
    return $hash;
  }

  $configuredFile = getenv("PICKLIST_PASSPHRASE_FILE");
  if (!is_string($configuredFile) || $configuredFile === "")
  {
    error_log("Picklist authentication configuration error: neither PICKLIST_PASSPHRASE_HASH nor PICKLIST_PASSPHRASE_FILE is set; PHP SAPI: " . PHP_SAPI . ".");
    return null;
  }
  if (!is_file($configuredFile) || !is_readable($configuredFile))
  {
    error_log("Picklist authentication configuration error: PICKLIST_PASSPHRASE_FILE does not identify a readable file.");
    return null;
  }

  $configured = parse_ini_file($configuredFile, false, INI_SCANNER_RAW);
  if (!is_array($configured))
  {
    error_log("Picklist authentication configuration error: passphrase INI file could not be parsed.");
    return null;
  }
  $value = is_array($configured) ? ($configured["passphrase_hash"] ?? null) : null;
  if (!is_string($value) || $value === "")
  {
    error_log("Picklist authentication configuration error: passphrase_hash is missing or empty in the configured INI file.");
    return null;
  }
  if ((password_get_info($value)["algo"] ?? null) === null)
  {
    error_log("Picklist authentication configuration error: passphrase_hash is not a recognized password hash.");
    return null;
  }

  return $value;
}

function defaultSettings(): array
{
  $selectableColumns = [
    "tba_matches",
    "rp",
    "ranking_score",
    "rank",
    "record",
    "copr",
    "died",
    "no_show",
    "total_points",
    "auton_points",
    "teleop_points"
  ];
  $sublistSettings = [];
  foreach (["1P", "2P", "OT", "DNP"] as $code)
  {
    $sublistSettings[$code] = [
      "visibleColumns" => $selectableColumns,
      "columnOrder" => $selectableColumns,
      "weights" => (object) [],
      "sort" => "rp",
      "sortMode" => "manual",
      "sortDirection" => "desc",
      "tieBreak" => null
    ];
  }
  return ["schemaVersion" => 1, "sublists" => $sublistSettings];
}

function validSelectableColumn(string $column): bool
{
  static $knownColumns = [
    "tba_matches", "rp", "ranking_score", "rank", "record", "copr",
    "died", "no_show", "total_points", "auton_points", "teleop_points",
    "teamnumber", "score"
  ];
  return in_array($column, $knownColumns, true)
    || (bool) preg_match('/^scout_[A-Za-z][A-Za-z0-9_]*$/', $column);
}

function validSortColumn(string $column): bool
{
  return in_array($column, ["teamnumber", "alias", "scouting_matches"], true)
    || validSelectableColumn($column);
}

function validateSettings(mixed $settings): bool
{
  if (!is_array($settings) || ($settings["schemaVersion"] ?? null) !== 1 || !is_array($settings["sublists"] ?? null))
  {
    return false;
  }
  foreach (["1P", "2P", "OT", "DNP"] as $code)
  {
    $sublist = $settings["sublists"][$code] ?? null;
    if (!is_array($sublist))
    {
      return false;
    }
    if (!is_array($sublist["visibleColumns"] ?? null) || !is_array($sublist["columnOrder"] ?? null))
    {
      return false;
    }
    foreach (["visibleColumns", "columnOrder"] as $field)
    {
      foreach ($sublist[$field] as $column)
      {
        if (!is_string($column) || !validSelectableColumn($column))
        {
          return false;
        }
      }
      if (count($sublist[$field]) !== count(array_unique($sublist[$field])))
      {
        return false;
      }
    }
    if (!is_array($sublist["weights"] ?? null))
    {
      return false;
    }
    foreach ($sublist["weights"] as $weight)
    {
      if (!is_numeric($weight) || (float) $weight < 0)
      {
        return false;
      }
    }
    if (!is_string($sublist["sort"] ?? null))
    {
      return false;
    }
    if (isset($sublist["sortMode"]) && !in_array($sublist["sortMode"], ["manual", "sorted"], true))
    {
      return false;
    }
    if (isset($sublist["sortDirection"]) && !in_array($sublist["sortDirection"], ["asc", "desc"], true))
    {
      return false;
    }
  }
  return true;
}

function validTeamIdentity(string $team): bool
{
  return (bool) preg_match('/^[0-9]+[A-Za-z]*$/', $team);
}

$action = $_GET["action"] ?? ($body["action"] ?? null);
if (!is_string($action))
{
  respond(400, ["error" => "missing_action"]);
}

if ($action === "session")
{
  $authenticated = refreshAuthenticatedSession();
  respond(200, [
    "authenticated" => $authenticated,
    "csrf" => $authenticated ? $_SESSION["picklist_csrf"] : null
  ]);
}

if ($action === "auth")
{
  $lockoutUntil = (int) ($_SESSION["picklist_lockout_until"] ?? 0);
  if ($lockoutUntil > time())
  {
    respond(429, [
      "error" => "too_many_attempts",
      "retry_after" => $lockoutUntil - time()
    ]);
  }
  if ($lockoutUntil > 0)
  {
    unset($_SESSION["picklist_lockout_until"], $_SESSION["picklist_failed_attempts"]);
  }

  $attempts = (int) ($_SESSION["picklist_failed_attempts"] ?? 0);
  $passphrase = $body["passphrase"] ?? null;
  $hash = getPassphraseHash();
  if ($hash === null)
  {
    respond(503, ["error" => "authentication_unavailable"]);
  }
  if (!is_string($passphrase) || !password_verify($passphrase, $hash))
  {
    $attempts++;
    $_SESSION["picklist_failed_attempts"] = $attempts;
    if ($attempts === 1 || $attempts === 5)
    {
      error_log("Picklist authentication rejected a passphrase; failed attempts in this session: " . $attempts . "; PHP SAPI: " . PHP_SAPI . ".");
    }
    if ($attempts >= 5)
    {
      $_SESSION["picklist_lockout_until"] = time() + 900;
      error_log("Picklist authentication session entered a 15-minute cooldown.");
      respond(429, ["error" => "too_many_attempts", "retry_after" => 900]);
    }
    respond(401, ["error" => "invalid_passphrase"]);
  }
  $_SESSION["picklist_authenticated"] = true;
  $_SESSION["picklist_last_activity"] = time();
  $_SESSION["picklist_failed_attempts"] = 0;
  unset($_SESSION["picklist_lockout_until"]);
  $username = $body["username"] ?? null;
  $_SESSION["picklist_username"] = is_string($username) && trim($username) !== ""
    ? substr(trim($username), 0, 50)
    : "unknown";
  session_regenerate_id(true);
  respond(200, ["authenticated" => true, "csrf" => $_SESSION["picklist_csrf"]]);
}

requireAuthenticated();

$conn = $db->connectToDB();
if ($conn === null)
{
  respond(500, ["error" => "database_connection_failed"]);
}

$picklistsTable = tableName($dbConfig, "pickliststable");
$teamsTable = tableName($dbConfig, "picklistteamstable");
$operationsTable = tableName($dbConfig, "picklistoperationstable");
$matchTable = tableName($dbConfig, "datatable");
$pitTable = tableName($dbConfig, "pittable");
$aliasTable = tableName($dbConfig, "aliastable");
$archiveColumnStatement = $conn->prepare(
  "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = 'archived_at'"
);
$archiveColumnStatement->execute(["table" => $picklistsTable]);
$archiveSupported = (int) $archiveColumnStatement->fetchColumn() > 0;
$archiveColumn = $archiveSupported ? ", archived_at" : "";

function getList(PDO $conn, string $picklistsTable, string $teamsTable, string $picklistId, string $eventCode): array
{
  $picklistStatement = $conn->prepare("SELECT * FROM $picklistsTable WHERE picklist_id = :id AND eventcode = :event");
  $picklistStatement->execute(["id" => $picklistId, "event" => $eventCode]);
  $picklist = $picklistStatement->fetch();
  if (!$picklist)
  {
    respond(404, ["error" => "picklist_not_found"]);
  }

  $teamStatement = $conn->prepare(
    "SELECT picklist_id, eventcode, teamnumber, sublist_code, position,
            watch_list, alliance_selected, team_revision
     FROM $teamsTable
     WHERE picklist_id = :id AND eventcode = :event
     ORDER BY sublist_code, position"
  );
  $teamStatement->execute(["id" => $picklistId, "event" => $eventCode]);
  $teams = $teamStatement->fetchAll();
  foreach ($teams as &$team)
  {
    $team["watch_list"] = (bool) $team["watch_list"];
    $team["alliance_selected"] = (bool) $team["alliance_selected"];
  }
  unset($team);

  return ["picklist" => $picklist, "teams" => $teams];
}

function rejectArchivedPicklist(PDO $conn, array $picklist): void
{
  if (array_key_exists("archived_at", $picklist) && $picklist["archived_at"] !== null)
  {
    $conn->rollBack();
    respond(410, ["error" => "picklist_archived"]);
  }
}

function appendOperation(PDO $conn, string $operationsTable, string $picklistId, string $eventCode, int $revision, string $operationType, array $details, ?string $requestId = null): string
{
  $operationId = $requestId !== null && preg_match('/^[A-Za-z0-9_-]{1,64}$/', $requestId)
    ? $requestId
    : bin2hex(random_bytes(16));
  $statement = $conn->prepare(
    "INSERT INTO $operationsTable
      (operation_id, picklist_id, eventcode, revision, username_tag, operation_type, change_details)
     VALUES (:operation_id, :picklist_id, :eventcode, :revision, :username_tag, :operation_type, :change_details)"
  );
  $statement->execute([
    "operation_id" => $operationId,
    "picklist_id" => $picklistId,
    "eventcode" => $eventCode,
    "revision" => $revision,
    "username_tag" => $_SESSION["picklist_username"] ?? "unknown",
    "operation_type" => $operationType,
    "change_details" => json_encode($details, JSON_UNESCAPED_SLASHES)
  ]);
  return $operationId;
}

function conflict(PDO $conn, string $picklistsTable, string $teamsTable, string $picklistId, string $eventCode): void
{
  $latest = getList($conn, $picklistsTable, $teamsTable, $picklistId, $eventCode);
  respond(409, ["error" => "revision_conflict", "latest" => $latest]);
}

function renumberSublist(PDO $conn, string $teamsTable, string $picklistId, string $eventCode, string $sublistCode): void
{
  $statement = $conn->prepare(
    "SELECT teamnumber FROM $teamsTable
     WHERE picklist_id = :id AND eventcode = :event AND sublist_code = :sublist
     ORDER BY position, teamnumber"
  );
  $statement->execute(["id" => $picklistId, "event" => $eventCode, "sublist" => $sublistCode]);
  $teams = $statement->fetchAll();
  $update = $conn->prepare(
    "UPDATE $teamsTable SET position = :position WHERE picklist_id = :id AND eventcode = :event
     AND teamnumber = :team"
  );
  foreach ($teams as $index => $team)
  {
    $update->execute([
      "position" => $index,
      "id" => $picklistId,
      "event" => $eventCode,
      "team" => $team["teamnumber"]
    ]);
  }
}

function renumberSublistInOrder(PDO $conn, string $teamsTable, string $picklistId, string $eventCode, string $sublistCode, array $orderedTeams): void
{
  $tempUpdate = $conn->prepare(
    "UPDATE $teamsTable SET position = :position, team_revision = team_revision + 1
     WHERE picklist_id = :id AND eventcode = :event AND teamnumber = :team"
  );
  foreach ($orderedTeams as $index => $teamNumber)
  {
    $tempUpdate->execute([
      "position" => 100000 + $index,
      "id" => $picklistId,
      "event" => $eventCode,
      "team" => $teamNumber
    ]);
  }

  $finalUpdate = $conn->prepare(
    "UPDATE $teamsTable SET position = :position
     WHERE picklist_id = :id AND eventcode = :event AND teamnumber = :team"
  );
  foreach ($orderedTeams as $index => $teamNumber)
  {
    $finalUpdate->execute([
      "position" => $index,
      "id" => $picklistId,
      "event" => $eventCode,
      "team" => $teamNumber
    ]);
  }

}

function resolveTeamIdentity(PDO $conn, string $aliasTable, string $eventCode, string $team): ?string
{
  $team = trim($team);
  if (!validTeamIdentity($team))
  {
    return null;
  }
  if (!preg_match('/^(997[0-9]|998[0-9]|999[0-9])$/', $team))
  {
    return $team;
  }
  $statement = $conn->prepare(
    "SELECT teamnumber FROM $aliasTable WHERE eventcode = :event AND aliasnumber = :alias LIMIT 1"
  );
  $statement->execute(["event" => $eventCode, "alias" => $team]);
  $row = $statement->fetch();
  return is_array($row) ? $row["teamnumber"] : null;
}

if ($action === "list")
{
  $includeArchived = $archiveSupported && !empty($body["include_archived"]);
  $query = "SELECT * FROM $picklistsTable WHERE eventcode = :event";
  if (!$includeArchived && $archiveSupported)
  {
    $query .= " AND archived_at IS NULL";
  }
  $query .= $archiveSupported
    ? " ORDER BY (archived_at IS NOT NULL), is_master DESC, updated_at DESC"
    : " ORDER BY is_master DESC, updated_at DESC";
  $statement = $conn->prepare($query);
  $statement->execute(["event" => $eventCode]);
  $lists = $statement->fetchAll();
  if (!$archiveSupported)
  {
    foreach ($lists as &$list)
    {
      $list["archived_at"] = null;
    }
    unset($list);
  }
  respond(200, [
    "lists" => $lists,
    "archive_supported" => $archiveSupported
  ]);
}

if ($action === "load")
{
  $picklistId = $body["picklist_id"] ?? null;
  if (!is_string($picklistId) || $picklistId === "")
  {
    respond(400, ["error" => "picklist_id_required"]);
  }
  if ($archiveSupported)
  {
    $archivedStatement = $conn->prepare(
      "SELECT archived_at FROM $picklistsTable WHERE picklist_id = :id AND eventcode = :event"
    );
    $archivedStatement->execute(["id" => $picklistId, "event" => $eventCode]);
    $picklist = $archivedStatement->fetch();
    if (!$picklist)
    {
      respond(404, ["error" => "picklist_not_found"]);
    }
    if ($picklist["archived_at"] !== null)
    {
      respond(410, ["error" => "picklist_archived"]);
    }
  }
  respond(200, getList($conn, $picklistsTable, $teamsTable, $picklistId, $eventCode));
}

if ($action === "roster")
{
  $teams = [];
  foreach ([$matchTable, $pitTable] as $sourceTable)
  {
    $statement = $conn->prepare("SELECT DISTINCT teamnumber FROM $sourceTable WHERE eventcode = :event");
    $statement->execute(["event" => $eventCode]);
    foreach ($statement->fetchAll() as $row)
    {
      $team = resolveTeamIdentity($conn, $aliasTable, $eventCode, (string) $row["teamnumber"]);
      if ($team !== null)
      {
        $teams[$team] = $team;
      }
    }
  }
  $sorted = array_values($teams);
  usort($sorted, function (string $a, string $b): int
  {
    $integerA = preg_match('/^[0-9]+$/', $a) === 1;
    $integerB = preg_match('/^[0-9]+$/', $b) === 1;
    if ($integerA !== $integerB)
    {
      return $integerA ? -1 : 1;
    }
    return strnatcasecmp($a, $b);
  });
  respond(200, ["teams" => $sorted]);
}

requireCsrf();

$requestId = is_string($body["request_id"] ?? null) ? (string) $body["request_id"] : null;
if ($requestId !== null && preg_match('/^[A-Za-z0-9_-]{1,64}$/', $requestId))
{
  $operationStatement = $conn->prepare(
    "SELECT operation_id, picklist_id FROM $operationsTable WHERE operation_id = :operation_id"
  );
  $operationStatement->execute(["operation_id" => $requestId]);
  $existingOperation = $operationStatement->fetch();
  if ($existingOperation)
  {
    respond(200, getList(
      $conn,
      $picklistsTable,
      $teamsTable,
      (string) $existingOperation["picklist_id"],
      $eventCode
    ));
  }
}

if ($action === "archive" || $action === "restore")
{
  if (!$archiveSupported)
  {
    respond(503, ["error" => "picklist_archive_migration_required"]);
  }
  $picklistId = $body["picklist_id"] ?? null;
  $revision = $body["revision"] ?? null;
  if (!is_string($picklistId) || (!is_int($revision) && !ctype_digit((string) $revision)))
  {
    respond(400, ["error" => "invalid_archive_request"]);
  }
  $revision = (int) $revision;

  $conn->beginTransaction();
  try
  {
    $statement = $conn->prepare(
      "SELECT revision, is_master, archived_at FROM $picklistsTable
       WHERE picklist_id = :id AND eventcode = :event FOR UPDATE"
    );
    $statement->execute(["id" => $picklistId, "event" => $eventCode]);
    $picklist = $statement->fetch();
    if (!$picklist)
    {
      $conn->rollBack();
      respond(404, ["error" => "picklist_not_found"]);
    }
    if ((int) $picklist["revision"] !== $revision)
    {
      $conn->rollBack();
      conflict($conn, $picklistsTable, $teamsTable, $picklistId, $eventCode);
    }

    if ($action === "archive")
    {
      if ($picklist["archived_at"] !== null)
      {
        $conn->rollBack();
        respond(409, ["error" => "picklist_already_archived"]);
      }
      if ((int) $picklist["is_master"] === 1)
      {
        $conn->rollBack();
        respond(409, ["error" => "master_picklist_cannot_be_archived"]);
      }
      $update = $conn->prepare(
        "UPDATE $picklistsTable SET archived_at = CURRENT_TIMESTAMP, revision = :revision,
         updated_at = CURRENT_TIMESTAMP WHERE picklist_id = :id AND eventcode = :event"
      );
      $operationType = "archive";
      $details = ["archived" => true];
    }
    else
    {
      if ($picklist["archived_at"] === null)
      {
        $conn->rollBack();
        respond(409, ["error" => "picklist_not_archived"]);
      }
      $update = $conn->prepare(
        "UPDATE $picklistsTable SET archived_at = NULL, revision = :revision,
         updated_at = CURRENT_TIMESTAMP WHERE picklist_id = :id AND eventcode = :event"
      );
      $operationType = "restore";
      $details = ["archived" => false];
    }

    $newRevision = $revision + 1;
    $update->execute([
      "revision" => $newRevision,
      "id" => $picklistId,
      "event" => $eventCode
    ]);
    appendOperation($conn, $operationsTable, $picklistId, $eventCode, $newRevision, $operationType, $details, $requestId);
    $conn->commit();
    respond(200, getList($conn, $picklistsTable, $teamsTable, $picklistId, $eventCode));
  }
  catch (Throwable $e)
  {
    if ($conn->inTransaction())
    {
      $conn->rollBack();
    }
    error_log("Picklist archive/restore failed: " . $e->getMessage());
    respond(500, ["error" => "operation_failed"]);
  }
}

if ($action === "create" || $action === "copy")
{
  $displayName = trim((string) ($body["display_name"] ?? ""));
  if ($displayName === "")
  {
    respond(400, ["error" => "display_name_required"]);
  }

  $conn->beginTransaction();
  try
  {
    $sourceTeams = [];
    $settings = defaultSettings();
    if ($action === "copy")
    {
      $sourceId = $body["source_picklist_id"] ?? null;
      if (!is_string($sourceId) || $sourceId === "")
      {
        throw new InvalidArgumentException("source_picklist_id_required");
      }
      $sourceStatement = $conn->prepare(
        "SELECT * FROM $picklistsTable WHERE picklist_id = :id AND eventcode = :event" .
        ($archiveSupported ? " AND archived_at IS NULL" : "") . " FOR UPDATE"
      );
      $sourceStatement->execute(["id" => $sourceId, "event" => $eventCode]);
      $source = $sourceStatement->fetch();
      if (!$source)
      {
        throw new InvalidArgumentException("source_picklist_not_found");
      }
      $settings = json_decode((string) $source["settings_json"], true);
      if (!validateSettings($settings))
      {
        throw new RuntimeException("invalid_source_settings");
      }
      $sourceTeamStatement = $conn->prepare(
        "SELECT teamnumber, sublist_code, position, watch_list, alliance_selected
         FROM $teamsTable WHERE picklist_id = :id AND eventcode = :event
         ORDER BY sublist_code, position"
      );
      $sourceTeamStatement->execute(["id" => $sourceId, "event" => $eventCode]);
      $sourceTeams = $sourceTeamStatement->fetchAll();
    }
    else
    {
      $positions = [];
      foreach ([$matchTable, $pitTable] as $sourceTable)
      {
        $rosterStatement = $conn->prepare("SELECT DISTINCT teamnumber FROM $sourceTable WHERE eventcode = :event");
        $rosterStatement->execute(["event" => $eventCode]);
        foreach ($rosterStatement->fetchAll() as $row)
        {
          $team = resolveTeamIdentity($conn, $aliasTable, $eventCode, (string) $row["teamnumber"]);
          if ($team !== null)
          {
            $positions[$team] = $team;
          }
        }
      }
      $rosterTeams = array_values($positions);
      usort($rosterTeams, function (string $a, string $b): int
      {
        $integerA = preg_match('/^[0-9]+$/', $a) === 1;
        $integerB = preg_match('/^[0-9]+$/', $b) === 1;
        if ($integerA !== $integerB)
        {
          return $integerA ? -1 : 1;
        }
        return strnatcasecmp($a, $b);
      });
      $sourceTeams = [];
      foreach ($rosterTeams as $index => $team)
      {
        $sourceTeams[] = [
          "teamnumber" => $team,
          "sublist_code" => "1P",
          "position" => $index,
          "watch_list" => 0,
          "alliance_selected" => 0
        ];
      }
    }

    $picklistId = bin2hex(random_bytes(16));
    $settingsJson = json_encode($settings, JSON_UNESCAPED_SLASHES);
    $insert = $conn->prepare(
      "INSERT INTO $picklistsTable
        (picklist_id, eventcode, display_name, creator_username_tag, is_master, settings_schema_version, settings_json, revision)
       VALUES (:id, :event, :name, :creator, 0, 1, :settings, 0)"
    );
    $insert->execute([
      "id" => $picklistId,
      "event" => $eventCode,
      "name" => $displayName,
      "creator" => $_SESSION["picklist_username"] ?? "unknown",
      "settings" => $settingsJson
    ]);

    $teamInsert = $conn->prepare(
      "INSERT INTO $teamsTable
        (picklist_id, eventcode, teamnumber, sublist_code, position, watch_list, alliance_selected, team_revision)
       VALUES (:id, :event, :team, :sublist, :position, :watch, :alliance, 0)"
    );
    foreach ($sourceTeams as $team)
    {
      $teamValues = [
        "id" => $picklistId,
        "event" => $eventCode,
        "team" => $team["teamnumber"],
        "sublist" => $team["sublist_code"],
        "position" => $team["position"],
        "watch" => (int) $team["watch_list"],
        "alliance" => (int) $team["alliance_selected"]
      ];
      $teamInsert->execute($teamValues);
    }
    appendOperation($conn, $operationsTable, $picklistId, $eventCode, 0, $action === "copy" ? "copy" : "create", [
      "display_name" => $displayName
    ], $requestId);
    $conn->commit();
    respond(200, getList($conn, $picklistsTable, $teamsTable, $picklistId, $eventCode));
  }
  catch (InvalidArgumentException $e)
  {
    if ($conn->inTransaction())
    {
      $conn->rollBack();
    }
    respond(400, ["error" => $e->getMessage()]);
  }
  catch (Throwable $e)
  {
    if ($conn->inTransaction())
    {
      $conn->rollBack();
    }
    error_log("Picklist create/copy failed: " . $e->getMessage());
    respond(500, ["error" => "operation_failed"]);
  }
}

if ($action === "move")
{
  $picklistId = $body["picklist_id"] ?? null;
  $teamNumber = isset($body["teamnumber"]) ? trim((string) $body["teamnumber"]) : "";
  $destination = $body["sublist_code"] ?? null;
  $position = $body["position"] ?? null;
  $placementMode = $body["placement_mode"] ?? "manual";
  $revision = $body["revision"] ?? null;
  $teamRevision = $body["team_revision"] ?? null;
  if (!is_string($picklistId) || !validTeamIdentity($teamNumber) ||
      !in_array($destination, ["1P", "2P", "OT", "DNP"], true) ||
      !in_array($placementMode, ["manual", "directional"], true) ||
      !is_int($position) && !ctype_digit((string) $position) ||
      !is_int($revision) && !ctype_digit((string) $revision) ||
      !is_int($teamRevision) && !ctype_digit((string) $teamRevision))
  {
    respond(400, ["error" => "invalid_move_request"]);
  }

  $position = (int) $position;
  $revision = (int) $revision;
  $teamRevision = (int) $teamRevision;

  $conn->beginTransaction();
  try
  {
    $picklistStatement = $conn->prepare(
      "SELECT revision, is_locked, settings_json$archiveColumn FROM $picklistsTable WHERE picklist_id = :id AND eventcode = :event FOR UPDATE"
    );
    $picklistStatement->execute(["id" => $picklistId, "event" => $eventCode]);
    $picklist = $picklistStatement->fetch();
    if (!$picklist)
    {
      $conn->rollBack();
      respond(404, ["error" => "picklist_not_found"]);
    }
    rejectArchivedPicklist($conn, $picklist);
    if ((int) $picklist["is_locked"] === 1)
    {
      $conn->rollBack();
      respond(423, ["error" => "picklist_locked", "latest" => getList($conn, $picklistsTable, $teamsTable, $picklistId, $eventCode)]);
    }
    if ((int) $picklist["revision"] !== $revision)
    {
      $conn->rollBack();
      conflict($conn, $picklistsTable, $teamsTable, $picklistId, $eventCode);
    }

    $teamStatement = $conn->prepare(
      "SELECT sublist_code, position, team_revision FROM $teamsTable
       WHERE picklist_id = :id AND eventcode = :event AND teamnumber = :team FOR UPDATE"
    );
    $teamStatement->execute(["id" => $picklistId, "event" => $eventCode, "team" => $teamNumber]);
    $team = $teamStatement->fetch();
    if (!$team)
    {
      $conn->rollBack();
      respond(404, ["error" => "team_not_in_picklist"]);
    }
    if ((int) $team["team_revision"] !== $teamRevision)
    {
      $conn->rollBack();
      conflict($conn, $picklistsTable, $teamsTable, $picklistId, $eventCode);
    }

    $sourceCode = (string) $team["sublist_code"];
    if ($placementMode === "directional" && $sourceCode === $destination)
    {
      $conn->commit();
      respond(200, getList($conn, $picklistsTable, $teamsTable, $picklistId, $eventCode));
    }

    $destinationCountStatement = $conn->prepare(
      "SELECT COUNT(*) FROM $teamsTable WHERE picklist_id = :id AND eventcode = :event AND sublist_code = :sublist"
    );
    $destinationCountStatement->execute(["id" => $picklistId, "event" => $eventCode, "sublist" => $destination]);
    $destinationCount = (int) $destinationCountStatement->fetchColumn();
    if ($placementMode === "directional")
    {
      $sublistOrder = ["1P", "2P", "OT", "DNP"];
      $sourceIndex = array_search($sourceCode, $sublistOrder, true);
      $destinationIndex = array_search($destination, $sublistOrder, true);
      $position = $sourceIndex < $destinationIndex ? 0 : $destinationCount;
    }
    else
    {
      $position = max(0, min($position, $destination === $sourceCode ? $destinationCount - 1 : $destinationCount));
    }

    $sourceTeams = [];
    $destinationTeams = [];
    $sublistStatement = $conn->prepare(
      "SELECT teamnumber, sublist_code FROM $teamsTable
       WHERE picklist_id = :id AND eventcode = :event
       AND sublist_code IN ('1P', '2P', 'OT', 'DNP')
       ORDER BY sublist_code, position"
    );
    $sublistStatement->execute(["id" => $picklistId, "event" => $eventCode]);
    foreach ($sublistStatement->fetchAll() as $row)
    {
      $code = (string) $row["sublist_code"];
      $team = (string) $row["teamnumber"];
      if ($team === $teamNumber)
      {
        continue;
      }
      if ($code === $sourceCode)
      {
        $sourceTeams[] = $team;
      }
      if ($code === $destination)
      {
        $destinationTeams[] = $team;
      }
    }

    array_splice($destinationTeams, $position, 0, [$teamNumber]);
    if ($sourceCode === $destination)
    {
      $sourceTeams = $destinationTeams;
    }

    $update = $conn->prepare(
      "UPDATE $teamsTable SET sublist_code = :sublist, position = :position, team_revision = team_revision + 1
       WHERE picklist_id = :id AND eventcode = :event AND teamnumber = :team"
    );
    $update->execute([
      "sublist" => $destination,
      "position" => 200000,
      "id" => $picklistId,
      "event" => $eventCode,
      "team" => $teamNumber
    ]);
    if ($sourceCode !== $destination)
    {
      renumberSublistInOrder($conn, $teamsTable, $picklistId, $eventCode, $sourceCode, $sourceTeams);
    }
    renumberSublistInOrder($conn, $teamsTable, $picklistId, $eventCode, $destination, $destinationTeams);

    $settings = json_decode((string) $picklist["settings_json"], true);
    if (!validateSettings($settings))
    {
      throw new RuntimeException("invalid_picklist_settings");
    }
    $settings["sublists"][$sourceCode]["sortMode"] = "manual";
    $settings["sublists"][$destination]["sortMode"] = "manual";
    $newRevision = $revision + 1;
    $revisionUpdate = $conn->prepare(
      "UPDATE $picklistsTable SET settings_json = :settings, revision = :revision, updated_at = CURRENT_TIMESTAMP
       WHERE picklist_id = :id AND eventcode = :event"
    );
    $revisionUpdate->execute([
      "settings" => json_encode($settings, JSON_UNESCAPED_SLASHES),
      "revision" => $newRevision,
      "id" => $picklistId,
      "event" => $eventCode
    ]);
    appendOperation($conn, $operationsTable, $picklistId, $eventCode, $newRevision, "move", [
      "teamnumber" => $teamNumber,
      "source" => $sourceCode,
      "destination" => $destination,
      "position" => $position
    ], $requestId);
    $conn->commit();
    respond(200, getList($conn, $picklistsTable, $teamsTable, $picklistId, $eventCode));
  }
  catch (Throwable $e)
  {
    if ($conn->inTransaction())
    {
      $conn->rollBack();
    }
    error_log("Picklist move failed: " . $e->getMessage());
    respond(500, ["error" => "operation_failed"]);
  }
}

if ($action === "sort")
{
  $picklistId = $body["picklist_id"] ?? null;
  $sublistCode = $body["sublist_code"] ?? null;
  $teamOrder = $body["team_order"] ?? null;
  $sortColumn = $body["sort"] ?? null;
  $sortDirection = $body["sort_direction"] ?? null;
  $revision = $body["revision"] ?? null;
  if (!is_string($picklistId) ||
      !in_array($sublistCode, ["1P", "2P", "OT", "DNP"], true) ||
      !is_array($teamOrder) ||
      !is_string($sortColumn) || !validSortColumn($sortColumn) ||
      !in_array($sortDirection, ["asc", "desc"], true) ||
      (!is_int($revision) && !ctype_digit((string) $revision)))
  {
    respond(400, ["error" => "invalid_sort_request"]);
  }
  $revision = (int) $revision;

  $conn->beginTransaction();
  try
  {
    $statement = $conn->prepare(
      "SELECT revision, is_locked, settings_json$archiveColumn FROM $picklistsTable
       WHERE picklist_id = :id AND eventcode = :event FOR UPDATE"
    );
    $statement->execute(["id" => $picklistId, "event" => $eventCode]);
    $picklist = $statement->fetch();
    if (!$picklist)
    {
      $conn->rollBack();
      respond(404, ["error" => "picklist_not_found"]);
    }
    rejectArchivedPicklist($conn, $picklist);
    if ((int) $picklist["is_locked"] === 1)
    {
      $conn->rollBack();
      respond(423, ["error" => "picklist_locked"]);
    }
    if ((int) $picklist["revision"] !== $revision)
    {
      $conn->rollBack();
      conflict($conn, $picklistsTable, $teamsTable, $picklistId, $eventCode);
    }

    $teamStatement = $conn->prepare(
      "SELECT teamnumber FROM $teamsTable
       WHERE picklist_id = :id AND eventcode = :event AND sublist_code = :sublist
       ORDER BY position FOR UPDATE"
    );
    $teamStatement->execute([
      "id" => $picklistId,
      "event" => $eventCode,
      "sublist" => $sublistCode
    ]);
    $existingTeams = array_map("strval", $teamStatement->fetchAll(PDO::FETCH_COLUMN));
    $requestedTeams = [];
    foreach ($teamOrder as $teamNumber)
    {
      if (!is_string($teamNumber) || !validTeamIdentity($teamNumber) || isset($requestedTeams[$teamNumber]))
      {
        $conn->rollBack();
        respond(400, ["error" => "invalid_sort_team_order"]);
      }
      $requestedTeams[$teamNumber] = $teamNumber;
    }
    $existingSet = array_fill_keys($existingTeams, true);
    if (count($requestedTeams) !== count($existingSet) ||
        array_diff_key($requestedTeams, $existingSet) ||
        array_diff_key($existingSet, $requestedTeams))
    {
      $conn->rollBack();
      respond(400, ["error" => "invalid_sort_team_order"]);
    }

    $settings = json_decode((string) $picklist["settings_json"], true);
    if (!validateSettings($settings))
    {
      throw new RuntimeException("invalid_picklist_settings");
    }
    renumberSublistInOrder($conn, $teamsTable, $picklistId, $eventCode, $sublistCode, array_values($requestedTeams));
    $settings["sublists"][$sublistCode]["sortMode"] = "sorted";
    $settings["sublists"][$sublistCode]["sort"] = $sortColumn;
    $settings["sublists"][$sublistCode]["sortDirection"] = $sortDirection;

    $newRevision = $revision + 1;
    $update = $conn->prepare(
      "UPDATE $picklistsTable SET settings_json = :settings, revision = :revision,
       updated_at = CURRENT_TIMESTAMP WHERE picklist_id = :id AND eventcode = :event"
    );
    $update->execute([
      "settings" => json_encode($settings, JSON_UNESCAPED_SLASHES),
      "revision" => $newRevision,
      "id" => $picklistId,
      "event" => $eventCode
    ]);
    appendOperation($conn, $operationsTable, $picklistId, $eventCode, $newRevision, "sort", [
      "sublist_code" => $sublistCode,
      "sort" => $sortColumn,
      "sort_direction" => $sortDirection,
      "team_order" => array_values($requestedTeams)
    ], $requestId);
    $conn->commit();
    respond(200, getList($conn, $picklistsTable, $teamsTable, $picklistId, $eventCode));
  }
  catch (Throwable $e)
  {
    if ($conn->inTransaction())
    {
      $conn->rollBack();
    }
    error_log("Picklist sort failed: " . $e->getMessage());
    respond(500, ["error" => "operation_failed"]);
  }
}

if ($action === "settings")
{
  $picklistId = $body["picklist_id"] ?? null;
  $revision = $body["revision"] ?? null;
  $settings = $body["settings"] ?? null;
  if (!is_string($picklistId) || (!is_int($revision) && !ctype_digit((string) $revision)) || !validateSettings($settings))
  {
    respond(400, ["error" => "invalid_settings_request"]);
  }

  $conn->beginTransaction();
  try
  {
    $statement = $conn->prepare(
      "SELECT revision, is_locked$archiveColumn FROM $picklistsTable WHERE picklist_id = :id AND eventcode = :event FOR UPDATE"
    );
    $statement->execute(["id" => $picklistId, "event" => $eventCode]);
    $picklist = $statement->fetch();
    if (!$picklist)
    {
      $conn->rollBack();
      respond(404, ["error" => "picklist_not_found"]);
    }
    rejectArchivedPicklist($conn, $picklist);
    if ((int) $picklist["is_locked"] === 1)
    {
      $conn->rollBack();
      respond(423, ["error" => "picklist_locked"]);
    }
    if ((int) $picklist["revision"] !== (int) $revision)
    {
      $conn->rollBack();
      conflict($conn, $picklistsTable, $teamsTable, $picklistId, $eventCode);
    }
    $newRevision = (int) $revision + 1;
    $update = $conn->prepare(
      "UPDATE $picklistsTable SET settings_json = :settings, settings_schema_version = 1,
       revision = :revision, updated_at = CURRENT_TIMESTAMP
       WHERE picklist_id = :id AND eventcode = :event"
    );
    $update->execute([
      "settings" => json_encode($settings, JSON_UNESCAPED_SLASHES),
      "revision" => $newRevision,
      "id" => $picklistId,
      "event" => $eventCode
    ]);
    appendOperation($conn, $operationsTable, $picklistId, $eventCode, $newRevision, "settings", ["settings" => $settings], $requestId);
    $conn->commit();
    respond(200, getList($conn, $picklistsTable, $teamsTable, $picklistId, $eventCode));
  }
  catch (Throwable $e)
  {
    if ($conn->inTransaction())
    {
      $conn->rollBack();
    }
    error_log("Picklist settings update failed: " . $e->getMessage());
    respond(500, ["error" => "operation_failed"]);
  }
}

if ($action === "lock" || $action === "alliance" || $action === "watch")
{
  $picklistId = $body["picklist_id"] ?? null;
  $revision = $body["revision"] ?? null;
  if (!is_string($picklistId) || (!is_int($revision) && !ctype_digit((string) $revision)))
  {
    respond(400, ["error" => "invalid_request"]);
  }
  $revision = (int) $revision;

  $conn->beginTransaction();
  try
  {
    $statement = $conn->prepare(
      "SELECT revision, is_locked$archiveColumn FROM $picklistsTable WHERE picklist_id = :id AND eventcode = :event FOR UPDATE"
    );
    $statement->execute(["id" => $picklistId, "event" => $eventCode]);
    $picklist = $statement->fetch();
    if (!$picklist)
    {
      $conn->rollBack();
      respond(404, ["error" => "picklist_not_found"]);
    }
    rejectArchivedPicklist($conn, $picklist);
    if ((int) $picklist["revision"] !== $revision)
    {
      $conn->rollBack();
      conflict($conn, $picklistsTable, $teamsTable, $picklistId, $eventCode);
    }

    $newRevision = $revision;
    if ($action === "lock")
    {
      $locked = !empty($body["locked"]) ? 1 : 0;
      $update = $conn->prepare(
        "UPDATE $picklistsTable SET is_locked = :locked, revision = revision + 1,
         updated_at = CURRENT_TIMESTAMP WHERE picklist_id = :id AND eventcode = :event"
      );
      $update->execute(["locked" => $locked, "id" => $picklistId, "event" => $eventCode]);
      $newRevision++;
      appendOperation($conn, $operationsTable, $picklistId, $eventCode, $newRevision, "lock", ["locked" => (bool) $locked], $requestId);
    }
    else
    {
      $teamNumber = isset($body["teamnumber"]) ? trim((string) $body["teamnumber"]) : "";
      $teamRevision = $body["team_revision"] ?? null;
      if (!validTeamIdentity($teamNumber) || (!is_int($teamRevision) && !ctype_digit((string) $teamRevision)))
      {
        $conn->rollBack();
        respond(400, ["error" => "invalid_team_request"]);
      }
      if ($action === "watch" && (int) $picklist["is_locked"] === 1)
      {
        $conn->rollBack();
        respond(423, ["error" => "picklist_locked"]);
      }

      $teamStatement = $conn->prepare(
        "SELECT team_revision FROM $teamsTable
         WHERE picklist_id = :id AND eventcode = :event AND teamnumber = :team FOR UPDATE"
      );
      $teamStatement->execute(["id" => $picklistId, "event" => $eventCode, "team" => $teamNumber]);
      $team = $teamStatement->fetch();
      if (!$team)
      {
        $conn->rollBack();
        respond(404, ["error" => "team_not_in_picklist"]);
      }
      if ((int) $team["team_revision"] !== (int) $teamRevision)
      {
        $conn->rollBack();
        conflict($conn, $picklistsTable, $teamsTable, $picklistId, $eventCode);
      }

      $column = $action === "watch" ? "watch_list" : "alliance_selected";
      $value = !empty($body["selected"]) ? 1 : 0;
      $update = $conn->prepare(
        "UPDATE $teamsTable SET $column = :value, team_revision = team_revision + 1
         WHERE picklist_id = :id AND eventcode = :event AND teamnumber = :team"
      );
      $update->execute([
        "value" => $value,
        "id" => $picklistId,
        "event" => $eventCode,
        "team" => $teamNumber
      ]);
      $newRevision++;
      $revisionUpdate = $conn->prepare(
        "UPDATE $picklistsTable SET revision = :revision, updated_at = CURRENT_TIMESTAMP
         WHERE picklist_id = :id AND eventcode = :event"
      );
      $revisionUpdate->execute(["revision" => $newRevision, "id" => $picklistId, "event" => $eventCode]);
      appendOperation($conn, $operationsTable, $picklistId, $eventCode, $newRevision, $action, [
        "teamnumber" => $teamNumber,
        "selected" => (bool) $value
      ], $requestId);
    }

    $conn->commit();
    respond(200, getList($conn, $picklistsTable, $teamsTable, $picklistId, $eventCode));
  }
  catch (Throwable $e)
  {
    if ($conn->inTransaction())
    {
      $conn->rollBack();
    }
    error_log("Picklist lock/team update failed: " . $e->getMessage());
    respond(500, ["error" => "operation_failed"]);
  }
}

if ($action === "reorder")
{
  $picklistId = $body["picklist_id"] ?? null;
  $revision = $body["revision"] ?? null;
  $sublistCode = $body["sublist_code"] ?? null;
  $teamOrder = $body["team_order"] ?? null;
  if (!is_string($picklistId) ||
      (!is_int($revision) && !ctype_digit((string) $revision)) ||
      !in_array($sublistCode, ["1P", "2P", "OT", "DNP"], true) ||
      !is_array($teamOrder))
  {
    respond(400, ["error" => "invalid_reorder_request"]);
  }

  $revision = (int) $revision;
  $conn->beginTransaction();
  try
  {
    $statement = $conn->prepare(
      "SELECT revision, is_locked$archiveColumn FROM $picklistsTable WHERE picklist_id = :id AND eventcode = :event FOR UPDATE"
    );
    $statement->execute(["id" => $picklistId, "event" => $eventCode]);
    $picklist = $statement->fetch();
    if (!$picklist)
    {
      $conn->rollBack();
      respond(404, ["error" => "picklist_not_found"]);
    }
    rejectArchivedPicklist($conn, $picklist);
    if ((int) $picklist["is_locked"] === 1)
    {
      $conn->rollBack();
      respond(423, ["error" => "picklist_locked"]);
    }
    if ((int) $picklist["revision"] !== $revision)
    {
      $conn->rollBack();
      conflict($conn, $picklistsTable, $teamsTable, $picklistId, $eventCode);
    }

    $existingStatement = $conn->prepare(
      "SELECT teamnumber FROM $teamsTable
       WHERE picklist_id = :id AND eventcode = :event AND sublist_code = :sublist
       ORDER BY position"
    );
    $existingStatement->execute(["id" => $picklistId, "event" => $eventCode, "sublist" => $sublistCode]);
    $existing = array_map(
      fn(array $row): string => (string) $row["teamnumber"],
      $existingStatement->fetchAll()
    );
    $requested = [];
    foreach ($teamOrder as $teamNumber)
    {
      $teamNumber = is_string($teamNumber) ? trim($teamNumber) : "";
      if (!validTeamIdentity($teamNumber) || in_array($teamNumber, $requested, true))
      {
        $conn->rollBack();
        respond(400, ["error" => "invalid_team_order"]);
      }
      $requested[] = $teamNumber;
    }
    sort($existing);
    sort($requested);
    if ($existing !== $requested)
    {
      $conn->rollBack();
      respond(400, ["error" => "team_order_must_include_all_sublist_teams"]);
    }

    renumberSublistInOrder($conn, $teamsTable, $picklistId, $eventCode, $sublistCode, $teamOrder);
    $newRevision = $revision + 1;
    $revisionUpdate = $conn->prepare(
      "UPDATE $picklistsTable SET revision = :revision, updated_at = CURRENT_TIMESTAMP
       WHERE picklist_id = :id AND eventcode = :event"
    );
    $revisionUpdate->execute(["revision" => $newRevision, "id" => $picklistId, "event" => $eventCode]);
    appendOperation($conn, $operationsTable, $picklistId, $eventCode, $newRevision, "reorder", [
      "sublist_code" => $sublistCode,
      "team_order" => $teamOrder
    ], $requestId);
    $conn->commit();
    respond(200, getList($conn, $picklistsTable, $teamsTable, $picklistId, $eventCode));
  }
  catch (Throwable $e)
  {
    if ($conn->inTransaction())
    {
      $conn->rollBack();
    }
    error_log("Picklist reorder failed: " . $e->getMessage());
    respond(500, ["error" => "operation_failed"]);
  }
}

if ($action === "refresh")
{
  $picklistId = $body["picklist_id"] ?? null;
  $revision = $body["revision"] ?? null;
  $source = $body["source"] ?? null;
  if (!is_string($picklistId) ||
      (!is_int($revision) && !ctype_digit((string) $revision)) ||
      !in_array($source, ["scouting", "tba"], true))
  {
    respond(400, ["error" => "invalid_refresh_request"]);
  }

  $conn->beginTransaction();
  try
  {
    $statement = $conn->prepare(
      "SELECT revision, is_locked$archiveColumn FROM $picklistsTable WHERE picklist_id = :id AND eventcode = :event FOR UPDATE"
    );
    $statement->execute(["id" => $picklistId, "event" => $eventCode]);
    $picklist = $statement->fetch();
    if (!$picklist)
    {
      $conn->rollBack();
      respond(404, ["error" => "picklist_not_found"]);
    }
    rejectArchivedPicklist($conn, $picklist);
    if ((int) $picklist["is_locked"] === 1)
    {
      $conn->rollBack();
      respond(423, ["error" => "picklist_locked"]);
    }
    if ((int) $picklist["revision"] !== (int) $revision)
    {
      $conn->rollBack();
      conflict($conn, $picklistsTable, $teamsTable, $picklistId, $eventCode);
    }

    $newRevision = (int) $revision + 1;
    $column = $source === "scouting" ? "scouting_last_refresh" : "tba_last_refresh";
    $update = $conn->prepare(
      "UPDATE $picklistsTable SET $column = CURRENT_TIMESTAMP, revision = :revision,
       updated_at = CURRENT_TIMESTAMP WHERE picklist_id = :id AND eventcode = :event"
    );
    $update->execute(["revision" => $newRevision, "id" => $picklistId, "event" => $eventCode]);
    appendOperation($conn, $operationsTable, $picklistId, $eventCode, $newRevision, "refresh", [
      "source" => $source,
      "refreshed_at" => gmdate("Y-m-d H:i:s")
    ], $requestId);
    $conn->commit();
    respond(200, getList($conn, $picklistsTable, $teamsTable, $picklistId, $eventCode));
  }
  catch (Throwable $e)
  {
    if ($conn->inTransaction())
    {
      $conn->rollBack();
    }
    error_log("Picklist refresh failed: " . $e->getMessage());
    respond(500, ["error" => "operation_failed"]);
  }
}

if ($action === "master")
{
  $picklistId = $body["picklist_id"] ?? null;
  $revision = $body["revision"] ?? null;
  if (!is_string($picklistId) || (!is_int($revision) && !ctype_digit((string) $revision)))
  {
    respond(400, ["error" => "invalid_request"]);
  }
  $conn->beginTransaction();
  try
  {
    $statement = $conn->prepare(
      "SELECT revision$archiveColumn FROM $picklistsTable WHERE picklist_id = :id AND eventcode = :event FOR UPDATE"
    );
    $statement->execute(["id" => $picklistId, "event" => $eventCode]);
    $picklist = $statement->fetch();
    if (!$picklist)
    {
      $conn->rollBack();
      respond(404, ["error" => "picklist_not_found"]);
    }
    rejectArchivedPicklist($conn, $picklist);
    if ((int) $picklist["revision"] !== (int) $revision)
    {
      $conn->rollBack();
      conflict($conn, $picklistsTable, $teamsTable, $picklistId, $eventCode);
    }
    $clear = $conn->prepare("UPDATE $picklistsTable SET is_master = 0 WHERE eventcode = :event");
    $clear->execute(["event" => $eventCode]);
    $newRevision = (int) $revision + 1;
    $set = $conn->prepare(
      "UPDATE $picklistsTable SET is_master = 1, revision = :revision, updated_at = CURRENT_TIMESTAMP
       WHERE picklist_id = :id AND eventcode = :event"
    );
    $set->execute(["revision" => $newRevision, "id" => $picklistId, "event" => $eventCode]);
    appendOperation($conn, $operationsTable, $picklistId, $eventCode, $newRevision, "master", ["is_master" => true], $requestId);
    $conn->commit();
    respond(200, getList($conn, $picklistsTable, $teamsTable, $picklistId, $eventCode));
  }
  catch (Throwable $e)
  {
    if ($conn->inTransaction())
    {
      $conn->rollBack();
    }
    error_log("Picklist master update failed: " . $e->getMessage());
    respond(500, ["error" => "operation_failed"]);
  }
}

respond(400, ["error" => "unknown_action"]);
