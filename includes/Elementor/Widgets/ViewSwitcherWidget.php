<?php
namespace RMM\Elementor\Widgets;

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('\Elementor\Widget_Base')) {
    return;
}

class ViewSwitcherWidget extends \Elementor\Widget_Base {

    public function get_name() {
        return 'rmm_view_switcher';
    }

    public function get_title() {
        return __('تغییر نحوه نمایش غذاها', 'fondogh-online-menu');
    }

    public function get_icon() {
        return 'eicon-editor-list-ul';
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
        $this->start_controls_section('section_content', [
            'label' => __('تنظیمات نمایش', 'fondogh-online-menu'),
            'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
        ]);

        $this->add_control('target_selector', [
            'label' => __('انتخاب منوی هدف (CSS Selector)', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::TEXT,
            'default' => '.rmm-menu-widget-wrapper',
            'label_block' => true,
            'description' => __('به‌صورت پیش‌فرض تمام ویجت‌های Food Menu صفحه هدف قرار می‌گیرند. برای هدف‌گیری یک منوی مشخص، کلاس CSS اختصاصی همان ویجت را وارد کنید.', 'fondogh-online-menu'),
        ]);

        $this->add_control('default_view', [
            'label' => __('نمایش پیش‌فرض', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'default' => 'grid',
            'options' => [
                'grid' => __('شبکه‌ای', 'fondogh-online-menu'),
                'list' => __('لیستی', 'fondogh-online-menu'),
            ],
        ]);

        $this->add_control('grid_label', [
            'label' => __('عنوان حالت شبکه‌ای', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::TEXT,
            'default' => '',
            'placeholder' => __('خالی بگذارید تا ترجمه زبان فعال استفاده شود', 'fondogh-online-menu'),
            'label_block' => true,
        ]);

        $this->add_control('show_grid_label', [
            'label' => __('نمایش متن حالت شبکه‌ای', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'default' => 'yes',
            'return_value' => 'yes',
        ]);

        $this->add_control('list_label', [
            'label' => __('عنوان حالت لیستی', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::TEXT,
            'default' => '',
            'placeholder' => __('خالی بگذارید تا ترجمه زبان فعال استفاده شود', 'fondogh-online-menu'),
            'label_block' => true,
        ]);

        $this->add_control('show_list_label', [
            'label' => __('نمایش متن حالت لیستی', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'default' => 'yes',
            'return_value' => 'yes',
        ]);

        $this->add_control('show_grid_icon', [
            'label' => __('نمایش آیکون حالت شبکه‌ای', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'default' => 'yes',
            'return_value' => 'yes',
        ]);

        $this->add_control('grid_icon', [
            'label' => __('آیکون حالت شبکه‌ای', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::ICONS,
            'default' => ['value' => 'fas fa-th-large', 'library' => 'fa-solid'],
            'condition' => ['show_grid_icon' => 'yes'],
        ]);

        $this->add_control('grid_icon_position', [
            'label' => __('جایگاه آیکون شبکه‌ای نسبت به متن', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'default' => 'before',
            'options' => [
                'before' => __('قبل از متن', 'fondogh-online-menu'),
                'after' => __('بعد از متن', 'fondogh-online-menu'),
                'above' => __('بالای متن', 'fondogh-online-menu'),
                'below' => __('پایین متن', 'fondogh-online-menu'),
            ],
            'condition' => ['show_grid_icon' => 'yes', 'show_grid_label' => 'yes'],
        ]);

        $this->add_control('show_list_icon', [
            'label' => __('نمایش آیکون حالت لیستی', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'default' => 'yes',
            'return_value' => 'yes',
        ]);

        $this->add_control('list_icon', [
            'label' => __('آیکون حالت لیستی', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::ICONS,
            'default' => ['value' => 'fas fa-list', 'library' => 'fa-solid'],
            'condition' => ['show_list_icon' => 'yes'],
        ]);

        $this->add_control('list_icon_position', [
            'label' => __('جایگاه آیکون لیستی نسبت به متن', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'default' => 'before',
            'options' => [
                'before' => __('قبل از متن', 'fondogh-online-menu'),
                'after' => __('بعد از متن', 'fondogh-online-menu'),
                'above' => __('بالای متن', 'fondogh-online-menu'),
                'below' => __('پایین متن', 'fondogh-online-menu'),
            ],
            'condition' => ['show_list_icon' => 'yes', 'show_list_label' => 'yes'],
        ]);

        $this->end_controls_section();

        $this->start_controls_section('section_style_switcher', [
            'label' => __('استایل کادر اصلی', 'fondogh-online-menu'),
            'tab' => \Elementor\Controls_Manager::TAB_STYLE,
        ]);

        $this->add_responsive_control('alignment', [
            'label' => __('تراز کلیدها', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::CHOOSE,
            'options' => [
                'flex-start' => ['title' => __('ابتدا', 'fondogh-online-menu'), 'icon' => 'eicon-h-align-left'],
                'center' => ['title' => __('وسط', 'fondogh-online-menu'), 'icon' => 'eicon-h-align-center'],
                'flex-end' => ['title' => __('انتها', 'fondogh-online-menu'), 'icon' => 'eicon-h-align-right'],
            ],
            'default' => 'center',
            'selectors' => [
                '{{WRAPPER}} .rmm-view-switcher-widget' => 'justify-content: {{VALUE}};',
            ],
        ]);

        $this->add_responsive_control('switcher_width', [
            'label' => __('عرض کادر', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px', '%', 'vw'],
            'range' => [
                'px' => ['min' => 0, 'max' => 800],
                '%' => ['min' => 10, 'max' => 100],
                'vw' => ['min' => 10, 'max' => 100],
            ],
            'selectors' => [
                '{{WRAPPER}} .rmm-view-switcher' => 'width: {{SIZE}}{{UNIT}};',
            ],
        ]);

        $this->add_responsive_control('switcher_margin', [
            'label' => __('فاصله خارجی کادر', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::DIMENSIONS,
            'size_units' => ['px', '%', 'em', 'rem'],
            'selectors' => [
                '{{WRAPPER}} .rmm-view-switcher' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
            ],
        ]);

        $this->add_responsive_control('switcher_padding', [
            'label' => __('فاصله داخلی کادر', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::DIMENSIONS,
            'size_units' => ['px', '%', 'em', 'rem'],
            'default' => ['top' => 4, 'right' => 4, 'bottom' => 4, 'left' => 4, 'unit' => 'px', 'isLinked' => false],
            'selectors' => [
                '{{WRAPPER}} .rmm-view-switcher' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
            ],
        ]);

        $this->add_responsive_control('switcher_gap', [
            'label' => __('فاصله بین دکمه‌ها', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px', 'rem'],
            'range' => ['px' => ['min' => 0, 'max' => 40], 'rem' => ['min' => 0, 'max' => 3]],
            'default' => ['unit' => 'px', 'size' => 4],
            'selectors' => [
                '{{WRAPPER}} .rmm-view-switcher' => 'gap: {{SIZE}}{{UNIT}};',
            ],
        ]);

        $this->add_control('switcher_background', [
            'label' => __('رنگ پس‌زمینه کادر (روز)', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [
                'body.light-theme {{WRAPPER}} .rmm-view-switcher' => 'background-color: {{VALUE}};',
            ],
        
        ]);

        $this->add_control('dark_switcher_background', [
            'label' => __('رنگ پس‌زمینه کادر (شب)', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [
                'body:not(.light-theme) {{WRAPPER}} .rmm-view-switcher, body.dark-theme {{WRAPPER}} .rmm-view-switcher' => 'background-color: {{VALUE}};',
            ],
        
        ]);

        $this->add_group_control(\Elementor\Group_Control_Border::get_type(), [
            'name' => 'switcher_border',
            'exclude' => ['color'],
            'selector' => '{{WRAPPER}} .rmm-view-switcher',
        ]);

        $this->add_control(
                    'switcher_border_color',
                    [
                        'label' => __('رنگ حاشیه (روز)', 'fondogh-online-menu'),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'selectors' => [
                            'body.light-theme {{WRAPPER}} .rmm-view-switcher' => 'border-color: {{VALUE}};',
                        ],
                    ]
                );

        $this->add_control(
                    'dark_switcher_border_color',
                    [
                        'label' => __('رنگ حاشیه (شب)', 'fondogh-online-menu'),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'selectors' => [
                            'body:not(.light-theme) {{WRAPPER}} .rmm-view-switcher, body.dark-theme {{WRAPPER}} .rmm-view-switcher' => 'border-color: {{VALUE}};',
                        ],
                    ]
                );

        $this->add_responsive_control('switcher_radius', [
            'label' => __('گردی گوشه‌های کادر', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::DIMENSIONS,
            'size_units' => ['px', '%', 'em'],
            'selectors' => [
                '{{WRAPPER}} .rmm-view-switcher' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
            ],
        ]);

        $this->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(), [
            'name' => 'switcher_shadow',
            'selector' => '{{WRAPPER}} .rmm-view-switcher',
        ]);

        $this->end_controls_section();

        $this->start_controls_section('section_style_buttons', [
            'label' => __('استایل دکمه‌ها', 'fondogh-online-menu'),
            'tab' => \Elementor\Controls_Manager::TAB_STYLE,
        ]);

        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), [
            'name' => 'button_typography',
            'selector' => '{{WRAPPER}} .rmm-view-btn',
        
        ]);

        $this->add_responsive_control('button_width', [
            'label' => __('عرض دکمه', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px', '%', 'em'],
            'range' => [
                'px' => ['min' => 20, 'max' => 400],
                '%' => ['min' => 10, 'max' => 100],
                'em' => ['min' => 1, 'max' => 30],
            ],
            'selectors' => [
                '{{WRAPPER}} .rmm-view-btn' => 'width: {{SIZE}}{{UNIT}};',
            ],
        ]);

        $this->add_responsive_control('button_height', [
            'label' => __('حداقل ارتفاع دکمه', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px', 'em'],
            'range' => ['px' => ['min' => 20, 'max' => 160], 'em' => ['min' => 1, 'max' => 10]],
            'selectors' => [
                '{{WRAPPER}} .rmm-view-btn' => 'min-height: {{SIZE}}{{UNIT}};',
            ],
        ]);

        $this->add_responsive_control('button_margin', [
            'label' => __('فاصله خارجی دکمه', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::DIMENSIONS,
            'size_units' => ['px', '%', 'em', 'rem'],
            'selectors' => [
                '{{WRAPPER}} .rmm-view-btn' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
            ],
        ]);

        $this->add_responsive_control('button_padding', [
            'label' => __('فاصله داخلی دکمه', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::DIMENSIONS,
            'size_units' => ['px', 'em', 'rem'],
            'default' => ['top' => 8, 'right' => 14, 'bottom' => 8, 'left' => 14, 'unit' => 'px', 'isLinked' => false],
            'selectors' => [
                '{{WRAPPER}} .rmm-view-btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
            ],
        ]);

        $this->add_responsive_control('button_radius', [
            'label' => __('گردی گوشه دکمه', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::DIMENSIONS,
            'size_units' => ['px', '%', 'em'],
            'selectors' => [
                '{{WRAPPER}} .rmm-view-btn' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
            ],
        ]);

        $this->add_control('button_text_color', [
            'label' => __('رنگ متن و آیکون (روز)', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [
                'body.light-theme {{WRAPPER}} .rmm-view-btn' => 'color: {{VALUE}};',
            ],
        
        ]);

        $this->add_control('dark_button_text_color', [
            'label' => __('رنگ متن و آیکون (شب)', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [
                'body:not(.light-theme) {{WRAPPER}} .rmm-view-btn, body.dark-theme {{WRAPPER}} .rmm-view-btn' => 'color: {{VALUE}};',
            ],
        
        ]);

        $this->add_control('button_background', [
            'label' => __('پس‌زمینه دکمه (روز)', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [
                'body.light-theme {{WRAPPER}} .rmm-view-btn' => 'background-color: {{VALUE}};',
            ],
        
        ]);

        $this->add_control('dark_button_background', [
            'label' => __('پس‌زمینه دکمه (شب)', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [
                'body:not(.light-theme) {{WRAPPER}} .rmm-view-btn, body.dark-theme {{WRAPPER}} .rmm-view-btn' => 'background-color: {{VALUE}};',
            ],
        
        ]);

        $this->add_group_control(\Elementor\Group_Control_Border::get_type(), [
            'name' => 'button_border',
            'exclude' => ['color'],
            'selector' => '{{WRAPPER}} .rmm-view-btn',
        ]);

        $this->add_control(
                    'button_border_color',
                    [
                        'label' => __('رنگ حاشیه (روز)', 'fondogh-online-menu'),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'selectors' => [
                            'body.light-theme {{WRAPPER}} .rmm-view-btn' => 'border-color: {{VALUE}};',
                        ],
                    ]
                );

        $this->add_control(
                    'dark_button_border_color',
                    [
                        'label' => __('رنگ حاشیه (شب)', 'fondogh-online-menu'),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'selectors' => [
                            'body:not(.light-theme) {{WRAPPER}} .rmm-view-btn, body.dark-theme {{WRAPPER}} .rmm-view-btn' => 'border-color: {{VALUE}};',
                        ],
                    ]
                );

        $this->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(), [
            'name' => 'button_shadow',
            'selector' => '{{WRAPPER}} .rmm-view-btn',
        ]);

        $this->end_controls_section();

        $this->register_mode_style_controls('grid', __('استایل دکمه شبکه‌ای', 'fondogh-online-menu'));
        $this->register_mode_style_controls('list', __('استایل دکمه لیستی', 'fondogh-online-menu'));

        $this->start_controls_section('section_style_hover', [
            'label' => __('استایل هنگام هاور', 'fondogh-online-menu'),
            'tab' => \Elementor\Controls_Manager::TAB_STYLE,
        ]);

        $this->add_control('button_hover_text_color', [
            'label' => __('رنگ متن و آیکون (روز)', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [
                'body.light-theme {{WRAPPER}} .rmm-view-btn:hover' => 'color: {{VALUE}};',
            ],
        
        ]);

        $this->add_control('dark_button_hover_text_color', [
            'label' => __('رنگ متن و آیکون (شب)', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [
                'body:not(.light-theme) {{WRAPPER}} .rmm-view-btn:hover, body.dark-theme {{WRAPPER}} .rmm-view-btn:hover' => 'color: {{VALUE}};',
            ],
        
        ]);

        $this->add_control('button_hover_background', [
            'label' => __('رنگ پس‌زمینه (روز)', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [
                'body.light-theme {{WRAPPER}} .rmm-view-btn:hover' => 'background-color: {{VALUE}};',
            ],
        
        ]);

        $this->add_control('dark_button_hover_background', [
            'label' => __('رنگ پس‌زمینه (شب)', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [
                'body:not(.light-theme) {{WRAPPER}} .rmm-view-btn:hover, body.dark-theme {{WRAPPER}} .rmm-view-btn:hover' => 'background-color: {{VALUE}};',
            ],
        
        ]);

        $this->add_group_control(\Elementor\Group_Control_Border::get_type(), [
            'name' => 'button_hover_border',
            'exclude' => ['color'],
            'selector' => '{{WRAPPER}} .rmm-view-btn:hover',
        ]);

        $this->add_control(
                    'button_hover_border_color',
                    [
                        'label' => __('رنگ حاشیه (روز)', 'fondogh-online-menu'),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'selectors' => [
                            'body.light-theme {{WRAPPER}} .rmm-view-btn:hover' => 'border-color: {{VALUE}};',
                        ],
                    ]
                );

        $this->add_control(
                    'dark_button_hover_border_color',
                    [
                        'label' => __('رنگ حاشیه (شب)', 'fondogh-online-menu'),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'selectors' => [
                            'body:not(.light-theme) {{WRAPPER}} .rmm-view-btn:hover, body.dark-theme {{WRAPPER}} .rmm-view-btn:hover' => 'border-color: {{VALUE}};',
                        ],
                    ]
                );

        $this->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(), [
            'name' => 'button_hover_shadow',
            'selector' => '{{WRAPPER}} .rmm-view-btn:hover',
        ]);

        $this->end_controls_section();

        $this->start_controls_section('section_style_active', [
            'label' => __('استایل حالت انتخاب‌شده', 'fondogh-online-menu'),
            'tab' => \Elementor\Controls_Manager::TAB_STYLE,
        ]);

        $this->add_control('button_active_text_color', [
            'label' => __('رنگ متن و آیکون (روز)', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [
                'body.light-theme {{WRAPPER}} .rmm-view-btn.is-active' => 'color: {{VALUE}};',
            ],
        
        ]);

        $this->add_control('dark_button_active_text_color', [
            'label' => __('رنگ متن و آیکون (شب)', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [
                'body:not(.light-theme) {{WRAPPER}} .rmm-view-btn.is-active, body.dark-theme {{WRAPPER}} .rmm-view-btn.is-active' => 'color: {{VALUE}};',
            ],
        
        ]);

        $this->add_control('button_active_background', [
            'label' => __('رنگ پس‌زمینه (روز)', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [
                'body.light-theme {{WRAPPER}} .rmm-view-btn.is-active' => 'background-color: {{VALUE}};',
            ],
        
        ]);

        $this->add_control('dark_button_active_background', [
            'label' => __('رنگ پس‌زمینه (شب)', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [
                'body:not(.light-theme) {{WRAPPER}} .rmm-view-btn.is-active, body.dark-theme {{WRAPPER}} .rmm-view-btn.is-active' => 'background-color: {{VALUE}};',
            ],
        
        ]);

        $this->add_group_control(\Elementor\Group_Control_Border::get_type(), [
            'name' => 'button_active_border',
            'exclude' => ['color'],
            'selector' => '{{WRAPPER}} .rmm-view-btn.is-active',
        ]);

        $this->add_control(
                    'button_active_border_color',
                    [
                        'label' => __('رنگ حاشیه (روز)', 'fondogh-online-menu'),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'selectors' => [
                            'body.light-theme {{WRAPPER}} .rmm-view-btn.is-active' => 'border-color: {{VALUE}};',
                        ],
                    ]
                );

        $this->add_control(
                    'dark_button_active_border_color',
                    [
                        'label' => __('رنگ حاشیه (شب)', 'fondogh-online-menu'),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'selectors' => [
                            'body:not(.light-theme) {{WRAPPER}} .rmm-view-btn.is-active, body.dark-theme {{WRAPPER}} .rmm-view-btn.is-active' => 'border-color: {{VALUE}};',
                        ],
                    ]
                );

        $this->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(), [
            'name' => 'button_active_shadow',
            'selector' => '{{WRAPPER}} .rmm-view-btn.is-active',
        ]);

        $this->end_controls_section();

        $this->start_controls_section('section_style_icons', [
            'label' => __('استایل آیکون‌ها', 'fondogh-online-menu'),
            'tab' => \Elementor\Controls_Manager::TAB_STYLE,
        ]);

        $this->add_responsive_control('icon_size', [
            'label' => __('اندازه آیکون', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px', 'em', 'rem'],
            'range' => [
                'px' => ['min' => 8, 'max' => 64],
                'em' => ['min' => 0.5, 'max' => 4],
                'rem' => ['min' => 0.5, 'max' => 4],
            ],
            'default' => ['unit' => 'px', 'size' => 15],
            'selectors' => [
                '{{WRAPPER}} .rmm-view-btn .rmm-view-icon' => 'font-size: {{SIZE}}{{UNIT}};',
                '{{WRAPPER}} .rmm-view-btn .rmm-view-icon svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
            ],
        ]);

        $this->add_responsive_control('icon_gap', [
            'label' => __('فاصله آیکون از متن', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px', 'em'],
            'range' => ['px' => ['min' => 0, 'max' => 40], 'em' => ['min' => 0, 'max' => 3]],
            'default' => ['unit' => 'px', 'size' => 6],
            'selectors' => [
                '{{WRAPPER}} .rmm-view-btn' => 'gap: {{SIZE}}{{UNIT}};',
            ],
        ]);

        $this->add_control('icon_color', [
            'label' => __('رنگ آیکون (روز)', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [
                'body.light-theme {{WRAPPER}} .rmm-view-btn .rmm-view-icon' => 'color: {{VALUE}};',
                'body.light-theme {{WRAPPER}} .rmm-view-btn .rmm-view-icon svg' => 'color: {{VALUE}}; fill: {{VALUE}}; stroke: {{VALUE}};',
            ],
        
        ]);

        $this->add_control('dark_icon_color', [
            'label' => __('رنگ آیکون (شب)', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [
                'body:not(.light-theme) {{WRAPPER}} .rmm-view-btn .rmm-view-icon, body.dark-theme {{WRAPPER}} .rmm-view-btn .rmm-view-icon' => 'color: {{VALUE}};',
                'body:not(.light-theme) {{WRAPPER}} .rmm-view-btn .rmm-view-icon svg, body.dark-theme {{WRAPPER}} .rmm-view-btn .rmm-view-icon svg' => 'color: {{VALUE}}; fill: {{VALUE}}; stroke: {{VALUE}};',
            ],
        
        ]);

        $this->add_control('icon_hover_color', [
            'label' => __('رنگ آیکون در هاور (روز)', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [
                'body.light-theme {{WRAPPER}} .rmm-view-btn.rmm-btn-grid:hover .rmm-view-icon' => 'color: {{VALUE}};',
                'body.light-theme {{WRAPPER}} .rmm-view-btn.rmm-btn-grid:hover .rmm-view-icon svg' => 'color: {{VALUE}}; fill: {{VALUE}}; stroke: {{VALUE}};',
                'body.light-theme {{WRAPPER}} .rmm-view-btn.rmm-btn-list:hover .rmm-view-icon' => 'color: {{VALUE}};',
                'body.light-theme {{WRAPPER}} .rmm-view-btn.rmm-btn-list:hover .rmm-view-icon svg' => 'color: {{VALUE}}; fill: {{VALUE}}; stroke: {{VALUE}};',
            ],
        
        ]);

        $this->add_control('dark_icon_hover_color', [
            'label' => __('رنگ آیکون در هاور (شب)', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [
                'body:not(.light-theme) {{WRAPPER}} .rmm-view-btn.rmm-btn-grid:hover .rmm-view-icon, body.dark-theme {{WRAPPER}} .rmm-view-btn.rmm-btn-grid:hover .rmm-view-icon' => 'color: {{VALUE}};',
                'body:not(.light-theme) {{WRAPPER}} .rmm-view-btn.rmm-btn-grid:hover .rmm-view-icon svg, body.dark-theme {{WRAPPER}} .rmm-view-btn.rmm-btn-grid:hover .rmm-view-icon svg' => 'color: {{VALUE}}; fill: {{VALUE}}; stroke: {{VALUE}};',
                'body:not(.light-theme) {{WRAPPER}} .rmm-view-btn.rmm-btn-list:hover .rmm-view-icon, body.dark-theme {{WRAPPER}} .rmm-view-btn.rmm-btn-list:hover .rmm-view-icon' => 'color: {{VALUE}};',
                'body:not(.light-theme) {{WRAPPER}} .rmm-view-btn.rmm-btn-list:hover .rmm-view-icon svg, body.dark-theme {{WRAPPER}} .rmm-view-btn.rmm-btn-list:hover .rmm-view-icon svg' => 'color: {{VALUE}}; fill: {{VALUE}}; stroke: {{VALUE}};',
            ],
        
        ]);

        $this->add_control('icon_active_color', [
            'label' => __('رنگ آیکون در حالت فعال (روز)', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [
                'body.light-theme {{WRAPPER}} .rmm-view-btn.rmm-btn-grid.is-active .rmm-view-icon' => 'color: {{VALUE}};',
                'body.light-theme {{WRAPPER}} .rmm-view-btn.rmm-btn-grid.is-active .rmm-view-icon svg' => 'color: {{VALUE}}; fill: {{VALUE}}; stroke: {{VALUE}};',
                'body.light-theme {{WRAPPER}} .rmm-view-btn.rmm-btn-list.is-active .rmm-view-icon' => 'color: {{VALUE}};',
                'body.light-theme {{WRAPPER}} .rmm-view-btn.rmm-btn-list.is-active .rmm-view-icon svg' => 'color: {{VALUE}}; fill: {{VALUE}}; stroke: {{VALUE}};',
            ],
        
        ]);

        $this->add_control('dark_icon_active_color', [
            'label' => __('رنگ آیکون در حالت فعال (شب)', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [
                'body:not(.light-theme) {{WRAPPER}} .rmm-view-btn.rmm-btn-grid.is-active .rmm-view-icon, body.dark-theme {{WRAPPER}} .rmm-view-btn.rmm-btn-grid.is-active .rmm-view-icon' => 'color: {{VALUE}};',
                'body:not(.light-theme) {{WRAPPER}} .rmm-view-btn.rmm-btn-grid.is-active .rmm-view-icon svg, body.dark-theme {{WRAPPER}} .rmm-view-btn.rmm-btn-grid.is-active .rmm-view-icon svg' => 'color: {{VALUE}}; fill: {{VALUE}}; stroke: {{VALUE}};',
                'body:not(.light-theme) {{WRAPPER}} .rmm-view-btn.rmm-btn-list.is-active .rmm-view-icon, body.dark-theme {{WRAPPER}} .rmm-view-btn.rmm-btn-list.is-active .rmm-view-icon' => 'color: {{VALUE}};',
                'body:not(.light-theme) {{WRAPPER}} .rmm-view-btn.rmm-btn-list.is-active .rmm-view-icon svg, body.dark-theme {{WRAPPER}} .rmm-view-btn.rmm-btn-list.is-active .rmm-view-icon svg' => 'color: {{VALUE}}; fill: {{VALUE}}; stroke: {{VALUE}};',
            ],
        
        ]);

        $this->end_controls_section();
    }


    /**
     * Register independent design controls for one view mode button.
     */
    private function register_mode_style_controls($mode, $label) {
        $selector = '{{WRAPPER}} .rmm-view-btn.rmm-btn-' . $mode;
        $icon_selector = $selector . ' .rmm-view-icon';

        $this->start_controls_section('section_style_' . $mode, [
            'label' => $label,
            'tab' => \Elementor\Controls_Manager::TAB_STYLE,
        ]);

        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), [
            'name' => $mode . '_typography',
            'selector' => $selector,
        
        ]);

        $this->add_responsive_control($mode . '_width', [
            'label' => __('عرض دکمه', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px', '%', 'em'],
            'range' => [
                'px' => ['min' => 20, 'max' => 400],
                '%' => ['min' => 10, 'max' => 100],
                'em' => ['min' => 1, 'max' => 30],
            ],
            'selectors' => [
                $selector => 'width: {{SIZE}}{{UNIT}};',
            ],
        ]);

        $this->add_responsive_control($mode . '_height', [
            'label' => __('حداقل ارتفاع دکمه', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px', 'em'],
            'range' => ['px' => ['min' => 20, 'max' => 160], 'em' => ['min' => 1, 'max' => 10]],
            'selectors' => [
                $selector => 'min-height: {{SIZE}}{{UNIT}};',
            ],
        ]);

        $this->add_responsive_control($mode . '_margin', [
            'label' => __('فاصله خارجی', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::DIMENSIONS,
            'size_units' => ['px', '%', 'em', 'rem'],
            'selectors' => [
                $selector => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
            ],
        ]);

        $this->add_responsive_control($mode . '_padding', [
            'label' => __('فاصله داخلی', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::DIMENSIONS,
            'size_units' => ['px', 'em', 'rem'],
            'selectors' => [
                $selector => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
            ],
        ]);

        $this->add_responsive_control($mode . '_radius', [
            'label' => __('گردی گوشه‌ها', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::DIMENSIONS,
            'size_units' => ['px', '%', 'em'],
            'selectors' => [
                $selector => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
            ],
        ]);

        $this->add_control($mode . '_text_color', [
            'label' => __('رنگ متن و آیکون (روز)', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [
                'body.light-theme ' . $selector => 'color: {{VALUE}};',
            ],
        ]);

        $this->add_control('dark_' . $mode . '_text_color', [
            'label' => __('رنگ متن و آیکون (شب)', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [
                'body.dark-theme ' . $selector => 'color: {{VALUE}};',
            ],
        ]);

        $this->add_control($mode . '_background', [
            'label' => __('رنگ پس‌زمینه (روز)', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [
                'body.light-theme ' . $selector => 'background-color: {{VALUE}};',
            ],
        ]);

        $this->add_control('dark_' . $mode . '_background', [
            'label' => __('رنگ پس‌زمینه (شب)', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [
                'body.dark-theme ' . $selector => 'background-color: {{VALUE}};',
            ],
        ]);

        $this->add_group_control(\Elementor\Group_Control_Border::get_type(), [
            'name' => $mode . '_border',
            'exclude' => ['color'],
            'selector' => $selector,
        ]);

        $this->add_control($mode . '_border_color', [
            'label' => __('رنگ حاشیه (روز)', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [
                'body.light-theme ' . $selector => 'border-color: {{VALUE}};',
            ],
        ]);

        $this->add_control('dark_' . $mode . '_border_color', [
            'label' => __('رنگ حاشیه (شب)', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [
                'body:not(.light-theme) ' . $selector . ', body.dark-theme ' . $selector => 'border-color: {{VALUE}};',
            ],
        ]);

        $this->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(), [
            'name' => $mode . '_shadow',
            'selector' => $selector,
        ]);

        $this->add_responsive_control($mode . '_icon_gap', [
            'label' => __('فاصله آیکون از متن', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px', 'em', 'rem'],
            'range' => [
                'px' => ['min' => 0, 'max' => 40],
                'em' => ['min' => 0, 'max' => 3],
                'rem' => ['min' => 0, 'max' => 3],
            ],
            'selectors' => [
                $selector => 'gap: {{SIZE}}{{UNIT}};',
            ],
        ]);

        $this->add_responsive_control($mode . '_icon_size', [
            'label' => __('اندازه آیکون', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px', 'em', 'rem'],
            'range' => [
                'px' => ['min' => 8, 'max' => 64],
                'em' => ['min' => 0.5, 'max' => 4],
                'rem' => ['min' => 0.5, 'max' => 4],
            ],
            'selectors' => [
                $icon_selector => 'font-size: {{SIZE}}{{UNIT}};',
                $icon_selector . ' svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
            ],
        ]);

        $this->add_control($mode . '_icon_color', [
            'label' => __('رنگ آیکون (روز)', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [
                'body.light-theme ' . $icon_selector => 'color: {{VALUE}};',
                'body.light-theme ' . $icon_selector . ' svg' => 'color: {{VALUE}}; fill: {{VALUE}}; stroke: {{VALUE}};',
            ],
        ]);

        $this->add_control('dark_' . $mode . '_icon_color', [
            'label' => __('رنگ آیکون (شب)', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => [
                'body.dark-theme ' . $icon_selector => 'color: {{VALUE}};',
                'body.dark-theme ' . $icon_selector . ' svg' => 'color: {{VALUE}}; fill: {{VALUE}}; stroke: {{VALUE}};',
            ],
        ]);

        $this->end_controls_section();
    }

    /**
     * Render an Elementor icon and remove stray numeric text appended after SVG markup.
     * Some custom SVG icon payloads contain a trailing standalone "1" which otherwise
     * becomes visible beside the icon in the frontend.
     */
    private function get_clean_icon_markup($icon) {
        $markup = \Elementor\Icons_Manager::render_icon($icon, ['aria-hidden' => 'true']);
        if (!is_string($markup) || $markup === '') {
            return '';
        }

        return preg_replace('/(<\/svg>)\s*1\s*$/', '$1', trim($markup));
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $target_selector = !empty($settings['target_selector']) ? trim($settings['target_selector']) : '.rmm-menu-widget-wrapper';
        $default_view = (($settings['default_view'] ?? 'grid') === 'list') ? 'list' : 'grid';
        $grid_value = trim((string) ($settings['grid_label'] ?? ''));
        $list_value = trim((string) ($settings['list_label'] ?? ''));
        $grid_label = ($grid_value !== '' && $grid_value !== 'شبکه‌ای')
            ? $grid_value
            : (class_exists('\\RMM\\I18n\\MultiLangManager') ? \RMM\I18n\MultiLangManager::get_ui_string('grid_view') : __('نمایش شبکه‌ای', 'fondogh-online-menu'));
        $list_label = ($list_value !== '' && $list_value !== 'لیستی')
            ? $list_value
            : (class_exists('\\RMM\\I18n\\MultiLangManager') ? \RMM\I18n\MultiLangManager::get_ui_string('list_view') : __('نمایش لیستی', 'fondogh-online-menu'));
        $show_grid_label = ($settings['show_grid_label'] ?? 'yes') === 'yes';
        $show_list_label = ($settings['show_list_label'] ?? 'yes') === 'yes';
        $show_grid_icon = ($settings['show_grid_icon'] ?? 'yes') === 'yes';
        $show_list_icon = ($settings['show_list_icon'] ?? 'yes') === 'yes';
        $grid_icon = $settings['grid_icon'] ?? [];
        $list_icon = $settings['list_icon'] ?? [];

        ?>
        <div class="rmm-view-switcher-widget">
            <div class="rmm-view-switcher rmm-standalone-view-switcher"
                 role="group"
                 aria-label="<?php esc_attr_e('تغییر نحوه نمایش غذاها', 'fondogh-online-menu'); ?>"
                 data-target="<?php echo esc_attr($target_selector); ?>"
                 data-default-view="<?php echo esc_attr($default_view); ?>">
                <button type="button" class="rmm-view-btn rmm-btn-grid rmm-icon-position-<?php echo esc_attr(in_array($settings['grid_icon_position'] ?? 'before', ['before', 'after', 'above', 'below'], true) ? $settings['grid_icon_position'] : 'before'); ?> <?php echo $default_view === 'grid' ? 'is-active' : ''; ?>"
                        data-view="grid" data-view-class="rmm-view-grid" aria-pressed="<?php echo $default_view === 'grid' ? 'true' : 'false'; ?>">
                    <?php if ($show_grid_icon) : ?>
                        <span class="rmm-view-icon" aria-hidden="true">
                            <?php
                            if (!empty($grid_icon['value'])) {
                                echo $this->get_clean_icon_markup($grid_icon);
                            }
                            ?>
                        </span>
                    <?php endif; ?>
                    <?php if ($show_grid_label) : ?><span class="rmm-view-text"><?php echo esc_html($grid_label); ?></span><?php endif; ?>
                </button>
                <button type="button" class="rmm-view-btn rmm-btn-list rmm-icon-position-<?php echo esc_attr(in_array($settings['list_icon_position'] ?? 'before', ['before', 'after', 'above', 'below'], true) ? $settings['list_icon_position'] : 'before'); ?> <?php echo $default_view === 'list' ? 'is-active' : ''; ?>"
                        data-view="list" data-view-class="rmm-view-list" aria-pressed="<?php echo $default_view === 'list' ? 'true' : 'false'; ?>">
                    <?php if ($show_list_icon) : ?>
                        <span class="rmm-view-icon" aria-hidden="true">
                            <?php
                            if (!empty($list_icon['value'])) {
                                echo $this->get_clean_icon_markup($list_icon);
                            }
                            ?>
                        </span>
                    <?php endif; ?>
                    <?php if ($show_list_label) : ?><span class="rmm-view-text"><?php echo esc_html($list_label); ?></span><?php endif; ?>
                </button>
            </div>
        </div>
        <?php
    }
}
