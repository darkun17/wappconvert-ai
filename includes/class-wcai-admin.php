<?php
if (!defined('ABSPATH')) {
    exit;
}

class WCAI_Admin
{
    public static function init()
    {
        add_action('admin_menu', array(__CLASS__, 'menu'));
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue'));
        add_action('admin_post_wcai_save_settings', array(__CLASS__, 'save_settings'));
        add_action('admin_post_wcai_export_leads', array(__CLASS__, 'export_leads'));
        add_action('admin_post_wcai_update_lead_status', array(__CLASS__, 'update_lead_status'));
    }

    public static function menu()
    {
        add_menu_page(
            'WappConvert AI',
            'WappConvert AI',
            'manage_options',
            'wcai',
            array(__CLASS__, 'render_dashboard'),
            'dashicons-format-chat',
            58
        );

        add_submenu_page('wcai', 'Dashboard', 'Dashboard', 'manage_options', 'wcai', array(__CLASS__, 'render_dashboard'));
        add_submenu_page('wcai', 'Leads', 'Leads', 'manage_options', 'wcai-leads', array(__CLASS__, 'render_leads'));
        add_submenu_page('wcai', 'Settings', 'Settings', 'manage_options', 'wcai-settings', array(__CLASS__, 'render_settings'));
    }

    public static function enqueue($hook)
    {
        if (strpos((string) $hook, 'wcai') === false) {
            return;
        }
        wp_enqueue_style('wcai-admin', WCAI_URL . 'assets/css/admin.css', array(), WCAI_VERSION);
        wp_enqueue_script('wcai-admin', WCAI_URL . 'assets/js/admin.js', array('jquery'), WCAI_VERSION, true);
    }

    public static function render_dashboard()
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        $settings = WCAI_DB::get_settings();
        $total = WCAI_DB::count_leads();
        $new = WCAI_DB::count_leads('new');
        $won = WCAI_DB::count_leads('won');
        $quoted = WCAI_DB::count_leads('quoted');
        ?>
        <div class="wrap wcai-admin-wrap">
            <h1>WappConvert AI</h1>
            <p class="wcai-muted">WhatsApp lead capture, deterministic FAQ bot, quote forms, WooCommerce context and webhooks.</p>

            <div class="wcai-grid wcai-grid-4">
                <div class="wcai-card"><span>Total leads</span><strong><?php echo esc_html($total); ?></strong></div>
                <div class="wcai-card"><span>New</span><strong><?php echo esc_html($new); ?></strong></div>
                <div class="wcai-card"><span>Quoted</span><strong><?php echo esc_html($quoted); ?></strong></div>
                <div class="wcai-card"><span>Won</span><strong><?php echo esc_html($won); ?></strong></div>
            </div>

            <div class="wcai-panel">
                <h2>Launch checklist</h2>
                <ol>
                    <li>Add your WhatsApp number in <a href="<?php echo esc_url(admin_url('admin.php?page=wcai-settings')); ?>">Settings</a>.</li>
                    <li>Customize the welcome message, questions, consent text and FAQ answers.</li>
                    <li>Test the floating widget on the front-end.</li>
                    <li>Use shortcode <code>[wappconvert_form]</code> on landing pages.</li>
                    <li>Connect a webhook to Make, n8n, Zapier, CRM or Google Sheets.</li>
                </ol>
            </div>

