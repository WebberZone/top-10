<?php
/**
 * REST API class.
 *
 * @package WebberZone\Top_Ten\Frontend
 */

namespace WebberZone\Top_Ten\Frontend;

use WebberZone\Top_Ten\Counter;

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * REST API class.
 *
 * @since 3.0.0
 */
class REST_API extends \WP_REST_Controller {

	/**
	 * Posts Route.
	 *
	 * @since 3.3.0
	 *
	 * @var string Posts Route.
	 */
	public $posts_route;

	/**
	 * Tracker Route.
	 *
	 * @since 3.3.0
	 *
	 * @var string Tracker Route.
	 */
	public $tracker_route;

	/**
	 * Counter Route.
	 *
	 * @since 4.0.0
	 *
	 * @var string Counter Route.
	 */
	public $counter_route;

	/**
	 * Main constructor.
	 *
	 * @since 3.0.0
	 */
	public function __construct() {
		$this->namespace     = 'top-10/v1';
		$this->posts_route   = 'popular-posts';
		$this->tracker_route = 'tracker';
		$this->counter_route = 'counter';
	}

	/**
	 * Initialises the Top 10 REST API adding the necessary routes.
	 *
	 * @since 3.0.0
	 */
	public function register_routes() {
		register_rest_route(
			$this->namespace,
			'/' . $this->posts_route,
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_items' ),
				'permission_callback' => array( $this, 'permissions_check' ),
				'args'                => $this->get_items_params(),
			)
		);
		register_rest_route(
			$this->namespace,
			'/' . $this->posts_route . '/(?P<id>[\d]+)',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_item' ),
				'permission_callback' => array( $this, 'permissions_check' ),
				'args'                => array(
					'id'   => array(
						'description' => __( 'Post ID.', 'top-10' ),
						'type'        => 'integer',
					),
					'lang' => array(
						'description'       => __( 'TranslatePress language code to render the response in.', 'top-10' ),
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
						'validate_callback' => static function ( $value ) {
							return is_string( $value ) && strlen( $value ) <= 20;
						},
					),
				),
			)
		);
		register_rest_route(
			$this->namespace,
			'/' . $this->tracker_route,
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'update_post_count' ),
				'permission_callback' => array( $this, 'permissions_check' ),
				'args'                => $this->get_tracker_params(),
			)
		);
		add_filter( 'rest_post_dispatch', array( $this, 'set_tracker_method_not_allowed' ), 10, 3 );
		register_rest_route(
			$this->namespace,
			'/' . $this->counter_route . '/(?P<id>[\d]+)',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_counter' ),
				'permission_callback' => array( $this, 'permissions_check' ),
				'args'                => $this->get_counter_params(),
			)
		);
	}

	/**
	 * Check if a given request has access to get items
	 *
	 * @param \WP_REST_Request $request Full data about the request.
	 *
	 * @return \WP_Error|bool
	 */
	public function permissions_check( \WP_REST_Request $request ) {
		$context = $request->get_param( 'context' );

		if ( 'edit' === $context && ! current_user_can( 'edit_posts' ) ) {
			return new \WP_Error(
				'rest_forbidden_context',
				__( 'Sorry, you are not allowed to view this context.', 'top-10' ),
				array( 'status' => rest_authorization_required_code() )
			);
		}

		/**
		 * Filters the result of the permissions check for the Top 10 REST endpoints.
		 *
		 * @since 3.0.0
		 *
		 * @param bool             $permission Whether the request is allowed.
		 * @param \WP_REST_Request $request    The REST request object.
		 */
		return apply_filters( 'top_ten_rest_api_permissions_check', true, $request );
	}

	/**
	 * Get popular posts.
	 *
	 * @since 3.0.0
	 *
	 * @param \WP_REST_Request $request WP Rest request.
	 * @return mixed|\WP_REST_Response Array of post objects or post IDs.
	 */
	public function get_items( $request ) {
		$popular_posts = array();

		// Only registered params may reach the query; raw query vars allowed unbounded and meta-probing queries.
		$args = array_filter(
			array_intersect_key( $request->get_params(), $this->get_items_params() ),
			static function ( $value ) {
				return null !== $value && '' !== $value;
			}
		);

		// Transport-only: the language must not reach the query or its cache key.
		unset( $args['lang'] );

		/**
		 * Filter the REST API arguments before they passed to get_tptn_posts().
		 *
		 * @since 3.0.0
		 *
		 * @param array            $args    Arguments array.
		 * @param \WP_REST_Request $request WP Rest request.
		 */
		$args = apply_filters( 'top_ten_rest_api_get_tptn_posts_args', $args, $request );

		$results = Display::get_posts( $args );

		if ( ! empty( $results ) ) {
			foreach ( $results as $popular_post ) {
				if ( ! $this->check_read_permission( $popular_post, $request ) ) {
					continue;
				}

				$popular_posts[] = $this->prepare_item( $popular_post, $request );
			}
		}
		return rest_ensure_response( $popular_posts );
	}

	/**
	 * Get a popular post by ID. Also includes the number of views.
	 *
	 * @since 3.0.0
	 *
	 * @param \WP_REST_Request $request WP Rest request.
	 * @return mixed|\WP_REST_Response Array of post objects or post IDs.
	 */
	public function get_item( $request ) {

		$id = $request->get_param( 'id' );

		$error = new \WP_Error(
			'rest_post_invalid_id',
			__( 'Invalid post ID.', 'top-10' ),
			array( 'status' => 404 )
		);

		if ( (int) $id <= 0 ) {
			return $error;
		}

		$post = get_post( (int) $id );
		if ( empty( $post ) || empty( $post->ID ) || ! $this->check_read_permission( $post, $request ) ) {
			return $error;
		}

		$post = $this->prepare_item( $post, $request );

		return rest_ensure_response( $post );
	}

	/**
	 * Get a popular post by ID. Also includes the number of views.
	 *
	 * @since 3.0.0
	 *
	 * @param \WP_Post         $popular_post Popular Post object.
	 * @param \WP_REST_Request $request WP Rest request.
	 * @return array|mixed   The formatted Popular Post object.
	 */
	public function prepare_item( $popular_post, $request ) {

		// Need to prepare items for the rest response.
		$posts_controller = new \WP_REST_Posts_Controller( $popular_post->post_type );
		$data             = $posts_controller->prepare_item_for_response( $popular_post, $request );

		// Add pageviews from popular_post object to response.
		$visits                         = isset( $popular_post->visits ) ? $popular_post->visits : Counter::get_post_count_only( $popular_post->ID );
		$data->data['visits']           = absint( $visits );
		$data->data['visits_estimated'] = class_exists( '\\WebberZone\\Top_Ten\\Pro\\Visit_Sampling' ) && \WebberZone\Top_Ten\Pro\Visit_Sampling::is_estimated();

		return $this->prepare_response_for_collection( $data );
	}

	/**
	 * Describe unsupported tracker methods without registering them as allowed.
	 *
	 * @since 4.8.0
	 * @param \WP_REST_Response $response REST response.
	 * @param \WP_REST_Server   $server REST server.
	 * @param \WP_REST_Request  $request REST request.
	 * @return \WP_REST_Response
	 */
	public function set_tracker_method_not_allowed( $response, $server, $request ) {
		if ( 404 === $response->get_status()
			&& rtrim( $request->get_route(), '/' ) === '/' . $this->namespace . '/' . $this->tracker_route
			&& ! in_array( $request->get_method(), array( 'POST', 'OPTIONS' ), true )
			&& 'rest_no_route' === ( $response->get_data()['code'] ?? '' )
		) {
			$response->set_status( 405 );
			$response->set_data( null );
			$response->header( 'Allow', 'POST' );
			$response->header( 'Cache-Control', 'no-store' );
		}
		return $response;
	}

	/**
	 * Update post count.
	 *
	 * @since 3.0.0
	 *
	 * @param \WP_REST_Request $request WP Rest request.
	 * @return mixed|\WP_REST_Response Array of post objects or post IDs.
	 */
	public function update_post_count( $request ) {
		$status = \WebberZone\Top_Ten\Tracker::get_web_request_rejection();
		if ( 0 !== $status ) {
			$response = new \WP_REST_Response( null, $status );
			$response->header( 'Cache-Control', 'no-store' );
			return $response;
		}

		$id               = absint( $request->get_param( 'top_ten_id' ) );
		$sitewide_context = sanitize_text_field( $request->get_param( 'top_ten_sitewide_context' ) );
		$blog_id          = absint( $request->get_param( 'top_ten_blog_id' ) );
		$activate_counter = $request->has_param( 'activate_counter' ) ? absint( $request->get_param( 'activate_counter' ) ) : null;
		if ( ! \WebberZone\Top_Ten\Tracker::has_valid_web_parameters( $id, $sitewide_context, $activate_counter ) ) {
			$response = new \WP_REST_Response( null, 400 );
			$response->header( 'Cache-Control', 'no-store' );
			return $response;
		}
		$top_ten_debug    = absint( $request->get_param( 'top_ten_debug' ) );
		$requested_weight = absint( $request->get_param( 'top_ten_visit_weight' ) );
		$referrer_input   = $request->get_param( 'top_ten_referrer_host' );
		$referrer_host    = is_string( $referrer_input ) ? $referrer_input : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Pro validates this value before storage.
		$weight           = 1;
		if ( class_exists( '\\WebberZone\\Top_Ten\\Pro\\Visit_Sampling' ) ) {
			$switched = false;
			if ( is_multisite() && 0 < $blog_id && get_current_blog_id() !== $blog_id ) {
				$switched = switch_to_blog( $blog_id );
			}
			$settings = \tptn_get_settings();
			$weight   = \WebberZone\Top_Ten\Pro\Visit_Sampling::accepted_browser_weight( $requested_weight, $settings, \WebberZone\Top_Ten\Pro\Visit_Sampling::is_available(), \WebberZone\Top_Ten\Database::has_weight_schema() );
			if ( $switched ) {
				restore_current_blog();
			}
			\WebberZone\Top_Ten\Pro\Visit_Sampling::mark_estimated( $weight, $blog_id );
		}

		$result   = \WebberZone\Top_Ten\Tracker::record_web_visit( $id, $sitewide_context, $blog_id, $activate_counter, $referrer_host, $weight );
		$response = new \WP_REST_Response( 1 === $top_ten_debug && 204 !== $result['status'] ? $result['body'] : null, $result['status'] );
		$response->header( 'Cache-Control', 'no-store' );
		return $response;
	}

	/**
	 * Get the counter.
	 *
	 * @since 4.0.0
	 *
	 * @param \WP_REST_Request $request WP Rest request.
	 * @return mixed|\WP_REST_Response Array of post objects or post IDs.
	 */
	public function get_counter( $request ) {
		$id = absint( $request->get_param( 'id' ) );

		$error = new \WP_Error(
			'rest_post_invalid_id',
			__( 'Invalid post ID.', 'top-10' ),
			array( 'status' => 404 )
		);

		if ( (int) $id <= 0 ) {
			return $error;
		}

		$args = array();

		$counter = sanitize_text_field( $request->get_param( 'counter' ) ) ? sanitize_text_field( $request->get_param( 'counter' ) ) : 'total';
		$blog_id = absint( $request->get_param( 'blog_id' ) ) ? absint( $request->get_param( 'blog_id' ) ) : get_current_blog_id();

		$from_date = sanitize_text_field( $request->get_param( 'from_date' ) );
		$to_date   = sanitize_text_field( $request->get_param( 'to_date' ) );

		if ( ! empty( $from_date ) ) {
			$args['from_date'] = $from_date;
		}
		if ( ! empty( $to_date ) ) {
			$args['to_date'] = $to_date;
		}

		$switched = is_multisite() && get_current_blog_id() !== $blog_id;
		if ( $switched ) {
			switch_to_blog( $blog_id );
		}
		$post     = get_post( $id );
		$readable = $post instanceof \WP_Post && $this->check_read_permission( $post );
		if ( $switched ) {
			restore_current_blog();
		}

		if ( ! $readable ) {
			return $error;
		}

		$counter   = absint( Counter::get_post_count_only( (int) $id, $counter, $blog_id, $args ) );
		$response  = rest_ensure_response( $counter );
		$estimated = class_exists( '\\WebberZone\\Top_Ten\\Pro\\Visit_Sampling' ) && \WebberZone\Top_Ten\Pro\Visit_Sampling::is_estimated( $blog_id );
		if ( $estimated ) {
			$response->header( 'X-Top-10-Estimated', 'true' );
		}

		return $response;
	}

	/**
	 * Get the arguments for fetching the popular posts.
	 *
	 * @since 3.0.0
	 *
	 * @return array Top 10 REST API popular posts arguments.
	 */
	public function get_items_params() {
		$args = array(
			'limit'      => array(
				'description'       => esc_html__( 'Number of posts', 'top-10' ),
				'type'              => 'integer',
				'sanitize_callback' => static function ( $value ) {
					return min( absint( $value ), 100 );
				},
			),
			'post_types' => array(
				'description'       => esc_html__( 'Post types', 'top-10' ),
				'type'              => 'string',
				'sanitize_callback' => static function ( $value ) {
					$allowed = get_post_types(
						array(
							'public'       => true,
							'show_in_rest' => true,
						)
					);
					$types   = array_intersect( array_map( 'sanitize_key', wp_parse_list( (string) $value ) ), $allowed );
					sort( $types );
					return implode( ',', $types );
				},
			),
			'daily'      => array(
				'description' => esc_html__( 'Whether to use daily counts instead of overall counts.', 'top-10' ),
				'type'        => 'boolean',
			),
			'context'    => array(
				'description' => esc_html__( 'Scope under which the request is made; determines fields present in response.', 'top-10' ),
				'type'        => 'string',
				'enum'        => array( 'view', 'embed', 'edit' ),
				'default'     => 'view',
			),
			'lang'       => array(
				'description'       => esc_html__( 'TranslatePress language code to render the response in.', 'top-10' ),
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
				'validate_callback' => static function ( $value ) {
					return is_string( $value ) && strlen( $value ) <= 20;
				},
			),
		);

		/**
		 * Filters the query parameters accepted by the popular posts REST endpoint.
		 *
		 * @since 3.0.0
		 *
		 * @param array $args Collection parameters, keyed by parameter name.
		 */
		return apply_filters( 'top_ten_rest_api_get_items_params', $args );
	}

	/**
	 * Get the arguments for tracking posts.
	 *
	 * @since 3.0.0
	 *
	 * @return array Top 10 REST API popular posts arguments.
	 */
	public function get_tracker_params() {
		$args = array(
			'top_ten_id'               => array(
				'description'       => esc_html__( 'ID of the post.', 'top-10' ),
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
			),
			'top_ten_sitewide_context' => array(
				'description'       => esc_html__( 'Site-wide tracking context: front_page, home_page, search, category, tag, taxonomy, author, post_type_archive, date_archive, archive or other. Each key maps to a fixed reserved ID in the shared count tables.', 'top-10' ),
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
			),
			'top_ten_blog_id'          => array(
				'description'       => esc_html__( 'Blog ID of the post.', 'top-10' ),
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
			),
			'activate_counter'         => array(
				'description'       => esc_html__( 'Activate counter flag.', 'top-10' ),
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
			),
			'top_ten_debug'            => array(
				'description'       => esc_html__( 'Debug flag.', 'top-10' ),
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
			),
			'top_ten_visit_weight'     => array(
				'description'       => esc_html__( 'Configured visit sampling weight.', 'top-10' ),
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
			),
			'top_ten_referrer_host'    => array(
				'description' => esc_html__( 'Normalized external referrer scheme and host.', 'top-10' ),
				'type'        => 'string',
				'maxLength'   => 512,
			),
		);

		/**
		 * Filters the query parameters accepted by the tracker REST endpoint.
		 *
		 * @since 3.0.0
		 *
		 * @param array $args Collection parameters, keyed by parameter name.
		 */
		return apply_filters( 'top_ten_rest_api_get_tracker_params', $args );
	}

	/**
	 * Get counter params.
	 *
	 * @since 4.0.0
	 *
	 * @return array Top 10 REST API counter arguments.
	 */
	public function get_counter_params() {
		$args = array(
			'id'        => array(
				'description'       => esc_html__( 'ID of the post.', 'top-10' ),
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
			),
			'counter'   => array(
				'description'       => esc_html__( 'Counter type.', 'top-10' ),
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
			),
			'blog_id'   => array(
				'description'       => esc_html__( 'Blog ID.', 'top-10' ),
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
			),
			'from_date' => array(
				'description'       => esc_html__( 'From date.', 'top-10' ),
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
			),
			'to_date'   => array(
				'description'       => esc_html__( 'To date.', 'top-10' ),
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
			),
		);

		/**
		 * Filters the query parameters accepted by the counter REST endpoint.
		 *
		 * @since 3.4.0-RC1
		 *
		 * @param array $args Collection parameters, keyed by parameter name.
		 */
		return apply_filters( 'top_ten_rest_api_get_counter_params', $args );
	}

	/**
	 * Checks if a given post type can be viewed or managed.
	 *
	 * @since 3.0.0
	 *
	 * @param \WP_Post_Type|string $post_type Post type name or object.
	 * @return bool Whether the post type is allowed in REST.
	 */
	protected function check_is_post_type_allowed( $post_type ) {
		if ( ! is_object( $post_type ) ) {
			$post_type = get_post_type_object( $post_type );
		}

		if ( ! empty( $post_type ) && ! empty( $post_type->show_in_rest ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Checks if a post can be read.
	 *
	 * Correctly handles posts with the inherit status.
	 *
	 * @since 3.0.0
	 *
	 * @param \WP_Post         $post    Post object.
	 * @param \WP_REST_Request $request WP Rest request.
	 * @return bool Whether the post can be read.
	 */
	public function check_read_permission( $post, $request = null ) {
		$post_type = get_post_type_object( $post->post_type );
		if ( ! $this->check_is_post_type_allowed( $post_type ) ) {
			return false;
		}

		// If context is 'edit', require edit permissions to prevent exposing sensitive data like passwords.
		if ( $request && 'edit' === $request->get_param( 'context' ) ) {
			if ( ! current_user_can( 'edit_post', $post->ID ) ) {
				return false;
			}
		}

		// Is the post readable?
		if ( 'publish' === $post->post_status || current_user_can( 'read_post', $post->ID ) ) {
			return true;
		}

		$post_status_obj = get_post_status_object( $post->post_status );
		if ( $post_status_obj && $post_status_obj->public ) {
			return true;
		}

		// Can we read the parent if we're inheriting?
		if ( 'inherit' === $post->post_status && $post->post_parent > 0 ) {
			$parent = get_post( $post->post_parent );
			if ( $parent ) {
				return $this->check_read_permission( $parent, $request );
			}
		}

		/*
		 * If there isn't a parent, but the status is set to inherit, assume
		 * it's published (as per get_post_status()).
		 */
		if ( 'inherit' === $post->post_status ) {
			return true;
		}

		return false;
	}
}
