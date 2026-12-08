<?php
/**
 * Meta output (title, description, OG, Twitter, etc.).
 *
 * @package Mantis_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Mantis_SEO_Meta
 */
class Mantis_SEO_Meta {

	/**
	 * Meta prefix for post/term meta.
	 *
	 * @var string
	 */
	const META_PREFIX = '_mantis_';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'wp_head', array( $this, 'output_meta' ), 1 );
		add_filter( 'pre_get_document_title', array( $this, 'filter_title' ), 9999 );
		add_filter( 'document_title_parts', array( $this, 'filter_title_parts' ), 9999 );
		add_filter( 'wp_robots', array( $this, 'filter_wp_robots' ), 20 );
		// Mantis prints the canonical link; core's copy would make two.
		remove_action( 'wp_head', 'rel_canonical' );
	}

	/**
	 * Merge Mantis robots rules into WordPress core's robots tag, so the page has one tag.
	 *
	 * @param array $robots Core robots directives.
	 * @return array
	 */
	public function filter_wp_robots( $robots ) {
		if ( is_admin() ) {
			return $robots;
		}
		$meta = $this->get_meta_output();
		if ( in_array( 'noindex', (array) $meta['robots'], true ) ) {
			$robots['noindex'] = true;
			$robots['follow']  = ! in_array( 'nofollow', (array) $meta['robots'], true );
			unset( $robots['max-image-preview'] );
		}
		if ( in_array( 'nofollow', (array) $meta['robots'], true ) ) {
			$robots['nofollow'] = true;
			unset( $robots['follow'] );
		}
		return $robots;
	}

	/**
	 * Output meta tags in head.
	 */
	public function output_meta() {
		$meta = $this->get_meta_output();

		if ( ! empty( $meta['description'] ) ) {
			echo '<meta name="description" content="' . esc_attr( $meta['description'] ) . '">' . "\n";
		}

		// Robots rules are added to core's tag (see filter_wp_robots), not printed twice.

		if ( ! empty( $meta['canonical'] ) ) {
			echo '<link rel="canonical" href="' . esc_url( $meta['canonical'] ) . '">' . "\n";
		}

		$this->output_og( $meta );
		$this->output_twitter( $meta );
		$this->output_verification( $meta );
	}

	/**
	 * Output Open Graph tags.
	 *
	 * @param array $meta Meta data.
	 */
	private function output_og( $meta ) {
		if ( empty( $meta['og'] ) ) {
			return;
		}

		echo "\n<!-- Mantis SEO Open Graph -->\n";
		foreach ( $meta['og'] as $key => $value ) {
			if ( ! empty( $value ) ) {
				// Keys with ":" are full OG namespaces (e.g. article:modified_time).
				$property = ( false !== strpos( $key, ':' ) ) ? $key : 'og:' . $key;
				echo '<meta property="' . esc_attr( $property ) . '" content="' . esc_attr( $value ) . '">' . "\n";
			}
		}
	}

	/**
	 * Output Twitter Card tags.
	 *
	 * @param array $meta Meta data.
	 */
	private function output_twitter( $meta ) {
		if ( empty( $meta['twitter'] ) ) {
			return;
		}

		echo "\n<!-- Mantis SEO X (Twitter Cards) -->\n";
		foreach ( $meta['twitter'] as $key => $value ) {
			if ( ! empty( $value ) ) {
				echo '<meta name="twitter:' . esc_attr( $key ) . '" content="' . esc_attr( $value ) . '">' . "\n";
			}
		}
	}

	/**
	 * Output webmaster verification tags.
	 *
	 * @param array $meta Meta data.
	 */
	private function output_verification( $meta ) {
		$settings = Mantis_SEO_Main::get_settings();

		if ( ! empty( $settings['google_verify'] ) ) {
			echo '<meta name="google-site-verification" content="' . esc_attr( $settings['google_verify'] ) . '">' . "\n";
		}
		if ( ! empty( $settings['bing_verify'] ) ) {
			echo '<meta name="msvalidate.01" content="' . esc_attr( $settings['bing_verify'] ) . '">' . "\n";
		}
	}

	/**
	 * Get meta output for current context.
	 *
	 * @return array
	 */
	private function get_meta_output() {
		static $memo = null;
		if ( null !== $memo && did_action( 'wp' ) ) {
			return $memo;
		}
		$meta = array(
			'description' => '',
			'robots'      => array(),
			'canonical'   => '',
			'og'          => array(),
			'twitter'     => array(),
		);

		$settings = Mantis_SEO_Main::get_settings();

		if ( is_singular() ) {
			$object_id = get_queried_object_id();
			$meta     = $this->get_singular_meta( $object_id, $meta );
		} elseif ( is_category() || is_tag() || is_tax() ) {
			$object_id = get_queried_object_id();
			$meta     = $this->get_taxonomy_meta( $object_id, $meta );
		} elseif ( is_home() && ! is_front_page() && (int) get_option( 'page_for_posts' ) > 0 ) {
			// A dedicated posts page is a page of its own: its own title, description,
			// robots and canonical, not a copy of the home page's.
			$meta = $this->get_singular_meta( (int) get_option( 'page_for_posts' ), $meta );
		} elseif ( is_home() ) {
			// Blog index shown on the front page ("Your latest posts").
			$title_tpl = ! empty( trim( (string) ( $settings['title_home'] ?? '' ) ) )
				? $settings['title_home']
				: '%site_name% - %site_description%';
			$meta['document_title'] = $this->replace_vars( $title_tpl );
			$meta['description']    = $this->replace_vars( $settings['metadesc_home'] );
			if ( is_front_page() ) {
				$meta['canonical'] = home_url( '/' );
			} else {
				$posts_page = (int) get_option( 'page_for_posts' );
				$meta['canonical'] = $posts_page ? get_permalink( $posts_page ) : home_url( '/' );
			}
		} elseif ( is_post_type_archive() ) {
			$meta = $this->get_post_type_archive_meta( $meta );
		} elseif ( is_author() && $settings['noindex_author'] ) {
			$meta['robots'][] = 'noindex';
		} elseif ( is_date() && $settings['noindex_date'] ) {
			$meta['robots'][] = 'noindex';
		} elseif ( is_search() || is_404() ) {
			$meta['robots'][] = 'noindex';
		}

		if ( empty( $meta['robots'] ) ) {
			$meta['robots'] = array( 'index', 'follow' );
		}

		if ( empty( $meta['canonical'] ) && ! is_404() ) {
			$meta['canonical'] = $this->get_canonical_url();
		}

		/**
		 * Filter the SEO meta for the current request (title, description, robots, canonical,
		 * og_* / twitter_* overrides) before Open Graph and X tags are built from it.
		 *
		 * @param array $meta Meta.
		 */
		$meta = apply_filters( 'mantis_seo_meta', $meta );
		if ( ! empty( $meta['document_title'] ) ) {
			$meta['document_title'] = self::tidy( $meta['document_title'] );
		}

		$meta['og'] = $this->build_og( $meta );
		$meta['twitter'] = $this->build_twitter( $meta, $settings );

		if ( did_action( 'wp' ) ) {
			$memo = $meta;
		}
		return $meta;
	}

	/**
	 * Get singular post/page meta.
	 *
	 * @param int   $object_id Post ID.
	 * @param array $meta     Meta array to fill.
	 * @return array
	 */
	private function get_singular_meta( $object_id, $meta ) {
		$post   = get_post( $object_id );
		$settings = Mantis_SEO_Main::get_settings();

		if ( ! $post ) {
			return $meta;
		}

		$meta['document_title'] = $this->replace_vars( self::get_raw_title_template_for_post( $post ), $post );

		$template            = 'post' === $post->post_type ? $settings['metadesc_post'] : $settings['metadesc_page'];
		$meta['description'] = self::choose_meta_description(
			$this->get_post_meta( $object_id, 'description' ),
			$this->get_post_meta( $object_id, 'quotable_answer' ),
			$this->replace_vars( $template, $post )
		);

		$noindex  = $this->get_post_meta( $object_id, 'robots_noindex' );
		$nofollow  = $this->get_post_meta( $object_id, 'robots_nofollow' );
		if ( $noindex ) {
			$meta['robots'][] = 'noindex';
		} else {
			$meta['robots'][] = 'index';
		}
		if ( $nofollow ) {
			$meta['robots'][] = 'nofollow';
		} else {
			$meta['robots'][] = 'follow';
		}

		$canonical = $this->get_post_meta( $object_id, 'canonical' );
		$meta['canonical'] = ! empty( $canonical ) ? $canonical : get_permalink( $object_id );

		$meta['og_title']       = $this->get_post_meta( $object_id, 'og_title' );
		$meta['og_description'] = $this->get_post_meta( $object_id, 'og_description' );
		$meta['og_image']       = $this->get_post_meta( $object_id, 'og_image' );
		$meta['twitter_title']  = $this->get_post_meta( $object_id, 'twitter_title' );
		$meta['twitter_description'] = $this->get_post_meta( $object_id, 'twitter_description' );
		$meta['twitter_image']  = $this->get_post_meta( $object_id, 'twitter_image' );

		return $meta;
	}

	/**
	 * Title and description for a public post type archive.
	 *
	 * Canonical is left empty on purpose. The shared helper adds /page/2/
	 * (and the unpaged archive URL) so pagination is not collapsed to page 1.
	 *
	 * @param array $meta Meta array to fill.
	 * @return array
	 */
	private function get_post_type_archive_meta( $meta ) {
		$post_type = get_queried_object();
		if ( ! $post_type instanceof WP_Post_Type ) {
			return $meta;
		}

		$settings = Mantis_SEO_Main::get_settings();
		$saved    = array();
		if ( isset( $settings['post_type_archives'][ $post_type->name ] ) && is_array( $settings['post_type_archives'][ $post_type->name ] ) ) {
			$saved = $settings['post_type_archives'][ $post_type->name ];
		}

		$meta['document_title'] = $this->replace_vars( self::archive_title_template( $saved['title'] ?? '' ) );

		$description = isset( $saved['description'] ) ? trim( (string) $saved['description'] ) : '';
		if ( '' !== $description ) {
			$meta['description'] = $this->replace_vars( $description );
		}

		if ( ! empty( $saved['noindex'] ) ) {
			$meta['robots'] = array( 'noindex', 'follow' );
		} else {
			$meta['robots'] = array( 'index', 'follow' );
		}

		return $meta;
	}

	/**
	 * Default title template for a post type archive with no saved title.
	 *
	 * @return string
	 */
	public static function default_archive_title_template() {
		return '%archive_title% %separator% %site_name%';
	}

	/**
	 * Title template for a post type archive. Blank settings use the default.
	 *
	 * @param string $saved Saved template.
	 * @return string
	 */
	public static function archive_title_template( $saved ) {
		$saved = trim( (string) $saved );
		if ( '' === $saved ) {
			return self::default_archive_title_template();
		}
		return $saved;
	}

	/**
	 * Public post types that have an archive page.
	 *
	 * `has_archive` may be boolean true or a slug string. A query for
	 * `'has_archive' => true` misses the string form, so this checks the flag itself.
	 *
	 * @return array<string, WP_Post_Type>
	 */
	public static function get_public_archive_post_types() {
		$types = get_post_types( array( 'public' => true ), 'objects' );
		$out   = array();
		foreach ( $types as $type ) {
			if ( ! $type instanceof WP_Post_Type || empty( $type->has_archive ) ) {
				continue;
			}
			$out[ $type->name ] = $type;
		}
		uasort(
			$out,
			static function ( $a, $b ) {
				$left  = isset( $a->labels->name ) ? (string) $a->labels->name : $a->name;
				$right = isset( $b->labels->name ) ? (string) $b->labels->name : $b->name;
				return strcasecmp( $left, $right );
			}
		);
		return $out;
	}

	/**
	 * Get taxonomy term meta for output.
	 *
	 * @param int   $term_id Term ID.
	 * @param array $meta    Meta array to fill.
	 * @return array
	 */
	private function get_taxonomy_meta( $term_id, $meta ) {
		$settings = Mantis_SEO_Main::get_settings();
		$title       = self::get_term_meta( $term_id, 'title' );
		$description = self::get_term_meta( $term_id, 'description' );

		if ( ! empty( trim( (string) $title ) ) ) {
			$meta['document_title'] = $title;
		}
		if ( ! empty( $description ) ) {
			$meta['description'] = $description;
		}

		$meta['robots'] = array( 'index', 'follow' );

		// Global noindex for category/tag archives.
		if ( is_category() && ! empty( $settings['noindex_category'] ) ) {
			$meta['robots'] = array( 'noindex', 'follow' );
		} elseif ( is_tag() && ! empty( $settings['noindex_tag'] ) ) {
			$meta['robots'] = array( 'noindex', 'follow' );
		}

		// Per-term noindex/nofollow (overrides global when set).
		$term_noindex  = self::get_term_meta( $term_id, 'robots_noindex' );
		$term_nofollow = self::get_term_meta( $term_id, 'robots_nofollow' );
		if ( $term_noindex || $term_nofollow ) {
			$meta['robots'] = array(
				$term_noindex ? 'noindex' : 'index',
				$term_nofollow ? 'nofollow' : 'follow',
			);
		}

		$term_link = get_term_link( $term_id );
		$meta['canonical'] = ( ! is_wp_error( $term_link ) && is_string( $term_link ) ) ? $term_link : '';

		return $meta;
	}

	/**
	 * Featured image URL for the main queried singular post (memoized per request).
	 *
	 * @return string URL or empty.
	 */
	private function get_queried_post_thumbnail_url() {
		if ( ! is_singular() ) {
			return '';
		}
		static $memo = null;
		if ( null !== $memo ) {
			return $memo;
		}
		$id = get_queried_object_id();
		$url = $id ? get_the_post_thumbnail_url( $id, 'full' ) : '';
		$memo = $url ? (string) $url : '';
		return $memo;
	}

	/**
	 * Build OG array.
	 *
	 * @param array $meta Meta data.
	 * @return array
	 */
	private function build_og( $meta ) {
		$settings = Mantis_SEO_Main::get_settings();

		$og_title = ! empty( $meta['og_title'] ) ? $meta['og_title'] : ( ! empty( $meta['document_title'] ) ? $meta['document_title'] : '' );
		$og = array(
			'locale'      => get_locale(),
			// Match schema: Article only for post type "post"; pages/CPTs use WebPage → og:website.
			'type'        => is_singular( 'post' ) ? 'article' : 'website',
			'site_name'   => get_bloginfo( 'name' ),
			'title'       => $og_title,
			'description' => ! empty( $meta['og_description'] ) ? $meta['og_description'] : ( ! empty( $meta['description'] ) ? $meta['description'] : get_bloginfo( 'description' ) ),
			'url'         => ! empty( $meta['canonical'] ) ? $meta['canonical'] : $this->get_canonical_url(),
			'image'       => $this->pick_image( array( $meta['og_image'] ?? '', $this->get_queried_post_thumbnail_url(), $meta['twitter_image'] ?? '', $settings['og_default_image'] ?? '' ) ),
		);

		if ( is_singular() ) {
			// article:* timestamps only when og:type is article (posts).
			if ( is_singular( 'post' ) ) {
				$post = get_post( get_queried_object_id() );
				if ( $post ) {
					$published = get_the_date( 'c', $post );
					$modified  = get_the_modified_date( 'c', $post );
					if ( $published ) {
						$og['article:published_time'] = $published;
					}
					if ( $modified ) {
						$og['article:modified_time'] = $modified;
					}
				}
			}
		}

		return $og;
	}

	/**
	 * Build Twitter array.
	 *
	 * @param array $meta     Meta data.
	 * @param array $settings Settings.
	 * @return array
	 */
	private function build_twitter( $meta, $settings ) {
		$twitter_title = ! empty( $meta['twitter_title'] ) ? $meta['twitter_title'] : ( ! empty( $meta['document_title'] ) ? $meta['document_title'] : '' );
		$twitter = array(
			'card'        => $settings['twitter_card_type'],
			'title'       => $twitter_title,
			'description' => ! empty( $meta['twitter_description'] ) ? $meta['twitter_description'] : ( ! empty( $meta['description'] ) ? $meta['description'] : get_bloginfo( 'description' ) ),
			'image'       => $this->pick_image( array( $meta['twitter_image'] ?? '', $meta['og_image'] ?? '', $this->get_queried_post_thumbnail_url(), $settings['og_default_image'] ?? '' ) ),
		);

		return $twitter;
	}

	/**
	 * First usable image from a list of candidates (URLs or attachment IDs).
	 * An attachment ID that doesn't exist on this site (e.g. pushed from another
	 * install) is skipped instead of producing an empty tag.
	 *
	 * @param array $candidates In priority order.
	 * @return string URL or empty.
	 */
	private function pick_image( $candidates ) {
		foreach ( $candidates as $candidate ) {
			if ( is_numeric( $candidate ) && (int) $candidate > 0 ) {
				$url = wp_get_attachment_image_url( (int) $candidate, 'full' );
				if ( $url ) {
					return (string) $url;
				}
				continue;
			}
			if ( is_string( $candidate ) && '' !== trim( $candidate ) ) {
				return trim( $candidate );
			}
		}
		return '';
	}

	/**
	 * Filter document title.
	 *
	 * @param string $title Document title.
	 * @return string
	 */
	public function filter_title( $title ) {
		$meta = $this->get_meta_output();
		if ( ! empty( $meta['document_title'] ) ) {
			return $meta['document_title'];
		}
		if ( is_singular() ) {
			$post = get_post( get_queried_object_id() );
			if ( ! $post ) {
				return $title;
			}
			return $this->replace_vars( self::get_raw_title_template_for_post( $post ), $post );
		}
		if ( is_category() || is_tag() || is_tax() ) {
			$custom = self::get_term_meta( get_queried_object_id(), 'title' );
			if ( ! empty( trim( (string) $custom ) ) ) {
				return $custom;
			}
			return $title;
		}
		if ( is_home() ) {
			$settings = Mantis_SEO_Main::get_settings();
			$template = ! empty( trim( (string) ( $settings['title_home'] ?? '' ) ) ) ? $settings['title_home'] : '%site_name% - %site_description%';
			return $this->replace_vars( $template );
		}
		if ( is_post_type_archive() ) {
			$post_type = get_queried_object();
			if ( $post_type instanceof WP_Post_Type ) {
				$settings = Mantis_SEO_Main::get_settings();
				$saved    = '';
				if ( isset( $settings['post_type_archives'][ $post_type->name ]['title'] ) ) {
					$saved = $settings['post_type_archives'][ $post_type->name ]['title'];
				}
				return $this->replace_vars( self::archive_title_template( $saved ) );
			}
		}
		return $title;
	}

	/**
	 * Filter document title parts.
	 *
	 * @param array $parts Title parts.
	 * @return array
	 */
	public function filter_title_parts( $parts ) {
		$meta = $this->get_meta_output();
		if ( ! empty( $meta['document_title'] ) ) {
			return array( 'title' => $meta['document_title'] );
		}
		if ( is_singular() ) {
			$post = get_post( get_queried_object_id() );
			if ( ! $post ) {
				return $parts;
			}
			$parts['title'] = $this->replace_vars( self::get_raw_title_template_for_post( $post ), $post );
			unset( $parts['tagline'], $parts['site'] );
		} elseif ( is_category() || is_tag() || is_tax() ) {
			$custom = self::get_term_meta( get_queried_object_id(), 'title' );
			if ( ! empty( trim( (string) $custom ) ) ) {
				$parts['title'] = $custom;
				unset( $parts['tagline'], $parts['site'] );
			}
		} elseif ( is_home() ) {
			$settings = Mantis_SEO_Main::get_settings();
			$template = ! empty( trim( (string) ( $settings['title_home'] ?? '' ) ) ) ? $settings['title_home'] : '%site_name% - %site_description%';
			$parts['title'] = $this->replace_vars( $template );
			unset( $parts['tagline'], $parts['site'] );
		} elseif ( is_post_type_archive() ) {
			$post_type = get_queried_object();
			if ( $post_type instanceof WP_Post_Type ) {
				$settings = Mantis_SEO_Main::get_settings();
				$saved    = '';
				if ( isset( $settings['post_type_archives'][ $post_type->name ]['title'] ) ) {
					$saved = $settings['post_type_archives'][ $post_type->name ]['title'];
				}
				$parts['title'] = $this->replace_vars( self::archive_title_template( $saved ) );
				unset( $parts['tagline'], $parts['site'] );
			}
		}
		return $parts;
	}

	/**
	 * Get post meta value.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $key     Meta key (without prefix).
	 * @return string
	 */
	public static function get_post_meta( $post_id, $key ) {
		$value = get_post_meta( $post_id, self::META_PREFIX . $key, true );
		return is_string( $value ) ? $value : '';
	}

	/**
	 * Resolved SEO document title for a post (matches front-end title output).
	 *
	 * @param WP_Post $post Post object.
	 * @return string
	 */
	public static function resolve_document_title_for_post( WP_Post $post ) {
		return self::replace_vars_for_preview( self::get_raw_title_template_for_post( $post ), $post );
	}

	/**
	 * Raw SEO title template for a post (custom meta or global template).
	 *
	 * @param WP_Post $post Post.
	 * @return string
	 */
	public static function get_raw_title_template_for_post( WP_Post $post ) {
		$custom = self::get_post_meta( $post->ID, 'title' );
		if ( ! empty( trim( (string) $custom ) ) ) {
			return $custom;
		}
		$settings = Mantis_SEO_Main::get_settings();
		$template = 'post' === $post->post_type ? $settings['title_post'] : $settings['title_page'];
		return ! empty( trim( (string) $template ) ) ? $template : '%post_title% %page% %separator% %site_name%';
	}

	/**
	 * Resolved meta description for a post (matches meta description output).
	 *
	 * @param WP_Post $post Post object.
	 * @return string Plain text.
	 */
	public static function resolve_post_meta_description( WP_Post $post ) {
		$settings = Mantis_SEO_Main::get_settings();
		$template = 'post' === $post->post_type ? $settings['metadesc_post'] : $settings['metadesc_page'];
		return self::choose_meta_description(
			self::get_post_meta( $post->ID, 'description' ),
			self::get_post_meta( $post->ID, 'quotable_answer' ),
			self::replace_vars_for_preview( $template, $post )
		);
	}

	/**
	 * Meta description: custom SEO description, then the quotable answer, then the template.
	 *
	 * @param string $custom   SEO description override.
	 * @param string $quotable Quotable answer.
	 * @param string $template Resolved template.
	 * @return string Plain text.
	 */
	public static function choose_meta_description( $custom, $quotable, $template ) {
		foreach ( array( $custom, $quotable, $template ) as $candidate ) {
			$candidate = trim( wp_strip_all_tags( (string) $candidate ) );
			if ( '' !== $candidate ) {
				return $candidate;
			}
		}
		return '';
	}

	/**
	 * Get term meta value.
	 *
	 * @param int    $term_id Term ID.
	 * @param string $key     Meta key (without prefix).
	 * @return string
	 */
	public static function get_term_meta( $term_id, $key ) {
		$value = get_term_meta( $term_id, self::META_PREFIX . $key, true );
		return is_string( $value ) ? $value : '';
	}

	/**
	 * Replace variables in string.
	 *
	 * @param string   $str  String with placeholders.
	 * @param WP_Post  $post Optional post object.
	 * @return string
	 */
	private function replace_vars( $str, $post = null ) {
		if ( empty( $str ) ) {
			return '';
		}
		$r = self::build_replacements_map( $post, true );
		return self::tidy( str_replace( array_keys( $r ), array_values( $r ), $str ) );
	}

	/**
	 * Collapse the spaces an empty variable leaves behind, and drop a dangling separator.
	 *
	 * "%post_title% %page% %separator% %site_name%" with no page number
	 * would otherwise render "About  | Site" with two spaces. An empty tagline
	 * in "%site_name% %separator% %site_description%" would leave "Site |".
	 *
	 * @param string $str Resolved string.
	 * @return string
	 */
	private static function tidy( $str ) {
		$str = trim( (string) preg_replace( '/[ \t]{2,}/u', ' ', (string) $str ) );
		return trim( (string) preg_replace( '/\s*[-|–—·:]\s*$/u', '', $str ) );
	}

	/**
	 * Build %var% replacement map.
	 *
	 * @param WP_Post|null $post                 Optional post.
	 * @param bool         $include_pagination  Whether to resolve %page% from the main query (front-end only).
	 * @return array
	 */
	private static function build_replacements_map( $post = null, $include_pagination = false ) {
		$replacements = array(
			'%site_name%'        => get_bloginfo( 'name' ),
			'%site_description%' => get_bloginfo( 'description' ),
			'%sitename%'         => get_bloginfo( 'name' ),
			'%sitedesc%'         => get_bloginfo( 'description' ),
			'%separator%'        => '|',
			'%date%'             => date_i18n( get_option( 'date_format' ) ),
		);

		if ( $include_pagination ) {
			$paged = get_query_var( 'paged' ) ? (int) get_query_var( 'paged' ) : ( get_query_var( 'page' ) ? (int) get_query_var( 'page' ) : 0 );
			$replacements['%page%'] = '';
			if ( $paged > 0 ) {
				global $wp_query;
				$max = isset( $wp_query->max_num_pages ) ? (int) $wp_query->max_num_pages : 1;
				$replacements['%page%'] = sprintf( /* translators: 1: current page, 2: total pages */ __( 'Page %1$d of %2$d', 'mantis-seo' ), $paged, $max );
			}
		} else {
			$replacements['%page%'] = '';
		}

		if ( $post instanceof WP_Post ) {
			$post_title = $post->post_title;
			if ( '' === trim( (string) $post_title ) ) {
				$post_title = __( 'No title', 'mantis-seo' );
			}
			$replacements['%post_title%'] = $post_title;
			$replacements['%title%']      = $post_title;
			$replacements['%excerpt%']    = has_excerpt( $post->ID ) ? get_the_excerpt( $post ) : wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 30 );
		}

		$settings = Mantis_SEO_Main::get_settings();
		if ( isset( $settings['separator'] ) ) {
			$replacements['%separator%'] = $settings['separator'];
		}

		if ( function_exists( 'is_post_type_archive' ) && is_post_type_archive() ) {
			$post_type = get_queried_object();
			if ( $post_type instanceof WP_Post_Type ) {
				$plural = ( isset( $post_type->labels->name ) && is_string( $post_type->labels->name ) && '' !== $post_type->labels->name )
					? $post_type->labels->name
					: $post_type->name;
				$archive_title = $plural;
				if ( function_exists( 'post_type_archive_title' ) ) {
					$filtered = post_type_archive_title( '', false );
					if ( is_string( $filtered ) && '' !== trim( $filtered ) ) {
						$archive_title = $filtered;
					}
				}
				$replacements['%archive_title%'] = $archive_title;
				$replacements['%pt_plural%']     = $plural;
			}
		}

		return $replacements;
	}

	/**
	 * Replace variables for preview output (public, for metabox/settings).
	 *
	 * @param string   $str  String with placeholders.
	 * @param WP_Post  $post Optional post object.
	 * @return string
	 */
	public static function replace_vars_for_preview( $str, $post = null ) {
		if ( empty( $str ) ) {
			return '';
		}
		$replacements = self::get_replacements_for_preview( $post );
		return self::tidy( str_replace( array_keys( $replacements ), array_values( $replacements ), $str ) );
	}

	/**
	 * Get replacement map for use in JavaScript (e.g. live preview).
	 *
	 * @param WP_Post|null $post Optional post object.
	 * @return array Map of %var% => replacement value.
	 */
	public static function get_replacements_for_preview( $post = null ) {
		return self::build_replacements_map( $post, false );
	}

	/**
	 * Human-readable labels for SEO template variables (for UI pills).
	 *
	 * @return array Map of %var% => label.
	 */
	public static function get_variable_labels() {
		return array(
			'%post_title%'       => __( 'Post Title', 'mantis-seo' ),
			'%title%'            => __( 'Post Title', 'mantis-seo' ),
			'%site_name%'        => __( 'Site Title', 'mantis-seo' ),
			'%sitename%'         => __( 'Site Title', 'mantis-seo' ),
			'%site_description%' => __( 'Site Description', 'mantis-seo' ),
			'%sitedesc%'         => __( 'Site Description', 'mantis-seo' ),
			'%separator%'        => __( 'Separator', 'mantis-seo' ),
			'%page%'             => __( 'Page', 'mantis-seo' ),
			'%date%'             => __( 'Date', 'mantis-seo' ),
			'%excerpt%'          => __( 'Excerpt', 'mantis-seo' ),
			'%archive_title%'    => __( 'Archive Title', 'mantis-seo' ),
			'%pt_plural%'        => __( 'Plural Label', 'mantis-seo' ),
		);
	}

	/**
	 * Variables shown in Insert dropdowns (one entry per concept; aliases omitted).
	 *
	 * @return array Map of %var% => label.
	 */
	public static function get_variable_dropdown_options() {
		return array(
			'%post_title%'       => __( 'Post Title', 'mantis-seo' ),
			'%site_name%'        => __( 'Site Title', 'mantis-seo' ),
			'%site_description%' => __( 'Site Description', 'mantis-seo' ),
			'%separator%'        => __( 'Separator', 'mantis-seo' ),
			'%page%'             => __( 'Page', 'mantis-seo' ),
			'%date%'             => __( 'Date', 'mantis-seo' ),
			'%excerpt%'          => __( 'Excerpt', 'mantis-seo' ),
		);
	}

	/**
	 * Insert menu for post type archive templates: archive variables, then the shared ones.
	 *
	 * @return array Map of %var% => label.
	 */
	public static function get_archive_variable_dropdown_options() {
		return array(
			'%archive_title%' => __( 'Archive Title', 'mantis-seo' ),
			'%pt_plural%'     => __( 'Plural Label', 'mantis-seo' ),
		) + self::get_variable_dropdown_options();
	}

	/**
	 * Get canonical URL for current request.
	 *
	 * @return string
	 */
	private function get_canonical_url() {
		if ( function_exists( 'wp_get_canonical_url' ) && is_singular() ) {
			$id = get_queried_object_id();
			if ( $id ) {
				$url = wp_get_canonical_url( $id );
				if ( ! empty( $url ) ) {
					return $url;
				}
			}
		}

		$paged = get_query_var( 'paged' ) ? (int) get_query_var( 'paged' ) : 0;
		$page  = get_query_var( 'page' ) ? (int) get_query_var( 'page' ) : 0;
		$p     = max( $paged, $page );
		if ( $p > 1 ) {
			$paginated = get_pagenum_link( $p, false );
			if ( ! empty( $paginated ) ) {
				return $paginated;
			}
		}

		global $wp;
		$request = isset( $wp->request ) && is_string( $wp->request ) ? $wp->request : '';
		if ( '' === $request ) {
			return home_url( '/' );
		}
		return home_url( user_trailingslashit( $request ) );
	}
}
