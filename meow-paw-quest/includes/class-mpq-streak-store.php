<?php
/**
 * Isolated MySQL store for daily visit Streak (Chuỗi ngày truy cập).
 * Table: {$wpdb->prefix}mpq_player_streaks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'MPQ_Streak_Store' ) ) {
	class MPQ_Streak_Store {

		/**
		 * Gets the current isolated streak state without mutating it.
		 *
		 * @param int $mpq_user_id WordPress user ID.
		 * @return array<string, int|string|null>
		 */
		public static function get_player_streak( $mpq_user_id ) {
			global $wpdb;
			$mpq_user_id = absint( $mpq_user_id );
			$mpq_table   = MPQ_Database::table_streaks();

			$mpq_row = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT user_id, current_streak, longest_streak, last_visit_date, total_visit_days, updated_at FROM {$mpq_table} WHERE user_id = %d",
					$mpq_user_id
				),
				ARRAY_A
			);

			if ( ! $mpq_row ) {
				$mpq_now = current_time( 'mysql' );
				$wpdb->query(
					$wpdb->prepare(
						"INSERT IGNORE INTO {$mpq_table} (user_id, current_streak, longest_streak, last_visit_date, total_visit_days, updated_at) VALUES (%d, 0, 0, NULL, 0, %s)",
						$mpq_user_id,
						$mpq_now
					)
				);
				return array(
					'current_streak'   => 0,
					'longest_streak'   => 0,
					'last_visit_date'  => null,
					'total_visit_days' => 0,
					'updated_at'       => $mpq_now,
				);
			}

			return array(
				'current_streak'   => (int) $mpq_row['current_streak'],
				'longest_streak'   => (int) $mpq_row['longest_streak'],
				'last_visit_date'  => $mpq_row['last_visit_date'] ? (string) $mpq_row['last_visit_date'] : null,
				'total_visit_days' => (int) $mpq_row['total_visit_days'],
				'updated_at'       => (string) $mpq_row['updated_at'],
			);
		}

		/**
		 * Records a customer's daily visit and updates the consecutive-day streak.
		 * Safe to call repeatedly on the same day (only increments once per local WP calendar day).
		 * Works cleanly even when W3 Total Cache serves cached HTML pages because it runs via AJAX.
		 *
		 * @param int $mpq_user_id WordPress user ID.
		 * @return array<string, mixed>
		 */
		public static function record_daily_visit( $mpq_user_id ) {
			global $wpdb;
			$mpq_user_id = absint( $mpq_user_id );
			if ( $mpq_user_id <= 0 ) {
				return array(
					'current_streak'   => 0,
					'longest_streak'   => 0,
					'last_visit_date'  => null,
					'total_visit_days' => 0,
					'streak_updated'   => false,
				);
			}

			$mpq_current   = self::get_player_streak( $mpq_user_id );
			$mpq_today     = MPQ_Config::get_today_date();
			$mpq_yesterday = MPQ_Config::get_yesterday_date();
			$mpq_last_date = $mpq_current['last_visit_date'];

			if ( $mpq_last_date === $mpq_today ) {
				$mpq_current['streak_updated'] = false;
				return $mpq_current;
			}

			if ( $mpq_last_date === $mpq_yesterday ) {
				$mpq_new_streak = (int) $mpq_current['current_streak'] + 1;
			} else {
				$mpq_new_streak = 1;
			}

			$mpq_new_longest = max( (int) $mpq_current['longest_streak'], $mpq_new_streak );
			$mpq_new_total   = (int) $mpq_current['total_visit_days'] + 1;
			$mpq_now         = current_time( 'mysql' );
			$mpq_table       = MPQ_Database::table_streaks();

			$wpdb->update(
				$mpq_table,
				array(
					'current_streak'   => $mpq_new_streak,
					'longest_streak'   => $mpq_new_longest,
					'last_visit_date'  => $mpq_today,
					'total_visit_days' => $mpq_new_total,
					'updated_at'       => $mpq_now,
				),
				array( 'user_id' => $mpq_user_id ),
				array( '%d', '%d', '%s', '%d', '%s' ),
				array( '%d' )
			);

			return array(
				'current_streak'   => $mpq_new_streak,
				'longest_streak'   => $mpq_new_longest,
				'last_visit_date'  => $mpq_today,
				'total_visit_days' => $mpq_new_total,
				'updated_at'       => $mpq_now,
				'streak_updated'   => true,
			);
		}
	}
}
