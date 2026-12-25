<?php
/**
 * Uninstall handler for Meow Paw Quest.
 * Safely preserves customer data unless the admin explicitly turned off "keep_data_on_uninstall".
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$mpq_settings = get_option( 'mpq_plugin_settings', array() );
if ( ! is_array( $mpq_settings ) || ! isset( $mpq_settings['keep_data_on_uninstall'] ) || ! empty( $mpq_settings['keep_data_on_uninstall'] ) ) {
	return;
}

global $wpdb;
$mpq_tables = array(
	$wpdb->prefix . 'mpq_customer_profiles',
	$wpdb->prefix . 'mpq_player_points',
	$wpdb->prefix . 'mpq_player_progress',
	$wpdb->prefix . 'mpq_player_streaks',
	$wpdb->prefix . 'mpq_quest_logs',
	$wpdb->prefix . 'mpq_voucher_store',
	$wpdb->prefix . 'mpq_user_vouchers',
	$wpdb->prefix . 'mpq_activity_logs',
);

foreach ( $mpq_tables as $mpq_table ) {
	$wpdb->query( "DROP TABLE IF EXISTS {$mpq_table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

delete_option( 'mpq_plugin_settings' );
delete_option( 'mpq_db_schema_version' );
