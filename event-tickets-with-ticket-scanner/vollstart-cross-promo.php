<?php
/**
 * VOLLSTART Cross-Promotion
 *
 * Zeigt in jedem Vollstart-Plugin eine "More from Vollstart" Sektion
 * mit den anderen Plugins. Nicht-aufdringlich:
 * - Dismissible Admin Notice (einmal pro User, einmal global)
 * - "More Plugins" Submenu-Seite unter jedem Plugin
 *
 * Einbindung: require_once __DIR__ . '/vollstart-cross-promo.php';
 *             vollstart_cross_promo_init('event-tickets-with-ticket-scanner');
 *
 * Alle Daten von wordpress.org API (24h Cache).
 */

if (!defined('ABSPATH')) exit;

// is_plugin_active() lives in wp-admin/includes/plugin.php — the file is
// loaded during plugins_loaded, so make sure the helper is available.
if (!function_exists('is_plugin_active')) {
    require_once ABSPATH . 'wp-admin/includes/plugin.php';
}

if (!function_exists('vollstart_cross_promo_init')):

// Track which plugins called init — used for submenu registration
global $vollstart_cross_promo_callers;
$vollstart_cross_promo_callers = [];

function vollstart_cross_promo_get_plugins() {
    // Icons and banners ship with the plugin (assets/) — no external image
    // request, so the cards render on hosts that cannot reach ps.w.org.
    // plugins_url() expects the FILE, it takes dirname() itself.
    $assets = plugins_url('assets/', __FILE__);
    return [
        'event-tickets-with-ticket-scanner' => [
            'name' => 'Event Tickets with Ticket Scanner',
            'short' => 'Sell event tickets in WooCommerce with QR code scanner, PDF tickets, and brute-force protection.',
            'icon' => $assets . 'icons/event-tickets-with-ticket-scanner.png',
            'banner' => $assets . 'banners/event-tickets-with-ticket-scanner.png',
            'wporg' => 'https://wordpress.org/plugins/event-tickets-with-ticket-scanner/',
            'menu_slug' => 'event-tickets-with-ticket-scanner',
        ],
        'serial-codes-generator-and-validator' => [
            'name' => 'Serial Codes Generator and Validator',
            'short' => 'Generate and validate serial codes for product authentication, license keys, and anti-counterfeiting.',
            'icon' => $assets . 'icons/serial-codes-generator-and-validator.png',
            'banner' => $assets . 'banners/serial-codes-generator-and-validator.png',
            'wporg' => 'https://wordpress.org/plugins/serial-codes-generator-and-validator/',
            'menu_slug' => 'sngmbh-serialcodes-validator',
        ],
        'vollstart-appointment-desk' => [
            'name' => 'Appointment Desk',
            'short' => 'Appointment booking with walk-in queue, reception cockpit, and double-booking prevention. Free.',
            'icon' => $assets . 'icons/vollstart-appointment-desk.png',
            'banner' => $assets . 'banners/vollstart-appointment-desk.png',
            'wporg' => 'https://wordpress.org/plugins/vollstart-appointment-desk/',
            'menu_slug' => 'vollstart-appointment-desk',
        ],
        'vollstart-repair-desk' => [
            'name' => 'Repair Desk',
            'short' => 'Repair tracking and customer notifications for workshops. QR status page, work steps, photos.',
            'icon' => $assets . 'icons/vollstart-repair-desk.png',
            'banner' => $assets . 'banners/vollstart-repair-desk.png',
            'wporg' => 'https://wordpress.org/plugins/vollstart-repair-desk/',
            'menu_slug' => 'vollstart-repair-desk',
        ],
        'vollstart-pos-desk' => [
            'name' => 'POS Desk',
            'short' => 'Point of sale for WooCommerce: barcode scanning, receipt printing, cash drawer and offline-safe checkout.',
            'icon' => $assets . 'icons/vollstart-pos-desk.png',
            'banner' => $assets . 'banners/vollstart-pos-desk.png',
            'wporg' => 'https://wordpress.org/plugins/vollstart-pos-desk/',
            'menu_slug' => 'vollstart-pos-desk',
        ],
        'geo-tier-pricing-for-woocommerce' => [
            'name' => 'Geo-Tier Pricing for WooCommerce',
            'short' => 'Different prices per country for WooCommerce products. Country rules, currency tiers, and a Pro add-on for subscriptions.',
            'icon' => $assets . 'icons/geo-tier-pricing-for-woocommerce.png',
            'banner' => $assets . 'banners/geo-tier-pricing-for-woocommerce.png',
            'wporg' => 'https://wordpress.org/plugins/geo-tier-pricing-for-woocommerce/',
            'menu_slug' => 'geo-tier-pricing-for-woocommerce',
        ],
        'vollstart-geo-pricing-pro' => [
            'name' => 'Geo-Tier Pricing Pro',
            'menu_slug' => 'vollstart-geo-pricing',
            'short' => 'Renewal-safe tier pricing for WooCommerce Subscriptions: re-evaluate a customer\'s price tier on renewal, with advance-notice emails and WP-CLI.',
            'icon' => $assets . 'icons/vollstart-geo-pricing-pro.png',
            'banner' => $assets . 'banners/vollstart-geo-pricing-pro.png',
            'wporg' => 'https://vollstart.com/geo-tier-pricing/',
            'menu_slug' => 'vollstart-geo-pricing-pro',
            'premium' => true,
        ],
        'vollstart-no-sell' => [
            'name' => 'Vollstart No Sell',
            'short' => 'Keep a list of customers you no longer sell to (fraud, refund abuse). One click from the user profile or an order, enforced at WooCommerce checkout.',
            'icon' => $assets . 'icons/vollstart-no-sell.png',
            'banner' => $assets . 'banners/vollstart-no-sell.png',
            'wporg' => 'https://wordpress.org/plugins/vollstart-no-sell/',
            'menu_slug' => 'vollstart-no-sell',
        ],
    ];
}

