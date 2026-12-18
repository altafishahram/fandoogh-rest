<?php
/**
 * Run with: wp eval-file tests/integration/smoke.php
 */

$required_classes = [
    'WooCommerce',
    '\\Elementor\\Widget_Base',
    '\\RMM\\Plugin',
    '\\RMM\\Elementor\\ElementorIntegration',
    '\\RMM\\Core\\GitHubUpdater',
];

foreach ($required_classes as $class_name) {
    if (!class_exists($class_name)) {
        WP_CLI::error('Required class is not loaded: ' . $class_name);
    }
}

if (false === has_filter('update_plugins_github.com') || false === has_filter('plugins_api')) {
    WP_CLI::error('GitHub updater hooks were not registered.');
}

if (false === has_action('before_woocommerce_init')) {
    WP_CLI::error('WooCommerce HPOS compatibility was not declared.');
}

if (!did_action('elementor/loaded')) {
    WP_CLI::error('Elementor did not finish loading.');
}

$plugin = \RMM\Plugin::instance();
if (!$plugin) {
    WP_CLI::error('Fondogh plugin instance could not be initialized.');
}

$widgets_manager = \Elementor\Plugin::instance()->widgets_manager;
$widgets = $widgets_manager->get_widget_types();
if (!isset($widgets['rmm_food_menu_grid'])) {
    WP_CLI::error('The Food Menu Elementor widget was not registered.');
}

global $wpdb;
$table_name = $wpdb->prefix . 'rmm_branch_inventory';
$found_table = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table_name)));
if ($found_table !== $table_name) {
    WP_CLI::error('Branch inventory table was not created during plugin activation.');
}


$product = new \WC_Product_Simple();
$product->set_name('CI Menu Smoke Test Product');
$product->set_status('publish');
$product->set_regular_price('125');
$product->save();

$page_id = wp_insert_post([
    'post_type' => 'page',
    'post_status' => 'publish',
    'post_title' => 'Fondogh Multi Widget Smoke Test',
]);
if (is_wp_error($page_id) || !$page_id) {
    WP_CLI::error('Could not create the Elementor smoke-test page.');
}

$elementor_elements = [
    [
        'id' => 'a1b2c3d',
        'elType' => 'widget',
        'widgetType' => 'rmm_food_menu_grid',
        'settings' => [
            'show_search' => 'yes',
            'show_theme_toggle' => 'yes',
        ],
        'elements' => [],
    ],
    [
        'id' => 'e4f5g6h',
        'elType' => 'widget',
        'widgetType' => 'rmm_food_menu_grid',
        'settings' => [
            'show_search' => 'yes',
            'show_theme_toggle' => 'yes',
        ],
        'elements' => [],
    ],
];

update_post_meta($page_id, '_elementor_edit_mode', 'builder');
update_post_meta($page_id, '_elementor_version', ELEMENTOR_VERSION);
update_post_meta($page_id, '_elementor_data', wp_slash(wp_json_encode($elementor_elements)));

$rendered_page = \Elementor\Plugin::instance()->frontend->get_builder_content_for_display($page_id);
if (substr_count($rendered_page, 'rmm-menu-widget-wrapper') !== 2) {
    WP_CLI::error('Expected two independently rendered Food Menu widget instances on one page.');
}
if (substr_count($rendered_page, 'class="rmm-theme-toggle-btn"') !== 2) {
    WP_CLI::error('The two menu widgets did not render their own theme toggle controls.');
}
if (strpos($rendered_page, 'id="rmm-modifiers-modal"') !== false ||
    strpos($rendered_page, 'id="theme-toggle-btn"') !== false) {
    WP_CLI::error('Duplicate global IDs were emitted by the menu widget instances.');
}

// Upgrade-path integration test: legacy restaurant_manager role migration
if (false === has_action('init', ['\\RMM\\Core\\Installer', 'maybe_migrate_roles'])) {
    WP_CLI::error('Role security migration is not hooked to init.');
}
if (false === has_action('upgrader_process_complete', ['\\RMM\\Core\\Installer', 'on_upgrader_process_complete'])) {
    WP_CLI::error('Role security migration is not hooked to upgrader_process_complete.');
}
if (false === has_action('admin_init', ['\\RMM\\Core\\Installer', 'maybe_upgrade'])) {
    WP_CLI::error('Installer maybe_upgrade is not hooked to admin_init.');
}

