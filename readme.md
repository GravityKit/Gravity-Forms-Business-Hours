# Gravity Forms Business Hours by GravityKit #
**Contributors:** [katzwebdesign](https://profiles.wordpress.org/katzwebdesign/), [katzwebservices](https://profiles.wordpress.org/katzwebservices/), [gravityview](https://profiles.wordpress.org/gravityview/)  
**Tags:** gravity forms, business hours, opening hours, hours, field  
**Requires at least:** 6.5  
**Tested up to:** 7.1  
**Requires PHP:** 7.4  
**Stable tag:** 2.2.0  
**License:** GPLv2 or later  
**License URI:** https://www.gnu.org/licenses/gpl-2.0.html  

Add a Business Hours field to Gravity Forms.

## Description ##

> This plugin requires [Gravity Forms](https://rocketgenius.pxf.io/c/1210629/445235/7938) 2.5 or newer.

Add a Business Hours field to your Gravity Forms form.

__This plugin supports:__

* Setting closing times after midnight
* Multiple open times per day
* Displaying when a business is currently open
* Showing the hours in notifications, confirmations and entry exports
* Fully localized - works great in languages other than English
* Edit existing values when editing an entry
* Works with [GravityView](https://www.gravitykit.com/products/gravityview/)

Need help? Post in the [support forum](https://wordpress.org/support/plugin/gravity-forms-business-hours/).

### Notifications and confirmations ###

Use the field's merge tag (for example `{Business Hours:3}`) or `{all_fields}`. HTML emails show a list of the hours; plain-text emails show one day per line, such as "Mon: 9:00 am - 5:00 pm". Days with no hours are listed as "Closed".

### Available Filters ###

These filters are available for code writers to modify the output:

* `gravityforms_business_hours_output_template` - Change template for open days. Data inside {{brackets}} will be replaced with the appropriate values.
* `gravityforms_business_hours_output_closed_template` - Closed days template. Data inside {{brackets}} will be replaced with the appropriate values.
* `gravityforms_business_hours_show_closed_days` - Return `false` to leave days with no hours out of entries, merge tags, exports and GravityView, instead of listing them as "Closed". Receives the field as a second argument. (default: `true`)
* `gravityforms_business_hours_first_time` - Earliest time offered in the time dropdowns, in `H:i` format (default: `00:00`)
* `gravityforms_business_hours_last_time` - Latest same-day time offered in the time dropdowns, in `H:i` format (default: `23:59`)
* `gravityforms_business_hours_next_day_times` - Return `false` to hide the after-midnight closing times (default: `true`)
* `gravityforms_business_hours_open_label` - "Open Now" label
* `gravityforms_business_hours_default_start_time` - Default start time in `H:i` format (default: `09:00`)
* `gravityforms_business_hours_default_end_time` - Default end time in `H:i` format (default: `17:00`)
* `gravityforms_business_hours_time_format` - Modify the time format for the displayed value (default: the site's time format)
* `gravityforms_business_hours_interval` - Time interval for the time dropdown options, in minutes (default: `30`)
* `gravityforms_business_hours_day_format` - Modify the date format for how the days appear, in [PHP date formatting](https://wordpress.org/documentation/article/customize-date-and-time-format/) (default: `D`)
* `gravityforms_business_hours_days` - Array of day values used to display dropdowns and Hours output __Only modify the day values. Don't change the keys!__

For example, to offer only times between 8 am and 6 pm and hide closed days:

`add_filter( 'gravityforms_business_hours_first_time', function() { return '08:00'; } );
add_filter( 'gravityforms_business_hours_last_time', function() { return '18:00'; } );
add_filter( 'gravityforms_business_hours_show_closed_days', '__return_false' );`

## Installation ##

1. Upload plugin files to your plugins folder, or install using WordPress' built-in Add New Plugin installer
2. Activate the plugin
3. In Edit Form, under Advanced Fields, click "Business Hours" to add the field to your form

## Screenshots ##

1. Business Hours in the Gravity Forms View Entry screen
2. The Business Hours field
3. The Business Hours button in the Form Editor

## Changelog ##

### 2.2.0 on December 3, 2026 ###

* Added: The field's merge tag shows the hours in notifications and confirmations. Plain-text emails show one day per line.
* Added: Entry exports show the hours as text, such as "Mon: 9:00 am - 5:00 pm", instead of code.
* Added: `gravityforms_business_hours_show_closed_days` filter to leave closed days out of the output.
* Added: `gravityforms_business_hours_first_time` and `gravityforms_business_hours_last_time` filters to limit the time dropdowns to a range, and `gravityforms_business_hours_next_day_times` to hide after-midnight closing times.
* Fixed: Day names could show the previous day (for example, "Sun" for Monday) when another plugin changed PHP's timezone.
* Fixed: Emails no longer include "Open Now", which was only true when the email was sent.
* Fixed: An empty field saved the text "null".
* Fixed: With Gravity Forms' form theme, the remove icons showed as empty boxes and time labels such as "10:00 am" were cut off.
* Improved: The remove link for each day has a label for screen readers.
* Improved: Security of how the hours are saved and displayed.
* Updated: Tested with WordPress 7.1 and Gravity Forms 3.2. Requires WordPress 6.5, PHP 7.4 and Gravity Forms 2.5 or newer.
* Updated: Translations now come from [translate.wordpress.org](https://translate.wordpress.org/projects/wp-plugins/gravity-forms-business-hours/).
* Updated: The plugin is now by GravityKit, formerly GravityView.

### 2.1.3 on April 23, 2019 ###

* Fixed: "null" being output for empty Business Hours fields

### 2.1.2 on January 7, 2019 ###

* Fixed: Error when exporting forms in Gravity Forms that contain Business Hours fields

### 2.1.1 on November 20, 2018 ###

* Fixed: Newly added fields not working properly

### 2.1 on June 25, 2018 ###

* Updated: Use site's time format setting for the time dropdowns (24-hour clock now supported)
* Fixed: Not able to update the field's default label

### 2.0.1 on February 26, 2018 ###

* Fixed: Network Activation on Multisite
* Moved `GFBusinessHours` class to its own file

### 2.0 on November 8, 2017 ###

* Email notifications now show a list of hours instead of code
* Improved output in GravityView by stripping extra whitespace
* Major code rewrite for a better structure (using Gravity Forms `GF_Field` class)
* Developers: All public methods have been removed. This is a breaking change, if you're building on top of Version 1.x

### 1.2.1 on March 10, 2015 ###
* Fixed: Business Hours field would be shown as Required in GravityView Edit Entry mode
* Fixed: PHP notices

### 1.2 on December 18 ###

* Liftoff!