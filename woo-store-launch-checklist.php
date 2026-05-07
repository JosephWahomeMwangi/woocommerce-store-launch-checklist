<?php
/**
 * Plugin Name: Woo Store Launch Checklist
 * Description: A WooCommerce launch checklist for payments, shipping, products, emails, taxes, and test orders.
 * Version: 1.0.0
 * Author: Joseph Wahome Mwangi
 * License: GPL-2.0-or-later
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Joseph_Woo_Store_Launch_Checklist
{
    private const OPTION_KEY = 'jwm_woo_launch_items';

    public function boot(): void
    {
        add_action('admin_menu', [$this, 'register_menu']);
        add_action('admin_post_jwm_save_woo_launch', [$this, 'save']);
        add_action('admin_notices', [$this, 'notice']);
    }

    public function register_menu(): void
    {
        add_submenu_page(
            'woocommerce',
            'Woo Launch Checklist',
            'Woo Launch',
            'manage_woocommerce',
            'woo-store-launch-checklist',
            [$this, 'render_page']
        );
    }

    public function render_page(): void
    {
        if (!current_user_can('manage_woocommerce')) {
            return;
        }

        $saved = $this->saved();
        ?>
        <div class="wrap">
            <h1>WooCommerce Store Launch Checklist</h1>
            <p>Review the store essentials before launch, handover, or client sign-off.</p>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('jwm_save_woo_launch'); ?>
                <input type="hidden" name="action" value="jwm_save_woo_launch" />
                <table class="widefat striped">
                    <thead>
                        <tr>
                            <th>Done</th>
                            <th>Launch Area</th>
                            <th>Requirement</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($this->items() as $key => $item) : ?>
                            <tr>
                                <td><input type="checkbox" name="items[]" value="<?php echo esc_attr($key); ?>" <?php checked(in_array($key, $saved, true)); ?> /></td>
                                <td><strong><?php echo esc_html($item['area']); ?></strong></td>
                                <td><?php echo esc_html($item['label']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php submit_button('Save Checklist'); ?>
            </form>
        </div>
        <?php
    }

    public function save(): void
    {
        if (!current_user_can('manage_woocommerce')) {
            wp_die('You do not have permission to update this checklist.');
        }

        check_admin_referer('jwm_save_woo_launch');

        $allowed = array_keys($this->items());
        $submitted = isset($_POST['items']) ? (array) $_POST['items'] : [];
        $clean = array_values(array_intersect($allowed, array_map('sanitize_key', $submitted)));

        update_option(self::OPTION_KEY, $clean);
        wp_safe_redirect(admin_url('admin.php?page=woo-store-launch-checklist&updated=true'));
        exit;
    }

    public function notice(): void
    {
        if (!function_exists('WC')) {
            echo '<div class="notice notice-warning"><p>Woo Store Launch Checklist works best when WooCommerce is active.</p></div>';
        }
    }

    private function saved(): array
    {
        $saved = get_option(self::OPTION_KEY, []);
        return is_array($saved) ? array_map('sanitize_key', $saved) : [];
    }

    private function items(): array
    {
        return [
            'payments' => ['area' => 'Payments', 'label' => 'Payment gateways are configured and test payments are complete.'],
            'shipping' => ['area' => 'Shipping', 'label' => 'Shipping zones, rates, and pickup options are verified.'],
            'taxes' => ['area' => 'Taxes', 'label' => 'Tax settings match the store location and business needs.'],
            'products' => ['area' => 'Products', 'label' => 'Products have prices, images, descriptions, stock, and categories.'],
            'emails' => ['area' => 'Emails', 'label' => 'Order emails are branded and deliver correctly.'],
            'checkout' => ['area' => 'Checkout', 'label' => 'Checkout fields, coupons, and order notes are reviewed.'],
            'policies' => ['area' => 'Policies', 'label' => 'Refund, privacy, delivery, and terms pages are published.'],
            'test_order' => ['area' => 'Testing', 'label' => 'A complete test order has been placed from cart to email receipt.'],
        ];
    }
}

(new Joseph_Woo_Store_Launch_Checklist())->boot();
