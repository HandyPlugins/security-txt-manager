<?php
/**
 * Admin Page
 *
 * @package SecuritytxtManager
 */

namespace SecuritytxtManager\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

use const SecuritytxtManager\Constants\CAPABILITY;
use const SecuritytxtManager\Constants\SETTING_OPTION;

/**
 * Default setup routine
 *
 * @return void
 */
function setup() {
	if ( SECURITY_TXT_MANAGER_IS_NETWORK ) {
		add_action( 'network_admin_menu', __NAMESPACE__ . '\\network_admin_menu' );
	} else {
		add_action( 'admin_menu', __NAMESPACE__ . '\\admin_menu' );
	}
	add_action( 'admin_init', __NAMESPACE__ . '\\save_settings' );
}

/**
 * Add admin menu
 *
 * @return void
 */
function network_admin_menu() {
	add_submenu_page(
		'settings.php',
		esc_html__( 'Security.txt', 'security-txt-manager' ),
		esc_html__( 'Security.txt', 'security-txt-manager' ),
		'manage_network',
		'security-txt-settings',
		__NAMESPACE__ . '\\securitytxt_settings_screen'
	);
}

/**
 * Add admin menu
 *
 * @return void
 */
function admin_menu() {
	add_options_page(
		esc_html__( 'Security.txt', 'security-txt-manager' ),
		esc_html__( 'Security.txt', 'security-txt-manager' ),
		CAPABILITY,
		'security-txt-settings',
		__NAMESPACE__ . '\\securitytxt_settings_screen'
	);
}

/**
 * Settings screen
 *
 * @return void
 */
function securitytxt_settings_screen() {
	$settings = \SecuritytxtManager\Utils\get_settings();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Security.txt Manager', 'security-txt-manager' ); ?></h1>
		<?php if ( is_network_admin() ) : ?>
			<?php settings_errors(); ?>
		<?php endif; ?>

		<form method="post" action="">
			<?php
			wp_nonce_field( 'security_txt', 'security_txt_nonce' );
			?>
			<p>
				<?php
				// Translators: %1$s Link to securitytxt.org website
				printf( __( 'You can generate security.txt content on %1$s', 'security-txt-manager' ), '<a  rel="noopener" target="_blank" href="https://securitytxt.org/">securitytxt.org</a>' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				?>
			</p>
			<label class="screen-reader-text" for="security_txt_content"><?php esc_html_e( 'Security.txt content', 'security-txt-manager' ); ?></label>
			<textarea class="widefat code" rows="25" name="security_txt_content" id="security_txt_content"><?php echo esc_textarea( $settings['content'] ); ?></textarea>

			<table class="form-table">
				<tr>
					<th scope="row"><label for="is_sandbox"><?php esc_html_e( 'Credits', 'security-txt-manager' ); ?></label></th>
					<td>
						<label>
							<input type="checkbox" <?php checked( $settings['credits'], 1 ); ?> id="credits" name="credits" value="1">
							<?php esc_html_e( 'Enable credits at the bottom of your security.txt file.', 'security-txt-manager' ); ?>
						</label>
					</td>
				</tr>
			</table>

			<?php
			submit_button( esc_html__( 'Save Changes', 'security-txt-manager' ), 'submit primary' );
			?>
		</form>

		<?php server_configuration_notes(); ?>
	</div>
	<?php
}

/**
 * Server configuration notes.
 *
 * @return void
 */
function server_configuration_notes() {
	$apache_rules = <<<'APACHE'
# Add before the WordPress rewrite rules.
RewriteRule ^\.well-known/security\.txt$ index.php [L]
RewriteRule ^security\.txt$ index.php [L]
APACHE;

	$nginx_rules = <<<'NGINX'
location = /.well-known/security.txt {
	try_files $uri /index.php?$args;
}

location = /security.txt {
	try_files $uri /index.php?$args;
}
NGINX;
	?>
	<hr>
	<h2><?php esc_html_e( 'Server configuration', 'security-txt-manager' ); ?></h2>
	<p>
		<?php
		$message = sprintf(
			/* translators: 1: .well-known/security.txt URL, 2: security.txt URL. */
			esc_html__( 'The plugin registers WordPress rewrite rules for %1$s and %2$s. If your web server handles these paths before WordPress, add one of the rules below to pass the request to WordPress.', 'security-txt-manager' ),
			'<code>' . esc_html( wp_parse_url( home_url( '/.well-known/security.txt' ), PHP_URL_PATH ) ) . '</code>',
			'<code>' . esc_html( wp_parse_url( home_url( '/security.txt' ), PHP_URL_PATH ) ) . '</code>'
		);

		echo wp_kses( $message, [ 'code' => [] ] );
		?>
	</p>
	<h3><?php esc_html_e( 'Apache', 'security-txt-manager' ); ?></h3>
	<textarea class="large-text code" rows="4" readonly><?php echo esc_textarea( $apache_rules ); ?></textarea>
	<h3><?php esc_html_e( 'Nginx', 'security-txt-manager' ); ?></h3>
	<textarea class="large-text code" rows="8" readonly><?php echo esc_textarea( $nginx_rules ); ?></textarea>
	<?php
}

/**
 * Save settings
 *
 * @return void
 */
function save_settings() {
	$settings = [];

	$nonce = filter_input( INPUT_POST, 'security_txt_nonce', FILTER_SANITIZE_SPECIAL_CHARS );

	$capability = SECURITY_TXT_MANAGER_IS_NETWORK ? 'manage_network' : CAPABILITY;

	if ( wp_verify_nonce( $nonce, 'security_txt' ) && current_user_can( $capability ) ) {
		// Strip tags but keep percent-encoded characters (e.g. %20) that sanitize_textarea_field() would remove from URLs.
		$security_txt_content = wp_check_invalid_utf8( wp_strip_all_tags( (string) filter_input( INPUT_POST, 'security_txt_content' ) ) );
		$settings['content']  = $security_txt_content;
		$settings['credits']  = (bool) filter_input( INPUT_POST, 'credits' );

		if ( SECURITY_TXT_MANAGER_IS_NETWORK ) {
			update_site_option( SETTING_OPTION, $settings );
		} else {
			update_option( SETTING_OPTION, $settings, false );
		}

		add_settings_error( 'security-txt-settings', 'security-txt-settings', esc_html__( 'Settings saved.', 'security-txt-manager' ), 'success' );
	}

}
