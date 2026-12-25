<?php
/**
 * W3 Total Cache-safe AJAX endpoints for Meow Paw Quest.
 * All player-specific data is served dynamically via admin-ajax.php with strict no-cache headers
 * so cached HTML pages NEVER leak stale data, stale nonces, or another customer's points!
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'MPQ_Ajax' ) ) {
	class MPQ_Ajax {

		const NONCE_ACTION = 'mpq_game_secure_nonce';

		/**
		 * Registers WordPress AJAX hooks with unique mpq_ prefix.
		 */
		public static function init() {
			add_action( 'wp_ajax_mpq_bootstrap', array( __CLASS__, 'handle_bootstrap' ) );
			add_action( 'wp_ajax_nopriv_mpq_bootstrap', array( __CLASS__, 'handle_bootstrap_guest' ) );

			add_action( 'wp_ajax_mpq_complete_quest', array( __CLASS__, 'handle_complete_quest' ) );
			add_action( 'wp_ajax_mpq_redeem_voucher', array( __CLASS__, 'handle_redeem_voucher' ) );
			add_action( 'wp_ajax_mpq_game_logout', array( __CLASS__, 'handle_game_logout' ) );
		}

		/**
		 * Sends strict anti-cache headers compatible with W3 Total Cache & CDNs.
		 */
		private static function send_nocache_headers() {
			if ( ! defined( 'DONOTCACHEPAGE' ) ) {
				define( 'DONOTCACHEPAGE', true );
			}
			if ( ! defined( 'DONOTCACHEOBJECT' ) ) {
				define( 'DONOTCACHEOBJECT', true );
			}
			if ( ! defined( 'DONOTCACHEDB' ) ) {
				define( 'DONOTCACHEDB', true );
			}
			nocache_headers();
			header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0' );
			header( 'Pragma: no-cache' );
		}

		/**
		 * Builds full isolated player payload — each feature returned under its OWN distinct key.
		 *
		 * @param int   $mpq_user_id     WordPress user ID.
		 * @param array $mpq_streak_data Latest streak data.
		 * @return array<string, mixed>
		 */
		private static function build_player_payload( $mpq_user_id, $mpq_streak_data = null ) {
			$mpq_user = get_userdata( $mpq_user_id );

			// Isolated variable #1: Customer profile info.
			$mpq_customer_info = array(
				'user_id'      => (int) $mpq_user_id,
				'display_name' => $mpq_user ? (string) $mpq_user->display_name : 'Khách hàng',
				'user_email'   => $mpq_user ? (string) $mpq_user->user_email : '',
				'avatar_url'   => get_avatar_url( $mpq_user_id, array( 'size' => 96 ) ),
			);

			// Isolated variable #2: Paw Points store.
			$mpq_points_state = MPQ_Points_Store::get_player_points( $mpq_user_id );

			// Isolated variable #3: Level, EXP & Title store.
			$mpq_level_state = MPQ_Level_Store::get_player_progress( $mpq_user_id );

			// Isolated variable #4: Daily visit Streak store.
			if ( null === $mpq_streak_data ) {
				$mpq_streak_data = MPQ_Streak_Store::get_player_streak( $mpq_user_id );
			}

			// Isolated variable #5: Daily Quests state.
			$mpq_quests_state = MPQ_Quest_Store::get_quests_with_status( $mpq_user_id );

			// Isolated variable #6: Voucher catalog (15%, 20%, 30%).
			$mpq_voucher_catalog = MPQ_Voucher_Store::get_catalog( true );

			// Isolated variable #7: Customer's redeemed vouchers.
			$mpq_user_vouchers = MPQ_Voucher_Store::get_user_vouchers( $mpq_user_id );

			// Isolated variable #8: Level tiers info.
			$mpq_level_tiers = array_values( MPQ_Config::get_level_tiers() );

			return array(
				'logged_in'       => true,
				'fresh_nonce'     => wp_create_nonce( self::NONCE_ACTION ),
				'today_date'      => MPQ_Config::get_today_date(),
				'customer_info'   => $mpq_customer_info,
				'paw_points_data' => $mpq_points_state,
				'level_exp_data'  => $mpq_level_state,
				'streak_data'     => $mpq_streak_data,
				'daily_quests'    => $mpq_quests_state,
				'voucher_catalog' => $mpq_voucher_catalog,
				'user_vouchers'   => $mpq_user_vouchers,
				'level_tiers'     => $mpq_level_tiers,
				'wc_active'       => class_exists( 'WooCommerce' ),
			);
		}

		/**
		 * Guest bootstrap (read-only catalog + login prompt, zero private data exposed).
		 */
		public static function handle_bootstrap_guest() {
			self::send_nocache_headers();

			$mpq_login_url = MPQ_Auth::get_auth_url();

			wp_send_json_success(
				array(
					'logged_in'       => false,
					'login_url'       => esc_url_raw( $mpq_login_url ),
					'today_date'      => MPQ_Config::get_today_date(),
					'daily_quests'    => array_values( MPQ_Config::get_daily_quests() ),
					'voucher_catalog' => MPQ_Voucher_Store::get_catalog( true ),
					'level_tiers'     => array_values( MPQ_Config::get_level_tiers() ),
					'wc_active'       => class_exists( 'WooCommerce' ),
				)
			);
		}

		/**
		 * Logged-in bootstrap: records daily visit streak & returns fresh nonce + isolated data.
		 */
		public static function handle_bootstrap() {
			self::send_nocache_headers();

			if ( ! is_user_logged_in() ) {
				self::handle_bootstrap_guest();
				return;
			}

			$mpq_user_id     = get_current_user_id();
			$mpq_streak_data = MPQ_Streak_Store::record_daily_visit( $mpq_user_id );

			wp_send_json_success( self::build_player_payload( $mpq_user_id, $mpq_streak_data ) );
		}

		/**
		 * Completes one of the 6 daily quests, awarding EXP and Paw Points into separate MySQL tables.
		 */
		public static function handle_complete_quest() {
			self::send_nocache_headers();

			if ( ! is_user_logged_in() ) {
				wp_send_json_error(
					array( 'message' => 'Vui lòng đăng nhập tài khoản để nhận điểm Paw Points nhé!' ),
					401
				);
			}

			if ( ! check_ajax_referer( self::NONCE_ACTION, 'mpq_nonce', false ) ) {
				wp_send_json_error(
					array( 'message' => 'Phiên làm việc đã hết hạn, vui lòng tải lại trang.' ),
					403
				);
			}

			$mpq_user_id   = get_current_user_id();
			$mpq_quest_key = isset( $_POST['quest_key'] ) ? sanitize_key( wp_unslash( $_POST['quest_key'] ) ) : '';

			$mpq_quest = MPQ_Quest_Store::mark_quest_completed( $mpq_user_id, $mpq_quest_key );
			if ( is_wp_error( $mpq_quest ) ) {
				wp_send_json_error( array( 'message' => $mpq_quest->get_error_message() ), 400 );
			}

			// Award into SEPARATE stores.
			$mpq_exp_award    = (int) $mpq_quest['exp_reward'];
			$mpq_points_award = (int) $mpq_quest['paw_reward'];

			MPQ_Points_Store::add_points( $mpq_user_id, $mpq_points_award );
			$mpq_level_result = MPQ_Level_Store::add_exp( $mpq_user_id, $mpq_exp_award );
			$mpq_streak_data  = MPQ_Streak_Store::record_daily_visit( $mpq_user_id );

			MPQ_Activity_Log::log(
				$mpq_user_id,
				'quest_complete',
				$mpq_points_award,
				$mpq_exp_award,
				$mpq_quest_key,
				sprintf( 'Hoàn thành nhiệm vụ: %s', $mpq_quest['title'] )
			);

			$mpq_payload                 = self::build_player_payload( $mpq_user_id, $mpq_streak_data );
			$mpq_payload['quest_reward'] = array(
				'quest_key'      => $mpq_quest_key,
				'title'          => (string) $mpq_quest['title'],
				'scene_anim'     => (string) $mpq_quest['scene_anim'],
				'exp_awarded'    => $mpq_exp_award,
				'points_awarded' => $mpq_points_award,
				'leveled_up'     => ! empty( $mpq_level_result['leveled_up'] ),
				'new_level'      => (int) $mpq_level_result['new_level'],
				'new_title'      => (string) $mpq_level_result['new_title'],
			);

			wp_send_json_success( $mpq_payload );
		}

		/**
		 * Redeems a 15%, 20%, or 30% voucher using Paw Points.
		 */
		public static function handle_redeem_voucher() {
			self::send_nocache_headers();

			if ( ! is_user_logged_in() ) {
				wp_send_json_error(
					array( 'message' => 'Vui lòng đăng nhập để đổi mã giảm giá nhé!' ),
					401
				);
			}

			if ( ! check_ajax_referer( self::NONCE_ACTION, 'mpq_nonce', false ) ) {
				wp_send_json_error(
					array( 'message' => 'Phiên làm việc đã hết hạn, vui lòng tải lại trang.' ),
					403
				);
			}

			$mpq_user_id     = get_current_user_id();
			$mpq_voucher_key = isset( $_POST['voucher_key'] ) ? sanitize_key( wp_unslash( $_POST['voucher_key'] ) ) : '';

			$mpq_redeemed = MPQ_Voucher_Store::redeem_voucher( $mpq_user_id, $mpq_voucher_key );
			if ( is_wp_error( $mpq_redeemed ) ) {
				wp_send_json_error( array( 'message' => $mpq_redeemed->get_error_message() ), 400 );
			}

			$mpq_payload                     = self::build_player_payload( $mpq_user_id );
			$mpq_payload['redeemed_voucher'] = $mpq_redeemed;

			wp_send_json_success( $mpq_payload );
		}

		/**
		 * Logs the current player out cleanly and returns fresh guest payload.
		 */
		public static function handle_game_logout() {
			self::send_nocache_headers();

			if ( ! check_ajax_referer( self::NONCE_ACTION, 'mpq_nonce', false ) ) {
				wp_send_json_error(
					array( 'message' => 'Phiên làm việc đã hết hạn, vui lòng tải lại trang.' ),
					403
				);
			}

			wp_logout();

			$mpq_login_url = MPQ_Auth::get_auth_url();

			wp_send_json_success(
				array(
					'logged_in'       => false,
					'login_url'       => esc_url_raw( $mpq_login_url ),
					'today_date'      => MPQ_Config::get_today_date(),
					'daily_quests'    => array_values( MPQ_Config::get_daily_quests() ),
					'voucher_catalog' => MPQ_Voucher_Store::get_catalog( true ),
					'user_vouchers'   => array(),
					'level_tiers'     => array_values( MPQ_Config::get_level_tiers() ),
					'wc_active'       => class_exists( 'WooCommerce' ),
					'message'         => 'Bạn đã đăng xuất tài khoản.',
				)
			);
		}
	}
}
