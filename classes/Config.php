<?php
/**
 * Plugin config.
 *
 * @package Tekbyt_Task_2
 */

namespace TekbytTask2;

use TekbytTask2\Support\Singleton;

class Config {
	use Singleton;

	/**
	 * Register WP hooks.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );

		// Ensure our cron schedule is registered on 'init', then register during activation.
		add_action( 'tekbyt_task_2_pending_todo_email_event', array( $this, 'send_pending_todo_email' ) );

		register_activation_hook( TEKBYT_TASK_2_PLUGIN_FILE, array( $this, 'on_activation' ) );
		register_deactivation_hook( TEKBYT_TASK_2_PLUGIN_FILE, array( $this, 'on_deactivation' ) );
		register_uninstall_hook( TEKBYT_TASK_2_PLUGIN_FILE, array( __CLASS__, 'on_uninstall' ) );
	}

	/**
	 * Schedule cron event on activation.
	 */
	public function on_activation() {
		$this->install();
		if ( ! wp_next_scheduled( 'tekbyt_task_2_pending_todo_email_event' ) ) {
			wp_schedule_event( time(), 'twicedaily', 'tekbyt_task_2_pending_todo_email_event' );
		}
	}

	/**
	 * Clear scheduled event on deactivation.
	 */
	public function on_deactivation() {
		$timestamp = wp_next_scheduled( 'tekbyt_task_2_pending_todo_email_event' );
		if ( $timestamp ) {
			wp_clear_scheduled_hook( 'tekbyt_task_2_pending_todo_email_event' );
		}
	}

	/**
	 * Cleanup all todos and drop table on uninstall.
	 */
	public static function on_uninstall() {
		global $wpdb;
		$table = $wpdb->prefix . 'tekbyt_todo_list';

		// Remove all rows (not strictly needed if dropping, but for clarity)
		$wpdb->query( "DELETE FROM $table" );

		// Drop table
		$wpdb->query( "DROP TABLE IF EXISTS $table" );
	}

	/**
	 * Send admin an email if there are any pending todos.
	 */
	public function send_pending_todo_email() {
		global $wpdb;
		$table = $wpdb->prefix . 'tekbyt_todo_list';

		$count = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table WHERE status = %s", 'pending' ) );

		if ( $count > 0 ) {
			$admin_email = get_option( 'admin_email' );
			$subject = __( 'You have pending todos!', 'tekbyt-task-2' );
			$message = sprintf(
				_n(
					'There is %d pending todo item in your Todo List.',
					'There are %d pending todo items in your Todo List.',
					$count,
					'tekbyt-task-2'
				),
				$count
			);

			wp_mail( $admin_email, $subject, $message );
		}
	}

	/**
	 * Enqueue admin assets
	 *
	 * @return void
	 */
	public function enqueue_admin_assets() {
		wp_register_script( 'tekbyt-scripts', TEKBYT_TASK_2_PLUGIN_URL . 'assets/scripts.js', array( 'jquery' ), TEKBYT_TASK_2_VERSION );

		wp_localize_script( 'tekbyt-scripts', 'tekbytSettings', [
			'restUrl' => esc_url_raw( rest_url( 'tekbyt/v1/todos' ) ),
			'nonce' => wp_create_nonce( 'wp_rest' ),
		] );
	}

	/**
	 * Registers custom REST API endpoints for todo functionality.
	 *
	 * @return void
	 */
	public function register_rest_routes() {
		register_rest_route( 'tekbyt/v1', '/todos', array(
			'methods' => \WP_REST_Server::READABLE,
			'callback' => array( $this, 'rest_get_all_todos' ),
			'permission_callback' => array( $this, 'rest_auth' ),
		) );

		register_rest_route( 'tekbyt/v1', '/todos', array(
			'methods' => \WP_REST_Server::CREATABLE,
			'callback' => array( $this, 'rest_create_todo' ),
			'permission_callback' => array( $this, 'rest_auth' ),
			'args' => array(
				'title' => array(
					'required' => true,
					'type' => 'string',
				),
			),
		) );

		register_rest_route( 'tekbyt/v1', '/todos/(?P<id>\d+)', array(
			'methods' => \WP_REST_Server::EDITABLE,
			'callback' => array( $this, 'rest_update_todo_status' ),
			'permission_callback' => array( $this, 'rest_auth' ),
			'args' => array(
				'status' => array(
					'required' => true,
					'type' => 'string',
					'enum' => array( 'pending', 'completed' ),
				),
				'id' => array(
					'required' => true,
					'type' => 'integer',
				),
			),
		) );
	}