function vollstart_cross_promo_init($current_slug, $parent_slug_override = null) {
    if (!is_admin()) return;

    global $vollstart_cross_promo_callers;
    $plugins = vollstart_cross_promo_get_plugins();

    if (!isset($plugins[$current_slug])) return;
    // A plugin can hang the page under another plugin's menu — a Pro add-on
    // has no menu of its own, it lives under the free plugin it extends.
    $parent_slug = $parent_slug_override ?: $plugins[$current_slug]['menu_slug'];

    // Plugins die NICHT installiert sind (für diesen Caller)
    $other_plugins = [];
    foreach ($plugins as $slug => $info) {
        if ($slug !== $current_slug) {
            $other_plugins[$slug] = $info;
        }
    }

    // Submenu pro Plugin registrieren
    add_action('admin_menu', function() use ($parent_slug, $other_plugins) {
        add_submenu_page(
            $parent_slug,
            'More Plugins by Vollstart',
            '★ More Plugins',
            'manage_options',
            $parent_slug . '-more-plugins',
            function() use ($other_plugins) {
                vollstart_render_more_plugins_page($other_plugins);
            }
        );
    }, 99);

    // Admin Notice + AJAX nur EINMAL registrieren (erster Caller)
    $is_first = empty($vollstart_cross_promo_callers);
    $vollstart_cross_promo_callers[] = $current_slug;

    if (!$is_first) return;
}
endif;


if (!function_exists('vollstart_render_more_plugins_page')):
function vollstart_render_more_plugins_page($plugins) {
    // Static list — no wordpress.org polling, no versions, no ratings.
    // The only dynamic part is the install check per plugin.
    echo '<div class="wrap">';
    echo '<h1>More Plugins by Vollstart</h1>';
    echo '<p style="font-size:14px;color:#666;margin-bottom:24px">Built by the same team. Same philosophy: no bloat, no upsell popups, just tools that work.</p>';

    echo '<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(380px,1fr));gap:20px">';

    foreach ($plugins as $slug => $info) {
        $is_premium = !empty($info['premium']);
        $is_installed = is_plugin_active($slug);

        echo '<div style="background:#fff;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,0.06)">';

        // Hero banner (ships with the plugin)
        if (!empty($info['banner'])) {
            echo '<div style="height:120px;background:url(' . esc_url($info['banner']) . ') center/cover no-repeat"></div>';
        }

        echo '<div style="padding:16px 20px">';

        // Header
        echo '<div style="display:flex;align-items:center;gap:12px;margin-bottom:12px">';
        if (!empty($info['icon'])) {
            echo '<img src="' . esc_url($info['icon']) . '" style="width:48px;height:48px;border-radius:8px" alt="">';
        } else {
            // No icon asset shipped — show the initial instead of a broken image
            echo '<div style="width:48px;height:48px;border-radius:8px;background:#e5e7eb;color:#6b7280;display:flex;align-items:center;justify-content:center;font-size:20px;font-weight:700">' . esc_html(strtoupper(substr($info['name'], 0, 1))) . '</div>';
        }
        echo '<div>';
        echo '<div style="font-size:16px;font-weight:700">' . esc_html($info['name']) . '</div>';
        echo '</div>';
        echo '</div>';

        // Description
        echo '<p style="font-size:13px;color:#555;line-height:1.5;margin-bottom:16px">' . esc_html($info['short']) . '</p>';

        // CTA
        echo '<div style="display:flex;gap:8px">';
        if ($is_installed) {
            echo '<span class="button button-secondary" disabled style="opacity:0.7">Already installed</span>';
        } elseif ($is_premium) {
            // Paid plugin: it is not on wordpress.org, so there is nothing to
            // install — the CTA goes to the product page instead.
            echo '<a href="' . esc_url($info['wporg']) . '" target="_blank" class="button button-primary">Get ' . esc_html($info['name']) . '</a>';
        } else {
            $install_url = wp_nonce_url(
                admin_url('update.php?action=install-plugin&plugin=' . $slug),
                'install-plugin_' . $slug
            );
            echo '<a href="' . esc_url($install_url) . '" class="button button-primary">Install Free</a>';
        }
        if (!$is_premium) {
            echo '<a href="' . esc_url($info['wporg']) . '" target="_blank" class="button button-secondary">View on WordPress.org</a>';
        }
        echo '</div>';

        echo '</div>';
        echo '</div>';
    }

    echo '</div>';
    echo '</div>';
}
endif;
