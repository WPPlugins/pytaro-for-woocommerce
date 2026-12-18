<?php
namespace Pytaro\WooCommerce\Integrated;

defined('ABSPATH') || exit;

const SALES_SCRIPT = 'pytaro-woo-measurement';
const CART_NOTICE = 'pytaro_sales_cart_notice';

function measurement_installation(): string
{
    if (!class_exists('WooCommerce')) {
        return '';
    }
    $config = settings();
    if (!opted_in($config['enabled'] ?? false) || validate_origin($config['origin'] ?? '') !== DEFAULT_ORIGIN) {
        return '';
    }
    return validate_install_id($config['installation_id'] ?? '');
}

function measurement_allowed(): bool
{
    // This flag grants no access to an order. It prevents any order lookup
    // before explicit consent and contains neither the ticket nor an identifier.
    return isset($_COOKIE['__Host-pytaro_measure'])
        && is_string($_COOKIE['__Host-pytaro_measure'])
        && filter_var(wp_unslash($_COOKIE['__Host-pytaro_measure']), FILTER_VALIDATE_REGEXP, ['options' => ['regexp' => '/\A1\z/']]) === '1'
        && (!isset($_SERVER['HTTP_SEC_GPC']) || sanitize_text_field(wp_unslash($_SERVER['HTTP_SEC_GPC'])) === '0')
        && (!isset($_SERVER['HTTP_DNT']) || sanitize_text_field(wp_unslash($_SERVER['HTTP_DNT'])) === '0')
        && (!function_exists('wp_has_consent') || wp_has_consent('statistics') === true)
        && measurement_installation() !== '';
}

final class Events
{
    private $purchase = null;
    private $cart_added = false;

    public function __construct()
    {
        add_action('woocommerce_add_to_cart', [$this, 'classic_form_added'], 30, 0);
        add_action('woocommerce_thankyou', [$this, 'confirmed_order'], 20);
        // Also works when the Blocks template contains Totals without Additional Information.
        add_action('woocommerce_order_details_after_order_table', [$this, 'confirmed_order'], 20);
        add_action('template_redirect', [$this, 'protect_receipt'], 1);
        add_action('wp_enqueue_scripts', [$this, 'enqueue'], 8);
        add_filter('script_loader_tag', [$this, 'configure'], 20, 2);
    }

    public function protect_receipt(): void
    {
        if (measurement_installation() === '' || headers_sent()) {
            return;
        }
        if (is_order_received_page() || (measurement_allowed() && WC()->session && WC()->session->get(CART_NOTICE))) {
            nocache_headers();
        }
    }

    public function classic_form_added(): void
    {
        // AJAX normally dispatches added_to_cart. With redirect enabled it navigates
        // before that event. A standard HTML form has no JS success event either.
        if ((defined('REST_REQUEST') && REST_REQUEST) ||
            (wp_doing_ajax() ? get_option('woocommerce_cart_redirect_after_add') !== 'yes' : is_admin()) ||
            !measurement_allowed() || !WC()->session) {
            return;
        }
        WC()->session->set(CART_NOTICE, time());
    }

    public function enqueue(): void
    {
        if (is_admin() || measurement_installation() === '') {
            return;
        }
        $session = measurement_allowed() ? WC()->session : null;
        $added = $session ? $session->get(CART_NOTICE) : null;
        if ($added !== null) {
            unset($session->{CART_NOTICE});
            if (is_int($added) && $added <= time() && $added >= time() - 120 && WC()->cart && !WC()->cart->is_empty()) {
                $this->cart_added = $added;
            }
        }

        if (!$this->cart_added && !is_woocommerce() && !is_cart() && !is_checkout() && !is_order_received_page()
            && !has_block('woocommerce/product-collection') && !has_block('woocommerce/add-to-cart-with-options')) {
            return;
        }
        $options = ['in_footer' => true, 'strategy' => 'defer'];
        $dependencies = wp_script_is('jquery', 'enqueued') || wp_script_is('wc-add-to-cart', 'enqueued') ? ['jquery'] : [];
        wp_enqueue_script(SALES_SCRIPT, plugins_url('measurement.js', PYTARO_WOO_MAIN), $dependencies, VERSION, $options);
    }

    public function confirmed_order($value): void
    {
        // Woo invokes these rendering hooks only after its shopper/guest verification.
        // Never infer a purchase from a URL, order number, or payment button alone.
        if ($this->purchase !== null || !measurement_allowed() || !is_order_received_page()) {
            return;
        }
        $id = $value instanceof \WC_Order ? $value->get_id() : $value;
        $endpoint = get_query_var('order-received');
        if (!is_scalar($endpoint) || !is_scalar($id) || !preg_match('/^[1-9][0-9]*$/D', (string) $id)
            || (string) $id !== (string) $endpoint) {
            return;
        }
        // Read-only checkout URL supplied by WooCommerce, never echoed or forwarded.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- WooCommerce supplies the receipt key instead of a form nonce. The order and owner are checked below.
        $key = isset($_GET['key']) && is_string($_GET['key']) ? sanitize_text_field(wp_unslash($_GET['key'])) : '';
        $order = wc_get_order((int) $id);
        if (!$order instanceof \WC_Order || $order->get_type() !== 'shop_order'
            || (string) $order->get_id() !== (string) $id || $key === '' || !$order->key_is_valid($key)
            || ($order->get_customer_id() && (int) $order->get_customer_id() !== get_current_user_id())) {
            return;
        }
        // Count confirmed orders, including cash on delivery. Never infer that the
        // merchant has collected payment on a COD order.
        if (!$order->has_status(['processing', 'completed'])
            && !($order->has_status('on-hold') && $order->get_payment_method() === 'cod')) {
            return;
        }
        $currency = (string) $order->get_currency();
        $total = (string) $order->get_total();
        $created = $order->get_date_created();
        if (!$created instanceof \DateTimeInterface || $created->getTimestamp() <= 0
            || !preg_match('/^[A-Z]{3}$/D', $currency)
            || !preg_match('/^(0|[1-9][0-9]{0,8})(?:\.([0-9]{1,3})0*)?$/D', $total, $parts)) {
            return;
        }
        $amount = $parts[1] . '.' . str_pad(rtrim($parts[2] ?? '', '0'), 2, '0');
        $this->purchase = [
            'data-pytaro-order' => hash_hmac('sha256', 'pytaro-sales:v1:' . get_current_blog_id() . ':' . $id, wp_salt('auth')),
            // For the local consent-window check only. The bridge omits this from the API request.
            'data-pytaro-created' => $created->getTimestamp() . '000',
            'data-pytaro-amount' => $amount,
            'data-pytaro-currency' => $currency,
        ];
    }

    public function configure(string $tag, string $handle): string
    {
        if ($handle !== SALES_SCRIPT) {
            return $tag;
        }
        $id = measurement_installation();
        if ($id === '') {
            return '';
        }
        $processor = new \WP_HTML_Tag_Processor($tag);
        if (!$processor->next_tag('SCRIPT')) {
            return $tag;
        }
        $processor->set_attribute('data-pytaro-installation', $id);
        if (measurement_allowed()) {
            if ($this->cart_added) {
                $processor->set_attribute('data-pytaro-cart', $this->cart_added . '000');
            }
            foreach ($this->purchase ?? [] as $name => $value) {
                $processor->set_attribute($name, $value);
            }
        }
        return $processor->get_updated_html();
    }
}

