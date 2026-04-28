<?php
if (!defined('ABSPATH')) {
    exit;
}

class WCAI_Frontend
{
    private static $assets_enqueued = false;
    private static $localized = false;

    public static function init()
    {
        add_action('wp_enqueue_scripts', array(__CLASS__, 'register_assets'));
        add_action('wp_footer', array(__CLASS__, 'render_widget'));
        add_shortcode('wappconvert_form', array(__CLASS__, 'shortcode_form'));
    }

    public static function register_assets()
    {
        wp_register_style('wcai-frontend', WCAI_URL . 'assets/css/frontend.css', array(), WCAI_VERSION);
        wp_register_script('wcai-frontend', WCAI_URL . 'assets/js/frontend.js', array('jquery'), WCAI_VERSION, true);

        $settings = WCAI_DB::get_settings();
        if ($settings['enabled'] === '1') {
            self::enqueue_assets();
        }
    }

    public static function enqueue_assets()
    {
        if (!wp_style_is('wcai-frontend', 'registered')) {
            self::register_assets();
        }

        wp_enqueue_style('wcai-frontend');
        wp_enqueue_script('wcai-frontend');
        self::$assets_enqueued = true;

        if (!self::$localized) {
            $settings = WCAI_DB::get_settings();
            wp_localize_script('wcai-frontend', 'WCAI', array(
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('wcai_frontend'),
                'settings' => self::public_settings($settings),
                'context' => self::page_context(),
                'i18n' => array(
                    'required' => 'Please complete the required fields.',
                    'sending' => 'Sending...',
                    'send' => 'Send request',
                    'faqEmpty' => 'Write a question first.',
                    'faqSearching' => 'Searching answer...',
                    'continueWhatsApp' => 'Continue on WhatsApp'
                )
            ));
            self::$localized = true;
        }
    }

    public static function public_settings($settings)
    {
        $faq_public = array();
        if (!empty($settings['faq_items']) && is_array($settings['faq_items'])) {
            foreach ($settings['faq_items'] as $item) {
                if (!empty($item['question'])) {
                    $faq_public[] = array('question' => $item['question']);
                }
            }
        }

        return array(
            'businessName' => $settings['business_name'],
            'whatsappNumber' => preg_replace('/\D+/', '', $settings['whatsapp_number']),
            'position' => $settings['widget_position'],
            'ctaLabel' => $settings['cta_label'],
            'panelTitle' => $settings['panel_title'],
            'welcomeMessage' => $settings['welcome_message'],
            'qualifyingIntro' => $settings['qualifying_intro'],
            'successMessage' => $settings['success_message'],
            'primaryCta' => $settings['primary_cta'],
            'collectEmail' => $settings['collect_email'] === '1',
            'collectBudget' => $settings['collect_budget'] === '1',
            'collectCity' => $settings['collect_city'] === '1',
            'collectUrgency' => $settings['collect_urgency'] === '1',
            'consentRequired' => $settings['consent_required'] === '1',
            'consentLabel' => $settings['consent_label'],
            'showBranding' => $settings['show_branding'] === '1',
            'brandLabel' => $settings['brand_label'],
            'faqItems' => $faq_public
        );
    }

