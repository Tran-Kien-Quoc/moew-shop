<?php
/**
 * Central configuration for Meow Paw Quest.
 * Defines the 6 daily quests, 3 level/title tiers (100 / 200 / 300 EXP),
 * default voucher tiers (15% / 20% / 30%), and isolated option keys.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'MPQ_Config' ) ) {
	class MPQ_Config {

		/**
		 * Brand primary color extracted from 2.jpg.
		 */
		const BRAND_PRIMARY_HEX = '#F67436';

		/**
		 * Distinct WordPress option key for plugin settings.
		 */
		const OPTION_SETTINGS = 'mpq_plugin_settings';

		/**
		 * Distinct WordPress option key for database schema version.
		 */
		const OPTION_DB_VERSION = 'mpq_db_schema_version';

		/**
		 * WooCommerce My Account endpoint slug.
		 */
		const ACCOUNT_ENDPOINT = 'meow-paw-quest';

		/**
		 * Returns the 6 daily quests specified by the store owner.
		 * Each quest grants separate EXP and Paw Points rewards.
		 *
		 * @return array<string, array<string, mixed>>
		 */
		public static function get_daily_quests() {
			return array(
				'feed_cat'     => array(
					'quest_key'   => 'feed_cat',
					'title'       => 'Cho mèo ăn',
					'description' => 'Đổ đầy hạt cá hồi và pate thơm ngon cho boss nhỏ.',
					'tag'         => 'ăn-uống',
					'exp_reward'  => 5,
					'paw_reward'  => 5,
					'scene_anim'  => 'feed',
					'icon'        => 'bowl',
					'sort_order'  => 1,
				),
				'play_cat'     => array(
					'quest_key'   => 'play_cat',
					'title'       => 'Chơi với mèo',
					'description' => 'Tung cuộn len cam và đùa nghịch cùng hoàng thượng.',
					'tag'         => 'vui-chơi',
					'exp_reward'  => 10,
					'paw_reward'  => 10,
					'scene_anim'  => 'play',
					'icon'        => 'yarn',
					'sort_order'  => 2,
				),
				'change_sand'  => array(
					'quest_key'   => 'change_sand',
					'title'       => 'Thay cát cho mèo',
					'description' => 'Thay cát mới thơm tho, giữ nhà vệ sinh sạch sẽ.',
					'tag'         => 'vệ-sinh',
					'exp_reward'  => 10,
					'paw_reward'  => 10,
					'scene_anim'  => 'sand',
					'icon'        => 'sand',
					'sort_order'  => 3,
				),
				'brush_fur'    => array(
					'quest_key'   => 'brush_fur',
					'title'       => 'Chải lông cho mèo',
					'description' => 'Chải bộ lông mềm mượt óng ả cho bé mèo cam.',
					'tag'         => 'chăm-sóc',
					'exp_reward'  => 5,
					'paw_reward'  => 5,
					'scene_anim'  => 'brush',
					'icon'        => 'brush',
					'sort_order'  => 4,
				),
				'take_photo'   => array(
					'quest_key'   => 'take_photo',
					'title'       => 'Chụp ảnh cho mèo',
					'description' => 'Lưu lại khoảnh khắc chibi siêu đáng yêu hôm nay.',
					'tag'         => 'kỷ-niệm',
					'exp_reward'  => 10,
					'paw_reward'  => 10,
					'scene_anim'  => 'photo',
					'icon'        => 'camera',
					'sort_order'  => 5,
				),
				'clean_waste'  => array(
					'quest_key'   => 'clean_waste',
					'title'       => 'Dọn chất thải cho mèo',
					'description' => 'Dọn sạch gọn gàng để boss luôn vui vẻ khỏe mạnh.',
					'tag'         => 'vệ-sinh',
					'exp_reward'  => 15,
					'paw_reward'  => 15,
					'scene_anim'  => 'clean',
					'icon'        => 'clean',
					'sort_order'  => 6,
				),
			);
		}

		/**
		 * Returns the 3 progressive levels / titles.
		 * Cấp 1 cần 100 EXP -> mở khóa Cấp 2 (Con siêu sen)
		 * Cấp 2 cần 200 EXP -> mở khóa Cấp 3 (Hoàng thượng yêu con sen)
		 * Cấp 3 cần 300 EXP -> Đỉnh cao Hoàng thượng yêu con sen
		 *
		 * @return array<int, array<string, mixed>>
		 */
		public static function get_level_tiers() {
			return array(
				1 => array(
					'level'        => 1,
					'title'        => 'Người nuôi mèo',
					'required_exp' => 100,
					'badge_label'  => 'Cấp 1',
					'perk'         => 'Khởi đầu hành trình chăm sóc bé mèo cam',
				),
				2 => array(
					'level'        => 2,
					'title'        => 'Con siêu sen',
					'required_exp' => 200,
					'badge_label'  => 'Cấp 2',
					'perk'         => 'Sen chăm chỉ được boss tin tưởng hết mực',
				),
				3 => array(
					'level'        => 3,
					'title'        => 'Hoàng thượng yêu con sen',
					'required_exp' => 300,
					'badge_label'  => 'Cấp 3',
					'perk'         => 'Danh hiệu tối thượng — boss cưng chiều nhất nhà!',
				),
			);
		}

		/**
		 * Returns default 3 voucher packages for the Paw Points store.
		 *
		 * @return array<int, array<string, mixed>>
		 */
		public static function get_default_vouchers() {
			return array(
				array(
					'voucher_key'      => 'mpq_voucher_15',
					'voucher_name'     => 'Voucher Giảm 15%',
					'discount_percent' => 15,
					'points_cost'      => 100,
					'expiry_days'      => 30,
					'is_active'        => 1,
					'sort_order'       => 1,
				),
				array(
					'voucher_key'      => 'mpq_voucher_20',
					'voucher_name'     => 'Voucher Giảm 20%',
					'discount_percent' => 20,
					'points_cost'      => 180,
					'expiry_days'      => 30,
					'is_active'        => 1,
					'sort_order'       => 2,
				),
				array(
					'voucher_key'      => 'mpq_voucher_30',
					'voucher_name'     => 'Voucher Giảm 30%',
					'discount_percent' => 30,
					'points_cost'      => 300,
					'expiry_days'      => 30,
					'is_active'        => 1,
					'sort_order'       => 3,
				),
			);
		}

		/**
		 * Returns default plugin settings.
		 * Floating button defaults to bottom-left so it never overlaps Tidio Chat (bottom-right).
		 *
		 * @return array<string, mixed>
		 */
		public static function get_default_settings() {
			return array(
				'game_title'             => 'Meow Paw Quest',
				'cat_name'               => 'Bé Cam',
				'enable_account_tab'     => 1,
				'enable_floating_button' => 1,
				'floating_position'      => 'left',
				'game_page_url'          => '',
				'auth_page_url'          => '',
				'keep_data_on_uninstall' => 1,
				'sound_enabled_default'  => 1,
			);
		}

		/**
		 * Returns merged plugin settings.
		 *
		 * @return array<string, mixed>
		 */
		public static function get_settings() {
			$mpq_saved_settings = get_option( self::OPTION_SETTINGS, array() );
			if ( ! is_array( $mpq_saved_settings ) ) {
				$mpq_saved_settings = array();
			}
			return wp_parse_args( $mpq_saved_settings, self::get_default_settings() );
		}

		/**
		 * Returns today's date in WordPress configured local timezone.
		 *
		 * @return string YYYY-MM-DD
		 */
		public static function get_today_date() {
			if ( function_exists( 'wp_date' ) ) {
				return wp_date( 'Y-m-d' );
			}
			return current_time( 'Y-m-d' );
		}

		/**
		 * Returns yesterday's date in WordPress configured local timezone.
		 *
		 * @return string YYYY-MM-DD
		 */
		public static function get_yesterday_date() {
			$mpq_timestamp = current_time( 'timestamp' ) - DAY_IN_SECONDS;
			return gmdate( 'Y-m-d', $mpq_timestamp );
		}
	}
}
