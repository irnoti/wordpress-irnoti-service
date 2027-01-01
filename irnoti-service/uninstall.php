<?php
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
delete_option( 'irnoti_settings' );
delete_option( 'irnoti_sms_log' );
delete_option( 'irnoti_events' );
delete_option( 'irnoti_key_status' );
delete_option( 'irnoti_low_balance_sent' );
delete_transient( 'irnoti_account' );
wp_clear_scheduled_hook( 'irnoti_low_balance' );
delete_transient( 'irnoti_ai_ideas' );
delete_transient( 'irnoti_ai_models' );
foreach ( array( '_irnoti_seo_score', '_irnoti_seo_desc', '_irnoti_seo_kw' ) as $irnoti_key ) {
	delete_post_meta_by_key( $irnoti_key );
}
delete_option( 'irnoti_rank_state' );
delete_option( 'irnoti_rank_log' );
delete_transient( 'irnoti_rank_lock' );
wp_clear_scheduled_hook( 'irnoti_rank_sync' );
foreach ( array( '_irnoti_seo_title', '_irnoti_jsonld', '_irnoti_seo_noindex', '_irnoti_seo_canonical', '_irnoti_seo_image' ) as $irnoti_key ) {
	delete_post_meta_by_key( $irnoti_key );
}
foreach ( array( '_irnoti_seo_title', '_irnoti_seo_desc', '_irnoti_seo_noindex' ) as $irnoti_key ) {
	delete_metadata( 'term', 0, $irnoti_key, '', true );
}
delete_option( 'irnoti_verify_token' );
delete_option( 'irnoti_db_version' );
delete_option( 'irnoti_setup_done' );
delete_option( 'irnoti_setup_answers' );
delete_transient( 'irnoti_rank_overview' );
global $wpdb;
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}irnoti_redirects" ); // phpcs:ignore WordPress.DB
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}irnoti_404" ); // phpcs:ignore WordPress.DB
