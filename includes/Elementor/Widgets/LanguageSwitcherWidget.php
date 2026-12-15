<?php
namespace RMM\Elementor\Widgets;

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('\Elementor\Widget_Base')) {
    return;
}

class LanguageSwitcherWidget extends \Elementor\Widget_Base {

    public function get_name() {
        return 'rmm_language_switcher';
    }

    public function get_title() {
        return __('انتخاب زبان منو (Language Switcher)', 'fondogh-online-menu');
    }

    public function get_icon() {
        return 'eicon-globe';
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
        // ==================== CONTENT TAB ==================== //
        $this->start_controls_section(
            'section_content',
            [
                'label' => __('تنظیمات انتخاب زبان', 'fondogh-online-menu'),
            ]
        );

        $this->add_control(
            'display_mode',
            [
                'label'   => __('حالت نمایش', 'fondogh-online-menu'),
                'type'    => \Elementor\Controls_Manager::SELECT,
                'default' => 'dropdown',
                'options' => [
                    'dropdown' => __('دراپ‌دان شناور (Dropdown Modal)', 'fondogh-online-menu'),
                    'pills'    => __('دکمه‌های کنار هم (Pills)', 'fondogh-online-menu'),
                ],
            ]
        );

        $this->add_control(
            'static_label',
            [
                'label'       => __('متن ثابت دکمه انتخاب زبان (اختیاری)', 'fondogh-online-menu'),
                'type'        => \Elementor\Controls_Manager::TEXT,
                'default'     => '',
                'placeholder' => __('مثلاً انتخاب زبان', 'fondogh-online-menu'),
                'description' => __('اگر این فیلد پر باشد، متن دکمه در همه زبان‌ها ثابت می‌ماند؛ در صورت خالی بودن، نام زبان فعال نمایش داده می‌شود.', 'fondogh-online-menu'),
                'condition'   => ['display_mode' => 'dropdown'],
            ]
        );

        $this->add_control(
            'show_globe_icon',
            [
                'label'        => __('نمایش آیکون کره زمین (Globe)', 'fondogh-online-menu'),
                'type'         => \Elementor\Controls_Manager::SWITCHER,
                'default'      => 'yes',
                'return_value' => 'yes',
            ]
        );

        $this->add_control(
            'globe_icon',
            [
                'label' => __('آیکون انتخاب زبان', 'fondogh-online-menu'),
                'type' => \Elementor\Controls_Manager::ICONS,
                'default' => ['value' => 'fas fa-globe', 'library' => 'fa-solid'],
                'condition' => ['show_globe_icon' => 'yes'],
            ]
        );

        $this->add_control(
            'show_flag',
            [
                'label'        => __('نمایش پرچم کشورها', 'fondogh-online-menu'),
                'type'         => \Elementor\Controls_Manager::SWITCHER,
                'default'      => 'no',
                'return_value' => 'yes',
            ]
        );

        $this->add_control(
            'show_arrow',
            [
                'label'        => __('نمایش فلش دراپ‌دان (Chevron)', 'fondogh-online-menu'),
                'type'         => \Elementor\Controls_Manager::SWITCHER,
                'default'      => 'yes',
                'return_value' => 'yes',
                'condition'    => [
                    'display_mode' => 'dropdown',
                ],
            ]
        );

        $this->add_control(
            'arrow_icon',
            [
                'label' => __('آیکون فلش دراپ‌دان', 'fondogh-online-menu'),
                'type' => \Elementor\Controls_Manager::ICONS,
                'default' => ['value' => 'fas fa-chevron-down', 'library' => 'fa-solid'],
                'condition' => ['display_mode' => 'dropdown', 'show_arrow' => 'yes'],
            ]
        );

        $this->add_control(
            'lang_name_format',
            [
                'label'   => __('فرمت نام زبان‌ها', 'fondogh-online-menu'),
                'type'    => \Elementor\Controls_Manager::SELECT,
                'default' => 'native',
                'options' => [
                    'native' => __('نام بومی (فارسی، English، Türkçe)', 'fondogh-online-menu'),
                    'name'   => __('نام انگلیسی (Persian, English, Turkish)', 'fondogh-online-menu'),
                    'code'   => __('کد کوتاه ۲ حرفی (FA, EN, TR)', 'fondogh-online-menu'),
                ],
            ]
        );

        $this->add_responsive_control(
            'align',
            [
                'label'     => __('تراز ویجت', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::CHOOSE,
                'options'   => [
                    'left'   => [
                        'title' => __('چپ', 'fondogh-online-menu'),
                        'icon'  => 'eicon-text-align-left',
                    ],
                    'center' => [
                        'title' => __('وسط', 'fondogh-online-menu'),
                        'icon'  => 'eicon-text-align-center',
                    ],
                    'right'  => [
                        'title' => __('راست', 'fondogh-online-menu'),
                        'icon'  => 'eicon-text-align-right',
                    ],
                ],
                'default'   => 'right',
                'selectors' => [
                    '{{WRAPPER}} .rmm-lang-widget-wrap' => 'text-align: {{VALUE}};',
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE TAB: TRIGGER BUTTON ==================== //
        $this->start_controls_section(
            'section_style_button',
            [
                'label' => __('استایل دکمه بازکننده (Trigger Button)', 'fondogh-online-menu'),
                'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name'     => 'button_typography',
                'label'    => __('تایپوگرافی دکمه', 'fondogh-online-menu'),
                'selector' => '{{WRAPPER}} .rmm-lang-trigger-btn',
            
            ]
        );

        $this->add_control(
            'button_text_color',
            [
                'label'     => __('رنگ متن دکمه (روز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-lang-trigger-btn' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_button_text_color',
            [
                'label'     => __('رنگ متن دکمه (شب)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-lang-trigger-btn, body.dark-theme {{WRAPPER}} .rmm-lang-trigger-btn' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control(
            'button_bg_color',
            [
                'label'     => __('رنگ پس‌زمینه دکمه (روز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'default'   => '#8b1e28',
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-lang-trigger-btn' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_button_bg_color',
            [
                'label'     => __('رنگ پس‌زمینه دکمه (شب)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'default'   => '#8b1e28',
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-lang-trigger-btn, body.dark-theme {{WRAPPER}} .rmm-lang-trigger-btn' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Border::get_type(),
            [
                'name'     => 'button_border',
                'exclude' => ['color'],
                'selector' => '{{WRAPPER}} .rmm-lang-trigger-btn',
            ]
        );

        $this->add_control(
                    'button_border_color',
                    [
                        'label' => __('رنگ حاشیه (روز)', 'fondogh-online-menu'),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'selectors' => [
                            'body.light-theme {{WRAPPER}} .rmm-lang-trigger-btn' => 'border-color: {{VALUE}};',
                        ],
                    ]
                );

        $this->add_control(
                    'dark_button_border_color',
                    [
                        'label' => __('رنگ حاشیه (شب)', 'fondogh-online-menu'),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'selectors' => [
                            'body:not(.light-theme) {{WRAPPER}} .rmm-lang-trigger-btn, body.dark-theme {{WRAPPER}} .rmm-lang-trigger-btn' => 'border-color: {{VALUE}};',
                        ],
                    ]
                );

        $this->add_responsive_control(
            'button_border_radius',
            [
                'label'      => __('گردی لبه (Border Radius)', 'fondogh-online-menu'),
                'type'       => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%'],
                'default'    => [
                    'top'      => 30,
                    'right'    => 30,
                    'bottom'   => 30,
                    'left'     => 30,
                    'unit'     => 'px',
                    'isLinked' => true,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .rmm-lang-trigger-btn' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'button_padding',
            [
                'label'      => __('فاصله داخلی (Padding)', 'fondogh-online-menu'),
                'type'       => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => ['px', 'em'],
                'default'    => [
                    'top'      => 8,
                    'right'    => 18,
                    'bottom'   => 8,
                    'left'     => 18,
                    'unit'     => 'px',
                    'isLinked' => false,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .rmm-lang-trigger-btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'button_shadow',
                'selector' => '{{WRAPPER}} .rmm-lang-trigger-btn',
            ]
        );

        $this->add_responsive_control(
            'icon_size',
            [
                'label'      => __('اندازه آیکون کره زمین / پرچم', 'fondogh-online-menu'),
                'type'       => \Elementor\Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range'      => [
                    'px' => [
                        'min' => 12,
                        'max' => 36,
                    ],
                ],
                'default'    => [
                    'unit' => 'px',
                    'size' => 18,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .rmm-lang-icon' => 'font-size: {{SIZE}}{{UNIT}}; width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_control(
            'icon_color',
            [
                'label'     => __('رنگ آیکون کره زمین (روز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'default'   => '#eab308',
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-lang-icon-globe' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_icon_color',
            [
                'label'     => __('رنگ آیکون کره زمین (شب)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'default'   => '#eab308',
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-lang-icon-globe, body.dark-theme {{WRAPPER}} .rmm-lang-icon-globe' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        // Independent responsive placement for each icon around the language label.
        foreach ([
            'globe_icon_position' => ['label' => __('جایگاه آیکون کره زمین', 'fondogh-online-menu'), 'selector' => '{{WRAPPER}} .rmm-lang-icon-globe'],
            'flag_icon_position'  => ['label' => __('جایگاه آیکون پرچم', 'fondogh-online-menu'), 'selector' => '{{WRAPPER}} .rmm-lang-flag-icon, {{WRAPPER}} .rmm-lang-flag-mini'],
            'arrow_icon_position' => ['label' => __('جایگاه آیکون فلش', 'fondogh-online-menu'), 'selector' => '{{WRAPPER}} .rmm-lang-chevron'],
        ] as $control_name => $config) {
            $this->add_responsive_control($control_name, [
                'label' => $config['label'],
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => '3',
                'options' => [
                    '3' => __('سمت راست متن', 'fondogh-online-menu'),
                    '1' => __('سمت چپ متن', 'fondogh-online-menu'),
                ],
                'selectors' => [
                    $config['selector'] => 'order: {{VALUE}};',
                ],
            ]);
        }

        // Responsive icon sizing and independent icon colors for light/dark and hover states.
        $this->add_responsive_control('globe_icon_size', [
            'label' => __('اندازه آیکون کره زمین', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px', 'em'],
            'range' => ['px' => ['min' => 10, 'max' => 40], 'em' => ['min' => 0.6, 'max' => 2.5, 'step' => 0.1]],
            'selectors' => [
                '{{WRAPPER}} .rmm-lang-icon-globe' => 'font-size: {{SIZE}}{{UNIT}};',
                '{{WRAPPER}} .rmm-lang-icon-globe svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
            ],
        ]);
        $this->add_responsive_control('flag_icon_size', [
            'label' => __('اندازه آیکون پرچم', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px', 'em'],
            'range' => ['px' => ['min' => 10, 'max' => 40], 'em' => ['min' => 0.6, 'max' => 2.5, 'step' => 0.1]],
            'selectors' => [
                '{{WRAPPER}} .rmm-lang-flag-icon, {{WRAPPER}} .rmm-lang-flag-mini' => 'font-size: {{SIZE}}{{UNIT}};',
            ],
        ]);
        $this->add_responsive_control('arrow_icon_size', [
            'label' => __('اندازه آیکون فلش', 'fondogh-online-menu'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px', 'em'],
            'range' => ['px' => ['min' => 8, 'max' => 32], 'em' => ['min' => 0.6, 'max' => 2, 'step' => 0.1]],
            'selectors' => [
                '{{WRAPPER}} .rmm-lang-chevron' => 'font-size: {{SIZE}}{{UNIT}};',
            ],
        ]);
        foreach ([
            'globe_icon_color' => ['label' => __('رنگ آیکون کره زمین (روز)', 'fondogh-online-menu'), 'selector' => 'body.light-theme {{WRAPPER}} .rmm-lang-icon-globe'],
            'dark_globe_icon_color' => ['label' => __('رنگ آیکون کره زمین (شب)', 'fondogh-online-menu'), 'selector' => 'body:not(.light-theme) {{WRAPPER}} .rmm-lang-icon-globe, body.dark-theme {{WRAPPER}} .rmm-lang-icon-globe'],
            'flag_icon_color' => ['label' => __('رنگ آیکون پرچم (روز)', 'fondogh-online-menu'), 'selector' => 'body.light-theme {{WRAPPER}} .rmm-lang-flag-icon, body.light-theme {{WRAPPER}} .rmm-lang-flag-mini'],
            'dark_flag_icon_color' => ['label' => __('رنگ آیکون پرچم (شب)', 'fondogh-online-menu'), 'selector' => 'body:not(.light-theme) {{WRAPPER}} .rmm-lang-flag-icon, body:not(.light-theme) {{WRAPPER}} .rmm-lang-flag-mini, body.dark-theme {{WRAPPER}} .rmm-lang-flag-icon, body.dark-theme {{WRAPPER}} .rmm-lang-flag-mini'],
            'arrow_icon_color' => ['label' => __('رنگ آیکون فلش (روز)', 'fondogh-online-menu'), 'selector' => 'body.light-theme {{WRAPPER}} .rmm-lang-chevron'],
            'dark_arrow_icon_color' => ['label' => __('رنگ آیکون فلش (شب)', 'fondogh-online-menu'), 'selector' => 'body:not(.light-theme) {{WRAPPER}} .rmm-lang-chevron, body.dark-theme {{WRAPPER}} .rmm-lang-chevron'],
            'globe_icon_hover_color' => ['label' => __('رنگ کره زمین هنگام هاور (روز)', 'fondogh-online-menu'), 'selector' => 'body.light-theme {{WRAPPER}} .rmm-lang-trigger-btn:hover .rmm-lang-icon-globe'],
            'dark_globe_icon_hover_color' => ['label' => __('رنگ کره زمین هنگام هاور (شب)', 'fondogh-online-menu'), 'selector' => 'body:not(.light-theme) {{WRAPPER}} .rmm-lang-trigger-btn:hover .rmm-lang-icon-globe, body.dark-theme {{WRAPPER}} .rmm-lang-trigger-btn:hover .rmm-lang-icon-globe'],
            'flag_icon_hover_color' => ['label' => __('رنگ پرچم هنگام هاور (روز)', 'fondogh-online-menu'), 'selector' => 'body.light-theme {{WRAPPER}} .rmm-lang-trigger-btn:hover .rmm-lang-flag-icon'],
            'dark_flag_icon_hover_color' => ['label' => __('رنگ پرچم هنگام هاور (شب)', 'fondogh-online-menu'), 'selector' => 'body:not(.light-theme) {{WRAPPER}} .rmm-lang-trigger-btn:hover .rmm-lang-flag-icon, body.dark-theme {{WRAPPER}} .rmm-lang-trigger-btn:hover .rmm-lang-flag-icon'],
            'arrow_icon_hover_color' => ['label' => __('رنگ فلش هنگام هاور (روز)', 'fondogh-online-menu'), 'selector' => 'body.light-theme {{WRAPPER}} .rmm-lang-trigger-btn:hover .rmm-lang-chevron'],
            'dark_arrow_icon_hover_color' => ['label' => __('رنگ فلش هنگام هاور (شب)', 'fondogh-online-menu'), 'selector' => 'body:not(.light-theme) {{WRAPPER}} .rmm-lang-trigger-btn:hover .rmm-lang-chevron, body.dark-theme {{WRAPPER}} .rmm-lang-trigger-btn:hover .rmm-lang-chevron'],
        ] as $control_name => $config) {
            $this->add_control($control_name, [
                'label' => $config['label'],
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [$config['selector'] => 'color: {{VALUE}}; fill: {{VALUE}};'],
            ]);
        }

        $this->add_control(
            'button_hover_bg',
            [
                'label'     => __('پس‌زمینه دکمه هنگام هاور (روز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-lang-trigger-btn:hover' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_button_hover_bg',
            [
                'label'     => __('پس‌زمینه دکمه هنگام هاور (شب)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-lang-trigger-btn:hover, body.dark-theme {{WRAPPER}} .rmm-lang-trigger-btn:hover' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control(
            'button_hover_color',
            [
                'label'     => __('رنگ متن دکمه هنگام هاور (روز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-lang-trigger-btn:hover' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_button_hover_color',
            [
                'label'     => __('رنگ متن دکمه هنگام هاور (شب)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-lang-trigger-btn:hover, body.dark-theme {{WRAPPER}} .rmm-lang-trigger-btn:hover' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control(
            'button_focus_ring',
            [
                'label'     => __('رنگ فوکوس صفحه‌کلید دکمه (روز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-lang-trigger-btn:focus-visible' => 'outline: 2px solid {{VALUE}}; outline-offset: 3px;',
                ],
            
            ]
        );

        $this->add_control('dark_button_focus_ring',
            [
                'label'     => __('رنگ فوکوس صفحه‌کلید دکمه (شب)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-lang-trigger-btn:focus-visible, body.dark-theme {{WRAPPER}} .rmm-lang-trigger-btn:focus-visible' => 'outline: 2px solid {{VALUE}}; outline-offset: 3px;',
                ],
            
            ]
        );

        $this->add_responsive_control(
            'button_content_gap',
            [
                'label'      => __('فاصله متن، پرچم و آیکون', 'fondogh-online-menu'),
                'type'       => \Elementor\Controls_Manager::SLIDER,
                'size_units' => ['px', 'em'],
                'range'      => [
                    'px' => ['min' => 0, 'max' => 28],
                    'em' => ['min' => 0, 'max' => 2, 'step' => 0.1],
                ],
                'selectors' => [
                    '{{WRAPPER}} .rmm-lang-trigger-btn' => 'gap: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE TAB: DROPDOWN MENU ==================== //
        $this->start_controls_section(
            'section_style_dropdown',
            [
                'label'     => __('استایل باکس منوی دراپ‌دان (Dropdown Box)', 'fondogh-online-menu'),
                'tab'       => \Elementor\Controls_Manager::TAB_STYLE,
                'condition' => [
                    'display_mode' => 'dropdown',
                ],
            ]
        );

        $this->add_control(
            'dropdown_bg_color',
            [
                'label'     => __('رنگ پس‌زمینه منو (روز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-lang-dropdown-panel' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_dropdown_bg_color',
            [
                'label'     => __('رنگ پس‌زمینه منو (شب)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-lang-dropdown-panel, body.dark-theme {{WRAPPER}} .rmm-lang-dropdown-panel' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_responsive_control(
            'dropdown_width',
            [
                'label'      => __('حداقل عرض باکس منو (Min-Width)', 'fondogh-online-menu'),
                'type'       => \Elementor\Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range'      => [
                    'px' => [
                        'min' => 120,
                        'max' => 300,
                    ],
                ],
                'default'    => [
                    'unit' => 'px',
                    'size' => 160,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .rmm-lang-dropdown-panel' => 'min-width: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Border::get_type(),
            [
                'name'     => 'dropdown_border',
                'exclude' => ['color'],
                'selector' => '{{WRAPPER}} .rmm-lang-dropdown-panel',
            ]
        );

        $this->add_control(
                    'dropdown_border_color',
                    [
                        'label' => __('رنگ حاشیه (روز)', 'fondogh-online-menu'),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'selectors' => [
                            'body.light-theme {{WRAPPER}} .rmm-lang-dropdown-panel' => 'border-color: {{VALUE}};',
                        ],
                    ]
                );

        $this->add_control(
                    'dark_dropdown_border_color',
                    [
                        'label' => __('رنگ حاشیه (شب)', 'fondogh-online-menu'),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'selectors' => [
                            'body:not(.light-theme) {{WRAPPER}} .rmm-lang-dropdown-panel, body.dark-theme {{WRAPPER}} .rmm-lang-dropdown-panel' => 'border-color: {{VALUE}};',
                        ],
                    ]
                );

        $this->add_responsive_control(
            'dropdown_border_radius',
            [
                'label'      => __('گردی لبه منو (Border Radius)', 'fondogh-online-menu'),
                'type'       => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%'],
                'default'    => [
                    'top'      => 16,
                    'right'    => 16,
                    'bottom'   => 16,
                    'left'     => 16,
                    'unit'     => 'px',
                    'isLinked' => true,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .rmm-lang-dropdown-panel' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'dropdown_shadow',
                'selector' => '{{WRAPPER}} .rmm-lang-dropdown-panel',
            ]
        );

        // Header / Active Language Item in Dropdown
        $this->add_control(
            'active_item_heading',
            [
                'label'     => __('استایل زبان فعال در بالای منو', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->add_control(
            'active_item_bg',
            [
                'label'     => __('رنگ پس‌زمینه زبان فعال (روز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'default'   => '#fef3c7',
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-lang-dropdown-item.is-active' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_active_item_bg',
            [
                'label'     => __('رنگ پس‌زمینه زبان فعال (شب)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'default'   => '#fef3c7',
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-lang-dropdown-item.is-active, body.dark-theme {{WRAPPER}} .rmm-lang-dropdown-item.is-active' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control(
            'active_item_color',
            [
                'label'     => __('رنگ متن زبان فعال (روز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'default'   => '#0f172a',
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-lang-dropdown-item.is-active' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_active_item_color',
            [
                'label'     => __('رنگ متن زبان فعال (شب)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'default'   => '#0f172a',
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-lang-dropdown-item.is-active, body.dark-theme {{WRAPPER}} .rmm-lang-dropdown-item.is-active' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control(
            'active_checkmark_color',
            [
                'label'     => __('رنگ تیک انتخاب (✓) (روز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'default'   => '#991b1b',
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-lang-check-icon' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_active_checkmark_color',
            [
                'label'     => __('رنگ تیک انتخاب (✓) (شب)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'default'   => '#991b1b',
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-lang-check-icon, body.dark-theme {{WRAPPER}} .rmm-lang-check-icon' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        // Inactive Language Items
        $this->add_control(
            'inactive_item_heading',
            [
                'label'     => __('استایل سایر زبان‌ها در منو', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->add_control(
            'item_text_color',
            [
                'label'     => __('رنگ متن زبان‌ها (روز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'default'   => '#334155',
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-lang-dropdown-item:not(.is-active)' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_item_text_color',
            [
                'label'     => __('رنگ متن زبان‌ها (شب)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'default'   => '#334155',
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-lang-dropdown-item:not(.is-active), body.dark-theme {{WRAPPER}} .rmm-lang-dropdown-item:not(.is-active)' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control(
            'item_hover_bg',
            [
                'label'     => __('رنگ پس‌زمینه هاور (روز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'default'   => '#f8fafc',
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-lang-dropdown-item:not(.is-active):hover' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_item_hover_bg',
            [
                'label'     => __('رنگ پس‌زمینه هاور (شب)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'default'   => '#f8fafc',
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-lang-dropdown-item:not(.is-active):hover, body.dark-theme {{WRAPPER}} .rmm-lang-dropdown-item:not(.is-active):hover' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control(
            'item_hover_color',
            [
                'label'     => __('رنگ متن هاور (روز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'default'   => '#0284c7',
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-lang-dropdown-item:not(.is-active):hover' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_item_hover_color',
            [
                'label'     => __('رنگ متن هاور (شب)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'default'   => '#0284c7',
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-lang-dropdown-item:not(.is-active):hover, body.dark-theme {{WRAPPER}} .rmm-lang-dropdown-item:not(.is-active):hover' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name'     => 'dropdown_item_typography',
                'label'    => __('تایپوگرافی گزینه‌های زبان', 'fondogh-online-menu'),
                'selector' => '{{WRAPPER}} .rmm-lang-dropdown-item',
            
            ]
        );

        $this->add_responsive_control(
            'dropdown_panel_padding',
            [
                'label'      => __('فاصله داخلی منوی زبان', 'fondogh-online-menu'),
                'type'       => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => ['px', 'em'],
                'selectors'  => [
                    '{{WRAPPER}} .rmm-lang-dropdown-panel' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'dropdown_item_padding',
            [
                'label'      => __('فاصله داخلی گزینه زبان', 'fondogh-online-menu'),
                'type'       => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => ['px', 'em'],
                'selectors'  => [
                    '{{WRAPPER}} .rmm-lang-dropdown-item' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'dropdown_item_gap',
            [
                'label'      => __('فاصله پرچم و نام زبان', 'fondogh-online-menu'),
                'type'       => \Elementor\Controls_Manager::SLIDER,
                'size_units' => ['px', 'em'],
                'range'      => [
                    'px' => ['min' => 0, 'max' => 24],
                    'em' => ['min' => 0, 'max' => 2, 'step' => 0.1],
                ],
                'selectors' => [
                    '{{WRAPPER}} .rmm-lang-dropdown-item' => 'gap: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'dropdown_item_radius',
            [
                'label'      => __('گردی گوشه گزینه‌های زبان', 'fondogh-online-menu'),
                'type'       => \Elementor\Controls_Manager::SLIDER,
                'size_units' => ['px', '%'],
                'range'      => [
                    'px' => ['min' => 0, 'max' => 30],
                    '%'  => ['min' => 0, 'max' => 50],
                ],
                'selectors' => [
                    '{{WRAPPER}} .rmm-lang-dropdown-item' => 'border-radius: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_control(
            'item_focus_bg',
            [
                'label'     => __('پس‌زمینه گزینه هنگام فوکوس صفحه‌کلید (روز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-lang-dropdown-item:focus-visible' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_item_focus_bg',
            [
                'label'     => __('پس‌زمینه گزینه هنگام فوکوس صفحه‌کلید (شب)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-lang-dropdown-item:focus-visible, body.dark-theme {{WRAPPER}} .rmm-lang-dropdown-item:focus-visible' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control(
            'item_focus_color',
            [
                'label'     => __('رنگ متن گزینه هنگام فوکوس صفحه‌کلید (روز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-lang-dropdown-item:focus-visible' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_item_focus_color',
            [
                'label'     => __('رنگ متن گزینه هنگام فوکوس صفحه‌کلید (شب)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-lang-dropdown-item:focus-visible, body.dark-theme {{WRAPPER}} .rmm-lang-dropdown-item:focus-visible' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->end_controls_section();

        $this->start_controls_section(
            'section_style_pills',
            [
                'label'     => __('استایل نمایش دکمه‌ای زبان‌ها (Pills)', 'fondogh-online-menu'),
                'tab'       => \Elementor\Controls_Manager::TAB_STYLE,
                'condition' => [
                    'display_mode' => 'pills',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name'     => 'pill_typography',
                'label'    => __('تایپوگرافی زبان‌ها', 'fondogh-online-menu'),
                'selector' => '{{WRAPPER}} .rmm-lang-pill-item',
            
            ]
        );

        $this->add_responsive_control(
            'pills_gap',
            [
                'label'      => __('فاصله بین دکمه‌های زبان', 'fondogh-online-menu'),
                'type'       => \Elementor\Controls_Manager::SLIDER,
                'size_units' => ['px', 'em'],
                'range'      => [
                    'px' => ['min' => 0, 'max' => 32],
                    'em' => ['min' => 0, 'max' => 2, 'step' => 0.1],
                ],
                'selectors' => [
                    '{{WRAPPER}} .rmm-lang-pills-component' => 'gap: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'pill_padding',
            [
                'label'      => __('فاصله داخلی دکمه زبان', 'fondogh-online-menu'),
                'type'       => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => ['px', 'em'],
                'selectors'  => [
                    '{{WRAPPER}} .rmm-lang-pill-item' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'pill_radius',
            [
                'label'      => __('گردی گوشه دکمه زبان', 'fondogh-online-menu'),
                'type'       => \Elementor\Controls_Manager::SLIDER,
                'size_units' => ['px', '%'],
                'range'      => [
                    'px' => ['min' => 0, 'max' => 40],
                    '%'  => ['min' => 0, 'max' => 50],
                ],
                'selectors' => [
                    '{{WRAPPER}} .rmm-lang-pill-item' => 'border-radius: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_control(
            'pill_bg',
            [
                'label'     => __('پس‌زمینه دکمه زبان (روز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-lang-pill-item:not(.is-active)' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_pill_bg',
            [
                'label'     => __('پس‌زمینه دکمه زبان (شب)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-lang-pill-item:not(.is-active), body.dark-theme {{WRAPPER}} .rmm-lang-pill-item:not(.is-active)' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control(
            'pill_text_color',
            [
                'label'     => __('رنگ متن دکمه زبان (روز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-lang-pill-item:not(.is-active)' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_pill_text_color',
            [
                'label'     => __('رنگ متن دکمه زبان (شب)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-lang-pill-item:not(.is-active), body.dark-theme {{WRAPPER}} .rmm-lang-pill-item:not(.is-active)' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control(
            'pill_hover_bg',
            [
                'label'     => __('پس‌زمینه دکمه زبان هنگام هاور (روز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-lang-pill-item:not(.is-active):hover' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_pill_hover_bg',
            [
                'label'     => __('پس‌زمینه دکمه زبان هنگام هاور (شب)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-lang-pill-item:not(.is-active):hover, body.dark-theme {{WRAPPER}} .rmm-lang-pill-item:not(.is-active):hover' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control(
            'pill_hover_color',
            [
                'label'     => __('رنگ متن دکمه زبان هنگام هاور (روز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-lang-pill-item:not(.is-active):hover' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_pill_hover_color',
            [
                'label'     => __('رنگ متن دکمه زبان هنگام هاور (شب)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-lang-pill-item:not(.is-active):hover, body.dark-theme {{WRAPPER}} .rmm-lang-pill-item:not(.is-active):hover' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control(
            'pill_active_bg',
            [
                'label'     => __('پس‌زمینه زبان فعال (روز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-lang-pill-item.is-active' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_pill_active_bg',
            [
                'label'     => __('پس‌زمینه زبان فعال (شب)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-lang-pill-item.is-active, body.dark-theme {{WRAPPER}} .rmm-lang-pill-item.is-active' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control(
            'pill_active_color',
            [
                'label'     => __('رنگ متن زبان فعال (روز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-lang-pill-item.is-active' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_pill_active_color',
            [
                'label'     => __('رنگ متن زبان فعال (شب)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-lang-pill-item.is-active, body.dark-theme {{WRAPPER}} .rmm-lang-pill-item.is-active' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control(
            'pill_focus_ring',
            [
                'label'     => __('رنگ فوکوس صفحه‌کلید دکمه زبان (روز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-lang-pill-item:focus-visible' => 'outline: 2px solid {{VALUE}}; outline-offset: 2px;',
                ],
            
            ]
        );

        $this->add_control('dark_pill_focus_ring',
            [
                'label'     => __('رنگ فوکوس صفحه‌کلید دکمه زبان (شب)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-lang-pill-item:focus-visible, body.dark-theme {{WRAPPER}} .rmm-lang-pill-item:focus-visible' => 'outline: 2px solid {{VALUE}}; outline-offset: 2px;',
                ],
            
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Border::get_type(),
            [
                'name'     => 'pill_border',
                'label'    => __('حاشیه دکمه‌های زبان (روز)', 'fondogh-online-menu'),
                'exclude' => ['color'],
                'selector' => '{{WRAPPER}} .rmm-lang-pill-item',
            ]
        );

        $this->add_control(
                    'pill_border_color',
                    [
                        'label' => __('رنگ حاشیه (روز)', 'fondogh-online-menu'),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'selectors' => [
                            'body.light-theme {{WRAPPER}} .rmm-lang-pill-item' => 'border-color: {{VALUE}};',
                        ],
                    ]
                );

        $this->add_control(
                    'dark_pill_border_color',
                    [
                        'label' => __('رنگ حاشیه (شب)', 'fondogh-online-menu'),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'selectors' => [
                            'body:not(.light-theme) {{WRAPPER}} .rmm-lang-pill-item, body.dark-theme {{WRAPPER}} .rmm-lang-pill-item' => 'border-color: {{VALUE}};',
                        ],
                    ]
                );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();

        if (!class_exists('\RMM\I18n\MultiLangManager')) {
            return;
        }

        $enabled_langs = \RMM\I18n\MultiLangManager::get_enabled_languages();
        if (count($enabled_langs) < 2) {
            return;
        }

        $current_lang = \RMM\I18n\MultiLangManager::get_current_language();
        $curr_data = $enabled_langs[$current_lang] ?? $enabled_langs['fa'] ?? reset($enabled_langs);

        $format = $settings['lang_name_format'] ?? 'native';
        $curr_label = ($format === 'code') ? strtoupper($current_lang) : (($format === 'name') ? $curr_data['name'] : $curr_data['native']);
        $static_label = trim((string) ($settings['static_label'] ?? ''));
        $trigger_label = ($static_label !== '') ? $static_label : $curr_label;

        $show_globe = ($settings['show_globe_icon'] === 'yes');
        $show_flag  = ($settings['show_flag'] === 'yes');
        $show_arrow = ($settings['show_arrow'] === 'yes');
        $mode       = $settings['display_mode'] ?? 'dropdown';

        // Enqueue frontend scripts & styles
        wp_enqueue_style('rmm-frontend-menu');
        wp_enqueue_script('rmm-frontend-menu');
        ?>
        <div class="rmm-lang-widget-wrap" dir="<?php echo in_array(strtolower(substr($current_lang, 0, 2)), ['fa', 'ar', 'ur', 'he'], true) ? 'rtl' : 'ltr'; ?>">
            <?php if ($mode === 'dropdown') : ?>
                <div class="rmm-lang-dropdown-component" data-current="<?php echo esc_attr($current_lang); ?>">
                    <button type="button" class="rmm-lang-trigger-btn" dir="<?php echo in_array(strtolower(substr($current_lang, 0, 2)), ['fa', 'ar', 'ur', 'he'], true) ? 'rtl' : 'ltr'; ?>" aria-haspopup="true" aria-expanded="false" title="<?php esc_attr_e('انتخاب زبان منو', 'fondogh-online-menu'); ?>">
                        <span class="rmm-lang-btn-text"><?php echo esc_html($trigger_label); ?></span>

                        <?php if ($show_flag) : ?>
                            <span class="rmm-lang-icon rmm-lang-flag-icon"><?php echo esc_html($curr_data['flag']); ?></span>
                        <?php endif; ?>

                        <?php if ($show_globe) : ?>
                            <span class="rmm-lang-icon rmm-lang-icon-globe"><?php if (!empty($settings['globe_icon']['value'])) { \Elementor\Icons_Manager::render_icon($settings['globe_icon'], ['aria-hidden' => 'true']); } ?></span>
                        <?php endif; ?>

                        <?php if ($show_arrow) : ?>
                            <span class="rmm-lang-chevron"><?php if (!empty($settings['arrow_icon']['value'])) { \Elementor\Icons_Manager::render_icon($settings['arrow_icon'], ['aria-hidden' => 'true']); } ?></span>
                        <?php endif; ?>
                    </button>

                    <div class="rmm-lang-dropdown-panel" role="menu">
                        <!-- Active Language Item (Pinned at top like screenshot) -->
                        <div class="rmm-lang-dropdown-item is-active" role="menuitem" data-lang="<?php echo esc_attr($current_lang); ?>">
                            <span class="rmm-lang-check-icon">✓</span>
                            <?php if ($show_flag) : ?>
                                <span class="rmm-lang-flag-mini"><?php echo esc_html($curr_data['flag']); ?></span>
                            <?php endif; ?>
                            <span class="rmm-lang-item-label"><?php echo esc_html($curr_label); ?></span>
                        </div>

                        <!-- Other Available Languages -->
                        <?php foreach ($enabled_langs as $code => $data) : ?>
                            <?php
                            if ($code === $current_lang) continue;
                            $label = ($format === 'code') ? strtoupper($code) : (($format === 'name') ? $data['name'] : $data['native']);
                            $target_url = add_query_arg('lang', $code);
                            ?>
                            <a href="<?php echo esc_url($target_url); ?>" class="rmm-lang-dropdown-item" role="menuitem" data-lang="<?php echo esc_attr($code); ?>">
                                <?php if ($show_flag) : ?>
                                    <span class="rmm-lang-flag-mini"><?php echo esc_html($data['flag']); ?></span>
                                <?php endif; ?>
                                <span class="rmm-lang-item-label"><?php echo esc_html($label); ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <script>
                (function() {
                    function initRmmLangSwitcher() {
                        var buttons = document.querySelectorAll('.rmm-lang-trigger-btn');
                        buttons.forEach(function(btn) {
                            if (btn.dataset.rmmBound) return;
                            btn.dataset.rmmBound = 'true';
                            btn.addEventListener('click', function(e) {
                                e.preventDefault();
                                e.stopPropagation();
                                var comp = btn.closest('.rmm-lang-dropdown-component');
                                if (!comp) return;
                                var isOpen = comp.classList.toggle('is-open');
                                btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                                document.querySelectorAll('.rmm-lang-dropdown-component.is-open').forEach(function(other) {
                                    if (other !== comp) {
                                        other.classList.remove('is-open');
                                        var otherBtn = other.querySelector('.rmm-lang-trigger-btn');
                                        if (otherBtn) otherBtn.setAttribute('aria-expanded', 'false');
                                    }
                                });
                            });
                        });
                    }

                    if (document.readyState === 'loading') {
                        document.addEventListener('DOMContentLoaded', initRmmLangSwitcher);
                    } else {
                        initRmmLangSwitcher();
                    }

                    if (!window.__rmmLangGlobalBound) {
                        window.__rmmLangGlobalBound = true;
                        document.addEventListener('click', function(e) {
                            if (!e.target.closest('.rmm-lang-dropdown-component')) {
                                document.querySelectorAll('.rmm-lang-dropdown-component.is-open').forEach(function(c) {
                                    c.classList.remove('is-open');
                                    var b = c.querySelector('.rmm-lang-trigger-btn');
                                    if (b) b.setAttribute('aria-expanded', 'false');
                                });
                            }
                        });
                        document.addEventListener('keydown', function(e) {
                            if (e.key === 'Escape' || e.keyCode === 27) {
                                document.querySelectorAll('.rmm-lang-dropdown-component.is-open').forEach(function(c) {
                                    c.classList.remove('is-open');
                                    var b = c.querySelector('.rmm-lang-trigger-btn');
                                    if (b) b.setAttribute('aria-expanded', 'false');
                                });
                            }
                        });
                    }
                })();
                </script>
            <?php else : ?>
                <!-- Horizontal Pills Mode -->
                <div class="rmm-lang-pills-component">
                    <?php foreach ($enabled_langs as $code => $data) : ?>
                        <?php
                        $isActive = ($code === $current_lang) ? 'is-active' : '';
                        $label = ($format === 'code') ? strtoupper($code) : (($format === 'name') ? $data['name'] : $data['native']);
                        $target_url = add_query_arg('lang', $code);
                        ?>
                        <a href="<?php echo esc_url($target_url); ?>" class="rmm-lang-pill-item <?php echo esc_attr($isActive); ?>" data-lang="<?php echo esc_attr($code); ?>">
                            <?php if ($show_flag) : ?>
                                <span class="rmm-lang-flag-mini"><?php echo esc_html($data['flag']); ?></span>
                            <?php endif; ?>
                            <span class="rmm-lang-item-label"><?php echo esc_html($label); ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }
}
