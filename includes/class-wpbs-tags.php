<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
class UIH_WPBS_Tags {

    public function __construct() {

        add_filter(
            'wpbs_dynamic_tag',
            array( $this, 'replace_tags' ),
            10,
            3
        );

    }

    public function replace_tags($content, $tag, $data){

        $calendar_id = $data['calendar']->get('id');
        
        if ($tag == '{Full Address including Eircode}') {
            $property_address = $this->update_full_property_address($calendar_id);       
            return str_replace($tag, $property_address, $content);
        }

        if ($tag == '{Name and Phone Number}') {
            $name_phone = $this->get_caretaker_contact($calendar_id);  
            return str_replace($tag, $name_phone, $content);
        }
        
        return $content;

    }

    public function update_full_property_address($calendar_id){

        $property_id = $this->retrieve_property_id_by_calendar($calendar_id);

        if ( empty( $property_id ) ) {

            return __(
                'Property address unavailable. Please contact bookings@uniqueirishhomes.ie',
                'uih-property-data-manager'
            );

        }

        $address = get_post_meta(
            $property_id,
            '_uih_full_address',
            true
        );

        if ( empty( trim( $address ) ) ) {

            return __(
                'Property address unavailable. Please contact bookings@uniqueirishhomes.ie',
                'uih-property-data-manager'
            );

        }
        return nl2br($address);
    }

    public function get_caretaker_contact( $calendar_id ) {

        $property_id = $this->retrieve_property_id_by_calendar(
            $calendar_id
        );

        if ( empty( $property_id ) ) {

            return __( 
                'Caretaker details to be confirmed: please contact bookings@uniqueirishhomes.ie',
                'uih-property-data-manager'
            );

        }

        $caretaker = get_post_meta(
            $property_id,
            '_uih_caretaker_contact',
            true
        );

        if ( empty( trim( $caretaker ) ) ) {

            return __(
                'Caretaker details to be confirmed: please contact bookings@uniqueirishhomes.ie',
                'uih-property-data-manager'
            );

        }

        return $caretaker;
    }

    //Get Property ID From Calendar
    public function retrieve_property_id_by_calendar($calendar_id){

        global $wpdb;

        $property_id = $wpdb->get_var(
            $wpdb->prepare(
                "
                SELECT meta_value
                FROM {$wpdb->prefix}wpbs_calendar_meta
                WHERE calendar_id = %d
                AND meta_key = %s
                ",
                $calendar_id,
                'calendar_link_internal'
            )
        );

        return !empty($property_id)
            ? (int)$property_id
            : 0;
    }

}