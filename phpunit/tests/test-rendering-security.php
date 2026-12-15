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

	/**
	 * @dataProvider contributor_payloads
	 */
	public function test_contributor_saved_content_is_inert( $content ) {
		$user = self::factory()->user->create( array( 'role' => 'contributor' ) );
		wp_set_current_user( $user );
		kses_init();
		$id = wp_insert_post(
			wp_slash(
				array(
					'post_title'   => 'Contributor draft',
					'post_status'  => 'draft',
					'post_author'  => $user,
					'post_content' => $content,
				)
			)
		);
		wp_set_current_user( 0 );
		kses_init();
		$html = do_shortcode( do_blocks( get_post( $id )->post_content ) );

		$this->assertStringContainsString( 'Security fixture', $html );
		$this->assertDoesNotMatchRegularExpression( '/<script|\son\w+\s*=|javascript:|<style|<iframe/i', $html );
	}

	public static function contributor_payloads() {
		$other = rawurlencode( '<script>alert(1)</script><li onclick=alert(1)>' );
		return array(
			'shortcode wrapper' => array( "[tptn_list cache=0 before_list='<ul onclick=alert(1)><script>alert(1)</script>' extra_class='x\" onmouseover=\"alert(1)']" ),
			'block wrappers'    => array( '<!-- wp:top-10/popular-posts {"other_attributes":"cache=0&before_list=' . $other . '&after_list_item=' . $other . '"} /-->' ),
			'block className'   => array( '<!-- wp:top-10/popular-posts {"className":"x\" onmouseover=\"alert(1)","other_attributes":"cache=0"} /-->' ),
		);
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
		$this->assertStringContainsString( 'tptn_posts_widget-', $html );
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
		foreach ( array( 'html', 'css' ) as $mode ) {
			$html   = $this->render_popular_block(
				array(
					'thumb_size'         => array( '150" onerror="alert(1)', '90" onmouseover="alert(1)' ),
					'thumb_html'         => $mode,
					'post_thumb_op'      => 'inline',
					'tptn_styles'        => 'no_style',
					'thumb_default'      => 'https://example.org/security-fixture.jpg',
					'thumb_default_show' => true,
					'scan_images'        => false,
				)
			);
			$xpath  = $this->assert_safe_html( $html );
			$images = $xpath->query( '//img' );
			$this->assertGreaterThan( 0, $images->length );
			$this->assertStringNotContainsString( 'alert(1)', $html );
			if ( 'html' === $mode ) {
				$this->assertSame( '150', $images->item( 0 )->getAttribute( 'width' ) );
				$this->assertSame( '90', $images->item( 0 )->getAttribute( 'height' ) );
			} else {
				$this->assertStringContainsString( 'max-width:150px', $images->item( 0 )->getAttribute( 'style' ) );
				$this->assertStringContainsString( 'max-height:90px', $images->item( 0 )->getAttribute( 'style' ) );
			}
		}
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
		$block = (object) array( 'context' => array( 'postId' => $this->post_id ) );
		$text  = '<a title=" xlink:href=">one"two" data-marker="text">end</a>';
		foreach ( array( 'textAdvanced', 'textBefore', 'textAfter', 'svgCode' ) as $field ) {
			$attributes = array(
				'advancedMode' => 'textAdvanced' === $field,
				$field         => $text,
			);
			$html       = \WebberZone\Top_Ten\Frontend\Blocks\Blocks::render_block_post_count( $attributes, '', $block );
			$tags       = new WP_HTML_Tag_Processor( $html );
			$this->assertTrue( $tags->next_tag( 'a' ), $field );
			$this->assertNull( $tags->get_attribute( 'data-marker' ), $field );
			$this->assertStringContainsString( wp_kses_post( $text ), $html, $field );
		}

		$svg  = '<svg><use xlink:href="#icon"/><image xlink:href="https://example.org/image.svg"/></svg>';
		$html = \WebberZone\Top_Ten\Frontend\Blocks\Blocks::render_block_post_count( array( 'svgCode' => $svg ), '', $block );
		$tags = new WP_HTML_Tag_Processor( $html );
		$this->assertTrue( $tags->next_tag( 'use' ) );
		$this->assertSame( '#icon', $tags->get_attribute( 'xlink:href' ) );
		$this->assertTrue( $tags->next_tag( 'image' ) );
		$this->assertNull( $tags->get_attribute( 'xlink:href' ) );
	}
}
