<?php
/**
 * Plugin Name: Solenne Ardeva A+ pass
 * Description: Upcoming events, J$ prices without cents and a "Built by" credit. Built by Taje Thomas.
 * Version: 1.0.0
 * Author: Taje Thomas
 */
if (!defined('ABSPATH')) { exit; }
/* ---- Shared A+ helpers (Taje Thomas portfolio) ---- */
if (!function_exists('taje_aplus_buffer')) {
  // Page-level text fixes run on the finished HTML, so they reach content, menus and template parts alike.
  function taje_aplus_buffer($html) {
    if (stripos($html, '<html') === false) { return $html; }
    // Footer social links that point at nothing (bare instagram.com, tiktok.com home): drop the list item.
    $html = preg_replace('#<li\b[^>]*>\s*<a\b[^>]*href="https?://(?:www\.)?(?:instagram\.com/+|tiktok\.com/\?lang=en|facebook\.com/?)"[^>]*>.*?</a>\s*</li>#is', '', $html);
    $map = apply_filters('taje_aplus_strtr', array());
    if ($map) { $html = strtr($html, $map); }
    foreach ((array) apply_filters('taje_aplus_regex', array()) as $re => $rep) { $html = preg_replace($re, $rep, $html); }
    return $html;
  }
  add_action('template_redirect', function () {
    if (is_admin() || wp_doing_ajax() || is_feed() || (defined('REST_REQUEST') && REST_REQUEST) || isset($_GET['taje_polish_report'])) { return; }
    ob_start('taje_aplus_buffer');
  }, 1);
  // Jamaican dollars read as J$ with no cents, the way local shops price.
  function taje_aplus_jmd() {
    add_filter('woocommerce_currency_symbol', function ($s, $c) { return $c === 'JMD' ? 'J$' : $s; }, 20, 2);
    add_filter('wc_get_price_decimals', function ($d) { return function_exists('get_woocommerce_currency') && get_woocommerce_currency() === 'JMD' ? 0 : $d; }, 20);
    add_filter('woocommerce_price_format', function ($f) { return function_exists('get_woocommerce_currency') && get_woocommerce_currency() === 'JMD' ? '%1$s%2$s' : $f; }, 20);
  }
  // One-time jobs, logged in an option so ?taje_polish_report=1 shows they ran.
  function taje_aplus_once($key, $fn) {
    add_action('init', function () use ($key, $fn) {
      if (get_option($key)) { return; }
      if (!add_option($key, 'running', '', 'no')) { return; }
      $log = call_user_func($fn);
      update_option($key, is_string($log) ? $log : wp_json_encode($log), false);
    }, 40);
  }
}

taje_aplus_jmd();
add_filter('taje_aplus_strtr', function ($m) {
  $m['Crafted with care.'] = 'Built by Taje Thomas';
  return $m;
});

/* ---- Events: the calendar only had a 2022 cookout. Add the coming season's events. ---- */
taje_aplus_once('taje_sa_events_v1', function () {
  $events = array(
    array('Jerk & Sides Cooking Class', '2027-01-16 10:00:00', '2027-01-16 13:00:00',
      '<p>Learn Solenne\'s jerk marinade from scratch, then make festival and a fresh slaw to go with it. Small group, all ingredients included, and you take your plate home.</p><p><strong>Where:</strong> Solenne\'s Kitchen, Kingston (sample address)<br><strong>Price:</strong> J$6,500 per person</p>'),
    array('Valentine\'s Date-Night Cooking Class', '2027-02-13 18:00:00', '2027-02-13 21:00:00',
      '<p>Cook a three-course dinner together: pepper shrimp, oxtail with butter beans and a rum cake to finish. Couples cook side by side and eat at a candlelit table.</p><p><strong>Where:</strong> Solenne\'s Kitchen, Kingston (sample address)<br><strong>Price:</strong> J$14,000 per couple</p>'),
    array('Big Hearts Youth Family Fun Day', '2027-03-06 11:00:00', '2027-03-06 16:00:00',
      '<p>Games, face painting, a cook-out and a school-supply drive for children in need. Bring the family and a pack of exercise books if you can.</p><p><strong>Where:</strong> Emancipation Park, Kingston (sample)<br><strong>Price:</strong> Free, donations welcome</p>'),
    array('Small Business Brunch & Consultations', '2027-04-10 09:30:00', '2027-04-10 12:30:00',
      '<p>Brunch with other new entrepreneurs, a short talk on pricing and branding, then 15-minute one-to-one sessions with Solenne.</p><p><strong>Where:</strong> New Kingston (sample venue)<br><strong>Price:</strong> J$4,500, brunch included</p>'),
  );
  $log = array();
  foreach ($events as $e) {
    list($title, $start, $end, $content) = $e;
    if (get_page_by_title($title, OBJECT, 'tribe_events')) { $log[] = $title . ':exists'; continue; }
    $id = 0;
    if (function_exists('tribe_events')) {
      $post = tribe_events()->set_args(array(
        'title' => $title, 'content' => $content, 'status' => 'publish',
        'start_date' => $start, 'end_date' => $end, 'timezone' => 'America/Jamaica',
      ))->create();
      $id = $post instanceof WP_Post ? $post->ID : 0;
    } elseif (function_exists('tribe_create_event')) {
      $id = (int) tribe_create_event(array(
        'post_title' => $title, 'post_content' => $content, 'post_status' => 'publish',
        'EventStartDate' => substr($start, 0, 10), 'EventEndDate' => substr($end, 0, 10),
        'EventStartHour' => substr($start, 11, 2), 'EventStartMinute' => substr($start, 14, 2),
        'EventEndHour' => substr($end, 11, 2), 'EventEndMinute' => substr($end, 14, 2),
        'EventTimezone' => 'America/Jamaica',
      ));
    }
    $log[] = $title . ':' . $id;
  }
  return implode(' | ', $log);
});