    public static function page_context()
    {
        $context = array(
            'pageUrl' => is_singular() ? get_permalink() : home_url(add_query_arg(array(), isset($_SERVER['REQUEST_URI']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'])) : '/')),
            'pageTitle' => is_singular() ? get_the_title() : get_bloginfo('name'),
            'productId' => 0,
            'productName' => '',
            'productPrice' => ''
        );

        if (function_exists('is_product') && is_product()) {
            global $product;
            if ($product && is_a($product, 'WC_Product')) {
                $context['productId'] = (int) $product->get_id();
                $context['productName'] = $product->get_name();
                $context['productPrice'] = wp_strip_all_tags($product->get_price_html());
            }
        }

        return $context;
    }

    public static function render_widget()
    {
        $settings = WCAI_DB::get_settings();
        if ($settings['enabled'] !== '1') {
            return;
        }
        self::enqueue_assets();
        $position = $settings['widget_position'] === 'left' ? 'left' : 'right';
        ?>
        <div class="wcai-widget wcai-widget-<?php echo esc_attr($position); ?>" data-wcai-widget>
            <button type="button" class="wcai-floating-button" data-wcai-open aria-label="<?php echo esc_attr($settings['cta_label']); ?>">
                <span class="wcai-dot"></span>
                <span><?php echo esc_html($settings['cta_label']); ?></span>
            </button>

            <section class="wcai-panel" data-wcai-panel aria-live="polite" hidden>
                <header class="wcai-panel-header">
                    <div>
                        <strong><?php echo esc_html($settings['panel_title']); ?></strong>
                        <small><?php echo esc_html($settings['business_name']); ?></small>
                    </div>
                    <button type="button" class="wcai-close" data-wcai-close aria-label="Close">&times;</button>
                </header>

                <div class="wcai-panel-body">
                    <div class="wcai-bot-message"><?php echo wp_kses_post(wpautop($settings['welcome_message'])); ?></div>

                    <?php self::render_faq_box(); ?>

                    <div class="wcai-divider"></div>
                    <h4><?php echo esc_html($settings['primary_cta']); ?></h4>
                    <p class="wcai-small"><?php echo esc_html($settings['qualifying_intro']); ?></p>
                    <?php echo self::form_html('widget', $settings['default_service']); ?>
                </div>

                <?php if ($settings['show_branding'] === '1') : ?>
                    <footer class="wcai-branding">Powered by <?php echo esc_html($settings['brand_label']); ?></footer>
                <?php endif; ?>
            </section>
        </div>
        <?php
    }

    public static function render_faq_box()
    {
        $settings = WCAI_DB::get_settings();
        $faq_items = isset($settings['faq_items']) && is_array($settings['faq_items']) ? $settings['faq_items'] : array();
        ?>
        <div class="wcai-faq-box">
            <label class="wcai-label" for="wcai-faq-question">Pregunta rapida</label>
            <div class="wcai-faq-search">
                <input type="text" id="wcai-faq-question" data-wcai-faq-input placeholder="Escribe tu pregunta" />
                <button type="button" data-wcai-faq-search>Buscar</button>
            </div>
            <?php if (!empty($faq_items)) : ?>
                <div class="wcai-faq-chips">
                    <?php foreach ($faq_items as $item) : ?>
                        <?php if (!empty($item['question'])) : ?>
                            <button type="button" data-wcai-faq-chip="<?php echo esc_attr($item['question']); ?>"><?php echo esc_html($item['question']); ?></button>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <div class="wcai-faq-answer" data-wcai-faq-answer hidden></div>
        </div>
        <?php
    }

    public static function shortcode_form($atts)
    {
        $atts = shortcode_atts(array(
            'service' => '',
            'title' => 'Solicitar cotizacion',
            'source' => 'shortcode'
        ), $atts, 'wappconvert_form');

        self::enqueue_assets();
        $settings = WCAI_DB::get_settings();
        $service = $atts['service'] !== '' ? sanitize_text_field($atts['service']) : $settings['default_service'];

        ob_start();
        ?>
        <div class="wcai-shortcode-form">
            <h3><?php echo esc_html($atts['title']); ?></h3>
            <p><?php echo esc_html($settings['qualifying_intro']); ?></p>
            <?php echo self::form_html(sanitize_text_field($atts['source']), $service); ?>
        </div>
        <?php
        return ob_get_clean();
    }

    public static function form_html($source = 'widget', $service = '')
    {
        $settings = WCAI_DB::get_settings();
        $uid = 'wcai-form-' . wp_rand(1000, 999999);
        ob_start();
        ?>
        <form class="wcai-lead-form" id="<?php echo esc_attr($uid); ?>" data-wcai-lead-form>
            <div class="wcai-honeypot" aria-hidden="true"><label>Website <input type="text" name="company_website" tabindex="-1" autocomplete="off" /></label></div>
            <input type="hidden" name="source" value="<?php echo esc_attr($source); ?>" />
            <input type="hidden" name="product_id" data-wcai-product-id value="" />
            <input type="hidden" name="product_name" data-wcai-product-name value="" />
            <input type="hidden" name="product_price" data-wcai-product-price value="" />
            <input type="hidden" name="page_url" data-wcai-page-url value="" />

            <label class="wcai-label">Nombre *</label>
            <input type="text" name="name" required autocomplete="name" />

            <label class="wcai-label">WhatsApp *</label>
            <input type="tel" name="phone" required autocomplete="tel" placeholder="593999999999" />

            <?php if ($settings['collect_email'] === '1') : ?>
                <label class="wcai-label">Email</label>
                <input type="email" name="email" autocomplete="email" />
            <?php endif; ?>

            <label class="wcai-label">Servicio o producto *</label>
            <input type="text" name="service" required value="<?php echo esc_attr($service); ?>" />

            <?php if ($settings['collect_budget'] === '1') : ?>
                <label class="wcai-label">Presupuesto aproximado</label>
                <select name="budget">
                    <option value="">Selecciona</option>
                    <option value="Menos de 500">Menos de 500</option>
                    <option value="500 a 1000">500 a 1000</option>
                    <option value="1000 a 3000">1000 a 3000</option>
                    <option value="3000 o mas">3000 o mas</option>
                    <option value="A definir">A definir</option>
                </select>
            <?php endif; ?>

            <?php if ($settings['collect_urgency'] === '1') : ?>
                <label class="wcai-label">Urgencia</label>
                <select name="urgency">
                    <option value="">Selecciona</option>
                    <option value="Hoy">Hoy</option>
                    <option value="Esta semana">Esta semana</option>
                    <option value="Este mes">Este mes</option>
                    <option value="Solo estoy comparando">Solo estoy comparando</option>
                </select>
            <?php endif; ?>

            <?php if ($settings['collect_city'] === '1') : ?>
                <label class="wcai-label">Ciudad</label>
                <input type="text" name="city" autocomplete="address-level2" />
            <?php endif; ?>

            <label class="wcai-label">Mensaje</label>
            <textarea name="message" rows="3" placeholder="Cuentanos que necesitas"></textarea>

            <?php if ($settings['consent_required'] === '1') : ?>
                <label class="wcai-consent"><input type="checkbox" name="consent" value="1" required /> <span><?php echo esc_html($settings['consent_label']); ?></span></label>
            <?php endif; ?>

            <button type="submit" class="wcai-submit-button"><?php echo esc_html($settings['primary_cta']); ?></button>
            <div class="wcai-form-response" data-wcai-form-response hidden></div>
        </form>
        <?php
        return ob_get_clean();
    }
}
