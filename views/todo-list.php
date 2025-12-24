<div class="wrap">
	<h1><?php esc_html_e( 'Add Todo', 'tekbyt-task-2' ); ?></h1>
	<form id="tekbyt-add-todo" class="plugin-card" style="float: none;display: inline;background: transparent;border: none;margin: 0 0 0 0;">
		<input type="text" id="tekbyt-todo-title" placeholder="<?php esc_attr_e( 'Enter task', 'tekbyt-task-2' ); ?>" required />
		<button type="submit" id="tekbyt-add-todo-btn" class="button button-primary">
			<?php esc_html_e( 'Add Task', 'tekbyt-task-2' ); ?>
		</button>
	</form>

	<hr>

	<h2><?php esc_html_e( 'Todo List', 'tekbyt-task-2' ); ?></h2>
	<form method="post">
		<?php
		$todo_table = new TekbytTask2\TodoTable();
		$todo_table->prepare_items();
		$todo_table->display();
		?>
	</form>
</div>