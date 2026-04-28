=== WappConvert AI ===
Contributors: math3son
Tags: whatsapp, leads, woocommerce, chatbot, forms, webhook
Requires at least: 6.0
Tested up to: 6.6
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later

Smart WhatsApp lead capture, deterministic FAQ bot, quote forms, WooCommerce context, webhooks, and agency-ready settings for WordPress.

== Description ==

WappConvert AI helps WordPress and WooCommerce sites convert visitors into qualified WhatsApp leads.

Features:

* Floating WhatsApp assistant widget.
* Configurable lead capture form.
* Deterministic FAQ bot based on administrator-configured answers.
* WooCommerce product context in messages.
* Dashboard with captured leads.
* CSV export.
* Webhook to Make, n8n, Zapier, CRM or Google Sheets.
* Email notifications.
* Shortcode: [wappconvert_form].
* Agency-friendly branding controls.

This MVP intentionally uses deterministic FAQ answers instead of unrestricted AI generation, which helps reduce hallucinations and support risk.

== Installation ==

1. Upload the plugin ZIP in WordPress Admin > Plugins > Add New > Upload Plugin.
2. Activate WappConvert AI.
3. Go to WappConvert AI > Settings.
4. Add the WhatsApp number with country code.
5. Customize messages, lead fields, FAQ rows and webhook URL.
6. Test the widget on the public site.

== Shortcode ==

Use this shortcode on landing pages:

[wappconvert_form]

With custom service:

[wappconvert_form service="Web design" title="Request quote"]

== Privacy ==

The plugin stores lead data in the WordPress database. It hashes IP addresses and stores user agent metadata. Site owners should update their privacy policy and configure consent text according to local rules.

== Changelog ==

= 0.1.0 =
* Initial MVP release.