$legacy_caps = [
    'manage_woocommerce',
    'edit_posts',
    'view_woocommerce_reports',
    'edit_products',
    'publish_products',
    'read_private_products',
];

$manager_role = get_role('restaurant_manager');
if (!$manager_role) {
    WP_CLI::error('The restaurant_manager role was not registered.');
}

$test_user_id = wp_insert_user([
    'user_login' => 'rmm_upgrade_test_user',
    'user_pass'  => wp_generate_password(16),
    'role'       => 'restaurant_manager',
]);
if (is_wp_error($test_user_id) || !$test_user_id) {
    WP_CLI::error('Could not create upgrade integration test user.');
}
$test_user = new \WP_User($test_user_id);
$test_user->add_cap('rmm_direct_user_cap');

// Seed legacy role capabilities and simulate a failing DB upgrade transient
foreach ($legacy_caps as $cap) {
    $manager_role->add_cap($cap);
}
update_option('rmm_db_version', '1.0.2');
delete_option(\RMM\Core\Installer::ROLE_MIGRATION_OPTION);
set_transient('rmm_db_upgrade_failed', 1, 60);

// 1. Real WordPress 'init' hook must execute role migration even when DB upgrade failed.
// Run in a fresh non-admin WordPress bootstrap because WP-CLI already fired 'init' once
// (and Elementor's init callback fails if fired twice in the same PHP process).
$bootstrap_script = sprintf(
    '$_SERVER["HTTP_HOST"]="localhost";$_SERVER["REQUEST_URI"]="/";define("WP_USE_THEMES",false);require %s;',
    var_export(ABSPATH . 'wp-load.php', true)
);
$bootstrap_cmd = escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($bootstrap_script);
$bootstrap_output = [];
$bootstrap_exit = 0;
exec($bootstrap_cmd . ' 2>&1', $bootstrap_output, $bootstrap_exit);
if ($bootstrap_exit !== 0) {
    WP_CLI::error('Fresh WordPress init bootstrap failed: ' . implode("\n", $bootstrap_output));
}
wp_cache_flush();
wp_roles()->for_site();

$init_migrated_role = get_role('restaurant_manager');
foreach ($legacy_caps as $cap) {
    if ($init_migrated_role->has_cap($cap)) {
        WP_CLI::error('Legacy capability remained on restaurant_manager after WordPress init hook: ' . $cap);
    }
}
if (!$init_migrated_role->has_cap('manage_restaurant_menu') || !$init_migrated_role->has_cap('upload_files') || !$init_migrated_role->has_cap('read')) {
    WP_CLI::error('Required capabilities were removed from restaurant_manager after WordPress init hook.');
}
if (get_option(\RMM\Core\Installer::ROLE_MIGRATION_OPTION) !== \RMM\Core\Installer::ROLE_MIGRATION_VERSION) {
    WP_CLI::error('Role migration version option was not recorded during WordPress init hook.');
}
if (!get_transient('rmm_db_upgrade_failed')) {
    WP_CLI::error('Expected DB failure transient to remain active during init migration test.');
}

// 2. Real WordPress 'upgrader_process_complete' hook must force role migration on plugin update
foreach ($legacy_caps as $cap) {
    $init_migrated_role->add_cap($cap);
}
require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
$upgrader = new \Plugin_Upgrader(new \Automatic_Upgrader_Skin());
$upgrader_extra = [
    'action'  => 'update',
    'type'    => 'plugin',
    'plugins' => [RMM_PLUGIN_BASENAME],
];
do_action('upgrader_process_complete', $upgrader, $upgrader_extra);

wp_cache_flush();
wp_roles()->for_site();
$upgrader_migrated_role = get_role('restaurant_manager');
foreach ($legacy_caps as $cap) {
    if ($upgrader_migrated_role->has_cap($cap)) {
        WP_CLI::error('Legacy capability remained on restaurant_manager after do_action(upgrader_process_complete): ' . $cap);
    }
}
if (!$upgrader_migrated_role->has_cap('manage_restaurant_menu') || !$upgrader_migrated_role->has_cap('upload_files') || !$upgrader_migrated_role->has_cap('read')) {
    WP_CLI::error('Required capabilities were removed from restaurant_manager after do_action(upgrader_process_complete).');
}

