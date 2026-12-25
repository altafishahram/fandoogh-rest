<?php
namespace RMM\FrontendDashboard;

if (!defined('ABSPATH')) {
    exit;
}

$is_logged_in = is_user_logged_in();
$user         = wp_get_current_user();
$is_auth      = $is_logged_in && AuthController::is_authorized($user);
$slug         = \RMM\Core\Settings::get('dashboard_slug', 'restaurant-portal');

$can_view_catalog      = $is_auth && AuthController::can_view_catalog($user);
$can_manage_menu       = $is_auth && AuthController::can_manage_menu($user);
$can_manage_categories = $is_auth && AuthController::can_manage_categories($user);
$can_manage_category_order = $is_auth && AuthController::can_manage_category_order($user);
$can_manage_branches   = $is_auth && AuthController::can_manage_branches($user);
$default_tab         = $can_view_catalog ? 'menu' : 'orders';

// Branches available (scoped to authorized user branches)
$branches = [];
if ($is_auth) {
    $allowed_branch_ids = AuthController::get_user_branches($user->ID);
    if (!empty($allowed_branch_ids)) {
        $branches = get_terms([
            'taxonomy'   => \RMM\Branches\BranchTaxonomy::TAXONOMY,
            'hide_empty' => false,
            'include'    => $allowed_branch_ids,
        ]);
        if (is_wp_error($branches)) {
            $branches = [];
        }
    }
}
$active_branch_id = \RMM\Branches\BranchContext::get_active_branch_id();
if (!empty($branches)) {
    $allowed_ids_map = wp_list_pluck($branches, 'term_id');
    if (!in_array($active_branch_id, $allowed_ids_map, true)) {
        $active_branch_id = (int) $allowed_ids_map[0];
    }
}

$all_enabled_langs = \RMM\I18n\MultiLangManager::get_enabled_languages();
$trans_langs       = array_filter($all_enabled_langs, function ($k) { return $k !== 'fa'; }, ARRAY_FILTER_USE_KEY);
$branch_pages      = get_pages(['post_status' => 'publish', 'sort_column' => 'post_title']);

