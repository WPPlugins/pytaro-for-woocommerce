<?php
namespace Pytaro\WooCommerce\Integrated;

defined('ABSPATH') || exit;

const OPTION = 'pytaro_woocommerce_widget';
const GROUP = 'pytaro_woocommerce';
const DEFAULT_ORIGIN = 'https://app.pytaro.com';
const PILOT_ORIGIN = 'https://pilot.pytaro.com';
const VERSION = '0.4.0';
const WIDGET_SCRIPT = 'pytaro-woocommerce-widget-embed';
const WIDGET_FALLBACK = 'pytaro-woocommerce-widget-fallback';

function validate_origin($value): string
{
    $value = is_string($value) ? strtolower(trim($value)) : '';
    if (substr($value, -1) === '/') {
        $value = substr($value, 0, -1);
    }
    if (substr($value, -4) === ':443') {
        $value = substr($value, 0, -4);
    }

    return in_array($value, [DEFAULT_ORIGIN, PILOT_ORIGIN], true) ? $value : '';
}

function validate_install_id($value): string
{
    $value = is_string($value) ? trim($value) : '';
    return preg_match('/\A[A-Za-z0-9_-]{43}\z/', $value) ? $value : '';
}

function opted_in($value): bool
{
    return in_array($value, [true, 1, '1'], true);
}

function sanitize_settings($input): array
{
    $input = is_array($input) ? $input : [];
    $raw_id = $input['installation_id'] ?? '';
    $origin = validate_origin($input['origin'] ?? DEFAULT_ORIGIN);
    $id = validate_install_id($raw_id);
    $enabled = opted_in($input['enabled'] ?? false);

    if ($origin === '') {
        add_settings_error(OPTION, 'invalid_origin',
            __('Select a supported Pytaro service address.', 'pytaro-for-woocommerce'));
    }
    if ($id === '' && ($enabled || $raw_id !== '')) {
        add_settings_error(OPTION, 'invalid_id',
            __('Paste the 43-character installation ID from your Pytaro dashboard.', 'pytaro-for-woocommerce'));
    }

    return [
        'origin' => $origin === '' ? DEFAULT_ORIGIN : $origin,
        'installation_id' => $origin === '' ? '' : $id,
        'enabled' => $enabled && $id !== '' && $origin !== '',
    ];
}

function settings(): array
{
    $stored = get_option(OPTION, []);
    return is_array($stored) ? $stored : [];
}

function settings_link(array $links): array
{
    if (current_user_can('manage_options') && class_exists('WooCommerce')) {
        array_unshift($links, '<a href="' . esc_url(admin_url('admin.php?page=pytaro-for-woocommerce')) . '">' .
            esc_html__('Settings', 'pytaro-for-woocommerce') . '</a>');
    }
    return $links;
}

function register_settings(): void
{
    register_setting(GROUP, OPTION, [
        'type' => 'object',
        'sanitize_callback' => __NAMESPACE__ . '\sanitize_settings',
        'default' => ['origin' => DEFAULT_ORIGIN, 'installation_id' => '', 'enabled' => false],
    ]);
}

function register_menu(): void
{
    if (class_exists('WooCommerce')) {
        $page = add_submenu_page(
            'woocommerce',
            __('Pytaro', 'pytaro-for-woocommerce'),
            __('Pytaro', 'pytaro-for-woocommerce'),
            'manage_options',
            'pytaro-for-woocommerce',
            __NAMESPACE__ . '\settings_page'
        );
        if ($page) {
            add_action('load-' . $page, static function () {
                wp_enqueue_script('pytaro-woocommerce-setup', plugins_url('setup.js', PYTARO_WOO_MAIN), [], VERSION, true);
            });
        }
    }
}

