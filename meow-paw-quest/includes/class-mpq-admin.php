<?php
/**
 * WordPress Admin Dashboard for Meow Paw Quest.
 * Styled to match the warm #F67436 logo palette.
 * Allows editing the 3 vouchers (15%, 20%, 30%), inspecting players, adjusting points,
 * and verifying compatibility status with all 11 site plugins.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'MPQ_Admin' ) ) {
	class MPQ_Admin {

		/**
		 * Hooks admin menu, assets & form handlers.
		 */
		public static function init() {
			add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
			add_action( 'admin_post_mpq_save_vouchers', array( __CLASS__, 'handle_save_vouchers' ) );
			add_action( 'admin_post_mpq_save_settings', array( __CLASS__, 'handle_save_settings' ) );
			add_action( 'admin_post_mpq_adjust_points', array( __CLASS__, 'handle_adjust_points' ) );
		}

		/**
		 * Registers top-level admin menu.
		 */
		public static function register_menu() {
			add_menu_page(
				'Meow Paw Quest',
				'Meow Paw Quest',
				'manage_options',
				'meow-paw-quest',
				array( __CLASS__, 'render_admin_page' ),
				'dashicons-pets',
				58
			);
		}

		/**
		 * Loads scoped admin CSS/JS only on our plugin admin screen.
		 *
		 * @param string $mpq_hook Current admin page hook.
		 */
		public static function enqueue_admin_assets( $mpq_hook ) {
			if ( 'toplevel_page_meow-paw-quest' !== $mpq_hook ) {
				return;
			}
			wp_enqueue_style( 'mpq-admin-style', MPQ_PLUGIN_URL . 'assets/css/mpq-admin.css', array(), MPQ_VERSION );
			wp_enqueue_script( 'mpq-admin-script', MPQ_PLUGIN_URL . 'assets/js/mpq-admin.js', array(), MPQ_VERSION, true );
		}

		/**
		 * Saves updates to the 3 voucher packages.
		 */
		public static function handle_save_vouchers() {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( 'Bạn không có quyền thực hiện thao tác này.' );
			}
			check_admin_referer( 'mpq_admin_save_vouchers', 'mpq_admin_nonce' );

			$mpq_vouchers = isset( $_POST['vouchers'] ) && is_array( $_POST['vouchers'] ) ? wp_unslash( $_POST['vouchers'] ) : array();
			foreach ( $mpq_vouchers as $mpq_key => $mpq_item ) {
				if ( ! is_array( $mpq_item ) ) {
					continue;
				}
				MPQ_Voucher_Store::update_catalog_item(
					sanitize_key( $mpq_key ),
					array(
						'voucher_name'     => isset( $mpq_item['voucher_name'] ) ? $mpq_item['voucher_name'] : 'Voucher',
						'discount_percent' => isset( $mpq_item['discount_percent'] ) ? (int) $mpq_item['discount_percent'] : 15,
						'points_cost'      => isset( $mpq_item['points_cost'] ) ? (int) $mpq_item['points_cost'] : 100,
						'expiry_days'      => isset( $mpq_item['expiry_days'] ) ? (int) $mpq_item['expiry_days'] : 30,
						'is_active'        => isset( $mpq_item['is_active'] ) ? 1 : 0,
					)
				);
			}

			wp_safe_redirect( admin_url( 'admin.php?page=meow-paw-quest&tab=vouchers&mpq_msg=vouchers_saved' ) );
			exit;
		}

		/**
		 * Saves general plugin settings.
		 */
		public static function handle_save_settings() {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( 'Bạn không có quyền thực hiện thao tác này.' );
			}
			check_admin_referer( 'mpq_admin_save_settings', 'mpq_admin_nonce' );

			$mpq_settings = array(
				'game_title'             => isset( $_POST['game_title'] ) ? sanitize_text_field( wp_unslash( $_POST['game_title'] ) ) : 'Meow Paw Quest',
				'cat_name'               => isset( $_POST['cat_name'] ) ? sanitize_text_field( wp_unslash( $_POST['cat_name'] ) ) : 'Bé Cam',
				'enable_account_tab'     => isset( $_POST['enable_account_tab'] ) ? 1 : 0,
				'enable_floating_button' => isset( $_POST['enable_floating_button'] ) ? 1 : 0,
				'floating_position'      => ( isset( $_POST['floating_position'] ) && 'right' === $_POST['floating_position'] ) ? 'right' : 'left',
				'game_page_url'          => isset( $_POST['game_page_url'] ) ? esc_url_raw( wp_unslash( $_POST['game_page_url'] ) ) : '',
				'auth_page_url'          => isset( $_POST['auth_page_url'] ) ? esc_url_raw( wp_unslash( $_POST['auth_page_url'] ) ) : '',
				'keep_data_on_uninstall' => isset( $_POST['keep_data_on_uninstall'] ) ? 1 : 0,
				'sound_enabled_default'  => isset( $_POST['sound_enabled_default'] ) ? 1 : 0,
			);

			update_option( MPQ_Config::OPTION_SETTINGS, $mpq_settings, false );
			flush_rewrite_rules( false );

			wp_safe_redirect( admin_url( 'admin.php?page=meow-paw-quest&tab=settings&mpq_msg=settings_saved' ) );
			exit;
		}

		/**
		 * Adjusts a player's Paw Points manually from admin.
		 */
		public static function handle_adjust_points() {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( 'Bạn không có quyền thực hiện thao tác này.' );
			}
			check_admin_referer( 'mpq_admin_adjust_points', 'mpq_admin_nonce' );

			$mpq_user_id = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
			$mpq_delta   = isset( $_POST['points_delta'] ) ? (int) $_POST['points_delta'] : 0;
			$mpq_note    = isset( $_POST['note'] ) ? sanitize_text_field( wp_unslash( $_POST['note'] ) ) : 'Admin điều chỉnh điểm';

			if ( $mpq_user_id > 0 && 0 !== $mpq_delta && get_userdata( $mpq_user_id ) ) {
				MPQ_Points_Store::admin_adjust( $mpq_user_id, $mpq_delta );
				MPQ_Activity_Log::log( $mpq_user_id, 'admin_adjust', $mpq_delta, 0, 'admin', $mpq_note );
			}

			wp_safe_redirect( admin_url( 'admin.php?page=meow-paw-quest&tab=players&mpq_msg=points_adjusted' ) );
			exit;
		}

		/**
		 * Renders admin dashboard UI.
		 */
		public static function render_admin_page() {
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}

			global $wpdb;
			$mpq_tab      = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'overview';
			$mpq_msg      = isset( $_GET['mpq_msg'] ) ? sanitize_key( wp_unslash( $_GET['mpq_msg'] ) ) : '';
			$mpq_logo_url = MPQ_PLUGIN_URL . 'assets/images/logo-cat.jpg';
			$mpq_settings = MPQ_Config::get_settings();

			$mpq_table_points  = MPQ_Database::table_points();
			$mpq_table_prog    = MPQ_Database::table_progress();
			$mpq_table_streaks = MPQ_Database::table_streaks();
			$mpq_table_quests  = MPQ_Database::table_quest_logs();
			$mpq_table_uvouch  = MPQ_Database::table_user_vouchers();

			$mpq_total_players  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$mpq_table_points}" );
			$mpq_total_points   = (int) $wpdb->get_var( "SELECT COALESCE(SUM(paw_points_balance),0) FROM {$mpq_table_points}" );
			$mpq_total_quests   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$mpq_table_quests}" );
			$mpq_total_vouchers = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$mpq_table_uvouch}" );
			?>
			<div class="wrap mpq-admin-wrap">
				<div class="mpq-admin-hero">
					<img src="<?php echo esc_url( $mpq_logo_url ); ?>" alt="Meow Paw Quest Logo" class="mpq-admin-logo">
					<div>
						<h1>Meow Paw Quest</h1>
						<p>Trò chơi chăm sóc mèo hằng ngày kiếm <strong>Paw Points</strong> &amp; đổi voucher WooCommerce. Dùng shortcode <code>[meow_paw_quest]</code> để gắn lên bất kỳ trang nào.</p>
					</div>
				</div>

				<?php if ( 'vouchers_saved' === $mpq_msg ) : ?>
					<div class="notice notice-success is-dismissible"><p>Đã lưu cấu hình 3 voucher cửa hàng thành công!</p></div>
				<?php elseif ( 'settings_saved' === $mpq_msg ) : ?>
					<div class="notice notice-success is-dismissible"><p>Đã lưu cài đặt Meow Paw Quest thành công!</p></div>
				<?php elseif ( 'points_adjusted' === $mpq_msg ) : ?>
					<div class="notice notice-success is-dismissible"><p>Đã cập nhật điểm Paw Points cho khách hàng!</p></div>
				<?php endif; ?>

				<nav class="mpq-admin-tabs">
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=meow-paw-quest&tab=overview' ) ); ?>" class="<?php echo 'overview' === $mpq_tab ? 'active' : ''; ?>">Tổng quan</a>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=meow-paw-quest&tab=vouchers' ) ); ?>" class="<?php echo 'vouchers' === $mpq_tab ? 'active' : ''; ?>">Cửa hàng Voucher (15/20/30%)</a>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=meow-paw-quest&tab=players' ) ); ?>" class="<?php echo 'players' === $mpq_tab ? 'active' : ''; ?>">Khách hàng &amp; Điểm</a>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=meow-paw-quest&tab=settings' ) ); ?>" class="<?php echo 'settings' === $mpq_tab ? 'active' : ''; ?>">Cài đặt &amp; Tương thích</a>
				</nav>

				<?php if ( 'overview' === $mpq_tab ) : ?>
					<div class="mpq-admin-stats">
						<div class="mpq-stat-card"><span>Khách hàng tham gia</span><strong><?php echo esc_html( number_format_i18n( $mpq_total_players ) ); ?></strong></div>
						<div class="mpq-stat-card"><span>Tổng Paw Points đang lưu</span><strong><?php echo esc_html( number_format_i18n( $mpq_total_points ) ); ?></strong></div>
						<div class="mpq-stat-card"><span>Lượt nhiệm vụ hoàn thành</span><strong><?php echo esc_html( number_format_i18n( $mpq_total_quests ) ); ?></strong></div>
						<div class="mpq-stat-card"><span>Voucher đã đổi</span><strong><?php echo esc_html( number_format_i18n( $mpq_total_vouchers ) ); ?></strong></div>
					</div>

					<div class="mpq-admin-card">
						<h2>6 Nhiệm vụ hằng ngày</h2>
						<table class="widefat striped">
							<thead>
								<tr><th>#</th><th>Nhiệm vụ</th><th>Danh mục</th><th>EXP</th><th>Paw Points</th></tr>
							</thead>
							<tbody>
								<?php foreach ( MPQ_Config::get_daily_quests() as $mpq_q ) : ?>
									<tr>
										<td><?php echo esc_html( $mpq_q['sort_order'] ); ?></td>
										<td><strong><?php echo esc_html( $mpq_q['title'] ); ?></strong></td>
										<td><code>#<?php echo esc_html( $mpq_q['tag'] ); ?></code></td>
										<td>+<?php echo esc_html( $mpq_q['exp_reward'] ); ?> EXP</td>
										<td>+<?php echo esc_html( $mpq_q['paw_reward'] ); ?> Paw Points</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>

					<div class="mpq-admin-card">
						<h2>Hệ thống 3 cấp độ &amp; Danh hiệu</h2>
						<table class="widefat striped">
							<thead><tr><th>Cấp độ</th><th>Danh hiệu</th><th>EXP cần cho cấp</th></tr></thead>
							<tbody>
								<?php foreach ( MPQ_Config::get_level_tiers() as $mpq_tier ) : ?>
									<tr>
										<td><?php echo esc_html( $mpq_tier['badge_label'] ); ?></td>
										<td><strong><?php echo esc_html( $mpq_tier['title'] ); ?></strong></td>
										<td><?php echo esc_html( $mpq_tier['required_exp'] ); ?> EXP</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>

				<?php elseif ( 'vouchers' === $mpq_tab ) : ?>
					<?php $mpq_catalog = MPQ_Voucher_Store::get_catalog( false ); ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mpq-admin-card">
						<input type="hidden" name="action" value="mpq_save_vouchers">
						<?php wp_nonce_field( 'mpq_admin_save_vouchers', 'mpq_admin_nonce' ); ?>
						<h2>Cấu hình 3 gói Voucher đổi bằng Paw Points</h2>
						<p>Khi khách hàng đổi voucher, plugin tự động lưu vào bảng MySQL riêng (<code><?php echo esc_html( MPQ_Database::table_user_vouchers() ); ?></code>) và tự động tạo mã giảm giá WooCommerce 1 lần dùng (nếu WooCommerce đang bật).</p>
						<table class="widefat striped">
							<thead>
								<tr><th>Tên voucher</th><th>% Giảm</th><th>Giá (Paw Points)</th><th>Hạn (ngày)</th><th>Hiển thị</th></tr>
							</thead>
							<tbody>
								<?php foreach ( $mpq_catalog as $mpq_v ) : ?>
									<?php $mpq_k = $mpq_v['voucher_key']; ?>
									<tr>
										<td><input type="text" name="vouchers[<?php echo esc_attr( $mpq_k ); ?>][voucher_name]" value="<?php echo esc_attr( $mpq_v['voucher_name'] ); ?>" class="regular-text"></td>
										<td><input type="number" min="1" max="90" name="vouchers[<?php echo esc_attr( $mpq_k ); ?>][discount_percent]" value="<?php echo esc_attr( $mpq_v['discount_percent'] ); ?>" style="width:75px;"> %</td>
										<td><input type="number" min="1" name="vouchers[<?php echo esc_attr( $mpq_k ); ?>][points_cost]" value="<?php echo esc_attr( $mpq_v['points_cost'] ); ?>" style="width:95px;"> điểm</td>
										<td><input type="number" min="1" max="365" name="vouchers[<?php echo esc_attr( $mpq_k ); ?>][expiry_days]" value="<?php echo esc_attr( $mpq_v['expiry_days'] ); ?>" style="width:75px;"> ngày</td>
										<td><label><input type="checkbox" name="vouchers[<?php echo esc_attr( $mpq_k ); ?>][is_active]" value="1" <?php checked( 1, $mpq_v['is_active'] ); ?>> Bật</label></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
						<p><button type="submit" class="button mpq-btn-primary">Lưu cấu hình Voucher</button></p>
					</form>

				<?php elseif ( 'players' === $mpq_tab ) : ?>
					<?php
					$mpq_players = $wpdb->get_results(
						"SELECT p.user_id, p.paw_points_balance, p.paw_points_earned_total, p.paw_points_spent_total,
						        pr.player_level, pr.total_exp, pr.player_title,
						        s.current_streak, s.longest_streak
						 FROM {$mpq_table_points} p
						 LEFT JOIN {$mpq_table_prog} pr ON pr.user_id = p.user_id
						 LEFT JOIN {$mpq_table_streaks} s ON s.user_id = p.user_id
						 ORDER BY p.paw_points_balance DESC
						 LIMIT 50",
						ARRAY_A
					);
					?>
					<div class="mpq-admin-card">
						<h2>Điều chỉnh Paw Points thủ công</h2>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mpq-inline-form">
							<input type="hidden" name="action" value="mpq_adjust_points">
							<?php wp_nonce_field( 'mpq_admin_adjust_points', 'mpq_admin_nonce' ); ?>
							<input type="number" name="user_id" placeholder="User ID" min="1" required style="width:100px;">
							<input type="number" name="points_delta" placeholder="+/- điểm" required style="width:110px;">
							<input type="text" name="note" placeholder="Lý do điều chỉnh" class="regular-text">
							<button type="submit" class="button mpq-btn-primary">Cập nhật điểm</button>
						</form>
					</div>

					<div class="mpq-admin-card">
						<h2>Tài khoản khách đăng ký (<code><?php echo esc_html( MPQ_Database::table_profiles() ); ?></code>)</h2>
						<p>Dùng shortcode <code>[meow_paw_auth]</code> để gắn trang Đăng nhập / Đăng ký riêng. Mật khẩu được mã hóa bởi WordPress, không bao giờ lưu dạng rõ.</p>
						<?php $mpq_profiles = MPQ_Auth::get_recent_profiles( 50 ); ?>
						<table class="widefat striped">
							<thead>
								<tr><th>ID</th><th>Họ tên</th><th>Username</th><th>Email</th><th>SĐT</th><th>Tên mèo</th><th>Đăng ký</th><th>Đăng nhập gần nhất</th><th>Số lần</th></tr>
							</thead>
							<tbody>
								<?php if ( empty( $mpq_profiles ) ) : ?>
									<tr><td colspan="9">Chưa có tài khoản nào đăng ký qua trang Meow Paw Quest.</td></tr>
								<?php else : ?>
									<?php foreach ( $mpq_profiles as $mpq_pf ) : ?>
										<tr>
											<td>#<?php echo esc_html( $mpq_pf['user_id'] ); ?></td>
											<td><strong><?php echo esc_html( $mpq_pf['full_name'] ); ?></strong></td>
											<td><code><?php echo esc_html( $mpq_pf['username'] ); ?></code></td>
											<td><?php echo esc_html( $mpq_pf['email'] ); ?></td>
											<td><?php echo esc_html( $mpq_pf['phone'] ? $mpq_pf['phone'] : '-' ); ?></td>
											<td><?php echo esc_html( $mpq_pf['cat_name'] ? $mpq_pf['cat_name'] : 'Bé Cam' ); ?></td>
											<td><?php echo esc_html( $mpq_pf['registered_at'] ); ?></td>
											<td><?php echo esc_html( $mpq_pf['last_login_at'] ? $mpq_pf['last_login_at'] : '-' ); ?></td>
											<td><?php echo esc_html( (int) $mpq_pf['login_count'] ); ?></td>
										</tr>
									<?php endforeach; ?>
								<?php endif; ?>
							</tbody>
						</table>
					</div>

					<div class="mpq-admin-card">
						<h2>Danh sách khách hàng (Top 50)</h2>
						<table class="widefat striped">
							<thead>
								<tr><th>ID</th><th>Khách hàng</th><th>Cấp / Danh hiệu</th><th>Tổng EXP</th><th>Paw Points</th><th>Streak</th></tr>
							</thead>
							<tbody>
								<?php if ( empty( $mpq_players ) ) : ?>
									<tr><td colspan="6">Chưa có người chơi nào.</td></tr>
								<?php else : ?>
									<?php foreach ( $mpq_players as $mpq_pl ) : ?>
										<?php $mpq_u = get_userdata( (int) $mpq_pl['user_id'] ); ?>
										<tr>
											<td>#<?php echo esc_html( $mpq_pl['user_id'] ); ?></td>
											<td><strong><?php echo esc_html( $mpq_u ? $mpq_u->display_name : 'Đã xóa' ); ?></strong></td>
											<td>Cấp <?php echo esc_html( $mpq_pl['player_level'] ? $mpq_pl['player_level'] : 1 ); ?> — <?php echo esc_html( $mpq_pl['player_title'] ? $mpq_pl['player_title'] : 'Người nuôi mèo' ); ?></td>
											<td><?php echo esc_html( (int) $mpq_pl['total_exp'] ); ?> EXP</td>
											<td><strong><?php echo esc_html( (int) $mpq_pl['paw_points_balance'] ); ?></strong></td>
											<td>🔥 <?php echo esc_html( (int) $mpq_pl['current_streak'] ); ?> ngày</td>
										</tr>
									<?php endforeach; ?>
								<?php endif; ?>
							</tbody>
						</table>
					</div>

				<?php else : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mpq-admin-card">
						<input type="hidden" name="action" value="mpq_save_settings">
						<?php wp_nonce_field( 'mpq_admin_save_settings', 'mpq_admin_nonce' ); ?>
						<h2>Cài đặt chung</h2>
						<table class="form-table">
							<tr>
								<th><label for="mpq_game_title">Tên hiển thị</label></th>
								<td><input id="mpq_game_title" type="text" name="game_title" value="<?php echo esc_attr( $mpq_settings['game_title'] ); ?>" class="regular-text"></td>
							</tr>
							<tr>
								<th><label for="mpq_cat_name">Tên bé mèo</label></th>
								<td><input id="mpq_cat_name" type="text" name="cat_name" value="<?php echo esc_attr( $mpq_settings['cat_name'] ); ?>" class="regular-text"></td>
							</tr>
							<tr>
								<th>Tab WooCommerce My Account</th>
								<td><label><input type="checkbox" name="enable_account_tab" value="1" <?php checked( 1, $mpq_settings['enable_account_tab'] ); ?>> Thêm tab <strong>Trò chơi Mèo</strong> vào trang Tài khoản WooCommerce</label></td>
							</tr>
							<tr>
								<th>Nút mở nhanh nổi</th>
								<td>
									<label><input type="checkbox" name="enable_floating_button" value="1" <?php checked( 1, $mpq_settings['enable_floating_button'] ); ?>> Hiển thị nút mèo nổi ở góc màn hình (không hiện ở trang Giỏ hàng / Thanh toán)</label><br><br>
									<select name="floating_position">
										<option value="left" <?php selected( 'left', $mpq_settings['floating_position'] ); ?>>Góc trái dưới (Khuyên dùng — tránh trùng Tidio Chat)</option>
										<option value="right" <?php selected( 'right', $mpq_settings['floating_position'] ); ?>>Góc phải phía trên Tidio Chat</option>
									</select>
								</td>
							</tr>
							<tr>
								<th><label for="mpq_game_page_url">URL trang chơi game</label></th>
								<td><input id="mpq_game_page_url" type="url" name="game_page_url" value="<?php echo esc_attr( $mpq_settings['game_page_url'] ); ?>" placeholder="https://example.com/tro-choi-meo/" class="regular-text"><p class="description">Để trống sẽ tự dẫn vào tab Trò chơi Mèo trong WooCommerce My Account.</p></td>
							</tr>
							<tr>
								<th><label for="mpq_auth_page_url">URL trang Đăng nhập / Đăng ký</label></th>
								<td><input id="mpq_auth_page_url" type="url" name="auth_page_url" value="<?php echo esc_attr( $mpq_settings['auth_page_url'] ); ?>" placeholder="https://example.com/dang-nhap-meo/" class="regular-text"><p class="description">Tạo một trang WordPress gắn shortcode <code>[meow_paw_auth]</code> rồi dán link vào đây.</p></td>
							</tr>
							<tr>
								<th>Âm thanh mặc định</th>
								<td><label><input type="checkbox" name="sound_enabled_default" value="1" <?php checked( 1, $mpq_settings['sound_enabled_default'] ); ?>> Bật hiệu ứng âm thanh dễ thương khi làm nhiệm vụ</label></td>
							</tr>
							<tr>
								<th>Bảo toàn dữ liệu</th>
								<td><label><input type="checkbox" name="keep_data_on_uninstall" value="1" <?php checked( 1, $mpq_settings['keep_data_on_uninstall'] ); ?>> Giữ nguyên bảng MySQL khi gỡ plugin (an toàn cho dữ liệu khách hàng)</label></td>
							</tr>
						</table>
						<p><button type="submit" class="button mpq-btn-primary">Lưu cài đặt</button></p>
					</form>

					<div class="mpq-admin-card">
						<h2>Trạng thái tương thích 11 plugin</h2>
						<ul class="mpq-compat-list">
							<li><strong>Contact Form 7</strong> — Tiền tố riêng <code>mpq-</code>, không đụng REST/CSS/JS của CF7.</li>
							<li><strong>Limit Login Attempts Reloaded</strong> — Không ghi đè luồng đăng nhập chuẩn WordPress.</li>
							<li><strong>Payoneer Checkout</strong> — Không tải CSS/JS trên trang Cart / Checkout / Order-pay.</li>
							<li><strong>Rank Math SEO</strong> — Không can thiệp meta tags, schema hay title.</li>
							<li><strong>Really Simple Security</strong> — Chuẩn HTTPS URL động, Nonce CSRF, <code>$wpdb->prepare()</code>, escape XSS.</li>
							<li><strong>Tidio Chat</strong> — Nút nổi mặc định đặt góc trái dưới để không che khung chat góc phải.</li>
							<li><strong>UpdraftPlus</strong> — 8 bảng MySQL dùng chuẩn <code>$wpdb->prefix</code> nên tự động sao lưu &amp; khôi phục đầy đủ.</li>
							<li><strong>W3 Total Cache</strong> — HTML tĩnh an toàn; dữ liệu cá nhân &amp; fresh nonce tải qua AJAX kèm header <code>no-store</code>.</li>
							<li><strong>WooCommerce</strong> — Khai báo tương thích HPOS, tự tạo mã giảm giá <code>WC_Coupon</code> khi khách đổi điểm.</li>
							<li><strong>WooCommerce PayPal Payments</strong> — Tách biệt hoàn toàn khỏi trang thanh toán &amp; endpoint PayPal.</li>
							<li><strong>WPCode Lite</strong> — PHP bọc <code>class_exists</code>, JS bọc IIFE strict, CSS giới hạn trong <code>.mpq-app-root</code>.</li>
						</ul>
					</div>
				<?php endif; ?>
			</div>
			<?php
		}
	}
}
