<?php
/**
 * Facebook Page reviews (recommendations).
 *
 * Reads the Page's overall rating and its latest recommendations through the
 * Facebook Graph API, using a Page access token pasted into
 * Customize → Eco হাট BD → Facebook reviews. Results are cached; a failed
 * request is cached briefly so a Facebook outage never slows the site down.
 *
 * Without a token (or when Facebook returns nothing) the hero falls back to
 * the manual rating and the hand-picked reviews entered in the same section.
 *
 * @package EcoHaat
 */

defined( 'ABSPATH' ) || exit;

const ECOHAAT_FB_CACHE = 'ecohaat_fb_reviews';
const ECOHAAT_FB_ERROR = 'ecohaat_fb_last_error';

/**
 * Graph API version. Facebook retires versions about two years after release.
 */
function ecohaat_fb_api_version() {
	return (string) apply_filters( 'ecohaat_facebook_api_version', 'v23.0' );
}

/**
 * Page ID or username, taken from the setting or the Facebook page URL.
 */
function ecohaat_fb_page_id() {
	$id = trim( (string) ecohaat_opt( 'fb_page_id', '' ) );
	if ( '' === $id ) {
		$path = trim( (string) wp_parse_url( ecohaat_contact()['facebook'], PHP_URL_PATH ), '/' );
		$id   = $path ? explode( '/', $path )[0] : '';
	}
	return preg_replace( '/[^A-Za-z0-9._-]/', '', $id );
}

/**
 * GET a Graph API path.
 *
 * @param string $path  Path after the version, e.g. "ecohaatbd51/ratings".
 * @param array  $query Query args.
 * @return array|WP_Error Decoded body.
 */
function ecohaat_fb_get( $path, $query ) {
	$url      = add_query_arg( $query, 'https://graph.facebook.com/' . ecohaat_fb_api_version() . '/' . $path );
	$response = wp_remote_get( $url, array( 'timeout' => 6 ) );
	if ( is_wp_error( $response ) ) {
		return $response;
	}
	$body = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( ! is_array( $body ) ) {
		return new WP_Error( 'ecohaat_fb', __( 'Facebook returned an unreadable response.', 'ecohaat' ) );
	}
	if ( isset( $body['error'] ) ) {
		return new WP_Error( 'ecohaat_fb', sprintf( 'Facebook: %s', $body['error']['message'] ?? 'error' ) );
	}
	return $body;
}

/**
 * Fetch the rating summary and positive written reviews from Facebook.
 *
 * @return array{rating:float,count:int,reviews:array}|WP_Error
 */
function ecohaat_fb_fetch() {
	$token = trim( (string) ecohaat_opt( 'fb_token', '' ) );
	$page  = ecohaat_fb_page_id();
	if ( '' === $token || '' === $page ) {
		return new WP_Error( 'ecohaat_fb_setup', __( 'Not connected: add the Page ID and a Page access token.', 'ecohaat' ) );
	}

	$summary = ecohaat_fb_get( $page, array( 'fields' => 'overall_star_rating,rating_count', 'access_token' => $token ) );
	if ( is_wp_error( $summary ) ) {
		return $summary;
	}
	$ratings = ecohaat_fb_get(
		$page . '/ratings',
		array(
			'fields'       => 'created_time,recommendation_type,review_text,reviewer{name}',
			'limit'        => 25,
			'access_token' => $token,
		)
	);
	if ( is_wp_error( $ratings ) ) {
		return $ratings;
	}

	$reviews = array();
	foreach ( (array) ( $ratings['data'] ?? array() ) as $row ) {
		$text = trim( wp_strip_all_tags( (string) ( $row['review_text'] ?? '' ) ) );
		if ( '' === $text || 'negative' === ( $row['recommendation_type'] ?? '' ) ) {
			continue;
		}
		$reviews[] = array(
			'name' => sanitize_text_field( $row['reviewer']['name'] ?? '' ),
			'text' => $text,
		);
	}

	return array(
		'rating'  => isset( $summary['overall_star_rating'] ) ? (float) $summary['overall_star_rating'] : 0.0,
		'count'   => isset( $summary['rating_count'] ) ? (int) $summary['rating_count'] : count( (array) ( $ratings['data'] ?? array() ) ),
		'reviews' => $reviews,
	);
}

/**
 * Cached Facebook data, or null when not connected / unavailable.
 *
 * @return array{rating:float,count:int,reviews:array}|null
 */
function ecohaat_fb_data() {
	$cached = get_transient( ECOHAAT_FB_CACHE );
	if ( false !== $cached ) {
		return $cached ? $cached : null;
	}
	$data = ecohaat_fb_fetch();
	if ( is_wp_error( $data ) ) {
		update_option( ECOHAAT_FB_ERROR, array( 'message' => $data->get_error_message(), 'time' => time() ), false );
		// Not configured: check again in a day. Request failed: retry in 30 minutes.
		set_transient( ECOHAAT_FB_CACHE, 0, 'ecohaat_fb_setup' === $data->get_error_code() ? DAY_IN_SECONDS : 30 * MINUTE_IN_SECONDS );
		return null;
	}
	delete_option( ECOHAAT_FB_ERROR );
	$hours = max( 1, (int) ecohaat_opt( 'fb_cache_hours', 6 ) );
	set_transient( ECOHAAT_FB_CACHE, $data, $hours * HOUR_IN_SECONDS );
	return $data;
}

