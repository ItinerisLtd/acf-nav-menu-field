<?php

declare(strict_types=1);

namespace Itineris\AcfNavigationMenuField\Tests\Unit;

use acf_field;
use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use Itineris\AcfNavigationMenuField\Field;

final class FieldTest extends TestCase
{
    public function testInitializeRegistersTheNavMenuFieldType(): void
    {
        $field = new Field();

        self::assertSame('nav_menu', $field->name);
        self::assertSame('relational', $field->category);
        self::assertSame(['save_format' => 'id', 'container' => 'div', 'allow_null' => 0], $field->defaults);
    }

    public function testFieldIsNotExposedThroughRestOrBlockBindings(): void
    {
        $field = new Field();

        self::assertFalse($field->show_in_rest);
        self::assertFalse($field->supports['bindings']);
    }

    public function testRenderFieldSettingsAddsReturnValueContainerAndNullSettings(): void
    {
        Filters\expectApplied('wp_nav_menu_container_allowedtags')->once()->andReturn(['div', 'nav']);

        $settings = [];
        Functions\when('acf_render_field_setting')->alias(
            function (array $field, array $setting) use (&$settings): void {
                $settings[$setting['name']] = $setting;
            },
        );

        (new Field())->render_field_settings([]);

        self::assertSame(['save_format', 'container', 'allow_null'], array_keys($settings));
        self::assertSame('radio', $settings['save_format']['type']);
        self::assertSame(['id', 'object', 'menu'], array_keys($settings['save_format']['choices']));
        self::assertSame([0 => 'None', 'div' => 'Div', 'nav' => 'Nav'], $settings['container']['choices']);
        self::assertSame('menu', $settings['container']['conditions']['value']);
        self::assertSame('true_false', $settings['allow_null']['type']);
        self::assertSame(1, $settings['allow_null']['ui']);
    }

    public function testContainerChoicesFollowTheCoreAllowedTagsFilter(): void
    {
        Filters\expectApplied('wp_nav_menu_container_allowedtags')->once()->andReturn(['div', 'nav', 'section', 5]);

        $choices = [];
        Functions\when('acf_render_field_setting')->alias(
            function (array $field, array $setting) use (&$choices): void {
                $choices[$setting['name']] = $setting['choices'] ?? [];
            },
        );

        (new Field())->render_field_settings([]);

        self::assertSame([0 => 'None', 'div' => 'Div', 'nav' => 'Nav', 'section' => 'Section'], $choices['container']);
    }

    public function testRenderFieldDelegatesTheMenuChoicesToTheAcfSelect(): void
    {
        Functions\when('wp_get_nav_menus')->justReturn([$this->menu(7, 'Primary'), $this->menu(9, 'Footer')]);
        $select = $this->useSelectRenderer();

        (new Field())->render_field(['name' => 'acf[field_1]', 'value' => '7', 'allow_null' => 1]);

        self::assertSame([7 => 'Primary', 9 => 'Footer'], $select->rendered['choices']);
        self::assertSame('select', $select->rendered['type']);
        self::assertSame('acf[field_1]', $select->rendered['name']);
        self::assertSame(1, $select->rendered['allow_null']);
        self::assertSame(0, $select->rendered['multiple']);
        self::assertSame(0, $select->rendered['ui']);
        self::assertSame(0, $select->rendered['ajax']);
    }

    public function testRenderFieldSkipsEntriesThatAreNotTerms(): void
    {
        Functions\when('wp_get_nav_menus')->justReturn([$this->menu(7, 'Primary'), false, 'broken']);
        $select = $this->useSelectRenderer();

        (new Field())->render_field(['name' => 'acf[field_1]']);

        self::assertSame([7 => 'Primary'], $select->rendered['choices']);
    }

    public function testRenderFieldKeepsASavedMenuThatWasDeleted(): void
    {
        Functions\when('wp_get_nav_menus')->justReturn([$this->menu(7, 'Primary')]);
        $select = $this->useSelectRenderer();

        (new Field())->render_field(['name' => 'acf[field_1]', 'value' => '99']);

        self::assertSame([7 => 'Primary', 99 => 'Menu 99 (not found)'], $select->rendered['choices']);
    }

    public function testRenderFieldKeepsASavedMenuWhenNoMenusExist(): void
    {
        Functions\when('wp_get_nav_menus')->justReturn([]);
        $select = $this->useSelectRenderer();

        (new Field())->render_field(['name' => 'acf[field_1]', 'value' => '99']);

        self::assertSame([99 => 'Menu 99 (not found)'], $select->rendered['choices']);
    }

    public function testRenderFieldExplainsWhenThereAreNoMenus(): void
    {
        Functions\when('wp_get_nav_menus')->justReturn([]);
        Functions\expect('acf_get_field_type')->never();

        $this->expectOutputString('<p>No navigation menus found.</p>');

        (new Field())->render_field(['name' => 'acf[field_1]']);
    }

