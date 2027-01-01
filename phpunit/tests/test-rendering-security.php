<?php

use WebberZone\Top_Ten\Frontend\Display;

/**
 * @group security
 */
class Test_Top_Ten_Rendering_Security extends WP_UnitTestCase {

	private $post_id;

	public function set_up() {
		parent::set_up();
		\WebberZone\Top_Ten\Admin\Activator::create_tables();
		$this->post_id = self::factory()->post->create(
			array(
				'post_status' => 'publish',
				'post_title'  => 'Security fixture',
			)
		);
		add_filter( 'get_tptn_posts', array( $this, 'fixture_posts' ) );
	}

	public function fixture_posts() {
		return array( get_post( $this->post_id ) );
	}

	private function render_popular_block( array $args ) {
		return do_blocks(
			'<!-- wp:top-10/popular-posts ' . wp_json_encode(
				array(
					'other_attributes' => http_build_query(
						array_merge(
							array(
								'cache'   => 0,
								'heading' => 0,
							),
							$args
						)
					),
				)
			) . ' /-->'
		);
	}

	private function assert_safe_html( $html ) {
		$this->assertStringContainsString( 'Security fixture', $html );
		$document = new DOMDocument();
		$previous = libxml_use_internal_errors( true );
		try {
			$document->loadHTML( $html );
		} finally {
			libxml_clear_errors();
			libxml_use_internal_errors( $previous );
		}
		$xpath = new DOMXPath( $document );
		$this->assertSame( 0, $xpath->query( '//script | //*[@onmouseover or @onerror or @onfocus]' )->length, $html );
		return $xpath;
	}

	public function test_block_wrapper_classes_cannot_create_attributes() {
		$html = $this->render_popular_block(
			array(
				'is_widget'   => true,
				'instance_id' => '1" onmouseover="alert(1)',
				'extra_class' => 'safe" onfocus="alert(1)',
			)
		);
		$this->assert_safe_html( $html );
	}

	public function test_wrapper_is_escaped_after_class_filters() {
		$filter = static function ( $classes ) {
			return $classes . '" onmouseover="alert(1)';
		};
		add_filter( 'tptn_post_class', $filter );
		try {
			$this->assert_safe_html( Display::pop_posts( array( 'cache' => false ) ) );
		} finally {
			remove_filter( 'tptn_post_class', $filter );
		}
	}

	public function test_block_array_dimensions_cannot_create_attributes() {
		$captured = null;
		$filter   = static function ( $args ) use ( &$captured ) {
			$captured = $args;
			return $args;
		};
		add_filter( 'tptn_block_options', $filter );

		try {
			$html = $this->render_popular_block(
				array(
					'thumb_size' => array( 120, 90 ),
					'limit'      => 3,
					'post_status' => 'publish',
					'date_query' => array( array( 'year' => 2024 ) ),
				)
			);
			$block_args = $captured;
			$this->render_popular_block( array( 'post_status' => array( 'publish' ) ) );
		} finally {
			remove_filter( 'tptn_block_options', $filter );
		}

		$this->assert_safe_html( $html );
		$this->assertSame( tptn_get_settings_with_defaults()['thumb_size'], $block_args['thumb_size'] );
		$this->assertSame( '3', $block_args['limit'] );
		$this->assertArrayNotHasKey( 'date_query', $block_args );
		$this->assertArrayNotHasKey( 'post_status', $captured );
		$query = new \WebberZone\Top_Ten\Top_Ten_Core_Query( $block_args );
		$this->assertSame( array( 'publish' ), $query->query_args['post_status'] );

		add_filter( 'shortcode_atts_top-10', $filter );
		try {
			$html = do_shortcode( '[tptn_list post_status="publish" cache="0"]' );
		} finally {
			remove_filter( 'shortcode_atts_top-10', $filter );
		}
		$this->assert_safe_html( $html );
		$query = new \WebberZone\Top_Ten\Top_Ten_Core_Query( $captured );
		$this->assertSame( array( 'publish' ), $query->query_args['post_status'] );
	}

	public function test_locked_posts_do_not_expose_body_images() {
		wp_update_post(
			array(
				'ID'            => $this->post_id,
				'post_password' => 'secret',
				'post_content'  => '<img src="https://example.org/secret-body-image.jpg" />',
			)
		);
		wp_set_current_user( 0 );
		$html = $this->render_popular_block(
			array(
				'post_thumb_op' => 'inline',
				'tptn_styles'   => 'no_style',
				'scan_images'   => true,
			)
		);
		$this->assertStringNotContainsString( 'secret-body-image', $html );
	}

	public function test_unlocked_excerpt_is_not_cached_for_other_visitors() {
		wp_update_post(
			array(
				'ID'            => $this->post_id,
				'post_password' => 'secret',
				'post_excerpt'  => 'secretcachedexcerpt',
			)
		);
		wp_set_current_user( 0 );
		require_once ABSPATH . WPINC . '/class-phpass.php';
		$hasher   = new PasswordHash( 8, true );
		$cookie   = 'wp-postpass_' . COOKIEHASH;
		$previous = $_COOKIE[ $cookie ] ?? null;
		$args     = array(
			'cache'          => true,
			'show_excerpt'   => true,
			'excerpt_length' => 20,
		);
		try {
			unset( $_COOKIE[ $cookie ] );
			$this->assertStringNotContainsString( 'secretcachedexcerpt', Display::pop_posts( $args ) );
			$_COOKIE[ $cookie ] = $hasher->HashPassword( 'secret' );
			$this->assertStringContainsString( 'secretcachedexcerpt', Display::pop_posts( $args ) );
			unset( $_COOKIE[ $cookie ] );
			$this->assertStringNotContainsString( 'secretcachedexcerpt', Display::pop_posts( $args ) );
		} finally {
			if ( null === $previous ) {
				unset( $_COOKIE[ $cookie ] );
			} else {
				$_COOKIE[ $cookie ] = $previous;
			}
		}
	}

