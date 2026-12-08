<?php
/**
 * Author Person nodes include a URL, bio, and sameAs links.
 *
 * Run: php tests/author-person.php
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

require dirname( __DIR__ ) . '/includes/class-schema.php';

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

$person = Mantis_SEO_Schema::person_node(
	array(
		'name'        => 'Ada Lovelace',
		'url'         => 'https://example.com/ada',
		'description' => 'Writes about <em>search</em>.',
		'same_as'     => "https://www.linkedin.com/in/ada\nnot a url\nhttps://example.com/ada",
		'id'          => 'https://example.com/author/ada/#person',
	)
);

mantis_assert_same( 'Person', $person['@type'], 'person type' );
mantis_assert_same( 'Ada Lovelace', $person['name'], 'person name' );
mantis_assert_same( 'https://example.com/ada', $person['url'], 'person url' );
mantis_assert_same( 'Writes about search.', $person['description'], 'bio is plain text' );
mantis_assert_same(
	array( 'https://www.linkedin.com/in/ada', 'https://example.com/ada' ),
	$person['sameAs'],
	'sameAs keeps http urls and drops junk'
);
mantis_assert_same( 'https://example.com/author/ada/#person', $person['@id'], 'stable person id' );

mantis_assert_same( null, Mantis_SEO_Schema::person_node( array( 'name' => '   ' ) ), 'blank name is omitted' );
mantis_assert_same( '', Mantis_SEO_Schema::http_url( 'javascript:alert(1)' ), 'non-http url is rejected' );

fwrite( STDOUT, "all passed\n" );
