<?php
/**
 * Frontend integration for Meow Paw Quest.
 * - Shortcode: [meow_paw_quest]
 * - WooCommerce My Account tab: "Trò chơi Mèo" (gracefully skipped if WC inactive)
 * - Optional floating chibi launcher (bottom-left by default so it NEVER collides with Tidio Chat!)
 * - Strictly excludes assets on Checkout & Cart pages so Payoneer Checkout & PayPal Payments stay untouched!
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'MPQ_Frontend' ) ) {
	class MPQ_Frontend {

		/**
		 * Tracks whether game assets were enqueued in current request.
		 *
		 * @var bool
		 */
		private static $assets_enqueued = false;

		/**
		 * Hooks frontend callbacks.
		 */
		public static function init() {
			add_shortcode( 'meow_paw_quest', array( __CLASS__, 'render_shortcode' ) );
			add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
			add_action( 'wp_footer', array( __CLASS__, 'render_floating_launcher' ), 20 );

			// WooCommerce My Account integration (only when enabled & WC is active).
			add_action( 'init', array( __CLASS__, 'register_wc_endpoint' ) );
			add_filter( 'woocommerce_account_menu_items', array( __CLASS__, 'add_wc_account_menu_item' ), 40 );
			add_action( 'woocommerce_account_' . MPQ_Config::ACCOUNT_ENDPOINT . '_endpoint', array( __CLASS__, 'render_wc_account_endpoint' ) );
		}

		/**
		 * Detects checkout/cart pages so we never load assets where Payoneer / PayPal run.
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
		 * Registers CSS/JS assets (enqueued conditionally only when needed).
		 */
		public static function register_assets() {
			if ( self::is_payment_sensitive_page() ) {
				return;
			}

			wp_register_style(
				'mpq-game-style',
				MPQ_PLUGIN_URL . 'assets/css/mpq-game.css',
				array(),
				MPQ_VERSION
			);

			wp_register_script(
				'mpq-game-script',
				MPQ_PLUGIN_URL . 'assets/js/mpq-game.js',
				array(),
				MPQ_VERSION,
				true
			);

			// Pre-enqueue when the current singular post contains the shortcode or on the WC My Account endpoint.
			global $post;
			$mpq_has_shortcode = is_a( $post, 'WP_Post' ) && has_shortcode( $post->post_content, 'meow_paw_quest' );
			$mpq_is_wc_tab     = function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( MPQ_Config::ACCOUNT_ENDPOINT );

			if ( $mpq_has_shortcode || $mpq_is_wc_tab ) {
				self::enqueue_game_assets();
			}
		}

		/**
		 * Enqueues game styles & scripts with non-cached runtime config.
		 */
		public static function enqueue_game_assets() {
			if ( self::$assets_enqueued || self::is_payment_sensitive_page() ) {
				return;
			}

			self::$assets_enqueued = true;

			wp_enqueue_style( 'mpq-game-style' );
			wp_enqueue_script( 'mpq-game-script' );

			$mpq_settings = MPQ_Config::get_settings();
			$mpq_shop_url = class_exists( 'WooCommerce' ) && function_exists( 'wc_get_page_permalink' )
				? wc_get_page_permalink( 'shop' )
				: home_url( '/' );

			$mpq_runtime_config = array(
				// The storefront runs over HTTPS; force a secure AJAX URL even when
				// the hosting proxy leaves WordPress's home/site URL set to HTTP.
				'ajaxUrl'      => esc_url_raw( set_url_scheme( admin_url( 'admin-ajax.php' ), 'https' ) ),
				'logoUrl'      => esc_url_raw( MPQ_PLUGIN_URL . 'assets/images/logo-cat.jpg' ),
				'shopUrl'      => esc_url_raw( $mpq_shop_url ),
				'gameTitle'    => (string) $mpq_settings['game_title'],
				'catName'      => (string) $mpq_settings['cat_name'],
				'soundDefault' => ! empty( $mpq_settings['sound_enabled_default'] ),
				'isPreview'    => false,
			);

			wp_localize_script( 'mpq-game-script', 'mpqRuntimeConfig', $mpq_runtime_config );
			// Compatibility alias for cached/older frontend bundles.
			wp_localize_script( 'mpq-game-script', 'mpqGameConfig', $mpq_runtime_config );
		}

		/**
		 * Renders [meow_paw_quest] shortcode shell (dynamic data fetched via AJAX for W3TC safety).
		 *
		 * @return string
		 */
		public static function render_shortcode() {
			self::enqueue_game_assets();

			$mpq_settings = MPQ_Config::get_settings();
			$mpq_logo_url = MPQ_PLUGIN_URL . 'assets/images/logo-cat.jpg';

			ob_start();
			include MPQ_PLUGIN_DIR . 'templates/game-view.php';
			return (string) ob_get_clean();
		}

		/**
		 * Registers WooCommerce My Account rewrite endpoint.
		 */
		public static function register_wc_endpoint() {
			$mpq_settings = MPQ_Config::get_settings();
			if ( empty( $mpq_settings['enable_account_tab'] ) ) {
				return;
			}
			add_rewrite_endpoint( MPQ_Config::ACCOUNT_ENDPOINT, EP_ROOT | EP_PAGES );
		}

		/**
		 * Inserts "Trò chơi Mèo" tab inside WooCommerce My Account menu.
		 *
		 * @param array<string, string> $mpq_items Existing menu items.
		 * @return array<string, string>
		 */
		public static function add_wc_account_menu_item( $mpq_items ) {
			$mpq_settings = MPQ_Config::get_settings();
			if ( empty( $mpq_settings['enable_account_tab'] ) || ! is_array( $mpq_items ) ) {
				return $mpq_items;
			}

			$mpq_new_items = array();
			foreach ( $mpq_items as $mpq_key => $mpq_label ) {
				if ( 'customer-logout' === $mpq_key ) {
					$mpq_new_items[ MPQ_Config::ACCOUNT_ENDPOINT ] = 'Trò chơi Mèo';
				}
				$mpq_new_items[ $mpq_key ] = $mpq_label;
			}

			if ( ! isset( $mpq_new_items[ MPQ_Config::ACCOUNT_ENDPOINT ] ) ) {
				$mpq_new_items[ MPQ_Config::ACCOUNT_ENDPOINT ] = 'Trò chơi Mèo';
			}

			return $mpq_new_items;
		}

		/**
		 * Outputs the game inside WooCommerce My Account tab (marked non-cacheable for W3TC).
		 */
		public static function render_wc_account_endpoint() {
			if ( ! defined( 'DONOTCACHEPAGE' ) ) {
				define( 'DONOTCACHEPAGE', true );
			}
			echo self::render_shortcode(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}

		/**
		 * Renders optional floating chibi launcher button on storefront pages.
		 * Defaults to bottom-left so it NEVER overlaps Tidio Chat (bottom-right).
		 */
		public static function render_floating_launcher() {
			if ( is_admin() || self::is_payment_sensitive_page() ) {
				return;
			}

			$mpq_settings = MPQ_Config::get_settings();
			if ( empty( $mpq_settings['enable_floating_button'] ) ) {
				return;
			}

			// Avoid duplicating launcher when already viewing the game page itself.
			if ( self::$assets_enqueued ) {
				return;
			}

			$mpq_target_url = ! empty( $mpq_settings['game_page_url'] )
				? (string) $mpq_settings['game_page_url']
				: ( class_exists( 'WooCommerce' ) && function_exists( 'wc_get_endpoint_url' ) && function_exists( 'wc_get_page_permalink' )
					? wc_get_endpoint_url( MPQ_Config::ACCOUNT_ENDPOINT, '', wc_get_page_permalink( 'myaccount' ) )
					: home_url( '/' ) );

			$mpq_pos_style = ( 'right' === $mpq_settings['floating_position'] )
				? 'right:22px;bottom:92px;'
				: 'left:22px;bottom:22px;';

			$mpq_logo_url = esc_url( MPQ_PLUGIN_URL . 'assets/images/logo-cat.jpg' );
			?>
			<a href="<?php echo esc_url( $mpq_target_url ); ?>"
			   class="mpq-floating-launcher"
			   aria-label="Mở Meow Paw Quest"
			   style="position:fixed;<?php echo esc_attr( $mpq_pos_style ); ?>z-index:9980;display:inline-flex;align-items:center;gap:8px;padding:8px 14px 8px 8px;border-radius:999px;background:linear-gradient(135deg,#F67436,#FB965A);color:#FFFFFF;text-decoration:none;font-family:system-ui,-apple-system,sans-serif;font-weight:700;font-size:13px;box-shadow:0 8px 22px rgba(246,116,54,0.42);border:2px solid #FFF8F2;transition:transform .2s ease;">
				<img src="<?php echo $mpq_logo_url; ?>" alt="Mèo cam" style="width:30px;height:30px;border-radius:50%;background:#FFFFFF;object-fit:cover;border:1.5px solid #FFE2CE;">
				<span>Chơi kiếm voucher</span>
			</a>
			<?php
		}
	}
}
