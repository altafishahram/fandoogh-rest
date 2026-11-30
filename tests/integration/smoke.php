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

WP_CLI::log(wp_json_encode([
    'status' => 'ok',
    'wordpress' => get_bloginfo('version'),
    'woocommerce' => defined('WC_VERSION') ? WC_VERSION : null,
    'elementor' => defined('ELEMENTOR_VERSION') ? ELEMENTOR_VERSION : null,
    'registered_food_menu_widget' => true,
    'multiple_widget_instances' => 2,
    'branch_inventory_table' => $table_name,
    'role_upgrade_migration_verified' => true,
], JSON_UNESCAPED_SLASHES));
