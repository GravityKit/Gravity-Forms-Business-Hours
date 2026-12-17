# Gravity Forms Business Hours by GravityKit #
**Contributors:** [katzwebdesign](https://profiles.wordpress.org/katzwebdesign/), [katzwebservices](https://profiles.wordpress.org/katzwebservices/), [gravityview](https://profiles.wordpress.org/gravityview/)  
**Tags:** gravity forms, business hours, opening hours, hours, field  
**Requires at least:** 6.5  
**Tested up to:** 7.2  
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

### 2.2.0 on December 17, 2026 ###

This release labels the field's controls, saves hours that were lost on submit, fixes layout and display issues, and includes a security fix.

**Note: Gravity Forms Business Hours now requires WordPress 6.5, PHP 7.4 and Gravity Forms 2.5 or newer.**

#### ✨ Improved
* "Day", "Opens" and "Closes" labels on the dropdowns, and screen reader labels on the remove button next to each day.
* An outlined "Add Hours" button that stands apart from the form's Submit button.
* A message in the form, instead of a browser alert, when the same hours are added twice.

#### 🔒 Security
* Improved security when business hours are saved and displayed.

#### 🐛 Fixed
* Issues when filling out the field:
  - Hours picked in the dropdowns were lost when the form was submitted without clicking "Add Hours";
  - A closing time earlier than the opening time could be added;
  - Earlier closing times stayed unavailable after the opening time was changed to an earlier one;
  - On forms submitted with AJAX, removing a day after a validation error could remove a different day, or placeholder text could replace the field;
  - The Space key did not press "Add Hours";
  - Day names in the day dropdown could show the previous day, such as "Sun" for Monday, when another plugin changed PHP's timezone.
* Issues with the field's layout:
  - In forms with labels to the left of the fields, the hours and dropdowns wrapped under the field's label instead of staying beside it;
  - With Gravity Forms' form theme, the remove icons showed as empty boxes and time labels such as "10:00 am" were cut off;
  - Added hours were larger than the rest of the form, did not line up, and ran together on phones;
  - When editing an entry in the WordPress admin, the dropdowns filled the full width and the "Add Hours" icon sat outside its button.
* Issues with saved hours:
  - The field's merge tag in notifications and confirmations showed code instead of the list of hours;
  - Entry exports showed the hours as code instead of days and times;
  - Emails could include "Open Now", which was only true when the email was sent;
  - "Open Now" did not appear when another plugin changed PHP's timezone, or after midnight for hours that close the next morning;
  - "Open Now" ran into the closing time in GravityView;
  - An empty Business Hours field saved the text "null", which appeared in exports;
  - The entry screen, emails and GravityView listed days with hours before closed days, so Saturday could appear above Tuesday;
  - A JavaScript error appeared on pages that show saved business hours, such as the confirmation after submitting the form.

#### 💻 Developer Updates
* Added the `gravityforms_business_hours_show_closed_days` filter; return `false` to leave days with no hours out of entries, notifications, exports and GravityView.
* Added the `gravityforms_business_hours_first_time` and `gravityforms_business_hours_last_time` filters to limit the time dropdowns to a range, in `H:i` format.
* Added the `gravityforms_business_hours_next_day_times` filter; return `false` to hide closing times after midnight.
* `gf_business_hours_is_open_now()` takes an optional `$now` argument (a `DateTimeInterface`) to check a moment other than now.
* Values from the `gravityforms_business_hours_days` and `gravityforms_business_hours_time_format` filters are shown as plain text, so HTML in them appears as typed.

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