	/**
	 * REST API: Get all todo items.
	 */
	public function rest_get_all_todos( $request ) {
		global $wpdb;
		$table = $wpdb->prefix . 'tekbyt_todo_list';

		$results = $wpdb->get_results( "SELECT * FROM $table ORDER BY created_at DESC", ARRAY_A );

		$todos = array_map( function ( $row ) {
			return [
				'id' => (int) $row['id'],
				'userId' => (int) $row['user_id'],
				'title' => $row['title'],
				'status' => $row['status'],
				'createdAt' => $row['created_at'],
				'updatedAt' => $row['updated_at'],
			];
		}, $results );

		return new \WP_REST_Response( $todos, 200 );
	}

	/**
	 * REST API: Create a new todo item.
	 */
	public function rest_create_todo( $request ) {
		if ( ! is_user_logged_in() ) {
			return new \WP_Error( 'rest_forbidden', __( 'You must be logged in to create a todo.', 'tekbyt-task-2' ), array( 'status' => 403 ) );
		}

		$title = sanitize_text_field( $request['title'] );
		global $wpdb;
		$table = $wpdb->prefix . 'tekbyt_todo_list';

		$wpdb->insert(
			$table,
			[
				'user_id' => get_current_user_id(),
				'title' => $title,
				'status' => 'pending',
			],
			[ '%d', '%s', '%s' ]
		);

		$id = $wpdb->insert_id;

		$now = current_time( 'mysql' );
		$todo = [
			'id' => $id,
			'userId' => get_current_user_id(),
			'title' => $title,
			'status' => 'pending',
			'createdAt' => $now,
			'updatedAt' => $now,
		];

		return new \WP_REST_Response( $todo, 201 );
	}

	/**
	 * REST API: Update todo item status.
	 */
	public function rest_update_todo_status( $request ) {
		if ( ! is_user_logged_in() ) {
			return new \WP_Error( 'rest_forbidden', __( 'Authentication required.', 'tekbyt-task-2' ), array( 'status' => 403 ) );
		}

		$id = (int) $request['id'];
		$status = $request['status'];

		if ( ! in_array( $status, array( 'pending', 'completed' ), true ) ) {
			return new \WP_Error( 'rest_invalid_param', __( 'Invalid status value.', 'tekbyt-task-2' ), array( 'status' => 400 ) );
		}

		global $wpdb;
		$table = $wpdb->prefix . 'tekbyt_todo_list';

		$updated = $wpdb->update(
			$table,
			[ 'status' => $status ],
			[ 'id' => $id, 'user_id' => get_current_user_id() ],
			[ '%s' ],
			[ '%d', '%d' ]
		);

		return new \WP_REST_Response( [ 'success' => (bool) $updated ], $updated ? 200 : 404 );
	}

	/**
	 * REST: Permission callback for viewing, creating and updating todos.
	 */
	public function rest_auth( $request ) {
		return current_user_can( 'read' ) && is_user_logged_in();
	}

	/**
	 * Registers the "Todo List" admin menu page under the WordPress dashboard.
	 *
	 * @return void
	 */
	public function register_menu() {
		add_menu_page(
			'Todo List',
			'Todo List',
			'manage_options',
			'tekbyt-todo',
			array( $this, 'render_todo_page' ),
			'dashicons-list-view',
			26
		);
	}

	/**
	 * Renders the Todo List admin page.
	 * Includes the add task form and the task list table.
	 *
	 * @return void
	 */
	public function render_todo_page() {
		wp_enqueue_script( 'tekbyt-scripts' );
		include_once TEKBYT_TASK_2_PLUGIN_DIR . 'views/todo-list.php';
	}

	/**
	 * Creates a custom database table using dbDelta().
	 *
	 * @return void
	 */
	public function install() {
		global $wpdb;

		$table_name = $wpdb->prefix . 'tekbyt_todo_list';
		$charset_collate = $wpdb->get_charset_collate();

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$sql = "CREATE TABLE $table_name (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			user_id BIGINT(20) UNSIGNED DEFAULT NULL,
			title VARCHAR(255) NOT NULL,
			status ENUM('pending', 'completed') DEFAULT 'pending',
			created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
			updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			KEY user_id (user_id)
		) $charset_collate;";

		dbDelta( $sql ); // Safely creates or updates the table
	}
}