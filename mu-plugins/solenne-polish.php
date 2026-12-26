<?php
/**
 * Plugin Name: Solenne Ardeva portfolio polish
 * Description: Concept products for the shop, a lighter page load, a search description and a concept-site label. Built by Taje Thomas.
 * Version: 1.0.0
 * Author: Taje Thomas
 */
if (!defined('ABSPATH')) { exit; }
define('TAJE_SITE_DESC', 'Solenne Ardeva: home-style Jamaican plates to order, cooking classes, beauty and modelling bookings, and the Big Hearts Youth charity. A concept site by Taje Thomas.');
define('TAJE_SITE_IMG', '/wp-content/uploads/sa-photos/kitchen-hero.jpg');

/* ---- One-time shop clean-up: swap the placeholder product for real concept products ---- */
add_action('init', function () {
  if (get_option('taje_sa_shop_v1') || !class_exists('WC_Product_Simple')) { return; }
  if (!add_option('taje_sa_shop_v1', 'running', '', 'no')) { return; }
  require_once ABSPATH . 'wp-admin/includes/file.php';
  require_once ABSPATH . 'wp-admin/includes/media.php';
  require_once ABSPATH . 'wp-admin/includes/image.php';
  $dir = __DIR__ . '/taje-solenne-assets/';
  $img = function ($file, $title) use ($dir) {
    if (!file_exists($dir . $file)) { return 0; }
    $tmp = wp_tempnam($file);
    copy($dir . $file, $tmp);
    $id = media_handle_sideload(['name' => $file, 'tmp_name' => $tmp], 0, $title);
    return is_wp_error($id) ? 0 : (int) $id;
  };
  $items = [
    [197, 'Big Hearts Youth Wristband', 'big-hearts-youth-wristband', 1500, 'sa-wristband.jpg', 'SA-BH-01',
      'A soft silicone wristband in Solenne purple and gold. Every band sold goes to Big Hearts Youth, the after-school programme Solenne supports.',
      '<p>Wear it to class, to the kitchen or out with friends. The band is one size, stretches to fit most wrists and is printed with the Big Hearts Youth name and heart.</p><ul><li>Soft, stretchy silicone</li><li>One size fits most adults and teens</li><li>All proceeds go to Big Hearts Youth</li></ul>'],
    [0, "Solenne's Kitchen Apron", 'solennes-kitchen-apron', 4500, 'sa-apron.jpg', 'SA-AP-01',
      'The same deep-purple apron Solenne wears in her cooking classes, with the gold S monogram and a front pocket.',
      '<p>Heavy cotton with adjustable gold straps, so it fits whether you are stirring a pot of curry goat or icing a cake.</p><ul><li>Heavy cotton twill</li><li>Adjustable neck strap and long waist ties</li><li>Front pocket for a phone or recipe card</li></ul>'],
    [0, 'Island Spice Rub Trio', 'island-spice-rub-trio', 3200, 'sa-spice-trio.jpg', 'SA-SP-03',
      'Three of the dry rubs from Solenne\'s Kitchen: jerk, curry and pimento, each in a 90 g shaker jar.',
      '<p>Rub them on chicken, fish or roasted vegetables. Each jar has the blend Solenne uses for the plates on her menu.</p><ul><li>Jerk: scotch bonnet, pimento and thyme</li><li>Curry: island curry blend with turmeric</li><li>Pimento: allspice, black pepper and garlic</li></ul>'],
  ];
  $log = [];
  foreach ($items as $it) {
    list($id, $name, $slug, $price, $file, $sku, $short, $desc) = $it;
    $p = ($id && get_post_type($id) === 'product') ? wc_get_product($id) : new WC_Product_Simple();
    if (!$p) { $p = new WC_Product_Simple(); }
    $p->set_name($name);
    $p->set_slug($slug);
    $p->set_status('publish');
    $p->set_regular_price((string) $price);
    $p->set_sale_price('');
    $p->set_short_description($short);
    $p->set_description($desc);
    $p->set_stock_status('instock');
    $p->set_catalog_visibility('visible');
    if (!wc_get_product_id_by_sku($sku) || wc_get_product_id_by_sku($sku) === $p->get_id()) { $p->set_sku($sku); }
    $att = $img($file, $name);
    if ($att) { $p->set_image_id($att); }
    $log[] = $name . ':' . $p->save() . ($att ? '+img' : '');
  }
  // The shop page title was a leftover ("ShopBand$").
  $shop = (int) get_option('woocommerce_shop_page_id');
  if ($shop && get_the_title($shop) !== 'Shop') { wp_update_post(['ID' => $shop, 'post_title' => 'Shop']); }
  update_option('taje_sa_shop_v1', implode(' | ', $log), false);
}, 30);