	public function test_adding_password_invalidates_cached_excerpt() {
		wp_update_post(
			array(
				'ID'           => $this->post_id,
				'post_excerpt' => 'newlyprotectedexcerpt',
			)
		);
		wp_set_current_user( 0 );
		$args = array(
			'cache'          => true,
			'show_excerpt'   => true,
			'excerpt_length' => 20,
		);
		$this->assertStringContainsString( 'newlyprotectedexcerpt', Display::pop_posts( $args ) );
		wp_update_post(
			array(
				'ID'            => $this->post_id,
				'post_password' => 'secret',
			)
		);
		$this->assertStringNotContainsString( 'newlyprotectedexcerpt', Display::pop_posts( $args ) );
	}

	public function test_block_markup_and_thumbnail_urls_are_safe() {
		$html = $this->render_popular_block(
			array(
				'heading'            => true,
				'title'              => '<h3 onmouseover="alert(1)">Heading</h3>',
				'before_list'        => '<ul onfocus="alert(1)">',
				'post_thumb_op'      => 'inline',
				'tptn_styles'        => 'no_style',
				'thumb_default'      => 'javascript:alert(1)',
				'thumb_default_show' => true,
				'scan_images'        => false,
			)
		);
		$this->assert_safe_html( $html );
		$this->assertStringNotContainsString( 'javascript:', $html );
	}

	public function test_post_count_preserves_text_and_restricts_svg_references() {
		$render = function ( array $attributes ) {
			$block = new WP_Block(
				parse_blocks( '<!-- wp:top-10/post-count ' . serialize_block_attributes( $attributes ) . ' /-->' )[0],
				array( 'postId' => $this->post_id )
			);
			return $block->render();
		};
		$text  = '<a title=" xlink:href=">one"two" autofocus onfocus="alert(1)" data-marker="text">end</a>';
		foreach ( array( 'textAdvanced', 'textBefore', 'textAfter', 'svgCode' ) as $field ) {
			$attributes = array(
				'advancedMode' => 'textAdvanced' === $field,
				$field         => $text,
			);
			$html       = $render( $attributes );
			$tags       = new WP_HTML_Tag_Processor( $html );
			$this->assertTrue( $tags->next_tag( 'a' ), $field );
			$this->assertNull( $tags->get_attribute( 'autofocus' ), $field );
			$this->assertNull( $tags->get_attribute( 'onfocus' ), $field );
			$this->assertNull( $tags->get_attribute( 'data-marker' ), $field );
			$this->assertStringContainsString( wp_kses_post( $text ), $html, $field );
		}

		$svg  = '<svg><use xlink:href="#icon"/><image xlink:href="https://example.org/image.svg"/></svg>';
		$html = $render( array( 'svgCode' => $svg ) );
		$tags = new WP_HTML_Tag_Processor( $html );
		$this->assertTrue( $tags->next_tag( 'use' ) );
		$this->assertSame( '#icon', $tags->get_attribute( 'xlink:href' ) );
		$this->assertTrue( $tags->next_tag( 'image' ) );
		$this->assertNull( $tags->get_attribute( 'xlink:href' ) );
	}

	/**
	 * Content arguments that could probe protected custom fields are removed.
	 *
	 * @dataProvider protected_meta_args
	 *
	 * @param array $args Content arguments.
	 */
	public function test_content_cannot_query_protected_meta( array $args ) {
		$clean = \WebberZone\Top_Ten\Util\Helpers::sanitize_content_args( $args );

		$this->assertStringNotContainsString( '_secret', (string) wp_json_encode( $clean ) );
		$this->assertStringNotContainsString( 'guess', (string) wp_json_encode( $clean ) );
	}

	/**
	 * Arguments targeting a protected key.
	 *
	 * @return array
	 */
	public function protected_meta_args() {
		$clause = array(
			'key'   => '_secret',
			'value' => 'guess',
		);

		return array(
			'key and value' => array(
				array(
					'meta_key'   => '_secret',
					'meta_value' => 'guess',
				),
			),
			'value only'    => array( array( 'meta_value' => 'guess' ) ),
			'zero key'      => array(
				array(
					'meta_key'   => '0',
					'meta_value' => 'guess',
				),
			),
			'date column'   => array( array( 'date_query' => array( array( 'column' => 'posts._secret' ) ) ) ),
			'password'      => array( array( 'post_password' => 'guess' ) ),
			'nested query'  => array( array( 'meta_query' => array( array( $clause ) ) ) ),
		);
	}

	/**
	 * Content may hide protected posts but not ask for them.
	 */
	public function test_content_can_only_exclude_password_protected_posts() {
		$helpers = \WebberZone\Top_Ten\Util\Helpers::class;

		$this->assertSame( array( 'has_password' => '0' ), $helpers::sanitize_content_args( array( 'has_password' => '0' ) ) );
		$this->assertSame( array(), $helpers::sanitize_content_args( array( 'has_password' => '1' ) ) );
	}
}
