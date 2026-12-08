<?php
/**
 * FAQ pairs become Question nodes on FAQPage and QAPage.
 *
 * Run: php tests/faq-schema.php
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

$pairs = Mantis_SEO_Schema::pairs_from_input(
	array(
		array(
			'question' => '  What is <b>Mantis</b>?  ',
			'answer'   => "A lightweight SEO plugin.\nIt stays out of the way.",
		),
		array(
			'question' => '',
			'answer'   => 'Dropped',
		),
	)
);

mantis_assert_same( 'What is Mantis?', $pairs[0]['question'], 'question is plain text' );
mantis_assert_same( 'A lightweight SEO plugin. It stays out of the way.', $pairs[0]['answer'], 'answer collapses whitespace' );
mantis_assert_same( 1, count( $pairs ), 'blank pairs are dropped' );

$faq = Mantis_SEO_Schema::apply_faq_to_webpage(
	array(
		'@type' => 'WebPage',
		'name'  => 'Help',
	),
	'WebPage',
	$pairs
);
mantis_assert_same( 'FAQPage', $faq['@type'], 'default WebPage with pairs becomes FAQPage' );
mantis_assert_same( 'Question', $faq['mainEntity'][0]['@type'], 'FAQ mainEntity is a Question' );
mantis_assert_same( 'Answer', $faq['mainEntity'][0]['acceptedAnswer']['@type'], 'accepted answer type' );
mantis_assert_same( 'What is Mantis?', $faq['mainEntity'][0]['name'], 'question name' );

$qa = Mantis_SEO_Schema::apply_faq_to_webpage(
	array( '@type' => 'QAPage' ),
	'QAPage',
	array(
		array(
			'question' => 'First?',
			'answer'   => 'Yes.',
		),
		array(
			'question' => 'Second?',
			'answer'   => 'Also.',
		),
	)
);
mantis_assert_same( 'QAPage', $qa['@type'], 'QAPage type is kept' );
mantis_assert_same( 'First?', $qa['mainEntity']['name'], 'QAPage uses the first pair only' );

$about = Mantis_SEO_Schema::apply_faq_to_webpage(
	array( '@type' => 'AboutPage' ),
	'AboutPage',
	$pairs
);
mantis_assert_same( 'AboutPage', $about['@type'], 'explicit non-FAQ type is unchanged' );
mantis_assert_same( false, array_key_exists( 'mainEntity', $about ), 'AboutPage does not gain FAQ entities' );

$empty = Mantis_SEO_Schema::apply_faq_to_webpage(
	array( '@type' => 'WebPage' ),
	'WebPage',
	array()
);
mantis_assert_same( 'WebPage', $empty['@type'], 'no pairs leaves WebPage alone' );

fwrite( STDOUT, "all passed\n" );
