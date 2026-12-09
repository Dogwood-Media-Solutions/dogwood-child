<?php
/**
 * Dogwood Theme functions and definitions
 *
 * @package HelloElementorChild
 */

// Exit if accessed directly to prevent direct file access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Define Child Theme Constants
 */
define( 'CHILD_THEME_DOGWOOD_VERSION', '4.6.0' );

/**
 * Load child theme css.
 * Only depends on the parent stylesheet if Hello Elementor actually registered it
 * (if that handle is missing, WordPress silently skips the child stylesheet).
 *
 * @return void
 */
function dogwood_enqueue_styles() {
	$deps = wp_style_is( 'hello-elementor-theme-style', 'registered' ) ? array( 'hello-elementor-theme-style' ) : array();

	wp_enqueue_style(
		'dogwood-theme-css',
		get_stylesheet_directory_uri() . '/style.css',
		$deps,
		CHILD_THEME_DOGWOOD_VERSION,
		'all'
	);
}
add_action( 'wp_enqueue_scripts', 'dogwood_enqueue_styles', 20 );

/* ==========================================================================
ADD YOUR CUSTOM CODES BELOW THIS LINE
========================================================================== */

/**
 * Register custom admin menu item targeting Elementor Theme Builder directly
 */
function dogwood_add_theme_builder_menu() {
	add_menu_page(
		'Theme Builder',
		'Theme Builder',
		'manage_options',
		'edit.php?post_type=elementor_library&tabs_group=theme',
		'',
		'dashicons-art',
		1
	);
}
add_action( 'admin_menu', 'dogwood_add_theme_builder_menu' );

/**
 * Activates the 'menu_order' filter and then hooks into 'menu_order'
 */
add_filter( 'custom_menu_order', '__return_true' );
add_filter( 'menu_order', 'dogwood_admin_menu_order' );

/**
 * Helper function to move an element inside an array
 */
function dogwood_move_array_element( &$array, $a, $b ) {
	$out = array_splice( $array, $a, 1 );
	array_splice( $array, $b, 0, $out );
}

/**
 * Filters WordPress' default menu order
 */
function dogwood_admin_menu_order( $menu_order ) {
	if ( ! is_array( $menu_order ) ) {
		return $menu_order;
	}

	$new_positions = array(
		'edit.php?post_type=elementor_library&tabs_group=theme' => 10,
	);

	foreach ( $new_positions as $value => $new_index ) {
		$current_index = array_search( $value, $menu_order, true );
		if ( false !== $current_index ) {
			dogwood_move_array_element( $menu_order, $current_index, $new_index );
		}
	}

	return $menu_order;
}

/**
 * Custom Login Logo
 */
function dogwood_login_logo() {
	$logo_url = get_stylesheet_directory_uri() . '/assets/images/cropped-DMSTree.png';
	?>
	<style type="text/css">
		body.login div#login h1 a {
			background-image: url(<?php echo esc_url( $logo_url ); ?>);
			padding-bottom: 30px;
			background-size: contain;
			width: 100%;
		}
	</style>
	<?php
}
add_action( 'login_enqueue_scripts', 'dogwood_login_logo' );

// Point the login logo at the site instead of wordpress.org.
add_filter( 'login_headerurl', function () {
	return home_url( '/' );
} );
add_filter( 'login_headertext', function () {
	return get_bloginfo( 'name' );
} );

/**
 * Styling the WordPress Admin Button Red to Reduce Client Mistakes
 * (.editor-header = WP 6.6+, .edit-post-header = older WP)
 */
add_action( 'admin_head', function () {
	?>
	<style>
		.editor-header a.components-button[href*="post.php"],
		.editor-header a[href*="action=edit"],
		.edit-post-header a.components-button[href*="post.php"],
		.edit-post-header a[href*="action=edit"],
		#elementor-switch-mode-button,
		.elementor-switch-mode-wrapper a,
		.components-button.elementor-switch-mode-off {
			background-color: #dc3545 !important;
			color: #ffffff !important;
			border: 1px solid #dc3545 !important;
			font-weight: 600 !important;
			opacity: 1 !important;
			box-shadow: none !important;
		}

		.editor-header a.components-button[href*="post.php"]:hover,
		.editor-header a[href*="action=edit"]:hover,
		.edit-post-header a.components-button[href*="post.php"]:hover,
		.edit-post-header a[href*="action=edit"]:hover,
		#elementor-switch-mode-button:hover,
		.elementor-switch-mode-wrapper a:hover {
			background-color: #bd2130 !important;
			color: #ffffff !important;
			border-color: #b21f2d !important;
		}
	</style>
	<?php
} );