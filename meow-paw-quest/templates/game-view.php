<?php
/**
 * Chibi Interactive Game UI template for [meow_paw_quest].
 * Layout inspired by 1.jpg; Logo faithfully uses 2.jpg; Colors unified around #F67436.
 * Features interactive direct-in-room quest props + real-time Day/Night scene!
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$mpq_display_title = isset( $mpq_settings['game_title'] ) ? (string) $mpq_settings['game_title'] : 'Meow Paw Quest';
$mpq_cat_name      = isset( $mpq_settings['cat_name'] ) ? (string) $mpq_settings['cat_name'] : 'Bé Cam';
$mpq_logo_src      = isset( $mpq_logo_url ) ? (string) $mpq_logo_url : MPQ_PLUGIN_URL . 'assets/images/logo-cat.jpg';
?>
<div class="mpq-app-root" data-mpq-app="true" data-time-of-day="day">
	<div class="mpq-stage">

		<!-- Subtle decorative sparkles on backdrop matching 1.jpg -->
		<div class="mpq-backdrop-sparkles" aria-hidden="true">
			<span class="mpq-sparkle mpq-sp-1">✦</span>
			<span class="mpq-sparkle mpq-sp-2">✧</span>
			<span class="mpq-sparkle mpq-sp-3">✦</span>
			<span class="mpq-sparkle mpq-sp-4">✧</span>
		</div>

		<!-- Top Center Brand + Sparkle Clock Header (mirrors 1.jpg's 10:44am header) -->
		<header class="mpq-topbar">
			<div class="mpq-brand-pill">
				<span class="mpq-brand-logo-wrap">
					<img src="<?php echo esc_url( $mpq_logo_src ); ?>" alt="Logo <?php echo esc_attr( $mpq_display_title ); ?>" class="mpq-brand-logo">
				</span>
				<span class="mpq-brand-text"><?php echo esc_html( $mpq_display_title ); ?></span>
			</div>

			<div class="mpq-clock-wrap" aria-live="polite">
				<span class="mpq-clock-sparkle mpq-cs-left">✦</span>
				<span class="mpq-clock-text" data-mpq-clock>10:44am</span>
				<span class="mpq-clock-sparkle mpq-cs-right">✦</span>
			</div>

			<div class="mpq-topbar-actions">
				<button type="button" class="mpq-icon-pill" data-mpq-time-toggle aria-label="Đổi cảnh ngày/đêm" title="Tự động theo giờ thực — nhấn để xem thử cảnh ngày/đêm">
					<span data-mpq-time-icon>☀️</span>
					<span class="mpq-time-label" data-mpq-time-label>Ngày</span>
				</button>
				<button type="button" class="mpq-sound-btn" data-mpq-sound-toggle aria-label="Bật/tắt âm thanh" title="Bật/tắt âm thanh">
					<span data-mpq-sound-icon>🔊</span>
				</button>
			</div>
		</header>

		<!-- Two-column layout matching 1.jpg -->
		<div class="mpq-grid">

			<!-- LEFT COLUMN: Interactive Chibi Cat Room + Fish EXP Bar + Customer & Title Card -->
			<section class="mpq-left-col" aria-label="Phòng của bé mèo">
				<div class="mpq-room-card" data-mpq-room data-anim="idle" data-guide="">
					<!-- Reaction Toast / Instruction Bubble inside room -->
					<div class="mpq-cat-bubble" data-mpq-cat-bubble>Meow~ Chào bạn nha! 🧡</div>

					<!-- Mini interactive progress bar (shown while waving toy or brushing fur) -->
					<div class="mpq-action-meter" data-mpq-action-meter hidden>
						<span data-mpq-meter-text>Chải lông: 0/3</span>
						<div class="mpq-meter-track"><div class="mpq-meter-fill" data-mpq-meter-fill style="width:0%"></div></div>
					</div>

					<!-- Viewfinder overlay (shown briefly when clicking the corner camera) -->
					<div class="mpq-viewfinder" data-mpq-viewfinder hidden aria-hidden="true">
						<span class="mpq-vf-corner mpq-vf-tl"></span>
						<span class="mpq-vf-corner mpq-vf-tr"></span>
						<span class="mpq-vf-corner mpq-vf-bl"></span>
						<span class="mpq-vf-corner mpq-vf-br"></span>
						<span class="mpq-vf-rec" data-mpq-vf-text>REC ● 3</span>
					</div>

					<!-- Miniature Polaroid Snapshot popup after taking photo -->
					<div class="mpq-polaroid-pop" data-mpq-polaroid hidden>
						<div class="mpq-polaroid-frame">
							<div class="mpq-polaroid-photo">
								<img src="<?php echo esc_url( $mpq_logo_src ); ?>" alt="Ảnh bé mèo">
								<span class="mpq-polaroid-stars">✨🧡</span>
							</div>
							<span class="mpq-polaroid-caption" data-mpq-polaroid-caption><?php echo esc_html( $mpq_cat_name ); ?> ♥</span>
						</div>
					</div>

					<!-- Dynamic SVG Room Scene (Warm Orange Chibi Theme + Day/Night Lighting) -->
					<svg class="mpq-room-svg" viewBox="0 0 640 420" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Căn phòng chibi của bé mèo cam">
						<defs>
							<linearGradient id="mpqWallDay" x1="0" y1="0" x2="0" y2="1">
								<stop offset="0%" stop-color="#FFF5EC"/>
								<stop offset="100%" stop-color="#FFEAD8"/>
							</linearGradient>
							<linearGradient id="mpqFloorDay" x1="0" y1="0" x2="0" y2="1">
								<stop offset="0%" stop-color="#F7DFC7"/>
								<stop offset="100%" stop-color="#ECC7A4"/>
							</linearGradient>
							<linearGradient id="mpqSkyDay" x1="0" y1="0" x2="0" y2="1">
								<stop offset="0%" stop-color="#9CD7FF"/>
								<stop offset="100%" stop-color="#FFE9CE"/>
							</linearGradient>
							<linearGradient id="mpqSkyDawn" x1="0" y1="0" x2="0" y2="1">
								<stop offset="0%" stop-color="#FF9EB5"/>
								<stop offset="55%" stop-color="#FFD0A1"/>
								<stop offset="100%" stop-color="#FFF3D9"/>
							</linearGradient>
							<linearGradient id="mpqSkySunset" x1="0" y1="0" x2="0" y2="1">
								<stop offset="0%" stop-color="#C85549"/>
								<stop offset="52%" stop-color="#F67436"/>
								<stop offset="100%" stop-color="#FFD48A"/>
							</linearGradient>
							<linearGradient id="mpqSkyNight" x1="0" y1="0" x2="0" y2="1">
								<stop offset="0%" stop-color="#1E254D"/>
								<stop offset="65%" stop-color="#333B6E"/>
								<stop offset="100%" stop-color="#584D7E"/>
							</linearGradient>
							<linearGradient id="mpqRugGrad" x1="0" y1="0" x2="1" y2="1">
								<stop offset="0%" stop-color="#FFBC8F"/>
								<stop offset="100%" stop-color="#F67436"/>
							</linearGradient>
							<radialGradient id="mpqBulbGlow" cx="50%" cy="50%" r="50%">
								<stop offset="0%" stop-color="#FFD97D" stop-opacity="0.9"/>
								<stop offset="100%" stop-color="#F67436" stop-opacity="0"/>
							</radialGradient>
							<clipPath id="mpqWinClip">
								<rect x="0" y="0" width="120" height="126" rx="5"/>
							</clipPath>
						</defs>

						<!-- Room Walls & Perspective Corners -->
						<rect x="0" y="0" width="640" height="318" fill="url(#mpqWallDay)"/>
						<polygon points="0,0 44,22 44,318 0,342" fill="#FBE1CC"/>
						<polygon points="640,0 596,22 596,318 640,342" fill="#FBE1CC"/>
						<line x1="44" y1="22" x2="44" y2="318" stroke="#D9A782" stroke-width="2.5"/>
						<line x1="596" y1="22" x2="596" y2="318" stroke="#D9A782" stroke-width="2.5"/>
						<line x1="44" y1="22" x2="596" y2="22" stroke="#D9A782" stroke-width="2.5"/>

						<!-- Wooden Floor -->
						<polygon points="0,342 44,318 596,318 640,342 640,420 0,420" fill="url(#mpqFloorDay)"/>
						<line x1="0" y1="368" x2="640" y2="368" stroke="#DFB48E" stroke-width="1.5" opacity="0.7"/>
						<line x1="0" y1="395" x2="640" y2="395" stroke="#DFB48E" stroke-width="1.5" opacity="0.7"/>
						<rect x="44" y="308" width="552" height="12" fill="#F2CAA8" stroke="#D19A72" stroke-width="1.5"/>

						<!-- Soft Wall Shelf for Brush (right side above litter box) -->
						<g transform="translate(420, 212)">
							<rect x="0" y="0" width="84" height="10" rx="5" fill="#D08452" stroke="#6E3A1E" stroke-width="2"/>
							<path d="M12,10 L16,22 M72,10 L68,22" stroke="#8C4A27" stroke-width="3" stroke-linecap="round"/>
						</g>

						<!-- Cute Toy Rack Shelf (left wall below window for Cat Wand & Cat Stick) -->
						<g transform="translate(26, 286)">
							<rect x="0" y="0" width="122" height="9" rx="4.5" fill="#D08452" stroke="#6E3A1E" stroke-width="2"/>
						</g>

						<!-- Cute Window with Dynamic Day / Dawn / Sunset / Night Sky -->
						<g class="mpq-window" transform="translate(68, 86)">
							<rect x="-8" y="-8" width="136" height="142" rx="10" fill="#B86B3E" stroke="#6E3A1E" stroke-width="3"/>
							<g clip-path="url(#mpqWinClip)">
								<!-- Sky layers switched cleanly via CSS [data-time-of-day] -->
								<rect class="mpq-sky mpq-sky-dawn" x="0" y="0" width="120" height="126" fill="url(#mpqSkyDawn)"/>
								<rect class="mpq-sky mpq-sky-day" x="0" y="0" width="120" height="126" fill="url(#mpqSkyDay)"/>
								<rect class="mpq-sky mpq-sky-sunset" x="0" y="0" width="120" height="126" fill="url(#mpqSkySunset)"/>
								<rect class="mpq-sky mpq-sky-night" x="0" y="0" width="120" height="126" fill="url(#mpqSkyNight)"/>

								<!-- Sun (visible Dawn / Day / Sunset) -->
								<g class="mpq-win-sun">
									<circle cx="90" cy="30" r="17" fill="#FFD166"/>
									<circle cx="90" cy="30" r="24" fill="#FFD166" opacity="0.28"/>
								</g>

								<!-- Crescent Moon & Twinkling Stars (visible Night) -->
								<g class="mpq-win-moon">
									<path d="M88,16 A16,16 0 1,0 104,36 A12,12 0 1,1 88,16 Z" fill="#FFF3B0"/>
									<circle class="mpq-star-twinkle" cx="24" cy="22" r="2.2" fill="#FFFFFF"/>
									<circle class="mpq-star-twinkle" cx="48" cy="16" r="1.7" fill="#FFF3B0"/>
									<circle class="mpq-star-twinkle" cx="34" cy="46" r="1.5" fill="#FFFFFF"/>
									<circle class="mpq-star-twinkle" cx="62" cy="38" r="2" fill="#FFE599"/>
									<circle class="mpq-star-twinkle" cx="106" cy="54" r="1.6" fill="#FFFFFF"/>
								</g>

								<!-- Drifting Clouds -->
								<g class="mpq-cloud-drift">
									<ellipse cx="30" cy="36" rx="18" ry="10" fill="#FFFFFF" opacity="0.9"/>
									<ellipse cx="44" cy="32" rx="12" ry="8" fill="#FFFFFF" opacity="0.9"/>
									<ellipse cx="18" cy="38" rx="10" ry="6" fill="#FFFFFF" opacity="0.9"/>
								</g>

								<!-- Hills -->
								<path class="mpq-hill-far" d="M-10,100 Q32,70 74,94 Q104,76 132,98 L132,136 L-10,136 Z" fill="#F7B385"/>
								<path class="mpq-hill-near" d="M-10,112 Q38,90 86,108 Q112,98 132,111 L132,136 L-10,136 Z" fill="#E88B55"/>
								<circle cx="24" cy="111" r="2.8" fill="#FFF3C4"/>
								<circle cx="62" cy="108" r="2.3" fill="#FFFFFF"/>
								<circle cx="98" cy="113" r="2.8" fill="#FFF3C4"/>
							</g>
							<!-- Window panes cross -->
							<rect x="57" y="0" width="6" height="126" fill="#B86B3E"/>
							<rect x="0" y="60" width="120" height="6" fill="#B86B3E"/>
							<rect x="-12" y="128" width="144" height="10" rx="4" fill="#CE7E4F" stroke="#6E3A1E" stroke-width="2.5"/>
						</g>

						<!-- Cozy Cat Poster on back wall -->
						<g transform="translate(262, 82)">
							<rect x="0" y="0" width="76" height="86" rx="10" fill="#FFFDFB" stroke="#E3A67B" stroke-width="3"/>
							<circle cx="38" cy="38" r="14" fill="#F67436" opacity="0.2"/>
							<circle cx="38" cy="42" r="7.5" fill="#F67436"/>
							<circle cx="27" cy="29" r="3.8" fill="#F67436"/>
							<circle cx="35" cy="24" r="3.8" fill="#F67436"/>
							<circle cx="43" cy="24" r="3.8" fill="#F67436"/>
							<circle cx="50" cy="29" r="3.8" fill="#F67436"/>
							<text x="38" y="72" text-anchor="middle" font-size="11" font-weight="800" fill="#8C4A27" font-family="system-ui,sans-serif">PAW CLUB</text>
						</g>

						<!-- Hanging Golden Cat Bell Charm (shifted slightly left so corner camera is completely clear!) -->
						<g class="mpq-bell-charm" transform="translate(466, 56)">
							<line x1="0" y1="-34" x2="0" y2="2" stroke="#D17A42" stroke-width="2.5"/>
							<path d="M-4,4 C-20,2 -22,18 -7,13" fill="none" stroke="#F67436" stroke-width="4.5" stroke-linecap="round"/>
							<path d="M4,4 C20,2 22,18 7,13" fill="none" stroke="#F67436" stroke-width="4.5" stroke-linecap="round"/>
							<circle cx="0" cy="22" r="19" fill="#FFD166" stroke="#6E3A1E" stroke-width="3"/>
							<path d="M-16,18 Q0,28 16,18" fill="none" stroke="#E09A24" stroke-width="2"/>
							<circle cx="0" cy="25" r="4.5" fill="#6E3A1E"/>
							<line x1="0" y1="29" x2="0" y2="39" stroke="#6E3A1E" stroke-width="2.8" stroke-linecap="round"/>
							<path d="M10,10 Q15,15 12,20" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" opacity="0.75"/>
						</g>

						<!-- Litter Box (drop target for scoop + auto sand pouring target!) -->
						<g class="mpq-prop-litter" data-mpq-litter-box transform="translate(466, 300)">
							<ellipse cx="44" cy="46" rx="44" ry="10" fill="#C98D64" opacity="0.42"/>
							<path d="M4,16 L84,16 L78,44 L10,44 Z" fill="#FFD9BE" stroke="#6E3A1E" stroke-width="2.8" stroke-linejoin="round"/>
							<ellipse cx="44" cy="16" rx="40" ry="10" fill="#F7C59F" stroke="#6E3A1E" stroke-width="2.8"/>
							<ellipse class="mpq-litter-sand" cx="44" cy="16" rx="31" ry="6.2" fill="#F6E6D0"/>
							<!-- Messy cat waste marks (hidden once clean_waste quest is completed!) -->
							<g class="mpq-litter-waste" data-mpq-waste>
								<ellipse cx="32" cy="16" rx="6" ry="3.8" fill="#8C532E" stroke="#5A2E1B" stroke-width="1.5"/>
								<ellipse cx="52" cy="17.5" rx="5" ry="3.2" fill="#7A4625" stroke="#5A2E1B" stroke-width="1.5"/>
								<ellipse cx="44" cy="14" rx="4" ry="2.8" fill="#9E6239" stroke="#5A2E1B" stroke-width="1.4"/>
								<text x="64" y="6" font-size="11" fill="#8C532E" opacity="0.85">∿</text>
							</g>
							<!-- Fresh sparkling sand overlay (shown after sand quest) -->
							<g class="mpq-litter-sparkles" data-mpq-sand-sparkles opacity="0">
								<text x="20" y="6" font-size="12">✨</text>
								<text x="58" y="4" font-size="12">✨</text>
							</g>
						</g>

						<!-- Falling sand stream animation (triggered automatically when sand bucket is clicked!) -->
						<g class="mpq-sand-pour-fx" data-mpq-sand-pour opacity="0">
							<path d="M446,294 Q478,288 504,314" fill="none" stroke="#FFE1A6" stroke-width="7" stroke-linecap="round" stroke-dasharray="6 5"/>
							<circle cx="486" cy="306" r="3" fill="#FFF3C4"/>
							<circle cx="498" cy="312" r="3.5" fill="#FFD98C"/>
							<circle cx="510" cy="316" r="3" fill="#FFF3C4"/>
						</g>

						<!-- Cozy Round Orange-Peach Rug -->
						<g transform="translate(310, 358)">
							<ellipse cx="0" cy="0" rx="146" ry="36" fill="url(#mpqRugGrad)" stroke="#C85722" stroke-width="3"/>
							<ellipse cx="0" cy="0" rx="118" ry="26" fill="none" stroke="#FFE6D4" stroke-width="2.5" stroke-dasharray="10 7"/>
							<ellipse cx="0" cy="0" rx="86" ry="17" fill="#FFD4B4" opacity="0.5"/>
						</g>

						<!-- Cute Cat Food Bowl displaying LIVE Paw Points (Drop target for Food Tray!) -->
						<g class="mpq-food-bowl" data-mpq-bowl transform="translate(198, 336)">
							<ellipse cx="0" cy="28" rx="42" ry="9" fill="#C98D64" opacity="0.4"/>
							<g class="mpq-kibble" data-mpq-bowl-kibble>
								<ellipse cx="0" cy="0" rx="26" ry="9" fill="#B56537" stroke="#5A2E1B" stroke-width="2"/>
								<circle cx="-10" cy="-2" r="3.8" fill="#8C4820"/>
								<circle cx="0" cy="-3.5" r="4.2" fill="#C97744"/>
								<circle cx="10" cy="-1" r="3.8" fill="#8C4820"/>
								<circle cx="-4" cy="2" r="3.3" fill="#D98B52"/>
								<circle cx="7" cy="2" r="3.3" fill="#8C4820"/>
							</g>
							<path d="M-34,4 L34,4 L40,24 C40,31 -40,31 -40,24 Z" fill="#F67436" stroke="#5A2E1B" stroke-width="3" stroke-linejoin="round"/>
							<path d="M-30,8 L30,8 L34,21 C14,25 -14,25 -34,21 Z" fill="#FF8C52" opacity="0.6"/>
							<text x="0" y="21" text-anchor="middle" font-size="15" font-weight="900" fill="#FFFFFF" stroke="#5A2E1B" stroke-width="3.5" paint-order="stroke fill" font-family="system-ui,sans-serif" data-mpq-bowl-points>0</text>
						</g>

						<!-- Cute Cat Food Bowl Drop Ring Hint -->
						<ellipse class="mpq-drop-ring mpq-drop-bowl" cx="198" cy="348" rx="50" ry="26" fill="none" stroke="#F67436" stroke-width="3" stroke-dasharray="7 5" opacity="0"/>

						<!-- Cute Litter Box Drop Ring Hint -->
						<ellipse class="mpq-drop-ring mpq-drop-litter" cx="510" cy="322" rx="54" ry="30" fill="none" stroke="#F67436" stroke-width="3" stroke-dasharray="7 5" opacity="0"/>

						<!-- ADORABLE CHIBI ORANGE CAT (inspired directly by 2.jpg logo!) -->
						<g class="mpq-chibi-cat" data-mpq-cat transform="translate(316, 260)" role="button" tabindex="0" aria-label="Vuốt ve bé mèo">
							<ellipse cx="0" cy="96" rx="56" ry="13" fill="#B6501D" opacity="0.28"/>

							<!-- Wagging Fluffy Tail -->
							<g class="mpq-cat-tail">
								<path d="M48,60 C82,58 98,30 88,8 C83,-3 72,3 74,15 C76,29 66,44 45,45" fill="#F67436" stroke="#5A2E1B" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
								<path d="M84,12 C82,6 76,7 77,15" fill="none" stroke="#FFF8F2" stroke-width="5" stroke-linecap="round"/>
							</g>

							<!-- Cute Chibi Body & Orange Shoulders matching 2.jpg -->
							<g class="mpq-cat-body">
								<path d="M-50,86 C-56,42 -36,12 0,12 C36,12 56,42 50,86 Z" fill="#FFFDFB" stroke="#5A2E1B" stroke-width="4.5" stroke-linejoin="round"/>
								<path d="M-49,84 C-52,50 -39,24 -17,17 C-24,42 -26,64 -18,84 Z" fill="#F67436"/>
								<path d="M49,84 C52,50 39,24 17,17 C24,42 26,64 18,84 Z" fill="#F67436"/>
								<ellipse cx="-24" cy="90" rx="16" ry="10" fill="#FFFDFB" stroke="#5A2E1B" stroke-width="4"/>
								<ellipse cx="24" cy="90" rx="16" ry="10" fill="#FFFDFB" stroke="#5A2E1B" stroke-width="4"/>
								<path d="M-32,18 Q0,28 32,18" fill="none" stroke="#E0522A" stroke-width="6" stroke-linecap="round"/>
								<circle cx="0" cy="26" r="7" fill="#FFD166" stroke="#5A2E1B" stroke-width="2.5"/>
								<circle cx="0" cy="27" r="2" fill="#5A2E1B"/>

								<!-- Cute Chibi Head matching 2.jpg -->
								<g class="mpq-cat-head" data-mpq-cat-head transform="translate(0, -34)">
									<path d="M-56,-14 C-64,-52 -58,-80 -44,-82 C-32,-83 -14,-62 -8,-48" fill="#F67436" stroke="#5A2E1B" stroke-width="4.5" stroke-linejoin="round"/>
									<path d="M-48,-24 C-52,-48 -48,-66 -41,-67 C-34,-68 -24,-55 -19,-44 Z" fill="#FFD5C2"/>
									<path d="M56,-14 C64,-52 58,-80 44,-82 C32,-83 14,-62 8,-48" fill="#F67436" stroke="#5A2E1B" stroke-width="4.5" stroke-linejoin="round"/>
									<path d="M48,-24 C52,-48 48,-66 41,-67 C34,-68 24,-55 19,-44 Z" fill="#FFD5C2"/>
									<path d="M-66,0 C-66,-42 -36,-62 0,-62 C36,-62 66,-42 66,0 C66,34 38,52 0,52 C-38,52 -66,34 -66,0 Z" fill="#FFFDFB" stroke="#5A2E1B" stroke-width="4.5"/>
									<path d="M-63,-8 C-60,-42 -32,-60 0,-60 C32,-60 60,-42 63,-8 C46,-6 24,-15 0,-42 C-24,-15 -46,-6 -63,-8 Z" fill="#F67436"/>
									<ellipse cx="-38" cy="18" rx="11" ry="6.5" fill="#FF9C7A" opacity="0.55"/>
									<ellipse cx="38" cy="18" rx="11" ry="6.5" fill="#FF9C7A" opacity="0.55"/>
									<path d="M-36,8 C-30,-8 -14,-8 -10,8" fill="none" stroke="#5A2E1B" stroke-width="5" stroke-linecap="round"/>
									<path d="M10,8 C14,-8 30,-8 36,8" fill="none" stroke="#5A2E1B" stroke-width="5" stroke-linecap="round"/>
									<path d="M-7,15 C-7,10 7,10 7,15 C7,19 2,23 0,23 C-2,23 -7,19 -7,15 Z" fill="#F67436" stroke="#5A2E1B" stroke-width="1.5"/>
									<path d="M-16,26 C-12,36 -2,36 0,25 C2,36 12,36 16,26" fill="none" stroke="#5A2E1B" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
									<g stroke="#F67436" stroke-width="4" stroke-linecap="round">
										<line x1="-82" y1="8" x2="-48" y2="11"/>
										<line x1="-84" y1="20" x2="-49" y2="18"/>
										<line x1="-79" y1="32" x2="-48" y2="25"/>
										<line x1="82" y1="8" x2="48" y2="11"/>
										<line x1="84" y1="20" x2="49" y2="18"/>
										<line x1="79" y1="32" x2="48" y2="25"/>
									</g>
								</g>
							</g>
						</g>

						<!-- Cute Drop Ring Hint around Cat (for Toys & Brush) -->
						<circle class="mpq-drop-ring mpq-drop-cat" cx="316" cy="252" r="88" fill="none" stroke="#F67436" stroke-width="3" stroke-dasharray="9 6" opacity="0"/>

						<!-- Ambient Time-of-Day Tint Layer (Dawn / Sunset / Night) -->
						<rect class="mpq-room-tint" x="0" y="0" width="640" height="420" pointer-events="none"/>

						<!-- Sunlight Beam (Day / Dawn / Sunset) -->
						<polygon class="mpq-sun-beam" points="68,86 188,86 385,390 140,390" fill="#FFE6B3" pointer-events="none"/>

						<!-- Glowing Fairy String Lights ABOVE ambient tint so they warmly shine at Night! -->
						<path d="M44,30 Q188,60 320,36 Q452,60 596,30" fill="none" stroke="#B67A54" stroke-width="2"/>
						<g class="mpq-fairy-lights">
							<circle class="mpq-bulb-halo" cx="88" cy="41" r="16" fill="url(#mpqBulbGlow)"/>
							<circle class="mpq-bulb-halo" cx="144" cy="48" r="16" fill="url(#mpqBulbGlow)"/>
							<circle class="mpq-bulb-halo" cx="204" cy="49" r="16" fill="url(#mpqBulbGlow)"/>
							<circle class="mpq-bulb-halo" cx="264" cy="43" r="16" fill="url(#mpqBulbGlow)"/>
							<circle class="mpq-bulb-halo" cx="320" cy="37" r="16" fill="url(#mpqBulbGlow)"/>
							<circle class="mpq-bulb-halo" cx="376" cy="43" r="16" fill="url(#mpqBulbGlow)"/>
							<circle class="mpq-bulb-halo" cx="436" cy="49" r="16" fill="url(#mpqBulbGlow)"/>
							<circle class="mpq-bulb-halo" cx="496" cy="48" r="16" fill="url(#mpqBulbGlow)"/>
							<circle class="mpq-bulb-halo" cx="552" cy="41" r="16" fill="url(#mpqBulbGlow)"/>
							<circle cx="88" cy="41" r="5.5" fill="#FFD166"/>
							<circle cx="144" cy="48" r="5.5" fill="#F67436"/>
							<circle cx="204" cy="49" r="5.5" fill="#FF9F68"/>
							<circle cx="264" cy="43" r="5.5" fill="#FFE08A"/>
							<circle cx="320" cy="37" r="5.5" fill="#F67436"/>
							<circle cx="376" cy="43" r="5.5" fill="#FFE08A"/>
							<circle cx="436" cy="49" r="5.5" fill="#FF9F68"/>
							<circle cx="496" cy="48" r="5.5" fill="#F67436"/>
							<circle cx="552" cy="41" r="5.5" fill="#FFD166"/>
						</g>

						<!-- Floating Action Effects Layer -->
						<g class="mpq-fx-layer" data-mpq-fx></g>
					</svg>

					<!-- INTERACTIVE ROOM PROPS OVERLAY (drag-and-drop & click props matching all 6 quests!) -->
					<div class="mpq-props-layer" data-mpq-props>

						<!-- 1. KHAY THỨC ĂN (drag onto bowl/cat -> feed_cat) -->
						<button type="button" class="mpq-prop-btn mpq-prop-food-tray" data-prop="food_tray" data-quest-key="feed_cat" data-mode="drag" aria-label="Kéo khay thức ăn cho mèo">
							<svg viewBox="0 0 64 52" aria-hidden="true">
								<rect x="4" y="18" width="56" height="28" rx="9" fill="#FFF3E4" stroke="#5A2E1B" stroke-width="3"/>
								<rect x="9" y="23" width="46" height="18" rx="6" fill="#FFD1A8"/>
								<circle cx="20" cy="32" r="5" fill="#A9582B"/>
								<circle cx="29" cy="29" r="5" fill="#C9733E"/>
								<circle cx="37" cy="34" r="5" fill="#A9582B"/>
								<circle cx="45" cy="30" r="5" fill="#D98B52"/>
								<path d="M24,14 C28,6 40,6 44,14 C38,18 28,18 24,14 Z" fill="#F67436" stroke="#5A2E1B" stroke-width="2"/>
								<path d="M44,14 L52,9 L51,19 Z" fill="#F67436" stroke="#5A2E1B" stroke-width="2" stroke-linejoin="round"/>
							</svg>
							<span class="mpq-prop-tag">Kéo đồ ăn</span>
						</button>

						<!-- 2a. CAT WAND (drag & wave near cat -> play_cat) -->
						<button type="button" class="mpq-prop-btn mpq-prop-cat-wand" data-prop="cat_wand" data-quest-key="play_cat" data-mode="drag" aria-label="Cần câu mèo - kéo lại chơi với mèo">
							<svg viewBox="0 0 56 56" aria-hidden="true">
								<line x1="8" y1="48" x2="42" y2="12" stroke="#8C4A27" stroke-width="5" stroke-linecap="round"/>
								<path d="M42,12 Q52,22 44,34" fill="none" stroke="#5A2E1B" stroke-width="2"/>
								<path d="M44,32 C34,30 31,42 42,46 C50,41 51,33 44,32 Z" fill="#F67436" stroke="#5A2E1B" stroke-width="2"/>
								<circle cx="43" cy="30" r="4" fill="#FFD166" stroke="#5A2E1B" stroke-width="1.8"/>
							</svg>
							<span class="mpq-prop-tag">Cat Wand</span>
						</button>

						<!-- 2b. CAT STICK (drag & wave near cat -> play_cat) -->
						<button type="button" class="mpq-prop-btn mpq-prop-cat-stick" data-prop="cat_stick" data-quest-key="play_cat" data-mode="drag" aria-label="Que đồ chơi mèo - kéo lại chơi với mèo">
							<svg viewBox="0 0 56 56" aria-hidden="true">
								<line x1="12" y1="48" x2="36" y2="14" stroke="#F67436" stroke-width="6" stroke-linecap="round"/>
								<circle cx="38" cy="14" r="9" fill="#FFE08A" stroke="#5A2E1B" stroke-width="2"/>
								<path d="M35,10 C32,2 44,2 42,10" fill="#FF9270" stroke="#5A2E1B" stroke-width="1.8"/>
								<circle cx="38" cy="14" r="3" fill="#F67436"/>
							</svg>
							<span class="mpq-prop-tag">Cat Stick</span>
						</button>

						<!-- 3. XÔ CÁT (click to auto-pour sand -> change_sand) -->
						<button type="button" class="mpq-prop-btn mpq-prop-sand-bucket" data-prop="sand_bucket" data-quest-key="change_sand" data-mode="click" aria-label="Bấm vào xô cát để tự động thay cát cho mèo">
							<svg viewBox="0 0 56 56" aria-hidden="true">
								<path d="M12,18 C12,6 44,6 44,18" fill="none" stroke="#5A2E1B" stroke-width="3" stroke-linecap="round"/>
								<path d="M10,20 L46,20 L41,50 L15,50 Z" fill="#F67436" stroke="#5A2E1B" stroke-width="2.8" stroke-linejoin="round"/>
								<ellipse cx="28" cy="20" rx="18" ry="5.5" fill="#FFE6B5" stroke="#5A2E1B" stroke-width="2.5"/>
								<text x="28" y="40" text-anchor="middle" font-size="11" font-weight="900" fill="#FFFFFF" font-family="system-ui,sans-serif">CÁT</text>
							</svg>
							<span class="mpq-prop-tag">Bấm thay cát</span>
						</button>

						<!-- 4. CÂY LƯỢC (drag onto cat & brush back-and-forth -> brush_fur) -->
						<button type="button" class="mpq-prop-btn mpq-prop-brush" data-prop="brush" data-quest-key="brush_fur" data-mode="drag" aria-label="Cây lược - kéo lên người mèo để chải lông">
							<svg viewBox="0 0 60 44" aria-hidden="true">
								<rect x="6" y="14" width="32" height="15" rx="7" fill="#FF985F" stroke="#5A2E1B" stroke-width="2.6"/>
								<rect x="34" y="18" width="20" height="8" rx="4" fill="#F67436" stroke="#5A2E1B" stroke-width="2.5"/>
								<line x1="12" y1="29" x2="12" y2="38" stroke="#5A2E1B" stroke-width="2.5" stroke-linecap="round"/>
								<line x1="18" y1="29" x2="18" y2="39" stroke="#5A2E1B" stroke-width="2.5" stroke-linecap="round"/>
								<line x1="24" y1="29" x2="24" y2="39" stroke="#5A2E1B" stroke-width="2.5" stroke-linecap="round"/>
								<line x1="30" y1="29" x2="30" y2="38" stroke="#5A2E1B" stroke-width="2.5" stroke-linecap="round"/>
							</svg>
							<span class="mpq-prop-tag">Kéo chải lông</span>
						</button>

						<!-- 5. CAMERA (corner of room frame - click to snap photo -> take_photo) -->
						<button type="button" class="mpq-prop-btn mpq-prop-camera" data-prop="camera" data-quest-key="take_photo" data-mode="click" aria-label="Bấm vào camera góc nhà để chụp ảnh cho mèo">
							<svg viewBox="0 0 60 48" aria-hidden="true">
								<rect x="20" y="6" width="16" height="8" rx="3" fill="#FFD166" stroke="#5A2E1B" stroke-width="2.4"/>
								<rect x="5" y="12" width="50" height="30" rx="8" fill="#FFF8F2" stroke="#5A2E1B" stroke-width="2.8"/>
								<circle cx="30" cy="27" r="10" fill="#F67436" stroke="#5A2E1B" stroke-width="2.6"/>
								<circle cx="30" cy="27" r="5" fill="#5A2E1B"/>
								<circle cx="32" cy="25" r="2" fill="#FFFFFF"/>
								<circle cx="46" cy="19" r="3" fill="#FFD166"/>
							</svg>
							<span class="mpq-prop-tag">Chụp ảnh</span>
						</button>

						<!-- 6. XẺNG HỐT CHẤT THẢI (beside litter box - drag onto litter box -> clean_waste) -->
						<button type="button" class="mpq-prop-btn mpq-prop-scoop" data-prop="litter_scoop" data-quest-key="clean_waste" data-mode="drag" aria-label="Dụng cụ hốt chất thải - kéo vào khay cát để dọn">
							<svg viewBox="0 0 56 56" aria-hidden="true">
								<line x1="12" y1="48" x2="29" y2="28" stroke="#DE5A1E" stroke-width="6" stroke-linecap="round"/>
								<path d="M22,22 L40,8 L50,18 L34,32 Z" fill="#FFE0C2" stroke="#5A2E1B" stroke-width="2.6" stroke-linejoin="round"/>
								<line x1="30" y1="20" x2="38" y2="26" stroke="#5A2E1B" stroke-width="2"/>
								<line x1="35" y1="15" x2="43" y2="21" stroke="#5A2E1B" stroke-width="2"/>
							</svg>
							<span class="mpq-prop-tag">Kéo dọn phân</span>
						</button>

					</div>

					<!-- Camera flash overlay for "Chụp ảnh cho mèo" -->
					<div class="mpq-camera-flash" data-mpq-flash aria-hidden="true"></div>
				</div>

				<!-- Cute Fish-Shaped EXP / Level Progress Bar (DIRECTLY inspired by 1.jpg!) -->
				<div class="mpq-fish-exp-wrap">
					<div class="mpq-fish-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" data-mpq-exp-progressbar>
						<svg class="mpq-fish-tail-svg" viewBox="0 0 42 40" aria-hidden="true">
							<path d="M40,20 C24,20 12,10 2,2 C6,13 6,27 2,38 C12,30 24,20 40,20 Z" fill="#F67436" stroke="#FFFFFF" stroke-width="2.5" stroke-linejoin="round"/>
						</svg>
						<div class="mpq-fish-track">
							<div class="mpq-fish-fill" data-mpq-exp-fill style="width:0%"></div>
							<span class="mpq-fish-label" data-mpq-exp-label>Cấp 1 — 0/100 EXP</span>
						</div>
						<div class="mpq-fish-head" aria-hidden="true">
							<span class="mpq-fish-eye"></span>
						</div>
					</div>
					<div class="mpq-active-title-pill">
						<span class="mpq-crown-ico">👑</span>
						<span data-mpq-title-label>Danh hiệu: Người nuôi mèo</span>
					</div>
				</div>

				<!-- Customer Info, Streak & 3 Progressive Titles Card -->
				<div class="mpq-profile-card">
					<div class="mpq-profile-row">
						<div class="mpq-avatar-wrap">
							<img src="<?php echo esc_url( $mpq_logo_src ); ?>" alt="Khách hàng" class="mpq-avatar" data-mpq-avatar>
							<span class="mpq-level-chip" data-mpq-level-badge>Lv.1</span>
						</div>
						<div class="mpq-customer-meta">
							<div class="mpq-name-title-row">
								<strong class="mpq-customer-name" data-mpq-customer-name>Đang tải...</strong>
								<span class="mpq-name-title-badge" data-mpq-inline-title hidden>👑 Người nuôi mèo</span>
							</div>
							<span class="mpq-customer-sub" data-mpq-customer-email>Kết nối tài khoản cửa hàng</span>
						</div>
						<div class="mpq-streak-box" title="Số ngày liên tiếp bạn truy cập cửa hàng">
							<span class="mpq-streak-fire">🔥</span>
							<div>
								<strong data-mpq-streak-days>0 ngày</strong>
								<small data-mpq-streak-best>Kỷ lục: 0</small>
							</div>
						</div>
					</div>

					<!-- Logged-in Account Action (shown ONLY when logged in) -->
					<div class="mpq-account-actions" data-mpq-account-actions hidden>
						<span class="mpq-account-status">🟢 Tài khoản đang hoạt động</span>
						<button type="button" class="mpq-btn-pill mpq-logout-btn" data-mpq-logout-btn>🚪 Đăng xuất tài khoản</button>
					</div>

					<!-- Guest Login Banner (shown only when logged out) -->
					<div class="mpq-guest-banner" data-mpq-guest-banner hidden>
						<span>Chưa có phiên tài khoản để lưu điểm <strong>Paw Points</strong>, chuỗi ngày <strong>Streak</strong> và đổi mã giảm giá!</span>
						<a href="#" class="mpq-btn-pill mpq-btn-primary" data-mpq-login-link>Đăng nhập / Đăng ký</a>
					</div>

					<!-- 3 Title Progression Tiers (low -> high) -->
					<div class="mpq-title-ladder" data-mpq-title-ladder aria-label="Tiến độ danh hiệu">
						<div class="mpq-tier-pill is-unlocked" data-tier-level="1">
							<span>1</span> Người nuôi mèo <em>(100 EXP)</em>
						</div>
						<div class="mpq-tier-pill" data-tier-level="2">
							<span>2</span> Con siêu sen <em>(200 EXP)</em>
						</div>
						<div class="mpq-tier-pill" data-tier-level="3">
							<span>3</span> Hoàng thượng yêu con sen <em>(300 EXP)</em>
						</div>
					</div>
				</div>
			</section>

			<!-- RIGHT COLUMN: Glass Panel matching 1.jpg (Stats Bar + Tabs + Quests / Voucher Shop / My Codes) -->
			<section class="mpq-right-panel" aria-label="Bảng nhiệm vụ và đổi thưởng">

				<!-- Top Stat Pills (mirrors 1.jpg: Currency / XP / Steps) -->
				<div class="mpq-stats-pillbar">
					<span class="mpq-stat-pill">
						<span class="mpq-stat-ico">🐾</span>
						<span>Paw Points: <strong data-mpq-stat-points>0</strong></span>
					</span>
					<span class="mpq-stat-pill">
						<span class="mpq-stat-ico">⭐</span>
						<span>Tổng EXP: <strong data-mpq-stat-exp>0</strong></span>
					</span>
					<span class="mpq-stat-pill">
						<span class="mpq-stat-ico">🔥</span>
						<span>Streak: <strong data-mpq-stat-streak>0</strong> ngày</span>
					</span>
				</div>

				<!-- Main Navigation Tabs -->
				<div class="mpq-tab-bar" role="tablist">
					<button type="button" class="mpq-tab-btn is-active" role="tab" aria-selected="true" data-mpq-tab="quests">
						Nhiệm vụ <span class="mpq-tab-count" data-mpq-quest-count>0/6</span>
					</button>
					<button type="button" class="mpq-tab-btn" role="tab" aria-selected="false" data-mpq-tab="shop">
						Cửa hàng Voucher <span class="mpq-tab-count">3</span>
					</button>
					<button type="button" class="mpq-tab-btn" role="tab" aria-selected="false" data-mpq-tab="wallet">
						Mã của tôi <span class="mpq-tab-count" data-mpq-voucher-count>0</span>
					</button>
				</div>

				<!-- Panel 1: 6 Interactive Daily Quests -->
				<div class="mpq-tab-panel is-active" data-mpq-panel="quests">
					<div class="mpq-howto-banner">
						🎮 <strong>Cách chơi:</strong> Kéo thả hoặc bấm trực tiếp các vật phẩm trong phòng mèo để hoàn thành nhiệm vụ!
					</div>

					<!-- Filter Tags matching 1.jpg (#all, #ăn-uống, ...) -->
					<div class="mpq-filter-row" data-mpq-filters>
						<button type="button" class="mpq-filter-chip is-active" data-filter="all">Tất cả</button>
						<button type="button" class="mpq-filter-chip" data-filter="ăn-uống">#ăn-uống</button>
						<button type="button" class="mpq-filter-chip" data-filter="vui-chơi">#vui-chơi</button>
						<button type="button" class="mpq-filter-chip" data-filter="vệ-sinh">#vệ-sinh</button>
						<button type="button" class="mpq-filter-chip" data-filter="chăm-sóc">#chăm-sóc</button>
						<button type="button" class="mpq-filter-chip" data-filter="kỷ-niệm">#kỷ-niệm</button>
					</div>

					<div class="mpq-quest-list" data-mpq-quest-list>
						<div class="mpq-loading-box">Đang gọi bé mèo và tải nhiệm vụ hôm nay... 🐾</div>
					</div>
				</div>

				<!-- Panel 2: Voucher Store (15%, 20%, 30%) -->
				<div class="mpq-tab-panel" data-mpq-panel="shop" hidden>
					<div class="mpq-panel-intro">
						<strong>Đổi điểm Paw Points lấy mã giảm giá</strong>
						<span>Mỗi mã sau khi đổi sẽ được lưu an toàn trong MySQL và tự tạo mã giảm giá dùng ngay tại giỏ hàng.</span>
					</div>
					<div class="mpq-voucher-grid" data-mpq-voucher-shop>
						<div class="mpq-loading-box">Đang tải cửa hàng voucher...</div>
					</div>
				</div>

				<!-- Panel 3: Redeemed Customer Vouchers ("Mã của tôi") -->
				<div class="mpq-tab-panel" data-mpq-panel="wallet" hidden>
					<div class="mpq-panel-intro">
						<strong>Kho mã giảm giá của bạn</strong>
						<span>Nhấn sao chép để dán mã giảm giá khi thanh toán đơn hàng.</span>
					</div>
					<div class="mpq-wallet-list" data-mpq-wallet-list>
						<div class="mpq-empty-box">Bạn chưa đổi voucher nào. Hãy tương tác với bé mèo để tích Paw Points nha! 🐾</div>
					</div>
				</div>

				<!-- Bottom Summary Strip inside Right Panel -->
				<div class="mpq-panel-footer">
					<div class="mpq-daily-summary">
						<span class="mpq-summary-badge" data-mpq-daily-progress>Hôm nay: 0/6 nhiệm vụ</span>
						<span class="mpq-summary-tip">Tối đa +55 EXP &amp; +55 Paw Points mỗi ngày</span>
					</div>
					<button type="button" class="mpq-btn-pill mpq-btn-accent" data-mpq-goto-shop>
						🎁 Đổi Voucher
					</button>
				</div>

			</section>
		</div>

		<!-- Toast notification stack -->
		<div class="mpq-toast-stack" data-mpq-toasts aria-live="polite"></div>

		<!-- Level-up Celebration Modal -->
		<div class="mpq-modal-backdrop" data-mpq-levelup-modal hidden>
			<div class="mpq-modal-card" role="dialog" aria-modal="true" aria-labelledby="mpq-modal-title">
				<div class="mpq-modal-confetti" aria-hidden="true">🎉✨🐾✨🎉</div>
				<img src="<?php echo esc_url( $mpq_logo_src ); ?>" alt="Chúc mừng" class="mpq-modal-logo">
				<h3 id="mpq-modal-title">Chúc mừng lên cấp!</h3>
				<p class="mpq-modal-level" data-mpq-modal-level>Cấp 2</p>
				<p class="mpq-modal-rank" data-mpq-modal-rank>Con siêu sen</p>
				<p class="mpq-modal-desc">Hoàng thượng rất hài lòng vì sự chăm chỉ của bạn hôm nay!</p>
				<button type="button" class="mpq-btn-pill mpq-btn-primary" data-mpq-modal-close>Tiếp tục chăm mèo 🧡</button>
			</div>
		</div>

	</div>
</div>
