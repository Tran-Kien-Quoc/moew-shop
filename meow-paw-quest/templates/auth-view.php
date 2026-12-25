<?php
/**
 * Chibi Login & Registration template for [meow_paw_auth].
 * Unified orange palette (#F67436) matching logo 2.jpg and game UI 1.jpg.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$mpq_logo_src = isset( $mpq_logo_url ) ? (string) $mpq_logo_url : MPQ_PLUGIN_URL . 'assets/images/logo-cat.jpg';
$mpq_game_lnk = isset( $mpq_game_url ) ? (string) $mpq_game_url : home_url( '/' );
?>
<div class="mpq-auth-root" data-mpq-auth="true">
	<div class="mpq-auth-stage">
		<div class="mpq-auth-sparkles" aria-hidden="true">
			<span>✦</span><span>✧</span><span>✦</span><span>✧</span>
		</div>

		<div class="mpq-auth-grid">
			<!-- Left Cute Brand Showcase Card -->
			<section class="mpq-auth-hero">
				<div class="mpq-auth-logo-ring">
					<img src="<?php echo esc_url( $mpq_logo_src ); ?>" alt="Meow Paw Quest Logo" class="mpq-auth-logo">
				</div>
				<h2 class="mpq-auth-brand-title">Meow Paw Quest</h2>
				<p class="mpq-auth-brand-sub">Đăng nhập hoặc tạo tài khoản mới để lưu trữ <strong>Paw Points</strong>, cấp độ danh hiệu, chuỗi <strong>Streak</strong> và đổi mã giảm giá 15% • 20% • 30%!</p>

				<ul class="mpq-auth-perks">
					<li><span>🐾</span> Làm 6 nhiệm vụ chăm sóc mèo mỗi ngày</li>
					<li><span>👑</span> Mở khóa: Người nuôi mèo → Con siêu sen → Hoàng thượng yêu con sen</li>
					<li><span>🎁</span> Lưu trữ tài khoản &amp; voucher an toàn bằng MySQL</li>
					<li><span>🔥</span> Điểm danh nhận chuỗi ngày Streak liên tiếp</li>
				</ul>

				<a href="<?php echo esc_url( $mpq_game_lnk ); ?>" class="mpq-auth-back-link">← Quay lại phòng bé mèo</a>
			</section>

			<!-- Right Form Card (Login / Register / Logged-in Profile) -->
			<section class="mpq-auth-card">
				<!-- Alert Banner -->
				<div class="mpq-auth-alert" data-auth-alert hidden role="alert"></div>

				<!-- Auth Forms Container (hidden when already signed in) -->
				<div data-auth-forms>
					<div class="mpq-auth-tabs" role="tablist">
						<button type="button" class="mpq-auth-tab is-active" role="tab" aria-selected="true" data-auth-tab="login">Đăng nhập</button>
						<button type="button" class="mpq-auth-tab" role="tab" aria-selected="false" data-auth-tab="register">Đăng ký</button>
					</div>

					<!-- LOGIN FORM -->
					<form class="mpq-auth-form is-active" data-auth-form="login" novalidate>
						<div class="mpq-field">
							<label for="mpq-login-id">Tên đăng nhập hoặc Email</label>
							<input id="mpq-login-id" name="identifier" type="text" placeholder="vd: minhanh hoặc minhanh@email.com" autocomplete="username" required>
						</div>

						<div class="mpq-field">
							<label for="mpq-login-pass">Mật khẩu</label>
							<div class="mpq-pass-wrap">
								<input id="mpq-login-pass" name="password" type="password" placeholder="Nhập mật khẩu của bạn" autocomplete="current-password" required>
								<button type="button" class="mpq-pass-eye" data-toggle-pass="mpq-login-pass" aria-label="Hiện/ẩn mật khẩu">👁️</button>
							</div>
						</div>

						<label class="mpq-checkbox-row">
							<input type="checkbox" name="remember" value="1" checked>
							<span>Ghi nhớ đăng nhập</span>
						</label>

						<button type="submit" class="mpq-auth-submit" data-auth-submit-login>Đăng nhập ngay 🧡</button>

						<p class="mpq-auth-switch-hint">
							Chưa có tài khoản?
							<button type="button" class="mpq-link-btn" data-auth-switch="register">Tạo tài khoản mới</button>
						</p>
					</form>

					<!-- REGISTER FORM -->
					<form class="mpq-auth-form" data-auth-form="register" hidden novalidate>
						<div class="mpq-field-row">
							<div class="mpq-field">
								<label for="mpq-reg-name">Họ và tên <span class="mpq-req">*</span></label>
								<input id="mpq-reg-name" name="full_name" type="text" placeholder="Nguyễn Minh Anh" autocomplete="name" required>
							</div>
							<div class="mpq-field">
								<label for="mpq-reg-user">Tên đăng nhập <span class="mpq-req">*</span></label>
								<input id="mpq-reg-user" name="username" type="text" placeholder="minhanh123" autocomplete="username" required>
							</div>
						</div>

						<div class="mpq-field-row">
							<div class="mpq-field">
								<label for="mpq-reg-email">Email <span class="mpq-req">*</span></label>
								<input id="mpq-reg-email" name="email" type="email" placeholder="ban@email.com" autocomplete="email" required>
							</div>
							<div class="mpq-field">
								<label for="mpq-reg-phone">Số điện thoại</label>
								<input id="mpq-reg-phone" name="phone" type="tel" placeholder="09xx xxx xxx" autocomplete="tel">
							</div>
						</div>

						<div class="mpq-field">
							<label for="mpq-reg-cat">Tên bé mèo cưng của bạn</label>
							<input id="mpq-reg-cat" name="cat_name" type="text" placeholder="vd: Bé Cam, Bông, Mướp..." value="Bé Cam">
						</div>

						<div class="mpq-field-row">
							<div class="mpq-field">
								<label for="mpq-reg-pass">Mật khẩu <span class="mpq-req">*</span></label>
								<div class="mpq-pass-wrap">
									<input id="mpq-reg-pass" name="password" type="password" placeholder="Tối thiểu 6 ký tự" autocomplete="new-password" required>
									<button type="button" class="mpq-pass-eye" data-toggle-pass="mpq-reg-pass" aria-label="Hiện/ẩn mật khẩu">👁️</button>
								</div>
							</div>
							<div class="mpq-field">
								<label for="mpq-reg-confirm">Nhập lại mật khẩu <span class="mpq-req">*</span></label>
								<div class="mpq-pass-wrap">
									<input id="mpq-reg-confirm" name="password_confirm" type="password" placeholder="Xác nhận mật khẩu" autocomplete="new-password" required>
									<button type="button" class="mpq-pass-eye" data-toggle-pass="mpq-reg-confirm" aria-label="Hiện/ẩn mật khẩu">👁️</button>
								</div>
							</div>
						</div>

						<div class="mpq-strength-wrap" aria-hidden="true">
							<div class="mpq-strength-bar"><span data-auth-strength-fill></span></div>
							<small data-auth-strength-label>Độ mạnh mật khẩu</small>
						</div>

						<button type="submit" class="mpq-auth-submit" data-auth-submit-register>Đăng ký &amp; lưu tài khoản 🎉</button>

						<p class="mpq-auth-switch-hint">
							Đã có tài khoản?
							<button type="button" class="mpq-link-btn" data-auth-switch="login">Đăng nhập tại đây</button>
						</p>
					</form>
				</div>

				<!-- LOGGED-IN WELCOME CARD -->
				<div class="mpq-auth-welcome" data-auth-welcome hidden>
					<img src="<?php echo esc_url( $mpq_logo_src ); ?>" alt="Avatar" class="mpq-welcome-avatar">
					<span class="mpq-welcome-badge">Tài khoản đang hoạt động ✓</span>
					<div class="mpq-welcome-name-row">
						<h3 data-welcome-name>Xin chào!</h3>
						<span class="mpq-welcome-title-badge" data-welcome-title-badge>👑 Người nuôi mèo</span>
					</div>
					<p class="mpq-welcome-email" data-welcome-email></p>

					<div class="mpq-welcome-details">
						<div><span>Tên đăng nhập</span><strong data-welcome-user>-</strong></div>
						<div><span>Số điện thoại</span><strong data-welcome-phone>-</strong></div>
						<div><span>Tên bé mèo</span><strong data-welcome-cat>Bé Cam</strong></div>
						<div><span>Danh hiệu</span><strong data-welcome-title>Người nuôi mèo</strong></div>
						<div><span>Paw Points</span><strong data-welcome-points>0</strong></div>
						<div><span>Streak</span><strong data-welcome-streak>0 ngày</strong></div>
					</div>

					<div class="mpq-welcome-actions">
						<a href="<?php echo esc_url( $mpq_game_lnk ); ?>" class="mpq-auth-submit mpq-btn-link">Vào chơi chăm mèo ngay 🐾</a>
						<button type="button" class="mpq-auth-logout-btn" data-auth-logout>Đăng xuất tài khoản</button>
					</div>
				</div>
			</section>
		</div>
	</div>
</div>
