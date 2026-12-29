<?php
/**
 * Plugin Name: Advanced Datepicker - Restrict Dates for WPForms
 * Description: Restrict Dates is a WPForms add-on that adds a date field that only accepts the days you allow.
 * Version: 2.0.1
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author: add-ons.org
 * Author URI: https://add-ons.org/
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */
if (!defined('ABSPATH'))
    exit; // Exit if accessed directly
define('SUPERADDONS_WPFORMS_RESTRICT_DATE_VERSION', '2.0.1');
define('SUPERADDONS_WPFORMS_RESTRICT_DATE_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('SUPERADDONS_WPFORMS_RESTRICT_DATE_PLUGIN_URL', plugin_dir_url(__FILE__));
class Superaddons_WPForms_Restrict_Date_Fields
{
    function __construct()
    {
        add_action('wpforms_loaded', array($this, 'loads'));
        include_once SUPERADDONS_WPFORMS_RESTRICT_DATE_PLUGIN_PATH . "fields/index.php";
        include_once SUPERADDONS_WPFORMS_RESTRICT_DATE_PLUGIN_PATH . "yeekit/document.php";
    }
    function loads()
    {
        include SUPERADDONS_WPFORMS_RESTRICT_DATE_PLUGIN_PATH . "fields/rules.php";
        include SUPERADDONS_WPFORMS_RESTRICT_DATE_PLUGIN_PATH . "fields/restrict_date.php";
    }
}
new Superaddons_WPForms_Restrict_Date_Fields;