// 3. Installer::maybe_upgrade() must also execute security role migration despite DB failure transient
foreach ($legacy_caps as $cap) {
    $upgrader_migrated_role->add_cap($cap);
}
delete_option(\RMM\Core\Installer::ROLE_MIGRATION_OPTION);
\RMM\Core\Installer::maybe_upgrade();

$migrated_role = get_role('restaurant_manager');
foreach ($legacy_caps as $cap) {
    if ($migrated_role->has_cap($cap)) {
        WP_CLI::error('Legacy capability remained on restaurant_manager after maybe_upgrade(): ' . $cap);
    }
}
if (get_option('rmm_db_version') !== '1.0.2') {
    WP_CLI::error('Expected DB schema version upgrade to remain skipped while rmm_db_upgrade_failed transient is active.');
}
update_option('rmm_db_version', \RMM\Core\Installer::DB_VERSION);

// Verify other roles and direct user capabilities were untouched
$shop_manager_role = get_role('shop_manager');
if (!$shop_manager_role || !$shop_manager_role->has_cap('manage_woocommerce') || !$shop_manager_role->has_cap('manage_restaurant_menu')) {
    WP_CLI::error('Shop manager capabilities were unexpectedly altered during migration.');
}
$admin_role = get_role('administrator');
if (!$admin_role || !$admin_role->has_cap('manage_options') || !$admin_role->has_cap('manage_restaurant_menu')) {
    WP_CLI::error('Administrator capabilities were unexpectedly altered during migration.');
}
$reloaded_user = new \WP_User($test_user_id);
if (empty($reloaded_user->caps['rmm_direct_user_cap']) || !$reloaded_user->has_cap('rmm_direct_user_cap')) {
    WP_CLI::error('Direct user capability was unexpectedly altered during role migration.');
}
if ($reloaded_user->has_cap('manage_woocommerce')) {
    WP_CLI::error('restaurant_manager test user still inherited manage_woocommerce after migration.');
}

delete_transient('rmm_db_upgrade_failed');
require_once ABSPATH . 'wp-admin/includes/user.php';
wp_delete_user($test_user_id);

// Branch cart and checkout isolation integration test against real WooCommerce cart/hooks
$branch_a = wp_insert_term('CI Smoke Branch A', \RMM\Branches\BranchTaxonomy::TAXONOMY);
$branch_b = wp_insert_term('CI Smoke Branch B', \RMM\Branches\BranchTaxonomy::TAXONOMY);
if (is_wp_error($branch_a) || is_wp_error($branch_b)) {
    WP_CLI::error('Could not create CI smoke test branches.');
}
$branch_a_id = (int) $branch_a['term_id'];
$branch_b_id = (int) $branch_b['term_id'];
update_term_meta($branch_a_id, '_rmm_is_open', '1');
update_term_meta($branch_a_id, '_rmm_mode', 'online_delivery');
update_term_meta($branch_b_id, '_rmm_is_open', '1');
update_term_meta($branch_b_id, '_rmm_mode', 'online_delivery');

$branch_a_prod = new \WC_Product_Simple();
$branch_a_prod->set_name('CI Branch A Kebab');
$branch_a_prod->set_status('publish');
$branch_a_prod->set_regular_price('150');
$branch_a_prod_id = $branch_a_prod->save();
update_post_meta($branch_a_prod_id, '_rmm_branches', [$branch_a_id]);

$branch_b_prod = new \WC_Product_Simple();
$branch_b_prod->set_name('CI Branch B Burger');
$branch_b_prod->set_status('publish');
$branch_b_prod->set_regular_price('180');
$branch_b_prod_id = $branch_b_prod->save();
update_post_meta($branch_b_prod_id, '_rmm_branches', [$branch_b_id]);


