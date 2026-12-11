<?php
/**
 * llms.txt lines prefer a written answer and include an updated date.
 *
 * Run: php tests/llms-link-line.php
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

require dirname( __DIR__ ) . '/includes/class-llms-txt.php';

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
	'Pricing for small teams',
	Mantis_SEO_LLMs_Txt::priority_note( 'Pricing for small teams', 'Excerpt', 'Key page on this site.' ),
	'custom answer wins'
);
mantis_assert_same(
	'Excerpt text',
	Mantis_SEO_LLMs_Txt::priority_note( '  ', 'Excerpt text', 'Key page on this site.' ),
	'excerpt is the fallback'
);
mantis_assert_same(
	'Key page on this site.',
	Mantis_SEO_LLMs_Txt::priority_note( '', '', 'Key page on this site.' ),
	'generic note is last'
);

mantis_assert_same(
	'- [Pricing](https://example.com/pricing): Pricing for small teams Updated 2026-12-07.',
	Mantis_SEO_LLMs_Txt::format_llms_link( 'Pricing', 'https://example.com/pricing', 'Pricing for small teams', '2026-12-07T00:00:00' ),
	'link line includes the updated date'
);
mantis_assert_same(
	'- [Home](https://example.com/): Primary website homepage.',
	Mantis_SEO_LLMs_Txt::format_llms_link( 'Home', 'https://example.com/', 'Primary website homepage.', '' ),
	'missing date is omitted'
);

mantis_assert_same(
	'- [Cost & Scholarships](https://example.com/tuition/): Tuition & fees Updated 2026-12-10.',
	Mantis_SEO_LLMs_Txt::format_llms_link( 'Cost &#038; Scholarships', 'https://example.com/tuition/', 'Tuition &amp; fees', '2026-12-10' ),
	'html entities are decoded'
);

fwrite( STDOUT, "all passed\n" );
