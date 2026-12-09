<?php
/**
 * Schema generation and JSON-LD output.
 *
 * @package Mantis_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Mantis_SEO_Schema
 */
class Mantis_SEO_Schema {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'wp_head', array( $this, 'output_schema' ), 2 );
	}

	/**
	 * Output schema JSON-LD.
	 */
	public function output_schema() {
		$graph = $this->generate_graph();
		if ( empty( $graph ) ) {
			return;
		}

		// Avoid JSON_UNESCAPED_SLASHES: unescaped </script> in a string breaks out of the script tag.
		// JSON_HEX_TAG keeps a decoded "<" in a title from opening a tag inside the script.
		$json = wp_json_encode(
			array(
				'@context' => 'https://schema.org',
				'@graph'   => self::decode_entities( $graph ),
			),
			JSON_UNESCAPED_UNICODE | JSON_HEX_TAG
		);

		if ( $json ) {
			echo "\n<!-- Mantis SEO Schema -->\n";
			echo '<script type="application/ld+json">' . $json . '</script>' . "\n";
		}
	}

	/**
	 * Turn HTML entities back into characters in every string of the graph.
	 *
	 * WordPress stores the site title HTML-escaped and get_the_title() runs
	 * wptexturize, so values arrive as "Pool &amp; Spa" or "Joe&#8217;s".
	 * JSON-LD is not HTML: search engines read those entities literally.
	 *
	 * @param mixed $value Graph or part of it.
	 * @return mixed
	 */
	public static function decode_entities( $value ) {
		if ( is_array( $value ) ) {
			return array_map( array( __CLASS__, 'decode_entities' ), $value );
		}
		if ( is_string( $value ) ) {
			return html_entity_decode( $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		}
		return $value;
	}

	/**
	 * Generate schema graph.
	 *
	 * @return array
	 */
	public function generate_graph() {
		$graph     = array();
		$settings  = Mantis_SEO_Main::get_settings();
		$lang      = $this->get_in_language();
		$home_url  = trailingslashit( home_url( '/' ) );
		$website_id = $home_url . '#website';

		$organization_id = null;
		if ( ! empty( $settings['schema_organization_name'] ) ) {
			$organization_id = $this->get_organization_node_id( $settings );
			$graph[]         = $this->build_organization( $settings, $organization_id );
		}

		$graph[] = $this->build_website( $website_id, $home_url, $lang, $organization_id );

		if ( is_singular() ) {
			$post = get_post( get_queried_object_id() );
			if ( $post ) {
				$graph = array_merge( $graph, $this->build_singular_nodes( $post, $website_id, $lang, $organization_id ) );
			}
		}

		return $graph;
	}

	/**
	 * BCP 47 style language tag for schema.
	 *
	 * @return string
	 */
	private function get_in_language() {
		$lang = get_bloginfo( 'language' );
		if ( is_string( $lang ) && '' !== $lang ) {
			return $lang;
		}
		return str_replace( '_', '-', get_locale() );
	}

	/**
	 * Stable @id for Organization node.
	 *
	 * @param array $settings Plugin settings.
	 * @return string
	 */
	private function get_organization_node_id( $settings ) {
		$base = ! empty( $settings['schema_organization_url'] )
			? $settings['schema_organization_url']
			: home_url( '/' );
		return untrailingslashit( $base ) . '#organization';
	}

	/**
	 * Organization entity.
	 *
	 * @param array  $settings Plugin settings.
	 * @param string $node_id  @id value.
	 * @return array
	 */
	private function build_organization( $settings, $node_id ) {
		$org = array(
			'@type' => 'Organization',
			'@id'   => $node_id,
			'name'  => $settings['schema_organization_name'],
		);
		if ( ! empty( $settings['schema_organization_url'] ) ) {
			$org['url'] = $settings['schema_organization_url'];
		}
		if ( ! empty( $settings['schema_organization_logo'] ) ) {
			$org['logo'] = $settings['schema_organization_logo'];
		}
		$same_as = array_values(
			array_filter(
				array(
					$settings['schema_same_as_facebook'] ?? '',
					$settings['schema_same_as_instagram'] ?? '',
					$settings['schema_same_as_x'] ?? '',
					$settings['schema_same_as_linkedin'] ?? '',
				)
			)
		);
		if ( ! empty( $same_as ) ) {
			$org['sameAs'] = $same_as;
		}
		return self::append_organization_facts( $org, $settings );
	}

	/**
	 * Add description, topics, and a contact point from organization settings.
	 *
	 * @param array $org      Organization node.
	 * @param array $settings Plugin settings.
	 * @return array
	 */
	public static function append_organization_facts( array $org, array $settings ) {
		$description = isset( $settings['schema_organization_description'] ) ? self::plain_faq_text( $settings['schema_organization_description'], 600 ) : '';
		if ( '' !== $description ) {
			$org['description'] = $description;
		}

		$topics = self::topics_from_lines( isset( $settings['schema_organization_knows_about'] ) ? $settings['schema_organization_knows_about'] : '' );
		if ( ! empty( $topics ) ) {
			$org['knowsAbout'] = $topics;
		}

		$email = self::clean_email( isset( $settings['schema_organization_email'] ) ? $settings['schema_organization_email'] : '' );
		$phone = isset( $settings['schema_organization_phone'] ) ? self::clean_phone( $settings['schema_organization_phone'] ) : '';
		if ( '' !== $email || '' !== $phone ) {
			$point = array(
				'@type'       => 'ContactPoint',
				'contactType' => 'customer support',
			);
			if ( '' !== $email ) {
				$point['email'] = $email;
			}
			if ( '' !== $phone ) {
				$point['telephone'] = $phone;
			}
			$org['contactPoint'] = $point;
		}

		return $org;
	}

	/**
	 * One topic per line, bullets stripped.
	 *
	 * @param string $text Raw textarea.
	 * @return string[]
	 */
	public static function topics_from_lines( $text ) {
		$lines = preg_split( '/\r\n|\r|\n/', (string) $text );
		if ( ! is_array( $lines ) ) {
			return array();
		}
		$out = array();
		foreach ( $lines as $line ) {
			$line = self::plain_faq_text( ltrim( (string) $line, "•\-*–— \t" ), 160 );
			if ( '' === $line ) {
				continue;
			}
			$out[] = $line;
			if ( count( $out ) >= 20 ) {
				break;
			}
		}
		return $out;
	}

	/**
	 * Pull an email and a phone number out of a free-text contact line.
	 *
	 * @param string $text Contact text.
	 * @return array{email:string, phone:string}
	 */
	public static function contact_from_text( $text ) {
		$text  = (string) $text;
		$email = '';
		if ( preg_match( '/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $text, $match ) ) {
			$email = self::clean_email( $match[0] );
		}
		$phone = '';
		if ( preg_match( '/\+?[0-9][0-9().\-\s]{6,}[0-9]/', $text, $match ) ) {
			$phone = self::clean_phone( $match[0] );
		}
		return array(
			'email' => $email,
			'phone' => $phone,
		);
	}

	/**
	 * @param mixed $email Raw email.
	 * @return string
	 */
	public static function clean_email( $email ) {
		$email = trim( (string) $email );
		if ( function_exists( 'sanitize_email' ) ) {
			return sanitize_email( $email );
		}
		$valid = filter_var( $email, FILTER_VALIDATE_EMAIL );
		return is_string( $valid ) ? $valid : '';
	}

	/**
	 * @param mixed $phone Raw phone.
	 * @return string
	 */
	public static function clean_phone( $phone ) {
		$phone = trim( (string) preg_replace( '/[^\d+.()\-\s]/', '', (string) $phone ) );
		$phone = trim( (string) preg_replace( '/\s+/', ' ', $phone ) );
		if ( function_exists( 'mb_substr' ) ) {
			return mb_substr( $phone, 0, 40 );
		}
		return substr( $phone, 0, 40 );
	}

	/**
	 * WebSite entity with SearchAction (schema.org-recommended query-input shape).
	 *
	 * @param string      $website_id      @id for this site.
	 * @param string      $home_url        Site front URL (trailing slash).
	 * @param string      $in_language     BCP 47 tag.
	 * @param string|null $organization_id Optional Organization @id for publisher.
	 * @return array
	 */
	private function build_website( $website_id, $home_url, $in_language, $organization_id ) {
		$website = array(
			'@type'           => 'WebSite',
			'@id'             => $website_id,
			'url'             => $home_url,
			'name'            => get_bloginfo( 'name' ),
			'inLanguage'      => $in_language,
			'potentialAction' => array(
				array(
					'@type'       => 'SearchAction',
					'target'      => array(
						'@type'       => 'EntryPoint',
						'urlTemplate' => home_url( '/?s={search_term_string}' ),
					),
					'query-input' => array(
						'@type'         => 'PropertyValueSpecification',
						'valueRequired' => true,
						'valueName'     => 'search_term_string',
					),
				),
			),
		);

		$desc = get_bloginfo( 'description', 'display' );
		if ( is_string( $desc ) && '' !== trim( wp_strip_all_tags( $desc ) ) ) {
			$website['description'] = wp_strip_all_tags( $desc );
		}

		if ( $organization_id ) {
			$website['publisher'] = array( '@id' => $organization_id );
		}

		return $website;
	}

	/**
	 * WebPage (+ Article for posts) and BreadcrumbList with cross-references.
	 *
	 * @param WP_Post     $post            Queried post.
	 * @param string      $website_id      WebSite @id.
	 * @param string      $in_language   BCP 47 tag.
	 * @param string|null $organization_id Optional Organization @id.
	 * @return array List of graph nodes.
	 */
	private function build_singular_nodes( WP_Post $post, $website_id, $in_language, $organization_id ) {
		$url           = get_permalink( $post->ID );
		$breadcrumb_id = $url . '#breadcrumb';
		$page_id       = $url;

		$settings      = Mantis_SEO_Main::get_settings();
		$resolved      = Mantis_SEO_Schema_Types::resolve_for_post( $post, $settings );
		$page_atype    = $resolved['page_type'];
		$article_atype = $resolved['article_type'];
		$emit_article  = $resolved['emit_article'];

		$description = Mantis_SEO_Meta::resolve_post_meta_description( $post );
		$page_name   = Mantis_SEO_Meta::resolve_document_title_for_post( $post );

		$webpage = array(
			'@type'            => $page_atype,
			'@id'              => $page_id,
			'url'              => $url,
			'name'             => $page_name,
			'isPartOf'         => array( '@id' => $website_id ),
			'datePublished'    => get_the_date( 'c', $post ),
			'dateModified'     => get_the_modified_date( 'c', $post ),
			'breadcrumb'       => array( '@id' => $breadcrumb_id ),
			'inLanguage'       => $in_language,
			'potentialAction'  => array(
				array(
					'@type'  => 'ReadAction',
					'target' => array( $url ),
				),
			),
		);

		if ( '' !== $description ) {
			$webpage['description'] = $description;
		}

		$webpage = self::apply_faq_to_webpage(
			$webpage,
			$page_atype,
			self::pairs_from_input( Mantis_SEO_Meta::get_post_meta( $post->ID, 'faq_items' ) )
		);

		$person = $this->author_person( (int) $post->post_author );
		if ( $person ) {
			$webpage['author'] = array( '@id' => $person['@id'] );
		}

		$nodes = array( $webpage );
		if ( $person ) {
			$nodes[] = $person;
		}

		if ( $emit_article ) {
			$article_id = $url . '#article';
			$article    = array(
				'@type'            => $article_atype,
				'@id'              => $article_id,
				'headline'         => get_the_title( $post ),
				'url'              => $url,
				'datePublished'    => get_the_date( 'c', $post ),
				'dateModified'     => get_the_modified_date( 'c', $post ),
				'mainEntityOfPage' => array( '@id' => $page_id ),
			);

			if ( '' !== $description ) {
				$article['description'] = $description;
			}

			if ( $person ) {
				$article['author'] = array( '@id' => $person['@id'] );
			}

			$thumb = get_the_post_thumbnail_url( $post->ID, 'full' );
			if ( $thumb ) {
				$article['image'] = $thumb;
			}

			if ( $organization_id ) {
				$article['publisher'] = array( '@id' => $organization_id );
			}

			$nodes[] = $article;
		}

		$nodes[] = $this->build_breadcrumb_list( $post, $breadcrumb_id );

		return $nodes;
	}

	/**
	 * BreadcrumbList with @id for WebPage.breadcrumb references.
	 *
	 * @param WP_Post $post          Post object.
	 * @param string  $breadcrumb_id Node @id.
	 * @return array
	 */
	private function build_breadcrumb_list( WP_Post $post, $breadcrumb_id ) {
		$items = array(
			array(
				'@type'    => 'ListItem',
				'position' => 1,
				'name'     => __( 'Home', 'mantis-seo' ),
				'item'     => home_url( '/' ),
			),
		);

		// The front page is Home itself: one item, not "Home > Home".
		if ( 'page' === $post->post_type && (int) get_option( 'page_on_front' ) === (int) $post->ID ) {
			return array(
				'@type'           => 'BreadcrumbList',
				'@id'             => $breadcrumb_id,
				'itemListElement' => $items,
			);
		}

		$position = 2;
		if ( 'page' === $post->post_type && $post->post_parent ) {
			$ancestors = get_post_ancestors( $post->ID );
			$ancestors = array_reverse( $ancestors );
			foreach ( $ancestors as $ancestor_id ) {
				$items[] = array(
					'@type'    => 'ListItem',
					'position' => $position++,
					'name'     => get_the_title( $ancestor_id ),
					'item'     => get_permalink( $ancestor_id ),
				);
			}
		}

		$items[] = array(
			'@type'    => 'ListItem',
			'position' => $position,
			'name'     => get_the_title( $post ),
			'item'     => get_permalink( $post->ID ),
		);

		return array(
			'@type'           => 'BreadcrumbList',
			'@id'             => $breadcrumb_id,
			'itemListElement' => $items,
		);
	}

	/**
	 * Person node for the post author, or null when there is no name.
	 *
	 * Website and bio come from the WordPress profile. sameAs URLs come from
	 * the Mantis profile field.
	 *
	 * @param int $author_id User ID.
	 * @return array|null
	 */
	private function author_person( $author_id ) {
		$author_id = (int) $author_id;
		if ( $author_id <= 0 ) {
			return null;
		}
		$same_as = get_user_meta( $author_id, 'mantis_author_same_as', true );
		return self::person_node(
			array(
				'name'        => get_the_author_meta( 'display_name', $author_id ),
				'url'         => get_the_author_meta( 'user_url', $author_id ),
				'description' => get_the_author_meta( 'description', $author_id ),
				'same_as'     => is_string( $same_as ) ? $same_as : '',
				'id'          => get_author_posts_url( $author_id ) . '#person',
			)
		);
	}

	/**
	 * Build a Person node from profile fields.
	 *
	 * @param array $profile name, url, description, same_as, id.
	 * @return array|null
	 */
	public static function person_node( array $profile ) {
		$name = self::plain_faq_text( isset( $profile['name'] ) ? $profile['name'] : '', 200 );
		if ( '' === $name ) {
			return null;
		}
		$person = array(
			'@type' => 'Person',
			'name'  => $name,
		);
		$id = isset( $profile['id'] ) ? trim( (string) $profile['id'] ) : '';
		if ( '' !== $id ) {
			$person['@id'] = $id;
		}
		$url = self::http_url( isset( $profile['url'] ) ? $profile['url'] : '' );
		if ( '' !== $url ) {
			$person['url'] = $url;
		}
		$bio = self::plain_faq_text( isset( $profile['description'] ) ? $profile['description'] : '', 300 );
		if ( '' !== $bio ) {
			$person['description'] = $bio;
		}
		$same = self::same_as_urls( isset( $profile['same_as'] ) ? $profile['same_as'] : '' );
		if ( ! empty( $same ) ) {
			$person['sameAs'] = $same;
		}
		return $person;
	}

	/**
	 * http(s) URLs from a newline-separated list.
	 *
	 * @param string $text Raw profile text.
	 * @return string[]
	 */
	public static function same_as_urls( $text ) {
		$lines = preg_split( '/\r\n|\r|\n/', (string) $text );
		if ( ! is_array( $lines ) ) {
			return array();
		}
		$out = array();
		foreach ( $lines as $line ) {
			$url = self::http_url( $line );
			if ( '' === $url || in_array( $url, $out, true ) ) {
				continue;
			}
			$out[] = $url;
			if ( count( $out ) >= 10 ) {
				break;
			}
		}
		return $out;
	}

	/**
	 * Keep absolute http(s) URLs.
	 *
	 * @param mixed $url Raw URL.
	 * @return string
	 */
	public static function http_url( $url ) {
		$url = trim( (string) $url );
		if ( function_exists( 'esc_url_raw' ) ) {
			$url = esc_url_raw( $url );
		}
		if ( ! is_string( $url ) || '' === $url ) {
			return '';
		}
		if ( ! preg_match( '#^https?://#i', $url ) ) {
			return '';
		}
		return $url;
	}

	/**
	 * Maximum question/answer pairs stored on one URL.
	 */
	const FAQ_PAIR_LIMIT = 30;

	/**
	 * Normalize question/answer pairs from JSON, a list of rows, or empty input.
	 *
	 * @param mixed $value Raw meta, JSON string, or list of rows.
	 * @return array<int, array{question:string, answer:string}>
	 */
	public static function pairs_from_input( $value ) {
		if ( is_string( $value ) ) {
			$trimmed = trim( $value );
			if ( '' === $trimmed ) {
				return array();
			}
			$decoded = json_decode( $trimmed, true );
			$value   = is_array( $decoded ) ? $decoded : array();
		}
		if ( ! is_array( $value ) ) {
			return array();
		}

		$out = array();
		foreach ( $value as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$question = isset( $item['question'] ) ? self::plain_faq_text( $item['question'], 300 ) : '';
			$answer   = isset( $item['answer'] ) ? self::plain_faq_text( $item['answer'], 2000 ) : '';
			if ( '' === $question || '' === $answer ) {
				continue;
			}
			$out[] = array(
				'question' => $question,
				'answer'   => $answer,
			);
			if ( count( $out ) >= self::FAQ_PAIR_LIMIT ) {
				break;
			}
		}
		return $out;
	}

	/**
	 * REST and abilities sanitizer. Empty input is stored as an empty string.
	 *
	 * @param mixed $value Raw value.
	 * @return string JSON array, or empty string when there are no pairs.
	 */
	public static function sanitize_faq_items( $value ) {
		$pairs = self::pairs_from_input( $value );
		if ( empty( $pairs ) ) {
			return '';
		}
		$json = wp_json_encode( $pairs );
		return is_string( $json ) ? $json : '';
	}

	/**
	 * Attach Question / acceptedAnswer nodes when this URL should be an FAQ or Q&A page.
	 *
	 * Default WebPage and explicit FAQPage become FAQPage with every pair.
	 * QAPage keeps that type and uses the first pair as its single main question.
	 * Any other explicit page type is left unchanged.
	 *
	 * @param array  $webpage   WebPage node.
	 * @param string $page_type Resolved page @type before FAQ promotion.
	 * @param array  $pairs     Clean pairs.
	 * @return array
	 */
	public static function apply_faq_to_webpage( array $webpage, $page_type, array $pairs ) {
		$pairs = self::pairs_from_input( $pairs );
		if ( empty( $pairs ) ) {
			return $webpage;
		}

		$questions = array();
		foreach ( $pairs as $pair ) {
			$questions[] = array(
				'@type'          => 'Question',
				'name'           => $pair['question'],
				'acceptedAnswer' => array(
					'@type' => 'Answer',
					'text'  => $pair['answer'],
				),
			);
		}

		if ( 'QAPage' === $page_type ) {
			$webpage['mainEntity'] = $questions[0];
			return $webpage;
		}

		if ( in_array( $page_type, array( 'FAQPage', 'WebPage' ), true ) ) {
			$webpage['@type']      = 'FAQPage';
			$webpage['mainEntity'] = $questions;
		}

		return $webpage;
	}

	/**
	 * Collapse a question or answer to plain text.
	 *
	 * @param mixed $value Raw value.
	 * @param int   $limit Max characters.
	 * @return string
	 */
	private static function plain_faq_text( $value, $limit ) {
		$text = is_string( $value ) ? $value : '';
		if ( function_exists( 'wp_strip_all_tags' ) ) {
			$text = wp_strip_all_tags( $text );
		} else {
			$text = strip_tags( $text );
		}
		$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$text = preg_replace( '/\s+/u', ' ', $text );
		$text = trim( (string) $text );
		if ( '' === $text ) {
			return '';
		}
		if ( function_exists( 'mb_substr' ) ) {
			return mb_substr( $text, 0, $limit );
		}
		return substr( $text, 0, $limit );
	}
}
