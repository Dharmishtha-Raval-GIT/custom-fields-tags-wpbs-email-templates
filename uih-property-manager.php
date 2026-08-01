<?php
/**
 * Plugin Name: Custom Dynamic Tags
 * Description: Property Contact Details & WPBS Dynamic Tags.
 * Version: 1.0.0
 * Text Domain: uih-property-data-manager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define(
    'UIH_PROPERTY_MANAGER_PATH',
    plugin_dir_path( __FILE__ )
);

require_once UIH_PROPERTY_MANAGER_PATH . 'includes/class-property-meta.php';
require_once UIH_PROPERTY_MANAGER_PATH . 'includes/class-wpbs-tags.php';
require_once UIH_PROPERTY_MANAGER_PATH . 'includes/class-csv-importer.php';

new UIH_Property_Meta();
new UIH_WPBS_Tags();
new UIH_CSV_Importer();