<?php
/**
 * A quotable answer fills the meta description when the SEO description is empty.
 *
 * Run: php tests/quotable-answer.php
 *
 * @package Mantis_SEO
 */

if ( 'cli' !== PHP_SAPI ) {
	exit( 1 );
}

define( 'ABSPATH', __DIR__ . '/' );

/**
 * @param string $text Text.
 * @return string
 */
function wp_strip_all_tags( $text ) {
	return trim( strip_tags( (string) $text ) );
}

require dirname( __DIR__ ) . '/includes/class-meta.php';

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

mantis_assert_same(
	'Custom description',
	Mantis_SEO_Meta::choose_meta_description( 'Custom description', 'Quotable answer', 'Template' ),
	'custom description wins'
);
mantis_assert_same(
	'Quotable answer',
	Mantis_SEO_Meta::choose_meta_description( '  ', '<p>Quotable answer</p>', 'Template excerpt' ),
	'quotable answer is used when the description is empty'
);
mantis_assert_same(
	'Template excerpt',
	Mantis_SEO_Meta::choose_meta_description( '', '', 'Template excerpt' ),
	'template is the last resort'
);

fwrite( STDOUT, "all passed\n" );
