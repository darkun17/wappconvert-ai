<?php
if (!defined('ABSPATH')) {
    exit;
}

class WCAI_Ajax
{
    public static function init()
    {
        add_action('wp_ajax_wcai_submit_lead', array(__CLASS__, 'submit_lead'));
        add_action('wp_ajax_nopriv_wcai_submit_lead', array(__CLASS__, 'submit_lead'));
        add_action('wp_ajax_wcai_search_faq', array(__CLASS__, 'search_faq'));
        add_action('wp_ajax_nopriv_wcai_search_faq', array(__CLASS__, 'search_faq'));
    }

    public static function submit_lead()
    {
        check_ajax_referer('wcai_frontend', 'nonce');

        if (!empty($_POST['company_website'])) {
            wp_send_json_error(array('message' => 'Spam detected.'), 400);
        }

        $settings = WCAI_DB::get_settings();

        $name = self::field('name');
        $phone = self::phone('phone');
        $email = sanitize_email(self::field('email'));
        $service = self::field('service');
        $budget = self::field('budget');
        $urgency = self::field('urgency');
        $city = self::field('city');
        $message = self::textarea('message');
        $source = self::field('source') ?: 'widget';
        $page_url = esc_url_raw(self::raw('page_url'));
        $product_id = isset($_POST['product_id']) ? absint($_POST['product_id']) : 0;
        $product_name = self::field('product_name');
        $product_price = self::field('product_price');
        $consent = !empty($_POST['consent']) ? 1 : 0;

        if ($name === '' || $phone === '' || $service === '') {
            wp_send_json_error(array('message' => 'Please complete name, WhatsApp and service.'), 422);
        }

        if ($settings['consent_required'] === '1' && !$consent) {
            wp_send_json_error(array('message' => 'Consent is required.'), 422);
        }

        if ($email !== '' && !is_email($email)) {
            wp_send_json_error(array('message' => 'Invalid email.'), 422);
        }

        $lead = array(
            'status' => 'new',
            'source' => $source,
            'name' => $name,
            'phone' => $phone,
            'email' => $email,
            'service' => $service,
            'budget' => $budget,
            'urgency' => $urgency,
            'city' => $city,
            'message' => $message,
            'page_url' => $page_url,
            'product_id' => $product_id,
            'product_name' => $product_name,
            'product_price' => $product_price,
            'transcript' => '',
            'data_json' => wp_json_encode(array(
                'site' => home_url(),
                'business_name' => $settings['business_name'],
                'submitted_at' => current_time('mysql')
            )),
            'ip_hash' => self::ip_hash(),
            'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? substr(sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])), 0, 255) : '',
            'consent' => $consent
        );

        $lead_id = WCAI_DB::insert_lead($lead);
        if (!$lead_id) {
            wp_send_json_error(array('message' => 'Could not save the lead.'), 500);
        }

        $lead['id'] = $lead_id;
        $whatsapp_message = self::build_message($settings['default_message_template'], $lead);
        $whatsapp_number = preg_replace('/\D+/', '', $settings['whatsapp_number']);
        $whatsapp_url = $whatsapp_number ? 'https://wa.me/' . $whatsapp_number . '?text=' . rawurlencode($whatsapp_message) : '';

        self::send_webhook($settings, $lead, $whatsapp_message, $whatsapp_url);
        self::send_notification($settings, $lead, $whatsapp_message);

        wp_send_json_success(array(
            'lead_id' => $lead_id,
            'message' => $settings['success_message'],
            'whatsapp_message' => $whatsapp_message,
            'whatsapp_url' => $whatsapp_url
        ));
    }

    public static function search_faq()
    {
        check_ajax_referer('wcai_frontend', 'nonce');
        $settings = WCAI_DB::get_settings();
        $question = self::textarea('question');
        if ($question === '') {
            wp_send_json_error(array('message' => 'Write a question first.'), 422);
        }

        $match = self::match_faq($question, $settings);
        wp_send_json_success($match);
    }

    private static function field($key)
    {
        return sanitize_text_field(self::raw($key));
    }

    private static function textarea($key)
    {
        return sanitize_textarea_field(self::raw($key));
    }

    private static function raw($key)
    {
        if (!isset($_POST[$key])) {
            return '';
        }
        return wp_unslash($_POST[$key]);
    }

    private static function phone($key)
    {
        $value = self::raw($key);
        $value = preg_replace('/[^0-9\+]/', '', $value);
        return substr($value, 0, 32);
    }

    private static function ip_hash()
    {
        $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
        if ($ip === '') {
            return '';
        }
        $salt = defined('AUTH_SALT') ? AUTH_SALT : wp_salt('auth');
        return hash_hmac('sha256', $ip, $salt);
    }