function settings_page(): void
{
    if (!current_user_can('manage_options')) {
        return;
    }

    $polish = storefront_language() === 'pl';
    $terms = $polish ? 'https://pytaro.com/regulamin/' : 'https://pytaro.com/en/terms/';
    $privacy = $polish ? 'https://pytaro.com/polityka-prywatnosci/' : 'https://pytaro.com/en/privacy/';
    $settings = settings();
    $origin = validate_origin($settings['origin'] ?? '');
    $id = $origin === '' ? '' : validate_install_id($settings['installation_id'] ?? '');
    $first = $id === '' && $origin !== PILOT_ORIGIN;
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('Pytaro', 'pytaro-for-woocommerce'); ?></h1>
        <?php if ($first) : ?>
            <p><?php esc_html_e('In Pytaro, verify your email and store domain. Choose Connect with WooCommerce, approve read access and return to Pytaro. When your catalog is ready, review the answers, enable the catalog, publish your knowledge and turn on the widget. Open WordPress from Pytaro or paste the installation ID here. Check the ID before you connect.', 'pytaro-for-woocommerce'); ?></p>
        <?php endif; ?>
        <p><a href="<?php echo esc_url($origin ?: DEFAULT_ORIGIN); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Open the Pytaro dashboard', 'pytaro-for-woocommerce'); ?></a></p>
        <?php settings_errors(OPTION); ?>
        <form action="<?php echo esc_url(admin_url('options.php')); ?>" method="post">
            <?php settings_fields(GROUP); ?>
            <table class="form-table" role="presentation">
                <?php if ($origin === PILOT_ORIGIN) : ?>
                <tr>
                    <th scope="row"><label for="pytaro-origin"><?php esc_html_e('Pytaro service address', 'pytaro-for-woocommerce'); ?></label></th>
                    <td><select id="pytaro-origin" name="<?php echo esc_attr(OPTION); ?>[origin]">
                        <option value="<?php echo esc_attr(DEFAULT_ORIGIN); ?>" <?php selected($origin, DEFAULT_ORIGIN); ?>>
                            app.pytaro.com
                        </option>
                        <?php if ($origin === PILOT_ORIGIN) : ?>
                            <option value="<?php echo esc_attr(PILOT_ORIGIN); ?>" selected>
                                <?php esc_html_e('Existing installation (pilot.pytaro.com)', 'pytaro-for-woocommerce'); ?>
                            </option>
                        <?php endif; ?>
                    </select></td>
                </tr>
                <?php endif; ?>
                <tr>
                    <th scope="row"><label for="pytaro-installation"><?php esc_html_e('Installation ID', 'pytaro-for-woocommerce'); ?></label></th>
                    <td><input id="pytaro-installation" type="text" class="regular-text" name="<?php echo esc_attr(OPTION); ?>[installation_id]"
                        autocomplete="off" spellcheck="false" pattern="[A-Za-z0-9_\-]{43}" minlength="43" <?php if ($first) { echo 'required'; } ?> value="<?php echo esc_attr($id); ?>"></td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Widget', 'pytaro-for-woocommerce'); ?></th>
                    <td>
                        <?php if ($first) : ?>
                            <input type="hidden" name="<?php echo esc_attr(OPTION); ?>[enabled]" value="1">
                        <?php else : ?>
                        <label><input type="checkbox" name="<?php echo esc_attr(OPTION); ?>[enabled]"
                        value="1" <?php checked($id !== '' && opted_in($settings['enabled'] ?? false)); ?>>
                        <?php esc_html_e('Enable the Pytaro service on WooCommerce catalog pages', 'pytaro-for-woocommerce'); ?></label>
                        <?php endif; ?>
                        <p class="description"><?php esc_html_e('Enabling the widget connects visitors on these pages to Pytaro. Pytaro processes chat messages and the request information needed to display the chat and reply.', 'pytaro-for-woocommerce'); ?>
                            <?php esc_html_e('With the shopper’s permission, Pytaro can link product clicks, cart actions and confirmed orders to their conversation for up to 24 hours. The shopper can withdraw permission in the chat.', 'pytaro-for-woocommerce'); ?>
                            <a href="<?php echo esc_url($terms); ?>"><?php esc_html_e('Service terms', 'pytaro-for-woocommerce'); ?></a>
                            · <a href="<?php echo esc_url($privacy); ?>"><?php esc_html_e('Privacy policy', 'pytaro-for-woocommerce'); ?></a>
                        </p></td>
                </tr>
            </table>
            <?php submit_button($first ? __('Connect and enable Pytaro on catalog pages', 'pytaro-for-woocommerce') : null); ?>
        </form>
        <?php if (!$first) : ?>
            <p><?php esc_html_e('To disconnect completely, disable this widget, disconnect the catalog in Pytaro and revoke the corresponding read key in WooCommerce → Settings → Advanced → REST API.', 'pytaro-for-woocommerce'); ?></p>
        <?php endif; ?>
    </div>
    <?php
}

