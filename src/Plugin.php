<?php

declare(strict_types=1);

namespace Itineris\AcfNavigationMenuField;

use function function_exists;

final class Plugin
{
    public static function run(): void
    {
        add_action('acf/include_field_types', [self::class, 'registerField']);
    }

    public static function registerField(): void
    {
        if (! function_exists('acf_register_field_type')) {
            return;
        }

        acf_register_field_type(Field::class);
    }
}
