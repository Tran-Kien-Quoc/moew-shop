<?php
/**
 * Isolated MySQL store for daily Quest completion logs.
 * Table: {$wpdb->prefix}mpq_quest_logs
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'MPQ_Quest_Store' ) ) {
	class MPQ_Quest_Store {

		/**
		 * Returns array of quest keys already completed today by the user.
		 *
		 * @param int    $mpq_user_id WordPress user ID.
		 * @param string $mpq_date    Optional YYYY-MM-DD. Defaults to WP today.
		 * @return array<int, string>
		 */
		public static function get_completed_quest_keys_today( $mpq_user_id, $mpq_date = '' ) {
			global $wpdb;
			$mpq_user_id = absint( $mpq_user_id );
			if ( $mpq_user_id <= 0 ) {
				return array();
			}

			if ( '' === $mpq_date ) {
				$mpq_date = MPQ_Config::get_today_date();
			}

			$mpq_table = MPQ_Database::table_quest_logs();
			$mpq_rows  = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT quest_key FROM {$mpq_table} WHERE user_id = %d AND quest_date = %s",
					$mpq_user_id,
					$mpq_date
				)
			);

			return is_array( $mpq_rows ) ? array_values( array_map( 'strval', $mpq_rows ) ) : array();
		}

		/**
		 * Returns all 6 quests enriched with today's completion flag.
		 *
		 * @param int $mpq_user_id WordPress user ID.
		 * @return array<int, array<string, mixed>>
		 */
		public static function get_quests_with_status( $mpq_user_id ) {
			$mpq_quest_definitions = MPQ_Config::get_daily_quests();
			$mpq_completed_keys    = self::get_completed_quest_keys_today( $mpq_user_id );
			$mpq_completed_lookup  = array_flip( $mpq_completed_keys );
			$mpq_result            = array();

			foreach ( $mpq_quest_definitions as $mpq_key => $mpq_quest ) {
				$mpq_quest['completed_today'] = isset( $mpq_completed_lookup[ $mpq_key ] );
				$mpq_result[]                 = $mpq_quest;
			}

			return $mpq_result;
		}

		/**
		 * Atomically inserts today's quest completion row.
		 * UNIQUE constraint (user_id, quest_key, quest_date) strictly prevents duplicate farming.
		 *
		 * @param int    $mpq_user_id   WordPress user ID.
		 * @param string $mpq_quest_key Quest key identifier.
		 * @return array<string, mixed>|WP_Error
		 */
		public static function mark_quest_completed( $mpq_user_id, $mpq_quest_key ) {
			global $wpdb;
			$mpq_user_id   = absint( $mpq_user_id );
			$mpq_quest_key = sanitize_key( $mpq_quest_key );
			$mpq_quests    = MPQ_Config::get_daily_quests();

			if ( ! isset( $mpq_quests[ $mpq_quest_key ] ) ) {
				return new WP_Error( 'mpq_invalid_quest', 'Nhiệm vụ không tồn tại.' );
			}

			$mpq_quest = $mpq_quests[ $mpq_quest_key ];
			$mpq_today = MPQ_Config::get_today_date();
			$mpq_now   = current_time( 'mysql' );
			$mpq_table = MPQ_Database::table_quest_logs();

			$mpq_inserted = $wpdb->query(
				$wpdb->prepare(
					"INSERT IGNORE INTO {$mpq_table} (user_id, quest_key, quest_date, exp_awarded, points_awarded, completed_at)
					 VALUES (%d, %s, %s, %d, %d, %s)",
					$mpq_user_id,
					$mpq_quest_key,
					$mpq_today,
					(int) $mpq_quest['exp_reward'],
					(int) $mpq_quest['paw_reward'],
					$mpq_now
				)
			);

			if ( ! $mpq_inserted || $mpq_inserted < 1 ) {
				return new WP_Error( 'mpq_already_completed', 'Bạn đã hoàn thành nhiệm vụ này hôm nay rồi! Quay lại vào ngày mai nhé.' );
			}

			return $mpq_quest;
		}
	}
}
