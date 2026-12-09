<?php
/**
 * Dogwood Theme functions and definitions
 *
 * This file is the same on every Dogwood site and is replaced on every update.
 * Do not add site-specific code here. It belongs in the Dogwood Utility plugin:
 * wp-content/plugins/dogwood-utility/functions/
 *
 * @package DogwoodChild
 */

// Exit if accessed directly to prevent direct file access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Define Child Theme Constants
 *
 * The version is read from the style.css header, so it lives in one place only.
 */
if ( ! defined( 'CHILD_THEME_DOGWOOD_VERSION' ) ) {
	define( 'CHILD_THEME_DOGWOOD_VERSION', (string) wp_get_theme( get_stylesheet() )->get( 'Version' ) );
}

/**
 * Cache-busting version for a file in this theme.
 * Uses the file's last-modified time, so browsers and page caches fetch a fresh
 * copy as soon as the file changes. Falls back to the theme version.
 *
 * @param string $relative_path Path inside the theme folder, for example 'style.css'.
 * @return string
 */
function dogwood_child_asset_version( $relative_path ) {
	$file = get_stylesheet_directory() . '/' . ltrim( $relative_path, '/' );
	$time = file_exists( $file ) ? filemtime( $file ) : false;

	return $time ? (string) $time : CHILD_THEME_DOGWOOD_VERSION;
}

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
		dogwood_child_asset_version( 'style.css' ),
		'all'
	);
}
add_action( 'wp_enqueue_scripts', 'dogwood_enqueue_styles', 20 );

/**
 * Register custom admin menu item targeting Elementor Theme Builder directly.
 * Only shown when Elementor Pro is running: without it there is no Theme Builder
 * and the link would land on an "Invalid post type" error.
 */
function dogwood_add_theme_builder_menu() {
	if ( ! defined( 'ELEMENTOR_PRO_VERSION' ) ) {
		return;
	}

	add_menu_page(
		__( 'Theme Builder', 'dogwood-child' ),
		__( 'Theme Builder', 'dogwood-child' ),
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
 * Whether this theme brands the login screen. On by default.
 *
 * To switch it off on one site (for example when LoginPress or Colorlib Login
 * Customizer manages the login screen), add this line to the Dogwood Utility plugin:
 *
 *     add_filter( 'dogwood_child_login_branding', '__return_false' );
 *
 * @return bool
 */
function dogwood_child_login_branding_enabled() {
	return (bool) apply_filters( 'dogwood_child_login_branding', true );
}

/**
 * Custom Login Logo
 * The rules live in assets/css/login.css.
 */
function dogwood_login_logo() {
	if ( ! dogwood_child_login_branding_enabled() ) {
		return;
	}

	wp_enqueue_style(
		'dogwood-child-login',
		get_stylesheet_directory_uri() . '/assets/css/login.css',
		array( 'login' ),
		dogwood_child_asset_version( 'assets/css/login.css' )
	);
}
add_action( 'login_enqueue_scripts', 'dogwood_login_logo' );

/**
 * Point the login logo at the site instead of wordpress.org.
 *
 * @param string $url Default link.
 * @return string
 */
function dogwood_child_login_header_url( $url ) {
	return dogwood_child_login_branding_enabled() ? home_url( '/' ) : $url;
}
add_filter( 'login_headerurl', 'dogwood_child_login_header_url' );

/**
 * Use the site name as the login logo's text.
 *
 * @param string $text Default text.
 * @return string
 */
function dogwood_child_login_header_text( $text ) {
	return dogwood_child_login_branding_enabled() ? get_bloginfo( 'name' ) : $text;
}
add_filter( 'login_headertext', 'dogwood_child_login_header_text' );

/**
 * Styling the WordPress Admin Button Red to Reduce Client Mistakes.
 * The rules live in assets/css/editor-button.css and load on editing screens only.
 *
 * @param string $hook_suffix The admin page being loaded.
 */
function dogwood_child_editor_button_styles( $hook_suffix ) {
	if ( ! in_array( $hook_suffix, array( 'post.php', 'post-new.php', 'site-editor.php' ), true ) ) {
		return;
	}

	wp_enqueue_style(
		'dogwood-child-editor-button',
		get_stylesheet_directory_uri() . '/assets/css/editor-button.css',
		array(),
		dogwood_child_asset_version( 'assets/css/editor-button.css' )
	);
}
add_action( 'admin_enqueue_scripts', 'dogwood_child_editor_button_styles' );

/**
 * Theme updates from GitHub.
 */

// Testing Console Log

function console_log($data, $label = null) {

    $output = json_encode($data, JSON_HEX_TAG);

    $prefix = $label ? json_encode($label, JSON_HEX_TAG) . ', ' : '';



    echo "<script>console.log({$prefix}{$output});</script>";

}

// Git Updater Below Stays
require_once get_stylesheet_directory() . '/inc/updater.php';

