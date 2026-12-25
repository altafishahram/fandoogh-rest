<?php
namespace RMM\Elementor\Widgets;

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('\Elementor\Widget_Base')) {
    return;
}

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Icons_Manager;

class FoodModalWidget extends Widget_Base {

    public function get_name() {
        return 'rmm_food_modal';
    }

    public function get_title() {
        return __('پاپ‌آپ جزئیات غذا (Food Details Modal)', 'fondogh-online-menu');
    }

    public function get_icon() {
        return 'eicon-lightbox-expand';
    }

    public function get_categories() {
        return ['tastymenu-category'];
    }

    public function get_keywords() {
        return ['modal', 'popup', 'food', 'details', 'پاپ‌آپ', 'مودال', 'جزئیات غذا'];
    }

    public function get_script_depends() {
        return ['rmm-frontend-menu'];
    }

    public function get_style_depends() {
        return ['rmm-frontend-menu'];
    }

    protected function register_controls() {
        // ==================== CONTENT TAB ==================== //
        $this->start_controls_section(
            'section_modal_settings',
            [
                'label' => __('تنظیمات عمومی پاپ‌آپ', 'fondogh-online-menu'),
            ]
        );

        $this->add_control(
            'close_icon',
            [
                'label'       => __('آیکون بستن پاپ‌آپ (کتابخانه یا SVG)', 'fondogh-online-menu'),
                'type'        => Controls_Manager::ICONS,
                'default'     => [
                    'value'   => 'fas fa-times',
                    'library' => 'fa-solid',
                ],
            ]
        );

        $this->add_control(
            'cart_btn_icon',
            [
                'label'       => __('آیکون دکمه سفارش داخل پاپ‌آپ', 'fondogh-online-menu'),
                'type'        => Controls_Manager::ICONS,
                'default'     => [
                    'value'   => 'fas fa-shopping-bag',
                    'library' => 'fa-solid',
                ],
            ]
        );

        $this->add_control(
            'cart_btn_text',
            [
                'label'   => __('متن دکمه سفارش', 'fondogh-online-menu'),
                'type'    => Controls_Manager::TEXT,
                'default' => __('افزودن به سبد سفارش', 'fondogh-online-menu'),
            ]
        );

        $this->add_control(
            'placeholder_icon',
            [
                'label' => __('آیکون جایگزین تصویر پاپ‌آپ', 'fondogh-online-menu'),
                'type' => Controls_Manager::ICONS,
                'default' => ['value' => 'fas fa-utensils', 'library' => 'fa-solid'],
            ]
        );

        $this->add_control(
            'show_calories_badge',
            [
                'label'        => __('نمایش برچسب کالری', 'fondogh-online-menu'),
                'type'         => Controls_Manager::SWITCHER,
                'default'      => 'yes',
                'return_value' => 'yes',
            ]
        );

        $this->add_control(
            'show_ingredients_section',
            [
                'label'        => __('نمایش بخش ترکیبات و توضیحات کامل', 'fondogh-online-menu'),
                'type'         => Controls_Manager::SWITCHER,
                'default'      => 'yes',
                'return_value' => 'yes',
            ]
        );

        $this->add_responsive_control(
            'modal_max_width',
            [
                'label'      => __('حداکثر عرض پنجره پاپ‌آپ', 'fondogh-online-menu'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px', '%'],
                'range'      => [
                    'px' => [
                        'min' => 300,
                        'max' => 900,
                    ],
                    '%' => [
                        'min' => 50,
                        'max' => 100,
                    ],
                ],
                'default'    => [
                    'unit' => 'px',
                    'size' => 520,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .rmm-modal-content, {{WRAPPER}} .rmm-food-details-modal .rmm-modal-content' => 'max-width: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: BACKDROP & OVERLAY ==================== //
        $this->start_controls_section(
            'section_style_backdrop',
            [
                'label' => __('پرده پس‌زمینه (Backdrop Overlay)', 'fondogh-online-menu'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'backdrop_light_bg',
            [
                'label'     => __('رنگ پس‌زمینه تیره/تار (حالت روز)', 'fondogh-online-menu'),
                'type'      => Controls_Manager::COLOR,
                'default'   => 'rgba(15, 23, 42, 0.65)',
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-modal-backdrop, {{WRAPPER}} .rmm-modal-backdrop' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control(
            'backdrop_dark_bg',
            [
                'label'     => __('رنگ پس‌زمینه تیره/تار (حالت شب)', 'fondogh-online-menu'),
                'type'      => Controls_Manager::COLOR,
                'default'   => 'rgba(0, 0, 0, 0.85)',
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-modal-backdrop, body.dark-theme {{WRAPPER}} .rmm-modal-backdrop' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_responsive_control(
            'backdrop_blur',
            [
                'label'      => __('میزان تاری پس‌زمینه (Blur)', 'fondogh-online-menu'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range'      => [
                    'px' => [
                        'min' => 0,
                        'max' => 30,
                    ],
                ],
                'default'    => [
                    'unit' => 'px',
                    'size' => 8,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .rmm-modal-backdrop' => 'backdrop-filter: blur({{SIZE}}{{UNIT}}); -webkit-backdrop-filter: blur({{SIZE}}{{UNIT}});',
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: MODAL BOX ==================== //
        $this->start_controls_section(
            'section_style_modal_box',
            [
                'label' => __('کارت و پنجره پاپ‌آپ', 'fondogh-online-menu'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_responsive_control(
            'box_border_radius',
            [
                'label'      => __('گردی لبه‌های پنجره (Border Radius)', 'fondogh-online-menu'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%'],
                'default'    => [
                    'top'      => 24,
                    'right'    => 24,
                    'bottom'   => 24,
                    'left'     => 24,
                    'unit'     => 'px',
                    'isLinked' => true,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .rmm-modal-content, {{WRAPPER}} .rmm-food-details-modal .rmm-modal-content' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'box_padding',
            [
                'label'      => __('فاصله داخلی محتوا (Padding)', 'fondogh-online-menu'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', 'em'],
                'default'    => [
                    'top'      => 20,
                    'right'    => 24,
                    'bottom'   => 24,
                    'left'     => 24,
                    'unit'     => 'px',
                    'isLinked' => false,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .rmm-modal-body, {{WRAPPER}} .rmm-food-details-modal .rmm-modal-body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'banner_height',
            [
                'label'      => __('ارتفاع تصویر غذا', 'fondogh-online-menu'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px', 'vh'],
                'range'      => [
                    'px' => ['min' => 100, 'max' => 600],
                    'vh' => ['min' => 15, 'max' => 70],
                ],
                'selectors'  => [
                    '{{WRAPPER}} .rmm-modal-banner' => 'height: {{SIZE}}{{UNIT}};',
                    '{{WRAPPER}} .rmm-modal-image' => 'width: 100%; height: 100%;',
                ],
            ]
        );

        $this->add_responsive_control(
            'banner_image_fit',
            [
                'label'   => __('نحوه نمایش تصویر غذا', 'fondogh-online-menu'),
                'type'    => Controls_Manager::SELECT,
                'default' => 'cover',
                'options' => [
                    'cover'   => __('پر کردن کادر', 'fondogh-online-menu'),
                    'contain' => __('نمایش کامل', 'fondogh-online-menu'),
                    'fill'    => __('کشیدن تصویر', 'fondogh-online-menu'),
                ],
                'selectors' => [
                    '{{WRAPPER}} .rmm-modal-image' => 'object-fit: {{VALUE}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'banner_image_position',
            [
                'label'   => __('موقعیت تصویر غذا', 'fondogh-online-menu'),
                'type'    => Controls_Manager::SELECT,
                'default' => 'center center',
                'options' => [
                    'center center' => __('وسط', 'fondogh-online-menu'),
                    'center top'    => __('بالا', 'fondogh-online-menu'),
                    'center bottom' => __('پایین', 'fondogh-online-menu'),
                    'left center'   => __('چپ', 'fondogh-online-menu'),
                    'right center'  => __('راست', 'fondogh-online-menu'),
                ],
                'selectors' => [
                    '{{WRAPPER}} .rmm-modal-image' => 'object-position: {{VALUE}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'close_button_size',
            [
                'label'      => __('اندازه دکمه بستن', 'fondogh-online-menu'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range'      => ['px' => ['min' => 24, 'max' => 64]],
                'selectors'  => [
                    '{{WRAPPER}} .rmm-modal-close' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'close_button_radius',
            [
                'label'      => __('گردی گوشه دکمه بستن', 'fondogh-online-menu'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px', '%'],
                'range'      => [
                    'px' => ['min' => 0, 'max' => 32],
                    '%'  => ['min' => 0, 'max' => 50],
                ],
                'selectors' => [
                    '{{WRAPPER}} .rmm-modal-close' => 'border-radius: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_control(
            'close_button_bg',
            [
                'label'     => __('پس‌زمینه دکمه بستن (روز)', 'fondogh-online-menu'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-modal-close' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_close_button_bg',
            [
                'label'     => __('پس‌زمینه دکمه بستن (شب)', 'fondogh-online-menu'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-modal-close, body.dark-theme {{WRAPPER}} .rmm-modal-close' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control(
            'close_button_color',
            [
                'label'     => __('رنگ آیکون دکمه بستن (روز)', 'fondogh-online-menu'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-modal-close' => 'color: {{VALUE}}; fill: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_close_button_color',
            [
                'label'     => __('رنگ آیکون دکمه بستن (شب)', 'fondogh-online-menu'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-modal-close, body.dark-theme {{WRAPPER}} .rmm-modal-close' => 'color: {{VALUE}}; fill: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control(
            'close_button_hover_bg',
            [
                'label'     => __('پس‌زمینه دکمه بستن هنگام هاور (روز)', 'fondogh-online-menu'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-modal-close:hover' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_close_button_hover_bg',
            [
                'label'     => __('پس‌زمینه دکمه بستن هنگام هاور (شب)', 'fondogh-online-menu'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-modal-close:hover, body.dark-theme {{WRAPPER}} .rmm-modal-close:hover' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control(
            'close_button_hover_color',
            [
                'label'     => __('رنگ آیکون بستن هنگام هاور (روز)', 'fondogh-online-menu'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-modal-close:hover' => 'color: {{VALUE}}; fill: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_close_button_hover_color',
            [
                'label'     => __('رنگ آیکون بستن هنگام هاور (شب)', 'fondogh-online-menu'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-modal-close:hover, body.dark-theme {{WRAPPER}} .rmm-modal-close:hover' => 'color: {{VALUE}}; fill: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_group_control(
            Group_Control_Border::get_type(),
            [
                'name'     => 'close_button_border',
                'label'    => __('حاشیه دکمه بستن (روز)', 'fondogh-online-menu'),
                'exclude' => ['color'],
                'selector' => '{{WRAPPER}} .rmm-modal-close',
            ]
        );

        $this->add_control(
                    'close_button_border_color',
                    [
                        'label' => __('رنگ حاشیه (روز)', 'fondogh-online-menu'),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'selectors' => [
                            'body.light-theme {{WRAPPER}} .rmm-modal-close' => 'border-color: {{VALUE}};',
                        ],
                    ]
                );

        $this->add_control(
                    'dark_close_button_border_color',
                    [
                        'label' => __('رنگ حاشیه (شب)', 'fondogh-online-menu'),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'selectors' => [
                            'body:not(.light-theme) {{WRAPPER}} .rmm-modal-close, body.dark-theme {{WRAPPER}} .rmm-modal-close' => 'border-color: {{VALUE}};',
                        ],
                    ]
                );

        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'close_button_shadow',
                'label'    => __('سایه دکمه بستن', 'fondogh-online-menu'),
                'selector' => '{{WRAPPER}} .rmm-modal-close',
            ]
        );

        $this->end_controls_section();

        // ==================== MODAL CONTENT & CONTROLS ==================== //
        $this->start_controls_section(
            'section_style_modal_content',
            [
                'label' => __('تایپوگرافی و کنترل‌های داخلی', 'fondogh-online-menu'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'modal_title_typography',
                'label'    => __('تایپوگرافی عنوان غذا', 'fondogh-online-menu'),
                'selector' => '{{WRAPPER}} .rmm-modal-title',
            
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'modal_description_typography',
                'label'    => __('تایپوگرافی توضیحات غذا', 'fondogh-online-menu'),
                'selector' => '{{WRAPPER}} .rmm-modal-desc',
            
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'modal_price_typography',
                'label'    => __('تایپوگرافی قیمت', 'fondogh-online-menu'),
                'selector' => '{{WRAPPER}} .rmm-modal-price',
            
            ]
        );

        $this->add_responsive_control(
            'modal_footer_gap',
            [
                'label'      => __('فاصله بین اجزای پایین پنجره', 'fondogh-online-menu'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px', 'em'],
                'range'      => [
                    'px' => ['min' => 0, 'max' => 48],
                    'em' => ['min' => 0, 'max' => 3, 'step' => 0.1],
                ],
                'selectors' => [
                    '{{WRAPPER}} .rmm-modal-footer' => 'gap: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'quantity_button_size',
            [
                'label'      => __('اندازه دکمه‌های تعداد', 'fondogh-online-menu'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range'      => ['px' => ['min' => 24, 'max' => 64]],
                'selectors' => [
                    '{{WRAPPER}} .rmm-qty-btn' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'quantity_radius',
            [
                'label'      => __('گردی گوشه کنترل تعداد', 'fondogh-online-menu'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px', '%'],
                'range'      => [
                    'px' => ['min' => 0, 'max' => 32],
                    '%'  => ['min' => 0, 'max' => 50],
                ],
                'selectors' => [
                    '{{WRAPPER}} .rmm-qty-btn, {{WRAPPER}} .rmm-qty-stepper' => 'border-radius: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_control(
            'quantity_bg',
            [
                'label'     => __('پس‌زمینه کنترل تعداد (روز)', 'fondogh-online-menu'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-qty-stepper' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_quantity_bg',
            [
                'label'     => __('پس‌زمینه کنترل تعداد (شب)', 'fondogh-online-menu'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-qty-stepper, body.dark-theme {{WRAPPER}} .rmm-qty-stepper' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control(
            'quantity_text_color',
            [
                'label'     => __('رنگ متن کنترل تعداد (روز)', 'fondogh-online-menu'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-qty-stepper, body.light-theme {{WRAPPER}} .rmm-qty-btn, body.light-theme {{WRAPPER}} .rmm-qty-val' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_quantity_text_color',
            [
                'label'     => __('رنگ متن کنترل تعداد (شب)', 'fondogh-online-menu'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-qty-stepper, body.dark-theme {{WRAPPER}} .rmm-qty-stepper, body:not(.light-theme) {{WRAPPER}} .rmm-qty-btn, body.dark-theme {{WRAPPER}} .rmm-qty-btn, body:not(.light-theme) {{WRAPPER}} .rmm-qty-val, body.dark-theme {{WRAPPER}} .rmm-qty-val' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_group_control(
            Group_Control_Border::get_type(),
            [
                'name'     => 'quantity_border',
                'label'    => __('حاشیه کنترل تعداد (روز)', 'fondogh-online-menu'),
                'exclude' => ['color'],
                'selector' => '{{WRAPPER}} .rmm-qty-stepper',
            ]
        );

        $this->add_control(
                    'quantity_border_color',
                    [
                        'label' => __('رنگ حاشیه (روز)', 'fondogh-online-menu'),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'selectors' => [
                            'body.light-theme {{WRAPPER}} .rmm-qty-stepper' => 'border-color: {{VALUE}};',
                        ],
                    ]
                );

        $this->add_control(
                    'dark_quantity_border_color',
                    [
                        'label' => __('رنگ حاشیه (شب)', 'fondogh-online-menu'),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'selectors' => [
                            'body:not(.light-theme) {{WRAPPER}} .rmm-qty-stepper, body.dark-theme {{WRAPPER}} .rmm-qty-stepper' => 'border-color: {{VALUE}};',
                        ],
                    ]
                );

        $this->add_responsive_control(
            'order_button_icon_size',
            [
                'label'      => __('اندازه آیکون دکمه سفارش', 'fondogh-online-menu'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px', 'em'],
                'range'      => [
                    'px' => ['min' => 10, 'max' => 36],
                    'em' => ['min' => 0.8, 'max' => 2, 'step' => 0.1],
                ],
                'selectors' => [
                    '{{WRAPPER}} .rmm-modal-add-cart .rmm-btn-icon' => 'font-size: {{SIZE}}{{UNIT}};',
                    '{{WRAPPER}} .rmm-modal-add-cart .rmm-btn-icon svg' => 'width: 1em; height: 1em;',
                ],
            ]
        );

        $this->add_responsive_control(
            'order_button_content_gap',
            [
                'label'      => __('فاصله آیکون و متن دکمه سفارش', 'fondogh-online-menu'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px', 'em'],
                'range'      => [
                    'px' => ['min' => 0, 'max' => 32],
                    'em' => ['min' => 0, 'max' => 2, 'step' => 0.1],
                ],
                'selectors' => [
                    '{{WRAPPER}} .rmm-modal-add-cart' => 'display: inline-flex; align-items: center; justify-content: center; gap: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'order_button_typography',
                'label'    => __('تایپوگرافی دکمه سفارش', 'fondogh-online-menu'),
                'selector' => '{{WRAPPER}} .rmm-modal-add-cart',
            
            ]
        );

        $this->add_responsive_control(
            'order_button_padding',
            [
                'label'      => __('فاصله داخلی دکمه سفارش', 'fondogh-online-menu'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', 'em'],
                'selectors'  => [
                    '{{WRAPPER}} .rmm-modal-add-cart' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'order_button_radius',
            [
                'label'      => __('گردی گوشه دکمه سفارش', 'fondogh-online-menu'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px', '%'],
                'range'      => [
                    'px' => ['min' => 0, 'max' => 40],
                    '%'  => ['min' => 0, 'max' => 50],
                ],
                'selectors' => [
                    '{{WRAPPER}} .rmm-modal-add-cart' => 'border-radius: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Border::get_type(),
            [
                'name'     => 'order_button_border',
                'label'    => __('حاشیه دکمه سفارش (روز)', 'fondogh-online-menu'),
                'exclude' => ['color'],
                'selector' => '{{WRAPPER}} .rmm-modal-add-cart',
            ]
        );

        $this->add_control(
                    'order_button_border_color',
                    [
                        'label' => __('رنگ حاشیه (روز)', 'fondogh-online-menu'),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'selectors' => [
                            'body.light-theme {{WRAPPER}} .rmm-modal-add-cart' => 'border-color: {{VALUE}};',
                        ],
                    ]
                );

        $this->add_control(
                    'dark_order_button_border_color',
                    [
                        'label' => __('رنگ حاشیه (شب)', 'fondogh-online-menu'),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'selectors' => [
                            'body:not(.light-theme) {{WRAPPER}} .rmm-modal-add-cart, body.dark-theme {{WRAPPER}} .rmm-modal-add-cart' => 'border-color: {{VALUE}};',
                        ],
                    ]
                );

        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'order_button_shadow',
                'label'    => __('سایه دکمه سفارش', 'fondogh-online-menu'),
                'selector' => '{{WRAPPER}} .rmm-modal-add-cart',
            ]
        );

        $this->add_control(
            'order_button_hover_bg',
            [
                'label'     => __('پس‌زمینه دکمه سفارش هنگام هاور (روز)', 'fondogh-online-menu'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-modal-add-cart:hover' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_order_button_hover_bg',
            [
                'label'     => __('پس‌زمینه دکمه سفارش هنگام هاور (شب)', 'fondogh-online-menu'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-modal-add-cart:hover, body.dark-theme {{WRAPPER}} .rmm-modal-add-cart:hover' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control(
            'order_button_hover_text',
            [
                'label'     => __('رنگ متن دکمه سفارش هنگام هاور (روز)', 'fondogh-online-menu'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-modal-add-cart:hover' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_order_button_hover_text',
            [
                'label'     => __('رنگ متن دکمه سفارش هنگام هاور (شب)', 'fondogh-online-menu'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-modal-add-cart:hover, body.dark-theme {{WRAPPER}} .rmm-modal-add-cart:hover' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control(
            'order_button_focus_ring',
            [
                'label'     => __('رنگ فوکوس صفحه‌کلید دکمه سفارش (روز)', 'fondogh-online-menu'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-modal-add-cart:focus-visible' => 'outline: 2px solid {{VALUE}}; outline-offset: 3px;',
                ],
            
            ]
        );

        $this->add_control('dark_order_button_focus_ring',
            [
                'label'     => __('رنگ فوکوس صفحه‌کلید دکمه سفارش (شب)', 'fondogh-online-menu'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-modal-add-cart:focus-visible, body.dark-theme {{WRAPPER}} .rmm-modal-add-cart:focus-visible' => 'outline: 2px solid {{VALUE}}; outline-offset: 3px;',
                ],
            
            ]
        );

        $this->end_controls_section();

        // ==================== LIGHT MODE STYLING ==================== //
        $this->start_controls_section(
            'section_style_modal_light',
            [
                'label' => __('استایل حالت روشن (Light Mode)', 'fondogh-online-menu'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'light_modal_bg',
            [
                'label'     => __('رنگ پس‌زمینه پنجره (روز)', 'fondogh-online-menu'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-modal-content, {{WRAPPER}} .rmm-modal-content' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control(
            'light_modal_title',
            [
                'label'     => __('رنگ عنوان غذا (روز)', 'fondogh-online-menu'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#0f172a',
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-modal-title, {{WRAPPER}} .rmm-modal-title' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control(
            'light_modal_desc',
            [
                'label'     => __('رنگ توضیحات غذا (روز)', 'fondogh-online-menu'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#475569',
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-modal-desc, {{WRAPPER}} .rmm-modal-desc' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control(
            'light_modal_price',
            [
                'label'     => __('رنگ قیمت (روز)', 'fondogh-online-menu'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#c82333',
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-modal-price, {{WRAPPER}} .rmm-modal-price' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control(
            'light_btn_bg',
            [
                'label'     => __('رنگ دکمه ثبت سفارش (روز)', 'fondogh-online-menu'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#c82333',
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-modal-add-cart, {{WRAPPER}} .rmm-modal-add-cart' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control(
            'light_btn_text_color',
            [
                'label'     => __('رنگ متن دکمه ثبت سفارش (روز)', 'fondogh-online-menu'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-modal-add-cart, {{WRAPPER}} .rmm-modal-add-cart' => 'color: {{VALUE}}; fill: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_group_control(
            Group_Control_Border::get_type(),
            [
                'name'     => 'light_box_border',
                'selector' => 'body.light-theme {{WRAPPER}} .rmm-modal-content, {{WRAPPER}} .rmm-modal-content',
            ]
        );

        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'light_box_shadow',
                'selector' => 'body.light-theme {{WRAPPER}} .rmm-modal-content, {{WRAPPER}} .rmm-modal-content',
            ]
        );

        $this->end_controls_section();

        // ==================== DARK MODE STYLING ==================== //
        $this->start_controls_section(
            'section_style_modal_dark',
            [
                'label' => __('استایل حالت تیره (Dark Mode)', 'fondogh-online-menu'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'dark_modal_bg',
            [
                'label'     => __('رنگ پس‌زمینه پنجره (شب)', 'fondogh-online-menu'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#1f0d13',
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-modal-content, body.dark-theme {{WRAPPER}} .rmm-modal-content' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control(
            'dark_modal_title',
            [
                'label'     => __('رنگ عنوان غذا (شب)', 'fondogh-online-menu'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-modal-title, body.dark-theme {{WRAPPER}} .rmm-modal-title' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control(
            'dark_modal_desc',
            [
                'label'     => __('رنگ توضیحات غذا (شب)', 'fondogh-online-menu'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#c7b2ab',
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-modal-desc, body.dark-theme {{WRAPPER}} .rmm-modal-desc' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control(
            'dark_modal_price',
            [
                'label'     => __('رنگ قیمت (شب)', 'fondogh-online-menu'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#f5e08b',
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-modal-price, body.dark-theme {{WRAPPER}} .rmm-modal-price' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control(
            'dark_btn_bg',
            [
                'label'     => __('رنگ دکمه ثبت سفارش (شب)', 'fondogh-online-menu'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#d4af37',
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-modal-add-cart, body.dark-theme {{WRAPPER}} .rmm-modal-add-cart' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control(
            'dark_btn_text_color',
            [
                'label'     => __('رنگ متن دکمه ثبت سفارش (شب)', 'fondogh-online-menu'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#120305',
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-modal-add-cart, body.dark-theme {{WRAPPER}} .rmm-modal-add-cart' => 'color: {{VALUE}}; fill: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_group_control(
            Group_Control_Border::get_type(),
            [
                'name'     => 'dark_box_border',
                'selector' => 'body:not(.light-theme) {{WRAPPER}} .rmm-modal-content, body.dark-theme {{WRAPPER}} .rmm-modal-content',
            ]
        );

        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'dark_box_shadow',
                'selector' => 'body:not(.light-theme) {{WRAPPER}} .rmm-modal-content, body.dark-theme {{WRAPPER}} .rmm-modal-content',
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $widget_id = sanitize_html_class($this->get_id());
        $modal_id = 'rmm-food-modal-' . $widget_id;
        $image_id = 'rmm-modal-image-' . $widget_id;
        $title_id = 'rmm-modal-title-' . $widget_id;
        $price_id = 'rmm-modal-price-' . $widget_id;
        $meta_id = 'rmm-modal-meta-' . $widget_id;
        $calories_id = 'rmm-modal-calories-' . $widget_id;
        $description_id = 'rmm-modal-desc-' . $widget_id;
        $options_id = 'rmm-modal-options-' . $widget_id;

        wp_enqueue_style('rmm-frontend-menu');
        wp_enqueue_script('rmm-frontend-menu');
        ?>
        <div class="rmm-modal-widget-container">
            <!-- Modal Structure for Interactive Quick View -->
            <div id="<?php echo esc_attr($modal_id); ?>" class="rmm-modal-backdrop rmm-food-details-modal" style="display:none;" role="dialog" aria-modal="true" aria-labelledby="<?php echo esc_attr($title_id); ?>">
                <div class="rmm-modal-content rmm-modal-style-01">
                    <button type="button" class="rmm-modal-close rmm-modal-close-trigger" aria-label="<?php esc_attr_e('بستن پنجره', 'fondogh-online-menu'); ?>">
                        <?php
                        if (!empty($settings['close_icon']['value'])) {
                            Icons_Manager::render_icon($settings['close_icon'], ['aria-hidden' => 'true']);
                        }
                        ?>
                    </button>

                    <div class="rmm-modal-banner rmm-modal-style-02">
                        <img class="rmm-modal-image rmm-modal-style-03" id="<?php echo esc_attr($image_id); ?>" src="" alt="" style="display:none;">
                        <div class="rmm-modal-image-placeholder rmm-modal-style-04" role="img" aria-label="<?php esc_attr_e('تصویر غذا موجود نیست', 'fondogh-online-menu'); ?>" style="background-image:url('<?php echo esc_url(RMM_PLUGIN_URL . 'rmm-image-placeholder.webp'); ?>');background-size:cover;background-position:center;"></div>
                    </div>

                    <div class="rmm-modal-body">
                        <div class="rmm-modal-style-05">
                            <h2 id="<?php echo esc_attr($title_id); ?>" class="rmm-modal-title rmm-modal-style-06"></h2>
                            <div id="<?php echo esc_attr($price_id); ?>" class="rmm-modal-price rmm-modal-style-07"></div>
                        </div>

                        <?php if ($settings['show_calories_badge'] === 'yes') : ?>
                            <div id="<?php echo esc_attr($meta_id); ?>" class="rmm-modal-meta rmm-modal-style-08">
                                <span id="<?php echo esc_attr($calories_id); ?>" class="rmm-badge rmm-badge-cal rmm-modal-style-09" style="display:none;"></span>
                            </div>
                        <?php endif; ?>

                        <?php if ($settings['show_ingredients_section'] === 'yes') : ?>
                            <div id="<?php echo esc_attr($description_id); ?>" class="rmm-modal-desc rmm-modal-style-10"></div>
                        <?php endif; ?>

                        <!-- Addons / Variations Section -->
                        <div id="<?php echo esc_attr($options_id); ?>" class="rmm-modal-options rmm-modal-style-11"></div>

                        <div class="rmm-modal-footer rmm-modal-style-12">
                            <div class="rmm-qty-stepper rmm-modal-style-13">
                                <button type="button" class="rmm-qty-btn rmm-qty-minus rmm-modal-style-14">-</button>
                                <span class="rmm-qty-val rmm-modal-style-15">1</span>
                                <button type="button" class="rmm-qty-btn rmm-qty-plus rmm-modal-style-14">+</button>
                            </div>

                            <button type="button" class="rmm-modal-add-cart rmm-modal-style-16">
                                <?php if (!empty($settings['cart_btn_icon']['value'])) : ?>
                                    <span class="rmm-btn-icon" aria-hidden="true">
                                        <?php Icons_Manager::render_icon($settings['cart_btn_icon'], ['aria-hidden' => 'true']); ?>
                                    </span>
                                <?php endif; ?>
                                <span><?php echo esc_html($settings['cart_btn_text']); ?></span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
}
