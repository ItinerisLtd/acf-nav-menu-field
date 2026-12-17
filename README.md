# ACF Navigation Menu Field

[![Packagist Version](https://img.shields.io/packagist/v/itinerisltd/acf-navigation-menu-field.svg?label=release&style=flat-square)](https://packagist.org/packages/itinerisltd/acf-navigation-menu-field)
[![PHP from Packagist](https://img.shields.io/packagist/php-v/itinerisltd/acf-navigation-menu-field.svg?style=flat-square)](https://packagist.org/packages/itinerisltd/acf-navigation-menu-field)
[![GitHub License](https://img.shields.io/github/license/itinerisltd/acf-navigation-menu-field.svg?style=flat-square)](https://github.com/ItinerisLtd/acf-navigation-menu-field/blob/main/LICENSE)
[![Hire Itineris](https://img.shields.io/badge/Hire-Itineris-ff69b4.svg?style=flat-square)](https://www.itineris.co.uk/contact/)

An [Advanced Custom Fields](https://www.advancedcustomfields.com/) field type that lets editors select a WordPress navigation menu.

<!-- START doctoc generated TOC please keep comment here to allow auto update -->
<!-- DON'T EDIT THIS SECTION, INSTEAD RE-RUN doctoc TO UPDATE -->

- [Minimum Requirements](#minimum-requirements)
- [Installation](#installation)
- [Usage](#usage)
- [Migrating from ACF: Nav Menu Field](#migrating-from-acf-nav-menu-field)
- [Development](#development)
- [Credits](#credits)
- [Feedback](#feedback)

<!-- END doctoc generated TOC please keep comment here to allow auto update -->

## Minimum Requirements

- PHP 8.4
- WordPress 7.2
- Advanced Custom Fields 6.8 or later (free or Pro), which honours the field type opting out of block bindings and the `[acf]` shortcode
- A Composer-managed project, such as [Bedrock](https://roots.io/bedrock/), which loads the Composer autoloader before plugins run. Plain WordPress sites without Composer are not supported.

## Installation

```sh
composer require itinerisltd/acf-navigation-menu-field
```

The package has type `wordpress-plugin`, so [composer/installers](https://github.com/composer/installers) places it in your plugins directory.
Activate it like any other plugin.

## Usage

Add a field of type **Nav Menu** (under **Relational**) to a field group.

| Setting | Options |
| --- | --- |
| Return Value | `Nav Menu ID` (default) returns the integer menu ID, `Nav Menu Object` returns an object with `ID`, `name`, `slug` and `count`, `Nav Menu HTML` returns the output of `wp_nav_menu()` |
| Menu Container | What to wrap the menu list in. Only used with `Nav Menu HTML`. The choices follow the `wp_nav_menu_container_allowedtags` filter |
| Allow Null? | Allow the field to be left empty |

```php
$menuId = get_field('footer_menu');

if (is_nav_menu($menuId)) {
    wp_nav_menu(['menu' => $menuId]);
}
```

An empty field returns `false`.
With `Nav Menu Object` or `Nav Menu HTML`, a menu that no longer exists also returns `false`.
With `Nav Menu ID`, the saved ID is returned as an integer, without checking that the menu still exists.

If the saved menu has been deleted, the editor still shows it as `Menu <ID> (not found)`, so saving the post does not silently replace it.

The field is for wp-admin use only.
It is excluded from the ACF REST API and from block bindings, so neither the menu ID nor the menu markup is exposed publicly.

## Migrating from ACF: Nav Menu Field

The field type name is `nav_menu`, the same as the abandoned [ACF: Nav Menu Field](https://wordpress.org/plugins/advanced-custom-fields-nav-menu-field/) plugin, and the settings keys and stored value are unchanged.
Existing field groups and saved values keep working.
Deactivate and remove the old plugin, then activate this one.

Differences from the old plugin:

- `Nav Menu ID` returns an integer, not a numeric string.
- `Nav Menu HTML` passes `fallback_cb => false` to `wp_nav_menu()`, so a menu with no output returns `false` instead of a page list.
- The Menu Container setting is only shown with `Nav Menu HTML`.
- ACF 4 is not supported.

## Development

```sh
composer install
composer run-script style:check
composer run-script test
```

## Credits

Derived from [ACF: Nav Menu Field](https://wordpress.org/plugins/advanced-custom-fields-nav-menu-field/) by Faison Zutavern, licensed GPL v2 or later.

## Feedback

**Please provide feedback!** We want to make this library useful in as many projects as possible.
Please submit an [issue](https://github.com/ItinerisLtd/acf-navigation-menu-field/issues/new) and point out what you do and don't like.
**No issue is too small.**