// Branch-aware category widgets must only show categories with products
// available to the active branch, while keeping unassigned products shared.
$branch_a_category = wp_insert_term('CI Branch A Category', 'product_cat');
$branch_b_category = wp_insert_term('CI Branch B Category', 'product_cat');
$shared_category = wp_insert_term('CI Shared Category', 'product_cat');
$empty_category = wp_insert_term('CI Empty Category', 'product_cat');
if (is_wp_error($branch_a_category) || is_wp_error($branch_b_category) || is_wp_error($shared_category) || is_wp_error($empty_category)) {
    WP_CLI::error('Could not create CI branch category visibility terms.');
}
$branch_a_category_id = (int) $branch_a_category['term_id'];
$branch_b_category_id = (int) $branch_b_category['term_id'];
$shared_category_id = (int) $shared_category['term_id'];
$empty_category_id = (int) $empty_category['term_id'];

wp_set_object_terms($branch_a_prod_id, [$branch_a_category_id], 'product_cat', false);
wp_set_object_terms($branch_b_prod_id, [$branch_b_category_id], 'product_cat', false);
wp_set_object_terms($product->get_id(), [$shared_category_id], 'product_cat', false);

$_GET['branch'] = $branch_a_id;
\RMM\Branches\BranchContext::reset_active_branch_cache();
$branch_a_categories = \RMM\Menu\CategoryOrder::get_ordered_categories_for_active_branch(['hide_empty' => true]);
$branch_a_category_ids = array_map(static function ($category) {
    return (int) $category->term_id;
}, $branch_a_categories);
if (!in_array($branch_a_category_id, $branch_a_category_ids, true) ||
    in_array($branch_b_category_id, $branch_a_category_ids, true) ||
    !in_array($shared_category_id, $branch_a_category_ids, true) ||
    in_array($empty_category_id, $branch_a_category_ids, true)) {
    WP_CLI::error('Branch A category widget results included an empty/other-branch category or omitted a shared category.');
}

$_GET['branch'] = $branch_b_id;
\RMM\Branches\BranchContext::reset_active_branch_cache();
$branch_b_categories = \RMM\Menu\CategoryOrder::get_ordered_categories_for_active_branch(['hide_empty' => true]);
$branch_b_category_ids = array_map(static function ($category) {
    return (int) $category->term_id;
}, $branch_b_categories);
if (!in_array($branch_b_category_id, $branch_b_category_ids, true) ||
    in_array($branch_a_category_id, $branch_b_category_ids, true) ||
    !in_array($shared_category_id, $branch_b_category_ids, true) ||
    in_array($empty_category_id, $branch_b_category_ids, true)) {
    WP_CLI::error('Branch B category widget results included an empty/other-branch category or omitted a shared category.');
}


if (function_exists('wc_load_cart')) {
    if (!WC()->session && method_exists(WC(), 'initialize_session')) {
        WC()->initialize_session();
    }
    if (!WC()->cart) {
        wc_load_cart();
    }
}
if (!WC()->cart) {
    WP_CLI::error('WooCommerce cart could not be initialized in smoke test.');
}
WC()->cart->empty_cart();
wc_clear_notices();

$_GET['branch'] = $branch_a_id;
\RMM\Branches\BranchContext::reset_active_branch_cache();

// Exclusive product from Branch B must be rejected both by validation filter and direct add_to_cart()
if (false !== apply_filters('woocommerce_add_to_cart_validation', true, $branch_b_prod_id, 1)) {
    WP_CLI::error('Expected woocommerce_add_to_cart_validation filter to reject exclusive product belonging to another branch.');
}
wc_clear_notices();

if (false !== WC()->cart->add_to_cart($branch_b_prod_id, 1)) {
    WP_CLI::error('Expected add_to_cart to reject exclusive product belonging to another branch.');
}
if (empty(wc_get_notices('error'))) {
    WP_CLI::error('Expected WooCommerce error notice when adding another branch exclusive product.');
}
wc_clear_notices();

// Exclusive product from active Branch A must succeed
$added_key = WC()->cart->add_to_cart($branch_a_prod_id, 1);
if (!$added_key) {
    WP_CLI::error('Expected add_to_cart to allow Branch A exclusive product on Branch A.');
}

// Simulate status changes after add-to-cart and verify real checkout validation hooks reject them
update_term_meta($branch_a_id, '_rmm_is_open', '0');
$checkout_errors = new \WP_Error();
do_action('woocommerce_after_checkout_validation', [], $checkout_errors);
if (!$checkout_errors->has_errors()) {
    WP_CLI::error('Expected woocommerce_after_checkout_validation to fail when branch closed after add-to-cart.');
}

