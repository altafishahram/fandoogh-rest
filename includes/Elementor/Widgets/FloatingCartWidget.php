<?php
namespace RMM\Elementor\Widgets;

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('\Elementor\Widget_Base')) {
    return;
}

class FloatingCartWidget extends \Elementor\Widget_Base {

    public function get_name() {
        return 'rmm_floating_cart';
    }

    public function get_title() {
        return __('سبد خرید شناور منو (Floating Mini Cart)', 'fondogh-online-menu');
    }

    public function get_icon() {
        return 'eicon-cart';
    }

    public function get_categories() {
        return ['tastymenu-category'];
    }

    public function get_script_depends() {
        return ['rmm-frontend-menu'];
    }

    public function get_style_depends() {
        return ['rmm-frontend-menu'];
    }

    protected function register_controls() {
        $this->start_controls_section(
            'section_content',
            [
                'label' => __('تنظیمات سبد خرید شناور', 'fondogh-online-menu'),
            ]
        );

        $this->add_control(
            'cart_btn_text',
            [
                'label'   => __('متن دکمه تکمیل سفارش', 'fondogh-online-menu'),
                'type'    => \Elementor\Controls_Manager::TEXT,
                'default' => __('مشاهده سفارش و تسویه‌حساب', 'fondogh-online-menu'),
            ]
        );

        $this->add_control(
            'show_cart_arrow',
            [
                'label' => __('نمایش آیکون انتهای نوار', 'fondogh-online-menu'),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => 'yes',
                'return_value' => 'yes',
            ]
        );

        $this->add_control(
            'cart_arrow_icon',
            [
                'label' => __('آیکون انتهای نوار سبد', 'fondogh-online-menu'),
                'type' => \Elementor\Controls_Manager::ICONS,
                'default' => ['value' => 'fas fa-arrow-right', 'library' => 'fa-solid'],
                'condition' => ['show_cart_arrow' => 'yes'],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE TAB ==================== //

        $this->start_controls_section(
            'section_style_cart_btn',
            [
                'label' => __('استایل دکمه سبد خرید شناور', 'fondogh-online-menu'),
                'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'cart_bar_bg',
            [
                'label'     => __('رنگ پس‌زمینه نوار سبد (روز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-floating-cart-btn' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_cart_bar_bg',
            [
                'label'     => __('رنگ پس‌زمینه نوار سبد (شب)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-floating-cart-btn, body.dark-theme {{WRAPPER}} .rmm-floating-cart-btn' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_responsive_control(
            'cart_max_width',
            [
                'label'      => __('حداکثر عرض نوار سبد', 'fondogh-online-menu'),
                'type'       => \Elementor\Controls_Manager::SLIDER,
                'size_units' => ['px', '%', 'vw'],
                'range'      => [
                    'px' => ['min' => 240, 'max' => 1200],
                    '%'  => ['min' => 40, 'max' => 100],
                    'vw' => ['min' => 40, 'max' => 100],
                ],
                'selectors' => [
                    '{{WRAPPER}} .rmm-floating-cart-wrapper' => 'max-width: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'cart_bottom_offset',
            [
                'label'      => __('فاصله از پایین صفحه', 'fondogh-online-menu'),
                'type'       => \Elementor\Controls_Manager::SLIDER,
                'size_units' => ['px', 'vh'],
                'range'      => [
                    'px' => ['min' => 0, 'max' => 120],
                    'vh' => ['min' => 0, 'max' => 20],
                ],
                'selectors' => [
                    '{{WRAPPER}} .rmm-floating-cart-wrapper' => 'bottom: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'cart_side_offset',
            [
                'label'      => __('فاصله از کناره‌های صفحه', 'fondogh-online-menu'),
                'type'       => \Elementor\Controls_Manager::SLIDER,
                'size_units' => ['px', '%'],
                'range'      => [
                    'px' => ['min' => 0, 'max' => 80],
                    '%'  => ['min' => 0, 'max' => 15],
                ],
                'selectors' => [
                    '{{WRAPPER}} .rmm-floating-cart-wrapper' => 'left: {{SIZE}}{{UNIT}}; right: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_control(
            'cart_bar_text_color',
            [
                'label'     => __('رنگ متن و مبلغ (روز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-floating-cart-btn, body.light-theme {{WRAPPER}} .rmm-cart-total' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_cart_bar_text_color',
            [
                'label'     => __('رنگ متن و مبلغ (شب)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-floating-cart-btn, body.dark-theme {{WRAPPER}} .rmm-floating-cart-btn, body:not(.light-theme) {{WRAPPER}} .rmm-cart-total, body.dark-theme {{WRAPPER}} .rmm-cart-total' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name'     => 'cart_typography',
                'label'    => __('تایپوگرافی متن سبد', 'fondogh-online-menu'),
                'selector' => '{{WRAPPER}} .rmm-cart-label, {{WRAPPER}} .rmm-cart-total',
            
            ]
        );

        $this->add_control(
            'badge_heading',
            [
                'label'     => __('شمارنده اقلام (Badge)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->add_control(
            'badge_bg_color',
            [
                'label'     => __('رنگ پس‌زمینه شمارنده (روز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-cart-badge-count' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_badge_bg_color',
            [
                'label'     => __('رنگ پس‌زمینه شمارنده (شب)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-cart-badge-count, body.dark-theme {{WRAPPER}} .rmm-cart-badge-count' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control(
            'badge_text_color',
            [
                'label'     => __('رنگ عدد شمارنده (روز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-cart-badge-count' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_badge_text_color',
            [
                'label'     => __('رنگ عدد شمارنده (شب)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-cart-badge-count, body.dark-theme {{WRAPPER}} .rmm-cart-badge-count' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name'     => 'badge_typography',
                'label'    => __('تایپوگرافی شمارنده اقلام', 'fondogh-online-menu'),
                'selector' => '{{WRAPPER}} .rmm-cart-badge-count',
            
            ]
        );

        $this->add_responsive_control(
            'badge_size',
            [
                'label'      => __('اندازه شمارنده اقلام', 'fondogh-online-menu'),
                'type'       => \Elementor\Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range'      => ['px' => ['min' => 20, 'max' => 56]],
                'selectors' => [
                    '{{WRAPPER}} .rmm-cart-badge-count' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'badge_radius',
            [
                'label'      => __('گردی گوشه شمارنده', 'fondogh-online-menu'),
                'type'       => \Elementor\Controls_Manager::SLIDER,
                'size_units' => ['px', '%'],
                'range'      => [
                    'px' => ['min' => 0, 'max' => 28],
                    '%'  => ['min' => 0, 'max' => 50],
                ],
                'selectors' => [
                    '{{WRAPPER}} .rmm-cart-badge-count' => 'border-radius: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Border::get_type(),
            [
                'name'     => 'badge_border',
                'label'    => __('حاشیه شمارنده (روز)', 'fondogh-online-menu'),
                'exclude' => ['color'],
                'selector' => '{{WRAPPER}} .rmm-cart-badge-count',
            ]
        );

        $this->add_control(
                    'badge_border_color',
                    [
                        'label' => __('رنگ حاشیه (روز)', 'fondogh-online-menu'),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'selectors' => [
                            'body.light-theme {{WRAPPER}} .rmm-cart-badge-count' => 'border-color: {{VALUE}};',
                        ],
                    ]
                );

        $this->add_control(
                    'dark_badge_border_color',
                    [
                        'label' => __('رنگ حاشیه (شب)', 'fondogh-online-menu'),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'selectors' => [
                            'body:not(.light-theme) {{WRAPPER}} .rmm-cart-badge-count, body.dark-theme {{WRAPPER}} .rmm-cart-badge-count' => 'border-color: {{VALUE}};',
                        ],
                    ]
                );

        $this->add_group_control(
            \Elementor\Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'badge_shadow',
                'label'    => __('سایه شمارنده', 'fondogh-online-menu'),
                'selector' => '{{WRAPPER}} .rmm-cart-badge-count',
            ]
        );

        $this->add_responsive_control(
            'cart_border_radius',
            [
                'label'      => __('گردی کادر سبد (Border Radius)', 'fondogh-online-menu'),
                'type'       => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%'],
                'separator'  => 'before',
                'selectors'  => [
                    '{{WRAPPER}} .rmm-floating-cart-btn' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'cart_box_shadow',
                'selector' => '{{WRAPPER}} .rmm-floating-cart-btn',
            ]
        );

        $this->add_responsive_control(
            'cart_padding',
            [
                'label'      => __('فاصله داخلی (Padding)', 'fondogh-online-menu'),
                'type'       => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => ['px', 'em'],
                'selectors'  => [
                    '{{WRAPPER}} .rmm-floating-cart-btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'cart_content_gap',
            [
                'label'      => __('فاصله دو بخش دکمه سبد', 'fondogh-online-menu'),
                'type'       => \Elementor\Controls_Manager::SLIDER,
                'size_units' => ['px', 'em'],
                'range'      => [
                    'px' => ['min' => 0, 'max' => 48],
                    'em' => ['min' => 0, 'max' => 3, 'step' => 0.1],
                ],
                'selectors' => [
                    '{{WRAPPER}} .rmm-floating-cart-btn' => 'gap: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'cart_left_gap',
            [
                'label'      => __('فاصله شمارنده و متن', 'fondogh-online-menu'),
                'type'       => \Elementor\Controls_Manager::SLIDER,
                'size_units' => ['px', 'em'],
                'range'      => [
                    'px' => ['min' => 0, 'max' => 32],
                    'em' => ['min' => 0, 'max' => 2, 'step' => 0.1],
                ],
                'selectors' => [
                    '{{WRAPPER}} .rmm-cart-left' => 'gap: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'cart_right_gap',
            [
                'label'      => __('فاصله مبلغ و آیکون', 'fondogh-online-menu'),
                'type'       => \Elementor\Controls_Manager::SLIDER,
                'size_units' => ['px', 'em'],
                'range'      => [
                    'px' => ['min' => 0, 'max' => 32],
                    'em' => ['min' => 0, 'max' => 2, 'step' => 0.1],
                ],
                'selectors' => [
                    '{{WRAPPER}} .rmm-cart-right' => 'gap: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name'     => 'cart_total_typography',
                'label'    => __('تایپوگرافی مبلغ سبد', 'fondogh-online-menu'),
                'selector' => '{{WRAPPER}} .rmm-cart-total',
            
            ]
        );

        $this->add_control(
            'cart_hover_bg',
            [
                'label'     => __('پس‌زمینه دکمه هنگام هاور (روز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-floating-cart-btn:hover' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_cart_hover_bg',
            [
                'label'     => __('پس‌زمینه دکمه هنگام هاور (شب)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-floating-cart-btn:hover, body.dark-theme {{WRAPPER}} .rmm-floating-cart-btn:hover' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control(
            'cart_hover_text',
            [
                'label'     => __('رنگ متن دکمه هنگام هاور (روز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-floating-cart-btn:hover, body.light-theme {{WRAPPER}} .rmm-floating-cart-btn:hover .rmm-cart-total' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_cart_hover_text',
            [
                'label'     => __('رنگ متن دکمه هنگام هاور (شب)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-floating-cart-btn:hover, body.dark-theme {{WRAPPER}} .rmm-floating-cart-btn:hover, body:not(.light-theme) {{WRAPPER}} .rmm-floating-cart-btn:hover .rmm-cart-total, body.dark-theme {{WRAPPER}} .rmm-floating-cart-btn:hover .rmm-cart-total' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control(
            'cart_focus_ring',
            [
                'label'     => __('رنگ فوکوس صفحه‌کلید (روز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-floating-cart-btn:focus-visible' => 'outline: 2px solid {{VALUE}}; outline-offset: 3px;',
                ],
            
            ]
        );

        $this->add_control('dark_cart_focus_ring',
            [
                'label'     => __('رنگ فوکوس صفحه‌کلید (شب)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-floating-cart-btn:focus-visible, body.dark-theme {{WRAPPER}} .rmm-floating-cart-btn:focus-visible' => 'outline: 2px solid {{VALUE}}; outline-offset: 3px;',
                ],
            
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Border::get_type(),
            [
                'name'     => 'cart_button_border',
                'label'    => __('حاشیه دکمه سبد (روز)', 'fondogh-online-menu'),
                'exclude' => ['color'],
                'selector' => '{{WRAPPER}} .rmm-floating-cart-btn',
            ]
        );

        $this->add_control(
                    'cart_button_border_color',
                    [
                        'label' => __('رنگ حاشیه (روز)', 'fondogh-online-menu'),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'selectors' => [
                            'body.light-theme {{WRAPPER}} .rmm-floating-cart-btn' => 'border-color: {{VALUE}};',
                        ],
                    ]
                );

        $this->add_control(
                    'dark_cart_button_border_color',
                    [
                        'label' => __('رنگ حاشیه (شب)', 'fondogh-online-menu'),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'selectors' => [
                            'body:not(.light-theme) {{WRAPPER}} .rmm-floating-cart-btn, body.dark-theme {{WRAPPER}} .rmm-floating-cart-btn' => 'border-color: {{VALUE}};',
                        ],
                    ]
                );

        $this->add_responsive_control(
            'cart_arrow_size',
            [
                'label' => __('اندازه آیکون انتهای نوار', 'fondogh-online-menu'),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => ['px', 'em'],
                'range' => ['px' => ['min' => 8, 'max' => 48], 'em' => ['min' => 0.5, 'max' => 3]],
                'selectors' => ['{{WRAPPER}} .rmm-cart-arrow' => 'font-size: {{SIZE}}{{UNIT}};'],
            ]
        );

        $this->add_control(
            'cart_arrow_color',
            [
                'label' => __('رنگ آیکون انتهای نوار (روز)', 'fondogh-online-menu'),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => ['body.light-theme {{WRAPPER}} .rmm-cart-arrow' => 'color: {{VALUE}};'],
            ]
        );

        $this->add_control('dark_cart_arrow_color',
            [
                'label' => __('رنگ آیکون انتهای نوار (شب)', 'fondogh-online-menu'),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => ['body:not(.light-theme) {{WRAPPER}} .rmm-cart-arrow, body.dark-theme {{WRAPPER}} .rmm-cart-arrow' => 'color: {{VALUE}};'],
            ]
        );

        $this->end_controls_section();

        $this->start_controls_section(
            'section_style_added_toast',
            [
                'label' => __('استایل پیام افزودن غذا به لیست', 'fondogh-online-menu'),
                'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'toast_bg_color',
            [
                'label' => __('رنگ پس‌زمینه پیام (روز)', 'fondogh-online-menu'),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-catalog-added-toast' => 'background-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'dark_toast_bg_color',
            [
                'label' => __('رنگ پس‌زمینه پیام (شب)', 'fondogh-online-menu'),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-catalog-added-toast, body.dark-theme {{WRAPPER}} .rmm-catalog-added-toast' => 'background-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'toast_text_color',
            [
                'label' => __('رنگ متن پیام (روز)', 'fondogh-online-menu'),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-catalog-added-toast' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'dark_toast_text_color',
            [
                'label' => __('رنگ متن پیام (شب)', 'fondogh-online-menu'),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-catalog-added-toast, body.dark-theme {{WRAPPER}} .rmm-catalog-added-toast' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name' => 'toast_typography',
                'label' => __('تایپوگرافی پیام', 'fondogh-online-menu'),
                'selector' => '{{WRAPPER}} .rmm-catalog-added-toast',
            ]
        );

        $this->add_responsive_control(
            'toast_padding',
            [
                'label' => __('فاصله داخلی پیام', 'fondogh-online-menu'),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => ['px', 'em', '%'],
                'selectors' => [
                    '{{WRAPPER}} .rmm-catalog-added-toast' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'toast_border_radius',
            [
                'label' => __('گردی گوشه‌های پیام', 'fondogh-online-menu'),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%'],
                'selectors' => [
                    '{{WRAPPER}} .rmm-catalog-added-toast' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Border::get_type(),
            [
                'name' => 'toast_border',
                'label' => __('حاشیه پیام', 'fondogh-online-menu'),
                'exclude' => ['color'],
                'selector' => '{{WRAPPER}} .rmm-catalog-added-toast',
            ]
        );

        $this->add_control(
            'toast_border_color',
            [
                'label' => __('رنگ حاشیه پیام (روز)', 'fondogh-online-menu'),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-catalog-added-toast' => 'border-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'dark_toast_border_color',
            [
                'label' => __('رنگ حاشیه پیام (شب)', 'fondogh-online-menu'),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-catalog-added-toast, body.dark-theme {{WRAPPER}} .rmm-catalog-added-toast' => 'border-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Box_Shadow::get_type(),
            [
                'name' => 'toast_box_shadow',
                'label' => __('سایه پیام', 'fondogh-online-menu'),
                'selector' => '{{WRAPPER}} .rmm-catalog-added-toast',
            ]
        );

        $this->add_responsive_control(
            'toast_max_width',
            [
                'label' => __('حداکثر عرض پیام', 'fondogh-online-menu'),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => ['px', '%', 'vw'],
                'range' => [
                    'px' => ['min' => 160, 'max' => 900],
                    '%' => ['min' => 30, 'max' => 100],
                    'vw' => ['min' => 30, 'max' => 100],
                ],
                'selectors' => [
                    '{{WRAPPER}} .rmm-catalog-added-toast' => 'max-width: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'toast_top_offset',
            [
                'label' => __('فاصله پیام از بالای صفحه', 'fondogh-online-menu'),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => ['px', 'vh'],
                'range' => [
                    'px' => ['min' => 0, 'max' => 160],
                    'vh' => ['min' => 0, 'max' => 30],
                ],
                'selectors' => [
                    '{{WRAPPER}} .rmm-catalog-added-toast' => 'top: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_control(
            'toast_text_align',
            [
                'label' => __('چینش متن پیام', 'fondogh-online-menu'),
                'type' => \Elementor\Controls_Manager::CHOOSE,
                'options' => [
                    'right' => ['title' => __('راست', 'fondogh-online-menu'), 'icon' => 'eicon-text-align-right'],
                    'center' => ['title' => __('وسط', 'fondogh-online-menu'), 'icon' => 'eicon-text-align-center'],
                    'left' => ['title' => __('چپ', 'fondogh-online-menu'), 'icon' => 'eicon-text-align-left'],
                ],
                'default' => 'center',
                'selectors' => [
                    '{{WRAPPER}} .rmm-catalog-added-toast' => 'text-align: {{VALUE}};',
                ],
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $active_branch_id = \RMM\Branches\BranchContext::get_active_branch_id();
        $branch_mode = \RMM\Branches\BranchContext::get_branch_mode($active_branch_id);
        $settings = $this->get_settings_for_display();

        if ($branch_mode === 'view_only') {
            $active_lang = class_exists('\RMM\I18n\MultiLangManager') ? \RMM\I18n\MultiLangManager::get_current_language() : 'fa';
            $list_label  = class_exists('\RMM\I18n\MultiLangManager')
                ? \RMM\I18n\MultiLangManager::get_ui_string('my_selection_list', $active_lang)
                : __('لیست انتخاب‌های من', 'fondogh-online-menu');
            ?>
            <div id="rmm-catalog-floating-bar" class="rmm-floating-cart-wrapper rmm-catalog-floating-wrapper rmm-hidden-cart">
                <button type="button" class="rmm-floating-cart-btn rmm-catalog-floating-btn" id="rmm-catalog-open-drawer-btn" aria-haspopup="dialog">
                    <div class="rmm-cart-left">
                        <span class="rmm-cart-badge-count" id="rmm-catalog-count" data-count="0">0</span>
                        <span class="rmm-cart-label"><?php echo esc_html($list_label); ?></span>
                    </div>
                    <div class="rmm-cart-right">
                        <span class="rmm-cart-total" id="rmm-catalog-total">0</span>
                        <?php if (($settings['show_cart_arrow'] ?? 'yes') === 'yes' && !empty($settings['cart_arrow_icon']['value'])) : ?><span class="rmm-cart-arrow"><?php \Elementor\Icons_Manager::render_icon($settings['cart_arrow_icon'], ['aria-hidden' => 'true']); ?></span><?php endif; ?>
                    </div>
                </button>
            </div>
            <div id="rmm-catalog-added-toast" class="rmm-catalog-added-toast" role="status" aria-live="polite"></div>
            <?php
            return;
        }

        $count = (WC()->cart) ? (int) WC()->cart->get_cart_contents_count() : 0;
        $total = (WC()->cart) ? WC()->cart->get_cart_subtotal() : '0';
        $checkout_url = wc_get_checkout_url();

        $hidden_class = ($count === 0) ? 'rmm-hidden-cart' : '';
        ?>
        <div id="rmm-floating-cart-bar" class="rmm-floating-cart-wrapper <?php echo esc_attr($hidden_class); ?>">
            <a href="<?php echo esc_url($checkout_url); ?>" class="rmm-floating-cart-btn">
                <div class="rmm-cart-left">
                    <span class="rmm-cart-badge-count" id="rmm-cart-count" data-count="<?php echo esc_attr($count); ?>"><?php echo esc_html($count); ?></span>
                    <span class="rmm-cart-label"><?php echo esc_html($settings['cart_btn_text']); ?></span>
                </div>
                <div class="rmm-cart-right">
                    <span class="rmm-cart-total" id="rmm-cart-total"><?php echo wp_kses_post($total); ?></span>
                    <?php if (($settings['show_cart_arrow'] ?? 'yes') === 'yes' && !empty($settings['cart_arrow_icon']['value'])) : ?><span class="rmm-cart-arrow"><?php \Elementor\Icons_Manager::render_icon($settings['cart_arrow_icon'], ['aria-hidden' => 'true']); ?></span><?php endif; ?>
                </div>
            </a>
        </div>
        <?php
    }
}
