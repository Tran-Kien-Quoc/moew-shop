<?php
/**
 * Isolated MySQL store for Player Level, EXP & Title (Danh hiệu).
 * Table: {$wpdb->prefix}mpq_player_progress
 *
 * Level & Title rules:
 * - Cấp 1 (Người nuôi mèo): cần 100 EXP để lên Cấp 2
 * - Cấp 2 (Con siêu sen): cần 200 EXP để lên Cấp 3
 * - Cấp 3 (Hoàng thượng yêu con sen): cần 300 EXP đạt đỉnh cao
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'MPQ_Level_Store' ) ) {
	class MPQ_Level_Store {

		/**
		 * Calculates level, current-level EXP, required EXP, and title from lifetime total EXP.
		 *
		 * @param int $mpq_total_exp Lifetime cumulative EXP.
		 * @return array<string, int|string|bool>
		 */
		public static function compute_level_state( $mpq_total_exp ) {
			$mpq_total_exp = max( 0, (int) $mpq_total_exp );
			$mpq_tiers     = MPQ_Config::get_level_tiers();

			$mpq_level_1_req = (int) $mpq_tiers[1]['required_exp']; // 100
			$mpq_level_2_req = (int) $mpq_tiers[2]['required_exp']; // 200
			$mpq_level_3_req = (int) $mpq_tiers[3]['required_exp']; // 300

			if ( $mpq_total_exp < $mpq_level_1_req ) {
				$mpq_player_level      = 1;
				$mpq_current_level_exp = $mpq_total_exp;
				$mpq_required_exp      = $mpq_level_1_req;
				$mpq_player_title      = $mpq_tiers[1]['title'];
				$mpq_is_max_mastery    = false;
			} elseif ( $mpq_total_exp < ( $mpq_level_1_req + $mpq_level_2_req ) ) {
				$mpq_player_level      = 2;
				$mpq_current_level_exp = $mpq_total_exp - $mpq_level_1_req;
				$mpq_required_exp      = $mpq_level_2_req;
				$mpq_player_title      = $mpq_tiers[2]['title'];
				$mpq_is_max_mastery    = false;
			} else {
				$mpq_player_level      = 3;
				$mpq_current_level_exp = min( $mpq_level_3_req, $mpq_total_exp - ( $mpq_level_1_req + $mpq_level_2_req ) );
				$mpq_required_exp      = $mpq_level_3_req;
				$mpq_player_title      = $mpq_tiers[3]['title'];
				$mpq_is_max_mastery    = ( $mpq_current_level_exp >= $mpq_level_3_req );
			}

			$mpq_progress_percent = $mpq_required_exp > 0
				? (int) min( 100, round( ( $mpq_current_level_exp / $mpq_required_exp ) * 100 ) )
				: 100;

			return array(
				'player_level'      => $mpq_player_level,
				'current_level_exp' => $mpq_current_level_exp,
				'required_exp'      => $mpq_required_exp,
				'total_exp'         => $mpq_total_exp,
				'player_title'      => $mpq_player_title,
				'progress_percent'  => $mpq_progress_percent,
				'is_max_mastery'    => $mpq_is_max_mastery,
			);
		}

		/**
		 * Retrieves isolated level/EXP/title record for a player.
		 *
		 * @param int $mpq_user_id WordPress user ID.
		 * @return array<string, int|string|bool>
		 */
		public static function get_player_progress( $mpq_user_id ) {
			global $wpdb;
			$mpq_user_id = absint( $mpq_user_id );
			$mpq_table   = MPQ_Database::table_progress();

			$mpq_row = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT user_id, player_level, current_level_exp, total_exp, player_title, updated_at FROM {$mpq_table} WHERE user_id = %d",
					$mpq_user_id
				),
				ARRAY_A
			);

			if ( ! $mpq_row ) {
				$mpq_now     = current_time( 'mysql' );
				$mpq_initial = self::compute_level_state( 0 );
				$wpdb->query(
					$wpdb->prepare(
						"INSERT IGNORE INTO {$mpq_table} (user_id, player_level, current_level_exp, total_exp, player_title, updated_at) VALUES (%d, %d, %d, %d, %s, %s)",
						$mpq_user_id,
						$mpq_initial['player_level'],
						$mpq_initial['current_level_exp'],
						$mpq_initial['total_exp'],
						$mpq_initial['player_title'],
						$mpq_now
					)
				);
				$mpq_initial['updated_at'] = $mpq_now;
				return $mpq_initial;
			}

			$mpq_computed               = self::compute_level_state( (int) $mpq_row['total_exp'] );
			$mpq_computed['updated_at'] = (string) $mpq_row['updated_at'];
			return $mpq_computed;
		}

		/**
		 * Awards EXP to a player, recalculates level and title, and reports if they leveled up.
		 *
		 * @param int $mpq_user_id WordPress user ID.
		 * @param int $mpq_exp_add EXP amount to award.
		 * @return array<string, mixed>
		 */
		public static function add_exp( $mpq_user_id, $mpq_exp_add ) {
			global $wpdb;
			$mpq_user_id = absint( $mpq_user_id );
			$mpq_exp_add = absint( $mpq_exp_add );

			$mpq_before = self::get_player_progress( $mpq_user_id );
			if ( $mpq_user_id <= 0 || $mpq_exp_add <= 0 ) {
				return array(
					'progress'   => $mpq_before,
					'leveled_up' => false,
					'old_level'  => (int) $mpq_before['player_level'],
					'new_level'  => (int) $mpq_before['player_level'],
					'new_title'  => (string) $mpq_before['player_title'],
				);
			}

			$mpq_new_total_exp = (int) $mpq_before['total_exp'] + $mpq_exp_add;
			$mpq_after         = self::compute_level_state( $mpq_new_total_exp );
			$mpq_now           = current_time( 'mysql' );
			$mpq_table         = MPQ_Database::table_progress();

			$wpdb->update(
				$mpq_table,
				array(
					'player_level'      => (int) $mpq_after['player_level'],
					'current_level_exp' => (int) $mpq_after['current_level_exp'],
					'total_exp'         => (int) $mpq_after['total_exp'],
					'player_title'      => (string) $mpq_after['player_title'],
					'updated_at'        => $mpq_now,
				),
				array( 'user_id' => $mpq_user_id ),
				array( '%d', '%d', '%d', '%s', '%s' ),
				array( '%d' )
			);

			$mpq_after['updated_at'] = $mpq_now;
			$mpq_leveled_up          = ( (int) $mpq_after['player_level'] > (int) $mpq_before['player_level'] );

			return array(
				'progress'   => $mpq_after,
				'leveled_up' => $mpq_leveled_up,
				'old_level'  => (int) $mpq_before['player_level'],
				'new_level'  => (int) $mpq_after['player_level'],
				'new_title'  => (string) $mpq_after['player_title'],
			);
		}
	}
}
