<?php
/**
 * Schema defaults for a custom post type survive an early settings read.
 *
 * Run: php tests/schema-type-load-order.php
 *
 * @package Mantis_SEO
 */

if ( 'cli' !== PHP_SAPI ) {
	exit( 1 );
}

define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['mantis_public_post_types'] = array( 'post', 'page' );

/**
 * @param array  $args   Unused.
 * @param string $output Unused.
 * @return string[]
 */
function get_post_types( $args = array(), $output = 'names' ) {
	unset( $args, $output );
	return $GLOBALS['mantis_public_post_types'];
}

/**
 * @param string $key Key.
 * @return string
 */
function sanitize_key( $key ) {
	$key = strtolower( (string) $key );
	return (string) preg_replace( '/[^a-z0-9_\-]/', '', $key );
}

require dirname( __DIR__ ) . '/includes/class-schema-types.php';

/**
 * @param mixed  $expected Expected value.
 * @param mixed  $actual   Actual value.
 * @param string $message  Label.
 */
function mantis_assert_same( $expected, $actual, $message ) {
	if ( $expected !== $actual ) {
		fwrite( STDERR, "FAIL {$message}\n expected: " . var_export( $expected, true ) . "\n actual:   " . var_export( $actual, true ) . "\n" );
		exit( 1 );
	}
	fwrite( STDOUT, "ok {$message}\n" );
}

$saved = array(
	'post'       => array(
		'page_type'       => 'WebPage',
		'article_type'    => 'BlogPosting',
		'article_enabled' => true,
	),
	'case_study' => array(
		'page_type'       => 'AboutPage',
		'article_type'    => 'Article',
		'article_enabled' => true,
	),
);

$cached = Mantis_SEO_Schema_Types::sanitize_saved_rows( $saved );
mantis_assert_same( true, isset( $cached['case_study'] ), 'early read keeps the custom post type row' );
mantis_assert_same( 'AboutPage', $cached['case_study']['page_type'], 'saved page type is kept' );
mantis_assert_same( true, $cached['case_study']['article_enabled'], 'saved article toggle is kept' );

$GLOBALS['mantis_public_post_types'] = array( 'post', 'page', 'case_study' );
$merged = Mantis_SEO_Schema_Types::merge_settings_defaults( $cached );
mantis_assert_same( 'AboutPage', $merged['case_study']['page_type'], 'later merge uses the saved page type' );
mantis_assert_same( true, $merged['case_study']['article_enabled'], 'later merge uses the saved article toggle' );
mantis_assert_same( 'BlogPosting', $merged['post']['article_type'], 'post article type is unchanged' );

$GLOBALS['mantis_public_post_types'] = array( 'post', 'page' );
$after_save = Mantis_SEO_Schema_Types::sanitize_settings_input(
	array(
		'post' => array(
			'page_type'       => 'WebPage',
			'article_type'    => 'Article',
			'article_enabled' => '1',
		),
	),
	$saved
);
mantis_assert_same( true, isset( $after_save['case_study'] ), 'save before the type is registered keeps its row' );
mantis_assert_same( true, $after_save['case_study']['article_enabled'], 'kept row still has the article toggle' );

fwrite( STDOUT, "all passed\n" );
