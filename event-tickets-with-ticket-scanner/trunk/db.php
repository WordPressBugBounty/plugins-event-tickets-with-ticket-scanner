<?php
if (!defined('ABSPATH')) exit; // direct access protection
include_once(plugin_dir_path(__FILE__)."init_file.php");
class sasoEventticketsDB extends sasoEventtickets_DB {
	// 1.28 (3.5.0 R2): the RSVP registrations table — one row per form/manual
	// registration, linking the visitor to the internal order that carries
	// the real tickets (codes) and holding the one-time cancel token.
	public $dbversion = '1.29';
	public function __construct($MAIN) {
		$this->MAIN = $MAIN;
		parent::$dbprefix = "saso_eventtickets_";
		$this->_tabellen = ['lists', 'codes', 'ips', 'authtokens', 'errorlogs', 'seatingplans', 'seats', 'seat_blocks', 'options', 'options_history', 'congresses', 'congress_pages', 'congress_sections', 'congress_products', 'orders', 'products', 'product_categories', 'tax_rates', 'offline_sync', 'tgen_claims', 'rsvps'];
		$this->init();
	}

	protected function _system_installiereTabellen() {
		$tabellen = [];
		$tabellen[] = [
			"sql"=>
				"CREATE TABLE ".$this->getTabelle('lists')." (
				id int(32) unsigned NOT NULL auto_increment,
				time datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
				timezone varchar(255) NOT NULL DEFAULT '',
				name varchar(255) NOT NULL DEFAULT '',
				aktiv int(1) unsigned NOT NULL DEFAULT 0,
				default_tax_rate_id bigint(20) unsigned NOT NULL DEFAULT 0,
				meta longtext NOT NULL DEFAULT '',
				PRIMARY KEY (id)) ".$this->getCharsetCollate().";",
			"additional"=>[
				"CREATE UNIQUE INDEX idx1 ON ".$this->getTabelle('lists')." (name)"
			]
		];
		$tabellen[] = [
			"sql"=>
				"CREATE TABLE ".$this->getTabelle('codes')." (
				id int(32) unsigned NOT NULL auto_increment,
				time datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
				timezone varchar(255) NOT NULL DEFAULT '',
				code varchar(150) NOT NULL DEFAULT '',
				code_display varchar(250) NOT NULL DEFAULT '',
				cvv varchar(50) NOT NULL DEFAULT '',
				meta longtext NOT NULL DEFAULT '',
				aktiv int(1) unsigned NOT NULL DEFAULT 0,
				redeemed int(1) unsigned NOT NULL DEFAULT 0,
				list_id int(32) unsigned NOT NULL DEFAULT 0,
				user_id int(32) unsigned NOT NULL DEFAULT 0,
				order_id int(32) unsigned NOT NULL DEFAULT 0,
				semaphorecode varchar(50) NOT NULL DEFAULT '',
				internal_order_id int(32) unsigned NOT NULL DEFAULT 0,
				meta_lock varchar(64) NOT NULL DEFAULT '',
				PRIMARY KEY (id)) ".$this->getCharsetCollate().";",
			"additional"=>[
				"CREATE UNIQUE INDEX idx1 ON ".$this->getTabelle('codes')." (code)",
				"CREATE INDEX idx2 ON ".$this->getTabelle('codes')." (time)",
				"CREATE INDEX idx3 ON ".$this->getTabelle('codes')." (order_id)",
				"CREATE INDEX idx4 ON ".$this->getTabelle('codes')." (user_id)",
				"CREATE INDEX idx5 ON ".$this->getTabelle('codes')." (redeemed)",
				"CREATE INDEX idx6 ON ".$this->getTabelle('codes')." (internal_order_id)"
			]
		];
		$tabellen[] = [
			"sql"=>
				"CREATE TABLE ".$this->getTabelle('ips')." (
				id int(32) unsigned NOT NULL auto_increment,
				time datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
				timezone varchar(255) NOT NULL DEFAULT '',
				code varchar(150) NOT NULL DEFAULT '',
				valid int(1) NOT NULL DEFAULT 0,
				ip varchar(40) NOT NULL DEFAULT '',
				action varchar(150) NOT NULL DEFAULT 'Validation',
				PRIMARY KEY (id)) ".$this->getCharsetCollate().";",
			"additional"=>[
				"CREATE INDEX idx1 ON ".$this->getTabelle('ips')." (code,time)",
				"CREATE INDEX idx2 ON ".$this->getTabelle('ips')." (ip,time)"
			]
		];
		$tabellen[] = [
			"sql"=>
				"CREATE TABLE ".$this->getTabelle('authtokens')." (
				id int(32) unsigned NOT NULL auto_increment,
				time datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
				timezone varchar(255) NOT NULL DEFAULT '',
				changed datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
				changed_timezone varchar(255) NOT NULL DEFAULT '',
				name varchar(255) NOT NULL DEFAULT '',
				aktiv int(1) unsigned NOT NULL DEFAULT 0,
				code varchar(200) NOT NULL DEFAULT '',
				areacode varchar(25) NOT NULL DEFAULT '',
				user_id int(32) unsigned NOT NULL DEFAULT 0,
				meta longtext NOT NULL DEFAULT '',
				PRIMARY KEY (id)) ".$this->getCharsetCollate().";",
			"additional"=>[
				"CREATE UNIQUE INDEX idx1 ON ".$this->getTabelle('authtokens')." (code, areacode)"
			]
		];
		$tabellen[] = [
			"sql"=>
				"CREATE TABLE ".$this->getTabelle('errorlogs')." (
				id int(32) unsigned NOT NULL auto_increment,
				time datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
				timezone varchar(255) NOT NULL DEFAULT '',
				exception_msg varchar(250) NOT NULL DEFAULT '',
				msg longtext NOT NULL DEFAULT '',
				caller_name varchar(250) NOT NULL DEFAULT '',
				PRIMARY KEY (id)) ".$this->getCharsetCollate().";",
			"additional"=>[
				"CREATE INDEX idx1 ON ".$this->getTabelle('errorlogs')." (time)",
				"CREATE INDEX idx2 ON ".$this->getTabelle('errorlogs')." (caller_name)"
			]
		];
		// Seating Plans - v1.8, extended v1.9 for Visual Designer
		$tabellen[] = [
			"sql"=>
				"CREATE TABLE ".$this->getTabelle('seatingplans')." (
				id int(32) unsigned NOT NULL auto_increment,
				time datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
				timezone varchar(255) NOT NULL DEFAULT '',
				name varchar(255) NOT NULL DEFAULT '',
				aktiv int(1) unsigned NOT NULL DEFAULT 0,
				meta longtext NOT NULL DEFAULT '',
				layout_type varchar(20) NOT NULL DEFAULT 'simple',
				meta_draft longtext NOT NULL DEFAULT '',
				meta_published longtext NOT NULL DEFAULT '',
				published_at datetime DEFAULT NULL,
				published_by int(32) unsigned DEFAULT NULL,
				created_by int(32) unsigned DEFAULT NULL,
				updated_by int(32) unsigned DEFAULT NULL,
				created_at datetime DEFAULT NULL,
				updated_at datetime DEFAULT NULL,
				PRIMARY KEY (id)) ".$this->getCharsetCollate().";",
			"additional"=>[
				"CREATE UNIQUE INDEX idx1 ON ".$this->getTabelle('seatingplans')." (name)"
			]
		];
		// Seats - v1.8, extended v1.9 for Visual Designer
		$tabellen[] = [
			"sql"=>
				"CREATE TABLE ".$this->getTabelle('seats')." (
				id int(32) unsigned NOT NULL auto_increment,
				time datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
				timezone varchar(255) NOT NULL DEFAULT '',
				seatingplan_id int(32) unsigned NOT NULL DEFAULT 0,
				seat_identifier varchar(100) NOT NULL DEFAULT '',
				aktiv int(1) unsigned NOT NULL DEFAULT 1,
				sort_order int(32) unsigned NOT NULL DEFAULT 0,
				meta longtext NOT NULL DEFAULT '',
				is_deleted tinyint(1) unsigned NOT NULL DEFAULT 0,
				deleted_at datetime DEFAULT NULL,
				deleted_by int(32) unsigned DEFAULT NULL,
				created_by int(32) unsigned DEFAULT NULL,
				updated_by int(32) unsigned DEFAULT NULL,
				created_at datetime DEFAULT NULL,
				updated_at datetime DEFAULT NULL,
				PRIMARY KEY (id)) ".$this->getCharsetCollate().";",
			"additional"=>[
				"CREATE INDEX idx1 ON ".$this->getTabelle('seats')." (seatingplan_id, aktiv, sort_order)",
				"CREATE UNIQUE INDEX idx2 ON ".$this->getTabelle('seats')." (seatingplan_id, seat_identifier)",
				"CREATE INDEX idx3 ON ".$this->getTabelle('seats')." (seatingplan_id, is_deleted)"
			]
		];
		// Seat Blocks (Semaphore) - v1.8
		$tabellen[] = [
			"sql"=>
				"CREATE TABLE ".$this->getTabelle('seat_blocks')." (
				id int(32) unsigned NOT NULL auto_increment,
				time datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
				timezone varchar(255) NOT NULL DEFAULT '',
				seat_id int(32) unsigned NOT NULL DEFAULT 0,
				seatingplan_id int(32) unsigned NOT NULL DEFAULT 0,
				product_id int(32) unsigned NOT NULL DEFAULT 0,
				event_date date DEFAULT NULL,
				event_date_ts int(32) unsigned NOT NULL DEFAULT 0,
				session_id varchar(100) NOT NULL DEFAULT '',
				order_id int(32) unsigned DEFAULT NULL,
				code_id int(32) unsigned DEFAULT NULL,
				expires_at datetime DEFAULT NULL,
				last_seen datetime DEFAULT NULL,
				status varchar(20) NOT NULL DEFAULT 'blocked',
				meta longtext NOT NULL DEFAULT '',
				PRIMARY KEY (id)) ".$this->getCharsetCollate().";",
			"additional"=>[
				"CREATE INDEX idx1 ON ".$this->getTabelle('seat_blocks')." (seatingplan_id, event_date_ts, status)",
				"CREATE INDEX idx2 ON ".$this->getTabelle('seat_blocks')." (seat_id, product_id, event_date_ts, status)",
				"CREATE INDEX idx3 ON ".$this->getTabelle('seat_blocks')." (status, expires_at)",
				"CREATE INDEX idx4 ON ".$this->getTabelle('seat_blocks')." (session_id)",
				"CREATE INDEX idx5 ON ".$this->getTabelle('seat_blocks')." (order_id)",
				"CREATE INDEX idx6 ON ".$this->getTabelle('seat_blocks')." (code_id)"
			]
		];
		// Options table - v1.11: replaces individual wp_options rows with single table
		$tabellen[] = [
			"sql"=>
				"CREATE TABLE ".$this->getTabelle('options')." (
				option_key varchar(191) NOT NULL DEFAULT '',
				option_value longtext NOT NULL DEFAULT '',
				updated_at datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
				updated_by int(32) unsigned NOT NULL DEFAULT 0,
				PRIMARY KEY (option_key)) ".$this->getCharsetCollate().";",
			"additional"=>[]
		];
		// Options history table - v1.12: tracks changes to plugin options
		$tabellen[] = [
			"sql"=>
				"CREATE TABLE ".$this->getTabelle('options_history')." (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				option_key varchar(191) NOT NULL DEFAULT '',
				old_value text NOT NULL,
				new_value text NOT NULL,
				changed_by int(32) unsigned NOT NULL DEFAULT 0,
				changed_at datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
				PRIMARY KEY (id),
				KEY option_key_changed_at (option_key, changed_at),
				KEY changed_at (changed_at)) ".$this->getCharsetCollate().";",
			"additional"=>[]
		];
		// Congress tables - v1.14
		$tabellen[] = [
			"sql" =>
				"CREATE TABLE ".$this->getTabelle('congresses')." (
				id int(32) unsigned NOT NULL AUTO_INCREMENT,
				slug varchar(200) NOT NULL DEFAULT '',
				title varchar(500) NOT NULL DEFAULT '',
				updated_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
				access_expires_at datetime DEFAULT NULL,
				event_start_at datetime DEFAULT NULL,
				event_end_at datetime DEFAULT NULL,
				is_active tinyint(1) NOT NULL DEFAULT 1,
				label varchar(191) NOT NULL DEFAULT '',
				meta longtext NOT NULL DEFAULT '',
				PRIMARY KEY (id)) ".$this->getCharsetCollate().";",
			"additional" => [
				"CREATE UNIQUE INDEX idx1 ON ".$this->getTabelle('congresses')." (slug)"
			]
		];
		$tabellen[] = [
			"sql" =>
				"CREATE TABLE ".$this->getTabelle('congress_pages')." (
				id int(32) unsigned NOT NULL AUTO_INCREMENT,
				congress_id int(32) unsigned NOT NULL DEFAULT 0,
				title varchar(500) NOT NULL DEFAULT '',
				sort_order int(11) unsigned NOT NULL DEFAULT 0,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				created_by_user_id int(11) unsigned NOT NULL DEFAULT 0,
				updated_by_user_id int(11) unsigned NOT NULL DEFAULT 0,
				meta longtext NOT NULL DEFAULT '',
				PRIMARY KEY (id)) ".$this->getCharsetCollate().";",
			"additional" => [
				"CREATE INDEX idx1 ON ".$this->getTabelle('congress_pages')." (congress_id, sort_order)"
			]
		];
		$tabellen[] = [
			"sql" =>
				"CREATE TABLE ".$this->getTabelle('congress_sections')." (
				id int(32) unsigned NOT NULL AUTO_INCREMENT,
				congress_id int(32) unsigned NOT NULL DEFAULT 0,
				page_id int(32) unsigned NOT NULL DEFAULT 0,
				type varchar(20) NOT NULL DEFAULT 'info',
				title varchar(500) NOT NULL DEFAULT '',
				password_hash varchar(255) DEFAULT NULL,
				sort_order int(11) unsigned NOT NULL DEFAULT 0,
				content longtext NOT NULL DEFAULT '',
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				created_by_user_id int(11) unsigned NOT NULL DEFAULT 0,
				updated_by_user_id int(11) unsigned NOT NULL DEFAULT 0,
				PRIMARY KEY (id)) ".$this->getCharsetCollate().";",
			"additional" => [
				"CREATE INDEX idx1 ON ".$this->getTabelle('congress_sections')." (congress_id, sort_order)",
				"CREATE INDEX idx2 ON ".$this->getTabelle('congress_sections')." (page_id, sort_order)"
			]
		];
		$tabellen[] = [
			"sql" =>
				"CREATE TABLE ".$this->getTabelle('congress_products')." (
				congress_id int(32) unsigned NOT NULL DEFAULT 0,
				product_id int(32) unsigned NOT NULL DEFAULT 0,
				PRIMARY KEY (congress_id, product_id)) ".$this->getCharsetCollate().";",
			"additional" => [
				"CREATE INDEX idx1 ON ".$this->getTabelle('congress_products')." (product_id)"
			]
		];
		$tabellen[] = [
			"sql"=>
				"CREATE TABLE ".$this->getTabelle('orders')." (
				id int(32) unsigned NOT NULL auto_increment,
				time datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
				timezone varchar(255) NOT NULL DEFAULT '',
				list_id int(32) unsigned NOT NULL DEFAULT 0,
				code_ids text NOT NULL DEFAULT '',
				status varchar(30) NOT NULL DEFAULT 'draft',
				payment_note varchar(100) NOT NULL DEFAULT '',
				delivery_state varchar(30) NOT NULL DEFAULT 'draft',
				sent_at datetime DEFAULT NULL,
				customer_name varchar(255) NOT NULL DEFAULT '',
				customer_email varchar(255) NOT NULL DEFAULT '',
				meta longtext NOT NULL DEFAULT '',
				PRIMARY KEY (id)) ".$this->getCharsetCollate().";",
			"additional"=>[
				"CREATE INDEX idx1 ON ".$this->getTabelle('orders')." (list_id)",
				"CREATE INDEX idx2 ON ".$this->getTabelle('orders')." (status)"
			]
			];
			// Ticket products (Ticketarten) with prices — the no-Woo selling
			// entity (product-ticket-entity spec, 3.3.0). Belongs to a list
			// (event); 0 = global. Lines/orders reference it via meta only.
			$tabellen[] = [
			"sql"=>
				"CREATE TABLE ".$this->getTabelle('products')." (
				id int(32) unsigned NOT NULL auto_increment,
				time datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
				timezone varchar(64) NOT NULL DEFAULT '',
				list_id int(32) unsigned NOT NULL DEFAULT 0,
				name varchar(255) NOT NULL DEFAULT '',
				price decimal(10,2) NOT NULL DEFAULT 0,
				currency varchar(8) NOT NULL DEFAULT '',
				aktiv int(1) unsigned NOT NULL DEFAULT 1,
				sort int(11) NOT NULL DEFAULT 0,
				category_id int(32) unsigned NOT NULL DEFAULT 0,
				product_type varchar(20) NOT NULL DEFAULT 'event',
				tax_rate_id bigint(20) unsigned NOT NULL DEFAULT 0,
				is_optional tinyint(1) unsigned NOT NULL DEFAULT 0,
				auto_add tinyint(1) unsigned NOT NULL DEFAULT 0,
				meta longtext NOT NULL DEFAULT '',
				PRIMARY KEY (id)) ".$this->getCharsetCollate().";",
			"additional"=>[
				"CREATE INDEX idx1 ON ".$this->getTabelle('products')." (list_id)",
				"CREATE INDEX idx2 ON ".$this->getTabelle('products')." (aktiv)"
			]
			];
		// Product categories (Saso 2026-10-27 "online verkaufssystem —
		// produkte, kategorien"): grouping for products in Kasse and shop,
		// e.g. drinks, food, merchandise. Deleting a category leaves
		// products at category_id = 0 (no FK cascade).
		$tabellen[] = [
			"sql"=>
				"CREATE TABLE ".$this->getTabelle('product_categories')." (
				id int(32) unsigned NOT NULL auto_increment,
				time datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
				timezone varchar(64) NOT NULL DEFAULT '',
				name varchar(255) NOT NULL DEFAULT '',
				aktiv int(1) unsigned NOT NULL DEFAULT 1,
				sort int(11) NOT NULL DEFAULT 0,
				meta longtext NOT NULL DEFAULT '',
				PRIMARY KEY (id)) ".$this->getCharsetCollate().";",
			"additional"=>[]
			];
		// Tax rates (Steuersätze) — Products & Tax, v1.26 (3.3.0). Referenced by
		// products.tax_rate_id and lists.default_tax_rate_id; products keep their
		// id when a rate is deleted here (resolution falls through, no FK cascade).
		// percent is stored with decimal POINT (input accepts comma AND point —
		// decimal convention 28./29.10.); soft deletes via is_deleted.
		$tabellen[] = [
			"sql"=>
				"CREATE TABLE ".$this->getTabelle('tax_rates')." (
				id int(32) unsigned NOT NULL auto_increment,
				time datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
				timezone varchar(64) NOT NULL DEFAULT '',
				name varchar(255) NOT NULL DEFAULT '',
				percent decimal(5,2) NOT NULL DEFAULT 0,
				aktiv tinyint(1) unsigned NOT NULL DEFAULT 1,
				is_deleted tinyint(1) unsigned NOT NULL DEFAULT 0,
				created_by int(32) unsigned DEFAULT NULL,
				updated_by int(32) unsigned DEFAULT NULL,
				created_at datetime DEFAULT NULL,
				updated_at datetime DEFAULT NULL,
				PRIMARY KEY (id)) ".$this->getCharsetCollate().";",
			"additional"=>[]
		];
	// Offline scanner sync dedupe: one row per client event id — a network
		// retry after a processed scan must never redeem a second time.
		$tabellen[] = [
			"sql"=>
			"CREATE TABLE ".$this->getTabelle('offline_sync')." (
				id int(32) unsigned NOT NULL auto_increment,
				time datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
				timezone varchar(255) NOT NULL DEFAULT '',
				eid varchar(64) NOT NULL DEFAULT '',
				authtoken_id int(32) unsigned NOT NULL DEFAULT 0,
				scanner_id varchar(64) NOT NULL DEFAULT '',
				code varchar(255) NOT NULL DEFAULT '',
				state varchar(20) NOT NULL DEFAULT '',
				PRIMARY KEY (id)) ".$this->getCharsetCollate().";",
			"additional"=>[
				"CREATE UNIQUE INDEX idx1 ON ".$this->getTabelle('offline_sync')." (eid)"
			]
		];
	// Ticket-generation claim (#015487): genau EINE Zeile pro (order_id, item_id).
		// Der UNIQUE INDEX macht den Claim atomisch auf DB-Ebene — unabhängig vom
		// Object Cache (Redis): der zweite Trigger (payment webhook + status
		// completed Sekunden auseinander) verliert das INSERT-RENnen sichtbar,
		// statt auf einen veralteten Cache-Wert zu vertrauen.
		$tabellen[] = [
			"sql"=>
				"CREATE TABLE ".$this->getTabelle('tgen_claims')." (
				id int(32) unsigned NOT NULL auto_increment,
				time datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
				timezone varchar(255) NOT NULL DEFAULT '',
				order_id int(32) unsigned NOT NULL DEFAULT 0,
				item_id int(32) unsigned NOT NULL DEFAULT 0,
				PRIMARY KEY (id)) ".$this->getCharsetCollate().";",
			"additional"=>[
				"CREATE UNIQUE INDEX idx1 ON ".$this->getTabelle('tgen_claims')." (order_id, item_id)"
			]
		];
		// RSVP registrations (3.5.0 R2, plan 2026-11-13 Kernidee 3+4): one row
		// per registration — the visitor (name/email), the seats, the internal
		// order that issued the real tickets (QR/PDF/number — the codes table
		// stays the ticket store) and the ONE-TIME cancel token for the mail
		// link. status: registered|cancelled; the token is emptied when the
		// registration is cancelled, so a second use of the mail link fails.
		$tabellen[] = [
			"sql"=>
				"CREATE TABLE ".$this->getTabelle('rsvps')." (
				id int(32) unsigned NOT NULL auto_increment,
				time datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
				timezone varchar(255) NOT NULL DEFAULT '',
				list_id int(32) unsigned NOT NULL DEFAULT 0,
				order_id int(32) unsigned NOT NULL DEFAULT 0,
				name varchar(255) NOT NULL DEFAULT '',
				email varchar(255) NOT NULL DEFAULT '',
				seats int(11) NOT NULL DEFAULT 0,
				status varchar(30) NOT NULL DEFAULT 'registered',
				cancel_token varchar(64) NULL DEFAULT NULL,
				cancelled_at datetime DEFAULT NULL,
				meta longtext NOT NULL DEFAULT '',
				PRIMARY KEY (id)) ".$this->getCharsetCollate().";",
			"additional"=>[
				"CREATE INDEX idx1 ON ".$this->getTabelle('rsvps')." (list_id)",
				"CREATE INDEX idx2 ON ".$this->getTabelle('rsvps')." (order_id)",
				"CREATE UNIQUE INDEX idx3 ON ".$this->getTabelle('rsvps')." (cancel_token)",
				"CREATE INDEX idx4 ON ".$this->getTabelle('rsvps')." (status)"
			]
		];
		$tabellen = apply_filters( $this->MAIN->_add_filter_prefix.'db_system_installiereTabellen', $tabellen );
		do_action( $this->MAIN->_do_action_prefix.'db_system_installiereTabellen', $tabellen );
		return $tabellen;
	}
}

