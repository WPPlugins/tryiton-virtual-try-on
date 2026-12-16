=== TryItOn – Virtual Try-On for WooCommerce ===
Contributors: tryiton
Tags: virtual try-on, woocommerce, fashion, live try-on, ai
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
WC requires at least: 9.0
WC tested up to: 11.3
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Let shoppers see your clothes, glasses, shoes and jewelry on themselves with one photo or live on camera, right on the product page.

== Description ==

Let shoppers see your products on themselves before they buy. TryItOn adds a "Try it on virtually" button to your product pages. A shopper uploads one photo, or turns on their camera, and sees the product on them in seconds.

In virtual try-on benchmarks, products with try-on get around 27% more add-to-carts. Shoppers also buy with more confidence and send back less.

**Features**

* Photo try-on, plus live camera try-on on paid plans
* Clothing, eyewear, footwear, headwear, jewelry and accessories
* A button or floating badge styled to match your store
* Works with classic and block themes, plus a `[tryiton_button]` shortcode
* Show it on all products, some categories or single products
* Dashboard with try-ons, conversions and revenue from shoppers who tried on
* Free plan with 10 try-ons a month, no card needed

**Get started**

1. Install and activate the plugin.
2. Click "Connect to TryItOn" and sign up or log in.
3. Pick your products and style the button in the setup wizard.

== External services ==

This plugin uses the TryItOn service at tryiton.now to make the try-on images and show your analytics. It needs a TryItOn account. Nothing is sent before you connect your store.

* **Connecting:** your store address, the plugin, WordPress and WooCommerce versions and one-time security codes go to tryiton.now. Your store gets a public site key and a private store token back.
* **In wp-admin:** your plan, credits, analytics and settings load from tryiton.now. Plans and credits are paid on a secure Stripe checkout page. Email service keys you enter are stored encrypted by TryItOn.
* **On your storefront:** the try-on window loads from tryiton.now with your site key and the product image, id, name and category. The shopper's photo or camera video goes straight to TryItOn. Live video is not recorded.
* **Conversion tracking** (off by default, and it follows the WP Consent API): button views, try-on opens, add to cart, checkout and orders are sent with a random visitor id, product ids and names, and order amounts. No names, emails or addresses.
* **Newsletter** (off by default): a shopper who subscribes sends their email to TryItOn, which passes it to your email service: Mailchimp ([privacy](https://www.intuit.com/privacy/statement/)), Klaviyo ([privacy](https://www.klaviyo.com/legal/privacy/privacy-notice)) or Omnisend ([privacy](https://www.omnisend.com/privacy/)).
* **Privacy and removal:** export and erase requests send the visitor ids on a customer's orders to TryItOn. Disconnecting tells TryItOn. Deleting the plugin also asks it to erase your shopper data after 48 hours.

TryItOn [Terms of Service](https://tryiton.now/legal/tos) and [Privacy Policy](https://tryiton.now/legal/privacy-policy).

== Installation ==

1. Make sure WooCommerce is installed and active.
2. Upload the plugin folder to `/wp-content/plugins/` or install it from the Plugins screen, then activate it.
3. Follow the setup wizard, or go to **TryItOn > Dashboard** and click **Connect to TryItOn**.
4. If your host blocks the connect redirect, open **Advanced: connect with a key**, generate a key on the connect page and paste it.

== Frequently Asked Questions ==

= Do I need an account? =

Yes. The try-on images are made by TryItOn, so your store needs a TryItOn account. Signing up is part of connecting and takes a minute.

= Is there a free plan? =

Yes. Every connected store gets 10 try-ons a month for free, no card needed. Unused try-ons don't carry over. Paid plans add more try-ons, live try-on and extra try-ons past your plan.

= Which products get the button? =

Physical products you choose: all of them, or those in the product categories you pick. Virtual and download-only products never show it. You can switch single products on or off in the "Virtual try-on" tab of the product editor or with the bulk actions on the Products list.

= Where does the button appear? =

On classic themes, after the add to cart button by default. You can pick another spot in **TryItOn > Settings**. Block themes get the "Virtual try-on button" block after the add to cart form. You can also move that block, or use the `[tryiton_button]` shortcode.

= Does it slow down my store? =

The script loads only on product pages that show the button. It is small and loads in the footer. The try-on window loads only when a shopper opens it.

= What happens when my credits run out? =

By default the try-on pauses and shoppers see a short message. You can top up with a credit pack at any time. On paid plans with extra try-ons, you can also turn on **Extra try-ons** in **TryItOn > Settings**: the try-on keeps working, each extra try-on is added to your next plan invoice, and it stops at the monthly limit you set.

= What happens to shopper photos? =

Photos go straight from the try-on window to TryItOn to make the try-on image. See the TryItOn privacy policy for how long they are kept.

= What if I uninstall? =

Deleting the plugin disconnects your store, asks TryItOn to erase your store's shopper data after 48 hours, and removes all plugin settings and product and order data from your database. Your TryItOn account stays until you delete it.

== Screenshots ==

1. Virtual try-on for WooCommerce stores, from a photo or live.
2. One tap to try on, on any product and any device.
3. Shoppers see the fit on themselves and add to cart.
4. Ask shoppers to join your newsletter after a few try-ons.
5. The dashboard with try-on analytics and the conversion funnel.
6. Button styling with a live preview.
7. Plans and billing, starting with the free plan.

== Changelog ==

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.0.0 =
First release.