// Use the storefront locale selected by WordPress or the shop's locale plugin.
// Send only the supported language, never the page URL or any extra parameters.
function storefront_language(): string
{
    return preg_match('/^pl(?:[-_]|$)/i', get_locale()) ? 'pl' : 'en';
}

function active_installation(): array
{
    if (!class_exists('WooCommerce') || !function_exists('is_woocommerce') || !is_woocommerce()) {
        return [];
    }

    $settings = settings();
    if (!opted_in($settings['enabled'] ?? false)) {
        return [];
    }

    $origin = validate_origin($settings['origin'] ?? '');
    $id = validate_install_id($settings['installation_id'] ?? '');
    return $origin !== '' && $id !== '' ? ['url' => $origin . '/widget/' . $id] : [];
}

function enqueue_widget_assets(): void
{
    $installation = active_installation();
    if ($installation === []) {
        return;
    }

    wp_enqueue_style('pytaro-woocommerce-widget', plugins_url('widget.css', PYTARO_WOO_MAIN), [], VERSION);
    $dependencies = wp_script_is(SALES_SCRIPT, 'enqueued') ? [SALES_SCRIPT] : [];
    wp_enqueue_script(WIDGET_SCRIPT, plugins_url('widget-embed.js', PYTARO_WOO_MAIN), $dependencies, VERSION, [
        'in_footer' => true,
        'strategy' => 'defer',
    ]);
}

function configure_widget_script(string $tag, string $handle): string
{
    if ($handle !== WIDGET_SCRIPT) {
        return $tag;
    }

    $installation = active_installation();
    if ($installation === []) {
        return '';
    }

    $html = new \WP_HTML_Tag_Processor($tag);
    if (!$html->next_tag('SCRIPT')) {
        return '';
    }

    $html->set_attribute('data-pytaro-widget', $installation['url']);
    $html->set_attribute('data-pytaro-language', storefront_language());
    $html->set_attribute('data-pytaro-fallback', WIDGET_FALLBACK);
    $html->set_attribute('data-pytaro-open-label', __('Ask the shop', 'pytaro-for-woocommerce'));
    $html->set_attribute('data-pytaro-close-label', __('Close chat', 'pytaro-for-woocommerce'));
    $html->set_attribute('data-pytaro-chat-label', __('Pytaro AI assistant', 'pytaro-for-woocommerce'));
    return $html->get_updated_html();
}

function render_widget(): void
{
    $installation = active_installation();
    if ($installation === []) {
        return;
    }
    ?>
    <details class="pytaro-woo-widget" id="<?php echo esc_attr(WIDGET_FALLBACK); ?>">
        <summary class="pytaro-woo-widget__toggle">
            <span class="pytaro-woo-widget__open"><?php esc_html_e('Ask the shop', 'pytaro-for-woocommerce'); ?></span>
            <span class="pytaro-woo-widget__close"><?php esc_html_e('Close chat', 'pytaro-for-woocommerce'); ?></span>
        </summary>
        <iframe class="pytaro-woo-widget__frame" src="<?php echo esc_url($installation['url'] . '?storelang=' . storefront_language(), ['https']); ?>"
            title="<?php echo esc_attr__('Pytaro AI assistant', 'pytaro-for-woocommerce'); ?>"
            width="380" height="560" loading="lazy" referrerpolicy="strict-origin"
            sandbox="allow-scripts allow-same-origin allow-popups allow-popups-to-escape-sandbox"></iframe>
    </details>
    <?php
}

