<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class UIH_CSV_Importer {

    public function __construct() {

        add_action(
            'admin_menu',
            array( $this, 'add_menu_page' )
        );

    }

    /**
     * Add Tools Menu
     */
    public function add_menu_page() {

        add_submenu_page(
            'tools.php',
            'Custom Dynamic Tags',
            'Custom Dynamic Tags',
            'manage_options',
            'uih-property-import',
            array( $this, 'import_page' )
        );

    }

    /**
     * Import Screen
     */
    public function import_page() {

        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Custom Dynamic Tags', 'uih-property-data-manager' ); ?></h1>
            <h3><?php esc_html_e( 'Import Caretaker Name, Phone and Full Property Address', 'uih-property-data-manager' ); ?></h3>

            <form method="post" enctype="multipart/form-data">

                <?php wp_nonce_field('uih_csv_import'); ?>

                <p>
                    <input type="file" name="uih_csv" accept=".csv" required>
                </p>

                <p>
                    <input
                        type="submit"
                        name="uih_import_csv"
                        class="button button-primary"
                        value="<?php esc_attr_e(
                            'Import CSV',
                            'uih-property-data-manager'
                        ); ?>"
                    >
                </p>

            </form>
        </div>
        <?php

        if (
            isset($_POST['uih_import_csv']) &&
            check_admin_referer('uih_csv_import')
        ) {

            $this->process_import();

        }

    }


    /**
     * Process CSV
     */
    private function process_import() {

        if ( empty( $_FILES['uih_csv']['tmp_name'] ) ) {
            return;
        }

        $file = fopen(
            $_FILES['uih_csv']['tmp_name'],
            'r'
        );

        if ( ! $file ) {
            return;
        }

        $header = fgetcsv( $file );

        $updated   = 0;
        $unmatched = array();

        $fuzzy_matches = array();

        while ( ( $row = fgetcsv( $file ) ) !== false ) {

            if ( count( $header ) !== count( $row ) ) {
                continue;
            }

            $data = array_combine( $header, $row );

            $property_name = isset( $data['HOUSE NAME'] )
                ? trim( $data['HOUSE NAME'] )
                : '';

            $address = isset( $data['ADDRESS/EIRCODE'] )
                ? trim( $data['ADDRESS/EIRCODE'] )
                : '';

            $caretaker = isset( $data['CARETAKER WITH CONTACT NUMBER'] )
                ? trim( $data['CARETAKER WITH CONTACT NUMBER'] )
                : '';

            $post = get_page_by_title(
                $property_name,
                OBJECT,
                'post'
            );

            $post = ! empty( $post ) ? $post : false;

            /*
            |--------------------------------------------------------------------------
            | Exact Match
            |--------------------------------------------------------------------------
            */
            if ( $post ) {

                update_post_meta(
                    $post->ID,
                    '_uih_full_address',
                    $address
                );

                update_post_meta(
                    $post->ID,
                    '_uih_caretaker_contact',
                    $caretaker
                );

                $updated++;
                continue;
            }

            /*
            |--------------------------------------------------------------------------
            | Fuzzy Match (95%+)
            |--------------------------------------------------------------------------
            */
            $fuzzy = $this->find_fuzzy_property(
                $property_name
            );

            if ( $fuzzy ) {

                $fuzzy_matches[] = array(
                    'csv_name'   => $property_name,
                    'matched_to' => $fuzzy['post']->post_title,
                    'score'      => round( $fuzzy['score'], 2 ),
                );

                update_post_meta(
                    $fuzzy['post']->ID,
                    '_uih_full_address',
                    $address
                );

                update_post_meta(
                    $fuzzy['post']->ID,
                    '_uih_caretaker_contact',
                    $caretaker
                );

                $updated++;

            } else {

                $unmatched[] =
                    $property_name .
                    ' (No match found)';

            }

        }

        fclose( $file );

        $this->show_results(
            $updated,
            $unmatched,
            $fuzzy_matches
        );

    }

    public function find_fuzzy_property($csv_property_name) {

        $posts = get_posts(
            array(
                'post_type'      => 'post',
                'posts_per_page' => -1,
                'post_status'    => 'publish',
            )
        );

        $best_match = false;
        $best_score = 0;

        foreach ( $posts as $post ) {

            similar_text(
                strtolower(
                    trim( $csv_property_name )
                ),
                strtolower(
                    trim( $post->post_title )
                ),
                $percent
            );

            if ( $percent > $best_score ) {

                $best_score = $percent;
                $best_match = $post;

            }

        }

        if ( $best_score >= 95 ) {

            return array(
                'post'  => $best_match,
                'score' => $best_score,
            );

        }

        return false;
    }

    /** 
     * Show Import Results
     */
    private function show_results(
        $updated,
        $unmatched,
        $fuzzy_matches = array()
    ) {

        echo '<div class="notice notice-success">';
        echo '<p>';
        echo esc_html(
            $updated
        ) . ' properties updated.';
        echo '</p>';
        echo '</div>';

        if ( ! empty( $fuzzy_matches ) ) {

            echo '<div class="notice notice-info">';
            echo '<p><strong>Fuzzy Matches Used</strong></p>';
            echo '<ul>';

            foreach ( $fuzzy_matches as $match ) {

                echo '<li>';
                echo esc_html(
                    $match['csv_name']
                    . ' → '
                    . $match['matched_to']
                    . ' ('
                    . $match['score']
                    . '%)'
                );
                echo '</li>';
            }

            echo '</ul>';
            echo '</div>';
        }

        if ( empty( $unmatched ) ) {
            return;
        }

        echo '<div class="notice notice-warning">';

        echo '<p><strong>Unmatched Properties:</strong></p>';

        echo '<ul>';

        foreach ( $unmatched as $property ) {

            echo '<li>' .
                esc_html( $property ) .
                '</li>';

        }

        echo '</ul>';

        echo '</div>';

    }

}