update_term_meta($branch_a_id, '_rmm_is_open', '1');
update_term_meta($branch_a_id, '_rmm_mode', 'view_only');
$checkout_errors = new \WP_Error();
do_action('woocommerce_after_checkout_validation', [], $checkout_errors);
if (!$checkout_errors->has_errors()) {
    WP_CLI::error('Expected woocommerce_after_checkout_validation to fail when branch switched to view_only.');
}

update_term_meta($branch_a_id, '_rmm_mode', 'online_delivery');
\RMM\Branches\InventoryRepository::toggle_stock($branch_a_prod_id, $branch_a_id, 'outofstock');
$checkout_errors = new \WP_Error();
do_action('woocommerce_after_checkout_validation', [], $checkout_errors);
if (!$checkout_errors->has_errors()) {
    WP_CLI::error('Expected woocommerce_after_checkout_validation to fail when branch item went out of stock.');
}

// Re-assign product away from Branch A and verify order creation hook throws
\RMM\Branches\InventoryRepository::toggle_stock($branch_a_prod_id, $branch_a_id, 'instock');
update_post_meta($branch_a_prod_id, '_rmm_branches', [$branch_b_id]);
$order_blocked = false;
try {
    do_action('woocommerce_checkout_create_order', new \WC_Order(), []);
} catch (\Exception $e) {
    $order_blocked = true;
}
if (!$order_blocked) {
    WP_CLI::error('Expected woocommerce_checkout_create_order to block unassigned/stale cart item.');
}

// Restore assignment to Branch A, switch active branch to B, verify mismatch fails checkout
update_post_meta($branch_a_prod_id, '_rmm_branches', [$branch_a_id]);
$_GET['branch'] = $branch_b_id;
\RMM\Branches\BranchContext::reset_active_branch_cache();
$checkout_errors = new \WP_Error();
do_action('woocommerce_after_checkout_validation', [], $checkout_errors);
if (!$checkout_errors->has_errors()) {
    WP_CLI::error('Expected woocommerce_after_checkout_validation to block checkout when active branch mismatches cart branch.');
}

// Switch back to Branch A and confirm valid cart passes checkout validation cleanly
$_GET['branch'] = $branch_a_id;
\RMM\Branches\BranchContext::reset_active_branch_cache();
wc_clear_notices();
$checkout_errors = new \WP_Error();
do_action('woocommerce_after_checkout_validation', [], $checkout_errors);
if ($checkout_errors->has_errors()) {
    WP_CLI::error('Expected valid Branch A cart to pass checkout validation: ' . implode('; ', $checkout_errors->get_error_messages()));
}

// Variable product isolation: shared parent + branch-B exclusive variation
WC()->cart->empty_cart();
wc_clear_notices();

$var_parent = new \WC_Product_Variable();
$var_parent->set_name('CI Shared Variable Pizza');
$var_parent->set_status('publish');
$var_attr = new \WC_Product_Attribute();
$var_attr->set_name('size');
$var_attr->set_options(['Regular', 'Large']);
$var_attr->set_visible(true);
$var_attr->set_variation(true);
$var_parent->set_attributes([$var_attr]);
$var_parent_id = $var_parent->save();
update_post_meta($var_parent_id, '_rmm_branches', []);

$var_b = new \WC_Product_Variation();
$var_b->set_parent_id($var_parent_id);
$var_b->set_status('publish');
$var_b->set_regular_price('220');
$var_b->set_attributes(['size' => 'Large']);
$var_b_id = $var_b->save();
update_post_meta($var_b_id, '_rmm_branches', [$branch_b_id]);

// On Branch A: exclusive Branch B variation must fail across Classic filter, WC_Cart::add_to_cart, and Store API
$_GET['branch'] = $branch_a_id;
\RMM\Branches\BranchContext::reset_active_branch_cache();
if (false !== apply_filters('woocommerce_add_to_cart_validation', true, $var_parent_id, 1, $var_b_id)) {
    WP_CLI::error('Expected woocommerce_add_to_cart_validation to reject Branch B exclusive variation on Branch A.');
}
wc_clear_notices();
if (false !== WC()->cart->add_to_cart($var_parent_id, 1, $var_b_id, ['attribute_size' => 'Large'])) {
    WP_CLI::error('Expected WC()->cart->add_to_cart() to reject Branch B exclusive variation on Branch A.');
}
wc_clear_notices();

