<?php
/**
 * Renders the admin UI for the todo list table using WP_List_Table.
 *
 * @package Tekbyt_Task_2
 */

namespace TekbytTask2;

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class TodoTable extends \WP_List_Table {

	/**
	 * Prepares the todo items for display and handles bulk actions.
	 *
	 * @return void
	 */
	public function prepare_items() {
		global $wpdb;
		$table = esc_sql( $wpdb->prefix . 'tekbyt_todo_list' );

		$this->process_bulk_action();

		// Query does not need prepare since there are no variables.
		$query = "SELECT * FROM {$table}";
		$items = $wpdb->get_results( $query, ARRAY_A );
		$this->items = $items;

		$this->_column_headers = array( $this->get_columns(), $this->get_hidden_columns(), $this->get_sortable_columns(), 'title' );
	}

	/**
	 * Returns the columns for the todo list table.
	 *
	 * @return array
	 */
	public function get_columns() {
		return [
			'cb' => '<input type="checkbox" />',
			'title' => esc_html__( 'Task', 'tekbyt-task-2' ),
			'status' => esc_html__( 'Status', 'tekbyt-task-2' ),
			'created' => esc_html__( 'Created At', 'tekbyt-task-2' ),
			'actions' => esc_html__( 'Actions', 'tekbyt-task-2' ),
		];
	}

	/**
	 * Renders the checkbox column.
	 *
	 * @param array $item Current row item.
	 * @return string
	 */
	public function column_cb( $item ) {
		return '<input type="checkbox" name="task_ids[]" value="' . esc_attr( intval( $item['id'] ) ) . '" />';
	}

	/**
	 * Renders the title column.
	 *
	 * @param array $item Current row item.
	 * @return string
	 */
	public function column_title( $item ) {
		return esc_html( $item['title'] );
	}

	/**
	 * Renders the status column.
	 *
	 * @param array $item Current row item.
	 * @return string
	 */
	public function column_status( $item ) {
		return esc_html( ucfirst( $item['status'] ) );
	}

	/**
	 * Renders the created_at column.
	 *
	 * @param array $item Current row item.
	 * @return string
	 */
	public function column_created( $item ) {
		return esc_html( $item['created_at'] );
	}

	/**
	 * Renders the action buttons for each row.
	 *
	 * @param array $item Current row item.
	 * @return string HTML for the action button.
	 */
	public function column_actions( $item ) {
		if ( $item['status'] === 'completed' ) {
			return '<span style="color:green;">&#10003; ' . esc_html__( 'Completed', 'tekbyt-task-2' ) . '</span>';
		}

		return sprintf(
			'<button type="button" data-id="%s" class="mark-todo-completed button small">%s</button>',
			esc_attr( intval( $item['id'] ) ),
			esc_html__( 'Mark as Complete', 'tekbyt-task-2' )
		);
	}

	/**
	 * Returns available bulk actions.
	 *
	 * @return array
	 */
	public function get_bulk_actions() {
		return [
			'mark_complete' => esc_html__( 'Mark as Completed', 'tekbyt-task-2' ),
			'delete' => esc_html__( 'Delete', 'tekbyt-task-2' ),
		];
	}

	/**
	 * Processes bulk actions on selected todo items.
	 *
	 * @return void
	 */
	public function process_bulk_action() {
		global $wpdb;
		$table = esc_sql( $wpdb->prefix . 'tekbyt_todo_list' );

		if ( ! empty( $_POST['task_ids'] ) && is_array( $_POST['task_ids'] ) ) {
			$ids = array_map( 'intval', $_POST['task_ids'] );
			// Compose the appropriate number of placeholders for prepared statement
			$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );

			if ( $this->current_action() === 'mark_complete' ) {
				$query = $wpdb->prepare(
					"UPDATE $table SET status = %s WHERE id IN ($placeholders)",
					array_merge( array( 'completed' ), $ids )
				);
				$wpdb->query( $query );
			}

			if ( $this->current_action() === 'delete' ) {
				$query = $wpdb->prepare(
					"DELETE FROM $table WHERE id IN ($placeholders)",
					$ids
				);
				$wpdb->query( $query );
			}
		}
	}

	/**
	 * Returns hidden columns. (None in this case)
	 *
	 * @return array
	 */
	public function get_hidden_columns() {
		return [];
	}

	/**
	 * Returns sortable columns. (None in this case)
	 *
	 * @return array
	 */
	public function get_sortable_columns() {
		return [];
	}
}