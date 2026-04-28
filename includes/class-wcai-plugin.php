<?php
if (!defined('ABSPATH')) {
    exit;
}

class WCAI_Plugin
{
    private static $instance = null;

    public static function instance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function init()
    {
        load_plugin_textdomain('wappconvert-ai', false, dirname(WCAI_BASENAME) . '/languages');

        if (is_admin()) {
            WCAI_Admin::init();
        }

        WCAI_Ajax::init();
        WCAI_Frontend::init();
    }

    public static function settings_link($links)
    {
        $settings_link = '<a href="' . esc_url(admin_url('admin.php?page=wcai-settings')) . '">' . esc_html__('Settings', 'wappconvert-ai') . '</a>';
        array_unshift($links, $settings_link);
        return $links;
    }
}

add_filter('plugin_action_links_' . WCAI_BASENAME, array('WCAI_Plugin', 'settings_link'));