class sasoEventtickets_DB {
	// irgendwann nach dem https://codex.wordpress.org/Creating_Tables_with_Plugins
	//https://tobier.de/wordpress-plugin-erstellen-datenbank/
	public $dbversion;
	protected static $dbprefix;
	protected $_tabellen = [];
	private $tabellen;
	protected $callerValue = "basic";

	protected $MAIN;

	public function __construct($MAIN) {
		$this->MAIN = $MAIN;
		$this->init();
	}
	protected function init() {
		$this->tabellen = [];
		foreach($this->_tabellen as $t) {
			$this->tabellen[$t] = $this->getPrefix().$t;
		}
	}

	public function getTabelle($tabelle) {
		return $this->tabellen[$tabelle];
	}

	public function getTables() {
		return $this->_tabellen;
	}

	public function reinigen_in($text, $len=0, $addsl=1, $utf=0, $html=0) {
		$text = trim($text);
		if ($len > 0)
		    $text = substr($text, 0, $len);
		if ($utf == 1)
			$text = mb_convert_encoding($text, 'ISO-8859-1', 'UTF-8');
		    //$text = utf8_decode($text); // die zeichen sind utf kodiert
		if ($html == 1)
		    $text = htmlentities($text); // zerstört HTML zeug im text
		if ($addsl == 1)
			$text = addslashes($text);
		return $text;
	}

