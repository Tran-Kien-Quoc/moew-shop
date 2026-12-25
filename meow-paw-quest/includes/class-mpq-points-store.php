<?php
/**
 * Isolated MySQL store for customer Paw Points.
 * Table: {$wpdb->prefix}mpq_player_points
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'MPQ_Points_Store' ) ) {
	class MPQ_Points_Store {

		/**
		 * Ensures a points row exists for the customer and returns isolated point variables.
		 *
		 * @param int $mpq_user_id WordPress user ID.
		 * @return array<string, int|string>
		 */
		public static function get_player_points( $mpq_user_id ) {
			global $wpdb;
			$mpq_user_id = absint( $mpq_user_id );
			$mpq_table   = MPQ_Database::table_points();

			$mpq_row = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT user_id, paw_points_balance, paw_points_earned_total, paw_points_spent_total, updated_at FROM {$mpq_table} WHERE user_id = %d",
					$mpq_user_id
				),
				ARRAY_A
			);

			if ( ! $mpq_row ) {
				$mpq_now = current_time( 'mysql' );
				$wpdb->query(
					$wpdb->prepare(
						"INSERT IGNORE INTO {$mpq_table} (user_id, paw_points_balance, paw_points_earned_total, paw_points_spent_total, updated_at) VALUES (%d, 0, 0, 0, %s)",
						$mpq_user_id,
						$mpq_now
					)
				);
				return array(
					'paw_points_balance'      => 0,
					'paw_points_earned_total' => 0,
					'paw_points_spent_total'  => 0,
					'updated_at'              => $mpq_now,
				);
			}

			return array(
				'paw_points_balance'      => (int) $mpq_row['paw_points_balance'],
				'paw_points_earned_total' => (int) $mpq_row['paw_points_earned_total'],
				'paw_points_spent_total'  => (int) $mpq_row['paw_points_spent_total'],
				'updated_at'              => (string) $mpq_row['updated_at'],
			);
		}

		/**
		 * Atomically adds Paw Points to a customer account.
		 *
		 * @param int $mpq_user_id WordPress user ID.
		 * @param int $mpq_amount  Positive Paw Points amount to add.
		 * @return array<string, int|string>
		 */
		public static function add_points( $mpq_user_id, $mpq_amount ) {
			global $wpdb;
			$mpq_user_id = absint( $mpq_user_id );
			$mpq_amount  = absint( $mpq_amount );

			if ( $mpq_user_id <= 0 || $mpq_amount <= 0 ) {
				return self::get_player_points( $mpq_user_id );
			}

			self::get_player_points( $mpq_user_id );

			$mpq_table = MPQ_Database::table_points();
			$mpq_now   = current_time( 'mysql' );

			$wpdb->query(
				$wpdb->prepare(
					"UPDATE {$mpq_table}
					 SET paw_points_balance = paw_points_balance + %d,
					     paw_points_earned_total = paw_points_earned_total + %d,
					     updated_at = %s
					 WHERE user_id = %d",
					$mpq_amount,
					$mpq_amount,
					$mpq_now,
					$mpq_user_id
				)
			);

			return self::get_player_points( $mpq_user_id );
		}

		/**
		 * Atomically deducts Paw Points ONLY if the customer has sufficient balance.
		 * Prevents race-condition double spending.
		 *
		 * @param int $mpq_user_id WordPress user ID.
		 * @param int $mpq_amount  Positive Paw Points amount to deduct.
		 * @return bool True on successful atomic deduction, false if insufficient balance.
		 */
		public static function spend_points( $mpq_user_id, $mpq_amount ) {
			global $wpdb;
			$mpq_user_id = absint( $mpq_user_id );
			$mpq_amount  = absint( $mpq_amount );

			if ( $mpq_user_id <= 0 || $mpq_amount <= 0 ) {
				return false;
			}

			self::get_player_points( $mpq_user_id );

			$mpq_table    = MPQ_Database::table_points();
			$mpq_now      = current_time( 'mysql' );
			$mpq_affected = $wpdb->query(
				$wpdb->prepare(
					"UPDATE {$mpq_table}
					 SET paw_points_balance = paw_points_balance - %d,
					     paw_points_spent_total = paw_points_spent_total + %d,
					     updated_at = %s
					 WHERE user_id = %d AND paw_points_balance >= %d",
					$mpq_amount,
					$mpq_amount,
					$mpq_now,
					$mpq_user_id,
					$mpq_amount
				)
			);

			return ( $mpq_affected && $mpq_affected > 0 );
		}

		/**
		 * Admin adjustment helper (allows adding or subtracting safely without going negative).
		 *
		 * @param int $mpq_user_id WordPress user ID.
		 * @param int $mpq_delta   Signed delta.
		 * @return array<string, int|string>
		 */
		public static function admin_adjust( $mpq_user_id, $mpq_delta ) {
			$mpq_delta = (int) $mpq_delta;
			if ( $mpq_delta > 0 ) {
				return self::add_points( $mpq_user_id, $mpq_delta );
			}
			if ( $mpq_delta < 0 ) {
				self::spend_points( $mpq_user_id, abs( $mpq_delta ) );
			}
			return self::get_player_points( $mpq_user_id );
		}
	}
}
