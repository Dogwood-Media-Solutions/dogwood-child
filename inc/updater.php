<?php
/**
 * Theme updates from GitHub.
 *
 * How it works:
 *
 * 1. style.css carries an "Update URI" line that points at this theme's GitHub
 *    repository. Because of that line, WordPress never asks wordpress.org about
 *    this theme, and asks the code in this file instead.
 * 2. This file reads one small file from the newest published release on GitHub:
 *    update.json. It lists the newest version, the zip to download and the zip's
 *    SHA-256 fingerprint.
 * 3. If that version is higher than the one installed, WordPress shows the update
 *    like any other theme update, and installs it on its own because auto-updates
 *    are switched on for this theme (see dogwood_child_auto_update() below).
 * 4. Before installing, the downloaded zip's fingerprint is compared with the one
 *    in update.json. A zip that does not match is refused.
 *
 * Nothing here runs on the front end of a site. It only runs when WordPress
 * checks for updates.
 *
 * Requires WordPress 6.1 or later.
 *
 * @package DogwoodChild
 */

// Exit if accessed directly to prevent direct file access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The GitHub repository this theme updates from, as "account/repository".
 * Read from the "Update URI" line in style.css.
 *
 * @return string Empty when the line is missing, is not a GitHub address, or
 *                still holds the placeholder from an unbuilt copy.
 */
function dogwood_child_update_repo() {
	static $repo = null;

	if ( null !== $repo ) {
		return $repo;
	}

	$repo = '';
	$uri  = (string) wp_get_theme( get_stylesheet() )->get( 'UpdateURI' );

	if ( preg_match( '#^https://github\.com/([A-Za-z0-9_.-]+)/([A-Za-z0-9_.-]+)/?$#', $uri, $matches )
		&& 'YOUR-GITHUB-ACCOUNT' !== $matches[1]
	) {
		$repo = $matches[1] . '/' . $matches[2];
	}

	return $repo;
}

/**
 * Name of the cache entry that holds the last answer from GitHub.
 *
 * @return string
 */
function dogwood_child_update_cache_key() {
	return 'dogwood_child_update_' . md5( dogwood_child_update_repo() );
}

/**
 * Details of the newest published release, read from update.json on GitHub.
 * The answer is cached for an hour so GitHub is not asked on every check.
 *
 * @return array|false Array with version, package, sha256, requires,
 *                     requires_php and tested. False when there is nothing usable.
 */
function dogwood_child_update_manifest() {
	$repo = dogwood_child_update_repo();

	if ( '' === $repo ) {
		return false;
	}

	$cached = get_site_transient( dogwood_child_update_cache_key() );

	if ( is_array( $cached ) ) {
		return empty( $cached['version'] ) ? false : $cached;
	}

	// An empty array means "asked, nothing usable". It is cached too, so a GitHub
	// outage cannot slow down every admin page.
	$manifest = array();

	$response = wp_safe_remote_get(
		'https://github.com/' . $repo . '/releases/latest/download/update.json',
		array(
			'timeout'             => 10,
			'limit_response_size' => 20480,
		)
	);

	if ( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		// The zip must come from a release of this same repository. Anything else is ignored.
		$allowed_prefix = 'https://github.com/' . $repo . '/releases/download/';

		if ( is_array( $data )
			&& isset( $data['version'], $data['package'] )
			&& is_string( $data['version'] )
			&& is_string( $data['package'] )
			&& preg_match( '/^\d+\.\d+\.\d+$/', $data['version'] )
			&& 0 === strpos( $data['package'], $allowed_prefix )
		) {
			$manifest = array(
				'version'      => $data['version'],
				'package'      => $data['package'],
				'sha256'       => '',
				'requires'     => '',
				'requires_php' => '',
				'tested'       => '',
			);

			if ( isset( $data['sha256'] ) && is_string( $data['sha256'] ) && preg_match( '/^[a-f0-9]{64}$/', $data['sha256'] ) ) {
				$manifest['sha256'] = $data['sha256'];
			}

			foreach ( array( 'requires', 'requires_php', 'tested' ) as $field ) {
				if ( isset( $data[ $field ] ) && is_string( $data[ $field ] ) && preg_match( '/^\d+(\.\d+){0,2}$/', $data[ $field ] ) ) {
					$manifest[ $field ] = $data[ $field ];
				}
			}
		}
	}

	set_site_transient( dogwood_child_update_cache_key(), $manifest, HOUR_IN_SECONDS );

	return empty( $manifest ) ? false : $manifest;
}

/**
 * Tells WordPress about the newest release when it checks this theme for updates.
 * WordPress only offers it when the version is higher than the one installed.
 *
 * @param array|false $update           Update details so far.
 * @param array       $theme_data       Theme headers.
 * @param string      $theme_stylesheet Theme folder name.
 * @param string[]    $locales          Installed locales. Not used.
 * @return array|false
 */
