<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Settings form rendered under the UUPD Server menu.
 *
 * - API Bearer key
 * - Loader include paths (updater + license UI)
 */
class UUPD_Settings_Page {

    /**
     * Called by UUPD_Core.
     */
    public function register_hooks() {
        // Settings render under UUPD Server → Settings via UUPD_Admin_Menu.
    }
/**
     * Render & process the settings form.
     */
    public function render_settings_page() {

        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        // Handle save
        if (
            isset( $_POST['uupd_settings_nonce'] )
            && wp_verify_nonce( $_POST['uupd_settings_nonce'], 'uupd_settings_save' )
        ) {
            update_option( 'uupd_allow_rotate', isset( $_POST['uupd_allow_rotate'] ) ? '1' : '0' );
            update_option( 'uupd_allow_query_license_key', isset( $_POST['uupd_allow_query_license_key'] ) ? '1' : '0' );
            update_option( 'uupd_license_history_enabled', isset( $_POST['uupd_license_history_enabled'] ) ? '1' : '0' );
            $was_children_enabled = '1' === (string) get_option( 'uupd_allow_children', '0' );
            $children_enabled = isset( $_POST['uupd_allow_children'] );
            update_option( 'uupd_allow_children', $children_enabled ? '1' : '0' );
            if ( isset( $_POST['uupd_max_children'] ) ) {
                $requested_max = trim( (string) wp_unslash( $_POST['uupd_max_children'] ) );
                update_option( 'uupd_max_children', '' === $requested_max ? 'auto' : min( 100000, absint( $requested_max ) ) );
            }
            if ( $was_children_enabled && ! $children_enabled && ! isset( $_POST['uupd_keep_children_active'] ) ) {
                $masters = get_posts( array( 'post_type' => 'uupd_license', 'post_status' => 'publish', 'fields' => 'ids', 'posts_per_page' => -1 ) );
                foreach ( $masters as $master_id ) {
                    if ( ! get_post_meta( $master_id, 'uupd_parent_license_id', true ) && ! metadata_exists( 'post', $master_id, 'uupd_allow_children' ) ) {
                        uupd_revoke_all_child_licenses( $master_id );
                    }
                }
            }
            // Bearer key
            if ( isset( $_POST['uupd_bearer_key'] ) ) {
                update_option(
                    'uupd_bearer_key',
                    sanitize_text_field( wp_unslash( $_POST['uupd_bearer_key'] ) )
                );
            }

            // Global vendor/provider
            if ( isset( $_POST['uupd_global_vendor'] ) ) {
                update_option(
                    'uupd_global_vendor',
                    sanitize_key( wp_unslash( $_POST['uupd_global_vendor'] ) )
                );
            }

            if ( isset( $_POST['uupd_global_provider'] ) ) {
                update_option(
                    'uupd_global_provider',
                    sanitize_key( wp_unslash( $_POST['uupd_global_provider'] ) )
                );
            }

            // Loader paths
            if ( isset( $_POST['uupd_loader_updater_path'] ) ) {
                $val = trim( wp_unslash( $_POST['uupd_loader_updater_path'] ) );
                update_option( 'uupd_loader_updater_path', sanitize_text_field( $val ) );
            }

            if ( isset( $_POST['uupd_loader_license_ui_path'] ) ) {
                $val = trim( wp_unslash( $_POST['uupd_loader_license_ui_path'] ) );
                update_option( 'uupd_loader_license_ui_path', sanitize_text_field( $val ) );
            }

            foreach ( [ 'updater_namespace' => 'UUPD\\V2', 'updater_class' => 'UUPD_Updater_V2', 'ui_namespace' => 'UUPD\\UI\\License\\V1', 'ui_class' => 'UUPD_License_UI' ] as $field => $default ) {
                $key = 'uupd_loader_' . $field;
                $value = isset( $_POST[ $key ] ) ? trim( sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) ) : '';
                if ( '' === $value ) { update_option( $key, $default ); }
                elseif ( self::valid_php_name( $value, strpos( $field, 'namespace' ) !== false ) ) { update_option( $key, $value ); }
            }

            echo '<div class="updated"><p>' . esc_html__( 'Settings saved.', 'uupd-server' ) . '</p></div>';
        }