$login_error = isset($_GET['login_error']) ? wp_strip_all_tags(urldecode($_GET['login_error'])) : '';
$site_name   = get_bloginfo('name') ?: __('رستوران فندق', 'fondogh-online-menu');
$avatar_url  = $is_auth ? get_avatar_url($user->ID, ['size' => 72]) : '';
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl" class="rmm-portal-html">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?php _e('پیشخوان هوشمند رستوران | منو آنلاین فندق', 'fondogh-online-menu'); ?></title>

    <!-- Theme Flash Prevention Script -->
    <script>
        (function() {
            try {
                var savedTheme = localStorage.getItem('rmm_portal_theme');
                if (!savedTheme) {
                    savedTheme = (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
                }
                document.documentElement.setAttribute('data-theme', savedTheme);
            } catch (e) {}
        })();
    </script>

    <!-- Google Fonts: Vazirmatn -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- PWA Meta -->
    <link rel="manifest" href="<?php echo esc_url(home_url('/' . $slug . '/manifest.json')); ?>">
    <meta name="theme-color" content="#0d9488">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="منو فندق">

    <!-- Portal CSS -->
    <link rel="stylesheet" href="<?php echo esc_url(RMM_PLUGIN_URL . 'assets/css/portal-pwa.css?v=' . RMM_VERSION); ?>">
</head>
<body class="rmm-portal-body">

    <!-- Toast Notifications Container -->
    <div id="rmm-toast-container" class="rmm-toast-container" aria-live="polite"></div>

<?php if (!$is_auth) : ?>
    <!-- LOGIN SCREEN -->
    <div class="rmm-login-container">
        <button id="rmm-login-theme-btn" class="rmm-login-theme-btn" title="<?php _e('تغییر تم روشن / تیره', 'fondogh-online-menu'); ?>" type="button">
            <span class="theme-icon sun">☀️</span>
            <span class="theme-icon moon">🌙</span>
        </button>

        <div class="rmm-login-card">
            <div class="rmm-login-logo">
                <div class="rmm-logo-glow-ring">
                    <span class="rmm-logo-icon">🍽️</span>
                </div>
                <h2><?php _e('ورود به پیشخوان رستوران', 'fondogh-online-menu'); ?></h2>
                <p><?php _e('سامانه مدیریت آنلاین منو و سفارشات هوشمند فندق', 'fondogh-online-menu'); ?></p>
            </div>

            <?php if (!empty($login_error)) : ?>
                <div class="rmm-login-alert">
                    <span>⚠️</span> <span><?php echo esc_html($login_error); ?></span>
                </div>
            <?php endif; ?>

            <form method="post" action="<?php echo esc_url(home_url('/' . $slug . '/')); ?>" class="rmm-login-form">
                <?php wp_nonce_field('rmm_portal_login', 'rmm_login_nonce'); ?>

                <div class="rmm-form-group">
                    <label for="log"><?php _e('نام کاربری یا ایمیل:', 'fondogh-online-menu'); ?></label>
                    <div class="rmm-input-with-icon">
                        <span class="input-icon">👤</span>
                        <input type="text" name="log" id="log" required autocomplete="username" placeholder="<?php _e('نام کاربری...', 'fondogh-online-menu'); ?>">
                    </div>
                </div>

                <div class="rmm-form-group">
                    <label for="pwd"><?php _e('رمز عبور:', 'fondogh-online-menu'); ?></label>
                    <div class="rmm-input-with-icon">
                        <span class="input-icon">🔒</span>
                        <input type="password" name="pwd" id="pwd" required autocomplete="current-password" placeholder="••••••••">
                    </div>
                </div>

                <div class="rmm-form-row">
                    <label class="rmm-checkbox-label">
                        <input type="checkbox" name="rememberme" value="forever">
                        <span><?php _e('مرا به خاطر بسپار', 'fondogh-online-menu'); ?></span>
                    </label>
                </div>

                <button type="submit" name="rmm_portal_login_submit" class="rmm-btn-login">
                    <span><?php _e('ورود به پیشخوان مدیریت', 'fondogh-online-menu'); ?></span>
                    <span class="rmm-btn-arrow">&larr;</span>
                </button>
            </form>

            <div class="rmm-login-footer">
                <a href="<?php echo esc_url(home_url('/')); ?>">&rarr; <?php _e('بازگشت به صفحه اصلی سایت', 'fondogh-online-menu'); ?></a>
            </div>
        </div>
    </div>

<?php else : ?>
    <!-- STANDALONE DASHBOARD APP -->
    <div id="rmm-portal-app" class="rmm-portal-layout">

        <!-- DESKTOP EMERALD SIDEBAR RAIL -->
        <aside class="rmm-portal-sidebar" aria-label="<?php esc_attr_e('منوی ناوبری پیشخوان', 'fondogh-online-menu'); ?>">
            <div class="rmm-sidebar-brand">
                <div class="rmm-sidebar-logo" aria-hidden="true">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 12h18"></path>
                        <path d="M5 12a7 7 0 0 0 14 0"></path>
                        <path d="M9 19h6"></path>
                        <path d="M12 12l4-7"></path>
                        <path d="M8 5l1 3"></path>
                    </svg>
                </div>
                <span class="rmm-sidebar-brand-name"><?php echo esc_html($site_name); ?></span>
            </div>

            <nav class="rmm-sidebar-nav" id="rmm-sidebar-nav">
                <?php if ($can_view_catalog) : ?>
                    <button type="button" class="rmm-side-btn <?php echo ($default_tab === 'menu') ? 'active' : ''; ?>" data-tab="menu">
                        <span class="rmm-side-icon">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"></path><path d="M7 2v20"></path><path d="M21 15V2v0a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"></path></svg>
                        </span>
                        <span class="rmm-side-label"><?php _e('منو و غذاها', 'fondogh-online-menu'); ?></span>
                    </button>
                <?php endif; ?>

                <button type="button" class="rmm-side-btn <?php echo ($default_tab === 'orders') ? 'active' : ''; ?>" data-tab="orders">
                    <span class="rmm-side-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
                        <span id="rmm-pending-badge" class="rmm-side-badge" style="display:none;">0</span>
                    </span>
                    <span class="rmm-side-label"><?php _e('سفارش‌ها', 'fondogh-online-menu'); ?></span>
                </button>

                <?php if ($can_view_catalog) : ?>
                    <button type="button" class="rmm-side-btn" data-tab="qrcode">
                        <span class="rmm-side-icon">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"></rect><rect x="14" y="3" width="7" height="7" rx="1"></rect><rect x="3" y="14" width="7" height="7" rx="1"></rect><path d="M14 14h3v3h-3z"></path><path d="M20 14v7h-6"></path></svg>
                        </span>
                        <span class="rmm-side-label"><?php _e('میزها و QR', 'fondogh-online-menu'); ?></span>
                    </button>

                    <?php if ($can_manage_category_order) : ?>
                        <button type="button" class="rmm-side-btn" id="rmm-sidebar-cats-btn" data-tab="categories">
                            <span class="rmm-side-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"></rect><rect x="14" y="3" width="7" height="7" rx="1.5"></rect><rect x="3" y="14" width="7" height="7" rx="1.5"></rect><rect x="14" y="14" width="7" height="7" rx="1.5"></rect></svg>
                            </span>
                            <span class="rmm-side-label"><?php _e('دسته‌بندی‌ها', 'fondogh-online-menu'); ?></span>
                        </button>
                    <?php endif; ?>

                    <button type="button" class="rmm-side-btn" data-tab="settings">
                        <span class="rmm-side-icon">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
                        </span>
                        <span class="rmm-side-label"><?php _e('مدیریت شعبه', 'fondogh-online-menu'); ?></span>
                    </button>
                <?php endif; ?>
            </nav>

            <div class="rmm-sidebar-footer">
                <a href="<?php echo esc_url(home_url('/')); ?>" class="rmm-sidebar-support-box" title="<?php esc_attr_e('مشاهده منوی سایت', 'fondogh-online-menu'); ?>">
                    <span class="rmm-support-title"><?php _e('مشاهده منو', 'fondogh-online-menu'); ?></span>
                    <span class="rmm-support-sub"><?php _e('نمایش صفحه اصلی رستوران', 'fondogh-online-menu'); ?></span>
                </a>
                <div class="rmm-sidebar-version">v<?php echo esc_html(RMM_VERSION); ?></div>
            </div>
        </aside>

        <!-- MOBILE SLIDE-OVER DRAWER -->
        <div id="rmm-mobile-drawer-backdrop" class="rmm-mobile-drawer-backdrop" style="display:none;">
            <aside class="rmm-mobile-drawer" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e('منوی سریع', 'fondogh-online-menu'); ?>">
                <div class="rmm-drawer-header">
                    <div class="rmm-drawer-brand">
                        <span class="rmm-drawer-logo">🍽️</span>
                        <div>
                            <strong><?php echo esc_html($site_name); ?></strong>
                            <span><?php echo esc_html($user->display_name); ?></span>
                        </div>
                    </div>
                    <button type="button" id="rmm-close-drawer-btn" class="rmm-drawer-close" aria-label="<?php esc_attr_e('بستن', 'fondogh-online-menu'); ?>">&times;</button>
                </div>

                <div class="rmm-drawer-body">
                    <?php if ($can_view_catalog) : ?>
                        <button type="button" class="rmm-drawer-item" data-tab="menu">
                            <span>🍴</span> <span><?php _e('منو و غذاها', 'fondogh-online-menu'); ?></span>
                        </button>
                    <?php endif; ?>
                    <button type="button" class="rmm-drawer-item" data-tab="orders">
                        <span>🧾</span> <span><?php _e('سفارش‌های زنده', 'fondogh-online-menu'); ?></span>
                    </button>
                    <?php if ($can_view_catalog) : ?>
                        <button type="button" class="rmm-drawer-item" data-tab="qrcode">
                            <span>📱</span> <span><?php _e('میزها و QR Code', 'fondogh-online-menu'); ?></span>
                        </button>
                        <?php if ($can_manage_category_order) : ?>
                            <button type="button" class="rmm-drawer-item" id="rmm-drawer-cats-btn" data-tab="categories">
                                <span>🗂️</span> <span><?php _e('مدیریت و اولویت دسته‌بندی‌ها', 'fondogh-online-menu'); ?></span>
                            </button>
                        <?php endif; ?>
                        <button type="button" class="rmm-drawer-item" data-tab="settings">
                            <span>🏪</span> <span><?php _e('شیفت کاری و مدیریت شعبه', 'fondogh-online-menu'); ?></span>
                        </button>
                    <?php endif; ?>
                    <div class="rmm-drawer-divider"></div>
                    <button type="button" class="rmm-drawer-item" id="rmm-drawer-theme-btn">
                        <span>🌓</span> <span><?php _e('تغییر پوسته (روز / شب)', 'fondogh-online-menu'); ?></span>
                    </button>
                    <button type="button" class="rmm-drawer-item" id="rmm-drawer-audio-btn">
                        <span>🔔</span> <span><?php _e('روشن / خاموش کردن صدای زنگ', 'fondogh-online-menu'); ?></span>
                    </button>
                    <a href="<?php echo esc_url(home_url('/')); ?>" class="rmm-drawer-item">
                        <span>🌐</span> <span><?php _e('مشاهده منوی مشتریان', 'fondogh-online-menu'); ?></span>
                    </a>
                </div>

                <div class="rmm-drawer-footer">
                    <a href="<?php echo esc_url(wp_nonce_url(add_query_arg('rmm_action', 'logout', home_url('/' . $slug . '/')), 'rmm_portal_logout')); ?>" class="rmm-drawer-logout">
                        <span>🚪</span> <span><?php _e('خروج از حساب کاربری', 'fondogh-online-menu'); ?></span>
                    </a>
                </div>
            </aside>
        </div>

        <!-- MAIN WORKSPACE SHELL -->
        <div class="rmm-portal-shell">

            <!-- TOP BAR -->
            <header class="rmm-portal-header">
                <div class="rmm-header-right">
                    <button type="button" id="rmm-mobile-menu-btn" class="rmm-icon-btn rmm-mobile-only" aria-label="<?php esc_attr_e('منو', 'fondogh-online-menu'); ?>">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>
                    </button>

                    <div class="rmm-brand">
                        <span class="rmm-brand-icon-badge" aria-hidden="true">🍜</span>
                        <div class="rmm-brand-text">
                            <h3><?php echo esc_html($site_name); ?></h3>
                            <span class="rmm-brand-sub-pill"><?php _e('پنل مدیریت', 'fondogh-online-menu'); ?></span>
                        </div>
                    </div>
                </div>

                <div class="rmm-header-left">
                    <?php if (!empty($branches)) : ?>
                        <div class="rmm-branch-select-wrap" title="<?php esc_attr_e('انتخاب شعبه فعال', 'fondogh-online-menu'); ?>">
                            <span class="branch-icon">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
                            </span>
                            <select id="rmm-portal-branch-select" aria-label="<?php esc_attr_e('انتخاب شعبه', 'fondogh-online-menu'); ?>">
                                <?php foreach ($branches as $branch) : ?>
                                    <option value="<?php echo esc_attr($branch->term_id); ?>" <?php selected($branch->term_id, $active_branch_id); ?>>
                                        <?php echo esc_html($branch->name); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>

                    <div class="rmm-clock-pill" title="<?php esc_attr_e('ساعت زنده', 'fondogh-online-menu'); ?>">
                        <span class="rmm-live-dot"></span>
                        <span id="rmm-live-clock">--:--:--</span>
                    </div>

                    <button id="rmm-theme-toggle-btn" class="rmm-icon-btn rmm-theme-btn rmm-desktop-only" title="<?php _e('تغییر تم (روشن / تیره)', 'fondogh-online-menu'); ?>" aria-label="Toggle Theme" type="button">
                        <svg class="theme-icon sun" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line></svg>
                        <svg class="theme-icon moon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>
                    </button>

                    <button id="rmm-audio-toggle-btn" class="rmm-icon-btn active rmm-desktop-only" title="<?php _e('صدای آلارم سفارشات جدید', 'fondogh-online-menu'); ?>" aria-label="Audio alert" type="button">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
                        <span id="rmm-header-pending-badge" class="rmm-notif-dot" style="display:none;">0</span>
                    </button>

                    <div class="rmm-user-chip rmm-desktop-only">
                        <?php if ($avatar_url) : ?>
                            <img src="<?php echo esc_url($avatar_url); ?>" alt="" class="rmm-user-avatar-img">
                        <?php else : ?>
                            <span class="rmm-user-avatar">👤</span>
                        <?php endif; ?>
                        <span class="rmm-user-name"><?php echo esc_html($user->display_name); ?></span>
                        <a href="<?php echo esc_url(wp_nonce_url(add_query_arg('rmm_action', 'logout', home_url('/' . $slug . '/')), 'rmm_portal_logout')); ?>" class="rmm-btn-logout" title="<?php _e('خروج از حساب', 'fondogh-online-menu'); ?>">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                        </a>
                    </div>
                </div>
            </header>

            <!-- MAIN CONTENT AREA -->
            <main class="rmm-portal-main">

                <?php if ($can_view_catalog) : ?>
                <!-- TAB: MENU & INVENTORY -->
                <section id="tab-menu" class="rmm-tab-content <?php echo ($default_tab === 'menu') ? 'active' : ''; ?>">

                    <!-- PAGE TITLE BAR -->
                    <div class="rmm-page-intro">
                        <div class="rmm-page-intro-badge" aria-hidden="true">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"></path><path d="M7 2v20"></path><path d="M21 15V2v0a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"></path></svg>
                        </div>
                        <div class="rmm-page-intro-text">
                            <h2><?php _e('مدیریت منو و موجودی غذاها', 'fondogh-online-menu'); ?></h2>
                            <p><?php _e('مدیریت کامل منوی رستوران و کنترل موجودی', 'fondogh-online-menu'); ?></p>
                        </div>
                    </div>

                    <!-- KPI STATS CARDS (3-up Desktop, 2x2 Mobile) -->
                    <div class="rmm-stats-grid">
                        <div class="rmm-stat-card rmm-kpi-foods">
                            <div class="rmm-stat-icon stat-amber">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 17h18"></path><path d="M5 17a7 7 0 0 1 14 0"></path><path d="M12 7v3"></path><circle cx="12" cy="5.5" r="1.5"></circle></svg>
                            </div>
                            <div class="rmm-stat-details">
                                <strong id="rmm-stat-total-foods" class="rmm-stat-value">0</strong>
                                <span class="rmm-stat-label"><?php _e('تعداد غذاها', 'fondogh-online-menu'); ?></span>
                            </div>
                            <span class="rmm-stat-trend neutral" id="rmm-stat-stock-summary">
                                <span id="rmm-stat-instock-foods">0</span> <?php _e('موجود', 'fondogh-online-menu'); ?>
                            </span>
                        </div>

                        <div class="rmm-stat-card rmm-kpi-orders">
                            <div class="rmm-stat-icon stat-indigo">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
                            </div>
                            <div class="rmm-stat-details">
                                <strong id="rmm-stat-total-orders" class="rmm-stat-value">0</strong>
                                <span class="rmm-stat-label"><?php _e('تعداد سفارشات امروز', 'fondogh-online-menu'); ?></span>
                            </div>
                            <span class="rmm-stat-trend positive" id="rmm-stat-pending-wrap">
                                <span id="rmm-stat-pending-orders">0</span> <?php _e('در انتظار', 'fondogh-online-menu'); ?>
                            </span>
                        </div>

                        <div class="rmm-stat-card rmm-kpi-sales">
                            <div class="rmm-stat-icon stat-emerald">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="6" rx="8" ry="3"></ellipse><path d="M4 6v6c0 1.66 3.58 3 8 3s8-1.34 8-3V6"></path><path d="M4 12v6c0 1.66 3.58 3 8 3s8-1.34 8-3v-6"></path></svg>
                            </div>
                            <div class="rmm-stat-details">
                                <strong id="rmm-stat-total-sales" class="rmm-stat-value">0</strong>
                                <span class="rmm-stat-label"><?php _e('کل فروش امروز', 'fondogh-online-menu'); ?></span>
                            </div>
                            <span class="rmm-stat-trend positive" id="rmm-stat-sales-currency">تومان</span>
                        </div>

                        <div class="rmm-stat-card rmm-kpi-out rmm-mobile-kpi-card">
                            <div class="rmm-stat-icon stat-rose">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"></line></svg>
                            </div>
                            <div class="rmm-stat-details">
                                <strong id="rmm-stat-outofstock-foods" class="rmm-stat-value">0</strong>
                                <span class="rmm-stat-label"><?php _e('ناموجود شعبه', 'fondogh-online-menu'); ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- CATEGORY CHIPS & SEARCH / ACTIONS TOOLBAR -->
                    <div class="rmm-toolbar-panel">
                        <div class="rmm-category-filter-wrap">
                            <div class="rmm-cat-chips-scroll" id="rmm-category-chips">
                                <button type="button" class="rmm-cat-chip active" data-cat="all">
                                    <span><?php _e('همه غذاها', 'fondogh-online-menu'); ?></span>
                                    <span class="rmm-chip-count" id="rmm-all-count">0</span>
                                </button>
                            </div>
                        </div>

                        <div class="rmm-menu-actions-bar">
                            <div class="rmm-filter-select-wrap">
                                <select id="rmm-category-select-filter" aria-label="<?php esc_attr_e('فیلتر دسته‌بندی', 'fondogh-online-menu'); ?>">
                                    <option value="all"><?php _e('همه دسته‌بندی‌ها', 'fondogh-online-menu'); ?></option>
                                </select>
                            </div>

                            <div class="rmm-search-box-wrap">
                                <span class="rmm-search-icon">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                                </span>
                                <input type="text" id="rmm-menu-search-input" placeholder="<?php _e('جستجو در منو...', 'fondogh-online-menu'); ?>">
                                <button type="button" id="rmm-clear-search-btn" class="rmm-clear-search-btn" style="display:none;" title="<?php _e('پاک کردن جستجو', 'fondogh-online-menu'); ?>">&times;</button>
                            </div>

                            <?php if ($can_manage_category_order) : ?>
                                <button id="rmm-manage-categories-btn" class="rmm-btn-secondary rmm-btn-manage-cats" type="button" data-tab="categories">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"></rect><rect x="14" y="3" width="7" height="7" rx="1"></rect><rect x="3" y="14" width="7" height="7" rx="1"></rect><rect x="14" y="14" width="7" height="7" rx="1"></rect></svg>
                                    <span><?php _e('اولویت‌بندی دسته‌ها', 'fondogh-online-menu'); ?></span>
                                </button>
                            <?php endif; ?>
                            <?php if ($can_manage_categories) : ?>
                                <button id="rmm-manage-food-priority-btn" class="rmm-btn-secondary rmm-btn-manage-cats" type="button" data-tab="food-order">
                                    <span aria-hidden="true">↕</span>
                                    <span><?php _e('اولویت نمایش غذاها', 'fondogh-online-menu'); ?></span>
                                </button>
                            <?php endif; ?>
                            <?php if ($can_manage_menu) : ?>
                                <button id="rmm-add-food-btn" class="rmm-btn-primary rmm-btn-add-food" type="button">
                                    <span class="btn-icon">+</span>
                                    <span><?php _e('افزودن غذا', 'fondogh-online-menu'); ?></span>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- MENU TABLE CARD (Desktop Table + Mobile Cards) -->
                    <div class="rmm-menu-table-wrap">
                        <table class="rmm-table" id="rmm-products-table">
                            <thead>
                                <tr>
                                    <th class="rmm-th-thumb"><?php _e('تصویر', 'fondogh-online-menu'); ?></th>
                                    <th><?php _e('نام غذا', 'fondogh-online-menu'); ?></th>
                                    <th><?php _e('دسته‌بندی', 'fondogh-online-menu'); ?></th>
                                    <th><?php _e('قیمت (تومان)', 'fondogh-online-menu'); ?></th>
                                    <th><?php _e('قیمت ویژه', 'fondogh-online-menu'); ?></th>
                                    <th><?php _e('موجودی', 'fondogh-online-menu'); ?></th>
                                    <th><?php _e('وضعیت', 'fondogh-online-menu'); ?></th>
                                    <th class="rmm-th-actions"><?php _e('عملیات', 'fondogh-online-menu'); ?></th>
                                </tr>
                            </thead>
                            <tbody id="rmm-products-body">
                                <tr><td colspan="8" class="rmm-center"><?php _e('در حال بارگذاری غذاها...', 'fondogh-online-menu'); ?></td></tr>
                            </tbody>
                        </table>

                        <!-- TABLE PAGINATION FOOTER -->
                        <div class="rmm-table-pagination" id="rmm-table-pagination">
                            <div class="rmm-page-size-wrap">
                                <label for="rmm-page-size-select"><?php _e('تعداد در صفحه:', 'fondogh-online-menu'); ?></label>
                                <select id="rmm-page-size-select">
                                    <option value="5">۵</option>
                                    <option value="10" selected>۱۰</option>
                                    <option value="20">۲۰</option>
                                    <option value="50">۵۰</option>
                                    <option value="9999"><?php _e('همه', 'fondogh-online-menu'); ?></option>
                                </select>
                            </div>
                            <div class="rmm-pagination-buttons" id="rmm-pagination-buttons"></div>
                            <div class="rmm-pagination-info" id="rmm-pagination-info"></div>
                        </div>
                    </div>
                </section>
                <?php endif; ?>

                <!-- TAB: LIVE ORDERS (KDS) -->
                <section id="tab-orders" class="rmm-tab-content <?php echo ($default_tab === 'orders') ? 'active' : ''; ?>">
                    <div class="rmm-section-header">
                        <div>
                            <h2><?php _e('سفارشات زنده آشپزخانه (KDS)', 'fondogh-online-menu'); ?></h2>
                            <p><?php _e('سفارشات دریافتی آنلاین و سر میز با آلارم صوتی لحظه‌ای', 'fondogh-online-menu'); ?></p>
                        </div>
                        <div class="rmm-filter-bar">
                            <button type="button" class="rmm-order-filter active" data-filter="all"><?php _e('همه', 'fondogh-online-menu'); ?></button>
                            <button type="button" class="rmm-order-filter" data-filter="processing"><?php _e('در حال آماده‌سازی', 'fondogh-online-menu'); ?></button>
                            <button type="button" class="rmm-order-filter" data-filter="completed"><?php _e('تحویل شده', 'fondogh-online-menu'); ?></button>
                        </div>
                    </div>

                    <div id="rmm-orders-grid" class="rmm-orders-grid">
                        <div class="rmm-loading-state"><?php _e('در حال دریافت آخرین سفارشات...', 'fondogh-online-menu'); ?></div>
                    </div>
                </section>

                <?php if ($can_view_catalog) : ?>
                <!-- TAB: QR CODE GENERATOR -->
                <section id="tab-qrcode" class="rmm-tab-content">
                    <div class="rmm-section-header">
                        <div>
                            <h2><?php _e('تولید و چاپ QR Code اختصاصی میزها', 'fondogh-online-menu'); ?></h2>
                            <p><?php _e('با اسکن این کیوآر کد توسط مشتری، شماره میز خودکار در سفارش و فیش آشپزخانه درج می‌شود.', 'fondogh-online-menu'); ?></p>
                        </div>
                    </div>

                    <div class="rmm-qr-builder-wrap">
                        <div class="rmm-qr-controls">
                            <label for="rmm-qr-table-num"><?php _e('شماره میز را وارد کنید:', 'fondogh-online-menu'); ?></label>
                            <div class="rmm-input-row">
                                <input type="number" id="rmm-qr-table-num" value="1" min="1" max="200">
                                <button type="button" id="rmm-generate-qr-btn" class="rmm-btn-primary"><?php _e('تولید QR کد', 'fondogh-online-menu'); ?></button>
                                <button type="button" id="rmm-print-qr-btn" class="rmm-btn-secondary">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                                    <span><?php _e('چاپ کارت میز', 'fondogh-online-menu'); ?></span>
                                </button>
                            </div>
                        </div>

                        <div id="rmm-qr-preview-area" class="rmm-qr-preview-area"></div>
                    </div>
                </section>

                <!-- TAB: SETTINGS, SHIFT & BRANCHES -->
                <section id="tab-settings" class="rmm-tab-content">
                    <div class="rmm-section-header">
                        <div>
                            <h2><?php _e('شیفت کاری و مدیریت شعب رستوران', 'fondogh-online-menu'); ?></h2>
                            <p><?php _e('باز یا بستن سفارش‌گیری، ویرایش اطلاعات تماس و آدرس شعبه‌ها و معرفی شعبه جدید', 'fondogh-online-menu'); ?></p>
                        </div>
                    </div>

                    <div class="rmm-shift-card">
                        <div class="rmm-shift-row">
                            <div>
                                <h3><?php _e('وضعیت سفارش‌گیری شعبه جاری:', 'fondogh-online-menu'); ?></h3>
                                <p id="rmm-branch-status-desc"><?php _e('اگر سفارش‌گیری را ببندید، مشتریان امکان افزودن به سبد خرید را نخواهند داشت.', 'fondogh-online-menu'); ?></p>
                            </div>
                            <div>
                                <button id="rmm-toggle-branch-btn" class="rmm-btn-status open" type="button">
                                    🟢 <?php _e('شعبه باز است (کلیک برای بستن)', 'fondogh-online-menu'); ?>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="rmm-branch-management-card">
                        <div class="rmm-branch-card-header">
                            <div class="rmm-branch-title-wrap">
                                <span class="rmm-branch-icon-svg">
                                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
                                </span>
                                <div>
                                    <h3><?php _e('اطلاعات شعبه فعال', 'fondogh-online-menu'); ?></h3>
                                    <p id="rmm-active-branch-desc"><?php _e('مشاهده و ویرایش مشخصات شعبه انتخاب شده', 'fondogh-online-menu'); ?></p>
                                </div>
                            </div>
                            <?php if ($can_manage_branches) : ?>
                                <div class="rmm-branch-header-actions">
                                    <button type="button" class="rmm-btn-secondary" id="rmm-edit-current-branch-btn">
                                        <span>✏️</span>
                                        <span><?php _e('ویرایش مشخصات این شعبه', 'fondogh-online-menu'); ?></span>
                                    </button>
                                    <button type="button" class="rmm-btn-primary" id="rmm-create-new-branch-btn">
                                        <span>+</span>
                                        <span><?php _e('معرفی و ثبت شعبه جدید', 'fondogh-online-menu'); ?></span>
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="rmm-branch-details-grid" id="rmm-branch-details-view">
                            <div class="rmm-detail-item">
                                <span class="detail-label"><?php _e('نام شعبه:', 'fondogh-online-menu'); ?></span>
                                <strong class="detail-value" id="rmm-view-branch-name">-</strong>
                            </div>
                            <div class="rmm-detail-item">
                                <span class="detail-label"><?php _e('شماره تماس:', 'fondogh-online-menu'); ?></span>
                                <strong class="detail-value" id="rmm-view-branch-phone">-</strong>
                            </div>
                            <div class="rmm-detail-item">
                                <span class="detail-label"><?php _e('ساعات کاری:', 'fondogh-online-menu'); ?></span>
                                <strong class="detail-value" id="rmm-view-branch-hours">-</strong>
                            </div>
                            <div class="rmm-detail-item rmm-detail-full">
                                <span class="detail-label"><?php _e('آدرس شعبه:', 'fondogh-online-menu'); ?></span>
                                <p class="detail-value" id="rmm-view-branch-address">-</p>
                            </div>
                        </div>
                    </div>
                </section>
                <?php endif; ?>

                <?php if ($can_manage_category_order) : ?>
                <?php if ($can_manage_categories) : ?>
                <!-- TAB: CATEGORY-SCOPED FOOD PRIORITY -->
                <section id="tab-food-order" class="rmm-tab-content">
                    <div class="rmm-section-header">
                        <div>
                            <h2><?php _e('اولویت نمایش غذاها', 'fondogh-online-menu'); ?></h2>
                            <p><?php _e('ترتیب غذاها را برای هر دسته‌بندی به‌صورت مستقل مشخص کنید.', 'fondogh-online-menu'); ?></p>
                        </div>
                        <button type="button" class="rmm-btn-secondary" data-tab="menu"><?php _e('بازگشت به مدیریت غذاها', 'fondogh-online-menu'); ?></button>
                    </div>

                    <div class="rmm-food-priority-toolbar">
                        <div class="rmm-form-group">
                            <label for="rmm-food-priority-category"><?php _e('انتخاب دسته‌بندی', 'fondogh-online-menu'); ?></label>
                            <select id="rmm-food-priority-category">
                                <option value=""><?php _e('در حال بارگذاری دسته‌بندی‌ها...', 'fondogh-online-menu'); ?></option>
                            </select>
                        </div>
                        <button type="button" class="rmm-btn-primary" id="rmm-save-food-priority-btn" disabled>
                            <span aria-hidden="true">✓</span>
                            <span><?php _e('ذخیره اولویت غذاها', 'fondogh-online-menu'); ?></span>
                        </button>
                    </div>

                    <div class="rmm-cat-priority-alert">
                        <span class="rmm-alert-icon">💡</span>
                        <div>
                            <strong><?php _e('راهنمای اولویت‌بندی غذاها:', 'fondogh-online-menu'); ?></strong>
                            <?php _e('با دکمه‌های بالا و پایین، ترتیب غذاهای همین دسته را تنظیم کنید. اگر غذایی در چند دسته باشد، اولویت آن در هر دسته جداگانه ذخیره می‌شود. عدد کمتر یعنی نمایش بالاتر.', 'fondogh-online-menu'); ?>
                        </div>
                    </div>

                    <div class="rmm-food-priority-panel">
                        <div class="rmm-cat-panel-header">
                            <h3><?php _e('فهرست غذاهای دسته', 'fondogh-online-menu'); ?></h3>
                            <span id="rmm-food-priority-count" class="rmm-cat-item-count">۰ غذا</span>
                        </div>
                        <div id="rmm-food-priority-list" class="rmm-food-priority-list">
                            <div class="rmm-loading-state"><?php _e('ابتدا یک دسته‌بندی انتخاب کنید.', 'fondogh-online-menu'); ?></div>
                        </div>
                    </div>
                </section>
                <?php endif; ?>

                <!-- TAB: CATEGORIES MANAGEMENT & ORDERING (Split View on Desktop, Sheet Editor on Mobile) -->
                <section id="tab-categories" class="rmm-tab-content">
                    <div class="rmm-section-header">
                        <div>
                            <h2><?php _e('مدیریت و اولویت‌بندی دسته‌بندی‌ها', 'fondogh-online-menu'); ?></h2>
                            <p><?php _e('تعیین ترتیب نمایش دسته‌بندی‌ها در منوی این شعبه', 'fondogh-online-menu'); ?></p>
                        </div>
                        <div class="rmm-cat-tab-actions">
                            <button type="button" class="rmm-btn-secondary" id="rmm-save-cat-order-btn">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                <span><?php _e('ذخیره ترتیب اولویت‌ها', 'fondogh-online-menu'); ?></span>
                            </button>
                            <?php if ($can_manage_categories) : ?>
                            <button type="button" class="rmm-btn-primary" id="rmm-create-new-cat-btn">
                                <span class="btn-icon">+</span>
                                <span><?php _e('افزودن دسته‌بندی جدید', 'fondogh-online-menu'); ?></span>
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="rmm-cat-priority-alert">
                        <span class="rmm-alert-icon">💡</span>
                        <div>
                            <strong><?php _e('راهنمای اولویت‌بندی منو:', 'fondogh-online-menu'); ?></strong>
                            <?php _e('با دکمه‌های ▲ و ▼ در هر ردیف، ترتیب نمایش دسته‌بندی‌ها را در منوی آنلاین مشتری تنظیم کنید. با کلیک روی «ویرایش» هر دسته، مشخصات آن در پنل کناری (یا فرم پایین در موبایل) باز می‌شود.', 'fondogh-online-menu'); ?>
                        </div>
                    </div>

                    <div class="rmm-categories-workspace">
                        <!-- Categories Ordered List -->
                        <div class="rmm-categories-list-panel">
                            <div class="rmm-cat-panel-header">
                                <h3><?php _e('فهرست دسته‌بندی‌ها', 'fondogh-online-menu'); ?></h3>
                                <span id="rmm-cats-total-pill" class="rmm-cat-item-count">0 <?php _e('دسته', 'fondogh-online-menu'); ?></span>
                            </div>

                            <div id="rmm-category-list-container" class="rmm-category-list-container rmm-category-list-tab">
                                <div class="rmm-loading-state"><?php _e('در حال بارگذاری دسته‌بندی‌ها...', 'fondogh-online-menu'); ?></div>
                            </div>
                        </div>

                        <?php if ($can_manage_categories) { ?>
                        <!-- Inline Category Inspector (Desktop) / Bottom Sheet (Mobile) -->
                        <div id="rmm-category-editor-wrap" class="rmm-categories-editor-wrap">
                            <div class="rmm-categories-editor-panel" role="region" aria-labelledby="rmm-cat-edit-modal-title">
                                <button class="rmm-modal-close-btn rmm-cat-mobile-close-btn" id="rmm-close-cat-edit-modal-btn" type="button" aria-label="<?php esc_attr_e('بستن فرم', 'fondogh-online-menu'); ?>">&times;</button>

                                <div class="rmm-cat-editor-header">
                                    <div class="modal-header-icon">🏷️</div>
                                    <div>
                                        <h3 id="rmm-cat-edit-modal-title" class="rmm-modal-title"><?php _e('تعریف دسته‌بندی جدید', 'fondogh-online-menu'); ?></h3>
                                        <p class="rmm-modal-desc"><?php _e('مشخصات، تصویر شاخص و ترجمه‌های هوشمند دسته', 'fondogh-online-menu'); ?></p>
                                    </div>
                                </div>

                                <form id="rmm-category-form" class="rmm-modal-form">
                                    <input type="hidden" id="rmm-cat-form-id" value="0">
                                    <input type="hidden" id="rmm-cat-form-thumb-id" value="0">

                                    <div class="rmm-form-card">
                                        <div class="rmm-form-group">
                                            <label for="rmm-cat-form-name"><?php _e('نام دسته‌بندی (فارسی / زبان اصلی) *', 'fondogh-online-menu'); ?></label>
                                            <input type="text" id="rmm-cat-form-name" required placeholder="<?php _e('مثلاً: پیتزا و پیش‌غذا', 'fondogh-online-menu'); ?>">
                                        </div>

                                        <div class="rmm-form-group">
                                            <label for="rmm-cat-form-desc"><?php _e('توضیح کوتاه دسته‌بندی (اختیاری)', 'fondogh-online-menu'); ?></label>
                                            <textarea id="rmm-cat-form-desc" rows="2" placeholder="<?php _e('توضیح کوتاه برای نمایش در بالای منو...', 'fondogh-online-menu'); ?>"></textarea>
                                        </div>

                                        <div class="rmm-form-group">
                                            <label for="rmm-cat-form-order"><?php _e('اولویت نمایش در منو (رتبه عددی)', 'fondogh-online-menu'); ?></label>
                                            <input type="number" id="rmm-cat-form-order" min="1" placeholder="<?php _e('مثلاً: ۱ برای اولویت اول و نمایش در بالای منو', 'fondogh-online-menu'); ?>">
                                            <span class="rmm-field-hint"><?php _e('عدد کمتر به معنی اولویت بالاتر و نمایش در ابتدای منوی آنلاین است.', 'fondogh-online-menu'); ?></span>
                                        </div>

                                        <div class="rmm-form-group">
                                            <label><?php _e('تصویر شاخص دسته‌بندی (تبدیل خودکار به WebP)', 'fondogh-online-menu'); ?></label>
                                            <div class="rmm-image-dropzone" id="rmm-cat-image-dropzone">
                                                <input type="file" id="rmm-cat-image-file-input" accept="image/*" style="display:none;">
                                                <div class="dropzone-empty" id="rmm-cat-dropzone-empty">
                                                    <span class="dropzone-icon">🖼️</span>
                                                    <p class="dropzone-text"><strong><?php _e('کلیک کنید', 'fondogh-online-menu'); ?></strong> <?php _e('یا تصویر دسته‌بندی را به اینجا بکشید', 'fondogh-online-menu'); ?></p>
                                                    <span class="dropzone-upload-btn">📷 <?php _e('انتخاب و آپلود تصویر دسته', 'fondogh-online-menu'); ?></span>
                                                    <span class="dropzone-hint"><?php _e('فرمت‌های JPG، PNG یا WebP - با فشرده‌سازی خودکار', 'fondogh-online-menu'); ?></span>
                                                </div>
                                                <div class="dropzone-preview" id="rmm-cat-dropzone-preview" style="display:none;">
                                                    <img src="" id="rmm-cat-preview-img" alt="پیش‌نمایش تصویر دسته">
                                                    <div class="dropzone-preview-actions">
                                                        <button type="button" class="rmm-btn-mini rmm-btn-change-image" id="rmm-cat-change-img-btn">🔄 <?php _e('تغییر تصویر', 'fondogh-online-menu'); ?></button>
                                                        <button type="button" class="dropzone-remove-btn" id="rmm-cat-remove-img-btn" title="<?php _e('حذف تصویر', 'fondogh-online-menu'); ?>">🗑️ <?php _e('حذف تصویر', 'fondogh-online-menu'); ?></button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <?php if (!empty($trans_langs)) : ?>
                                        <div class="rmm-form-card rmm-ai-card">
                                            <div class="rmm-ai-header">
                                                <div>
                                                    <h4 class="rmm-form-card-title rmm-no-margin">✨ <?php _e('ترجمه چندزبانه هوشمند دسته', 'fondogh-online-menu'); ?></h4>
                                                    <p class="rmm-ai-subtitle"><?php _e('با یک کلیک نام و توضیحات دسته‌بندی را به تمام زبان‌ها ترجمه کنید.', 'fondogh-online-menu'); ?></p>
                                                </div>
                                                <button type="button" id="rmm-cat-ai-translate-btn" class="rmm-btn-ai">
                                                    <span class="ai-sparkle">✨</span>
                                                    <span class="ai-btn-text"><?php _e('ترجمه خودکار با هوش مصنوعی', 'fondogh-online-menu'); ?></span>
                                                    <span class="ai-btn-loader" style="display:none;">⏳</span>
                                                </button>
                                            </div>

                                            <div class="rmm-translations-grid rmm-mt-14">
                                                <?php foreach ($trans_langs as $lang_code => $l_data) : ?>
                                                    <div class="rmm-lang-box" data-lang="<?php echo esc_attr($lang_code); ?>">
                                                        <div class="rmm-lang-box-header">
                                                            <span class="rmm-lang-flag"><?php echo esc_html($l_data['flag']); ?></span>
                                                            <strong><?php echo esc_html($l_data['native']); ?> (<?php echo esc_html($l_data['name']); ?>)</strong>
                                                        </div>
                                                        <div class="rmm-form-group rmm-mt-8">
                                                            <input type="text" class="rmm-cat-trans-name" data-lang="<?php echo esc_attr($lang_code); ?>" placeholder="<?php printf(__('نام دسته به %s...', 'fondogh-online-menu'), $l_data['native']); ?>">
                                                        </div>
                                                        <div class="rmm-form-group rmm-mt-6">
                                                            <input type="text" class="rmm-cat-trans-desc" data-lang="<?php echo esc_attr($lang_code); ?>" placeholder="<?php printf(__('توضیح کوتاه به %s...', 'fondogh-online-menu'), $l_data['native']); ?>">
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <div class="rmm-modal-actions rmm-cat-editor-actions">
                                        <button type="button" class="rmm-btn-secondary" id="rmm-cancel-cat-btn"><?php _e('انصراف / جدید', 'fondogh-online-menu'); ?></button>
                                        <button type="submit" class="rmm-btn-primary rmm-btn-save-modal" id="rmm-save-cat-btn">
                                            <span>💾</span>
                                            <span><?php _e('ذخیره دسته‌بندی', 'fondogh-online-menu'); ?></span>
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                        <?php } ?>
                    </div>
                </section>
                <?php endif; ?>

            </main>
        </div>

        <!-- MOBILE BOTTOM NAVIGATION BAR -->
        <nav class="rmm-portal-nav<?php echo ($default_tab === 'menu') ? ' is-menu-active' : ''; ?>" id="rmm-portal-nav" dir="rtl" aria-label="<?php esc_attr_e('ناوبری موبایل', 'fondogh-online-menu'); ?>">
            <div class="rmm-nav-capsule" id="rmm-nav-capsule">
                <span class="nav-sliding-pill" id="rmm-nav-sliding-pill" aria-hidden="true"></span>
                <button type="button" class="rmm-tab-btn <?php echo ($default_tab === 'orders') ? 'active' : ''; ?>" data-tab="orders">
                    <span class="tab-icon-wrap">
                        <svg class="rmm-nav-svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
                        <span id="rmm-mobile-pending-badge" class="rmm-counter-pill" style="display:none;">0</span>
                    </span>
                    <span class="tab-label-text"><?php _e('سفارش‌ها', 'fondogh-online-menu'); ?></span>
                </button>
                <?php if ($can_view_catalog) : ?>
                    <button type="button" class="rmm-tab-btn <?php echo ($default_tab === 'qrcode') ? 'active' : ''; ?>" data-tab="qrcode">
                        <span class="tab-icon-wrap">
                            <svg class="rmm-nav-svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"></rect><rect x="14" y="3" width="7" height="7" rx="1"></rect><rect x="3" y="14" width="7" height="7" rx="1"></rect><path d="M14 14h3v3h-3z"></path><path d="M20 14v7h-6"></path></svg>
                        </span>
                        <span class="tab-label-text"><?php _e('میزها', 'fondogh-online-menu'); ?></span>
                    </button>
                    <?php if ($can_manage_category_order) : ?>
                        <button type="button" class="rmm-tab-btn" id="rmm-mobile-cats-btn" data-tab="categories" aria-label="<?php esc_attr_e('دسته‌ها', 'fondogh-online-menu'); ?>">
                            <span class="tab-icon-wrap">
                                <svg class="rmm-nav-svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"></rect><rect x="14" y="3" width="7" height="7" rx="1.5"></rect><rect x="3" y="14" width="7" height="7" rx="1.5"></rect><rect x="14" y="14" width="7" height="7" rx="1.5"></rect></svg>
                            </span>
                            <span class="tab-label-text"><?php _e('دسته‌ها', 'fondogh-online-menu'); ?></span>
                        </button>
                    <?php endif; ?>
                    <button type="button" class="rmm-tab-btn <?php echo ($default_tab === 'settings') ? 'active' : ''; ?>" data-tab="settings">
                        <span class="tab-icon-wrap">
                            <svg class="rmm-nav-svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
                        </span>
                        <span class="tab-label-text"><?php _e('تنظیمات', 'fondogh-online-menu'); ?></span>
                    </button>
                <?php endif; ?>
            </div>
            <?php if ($can_view_catalog) : ?>
                <button type="button" class="rmm-tab-btn rmm-nav-fab-btn <?php echo ($default_tab === 'menu') ? 'active' : ''; ?>" data-tab="menu" aria-label="<?php esc_attr_e('منو', 'fondogh-online-menu'); ?>">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"></path><path d="M7 2v20"></path><path d="M21 15V2v0a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"></path></svg>
                </button>
            <?php endif; ?>
        </nav>
    </div>

    <!-- MODAL: ADD / EDIT FOOD ITEM -->
    <div id="rmm-food-edit-modal" class="rmm-modal-backdrop" style="display:none;">
        <div class="rmm-modal-box">
            <button class="rmm-modal-close-btn" id="rmm-close-food-modal-btn" type="button" aria-label="Close modal">&times;</button>
            <div class="rmm-modal-header">
                <div class="modal-header-icon">🍽️</div>
                <div>
                    <h3 id="rmm-food-modal-title" class="rmm-modal-title">
                        <?php _e('افزودن غذای جدید به منو', 'fondogh-online-menu'); ?>
                    </h3>
                    <p class="rmm-modal-desc"><?php _e('مشخصات، قیمت، دسته‌بندی و ترجمه غذا را مشخص کنید.', 'fondogh-online-menu'); ?></p>
                </div>
            </div>

            <form id="rmm-food-form" class="rmm-modal-form">
                <input type="hidden" id="rmm-food-form-id" value="0">

                <!-- Section 1: Basic Information -->
                <div class="rmm-form-card">
                    <h4 class="rmm-form-card-title">📝 <?php _e('مشخصات پایه غذا', 'fondogh-online-menu'); ?></h4>
                    <div class="rmm-form-group">
                        <label for="rmm-food-form-name"><?php _e('نام غذا (فارسی / زبان اصلی) *', 'fondogh-online-menu'); ?></label>
                        <input type="text" id="rmm-food-form-name" required placeholder="<?php _e('مثلاً: چلوکباب کوبیده نگین‌دار', 'fondogh-online-menu'); ?>">
                    </div>

                    <div class="rmm-grid-2">
                        <div class="rmm-form-group">
                            <label for="rmm-food-form-category"><?php _e('دسته‌بندی غذا', 'fondogh-online-menu'); ?></label>
                            <select id="rmm-food-form-category">
                                <option value="0"><?php _e('-- بدون دسته‌بندی --', 'fondogh-online-menu'); ?></option>
                            </select>
                        </div>
                        <div class="rmm-form-group">
                            <label for="rmm-food-form-badge"><?php _e('نشان ویژه غذا', 'fondogh-online-menu'); ?></label>
                            <select id="rmm-food-form-badge">
                                <option value="none"><?php _e('بدون نشان', 'fondogh-online-menu'); ?></option>
                                <option value="chef">⭐ <?php _e('پیشنهاد سرآشپز', 'fondogh-online-menu'); ?></option>
                                <option value="spicy">🌶️ <?php _e('تند و اسپایسی', 'fondogh-online-menu'); ?></option>
                                <option value="vegan">🌱 <?php _e('گیاهی', 'fondogh-online-menu'); ?></option>
                                <option value="popular">🔥 <?php _e('پرفروش', 'fondogh-online-menu'); ?></option>
                                <option value="new">✨ <?php _e('غذای جدید', 'fondogh-online-menu'); ?></option>
                                <option value="custom">🎨 <?php _e('نشان دلخواه و سفارشی', 'fondogh-online-menu'); ?></option>
                            </select>
                        </div>
                    </div>

                    <!-- Badge Extra Settings (Theme-aware) -->
                    <div id="rmm-badge-extra-settings" class="rmm-badge-extra-box" style="display:none;">
                        <span class="rmm-badge-extra-title">
                            🏷️ <?php _e('ویرایش عنوان، آیکون یا تصویر نشان ویژه غذا:', 'fondogh-online-menu'); ?>
                        </span>
                        <div class="rmm-grid-3">
                            <div class="rmm-form-group">
                                <label for="rmm-food-form-badge-text"><?php _e('عنوان دلخواه نشان:', 'fondogh-online-menu'); ?></label>
                                <input type="text" id="rmm-food-form-badge-text" placeholder="<?php esc_attr_e('مثلاً: ویژه روز، پرطرفدار...', 'fondogh-online-menu'); ?>">
                            </div>
                            <div class="rmm-form-group">
                                <label for="rmm-food-form-badge-icon"><?php _e('آیکون یا ایموجی نشان:', 'fondogh-online-menu'); ?></label>
                                <input type="text" id="rmm-food-form-badge-icon" placeholder="<?php esc_attr_e('مثلاً: 👑، 💎، 🌶️', 'fondogh-online-menu'); ?>">
                            </div>
                            <div class="rmm-form-group">
                                <label for="rmm-food-form-badge-image"><?php _e('تصویر یا لوگوی نشان:', 'fondogh-online-menu'); ?></label>
                                <div class="rmm-badge-upload-row">
                                    <input type="text" id="rmm-food-form-badge-image" placeholder="<?php esc_attr_e('آدرس یا آپلود عکس', 'fondogh-online-menu'); ?>">
                                    <button type="button" id="rmm-badge-upload-btn" class="rmm-btn-secondary rmm-btn-compact">📷 <?php _e('آپلود', 'fondogh-online-menu'); ?></button>
                                    <input type="file" id="rmm-badge-file-input" accept="image/*" style="display:none;">
                                </div>
                                <div id="rmm-badge-img-preview" class="rmm-badge-img-preview" style="display:none;">
                                    <img id="rmm-badge-img-tag" src="" alt="">
                                    <button type="button" id="rmm-badge-img-remove" class="rmm-badge-img-remove" title="<?php esc_attr_e('حذف تصویر', 'fondogh-online-menu'); ?>">&times;</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section 2: Food Image & Gallery Album -->
                <div class="rmm-form-card">
                    <h4 class="rmm-form-card-title">📸 <?php _e('تصویر اصلی و آلبوم تصاویر غذا', 'fondogh-online-menu'); ?></h4>
                    <div class="rmm-image-upload-section">
                        <div class="rmm-main-image-block">
                            <label class="rmm-upload-label"><?php _e('تصویر اصلی شاخص غذا:', 'fondogh-online-menu'); ?></label>
                            <input type="file" id="rmm-main-image-file" accept="image/*" style="display:none;">
                            <input type="hidden" id="rmm-food-form-image-id" value="0">

                            <div class="rmm-image-drop-area" id="rmm-main-image-drop">
                                <div class="rmm-empty-upload-prompt" id="rmm-main-upload-prompt">
                                    <span class="upload-icon">📷</span>
                                    <span class="upload-text"><?php _e('برای انتخاب تصویر اصلی کلیک کنید یا عکس را بکشید اینجا', 'fondogh-online-menu'); ?></span>
                                    <span class="upload-subtext"><?php _e('فرمت‌های مجاز: JPG, PNG, WEBP (حداکثر ۵ مگابایت)', 'fondogh-online-menu'); ?></span>
                                </div>
                                <div class="rmm-main-preview-wrap" id="rmm-main-preview-wrap" style="display:none;">
                                    <img id="rmm-main-image-preview" src="" alt="پیش‌نمایش تصویر اصلی">
                                    <div class="rmm-preview-overlay-actions">
                                        <button type="button" class="rmm-btn-mini rmm-btn-change-image" id="rmm-btn-change-main-img">🔄 <?php _e('تغییر عکس', 'fondogh-online-menu'); ?></button>
                                        <button type="button" class="rmm-btn-mini rmm-btn-remove-image" id="rmm-btn-remove-main-img">🗑️ <?php _e('حذف عکس', 'fondogh-online-menu'); ?></button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="rmm-gallery-image-block">
                            <div class="rmm-gallery-header-row">
                                <div>
                                    <label class="rmm-upload-label"><?php _e('آلبوم تصاویر بیشتر (اسلایدر در پاپ‌آپ محصول):', 'fondogh-online-menu'); ?></label>
                                    <span class="rmm-gallery-sublabel"><?php _e('می‌توانید چند عکس با دیزاین‌های مختلف یا زاویه‌های دیگر اضافه کنید', 'fondogh-online-menu'); ?></span>
                                </div>
                                <button type="button" class="rmm-btn-mini rmm-btn-add-gallery" id="rmm-btn-add-gallery">
                                    <span>+</span> <?php _e('افزودن عکس به آلبوم', 'fondogh-online-menu'); ?>
                                </button>
                                <input type="file" id="rmm-gallery-image-file" accept="image/*" multiple style="display:none;">
                            </div>

                            <div class="rmm-gallery-grid-strip" id="rmm-gallery-grid-strip">
                                <div class="rmm-gallery-empty-hint" id="rmm-gallery-empty-hint">
                                    <?php _e('عکسی در آلبوم ثبت نشده است. این تصاویر در پاپ‌آپ به عنوان اسلایدر نمایش داده می‌شوند.', 'fondogh-online-menu'); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section 3: Pricing -->
                <div class="rmm-form-card">
                    <h4 class="rmm-form-card-title">💰 <?php _e('قیمت‌گذاری و تخفیف', 'fondogh-online-menu'); ?></h4>
                    <div class="rmm-grid-2">
                        <div class="rmm-form-group">
                            <label for="rmm-food-form-price"><?php _e('قیمت عادی (تومان) *', 'fondogh-online-menu'); ?></label>
                            <input type="text" inputmode="numeric" id="rmm-food-form-price" class="rmm-thousand-sep" required placeholder="0">
                        </div>
                        <div class="rmm-form-group">
                            <label for="rmm-food-form-sale-price"><?php _e('قیمت تخفیف‌دار / فروش ویژه (تومان)', 'fondogh-online-menu'); ?></label>
                            <input type="text" inputmode="numeric" id="rmm-food-form-sale-price" class="rmm-thousand-sep" placeholder="<?php _e('اختیاری', 'fondogh-online-menu'); ?>">
                        </div>
                    </div>
                </div>

                <!-- Section 4: Nutritional & Ingredients -->
                <div class="rmm-form-card">
                    <h4 class="rmm-form-card-title">🥗 <?php _e('اطلاعات تکمیلی و مواد تشکیل‌دهنده', 'fondogh-online-menu'); ?></h4>
                    <div class="rmm-grid-2">
                        <div class="rmm-form-group">
                            <label for="rmm-food-form-calories"><?php _e('ارزش غذایی و کالری', 'fondogh-online-menu'); ?></label>
                            <input type="text" id="rmm-food-form-calories" placeholder="<?php _e('مثلاً: 520 Kcal', 'fondogh-online-menu'); ?>">
                        </div>
                        <div class="rmm-form-group">
                            <label for="rmm-food-form-prep-time"><?php _e('زمان آماده‌سازی (دقیقه)', 'fondogh-online-menu'); ?></label>
                            <input type="number" id="rmm-food-form-prep-time" placeholder="<?php _e('مثلاً: 25', 'fondogh-online-menu'); ?>">
                        </div>
                    </div>

                    <div class="rmm-form-group">
                        <label for="rmm-food-form-desc"><?php _e('توضیحات کوتاه و معرفی غذا (Description)', 'fondogh-online-menu'); ?></label>
                        <textarea id="rmm-food-form-desc" rows="2" placeholder="<?php _e('توضیحات جذاب درباره طعم، بافت و نحوه طبخ این غذا...', 'fondogh-online-menu'); ?>"></textarea>
                    </div>

                    <div class="rmm-form-group">
                        <label for="rmm-food-form-ingredients"><?php _e('مواد تشکیل‌دهنده و ترکیبات (Ingredients)', 'fondogh-online-menu'); ?></label>
                        <textarea id="rmm-food-form-ingredients" rows="2" placeholder="<?php _e('گوشت چرخ‌کرده، زعفران، پیاز، کره محلی...', 'fondogh-online-menu'); ?>"></textarea>
                    </div>
                </div>

                <!-- Section 5: Multilingual & AI Auto-Translate -->
                <?php if (!empty($trans_langs)) : ?>
                    <div class="rmm-form-card rmm-ai-card">
                        <div class="rmm-ai-card-header">
                            <div>
                                <strong class="rmm-ai-title">
                                    <span>🌐</span> <?php _e('ترجمه و زبان‌های فعال منو', 'fondogh-online-menu'); ?>
                                </strong>
                                <span class="rmm-ai-subtitle"><?php _e('تکمیل خودکار نام، توضیحات و ترکیبات با هوش مصنوعی', 'fondogh-online-menu'); ?></span>
                            </div>
                            <button type="button" id="rmm-ai-translate-btn" class="rmm-ai-trigger-btn">
                                <span id="rmm-ai-spin-icon">✨</span>
                                <span id="rmm-ai-btn-text"><?php _e('ترجمه خودکار هوشمند', 'fondogh-online-menu'); ?></span>
                            </button>
                        </div>

                        <div class="rmm-trans-rows-list">
                            <?php foreach ($trans_langs as $tcode => $tdata) : ?>
                                <div class="rmm-lang-trans-row" data-lang="<?php echo esc_attr($tcode); ?>">
                                    <div class="rmm-trans-lang-label">
                                        <span class="flag"><?php echo esc_html($tdata['flag']); ?></span>
                                        <span class="native"><?php echo esc_html($tdata['native']); ?></span>
                                        <span class="name">(<?php echo esc_html($tdata['name']); ?>)</span>
                                    </div>
                                    <div class="rmm-grid-3">
                                        <div>
                                            <input type="text" class="rmm-trans-name-input" data-lang="<?php echo esc_attr($tcode); ?>" placeholder="<?php printf(__('نام به %s', 'fondogh-online-menu'), $tdata['native']); ?>">
                                        </div>
                                        <div>
                                            <input type="text" class="rmm-trans-desc-input" data-lang="<?php echo esc_attr($tcode); ?>" placeholder="<?php printf(__('توضیح به %s', 'fondogh-online-menu'), $tdata['native']); ?>">
                                        </div>
                                        <div>
                                            <input type="text" class="rmm-trans-ingredients-input" data-lang="<?php echo esc_attr($tcode); ?>" placeholder="<?php printf(__('ترکیبات به %s', 'fondogh-online-menu'), $tdata['native']); ?>">
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Section 6: Branch Availability -->
                <?php if (!empty($branches)) : ?>
                    <div class="rmm-form-card">
                        <h4 class="rmm-form-card-title">🏢 <?php _e('انتخاب شعب عرضه این غذا', 'fondogh-online-menu'); ?></h4>
                        <div class="rmm-branches-check-grid">
                            <?php foreach ($branches as $b) : ?>
                                <label class="rmm-branch-pill-checkbox">
                                    <input type="checkbox" name="rmm_food_branches[]" value="<?php echo esc_attr($b->term_id); ?>" class="rmm-branch-checkbox" checked>
                                    <span class="branch-pill-name"><?php echo esc_html($b->name); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Modal Actions -->
                <div class="rmm-modal-actions">
                    <button type="button" class="rmm-btn-secondary" id="rmm-cancel-food-btn"><?php _e('انصراف', 'fondogh-online-menu'); ?></button>
                    <button type="submit" class="rmm-btn-primary rmm-btn-save-modal" id="rmm-save-food-btn">
                        <span>💾</span>
                        <span><?php _e('ذخیره غذا در منو', 'fondogh-online-menu'); ?></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: QUICK INLINE PRICE EDIT -->
    <div id="rmm-quick-price-modal" class="rmm-modal-backdrop" style="display:none;">
        <div class="rmm-modal-box rmm-modal-box-xs">
            <button class="rmm-modal-close-btn" id="rmm-close-quick-price-btn" type="button" aria-label="Close modal">&times;</button>
            <div class="rmm-modal-header">
                <div class="modal-header-icon">💰</div>
                <div>
                    <h3 id="rmm-quick-price-title" class="rmm-modal-title"><?php _e('ویرایش سریع قیمت', 'fondogh-online-menu'); ?></h3>
                    <p id="rmm-quick-price-food-name" class="rmm-modal-desc">-</p>
                </div>
            </div>
            <form id="rmm-quick-price-form" class="rmm-modal-form">
                <input type="hidden" id="rmm-qp-product-id" value="0">
                <div class="rmm-form-card">
                    <div class="rmm-form-group">
                        <label for="rmm-qp-regular"><?php _e('قیمت عادی (تومان) *', 'fondogh-online-menu'); ?></label>
                        <input type="text" inputmode="numeric" id="rmm-qp-regular" class="rmm-thousand-sep" required placeholder="0">
                    </div>
                    <div class="rmm-form-group">
                        <label for="rmm-qp-sale"><?php _e('قیمت ویژه / تخفیف‌دار (تومان)', 'fondogh-online-menu'); ?></label>
                        <input type="text" inputmode="numeric" id="rmm-qp-sale" class="rmm-thousand-sep" placeholder="<?php esc_attr_e('اختیاری (خالی = بدون تخفیف)', 'fondogh-online-menu'); ?>">
                    </div>
                </div>
                <div class="rmm-modal-actions">
                    <button type="button" class="rmm-btn-secondary" id="rmm-cancel-quick-price-btn"><?php _e('انصراف', 'fondogh-online-menu'); ?></button>
                    <button type="submit" class="rmm-btn-primary rmm-btn-save-modal" id="rmm-save-quick-price-btn">
                        <span>💾</span>
                        <span><?php _e('ثبت قیمت در شعبه', 'fondogh-online-menu'); ?></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: ADD / EDIT BRANCH -->
    <div id="rmm-branch-modal" class="rmm-modal-backdrop" style="display:none;">
        <div class="rmm-modal-box rmm-modal-box-sm">
            <button class="rmm-modal-close-btn" id="rmm-close-branch-modal-btn" type="button" aria-label="Close modal">&times;</button>
            <div class="rmm-modal-header">
                <div class="modal-header-icon">🏪</div>
                <div>
                    <h3 id="rmm-branch-modal-title" class="rmm-modal-title"><?php _e('مشخصات شعبه رستوران', 'fondogh-online-menu'); ?></h3>
                    <p class="rmm-modal-desc"><?php _e('اطلاعات تماس، آدرس و حالت کاری شعبه', 'fondogh-online-menu'); ?></p>
                </div>
            </div>

            <form id="rmm-branch-form" class="rmm-modal-form">
                <input type="hidden" id="rmm-branch-form-id" value="0">

                <div class="rmm-form-card">
                    <div class="rmm-form-group">
                        <label for="rmm-branch-form-name"><?php _e('نام شعبه *', 'fondogh-online-menu'); ?></label>
                        <input type="text" id="rmm-branch-form-name" required placeholder="<?php _e('مثلاً: شعبه مرکزی تجریش', 'fondogh-online-menu'); ?>">
                    </div>

                    <div class="rmm-grid-2">
                        <div class="rmm-form-group">
                            <label for="rmm-branch-form-phone"><?php _e('شماره تماس شعبه', 'fondogh-online-menu'); ?></label>
                            <input type="text" id="rmm-branch-form-phone" placeholder="02188888888">
                        </div>
                        <div class="rmm-form-group">
                            <label for="rmm-branch-form-hours"><?php _e('ساعات کاری شعبه', 'fondogh-online-menu'); ?></label>
                            <textarea id="rmm-branch-form-hours" rows="3" placeholder="۱۲:۰۰ الی ۲۴:۰۰"></textarea>
                        </div>
                    </div>

                    <div class="rmm-form-group">
                        <label for="rmm-branch-form-address"><?php _e('آدرس پستی دقیق شعبه', 'fondogh-online-menu'); ?></label>
                        <textarea id="rmm-branch-form-address" rows="2" placeholder="<?php _e('تهران، تجریش، خیابان...', 'fondogh-online-menu'); ?>"></textarea>
                    </div>

                    <div class="rmm-form-group">
                        <label for="rmm-branch-form-branch-style"><?php _e('سبک فعالیت شعبه', 'fondogh-online-menu'); ?></label>
                        <textarea id="rmm-branch-form-branch-style" rows="3" placeholder="<?php esc_attr_e('مثلاً: رستوران سنتی، کافه، فست‌فود و...', 'fondogh-online-menu'); ?>"></textarea>
                    </div>

                    <div class="rmm-form-group">
                        <label for="rmm-branch-form-short-description"><?php _e('توضیحات کوتاه شعبه', 'fondogh-online-menu'); ?></label>
                        <textarea id="rmm-branch-form-short-description" rows="3"></textarea>
                    </div>

                    <div class="rmm-form-group">
                        <label for="rmm-branch-form-page"><?php _e('برگه اختصاصی شعبه (طراحی با Elementor)', 'fondogh-online-menu'); ?></label>
                        <select id="rmm-branch-form-page">
                            <option value="0"><?php _e('بدون برگه اختصاصی؛ استفاده از لینک پیش‌فرض شعبه', 'fondogh-online-menu'); ?></option>
                            <?php foreach ($branch_pages as $branch_page) : ?>
                                <option value="<?php echo absint($branch_page->ID); ?>" data-url="<?php echo esc_url(get_permalink($branch_page->ID)); ?>"><?php echo esc_html($branch_page->post_title); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="rmm-branch-page-link-row">
                            <a id="rmm-branch-page-link" href="#" target="_blank" rel="noopener" style="display:none;"><?php _e('مشاهده صفحه اختصاصی شعبه', 'fondogh-online-menu'); ?></a>
                            <button type="button" class="rmm-btn-secondary" id="rmm-branch-copy-page-link" style="display:none;"><?php _e('کپی لینک', 'fondogh-online-menu'); ?></button>
                        </div>
                        <p class="description"><?php _e('ابتدا برگه را از بخش برگه‌های وردپرس بساز و با Elementor طراحی کن، سپس آن را به این شعبه اختصاص بده.', 'fondogh-online-menu'); ?></p>
                    </div>

                    <?php if (!empty($trans_langs)) : ?>
                    <div class="rmm-form-group rmm-branch-translations">
                        <label><?php _e('ترجمه اطلاعات شعبه', 'fondogh-online-menu'); ?></label>
                        <p class="description"><?php _e('محتوای کادرهای اطلاعات شعبه را برای زبان‌های فعال وارد کن یا از ترجمه خودکار کمک بگیر؛ عنوان فیلدها ثابت می‌ماند.', 'fondogh-online-menu'); ?></p>
                        <div class="rmm-branch-translation-fields">
                            <?php foreach ($trans_langs as $lang_code => $lang_data) : ?>
                                <div class="rmm-branch-translation-row" data-lang="<?php echo esc_attr($lang_code); ?>">
                                    <strong><?php echo esc_html($lang_data['native'] ?? $lang_data['name'] ?? $lang_code); ?></strong>
                                    <div class="rmm-form-group">
                                        <label for="rmm-branch-trans-name-<?php echo esc_attr($lang_code); ?>"><?php _e('نام شعبه', 'fondogh-online-menu'); ?></label>
                                        <input type="text" id="rmm-branch-trans-name-<?php echo esc_attr($lang_code); ?>" class="rmm-branch-trans-name" data-field="name">
                                    </div>
                                    <div class="rmm-form-group">
                                        <label for="rmm-branch-trans-address-<?php echo esc_attr($lang_code); ?>"><?php _e('آدرس شعبه', 'fondogh-online-menu'); ?></label>
                                        <textarea id="rmm-branch-trans-address-<?php echo esc_attr($lang_code); ?>" class="rmm-branch-trans-address" data-field="address" rows="2"></textarea>
                                    </div>
                                    <div class="rmm-form-group">
                                        <label for="rmm-branch-trans-hours-<?php echo esc_attr($lang_code); ?>"><?php _e('ساعات کاری', 'fondogh-online-menu'); ?></label>
                                        <textarea id="rmm-branch-trans-hours-<?php echo esc_attr($lang_code); ?>" class="rmm-branch-trans-hours" data-field="hours" rows="3"></textarea>
                                    </div>
                                    <div class="rmm-form-group">
                                        <label for="rmm-branch-trans-branch_style-<?php echo esc_attr($lang_code); ?>"><?php _e('سبک فعالیت شعبه', 'fondogh-online-menu'); ?></label>
                                        <textarea id="rmm-branch-trans-branch_style-<?php echo esc_attr($lang_code); ?>" class="rmm-branch-trans-branch_style" data-field="branch_style" rows="3"></textarea>
                                    </div>
                                    <div class="rmm-form-group">
                                        <label for="rmm-branch-trans-short_description-<?php echo esc_attr($lang_code); ?>"><?php _e('توضیحات کوتاه شعبه', 'fondogh-online-menu'); ?></label>
                                        <textarea id="rmm-branch-trans-short_description-<?php echo esc_attr($lang_code); ?>" class="rmm-branch-trans-short_description" data-field="short_description" rows="3"></textarea>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <button type="button" class="rmm-btn-secondary" id="rmm-branch-ai-translate-btn"><?php _e('ترجمه خودکار اطلاعات فارسی', 'fondogh-online-menu'); ?></button>
                    </div>
                    <?php endif; ?>

                    <div class="rmm-form-group">
                        <label for="rmm-branch-form-mode"><?php _e('حالت کاری منوی این شعبه', 'fondogh-online-menu'); ?></label>
                        <select id="rmm-branch-form-mode">
                            <option value="global"><?php _e('پیروی از تنظیمات سراسری افزونه', 'fondogh-online-menu'); ?></option>
                            <option value="online_delivery"><?php _e('سفارش آنلاین و بیرون‌بر', 'fondogh-online-menu'); ?></option>
                            <option value="dine_in"><?php _e('سفارش سر میز با QR Code', 'fondogh-online-menu'); ?></option>
                            <option value="counter_pickup"><?php _e('سفارش حضوری با پرداخت آنلاین و دریافت از کانتر', 'fondogh-online-menu'); ?></option>
                            <option value="view_only"><?php _e('کاتالوگ و فقط مشاهده منو (بدون سفارش)', 'fondogh-online-menu'); ?></option>
                        </select>
                    </div>

                    <div class="rmm-form-row rmm-mt-10">
                        <label class="rmm-checkbox-label">
                            <input type="checkbox" id="rmm-branch-form-open" value="1" checked>
                            <span><?php _e('شعبه فعال و آماده دریافت سفارش است', 'fondogh-online-menu'); ?></span>
                        </label>
                    </div>
                </div>

                <div class="rmm-modal-actions">
                    <button type="button" class="rmm-btn-secondary" id="rmm-cancel-branch-btn"><?php _e('انصراف', 'fondogh-online-menu'); ?></button>
                    <button type="submit" class="rmm-btn-primary rmm-btn-save-modal" id="rmm-save-branch-btn">
                        <span>💾</span>
                        <span><?php _e('ذخیره اطلاعات شعبه', 'fondogh-online-menu'); ?></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Hidden Iframe for Direct 80mm Receipt Printing -->
    <iframe id="rmm-receipt-print-frame" class="rmm-receipt-print-frame" title="<?php esc_attr_e('پنجره چاپ رسید', 'fondogh-online-menu'); ?>"></iframe>

    <?php
    $branches_list = [];
    if (!empty($branches)) {
        foreach ($branches as $b) {
            $is_open = get_term_meta($b->term_id, '_rmm_is_open', true) !== '0';
            $branches_list[] = [
                'id'           => $b->term_id,
                'name'         => html_entity_decode($b->name, ENT_QUOTES, 'UTF-8'),
                'slug'         => $b->slug,
                'phone'        => get_term_meta($b->term_id, '_rmm_phone', true) ?: '',
                'address'      => get_term_meta($b->term_id, '_rmm_address', true) ?: '',
                'hours'        => get_term_meta($b->term_id, '_rmm_hours', true) ?: '',
                'branch_style' => get_term_meta($b->term_id, '_rmm_branch_style', true) ?: '',
                'short_description' => get_term_meta($b->term_id, '_rmm_short_description', true) ?: '',
                'mode'         => get_term_meta($b->term_id, '_rmm_mode', true) ?: 'global',
                'is_open'      => $is_open,
                'min_order'    => floatval(get_term_meta($b->term_id, '_rmm_min_order', true) ?: 0),
                'tables_count' => absint(get_term_meta($b->term_id, '_rmm_tables_count', true) ?: 10),
                'translations' => get_term_meta($b->term_id, '_rmm_translations', true) ?: [],
                'page_id'      => absint(get_term_meta($b->term_id, '_rmm_branch_page_id', true)),
                'page_url'     => \RMM\Branches\BranchContext::get_branch_page_url($b->term_id),
            ];
        }
    }
    ?>
    <!-- Config for SPA -->
    <script>
        window.rmmPortalConfig = {
            rest_url: '<?php echo esc_url_raw(rest_url('rmm/v1/portal/')); ?>',
            nonce: '<?php echo wp_create_nonce('wp_rest'); ?>',
            active_branch_id: <?php echo absint($active_branch_id); ?>,
            can_view_catalog: <?php echo $can_view_catalog ? 'true' : 'false'; ?>,
            can_manage_menu: <?php echo $can_manage_menu ? 'true' : 'false'; ?>,
            can_manage_categories: <?php echo $can_manage_categories ? 'true' : 'false'; ?>,
            can_manage_category_order: <?php echo $can_manage_category_order ? 'true' : 'false'; ?>,
            default_tab: '<?php echo esc_js($default_tab); ?>',
            enable_sound: <?php echo (\RMM\Core\Settings::get('enable_sound_alert', 'yes') === 'yes') ? 'true' : 'false'; ?>,
            receipt_template_url: '<?php echo esc_url(RMM_PLUGIN_URL . 'includes/FrontendDashboard/Views/thermal-receipt.php'); ?>',
            trans_langs: <?php echo wp_json_encode(array_keys($trans_langs)); ?>,
            branches: <?php echo wp_json_encode($branches_list); ?>
        };
    </script>
    <script src="<?php echo esc_url(RMM_PLUGIN_URL . 'assets/js/portal-pwa.js?v=' . RMM_VERSION); ?>"></script>
<?php endif; ?>

</body>
</html>
