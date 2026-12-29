=== Advanced Datepicker - Restrict Dates for WPForms ===
Contributors: addonsorg
Tags: wpforms, date picker, restrict dates, booking form, calendar
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A date field for WPForms that only accepts the days you allow: first and last day, closed weekdays, holidays and linked dates.

== Description ==

**Restrict Dates for WPForms** adds a date field with a calendar that only offers the days when you are open. Your visitors cannot choose a wrong day, and nobody has to write "Sorry, we are closed on Sunday" any more.

[youtube https://www.youtube.com/watch?v=wc2zqatW3mM]

**Demo:** <https://demo.add-ons.org/demo-restrict-date-fields/>  
**Documentation:** <https://add-ons.org/document-wpform-restrict-dates-fields/>  
**Pro Version:** <https://add-ons.org/plugin/restrict-date-field-for-wpforms-pro/>  

= Perfect for =

* Appointments, only on working days
* Bookings, from tomorrow until three months from now
* Arrival and departure
* Delivery days, with some days for the work
* A date of birth, with a minimum age
* School holidays and closed weeks

= Features =

* **Min and Max**: the first and the last day, as a fixed date or counted from today, for example "current date + 2 weeks".
* **Weeks**: switch off the weekdays when you are closed.
* **Exceptions**: close single days and complete periods, or open a day that is usually closed.
* **Two linked dates**: the second date starts after the first one (Pro).
* **Count only open days**: for example five working days from now (Pro).
* **14 date formats**, also with the name of the month.
* The date is checked again on your server.
* Works in forms with many pages, in popups, and in the rows of our plugin Repeater.
* Months and days in the language of your website.
* Files are only loaded on pages with this field.

= How to use it =

1. Open your form in **WPForms**, and add the field **Restrict Date**.
2. Choose the first day in **Min**, and the last day in **Max**.
3. Switch off the days when you are closed under **Weeks**.
4. Write holidays into **Exceptions**.
5. Save the form, and test it once.

== Installation ==

1. In WordPress, go to **Plugins > Add Plugin**, and search for "Restrict Dates for WPForms".
2. Click on **Install Now**, and then on **Activate**. WPForms or WPForms Lite must be active too.
3. Open a form in **WPForms**.

== Screenshots ==

1. The settings in the form builder
2. The calendar on your website
3. Demo

== Frequently Asked Questions ==

= Does it work with WPForms Lite? =

Yes, with WPForms Lite and WPForms Pro.

= Can a visitor type a wrong date? =

No. The date is checked in the browser and again on your server.

= Can I set a minimum age? =

Yes. Choose "current date" in Max, then minus, 18, and years.

= Does it count the bookings of a day? =

No. Two people can choose the same day.

== Changelog ==

= 2.0.1 =
* Security: The date was only checked in the browser. Now the server checks it as well: first and last day, weekdays, exceptions and linked dates.
* Fixed: In some time zones, for example in America, a day was moved by one.
* Fixed: 31 February was accepted, and fixed dates did not work with every date format.
* Fixed: A linked date that is no longer possible is now removed.
* Fixed: The years in the calendar for a date of birth.
* Fixed: The calendar in popups and in new rows of a repeater.
* Fixed: The next page of a form does not open any more when the date is wrong.
* Improved: On a phone, the keyboard does not cover the calendar.
* Improved: The files are only loaded on pages with this field.

= 2.0.0 =
- Added: Offset calculation skipping disabled days & exceptions

= 1.1.7 =
- Fixed: Max year

= 1.1.6 =
- Added: Compatiblity with WPForms Calculations

= 1.1.3 =
- Fixed: trigger("change")

= 1.1.0 =
- Added: Divided into 2 versions: free and pro

= 1.0.7 =
- Fixed: Option curent min

= 1.0.6 =
- Fixed: Hide Settings

= 1.0.5 =
- Fixed: Pro version

= 1.0.4 =
- Fixed: Options backend

= 1.0.3 =
- Fixed: Exceptions

= 1.0.1 =
- Version 1.0 Initial Release
