<?php
/**
 * List tables for the database scorm
 *
 * @since 1.0.0
 * @version 1.0.0
 */

use LearnPress\Scorm\Databases\ScormDB;

$db = ScormDB::getInstance();

$collate = $db->wpdb->has_cap( 'collation' ) ? $db->wpdb->get_charset_collate() : '';

return array(
	"CREATE TABLE IF NOT EXISTS {$db->tb_lp_scorms} (
		ID bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Primary key.',
		title varchar(255) NOT NULL DEFAULT '' COMMENT 'Human-readable package title.',
		slug varchar(255) NOT NULL DEFAULT '' COMMENT 'URL-friendly slug (like `post_name`).',
		version varchar(20) NOT NULL DEFAULT '' COMMENT 'SCORM version: `1.2` or `2004`.',
		status varchar(20) NOT NULL DEFAULT 'disable' COMMENT 'Package status: `enable` or `disable`.',
		package_path varchar(500) NOT NULL DEFAULT '' COMMENT 'Filesystem path to the extracted package.',
		package_url varchar(500) NOT NULL DEFAULT '' COMMENT 'Public URL to the extracted package root.',
		entry_file varchar(255) NOT NULL DEFAULT '' COMMENT 'Launch file relative to `package_path` (e.g. `index.html`).',
		manifest varchar(500) DEFAULT '' COMMENT 'Filesystem path to `imsmanifest.xml`.',
		item_id bigint(20) unsigned NOT NULL DEFAULT 0 COMMENT 'Related LearnPress item ID.',
		item_type varchar(50) NOT NULL DEFAULT '' COMMENT 'Related LearnPress item type (e.g. `lp_lesson`).',
		created_at datetime COMMENT 'Creation time (set on insert).',
		updated_at datetime COMMENT 'Last update time.',
		PRIMARY KEY (ID),
		KEY item_id (item_id),
		KEY item_type (item_type),
		KEY version (version),
		KEY status (status)
	) {$collate};",
	"CREATE TABLE IF NOT EXISTS {$db->tb_lp_scorm_tracking} (
		ID bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT 'Primary key.',
		scorm_id bigint(20) unsigned NOT NULL DEFAULT 0 COMMENT 'FK to `lp_scorms.ID`.',
		user_id bigint(20) unsigned NOT NULL DEFAULT 0 COMMENT 'WordPress user ID.',
		attempt int(11) unsigned NOT NULL DEFAULT 1 COMMENT 'Attempt number.',
		lesson_status varchar(50) NOT NULL DEFAULT '' COMMENT 'SCORM 1.2: `passed`, `completed`, `failed`, `incomplete`, `browsed`, `not attempted`.',
		completion_status varchar(50) NOT NULL DEFAULT '' COMMENT 'SCORM 2004: `completed`, `incomplete`, `not attempted`, `unknown`.',
		success_status varchar(50) NOT NULL DEFAULT '' COMMENT 'SCORM 2004: `passed`, `failed`, `unknown`.',
		lesson_location varchar(255) NOT NULL DEFAULT '' COMMENT 'Bookmark / current SCO location.',
		suspend_data longtext COMMENT 'State blob; SCORM 1.2 max 4,096 chars, SCORM 2004 max 64,000 chars.',
		score_raw decimal(6,2) COMMENT 'Raw score.',
		score_min decimal(6,2) COMMENT 'Minimum score.',
		score_max decimal(6,2) COMMENT 'Maximum score.',
		score_scaled decimal(4,3) COMMENT 'SCORM 2004 scaled score (-1.0 to 1.0).',
		total_time varchar(20) NOT NULL DEFAULT '00:00:00' COMMENT 'Cumulative session time.',
		session_time varchar(20) NOT NULL DEFAULT '00:00:00' COMMENT 'Duration of the current session.',
		exit_mode varchar(50) NOT NULL DEFAULT '' COMMENT '`time-out`, `suspend`, `logout`, empty.',
		entry varchar(50) NOT NULL DEFAULT '' COMMENT '`ab-initio`, `resume`, empty.',
		raw_data longtext COMMENT 'Full serialized SCORM data model (JSON).',
		created_at datetime COMMENT 'First commit time (set on insert).',
		updated_at datetime COMMENT 'Last commit time.',
		PRIMARY KEY (ID),
		KEY scorm_id (scorm_id),
		KEY user_id (user_id),
		UNIQUE KEY user_scorm_attempt (user_id, scorm_id, attempt)
	) {$collate};",
);