        $bearer         = get_option( 'uupd_bearer_key', '' );
        $global_vendor  = get_option( 'uupd_global_vendor', '' );
        $global_provider = get_option( 'uupd_global_provider', '' );
        $updater_path   = get_option( 'uupd_loader_updater_path', '/inc/updater.php' );
        $licenseui_path = get_option( 'uupd_loader_license_ui_path', '/inc/class-uupd-license-ui.php' );
        $updater_namespace = get_option( 'uupd_loader_updater_namespace', 'UUPD\\V2' );
        $updater_class = get_option( 'uupd_loader_updater_class', 'UUPD_Updater_V2' );
        $ui_namespace = get_option( 'uupd_loader_ui_namespace', 'UUPD\\UI\\License\\V1' );
        $ui_class = get_option( 'uupd_loader_ui_class', 'UUPD_License_UI' );
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'UUPD Server Settings', 'uupd-server' ); ?></h1>

            <form method="post">
                <?php wp_nonce_field( 'uupd_settings_save', 'uupd_settings_nonce' ); ?>

                <table class="form-table" role="presentation">
                    <tr><th scope="row"><?php esc_html_e( 'Legacy metadata query-key transport', 'uupd-server' ); ?></th><td><label><input type="checkbox" name="uupd_allow_query_license_key" value="1" <?php checked( get_option( 'uupd_allow_query_license_key', '1' ), '1' ); ?>> <?php esc_html_e( 'Accept licence keys from the metadata key query parameter', 'uupd-server' ); ?></label><p class="description"><?php esc_html_e( 'Disable after clients use Authorization: Bearer. This setting also applies to installed UUPD compatibility metadata adapters. Define UUPD_ALLOW_QUERY_LICENSE_KEY as false in wp-config.php to force query keys off.', 'uupd-server' ); ?></p></td></tr>
                    <tr><th scope="row"><?php esc_html_e( 'Licence interaction history', 'uupd-server' ); ?></th><td><label><input type="checkbox" name="uupd_license_history_enabled" value="1" <?php checked( get_option( 'uupd_license_history_enabled', '0' ), '1' ); ?>> <?php esc_html_e( 'Keep the latest 20 events per licence', 'uupd-server' ); ?></label><p class="description"><?php esc_html_e( 'Records issuance, checks, activations, updates and renewals for fault finding. Keys, domains and full request data are excluded.', 'uupd-server' ); ?></p></td></tr>
                    <tr><th scope="row"><?php esc_html_e( 'Key rotation', 'uupd-server' ); ?></th><td><label><input type="checkbox" name="uupd_allow_rotate" value="1" <?php checked( get_option( 'uupd_allow_rotate', '1' ), '1' ); ?>> <?php esc_html_e( 'Allow licence key rotation by default', 'uupd-server' ); ?></label></td></tr>
                    <tr><th scope="row"><?php esc_html_e( 'Child licences', 'uupd-server' ); ?></th><td><label><input type="checkbox" name="uupd_allow_children" value="1" <?php checked( get_option( 'uupd_allow_children', '0' ), '1' ); ?>> <?php esc_html_e( 'Allow child licences by default', 'uupd-server' ); ?></label><p><label><input type="checkbox" name="uupd_keep_children_active" value="1"> <?php esc_html_e( 'Keep existing child keys active if I turn this setting off', 'uupd-server' ); ?></label></p><p class="description"><?php esc_html_e( 'By default, turning child licences off revokes existing children on licences that inherit this setting and releases their activations.', 'uupd-server' ); ?></p></td></tr>
                    <tr><th scope="row"><label for="uupd_max_children"><?php esc_html_e( 'Default maximum child keys', 'uupd-server' ); ?></label></th><td><input type="number" id="uupd_max_children" name="uupd_max_children" min="0" step="1" value="<?php echo esc_attr( is_numeric( get_option( 'uupd_max_children', 'auto' ) ) ? get_option( 'uupd_max_children', 'auto' ) : '' ); ?>" class="small-text"><p class="description"><?php esc_html_e( 'Leave blank for automatic: the master activation limit, or unlimited when the master has unlimited activations. Any number entered is capped by each master’s activation limit.', 'uupd-server' ); ?></p></td></tr>

                    <tr>
                        <th scope="row">
                            <label for="uupd_bearer_key">
                                <?php esc_html_e( 'API Bearer key', 'uupd-server' ); ?>
                            </label>
                        </th>
                        <td>
                            <input type="text"
                                   id="uupd_bearer_key"
                                   name="uupd_bearer_key"
                                   value="<?php echo esc_attr( $bearer ); ?>"
                                   class="regular-text" />
                            <p class="description">
                                <?php esc_html_e( 'Use this in Authorization: Bearer &lt;key&gt; for server-side API calls (e.g. WooCommerce).', 'uupd-server' ); ?>
                            </p>
                        </td>
                    </tr>


                    <tr>
                        <th scope="row">
                            <label for="uupd_global_vendor">
                                <?php esc_html_e( 'Global vendor slug', 'uupd-server' ); ?>
                            </label>
                        </th>
                        <td>
                            <input type="text"
                                   id="uupd_global_vendor"
                                   name="uupd_global_vendor"
                                   value="<?php echo esc_attr( $global_vendor ); ?>"
                                   class="regular-text code"
                                   placeholder="rup" />
                            <p class="description">
                                <?php esc_html_e( 'Used in generated loader constants and vendor-aware UI/updater registration.', 'uupd-server' ); ?>
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="uupd_global_provider">
                                <?php esc_html_e( 'Global provider slug', 'uupd-server' ); ?>
                            </label>
                        </th>
                        <td>
                            <input type="text"
                                   id="uupd_global_provider"
                                   name="uupd_global_provider"
                                   value="<?php echo esc_attr( $global_provider ); ?>"
                                   class="regular-text code"
                                   placeholder="tdlab" />
                            <p class="description">
                                <?php esc_html_e( 'Optional provider constant for generated loaders.', 'uupd-server' ); ?>
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="uupd_loader_updater_path">
                                <?php esc_html_e( 'Updater include path', 'uupd-server' ); ?>
                            </label>
                        </th>
                        <td>
                            <input type="text"
                                   id="uupd_loader_updater_path"
                                   name="uupd_loader_updater_path"
                                   value="<?php echo esc_attr( $updater_path ); ?>"
                                   class="regular-text code"
                                   placeholder="/inc/updater.php" />
                            <p class="description">
                                <?php esc_html_e( 'Relative path from the plugin main file to updater.php. Use UUPD updater version 2.2.0 or newer for the generated Authorization: Bearer transport.', 'uupd-server' ); ?>
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="uupd_loader_license_ui_path">
                                <?php esc_html_e( 'License UI include path', 'uupd-server' ); ?>
                            </label>
                        </th>
                        <td>
                            <input type="text"
                                   id="uupd_loader_license_ui_path"
                                   name="uupd_loader_license_ui_path"
                                   value="<?php echo esc_attr( $licenseui_path ); ?>"
                                   class="regular-text code"
                                   placeholder="/inc/class-uupd-license-ui.php" />
                            <p class="description">
                                <?php esc_html_e( 'Relative path from the plugin main file to class-uupd-license-ui.php. Used in the generated loader snippet.', 'uupd-server' ); ?>
                            </p>
                        </td>
                    </tr>

                    <?php foreach ( [ 'updater_namespace' => [ 'Updater namespace', $updater_namespace ], 'updater_class' => [ 'Updater class', $updater_class ], 'ui_namespace' => [ 'License UI namespace', $ui_namespace ], 'ui_class' => [ 'License UI class', $ui_class ] ] as $field => $setting ) : ?>
                    <tr><th scope="row"><label for="uupd_loader_<?php echo esc_attr( $field ); ?>"><?php echo esc_html( $setting[0] ); ?></label></th><td><input type="text" class="regular-text code" id="uupd_loader_<?php echo esc_attr( $field ); ?>" name="uupd_loader_<?php echo esc_attr( $field ); ?>" value="<?php echo esc_attr( $setting[1] ); ?>"><p class="description"><?php esc_html_e( 'Global default used in generated client loaders; per-product values can override it.', 'uupd-server' ); ?></p></td></tr>
                    <?php endforeach; ?>

                </table>

                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }

    private static function valid_php_name( $value, $namespace ) {
        $value = ltrim( trim( (string) $value ), '\\' );
        $parts = explode( '\\', $value );
        if ( ! $namespace && count( $parts ) !== 1 ) { return false; }
        foreach ( $parts as $part ) { if ( ! preg_match( '/^[A-Za-z_][A-Za-z0-9_]*$/D', $part ) ) { return false; } }
        return true;
    }
}
