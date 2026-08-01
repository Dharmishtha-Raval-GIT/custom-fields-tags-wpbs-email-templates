<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
class UIH_Property_Meta {

    public function __construct() {

        add_action(
            'add_meta_boxes',
            array( $this, 'uih_property_details_meta_boxes' )
        );

        add_action(
            'save_post_post',
            array( $this, 'uih_save_property_details' )
        );

    }

    public function uih_property_details_meta_boxes() {

        add_meta_box(
            'uih_property_details',
            __( 'Property Contact Details', 'uih-property-data-manager' ),
            array( $this, 'uih_property_details_callback' ),
            'post',
            'normal',
            'default'
        );

    }

    public function uih_property_details_callback( $post ) {

        wp_nonce_field(
            'uih_property_details_nonce',
            'uih_property_details_nonce'
        );

        $caretaker = get_post_meta(
            $post->ID,
            '_uih_caretaker_contact',
            true
        );

        $address = get_post_meta(
            $post->ID,
            '_uih_full_address',
            true
        );
    ?>

    <p>
        <strong><?php esc_html_e( 'Caretaker Name & Phone', 'uih-property-data-manager' ); ?></strong>
    </p>

    <input
        type="text"
        name="uih_caretaker_contact"
        value="<?php echo esc_attr( $caretaker ); ?>"
        style="width:100%;"
    />

    <br><br>

    <p>
        <strong><?php esc_html_e( 'Full Property Address', 'uih-property-data-manager' ); ?></strong>
    </p>

    <textarea
        name="uih_full_address"
        rows="6"
        style="width:100%;"
    ><?php echo esc_textarea( $address ); ?></textarea>

    <?php
    }

    public function uih_save_property_details( $post_id ) {

        if (
            ! isset( $_POST['uih_property_details_nonce'] ) ||
            ! wp_verify_nonce(
                $_POST['uih_property_details_nonce'],
                'uih_property_details_nonce'
            )
        ) {
            return;
        }

        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }

        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        update_post_meta(
            $post_id,
            '_uih_caretaker_contact',
            sanitize_text_field(
                $_POST['uih_caretaker_contact'] ?? ''
            )
        );

        update_post_meta(
            $post_id,
            '_uih_full_address',
            sanitize_textarea_field(
                $_POST['uih_full_address'] ?? ''
            )
        );

    }

}