	private function getPrefix() {
		global $wpdb;
		return $wpdb->prefix . self::$dbprefix;
	}

	protected function getCharsetCollate() {
		global $wpdb;
		return $wpdb->get_charset_collate();
	}

	public function _db_datenholen_prepared($sql, $felder) {
		global $wpdb;
		// Security (26.11.2026, Security-Sweep): the values were escaped with
		// reinigen_in() (addslashes) BEFORE $wpdb->prepare() escaped them a
		// second time. addslashes is not SQL escaping, so a value containing a
		// quote or a backslash was stored/compared in a doubly escaped form:
		// the offline_sync dedupe lookup (eid) never matched the plain
		// inserted row and the event was processed twice, and an auth token
		// code with a quote never matched either. prepare() does the escaping
		// — the pre-escaping has to go.
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- generic executor — callers build $sql via prepare() with placeholders
		$sql = $wpdb->prepare( $sql, $felder );
		return $this->_db_datenholen($sql);
	}

	public function _db_datenholen($sql, $again=true) {
	  	global $wpdb;
	  	//update_option( self::$dbprefix."db_version", "1.4" );
	  	//$installed_ver = get_option( self::$dbprefix."db_version" );
	  	//if ($installed_ver != $this->dbversion) $this->installiereTabellen();
	  	//echo $installed_ver;
		try {
	  		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- generic executor — callers build $sql via prepare() with placeholders
	  		$ret = $wpdb->get_results($sql, ARRAY_A);
		} catch(Exception $e) {
			if ($again == true) {
				$this->installiereTabellen(true);
				return $this->_db_datenholen($sql, false);
			} else {
				throw $e;
			}
		}
		if ( $wpdb->last_error ) {
			$this->MAIN->getAdmin()->logErrorToDB(new Exception("Database error - Again: ".$again), null, $wpdb->last_error);
			if ($again == true) {
				$this->installiereTabellen(true);
				$ret = $this->_db_datenholen($sql, false);
			}
		}
		return $ret;
	}

