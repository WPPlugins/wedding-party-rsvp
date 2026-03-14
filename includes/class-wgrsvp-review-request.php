<?php
/**
 * Review request admin notice after 7 days of use.
 *
 * @package Wedding_Party_RSVP
 * @since 7.3
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WGRSVP_Review_Request' ) ) {

	/**
	 * Class WGRSVP_Review_Request
	 *
	 * Asks users for a review 7 days after they start using the plugin.
	 */
	class WGRSVP_Review_Request {

		const OPT_INSTALLED_AT = 'wgrsvp_review_request_installed_at';
		const OPT_DISMISSED    = 'wgrsvp_review_request_dismissed';
		const DAYS_BEFORE_ASK  = 7;
		const REVIEW_URL       = 'https://wordpress.org/support/plugin/wedding-party-rsvp/reviews/#new-post';

		/**
		 * Constructor. Hooks into admin.
		 */
		public function __construct() {
			add_action( 'admin_notices', array( $this, 'maybe_show_notice' ) );
			add_action( 'admin_init', array( $this, 'handle_dismiss' ) );
		}

		/**
		 * Check if we should show the review notice.
		 *
		 * @return bool
		 */
		private function should_show() {
			if ( ! current_user_can( 'manage_options' ) ) {
				return false;
			}
			if ( get_option( self::OPT_DISMISSED, 0 ) ) {
				return false;
			}
			$installed_at = (int) get_option( self::OPT_INSTALLED_AT, 0 );
			if ( ! $installed_at ) {
				return false;
			}
			$days_elapsed = ( time() - $installed_at ) / DAY_IN_SECONDS;
			return $days_elapsed >= self::DAYS_BEFORE_ASK;
		}

		/**
		 * Output the review request notice.
		 */
		public function maybe_show_notice() {
			if ( ! $this->should_show() ) {
				return;
			}
			$dismiss_url = wp_nonce_url(
				add_query_arg( 'wgrsvp_review_dismiss', '1' ),
				'wgrsvp_review_dismiss'
			);
			?>
			<div class="notice notice-info is-dismissible wgrsvp-review-notice" style="position:relative;">
				<p>
					<?php
					echo wp_kses(
						sprintf(
							/* translators: 1: plugin name, 2: opening anchor, 3: closing anchor, 4: dismiss link */
							__( 'You\'ve been using %1$s for a while. If it has been helpful, would you mind leaving a review? %2$sLeave a review%3$s — or %4$s dismiss this message.', 'wedding-party-rsvp' ),
							'<strong>Wedding Party RSVP</strong>',
							'<a href="' . esc_url( self::REVIEW_URL ) . '" target="_blank" rel="noopener noreferrer">',
							'</a>',
							'<a href="' . esc_url( $dismiss_url ) . '">'
						),
						array(
							'strong' => array(),
							'a'      => array(
								'href'   => array(),
								'target' => array(),
								'rel'    => array(),
							),
						)
					);
					?>
				</p>
			</div>
			<?php
		}

		/**
		 * Handle dismiss action (set option so we don't show again).
		 */
		public function handle_dismiss() {
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}
			if ( empty( $_GET['wgrsvp_review_dismiss'] ) || ! isset( $_GET['_wpnonce'] ) ) {
				return;
			}
			if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'wgrsvp_review_dismiss' ) ) {
				return;
			}
			update_option( self::OPT_DISMISSED, 1 );
			wp_safe_redirect( remove_query_arg( array( 'wgrsvp_review_dismiss', '_wpnonce' ) ) );
			exit;
		}
	}
}