$var_store_blocked = false;
try {
    do_action('woocommerce_store_api_validate_add_to_cart', wc_get_product($var_b_id), ['quantity' => 1]);
} catch (\Exception $e) {
    $var_store_blocked = true;
}
if (!$var_store_blocked) {
    WP_CLI::error('Expected Store API add-to-cart hook to reject Branch B exclusive variation on Branch A.');
}

// On Branch B: Branch B exclusive variation must pass add-to-cart and checkout validation
$_GET['branch'] = $branch_b_id;
\RMM\Branches\BranchContext::reset_active_branch_cache();
if (true !== apply_filters('woocommerce_add_to_cart_validation', true, $var_parent_id, 1, $var_b_id)) {
    WP_CLI::error('Expected woocommerce_add_to_cart_validation to allow Branch B variation on Branch B.');
}
do_action('woocommerce_store_api_validate_add_to_cart', wc_get_product($var_b_id), ['quantity' => 1]);
if (!WC()->cart->add_to_cart($var_parent_id, 1, $var_b_id, ['attribute_size' => 'Large'])) {
    WP_CLI::error('Expected WC()->cart->add_to_cart() to allow Branch B variation on Branch B.');
}
$var_checkout_errors = new \WP_Error();
do_action('woocommerce_after_checkout_validation', [], $var_checkout_errors);
if ($var_checkout_errors->has_errors()) {
    WP_CLI::error('Expected Branch B variation cart to pass checkout on Branch B: ' . implode('; ', $var_checkout_errors->get_error_messages()));
}

// Reassign variation exclusively to Branch A while parent remains shared -> checkout on Branch B must fail
update_post_meta($var_b_id, '_rmm_branches', [$branch_a_id]);
$var_revoked_errors = new \WP_Error();
do_action('woocommerce_after_checkout_validation', [], $var_revoked_errors);
if (!$var_revoked_errors->has_errors()) {
    WP_CLI::error('Expected checkout validation to reject variation reassigned away from Branch B even when parent is shared.');
}
$var_order_blocked = false;
try {
    do_action('woocommerce_checkout_create_order', new \WC_Order(), []);
} catch (\Exception $e) {
    $var_order_blocked = true;
}
if (!$var_order_blocked) {
    WP_CLI::error('Expected order creation hook to reject variation reassigned away from active branch.');
}

WC()->cart->empty_cart();
wc_clear_notices();
unset($_GET['branch']);
\RMM\Branches\BranchContext::reset_active_branch_cache();
wp_delete_post($var_b_id, true);
wp_delete_post($var_parent_id, true);
wp_delete_post($branch_a_prod_id, true);
wp_delete_post($branch_b_prod_id, true);
wp_delete_term($branch_a_id, \RMM\Branches\BranchTaxonomy::TAXONOMY);
wp_delete_term($branch_b_id, \RMM\Branches\BranchTaxonomy::TAXONOMY);
wp_delete_term($branch_a_category_id, 'product_cat');
wp_delete_term($branch_b_category_id, 'product_cat');
wp_delete_term($shared_category_id, 'product_cat');
wp_delete_term($empty_category_id, 'product_cat');

// Media upload and attachment ID validation integration test (real GD + WordPress Media Library)
wp_set_current_user(1);
$rest_controller = new \RMM\FrontendDashboard\RestApiController();

$fake_upload_path = wp_tempnam('rmm-fake-upload.jpg');
file_put_contents($fake_upload_path, '<?php echo "invalid";');
$_FILES['file'] = [
    'name'     => 'fake.jpg',
    'type'     => 'image/jpeg',
    'tmp_name' => $fake_upload_path,
    'error'    => UPLOAD_ERR_OK,
    'size'     => filesize($fake_upload_path),
];
$bad_upload = $rest_controller->upload_image(new \WP_REST_Request());
if (!is_wp_error($bad_upload)) {
    WP_CLI::error('Expected upload_image() to reject disguised PHP payload before GD processing.');
}
@unlink($fake_upload_path);

