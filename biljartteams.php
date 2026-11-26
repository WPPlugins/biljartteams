<?php
/**
 * Plugin Name: Biljartteams
 * Description: Renders Biljartteams league and tournament tables in WordPress.
 * Version: 2.4
 * Requires at least: 6.0
 * Requires PHP: 8.1
 * Author: F.W. Dillema (info@biljartteller.nl)
 * Text Domain: biljartteams
 * Copyright 2026 F.W. Dillema
 * License: GPLv3 or later
 * License URI: https://www.gnu.org/licenses/old-licenses/gpl-3.0.html
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

define('BTWP_PLUGIN_FILE', __FILE__);
define('BTWP_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('BTWP_PLUGIN_URL', plugin_dir_url(__FILE__));

require_once BTWP_PLUGIN_DIR . 'includes/class-bt-options.php';
require_once BTWP_PLUGIN_DIR . 'includes/class-bt-api-client.php';
require_once BTWP_PLUGIN_DIR . 'includes/class-bt-renderer.php';
require_once BTWP_PLUGIN_DIR . 'includes/class-bt-shortcodes.php';
require_once BTWP_PLUGIN_DIR . 'admin/class-bt-admin.php';

register_activation_hook(__FILE__, ['BTWP_Options', 'activate']);

add_action('plugins_loaded', static function (): void {
    BTWP_Shortcodes::register();

    if (is_admin()) {
        BTWP_Admin::register();
    }
});