/* ---- Lighter page load: only load shop, donation and events code where it is used ---- */
add_action('wp_enqueue_scripts', function () {
  if (is_admin()) { return; }
  $is_shop = function_exists('is_woocommerce') && (is_woocommerce() || is_cart() || is_checkout() || is_account_page());
  $content = is_singular() ? (string) get_post_field('post_content', get_queried_object_id()) : '';
  $is_give = is_singular('give_forms') || stripos($content, 'give') !== false;
  $is_events = (function_exists('tribe_is_event_query') && tribe_is_event_query()) || stripos($content, 'tribe') !== false || stripos($content, 'event') !== false;
  $is_slider = stripos($content, 'smartslider') !== false || stripos($content, 'smart-slider') !== false;
  $rules = [];
  if (!$is_shop) { $rules[] = '/plugins/woocommerce/'; $rules[] = '/plugins/woocommerce-currency-switcher/'; $rules[] = '/plugins/woocommerce-products-filter/'; }
  if (!$is_give) { $rules[] = '/plugins/give/'; }
  if (!$is_events) { $rules[] = '/plugins/the-events-calendar/'; $rules[] = '/plugins/event-tickets/'; }
  if (!$is_slider) { $rules[] = '/plugins/smart-slider-3/'; }
  if (!$rules) { return; }
  foreach ([wp_scripts(), wp_styles()] as $reg) {
    foreach ((array) $reg->queue as $h) {
      $src = isset($reg->registered[$h]) ? (string) $reg->registered[$h]->src : '';
      foreach ($rules as $r) { if ($src && strpos($src, $r) !== false) { $reg instanceof WP_Scripts ? wp_dequeue_script($h) : wp_dequeue_style($h); break; } }
    }
  }
  if (!$is_shop) { wp_dequeue_script('wc-cart-fragments'); wp_dequeue_style('wc-blocks-style'); }
}, 9999);

// Load the first big image straight away and connect to the font host early.
add_action('wp_head', function () {
  echo '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
  $fc = (string) get_post_field('post_content', (int) get_option('page_on_front'));
  if (is_front_page() && strpos($fc, 'kitchen-hero') !== false) { echo '<link rel="preload" as="image" href="' . esc_url(home_url(TAJE_SITE_IMG)) . '" fetchpriority="high">' . "\n"; }
}, 2);
add_filter('wp_get_attachment_image_attributes', function ($a) {
  static $n = 0;
  if (is_admin()) { return $a; }
  if ($n++ === 0) { $a['fetchpriority'] = 'high'; unset($a['loading']); } elseif (empty($a['loading'])) { $a['loading'] = 'lazy'; }
  return $a;
});
add_filter('wp_lazy_loading_enabled', '__return_true');

/* ---- Shared portfolio polish: search description + concept label ---- */
if (!function_exists('taje_polish_meta')) {
  function taje_polish_desc() {
    $d = TAJE_SITE_DESC;
    if (is_singular() && !is_front_page()) {
      $p = get_queried_object();
      $t = '';
      if ($p && !empty($p->post_excerpt)) { $t = $p->post_excerpt; }
      elseif ($p && !empty($p->post_content)) { $t = $p->post_content; }
      $t = trim(preg_replace('/\s+/', ' ', wp_strip_all_tags(strip_shortcodes($t))));
      if (strlen($t) > 60) { $d = wp_html_excerpt($t, 155, '…'); }
    }
    return $d;
  }
  function taje_polish_meta() {
    if (is_admin()) { return; }
    $d = esc_attr(taje_polish_desc());
    $title = esc_attr(wp_get_document_title());
    echo "\n<meta name=\"description\" content=\"{$d}\">\n";
    echo "<meta property=\"og:title\" content=\"{$title}\">\n<meta property=\"og:description\" content=\"{$d}\">\n";
    echo '<meta property="og:type" content="website">' . "\n" . '<meta property="og:site_name" content="' . esc_attr(get_bloginfo('name')) . "\">\n";
    if (TAJE_SITE_IMG) { echo '<meta property="og:image" content="' . esc_url(home_url(TAJE_SITE_IMG)) . "\">\n<meta name=\"twitter:card\" content=\"summary_large_image\">\n"; }
  }
  add_action('wp_head', 'taje_polish_meta', 1);

  function taje_polish_label() {
    if (is_admin()) { return; }
    echo '<div class="taje-concept-note" role="note"><span>Concept site</span> designed and built by Taje Thomas as a portfolio piece. Names, prices and orders are samples; nothing here is a real business or takes real payments.</div>';
    echo '<style>.taje-concept-note{background:#14141a;color:#ececf1;font:500 13px/1.5 system-ui,-apple-system,"Segoe UI",sans-serif;text-align:center;padding:12px 16px;margin:0}.taje-concept-note span{display:inline-block;background:#ececf1;color:#14141a;font-weight:700;letter-spacing:.04em;text-transform:uppercase;font-size:11px;padding:2px 8px;border-radius:999px;margin-right:6px}</style>';
    // Dropdown parents that link to "#": point them at their first sub-page so tapping them goes somewhere.
    echo '<script>document.querySelectorAll(\'li.menu-item-has-children > a[href="#"]\').forEach(function(a){var s=a.parentNode.querySelector(".sub-menu a[href]:not([href=\\"#\\"])");if(s){a.setAttribute("href",s.getAttribute("href"));}});</script>';
  }
  add_action('wp_footer', 'taje_polish_label', 99);

  // Status of the one-time clean-ups (counts only), for checking the changes went through.
  add_action('template_redirect', function () {
    if (!isset($_GET['taje_polish_report'])) { return; }
    global $wpdb;
    $rows = $wpdb->get_results("SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE 'taje\\_%\\_v1'", ARRAY_A);
    wp_send_json(['site' => get_bloginfo('name'), 'polish' => '1.0.0', 'runs' => $rows]);
  });
}