function dogwood_child_check_for_update( $update, $theme_data, $theme_stylesheet, $locales = array() ) {
	if ( get_stylesheet() !== $theme_stylesheet ) {
		return $update;
	}

	$manifest = dogwood_child_update_manifest();

	if ( ! $manifest ) {
		return $update;
	}

	return array(
		'theme'        => $theme_stylesheet,
		'version'      => $manifest['version'],
		'new_version'  => $manifest['version'],
		'url'          => 'https://github.com/' . dogwood_child_update_repo() . '/releases/tag/v' . $manifest['version'],
		'package'      => $manifest['package'],
		'requires'     => $manifest['requires'],
		'requires_php' => $manifest['requires_php'],
		'tested'       => $manifest['tested'],
	);
}
add_filter( 'update_themes_github.com', 'dogwood_child_check_for_update', 10, 4 );

/**
 * Switches auto-updates on for this theme, so a published release installs
 * itself (WordPress checks about twice a day).
 *
 * To keep one site on manual updates, add this line to its wp-config.php:
 *
 *     define( 'DOGWOOD_CHILD_AUTO_UPDATE', false );
 *
 * @param bool|null $update Whether to update. Null means "use the site's own setting".
 * @param object    $item   The update offer.
 * @return bool|null
 */
function dogwood_child_auto_update( $update, $item ) {
	if ( ! is_object( $item ) || empty( $item->theme ) || get_stylesheet() !== $item->theme ) {
		return $update;
	}

	if ( defined( 'DOGWOOD_CHILD_AUTO_UPDATE' ) ) {
		return (bool) DOGWOOD_CHILD_AUTO_UPDATE;
	}

	return true;
}
add_filter( 'auto_update_theme', 'dogwood_child_auto_update', 10, 2 );

/**
 * Downloads the release zip and refuses it unless its SHA-256 fingerprint
 * matches the one published with the release.
 *
 * @param bool|string|WP_Error $reply      False to let WordPress download as usual.
 * @param string               $package    The zip address.
 * @param WP_Upgrader|null     $upgrader   The upgrader. Not used.
 * @param array                $hook_extra Extra details. Not used.
 * @return bool|string|WP_Error Path of the checked zip, an error, or the value passed in.
 */
function dogwood_child_verify_package( $reply, $package, $upgrader = null, $hook_extra = array() ) {
	if ( false !== $reply || ! is_string( $package ) || ! function_exists( 'download_url' ) ) {
		return $reply;
	}

	$manifest = dogwood_child_update_manifest();

	// Only act on this theme's own zip, and only when a fingerprint was published.
	if ( ! $manifest || $package !== $manifest['package'] || '' === $manifest['sha256'] ) {
		return $reply;
	}

	$file = download_url( $package, 300 );

	if ( is_wp_error( $file ) ) {
		return $file;
	}

	$actual = hash_file( 'sha256', $file );

	if ( ! is_string( $actual ) || ! hash_equals( $manifest['sha256'], $actual ) ) {
		wp_delete_file( $file );

		return new WP_Error(
			'dogwood_child_checksum_mismatch',
			__( 'The Dogwood theme update was not installed: the downloaded file does not match the published release.', 'dogwood-child' )
		);
	}

	return $file;
}
add_filter( 'upgrader_pre_download', 'dogwood_child_verify_package', 10, 4 );

/**
 * Keeps the theme in the folder it is already installed in.
 *
 * Release zips unpack to a folder called "dogwood-child". If a site has this
 * theme in a folder with another name, WordPress would install the update next
 * to it and remove the active one. Renaming the unpacked folder first avoids that.
 *
 * @param string|WP_Error $source        Unpacked folder.
 * @param string          $remote_source Folder that holds it.
 * @param WP_Upgrader     $upgrader      The upgrader. Not used.
 * @param array           $hook_extra    What is being updated.
 * @return string|WP_Error
 */
function dogwood_child_keep_theme_folder( $source, $remote_source, $upgrader = null, $hook_extra = array() ) {
	global $wp_filesystem;

	if ( is_wp_error( $source ) || ! is_array( $hook_extra ) || empty( $hook_extra['theme'] ) || get_stylesheet() !== $hook_extra['theme'] ) {
		return $source;
	}

	$wanted = trailingslashit( $remote_source ) . get_stylesheet();

	if ( untrailingslashit( $source ) === $wanted ) {
		return $source;
	}

	if ( $wp_filesystem && $wp_filesystem->move( $source, $wanted, true ) ) {
		return trailingslashit( $wanted );
	}

	return new WP_Error(
		'dogwood_child_folder_rename_failed',
		__( 'The Dogwood theme update was not installed: the update folder could not be renamed to match the installed theme.', 'dogwood-child' )
	);
}
add_filter( 'upgrader_source_selection', 'dogwood_child_keep_theme_folder', 10, 4 );

/**
 * Forgets the cached answer from GitHub whenever someone opens
 * Dashboard > Updates, so a release published a minute ago shows up there.
 */
function dogwood_child_clear_update_cache() {
	if ( '' !== dogwood_child_update_repo() ) {
		delete_site_transient( dogwood_child_update_cache_key() );
	}
}
add_action( 'load-update-core.php', 'dogwood_child_clear_update_cache' );
