<?php
if (!defined('ABSPATH')) {
    exit;
}

class WCAI_DB
{
    public static function table_name()
    {
        global $wpdb;
        return $wpdb->prefix . 'wcai_leads';
    }

    public static function defaults()
    {
        return array(
            'enabled' => '1',
            'business_name' => get_bloginfo('name'),
            'whatsapp_number' => '',
            'widget_position' => 'right',
            'cta_label' => 'Hablar por WhatsApp',
            'panel_title' => 'Asistente comercial',
            'welcome_message' => 'Hola. Soy el asistente comercial. Puedo ayudarte con preguntas frecuentes, cotizaciones y contacto por WhatsApp.',
            'qualifying_intro' => 'Dejanos tus datos y te enviaremos la informacion por WhatsApp.',
            'default_service' => 'Consulta general',
            'default_message_template' => "Hola, soy {{name}}. Vengo desde la web: {{page_url}}. Me interesa: {{service}}. Mensaje: {{message}}",
            'success_message' => 'Gracias. Tu solicitud fue registrada. Puedes continuar la conversacion por WhatsApp.',
            'fallback_answer' => 'No tengo una respuesta exacta para esa pregunta. Puedes enviarnos tu consulta por WhatsApp para ayudarte mejor.',
            'primary_cta' => 'Solicitar cotizacion',
            'collect_email' => '1',
            'collect_budget' => '1',
            'collect_city' => '1',
            'collect_urgency' => '1',
            'consent_required' => '1',
            'consent_label' => 'Acepto ser contactado por WhatsApp, email o telefono sobre mi solicitud.',
            'webhook_url' => '',
            'webhook_secret' => '',
            'lead_notify_email' => get_option('admin_email'),
            'notify_admin' => '0',
            'faq_items' => array(
                array(
                    'keywords' => 'precio,costo,valor,cotizacion,cuanto cuesta',
                    'question' => 'Precios y cotizaciones',
                    'answer' => 'Podemos darte una cotizacion segun tu necesidad. Presiona Solicitar cotizacion y un asesor te contactara por WhatsApp.'
                ),
                array(
                    'keywords' => 'horario,atienden,atencion,abierto',
                    'question' => 'Horarios de atencion',
                    'answer' => 'Nuestro equipo revisara tu consulta y te respondera lo antes posible por WhatsApp.'
                )
            ),
            'brand_label' => 'WappConvert AI',
            'show_branding' => '0'
        );
    }

    public static function get_settings()
    {
        $stored = get_option('wcai_settings', array());
        if (!is_array($stored)) {
            $stored = array();
        }
        return wp_parse_args($stored, self::defaults());
    }

    public static function update_settings($settings)
    {
        $defaults = self::defaults();
        $clean = array();

        foreach ($defaults as $key => $default) {
            if ($key === 'faq_items') {
                $clean[$key] = isset($settings[$key]) && is_array($settings[$key]) ? self::sanitize_faq_items($settings[$key]) : $default;
                continue;
            }

            if (isset($settings[$key])) {
                if (in_array($key, array('enabled', 'collect_email', 'collect_budget', 'collect_city', 'collect_urgency', 'consent_required', 'notify_admin', 'show_branding'), true)) {
                    $clean[$key] = $settings[$key] ? '1' : '0';
                } elseif (in_array($key, array('default_message_template', 'welcome_message', 'qualifying_intro', 'success_message', 'fallback_answer', 'consent_label'), true)) {
                    $clean[$key] = wp_kses_post(wp_unslash($settings[$key]));
                } elseif ($key === 'webhook_url') {
                    $clean[$key] = esc_url_raw(wp_unslash($settings[$key]));
                } elseif ($key === 'lead_notify_email') {
                    $clean[$key] = sanitize_email(wp_unslash($settings[$key]));
                } else {
                    $clean[$key] = sanitize_text_field(wp_unslash($settings[$key]));
                }
            } else {
                $clean[$key] = in_array($key, array('enabled', 'collect_email', 'collect_budget', 'collect_city', 'collect_urgency', 'consent_required', 'notify_admin', 'show_branding'), true) ? '0' : $default;
            }
        }

        if (!in_array($clean['widget_position'], array('left', 'right'), true)) {
            $clean['widget_position'] = 'right';
        }

        update_option('wcai_settings', $clean, false);
        return $clean;
    }

    public static function sanitize_faq_items($items)
    {
        $clean = array();
        foreach ($items as $item) {
            $question = isset($item['question']) ? sanitize_text_field(wp_unslash($item['question'])) : '';
            $keywords = isset($item['keywords']) ? sanitize_text_field(wp_unslash($item['keywords'])) : '';
            $answer = isset($item['answer']) ? wp_kses_post(wp_unslash($item['answer'])) : '';

            if ($question === '' && $keywords === '' && $answer === '') {
                continue;
            }

            $clean[] = array(
                'question' => $question,
                'keywords' => $keywords,
                'answer' => $answer
            );
        }
        return array_values($clean);
    }