    public static function build_message($template, $lead)
    {
        $map = array(
            '{{id}}' => isset($lead['id']) ? $lead['id'] : '',
            '{{name}}' => $lead['name'],
            '{{phone}}' => $lead['phone'],
            '{{email}}' => $lead['email'],
            '{{service}}' => $lead['service'],
            '{{budget}}' => $lead['budget'],
            '{{urgency}}' => $lead['urgency'],
            '{{city}}' => $lead['city'],
            '{{message}}' => $lead['message'],
            '{{page_url}}' => $lead['page_url'],
            '{{product_name}}' => $lead['product_name'],
            '{{product_price}}' => $lead['product_price']
        );
        $message = strtr($template, $map);
        $message = preg_replace('/[ \t]+/', ' ', $message);
        return trim($message);
    }

    private static function send_webhook($settings, $lead, $whatsapp_message, $whatsapp_url)
    {
        if (empty($settings['webhook_url'])) {
            return;
        }

        $payload = array(
            'event' => 'lead.created',
            'lead' => $lead,
            'whatsapp_message' => $whatsapp_message,
            'whatsapp_url' => $whatsapp_url,
            'site_url' => home_url(),
            'plugin' => 'wappconvert-ai',
            'version' => WCAI_VERSION
        );

        $body = wp_json_encode($payload);
        $headers = array('Content-Type' => 'application/json');

        if (!empty($settings['webhook_secret'])) {
            $headers['X-WCAI-Signature'] = hash_hmac('sha256', $body, $settings['webhook_secret']);
        }

        wp_remote_post($settings['webhook_url'], array(
            'method' => 'POST',
            'headers' => $headers,
            'body' => $body,
            'timeout' => 8,
            'blocking' => false
        ));
    }

    private static function send_notification($settings, $lead, $whatsapp_message)
    {
        if ($settings['notify_admin'] !== '1' || empty($settings['lead_notify_email']) || !is_email($settings['lead_notify_email'])) {
            return;
        }

        $subject = 'New WappConvert lead: ' . $lead['name'];
        $body = "A new lead was captured.\n\n";
        $body .= "Name: {$lead['name']}\n";
        $body .= "Phone: {$lead['phone']}\n";
        $body .= "Email: {$lead['email']}\n";
        $body .= "Service: {$lead['service']}\n";
        $body .= "Budget: {$lead['budget']}\n";
        $body .= "Urgency: {$lead['urgency']}\n";
        $body .= "City: {$lead['city']}\n";
        $body .= "Message: {$lead['message']}\n";
        $body .= "Page: {$lead['page_url']}\n\n";
        $body .= "WhatsApp message:\n{$whatsapp_message}\n";

        wp_mail($settings['lead_notify_email'], $subject, $body);
    }

    private static function match_faq($question, $settings)
    {
        $items = isset($settings['faq_items']) && is_array($settings['faq_items']) ? $settings['faq_items'] : array();
        $normalized_question = self::normalize($question);
        $best = null;
        $best_score = 0;

        foreach ($items as $item) {
            $score = 0;
            $keywords_raw = isset($item['keywords']) ? $item['keywords'] : '';
            $keywords = array_filter(array_map('trim', explode(',', $keywords_raw)));

            foreach ($keywords as $keyword) {
                $kw = self::normalize($keyword);
                if ($kw === '') {
                    continue;
                }
                if (strpos($normalized_question, $kw) !== false) {
                    $score += 5;
                }
                $kw_words = explode(' ', $kw);
                foreach ($kw_words as $word) {
                    if (strlen($word) >= 4 && strpos($normalized_question, $word) !== false) {
                        $score += 1;
                    }
                }
            }

            $title = isset($item['question']) ? self::normalize($item['question']) : '';
            if ($title !== '' && strpos($normalized_question, $title) !== false) {
                $score += 4;
            }

            if ($score > $best_score && !empty($item['answer'])) {
                $best_score = $score;
                $best = $item;
            }
        }

        if ($best && $best_score > 0) {
            return array(
                'matched' => true,
                'question' => isset($best['question']) ? $best['question'] : '',
                'answer' => wp_kses_post($best['answer']),
                'score' => $best_score
            );
        }

        return array(
            'matched' => false,
            'question' => '',
            'answer' => wp_kses_post($settings['fallback_answer']),
            'score' => 0
        );
    }

    private static function normalize($text)
    {
        $text = strtolower(remove_accents((string) $text));
        $text = preg_replace('/[^a-z0-9\s]/', ' ', $text);
        $text = preg_replace('/\s+/', ' ', $text);
        return trim($text);
    }
}
