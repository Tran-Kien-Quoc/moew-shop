<?php
/**
 * Login & Registration module for Meow Paw Quest ([meow_paw_auth]).
 * - Uses WordPress native wp_signon() & wp_create_user() so Limit Login Attempts Reloaded
 *   and Really Simple Security continue to protect the site natively.
 * - Stores extended registration info in its OWN isolated MySQL table:
 *   {$wpdb->prefix}mpq_customer_profiles (passwords are NEVER stored in plain text!).
 * - All AJAX endpoints emit strict no-store headers for W3 Total Cache safety.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'MPQ_Auth' ) ) {
	class MPQ_Auth {

		const NONCE_ACTION = 'mpq_auth_secure_nonce';

		/**
		 * Tracks whether auth assets were enqueued in current request.
		 *
		 * @var bool
		 */
		private static $assets_enqueued = false;

		/**
		 * Registers shortcode, assets & AJAX actions with unique mpq_ prefix.
		 */
		public static function init() {
			add_shortcode( 'meow_paw_auth', array( __CLASS__, 'render_shortcode' ) );
			add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );

			add_action( 'wp_ajax_mpq_auth_nonce', array( __CLASS__, 'handle_fresh_nonce' ) );
			add_action( 'wp_ajax_nopriv_mpq_auth_nonce', array( __CLASS__, 'handle_fresh_nonce' ) );

			add_action( 'wp_ajax_mpq_auth_login', array( __CLASS__, 'handle_login' ) );
			add_action( 'wp_ajax_nopriv_mpq_auth_login', array( __CLASS__, 'handle_login' ) );

			add_action( 'wp_ajax_mpq_auth_register', array( __CLASS__, 'handle_register' ) );
			add_action( 'wp_ajax_nopriv_mpq_auth_register', array( __CLASS__, 'handle_register' ) );

			add_action( 'wp_ajax_mpq_auth_logout', array( __CLASS__, 'handle_logout' ) );
			add_action( 'wp_ajax_nopriv_mpq_auth_logout', array( __CLASS__, 'handle_logout' ) );
		}

		/**
		 * Detects checkout/cart pages so Payoneer Checkout & PayPal Payments stay untouched.
		 *
		 * @return bool
		 */
		private static function is_payment_sensitive_page() {
			if ( function_exists( 'is_checkout' ) && is_checkout() ) {
				return true;
			}
			if ( function_exists( 'is_cart' ) && is_cart() ) {
				return true;
			}
			if ( function_exists( 'is_wc_endpoint_url' ) && ( is_wc_endpoint_url( 'order-pay' ) || is_wc_endpoint_url( 'order-received' ) ) ) {
				return true;
			}
			return false;
		}

		/**
		 * Strict no-cache headers for W3 Total Cache & CDNs.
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
			if ( ! headers_sent() ) {
				nocache_headers();
				header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0' );
				header( 'Pragma: no-cache' );
			}
		}

		/**
		 * Detects whether the site/request uses HTTPS, including behind reverse proxies.
		 *
		 * @return bool
		 */
		private static function is_https_request() {
			if ( is_ssl() ) {
				return true;
			}
			if ( ! empty( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) && false !== stripos( wp_unslash( $_SERVER['HTTP_X_FORWARDED_PROTO'] ), 'https' ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				return true;
			}
			if ( ! empty( $_SERVER['HTTP_X_FORWARDED_SSL'] ) && 'on' === strtolower( wp_unslash( $_SERVER['HTTP_X_FORWARDED_SSL'] ) ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				return true;
			}
			if ( ! empty( $_SERVER['HTTP_CF_VISITOR'] ) && false !== stripos( wp_unslash( $_SERVER['HTTP_CF_VISITOR'] ), '"https"' ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				return true;
			}
			if ( 0 === stripos( home_url(), 'https://' ) || 0 === stripos( site_url(), 'https://' ) ) {
				return true;
			}
			return false;
		}

		/**
		 * Registers auth CSS/JS assets conditionally.
		 */
		public static function register_assets() {
			if ( self::is_payment_sensitive_page() ) {
				return;
			}

			wp_register_style(
				'mpq-auth-style',
				MPQ_PLUGIN_URL . 'assets/css/mpq-auth.css',
				array(),
				MPQ_VERSION
			);

			wp_register_script(
				'mpq-auth-script',
				MPQ_PLUGIN_URL . 'assets/js/mpq-auth.js',
				array(),
				MPQ_VERSION,
				true
			);

			global $post;
			if ( is_a( $post, 'WP_Post' ) && has_shortcode( $post->post_content, 'meow_paw_auth' ) ) {
				self::enqueue_assets();
			}
		}

		/**
		 * Enqueues auth assets with runtime config.
		 */
		public static function enqueue_assets() {
			if ( self::$assets_enqueued || self::is_payment_sensitive_page() ) {
				return;
			}

			self::$assets_enqueued = true;
			wp_enqueue_style( 'mpq-auth-style' );
			wp_enqueue_script( 'mpq-auth-script' );

			$mpq_settings = MPQ_Config::get_settings();
			$mpq_game_url = ! empty( $mpq_settings['game_page_url'] )
				? (string) $mpq_settings['game_page_url']
				: ( class_exists( 'WooCommerce' ) && function_exists( 'wc_get_endpoint_url' ) && function_exists( 'wc_get_page_permalink' )
					? wc_get_endpoint_url( MPQ_Config::ACCOUNT_ENDPOINT, '', wc_get_page_permalink( 'myaccount' ) )
					: home_url( '/' ) );

			wp_localize_script(
				'mpq-auth-script',
				'mpqAuthConfig',
				array(
					'ajaxUrl'   => esc_url_raw( admin_url( 'admin-ajax.php', 'relative' ) ),
					'gameUrl'   => esc_url_raw( $mpq_game_url ),
					'logoUrl'   => esc_url_raw( MPQ_PLUGIN_URL . 'assets/images/logo-cat.jpg' ),
					'isPreview' => false,
				)
			);
		}

		/**
		 * Returns the configured auth URL (or WC My Account / wp-login fallback).
		 *
		 * @return string
		 */
		public static function get_auth_url() {
			$mpq_settings = MPQ_Config::get_settings();
			if ( ! empty( $mpq_settings['auth_page_url'] ) ) {
				return (string) $mpq_settings['auth_page_url'];
			}
			if ( class_exists( 'WooCommerce' ) && function_exists( 'wc_get_page_permalink' ) ) {
				return (string) wc_get_page_permalink( 'myaccount' );
			}
			return wp_login_url( wp_get_referer() ? wp_get_referer() : home_url( '/' ) );
		}

		/**
		 * Renders [meow_paw_auth] shortcode.
		 *
		 * @return string
		 */
		public static function render_shortcode() {
			self::enqueue_assets();

			$mpq_settings = MPQ_Config::get_settings();
			$mpq_logo_url = MPQ_PLUGIN_URL . 'assets/images/logo-cat.jpg';
			$mpq_game_url = ! empty( $mpq_settings['game_page_url'] )
				? (string) $mpq_settings['game_page_url']
				: ( class_exists( 'WooCommerce' ) && function_exists( 'wc_get_endpoint_url' ) && function_exists( 'wc_get_page_permalink' )
					? wc_get_endpoint_url( MPQ_Config::ACCOUNT_ENDPOINT, '', wc_get_page_permalink( 'myaccount' ) )
					: home_url( '/' ) );

			ob_start();
			include MPQ_PLUGIN_DIR . 'templates/auth-view.php';
			return (string) ob_get_clean();
		}

		/**
		 * Saves or updates a customer's isolated profile record in mpq_customer_profiles.
		 *
		 * @param int   $mpq_user_id WordPress user ID.
		 * @param array $mpq_data    Profile fields.
		 */
		public static function save_profile( $mpq_user_id, $mpq_data ) {
			global $wpdb;
			$mpq_user_id = absint( $mpq_user_id );
			if ( $mpq_user_id <= 0 ) {
				return;
			}

			$mpq_table = MPQ_Database::table_profiles();
			$mpq_now   = current_time( 'mysql' );
			$mpq_exist = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT user_id FROM {$mpq_table} WHERE user_id = %d",
					$mpq_user_id
				)
			);

			$mpq_full_name = isset( $mpq_data['full_name'] ) ? sanitize_text_field( $mpq_data['full_name'] ) : '';
			$mpq_username  = isset( $mpq_data['username'] ) ? sanitize_user( $mpq_data['username'], true ) : '';
			$mpq_email     = isset( $mpq_data['email'] ) ? sanitize_email( $mpq_data['email'] ) : '';
			$mpq_phone     = isset( $mpq_data['phone'] ) ? sanitize_text_field( $mpq_data['phone'] ) : '';
			$mpq_cat_name  = isset( $mpq_data['cat_name'] ) ? sanitize_text_field( $mpq_data['cat_name'] ) : 'Bé Cam';

			if ( $mpq_exist ) {
				$wpdb->update(
					$mpq_table,
					array(
						'full_name' => $mpq_full_name,
						'phone'     => $mpq_phone,
						'cat_name'  => $mpq_cat_name,
					),
					array( 'user_id' => $mpq_user_id ),
					array( '%s', '%s', '%s' ),
					array( '%d' )
				);
			} else {
				$wpdb->insert(
					$mpq_table,
					array(
						'user_id'       => $mpq_user_id,
						'full_name'     => $mpq_full_name,
						'username'      => $mpq_username,
						'email'         => $mpq_email,
						'phone'         => $mpq_phone,
						'cat_name'      => $mpq_cat_name,
						'registered_at' => $mpq_now,
						'last_login_at' => $mpq_now,
						'login_count'   => 1,
					),
					array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d' )
				);
			}
		}

		/**
		 * Updates login timestamp & counter inside mpq_customer_profiles.
		 *
		 * @param int $mpq_user_id WordPress user ID.
		 */
		public static function record_login( $mpq_user_id ) {
			global $wpdb;
			$mpq_user_id = absint( $mpq_user_id );
			if ( $mpq_user_id <= 0 ) {
				return;
			}

			$mpq_table = MPQ_Database::table_profiles();
			$mpq_now   = current_time( 'mysql' );
			$mpq_exist = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT user_id FROM {$mpq_table} WHERE user_id = %d",
					$mpq_user_id
				)
			);

			if ( $mpq_exist ) {
				$wpdb->query(
					$wpdb->prepare(
						"UPDATE {$mpq_table}
						 SET last_login_at = %s,
						     login_count = login_count + 1
						 WHERE user_id = %d",
						$mpq_now,
						$mpq_user_id
					)
				);
			} else {
				$mpq_user = get_userdata( $mpq_user_id );
				if ( $mpq_user ) {
					$wpdb->insert(
						$mpq_table,
						array(
							'user_id'       => $mpq_user_id,
							'full_name'     => (string) $mpq_user->display_name,
							'username'      => (string) $mpq_user->user_login,
							'email'         => (string) $mpq_user->user_email,
							'phone'         => (string) get_user_meta( $mpq_user_id, 'billing_phone', true ),
							'cat_name'      => 'Bé Cam',
							'registered_at' => (string) $mpq_user->user_registered,
							'last_login_at' => $mpq_now,
							'login_count'   => 1,
						),
						array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d' )
					);
				}
			}
		}

		/**
		 * Returns a customer profile row from mpq_customer_profiles.
		 *
		 * @param int $mpq_user_id WordPress user ID.
		 * @return array<string, mixed>|null
		 */
		public static function get_profile( $mpq_user_id ) {
			global $wpdb;
			$mpq_table = MPQ_Database::table_profiles();
			$mpq_row   = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT user_id, full_name, username, email, phone, cat_name, registered_at, last_login_at, login_count
					 FROM {$mpq_table}
					 WHERE user_id = %d",
					absint( $mpq_user_id )
				),
				ARRAY_A
			);
			return is_array( $mpq_row ) ? $mpq_row : null;
		}

		/**
		 * Lists recent registered customer profiles for WP Admin.
		 *
		 * @param int $mpq_limit Max rows.
		 * @return array<int, array<string, mixed>>
		 */
		public static function get_recent_profiles( $mpq_limit = 50 ) {
			global $wpdb;
			$mpq_table = MPQ_Database::table_profiles();
			$mpq_limit = max( 1, min( 200, absint( $mpq_limit ) ) );
			$mpq_rows  = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT user_id, full_name, username, email, phone, cat_name, registered_at, last_login_at, login_count
					 FROM {$mpq_table}
					 ORDER BY registered_at DESC
					 LIMIT %d",
					$mpq_limit
				),
				ARRAY_A
			);
			return is_array( $mpq_rows ) ? $mpq_rows : array();
		}

		/**
		 * Builds current user snapshot (no password ever exposed).
		 *
		 * @param int $mpq_user_id WordPress user ID.
		 * @return array<string, mixed>
		 */
		private static function build_user_snapshot( $mpq_user_id ) {
			$mpq_user    = get_userdata( $mpq_user_id );
			$mpq_profile = self::get_profile( $mpq_user_id );
			$mpq_points  = MPQ_Points_Store::get_player_points( $mpq_user_id );
			$mpq_prog    = MPQ_Level_Store::get_player_progress( $mpq_user_id );
			$mpq_streak  = MPQ_Streak_Store::get_player_streak( $mpq_user_id );

			return array(
				'user_id'       => (int) $mpq_user_id,
				'full_name'     => $mpq_profile && $mpq_profile['full_name'] ? (string) $mpq_profile['full_name'] : ( $mpq_user ? (string) $mpq_user->display_name : '' ),
				'username'      => $mpq_user ? (string) $mpq_user->user_login : '',
				'email'         => $mpq_user ? (string) $mpq_user->user_email : '',
				'phone'         => $mpq_profile ? (string) $mpq_profile['phone'] : '',
				'cat_name'      => $mpq_profile && $mpq_profile['cat_name'] ? (string) $mpq_profile['cat_name'] : 'Bé Cam',
				'paw_points'    => (int) $mpq_points['paw_points_balance'],
				'player_level'  => (int) $mpq_prog['player_level'],
				'player_title'  => (string) $mpq_prog['player_title'],
				'streak_days'   => (int) $mpq_streak['current_streak'],
				'registered_at' => $mpq_profile ? (string) $mpq_profile['registered_at'] : '',
			);
		}

		/**
		 * Returns a fresh CSRF nonce + current auth state (W3 Total Cache safe).
		 */
		public static function handle_fresh_nonce() {
			self::send_nocache_headers();

			$mpq_logged_in = is_user_logged_in();
			wp_send_json_success(
				array(
					'logged_in'   => $mpq_logged_in,
					'fresh_nonce' => wp_create_nonce( self::NONCE_ACTION ),
					'user'        => $mpq_logged_in ? self::build_user_snapshot( get_current_user_id() ) : null,
				)
			);
		}

		/**
		 * AJAX login via standard wp_signon() (preserves Limit Login Attempts Reloaded!).
		 */
		public static function handle_login() {
			self::send_nocache_headers();

			if ( ! check_ajax_referer( self::NONCE_ACTION, 'mpq_auth_nonce', false ) ) {
				wp_send_json_error( array( 'message' => 'Phiên làm việc đã hết hạn, vui lòng tải lại trang.' ), 403 );
			}

			if ( is_user_logged_in() ) {
				wp_send_json_error( array( 'message' => 'Bạn đang đăng nhập sẵn. Vui lòng tải lại trang hoặc đăng xuất trước khi đăng nhập tài khoản khác.' ), 400 );
			}

			$mpq_identifier = isset( $_POST['identifier'] ) ? sanitize_text_field( wp_unslash( $_POST['identifier'] ) ) : '';
			$mpq_password   = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$mpq_remember   = ! empty( $_POST['remember'] );

			if ( '' === $mpq_identifier || '' === $mpq_password ) {
				wp_send_json_error( array( 'message' => 'Vui lòng nhập đầy đủ tên đăng nhập/email và mật khẩu.' ), 400 );
			}

			// Allow login with either email or username cleanly.
			$mpq_user_login = $mpq_identifier;
			if ( is_email( $mpq_identifier ) ) {
				$mpq_found_user = get_user_by( 'email', $mpq_identifier );
				if ( $mpq_found_user ) {
					$mpq_user_login = $mpq_found_user->user_login;
				}
			}

			$mpq_creds = array(
				'user_login'    => $mpq_user_login,
				'user_password' => $mpq_password,
				'remember'      => $mpq_remember,
			);

			// Respect HTTPS (including behind reverse proxies) without breaking HTTP local/staging sites.
			$mpq_user = wp_signon( $mpq_creds, self::is_https_request() );
			if ( is_wp_error( $mpq_user ) ) {
				$mpq_err_msg = wp_strip_all_tags( $mpq_user->get_error_message() );
				if ( '' === $mpq_err_msg ) {
					$mpq_err_msg = 'Thông tin đăng nhập chưa chính xác. Vui lòng thử lại nhé!';
				}
				wp_send_json_error( array( 'message' => $mpq_err_msg ), 401 );
			}

			wp_set_current_user( $mpq_user->ID );
			self::record_login( $mpq_user->ID );
			MPQ_Streak_Store::record_daily_visit( $mpq_user->ID );

			MPQ_Activity_Log::log(
				$mpq_user->ID,
				'auth_login',
				0,
				0,
				'login',
				'Đăng nhập tài khoản Meow Paw Quest'
			);

			wp_send_json_success(
				array(
					'message'     => 'Đăng nhập thành công! Chào mừng bạn quay lại 🧡',
					'fresh_nonce' => wp_create_nonce( self::NONCE_ACTION ),
					'user'        => self::build_user_snapshot( $mpq_user->ID ),
				)
			);
		}

		/**
		 * AJAX registration: validates, creates WP user (hashed password),
		 * stores extended profile in mpq_customer_profiles, and initializes game tables.
		 */
		public static function handle_register() {
			self::send_nocache_headers();

			if ( ! check_ajax_referer( self::NONCE_ACTION, 'mpq_auth_nonce', false ) ) {
				wp_send_json_error( array( 'message' => 'Phiên làm việc đã hết hạn, vui lòng tải lại trang.' ), 403 );
			}

			if ( is_user_logged_in() ) {
				wp_send_json_error( array( 'message' => 'Bạn đang đăng nhập một tài khoản. Vui lòng đăng xuất trước khi đăng ký tài khoản mới.' ), 400 );
			}

			$mpq_full_name = isset( $_POST['full_name'] ) ? sanitize_text_field( wp_unslash( $_POST['full_name'] ) ) : '';
			$mpq_username  = isset( $_POST['username'] ) ? sanitize_user( wp_unslash( $_POST['username'] ), true ) : '';
			$mpq_email     = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
			$mpq_phone     = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
			$mpq_cat_name  = isset( $_POST['cat_name'] ) ? sanitize_text_field( wp_unslash( $_POST['cat_name'] ) ) : '';
			$mpq_password  = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$mpq_confirm   = isset( $_POST['password_confirm'] ) ? (string) wp_unslash( $_POST['password_confirm'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

			if ( '' === $mpq_full_name ) {
				wp_send_json_error( array( 'message' => 'Vui lòng nhập họ và tên của bạn.' ), 400 );
			}
			if ( '' === $mpq_username || strlen( $mpq_username ) < 3 ) {
				wp_send_json_error( array( 'message' => 'Tên đăng nhập phải có ít nhất 3 ký tự (chữ không dấu hoặc số).' ), 400 );
			}
			if ( username_exists( $mpq_username ) ) {
				wp_send_json_error( array( 'message' => 'Tên đăng nhập này đã có người sử dụng. Vui lòng chọn tên khác!' ), 400 );
			}
			if ( ! is_email( $mpq_email ) ) {
				wp_send_json_error( array( 'message' => 'Địa chỉ email chưa hợp lệ.' ), 400 );
			}
			if ( email_exists( $mpq_email ) ) {
				wp_send_json_error( array( 'message' => 'Email này đã được đăng ký trước đó. Hãy chuyển sang tab Đăng nhập nhé!' ), 400 );
			}
			if ( strlen( $mpq_password ) < 6 ) {
				wp_send_json_error( array( 'message' => 'Mật khẩu cần có tối thiểu 6 ký tự.' ), 400 );
			}
			if ( $mpq_password !== $mpq_confirm ) {
				wp_send_json_error( array( 'message' => 'Mật khẩu xác nhận không khớp.' ), 400 );
			}

			if ( '' === $mpq_cat_name ) {
				$mpq_cat_name = 'Bé Cam';
			}

			$mpq_user_id = wp_create_user( $mpq_username, $mpq_password, $mpq_email );
			if ( is_wp_error( $mpq_user_id ) ) {
				wp_send_json_error( array( 'message' => wp_strip_all_tags( $mpq_user_id->get_error_message() ) ), 400 );
			}

			// Assign WooCommerce 'customer' role when WooCommerce is installed.
			$mpq_role = class_exists( 'WooCommerce' ) ? 'customer' : 'subscriber';
			wp_update_user(
				array(
					'ID'           => $mpq_user_id,
					'display_name' => $mpq_full_name,
					'first_name'   => $mpq_full_name,
					'role'         => $mpq_role,
				)
			);

			if ( '' !== $mpq_phone ) {
				update_user_meta( $mpq_user_id, 'billing_phone', $mpq_phone );
			}
			update_user_meta( $mpq_user_id, 'mpq_cat_name', $mpq_cat_name );

			// Persist into dedicated isolated MySQL table mpq_customer_profiles.
			self::save_profile(
				$mpq_user_id,
				array(
					'full_name' => $mpq_full_name,
					'username'  => $mpq_username,
					'email'     => $mpq_email,
					'phone'     => $mpq_phone,
					'cat_name'  => $mpq_cat_name,
				)
			);

			// Initialize all separate game tables for the new player.
			MPQ_Points_Store::get_player_points( $mpq_user_id );
			MPQ_Level_Store::get_player_progress( $mpq_user_id );
			MPQ_Streak_Store::record_daily_visit( $mpq_user_id );

			MPQ_Activity_Log::log(
				$mpq_user_id,
				'auth_register',
				0,
				0,
				$mpq_username,
				sprintf( 'Đăng ký tài khoản mới (%s) — Boss: %s', $mpq_email, $mpq_cat_name )
			);

			// Automatically sign in the newly registered user cleanly.
			wp_set_current_user( $mpq_user_id );
			wp_set_auth_cookie( $mpq_user_id, true, self::is_https_request() );

			wp_send_json_success(
				array(
					'message'     => 'Đăng ký thành công! Thông tin tài khoản đã được lưu vào MySQL 🎉',
					'fresh_nonce' => wp_create_nonce( self::NONCE_ACTION ),
					'user'        => self::build_user_snapshot( $mpq_user_id ),
				)
			);
		}

		/**
		 * AJAX logout.
		 */
		public static function handle_logout() {
			self::send_nocache_headers();

			if ( ! check_ajax_referer( self::NONCE_ACTION, 'mpq_auth_nonce', false ) ) {
				wp_send_json_error( array( 'message' => 'Phiên làm việc đã hết hạn, vui lòng tải lại trang.' ), 403 );
			}

			if ( is_user_logged_in() ) {
				wp_logout();
			}

			wp_send_json_success(
				array(
					'message'     => 'Bạn đã đăng xuất an toàn.',
					'fresh_nonce' => wp_create_nonce( self::NONCE_ACTION ),
				)
			);
		}
	}
}
