<?php
namespace RMM\Elementor\Widgets;

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('\Elementor\Widget_Base')) {
    return;
}

class BranchSelectorWidget extends \Elementor\Widget_Base {

    public function get_name() {
        return 'rmm_branch_selector';
    }

    public function get_title() {
        return __('انتخابگر شعبه و هدر رستوران', 'fondogh-online-menu');
    }

    public function get_icon() {
        return 'eicon-map-pin';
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
                'label' => __('تنظیمات هدر و شعبه', 'fondogh-online-menu'),
            ]
        );

        $this->add_control(
            'show_status',
            [
                'label'        => __('نمایش وضعیت باز/بسته بودن شعبه', 'fondogh-online-menu'),
                'type'         => \Elementor\Controls_Manager::SWITCHER,
                'default'      => 'yes',
                'return_value' => 'yes',
            ]
        );

        $this->add_control(
            'show_table',
            [
                'label'        => __('نمایش شماره میز (در حالت سفارش حضوری)', 'fondogh-online-menu'),
                'type'         => \Elementor\Controls_Manager::SWITCHER,
                'default'      => 'yes',
                'return_value' => 'yes',
            ]
        );

        $this->add_control(
            'show_lang',
            [
                'label'        => __('نمایش سوئیچر زبان (فارسی / English)', 'fondogh-online-menu'),
                'type'         => \Elementor\Controls_Manager::SWITCHER,
                'default'      => 'yes',
                'return_value' => 'yes',
            ]
        );

        $this->add_control(
            'show_branch_icon',
            [
                'label' => __('نمایش آیکون شعبه', 'fondogh-online-menu'),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => 'yes',
                'return_value' => 'yes',
            ]
        );

        $this->add_control(
            'branch_icon',
            [
                'label' => __('آیکون شعبه', 'fondogh-online-menu'),
                'type' => \Elementor\Controls_Manager::ICONS,
                'default' => ['value' => 'fas fa-map-marker-alt', 'library' => 'fa-solid'],
                'condition' => ['show_branch_icon' => 'yes'],
            ]
        );

        $this->add_control(
            'show_table_icon',
            [
                'label' => __('نمایش آیکون شماره میز', 'fondogh-online-menu'),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => 'yes',
                'return_value' => 'yes',
                'condition' => ['show_table' => 'yes'],
            ]
        );

        $this->add_control(
            'table_icon',
            [
                'label' => __('آیکون شماره میز', 'fondogh-online-menu'),
                'type' => \Elementor\Controls_Manager::ICONS,
                'default' => ['value' => 'fas fa-utensils', 'library' => 'fa-solid'],
                'condition' => ['show_table' => 'yes', 'show_table_icon' => 'yes'],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE TAB ==================== //

        // 1. Container Style
        $this->start_controls_section(
            'section_style_header_container',
            [
                'label' => __('استایل کادر هدر', 'fondogh-online-menu'),
                'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'header_bg_color',
            [
                'label'     => __('رنگ پس‌زمینه هدر (روز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-branch-header-bar' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_header_bg_color',
            [
                'label'     => __('رنگ پس‌زمینه هدر (شب)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-branch-header-bar, body.dark-theme {{WRAPPER}} .rmm-branch-header-bar' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Border::get_type(),
            [
                'name'     => 'header_border',
                'exclude' => ['color'],
                'selector' => '{{WRAPPER}} .rmm-branch-header-bar',
            ]
        );

        $this->add_control(
                    'header_border_color',
                    [
                        'label' => __('رنگ حاشیه (روز)', 'fondogh-online-menu'),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'selectors' => [
                            'body.light-theme {{WRAPPER}} .rmm-branch-header-bar' => 'border-color: {{VALUE}};',
                        ],
                    ]
                );

        $this->add_control(
                    'dark_header_border_color',
                    [
                        'label' => __('رنگ حاشیه (شب)', 'fondogh-online-menu'),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'selectors' => [
                            'body:not(.light-theme) {{WRAPPER}} .rmm-branch-header-bar, body.dark-theme {{WRAPPER}} .rmm-branch-header-bar' => 'border-color: {{VALUE}};',
                        ],
                    ]
                );

        $this->add_responsive_control(
            'header_border_radius',
            [
                'label'      => __('گردی کادر هدر', 'fondogh-online-menu'),
                'type'       => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%'],
                'selectors'  => [
                    '{{WRAPPER}} .rmm-branch-header-bar' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'header_box_shadow',
                'selector' => '{{WRAPPER}} .rmm-branch-header-bar',
            ]
        );

        $this->add_responsive_control(
            'header_padding',
            [
                'label'      => __('فاصله داخلی (Padding)', 'fondogh-online-menu'),
                'type'       => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => ['px', 'em'],
                'selectors'  => [
                    '{{WRAPPER}} .rmm-branch-header-bar' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'header_content_gap',
            [
                'label'      => __('فاصله اجزای هدر', 'fondogh-online-menu'),
                'type'       => \Elementor\Controls_Manager::SLIDER,
                'size_units' => ['px', 'em'],
                'range'      => [
                    'px' => ['min' => 0, 'max' => 48],
                    'em' => ['min' => 0, 'max' => 3, 'step' => 0.1],
                ],
                'selectors' => [
                    '{{WRAPPER}} .rmm-branch-bar-inner' => 'gap: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'header_justify_content',
            [
                'label'   => __('چیدمان افقی اجزای هدر', 'fondogh-online-menu'),
                'type'    => \Elementor\Controls_Manager::SELECT,
                'default' => 'space-between',
                'options' => [
                    'flex-start'    => __('ابتدا', 'fondogh-online-menu'),
                    'center'        => __('وسط', 'fondogh-online-menu'),
                    'space-between' => __('با فاصله مساوی', 'fondogh-online-menu'),
                    'flex-end'      => __('انتها', 'fondogh-online-menu'),
                ],
                'selectors' => [
                    '{{WRAPPER}} .rmm-branch-bar-inner' => 'justify-content: {{VALUE}};',
                ],
            ]
        );

        $this->end_controls_section();

        // 2. Branch Dropdown & Picker Style
        $this->start_controls_section(
            'section_style_branch_picker',
            [
                'label' => __('استایل انتخابگر شعبه', 'fondogh-online-menu'),
                'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'picker_bg_color',
            [
                'label'     => __('پس‌زمینه باکس انتخاب شعبه (روز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-branch-picker' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_picker_bg_color',
            [
                'label'     => __('پس‌زمینه باکس انتخاب شعبه (شب)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-branch-picker, body.dark-theme {{WRAPPER}} .rmm-branch-picker' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control(
            'picker_text_color',
            [
                'label'     => __('رنگ متن نام شعبه (روز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-branch-dropdown, body.light-theme {{WRAPPER}} .rmm-single-branch-name' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_picker_text_color',
            [
                'label'     => __('رنگ متن نام شعبه (شب)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-branch-dropdown, body.dark-theme {{WRAPPER}} .rmm-branch-dropdown, body:not(.light-theme) {{WRAPPER}} .rmm-single-branch-name, body.dark-theme {{WRAPPER}} .rmm-single-branch-name' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name'     => 'picker_typography',
                'label'    => __('تایپوگرافی نام شعبه', 'fondogh-online-menu'),
                'selector' => '{{WRAPPER}} .rmm-branch-dropdown, {{WRAPPER}} .rmm-single-branch-name',
            
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Border::get_type(),
            [
                'name'     => 'picker_border',
                'exclude' => ['color'],
                'selector' => '{{WRAPPER}} .rmm-branch-picker',
            ]
        );

        $this->add_control(
                    'picker_border_color',
                    [
                        'label' => __('رنگ حاشیه (روز)', 'fondogh-online-menu'),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'selectors' => [
                            'body.light-theme {{WRAPPER}} .rmm-branch-picker' => 'border-color: {{VALUE}};',
                        ],
                    ]
                );

        $this->add_control(
                    'dark_picker_border_color',
                    [
                        'label' => __('رنگ حاشیه (شب)', 'fondogh-online-menu'),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'selectors' => [
                            'body:not(.light-theme) {{WRAPPER}} .rmm-branch-picker, body.dark-theme {{WRAPPER}} .rmm-branch-picker' => 'border-color: {{VALUE}};',
                        ],
                    ]
                );

        $this->add_responsive_control(
            'picker_border_radius',
            [
                'label'      => __('گردی باکس شعبه', 'fondogh-online-menu'),
                'type'       => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%'],
                'selectors'  => [
                    '{{WRAPPER}} .rmm-branch-picker' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'picker_padding',
            [
                'label'      => __('فاصله داخلی انتخابگر شعبه', 'fondogh-online-menu'),
                'type'       => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => ['px', 'em'],
                'selectors'  => [
                    '{{WRAPPER}} .rmm-branch-picker' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'picker_content_gap',
            [
                'label'      => __('فاصله آیکون و نام شعبه', 'fondogh-online-menu'),
                'type'       => \Elementor\Controls_Manager::SLIDER,
                'size_units' => ['px', 'em'],
                'range'      => [
                    'px' => ['min' => 0, 'max' => 24],
                    'em' => ['min' => 0, 'max' => 2, 'step' => 0.1],
                ],
                'selectors' => [
                    '{{WRAPPER}} .rmm-branch-picker' => 'gap: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'branch_icon_size',
            [
                'label'      => __('اندازه آیکون مکان', 'fondogh-online-menu'),
                'type'       => \Elementor\Controls_Manager::SLIDER,
                'size_units' => ['px', 'em'],
                'range'      => [
                    'px' => ['min' => 12, 'max' => 40],
                    'em' => ['min' => 0.8, 'max' => 2, 'step' => 0.1],
                ],
                'selectors' => [
                    '{{WRAPPER}} .rmm-branch-icon' => 'font-size: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_control(
            'picker_hover_bg',
            [
                'label'     => __('پس‌زمینه انتخابگر هنگام هاور (روز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-branch-picker:hover' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_picker_hover_bg',
            [
                'label'     => __('پس‌زمینه انتخابگر هنگام هاور (شب)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-branch-picker:hover, body.dark-theme {{WRAPPER}} .rmm-branch-picker:hover' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control(
            'picker_focus_border',
            [
                'label'     => __('رنگ حاشیه انتخابگر هنگام فوکوس (روز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-branch-picker:focus-within' => 'border-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_picker_focus_border',
            [
                'label'     => __('رنگ حاشیه انتخابگر هنگام فوکوس (شب)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-branch-picker:focus-within, body.dark-theme {{WRAPPER}} .rmm-branch-picker:focus-within' => 'border-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'picker_shadow',
                'label'    => __('سایه انتخابگر شعبه', 'fondogh-online-menu'),
                'selector' => '{{WRAPPER}} .rmm-branch-picker',
            ]
        );

        $this->add_control(
            'picker_focus_ring',
            [
                'label'     => __('رنگ حلقه فوکوس صفحه‌کلید انتخابگر (روز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-branch-dropdown:focus-visible' => 'outline: 2px solid {{VALUE}}; outline-offset: 3px;',
                ],
            
            ]
        );

        $this->add_control('dark_picker_focus_ring',
            [
                'label'     => __('رنگ حلقه فوکوس صفحه‌کلید انتخابگر (شب)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-branch-dropdown:focus-visible, body.dark-theme {{WRAPPER}} .rmm-branch-dropdown:focus-visible' => 'outline: 2px solid {{VALUE}}; outline-offset: 3px;',
                ],
            
            ]
        );

        $this->end_controls_section();

        // 3. Status Pill & Table Indicator
        $this->start_controls_section(
            'section_style_status_table',
            [
                'label' => __('استایل وضعیت شعبه و شماره میز', 'fondogh-online-menu'),
                'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'table_badge_heading',
            [
                'label'     => __('نشان شماره میز', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->add_control(
            'table_bg_color',
            [
                'label'     => __('پس‌زمینه شماره میز (روز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-table-indicator' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_table_bg_color',
            [
                'label'     => __('پس‌زمینه شماره میز (شب)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-table-indicator, body.dark-theme {{WRAPPER}} .rmm-table-indicator' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control(
            'table_text_color',
            [
                'label'     => __('رنگ متن شماره میز (روز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-table-indicator' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_table_text_color',
            [
                'label'     => __('رنگ متن شماره میز (شب)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-table-indicator, body.dark-theme {{WRAPPER}} .rmm-table-indicator' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name'     => 'table_typography',
                'label'    => __('تایپوگرافی شماره میز', 'fondogh-online-menu'),
                'selector' => '{{WRAPPER}} .rmm-table-indicator',
            
            ]
        );

        $this->add_responsive_control(
            'table_badge_padding',
            [
                'label'      => __('فاصله داخلی نشان شماره میز', 'fondogh-online-menu'),
                'type'       => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => ['px', 'em'],
                'selectors'  => [
                    '{{WRAPPER}} .rmm-table-indicator' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'table_badge_radius',
            [
                'label'      => __('گردی گوشه نشان شماره میز', 'fondogh-online-menu'),
                'type'       => \Elementor\Controls_Manager::SLIDER,
                'size_units' => ['px', '%'],
                'range'      => [
                    'px' => ['min' => 0, 'max' => 40],
                    '%'  => ['min' => 0, 'max' => 50],
                ],
                'selectors' => [
                    '{{WRAPPER}} .rmm-table-indicator' => 'border-radius: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Border::get_type(),
            [
                'name'     => 'table_badge_border',
                'label'    => __('حاشیه نشان شماره میز (روز)', 'fondogh-online-menu'),
                'exclude' => ['color'],
                'selector' => '{{WRAPPER}} .rmm-table-indicator',
            ]
        );

        $this->add_control(
                    'table_badge_border_color',
                    [
                        'label' => __('رنگ حاشیه (روز)', 'fondogh-online-menu'),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'selectors' => [
                            'body.light-theme {{WRAPPER}} .rmm-table-indicator' => 'border-color: {{VALUE}};',
                        ],
                    ]
                );

        $this->add_control(
                    'dark_table_badge_border_color',
                    [
                        'label' => __('رنگ حاشیه (شب)', 'fondogh-online-menu'),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'selectors' => [
                            'body:not(.light-theme) {{WRAPPER}} .rmm-table-indicator, body.dark-theme {{WRAPPER}} .rmm-table-indicator' => 'border-color: {{VALUE}};',
                        ],
                    ]
                );

        $this->add_group_control(
            \Elementor\Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'table_badge_shadow',
                'label'    => __('سایه نشان شماره میز', 'fondogh-online-menu'),
                'selector' => '{{WRAPPER}} .rmm-table-indicator',
            ]
        );

        $this->add_control(
            'status_open_heading',
            [
                'label'     => __('نشان وضعیت شعبه (شعبه باز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->add_control(
            'status_open_bg',
            [
                'label'     => __('پس‌زمینه شعبه باز (روز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-status-pill.open' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_status_open_bg',
            [
                'label'     => __('پس‌زمینه شعبه باز (شب)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-status-pill.open, body.dark-theme {{WRAPPER}} .rmm-status-pill.open' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control(
            'status_open_color',
            [
                'label'     => __('رنگ متن شعبه باز (روز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-status-pill.open' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_status_open_color',
            [
                'label'     => __('رنگ متن شعبه باز (شب)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-status-pill.open, body.dark-theme {{WRAPPER}} .rmm-status-pill.open' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control(
            'status_closed_heading',
            [
                'label'     => __('نشان وضعیت شعبه (شعبه بسته)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->add_control(
            'status_closed_bg',
            [
                'label'     => __('پس‌زمینه شعبه بسته (روز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-status-pill.closed' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_status_closed_bg',
            [
                'label'     => __('پس‌زمینه شعبه بسته (شب)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-status-pill.closed, body.dark-theme {{WRAPPER}} .rmm-status-pill.closed' => 'background-color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control(
            'status_closed_color',
            [
                'label'     => __('رنگ متن شعبه بسته (روز)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body.light-theme {{WRAPPER}} .rmm-status-pill.closed' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_control('dark_status_closed_color',
            [
                'label'     => __('رنگ متن شعبه بسته (شب)', 'fondogh-online-menu'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    'body:not(.light-theme) {{WRAPPER}} .rmm-status-pill.closed, body.dark-theme {{WRAPPER}} .rmm-status-pill.closed' => 'color: {{VALUE}};',
                ],
            
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name'     => 'status_typography',
                'label'    => __('تایپوگرافی وضعیت شعبه', 'fondogh-online-menu'),
                'selector' => '{{WRAPPER}} .rmm-status-pill',
            
            ]
        );

        $this->add_responsive_control(
            'status_padding',
            [
                'label'      => __('فاصله داخلی نشان وضعیت', 'fondogh-online-menu'),
                'type'       => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => ['px', 'em'],
                'selectors'  => [
                    '{{WRAPPER}} .rmm-status-pill' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'status_radius',
            [
                'label'      => __('گردی گوشه نشان وضعیت', 'fondogh-online-menu'),
                'type'       => \Elementor\Controls_Manager::SLIDER,
                'size_units' => ['px', '%'],
                'range'      => [
                    'px' => ['min' => 0, 'max' => 40],
                    '%'  => ['min' => 0, 'max' => 50],
                ],
                'selectors' => [
                    '{{WRAPPER}} .rmm-status-pill' => 'border-radius: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'status_dot_size',
            [
                'label'      => __('اندازه نقطه وضعیت', 'fondogh-online-menu'),
                'type'       => \Elementor\Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range'      => ['px' => ['min' => 4, 'max' => 20]],
                'selectors' => [
                    '{{WRAPPER}} .rmm-status-pill .rmm-dot' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();

        $branches = get_terms([
            'taxonomy'   => \RMM\Branches\BranchTaxonomy::TAXONOMY,
            'hide_empty' => false,
        ]);

        $active_branch_id = \RMM\Branches\BranchContext::get_active_branch_id();
        $current_lang = \RMM\I18n\MultiLangManager::get_current_language();
        $is_open = true;
        $branch_phone = '';
        $branch_hours = '';

        if ($active_branch_id) {
            $is_open = get_term_meta($active_branch_id, '_rmm_is_open', true) !== '0';
            $branch_phone = get_term_meta($active_branch_id, '_rmm_phone', true);
            $branch_hours = \RMM\I18n\MultiLangManager::get_branch_translation($active_branch_id, 'hours', $current_lang)
                ?: get_term_meta($active_branch_id, '_rmm_hours', true);
        }

        $table_no = \RMM\OperationModes\ModeManager::get_current_table();
        ?>
        <div class="rmm-branch-header-bar">
            <div class="rmm-branch-bar-inner">
                <!-- Branch Selector Dropdown -->
                <?php if (!empty($branches) && count($branches) > 1) : ?>
                    <div class="rmm-branch-picker">
                        <span class="rmm-branch-icon"><?php if (($settings['show_branch_icon'] ?? 'yes') === 'yes' && !empty($settings['branch_icon']['value'])) { \Elementor\Icons_Manager::render_icon($settings['branch_icon'], ['aria-hidden' => 'true']); } ?></span>
                        <select class="rmm-branch-dropdown" onchange="if(this.value){ window.location.href = this.value; }">
                            <?php foreach ($branches as $branch) : ?>
                                <?php
                                $url = \RMM\Branches\BranchContext::get_branch_page_url($branch->term_id);
                                if (!$url) {
                                    $url = add_query_arg('branch', $branch->term_id, remove_query_arg('branch'));
                                }
                                $translated_name = \RMM\I18n\MultiLangManager::get_branch_translation($branch->term_id, 'name', $current_lang);
                                ?>
                                <option value="<?php echo esc_url($url); ?>" <?php selected($branch->term_id, $active_branch_id); ?>>
                                    <?php echo esc_html($translated_name ?: $branch->name); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php elseif (!empty($branches)) : ?>
                    <div class="rmm-single-branch-name">
                        <?php $single_name = \RMM\I18n\MultiLangManager::get_branch_translation($branches[0]->term_id, 'name', $current_lang); ?>
                        <?php if (($settings['show_branch_icon'] ?? 'yes') === 'yes' && !empty($settings['branch_icon']['value'])) { \Elementor\Icons_Manager::render_icon($settings['branch_icon'], ['aria-hidden' => 'true']); } ?> <strong><?php echo esc_html($single_name ?: $branches[0]->name); ?></strong>
                    </div>
                <?php endif; ?>

                <!-- Table Dine-in Badge -->
                <?php if ($settings['show_table'] === 'yes' && $table_no > 0) : ?>
                    <div class="rmm-table-indicator">
                        <?php if (($settings['show_table_icon'] ?? 'yes') === 'yes' && !empty($settings['table_icon']['value'])) { \Elementor\Icons_Manager::render_icon($settings['table_icon'], ['aria-hidden' => 'true']); } ?> <?php printf(esc_html__('میز شماره %d', 'fondogh-online-menu'), $table_no); ?>
                    </div>
                <?php endif; ?>

                <!-- Open/Closed Status -->
                <?php if ($settings['show_status'] === 'yes') : ?>
                    <div class="rmm-status-pill <?php echo $is_open ? 'open' : 'closed'; ?>">
                        <span class="rmm-dot"></span>
                        <?php echo $is_open ? esc_html__('سفارش‌گیری باز است', 'fondogh-online-menu') : esc_html__('در حال حاضر بسته است', 'fondogh-online-menu'); ?>
                        <?php if ($branch_hours) : ?>
                            <span class="rmm-hours-text">(<?php echo esc_html($branch_hours); ?>)</span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- Language Switcher -->
                <?php if ($settings['show_lang'] === 'yes') : ?>
                    <div class="rmm-lang-box">
                        <?php echo \RMM\I18n\MultiLangManager::render_language_switcher(); ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }
}
