<?php
/**
 * Plugin Name:          TryItOn – Virtual Try-On for WooCommerce
 * Description:          Let shoppers see your clothes, glasses, shoes and jewelry on themselves with one photo, right on the product page.
 * Version:              1.0.0
 * Requires at least:    6.4
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * WC requires at least: 9.0
 * WC tested up to:      11.3
 * Author:               TryItOn
 * Author URI:           https://tryiton.now
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          tryiton-virtual-try-on
 * Domain Path:          /languages
 *
 * @package TryItOn\WooCommerce
 */

defined( 'ABSPATH' ) || exit;

define( 'TRYITON_PLUGIN_VERSION', '1.0.0' );
define( 'TRYITON_PLUGIN_FILE', __FILE__ );
define( 'TRYITON_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'TRYITON_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once TRYITON_PLUGIN_DIR . 'src/autoload.php';

\TryItOn\WooCommerce\Infra\Translations::register();

// HPOS and the block checkout must be declared before WooCommerce initialises, or it flags the plugin as incompatible.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', TRYITON_PLUGIN_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', TRYITON_PLUGIN_FILE, true );
		}
	}
);

register_activation_hook( TRYITON_PLUGIN_FILE, array( \TryItOn\WooCommerce\Plugin::class, 'activate' ) );

add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( \TryItOn\WooCommerce\Plugin::class, 'render_missing_woocommerce_notice' ) );
			return;
		}
		\TryItOn\WooCommerce\Plugin::boot();
	}
);
