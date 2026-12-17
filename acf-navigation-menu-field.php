<?php
/**
 * Plugin Name:       ACF Navigation Menu Field
 * Plugin URI:        https://github.com/ItinerisLtd/acf-navigation-menu-field
 * Description:       Adds an Advanced Custom Fields field type for selecting a navigation menu.
 * x-release-please-start-version
 * Version:           0.0.0
 * x-release-please-end
 * Requires at least: 7.2
 * Requires PHP:      8.4
 * Author:            Itineris Limited
 * Author URI:        https://www.itineris.co.uk/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       acf-navigation-menu-field
 */

declare(strict_types=1);

namespace Itineris\AcfNavigationMenuField;

use function defined;
use function is_readable;

// If this file is called directly, abort.
if (! defined('WPINC')) {
    die;
}

$pluginDir = __DIR__;
$autoload = "{$pluginDir}/vendor/autoload.php";
if (is_readable($autoload)) {
    require_once $autoload;
}

Plugin::run();