$real_png_path = wp_tempnam('rmm-valid-upload.png');
$gd_im = imagecreatetruecolor(64, 64);
imagepng($gd_im, $real_png_path);
imagedestroy($gd_im);
$_FILES['file'] = [
    'name'     => 'dish-photo.png',
    'type'     => 'image/png',
    'tmp_name' => $real_png_path,
    'error'    => UPLOAD_ERR_OK,
    'size'     => filesize($real_png_path),
];
$good_upload = $rest_controller->upload_image(new \WP_REST_Request());
if (is_wp_error($good_upload)) {
    WP_CLI::error('Expected valid PNG upload to succeed: ' . $good_upload->get_error_message());
}
$upload_data = ($good_upload instanceof \WP_REST_Response) ? $good_upload->get_data() : $good_upload;
$uploaded_att_id = absint($upload_data['id'] ?? 0);
if (!$uploaded_att_id || empty($upload_data['is_webp']) || get_post_mime_type($uploaded_att_id) !== 'image/webp') {
    WP_CLI::error('Expected upload_image() to produce a valid WebP Media Library attachment.');
}
@unlink($real_png_path);
unset($_FILES['file']);

// save_product must reject non-attachment post IDs (such as $page_id) and accept real image attachments
$bad_save_req = new \WP_REST_Request('POST', '/rmm/v1/portal/save-product');
$bad_save_req->set_param('name', 'CI Invalid Image Product');
$bad_save_req->set_param('regular_price', 100);
$bad_save_req->set_param('image_id', $page_id);
$bad_save_res = $rest_controller->save_product($bad_save_req);
if (!is_wp_error($bad_save_res)) {
    WP_CLI::error('Expected save_product() to reject non-attachment post ID for image_id.');
}

$bad_gallery_req = new \WP_REST_Request('POST', '/rmm/v1/portal/save-product');
$bad_gallery_req->set_param('name', 'CI Invalid Gallery Product');
$bad_gallery_req->set_param('regular_price', 100);
$bad_gallery_req->set_param('image_id', $uploaded_att_id);
$bad_gallery_req->set_param('gallery_ids', [$page_id]);
$bad_gallery_res = $rest_controller->save_product($bad_gallery_req);
if (!is_wp_error($bad_gallery_res)) {
    WP_CLI::error('Expected save_product() to reject non-attachment post ID inside gallery_ids.');
}

$good_save_req = new \WP_REST_Request('POST', '/rmm/v1/portal/save-product');
$good_save_req->set_param('name', 'CI Valid Media Product');
$good_save_req->set_param('regular_price', 100);
$good_save_req->set_param('image_id', $uploaded_att_id);
$good_save_req->set_param('gallery_ids', [$uploaded_att_id]);
$good_save_res = $rest_controller->save_product($good_save_req);
if (is_wp_error($good_save_res)) {
    WP_CLI::error('Expected save_product() to accept valid WebP attachment IDs: ' . $good_save_res->get_error_message());
}
$good_save_data = ($good_save_res instanceof \WP_REST_Response) ? $good_save_res->get_data() : $good_save_res;
$saved_media_prod_id = absint($good_save_data['product_id'] ?? 0);
if (!$saved_media_prod_id) {
    WP_CLI::error('Expected saved product ID from save_product().');
}
wp_delete_post($saved_media_prod_id, true);
wp_delete_attachment($uploaded_att_id, true);
wp_set_current_user(0);

WP_CLI::log(wp_json_encode([
    'status' => 'ok',
    'wordpress' => get_bloginfo('version'),
    'woocommerce' => defined('WC_VERSION') ? WC_VERSION : null,
    'elementor' => defined('ELEMENTOR_VERSION') ? ELEMENTOR_VERSION : null,
    'registered_food_menu_widget' => true,
    'multiple_widget_instances' => 2,
    'branch_inventory_table' => $table_name,
    'role_upgrade_migration_verified' => true,
    'branch_cart_checkout_isolation_verified' => true,
    'branch_category_visibility_verified' => true,
    'variation_branch_isolation_verified' => true,
    'media_upload_security_verified' => true,
], JSON_UNESCAPED_SLASHES));
