/**
 * Meow Paw Quest v1.1.0 — Interactive Chibi Room Game Controller
 * Direct-in-room drag/click mechanics for ALL 6 quests + real-time Day/Night scene!
 * Every feature keeps its OWN isolated variable inside a strict IIFE.
 */
(function () {
	'use strict';

	// Runtime config can be omitted by page/cache optimizers on some shared hosts.
	// Accept both localized object names and provide a safe WordPress AJAX fallback.
	var mpqConfig = window.mpqRuntimeConfig || window.mpqGameConfig || {};
	if (!mpqConfig.ajaxUrl) {
		mpqConfig.ajaxUrl = mpqConfig.ajax_url || window.ajaxurl ||
			(new URL('/wp-admin/admin-ajax.php', window.location.origin)).href;
	}
	if (!mpqConfig.logoUrl) { mpqConfig.logoUrl = ''; }
	if (typeof mpqConfig.soundDefault === 'undefined') { mpqConfig.soundDefault = true; }
	if (typeof mpqConfig.isPreview === 'undefined') { mpqConfig.isPreview = false; }
	// Keep the normalized object visible for other MPQ scripts/extensions.
	window.mpqRuntimeConfig = mpqConfig;

	// Isolated state variable #1: Security nonce (refreshed via non-cached AJAX).
	var mpqFreshNonce = '';

	// Isolated state variable #2: Login state.
	var mpqIsLoggedIn = false;
	var mpqLoginUrl = '#';

	// Isolated state variable #3: Customer profile info.
	var mpqCustomerInfo = {
		user_id: 0,
		display_name: 'Khách ghé thăm',
		user_email: 'Đăng nhập để lưu tiến độ',
		avatar_url: mpqConfig.logoUrl || ''
	};

	// Isolated state variable #4: Paw Points wallet.
	var mpqPointsBalance = 0;
	var mpqPointsEarnedTotal = 0;
	var mpqPointsSpentTotal = 0;

	// Isolated state variable #5: Level, EXP & Title progress.
	var mpqPlayerLevel = 1;
	var mpqCurrentLevelExp = 0;
	var mpqRequiredExp = 100;
	var mpqTotalExp = 0;
	var mpqPlayerTitle = 'Người nuôi mèo';
	var mpqProgressPercent = 0;

	// Isolated state variable #6: Daily visit Streak.
	var mpqStreakCount = 0;
	var mpqStreakLongest = 0;
	var mpqStreakTotalDays = 0;

	// Isolated state variable #7: Daily Quests list & active filter.
	var mpqDailyQuests = [];
	var mpqActiveFilter = 'all';

	// Isolated state variable #8: Voucher Shop catalog (15%, 20%, 30%).
	var mpqVoucherCatalog = [];

	// Isolated state variable #9: Customer redeemed vouchers.
	var mpqUserVouchers = [];

	// Isolated state variable #10: Time-of-day scene state.
	var mpqTimeMode = 'auto'; // auto | dawn | day | sunset | night
	var mpqTimeCycle = ['auto', 'dawn', 'day', 'sunset', 'night'];
	var mpqTimeMeta = {
		dawn: { icon: '🌅', label: 'Bình minh' },
		day: { icon: '☀️', label: 'Ngày' },
		sunset: { icon: '🌇', label: 'Hoàng hôn' },
		night: { icon: '🌙', label: 'Đêm' }
	};

	// Isolated state variable #11: Sound & UI locks.
	var mpqSoundEnabled = (mpqConfig.soundDefault !== false);
	var mpqIsBusy = false;
	var mpqCameraRunning = false;
	var mpqBucketRunning = false;
	var mpqAudioCtx = null;
	var mpqAnimTimer = null;
	var mpqGuideTimer = null;

	// Icons & instructions for each quest.
	var mpqQuestIcons = {
		bowl: '🍚',
		yarn: '🪶',
		sand: '🪣',
		brush: '🪮',
		camera: '📸',
		clean: '🧹'
	};

	var mpqQuestGuideText = {
		feed_cat: 'Kéo khay thức ăn bên trái thả vào bát ăn của bé nhé! 🍱',
		play_cat: 'Kéo Cat Wand hoặc Cat Stick lại gần rồi vẫy đùa với bé! 🪶',
		change_sand: 'Bấm vào xô cát cạnh khay để cát tự động thay mới nha! 🪣',
		brush_fur: 'Kéo cây lược lên người bé rồi chải qua lại 3 lần nhé! 🪮',
		take_photo: 'Bấm vào chiếc camera ở góc trên phải để chụp ảnh bé! 📷',
		clean_waste: 'Kéo dụng cụ hốt chất thải vào khay cát để dọn sạch! 🧹'
	};

	var mpqCatMessages = {
		idle: 'Meow~ Chào bạn nha! 🧡',
		idle_night: 'Zzz~ Trời tối rồi, cùng chơi nhẹ nhàng nha! 🌙',
		pet: 'Purr~ Thích quá đi mất! 💕',
		feed: 'Ngon tuyệt cú mèo! +5 EXP +5 Paw 🐟',
		play: 'Vui quá đi mất! Meow meow! 🪶',
		sand: 'Cát mới thơm tho quá! ✨',
		brush: 'Lông mượt óng ả luôn! 💛',
		photo: 'Tách! Ảnh siêu xinh nè! 📸',
		clean: 'Khay cát sạch bong sáng bóng! 🌟'
	};

	function mpqEscapeHtml(text) {
		var div = document.createElement('div');
		div.textContent = (text === null || text === undefined) ? '' : String(text);
		return div.innerHTML;
	}

	function mpqFormatDateVN(dateStr) {
		if (!dateStr) { return ''; }
		var parts = String(dateStr).split(' ')[0].split('-');
		if (parts.length !== 3) { return String(dateStr); }
		return parts[2] + '/' + parts[1] + '/' + parts[0];
	}

	function mpqResolveRealTimeOfDay() {
		var hour = new Date().getHours();
		if (hour >= 5 && hour < 8) { return 'dawn'; }
		if (hour >= 8 && hour < 17) { return 'day'; }
		if (hour >= 17 && hour < 19) { return 'sunset'; }
		return 'night';
	}

	function mpqApplyTimeOfDay(root) {
		var resolved = (mpqTimeMode === 'auto') ? mpqResolveRealTimeOfDay() : mpqTimeMode;
		root.setAttribute('data-time-of-day', resolved);

		var info = mpqTimeMeta[resolved] || mpqTimeMeta.day;
		var iconEl = root.querySelector('[data-mpq-time-icon]');
		var labelEl = root.querySelector('[data-mpq-time-label]');
		if (iconEl) { iconEl.textContent = info.icon; }
		if (labelEl) {
			labelEl.textContent = (mpqTimeMode === 'auto') ? info.label : (info.label + ' (xem)');
		}

		var bubble = root.querySelector('[data-mpq-cat-bubble]');
		var room = root.querySelector('[data-mpq-room]');
		if (bubble && room && room.getAttribute('data-anim') === 'idle' && !room.getAttribute('data-guide')) {
			bubble.textContent = (resolved === 'night') ? mpqCatMessages.idle_night : mpqCatMessages.idle;
		}
	}

	function mpqPlaySound(kind) {
		if (!mpqSoundEnabled) { return; }
		try {
			var AudioCtx = window.AudioContext || window.webkitAudioContext;
			if (!AudioCtx) { return; }
			if (!mpqAudioCtx) { mpqAudioCtx = new AudioCtx(); }
			if (mpqAudioCtx.state === 'suspended') { mpqAudioCtx.resume(); }

			var now = mpqAudioCtx.currentTime;
			var notes = [523.25, 659.25, 783.99];
			if (kind === 'pet' || kind === 'tick') {
				notes = [660, 784];
			} else if (kind === 'shutter') {
				notes = [980, 420];
			} else if (kind === 'levelup') {
				notes = [523.25, 659.25, 783.99, 1046.5];
			} else if (kind === 'voucher') {
				notes = [587.33, 739.99, 880, 1174.66];
			}

			notes.forEach(function (freq, idx) {
				var osc = mpqAudioCtx.createOscillator();
				var gain = mpqAudioCtx.createGain();
				osc.type = (kind === 'shutter') ? 'square' : 'triangle';
				osc.frequency.setValueAtTime(freq, now + idx * 0.07);
				gain.gain.setValueAtTime(0.001, now + idx * 0.07);
				gain.gain.exponentialRampToValueAtTime(kind === 'shutter' ? 0.05 : 0.085, now + idx * 0.07 + 0.015);
				gain.gain.exponentialRampToValueAtTime(0.001, now + idx * 0.07 + (kind === 'shutter' ? 0.09 : 0.22));
				osc.connect(gain);
				gain.connect(mpqAudioCtx.destination);
				osc.start(now + idx * 0.07);
				osc.stop(now + idx * 0.07 + 0.25);
			});
		} catch (e) {
			// Ignore browser audio autoplay restrictions.
		}
	}

	function mpqShowToast(root, message, isError) {
		var stack = root.querySelector('[data-mpq-toasts]');
		if (!stack) { return; }
		var toast = document.createElement('div');
		toast.className = 'mpq-toast' + (isError ? ' is-error' : '');
		toast.textContent = message;
		stack.appendChild(toast);
		window.setTimeout(function () {
			toast.style.opacity = '0';
			toast.style.transition = 'opacity 0.25s ease';
			window.setTimeout(function () {
				if (toast.parentNode) { toast.parentNode.removeChild(toast); }
			}, 260);
		}, 3300);
	}

	function mpqSpawnSvgFx(root, symbols) {
		var fxLayer = root.querySelector('[data-mpq-fx]');
		if (!fxLayer) { return; }
		var coords = [
			{ x: 256, y: 215 },
			{ x: 318, y: 175 },
			{ x: 386, y: 210 },
			{ x: 286, y: 195 },
			{ x: 356, y: 185 }
		];
		symbols.forEach(function (sym, i) {
			var c = coords[i % coords.length];
			var txt = document.createElementNS('http://www.w3.org/2000/svg', 'text');
			txt.setAttribute('x', String(c.x));
			txt.setAttribute('y', String(c.y));
			txt.setAttribute('font-size', i % 2 === 0 ? '26' : '20');
			txt.setAttribute('text-anchor', 'middle');
			txt.setAttribute('class', 'mpq-fx-item');
			txt.style.animationDelay = (i * 0.08) + 's';
			txt.textContent = sym;
			fxLayer.appendChild(txt);
			window.setTimeout(function () {
				if (txt.parentNode) { txt.parentNode.removeChild(txt); }
			}, 1400);
		});
	}

	function mpqTriggerRoomAnimation(root, animKey, customMsg) {
		var room = root.querySelector('[data-mpq-room]');
		var bubble = root.querySelector('[data-mpq-cat-bubble]');
		var flash = root.querySelector('[data-mpq-flash]');

		if (room) {
			room.setAttribute('data-anim', 'idle');
			void room.offsetWidth;
			room.setAttribute('data-anim', animKey);
		}
		if (bubble) {
			bubble.textContent = customMsg || mpqCatMessages[animKey] || mpqCatMessages.idle;
		}

		if (animKey === 'photo' && flash) {
			flash.classList.remove('is-flashing');
			void flash.offsetWidth;
			flash.classList.add('is-flashing');
		}

		var fxMap = {
			pet: ['🧡', '✨', '💕'],
			feed: ['🐟', '🧡', '✨', '😋'],
			play: ['🪶', '⭐', '✨', '🧡'],
			sand: ['✨', '🌟', '🪣'],
			brush: ['✨', '💛', '🪮', '💕'],
			photo: ['📸', '✨', '⭐', '🧡'],
			clean: ['🌟', '✨', '🧹', '🧡']
		};
		mpqSpawnSvgFx(root, fxMap[animKey] || fxMap.pet);

		if (mpqAnimTimer) { window.clearTimeout(mpqAnimTimer); }
		mpqAnimTimer = window.setTimeout(function () {
			if (room) {
				room.setAttribute('data-anim', 'idle');
				mpqApplyTimeOfDay(root);
			}
		}, 2500);
	}

	function mpqSetActionMeter(root, visible, labelText, percent) {
		var meter = root.querySelector('[data-mpq-action-meter]');
		var txt = root.querySelector('[data-mpq-meter-text]');
		var fill = root.querySelector('[data-mpq-meter-fill]');
		if (!meter) { return; }
		meter.hidden = !visible;
		if (txt && labelText) { txt.textContent = labelText; }
		if (fill) { fill.style.width = Math.max(0, Math.min(100, percent)) + '%'; }
	}

	function mpqUpdateClock(root) {
		var clockEl = root.querySelector('[data-mpq-clock]');
		if (!clockEl) { return; }
		var now = new Date();
		var hours = now.getHours();
		var mins = now.getMinutes();
		var suffix = hours >= 12 ? 'pm' : 'am';
		hours = hours % 12;
		if (hours === 0) { hours = 12; }
		clockEl.textContent = hours + ':' + (mins < 10 ? '0' + mins : mins) + suffix;
		if (mpqTimeMode === 'auto') {
			mpqApplyTimeOfDay(root);
		}
	}

	function mpqIsQuestDone(questKey) {
		var found = mpqDailyQuests.find(function (q) { return q.quest_key === questKey; });
		return Boolean(found && found.completed_today);
	}

	function mpqApplyPayload(payload) {
		if (!payload) { return; }
		mpqIsLoggedIn = Boolean(payload.logged_in);
		if (payload.login_url) { mpqLoginUrl = payload.login_url; }
		if (payload.fresh_nonce) { mpqFreshNonce = payload.fresh_nonce; }
		if (payload.customer_info) { mpqCustomerInfo = payload.customer_info; }

		if (payload.paw_points_data) {
			mpqPointsBalance = parseInt(payload.paw_points_data.paw_points_balance, 10) || 0;
			mpqPointsEarnedTotal = parseInt(payload.paw_points_data.paw_points_earned_total, 10) || 0;
			mpqPointsSpentTotal = parseInt(payload.paw_points_data.paw_points_spent_total, 10) || 0;
		}
		if (payload.level_exp_data) {
			mpqPlayerLevel = parseInt(payload.level_exp_data.player_level, 10) || 1;
			mpqCurrentLevelExp = parseInt(payload.level_exp_data.current_level_exp, 10) || 0;
			mpqRequiredExp = parseInt(payload.level_exp_data.required_exp, 10) || 100;
			mpqTotalExp = parseInt(payload.level_exp_data.total_exp, 10) || 0;
			mpqPlayerTitle = payload.level_exp_data.player_title || 'Người nuôi mèo';
			mpqProgressPercent = parseInt(payload.level_exp_data.progress_percent, 10) || 0;
		}
		if (payload.streak_data) {
			mpqStreakCount = parseInt(payload.streak_data.current_streak, 10) || 0;
			mpqStreakLongest = parseInt(payload.streak_data.longest_streak, 10) || 0;
			mpqStreakTotalDays = parseInt(payload.streak_data.total_visit_days, 10) || 0;
		}
		if (Array.isArray(payload.daily_quests)) { mpqDailyQuests = payload.daily_quests; }
		if (Array.isArray(payload.voucher_catalog)) { mpqVoucherCatalog = payload.voucher_catalog; }
		if (Array.isArray(payload.user_vouchers)) { mpqUserVouchers = payload.user_vouchers; }
	}

	function mpqSyncRoomPropsState(root) {
		// Sync waste visibility & fresh sand sparkle inside SVG litter box.
		var wasteEl = root.querySelector('[data-mpq-waste]');
		var sandSparkles = root.querySelector('[data-mpq-sand-sparkles]');
		if (wasteEl) { wasteEl.classList.toggle('is-cleaned', mpqIsQuestDone('clean_waste')); }
		if (sandSparkles) { sandSparkles.classList.toggle('is-visible', mpqIsQuestDone('change_sand')); }

		// Sync prop button completion styling.
		root.querySelectorAll('.mpq-prop-btn').forEach(function (btn) {
			var qKey = btn.getAttribute('data-quest-key');
			btn.classList.toggle('is-done', mpqIsQuestDone(qKey));
		});
	}

	function mpqSpotlightQuest(root, questKey) {
		var room = root.querySelector('[data-mpq-room]');
		var bubble = root.querySelector('[data-mpq-cat-bubble]');

		if (room) {
			room.scrollIntoView({ behavior: 'smooth', block: 'center' });
			room.setAttribute('data-guide', questKey);
		}
		if (bubble) {
			bubble.textContent = mpqQuestGuideText[questKey] || mpqCatMessages.idle;
		}

		root.querySelectorAll('.mpq-prop-btn').forEach(function (btn) {
			btn.classList.toggle('is-spotlight', btn.getAttribute('data-quest-key') === questKey);
		});

		if (mpqGuideTimer) { window.clearTimeout(mpqGuideTimer); }
		mpqGuideTimer = window.setTimeout(function () {
			if (room) { room.setAttribute('data-guide', ''); }
			root.querySelectorAll('.mpq-prop-btn').forEach(function (btn) {
				btn.classList.remove('is-spotlight');
			});
		}, 4800);
	}

	function mpqRenderAll(root) {
		var bowlEl = root.querySelector('[data-mpq-bowl-points]');
		if (bowlEl) { bowlEl.textContent = String(mpqPointsBalance); }

		var statPts = root.querySelector('[data-mpq-stat-points]');
		var statExp = root.querySelector('[data-mpq-stat-exp]');
		var statStreak = root.querySelector('[data-mpq-stat-streak]');
		if (statPts) { statPts.textContent = String(mpqPointsBalance); }
		if (statExp) { statExp.textContent = String(mpqTotalExp); }
		if (statStreak) { statStreak.textContent = String(mpqStreakCount); }

		var fill = root.querySelector('[data-mpq-exp-fill]');
		var expLabel = root.querySelector('[data-mpq-exp-label]');
		var progressbar = root.querySelector('[data-mpq-exp-progressbar]');
		var titleLabel = root.querySelector('[data-mpq-title-label]');
		if (fill) { fill.style.width = mpqProgressPercent + '%'; }
		if (expLabel) {
			expLabel.textContent = 'Cấp ' + mpqPlayerLevel + ' — ' + mpqCurrentLevelExp + '/' + mpqRequiredExp + ' EXP';
		}
		if (progressbar) { progressbar.setAttribute('aria-valuenow', String(mpqProgressPercent)); }
		if (titleLabel) { titleLabel.textContent = 'Danh hiệu: ' + mpqPlayerTitle; }

		var nameEl = root.querySelector('[data-mpq-customer-name]');
		var inlineTitleEl = root.querySelector('[data-mpq-inline-title]');
		var emailEl = root.querySelector('[data-mpq-customer-email]');
		var avatarEl = root.querySelector('[data-mpq-avatar]');
		var lvlBadge = root.querySelector('[data-mpq-level-badge]');
		var streakDays = root.querySelector('[data-mpq-streak-days]');
		var streakBest = root.querySelector('[data-mpq-streak-best]');
		var guestBanner = root.querySelector('[data-mpq-guest-banner]');
		var accountActions = root.querySelector('[data-mpq-account-actions]');
		var loginLink = root.querySelector('[data-mpq-login-link]');

		if (nameEl) {
			nameEl.textContent = mpqIsLoggedIn ? (mpqCustomerInfo.display_name || 'Khách hàng') : 'Khách ghé thăm';
		}
		if (inlineTitleEl) {
			inlineTitleEl.textContent = '👑 ' + (mpqPlayerTitle || 'Người nuôi mèo');
			inlineTitleEl.hidden = !mpqIsLoggedIn;
		}
		if (emailEl) {
			emailEl.textContent = mpqIsLoggedIn
				? (mpqCustomerInfo.user_email || ('ID #' + mpqCustomerInfo.user_id))
				: 'Chưa kết nối tài khoản';
		}
		if (avatarEl && mpqCustomerInfo.avatar_url) { avatarEl.src = mpqCustomerInfo.avatar_url; }
		if (lvlBadge) { lvlBadge.textContent = 'Lv.' + mpqPlayerLevel; }
		if (streakDays) { streakDays.textContent = mpqStreakCount + ' ngày'; }
		if (streakBest) { streakBest.textContent = 'Kỷ lục: ' + mpqStreakLongest; }
		if (guestBanner) { guestBanner.hidden = mpqIsLoggedIn; }
		if (accountActions) { accountActions.hidden = !mpqIsLoggedIn; }
		if (loginLink) { loginLink.href = mpqLoginUrl && mpqLoginUrl !== '#' ? mpqLoginUrl : (window.location.origin + '/wp-login.php?redirect_to=' + encodeURIComponent(window.location.href)); }
		if (typeof window.mpqOnAuthStateChange === 'function') {
			window.mpqOnAuthStateChange(mpqIsLoggedIn);
		}

		root.querySelectorAll('[data-tier-level]').forEach(function (el) {
			var tierLvl = parseInt(el.getAttribute('data-tier-level'), 10) || 1;
			el.classList.toggle('is-unlocked', tierLvl <= mpqPlayerLevel);
		});

		var doneCount = mpqDailyQuests.filter(function (q) { return q.completed_today; }).length;
		var questCountEl = root.querySelector('[data-mpq-quest-count]');
		var dailyProgressEl = root.querySelector('[data-mpq-daily-progress]');
		var voucherCountEl = root.querySelector('[data-mpq-voucher-count]');
		if (questCountEl) { questCountEl.textContent = doneCount + '/' + mpqDailyQuests.length; }
		if (dailyProgressEl) { dailyProgressEl.textContent = 'Hôm nay: ' + doneCount + '/' + mpqDailyQuests.length + ' nhiệm vụ'; }
		if (voucherCountEl) { voucherCountEl.textContent = String(mpqUserVouchers.length); }

		mpqSyncRoomPropsState(root);
		mpqRenderQuests(root);
		mpqRenderVoucherShop(root);
		mpqRenderWallet(root);
	}

	function mpqRenderQuests(root) {
		var container = root.querySelector('[data-mpq-quest-list]');
		if (!container) { return; }

		var filtered = mpqDailyQuests.filter(function (q) {
			return mpqActiveFilter === 'all' || q.tag === mpqActiveFilter;
		});

		if (filtered.length === 0) {
			container.innerHTML = '<div class="mpq-empty-box">Không có nhiệm vụ nào trong mục này.</div>';
			return;
		}

		var hintShort = {
			feed_cat: 'Kéo khay đồ ăn',
			play_cat: 'Cat Wand / Stick',
			change_sand: 'Bấm xô cát',
			brush_fur: 'Kéo cây lược',
			take_photo: 'Bấm camera góc nhà',
			clean_waste: 'Kéo xẻng hốt'
		};

		var html = '';
		filtered.forEach(function (q) {
			var isDone = Boolean(q.completed_today);
			var ico = mpqQuestIcons[q.icon] || '🐾';
			html += '<article class="mpq-quest-card' + (isDone ? ' is-completed' : '') + '">';
			html += '  <div class="mpq-quest-ico" aria-hidden="true">' + ico + '</div>';
			html += '  <div class="mpq-quest-info">';
			html += '    <h4 class="mpq-quest-title">' + mpqEscapeHtml(q.title) + '</h4>';
			html += '    <div class="mpq-quest-meta">';
			html += '      <span>' + mpqEscapeHtml(hintShort[q.quest_key] || 'Hằng ngày') + '</span>';
			html += '      <span class="mpq-reward-tag">• +' + q.exp_reward + ' EXP</span>';
			html += '      <span class="mpq-reward-tag">• +' + q.paw_reward + ' Paw</span>';
			html += '    </div>';
			html += '  </div>';
			if (isDone) {
				html += '  <button type="button" class="mpq-btn-pill mpq-btn-done" disabled>Đã xong ✓</button>';
			} else {
				html += '  <button type="button" class="mpq-btn-pill mpq-btn-guide" data-mpq-guide-btn="' + mpqEscapeHtml(q.quest_key) + '">Thực hiện →</button>';
			}
			html += '</article>';
		});

		container.innerHTML = html;
	}

	function mpqRenderVoucherShop(root) {
		var container = root.querySelector('[data-mpq-voucher-shop]');
		if (!container) { return; }

		if (mpqVoucherCatalog.length === 0) {
			container.innerHTML = '<div class="mpq-empty-box">Hiện chưa có voucher nào mở bán.</div>';
			return;
		}

		var html = '';
		mpqVoucherCatalog.forEach(function (v) {
			var cost = parseInt(v.points_cost, 10) || 100;
			var canAfford = mpqIsLoggedIn && mpqPointsBalance >= cost;
			var lacking = Math.max(0, cost - mpqPointsBalance);

			html += '<article class="mpq-voucher-ticket">';
			html += '  <div class="mpq-voucher-badge"><strong>-' + v.discount_percent + '%</strong><small>Giảm giá</small></div>';
			html += '  <div class="mpq-voucher-body">';
			html += '    <h4>' + mpqEscapeHtml(v.voucher_name) + '</h4>';
			html += '    <p>🐾 ' + cost + ' Paw Points • Hạn dùng ' + v.expiry_days + ' ngày</p>';
			if (mpqIsLoggedIn && !canAfford) {
				html += '    <p style="color:#c84f18;">Còn thiếu ' + lacking + ' Paw Points nữa!</p>';
			}
			html += '  </div>';
			html += '  <button type="button" class="mpq-btn-pill mpq-btn-primary" data-mpq-redeem="' + mpqEscapeHtml(v.voucher_key) + '"' + (canAfford ? '' : ' disabled') + '>';
			html += canAfford ? 'Đổi ngay' : (mpqIsLoggedIn ? 'Chưa đủ điểm' : 'Đăng nhập');
			html += '  </button>';
			html += '</article>';
		});

		container.innerHTML = html;
	}

	function mpqRenderWallet(root) {
		var container = root.querySelector('[data-mpq-wallet-list]');
		if (!container) { return; }

		if (!mpqIsLoggedIn || mpqUserVouchers.length === 0) {
			container.innerHTML = '<div class="mpq-empty-box">Bạn chưa đổi mã giảm giá nào. Chăm sóc bé mèo để gom Paw Points đổi voucher 15%, 20%, 30% nhé! 🐾</div>';
			return;
		}

		var statusTextMap = { active: 'Còn hiệu lực', used: 'Đã sử dụng', expired: 'Hết hạn' };
		var html = '';
		mpqUserVouchers.forEach(function (v) {
			var status = v.voucher_status || 'active';
			html += '<article class="mpq-wallet-item">';
			html += '  <div>';
			html += '    <span class="mpq-code-pill">' + mpqEscapeHtml(v.voucher_code) + '</span> ';
			html += '    <span class="mpq-status-tag mpq-status-' + status + '">' + mpqEscapeHtml(statusTextMap[status] || status) + '</span>';
			html += '    <div class="mpq-wallet-meta">Giảm <strong>' + v.discount_percent + '%</strong> • Đổi bằng ' + v.points_spent + ' Paw Points • HSD: ' + mpqEscapeHtml(mpqFormatDateVN(v.expires_at)) + '</div>';
			html += '  </div>';
			html += '  <button type="button" class="mpq-btn-pill mpq-btn-accent" data-mpq-copy="' + mpqEscapeHtml(v.voucher_code) + '">Sao chép</button>';
			html += '</article>';
		});

		container.innerHTML = html;
	}

	function mpqSwitchTab(root, tabKey) {
		root.querySelectorAll('[data-mpq-tab]').forEach(function (btn) {
			var active = (btn.getAttribute('data-mpq-tab') === tabKey);
			btn.classList.toggle('is-active', active);
			btn.setAttribute('aria-selected', active ? 'true' : 'false');
		});
		root.querySelectorAll('[data-mpq-panel]').forEach(function (panel) {
			var active = (panel.getAttribute('data-mpq-panel') === tabKey);
			panel.classList.toggle('is-active', active);
			panel.hidden = !active;
		});
	}

	function mpqShowLevelUpModal(root, level, title) {
		var modal = root.querySelector('[data-mpq-levelup-modal]');
		var lvlEl = root.querySelector('[data-mpq-modal-level]');
		var rankEl = root.querySelector('[data-mpq-modal-rank]');
		if (!modal) { return; }
		if (lvlEl) { lvlEl.textContent = 'Cấp ' + level; }
		if (rankEl) { rankEl.textContent = title; }
		modal.hidden = false;
		mpqPlaySound('levelup');
	}

	function mpqAjaxPost(action, dataObj) {
		var formData = new FormData();
		formData.append('action', action);
		if (mpqFreshNonce) { formData.append('mpq_nonce', mpqFreshNonce); }
		Object.keys(dataObj || {}).forEach(function (k) { formData.append(k, dataObj[k]); });

		var ajaxEndpoint = mpqConfig.ajaxUrl || (window.location.origin + '/wp-admin/admin-ajax.php');
		return window.fetch(ajaxEndpoint, {
			method: 'POST',
			credentials: 'same-origin',
			cache: 'no-store',
			body: formData
		}).then(function (resp) { return resp.json(); });
	}

	function mpqCompleteQuestAction(root, questKey, animKey) {
		// Clear guide highlight once player actually performs the action!
		var room = root.querySelector('[data-mpq-room]');
		if (room) { room.setAttribute('data-guide', ''); }
		root.querySelectorAll('.mpq-prop-btn').forEach(function (b) { b.classList.remove('is-spotlight'); });

		// Already completed today? Still play cute interactive reaction!
		if (mpqIsQuestDone(questKey)) {
			mpqPlaySound('pet');
			mpqTriggerRoomAnimation(root, animKey, 'Đã xong hôm nay rồi, vẫn chơi cùng bé vui ghê! 🧡');
			return;
		}

		if (!mpqIsLoggedIn) {
			mpqPlaySound('pet');
			mpqTriggerRoomAnimation(root, animKey, 'Đăng nhập để nhận điểm Paw Points nha!');
			mpqShowToast(root, 'Vui lòng đăng nhập để lưu điểm Paw Points & EXP nhé!', true);
			return;
		}

		if (mpqIsBusy) { return; }
		mpqIsBusy = true;

		if (mpqConfig.isPreview && typeof window.mpqPreviewAdapterComplete === 'function') {
			var resPreview = window.mpqPreviewAdapterComplete(questKey);
			mpqIsBusy = false;
			if (!resPreview.success) {
				mpqShowToast(root, resPreview.message, true);
				return;
			}
			mpqFinishQuestUI(root, resPreview.data);
			return;
		}

		mpqAjaxPost('mpq_complete_quest', { quest_key: questKey })
			.then(function (resp) {
				mpqIsBusy = false;
				if (!resp || !resp.success) {
					mpqShowToast(root, (resp && resp.data && resp.data.message) ? resp.data.message : 'Không thể hoàn thành nhiệm vụ.', true);
					mpqRenderAll(root);
					return;
				}
				mpqFinishQuestUI(root, resp.data);
			})
			.catch(function () {
				mpqIsBusy = false;
				mpqShowToast(root, 'Lỗi kết nối máy chủ, vui lòng thử lại.', true);
			});
	}

	function mpqFinishQuestUI(root, data) {
		mpqApplyPayload(data);
		mpqRenderAll(root);

		if (data.quest_reward) {
			var rw = data.quest_reward;
			mpqPlaySound('quest');
			mpqTriggerRoomAnimation(
				root,
				rw.scene_anim || 'pet',
				'+' + rw.exp_awarded + ' EXP & +' + rw.points_awarded + ' Paw Points! 🎉'
			);
			mpqShowToast(
				root,
				'Hoàn thành "' + rw.title + '": +' + rw.exp_awarded + ' EXP & +' + rw.points_awarded + ' Paw Points!'
			);
			if (rw.leveled_up) {
				mpqShowLevelUpModal(root, rw.new_level, rw.new_title);
			}
		}
	}

	// Hit-test helper using normalized room coordinates (0..1) so it works on ANY screen size!
	function mpqOverlapsZone(clientX, clientY, targetEl, paddingPx) {
		if (!targetEl) { return false; }
		var r = targetEl.getBoundingClientRect();
		var pad = paddingPx || 18;
		return (
			clientX >= r.left - pad &&
			clientX <= r.right + pad &&
			clientY >= r.top - pad &&
			clientY <= r.bottom + pad
		);
	}

	// Setup interactive Pointer-Event Drag & Drop for Food Tray, Cat Wand, Cat Stick, Brush, Litter Scoop!
	function mpqSetupDraggableProps(root) {
		var room = root.querySelector('[data-mpq-room]');
		var bowlEl = root.querySelector('[data-mpq-bowl]');
		var catEl = root.querySelector('[data-mpq-cat]');
		var catHeadEl = root.querySelector('[data-mpq-cat-head]');
		var litterEl = root.querySelector('[data-mpq-litter-box]');

		root.querySelectorAll('.mpq-prop-btn[data-mode="drag"]').forEach(function (btn) {
			var propName = btn.getAttribute('data-prop');
			var questKey = btn.getAttribute('data-quest-key');
			var dragging = false;
			var startX = 0;
			var startY = 0;
			var activePointerId = null;

			// Track back-and-forth strokes for Brush & playful swats for Cat Wand/Stick.
			var actionCount = 0;
			var lastHitX = null;
			var actionCooldown = 0;
			var triggeredInDrag = false;

			btn.addEventListener('pointerdown', function (ev) {
				ev.preventDefault();
				dragging = true;
				activePointerId = ev.pointerId;
				startX = ev.clientX;
				startY = ev.clientY;
				actionCount = 0;
				lastHitX = null;
				actionCooldown = 0;
				triggeredInDrag = false;

				btn.classList.add('is-dragging');
				if (room) { room.setAttribute('data-active-drag', propName); }
				if (btn.setPointerCapture) { btn.setPointerCapture(ev.pointerId); }
			});

			btn.addEventListener('pointermove', function (ev) {
				if (!dragging || ev.pointerId !== activePointerId) { return; }
				var dx = ev.clientX - startX;
				var dy = ev.clientY - startY;
				btn.style.transform = 'translate(' + dx + 'px, ' + dy + 'px) scale(1.16) rotate(-6deg)';

				// Playful cat head tilt following Cat Wand / Cat Stick!
				if ((propName === 'cat_wand' || propName === 'cat_stick') && catHeadEl && room) {
					var rr = room.getBoundingClientRect();
					var offsetX = Math.max(-10, Math.min(10, ((ev.clientX - (rr.left + rr.width * 0.5)) / rr.width) * 26));
					catHeadEl.setAttribute('transform', 'translate(' + offsetX.toFixed(1) + ', -34)');
				}

				var now = Date.now();

				// Continuous brushing / toy waving detection over the cat (3 gentle strokes -> complete!)
				if ((propName === 'brush' || propName === 'cat_wand' || propName === 'cat_stick') && !triggeredInDrag) {
					if (mpqOverlapsZone(ev.clientX, ev.clientY, catEl, 24)) {
						if (lastHitX === null) {
							lastHitX = ev.clientX;
						}
						if (Math.abs(ev.clientX - lastHitX) >= 18 && now > actionCooldown) {
							lastHitX = ev.clientX;
							actionCooldown = now + 260;
							actionCount += 1;
							mpqPlaySound('tick');
							mpqSpawnSvgFx(root, propName === 'brush' ? ['✨', '💛'] : ['⭐', '🧡']);

							var label = (propName === 'brush')
								? ('Chải lông: ' + actionCount + '/3 ✨')
								: ('Đùa với bé: ' + actionCount + '/3 🪶');
							mpqSetActionMeter(root, true, label, (actionCount / 3) * 100);

							if (actionCount >= 3) {
								triggeredInDrag = true;
								mpqSetActionMeter(root, false);
								mpqCompleteQuestAction(root, questKey, propName === 'brush' ? 'brush' : 'play');
							}
						}
					}
				}
			});

			var endDrag = function (ev) {
				if (!dragging || ev.pointerId !== activePointerId) { return; }
				dragging = false;
				activePointerId = null;
				btn.classList.remove('is-dragging');
				btn.style.transform = '';
				if (room) { room.removeAttribute('data-active-drag'); }
				if (catHeadEl) { catHeadEl.setAttribute('transform', 'translate(0, -34)'); }
				mpqSetActionMeter(root, false);

				// Check drop-target completion for single-drop props:
				if (!triggeredInDrag) {
					if (propName === 'food_tray') {
						if (mpqOverlapsZone(ev.clientX, ev.clientY, bowlEl, 36) || mpqOverlapsZone(ev.clientX, ev.clientY, catEl, 24)) {
							mpqCompleteQuestAction(root, 'feed_cat', 'feed');
						} else {
							mpqShowToast(root, 'Hãy kéo khay thức ăn thả vào bát ăn hoặc bé mèo nhé! 🍚');
						}
					} else if (propName === 'litter_scoop') {
						if (mpqOverlapsZone(ev.clientX, ev.clientY, litterEl, 34)) {
							mpqCompleteQuestAction(root, 'clean_waste', 'clean');
						} else {
							mpqShowToast(root, 'Hãy kéo dụng cụ hốt thả vào khay cát bên cạnh nhé! 🧹');
						}
					} else if (propName === 'brush') {
						if (mpqOverlapsZone(ev.clientX, ev.clientY, catEl, 24)) {
							mpqShowToast(root, 'Chải qua lại trên người bé mèo 3 lần để hoàn thành nha! 🪮');
						}
					} else if (propName === 'cat_wand' || propName === 'cat_stick') {
						if (mpqOverlapsZone(ev.clientX, ev.clientY, catEl, 24)) {
							mpqShowToast(root, 'Vẫy đồ chơi qua lại trước mặt bé 3 lần để chơi cùng bé nha! 🪶');
						}
					}
				}
			};

			btn.addEventListener('pointerup', endDrag);
			btn.addEventListener('pointercancel', endDrag);
		});
	}

	// Setup Click-based Props: Sand Bucket (auto-pour!) & Corner Camera (viewfinder + flash + polaroid!)
	function mpqSetupClickProps(root) {
		// 3. Sand Bucket auto-replace
		var bucketBtn = root.querySelector('[data-prop="sand_bucket"]');
		var pourFx = root.querySelector('[data-mpq-sand-pour]');
		if (bucketBtn) {
			bucketBtn.addEventListener('click', function () {
				if (mpqBucketRunning) { return; }
				mpqBucketRunning = true;
				bucketBtn.classList.add('is-pouring');
				if (pourFx) { pourFx.classList.add('is-active'); }
				mpqPlaySound('tick');

				window.setTimeout(function () {
					bucketBtn.classList.remove('is-pouring');
					if (pourFx) { pourFx.classList.remove('is-active'); }
					mpqBucketRunning = false;
					mpqCompleteQuestAction(root, 'change_sand', 'sand');
				}, 1150);
			});
		}

		// 5. Corner Camera click -> Viewfinder countdown -> Flash -> Polaroid popup!
		var camBtn = root.querySelector('[data-prop="camera"]');
		var viewfinder = root.querySelector('[data-mpq-viewfinder]');
		var vfText = root.querySelector('[data-mpq-vf-text]');
		var polaroid = root.querySelector('[data-mpq-polaroid]');
		if (camBtn) {
			camBtn.addEventListener('click', function () {
				if (mpqCameraRunning) { return; }
				mpqCameraRunning = true;

				if (viewfinder) { viewfinder.hidden = false; }
				if (vfText) { vfText.textContent = 'MEOW ● 3'; }
				mpqTriggerRoomAnimation(root, 'photo', 'Tạo dáng dễ thương nè~ 3... 2... 1...!');

				window.setTimeout(function () { if (vfText) { vfText.textContent = 'SMILE ● 2'; } }, 450);
				window.setTimeout(function () { if (vfText) { vfText.textContent = 'CHEESE ● 1'; } }, 900);

				window.setTimeout(function () {
					if (viewfinder) { viewfinder.hidden = true; }
					mpqPlaySound('shutter');
					if (polaroid) {
						polaroid.hidden = false;
						window.setTimeout(function () { polaroid.hidden = true; }, 3200);
					}
					mpqCameraRunning = false;
					mpqCompleteQuestAction(root, 'take_photo', 'photo');
				}, 1350);
			});
		}
	}

	function mpqHandleRedeemVoucher(root, voucherKey, buttonEl) {
		if (!mpqIsLoggedIn) {
			mpqShowToast(root, 'Vui lòng đăng nhập để đổi mã giảm giá!', true);
			return;
		}
		if (mpqIsBusy) { return; }
		mpqIsBusy = true;
		buttonEl.disabled = true;
		buttonEl.textContent = 'Đang đổi...';

		if (mpqConfig.isPreview && typeof window.mpqPreviewAdapterRedeem === 'function') {
			var resPreview = window.mpqPreviewAdapterRedeem(voucherKey);
			mpqIsBusy = false;
			if (!resPreview.success) {
				mpqShowToast(root, resPreview.message, true);
				mpqRenderAll(root);
				return;
			}
			mpqFinishRedeemUI(root, resPreview.data);
			return;
		}

		mpqAjaxPost('mpq_redeem_voucher', { voucher_key: voucherKey })
			.then(function (resp) {
				mpqIsBusy = false;
				if (!resp || !resp.success) {
					mpqShowToast(root, (resp && resp.data && resp.data.message) ? resp.data.message : 'Đổi voucher thất bại.', true);
					mpqRenderAll(root);
					return;
				}
				mpqFinishRedeemUI(root, resp.data);
			})
			.catch(function () {
				mpqIsBusy = false;
				mpqShowToast(root, 'Lỗi kết nối máy chủ, vui lòng thử lại.', true);
				mpqRenderAll(root);
			});
	}

	function mpqFinishRedeemUI(root, data) {
		mpqApplyPayload(data);
		mpqRenderAll(root);
		mpqPlaySound('voucher');
		if (data.redeemed_voucher) {
			var rv = data.redeemed_voucher;
			mpqShowToast(root, 'Đổi thành công voucher -' + rv.discount_percent + '%! Mã: ' + rv.voucher_code);
			mpqTriggerRoomAnimation(root, 'play', 'Chúc mừng bạn có voucher -' + rv.discount_percent + '%! 🎁');
		}
		mpqSwitchTab(root, 'wallet');
	}

	function mpqResetLocalGuestState() {
		mpqIsLoggedIn = false;
		mpqCustomerInfo = {
			user_id: 0,
			display_name: 'Khách ghé thăm',
			user_email: 'Chưa kết nối tài khoản',
			avatar_url: mpqConfig.logoUrl || ''
		};
		mpqPointsBalance = 0;
		mpqPointsEarnedTotal = 0;
		mpqPointsSpentTotal = 0;
		mpqPlayerLevel = 1;
		mpqCurrentLevelExp = 0;
		mpqRequiredExp = 100;
		mpqTotalExp = 0;
		mpqPlayerTitle = 'Người nuôi mèo';
		mpqProgressPercent = 0;
		mpqStreakCount = 0;
		mpqStreakLongest = 0;
		mpqStreakTotalDays = 0;
		mpqUserVouchers = [];
		mpqFreshNonce = '';
	}

	function mpqHandleLogout(root, buttonEl) {
		if (mpqIsBusy) { return; }
		mpqIsBusy = true;
		if (buttonEl) { buttonEl.disabled = true; buttonEl.textContent = 'Đang đăng xuất...'; }

		if (mpqConfig.isPreview && typeof window.mpqPreviewAdapterLogout === 'function') {
			var resP = window.mpqPreviewAdapterLogout();
			mpqIsBusy = false;
			if (buttonEl) { buttonEl.disabled = false; buttonEl.textContent = '🚪 Đăng xuất tài khoản'; }
			mpqResetLocalGuestState();
			if (resP) { mpqApplyPayload(resP); }
			mpqRenderAll(root);
			mpqShowToast(root, 'Bạn đã đăng xuất tài khoản.');
			return;
		}

		mpqAjaxPost('mpq_game_logout', {})
			.then(function (resp) {
				mpqIsBusy = false;
				if (buttonEl) { buttonEl.disabled = false; buttonEl.textContent = '🚪 Đăng xuất tài khoản'; }
				if (!resp || !resp.success) {
					mpqShowToast(root, (resp && resp.data && resp.data.message) ? resp.data.message : 'Không thể đăng xuất, vui lòng thử lại.', true);
					return;
				}
				mpqResetLocalGuestState();
				mpqApplyPayload(resp.data);
				mpqRenderAll(root);
				mpqShowToast(root, resp.data.message || 'Bạn đã đăng xuất tài khoản.');
			})
			.catch(function () {
				mpqIsBusy = false;
				if (buttonEl) { buttonEl.disabled = false; buttonEl.textContent = '🚪 Đăng xuất tài khoản'; }
				mpqShowToast(root, 'Lỗi kết nối máy chủ, vui lòng thử lại.', true);
			});
	}

	function mpqBindEvents(root) {
		// Day / Night toggle pill (cycles Auto -> Dawn -> Day -> Sunset -> Night).
		var timeBtn = root.querySelector('[data-mpq-time-toggle]');
		if (timeBtn) {
			timeBtn.addEventListener('click', function () {
				var idx = mpqTimeCycle.indexOf(mpqTimeMode);
				mpqTimeMode = mpqTimeCycle[(idx + 1) % mpqTimeCycle.length];
				mpqApplyTimeOfDay(root);
				if (mpqTimeMode === 'auto') {
					mpqShowToast(root, 'Đã bật tự động đổi cảnh theo giờ thực! 🕒');
				} else {
					mpqShowToast(root, 'Đang xem thử cảnh: ' + mpqTimeMeta[mpqTimeMode].label + ' ' + mpqTimeMeta[mpqTimeMode].icon);
				}
			});
		}

		// Tab switching.
		root.querySelectorAll('[data-mpq-tab]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				mpqSwitchTab(root, btn.getAttribute('data-mpq-tab'));
			});
		});

		var gotoShopBtn = root.querySelector('[data-mpq-goto-shop]');
		if (gotoShopBtn) {
			gotoShopBtn.addEventListener('click', function () {
				mpqSwitchTab(root, 'shop');
			});
		}

		// Filter chips.
		root.querySelectorAll('[data-filter]').forEach(function (chip) {
			chip.addEventListener('click', function () {
				mpqActiveFilter = chip.getAttribute('data-filter') || 'all';
				root.querySelectorAll('[data-filter]').forEach(function (c) {
					c.classList.toggle('is-active', c === chip);
				});
				mpqRenderQuests(root);
			});
		});

		// Sound toggle.
		var soundBtn = root.querySelector('[data-mpq-sound-toggle]');
		var soundIcon = root.querySelector('[data-mpq-sound-icon]');
		if (soundBtn) {
			soundBtn.addEventListener('click', function () {
				mpqSoundEnabled = !mpqSoundEnabled;
				if (soundIcon) { soundIcon.textContent = mpqSoundEnabled ? '🔊' : '🔇'; }
				mpqShowToast(root, mpqSoundEnabled ? 'Đã bật âm thanh dễ thương!' : 'Đã tắt âm thanh.');
			});
		}

		// Direct petting of the chibi cat.
		var catEl = root.querySelector('[data-mpq-cat]');
		if (catEl) {
			var onPet = function () {
				mpqPlaySound('pet');
				mpqTriggerRoomAnimation(root, 'pet');
			};
			catEl.addEventListener('click', onPet);
			catEl.addEventListener('keydown', function (ev) {
				if (ev.key === 'Enter' || ev.key === ' ') { ev.preventDefault(); onPet(); }
			});
		}

		// Close level-up modal.
		var closeModalBtn = root.querySelector('[data-mpq-modal-close]');
		var modalBackdrop = root.querySelector('[data-mpq-levelup-modal]');
		if (closeModalBtn && modalBackdrop) {
			closeModalBtn.addEventListener('click', function () { modalBackdrop.hidden = true; });
			modalBackdrop.addEventListener('click', function (ev) {
				if (ev.target === modalBackdrop) { modalBackdrop.hidden = true; }
			});
		}

		// Delegated clicks for guide spotlight, voucher redeem & copy code.
		root.addEventListener('click', function (ev) {
			var guideBtn = ev.target.closest('[data-mpq-guide-btn]');
			if (guideBtn) {
				var qKey = guideBtn.getAttribute('data-mpq-guide-btn');
				mpqSpotlightQuest(root, qKey);
				return;
			}

			var redeemBtn = ev.target.closest('[data-mpq-redeem]');
			if (redeemBtn) {
				mpqHandleRedeemVoucher(root, redeemBtn.getAttribute('data-mpq-redeem'), redeemBtn);
				return;
			}

			var logoutBtn = ev.target.closest('[data-mpq-logout-btn]');
			if (logoutBtn) {
				mpqHandleLogout(root, logoutBtn);
				return;
			}

			var copyBtn = ev.target.closest('[data-mpq-copy]');
			if (copyBtn) {
				var code = copyBtn.getAttribute('data-mpq-copy');
				if (navigator.clipboard && navigator.clipboard.writeText) {
					navigator.clipboard.writeText(code).then(function () {
						mpqShowToast(root, 'Đã sao chép mã: ' + code + ' 🎉');
					}).catch(function () { mpqShowToast(root, 'Mã của bạn: ' + code); });
				} else {
					mpqShowToast(root, 'Mã của bạn: ' + code);
				}
			}
		});

		mpqSetupDraggableProps(root);
		mpqSetupClickProps(root);
	}

	function mpqBootInstance(root) {
		mpqApplyTimeOfDay(root);
		mpqUpdateClock(root);
		window.setInterval(function () { mpqUpdateClock(root); }, 30000);
		mpqBindEvents(root);

		if (mpqConfig.isPreview && typeof window.mpqPreviewAdapterBoot === 'function') {
			mpqApplyPayload(window.mpqPreviewAdapterBoot());
			mpqRenderAll(root);
			return;
		}

		mpqAjaxPost('mpq_bootstrap', {})
			.then(function (resp) {
				if (resp && resp.success && resp.data) {
					mpqApplyPayload(resp.data);
					mpqRenderAll(root);
					if (resp.data.streak_data && resp.data.streak_data.streak_updated) {
						mpqShowToast(root, '🔥 Điểm danh thành công! Chuỗi truy cập: ' + resp.data.streak_data.current_streak + ' ngày liên tiếp!');
					}
				}
			})
			.catch(function () {
				// Fail open as a guest: keep the login/register entry visible instead of
				// leaving the player panel and quests stuck in a permanent loading state.
				mpqIsLoggedIn = false;
				mpqLoginUrl = window.location.origin + '/wp-login.php?redirect_to=' + encodeURIComponent(window.location.href);
				mpqRenderAll(root);
				var questList = root.querySelector('[data-mpq-quest-list]');
				if (questList) { questList.innerHTML = '<div class="mpq-empty-box">Không thể kết nối máy chủ. Bạn vẫn có thể đăng nhập; vui lòng tải lại trang sau.</div>'; }
				mpqShowToast(root, 'Không thể kết nối máy chủ trò chơi. Đã hiển thị chế độ khách.', true);
			});
	}

	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('[data-mpq-app="true"]').forEach(function (root) {
			mpqBootInstance(root);
		});
	});
})();
