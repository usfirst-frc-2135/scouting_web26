CREATE TABLE IF NOT EXISTS scouting2026_picklists (
  picklist_id VARCHAR(36) NOT NULL PRIMARY KEY,
  eventcode VARCHAR(10) NOT NULL,
  display_name VARCHAR(100) NOT NULL,
  creator_username_tag VARCHAR(50) NOT NULL,
  is_master TINYINT UNSIGNED NOT NULL DEFAULT 0,
  settings_schema_version INT UNSIGNED NOT NULL DEFAULT 1,
  settings_json JSON NOT NULL,
  revision INT UNSIGNED NOT NULL DEFAULT 0,
  is_locked TINYINT UNSIGNED NOT NULL DEFAULT 0,
  archived_at DATETIME NULL,
  scouting_last_refresh DATETIME NULL,
  tba_last_refresh DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (eventcode, is_master),
  INDEX (eventcode, updated_at)
);

CREATE TABLE IF NOT EXISTS scouting2026_picklistteams (
  picklist_id VARCHAR(36) NOT NULL,
  eventcode VARCHAR(10) NOT NULL,
  teamnumber VARCHAR(10) NOT NULL,
  sublist_code VARCHAR(10) NOT NULL,
  position INT UNSIGNED NOT NULL,
  watch_list TINYINT UNSIGNED NOT NULL DEFAULT 0,
  alliance_selected TINYINT UNSIGNED NOT NULL DEFAULT 0,
  team_revision INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (picklist_id, eventcode, teamnumber),
  INDEX (eventcode, sublist_code, position),
  UNIQUE INDEX (picklist_id, sublist_code, position)
);

CREATE TABLE IF NOT EXISTS scouting2026_picklistops (
  operation_id VARCHAR(36) NOT NULL PRIMARY KEY,
  picklist_id VARCHAR(36) NOT NULL,
  eventcode VARCHAR(10) NOT NULL,
  revision INT UNSIGNED NOT NULL,
  username_tag VARCHAR(50) NOT NULL,
  operation_type VARCHAR(50) NOT NULL,
  change_details JSON NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (picklist_id, revision),
  INDEX (eventcode, created_at)
);
