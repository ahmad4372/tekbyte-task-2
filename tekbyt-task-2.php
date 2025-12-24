<?php
/**
 * Plugin Name:     Tekbyt Task 2
 * Plugin URI:      https://github.com/ahmad4372/tekbyt-task-2
 * Description:     Demonstration plugin: shows how to create a custom database table for records, an admin UI to manage them (add, edit, delete), exposes data via REST, includes full capability and nonce validation, provides clean activation/uninstall, and runs a WP-Cron background task. Ideal for learning custom backend plugin development best practices.
 * Author:          Muhammad Ahmad
 * Author URI:      https://mahmad.xyz
 * Text Domain:     tekbyt-task-2
 * Domain Path:     /languages
 * Version:         0.1.0
 *
 * @package         Tekbyt_Task_2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TEKBYT_TASK_2_VERSION', '0.1.0' );
define( 'TEKBYT_TASK_2_PLUGIN_FILE', __FILE__ );
define( 'TEKBYT_TASK_2_PLUGIN_DIR', trailingslashit( plugin_dir_path( TEKBYT_TASK_2_PLUGIN_FILE ) ) );
define( 'TEKBYT_TASK_2_CLASSES_DIR', trailingslashit( TEKBYT_TASK_2_PLUGIN_DIR . 'classes' ) );
define( 'TEKBYT_TASK_2_PLUGIN_URL', trailingslashit( plugin_dir_url( TEKBYT_TASK_2_PLUGIN_FILE ) ) );


// Bootstrap is intentionally loaded manually; all other classes are loaded via SPL autoload.
require_once TEKBYT_TASK_2_CLASSES_DIR . 'Support/Singleton.php';
require_once TEKBYT_TASK_2_CLASSES_DIR . 'Autoloader.php';
require_once TEKBYT_TASK_2_CLASSES_DIR . 'Bootstrap.php';

\TekbytTask2\Bootstrap::get_instance()->run();