            <div class="wcai-panel">
                <h2>Current status</h2>
                <table class="widefat striped">
                    <tbody>
                        <tr><th>Widget</th><td><?php echo $settings['enabled'] === '1' ? 'Enabled' : 'Disabled'; ?></td></tr>
                        <tr><th>WhatsApp number</th><td><?php echo $settings['whatsapp_number'] ? esc_html($settings['whatsapp_number']) : '<span class="wcai-warning">Not configured</span>'; ?></td></tr>
                        <tr><th>Lead notification email</th><td><?php echo esc_html($settings['lead_notify_email']); ?></td></tr>
                        <tr><th>Webhook</th><td><?php echo $settings['webhook_url'] ? esc_html($settings['webhook_url']) : 'Not configured'; ?></td></tr>
                    </tbody>
                </table>
            </div>
        </div>
        <?php
    }

    public static function render_settings()
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        $settings = WCAI_DB::get_settings();
        $faq_items = isset($settings['faq_items']) && is_array($settings['faq_items']) ? $settings['faq_items'] : array();
        $faq_items[] = array('question' => '', 'keywords' => '', 'answer' => '');
        ?>
        <div class="wrap wcai-admin-wrap">
            <h1>WappConvert AI Settings</h1>
            <?php if (isset($_GET['updated'])) : ?>
                <div class="notice notice-success is-dismissible"><p>Settings saved.</p></div>
            <?php endif; ?>

            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="wcai-settings-form">
                <input type="hidden" name="action" value="wcai_save_settings" />
                <?php wp_nonce_field('wcai_save_settings'); ?>

                <div class="wcai-panel">
                    <h2>General</h2>
                    <table class="form-table" role="presentation">
                        <tr>
                            <th scope="row">Enable widget</th>
                            <td><label><input type="checkbox" name="settings[enabled]" value="1" <?php checked($settings['enabled'], '1'); ?> /> Show floating assistant on public pages</label></td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="business_name">Business name</label></th>
                            <td><input type="text" class="regular-text" id="business_name" name="settings[business_name]" value="<?php echo esc_attr($settings['business_name']); ?>" /></td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="whatsapp_number">WhatsApp number</label></th>
                            <td>
                                <input type="text" class="regular-text" id="whatsapp_number" name="settings[whatsapp_number]" value="<?php echo esc_attr($settings['whatsapp_number']); ?>" placeholder="593999999999" />
                                <p class="description">Use country code, numbers only if possible. Example: 593999999999.</p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">Widget position</th>
                            <td>
                                <select name="settings[widget_position]">
                                    <option value="right" <?php selected($settings['widget_position'], 'right'); ?>>Right</option>
                                    <option value="left" <?php selected($settings['widget_position'], 'left'); ?>>Left</option>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="cta_label">Button label</label></th>
                            <td><input type="text" class="regular-text" id="cta_label" name="settings[cta_label]" value="<?php echo esc_attr($settings['cta_label']); ?>" /></td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="panel_title">Panel title</label></th>
                            <td><input type="text" class="regular-text" id="panel_title" name="settings[panel_title]" value="<?php echo esc_attr($settings['panel_title']); ?>" /></td>
                        </tr>
                    </table>
                </div>

                <div class="wcai-panel">
                    <h2>Bot messages</h2>
                    <table class="form-table" role="presentation">
                        <tr>
                            <th scope="row"><label for="welcome_message">Welcome message</label></th>
                            <td><textarea id="welcome_message" name="settings[welcome_message]" rows="4" class="large-text"><?php echo esc_textarea($settings['welcome_message']); ?></textarea></td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="qualifying_intro">Lead form intro</label></th>
                            <td><textarea id="qualifying_intro" name="settings[qualifying_intro]" rows="3" class="large-text"><?php echo esc_textarea($settings['qualifying_intro']); ?></textarea></td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="default_message_template">WhatsApp message template</label></th>
                            <td>
                                <textarea id="default_message_template" name="settings[default_message_template]" rows="5" class="large-text code"><?php echo esc_textarea($settings['default_message_template']); ?></textarea>
                                <p class="description">Available placeholders: <code>{{name}}</code>, <code>{{phone}}</code>, <code>{{email}}</code>, <code>{{service}}</code>, <code>{{budget}}</code>, <code>{{urgency}}</code>, <code>{{city}}</code>, <code>{{message}}</code>, <code>{{page_url}}</code>, <code>{{product_name}}</code>, <code>{{product_price}}</code>.</p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="success_message">Success message</label></th>
                            <td><textarea id="success_message" name="settings[success_message]" rows="3" class="large-text"><?php echo esc_textarea($settings['success_message']); ?></textarea></td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="fallback_answer">FAQ fallback answer</label></th>
                            <td><textarea id="fallback_answer" name="settings[fallback_answer]" rows="3" class="large-text"><?php echo esc_textarea($settings['fallback_answer']); ?></textarea></td>
                        </tr>
                    </table>
                </div>

                <div class="wcai-panel">
                    <h2>Lead fields and consent</h2>
                    <table class="form-table" role="presentation">
                        <tr><th scope="row">Fields</th><td>
                            <label><input type="checkbox" name="settings[collect_email]" value="1" <?php checked($settings['collect_email'], '1'); ?> /> Collect email</label><br />
                            <label><input type="checkbox" name="settings[collect_budget]" value="1" <?php checked($settings['collect_budget'], '1'); ?> /> Collect budget</label><br />
                            <label><input type="checkbox" name="settings[collect_city]" value="1" <?php checked($settings['collect_city'], '1'); ?> /> Collect city</label><br />
                            <label><input type="checkbox" name="settings[collect_urgency]" value="1" <?php checked($settings['collect_urgency'], '1'); ?> /> Collect urgency</label>
                        </td></tr>
                        <tr>
                            <th scope="row">Consent</th>
                            <td><label><input type="checkbox" name="settings[consent_required]" value="1" <?php checked($settings['consent_required'], '1'); ?> /> Require consent checkbox</label></td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="consent_label">Consent label</label></th>
                            <td><textarea id="consent_label" name="settings[consent_label]" rows="3" class="large-text"><?php echo esc_textarea($settings['consent_label']); ?></textarea></td>
                        </tr>
                    </table>
                </div>

                <div class="wcai-panel">
                    <h2>FAQ bot</h2>
                    <p class="wcai-muted">This bot is deterministic. It answers only from configured FAQ rows to reduce hallucinations and support risk.</p>
                    <div id="wcai-faq-rows">
                        <?php foreach ($faq_items as $index => $item) : ?>
                            <div class="wcai-faq-row">
                                <div class="wcai-faq-row-head">
                                    <strong>FAQ item</strong>
                                    <button type="button" class="button wcai-remove-faq">Remove</button>
                                </div>
                                <label>Visible question</label>
                                <input type="text" class="large-text" name="settings[faq_items][<?php echo esc_attr($index); ?>][question]" value="<?php echo esc_attr($item['question']); ?>" placeholder="Example: How much does it cost?" />
                                <label>Keywords, separated by commas</label>
                                <input type="text" class="large-text" name="settings[faq_items][<?php echo esc_attr($index); ?>][keywords]" value="<?php echo esc_attr($item['keywords']); ?>" placeholder="price,cost,quote,budget" />
                                <label>Answer</label>
                                <textarea rows="4" class="large-text" name="settings[faq_items][<?php echo esc_attr($index); ?>][answer]"><?php echo esc_textarea($item['answer']); ?></textarea>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <p><button type="button" class="button button-secondary" id="wcai-add-faq">Add FAQ item</button></p>
                </div>

                <div class="wcai-panel">
                    <h2>Integrations</h2>
                    <table class="form-table" role="presentation">
                        <tr>
                            <th scope="row"><label for="webhook_url">Webhook URL</label></th>
                            <td><input type="url" class="large-text" id="webhook_url" name="settings[webhook_url]" value="<?php echo esc_attr($settings['webhook_url']); ?>" placeholder="https://hook.make.com/..." /></td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="webhook_secret">Webhook secret</label></th>
                            <td><input type="text" class="regular-text" id="webhook_secret" name="settings[webhook_secret]" value="<?php echo esc_attr($settings['webhook_secret']); ?>" /></td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="lead_notify_email">Notification email</label></th>
                            <td><input type="email" class="regular-text" id="lead_notify_email" name="settings[lead_notify_email]" value="<?php echo esc_attr($settings['lead_notify_email']); ?>" /></td>
                        </tr>
                        <tr>
                            <th scope="row">Email notification</th>
                            <td><label><input type="checkbox" name="settings[notify_admin]" value="1" <?php checked($settings['notify_admin'], '1'); ?> /> Email me every new lead</label></td>
                        </tr>
                    </table>
                </div>

                <div class="wcai-panel">
                    <h2>Agency mode</h2>
                    <table class="form-table" role="presentation">
                        <tr>
                            <th scope="row"><label for="brand_label">Brand label</label></th>
                            <td><input type="text" class="regular-text" id="brand_label" name="settings[brand_label]" value="<?php echo esc_attr($settings['brand_label']); ?>" /></td>
                        </tr>
                        <tr>
                            <th scope="row">Show branding</th>
                            <td><label><input type="checkbox" name="settings[show_branding]" value="1" <?php checked($settings['show_branding'], '1'); ?> /> Show small powered-by label in widget</label></td>
                        </tr>
                    </table>
                </div>

                <?php submit_button('Save settings'); ?>
            </form>
        </div>
        <?php
    }

    public static function save_settings()
    {
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized');
        }
        check_admin_referer('wcai_save_settings');
        $settings = isset($_POST['settings']) && is_array($_POST['settings']) ? $_POST['settings'] : array();
        WCAI_DB::update_settings($settings);
        wp_safe_redirect(admin_url('admin.php?page=wcai-settings&updated=1'));
        exit;
    }

    public static function render_leads()
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        $status = isset($_GET['status']) ? sanitize_text_field(wp_unslash($_GET['status'])) : '';
        $search = isset($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : '';
        $paged = isset($_GET['paged']) ? max(1, (int) $_GET['paged']) : 1;
        $limit = 25;
        $offset = ($paged - 1) * $limit;
        $leads = WCAI_DB::get_leads(array('status' => $status, 'search' => $search, 'limit' => $limit, 'offset' => $offset));
        $export_url = wp_nonce_url(add_query_arg(array('action' => 'wcai_export_leads', 'status' => $status, 's' => $search), admin_url('admin-post.php')), 'wcai_export_leads');
        ?>
        <div class="wrap wcai-admin-wrap">
            <h1>Leads</h1>
            <?php if (isset($_GET['updated'])) : ?>
                <div class="notice notice-success is-dismissible"><p>Lead updated.</p></div>
            <?php endif; ?>
            <div class="wcai-panel">
                <form method="get" class="wcai-filter-form">
                    <input type="hidden" name="page" value="wcai-leads" />
                    <input type="search" name="s" value="<?php echo esc_attr($search); ?>" placeholder="Search leads" />
                    <select name="status">
                        <option value="" <?php selected($status, ''); ?>>All statuses</option>
                        <?php foreach (self::statuses() as $key => $label) : ?>
                            <option value="<?php echo esc_attr($key); ?>" <?php selected($status, $key); ?>><?php echo esc_html($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="button">Filter</button>
                    <a class="button button-secondary" href="<?php echo esc_url($export_url); ?>">Export CSV</a>
                </form>

                <table class="widefat striped wcai-leads-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Lead</th>
                            <th>Contact</th>
                            <th>Need</th>
                            <th>Page/Product</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($leads)) : ?>
                            <tr><td colspan="6">No leads found.</td></tr>
                        <?php else : ?>
                            <?php foreach ($leads as $lead) : ?>
                                <tr>
                                    <td><?php echo esc_html($lead['created_at']); ?></td>
                                    <td>
                                        <strong><?php echo esc_html($lead['name']); ?></strong><br />
                                        <span class="wcai-muted">ID #<?php echo esc_html($lead['id']); ?> - <?php echo esc_html($lead['source']); ?></span>
                                    </td>
                                    <td>
                                        <?php echo esc_html($lead['phone']); ?><br />
                                        <a href="mailto:<?php echo esc_attr($lead['email']); ?>"><?php echo esc_html($lead['email']); ?></a>
                                    </td>
                                    <td>
                                        <strong><?php echo esc_html($lead['service']); ?></strong><br />
                                        <?php if ($lead['budget']) : ?><span>Budget: <?php echo esc_html($lead['budget']); ?></span><br /><?php endif; ?>
                                        <?php if ($lead['urgency']) : ?><span>Urgency: <?php echo esc_html($lead['urgency']); ?></span><br /><?php endif; ?>
                                        <?php if ($lead['city']) : ?><span>City: <?php echo esc_html($lead['city']); ?></span><br /><?php endif; ?>
                                        <span><?php echo esc_html(wp_trim_words($lead['message'], 18)); ?></span>
                                    </td>
                                    <td>
                                        <?php if ($lead['product_name']) : ?><strong><?php echo esc_html($lead['product_name']); ?></strong><br /><?php endif; ?>
                                        <?php if ($lead['product_price']) : ?><span><?php echo esc_html($lead['product_price']); ?></span><br /><?php endif; ?>
                                        <?php if ($lead['page_url']) : ?><a href="<?php echo esc_url($lead['page_url']); ?>" target="_blank" rel="noopener">Open page</a><?php endif; ?>
                                    </td>
                                    <td>
                                        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="wcai-status-form">
                                            <input type="hidden" name="action" value="wcai_update_lead_status" />
                                            <input type="hidden" name="lead_id" value="<?php echo esc_attr($lead['id']); ?>" />
                                            <?php wp_nonce_field('wcai_update_lead_status_' . $lead['id']); ?>
                                            <select name="status">
                                                <?php foreach (self::statuses() as $key => $label) : ?>
                                                    <option value="<?php echo esc_attr($key); ?>" <?php selected($lead['status'], $key); ?>><?php echo esc_html($label); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button class="button button-small">Save</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

                <div class="wcai-pagination">
                    <?php if ($paged > 1) : ?>
                        <a class="button" href="<?php echo esc_url(add_query_arg(array('paged' => $paged - 1))); ?>">Previous</a>
                    <?php endif; ?>
                    <?php if (count($leads) === $limit) : ?>
                        <a class="button" href="<?php echo esc_url(add_query_arg(array('paged' => $paged + 1))); ?>">Next</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
    }

    public static function statuses()
    {
        return array(
            'new' => 'New',
            'contacted' => 'Contacted',
            'quoted' => 'Quoted',
            'won' => 'Won',
            'lost' => 'Lost'
        );
    }

    public static function update_lead_status()
    {
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized');
        }
        $lead_id = isset($_POST['lead_id']) ? (int) $_POST['lead_id'] : 0;
        check_admin_referer('wcai_update_lead_status_' . $lead_id);
        $status = isset($_POST['status']) ? sanitize_text_field(wp_unslash($_POST['status'])) : 'new';
        WCAI_DB::update_lead_status($lead_id, $status);
        wp_safe_redirect(admin_url('admin.php?page=wcai-leads&updated=1'));
        exit;
    }

    public static function export_leads()
    {
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized');
        }
        check_admin_referer('wcai_export_leads');
        $status = isset($_GET['status']) ? sanitize_text_field(wp_unslash($_GET['status'])) : '';
        $search = isset($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : '';
        $leads = WCAI_DB::get_leads(array('status' => $status, 'search' => $search, 'limit' => 5000, 'offset' => 0));

        nocache_headers();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=wappconvert-leads-' . gmdate('Y-m-d') . '.csv');

        $out = fopen('php://output', 'w');
        fputcsv($out, array('id', 'created_at', 'status', 'name', 'phone', 'email', 'service', 'budget', 'urgency', 'city', 'message', 'page_url', 'product_name', 'product_price', 'consent'));
        foreach ($leads as $lead) {
            fputcsv($out, array(
                $lead['id'], $lead['created_at'], $lead['status'], $lead['name'], $lead['phone'], $lead['email'], $lead['service'], $lead['budget'], $lead['urgency'], $lead['city'], $lead['message'], $lead['page_url'], $lead['product_name'], $lead['product_price'], $lead['consent']
            ));
        }
        fclose($out);
        exit;
    }
}