	public function _db_getRecordCountOfTable($tabelle, $where="") {
		$sql = "select count(*) as anzahl from ".$this->getTabelle($tabelle);
		if ($where != "") $sql .= " where ".$where;
		list($d) = $this->_db_datenholen($sql);
		return $d['anzahl'];
	}

	public function getCodesSize() {
		return $this->_db_getRecordCountOfTable('codes');
	}

	private function addMissingFelder($felder) {
		if (($this->callerValue == "basic" && version_compare( $this->dbversion, '1.6', '>' )) ||
			($this->callerValue == "prem" && version_compare( $this->dbversion, '1.3', '>' ))) {
			if (array_key_exists("time", $felder)) {
				if (!array_key_exists("timezone", $felder)) {
					$felder["timezone"] = wp_timezone_string();
				}
			}
			if (array_key_exists("changed", $felder)) {
				if (!array_key_exists("changed_timezone", $felder)) {
					$felder["changed_timezone"] = wp_timezone_string();
				}
			}
		}
		$felder = apply_filters( $this->MAIN->_add_filter_prefix.'db_addMissingFelder', $felder );
		return $felder;
	}

	public function insert($tabelle, $felder=[]) {
		global $wpdb;
		if (count($felder) == 0) throw new Exception("no fields provided");
		$felder = $this->addMissingFelder($felder);
		// Optimistic Locking: jede neue codes-Zeile bekommt einen initialen Lock,
		// damit update_guarded() von Anfang an funktioniert (leerer String wuerde
		// bei bestehenden Zeilen als "kein Lock" gelten, bei neuen aber explizit sein).
		if ($tabelle == "codes" && empty($felder["meta_lock"])) {
			$felder["meta_lock"] = $this->neuerMetaLock();
		}
		$wpdb->insert( $this->getTabelle($tabelle), $felder );
		return $wpdb->insert_id;
	}