/**
 * Hand-picked reviews: one per line, "Name | Review text".
 *
 * @return array<int,array{name:string,text:string}>
 */
function ecohaat_manual_reviews() {
	$reviews = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) ecohaat_opt( 'reviews_manual', '' ) ) as $line ) {
		$parts = array_map( 'trim', explode( '|', $line, 2 ) );
		if ( 2 === count( $parts ) && '' !== $parts[1] ) {
			$reviews[] = array( 'name' => $parts[0], 'text' => $parts[1] );
		} elseif ( '' !== $parts[0] && 1 === count( $parts ) ) {
			$reviews[] = array( 'name' => '', 'text' => $parts[0] );
		}
	}
	return $reviews;
}

/**
 * What the hero shows: rating, review count, a few short reviews and where they link.
 *
 * Facebook data wins when connected; otherwise the manual rating and reviews.
 *
 * @return array{rating:string,count:int,source:string,reviews:array,url:string}
 */
function ecohaat_reviews() {
	$fb      = ecohaat_fb_data();
	$manual  = ecohaat_manual_reviews();
	$page    = ecohaat_contact()['facebook'];
	$rating  = trim( (string) ecohaat_opt( 'rating', '4.9' ) );
	$count   = 0;
	$source  = 'manual';
	$reviews = $manual;

	if ( $fb ) {
		$source = 'facebook';
		if ( $fb['rating'] > 0 ) {
			$rating = number_format( $fb['rating'], 1 );
		}
		$count = $fb['count'];
		if ( $fb['reviews'] ) {
			$reviews = $fb['reviews'];
		}
	}

	$reviews = array_slice(
		array_map(
			static function ( $review ) {
				$review['text'] = mb_strimwidth( $review['text'], 0, 150, '…' );
				return $review;
			},
			$reviews
		),
		0,
		6
	);

	return apply_filters(
		'ecohaat_reviews',
		array(
			'rating'  => $rating,
			'count'   => $count,
			'source'  => $source,
			'reviews' => $reviews,
			'url'     => $page ? trailingslashit( $page ) . 'reviews' : '',
		)
	);
}

/**
 * Customizer: Facebook reviews section.
 *
 * @param WP_Customize_Manager $wp_customize Manager.
 */
function ecohaat_fb_customize_register( $wp_customize ) {
	$error  = get_option( ECOHAAT_FB_ERROR );
	$status = ecohaat_fb_page_id() && ecohaat_opt( 'fb_token', '' )
		? ( $error ? sprintf( /* translators: %s: error message. */ __( 'Last check failed: %s', 'ecohaat' ), $error['message'] ) : __( 'Connected. Reviews refresh automatically.', 'ecohaat' ) )
		: __( 'Not connected yet. The manual rating and reviews below are shown instead.', 'ecohaat' );

	$wp_customize->add_section(
		'ecohaat_reviews',
		array(
			'title'       => __( 'Facebook reviews', 'ecohaat' ),
			'panel'       => 'ecohaat',
			'description' => __( 'Shows your Facebook Page rating and recommendations on the hero image. To connect: in Meta for Developers create an app, then use the Graph API Explorer to get a Page access token for your Page with the pages_read_user_content and pages_read_engagement permissions (exchange it for a long-lived token). Paste the Page ID and token here.', 'ecohaat' ) . "\n\n" . $status,
		)
	);

	$fields = array(
		'fb_page_id'     => array( __( 'Facebook Page ID or username (blank = taken from the Facebook page URL)', 'ecohaat' ), 'text', '', 'sanitize_text_field' ),
		'fb_token'       => array( __( 'Page access token (kept private, never shown on the site)', 'ecohaat' ), 'password', '', 'sanitize_text_field' ),
		'fb_cache_hours' => array( __( 'Refresh reviews every (hours)', 'ecohaat' ), 'number', 6, 'absint' ),
		'reviews_manual' => array( __( 'Hand-picked reviews, used when Facebook is not connected — one per line: Name | Review', 'ecohaat' ), 'textarea', '', 'sanitize_textarea_field' ),
	);
	foreach ( $fields as $key => $def ) {
		list( $label, $type, $default, $sanitize ) = $def;
		$wp_customize->add_setting( 'ecohaat_' . $key, array( 'default' => $default, 'sanitize_callback' => $sanitize ) );
		$wp_customize->add_control(
			'ecohaat_' . $key,
			array(
				'label'       => $label,
				'section'     => 'ecohaat_reviews',
				'type'        => $type,
				'input_attrs' => 'number' === $type ? array( 'min' => 1, 'step' => 1 ) : array(),
			)
		);
	}
}
add_action( 'customize_register', 'ecohaat_fb_customize_register', 20 );

/**
 * Refetch after settings change.
 */
function ecohaat_fb_clear_cache() {
	delete_transient( ECOHAAT_FB_CACHE );
	delete_option( ECOHAAT_FB_ERROR );
}
add_action( 'customize_save_after', 'ecohaat_fb_clear_cache' );
