<?php

declare(strict_types=1);

namespace Itineris\AcfNavigationMenuField;

use acf_field;
use WP_Term;

use function array_column;
use function array_combine;
use function array_filter;
use function array_map;
use function array_merge;
use function array_values;
use function is_array;
use function is_int;
use function is_numeric;
use function is_string;
use function printf;
use function sprintf;

final class Field extends acf_field
{
    public function initialize(): void
    {
        $this->name = 'nav_menu';
        $this->label = __('Nav Menu', 'acf-navigation-menu-field');
        $this->description = __('Select a navigation menu.', 'acf-navigation-menu-field');
        $this->category = 'relational';
        $this->show_in_rest = false;
        $this->supports['bindings'] = false;
        $this->defaults = [
            'save_format' => 'id',
            'container' => 'div',
            'allow_null' => 0,
        ];
    }

    /**
     * @param array<string, mixed> $field
     */
    public function render_field_settings(array $field): void
    {
        acf_render_field_setting($field, [
            'label' => __('Return Value', 'acf-navigation-menu-field'),
            'instructions' => __('Specify the returned value on front end', 'acf-navigation-menu-field'),
            'type' => 'radio',
            'name' => 'save_format',
            'layout' => 'horizontal',
            'choices' => [
                'id' => __('Nav Menu ID', 'acf-navigation-menu-field'),
                'object' => __('Nav Menu Object', 'acf-navigation-menu-field'),
                'menu' => __('Nav Menu HTML', 'acf-navigation-menu-field'),
            ],
        ]);

        acf_render_field_setting($field, [
            'label' => __('Menu Container', 'acf-navigation-menu-field'),
            'instructions' => __(
                'What to wrap the menu list in. Used when returning HTML.',
                'acf-navigation-menu-field',
            ),
            'type' => 'select',
            'name' => 'container',
            'choices' => self::containerChoices(),
            'conditions' => [
                'field' => 'save_format',
                'operator' => '==',
                'value' => 'menu',
            ],
        ]);

        acf_render_field_setting($field, [
            'label' => __('Allow Null?', 'acf-navigation-menu-field'),
            'type' => 'true_false',
            'name' => 'allow_null',
            'ui' => 1,
        ]);
    }

    /**
     * @param array<string, mixed> $field
     */
    public function render_field(array $field): void
    {
        $choices = self::menuChoices();

        $selectedId = is_numeric($field['value'] ?? null) ? (int) $field['value'] : 0;
        if (0 < $selectedId) {
            // translators: %d: the nav menu ID.
            $choices[$selectedId] ??= sprintf(__('Menu %d (not found)', 'acf-navigation-menu-field'), $selectedId);
        }

        if ([] === $choices) {
            printf('<p>%s</p>', esc_html__('No navigation menus found.', 'acf-navigation-menu-field'));

            return;
        }

        $selectDefaults = [
            'multiple' => 0,
            'ui' => 0,
            'ajax' => 0,
            'placeholder' => '',
        ];

        $select = acf_get_field_type('select');
        if (! $select instanceof acf_field) {
            return;
        }

        $select->render_field(array_merge($selectDefaults, $field, ['type' => 'select', 'choices' => $choices]));
    }

    public function update_value(mixed $value, mixed $postId, mixed $field): mixed
    {
        return is_numeric($value) && 0 < (int) $value ? (int) $value : '';
    }

    public function format_value(mixed $value, mixed $postId, mixed $field): object|string|int|false
    {
        $menuId = is_numeric($value) ? (int) $value : 0;
        if (0 >= $menuId) {
            return false;
        }

        return match (self::setting($field, 'save_format', 'id')) {
            'object' => self::menuObject($menuId),
            'menu' => self::menuHtml($menuId, self::setting($field, 'container', 'div')),
            default => $menuId,
        };
    }

    /**
     * @return array<int|string, string>
     */
    private static function containerChoices(): array
    {
        $tags = apply_filters('wp_nav_menu_container_allowedtags', ['div', 'nav']);

        $tags = array_values(array_filter(is_array($tags) ? $tags : [], 'is_string'));

        return [0 => __('None', 'acf-navigation-menu-field')] + array_combine($tags, array_map('ucfirst', $tags));
    }

    /**
     * @return array<int, string>
     */
    private static function menuChoices(): array
    {
        $menus = array_filter(wp_get_nav_menus(), static fn ($menu): bool => $menu instanceof WP_Term);

        return array_column($menus, 'name', 'term_id');
    }

    private static function menuObject(int $menuId): object|false
    {
        $menu = wp_get_nav_menu_object($menuId);
        if (! $menu instanceof WP_Term) {
            return false;
        }

        return (object) [
            'ID' => $menu->term_id,
            'name' => $menu->name,
            'slug' => $menu->slug,
            'count' => $menu->count,
        ];
    }

    private static function menuHtml(int $menuId, string $container): string|false
    {
        if (! wp_get_nav_menu_object($menuId) instanceof WP_Term) {
            return false;
        }

        $html = wp_nav_menu([
            'menu' => $menuId,
            'container' => '' === $container || '0' === $container ? false : $container,
            'fallback_cb' => false,
            'echo' => false,
        ]);

        return is_string($html) ? $html : false;
    }

    private static function setting(mixed $field, string $key, string $default): string
    {
        $value = is_array($field) ? ($field[$key] ?? $default) : $default;

        if (is_int($value)) {
            return (string) $value;
        }

        return is_string($value) ? $value : $default;
    }
}