	/**
	 * Neue Lock-Version fuer Optimistic Locking: UUID (enthält Zeit-/Zufallsanteil).
	 */
	public function neuerMetaLock() {
		return wp_generate_uuid4();
	}

	/**
	 * Optimistic-locking UPDATE (osTicket #014976-Followup): schreibt nur, wenn
	 * meta_lock noch dem erwarteten Wert entspricht, und rotiert den Lock im
	 * selben Statement. Liefert 0 Zeilen, wenn zwischenzeitlich ein anderer
	 * Writer gewonnen hat (lost update verhindert) — Aufrufer muss dann neu
	 * lesen und erneut versuchen.
	 */
	public function update_guarded($tabelle, $felder, $where, $expectedLock) {
		global $wpdb;
		if (count($felder) == 0) throw new Exception("no fields provided");
		if (count($where) == 0) throw new Exception("no where fields provided");
		$felder = $this->addMissingFelder($felder);
		$newLock = $this->neuerMetaLock();
		$felder["meta_lock"] = $newLock;
		$format = [];
		$whereFormat = [];
		$sql = "UPDATE ".$this->getTabelle($tabelle)." SET ";
		$sets = [];
		foreach ($felder as $k => $v) {
			if ($v === null) { $sets[] = "`$k` = NULL"; continue; }
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- every field value is individually passed through prepare(); the ternary only picks %d/%s
			$sets[] = "`$k` = ".$wpdb->prepare(is_int($v) ? "%d" : "%s", $v);
		}
		$sql .= implode(", ", $sets);
		$wheres = [];
		foreach ($where as $k => $v) {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- every field value is individually passed through prepare(); the ternary only picks %d/%s
			$wheres[] = "`$k` = ".$wpdb->prepare(is_int($v) ? "%d" : "%s", $v);
		}
		// Leerer erwarteter Lock = Altbestand vor der Spalte: NULL-Semantik zulassen.
		$expectedLock = (string)$expectedLock;
		if ($expectedLock === "") {
			$wheres[] = "(meta_lock = '' OR meta_lock IS NULL)";
		} else {
			$wheres[] = "meta_lock = ".$wpdb->prepare("%s", $expectedLock);
		}
		$sql .= " WHERE ".implode(" AND ", $wheres);
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- SET/WHERE fragments above are all prepared per-field; only literals are concatenated
		return intval($wpdb->query($sql));
	}

