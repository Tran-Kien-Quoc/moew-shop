<?php
/**
 * MySQL database schema & migration manager for Meow Paw Quest.
 * Every game feature is stored in its OWN dedicated MySQL table prefixed with $wpdb->prefix
 * for clean separation of variables and full UpdraftPlus backup/restore compatibility.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'MPQ_Database' ) ) {
	class MPQ_Database {

		const SCHEMA_VERSION = '1.1.0';

		/**
		 * Returns isolated table name for Registered Customer Profiles.
		 */
		public static function table_profiles() {
			global $wpdb;
			return $wpdb->prefix . 'mpq_customer_profiles';
		}

		/**
		 * Returns isolated table name for Paw Points.
		 */
		public static function table_points() {
			global $wpdb;
			return $wpdb->prefix . 'mpq_player_points';
		}

		/**
		 * Returns isolated table name for Level, EXP & Title.
		 */
		public static function table_progress() {
			global $wpdb;
			return $wpdb->prefix . 'mpq_player_progress';
		}

		/**
		 * Returns isolated table name for daily visit Streak.
		 */
		public static function table_streaks() {
			global $wpdb;
			return $wpdb->prefix . 'mpq_player_streaks';
		}

		/**
		 * Returns isolated table name for daily Quest completions.
		 */
		public static function table_quest_logs() {
			global $wpdb;
			return $wpdb->prefix . 'mpq_quest_logs';
		}

		/**
		 * Returns isolated table name for Voucher Store catalog (15%, 20%, 30%).
		 */
		public static function table_voucher_store() {
			global $wpdb;
			return $wpdb->prefix . 'mpq_voucher_store';
		}

		/**
		 * Returns isolated table name for customer-redeemed Vouchers.
		 */
		public static function table_user_vouchers() {
			global $wpdb;
			return $wpdb->prefix . 'mpq_user_vouchers';
		}

		/**
		 * Returns isolated table name for audit/ledger activity log.
		 */
		public static function table_activity_logs() {
			global $wpdb;
			return $wpdb->prefix . 'mpq_activity_logs';
		}

		/**
		 * Creates or updates all 8 isolated MySQL tables via dbDelta.
		 */
		public static function install() {
			global $wpdb;

			require_once ABSPATH . 'wp-admin/includes/upgrade.php';

			$mpq_charset_collate = $wpdb->get_charset_collate();

			$mpq_table_profiles     = self::table_profiles();
			$mpq_table_points       = self::table_points();
			$mpq_table_progress     = self::table_progress();
			$mpq_table_streaks      = self::table_streaks();
			$mpq_table_quest_logs   = self::table_quest_logs();
			$mpq_table_voucher_shop = self::table_voucher_store();
			$mpq_table_user_vouch   = self::table_user_vouchers();
			$mpq_table_activity     = self::table_activity_logs();

			// 1. Separate table for Paw Points balance & totals.
			$mpq_sql_points = "CREATE TABLE {$mpq_table_points} (
				user_id bigint(20) unsigned NOT NULL,
				paw_points_balance bigint(20) unsigned NOT NULL DEFAULT 0,
				paw_points_earned_total bigint(20) unsigned NOT NULL DEFAULT 0,
				paw_points_spent_total bigint(20) unsigned NOT NULL DEFAULT 0,
				updated_at datetime NOT NULL,
				PRIMARY KEY  (user_id)
			) {$mpq_charset_collate};";

			// 2. Separate table for Player Level, Current EXP, Total EXP & Title.
			$mpq_sql_progress = "CREATE TABLE {$mpq_table_progress} (
				user_id bigint(20) unsigned NOT NULL,
				player_level tinyint(3) unsigned NOT NULL DEFAULT 1,
				current_level_exp int(10) unsigned NOT NULL DEFAULT 0,
				total_exp bigint(20) unsigned NOT NULL DEFAULT 0,
				player_title varchar(100) NOT NULL DEFAULT 'Người nuôi mèo',
				updated_at datetime NOT NULL,
				PRIMARY KEY  (user_id)
			) {$mpq_charset_collate};";

			// 3. Separate table for Daily Login/Visit Streak.
			$mpq_sql_streaks = "CREATE TABLE {$mpq_table_streaks} (
				user_id bigint(20) unsigned NOT NULL,
				current_streak int(10) unsigned NOT NULL DEFAULT 0,
				longest_streak int(10) unsigned NOT NULL DEFAULT 0,
				last_visit_date date DEFAULT NULL,
				total_visit_days int(10) unsigned NOT NULL DEFAULT 0,
				updated_at datetime NOT NULL,
				PRIMARY KEY  (user_id)
			) {$mpq_charset_collate};";

			// 4. Separate table for Daily Quest completion records.
			$mpq_sql_quest_logs = "CREATE TABLE {$mpq_table_quest_logs} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				user_id bigint(20) unsigned NOT NULL,
				quest_key varchar(60) NOT NULL,
				quest_date date NOT NULL,
				exp_awarded int(10) unsigned NOT NULL DEFAULT 0,
				points_awarded int(10) unsigned NOT NULL DEFAULT 0,
				completed_at datetime NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY mpq_user_quest_date (user_id, quest_key, quest_date),
				KEY mpq_user_date_idx (user_id, quest_date)
			) {$mpq_charset_collate};";

			// 5. Separate table for Voucher Store catalog (15%, 20%, 30%).
			$mpq_sql_voucher_shop = "CREATE TABLE {$mpq_table_voucher_shop} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				voucher_key varchar(60) NOT NULL,
				voucher_name varchar(120) NOT NULL,
				discount_percent tinyint(3) unsigned NOT NULL,
				points_cost int(10) unsigned NOT NULL,
				expiry_days int(10) unsigned NOT NULL DEFAULT 30,
				is_active tinyint(1) unsigned NOT NULL DEFAULT 1,
				sort_order tinyint(3) unsigned NOT NULL DEFAULT 1,
				updated_at datetime NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY mpq_voucher_key (voucher_key)
			) {$mpq_charset_collate};";

			// 6. Separate table for Redeemed Customer Vouchers.
			$mpq_sql_user_vouch = "CREATE TABLE {$mpq_table_user_vouch} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				user_id bigint(20) unsigned NOT NULL,
				voucher_key varchar(60) NOT NULL,
				voucher_code varchar(64) NOT NULL,
				discount_percent tinyint(3) unsigned NOT NULL,
				points_spent int(10) unsigned NOT NULL,
				wc_coupon_id bigint(20) unsigned NOT NULL DEFAULT 0,
				voucher_status varchar(20) NOT NULL DEFAULT 'active',
				redeemed_at datetime NOT NULL,
				expires_at datetime NOT NULL,
				used_at datetime DEFAULT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY mpq_voucher_code (voucher_code),
				KEY mpq_user_voucher_idx (user_id, redeemed_at)
			) {$mpq_charset_collate};";

			// 7. Separate table for Audit/Activity Log.
			$mpq_sql_activity = "CREATE TABLE {$mpq_table_activity} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				user_id bigint(20) unsigned NOT NULL,
				action_type varchar(40) NOT NULL,
				points_delta int(11) NOT NULL DEFAULT 0,
				exp_delta int(11) NOT NULL DEFAULT 0,
				reference_key varchar(80) NOT NULL DEFAULT '',
				note varchar(255) NOT NULL DEFAULT '',
				created_at datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY mpq_user_activity_idx (user_id, created_at)
			) {$mpq_charset_collate};";

			// 8. Separate table for Registered Customer Profiles (passwords are NEVER stored here — strictly hashed by WP).
			$mpq_sql_profiles = "CREATE TABLE {$mpq_table_profiles} (
				user_id bigint(20) unsigned NOT NULL,
				full_name varchar(120) NOT NULL DEFAULT '',
				username varchar(60) NOT NULL DEFAULT '',
				email varchar(190) NOT NULL DEFAULT '',
				phone varchar(30) NOT NULL DEFAULT '',
				cat_name varchar(80) NOT NULL DEFAULT '',
				registered_at datetime NOT NULL,
				last_login_at datetime DEFAULT NULL,
				login_count int(10) unsigned NOT NULL DEFAULT 0,
				PRIMARY KEY  (user_id),
				UNIQUE KEY mpq_profile_email (email),
				KEY mpq_profile_username (username)
			) {$mpq_charset_collate};";

			dbDelta( $mpq_sql_profiles );
			dbDelta( $mpq_sql_points );
			dbDelta( $mpq_sql_progress );
			dbDelta( $mpq_sql_streaks );
			dbDelta( $mpq_sql_quest_logs );
			dbDelta( $mpq_sql_voucher_shop );
			dbDelta( $mpq_sql_user_vouch );
			dbDelta( $mpq_sql_activity );

			self::seed_default_vouchers();

			if ( false === get_option( MPQ_Config::OPTION_SETTINGS, false ) ) {
				add_option( MPQ_Config::OPTION_SETTINGS, MPQ_Config::get_default_settings(), '', false );
			}

			update_option( MPQ_Config::OPTION_DB_VERSION, self::SCHEMA_VERSION, false );
		}

		/**
		 * Runs upgrade check safely on plugins_loaded if schema version changed.
		 */
		public static function maybe_upgrade() {
			$mpq_installed_version = get_option( MPQ_Config::OPTION_DB_VERSION, '' );
			if ( self::SCHEMA_VERSION !== $mpq_installed_version ) {
				self::install();
			}
		}

		/**
		 * Seeds the 3 default voucher packages (15%, 20%, 30%) only if missing.
		 */
		public static function seed_default_vouchers() {
			global $wpdb;
			$mpq_table_name = self::table_voucher_store();
			$mpq_now        = current_time( 'mysql' );
			$mpq_defaults   = MPQ_Config::get_default_vouchers();

			foreach ( $mpq_defaults as $mpq_voucher ) {
				$mpq_exists = $wpdb->get_var(
					$wpdb->prepare(
						"SELECT id FROM {$mpq_table_name} WHERE voucher_key = %s",
						$mpq_voucher['voucher_key']
					)
				);

				if ( ! $mpq_exists ) {
					$wpdb->insert(
						$mpq_table_name,
						array(
							'voucher_key'      => $mpq_voucher['voucher_key'],
							'voucher_name'     => $mpq_voucher['voucher_name'],
							'discount_percent' => absint( $mpq_voucher['discount_percent'] ),
							'points_cost'      => absint( $mpq_voucher['points_cost'] ),
							'expiry_days'      => absint( $mpq_voucher['expiry_days'] ),
							'is_active'        => absint( $mpq_voucher['is_active'] ),
							'sort_order'       => absint( $mpq_voucher['sort_order'] ),
							'updated_at'       => $mpq_now,
						),
						array( '%s', '%s', '%d', '%d', '%d', '%d', '%d', '%s' )
					);
				}
			}
		}
	}
}
