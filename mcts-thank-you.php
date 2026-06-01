<?php

/**
 * Plugin Name: WooCommerce Custom Thank You Message
 * Plugin URI: https://example.com/
 * Description: Add custom thank you messages for different WooCommerce payment methods.
 * Version: 1.0.0
 * Author: mdabubakkersiddik
 * Author URI: https://profiles.wordpress.org/mdabubakkersiddik/
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: mcts-thank-you
 * Domain Path: /languages
 */

if (! defined('ABSPATH')) {
  exit;
}

function mcts_initialize_plugin()
{
  if (! class_exists('WooCommerce')) {
    return;
  }

  function mcts_add_settings_tab($settings_tabs)
  {
    $settings_tabs['mcts_thank_you'] = __('Thank You Messages', 'mcts-thank-you');
    return $settings_tabs;
  }
  add_filter('woocommerce_settings_tabs_array', 'mcts_add_settings_tab', 50);

  function mcts_settings_tab()
  {
    woocommerce_admin_fields(mcts_get_settings());
  }
  add_action('woocommerce_settings_tabs_mcts_thank_you', 'mcts_settings_tab');

  function mcts_get_settings()
  {
    $settings = array(
      'section_title' => array(
        'name'     => __('Custom Thank You Messages', 'mcts-thank-you'),
        'type'     => 'title',
        'desc'     => __('Set custom thank you messages for each payment method.', 'mcts-thank-you'),
        'id'       => 'mcts_section_title',
      ),
    );

    $payment_gateways = WC_Payment_Gateways::instance();
    $gateways = $payment_gateways->payment_gateways();
    $has_enabled = false;
    foreach ($gateways as $gateway) {
      if ('yes' === $gateway->enabled) {
        $has_enabled = true;
        $settings['mcts_message_' . $gateway->id] = array(
          'name'    => sprintf(__('Thank you message for %s', 'mcts-thank-you'), $gateway->get_title()),
          'type'    => 'text',
          'desc'    => sprintf(__('Custom thank you message for %s payments', 'mcts-thank-you'), $gateway->get_title()),
          'id'      => 'mcts_message_' . $gateway->id,
          'default' => '',
        );
      }
    }
    if (! $has_enabled) {
      $settings['no_gateways'] = array(
        'name' => __('No payment gateways enabled', 'mcts-thank-you'),
        'type' => 'title',
        'desc' => __('Please enable at least one payment gateway in WooCommerce > Settings > Payments to configure thank you messages.', 'mcts-thank-you'),
        'id'   => 'mcts_no_gateways',
      );
    }

    $settings['section_end'] = array(
      'type' => 'sectionend',
      'id'   => 'mcts_section_end',
    );

    return apply_filters('mcts_settings', $settings);
  }

  function mcts_update_settings()
  {
    woocommerce_update_options(mcts_get_settings());
  }
  add_action('woocommerce_update_options_mcts_thank_you', 'mcts_update_settings');

  function mcts_custom_thank_you_message($text, $order)
  {
    if (! is_a($order, 'WC_Order')) {
      return $text;
    }

    $payment_method = $order->get_payment_method();
    $custom_message = get_option('mcts_message_' . $payment_method);

    if (! empty($custom_message)) {
      return wpautop(wp_kses_post($custom_message));
    }

    return $text;
  }
  add_filter('woocommerce_thankyou_order_received_text', 'mcts_custom_thank_you_message', 10, 2);
}
add_action('plugins_loaded', 'mcts_initialize_plugin');
