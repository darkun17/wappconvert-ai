<?php
/**
 * Plugin Name: WappConvert AI
 * Plugin URI: https://example.com/wappconvert-ai
 * Description: Smart WhatsApp lead capture, FAQ bot, quote forms, WooCommerce context, webhooks, and agency-ready settings for WordPress.
 * Version: 0.1.0
 * Author: Byron Lima - Math3son
 * Author URI: https://example.com
 * Text Domain: wappconvert-ai
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPLv2 or later
 */

if (!defined('ABSPATH')) {
    exit;
}

define('WCAI_VERSION', '0.1.0');
define('WCAI_FILE', __FILE__);
define('WCAI_DIR', plugin_dir_path(__FILE__));
define('WCAI_URL', plugin_dir_url(__FILE__));
define('WCAI_BASENAME', plugin_basename(__FILE__));

require_once WCAI_DIR . 'includes/class-wcai-db.php';
require_once WCAI_DIR . 'includes/class-wcai-plugin.php';
require_once WCAI_DIR . 'includes/class-wcai-admin.php';
require_once WCAI_DIR . 'includes/class-wcai-frontend.php';
require_once WCAI_DIR . 'includes/class-wcai-ajax.php';

register_activation_hook(__FILE__, array('WCAI_DB', 'activate'));
register_uninstall_hook(__FILE__, array('WCAI_DB', 'uninstall'));

add_action('plugins_loaded', function () {
    WCAI_Plugin::instance()->init();
});