    public function testUpdateValueStoresAPositiveIntegerOrAnEmptyString(): void
    {
        $field = new Field();

        self::assertSame(7, $field->update_value('7', 1, []));
        self::assertSame('', $field->update_value('', 1, []));
        self::assertSame('', $field->update_value('0', 1, []));
        self::assertSame('', $field->update_value(['7'], 1, []));
        self::assertSame('', $field->update_value('abc', 1, []));
    }

    public function testFormatValueReturnsTheIdByDefault(): void
    {
        $field = new Field();

        self::assertSame(7, $field->format_value('7', 1, []));
        self::assertSame(7, $field->format_value('7', 1, ['save_format' => 'id']));
    }

    public function testFormatValueReturnsFalseForAnEmptyOrInvalidValue(): void
    {
        $field = new Field();

        self::assertFalse($field->format_value('', 1, ['save_format' => 'id']));
        self::assertFalse($field->format_value(null, 1, ['save_format' => 'object']));
        self::assertFalse($field->format_value('0', 1, ['save_format' => 'menu']));
        self::assertFalse($field->format_value('abc', 1, []));
    }

    public function testFormatValueReturnsTheMenuObject(): void
    {
        Functions\when('wp_get_nav_menu_object')->justReturn($this->menu(7, 'Primary', 'primary', 4));

        $menu = (new Field())->format_value('7', 1, ['save_format' => 'object']);

        self::assertEquals((object) ['ID' => 7, 'name' => 'Primary', 'slug' => 'primary', 'count' => 4], $menu);
    }

    public function testFormatValueReturnsFalseWhenTheMenuObjectIsMissing(): void
    {
        Functions\when('wp_get_nav_menu_object')->justReturn(false);

        self::assertFalse((new Field())->format_value('7', 1, ['save_format' => 'object']));
    }

    public function testFormatValueReturnsTheMenuHtmlWithoutAFallback(): void
    {
        Functions\when('wp_get_nav_menu_object')->justReturn($this->menu(7, 'Primary'));
        Functions\expect('wp_nav_menu')
            ->once()
            ->with(['menu' => 7, 'container' => 'nav', 'fallback_cb' => false, 'echo' => false])
            ->andReturn('<nav>menu</nav>');

        $html = (new Field())->format_value('7', 1, ['save_format' => 'menu', 'container' => 'nav']);

        self::assertSame('<nav>menu</nav>', $html);
    }

    public function testFormatValueOmitsTheContainerWhenNoneIsChosen(): void
    {
        Functions\when('wp_get_nav_menu_object')->justReturn($this->menu(7, 'Primary'));
        Functions\expect('wp_nav_menu')
            ->once()
            ->with(['menu' => 7, 'container' => false, 'fallback_cb' => false, 'echo' => false])
            ->andReturn('<ul></ul>');

        $html = (new Field())->format_value('7', 1, ['save_format' => 'menu', 'container' => '0']);

        self::assertSame('<ul></ul>', $html);
    }

    public function testFormatValueTreatsAnIntegerZeroContainerAsNone(): void
    {
        Functions\when('wp_get_nav_menu_object')->justReturn($this->menu(7, 'Primary'));
        Functions\expect('wp_nav_menu')
            ->once()
            ->with(['menu' => 7, 'container' => false, 'fallback_cb' => false, 'echo' => false])
            ->andReturn('<ul></ul>');

        $html = (new Field())->format_value('7', 1, ['save_format' => 'menu', 'container' => 0]);

        self::assertSame('<ul></ul>', $html);
    }

    public function testFormatValueDoesNotRenderAMenuThatNoLongerExists(): void
    {
        Functions\when('wp_get_nav_menu_object')->justReturn(false);
        Functions\expect('wp_nav_menu')->never();

        self::assertFalse((new Field())->format_value('7', 1, ['save_format' => 'menu']));
    }

    public function testFormatValueReturnsFalseWhenTheMenuRendersNothing(): void
    {
        Functions\when('wp_get_nav_menu_object')->justReturn($this->menu(7, 'Primary'));
        Functions\when('wp_nav_menu')->justReturn(false);

        self::assertFalse((new Field())->format_value('7', 1, ['save_format' => 'menu']));
    }

    private function useSelectRenderer(): object
    {
        $select = new class () extends acf_field {
            /** @var array<string, mixed> */
            public array $rendered = [];

            /**
             * @param array<string, mixed> $field
             */
            public function render_field(array $field): void
            {
                $this->rendered = $field;
            }
        };

        Functions\when('acf_get_field_type')->justReturn($select);

        return $select;
    }
}
