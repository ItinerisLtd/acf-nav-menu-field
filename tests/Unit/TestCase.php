<?php

declare(strict_types=1);

namespace Itineris\AcfNavigationMenuField\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase as PHPUnitTestCase;
use WP_Term;

abstract class TestCase extends PHPUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();

        Functions\when('__')->returnArg();
        Functions\when('esc_html__')->returnArg();
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    protected function menu(int $menuId, string $name, string $slug = 'menu', int $count = 0): WP_Term
    {
        $menu = new WP_Term();
        $menu->term_id = $menuId;
        $menu->name = $name;
        $menu->slug = $slug;
        $menu->count = $count;

        return $menu;
    }
}
