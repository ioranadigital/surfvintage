<?php
/**
 * Promotional banner shown at the top of plugin admin pages.
 *
 * Persists per-user dismissal in user_meta so the banner stays
 * dismissed until it is reset (e.g. by clearing the meta or shipping
 * a new campaign id).
 *
 * @package Themewant_Product_Gallery
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class TWPGY_PromoBanner {

    const USER_META_KEY = 'twpgy_promo_banner_dismissed';
    const NONCE_ACTION  = 'twpgy_promo_banner_nonce';
    const AJAX_ACTION   = 'twpgy_promo_banner_dismiss';
    const PROMO_URL     = 'https://themewant.com/plugins/demo/easygallery/pricing/';

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        add_action( 'admin_notices', array( $this, 'twpgy_render_promo_banner' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'twpgy_enqueue_promo_banner_assets' ) );
        add_action( 'wp_ajax_' . self::AJAX_ACTION, array( $this, 'twpgy_dismiss_promo_banner' ) );
        add_action( 'in_admin_header', array( $this, 'twpgy_suppress_other_admin_notices' ), PHP_INT_MAX );
    }

    /**
     * On the plugin's main settings page, strip every other admin notice
     * so only our promo banner renders. Runs late on `in_admin_header`
     * (which fires just before WP prints notices) and re-adds the banner
     * callback after wiping the notice hooks.
     */
    public function twpgy_suppress_other_admin_notices() {

        if ( ! isset( $_GET['page'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            return;
        }

        $page             = sanitize_text_field( wp_unslash( $_GET['page'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $suppressed_pages = array( 'twpgy-woo-gallery', 'twpgy-overview', 'twpgy-our-plugins' );
        if ( ! in_array( $page, $suppressed_pages, true ) ) {
            return;
        }

        remove_all_actions( 'admin_notices' );
        remove_all_actions( 'all_admin_notices' );
        remove_all_actions( 'user_admin_notices' );
        remove_all_actions( 'network_admin_notices' );

        add_action( 'admin_notices', array( $this, 'twpgy_render_promo_banner' ) );
    }

    /**
     * Whether the banner should display on the current admin screen.
     *
     * Shown on: the WordPress dashboard, the plugin's own admin pages
     * (any page slug prefixed with `twpgy-`), and the Easy Woo Layouts
     * CPT list/edit screens. Kept off everything else so it doesn't
     * leak onto unrelated admin areas.
     */
    private function twpgy_is_allowed_screen() {

        if ( ! current_user_can( 'manage_options' ) ) {
            return false;
        }

        $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

        // WordPress dashboard (index.php).
        if ( $screen && 'dashboard' === $screen->id ) {
            return true;
        }

        // Plugin pages registered under our menu — page slug starts with 'twpgy-'.
        // Read-only check; no state change, so a nonce is not required here.
        if ( isset( $_GET['page'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $page = sanitize_text_field( wp_unslash( $_GET['page'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            if ( 0 === strpos( $page, 'twpgy-' ) ) {
                return true;
            }
        }

        // Layouts CPT list and edit screens.
        if ( $screen && isset( $screen->post_type ) && 'twpgy_woo_layouts' === $screen->post_type ) {
            return true;
        }

        return false;
    }

    /**
     * Whether the current user has dismissed the banner for the
     * currently-running plugin version.
     *
     * Dismissal is version-scoped: the dismissed plugin version is
     * stored in user_meta. When the plugin updates to a newer version,
     * the stored value no longer matches TWPGY_VERSION and the banner
     * automatically reappears so users see the new release's promo.
     */
    private function twpgy_is_dismissed() {
        $user_id = get_current_user_id();
        if ( ! $user_id ) {
            return true;
        }

        $dismissed_version = get_user_meta( $user_id, self::USER_META_KEY, true );
        if ( empty( $dismissed_version ) ) {
            return false;
        }

        return version_compare( (string) $dismissed_version, TWPGY_VERSION, '>=' );
    }

    /**
     * Enqueue the dismiss script only when the banner will render.
     */
    public function twpgy_enqueue_promo_banner_assets( $hook ) {

        if ( ! $this->twpgy_is_allowed_screen() || $this->twpgy_is_dismissed() ) {
            return;
        }

        wp_enqueue_script(
            'twpgy-promo-banner',
            TWPGY_GALLERY_PL_URL . 'admin/assets/js/promo-banner.js',
            array( 'jquery' ),
            TWPGY_VERSION,
            true
        );

        wp_localize_script(
            'twpgy-promo-banner',
            'twpgyPromoBanner',
            array(
                'ajaxUrl' => admin_url( 'admin-ajax.php' ),
                'nonce'   => wp_create_nonce( self::NONCE_ACTION ),
                'action'  => self::AJAX_ACTION,
            )
        );
    }

    /**
     * Render the banner.
     */
    public function twpgy_render_promo_banner() {

        if ( ! $this->twpgy_is_allowed_screen() || $this->twpgy_is_dismissed() ) {
            return;
        }
        ?>
        <div class="twpgy-promo-banner" role="region" aria-label="<?php esc_attr_e( 'Easy Product Gallery promotional offer', 'themewant-product-gallery' ); ?>">
            <div class="twpgy-promo-banner__inner">
                <div class="twpgy-promo-banner__message">
                    <span class="twpgy-promo-banner__headline">
                        <?php esc_html_e( 'Build beautiful product galleries in minutes with Easy Product Gallery', 'themewant-product-gallery' ); ?>
                    </span>
                </div>

                <div class="twpgy-promo-banner__cta-group">
                    <div class="twpgy-promo-banner__discount" aria-hidden="true">
                        <?php esc_html_e( '65% Off', 'themewant-product-gallery' ); ?>
                    </div>

                    <div class="twpgy-promo-banner__cta">
                        <a href="<?php echo esc_url( self::PROMO_URL ); ?>" target="_blank" rel="noopener noreferrer" class="twpgy-promo-banner__btn">
                            <?php esc_html_e( 'Early Bird Offer', 'themewant-product-gallery' ); ?>
                        </a>
                    </div>
                </div>
            </div>

            <button type="button" class="twpgy-promo-banner__close" aria-label="<?php esc_attr_e( 'Dismiss this notice', 'themewant-product-gallery' ); ?>">
                <span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
            </button>
        </div>
        <?php
    }

    /**
     * AJAX handler — persist the dismissal in user meta.
     */
    public function twpgy_dismiss_promo_banner() {

        check_ajax_referer( self::NONCE_ACTION, 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Permission denied.', 'themewant-product-gallery' ) ), 403 );
        }

        $user_id = get_current_user_id();
        if ( ! $user_id ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Not logged in.', 'themewant-product-gallery' ) ), 401 );
        }

        // Store the plugin version that was dismissed, not a flag — that
        // way the next release will automatically re-surface the banner.
        update_user_meta( $user_id, self::USER_META_KEY, TWPGY_VERSION );

        wp_send_json_success();
    }
}
