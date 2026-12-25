<?php
/**
 * Isolated MySQL store for Voucher Shop (15%, 20%, 30%) and customer redeemed vouchers.
 * Tables:
 *  - {$wpdb->prefix}mpq_voucher_store (shop catalog)
 *  - {$wpdb->prefix}mpq_user_vouchers (customer redeemed codes + WooCommerce coupon link)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'MPQ_Voucher_Store' ) ) {
	class MPQ_Voucher_Store {

		/**
		 * Returns voucher catalog items from mpq_voucher_store.
		 *
		 * @param bool $mpq_only_active Whether to return only active items.
		 * @return array<int, array<string, mixed>>
		 */
		public static function get_catalog( $mpq_only_active = true ) {
			global $wpdb;
			$mpq_table = MPQ_Database::table_voucher_store();

			if ( $mpq_only_active ) {
				$mpq_rows = $wpdb->get_results(
					"SELECT id, voucher_key, voucher_name, discount_percent, points_cost, expiry_days, is_active, sort_order
					 FROM {$mpq_table}
					 WHERE is_active = 1
					 ORDER BY sort_order ASC, discount_percent ASC",
					ARRAY_A
				);
			} else {
				$mpq_rows = $wpdb->get_results(
					"SELECT id, voucher_key, voucher_name, discount_percent, points_cost, expiry_days, is_active, sort_order
					 FROM {$mpq_table}
					 ORDER BY sort_order ASC, discount_percent ASC",
					ARRAY_A
				);
			}

			if ( empty( $mpq_rows ) ) {
				MPQ_Database::seed_default_vouchers();
				return self::get_catalog( $mpq_only_active );
			}

			$mpq_catalog = array();
			foreach ( $mpq_rows as $mpq_row ) {
				$mpq_catalog[] = array(
					'id'               => (int) $mpq_row['id'],
					'voucher_key'      => (string) $mpq_row['voucher_key'],
					'voucher_name'     => (string) $mpq_row['voucher_name'],
					'discount_percent' => (int) $mpq_row['discount_percent'],
					'points_cost'      => (int) $mpq_row['points_cost'],
					'expiry_days'      => (int) $mpq_row['expiry_days'],
					'is_active'        => (int) $mpq_row['is_active'],
					'sort_order'       => (int) $mpq_row['sort_order'],
				);
			}

			return $mpq_catalog;
		}

		/**
		 * Updates a catalog voucher item from WP Admin.
		 *
		 * @param string $mpq_voucher_key Voucher key.
		 * @param array  $mpq_data        Sanitized fields.
		 * @return bool
		 */
		public static function update_catalog_item( $mpq_voucher_key, $mpq_data ) {
			global $wpdb;
			$mpq_table = MPQ_Database::table_voucher_store();

			$mpq_updated = $wpdb->update(
				$mpq_table,
				array(
					'voucher_name'     => sanitize_text_field( $mpq_data['voucher_name'] ),
					'discount_percent' => max( 1, min( 90, absint( $mpq_data['discount_percent'] ) ) ),
					'points_cost'      => max( 1, absint( $mpq_data['points_cost'] ) ),
					'expiry_days'      => max( 1, min( 365, absint( $mpq_data['expiry_days'] ) ) ),
					'is_active'        => ! empty( $mpq_data['is_active'] ) ? 1 : 0,
					'updated_at'       => current_time( 'mysql' ),
				),
				array( 'voucher_key' => sanitize_key( $mpq_voucher_key ) ),
				array( '%s', '%d', '%d', '%d', '%d', '%s' ),
				array( '%s' )
			);

			return ( false !== $mpq_updated );
		}

		/**
		 * Generates a unique human-friendly voucher code like PAW15-A7K9M2.
		 *
		 * @param int $mpq_discount_percent Discount percent.
		 * @return string
		 */
		public static function generate_voucher_code( $mpq_discount_percent ) {
			$mpq_chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
			$mpq_len   = strlen( $mpq_chars );
			$mpq_rand  = '';

			for ( $mpq_i = 0; $mpq_i < 6; $mpq_i++ ) {
				try {
					$mpq_idx = random_int( 0, $mpq_len - 1 );
				} catch ( Exception $mpq_e ) {
					$mpq_idx = wp_rand( 0, $mpq_len - 1 );
				}
				$mpq_rand .= $mpq_chars[ $mpq_idx ];
			}

			return sprintf( 'PAW%d-%s', absint( $mpq_discount_percent ), $mpq_rand );
		}

		/**
		 * Creates a real single-use WooCommerce coupon if WooCommerce is active.
		 * Fully safe with HPOS, Payoneer Checkout, and WooCommerce PayPal Payments.
		 *
		 * @param string $mpq_code             Unique voucher code.
		 * @param int    $mpq_discount_percent Discount percentage (15, 20, 30).
		 * @param string $mpq_user_email       Customer email restriction.
		 * @param int    $mpq_expiry_days      Days until expiration.
		 * @param int    $mpq_user_id          WordPress user ID.
		 * @return int WooCommerce coupon ID or 0 if WooCommerce is not active.
		 */
		private static function maybe_create_wc_coupon( $mpq_code, $mpq_discount_percent, $mpq_user_email, $mpq_expiry_days, $mpq_user_id ) {
			if ( ! class_exists( 'WooCommerce' ) || ! class_exists( 'WC_Coupon' ) ) {
				return 0;
			}

			try {
				$mpq_coupon = new WC_Coupon();
				$mpq_coupon->set_code( $mpq_code );
				$mpq_coupon->set_discount_type( 'percent' );
				$mpq_coupon->set_amount( (float) $mpq_discount_percent );
				$mpq_coupon->set_individual_use( true );
				$mpq_coupon->set_usage_limit( 1 );
				$mpq_coupon->set_usage_limit_per_user( 1 );
				$mpq_coupon->set_description(
					sprintf(
						'Meow Paw Quest Voucher giảm %d%% đổi bằng Paw Points (User #%d)',
						absint( $mpq_discount_percent ),
						absint( $mpq_user_id )
					)
				);

				if ( is_email( $mpq_user_email ) ) {
					$mpq_coupon->set_email_restrictions( array( $mpq_user_email ) );
				}

				$mpq_expires_ts = current_time( 'timestamp' ) + ( absint( $mpq_expiry_days ) * DAY_IN_SECONDS );
				$mpq_coupon->set_date_expires( $mpq_expires_ts );

				$mpq_coupon->update_meta_data( '_mpq_owner_user_id', absint( $mpq_user_id ) );
				$mpq_coupon->update_meta_data( '_mpq_source', 'meow_paw_quest' );

				return (int) $mpq_coupon->save();
			} catch ( Throwable $mpq_error ) {
				return 0;
			}
		}

		/**
		 * Redeems a voucher using customer's Paw Points atomically and stores it in MySQL.
		 *
		 * @param int    $mpq_user_id     WordPress user ID.
		 * @param string $mpq_voucher_key Voucher key (mpq_voucher_15 / 20 / 30).
		 * @return array<string, mixed>|WP_Error
		 */
		public static function redeem_voucher( $mpq_user_id, $mpq_voucher_key ) {
			global $wpdb;
			$mpq_user_id     = absint( $mpq_user_id );
			$mpq_voucher_key = sanitize_key( $mpq_voucher_key );

			$mpq_user = get_userdata( $mpq_user_id );
			if ( ! $mpq_user ) {
				return new WP_Error( 'mpq_invalid_user', 'Không tìm thấy thông tin khách hàng.' );
			}

			$mpq_shop_table = MPQ_Database::table_voucher_store();
			$mpq_voucher    = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT voucher_key, voucher_name, discount_percent, points_cost, expiry_days, is_active
					 FROM {$mpq_shop_table}
					 WHERE voucher_key = %s AND is_active = 1",
					$mpq_voucher_key
				),
				ARRAY_A
			);

			if ( ! $mpq_voucher ) {
				return new WP_Error( 'mpq_invalid_voucher', 'Mã voucher này hiện không khả dụng.' );
			}

			$mpq_points_cost      = (int) $mpq_voucher['points_cost'];
			$mpq_discount_percent = (int) $mpq_voucher['discount_percent'];
			$mpq_expiry_days      = max( 1, (int) $mpq_voucher['expiry_days'] );

			// Atomic check-and-deduct prevents double spending under concurrent clicks.
			$mpq_deducted = MPQ_Points_Store::spend_points( $mpq_user_id, $mpq_points_cost );
			if ( ! $mpq_deducted ) {
				return new WP_Error(
					'mpq_insufficient_points',
					sprintf( 'Bạn chưa đủ Paw Points! Cần %d điểm để đổi voucher giảm %d%%.', $mpq_points_cost, $mpq_discount_percent )
				);
			}

			// Generate unique code.
			$mpq_user_table = MPQ_Database::table_user_vouchers();
			$mpq_code       = self::generate_voucher_code( $mpq_discount_percent );
			$mpq_tries      = 0;
			while ( $mpq_tries < 5 ) {
				$mpq_exists = $wpdb->get_var(
					$wpdb->prepare(
						"SELECT id FROM {$mpq_user_table} WHERE voucher_code = %s",
						$mpq_code
					)
				);
				if ( ! $mpq_exists ) {
					break;
				}
				$mpq_code = self::generate_voucher_code( $mpq_discount_percent );
				$mpq_tries++;
			}

			$mpq_redeemed_at = current_time( 'mysql' );
			$mpq_expires_ts  = current_time( 'timestamp' ) + ( $mpq_expiry_days * DAY_IN_SECONDS );
			$mpq_expires_at  = gmdate( 'Y-m-d H:i:s', $mpq_expires_ts );

			$mpq_wc_coupon_id = self::maybe_create_wc_coupon(
				$mpq_code,
				$mpq_discount_percent,
				$mpq_user->user_email,
				$mpq_expiry_days,
				$mpq_user_id
			);

			$mpq_inserted = $wpdb->insert(
				$mpq_user_table,
				array(
					'user_id'          => $mpq_user_id,
					'voucher_key'      => $mpq_voucher_key,
					'voucher_code'     => $mpq_code,
					'discount_percent' => $mpq_discount_percent,
					'points_spent'     => $mpq_points_cost,
					'wc_coupon_id'     => $mpq_wc_coupon_id,
					'voucher_status'   => 'active',
					'redeemed_at'      => $mpq_redeemed_at,
					'expires_at'       => $mpq_expires_at,
					'used_at'          => null,
				),
				array( '%d', '%s', '%s', '%d', '%d', '%d', '%s', '%s', '%s', '%s' )
			);

			if ( ! $mpq_inserted ) {
				// Refund points if DB insert somehow fails.
				MPQ_Points_Store::add_points( $mpq_user_id, $mpq_points_cost );
				return new WP_Error( 'mpq_db_error', 'Không thể lưu voucher, điểm Paw Points đã được hoàn lại.' );
			}

			MPQ_Activity_Log::log(
				$mpq_user_id,
				'voucher_redeem',
				-$mpq_points_cost,
				0,
				$mpq_code,
				sprintf( 'Đổi voucher giảm %d%% (%s)', $mpq_discount_percent, $mpq_code )
			);

			return array(
				'voucher_key'      => $mpq_voucher_key,
				'voucher_name'     => (string) $mpq_voucher['voucher_name'],
				'voucher_code'     => $mpq_code,
				'discount_percent' => $mpq_discount_percent,
				'points_spent'     => $mpq_points_cost,
				'wc_coupon_id'     => $mpq_wc_coupon_id,
				'voucher_status'   => 'active',
				'redeemed_at'      => $mpq_redeemed_at,
				'expires_at'       => $mpq_expires_at,
			);
		}

		/**
		 * Returns customer's redeemed vouchers, syncing WooCommerce coupon usage & expiry status.
		 *
		 * @param int $mpq_user_id WordPress user ID.
		 * @return array<int, array<string, mixed>>
		 */
		public static function get_user_vouchers( $mpq_user_id ) {
			global $wpdb;
			$mpq_user_id = absint( $mpq_user_id );
			if ( $mpq_user_id <= 0 ) {
				return array();
			}

			$mpq_table = MPQ_Database::table_user_vouchers();
			$mpq_rows  = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT id, voucher_key, voucher_code, discount_percent, points_spent, wc_coupon_id, voucher_status, redeemed_at, expires_at, used_at
					 FROM {$mpq_table}
					 WHERE user_id = %d
					 ORDER BY id DESC
					 LIMIT 50",
					$mpq_user_id
				),
				ARRAY_A
			);

			if ( ! is_array( $mpq_rows ) ) {
				return array();
			}

			$mpq_now_ts = current_time( 'timestamp' );
			$mpq_result = array();

			foreach ( $mpq_rows as $mpq_row ) {
				$mpq_status = (string) $mpq_row['voucher_status'];

				if ( 'active' === $mpq_status ) {
					// Check WooCommerce usage status if linked.
					if ( ! empty( $mpq_row['wc_coupon_id'] ) && class_exists( 'WC_Coupon' ) ) {
						try {
							$mpq_coupon = new WC_Coupon( (int) $mpq_row['wc_coupon_id'] );
							if ( $mpq_coupon->get_id() > 0 && $mpq_coupon->get_usage_count() > 0 ) {
								$mpq_status = 'used';
								$wpdb->update(
									$mpq_table,
									array(
										'voucher_status' => 'used',
										'used_at'        => current_time( 'mysql' ),
									),
									array( 'id' => (int) $mpq_row['id'] ),
									array( '%s', '%s' ),
									array( '%d' )
								);
							}
						} catch ( Throwable $mpq_e ) {
							// Keep existing status if coupon lookup fails.
						}
					}

					// Check expiration date.
					$mpq_exp_ts = strtotime( (string) $mpq_row['expires_at'] );
					if ( 'active' === $mpq_status && $mpq_exp_ts && $mpq_exp_ts < $mpq_now_ts ) {
						$mpq_status = 'expired';
						$wpdb->update(
							$mpq_table,
							array( 'voucher_status' => 'expired' ),
							array( 'id' => (int) $mpq_row['id'] ),
							array( '%s' ),
							array( '%d' )
						);
					}
				}

				$mpq_result[] = array(
					'id'               => (int) $mpq_row['id'],
					'voucher_key'      => (string) $mpq_row['voucher_key'],
					'voucher_code'     => (string) $mpq_row['voucher_code'],
					'discount_percent' => (int) $mpq_row['discount_percent'],
					'points_spent'     => (int) $mpq_row['points_spent'],
					'wc_synced'        => ( (int) $mpq_row['wc_coupon_id'] > 0 ),
					'voucher_status'   => $mpq_status,
					'redeemed_at'      => (string) $mpq_row['redeemed_at'],
					'expires_at'       => (string) $mpq_row['expires_at'],
				);
			}

			return $mpq_result;
		}
	}
}