	public function update($tabelle, $felder, $where) {
		global $wpdb;
		if (count($felder) == 0) throw new Exception("no fields provided");
		$felder = $this->addMissingFelder($felder);
		if (count($where) == 0) throw new Exception("no where fields provided");
		return $wpdb->update( $this->getTabelle($tabelle), $felder, $where);
	}

	public function _db_query($sql) {
		global $wpdb;
  	    // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- generic executor — callers build $sql via prepare() with placeholders
  	    $erg = $wpdb->query($sql);
		if ($erg):
			if (strtolower(substr($sql, 0, 6)) == "insert") {
				return $wpdb->insert_id;
			}
			return $erg;
		else:
			if (!empty($wpdb->last_error)) {
				$this->installiereTabellen(true);
				$this->MAIN->getAdmin()->logErrorToDB(new Exception("Database error"), null, $wpdb->last_error);
				// Security (27.11.2026): the raw DB error can contain parts of the failed query and thus
				// user input — it must never be echoed unescaped (info disclosure + reflected XSS).
				// The unescaped text stays in the error log (logErrorToDB above).
				echo esc_html($wpdb->last_error);
				wp_die(esc_html($wpdb->last_error));
			}
		endif;
		return $erg;
	}

	public function installiereTabellen($force=false) {
		global $wpdb;
		if (empty($this->dbversion)) throw new Exception("dbversion is not set");
		if (empty(self::$dbprefix)) throw new Exception("dbprefix is not set");

		$installed_ver = get_option( self::$dbprefix."db_version" );

		if ($force || $installed_ver != $this->dbversion ) {
			require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );

			$tabellen = $this->_system_installiereTabellen(); // array
			foreach($tabellen as $tabelle)  {
				dbDelta( $tabelle['sql'] ); // tabelle erstellen
				if (isset($tabelle['additional'])) {
					$wpdb->suppress_errors = true;
					foreach($tabelle['additional'] as $sql) {
						//echo $sql;
						// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- generic executor — callers build $sql via prepare() with placeholders
						$wpdb->query($sql); // zusätzlich sql wie index
					}
					$wpdb->suppress_errors = false;
				}
			}

			// Run upgrade jobs BEFORE saving the new db_version.
			// This ensures that if any job (e.g. options migration) crashes,
			// the next request re-runs the entire upgrade — all jobs are idempotent.
			// Note: premium/hook calls inside performJobsAfterDBUpgraded are wrapped
			// in try/catch to prevent an infinite crash loop if they throw.
			if ($this->callerValue == "basic") {
				$this->MAIN->getAdmin()->performJobsAfterDBUpgraded($this->dbversion, $installed_ver);
			} else { // wenn für die prem DB dann direkt aufruf
				try {
					if ($this->MAIN->isPremium() && method_exists($this->MAIN->getPremiumFunctions(), 'performJobsAfterPremDBUpgraded')) {
						$this->MAIN->getPremiumFunctions()->performJobsAfterPremDBUpgraded($this->dbversion, $installed_ver);
					}
				} catch (\Throwable $e) {
					$this->MAIN->getAdmin()->logErrorToDB($e, null, 'Premium DB upgrade job failed: ' . $e->getMessage());
				}
			}
			// #015815: Wenn die redeemed-Migration noch Arbeit offen hat, darf
			// db_version noch nicht gespeichert werden — sonst waere der naechste
			// Request "fertig" und die Migration wuerde nie zu Ende gearbeitet.
			// Das Pending-Flag in der AdminSettings sorgt dafuer, dass die
			// Fortsetzung in den folgenden Admin-Requests laeuft.
			$redeemedPending = false;
			if (method_exists($this->MAIN->getAdmin(), 'hasPendingRedeemedMigration')) {
				$redeemedPending = $this->MAIN->getAdmin()->hasPendingRedeemedMigration();
			}
			if (!$redeemedPending) {
				update_option( self::$dbprefix."db_version", $this->dbversion );
			}
		}
	}
	public static function plugin_deactivated() {
		//delete_option(self::$dbprefix."db_version");
	}
	public static function plugin_uninstall(){
		self::plugin_deactivated();
		//delete tabellen
		/*
		global $wpdb;
		foreach($this->tabellen as $key => $value) {
			$wpdb->query("DROP TABLE IF EXISTS ".$value);
		}
		*/
	}
	/**
	 * Log an error message to the errorlogs table.
	 *
	 * Convenience method used by seating subsystem and other components
	 * that need simple string-based error logging without an Exception object.
	 *
	 * @param string $message Error message
	 * @param string $callerName Optional caller identification
	 */
	public function logError(string $message, string $callerName = ''): void {
		try {
			$this->insert('errorlogs', [
				'time' => wp_date('Y-m-d H:i:s'),
				'exception_msg' => mb_substr($message, 0, 250),
				'msg' => $message,
				'caller_name' => mb_substr($callerName, 0, 250),
			]);
		} catch (\Exception $e) {
			// Silently fail — logging should never break the application
		}
	}

	protected function _system_installiereTabellen()
	{
		throw new Exception("overwrite this function");
	}
}
?>