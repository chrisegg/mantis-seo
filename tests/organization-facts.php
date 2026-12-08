<?php
/**
 * Organization JSON-LD picks up description, topics, and contact.
 *
 * Run: php tests/organization-facts.php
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

$topics = Mantis_SEO_Schema::topics_from_lines( "- SEO plugin\n\n• Consulting\n" );
mantis_assert_same( array( 'SEO plugin', 'Consulting' ), $topics, 'topics drop bullets and blanks' );

$contact = Mantis_SEO_Schema::contact_from_text( 'Email support@example.com or call +1 (555) 010-1234' );
mantis_assert_same( 'support@example.com', $contact['email'], 'email is extracted' );
mantis_assert_same( '+1 (555) 010-1234', $contact['phone'], 'phone is extracted' );

$org = Mantis_SEO_Schema::append_organization_facts(
	array(
		'@type' => 'Organization',
		'name'  => 'Mantis',
	),
	array(
		'schema_organization_description' => 'We make a lightweight SEO plugin.',
		'schema_organization_knows_about' => "SEO plugin\nRedirects",
		'schema_organization_email'       => 'support@example.com',
		'schema_organization_phone'       => '+1 555 010 1234',
	)
);

mantis_assert_same( 'We make a lightweight SEO plugin.', $org['description'], 'description is copied' );
mantis_assert_same( array( 'SEO plugin', 'Redirects' ), $org['knowsAbout'], 'knowsAbout is a list' );
mantis_assert_same( 'ContactPoint', $org['contactPoint']['@type'], 'contact point type' );
mantis_assert_same( 'support@example.com', $org['contactPoint']['email'], 'contact email' );
mantis_assert_same( '+1 555 010 1234', $org['contactPoint']['telephone'], 'contact phone' );

$bare = Mantis_SEO_Schema::append_organization_facts(
	array( '@type' => 'Organization' ),
	array()
);
mantis_assert_same( false, isset( $bare['description'] ), 'empty settings add no description' );
mantis_assert_same( false, isset( $bare['contactPoint'] ), 'empty settings add no contact point' );

fwrite( STDOUT, "all passed\n" );
