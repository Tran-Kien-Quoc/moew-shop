<?php
/**
 * Isolated MySQL store for audit & activity ledger logs.
 * Table: {$wpdb->prefix}mpq_activity_logs
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'MPQ_Activity_Log' ) ) {
	class MPQ_Activity_Log {

		/**
		 * Inserts a single audit entry into mpq_activity_logs.
		 *
		 * @param int    $mpq_user_id      WordPress user ID.
		 * @param string $mpq_action_type  Action type (e.g. quest_complete, voucher_redeem, admin_adjust).
		 * @param int    $mpq_points_delta Signed Paw Points delta.
		 * @param int    $mpq_exp_delta    Signed EXP delta.
		 * @param string $mpq_reference    Reference key (quest key or voucher code).
		 * @param string $mpq_note         Human-readable Vietnamese note.
		 */
		public static function log( $mpq_user_id, $mpq_action_type, $mpq_points_delta, $mpq_exp_delta, $mpq_reference = '', $mpq_note = '' ) {
			global $wpdb;
			$mpq_table = MPQ_Database::table_activity_logs();

			$wpdb->insert(
				$mpq_table,
				array(
					'user_id'       => absint( $mpq_user_id ),
					'action_type'   => sanitize_key( $mpq_action_type ),
					'points_delta'  => (int) $mpq_points_delta,
					'exp_delta'     => (int) $mpq_exp_delta,
					'reference_key' => sanitize_text_field( $mpq_reference ),
					'note'          => sanitize_text_field( $mpq_note ),
					'created_at'    => current_time( 'mysql' ),
				),
				array( '%d', '%s', '%d', '%d', '%s', '%s', '%s' )
			);
		}

		/**
		 * Retrieves recent log entries for a customer or globally for admin.
		 *
		 * @param int $mpq_user_id Optional user ID (0 = all).
		 * @param int $mpq_limit   Max rows.
		 * @return array<int, array<string, mixed>>
		 */
		public static function get_recent( $mpq_user_id = 0, $mpq_limit = 20 ) {
			global $wpdb;
			$mpq_table = MPQ_Database::table_activity_logs();
			$mpq_limit = max( 1, min( 100, absint( $mpq_limit ) ) );

			if ( $mpq_user_id > 0 ) {
				$mpq_rows = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT id, user_id, action_type, points_delta, exp_delta, reference_key, note, created_at
						 FROM {$mpq_table}
						 WHERE user_id = %d
						 ORDER BY id DESC
						 LIMIT %d",
						absint( $mpq_user_id ),
						$mpq_limit
					),
					ARRAY_A
				);
			} else {
				$mpq_rows = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT id, user_id, action_type, points_delta, exp_delta, reference_key, note, created_at
						 FROM {$mpq_table}
						 ORDER BY id DESC
						 LIMIT %d",
						$mpq_limit
					),
					ARRAY_A
				);
			}

			return is_array( $mpq_rows ) ? $mpq_rows : array();
		}
	}
}
