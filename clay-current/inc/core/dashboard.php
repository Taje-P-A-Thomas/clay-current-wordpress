<?php
/**
 * "At a glance" on the dashboard: for every form (bookings, orders, enquiries, messages) how
 * many are waiting (amber), how many came in this week and in all, with a link to each list.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The status keys of a form that mean "waiting on the business" (amber). */
function cw_waiting_statuses( $form ) {
	$keys = array();
	foreach ( array_keys( $form['statuses'] ) as $key ) {
		if ( 'pending' === cw_status_tone( $key, $form ) ) {
			$keys[] = $key;
		}
	}
	return $keys;
}

/** Counts for one form's list: waiting (amber statuses), this week and all. */
function cw_form_counts( $form ) {
	$post_type = $form['post_type'];
	$waiting   = cw_waiting_statuses( $form );
	$base      = array(
		'post_type'              => $post_type,
		'post_status'            => 'publish',
		'posts_per_page'         => 1,
		'fields'                 => 'ids',
		'update_post_meta_cache' => false,
		'update_post_term_cache' => false,
	);
	$waits     = $waiting ? new WP_Query(
		$base + array(
			'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array(
					'key'     => '_cw_status',
					'value'   => $waiting,
					'compare' => 'IN',
				),
			),
		)
	) : null;
	$week      = new WP_Query( $base + array( 'date_query' => array( array( 'after' => '7 days ago' ) ) ) );
	$all       = wp_count_posts( $post_type );
	return array(
		'waiting' => $waits ? (int) $waits->found_posts : 0,
		'week'    => (int) $week->found_posts,
		'all'     => isset( $all->publish ) ? (int) $all->publish : 0,
	);
}

/** The widget itself. */
function cw_dashboard_glance() {
	if ( empty( $GLOBALS['cw_forms'] ) ) {
		echo '<p>No forms yet.</p>';
		return;
	}
	echo '<table class="widefat striped"><thead><tr><th scope="col">List</th><th scope="col">Waiting</th><th scope="col">This week</th><th scope="col">All</th></tr></thead><tbody>';
	foreach ( $GLOBALS['cw_forms'] as $form ) {
		$c    = cw_form_counts( $form );
		$link = admin_url( 'edit.php?post_type=' . $form['post_type'] );
		$wait = $c['waiting'] ? '<span style="' . esc_attr( cw_status_pill_style( 'pending' ) ) . '">' . (int) $c['waiting'] . '</span>' : '<span style="color:#41464b">0</span>';
		echo '<tr><td><a href="' . esc_url( $link ) . '">' . esc_html( $form['label'] ) . '</a></td><td>' . $wait . '</td><td>' . (int) $c['week'] . '</td><td>' . (int) $c['all'] . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $wait is built from escaped parts above.
	}
	echo '</tbody></table><p style="margin:.8em 0 0;color:#41464b">Amber means it is waiting for a reply. Visitors can check any entry with its reference and email under the contact form.</p>';
}

add_action(
	'wp_dashboard_setup',
	function () {
		if ( current_user_can( 'edit_posts' ) ) {
			wp_add_dashboard_widget( 'cw_glance', cw_biz( 'name' ) . ' at a glance', 'cw_dashboard_glance' );
		}
	}
);
