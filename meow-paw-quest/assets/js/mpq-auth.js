/**
 * Meow Paw Quest — Login & Registration Controller
 * Strictly wrapped in IIFE with isolated state variables.
 * W3 Total Cache safe: always fetches a fresh nonce via AJAX before login/register.
 */
(function () {
	'use strict';

	var mpqAuthCfg = window.mpqAuthConfig || {};
	var mpqAuthNonce = '';
	var mpqAuthBusy = false;

	function mpqShowAlert(root, message, isSuccess) {
		var el = root.querySelector('[data-auth-alert]');
		if (!el) { return; }
		el.textContent = message;
		el.classList.remove('is-success', 'is-error');
		el.classList.add(isSuccess ? 'is-success' : 'is-error');
		el.hidden = false;
	}

	function mpqHideAlert(root) {
		var el = root.querySelector('[data-auth-alert]');
		if (el) { el.hidden = true; }
	}

	function mpqSwitchAuthTab(root, tabKey) {
		mpqHideAlert(root);
		root.querySelectorAll('[data-auth-tab]').forEach(function (btn) {
			var active = (btn.getAttribute('data-auth-tab') === tabKey);
			btn.classList.toggle('is-active', active);
			btn.setAttribute('aria-selected', active ? 'true' : 'false');
		});
		root.querySelectorAll('[data-auth-form]').forEach(function (form) {
			var active = (form.getAttribute('data-auth-form') === tabKey);
			form.classList.toggle('is-active', active);
			form.hidden = !active;
		});
	}

	function mpqRenderLoggedIn(root, user) {
		var formsWrap = root.querySelector('[data-auth-forms]');
		var welcomeWrap = root.querySelector('[data-auth-welcome]');
		if (!formsWrap || !welcomeWrap) { return; }

		if (!user) {
			formsWrap.hidden = false;
			welcomeWrap.hidden = true;
			return;
		}

		formsWrap.hidden = true;
		welcomeWrap.hidden = false;

		var setText = function (sel, val) {
			var node = root.querySelector(sel);
			if (node) { node.textContent = val; }
		};

		setText('[data-welcome-name]', 'Xin chào, ' + (user.full_name || user.username || 'Sen') + '!');
		setText('[data-welcome-title-badge]', '👑 ' + (user.player_title || 'Người nuôi mèo'));
		setText('[data-welcome-email]', user.email || '');
		setText('[data-welcome-user]', user.username || '-');
		setText('[data-welcome-phone]', user.phone || 'Chưa cập nhật');
		setText('[data-welcome-cat]', user.cat_name || 'Bé Cam');
		setText('[data-welcome-title]', user.player_title || 'Người nuôi mèo');
		setText('[data-welcome-points]', String(user.paw_points || 0) + ' Paw');
		setText('[data-welcome-streak]', String(user.streak_days || 0) + ' ngày');
	}

	function mpqUpdateStrength(root, password) {
		var fill = root.querySelector('[data-auth-strength-fill]');
		var label = root.querySelector('[data-auth-strength-label]');
		if (!fill || !label) { return; }

		var score = 0;
		if (password.length >= 6) { score += 1; }
		if (password.length >= 10) { score += 1; }
		if (/[A-Z]/.test(password) && /[a-z]/.test(password)) { score += 1; }
		if (/[0-9]/.test(password) || /[^A-Za-z0-9]/.test(password)) { score += 1; }

		var widths = ['0%', '28%', '54%', '78%', '100%'];
		var colors = ['#f5dfcf', '#e04f3e', '#f69e36', '#d6b329', '#1d8a52'];
		var labels = ['Độ mạnh mật khẩu', 'Hơi yếu', 'Trung bình', 'Khá mạnh', 'Rất mạnh'];

		fill.style.width = widths[score];
		fill.style.background = colors[score];
		label.textContent = labels[score];
	}

	function mpqNormalizeAjaxUrl(url) {
		if (typeof url !== 'string') { return ''; }
		var trimmed = url.trim();
		if (!trimmed) { return ''; }
		if (/^\/(?!\/)/.test(trimmed)) {
			return trimmed;
		}
		if (/^https?:\/\//i.test(trimmed)) {
			try {
				var parsedUrl = new URL(trimmed, window.location.href);
				if (parsedUrl.hostname === window.location.hostname && parsedUrl.port === window.location.port) {
					return parsedUrl.pathname + parsedUrl.search;
				}
				return parsedUrl.href;
			} catch (e) {
				return trimmed;
			}
		}
		return '';
	}

	function mpqGetAjaxUrl() {
		// Prefer the URL localized by PHP. Fall back safely if page-cache/minification
		// strips the inline config on the public auth page.
		var configured = mpqNormalizeAjaxUrl(mpqAuthCfg && (mpqAuthCfg.ajaxUrl || mpqAuthCfg.ajax_url));
		if (configured) {
			return configured;
		}
		var globalAjax = mpqNormalizeAjaxUrl(window.ajaxurl);
		if (globalAjax) {
			return globalAjax;
		}
		// This plugin's supported site setup installs WordPress at the domain root.
		return window.location.origin + '/wp-admin/admin-ajax.php';
	}

	function mpqFormatErrorMessage(err) {
		if (err && err.message && err.message !== 'Failed to fetch' && err.message !== 'Load failed') {
			return err.message;
		}
		return 'Lỗi kết nối máy chủ, vui lòng thử lại.';
	}

	function mpqFetchFreshNonce() {
		// This endpoint intentionally does not require an existing nonce.
		var prevNonce = mpqAuthNonce;
		mpqAuthNonce = '';
		return mpqAuthPost('mpq_auth_nonce', {}).then(function (resp) {
			if (!resp || !resp.success || !resp.data || !resp.data.fresh_nonce) {
				mpqAuthNonce = prevNonce;
				throw new Error((resp && resp.data && resp.data.message) ? resp.data.message : 'Không thể khởi tạo phiên đăng nhập.');
			}
			mpqAuthNonce = resp.data.fresh_nonce;
			return resp.data;
		}, function (err) {
			mpqAuthNonce = prevNonce;
			throw err;
		});
	}

	function mpqAuthPost(action, dataObj) {
		var formData = new FormData();
		formData.append('action', action);
		if (mpqAuthNonce) {
			formData.append('mpq_auth_nonce', mpqAuthNonce);
		}
		Object.keys(dataObj || {}).forEach(function (k) {
			formData.append(k, dataObj[k]);
		});

		var ajaxUrl = mpqGetAjaxUrl();
		return window.fetch(ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			cache: 'no-store',
			body: formData
		}).then(function (resp) {
			return resp.text().then(function (body) {
				var parsed;
				try { parsed = JSON.parse(body); } catch (e) {
					throw new Error('Máy chủ trả về dữ liệu không hợp lệ (HTTP ' + resp.status + ').');
				}
				if (!parsed || typeof parsed !== 'object') {
					throw new Error('Máy chủ phản hồi không hợp lệ (HTTP ' + resp.status + ').');
				}
				if (!resp.ok && parsed.success !== false) {
					throw new Error((parsed.data && parsed.data.message) ? parsed.data.message : 'Lỗi máy chủ HTTP ' + resp.status);
				}
				return parsed;
			});
		});
	}

	function mpqBootAuth(root) {
		// Tab switching.
		root.querySelectorAll('[data-auth-tab]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				mpqSwitchAuthTab(root, btn.getAttribute('data-auth-tab'));
			});
		});

		root.querySelectorAll('[data-auth-switch]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				mpqSwitchAuthTab(root, btn.getAttribute('data-auth-switch'));
			});
		});

		// Show/hide password toggle.
		root.querySelectorAll('[data-toggle-pass]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var targetId = btn.getAttribute('data-toggle-pass');
				var input = root.querySelector('#' + targetId);
				if (!input) { return; }
				var isPass = (input.type === 'password');
				input.type = isPass ? 'text' : 'password';
				btn.textContent = isPass ? '🙈' : '👁️';
			});
		});

		// Password strength bar on Register form.
		var regPass = root.querySelector('#mpq-reg-pass');
		if (regPass) {
			regPass.addEventListener('input', function () {
				mpqUpdateStrength(root, regPass.value || '');
			});
		}

		// Login submit.
		var loginForm = root.querySelector('[data-auth-form="login"]');
		if (loginForm) {
			loginForm.addEventListener('submit', function (ev) {
				ev.preventDefault();
				if (mpqAuthBusy) { return; }

				var identifier = (loginForm.identifier.value || '').trim();
				var password = loginForm.password.value || '';
				var remember = loginForm.remember && loginForm.remember.checked ? '1' : '';

				if (!identifier || !password) {
					mpqShowAlert(root, 'Vui lòng nhập đầy đủ tên đăng nhập/email và mật khẩu.', false);
					return;
				}

				var btn = root.querySelector('[data-auth-submit-login]');
				mpqAuthBusy = true;
				if (btn) { btn.disabled = true; btn.textContent = 'Đang đăng nhập...'; }

				if (mpqAuthCfg.isPreview && typeof window.mpqAuthPreviewLogin === 'function') {
					var resP = window.mpqAuthPreviewLogin(identifier, password, Boolean(remember));
					mpqAuthBusy = false;
					if (btn) { btn.disabled = false; btn.textContent = 'Đăng nhập ngay 🧡'; }
					if (!resP.success) {
						mpqShowAlert(root, resP.message, false);
						return;
					}
					mpqShowAlert(root, resP.message, true);
					mpqRenderLoggedIn(root, resP.user);
					return;
				}

				mpqFetchFreshNonce().then(function (authState) {
					if (authState && authState.logged_in && authState.user) {
						return {
							success: true,
							data: {
								message: 'Bạn đã đăng nhập sẵn rồi! 🧡',
								fresh_nonce: authState.fresh_nonce,
								user: authState.user
							}
						};
					}
					return mpqAuthPost('mpq_auth_login', {
						identifier: identifier,
						password: password,
						remember: remember
					});
				}).then(function (resp) {
					mpqAuthBusy = false;
					if (btn) { btn.disabled = false; btn.textContent = 'Đăng nhập ngay 🧡'; }
					if (!resp || !resp.success) {
						mpqShowAlert(root, (resp && resp.data && resp.data.message) ? resp.data.message : 'Đăng nhập thất bại.', false);
						return;
					}
					if (resp.data.fresh_nonce) { mpqAuthNonce = resp.data.fresh_nonce; }
					mpqShowAlert(root, resp.data.message || 'Đăng nhập thành công!', true);
					mpqRenderLoggedIn(root, resp.data.user);
				}).catch(function (err) {
					mpqAuthBusy = false;
					if (btn) { btn.disabled = false; btn.textContent = 'Đăng nhập ngay 🧡'; }
					mpqShowAlert(root, mpqFormatErrorMessage(err), false);
				});
			});
		}

		// Register submit.
		var regForm = root.querySelector('[data-auth-form="register"]');
		if (regForm) {
			regForm.addEventListener('submit', function (ev) {
				ev.preventDefault();
				if (mpqAuthBusy) { return; }

				var payload = {
					full_name: (regForm.full_name.value || '').trim(),
					username: (regForm.username.value || '').trim(),
					email: (regForm.email.value || '').trim(),
					phone: (regForm.phone.value || '').trim(),
					cat_name: (regForm.cat_name.value || '').trim() || 'Bé Cam',
					password: regForm.password.value || '',
					password_confirm: regForm.password_confirm.value || ''
				};

				if (!payload.full_name || !payload.username || !payload.email || !payload.password) {
					mpqShowAlert(root, 'Vui lòng điền đầy đủ các trường bắt buộc (*).', false);
					return;
				}
				if (payload.password.length < 6) {
					mpqShowAlert(root, 'Mật khẩu cần tối thiểu 6 ký tự.', false);
					return;
				}
				if (payload.password !== payload.password_confirm) {
					mpqShowAlert(root, 'Mật khẩu xác nhận không khớp.', false);
					return;
				}

				var btn = root.querySelector('[data-auth-submit-register]');
				mpqAuthBusy = true;
				if (btn) { btn.disabled = true; btn.textContent = 'Đang lưu tài khoản...'; }

				if (mpqAuthCfg.isPreview && typeof window.mpqAuthPreviewRegister === 'function') {
					var resP = window.mpqAuthPreviewRegister(payload);
					mpqAuthBusy = false;
					if (btn) { btn.disabled = false; btn.textContent = 'Đăng ký & lưu tài khoản 🎉'; }
					if (!resP.success) {
						mpqShowAlert(root, resP.message, false);
						return;
					}
					regForm.reset();
					mpqUpdateStrength(root, '');
					mpqShowAlert(root, resP.message, true);
					mpqRenderLoggedIn(root, resP.user);
					return;
				}

				mpqFetchFreshNonce()
					.then(function (authState) {
						if (authState && authState.logged_in && authState.user) {
							return {
								success: false,
								data: {
									message: 'Bạn đang đăng nhập một tài khoản. Vui lòng đăng xuất trước khi đăng ký tài khoản mới.',
									user: authState.user
								}
							};
						}
						return mpqAuthPost('mpq_auth_register', payload);
					})
					.then(function (resp) {
						mpqAuthBusy = false;
						if (btn) { btn.disabled = false; btn.textContent = 'Đăng ký & lưu tài khoản 🎉'; }
						if (!resp || !resp.success) {
							if (resp && resp.data && resp.data.user) {
								mpqRenderLoggedIn(root, resp.data.user);
							}
							mpqShowAlert(root, (resp && resp.data && resp.data.message) ? resp.data.message : 'Đăng ký thất bại.', false);
							return;
						}
						if (resp.data.fresh_nonce) { mpqAuthNonce = resp.data.fresh_nonce; }
						regForm.reset();
						mpqUpdateStrength(root, '');
						mpqShowAlert(root, resp.data.message || 'Đăng ký thành công!', true);
						mpqRenderLoggedIn(root, resp.data.user);
					})
					.catch(function (err) {
						mpqAuthBusy = false;
						if (btn) { btn.disabled = false; btn.textContent = 'Đăng ký & lưu tài khoản 🎉'; }
						mpqShowAlert(root, mpqFormatErrorMessage(err), false);
					});
			});
		}

		// Logout button.
		var logoutBtn = root.querySelector('[data-auth-logout]');
		if (logoutBtn) {
			logoutBtn.addEventListener('click', function () {
				if (mpqAuthCfg.isPreview && typeof window.mpqAuthPreviewLogout === 'function') {
					window.mpqAuthPreviewLogout();
					mpqRenderLoggedIn(root, null);
					mpqSwitchAuthTab(root, 'login');
					mpqShowAlert(root, 'Bạn đã đăng xuất an toàn.', true);
					return;
				}

				if (mpqAuthBusy) { return; }
				mpqAuthBusy = true;
				logoutBtn.disabled = true;

				mpqFetchFreshNonce()
					.then(function () { return mpqAuthPost('mpq_auth_logout', {}); })
					.then(function (resp) {
						mpqAuthBusy = false;
						logoutBtn.disabled = false;
						if (!resp || !resp.success) {
							mpqShowAlert(root, (resp && resp.data && resp.data.message) ? resp.data.message : 'Không thể đăng xuất, vui lòng thử lại.', false);
							return;
						}
						if (resp.data && resp.data.fresh_nonce) {
							mpqAuthNonce = resp.data.fresh_nonce;
						}
						mpqRenderLoggedIn(root, null);
						mpqSwitchAuthTab(root, 'login');
						mpqShowAlert(root, 'Bạn đã đăng xuất an toàn.', true);
					})
					.catch(function (err) {
						mpqAuthBusy = false;
						logoutBtn.disabled = false;
						mpqShowAlert(root, mpqFormatErrorMessage(err), false);
					});
			});
		}

		// Support URL hash #register so links can jump straight to registration form.
		if (window.location.hash === '#register') {
			mpqSwitchAuthTab(root, 'register');
		}

		// Bootstrap auth state + fresh nonce.
		if (mpqAuthCfg.isPreview && typeof window.mpqAuthPreviewBoot === 'function') {
			var bootUser = window.mpqAuthPreviewBoot();
			if (bootUser) {
				mpqRenderLoggedIn(root, bootUser);
			}
			return;
		}

		mpqAuthPost('mpq_auth_nonce', {})
			.then(function (resp) {
				if (resp && resp.success && resp.data) {
					if (resp.data.fresh_nonce) { mpqAuthNonce = resp.data.fresh_nonce; }
					if (resp.data.logged_in && resp.data.user) {
						mpqRenderLoggedIn(root, resp.data.user);
					}
				}
			})
			.catch(function () {
				// Non-fatal on initial load; submit handlers request a fresh nonce again.
			});
	}

	function mpqInitAllAuth() {
		document.querySelectorAll('[data-mpq-auth="true"]').forEach(function (root) {
			mpqBootAuth(root);
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', mpqInitAllAuth);
	} else {
		mpqInitAllAuth();
	}
})();