    public static function activate()
    {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $table = self::table_name();
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$table} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            status VARCHAR(30) NOT NULL DEFAULT 'new',
            source VARCHAR(80) NOT NULL DEFAULT 'widget',
            name VARCHAR(190) NOT NULL DEFAULT '',
            phone VARCHAR(80) NOT NULL DEFAULT '',
            email VARCHAR(190) NOT NULL DEFAULT '',
            service VARCHAR(190) NOT NULL DEFAULT '',
            budget VARCHAR(120) NOT NULL DEFAULT '',
            urgency VARCHAR(120) NOT NULL DEFAULT '',
            city VARCHAR(120) NOT NULL DEFAULT '',
            message TEXT NULL,
            page_url TEXT NULL,
            product_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            product_name VARCHAR(255) NOT NULL DEFAULT '',
            product_price VARCHAR(120) NOT NULL DEFAULT '',
            transcript LONGTEXT NULL,
            data_json LONGTEXT NULL,
            ip_hash VARCHAR(128) NOT NULL DEFAULT '',
            user_agent VARCHAR(255) NOT NULL DEFAULT '',
            consent TINYINT(1) NOT NULL DEFAULT 0,
            PRIMARY KEY  (id),
            KEY status (status),
            KEY created_at (created_at),
            KEY email (email),
            KEY phone (phone)
        ) {$charset_collate};";

        dbDelta($sql);

        if (!get_option('wcai_settings')) {
            update_option('wcai_settings', self::defaults(), false);
        }
    }

    public static function uninstall()
    {
        $settings = get_option('wcai_settings', array());
        if (is_array($settings) && !empty($settings['delete_data_on_uninstall'])) {
            global $wpdb;
            $wpdb->query('DROP TABLE IF EXISTS ' . self::table_name());
            delete_option('wcai_settings');
        }
    }

    public static function insert_lead($lead)
    {
        global $wpdb;
        $table = self::table_name();
        $now = current_time('mysql');

        $defaults = array(
            'created_at' => $now,
            'updated_at' => $now,
            'status' => 'new',
            'source' => 'widget',
            'name' => '',
            'phone' => '',
            'email' => '',
            'service' => '',
            'budget' => '',
            'urgency' => '',
            'city' => '',
            'message' => '',
            'page_url' => '',
            'product_id' => 0,
            'product_name' => '',
            'product_price' => '',
            'transcript' => '',
            'data_json' => '',
            'ip_hash' => '',
            'user_agent' => '',
            'consent' => 0
        );

        $data = wp_parse_args($lead, $defaults);
        $formats = array('%s','%s','%s','%s','%s','%s','%s','%s','%s','%s','%s','%s','%d','%s','%s','%s','%s','%s','%s','%d');
        $result = $wpdb->insert($table, $data, $formats);
        if (!$result) {
            return false;
        }
        return (int) $wpdb->insert_id;
    }

    public static function count_leads($status = '')
    {
        global $wpdb;
        $table = self::table_name();
        if ($status !== '') {
            return (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$table} WHERE status = %s", $status));
        }
        return (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table}");
    }

    public static function get_leads($args = array())
    {
        global $wpdb;
        $table = self::table_name();
        $args = wp_parse_args($args, array(
            'status' => '',
            'search' => '',
            'limit' => 25,
            'offset' => 0
        ));

        $where = array('1=1');
        $params = array();

        if ($args['status'] !== '') {
            $where[] = 'status = %s';
            $params[] = $args['status'];
        }

        if ($args['search'] !== '') {
            $like = '%' . $wpdb->esc_like($args['search']) . '%';
            $where[] = '(name LIKE %s OR phone LIKE %s OR email LIKE %s OR service LIKE %s OR city LIKE %s)';
            array_push($params, $like, $like, $like, $like, $like);
        }

        $sql = "SELECT * FROM {$table} WHERE " . implode(' AND ', $where) . " ORDER BY created_at DESC LIMIT %d OFFSET %d";
        $params[] = (int) $args['limit'];
        $params[] = (int) $args['offset'];

        return $wpdb->get_results($wpdb->prepare($sql, $params), ARRAY_A);
    }

    public static function update_lead_status($id, $status)
    {
        global $wpdb;
        $allowed = array('new', 'contacted', 'quoted', 'won', 'lost');
        if (!in_array($status, $allowed, true)) {
            return false;
        }
        return $wpdb->update(
            self::table_name(),
            array('status' => $status, 'updated_at' => current_time('mysql')),
            array('id' => (int) $id),
            array('%s', '%s'),
            array('%d')
        );
    }
}
