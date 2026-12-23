<?php
/**
 * Plugin Name:       TravelX Plovdiv
 * Description:       Publishes the TravelX Conference 2027 page (Plovdiv, 13–15 January 2027) as a static page at /plovdiv/ (Bulgarian at /plovdiv/bg/) and prerenders it when a visitor hovers a link to it.
 * Version:           2.3.9
 * Requires at least: 6.8
 * Requires PHP:      7.4
 * Author:            URBO Studio
 *
 * How it works
 * ------------
 * The page lives in site/ inside this plugin. On activation, and after every
 * update, it is copied to <site root>/plovdiv/, where LiteSpeed serves it as a
 * plain file — WordPress, the theme and the other plugins never run for it.
 * If the site root isn't writable, WordPress serves the same file from the
 * plugin folder instead (slower, but it works).
 *
 * From 2.0.0 the page is the React/Vite build of the travelx-plovdiv project:
 * site/index.html (English), site/bg/index.html (Bulgarian), site/assets/
 * (images and fonts) and site/static/ (the hashed JS and CSS bundles). The
 * build refers to its files by absolute URL (/plovdiv/assets/…, /plovdiv/static/…).
 *
 * Deactivating the plugin removes /plovdiv/. It only ever deletes a folder that
 * carries its own marker file, never one it didn't create.
 *
 * To update the page: change the project, bump TXPV_VERSION, run
 * `node scripts/build-wordpress-package.mjs`, then upload the zip under
 * Plugins → Add New → Upload Plugin and choose "Replace current with uploaded".
 * Any version different from the published one is republished, a lower one
 * included (that is how a rollback works).
 */

defined( 'ABSPATH' ) || exit;

const TXPV_VERSION = '2.3.9'; // 2.3.9 (23.12.2026): Sirma Ivanova speaker card. 2.3.8 (23.12.2026): Premium Pass 119 EUR (was 89). 2.3.7 (23.12.2026): El Gastro partner logo, Kliment Yonchev speaker card. 2.3.6 (23.12.2026): Nedim Jasic's speaker card back (not on the program), Julie Sloan in Panel 10, Vesna Baltina's full title. 2.3.5 (22.12.2026): OmniChannel sponsor logo, Stefan Karapanchev in Panel 9 and the Exely masterclass. 2.3.4 (22.12.2026): Panel 2 order and minister title, Nedim Jasic removed. 2.3.3 (22.12.2026): 21.12 program, new speakers and sponsors. 2.3.2 (19.12.2026): Bulk mapping of typed names, the shared secret's replacement, the site security check
const TXPV_SLUG    = 'plovdiv';
const TXPV_MARKER  = '.travelx-plovdiv';

function txpv_source() {
	return __DIR__ . '/site';
}

function txpv_target() {
	return untrailingslashit( ABSPATH ) . '/' . TXPV_SLUG;
}

/** True if $dir holds a file at any depth. Empty sub-folders don't count. */
function txpv_has_files( $dir ) {
	$files = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ) );
	foreach ( $files as $file ) {
		return true;
	}
	return false;
}

/**
 * Ours to replace: nothing there yet, a folder this plugin published, or an
 * empty folder someone else left behind (a hosting-panel subdomain root, say)
 * — there is nothing in it to lose.
 */
function txpv_owns_target() {
	$target = txpv_target();
	return ! file_exists( $target )
		|| is_file( $target . '/' . TXPV_MARKER )
		|| ( is_dir( $target ) && ! txpv_has_files( $target ) );
}

function txpv_rmdir( $dir ) {
	if ( ! is_dir( $dir ) ) {
		return;
	}
	$items = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ),
		RecursiveIteratorIterator::CHILD_FIRST
	);
	foreach ( $items as $item ) {
		$item->isDir() ? rmdir( $item->getPathname() ) : unlink( $item->getPathname() );
	}
	rmdir( $dir );
}

/**
 * Copy site/ to <root>/plovdiv/. The copy is built beside the live folder and
 * swapped in, so nobody ever loads a half-copied page.
 */
function txpv_publish() {
	if ( ! txpv_owns_target() ) {
		return false;
	}
	$target = txpv_target();
	$tmp    = $target . '.tmp-' . uniqid();
	// Modes are set explicitly: wp_mkdir_p() copies the parent folder's mode,
	// and where the site root is 0750 (the web server gets in through the
	// group) the new folders end up unreadable to the web server.
	if ( ! wp_mkdir_p( $tmp ) || ! chmod( $tmp, 0755 ) ) {
		return false;
	}
	$items = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( txpv_source(), FilesystemIterator::SKIP_DOTS ),
		RecursiveIteratorIterator::SELF_FIRST
	);
	// Awards (2.3.0): the Awards page's folders are published only while the Awards are Live (an
	// administrator sees the page through WordPress before that, txpv_awards_page_html)
	$live = function_exists( 'txpv_awards_mode' ) && 'live' === txpv_awards_mode();
	foreach ( $items as $item ) {
		if ( ! $live && txpv_awards_hidden_path( str_replace( '\\', '/', $items->getSubPathname() ) ) ) {
			continue;
		}
		$to = $tmp . '/' . $items->getSubPathname();
		$ok = $item->isDir()
			? wp_mkdir_p( $to ) && chmod( $to, 0755 )
			: copy( $item->getPathname(), $to ) && chmod( $to, 0644 );
		if ( ! $ok ) {
			txpv_rmdir( $tmp );
			return false;
		}
	}
	file_put_contents( $tmp . '/' . TXPV_MARKER, TXPV_VERSION );
	// read by the page's header link (no WordPress request): the Awards page only while Live
	if ( false === file_put_contents( $tmp . '/awards-status.json', $live ? '{"live":true}' : '{"live":false}' ) || ! chmod( $tmp . '/awards-status.json', 0644 ) ) {
		txpv_rmdir( $tmp );
		return false;
	}
	if ( is_dir( $target ) && ! is_file( $target . '/' . TXPV_MARKER ) ) {
		update_option( 'txpv_adopted', 1, false ); // an empty folder was already here — put it back on deactivation
	}
	txpv_rmdir( $target );
	if ( ! rename( $tmp, $target ) ) {
		return false;
	}
	update_option( 'txpv_awards_published', $live ? '1' : '0', false );
	return true;
}

/** The Awards page's folders inside /plovdiv/ (awards/, bg/awards/ and what is in them). */
function txpv_awards_hidden_path( $sub ) {
	return 1 === preg_match( '#^(bg/)?awards(/|$)#', $sub );
}

function txpv_sync() {
	update_option( 'txpv_state', txpv_publish() ? TXPV_VERSION : 'failed-' . TXPV_VERSION, false );
}
register_activation_hook( __FILE__, 'txpv_sync' );

// "Replace current with uploaded" doesn't re-run activation, so republish on
// the first admin page load after the version changes. Any difference counts,
// a lower version too, so uploading an older zip rolls the page back.
add_action( 'admin_init', function () {
	$state = get_option( 'txpv_state' );
	if ( TXPV_VERSION !== $state && 'failed-' . TXPV_VERSION !== $state ) {
		txpv_sync();
	}
} );

register_deactivation_hook( __FILE__, function () {
	if ( is_file( txpv_target() . '/' . TXPV_MARKER ) ) {
		txpv_rmdir( txpv_target() );
		if ( get_option( 'txpv_adopted' ) ) {
			wp_mkdir_p( txpv_target() ); // leave it as we found it
		}
	}
	delete_option( 'txpv_state' );
	delete_option( 'txpv_adopted' );
} );

add_action( 'admin_notices', function () {
	if ( 'failed-' . TXPV_VERSION !== get_option( 'txpv_state' ) || ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	if ( txpv_owns_target() ) {
		$why = 'WordPress could not write the <code>/plovdiv/</code> folder to the site root, so the page is being served through WordPress from the plugin folder instead. It works, just a little slower.';
	} else {
		$found = array_slice( array_values( array_diff( scandir( txpv_target() ), array( '.', '..' ) ) ), 0, 8 );
		$why   = 'A <code>/plovdiv/</code> folder this plugin did not create already exists in the site root and holds files, so it was left alone — and the server shows it instead of this page. It contains: <code>' . esc_html( implode( ', ', $found ) ) . '</code>. Move those files elsewhere, then deactivate and reactivate the plugin.';
	}
	echo '<div class="notice notice-warning"><p><strong>TravelX Plovdiv:</strong> ' . $why . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- fixed strings
} );

/**
 * For the fallback: $sub ("assets/…" or "static/…") if it names a file inside
 * site/, else ''. Every path segment must start with a letter, digit, "_" or
 * "-", so nothing like "..", .htaccess or the marker file can ever be reached,
 * and the resolved path must still lie inside site/.
 */
function txpv_fallback_file( $sub ) {
	if ( ! preg_match( '#^(?:assets|static)(?:/[A-Za-z0-9_-][A-Za-z0-9._-]*)+$#', $sub ) ) {
		return '';
	}
	$root = realpath( txpv_source() );
	$real = realpath( txpv_source() . '/' . $sub );
	return ( $root && $real && 0 === strpos( $real, $root . DIRECTORY_SEPARATOR ) && is_file( $real ) ) ? $sub : '';
}

// Fallback: only reached when the static folder isn't there — when it is,
// LiteSpeed answers /plovdiv/ and /plovdiv/bg/ before WordPress ever loads.
// The build asks for its files by absolute URL, from the HTML and from inside
// its JS and CSS (images, fonts), so those URLs reach WordPress too: they are
// sent on to the same file in the plugin folder. Only files under site/assets/
// and site/static/ qualify; anything else is left to WordPress (a 404).
add_action( 'template_redirect', function () {
	$path = trim( (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );

	if ( preg_match( '#^' . TXPV_SLUG . '/((?:assets|static)/.+)$#', $path, $m ) ) {
		$file = txpv_fallback_file( $m[1] );
		if ( '' !== $file ) {
			wp_safe_redirect( plugins_url( 'site/' . $file, __FILE__ ), 302 ); // temporary: the static folder may come back
			exit;
		}
		return;
	}

	if ( preg_match( '#^' . TXPV_SLUG . '/(bg/)?awards$#', $path, $m ) ) {
		txpv_awards_page_request( '' === $m[1] ? 'en' : 'bg', $path );
		return;
	}

	$pages = array(
		TXPV_SLUG         => '/index.html',
		TXPV_SLUG . '/bg' => '/bg/index.html',
	);
	if ( ! isset( $pages[ $path ] ) || ! is_file( txpv_source() . $pages[ $path ] ) ) {
		return;
	}
	// one address per page, with the slash, as the static folder serves it
	$uri = (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH );
	if ( '/' !== substr( $uri, -1 ) ) {
		$query = (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY );
		wp_safe_redirect( home_url( '/' . $path . '/' ) . ( '' !== $query ? '?' . $query : '' ), 301 );
		exit;
	}
	$html = file_get_contents( txpv_source() . $pages[ $path ] );
	// the HTML's own references go straight to the plugin folder (no redirect)
	$base = plugins_url( 'site/', __FILE__ );
	$html = preg_replace_callback( '#/' . TXPV_SLUG . '/(assets|static)/#', function ( $m ) use ( $base ) {
		return $base . $m[1] . '/';
	}, $html );
	status_header( 200 );
	header( 'Content-Type: text/html; charset=utf-8' );
	echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- our own static page
	exit;
}, 0 );

// Prerender /plovdiv/ while a visitor hovers a link to it, so the click lands
// instantly. WordPress core already prefetches internal links on click; this
// adds a prerender for this one page only.
add_action( 'wp_load_speculation_rules', function ( $rules ) {
	$rules->add_rule( 'prerender', 'travelx-plovdiv', array(
		'source'    => 'document',
		'where'     => array( 'href_matches' => '/' . TXPV_SLUG . '/*' ),
		'eagerness' => 'moderate',
	) );
} );

// No cross-fade here: TravelX Sliven already scopes WordPress's view
// transitions to /sliven/, and a second scope script would cancel it.

// ── Diagnostics: Tools → TravelX Plovdiv ─────────────────────────────
// A read-only report of where the page was published and what the web
// server actually returns for it, plus a button to republish without
// re-uploading the plugin. From 2.1.1 also the Awards nominations settings
// (see the end of this file).

add_action( 'admin_menu', function () {
	add_management_page( 'TravelX Plovdiv', 'TravelX Plovdiv', 'manage_options', 'travelx-plovdiv', 'txpv_diagnostics_page' );
} );

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $links ) {
	$links[] = '<a href="' . esc_url( admin_url( 'tools.php?page=travelx-plovdiv' ) ) . '">Diagnostics</a>';
	return $links;
} );

function txpv_listing( $dir ) {
	if ( ! is_dir( $dir ) ) {
		return file_exists( $dir ) ? '(exists, but is not a folder)' : '(does not exist)';
	}
	$lines = array();
	foreach ( array_diff( scandir( $dir ), array( '.', '..' ) ) as $name ) {
		$path    = $dir . '/' . $name;
		$lines[] = sprintf( '%s  %s%s', substr( sprintf( '%o', fileperms( $path ) ), -4 ), $name, is_dir( $path ) ? '/' : '  (' . filesize( $path ) . ' B)' );
	}
	return $lines ? implode( "\n", $lines ) : '(empty folder)';
}

/** "0755  owner:group" for a path. */
function txpv_mode( $path ) {
	if ( ! file_exists( $path ) ) {
		return '(missing)';
	}
	$stat  = stat( $path );
	$owner = $stat['uid'];
	$group = $stat['gid'];
	if ( function_exists( 'posix_getpwuid' ) && ( $pw = posix_getpwuid( $owner ) ) ) {
		$owner = $pw['name'];
	}
	if ( function_exists( 'posix_getgrgid' ) && ( $gr = posix_getgrgid( $group ) ) ) {
		$group = $gr['name'];
	}
	return substr( sprintf( '%o', $stat['mode'] ), -4 ) . '  ' . $owner . ':' . $group;
}

/** The JS bundle the English page loads, as "static/index-….js", or '' if none is found. */
function txpv_bundle() {
	$html = is_file( txpv_source() . '/index.html' ) ? (string) file_get_contents( txpv_source() . '/index.html' ) : '';
	return preg_match( '#/' . TXPV_SLUG . '/(static/[A-Za-z0-9._-]+\.js)#', $html, $m ) ? $m[1] : '';
}

function txpv_diagnostics_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( isset( $_POST['txpv_republish'] ) && check_admin_referer( 'txpv_republish' ) ) {
		txpv_sync();
		echo '<div class="notice notice-info"><p>Republished. State is now <code>' . esc_html( (string) get_option( 'txpv_state' ) ) . '</code>.</p></div>';
	}
	foreach ( array_merge( txpv_nominations_handle_post(), txpv_awards_handle_post(), txpv_city_handle_post() ) as $notice ) {
		echo '<div class="notice notice-' . esc_attr( $notice[0] ) . '"><p>' . esc_html( $notice[1] ) . '</p>';
		// connection tests add their step-by-step details
		if ( ! empty( $notice[2] ) ) {
			echo '<pre style="white-space:pre-wrap;margin:0 0 8px;font-size:12px">' . esc_html( implode( "\n", $notice[2] ) ) . '</pre>';
		}
		echo '</div>';
	}

	$target  = txpv_target();
	$docroot = untrailingslashit( isset( $_SERVER['DOCUMENT_ROOT'] ) ? (string) $_SERVER['DOCUMENT_ROOT'] : '' );
	$user    = get_current_user();
	if ( function_exists( 'posix_geteuid' ) && function_exists( 'posix_getpwuid' ) ) {
		$pw   = posix_getpwuid( posix_geteuid() );
		$user = $pw ? $pw['name'] : (string) posix_geteuid();
	}
	$rows = array(
		'Plugin version'          => TXPV_VERSION,
		'Publish state'           => var_export( get_option( 'txpv_state' ), true ),
		'Adopted an empty folder' => get_option( 'txpv_adopted' ) ? 'yes' : 'no',
		'ABSPATH'                 => ABSPATH . '  →  ' . var_export( realpath( ABSPATH ), true ),
		'DOCUMENT_ROOT'           => $docroot . '  →  ' . var_export( realpath( $docroot ), true ),
		'Publish target'          => $target . '  →  ' . var_export( realpath( $target ), true ),
		'Target is a symlink'     => is_link( $target ) ? 'yes → ' . readlink( $target ) : 'no',
		'Site root mode'          => txpv_mode( ABSPATH ),
		'Target mode'             => txpv_mode( $target ),
		'Target assets/ mode'     => txpv_mode( $target . '/assets' ),
		'Target static/ mode'     => txpv_mode( $target . '/static' ),
		'Site root writable'      => is_writable( ABSPATH ) ? 'yes' : 'no',
		'PHP runs as'             => $user,
		'open_basedir'            => ini_get( 'open_basedir' ) ? ini_get( 'open_basedir' ) : '(none)',
		'Server software'         => isset( $_SERVER['SERVER_SOFTWARE'] ) ? (string) $_SERVER['SERVER_SOFTWARE'] : '',
	);

	echo '<div class="wrap"><h1>TravelX Plovdiv — diagnostics</h1><table class="widefat striped" style="max-width:1100px"><tbody>';
	foreach ( $rows as $label => $value ) {
		echo '<tr><th style="width:220px">' . esc_html( $label ) . '</th><td><code>' . esc_html( (string) $value ) . '</code></td></tr>';
	}
	echo '</tbody></table>';

	echo '<h2>Contents of ' . esc_html( $target ) . '</h2><pre>' . esc_html( txpv_listing( $target ) ) . '</pre>';
	if ( $docroot && realpath( $docroot ) !== realpath( ABSPATH ) ) {
		echo '<h2>Contents of ' . esc_html( $docroot . '/' . TXPV_SLUG ) . '</h2><pre>' . esc_html( txpv_listing( $docroot . '/' . TXPV_SLUG ) ) . '</pre>';
	}

	echo '<h2>What the web server returns</h2><pre>';
	$probes = array( '/plovdiv/', '/plovdiv/index.html', '/plovdiv/bg/', '/plovdiv/assets/og.jpg' );
	if ( '' !== txpv_bundle() ) {
		$probes[] = '/plovdiv/' . txpv_bundle();
	}
	$probes[] = '/wp-content/plugins/travelx-plovdiv/site/index.html';
	foreach ( $probes as $path ) {
		$r = wp_remote_get( home_url( $path ), array( 'timeout' => 10, 'redirection' => 0, 'sslverify' => false ) );
		$result = is_wp_error( $r ) ? 'error: ' . $r->get_error_message() : wp_remote_retrieve_response_code( $r ) . '  ' . strlen( wp_remote_retrieve_body( $r ) ) . ' B';
		echo esc_html( str_pad( $path, 56 ) . $result ) . "\n";
	}
	echo '</pre>';

	$htaccess = array_unique( array_filter( array( realpath( ABSPATH . '.htaccess' ), realpath( $docroot . '/.htaccess' ) ) ) );
	foreach ( $htaccess as $file ) {
		echo '<h2>' . esc_html( $file ) . '</h2><pre style="max-height:420px;overflow:auto;background:#fff;padding:8px;border:1px solid #ccd0d4">' . esc_html( (string) file_get_contents( $file ) ) . '</pre>';
	}

	echo '<form method="post">';
	wp_nonce_field( 'txpv_republish' );
	submit_button( 'Republish /plovdiv/ now', 'secondary', 'txpv_republish' );
	echo '</form>';

	txpv_nominations_section();
	txpv_awards_section();
	txpv_city_section();
	echo '</div>';
}

/*
 * Awards nominations: POST /wp-json/txpv/v1/nominations
 * ------------------------------------------------------
 * The static page can't hold a secret, so it sends nominations here. WordPress checks them and
 * queues them; the Google Apps Script (backend/google-apps-script in the project) collects the
 * queue with signed requests (see "Reverse pull" below). The direct push to the web app is kept
 * only for the connection diagnostics: Google answers this server with a sign-in page.
 *
 * Configured under Tools → TravelX Plovdiv → Nominations (administrators only), stored in
 * options with autoload off; wp-config.php constants, if defined, take precedence:
 *
 *   TXPV_NOMINATIONS_URL     the web app URL, https://script.google.com/…/s/…/exec
 *   TXPV_NOMINATIONS_SECRET  the Apps Script SHARED_SECRET, 32+ characters
 *   TXPV_NOMINATIONS_MODE    off, test or live
 *
 * Modes: off (the default): no public route at all. test: the public route answers 503
 * "unavailable" and stores nothing; administrators can queue a test nomination from the admin
 * page. live: the public route queues nominations. The signed queue routes exist in every mode.
 *
 * The secret is never printed, never sent to a browser and never part of a REST answer. The
 * public route checks: same site, JSON, size, a hidden trap field, a minimum fill time, a per-IP
 * rate limit (IPs kept only as salted hashes in transients) and the same validation as the
 * Apps Script; it answers with short codes that never repeat the email. A repeat (same email and
 * category) is refused here from the queue's hashes, and again by the Apps Script under its lock.
 */
const TXPV_NOMINATION_CATEGORIES = array( 'award-culinary', 'award-heritage', 'award-spa', 'award-wine', 'award-alternative', 'award-sports', 'award-municipality', 'award-destination', 'award-event' );
const TXPV_NOMINATION_MAX        = 150;  // characters in the nominee's name
// per IP, in a fixed 10-minute window from its first request (2.2.11; was 5 requests in all):
// 30 requests of any kind, so one person can nominate in all nine categories and several people
// on one office network can too, but at most 10 of them rejected (wrong origin, malformed, invalid,
// sent too fast), so a bot that keeps failing is stopped after 10 tries. Both answer 429 with the
// seconds left (Retry-After). The IP is only ever kept as a salted hash, in a transient.
const TXPV_NOMINATION_LIMIT      = 30;   // requests per IP …
const TXPV_NOMINATION_BAD_LIMIT  = 10;   // … of which rejected …
const TXPV_NOMINATION_WINDOW     = 600;  // … per 10 minutes
const TXPV_NOMINATION_STATS_DAYS = 30;   // days of answer counts kept for Tools → TravelX Plovdiv
const TXPV_NOMINATION_MIN_MS     = 2000; // a person needs longer than this to fill in both fields
const TXPV_NOMINATION_MODES      = array( 'off', 'test', 'live' );
const TXPV_NOMINATION_OPTIONS    = array( 'txpv_nominations_url', 'txpv_nominations_secret', 'txpv_nominations_secret_saved', 'txpv_nominations_mode', 'txpv_nom_stats', 'txpv_nominations_dup_key', 'txpv_nominations_prev_keys', 'txpv_nominations_rotated' );

/** The settings in force: each value from wp-config.php if defined there, otherwise from the options. */
function txpv_nom_config() {
	$from = function ( $constant, $option, $default ) {
		return defined( $constant ) ? array( (string) constant( $constant ), 'wp-config.php' ) : array( (string) get_option( $option, $default ), 'settings' );
	};
	list( $url, $url_source )       = $from( 'TXPV_NOMINATIONS_URL', 'txpv_nominations_url', '' );
	list( $secret, $secret_source ) = $from( 'TXPV_NOMINATIONS_SECRET', 'txpv_nominations_secret', '' );
	list( $mode, $mode_source )     = $from( 'TXPV_NOMINATIONS_MODE', 'txpv_nominations_mode', 'off' );
	return array(
		'url'           => $url,
		'url_source'    => $url_source,
		'secret'        => $secret,
		'secret_source' => $secret_source,
		'mode'          => in_array( $mode, TXPV_NOMINATION_MODES, true ) ? $mode : 'off',
		'mode_source'   => $mode_source,
	);
}

/** A web app URL as Apps Script issues it (personal or Google Workspace account), HTTPS only. */
function txpv_nom_url_valid( $url ) {
	return (bool) preg_match( '#^https://script\.google\.com/(?:a/macros/[A-Za-z0-9.-]+/|macros/)s/[A-Za-z0-9_-]{20,}/exec$#', $url );
}

/** URL and secret both usable. */
function txpv_nom_ready( $config ) {
	return txpv_nom_url_valid( $config['url'] ) && strlen( $config['secret'] ) >= 32;
}

/**
 * Sends one request to the web app and returns its JSON answer as an array, or a WP_Error.
 * Apps Script answers with a redirect to the result, which is fetched with GET; only Google's
 * own result host is followed.
 *
 * $extra adds request arguments (the admin comparison probes use it for the user agent).
 * $trace, if passed, receives one line per request for the admin page: method, HTTP status,
 * redirect host, kind of body, or the WordPress HTTP API error. It never holds the secret, a
 * full URL, query strings or tokens (see txpv_nom_describe). The requests themselves are the
 * same with or without it.
 */
function txpv_nom_call( $config, $payload = null, $extra = array(), &$trace = null ) {
	$trace = array();
	$args  = array_merge( array( 'timeout' => 15, 'redirection' => 0 ), $extra );
	if ( null === $payload ) {
		$method   = 'GET';
		$response = wp_remote_get( $config['url'], $args );
	} else {
		$method          = 'POST';
		$args['headers'] = array( 'Content-Type' => 'application/json' );
		$args['body']    = wp_json_encode( array_merge( array( 'secret' => $config['secret'] ), $payload ) );
		$response        = wp_remote_post( $config['url'], $args );
	}
	$trace[] = txpv_nom_describe( 'Initial request', $method . ' /exec', $response, $config['url'] );
	if ( ! is_wp_error( $response ) && in_array( (int) wp_remote_retrieve_response_code( $response ), array( 301, 302, 303, 307, 308 ), true ) ) {
		$location = wp_remote_retrieve_header( $response, 'location' );
		$location = (string) ( is_array( $location ) ? end( $location ) : $location );
		if ( 0 !== strpos( $location, 'https://script.googleusercontent.com/' ) ) {
			// a Google sign-in page means Google wants a login before it runs the script
			$trace[] = 'Stopped: the redirect does not lead to script.googleusercontent.com, so it was not followed.';
			return new WP_Error( 'txpv_redirect', false !== strpos( $location, 'accounts.google.com' ) ? 'Google redirected this request to a sign-in page (accounts.google.com) instead of the script result' : 'unexpected redirect to ' . txpv_nom_where( $location ) );
		}
		$response = wp_remote_get( $location, array_merge( array( 'timeout' => 15, 'redirection' => 0 ), $extra ) );
		$trace[]  = txpv_nom_describe( 'After the redirect', 'GET', $response, $config['url'] );
	}
	if ( is_wp_error( $response ) ) {
		return $response;
	}
	if ( 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
		return new WP_Error( 'txpv_http', 'HTTP ' . (int) wp_remote_retrieve_response_code( $response ) );
	}
	$data = json_decode( wp_remote_retrieve_body( $response ), true );
	return is_array( $data ) ? $data : new WP_Error( 'txpv_json', 'the answer was not the expected JSON' );
}

// ── Connection diagnostics (admin page only) ─────────────────────────
// Descriptions of requests and their answers that are safe to show: hosts and plain path words,
// never query strings, tokens, full URLs, the secret or anything shaped like an email address.

/**
 * "accounts.google.com /v3/signin": the host, plus at most two short plain path segments. A
 * longer segment (a deployment ID, a token) ends it, and the query string is never included.
 */
function txpv_nom_where( $url ) {
	$parts = wp_parse_url( (string) $url );
	$host  = isset( $parts['host'] ) ? strtolower( $parts['host'] ) : '(no host)';
	$words = array();
	foreach ( array_filter( explode( '/', isset( $parts['path'] ) ? $parts['path'] : '' ) ) as $segment ) {
		if ( count( $words ) >= 2 || ! preg_match( '/^[A-Za-z0-9]{1,24}$/', $segment ) ) {
			break;
		}
		$words[] = $segment;
	}
	return $host . ( $words ? ' /' . implode( '/', $words ) : '' );
}

/** Text for the admin page: URLs reduced to their host, email-like strings removed, short. */
function txpv_nom_clean( $text ) {
	$text = preg_replace_callback( '#https?://[^\s"\'<>]+#i', function ( $m ) { return '[' . txpv_nom_where( $m[0] ) . ']'; }, (string) $text );
	$text = preg_replace( '/[^\s@<>"]+@[^\s@<>"]+\.[A-Za-z]{2,}/', '[email]', $text );
	$text = trim( preg_replace( '/\s+/', ' ', $text ) );
	return strlen( $text ) > 160 ? substr( $text, 0, 157 ) . '…' : $text;
}

/**
 * One line per request: what was sent and what came back, or which HTTP API error happened.
 * $saved_url (the web app URL) lets a sign-in redirect say whether it is for that deployment.
 */
function txpv_nom_describe( $step, $method, $response, $saved_url = '' ) {
	if ( is_wp_error( $response ) ) {
		return $step . ': ' . $method . ' failed before any answer. WordPress HTTP API error "' . $response->get_error_code() . '": ' . txpv_nom_clean( $response->get_error_message() );
	}
	$status = (int) wp_remote_retrieve_response_code( $response );
	$line   = $step . ': ' . $method . ' → HTTP ' . $status;
	$location = wp_remote_retrieve_header( $response, 'location' );
	$location = is_array( $location ) ? end( $location ) : $location;
	if ( $location ) {
		$line .= ', redirect to ' . txpv_nom_where( (string) $location ) . txpv_nom_signin_summary( (string) $location, $saved_url );
	}
	$type = strtolower( (string) wp_remote_retrieve_header( $response, 'content-type' ) );
	return $line . ', ' . txpv_nom_body_kind( $type, (string) wp_remote_retrieve_body( $response ) );
}

/**
 * For a redirect to Google's sign-in page: what the login is for, from its "continue" parameter,
 * without showing it. The host and the shape of that address, whether it is the same deployment
 * as the saved URL (yes or no, never the ID), and Google's service label if it is a plain word.
 * Any other redirect: nothing.
 */
function txpv_nom_signin_summary( $location, $saved_url ) {
	if ( false === stripos( (string) wp_parse_url( $location, PHP_URL_HOST ), 'accounts.google.com' ) ) {
		return '';
	}
	$q = array();
	parse_str( (string) wp_parse_url( $location, PHP_URL_QUERY ), $q );
	$parts = array();
	if ( ! empty( $q['continue'] ) && is_string( $q['continue'] ) ) {
		$continue = $q['continue'];
		$shape    = 'another address';
		if ( preg_match( '#/(a/macros/[^/]+/|macros/)s/([A-Za-z0-9_-]+)/(exec|dev)#', (string) wp_parse_url( $continue, PHP_URL_PATH ), $m ) ) {
			$saved_id = preg_match( '#/s/([A-Za-z0-9_-]+)/exec$#', (string) $saved_url, $s ) ? $s[1] : '';
			$shape    = ( 0 === strpos( $m[1], 'a/' ) ? '/a/macros/<domain>/s/…/' : '/macros/s/…/' ) . $m[3]
				. ', same deployment as the saved URL: ' . ( '' !== $saved_id && hash_equals( $saved_id, $m[2] ) ? 'yes' : 'no' );
		}
		$parts[] = 'login for ' . txpv_nom_clean( strtolower( (string) wp_parse_url( $continue, PHP_URL_HOST ) ) ) . ' ' . $shape;
	}
	if ( isset( $q['service'] ) && is_string( $q['service'] ) && preg_match( '/^[a-z]{1,16}$/', $q['service'] ) ) {
		$parts[] = 'Google service "' . $q['service'] . '"';
	}
	return $parts ? ' (' . implode( '; ', $parts ) . ')' : ' (no "continue" address given)';
}

/** The kind of answer body, with its content type and size; JSON shows only ok and code. */
function txpv_nom_body_kind( $type, $body ) {
	$size = strlen( $body ) < 1024 ? strlen( $body ) . ' B' : round( strlen( $body ) / 1024, 1 ) . ' KB';
	$json = json_decode( $body, true );
	if ( '' === $body ) {
		$kind = 'empty body';
	} elseif ( is_array( $json ) ) {
		// the nominations script answers { ok } or { ok, code }; only those two are shown
		$kind = 'JSON, ok: ' . ( empty( $json['ok'] ) ? 'false' : 'true' );
		if ( isset( $json['code'] ) && preg_match( '/^[a-z_]{1,24}$/', (string) $json['code'] ) ) {
			$kind .= ', code: ' . $json['code'];
		}
	} elseif ( false !== stripos( $body, '<html' ) || false !== stripos( $type, 'html' ) ) {
		$kind = 'HTML page';
		if ( preg_match( '#<title[^>]*>(.*?)</title>#is', $body, $m ) ) {
			$kind .= ' titled "' . txpv_nom_clean( html_entity_decode( strip_tags( $m[1] ), ENT_QUOTES ) ) . '"';
		}
	} else {
		$kind = 'other content';
	}
	return $kind . ' (' . ( $type ? txpv_nom_clean( strtok( $type, ';' ) ) : 'no content type' ) . ', ' . $size . ')';
}

/** How this server makes outgoing requests: versions, transport, proxy, and plugins that change requests. */
function txpv_nom_environment() {
	global $wp_version, $wp_filter;
	$curl  = function_exists( 'curl_version' ) ? curl_version() : null;
	$lines = array(
		'WordPress ' . $wp_version . ', PHP ' . PHP_VERSION . ', ' . ( $curl ? 'cURL ' . $curl['version'] . ' (' . $curl['ssl_version'] . ', IPv6 ' . ( ( $curl['features'] & CURL_VERSION_IPV6 ) ? 'available' : 'not available' ) . ')' : 'no cURL (PHP streams)' ),
		'User agent WordPress sends: ' . txpv_nom_clean( apply_filters( 'http_headers_useragent', 'WordPress/' . $wp_version . '; ' . home_url( '/' ), home_url( '/' ) ) ),
		'Outbound proxy: ' . ( defined( 'WP_PROXY_HOST' ) ? 'configured (WP_PROXY_HOST)' : 'none in WordPress' ) . '; external requests blocked: ' . ( defined( 'WP_HTTP_BLOCK_EXTERNAL' ) && WP_HTTP_BLOCK_EXTERNAL ? 'yes (WP_HTTP_BLOCK_EXTERNAL)' : 'no' ),
	);
	foreach ( array( 'pre_http_request', 'http_request_args', 'http_api_curl', 'http_response', 'http_headers_useragent' ) as $hook ) {
		$names = array();
		if ( isset( $wp_filter[ $hook ] ) ) {
			foreach ( $wp_filter[ $hook ]->callbacks as $callbacks ) {
				foreach ( $callbacks as $cb ) {
					$f       = $cb['function'];
					$names[] = is_string( $f ) ? $f : ( is_array( $f ) ? ( is_object( $f[0] ) ? get_class( $f[0] ) : (string) $f[0] ) . '::' . $f[1] : 'closure' );
				}
			}
		}
		$lines[] = 'Hook ' . $hook . ': ' . ( $names ? implode( ', ', array_slice( $names, 0, 6 ) ) . ( count( $names ) > 6 ? ' …' : '' ) : 'nothing attached' );
	}
	return $lines;
}

/**
 * The same read-only GET as "Check connection", with one thing changed, for comparison: a
 * browser user agent, or IPv4 only. GET never writes; the secret is not sent.
 */
function txpv_nom_probe( $config, $variant ) {
	$extra = array( 'timeout' => 8 ); // shorter than the real request: these only compare
	$force = null;
	if ( 'browser' === $variant ) {
		$extra['user-agent'] = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36';
	} elseif ( 'ipv4' === $variant ) {
		if ( ! function_exists( 'curl_version' ) || ! defined( 'CURLOPT_IPRESOLVE' ) ) {
			return array( 'Not run: this server makes requests without cURL, so IPv4 cannot be forced.' );
		}
		$force = function ( $handle ) {
			curl_setopt( $handle, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4 );
		};
		add_action( 'http_api_curl', $force );
	}
	$data = txpv_nom_call( $config, null, $extra, $trace );
	if ( $force ) {
		remove_action( 'http_api_curl', $force );
	}
	$trace[] = is_wp_error( $data ) ? 'Result: failed (' . txpv_nom_clean( $data->get_error_message() ) . ')' : 'Result: ' . ( isset( $data['code'] ) && 'forbidden' === $data['code'] ? 'reached the nominations script' : 'reached a script, but not with the expected answer' );
	return $trace;
}

/**
 * The same read-only GET with PHP's cURL directly, bypassing the WordPress HTTP API (its filters,
 * default headers and transport choice). One request: redirects are not followed, TLS is
 * verified, only HTTPS is allowed, and no cookies or secret are sent. Reports the status, the
 * redirect's host, the kind of body, and whether IPv4 or IPv6 was used (never the address).
 */
function txpv_nom_direct_curl( $url ) {
	if ( ! function_exists( 'curl_init' ) ) {
		return array( 'Not run: PHP cURL is not available on this server.' );
	}
	$handle = curl_init();
	$opts   = array(
		CURLOPT_URL            => $url,
		CURLOPT_HTTPGET        => true,
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_HEADER         => true,
		CURLOPT_FOLLOWLOCATION => false,
		CURLOPT_CONNECTTIMEOUT => 8,
		CURLOPT_TIMEOUT        => 10,
		CURLOPT_SSL_VERIFYPEER => true,
		CURLOPT_SSL_VERIFYHOST => 2,
	);
	if ( defined( 'CURLOPT_PROTOCOLS' ) && defined( 'CURLPROTO_HTTPS' ) ) {
		$opts[ CURLOPT_PROTOCOLS ] = CURLPROTO_HTTPS;
	}
	curl_setopt_array( $handle, $opts );
	$raw     = curl_exec( $handle );
	$errno   = curl_errno( $handle );
	$info    = curl_getinfo( $handle );
	$version = defined( 'CURLINFO_HTTP_VERSION' ) ? (int) curl_getinfo( $handle, CURLINFO_HTTP_VERSION ) : 0;
	if ( PHP_VERSION_ID < 80000 ) {
		curl_close( $handle ); // from PHP 8 the handle closes by itself (and curl_close is deprecated)
	}
	if ( $errno || ! is_string( $raw ) ) {
		return array( 'Direct cURL: GET /exec failed before any answer, cURL error ' . (int) $errno . ' (' . txpv_nom_clean( function_exists( 'curl_strerror' ) ? curl_strerror( $errno ) : 'no description' ) . ').' );
	}
	$size = isset( $info['header_size'] ) ? (int) $info['header_size'] : 0;
	$head = substr( $raw, 0, $size );
	$line = 'Direct cURL: GET /exec → HTTP ' . ( isset( $info['http_code'] ) ? (int) $info['http_code'] : 0 );
	if ( preg_match_all( '/^location:\s*(\S+)/mi', $head, $loc ) ) {
		$location = end( $loc[1] );
		$line    .= ', redirect to ' . txpv_nom_where( $location ) . txpv_nom_signin_summary( $location, $url );
	}
	$type     = preg_match_all( '/^content-type:\s*([^\r\n]+)/mi', $head, $ct ) ? strtolower( trim( end( $ct[1] ) ) ) : '';
	$ip       = isset( $info['primary_ip'] ) ? (string) $info['primary_ip'] : '';
	$versions = array( 1 => 'HTTP/1.0', 2 => 'HTTP/1.1', 3 => 'HTTP/2', 30 => 'HTTP/3' );
	return array(
		$line . ', ' . txpv_nom_body_kind( $type, (string) substr( $raw, $size ) ),
		'Connection: ' . ( '' === $ip ? 'IP version unknown' : ( false !== strpos( $ip, ':' ) ? 'IPv6' : 'IPv4' ) ) . ', ' . ( isset( $versions[ $version ] ) ? $versions[ $version ] : 'HTTP version unknown' ) . ' (the address itself is not shown).',
	);
}

/**
 * A control request to an address Google answers for anyone, without a login or redirect:
 * www.google.com/generate_204 (an empty HTTP 204). Read-only. A redirect there to
 * www.google.com/sorry is Google's "unusual traffic" page for this server's IP address.
 */
function txpv_nom_control() {
	$response = wp_remote_get( 'https://www.google.com/generate_204', array( 'timeout' => 8, 'redirection' => 0 ) );
	$lines    = array( txpv_nom_describe( 'Control', 'GET www.google.com/generate_204', $response ) );
	if ( ! is_wp_error( $response ) ) {
		$location  = wp_remote_retrieve_header( $response, 'location' );
		$location  = (string) ( is_array( $location ) ? end( $location ) : $location );
		$lines[]   = 'Result: ' . ( 204 === (int) wp_remote_retrieve_response_code( $response )
			? 'Google answers this server normally.'
			: ( false !== strpos( $location, '/sorry' ) ? 'Google sends this server to its "unusual traffic" page, so it is restricting this server\'s IP address.' : 'an unexpected answer: Google treats requests from this server differently.' ) );
	}
	return $lines;
}

// the public route exists only in test and live mode
add_action( 'rest_api_init', function () {
	if ( 'off' === txpv_nom_config()['mode'] ) {
		return;
	}
	register_rest_route( 'txpv/v1', '/nominations', array(
		'methods'             => 'POST',
		'callback'            => 'txpv_nomination',
		'permission_callback' => '__return_true',
	) );
} );

/**
 * The JSON answer of the public routes: { ok: true } or { ok: false, code, … }. $extra adds fields
 * that say what to do, never anything the visitor sent: retry_after (seconds, also sent as the
 * Retry-After header) or field (nominee, email or request).
 */
function txpv_nomination_reply( $code, $status, $extra = array() ) {
	$response = new WP_REST_Response( 'ok' === $code ? array( 'ok' => true ) : array_merge( array( 'ok' => false, 'code' => $code ), $extra ), $status );
	$response->header( 'Cache-Control', 'no-store' );
	if ( isset( $extra['retry_after'] ) ) {
		$response->header( 'Retry-After', (string) (int) $extra['retry_after'] );
	}
	return $response;
}

/**
 * A per-IP counter in a fixed window: array( count, start ). The value is array( n, t ) from 2.2.11;
 * a bare number (2.2.10 and earlier, still in the database right after an update) counts as a
 * window that starts now, so an update never lets anyone through early.
 */
function txpv_nom_window_get( $key ) {
	$value = get_transient( $key );
	if ( is_array( $value ) && isset( $value['n'], $value['t'] ) ) {
		return array( (int) $value['n'], (int) $value['t'] );
	}
	return array( false === $value ? 0 : (int) $value, time() );
}

function txpv_nom_window_add( $key, $count, $start ) {
	set_transient( $key, array( 'n' => $count, 't' => $start ), max( 1, $start + TXPV_NOMINATION_WINDOW - time() ) );
}

/** Seconds until the window that started at $start is over (at least 1). */
function txpv_nom_retry_after( $start ) {
	return max( 1, $start + TXPV_NOMINATION_WINDOW - time() );
}

/**
 * Privacy-safe diagnostics: how many answers of each kind the nominations route gave per day (UTC),
 * kept for TXPV_NOMINATION_STATS_DAYS days in the option txpv_nom_stats, shown on Tools → TravelX
 * Plovdiv. Only the date, the HTTP status and the short code: no IP, email, name or form content.
 * Two requests in the same instant may both read the old value, so a count can be off by one.
 */
function txpv_nom_stat( $status, $code ) {
	$stats = get_option( 'txpv_nom_stats', array() );
	$stats = is_array( $stats ) ? $stats : array();
	$day   = gmdate( 'Y-m-d' );
	$kind  = (int) $status . ' ' . $code;
	if ( ! isset( $stats[ $day ] ) || ! is_array( $stats[ $day ] ) ) {
		$stats[ $day ] = array();
	}
	$stats[ $day ][ $kind ] = ( isset( $stats[ $day ][ $kind ] ) ? (int) $stats[ $day ][ $kind ] : 0 ) + 1;
	ksort( $stats );
	while ( count( $stats ) > TXPV_NOMINATION_STATS_DAYS ) {
		array_shift( $stats );
	}
	update_option( 'txpv_nom_stats', $stats, false );
}

/** The nominations route's answer, counted in the daily diagnostics. */
function txpv_nom_respond( $code, $status, $extra = array() ) {
	txpv_nom_stat( $status, $code );
	return txpv_nomination_reply( $code, $status, $extra );
}

function txpv_nomination( WP_REST_Request $request ) {
	$config = txpv_nom_config();
	if ( 'live' !== $config['mode'] || ! txpv_queue_ready( $config ) ) {
		return txpv_nom_respond( 'unavailable', 503 );
	}

	// rate limits per IP (a salted hash), checked before anything else: all requests, and the
	// rejected ones among them (see TXPV_NOMINATION_LIMIT)
	$ip_hash = hash_hmac( 'sha256', (string) ( isset( $_SERVER['REMOTE_ADDR'] ) ? $_SERVER['REMOTE_ADDR'] : '' ), wp_salt( 'nonce' ) );
	$all_key = 'txpv_nom_' . substr( $ip_hash, 0, 32 );
	$bad_key = 'txpv_nom_bad_' . substr( $ip_hash, 0, 32 );
	list( $count, $start ) = txpv_nom_window_get( $all_key );
	list( $bad, $bad_start ) = txpv_nom_window_get( $bad_key );
	if ( $count >= TXPV_NOMINATION_LIMIT ) {
		return txpv_nom_respond( 'rate_limited', 429, array( 'retry_after' => txpv_nom_retry_after( $start ) ) );
	}
	if ( $bad >= TXPV_NOMINATION_BAD_LIMIT ) {
		return txpv_nom_respond( 'rate_limited', 429, array( 'retry_after' => txpv_nom_retry_after( $bad_start ) ) );
	}
	txpv_nom_window_add( $all_key, $count + 1, $start );
	// a rejected request also counts towards the stricter limit for rejected requests
	$reject = function ( $code, $status, $field = '' ) use ( $bad_key, $bad, $bad_start ) {
		txpv_nom_window_add( $bad_key, $bad + 1, $bad_start );
		return txpv_nom_respond( $code, $status, '' === $field ? array() : array( 'field' => $field ) );
	};

	// same site only: browsers send Origin with every POST from a script. Only the site's own
	// address (home_url) is accepted, never www. or http:// copies of it (see wordpress/CANONICAL-DOMAIN.md)
	$home   = wp_parse_url( home_url() );
	$origin = $home['scheme'] . '://' . $home['host'] . ( isset( $home['port'] ) ? ':' . $home['port'] : '' );
	if ( $request->get_header( 'origin' ) !== $origin ) {
		return $reject( 'forbidden', 403 );
	}
	if ( 0 !== stripos( (string) $request->get_header( 'content_type' ), 'application/json' ) || strlen( $request->get_body() ) > 2048 ) {
		return $reject( 'invalid', 400, 'request' );
	}

	$p = $request->get_json_params();
	if ( ! is_array( $p ) ) {
		return $reject( 'invalid', 400, 'request' );
	}
	// bots: the hidden field filled in, or the form sent faster than a person can type
	$trap    = isset( $p['website'] ) ? ( is_scalar( $p['website'] ) ? (string) $p['website'] : 'x' ) : '';
	$elapsed = isset( $p['elapsed'] ) && is_scalar( $p['elapsed'] ) ? (int) $p['elapsed'] : 0;
	if ( '' !== $trap || $elapsed < TXPV_NOMINATION_MIN_MS ) {
		return $reject( 'invalid', 400, 'request' );
	}

	// exactly the Apps Script's rules (validateNomination_), so nothing "received" here is later
	// refused there: the same cleaning, length counted like JavaScript, the same email pattern.
	// The answer names the field at fault (never its content), so the form can say which one.
	$category = isset( $p['category'] ) && is_scalar( $p['category'] ) ? (string) $p['category'] : '';
	$nominee  = txpv_nom_clean_text( isset( $p['nominee'] ) ? $p['nominee'] : '' );
	$email    = isset( $p['email'] ) && is_scalar( $p['email'] ) ? trim( (string) $p['email'] ) : '';
	if ( ! in_array( $category, TXPV_NOMINATION_CATEGORIES, true ) ) {
		return $reject( 'invalid', 400, 'request' );
	}
	if ( null === $nominee || '' === $nominee || txpv_nom_js_length( $nominee ) > TXPV_NOMINATION_MAX ) {
		return $reject( 'invalid', 400, 'nominee' );
	}
	if ( strlen( $email ) > 254 || ! is_email( $email ) || ! txpv_nom_email_like_script( $email ) ) {
		return $reject( 'invalid', 400, 'email' );
	}

	// Awards (2.3.0): a vote for an approved nominee sends its ID instead of a typed name. Only while
	// the Awards are Live (Test votes go to the isolated test tables, txpv_awards_preview_vote); otherwise the field is refused,
	// so nothing is ever counted for a nominee the visitor did not see. The vote is stored exactly
	// like a nomination, with the nominee's official name as the text (one process, one rule).
	$awards     = txpv_awards_mode();
	$nominee_id = 0;
	if ( isset( $p['nomineeId'] ) ) {
		$picked  = is_int( $p['nomineeId'] ) || ( is_string( $p['nomineeId'] ) && ctype_digit( $p['nomineeId'] ) ) ? txpv_awards_nominee( (int) $p['nomineeId'] ) : null;
		if ( 'live' !== $awards || ! $picked || 'approved' !== $picked['status'] || $picked['category'] !== $category ) {
			return $reject( 'invalid', 400, 'request' );
		}
		$nominee_id = (int) $picked['id'];
		// the sheet gets the official name, whatever text came with the vote
		$nominee = 'bg' === ( isset( $p['lang'] ) ? $p['lang'] : '' ) && '' !== $picked['name_bg'] ? $picked['name_bg'] : $picked['name_en'];
	}
	// the closing time applies only while the Awards are switched on (Test or Live); nominations and
	// votes are one process, so both close together
	if ( 'off' !== $awards && txpv_awards_closed() ) {
		return txpv_nom_respond( 'closed', 503 );
	}

	// stored for the Apps Script to collect (see "Reverse pull" below); "ok" means it is safely
	// stored, which is what the form tells the visitor ("received"). A repeat (same email and
	// category) is a normal answer, not a rejection: it does not count towards the stricter limit.
	// From 2.3.0 every accepted nomination is also one vote in the ledger (txpv_ballot_submit).
	$code  = txpv_ballot_submit( $config, $category, $nominee, $email, 'bg' === ( isset( $p['lang'] ) ? $p['lang'] : '' ) ? 'bg' : 'en', $nominee_id, $nominee_id ? 'awards' : 'form' );
	$map   = array( 'ok' => 200, 'duplicate' => 409, 'unavailable' => 503 );
	$extra = array();
	if ( 'ok' === $code && $nominee_id ) {
		$extra['votes'] = txpv_awards_votes( $nominee_id ); // the new count, so the page can show it at once
	}
	if ( 'ok' === $code ) {
		txpv_nom_stat( 200, 'ok' );
		$response = new WP_REST_Response( array_merge( array( 'ok' => true ), $extra ), 200 );
		$response->header( 'Cache-Control', 'no-store' );
		return $response;
	}
	return txpv_nom_respond( isset( $map[ $code ] ) ? $code : 'error', isset( $map[ $code ] ) ? $map[ $code ] : 500 );
}

/**
 * The Apps Script's cleanText_: control, zero-width and direction characters become spaces, every
 * run of whitespace (JavaScript's \s, Unicode spaces included) one space, trimmed. Null if the text
 * is not valid UTF-8.
 */
function txpv_nom_clean_text( $value ) {
	$text = is_scalar( $value ) ? (string) $value : '';
	$text = preg_replace( '/[\x{0000}-\x{001F}\x{007F}-\x{009F}\x{200B}-\x{200F}\x{2028}-\x{202E}\x{2060}-\x{206F}\x{FEFF}]/u', ' ', $text );
	$text = null === $text ? null : preg_replace( '/[\s\x{00A0}\x{1680}\x{2000}-\x{200A}\x{2028}\x{2029}\x{202F}\x{205F}\x{3000}\x{FEFF}]+/u', ' ', $text );
	return null === $text ? null : trim( $text, ' ' );
}

/** The length JavaScript reports (UTF-16 units): characters outside the BMP, such as emoji, count twice. */
function txpv_nom_js_length( $text ) {
	return (int) preg_match_all( '/./us', $text ) + (int) preg_match_all( '/[\x{10000}-\x{10FFFF}]/u', $text );
}

/** The Apps Script's isEmail_ pattern (which also refuses numeric or one-letter top-level domains). */
function txpv_nom_email_like_script( $email ) {
	return (bool) preg_match( '/^[^\s@"<>()\[\]\\\\,;:]+@[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?(?:\.[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?)*\.[A-Za-z]{2,}$/u', $email );
}

// ── Reverse pull: the nominations queue ──────────────────────────────

/*
 * Google answers this server's requests to the web app with a sign-in page (servers can't reach
 * it anonymously), so nominations are not pushed. The public route stores them here, and the
 * Apps Script collects them every few minutes with a time trigger (pullNominations in
 * backend/google-apps-script/Nominations.gs):
 *
 *   POST /wp-json/txpv/v1/queue/claim  up to 25 waiting items, held for that run for 10 minutes
 *   POST /wp-json/txpv/v1/queue/ack    the result of each item; only then is it delivered
 *
 * Requests and answers are signed with a key derived from the shared secret (the secret itself
 * never travels), with a timestamp (±5 minutes) and a one-time nonce; an answer is bound to its
 * request's nonce. An item leaves the queue only when acknowledged. One that isn't comes back when
 * its hold expires; the spreadsheet's duplicate key then turns a second write into "duplicate", so
 * a retry never adds a second row. After 10 attempts an item is set aside as "stuck" for the
 * administrator.
 *
 * Privacy: nominee and email are stored encrypted (libsodium, key derived from the shared secret)
 * and erased as soon as the item is acknowledged. What stays is a keyed hash of category and email,
 * so a repeat nomination is refused at once; the administrator deletes that history after the
 * nominations close (or deleting the plugin drops the table). Waiting items older than 30 days
 * are deleted. The admin page shows counts only, never names or addresses.
 */
const TXPV_QUEUE_DB    = '1';     // table version
const TXPV_QUEUE_BATCH = 25;      // items per claim and per acknowledgement
const TXPV_QUEUE_HOLD  = 600;     // seconds an item is held for the run that claimed it
const TXPV_QUEUE_MAX   = 2000;    // waiting items; above it the form answers "unavailable"
const TXPV_QUEUE_TRIES = 10;      // claims before an item is set aside as "stuck"
const TXPV_QUEUE_KEEP  = 2592000; // 30 days: waiting, stuck and rejected items are deleted after it
const TXPV_QUEUE_SKEW  = 300;     // seconds a signed request's timestamp may differ from now
const TXPV_QUEUE_FAILS = 20;      // refused signed requests per IP per 10 minutes before 429

function txpv_queue_table() {
	global $wpdb;
	return $wpdb->prefix . 'txpv_nom_queue';
}

/** A separate 32-byte key for each purpose (pull signing, sealing, duplicate hash), from the shared secret. */
function txpv_queue_key( $config, $purpose ) {
	// 2.3.2: after the secret was replaced, the duplicate key stays the one it was (txpv_nom_rotate_secret)
	if ( 'dup' === $purpose && function_exists( 'txpv_nom_dup_key' ) && null !== txpv_nom_dup_key() ) {
		return txpv_nom_dup_key();
	}
	return hash_hmac( 'sha256', 'txpv-' . $purpose . '-v1', $config['secret'], true );
}

/** Secret set, table created, encryption available. */
function txpv_queue_ready( $config ) {
	return strlen( $config['secret'] ) >= 32 && TXPV_QUEUE_DB === get_option( 'txpv_queue_db' ) && function_exists( 'sodium_crypto_secretbox' );
}

/** Creates or updates the table (on any admin page after an update), and records it only if it exists. */
function txpv_queue_install() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$table = txpv_queue_table();
	dbDelta( "CREATE TABLE $table (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  uid char(32) NOT NULL,
  category varchar(32) NOT NULL,
  lang char(2) NOT NULL,
  payload text NULL,
  dup_key char(64) NOT NULL,
  is_test tinyint(1) NOT NULL DEFAULT 0,
  status varchar(10) NOT NULL DEFAULT 'pending',
  created_at datetime NOT NULL,
  lease_id char(32) NULL,
  lease_until datetime NULL,
  attempts smallint(5) unsigned NOT NULL DEFAULT 0,
  delivered_at datetime NULL,
  outcome varchar(12) NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY uid (uid),
  KEY dup_key (dup_key),
  KEY status_lease (status,lease_until),
  KEY lease_id (lease_id)
) " . $wpdb->get_charset_collate() . ';' );
	if ( $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) ) {
		update_option( 'txpv_queue_db', TXPV_QUEUE_DB, false );
	}
}

add_action( 'admin_init', function () {
	// if creating the table fails (no CREATE rights), retry every 10 minutes, not on every request
	if ( TXPV_QUEUE_DB !== get_option( 'txpv_queue_db' ) && ! get_transient( 'txpv_queue_install_tried' ) ) {
		set_transient( 'txpv_queue_install_tried', 1, 600 );
		txpv_queue_install();
	}
} );

/** The email as the Apps Script compares it (normalizeEmail_): lower-case, no "+tag", Gmail without dots. */
function txpv_queue_normalize_email( $email ) {
	$at     = strrpos( $email, '@' );
	$local  = strtolower( trim( substr( $email, 0, (int) $at ) ) );
	$domain = strtolower( trim( substr( $email, (int) $at + 1 ) ) );
	$parts  = explode( '+', $local );
	$local  = $parts[0];
	if ( 'googlemail.com' === $domain ) {
		$domain = 'gmail.com';
	}
	if ( 'gmail.com' === $domain ) {
		$local = str_replace( '.', '', $local );
	}
	return $local . '@' . $domain;
}

function txpv_queue_dup_key( $config, $category, $email ) {
	return hash_hmac( 'sha256', $category . '|' . txpv_queue_normalize_email( $email ), txpv_queue_key( $config, 'dup' ) );
}

/**
 * Nominee and email, encrypted and authenticated: base64 of a random nonce and the sealed JSON.
 * $extra adds more fields to the same sealed JSON (a city proposal's city, phone and so on).
 */
function txpv_queue_seal( $config, $nominee, $email, $extra = array() ) {
	$nonce = random_bytes( 24 );
	return base64_encode( $nonce . sodium_crypto_secretbox( wp_json_encode( array_merge( $extra, array( 'n' => $nominee, 'e' => $email ) ) ), $nonce, txpv_queue_key( $config, 'seal' ) ) );
}

/** array( 'n' => nominee, 'e' => email ), or null if it can't be opened with this secret. */
function txpv_queue_open( $config, $sealed ) {
	$raw = base64_decode( (string) $sealed, true );
	if ( false === $raw || strlen( $raw ) <= 24 ) {
		return null;
	}
	try {
		$plain = txpv_nom_open_any( $config, 'seal', $raw ); // 2.3.2: also an item sealed just before the secret was replaced
	} catch ( Throwable $e ) {
		$plain = false;
	}
	$data = false === $plain ? null : json_decode( $plain, true );
	return is_array( $data ) && isset( $data['n'], $data['e'] ) && is_string( $data['n'] ) && is_string( $data['e'] ) ? $data : null;
}

/**
 * Stores one validated nomination. Returns ok, duplicate, unavailable (queue full) or error.
 * A city proposal (category TXPV_CITY_KIND) passes its other fields in $extra and its own
 * duplicate key (from its submission ID) in $dup.
 */
function txpv_queue_add( $config, $category, $nominee, $email, $lang, $is_test, $extra = array(), $dup = null ) {
	global $wpdb;
	$table = txpv_queue_table();
	$dup   = null === $dup ? txpv_queue_dup_key( $config, $category, $email ) : $dup;
	if ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $table WHERE dup_key = %s AND status IN ('pending','held','delivered','stuck') LIMIT 1", $dup ) ) ) {
		return 'duplicate';
	}
	if ( (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table WHERE status IN ('pending','held')" ) >= TXPV_QUEUE_MAX ) {
		return 'unavailable';
	}
	try {
		$sealed = txpv_queue_seal( $config, $nominee, $email, $extra );
	} catch ( Throwable $e ) {
		return 'error';
	}
	return txpv_queue_insert( bin2hex( random_bytes( 16 ) ), $category, $lang, $sealed, $dup, $is_test, gmdate( 'Y-m-d H:i:s' ) ) ? 'ok' : 'error';
}

/**
 * One queue row, without any check (txpv_queue_add and txpv_ballot_submit check first). $status and
 * $outcome are only set otherwise for an imported vote's marker row (txpv_awards_import_one).
 */
function txpv_queue_insert( $uid, $category, $lang, $sealed, $dup, $is_test, $created, $status = 'pending', $outcome = null ) {
	global $wpdb;
	return (bool) $wpdb->insert(
		txpv_queue_table(),
		array(
			'uid'          => $uid,
			'category'     => $category,
			'lang'         => $lang,
			'payload'      => $sealed,
			'dup_key'      => $dup,
			'is_test'      => $is_test ? 1 : 0,
			'status'       => $status,
			'created_at'   => $created,
			'delivered_at' => 'pending' === $status ? null : gmdate( 'Y-m-d H:i:s' ),
			'outcome'      => $outcome,
		),
		array( '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s' )
	);
}

function txpv_queue_fail( $code, $status ) {
	$response = new WP_REST_Response( array( 'ok' => false, 'code' => $code ), $status );
	$response->header( 'Cache-Control', 'no-store' );
	return $response;
}

/**
 * Checks a signed request to a queue route. Returns array( $context, null ) or array( null, $error ).
 * Body: { ts, nonce, route, payload (a JSON string), sig = HMAC(key, route \n ts \n nonce \n payload) }.
 */
function txpv_queue_request( WP_REST_Request $request, $route ) {
	$config = txpv_nom_config();
	if ( ! txpv_queue_ready( $config ) ) {
		return array( null, txpv_queue_fail( 'unavailable', 503 ) );
	}
	// Refused requests are counted per IP (as a salted hash) and slowed down with 429, but a
	// correctly signed request is never refused by that count: strangers sharing an address with
	// Google (or a proxy in front of the site) must not be able to stop the collection.
	$ip_key = 'txpv_qf_' . substr( hash_hmac( 'sha256', (string) ( isset( $_SERVER['REMOTE_ADDR'] ) ? $_SERVER['REMOTE_ADDR'] : '' ), wp_salt( 'nonce' ) ), 0, 32 );
	$refuse = function () use ( $ip_key ) {
		$fails = (int) get_transient( $ip_key );
		if ( $fails >= TXPV_QUEUE_FAILS ) {
			return array( null, txpv_queue_fail( 'rate_limited', 429 ) );
		}
		set_transient( $ip_key, $fails + 1, TXPV_NOMINATION_WINDOW );
		return array( null, txpv_queue_fail( 'forbidden', 401 ) );
	};

	$body = (string) $request->get_body();
	$env  = strlen( $body ) <= 16384 ? json_decode( $body, true ) : null;
	if ( ! is_array( $env ) || ! isset( $env['ts'], $env['nonce'], $env['route'], $env['payload'], $env['sig'] )
		|| $route !== $env['route'] || ! is_string( $env['payload'] ) || ! is_string( $env['sig'] ) || ! is_int( $env['ts'] )
		|| ! is_string( $env['nonce'] ) || ! preg_match( '/^[0-9a-f]{32}$/', $env['nonce'] ) ) {
		return $refuse();
	}
	$key      = txpv_queue_key( $config, 'pull' );
	$expected = hash_hmac( 'sha256', $route . "\n" . $env['ts'] . "\n" . $env['nonce'] . "\n" . $env['payload'], $key );
	if ( ! hash_equals( $expected, strtolower( $env['sig'] ) ) || abs( time() - $env['ts'] ) > TXPV_QUEUE_SKEW ) {
		return $refuse();
	}
	// each nonce once: the options table's unique name makes INSERT IGNORE insert it only the first
	// time, so two copies arriving together can't both pass (add_option would update instead).
	// The value is the time; txpv_queue_cleanup deletes nonces older than 11 minutes.
	global $wpdb;
	if ( 1 !== (int) $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')", 'txpv_qn_' . $env['nonce'], (string) time() ) ) ) {
		return $refuse();
	}

	$data = json_decode( $env['payload'], true );
	if ( ! is_array( $data ) ) {
		return array( null, txpv_queue_fail( 'invalid', 400 ) );
	}
	update_option( 'txpv_queue_last_pull', time(), false );
	return array( array( 'config' => $config, 'key' => $key, 'nonce' => $env['nonce'], 'data' => $data ), null );
}

/** A signed answer: { ts, payload, sig = HMAC(key, "reply" \n route \n request nonce \n ts \n payload) }. */
function txpv_queue_reply( $ctx, $route, $data ) {
	$payload  = wp_json_encode( $data );
	$ts       = time();
	$response = new WP_REST_Response( array(
		'ts'      => $ts,
		'payload' => $payload,
		'sig'     => hash_hmac( 'sha256', 'reply' . "\n" . $route . "\n" . $ctx['nonce'] . "\n" . $ts . "\n" . $payload, $ctx['key'] ),
	), 200 );
	$response->header( 'Cache-Control', 'no-store' );
	return $response;
}

/** Deletes waiting, stuck and rejected items older than 30 days; at most once an hour. */
function txpv_queue_cleanup() {
	global $wpdb;
	if ( get_transient( 'txpv_queue_cleaned' ) || txpv_queue_migrating() ) {
		return;
	}
	set_transient( 'txpv_queue_cleaned', 1, HOUR_IN_SECONDS );
	$table  = txpv_queue_table();
	$cutoff = gmdate( 'Y-m-d H:i:s', time() - TXPV_QUEUE_KEEP );
	// Awards (2.3.0): while the Awards are on, an item behind a counted vote is kept until the
	// spreadsheet has it (a vote must never be counted without its row). With the Awards off the
	// 30 days apply as before, and the vote of an item deleted unsent stops counting ("expired").
	$keep = txpv_awards_cleanup_guard( $cutoff );
	$wpdb->query( $wpdb->prepare( "DELETE FROM $table WHERE status IN ('pending','held','stuck','rejected') AND created_at < %s$keep", $cutoff ) );
	// used nonces, once their timestamps can no longer be accepted
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s AND CAST(option_value AS UNSIGNED) < %d", $wpdb->esc_like( 'txpv_qn_' ) . '%', time() - 2 * TXPV_QUEUE_SKEW - 60 ) );
}

/** POST /queue/claim, data { limit }: holds up to 25 waiting items for this run and returns them. */
function txpv_queue_claim( WP_REST_Request $request ) {
	list( $ctx, $error ) = txpv_queue_request( $request, 'claim' );
	if ( $error ) {
		return $error;
	}
	global $wpdb;
	if ( txpv_queue_migrating() ) {
		// the queue table is being converted (2.3.1, at most a few seconds): nothing to collect in
		// this run; the Apps Script stops cleanly and takes everything on its next run
		return txpv_queue_reply( $ctx, 'claim', array( 'ok' => true, 'lease' => bin2hex( random_bytes( 16 ) ), 'items' => array() ) );
	}
	$table = txpv_queue_table();
	$now   = gmdate( 'Y-m-d H:i:s' );
	txpv_queue_cleanup();
	txpv_awards_watch();

	// items claimed too often without an acknowledgement are set aside for the administrator
	$wpdb->query( $wpdb->prepare( "UPDATE $table SET status = 'stuck', outcome = 'attempts', lease_id = NULL, lease_until = NULL WHERE attempts >= %d AND ( status = 'pending' OR ( status = 'held' AND lease_until < %s ) )", TXPV_QUEUE_TRIES, $now ) );

	$limit = isset( $ctx['data']['limit'] ) ? max( 1, min( TXPV_QUEUE_BATCH, (int) $ctx['data']['limit'] ) ) : TXPV_QUEUE_BATCH;
	$lease = bin2hex( random_bytes( 16 ) );
	// city proposals go only to a script that asks for them (data { kinds: ['nomination', 'city'] }):
	// an older script would refuse one as an invalid nomination, and it would be dropped
	$kinds = isset( $ctx['data']['kinds'] ) && is_array( $ctx['data']['kinds'] ) ? $ctx['data']['kinds'] : array();
	$only  = in_array( 'city', $kinds, true ) ? '' : $wpdb->prepare( ' AND category <> %s', TXPV_CITY_KIND );
	// one statement, so two runs can never hold the same item
	$wpdb->query( $wpdb->prepare( "UPDATE $table SET status = 'held', lease_id = %s, lease_until = %s, attempts = attempts + 1 WHERE ( status = 'pending' OR ( status = 'held' AND lease_until < %s ) )$only ORDER BY id LIMIT %d", $lease, gmdate( 'Y-m-d H:i:s', time() + TXPV_QUEUE_HOLD ), $now, $limit ) );
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT id, uid, category, lang, payload, dup_key, created_at, is_test FROM $table WHERE lease_id = %s AND status = 'held' ORDER BY id", $lease ), ARRAY_A );

	$items = array();
	foreach ( (array) $rows as $row ) {
		$open = txpv_queue_open( $ctx['config'], $row['payload'] );
		if ( null === $open ) {
			// sealed with a different secret, or damaged: kept for the administrator, never sent
			$wpdb->update( $table, array( 'status' => 'stuck', 'outcome' => 'unreadable', 'lease_id' => null, 'lease_until' => null ), array( 'id' => (int) $row['id'] ) );
			continue;
		}
		if ( TXPV_CITY_KIND === $row['category'] ) {
			$field   = function ( $k ) use ( $open ) {
				return isset( $open[ $k ] ) && is_string( $open[ $k ] ) ? $open[ $k ] : '';
			};
			$items[] = array(
				'id'           => $row['uid'],
				'kind'         => 'city',
				'submissionId' => $field( 'i' ),
				'city'         => $field( 'c' ),
				'name'         => $open['n'],
				'email'        => $open['e'],
				'organization' => $field( 'o' ),
				'phone'        => $field( 'p' ),
				'message'      => $field( 'm' ),
				'consent'      => true, // the route stores nothing without it
				'lang'         => $row['lang'],
				'submittedAt'  => gmdate( 'Y-m-d\TH:i:s\Z', strtotime( $row['created_at'] . ' UTC' ) ),
				'test'         => (bool) $row['is_test'],
			);
			continue;
		}
		// a nomination stored before the ledger existed (or by an older plugin after a rollback) gets
		// its vote now, while its name can still be read; one that has a vote already is left alone
		txpv_awards_adopt( $ctx['config'], $row, $open );
		$items[] = array_merge( array(
			'id'          => $row['uid'],
			'kind'        => 'nomination',
			'category'    => $row['category'],
			'nominee'     => $open['n'],
			'email'       => $open['e'],
			'lang'        => $row['lang'],
			'submittedAt' => gmdate( 'Y-m-d\TH:i:s\Z', strtotime( $row['created_at'] . ' UTC' ) ),
			'test'        => (bool) $row['is_test'],
		), txpv_awards_claim_fields( $row['uid'] ) );
	}
	return txpv_queue_reply( $ctx, 'claim', array( 'ok' => true, 'lease' => $lease, 'items' => $items ) );
}

/**
 * POST /queue/ack, data { lease, results: [ { id, result: written | duplicate | invalid } ] }.
 * Only items still held by that claim change; written and duplicate are delivered, invalid is
 * rejected, and in every case the stored nominee and email are erased. Anything else stays held
 * and comes back when the hold expires.
 */
function txpv_queue_ack( WP_REST_Request $request ) {
	list( $ctx, $error ) = txpv_queue_request( $request, 'ack' );
	if ( $error ) {
		return $error;
	}
	$data = $ctx['data'];
	if ( ! isset( $data['lease'], $data['results'] ) || ! is_string( $data['lease'] ) || ! preg_match( '/^[0-9a-f]{32}$/', $data['lease'] )
		|| ! is_array( $data['results'] ) || count( $data['results'] ) > TXPV_QUEUE_BATCH ) {
		return txpv_queue_reply( $ctx, 'ack', array( 'ok' => false, 'code' => 'invalid' ) );
	}
	global $wpdb;
	$table = txpv_queue_table();
	$now   = gmdate( 'Y-m-d H:i:s' );
	$done  = 0;
	foreach ( $data['results'] as $result ) {
		if ( ! is_array( $result ) || ! isset( $result['id'], $result['result'] ) || ! is_string( $result['id'] ) || ! preg_match( '/^[0-9a-f]{32}$/', $result['id'] )
			|| ! in_array( $result['result'], array( 'written', 'duplicate', 'invalid' ), true ) ) {
			continue;
		}
		$changed = (int) $wpdb->query( $wpdb->prepare(
			"UPDATE $table SET status = %s, outcome = %s, payload = NULL, delivered_at = %s, lease_id = NULL, lease_until = NULL WHERE uid = %s AND lease_id = %s AND status = 'held'",
			'invalid' === $result['result'] ? 'rejected' : 'delivered',
			$result['result'],
			$now,
			$result['id'],
			$data['lease']
		) );
		if ( $changed ) {
			txpv_awards_synced( $result['id'], $result['result'] );
		}
		$done += $changed;
	}
	return txpv_queue_reply( $ctx, 'ack', array( 'ok' => true, 'updated' => $done ) );
}

// the queue routes exist in every mode, so waiting items can still be collected after the form
// is closed; without a valid signature they answer 401 and reveal nothing
add_action( 'rest_api_init', function () {
	// import (2.3.0): the Apps Script's history import into the Awards ledger, same signing
	// reconcile (2.3.0): the end of a full import pass, the comparison with the sheet
	foreach ( array( 'claim', 'ack', 'import', 'reconcile' ) as $route ) {
		register_rest_route( 'txpv/v1', '/queue/' . $route, array(
			'methods'             => 'POST',
			'callback'            => 'txpv_queue_' . $route,
			'permission_callback' => '__return_true',
		) );
	}
} );

// ── City proposals ("Want the next TravelX to be in your city?"), since 2.2.0 ──────

/*
 * The website's city form posts to POST /wp-json/txpv/v1/city-proposals. A suggestion goes into the
 * nominations queue above as category TXPV_CITY_KIND, sealed like a nomination (all its fields),
 * and the Apps Script writes it to the tab "City Proposals" on its next collection. Only a script
 * that asks for city items gets them (txpv_queue_claim), so an older script never sees one.
 *
 * Modes, on their own (Tools → TravelX Plovdiv, or TXPV_CITY_MODE in wp-config.php):
 *   off   the default: the status answers closed (no POST route); the website hides the section
 *   test  open only with the test link (?city-test=<key> on the page); every suggestion is
 *         stored as a test item, written with "TEST-" / "[TEST]" in the sheet
 *   live  open to everyone
 * GET on the same route tells the page whether to show the section ({ open, test }).
 * The checks are the nominations route's: same site, JSON, size, the hidden trap field, the fill
 * time, 5 requests per IP per 10 minutes, and the Apps Script's own validation (validateCityProposal_).
 * The same submission ID twice (a retried send) is stored once and answered "ok" both times.
 */
const TXPV_CITY_KIND    = 'city-proposal';
const TXPV_CITY_LIMIT   = 5; // requests per IP per 10 minutes (TXPV_NOMINATION_WINDOW), as before
const TXPV_CITY_LIMITS  = array( 'city' => 80, 'name' => 120, 'email' => 254, 'organization' => 150, 'phone' => 30, 'message' => 2000 );
const TXPV_CITY_OPTIONS = array( 'txpv_city_mode', 'txpv_city_test_key' );

/** off, test or live; TXPV_CITY_MODE in wp-config.php wins over the setting. */
function txpv_city_mode() {
	$mode = defined( 'TXPV_CITY_MODE' ) ? (string) constant( 'TXPV_CITY_MODE' ) : (string) get_option( 'txpv_city_mode', 'off' );
	return in_array( $mode, TXPV_NOMINATION_MODES, true ) ? $mode : 'off';
}

/** Whether $key is the current test-link key (compared in constant time). */
function txpv_city_test_ok( $key ) {
	$saved = (string) get_option( 'txpv_city_test_key', '' );
	return 32 === strlen( $saved ) && is_string( $key ) && 32 === strlen( $key ) && hash_equals( $saved, $key );
}

/** The form takes suggestions: live, or test with the test link, and the queue works. */
function txpv_city_open( $config, $test ) {
	$mode = txpv_city_mode();
	return txpv_queue_ready( $config ) && ( 'live' === $mode || ( 'test' === $mode && $test ) );
}

/** The page's test link: the Bulgarian page with ?city-test=<key>. */
function txpv_city_test_link() {
	$key = (string) get_option( 'txpv_city_test_key', '' );
	return 32 === strlen( $key ) ? home_url( '/plovdiv/bg/?city-test=' . $key ) : '';
}

// GET (the status) in every mode, so the page never logs a 404 while the form is off; POST only in
// Test and Live
add_action( 'rest_api_init', function () {
	$routes = array(
		array(
			'methods'             => 'GET',
			'callback'            => 'txpv_city_status',
			'permission_callback' => '__return_true',
		),
	);
	if ( 'off' !== txpv_city_mode() ) {
		$routes[] = array(
			'methods'             => 'POST',
			'callback'            => 'txpv_city_proposal',
			'permission_callback' => '__return_true',
		);
	}
	register_rest_route( 'txpv/v1', '/city-proposals', $routes );
} );

/** GET: { ok, open, test }, so the page shows the section only while the form takes suggestions. */
function txpv_city_status( WP_REST_Request $request ) {
	$key      = $request->get_param( 'test' );
	$test     = txpv_city_test_ok( is_string( $key ) ? $key : '' );
	$open     = txpv_city_open( txpv_nom_config(), $test );
	$response = new WP_REST_Response( array( 'ok' => true, 'open' => $open, 'test' => $open && $test ), 200 );
	$response->header( 'Cache-Control', 'no-store' );
	return $response;
}

/** POST: one suggestion from the website form. */
function txpv_city_proposal( WP_REST_Request $request ) {
	$config = txpv_nom_config();
	if ( 'off' === txpv_city_mode() || ! txpv_queue_ready( $config ) ) {
		return txpv_nomination_reply( 'unavailable', 503 );
	}
	// same site only: browsers send Origin with every POST from a script
	$home   = wp_parse_url( home_url() );
	$origin = $home['scheme'] . '://' . $home['host'] . ( isset( $home['port'] ) ? ':' . $home['port'] : '' );
	if ( $request->get_header( 'origin' ) !== $origin ) {
		return txpv_nomination_reply( 'forbidden', 403 );
	}
	// a 2000-character message in Cyrillic is about 6 KB of JSON
	if ( 0 !== stripos( (string) $request->get_header( 'content_type' ), 'application/json' ) || strlen( $request->get_body() ) > 12288 ) {
		return txpv_nomination_reply( 'invalid', 400 );
	}
	// rate limit per IP (a salted hash), counted before anything else, separately from the nominations
	$ip_key = 'txpv_city_' . substr( hash_hmac( 'sha256', (string) ( isset( $_SERVER['REMOTE_ADDR'] ) ? $_SERVER['REMOTE_ADDR'] : '' ), wp_salt( 'nonce' ) ), 0, 32 );
	$count  = (int) get_transient( $ip_key );
	if ( $count >= TXPV_CITY_LIMIT ) {
		return txpv_nomination_reply( 'rate_limited', 429 );
	}
	set_transient( $ip_key, $count + 1, TXPV_NOMINATION_WINDOW );

	$p = $request->get_json_params();
	if ( ! is_array( $p ) ) {
		return txpv_nomination_reply( 'invalid', 400 );
	}
	// bots: the hidden field filled in, or the form sent faster than a person can type
	if ( '' !== (string) ( isset( $p['website'] ) && is_scalar( $p['website'] ) ? $p['website'] : '' ) || (int) ( isset( $p['elapsed'] ) && is_scalar( $p['elapsed'] ) ? $p['elapsed'] : 0 ) < TXPV_NOMINATION_MIN_MS ) {
		return txpv_nomination_reply( 'invalid', 400 );
	}
	$test = txpv_city_test_ok( isset( $p['testKey'] ) && is_string( $p['testKey'] ) ? $p['testKey'] : '' );
	if ( ! txpv_city_open( $config, $test ) ) {
		return txpv_nomination_reply( 'unavailable', 503 );
	}
	$v = txpv_city_validate( $p );
	if ( null === $v ) {
		return txpv_nomination_reply( 'invalid', 400 );
	}
	$code = txpv_queue_add(
		$config, TXPV_CITY_KIND, $v['name'], $v['email'], $v['lang'], $test,
		array( 'i' => $v['id'], 'c' => $v['city'], 'o' => $v['organization'], 'p' => $v['phone'], 'm' => $v['message'] ),
		txpv_city_dup_key( $config, $v['id'] )
	);
	// the same submission again (a retried send) is already stored: that is a success too
	$code = 'duplicate' === $code ? 'ok' : $code;
	$map  = array( 'ok' => 200, 'unavailable' => 503 );
	return txpv_nomination_reply( isset( $map[ $code ] ) ? $code : 'error', isset( $map[ $code ] ) ? $map[ $code ] : 500 );
}

function txpv_city_dup_key( $config, $id ) {
	return hash_hmac( 'sha256', TXPV_CITY_KIND . '|' . $id, txpv_queue_key( $config, 'dup' ) );
}

/**
 * The suggestion, cleaned, or null. Exactly the Apps Script's validateCityProposal_, so nothing
 * stored here is refused there: the same cleaning, lengths counted like JavaScript, the same
 * email and phone patterns.
 */
function txpv_city_validate( $p ) {
	if ( ! isset( $p['form'], $p['consent'], $p['id'] ) || 'city-proposal' !== $p['form'] || true !== $p['consent'] || ! is_string( $p['id'] ) || ! preg_match( '/^[A-Za-z0-9-]{8,64}$/', $p['id'] ) ) {
		return null;
	}
	$v = array( 'id' => $p['id'] );
	foreach ( array( 'city', 'name', 'organization', 'phone' ) as $k ) {
		$v[ $k ] = txpv_nom_clean_text( isset( $p[ $k ] ) ? $p[ $k ] : '' );
		if ( null === $v[ $k ] || txpv_nom_js_length( $v[ $k ] ) > TXPV_CITY_LIMITS[ $k ] ) {
			return null;
		}
	}
	$v['message'] = txpv_city_clean_message( isset( $p['message'] ) ? $p['message'] : '' );
	$v['email']   = trim( isset( $p['email'] ) && is_scalar( $p['email'] ) ? (string) $p['email'] : '' );
	if ( null === $v['message'] || txpv_nom_js_length( $v['message'] ) > TXPV_CITY_LIMITS['message'] || '' === $v['city'] || '' === $v['name']
		|| strlen( $v['email'] ) > TXPV_CITY_LIMITS['email'] || ! is_email( $v['email'] ) || ! txpv_nom_email_like_script( $v['email'] ) || ! txpv_city_phone_ok( $v['phone'] ) ) {
		return null;
	}
	$v['lang'] = isset( $p['lang'] ) && 'bg' === $p['lang'] ? 'bg' : 'en';
	return $v;
}

/** The Apps Script's isPhone_: digits, spaces, + ( ) - . / and 6 to 15 digits, at most 30 characters. */
function txpv_city_phone_ok( $phone ) {
	$digits = (int) preg_match_all( '/[0-9]/', $phone );
	return strlen( $phone ) <= TXPV_CITY_LIMITS['phone'] && (bool) preg_match( '/^\+?[0-9 ().\/-]{6,30}$/', $phone ) && $digits >= 6 && $digits <= 15;
}

/**
 * The Apps Script's cleanMessage_: line breaks kept (CR LF and CR become LF), other control,
 * zero-width and direction characters become spaces, runs of other whitespace one space, no space
 * around a line break, at most one empty line, trimmed. Null if the text is not valid UTF-8.
 */
function txpv_city_clean_message( $value ) {
	$text = is_scalar( $value ) ? (string) $value : '';
	$text = preg_replace( '/\r\n?/', "\n", $text );
	$text = null === $text ? null : preg_replace( '/[\x{0000}-\x{0009}\x{000B}-\x{001F}\x{007F}-\x{009F}\x{200B}-\x{200F}\x{2028}-\x{202E}\x{2060}-\x{206F}\x{FEFF}]/u', ' ', $text );
	$text = null === $text ? null : preg_replace( '/[\t\x{000B}\x{000C}\x{000D} \x{00A0}\x{1680}\x{2000}-\x{200A}\x{2028}\x{2029}\x{202F}\x{205F}\x{3000}\x{FEFF}]+/u', ' ', $text );
	$text = null === $text ? null : preg_replace( '/ ?\n ?/', "\n", $text );
	$text = null === $text ? null : preg_replace( '/\n{3,}/', "\n\n", $text );
	return null === $text ? null : trim( $text, " \n" );
}

/** City items in the queue by status (pending, held, delivered, rejected, stuck), and how many are tests. */
function txpv_city_counts() {
	global $wpdb;
	if ( TXPV_QUEUE_DB !== get_option( 'txpv_queue_db' ) ) {
		return null;
	}
	$table  = txpv_queue_table();
	$counts = array_fill_keys( array( 'pending', 'held', 'delivered', 'rejected', 'stuck', 'tests' ), 0 );
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT status, COUNT(*) AS n, SUM(is_test) AS t FROM $table WHERE category = %s GROUP BY status", TXPV_CITY_KIND ), ARRAY_A ) as $row ) {
		if ( isset( $counts[ $row['status'] ] ) ) {
			$counts[ $row['status'] ] = (int) $row['n'];
		}
		$counts['tests'] += (int) $row['t'];
	}
	return $counts;
}

/** Handles the City proposals forms of the admin page; returns notices to print. */
function txpv_city_handle_post() {
	if ( ! current_user_can( 'manage_options' ) || 'POST' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) ) {
		return array();
	}
	$notices = array();
	if ( isset( $_POST['txpv_city_save'] ) && check_admin_referer( 'txpv_city_save' ) ) {
		$mode = (string) wp_unslash( isset( $_POST['txpv_city_mode'] ) ? $_POST['txpv_city_mode'] : 'off' );
		$mode = in_array( $mode, TXPV_NOMINATION_MODES, true ) ? $mode : 'off';
		if ( defined( 'TXPV_CITY_MODE' ) ) {
			$notices[] = array( 'error', 'City proposals: the mode is set in wp-config.php (TXPV_CITY_MODE), so it was not changed here.' );
		} elseif ( 'off' !== $mode && ! txpv_queue_ready( txpv_nom_config() ) ) {
			$notices[] = array( 'error', 'City proposals need the shared secret (32+ characters), the queue table and PHP\'s sodium functions (as the nominations); the mode was not changed.' );
		} else {
			update_option( 'txpv_city_mode', $mode, false );
			if ( 'test' === $mode && 32 !== strlen( (string) get_option( 'txpv_city_test_key', '' ) ) ) {
				update_option( 'txpv_city_test_key', bin2hex( random_bytes( 16 ) ), false );
			}
			$notices[] = array( 'info', 'City proposals: mode saved (' . strtoupper( $mode ) . ').' );
		}
	}
	if ( isset( $_POST['txpv_city_key'] ) && check_admin_referer( 'txpv_city_key' ) ) {
		update_option( 'txpv_city_test_key', bin2hex( random_bytes( 16 ) ), false );
		$notices[] = array( 'info', 'City proposals: a new test link was made; the old one no longer works.' );
	}
	if ( isset( $_POST['txpv_city_queue_test'] ) && check_admin_referer( 'txpv_city_queue_test' ) ) {
		$config = txpv_nom_config();
		if ( 'off' === txpv_city_mode() ) {
			$notices[] = array( 'error', 'Queue test city proposal: switch City proposals to Test first.' );
		} elseif ( ! txpv_queue_ready( $config ) ) {
			$notices[] = array( 'error', 'Queue test city proposal: the shared secret, the queue table or PHP\'s sodium functions are missing.' );
		} else {
			// synthetic: a reserved example.com address and a made-up number, never a real person
			$id   = 'wp-test-' . gmdate( 'Ymd-His' ) . '-' . wp_rand( 1000, 9999 );
			$code = txpv_queue_add(
				$config, TXPV_CITY_KIND, 'WordPress queue test', $id . '@example.com', 'en', true,
				array( 'i' => $id, 'c' => 'Test city', 'o' => '', 'p' => '+359 000 000 000', 'm' => 'Queued from Tools > TravelX Plovdiv.' ),
				txpv_city_dup_key( $config, $id )
			);
			$notices[] = 'ok' === $code
				? array( 'success', 'Queue test city proposal: stored. The Apps Script writes it to "City Proposals" on its next collection (within 5 minutes), as "[TEST] Test city", submission ID "TEST-' . $id . '". Delete that row afterwards.' )
				: array( 'error', 'Queue test city proposal: not stored (' . $code . ').' );
		}
	}
	return $notices;
}

/** The City proposals section of the admin page. */
function txpv_city_section() {
	$config = txpv_nom_config();
	$mode   = txpv_city_mode();
	$ready  = txpv_queue_ready( $config );
	$counts = txpv_city_counts();
	$link   = txpv_city_test_link();
	$state  = array(
		'off'  => 'closed: no suggestions are taken, and the website hides the "Suggest your city" section',
		'test' => $ready ? 'TEST: only the test link opens the section and the form; every suggestion is stored as a test ("[TEST]" in the sheet)' : 'closed: test, but the secret, the queue table or sodium is missing',
		'live' => $ready ? 'OPEN: the section and the form are on the website for everyone' : 'closed: live, but the secret, the queue table or sodium is missing',
	);
	$rows = array(
		'Mode'            => strtoupper( $mode ) . ( defined( 'TXPV_CITY_MODE' ) ? ' (from wp-config.php)' : '' ),
		'Public endpoint' => '/wp-json/txpv/v1/city-proposals: ' . $state[ $mode ],
		'Test link'       => 'test' === $mode && $link ? $link : ( $link ? 'made; used only in Test mode' : 'made when the mode is first set to Test' ),
		'Queue'           => $counts ? $counts['pending'] . ' waiting, ' . $counts['held'] . ' being collected, ' . $counts['delivered'] . ' delivered, ' . $counts['rejected'] . ' rejected as invalid, ' . $counts['stuck'] . ' stuck' . ( $counts['tests'] ? ' (' . $counts['tests'] . ' of them tests)' : '' ) : 'the queue table is not created yet',
		'Delivery'        => 'the Apps Script collects them with the nominations (Apps Script updated for city proposals) and writes the tab "City Proposals"; all fields are stored encrypted and erased on delivery',
	);
	echo '<hr><h2 id="txpv-city">City proposals</h2>';
	echo '<table class="widefat striped" style="max-width:1100px"><tbody>';
	foreach ( $rows as $label => $value ) {
		echo '<tr><th style="width:220px">' . esc_html( $label ) . '</th><td>' . ( 'Test link' === $label && 0 === strpos( $value, 'http' ) ? '<a href="' . esc_url( $value ) . '" target="_blank" rel="noopener noreferrer"><code>' . esc_html( $value ) . '</code></a>' : esc_html( $value ) ) . '</td></tr>';
	}
	echo '</tbody></table>';
	echo '<form method="post" action="#txpv-city">';
	wp_nonce_field( 'txpv_city_save' );
	echo '<table class="form-table" role="presentation"><tbody><tr><th scope="row"><label for="txpv_city_mode">Mode</label></th><td><select id="txpv_city_mode" name="txpv_city_mode"' . ( defined( 'TXPV_CITY_MODE' ) ? ' disabled' : '' ) . '>';
	foreach ( array( 'off' => 'Off: section hidden, form closed', 'test' => 'Test: only with the test link, stored as tests', 'live' => 'Live: open to everyone' ) as $value => $label ) {
		echo '<option value="' . esc_attr( $value ) . '"' . selected( $mode, $value, false ) . '>' . esc_html( $label ) . '</option>';
	}
	echo '</select><p class="description">Live only after the privacy wording is approved and a test suggestion has reached the sheet.</p></td></tr></tbody></table>';
	submit_button( 'Save city proposal settings', 'primary', 'txpv_city_save' );
	echo '</form>';
	echo '<p>Queue test city proposal (Test mode) stores one synthetic suggestion for the Apps Script to write. New test link replaces the test link (the old one stops working).</p>';
	echo '<form method="post" action="#txpv-city" style="display:inline-block;margin-right:8px">';
	wp_nonce_field( 'txpv_city_queue_test' );
	submit_button( 'Queue test city proposal', 'secondary', 'txpv_city_queue_test', false );
	echo '</form><form method="post" action="#txpv-city" style="display:inline-block">';
	wp_nonce_field( 'txpv_city_key' );
	submit_button( 'New test link', 'secondary', 'txpv_city_key', false );
	echo '</form>';
}

/** Counts by status, the oldest waiting item and the last collection; null before the table exists. */
function txpv_queue_stats() {
	global $wpdb;
	if ( TXPV_QUEUE_DB !== get_option( 'txpv_queue_db' ) ) {
		return null;
	}
	$table  = txpv_queue_table();
	$counts = array_fill_keys( array( 'pending', 'held', 'delivered', 'rejected', 'stuck' ), 0 );
	foreach ( (array) $wpdb->get_results( "SELECT status, COUNT(*) AS n FROM $table GROUP BY status", ARRAY_A ) as $row ) {
		if ( isset( $counts[ $row['status'] ] ) ) {
			$counts[ $row['status'] ] = (int) $row['n'];
		}
	}
	$oldest = $wpdb->get_var( "SELECT MIN(created_at) FROM $table WHERE status IN ('pending','held')" );
	return array(
		'counts'    => $counts,
		'waiting'   => $counts['pending'] + $counts['held'],
		'oldest'    => $oldest ? (int) strtotime( $oldest . ' UTC' ) : 0,
		'last_pull' => (int) get_option( 'txpv_queue_last_pull', 0 ),
		'tests'     => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table WHERE is_test = 1" ),
	);
}

// administrators are told when nominations wait without being collected
add_action( 'admin_notices', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$stats = txpv_queue_stats();
	if ( ! $stats ) {
		return;
	}
	$link = ' <a href="' . esc_url( admin_url( 'tools.php?page=travelx-plovdiv#txpv-nominations' ) ) . '">Tools → TravelX Plovdiv</a>';
	if ( $stats['waiting'] && $stats['oldest'] && time() - $stats['oldest'] > 3 * DAY_IN_SECONDS ) {
		echo '<div class="notice notice-error"><p>' . esc_html( 'TravelX nominations: ' . $stats['waiting'] . ' waiting for more than 3 days. The Apps Script is not collecting them; they are deleted after 30 days.' ) . $link . '</p></div>';
	} elseif ( $stats['waiting'] && $stats['oldest'] && time() - $stats['oldest'] > 1800 && time() - $stats['last_pull'] > 1800 ) {
		echo '<div class="notice notice-warning"><p>' . esc_html( 'TravelX nominations: ' . $stats['waiting'] . ' waiting, and the Apps Script has not collected for more than 30 minutes.' ) . $link . '</p></div>';
	}
	if ( $stats['counts']['stuck'] ) {
		echo '<div class="notice notice-warning"><p>' . esc_html( 'TravelX nominations: ' . $stats['counts']['stuck'] . ' set aside as stuck (not delivered).' ) . $link . '</p></div>';
	}
} );

// ── Nominations settings, on Tools → TravelX Plovdiv ─────────────────

/**
 * Handles the three nomination forms of the admin page (save, check connection, test
 * nomination). Each one checks the capability and its own nonce. Returns notices to print.
 */
function txpv_nominations_handle_post() {
	if ( ! current_user_can( 'manage_options' ) || 'POST' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) ) {
		return array();
	}
	$notices = array();

	if ( isset( $_POST['txpv_nominations_save'] ) && check_admin_referer( 'txpv_nominations_save' ) ) {
		$url    = trim( (string) wp_unslash( isset( $_POST['txpv_nominations_url'] ) ? $_POST['txpv_nominations_url'] : '' ) );
		$secret = (string) wp_unslash( isset( $_POST['txpv_nominations_secret'] ) ? $_POST['txpv_nominations_secret'] : '' );
		$mode   = (string) wp_unslash( isset( $_POST['txpv_nominations_mode'] ) ? $_POST['txpv_nominations_mode'] : 'off' );

		if ( ! defined( 'TXPV_NOMINATIONS_URL' ) ) {
			if ( '' === $url ) {
				delete_option( 'txpv_nominations_url' );
			} elseif ( txpv_nom_url_valid( $url ) ) {
				update_option( 'txpv_nominations_url', $url, false );
			} else {
				$notices[] = array( 'error', 'The web app URL was not saved: it must be an Apps Script web app URL, https://script.google.com/…/s/…/exec.' );
			}
		}
		// queued items are sealed with a key from the secret: changing it before they are
		// delivered would make them unreadable, so the secret stays until the queue is empty
		$queued = txpv_queue_stats();
		$queued = $queued ? $queued['waiting'] + $queued['counts']['stuck'] : 0;
		// Awards (2.3.0): the votes' duplicate keys come from the secret too; a new secret would let
		// everyone who already voted vote again, so it stays while the ledger holds votes
		$votes    = txpv_awards_ballot_count();
		$changing = ( '' !== $secret && ! hash_equals( (string) get_option( 'txpv_nominations_secret', '' ), $secret ) ) || ! empty( $_POST['txpv_nominations_secret_clear'] );
		if ( ! defined( 'TXPV_NOMINATIONS_SECRET' ) && $queued && $changing ) {
			$notices[] = array( 'error', 'The shared secret was not changed: ' . $queued . ' queued nominations are sealed with the current one. Let the Apps Script collect them (or resolve the stuck ones) first.' );
		} elseif ( ! defined( 'TXPV_NOMINATIONS_SECRET' ) && $votes && $changing ) {
			$notices[] = array( 'error', 'The shared secret was not changed: the Awards ledger holds ' . $votes . ' votes whose duplicate keys come from the current secret. With a new one, everyone could vote again.' );
		} elseif ( ! defined( 'TXPV_NOMINATIONS_SECRET' ) ) {
			if ( ! empty( $_POST['txpv_nominations_secret_clear'] ) ) {
				delete_option( 'txpv_nominations_secret' );
				delete_option( 'txpv_nominations_secret_saved' );
			} elseif ( '' !== $secret ) { // empty: keep the saved secret
				if ( strlen( $secret ) >= 32 && strlen( $secret ) <= 512 && ! preg_match( '/\s/', $secret ) ) {
					update_option( 'txpv_nominations_secret', $secret, false );
					update_option( 'txpv_nominations_secret_saved', time(), false );
				} else {
					$notices[] = array( 'error', 'The shared secret was not saved: it must be 32 to 512 characters, without spaces.' );
				}
			}
		}
		if ( ! defined( 'TXPV_NOMINATIONS_MODE' ) ) {
			if ( ! in_array( $mode, TXPV_NOMINATION_MODES, true ) ) {
				$mode = 'off';
			}
			if ( 'live' === $mode && ! txpv_queue_ready( txpv_nom_config() ) ) {
				$notices[] = array( 'error', 'Live mode needs the shared secret (32+ characters), the nominations queue table and PHP\'s sodium functions; the mode was not changed.' );
			} else {
				update_option( 'txpv_nominations_mode', $mode, false );
			}
		}
		$notices[] = array( 'info', 'Nomination settings saved.' );
	}

	// the connection tests may wait on Google several times (up to eight requests with timeouts),
	// so these two admin actions ask for more time than PHP's usual 30 seconds
	if ( ( isset( $_POST['txpv_nominations_check'] ) || isset( $_POST['txpv_nominations_test'] ) ) && function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 120 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- some hosts disable it; then the default stays
	}

	if ( isset( $_POST['txpv_nominations_check'] ) && check_admin_referer( 'txpv_nominations_check' ) ) {
		$config = txpv_nom_config();
		if ( ! txpv_nom_url_valid( $config['url'] ) ) {
			$notices[] = array( 'error', 'Check connection: no valid web app URL is set.' );
		} else {
			// a GET writes nothing; the nominations script answers every GET with "forbidden"
			$data = txpv_nom_call( $config, null, array(), $trace );
			if ( is_wp_error( $data ) ) {
				$notice = array( 'error', 'Check connection: the web app could not be reached (' . txpv_nom_clean( $data->get_error_message() ) . ').' );
			} elseif ( isset( $data['code'] ) && 'forbidden' === $data['code'] ) {
				$notice = array( 'success', 'Check connection: the web app is reachable and answers like the nominations script. Nothing was written.' );
			} else {
				$notice = array( 'warning', 'Check connection: the web app answered, but not like the nominations script. Check that the URL belongs to the nominations deployment.' );
			}
			// details: the request as WordPress makes it, two comparison requests, and this server's
			// outgoing-request setup (hosts and status codes only; no URLs, tokens or secret)
			$details = array_merge(
				array( 'Saved URL form: ' . ( false !== strpos( $config['url'], '/a/macros/' ) ? 'Google Workspace domain form (/a/macros/<domain>/s/…/exec), which requires a login to that domain' : 'standard (/macros/s/…/exec)' ) . '.' ),
				array( '— As WordPress sends it:' ), $trace,
				array( '— Comparison 1, same GET with a browser user agent:' ), txpv_nom_probe( $config, 'browser' ),
				array( '— Comparison 2, same GET over IPv4 only:' ), txpv_nom_probe( $config, 'ipv4' ),
				array( '— Comparison 3, same GET with PHP cURL directly (not through WordPress):' ), txpv_nom_direct_curl( $config['url'] ),
				array( '— Control, a Google address that never asks for a login (expected: HTTP 204):' ), txpv_nom_control(),
				array( '— This server:' ), txpv_nom_environment()
			);
			$notice[]  = $details;
			$notices[] = $notice;
		}
	}

	if ( isset( $_POST['txpv_nominations_test'] ) && check_admin_referer( 'txpv_nominations_test' ) ) {
		$config = txpv_nom_config();
		if ( 'off' === $config['mode'] ) {
			$notices[] = array( 'error', 'Test nomination: switch the mode to Test first.' );
		} elseif ( ! txpv_nom_ready( $config ) ) {
			$notices[] = array( 'error', 'Test nomination: set a valid web app URL and the shared secret first.' );
		} else {
			// a unique example.com address (reserved, never a real person), so it is never a duplicate
			$email = 'wp-test-' . gmdate( 'Ymd-His' ) . '-' . wp_rand( 1000, 9999 ) . '@example.com';
			$data  = txpv_nom_call( $config, array( 'category' => 'award-spa', 'nominee' => 'WordPress connection test', 'email' => $email, 'lang' => 'en' ), array(), $trace );
			$code  = is_wp_error( $data ) ? 'unreachable' : ( ! empty( $data['ok'] ) ? 'ok' : ( isset( $data['code'] ) ? (string) $data['code'] : 'unknown' ) );
			$text  = array(
				'ok'          => array( 'success', 'Test nomination: written to the spreadsheet configured in Apps Script (tab "Nominations", nominee "WordPress connection test", an @example.com address). Delete that row when you are done.' ),
				'forbidden'   => array( 'error', 'Test nomination: refused, the shared secret here does not match SHARED_SECRET in Apps Script.' ),
				'error'       => array( 'error', 'Test nomination: the script failed; check its script properties and its execution log.' ),
				'busy'        => array( 'warning', 'Test nomination: the script was busy; try again in a minute.' ),
				'duplicate'   => array( 'warning', 'Test nomination: reported as a duplicate (unexpected for a new address).' ),
				'unreachable' => array( 'error', 'Test nomination: the web app could not be reached (' . ( is_wp_error( $data ) ? txpv_nom_clean( $data->get_error_message() ) : '' ) . ').' ),
			);
			$notice    = isset( $text[ $code ] ) ? $text[ $code ] : array( 'error', 'Test nomination: unexpected answer "' . txpv_nom_clean( $code ) . '".' );
			$notice[]  = $trace; // each request and its answer (never the secret or the test address)
			$notices[] = $notice;
		}
	}

	// queue tools: a test item needs Test mode; releasing held items and deleting history work in any mode
	if ( isset( $_POST['txpv_queue_test'] ) && check_admin_referer( 'txpv_queue_test' ) ) {
		$config = txpv_nom_config();
		if ( 'test' !== $config['mode'] ) {
			$notices[] = array( 'error', 'Queue test nomination: switch the mode to Test first.' );
		} elseif ( ! txpv_queue_ready( $config ) ) {
			$notices[] = array( 'error', 'Queue test nomination: the shared secret, the queue table or PHP\'s sodium functions are missing.' );
		} else {
			// a unique example.com address (reserved, never a real person), so it is never a duplicate
			$code = txpv_queue_add( $config, 'award-spa', 'WordPress queue test', 'wp-test-' . gmdate( 'Ymd-His' ) . '-' . wp_rand( 1000, 9999 ) . '@example.com', 'en', true );
			$notices[] = 'ok' === $code
				? array( 'success', 'Queue test nomination: stored. The Apps Script writes it (category Spa, nominee "WordPress queue test", an @example.com address) on its next collection. Delete that row from the test spreadsheet afterwards.' )
				: array( 'error', 'Queue test nomination: not stored (' . $code . ').' );
		}
	}
	if ( isset( $_POST['txpv_queue_release'] ) && check_admin_referer( 'txpv_queue_release' ) ) {
		if ( ! txpv_queue_stats() ) {
			$notices[] = array( 'error', 'Release held items: the queue table does not exist yet.' );
		} else {
			global $wpdb;
			$table = txpv_queue_table();
			// held and stuck items wait again (attempts reset). Unreadable ones too: after the right
			// secret is back they are delivered; otherwise the next collection sets them aside again.
			$n = (int) $wpdb->query( "UPDATE $table SET status = 'pending', lease_id = NULL, lease_until = NULL, attempts = 0, outcome = NULL WHERE status IN ('held','stuck')" );
			$notices[] = array( 'info', 'Release held items: ' . $n . ' waiting again. The next collection takes them.' );
		}
	}
	if ( isset( $_POST['txpv_queue_purge'] ) && check_admin_referer( 'txpv_queue_purge' ) && txpv_queue_stats() && ( 'off' !== txpv_awards_mode() || txpv_awards_ballot_count() > 0 ) ) {
		// Awards (2.3.0): the delivered history is also what an older plugin checks repeats against
		// after a rollback, so it stays while voting is on (the ledger itself is never touched here)
		$notices[] = array( 'error', 'Delete delivered history: refused while the Awards are on or the vote ledger holds votes. It is what an older plugin checks repeat votes against after a rollback.' );
	} elseif ( isset( $_POST['txpv_queue_purge'] ) && check_admin_referer( 'txpv_queue_purge' ) && txpv_queue_stats() ) {
		global $wpdb;
		$table = txpv_queue_table();
		$n     = (int) $wpdb->query( "DELETE FROM $table WHERE status IN ('delivered','rejected')" );
		$notices[] = array( 'info', 'Delete delivered history: ' . $n . ' entries deleted. Repeat nominations are now checked only by the spreadsheet.' );
	}
	return $notices;
}

/** The Nominations section of the admin page. Never prints the secret. */
function txpv_nominations_section() {
	$config   = txpv_nom_config();
	$saved    = (int) get_option( 'txpv_nominations_secret_saved', 0 );
	$url_text = '' === $config['url'] ? 'not set' : ( txpv_nom_url_valid( $config['url'] ) ? 'set' : 'set, but not a valid web app URL' );
	if ( txpv_nom_url_valid( $config['url'] ) && preg_match( '#/s/([A-Za-z0-9_-]+)/exec$#', $config['url'], $m ) ) {
		$url_text .= ' (…/s/' . substr( $m[1], 0, 6 ) . '…' . substr( $m[1], -4 ) . '/exec)';
	}
	$secret_text = '' === $config['secret'] ? 'not set' : ( strlen( $config['secret'] ) < 32 ? 'set, but shorter than 32 characters' : 'set' );
	if ( '' !== $config['secret'] && 'settings' === $config['secret_source'] && $saved ) {
		$secret_text .= ', saved ' . wp_date( 'd.m.Y H:i', $saved );
	}
	$public = array(
		'off'  => 'closed: the route does not exist (404)',
		'test' => 'closed: the route answers 503 "unavailable" and stores nothing',
		'live' => txpv_queue_ready( $config ) ? 'OPEN: nominations are queued here for the Apps Script to collect' : 'closed: live, but the secret, the queue table or sodium is missing (503)',
	);
	$stats = txpv_queue_stats();
	$ago   = function ( $time ) {
		return $time ? human_time_diff( $time ) . ' ago (' . wp_date( 'd.m.Y H:i', $time ) . ')' : 'never';
	};
	if ( ! $stats ) {
		$queue_text = 'the table is not created yet (open this page again; if it stays, the database user may lack CREATE rights)';
	} else {
		$c          = $stats['counts'];
		$queue_text = $c['pending'] . ' waiting, ' . $c['held'] . ' being collected, ' . $c['delivered'] . ' delivered, ' . $c['rejected'] . ' rejected as invalid, ' . $c['stuck'] . ' stuck'
			. ( $stats['tests'] ? ' (' . $stats['tests'] . ' of them test items)' : '' )
			. ( $stats['oldest'] ? '; oldest waiting since ' . $ago( $stats['oldest'] ) : '' );
	}
	$rows = array(
		'Mode'            => strtoupper( $config['mode'] ) . ( 'wp-config.php' === $config['mode_source'] ? ' (from wp-config.php)' : '' ),
		'Public endpoint' => '/wp-json/txpv/v1/nominations: ' . $public[ $config['mode'] ],
		'Delivery'        => 'reverse pull: the Apps Script collects queued nominations from /wp-json/txpv/v1/queue/claim and confirms them at /queue/ack (signed with a key from the shared secret; in every mode, so the queue can still be emptied)',
		'Queue'           => $queue_text,
		'Last collection' => $stats ? $ago( $stats['last_pull'] ) : 'never',
		'Stored data'     => 'nominee and email encrypted, erased on delivery; the key comes from the shared secret, '
			. ( 'wp-config.php' === $config['secret_source'] ? 'which is in wp-config.php, so a copy of the database alone cannot read them' : 'which is saved in the database, so a full copy of the database could read waiting items (define TXPV_NOMINATIONS_SECRET in wp-config.php to avoid that)' )
			. ( function_exists( 'sodium_crypto_secretbox' ) ? '' : '. PHP sodium functions are MISSING' ),
		'Web app URL'     => $url_text . ( 'wp-config.php' === $config['url_source'] ? ' (from wp-config.php)' : '' ) . '; used only by the connection diagnostics below',
		'Shared secret'   => $secret_text . ( 'wp-config.php' === $config['secret_source'] ? ' (from wp-config.php)' : '' ) . ( function_exists( 'txpv_nom_dup_key' ) && null !== txpv_nom_dup_key() ? '; replaced with 2.3.2: roll back only to 2.3.2 or later' : '' ),
		'Website form'    => 'posts to the public endpoint; visitors see "temporarily unavailable" unless the mode is Live',
	);

	echo '<hr><h2 id="txpv-nominations">Awards nominations</h2>';
	echo '<table class="widefat striped" style="max-width:1100px"><tbody>';
	foreach ( $rows as $label => $value ) {
		echo '<tr><th style="width:220px">' . esc_html( $label ) . '</th><td>' . esc_html( $value ) . '</td></tr>';
	}
	echo '</tbody></table>';
	txpv_nom_stats_table();

	$locked = function ( $constant ) {
		return defined( $constant ) ? ' disabled' : '';
	};
	echo '<form method="post" action="#txpv-nominations" autocomplete="off">';
	wp_nonce_field( 'txpv_nominations_save' );
	echo '<table class="form-table" role="presentation"><tbody>';
	echo '<tr><th scope="row"><label for="txpv_nominations_url">Apps Script web app URL</label></th><td>'
		. '<input type="url" class="large-text code" id="txpv_nominations_url" name="txpv_nominations_url" value="' . esc_attr( 'settings' === $config['url_source'] ? $config['url'] : '' ) . '" placeholder="https://script.google.com/macros/s/…/exec" spellcheck="false"' . $locked( 'TXPV_NOMINATIONS_URL' ) . '>'
		. '<p class="description">The deployment URL ending in /exec. Leave empty to remove it.</p></td></tr>';
	echo '<tr><th scope="row"><label for="txpv_nominations_secret">Shared secret</label></th><td>'
		. '<input type="password" class="regular-text code" id="txpv_nominations_secret" name="txpv_nominations_secret" value="" autocomplete="new-password" spellcheck="false"' . $locked( 'TXPV_NOMINATIONS_SECRET' ) . '>'
		. '<p class="description">The same value as SHARED_SECRET in the Apps Script properties, 32+ characters. Write-only: it is never shown here. Leave empty to keep the saved one.</p>'
		. '<label><input type="checkbox" name="txpv_nominations_secret_clear" value="1"' . $locked( 'TXPV_NOMINATIONS_SECRET' ) . '> Remove the saved secret</label></td></tr>';
	echo '<tr><th scope="row"><label for="txpv_nominations_mode">Mode</label></th><td><select id="txpv_nominations_mode" name="txpv_nominations_mode"' . $locked( 'TXPV_NOMINATIONS_MODE' ) . '>';
	foreach ( array( 'off' => 'Off: no public endpoint', 'test' => 'Test: public endpoint closed, admin tests only', 'live' => 'Live: public endpoint open' ) as $value => $label ) {
		echo '<option value="' . esc_attr( $value ) . '"' . selected( $config['mode'], $value, false ) . '>' . esc_html( $label ) . '</option>';
	}
	echo '</select></td></tr></tbody></table>';
	submit_button( 'Save nomination settings', 'primary', 'txpv_nominations_save' );
	echo '</form>';

	echo '<h3>Queue</h3><p>Queue test nomination (Test mode) stores one item ("WordPress queue test", an @example.com address) for the Apps Script to write to the spreadsheet set in its properties, so point Apps Script at the test spreadsheet first. Release held items makes held and stuck items wait again at once (any mode). Delete delivered history removes the hashes kept to refuse repeat nominations; do it after the nominations close.</p>';
	echo '<form method="post" action="#txpv-nominations" style="display:inline-block;margin-right:8px">';
	wp_nonce_field( 'txpv_queue_test' );
	submit_button( 'Queue test nomination', 'secondary', 'txpv_queue_test', false );
	echo '</form><form method="post" action="#txpv-nominations" style="display:inline-block;margin-right:8px">';
	wp_nonce_field( 'txpv_queue_release' );
	submit_button( 'Release held items', 'secondary', 'txpv_queue_release', false );
	echo '</form><form method="post" action="#txpv-nominations" style="display:inline-block" onsubmit="return confirm(\'Delete the delivered history? Repeat nominations will then be checked only by the spreadsheet.\')">';
	wp_nonce_field( 'txpv_queue_purge' );
	submit_button( 'Delete delivered history', 'delete', 'txpv_queue_purge', false );
	echo '</form>';

	echo '<h3>Connection diagnostics (direct push)</h3><p>Not used for delivery: this server gets a Google sign-in page instead of the web app. Check connection sends a GET to the web app and writes nothing. Send test nomination needs Test or Live mode and tries to write one row ("WordPress connection test", an @example.com address) directly.</p>';
	echo '<form method="post" action="#txpv-nominations" style="display:inline-block;margin-right:8px">';
	wp_nonce_field( 'txpv_nominations_check' );
	submit_button( 'Check connection', 'secondary', 'txpv_nominations_check', false );
	echo '</form><form method="post" action="#txpv-nominations" style="display:inline-block">';
	wp_nonce_field( 'txpv_nominations_test' );
	submit_button( 'Send test nomination', 'secondary', 'txpv_nominations_test', false );
	echo '</form>';
}

/**
 * The nominations route's answers per day (UTC), newest first, the last 14 days with any: counts
 * only (txpv_nom_stat). 200 ok is a stored nomination; 409 a repeat in the same category; 400 a
 * rejected request (invalid data, or a bot check); 403 a page opened at another address (www.,
 * http://); 429 the rate limit; 503 closed or the queue full; 500 a storage error.
 */
function txpv_nom_stats_table() {
	$stats = get_option( 'txpv_nom_stats', array() );
	echo '<h3>Answers per day</h3>';
	if ( ! is_array( $stats ) || ! $stats ) {
		echo '<p>None yet (counted from plugin 2.2.11 on).</p>';
		return;
	}
	krsort( $stats );
	$stats = array_slice( $stats, 0, 14, true );
	$kinds = array();
	foreach ( $stats as $day ) {
		$kinds = array_merge( $kinds, array_keys( (array) $day ) );
	}
	$kinds = array_values( array_unique( $kinds ) );
	sort( $kinds );
	echo '<p class="description">Counts only: no addresses, emails, names or form contents are kept. 200 ok: stored; 409: repeat in the same category; 400: rejected (invalid data or a bot check); 403: sent from another address of the site (www. or http://); 429: rate limit; 503: closed or queue full; 500: storage error. Days in UTC.</p>';
	echo '<table class="widefat striped" style="max-width:1100px"><thead><tr><th>Day</th>';
	foreach ( $kinds as $kind ) {
		echo '<th>' . esc_html( $kind ) . '</th>';
	}
	echo '</tr></thead><tbody>';
	foreach ( $stats as $day => $counts ) {
		echo '<tr><td>' . esc_html( $day ) . '</td>';
		foreach ( $kinds as $kind ) {
			echo '<td>' . esc_html( (string) ( isset( $counts[ $kind ] ) ? (int) $counts[ $kind ] : 0 ) ) . '</td>';
		}
		echo '</tr>';
	}
	echo '</tbody></table>';
}

// Delete: removes the nomination settings only. Deactivation is unchanged and keeps them.
register_uninstall_hook( __FILE__, 'txpv_nominations_uninstall' );

function txpv_nominations_uninstall() {
	global $wpdb;
	foreach ( array_merge( TXPV_NOMINATION_OPTIONS, TXPV_CITY_OPTIONS ) as $option ) {
		delete_option( $option );
	}
	// the queue, with any nominations not yet collected
	$wpdb->query( 'DROP TABLE IF EXISTS ' . txpv_queue_table() ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange
	delete_option( 'txpv_queue_db' );
	delete_option( 'txpv_queue_last_pull' );
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( 'txpv_qn_' ) . '%' ) );
	txpv_awards_uninstall();
}

// ── TravelX Awards: the vote ledger (2.3.0, Stage 1) ─────────────────

/*
 * Nominations and votes are one process. Every nomination the public route accepts is also one
 * vote: a row in the ledger (table txpv_award_ballots), one per category and normalised email,
 * whether it came from the homepage form (a typed name) or, later, from the Awards page (an
 * approved nominee's ID). The queue and the spreadsheet stay as they are: every vote is still
 * a queue item that the Apps Script writes to the "Nominations" tab.
 *
 *   txpv_award_ballots   the votes. dup_key is the queue's keyed hash of category and normalised
 *                        email (never the email itself) and is UNIQUE: the database, not a check
 *                        before the write, decides which of two simultaneous votes wins. A vote
 *                        and its queue item are written in one transaction.
 *   txpv_award_nominees  nominees with stable IDs, official names, logo and status; only
 *                        approved ones are public. A merged nominee points to the one it joined.
 *   txpv_award_aliases   typed names (normalised) that mean a nominee, per category.
 *
 * Counted votes: state 'counted' with a nominee that is approved. 'void' (a submission the
 * organisers marked rejected or duplicate in the sheet) is kept but not counted, and still blocks
 * a repeat. A submission the Apps Script refuses as invalid, or one deleted unsent from the queue
 * after 30 days while the Awards are off, loses its vote, so the person may send again (as
 * before 2.3.0). sync says where the vote's sheet row stands: queued, in-sheet, sheet-dup (the
 * sheet answered "duplicate": a retry of the same item or a different earlier row; Stage 2 tells
 * them apart).
 *
 * Off by default (txpv_awards_mode): the ledger records the votes of the homepage form from the
 * first admin page load after the update, but nothing about the Awards is public, a nominee ID is
 * refused and the closing time is ignored. The history from before the ledger is imported from
 * the spreadsheet by the Apps Script (POST /queue/import, signed like claim and ack), without
 * emails: the script sends the same keyed hash, computed with the shared secret.
 */
const TXPV_AWARDS_DB      = '3'; // 2: the isolated test tables and the diagnostics scratch table; 3 (2.3.1): recorded only with the queue table on InnoDB
const TXPV_AWARDS_MODES   = array( 'off', 'test', 'live' );
const TXPV_AWARDS_OPTIONS = array( 'txpv_awards_mode', 'txpv_awards_close', 'txpv_awards_test_key', 'txpv_awards_db', 'txpv_awards_key_id', 'txpv_awards_import', 'txpv_awards_reconcile', 'txpv_awards_live', 'txpv_awards_suspended', 'txpv_awards_verified', 'txpv_awards_version', 'txpv_awards_diag', 'txpv_awards_probe', 'txpv_awards_published', 'txpv_awards_preview', 'txpv_awards_install', 'txpv_awards_backup_last', 'txpv_queue_migration_failed' );
const TXPV_AWARDS_IMPORT  = 100; // items per import request (the request itself is at most 16 KB)
const TXPV_AWARDS_CACHE   = 30;  // seconds the public totals are reused

function txpv_awards_table( $name ) {
	global $wpdb;
	return $wpdb->prefix . 'txpv_award_' . $name;
}

/** The mode as set: off, test or live; TXPV_AWARDS_MODE in wp-config.php wins over the setting. Off unless set. */
function txpv_awards_configured_mode() {
	$mode = defined( 'TXPV_AWARDS_MODE' ) ? (string) TXPV_AWARDS_MODE : (string) get_option( 'txpv_awards_mode', 'off' );
	return in_array( $mode, TXPV_AWARDS_MODES, true ) ? $mode : 'off';
}

/**
 * The mode in effect. Live counts only with the activation record that "Go Live" writes after every
 * mandatory check passed (txpv_awards_go_live); Live from the setting or from TXPV_AWARDS_MODE without
 * it acts as Off, so a constant cannot skip the checks.
 */
function txpv_awards_mode() {
	$mode = txpv_awards_configured_mode();
	return 'live' === $mode && ! txpv_awards_activated() ? 'off' : $mode;
}

function txpv_awards_activated() {
	$record = get_option( 'txpv_awards_live', array() );
	return is_array( $record ) && ! empty( $record['at'] );
}

/** The closing time (UTC timestamp, 0 = none) has passed. */
function txpv_awards_closed() {
	$close = (int) get_option( 'txpv_awards_close', 0 );
	return $close > 0 && time() >= $close;
}

function txpv_awards_ready() {
	return TXPV_AWARDS_DB === get_option( 'txpv_awards_db' );
}

/** Creates or updates the three tables; recorded only if they all exist. Additive: never drops or changes a column. */
function txpv_awards_install() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$charset = $wpdb->get_charset_collate();
	$b       = txpv_awards_table( 'ballots' );
	$n       = txpv_awards_table( 'nominees' );
	$a       = txpv_awards_table( 'aliases' );
	dbDelta( "CREATE TABLE $b (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  dup_key char(64) NOT NULL,
  category varchar(32) NOT NULL,
  nominee_text varchar(150) NOT NULL,
  name_key char(64) NOT NULL,
  nominee_id bigint(20) unsigned NULL,
  lang char(2) NOT NULL,
  source varchar(10) NOT NULL,
  state varchar(10) NOT NULL DEFAULT 'counted',
  sync varchar(12) NOT NULL DEFAULT 'queued',
  queue_uid char(32) NULL,
  sheet_key char(64) NULL,
  note varchar(20) NULL,
  checked_run char(16) NULL,
  checked_row int(10) unsigned NULL,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY dup_key (dup_key),
  KEY nominee_state (nominee_id,state),
  KEY category_name (category,name_key),
  KEY queue_uid (queue_uid)
) $charset;" );
	dbDelta( "CREATE TABLE $n (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  category varchar(32) NOT NULL,
  name_en varchar(150) NOT NULL,
  name_bg varchar(150) NOT NULL,
  status varchar(10) NOT NULL DEFAULT 'pending',
  merged_into bigint(20) unsigned NULL,
  logo_id bigint(20) unsigned NULL,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY category_status (category,status)
) $charset;" );
	dbDelta( "CREATE TABLE $a (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  category varchar(32) NOT NULL,
  name_key char(64) NOT NULL,
  name_text varchar(150) NOT NULL,
  nominee_id bigint(20) unsigned NOT NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY category_name (category,name_key),
  KEY nominee_id (nominee_id)
) $charset;" );
	$tn = txpv_awards_table( 'test_nominees' );
	$tb = txpv_awards_table( 'test_ballots' );
	$dg = txpv_awards_table( 'diag' );
	dbDelta( "CREATE TABLE $tn (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  category varchar(32) NOT NULL,
  name_en varchar(150) NOT NULL,
  name_bg varchar(150) NOT NULL,
  status varchar(10) NOT NULL DEFAULT 'approved',
  logo_id bigint(20) unsigned NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY category_status (category,status)
) $charset;" );
	dbDelta( "CREATE TABLE $tb (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  dup_key char(64) NOT NULL,
  category varchar(32) NOT NULL,
  nominee_text varchar(150) NOT NULL,
  nominee_id bigint(20) unsigned NULL,
  lang char(2) NOT NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY dup_key (dup_key),
  KEY nominee_id (nominee_id)
) $charset;" );
	dbDelta( "CREATE TABLE $dg (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  k char(32) NOT NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY k (k)
) $charset;" );
	// new and still empty tables created as MyISAM (a host's default) become InnoDB, once; a table
	// that already holds rows is never altered
	foreach ( array_keys( txpv_awards_schema() ) as $name ) {
		$table  = txpv_awards_table( $name );
		$engine = txpv_awards_engine( $table );
		if ( null !== $engine && 'innodb' !== strtolower( $engine ) && 0 === (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table" ) ) {
			$wpdb->query( "ALTER TABLE $table ENGINE=InnoDB" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange
		}
	}
	// recorded only if every table, column, unique index and engine is right, the queue table's
	// engine included (2.3.1: a vote and its queue item are written in one transaction, which an
	// Aria or MyISAM queue cannot take part in); otherwise the ledger stays unused and nominations
	// are stored exactly as in 2.2.23
	$problems = txpv_awards_ledger_problems();
	if ( ! $problems && txpv_awards_suspended() ) {
		// a suspension from before (2.3.0 on a non-InnoDB queue, say): the ledger is used again only
		// if every critical check passes now; until then nominations are stored as in 2.2.23
		$failed = txpv_awards_critical_failures( true );
		if ( $failed ) {
			$problems = array( 'a critical check failed (' . implode( ', ', $failed ) . '): the vote tables stay unused' );
		} else {
			delete_option( 'txpv_awards_suspended' );
			delete_transient( 'txpv_awards_write_errors' );
		}
	}
	update_option( 'txpv_awards_install', array( 'at' => time(), 'problems' => $problems ), false );
	if ( ! $problems ) {
		update_option( 'txpv_awards_db', TXPV_AWARDS_DB, false );
		txpv_awards_bump();
	}
}

add_action( 'admin_init', function () {
	// as the queue: if creating the tables fails, retry every 10 minutes, not on every request
	if ( TXPV_AWARDS_DB !== get_option( 'txpv_awards_db' ) && ! get_transient( 'txpv_awards_install_tried' ) ) {
		set_transient( 'txpv_awards_install_tried', 1, 600 );
		txpv_awards_install();
	}
} );

/**
 * A short fingerprint of the key the duplicate hashes are made with. Saved with the first vote; if
 * the secret behind it changes (wp-config.php can change it without the admin page's check), new
 * hashes would no longer match the stored ones and everyone could vote again, so the ledger
 * refuses votes ("unavailable") until the secret is back.
 */
function txpv_awards_key_id( $config ) {
	return substr( hash_hmac( 'sha256', 'txpv-ledger-key-id', txpv_queue_key( $config, 'dup' ) ), 0, 16 );
}

function txpv_awards_key_ok( $config ) {
	$saved = (string) get_option( 'txpv_awards_key_id', '' );
	return '' === $saved || hash_equals( $saved, txpv_awards_key_id( $config ) );
}

function txpv_awards_key_save( $config ) {
	if ( '' === (string) get_option( 'txpv_awards_key_id', '' ) ) {
		update_option( 'txpv_awards_key_id', txpv_awards_key_id( $config ), false );
	}
}

/**
 * A typed name as compared with the aliases: lower-case, punctuation, quotes and symbols as
 * spaces, single spaces; hashed with the category (an index-friendly fixed length).
 */
function txpv_awards_name_key( $category, $name ) {
	$text = function_exists( 'mb_strtolower' ) ? mb_strtolower( (string) $name, 'UTF-8' ) : strtolower( (string) $name );
	$text = preg_replace( '/[\p{P}\p{S}]+/u', ' ', $text );
	$text = null === $text ? '' : trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
	return hash( 'sha256', $category . '|' . $text );
}

/** The nominee with this ID, after following merges (at most 5 steps); null if there is none. */
function txpv_awards_nominee( $id ) {
	global $wpdb;
	if ( ! txpv_awards_ready() || $id <= 0 ) {
		return null;
	}
	$table = txpv_awards_table( 'nominees' );
	for ( $i = 0; $i < 5; $i++ ) {
		$row = $wpdb->get_results( $wpdb->prepare( "SELECT id, category, name_en, name_bg, status, merged_into, logo_id FROM $table WHERE id = %d", $id ), ARRAY_A );
		$row = $row ? $row[0] : null;
		if ( ! $row || 'merged' !== $row['status'] || ! $row['merged_into'] ) {
			return $row;
		}
		$id = (int) $row['merged_into'];
	}
	return null;
}

/** The nominee a typed name means in this category (through the aliases), or 0. */
function txpv_awards_alias( $category, $name_key ) {
	global $wpdb;
	$id  = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT nominee_id FROM ' . txpv_awards_table( 'aliases' ) . ' WHERE category = %s AND name_key = %s', $category, $name_key ) );
	$row = $id ? txpv_awards_nominee( $id ) : null;
	return $row && 'merged' !== $row['status'] ? (int) $row['id'] : 0;
}

/** Counted votes of one nominee. */
function txpv_awards_votes( $nominee_id ) {
	global $wpdb;
	return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . txpv_awards_table( 'ballots' ) . " WHERE nominee_id = %d AND state = 'counted'", $nominee_id ) );
}

/** All votes in the ledger, any state (0 before the tables exist). */
function txpv_awards_ballot_count() {
	global $wpdb;
	return txpv_awards_ready() ? (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . txpv_awards_table( 'ballots' ) ) : 0;
}

/** A query that must succeed: false (wpdb's failure) becomes an exception, so one catch handles both. */
function txpv_awards_q( $sql ) {
	global $wpdb;
	$result = $wpdb->query( $sql );
	if ( false === $result ) {
		throw new RuntimeException( 'query failed' );
	}
	return $result;
}

/** Ends a transaction that failed, and never throws itself. */
function txpv_awards_rollback() {
	global $wpdb;
	try {
		$wpdb->query( 'ROLLBACK' );
	} catch ( Throwable $e ) {
		unset( $e ); // nothing was open
	}
}

/**
 * The one way a nomination or a vote is accepted, for both the homepage form and the Awards page.
 * Returns ok, duplicate, unavailable or error.
 *
 *   1. a quick answer for a known repeat: a vote in the ledger, or a queue item from before the
 *      ledger (or from an older plugin after a rollback) with the same key
 *   2. in one transaction: the vote (INSERT IGNORE on the unique key: of two simultaneous
 *      requests exactly one inserts) and its sealed queue item; if the queue item cannot be
 *      written, the vote is rolled back, so a vote never exists without its queue item. Where
 *      the tables do not support transactions (MyISAM), the vote is deleted by hand instead.
 *
 * Without the ledger tables (not created yet) a nomination is stored as before 2.3.0; a vote
 * for a nominee needs the ledger and answers "unavailable".
 */
function txpv_ballot_submit( $config, $category, $nominee, $email, $lang, $nominee_id = 0, $source = 'form' ) {
	global $wpdb;
	if ( ! txpv_awards_ready() ) {
		return $nominee_id ? 'unavailable' : txpv_queue_add( $config, $category, $nominee, $email, $lang, false );
	}
	if ( txpv_awards_suspended() ) {
		return 'unavailable'; // a critical failure: no new vote until the diagnostics pass again
	}
	if ( ! txpv_awards_key_ok( $config ) ) {
		txpv_awards_suspend( 'key' );
		return 'unavailable';
	}
	$ballots = txpv_awards_table( 'ballots' );
	$queue   = txpv_queue_table();
	$dup     = txpv_queue_dup_key( $config, $category, $email );
	try {
		if ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $ballots WHERE dup_key = %s LIMIT 1", $dup ) )
			|| $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $queue WHERE dup_key = %s AND status IN ('pending','held','delivered','stuck') LIMIT 1", $dup ) ) ) {
			return 'duplicate';
		}
		if ( (int) $wpdb->get_var( "SELECT COUNT(*) FROM $queue WHERE status IN ('pending','held')" ) >= TXPV_QUEUE_MAX ) {
			return 'unavailable';
		}
		$sealed = txpv_queue_seal( $config, $nominee, $email );
	} catch ( Throwable $e ) {
		txpv_awards_write_failed();
		return 'error';
	}
	$uid      = bin2hex( random_bytes( 16 ) );
	$now      = gmdate( 'Y-m-d H:i:s' );
	$name_key = txpv_awards_name_key( $category, $nominee );
	$target   = $nominee_id ? (int) $nominee_id : txpv_awards_alias( $category, $name_key );
	$target   = $target ? (string) (int) $target : 'NULL';
	$inserted = false;
	try {
		txpv_awards_q( 'START TRANSACTION' );
		$won = txpv_awards_q( $wpdb->prepare(
			"INSERT IGNORE INTO $ballots (dup_key, category, nominee_text, name_key, nominee_id, lang, source, state, sync, queue_uid, created_at, updated_at) VALUES (%s, %s, %s, %s, $target, %s, %s, 'counted', 'queued', %s, %s, %s)",
			$dup, $category, $nominee, $name_key, $lang, $source, $uid, $now, $now
		) );
		if ( 1 !== (int) $won ) {
			txpv_awards_rollback();
			return 'duplicate'; // the other request of a simultaneous pair won
		}
		$inserted = true;
		if ( ! txpv_queue_insert( $uid, $category, $lang, $sealed, $dup, false, $now ) ) {
			throw new RuntimeException( 'queue insert failed' );
		}
		txpv_awards_q( 'COMMIT' );
	} catch ( Throwable $e ) {
		txpv_awards_rollback();
		if ( $inserted ) {
			// MyISAM ignores the rollback: remove this request's own vote and queue item by hand
			try {
				$wpdb->query( $wpdb->prepare( "DELETE FROM $ballots WHERE dup_key = %s AND queue_uid = %s", $dup, $uid ) );
				$wpdb->query( $wpdb->prepare( "DELETE FROM $queue WHERE uid = %s", $uid ) );
			} catch ( Throwable $e2 ) {
				unset( $e2 );
			}
		}
		txpv_awards_write_failed();
		return 'error';
	}
	// read back after the commit: exactly one vote for the key, and it is this one with its queue item.
	// Anything else means the database did not keep what it confirmed, or the unique index is not
	// enforced: new votes stop at once (txpv_awards_suspend), the ones stored stay.
	$same = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $ballots WHERE dup_key = %s", $dup ) );
	$mine = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $ballots WHERE dup_key = %s AND queue_uid = %s", $dup, $uid ) );
	$item = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $queue WHERE uid = %s", $uid ) );
	if ( $same > 1 ) {
		txpv_awards_suspend( 'uniqueness' );
	} elseif ( 1 !== $mine || 1 !== $item ) {
		txpv_awards_suspend( 'persistence' );
	}
	if ( 1 !== $mine || 1 !== $item ) {
		return 'error';
	}
	txpv_awards_key_save( $config );
	return 'ok';
}

/**
 * Claim: a nomination queued without a vote (before the ledger existed, or by an older plugin
 * after a rollback) gets one from its readable name. INSERT IGNORE: a vote that exists for that key
 * (its own, or an imported one) stays as it is.
 */
function txpv_awards_adopt( $config, $row, $open ) {
	global $wpdb;
	if ( ! txpv_awards_ready() || ! txpv_awards_key_ok( $config ) || ! empty( $row['is_test'] ) || ! in_array( $row['category'], TXPV_NOMINATION_CATEGORIES, true ) ) {
		return;
	}
	$name = txpv_nom_clean_text( $open['n'] );
	if ( null === $name || '' === $name ) {
		return;
	}
	$key    = txpv_awards_name_key( $row['category'], $name );
	$target = txpv_awards_alias( $row['category'], $key );
	$now    = gmdate( 'Y-m-d H:i:s' );
	try {
		$wpdb->query( $wpdb->prepare(
			'INSERT IGNORE INTO ' . txpv_awards_table( 'ballots' ) . ' (dup_key, category, nominee_text, name_key, nominee_id, lang, source, state, sync, queue_uid, created_at, updated_at) VALUES (%s, %s, %s, %s, ' . ( $target ? (string) (int) $target : 'NULL' ) . ", %s, 'queue', 'counted', 'queued', %s, %s, %s)",
			$row['dup_key'], $row['category'], $name, $key, $row['lang'], $row['uid'], $row['created_at'], $now
		) );
		txpv_awards_key_save( $config );
	} catch ( Throwable $e ) {
		unset( $e ); // the claim goes on; the import recovers the vote from the sheet later
	}
}

/**
 * Ack: where the vote's sheet row stands. written: in the sheet. duplicate: the sheet already had
 * a row for this person and category (this item's own, from a retry, or an earlier one; counting
 * is unchanged until Stage 2 can tell). invalid: refused by the Apps Script: the vote is removed,
 * so the person may send again, as before 2.3.0. Imported votes keep what the import set.
 */
function txpv_awards_synced( $uid, $result ) {
	global $wpdb;
	if ( ! txpv_awards_ready() ) {
		return;
	}
	$table = txpv_awards_table( 'ballots' );
	$now   = gmdate( 'Y-m-d H:i:s' );
	if ( 'invalid' === $result ) {
		// as in the queue, a submission the Apps Script refused does not block a new one from the
		// same person: it never reached the sheet and never counted, so its vote is removed
		if ( $wpdb->query( $wpdb->prepare( "DELETE FROM $table WHERE queue_uid = %s AND source <> 'import'", $uid ) ) ) {
			txpv_awards_bump();
		}
		return;
	}
	$wpdb->query( $wpdb->prepare( "UPDATE $table SET sync = %s, updated_at = %s WHERE queue_uid = %s AND source <> 'import'", 'written' === $result ? 'in-sheet' : 'sheet-dup', $now, $uid ) );
}

/**
 * Cleanup (txpv_queue_cleanup): the SQL to add to its DELETE. Awards on: queue items behind counted
 * votes are kept. Awards off: as before 2.3.0, and the votes of those items (never sent, never
 * counted in the sheet) are removed with them, so the person may send again as before. Never a
 * placeholder in the returned text (it goes into a prepared statement).
 */
function txpv_awards_cleanup_guard( $cutoff ) {
	global $wpdb;
	if ( ! txpv_awards_ready() ) {
		return '';
	}
	$ballots = txpv_awards_table( 'ballots' );
	$queue   = txpv_queue_table();
	if ( 'off' !== txpv_awards_mode() ) {
		return " AND uid NOT IN (SELECT queue_uid FROM $ballots WHERE queue_uid IS NOT NULL AND state = 'counted' AND source <> 'import')";
	}
	$wpdb->query( $wpdb->prepare(
		"DELETE FROM $ballots WHERE source <> 'import' AND queue_uid IN (SELECT uid FROM $queue WHERE status IN ('pending','held','stuck') AND created_at < %s)",
		$cutoff
	) );
	return '';
}

// ── History import (prepared; run only when approved, by the Apps Script) ──

/*
 * POST /wp-json/txpv/v1/queue/import, signed like claim and ack. data { items: [ { key, sheetKey,
 * category, nominee, submittedAt, status, lang } ] }, at most 100 items. key is the plugin's own
 * duplicate hash of the row's category and email, computed by the script with the shared secret
 * (the email never travels); sheetKey is the row's "Duplicate key" column. Each item answers one
 * of: inserted, exists, updated, linked, superseded, conflict, invalid, error. Safe to repeat and
 * to interrupt: a vote is one row per key, so a second run (or live votes in between) never adds
 * a second one.
 *
 *   no vote for the key         inserted (counted, or void for a row marked rejected/duplicate),
 *                               plus a delivered queue row with the key and no data, so that an
 *                               older plugin after a rollback still refuses a repeat
 *   an imported vote            exists, or updated when the sheet's status changed
 *   a live vote, same time      linked: it is that vote's own sheet row
 *   a live vote, sheet earlier  superseded: the sheet's first row is the vote (the sheet refused
 *                               the live one as a duplicate); name and time become the sheet's
 *   a live vote, sheet later    conflict: left as it is, for the administrator (Stage 3)
 */
function txpv_queue_import( WP_REST_Request $request ) {
	list( $ctx, $error ) = txpv_queue_request( $request, 'import' );
	if ( $error ) {
		return $error;
	}
	if ( ! txpv_awards_ready() || ! txpv_awards_key_ok( $ctx['config'] ) ) {
		return txpv_queue_reply( $ctx, 'import', array( 'ok' => false, 'code' => 'unavailable' ) );
	}
	if ( ! txpv_nom_key_id_ok( $ctx['config'], $ctx['data'] ) ) {
		// 2.3.2: after the secret was replaced, only an Apps Script with WP_DUP_KEY may import
		return txpv_queue_reply( $ctx, 'import', array( 'ok' => false, 'code' => 'key' ) );
	}
	$items = isset( $ctx['data']['items'] ) && is_array( $ctx['data']['items'] ) ? $ctx['data']['items'] : null;
	if ( null === $items || count( $items ) > TXPV_AWARDS_IMPORT ) {
		return txpv_queue_reply( $ctx, 'import', array( 'ok' => false, 'code' => 'invalid' ) );
	}
	// dryRun: the answer a run would give, and nothing written (the preview before an import)
	$dry     = isset( $ctx['data']['dryRun'] ) && true === $ctx['data']['dryRun'];
	$run     = isset( $ctx['data']['run'] ) && is_string( $ctx['data']['run'] ) && preg_match( '/^[0-9a-f]{16}$/', $ctx['data']['run'] ) ? $ctx['data']['run'] : '';
	$results = array();
	$matched = array();
	$counts  = array();
	foreach ( array_values( $items ) as $item ) {
		list( $r, $m ) = txpv_awards_import_one( $item, $run, $dry );
		$results[]     = $r;
		$matched[]     = $m;
		$counts[ $r ]  = ( isset( $counts[ $r ] ) ? $counts[ $r ] : 0 ) + 1;
	}
	if ( ! $dry ) {
		txpv_awards_key_save( $ctx['config'] );
		$log         = get_option( 'txpv_awards_import', array() );
		$log         = is_array( $log ) ? $log : array();
		$log['last'] = time();
		foreach ( $counts as $r => $n ) {
			$log[ $r ] = ( isset( $log[ $r ] ) ? (int) $log[ $r ] : 0 ) + $n;
		}
		update_option( 'txpv_awards_import', $log, false );
		txpv_awards_bump();
	} else {
		txpv_awards_preview_count( $run, $results, $matched );
	}
	return txpv_queue_reply( $ctx, 'import', array( 'ok' => true, 'results' => $results, 'matched' => $matched ) );
}

/** The sheet's status as a ledger state: rejected and duplicate rows are kept but not counted. */
function txpv_awards_state_for( $status ) {
	return in_array( strtolower( trim( (string) $status ) ), array( 'rejected', 'duplicate' ), true ) ? 'void' : 'counted';
}

/** One update of a vote: column => value (null = NULL; nominee_id as a number). */
function txpv_awards_set( $id, $set ) {
	global $wpdb;
	$parts = array();
	foreach ( $set as $col => $value ) {
		if ( null === $value ) {
			$parts[] = "$col = NULL";
		} elseif ( 'nominee_id' === $col ) {
			$parts[] = 'nominee_id = ' . (int) $value;
		} else {
			$parts[] = $wpdb->prepare( "$col = %s", $value );
		}
	}
	$parts[] = $wpdb->prepare( 'updated_at = %s', gmdate( 'Y-m-d H:i:s' ) );
	txpv_awards_q( 'UPDATE ' . txpv_awards_table( 'ballots' ) . ' SET ' . implode( ', ', $parts ) . ' WHERE id = ' . (int) $id );
}

/**
 * What a sheet row means for the vote that already has its key: array( result, changes ).
 *   repeat      this pass saw the key already (a second sheet row with it, copied by hand)
 *   exists      an imported vote, or one linked before; updated when the sheet's Status changed
 *   linked      a live vote's own sheet row (the same queue ID, or the same time)
 *   superseded  a live vote, but the sheet's row for that person is earlier: that row is the vote
 *   conflict    a live vote, the sheet's row later: left for the administrator
 * An administrator's decision (note 'admin') keeps its state.
 */
function txpv_awards_import_decide( $old, $f ) {
	// a pass sent again after an error answers as before; another row of the same pass with this
	// key is a row copied by hand
	if ( '' !== $f['run'] && $old['checked_run'] === $f['run'] && (int) $old['checked_row'] !== $f['row'] ) {
		return array( 'repeat', array() );
	}
	$state = 'admin' === $old['note'] ? $old['state'] : $f['state'];
	$set   = array();
	if ( 'import' === $old['source'] || $old['sheet_key'] === $f['sheet'] ) {
		$result = 'exists';
		if ( $state !== $old['state'] ) {
			$set['state'] = $state;
			$result       = 'updated';
		}
	} else {
		$sheet_time = strtotime( $f['created'] . ' UTC' );
		$live_time  = strtotime( $old['created_at'] . ' UTC' );
		if ( ( '' !== $f['queue'] && $old['queue_uid'] === $f['queue'] ) || $sheet_time === $live_time ) {
			$set    = array( 'sheet_key' => $f['sheet'], 'sync' => 'in-sheet', 'state' => $state );
			$result = 'linked';
		} elseif ( $sheet_time < $live_time ) {
			$set    = array( 'nominee_text' => $f['name'], 'name_key' => $f['name_key'], 'nominee_id' => $f['target'] ? $f['target'] : null, 'lang' => $f['lang'], 'source' => 'import', 'state' => $state, 'sync' => 'in-sheet', 'sheet_key' => $f['sheet'], 'note' => 'superseded', 'created_at' => $f['created'] );
			$result = 'superseded';
		} else {
			if ( 'conflict' !== $old['note'] && 'admin' !== $old['note'] ) {
				$set['note'] = 'conflict';
			}
			$result = 'conflict';
		}
	}
	if ( '' !== $f['run'] ) {
		$set['checked_run'] = $f['run'];
		$set['checked_row'] = (string) $f['row'];
	}
	return array( $result, $set );
}

/**
 * One sheet row: array( result, matched ). matched: the vote counts for a nominee (an approved one
 * or not yet), so the preview can report the names that still need one.
 */
function txpv_awards_import_one( $item, $run = '', $dry = false ) {
	global $wpdb;
	if ( ! is_array( $item ) ) {
		return array( 'invalid', false );
	}
	$str      = function ( $k ) use ( $item ) {
		return isset( $item[ $k ] ) && is_string( $item[ $k ] ) ? $item[ $k ] : '';
	};
	$key      = $str( 'key' );
	$sheet    = $str( 'sheetKey' );
	$category = $str( 'category' );
	$name     = txpv_nom_clean_text( $str( 'nominee' ) );
	$at       = $str( 'submittedAt' );
	if ( ! preg_match( '/^[0-9a-f]{64}$/', $key ) || ! preg_match( '/^[0-9a-f]{64}$/', $sheet ) || ! in_array( $category, TXPV_NOMINATION_CATEGORIES, true )
		|| null === $name || '' === $name || txpv_nom_js_length( $name ) > TXPV_NOMINATION_MAX
		|| ! preg_match( '/^(\d{4}-\d\d-\d\d)T(\d\d:\d\d:\d\d)(?:\.\d+)?Z$/', $at, $m ) ) {
		return array( 'invalid', false );
	}
	$queue_id = preg_match( '/^[0-9a-f]{32}$/', $str( 'queueId' ) ) ? $str( 'queueId' ) : '';
	$name_key = txpv_awards_name_key( $category, $name );
	// the nominee chosen on the Awards page (the sheet's "Nominee ID"), else the typed name's alias
	$target = 0;
	if ( isset( $item['nomineeId'] ) && is_int( $item['nomineeId'] ) && $item['nomineeId'] > 0 ) {
		$chosen = txpv_awards_nominee( $item['nomineeId'] );
		$target = $chosen && $chosen['category'] === $category && 'merged' !== $chosen['status'] ? (int) $chosen['id'] : 0;
	}
	$target  = $target ? $target : txpv_awards_alias( $category, $name_key );
	$f       = array(
		'run'      => $dry ? '' : (string) $run,
		'row'      => isset( $item['row'] ) && is_int( $item['row'] ) && $item['row'] > 0 ? $item['row'] : 0,
		'sheet'    => $sheet,
		'queue'    => $queue_id,
		'state'    => txpv_awards_state_for( $str( 'status' ) ),
		'created'  => $m[1] . ' ' . $m[2],
		'name'     => $name,
		'name_key' => $name_key,
		'target'   => $target,
		'lang'     => 'bg' === $str( 'lang' ) ? 'bg' : 'en',
	);
	$ballots = txpv_awards_table( 'ballots' );
	$queue   = txpv_queue_table();
	$find    = function () use ( $wpdb, $ballots, $key ) {
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT id, source, state, sheet_key, note, created_at, queue_uid, nominee_id, checked_run, checked_row FROM $ballots WHERE dup_key = %s", $key ), ARRAY_A );
		return $rows ? $rows[0] : null;
	};
	$matched = function ( $result, $old ) use ( $target ) {
		return in_array( $result, array( 'inserted', 'superseded' ), true ) || ! $old ? $target > 0 : null !== $old['nominee_id'];
	};
	if ( $dry ) {
		$old = $find();
		if ( ! $old ) {
			return array( 'inserted', $target > 0 );
		}
		$decided = txpv_awards_import_decide( $old, $f );
		return array( $decided[0], $matched( $decided[0], $old ) );
	}
	$now = gmdate( 'Y-m-d H:i:s' );
	try {
		txpv_awards_q( 'START TRANSACTION' );
		$won = txpv_awards_q( $wpdb->prepare(
			"INSERT IGNORE INTO $ballots (dup_key, category, nominee_text, name_key, nominee_id, lang, source, state, sync, sheet_key, checked_run, checked_row, created_at, updated_at) VALUES (%s, %s, %s, %s, " . ( $target ? (string) (int) $target : 'NULL' ) . ", %s, 'import', %s, 'in-sheet', %s, " . ( '' !== $f['run'] ? $wpdb->prepare( '%s', $f['run'] ) . ', ' . (int) $f['row'] : 'NULL, NULL' ) . ', %s, %s)',
			$key, $category, $name, $name_key, $f['lang'], $f['state'], $sheet, $f['created'], $now
		) );
		if ( 1 === (int) $won ) {
			// the marker an older plugin checks repeats against (after a rollback); no data in it
			if ( ! $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $queue WHERE dup_key = %s AND status IN ('pending','held','delivered','stuck') LIMIT 1", $key ) )
				&& ! txpv_queue_insert( bin2hex( random_bytes( 16 ) ), $category, $f['lang'], null, $key, false, $f['created'], 'delivered', 'imported' ) ) {
				throw new RuntimeException( 'marker insert failed' );
			}
			txpv_awards_q( 'COMMIT' );
			return array( 'inserted', $target > 0 );
		}
		$old = $find();
		if ( ! $old ) {
			throw new RuntimeException( 'vote vanished' );
		}
		list( $result, $set ) = txpv_awards_import_decide( $old, $f );
		if ( $set ) {
			txpv_awards_set( (int) $old['id'], $set );
		}
		txpv_awards_q( 'COMMIT' );
		return array( $result, $matched( $result, $old ) );
	} catch ( Throwable $e ) {
		txpv_awards_rollback();
		return array( 'error', false );
	}
}

/**
 * Claim (2.3.0): what the sheet's new columns need for a nomination item. nomineeId only for a vote
 * cast on the Awards page (a typed name's match can change; the administrator's choice there is
 * the ledger's); source form or awards.
 */
function txpv_awards_claim_fields( $uid ) {
	global $wpdb;
	if ( ! txpv_awards_ready() ) {
		return array();
	}
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT nominee_id, source FROM ' . txpv_awards_table( 'ballots' ) . ' WHERE queue_uid = %s', $uid ), ARRAY_A );
	if ( ! $rows ) {
		return array( 'source' => 'form' );
	}
	$awards = 'awards' === $rows[0]['source'];
	return array( 'source' => $awards ? 'awards' : 'form', 'nomineeId' => $awards && $rows[0]['nominee_id'] ? (int) $rows[0]['nominee_id'] : null );
}

// ── Reconciliation: the ledger against the sheet, after a full import pass ──

/*
 * POST /wp-json/txpv/v1/queue/reconcile, signed like claim and ack, sent by the Apps Script when a
 * full import pass (importAwardsHistory with AWARDS_IMPORT=run) has gone through every row of the
 * Nominations tab. data { run, cutoff, sheet: { category: { counted, void } }, skipped: { test,
 * invalid, mismatch } }. run: the pass's ID, put on every vote one of its rows reached; cutoff: when
 * the pass began (rows and votes from after it belong to the next pass).
 *
 * Compared, per category, for votes from before the cutoff: counted votes already in the sheet
 * against the sheet's counted rows, void votes against rejected/duplicate rows. Also: votes whose
 * sheet row the pass did not find (missing), duplicates the sheet reported and the pass did not
 * resolve (sheet-dup), and conflicts. Clean only if all of them agree. The report is kept for the
 * admin page; Live needs a clean one newer than the last import. The answer also has every
 * nominee's count, for the sheet's results tab.
 */
function txpv_queue_reconcile( WP_REST_Request $request ) {
	global $wpdb;
	list( $ctx, $error ) = txpv_queue_request( $request, 'reconcile' );
	if ( $error ) {
		return $error;
	}
	if ( ! txpv_awards_ready() || ! txpv_awards_key_ok( $ctx['config'] ) ) {
		return txpv_queue_reply( $ctx, 'reconcile', array( 'ok' => false, 'code' => 'unavailable' ) );
	}
	if ( ! txpv_nom_key_id_ok( $ctx['config'], $ctx['data'] ) ) {
		return txpv_queue_reply( $ctx, 'reconcile', array( 'ok' => false, 'code' => 'key' ) );
	}
	$d     = $ctx['data'];
	$run   = isset( $d['run'] ) && is_string( $d['run'] ) && preg_match( '/^[0-9a-f]{16}$/', $d['run'] ) ? $d['run'] : '';
	$ok_at = isset( $d['cutoff'] ) && is_string( $d['cutoff'] ) && preg_match( '/^(\d{4}-\d\d-\d\d)T(\d\d:\d\d:\d\d)(?:\.\d+)?Z$/', $d['cutoff'], $m );
	$sheet = isset( $d['sheet'] ) && is_array( $d['sheet'] ) ? $d['sheet'] : null;
	if ( '' === $run || ! $ok_at || null === $sheet ) {
		return txpv_queue_reply( $ctx, 'reconcile', array( 'ok' => false, 'code' => 'invalid' ) );
	}
	$cutoff  = $m[1] . ' ' . $m[2];
	$b       = txpv_awards_table( 'ballots' );
	$n       = txpv_awards_table( 'nominees' );
	$int     = function ( $a, $k ) {
		return is_array( $a ) && isset( $a[ $k ] ) && is_int( $a[ $k ] ) && $a[ $k ] >= 0 ? $a[ $k ] : 0;
	};
	$count   = function ( $where ) use ( $wpdb, $b ) {
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM $b WHERE $where" );
	};
	$ledger  = array();
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT category, state, sync, COUNT(*) AS c FROM $b WHERE created_at < %s GROUP BY category, state, sync", $cutoff ), ARRAY_A ) as $row ) {
		$ledger[ $row['category'] ][ $row['state'] . '/' . $row['sync'] ] = (int) $row['c'];
	}
	$sum     = function ( $cat, $state, $queued ) use ( $ledger ) {
		$t = 0;
		foreach ( isset( $ledger[ $cat ] ) ? $ledger[ $cat ] : array() as $k => $c ) {
			list( $st, $sy ) = explode( '/', $k );
			if ( $st === $state && ( 'queued' === $sy ) === $queued ) {
				$t += $c;
			}
		}
		return $t;
	};
	$clean   = true;
	$cats    = array();
	foreach ( TXPV_NOMINATION_CATEGORIES as $cat ) {
		$row          = array(
			'ledger'      => $sum( $cat, 'counted', false ),
			'sheet'       => $int( isset( $sheet[ $cat ] ) ? $sheet[ $cat ] : null, 'counted' ),
			'ledgerVoid'  => $sum( $cat, 'void', false ),
			'sheetVoid'   => $int( isset( $sheet[ $cat ] ) ? $sheet[ $cat ] : null, 'void' ),
			'waiting'     => $sum( $cat, 'counted', true ),
		);
		$row['match'] = $row['ledger'] === $row['sheet'] && $row['ledgerVoid'] === $row['sheetVoid'];
		$clean        = $clean && $row['match'];
		$cats[ $cat ] = $row;
	}
	$missing  = $count( $wpdb->prepare( "created_at < %s AND sync <> 'queued' AND ( checked_run IS NULL OR checked_run <> %s )", $cutoff, $run ) );
	$sheetdup = $count( "sync = 'sheet-dup'" );
	$conflict = $count( "note = 'conflict'" );
	$skipped  = isset( $d['skipped'] ) && is_array( $d['skipped'] ) ? $d['skipped'] : array();
	$report   = array(
		'at'         => time(),
		'run'        => $run,
		'cutoff'     => strtotime( $cutoff . ' UTC' ),
		'clean'      => $clean && 0 === $missing && 0 === $sheetdup && 0 === $conflict,
		'categories' => $cats,
		'missing'    => $missing,
		'sheetDup'   => $sheetdup,
		'conflicts'  => $conflict,
		'unmatched'  => $count( "state = 'counted' AND nominee_id IS NULL" ),
		'notPublic'  => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $b b JOIN $n n ON n.id = b.nominee_id WHERE b.state = 'counted' AND n.status <> 'approved'" ),
		'skipped'    => array( 'test' => $int( $skipped, 'test' ), 'invalid' => $int( $skipped, 'invalid' ), 'mismatch' => $int( $skipped, 'mismatch' ) ),
	);
	update_option( 'txpv_awards_reconcile', $report, false );
	delete_transient( 'txpv_awards_public' );
	if ( $report['clean'] && ! txpv_awards_suspended() ) {
		txpv_awards_keep_verified();
	}
	$results = array();
	foreach ( (array) $wpdb->get_results( "SELECT n.id, n.category, n.name_en, n.name_bg, n.status, COUNT(b.id) AS votes FROM $n n LEFT JOIN $b b ON b.nominee_id = n.id AND b.state = 'counted' WHERE n.status <> 'merged' GROUP BY n.id, n.category, n.name_en, n.name_bg, n.status ORDER BY n.category, votes DESC, n.name_en", ARRAY_A ) as $row ) {
		$results[] = array( 'id' => (int) $row['id'], 'category' => $row['category'], 'en' => $row['name_en'], 'bg' => $row['name_bg'], 'status' => $row['status'], 'votes' => (int) $row['votes'] );
	}
	return txpv_queue_reply( $ctx, 'reconcile', array( 'ok' => true, 'report' => $report, 'results' => $results ) );
}

/** Live needs a clean reconciliation that is newer than the last import request. */
function txpv_awards_reconciled() {
	$r = get_option( 'txpv_awards_reconcile', array() );
	if ( ! is_array( $r ) || empty( $r['clean'] ) || empty( $r['at'] ) ) {
		return false;
	}
	$log = get_option( 'txpv_awards_import', array() );
	return (int) $r['at'] >= ( is_array( $log ) && ! empty( $log['last'] ) ? (int) $log['last'] : 0 );
}

// ── Public data: approved nominees and their counts (only while the Awards are on) ──

add_action( 'rest_api_init', function () {
	if ( 'live' !== txpv_awards_mode() ) {
		return; // Off and Test: nothing public (the administrator's preview has its own routes)
	}
	register_rest_route( 'txpv/v1', '/awards', array(
		'methods'             => 'GET',
		'callback'            => 'txpv_awards_public',
		'permission_callback' => '__return_true',
	) );
} );

/**
 * GET /wp-json/txpv/v1/awards: { ok, open, closesAt, categories: { id: [ { id, name: { en, bg },
 * logo, votes } ] } }. Approved nominees only, every one of them (one vote too). Names, logo
 * addresses and counts only: no email, hash, time or typed text. Rebuilt at most every 30 s and
 * cacheable for 60 s; the vote's own answer carries the new count. In Test mode only with the test key.
 */
function txpv_awards_public( WP_REST_Request $request ) {
	unset( $request );
	if ( ! txpv_awards_ready() ) {
		return txpv_nomination_reply( 'unavailable', 503 );
	}
	// suspended: the last results that passed a check (a clean reconciliation, or the diagnostics),
	// never the counts written since the failure
	$suspended = txpv_awards_suspended();
	$verified  = $suspended ? get_option( 'txpv_awards_verified', array() ) : null;
	if ( $suspended ) {
		$data = is_array( $verified ) && isset( $verified['categories'] ) && is_array( $verified['categories'] ) ? $verified['categories'] : array_fill_keys( TXPV_NOMINATION_CATEGORIES, array() );
	} else {
		$data = get_transient( 'txpv_awards_public' );
		if ( ! is_array( $data ) ) {
			$data = txpv_awards_snapshot();
			set_transient( 'txpv_awards_public', $data, TXPV_AWARDS_CACHE );
		}
	}
	$close    = (int) get_option( 'txpv_awards_close', 0 );
	$response = new WP_REST_Response( array(
		'ok'            => true,
		'open'          => ! $suspended && 'live' === txpv_nom_config()['mode'] && ! txpv_awards_closed(),
		'suspended'     => (bool) $suspended,
		'closesAt'      => $close ? gmdate( 'Y-m-d\TH:i:s\Z', $close ) : null,
		'ledgerVersion' => (int) get_option( 'txpv_awards_version', 0 ),
		'categories'    => $data,
	), 200 );
	txpv_awards_cache_headers( $response, 'public, max-age=30' );
	return $response;
}

/** Per category, the approved nominees with their counted votes, alphabetically (English name). */
function txpv_awards_snapshot() {
	global $wpdb;
	$out  = array_fill_keys( TXPV_NOMINATION_CATEGORIES, array() );
	$n    = txpv_awards_table( 'nominees' );
	$b    = txpv_awards_table( 'ballots' );
	$rows = $wpdb->get_results( "SELECT n.id, n.category, n.name_en, n.name_bg, n.logo_id, COUNT(b.id) AS votes FROM $n n LEFT JOIN $b b ON b.nominee_id = n.id AND b.state = 'counted' WHERE n.status = 'approved' GROUP BY n.id, n.category, n.name_en, n.name_bg, n.logo_id ORDER BY n.name_en", ARRAY_A );
	foreach ( (array) $rows as $row ) {
		if ( ! isset( $out[ $row['category'] ] ) ) {
			continue;
		}
		$logo = $row['logo_id'] && function_exists( 'wp_get_attachment_image_url' ) ? wp_get_attachment_image_url( (int) $row['logo_id'], 'medium' ) : null;
		$out[ $row['category'] ][] = array(
			'id'    => (int) $row['id'],
			'name'  => array( 'en' => $row['name_en'], 'bg' => '' !== $row['name_bg'] ? $row['name_bg'] : $row['name_en'] ),
			'logo'  => $logo ? $logo : null,
			'votes' => (int) $row['votes'],
		);
	}
	return $out;
}

// ── Admin ────────────────────────────────────────────────────────────
//
// "TravelX Awards" in the admin menu (txpv_awards_admin_page): nominees by category, the typed names
// without a nominee, settings, and the sheet comparison. Every change needs manage_options and its
// own nonce. Nothing on that page deletes a vote: hiding, editing, aliases and merging only change
// which nominee a vote counts for, or whether that nominee is public.

const TXPV_AWARDS_LABELS = array(
	'award-culinary'     => 'Culinary Experience of the Year',
	'award-heritage'     => 'Cultural & Heritage Experience of the Year',
	'award-spa'          => 'Spa & Wellness Experience of the Year',
	'award-wine'         => 'Wine Tourism Experience of the Year',
	'award-alternative'  => 'Alternative Tourism Experience of the Year',
	'award-sports'       => 'Sports Tourism Initiative of the Year',
	'award-municipality' => 'Most Innovative Municipality in Tourism',
	'award-destination'  => 'Destination of the Year',
	'award-event'        => 'Event Impact Award',
);
const TXPV_AWARDS_STATUS = array(
	'pending'  => 'Waiting for approval',
	'approved' => 'Approved (public)',
	'hidden'   => 'Hidden',
);

/** Settings (mode and closing time), from the Awards page; also answers the Tools page's older form. */
function txpv_awards_handle_post() {
	if ( ! current_user_can( 'manage_options' ) || 'POST' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) ) {
		return array();
	}
	$notices = array();
	if ( isset( $_POST['txpv_awards_save'] ) && check_admin_referer( 'txpv_awards_save' ) ) {
		$mode  = (string) wp_unslash( isset( $_POST['txpv_awards_mode'] ) ? $_POST['txpv_awards_mode'] : 'off' );
		$close = trim( (string) wp_unslash( isset( $_POST['txpv_awards_close'] ) ? $_POST['txpv_awards_close'] : '' ) );
		if ( ! defined( 'TXPV_AWARDS_MODE' ) && $mode !== txpv_awards_configured_mode() ) {
			$mode = in_array( $mode, TXPV_AWARDS_MODES, true ) ? $mode : 'off';
			if ( 'off' !== $mode && ! txpv_awards_ready() ) {
				$notices[] = array( 'error', 'Awards: the ledger tables do not exist yet, so the mode stays Off. Open this page again; if it stays, see Diagnostics.' );
			} elseif ( 'live' === $mode ) {
				// Live only through "Go Live" on the Diagnostics tab, after every mandatory check passed
				$refused   = true;
				$notices[] = array( 'error', 'Awards: Live is switched on only with "Go Live" on the Diagnostics tab, after every mandatory check passed.' );
			} else {
				update_option( 'txpv_awards_mode', $mode, false );
				delete_option( 'txpv_awards_live' ); // leaving Live: going back needs the checks again
				txpv_awards_republish();
			}
		}
		if ( '' === $close ) {
			delete_option( 'txpv_awards_close' );
		} else {
			// entered in the site's time zone (Settings → General), stored as UTC
			$zone = function_exists( 'wp_timezone' ) ? wp_timezone() : new DateTimeZone( 'UTC' );
			$time = DateTime::createFromFormat( '!Y-m-d\TH:i', $close, $zone );
			if ( $time && $time->format( 'Y-m-d\TH:i' ) === $close ) {
				update_option( 'txpv_awards_close', $time->getTimestamp(), false );
			} else {
				$notices[] = array( 'error', 'Awards: the closing time was not saved; use the date and time picker (YYYY-MM-DDTHH:MM).' );
			}
		}
		txpv_awards_bump();
		$notices[] = array( 'info', empty( $refused ) ? 'Awards settings saved.' : 'The other Awards settings were saved.' );
	}
	return $notices;
}

/** Tools → TravelX Plovdiv: a short summary; everything else is on the Awards page. */
function txpv_awards_section() {
	echo '<hr><h2 id="txpv-awards">TravelX Awards (votes)</h2>';
	if ( ! txpv_awards_ready() ) {
		echo '<p>The ledger tables are not created yet (open this page again; if it stays, the database user may lack CREATE rights). Nominations are stored as before.</p>';
		return;
	}
	$mode = txpv_awards_mode();
	echo '<p>Mode: <strong>' . esc_html( strtoupper( $mode ) ) . '</strong>. Votes in the ledger: ' . (int) txpv_awards_ballot_count() . '. Nominees, settings and the spreadsheet check are on the <a href="' . esc_url( admin_url( 'admin.php?page=txpv-awards' ) ) . '">TravelX Awards</a> page.</p>';
}

add_action( 'admin_menu', function () {
	add_menu_page( 'TravelX Awards', 'TravelX Awards', 'manage_options', 'txpv-awards', 'txpv_awards_admin_page', 'dashicons-awards', 58 );
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( 'toplevel_page_txpv-awards' === $hook && function_exists( 'wp_enqueue_media' ) ) {
		wp_enqueue_media(); // the Media Library, for the logos
	}
} );

/** The nominee row (merged ones too), or null. */
function txpv_awards_nominee_row( $id ) {
	global $wpdb;
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . txpv_awards_table( 'nominees' ) . ' WHERE id = %d', (int) $id ), ARRAY_A );
	return $rows ? $rows[0] : null;
}

/** An official name or alias as entered: one clean line, at most 150 characters; null if not. */
function txpv_awards_clean_name( $value, $required = true ) {
	$name = txpv_nom_clean_text( (string) wp_unslash( $value ) );
	if ( null === $name || ( '' === $name && $required ) || txpv_nom_js_length( $name ) > TXPV_NOMINATION_MAX ) {
		return null;
	}
	return $name;
}

/**
 * Makes a typed name mean a nominee: the alias, and the counted votes with that name and no nominee
 * yet now count for it. Returns array( ok, votes moved, message ).
 */
function txpv_awards_add_alias( $nominee, $text, $name_key = null ) {
	global $wpdb;
	$a   = txpv_awards_table( 'aliases' );
	$key = null === $name_key ? txpv_awards_name_key( $nominee['category'], $text ) : $name_key;
	$has = $wpdb->get_results( $wpdb->prepare( "SELECT id, nominee_id FROM $a WHERE category = %s AND name_key = %s", $nominee['category'], $key ), ARRAY_A );
	if ( $has ) {
		if ( (int) $has[0]['nominee_id'] === (int) $nominee['id'] ) {
			return array( true, 0, '' );
		}
		$other = txpv_awards_nominee_row( (int) $has[0]['nominee_id'] );
		return array( false, 0, '"' . $text . '" already means ' . ( $other ? '"' . $other['name_en'] . '"' : 'another nominee' ) . '.' );
	}
	$wpdb->query( $wpdb->prepare( "INSERT INTO $a (category, name_key, name_text, nominee_id, created_at) VALUES (%s, %s, %s, %d, %s)", $nominee['category'], $key, $text, (int) $nominee['id'], gmdate( 'Y-m-d H:i:s' ) ) );
	$moved = (int) $wpdb->query( $wpdb->prepare( 'UPDATE ' . txpv_awards_table( 'ballots' ) . ' SET nominee_id = %d, updated_at = %s WHERE category = %s AND name_key = %s AND nominee_id IS NULL', (int) $nominee['id'], gmdate( 'Y-m-d H:i:s' ), $nominee['category'], $key ) );
	return array( true, $moved, '' );
}

/** The admin page's changes. Returns notices: array( array( type, text ) ). */
function txpv_awards_admin_actions() {
	global $wpdb;
	if ( 'POST' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) || ! isset( $_POST['txpv_awards_action'] ) ) {
		return array();
	}
	$action = (string) $_POST['txpv_awards_action'];
	if ( ! in_array( $action, array( 'save_nominee', 'set_status', 'add_alias', 'remove_alias', 'merge', 'create_from_name', 'assign_name', 'bulk_map' ), true ) ) {
		return array( array( 'error', 'Unknown action.' ) );
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		return array( array( 'error', 'You are not allowed to change the Awards.' ) );
	}
	check_admin_referer( 'txpv_awards_' . $action ); // stops here (WordPress's "link expired" page) without a valid nonce
	if ( ! txpv_awards_ready() ) {
		return array( array( 'error', 'The ledger tables are not created yet.' ) );
	}
	$post  = function ( $k ) {
		return isset( $_POST[ $k ] ) ? wp_unslash( $_POST[ $k ] ) : '';
	};
	$n     = txpv_awards_table( 'nominees' );
	$b     = txpv_awards_table( 'ballots' );
	$a     = txpv_awards_table( 'aliases' );
	$now   = gmdate( 'Y-m-d H:i:s' );
	$out   = array();
	$alive = function ( $id ) {
		$row = txpv_awards_nominee_row( $id );
		return $row && 'merged' !== $row['status'] ? $row : null;
	};
	txpv_awards_bump();

	if ( 'bulk_map' === $action ) {
		if ( '1' !== (string) $post( 'confirm' ) ) {
			return array( array( 'error', 'Nothing was changed: tick "I checked every row" first.' ) );
		}
		return array( txpv_awards_bulk_apply( isset( $_POST['rows'] ) && is_array( $_POST['rows'] ) ? wp_unslash( $_POST['rows'] ) : array() ) );
	}

	if ( 'save_nominee' === $action ) {
		$id     = (int) $post( 'nominee_id' );
		$en     = txpv_awards_clean_name( $post( 'name_en' ) );
		$bg     = txpv_awards_clean_name( $post( 'name_bg' ), false );
		$logo   = (int) $post( 'logo_id' );
		$status = (string) $post( 'status' );
		if ( null === $en || null === $bg ) {
			return array( array( 'error', 'Not saved: the English name is required, and each name may have at most 150 characters.' ) );
		}
		if ( $logo < 0 || ( $logo > 0 && function_exists( 'wp_attachment_is_image' ) && ! wp_attachment_is_image( $logo ) ) ) {
			return array( array( 'error', 'Not saved: the logo must be an image from the Media Library.' ) );
		}
		if ( ! isset( TXPV_AWARDS_STATUS[ $status ] ) ) {
			$status = 'pending';
		}
		if ( $id ) {
			$row = $alive( $id );
			if ( ! $row ) {
				return array( array( 'error', 'That nominee does not exist (or was merged).' ) );
			}
			$wpdb->query( $wpdb->prepare( "UPDATE $n SET name_en = %s, name_bg = %s, logo_id = " . ( $logo ? (int) $logo : 'NULL' ) . ', status = %s, updated_at = %s WHERE id = %d', $en, $bg, $status, $now, $id ) );
		} else {
			$category = (string) $post( 'category' );
			if ( ! in_array( $category, TXPV_NOMINATION_CATEGORIES, true ) ) {
				return array( array( 'error', 'Not saved: choose the category.' ) );
			}
			$wpdb->query( $wpdb->prepare( "INSERT INTO $n (category, name_en, name_bg, status, logo_id, created_at, updated_at) VALUES (%s, %s, %s, %s, " . ( $logo ? (int) $logo : 'NULL' ) . ', %s, %s)', $category, $en, $bg, $status, $now, $now ) );
			$id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(id) FROM $n WHERE category = %s AND name_en = %s", $category, $en ) );
		}
		$row   = txpv_awards_nominee_row( $id );
		$moved = 0;
		// the official names are always aliases: a typed name equal to one counts for this nominee
		foreach ( array_unique( array_filter( array( $en, $bg ) ) ) as $name ) {
			list( $ok, $m, $msg ) = txpv_awards_add_alias( $row, $name );
			$moved += $m;
			if ( ! $ok ) {
				$out[] = array( 'warning', 'Saved, but ' . $msg . ' Votes typed that way keep counting for that nominee; merge the two if they are the same.' );
			}
		}
		$out[] = array( 'success', 'Saved "' . $en . '".' . ( $moved ? ' ' . $moved . ' votes with that name now count for it.' : '' ) );
		return $out;
	}

	if ( 'set_status' === $action ) {
		$row    = $alive( (int) $post( 'nominee_id' ) );
		$status = (string) $post( 'status' );
		if ( ! $row || ! isset( TXPV_AWARDS_STATUS[ $status ] ) ) {
			return array( array( 'error', 'Nothing changed.' ) );
		}
		$wpdb->query( $wpdb->prepare( "UPDATE $n SET status = %s, updated_at = %s WHERE id = %d", $status, $now, (int) $row['id'] ) );
		return array( array( 'success', '"' . $row['name_en'] . '": ' . TXPV_AWARDS_STATUS[ $status ] . '. Its votes are kept.' ) );
	}

	if ( 'add_alias' === $action ) {
		$row  = $alive( (int) $post( 'nominee_id' ) );
		$text = txpv_awards_clean_name( $post( 'alias' ) );
		if ( ! $row || null === $text ) {
			return array( array( 'error', 'Not added: write the other spelling (at most 150 characters).' ) );
		}
		list( $ok, $moved, $msg ) = txpv_awards_add_alias( $row, $text );
		return array( $ok ? array( 'success', 'Added "' . $text . '" to "' . $row['name_en'] . '".' . ( $moved ? ' ' . $moved . ' votes now count for it.' : '' ) ) : array( 'error', 'Not added: ' . $msg ) );
	}

	if ( 'remove_alias' === $action ) {
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $a WHERE id = %d", (int) $post( 'alias_id' ) ), ARRAY_A );
		$al   = $rows ? $rows[0] : null;
		$row  = $al ? txpv_awards_nominee_row( (int) $al['nominee_id'] ) : null;
		if ( ! $al || ! $row ) {
			return array( array( 'error', 'Nothing changed.' ) );
		}
		foreach ( array( $row['name_en'], $row['name_bg'] ) as $official ) {
			if ( '' !== $official && txpv_awards_name_key( $row['category'], $official ) === $al['name_key'] ) {
				return array( array( 'error', 'That is the official name; change the name instead.' ) );
			}
		}
		$wpdb->query( $wpdb->prepare( "DELETE FROM $a WHERE id = %d", (int) $al['id'] ) );
		// the votes stay; typed that way, they go back to "Names without a nominee"
		$back = (int) $wpdb->query( $wpdb->prepare( "UPDATE $b SET nominee_id = NULL, updated_at = %s WHERE category = %s AND name_key = %s AND nominee_id = %d AND source <> 'awards'", $now, $al['category'], $al['name_key'], (int) $row['id'] ) );
		return array( array( 'success', 'Removed "' . $al['name_text'] . '".' . ( $back ? ' ' . $back . ' votes are back under "Names without a nominee".' : '' ) ) );
	}

	if ( 'merge' === $action ) {
		$from = $alive( (int) $post( 'nominee_id' ) );
		$into = $alive( (int) $post( 'into' ) );
		if ( ! $from || ! $into || (int) $from['id'] === (int) $into['id'] || $from['category'] !== $into['category'] ) {
			return array( array( 'error', 'Not merged: choose another nominee of the same category.' ) );
		}
		if ( '1' !== (string) $post( 'confirm' ) ) {
			return array( array( 'error', 'Not merged: tick the box to confirm.' ) );
		}
		try {
			txpv_awards_q( 'START TRANSACTION' );
			$moved = (int) txpv_awards_q( $wpdb->prepare( "UPDATE $b SET nominee_id = %d, updated_at = %s WHERE nominee_id = %d", (int) $into['id'], $now, (int) $from['id'] ) );
			txpv_awards_q( $wpdb->prepare( "UPDATE $a SET nominee_id = %d WHERE nominee_id = %d", (int) $into['id'], (int) $from['id'] ) );
			txpv_awards_q( $wpdb->prepare( "UPDATE $n SET status = 'merged', merged_into = %d, updated_at = %s WHERE id = %d", (int) $into['id'], $now, (int) $from['id'] ) );
			txpv_awards_q( 'COMMIT' );
		} catch ( Throwable $e ) {
			txpv_awards_rollback();
			return array( array( 'error', 'Not merged: the database refused the change. Nothing was changed.' ) );
		}
		return array( array( 'success', 'Merged "' . $from['name_en'] . '" into "' . $into['name_en'] . '": ' . $moved . ' votes moved; its spellings now mean "' . $into['name_en'] . '".' ) );
	}

	// a typed name from "Names without a nominee": a new nominee, or one that exists
	$category = (string) $post( 'category' );
	$key      = (string) $post( 'name_key' );
	$sample   = in_array( $category, TXPV_NOMINATION_CATEGORIES, true ) && preg_match( '/^[0-9a-f]{64}$/', $key )
		? $wpdb->get_var( $wpdb->prepare( "SELECT nominee_text FROM $b WHERE category = %s AND name_key = %s ORDER BY id LIMIT 1", $category, $key ) ) : null;
	if ( null === $sample ) {
		return array( array( 'error', 'That name has no votes any more.' ) );
	}
	if ( 'create_from_name' === $action ) {
		$wpdb->query( $wpdb->prepare( "INSERT INTO $n (category, name_en, name_bg, status, created_at, updated_at) VALUES (%s, %s, %s, 'pending', %s, %s)", $category, $sample, $sample, $now, $now ) );
		$row = txpv_awards_nominee_row( (int) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(id) FROM $n WHERE category = %s", $category ) ) );
	} else {
		$row = $alive( (int) $post( 'nominee_id' ) );
		if ( ! $row || $row['category'] !== $category ) {
			return array( array( 'error', 'Choose a nominee of the same category.' ) );
		}
	}
	list( $ok, $moved, $msg ) = txpv_awards_add_alias( $row, $sample, $key );
	if ( ! $ok ) {
		return array( array( 'error', $msg ) );
	}
	return array( array( 'success', ( 'create_from_name' === $action ? 'Created "' . $sample . '" (waiting for approval; edit its official names and logo before approving).' : 'Added to "' . $row['name_en'] . '".' ) . ' ' . $moved . ' votes now count for it.' ) );
}

/** "TravelX Awards" (admin menu). */
function txpv_awards_admin_page() {
	global $wpdb;
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'You are not allowed to open this page.' );
	}
	$notices = array_merge( txpv_awards_admin_actions(), txpv_awards_handle_post(), txpv_awards_rollout_actions() );
	$tabs    = array( 'nominees' => 'Nominees', 'names' => 'Names without a nominee', 'bulk' => 'Bulk mapping', 'settings' => 'Voting', 'sync' => 'Spreadsheet check', 'diagnostics' => 'Diagnostics', 'import' => 'Import preview', 'backup' => 'Backup' );
	$tab     = isset( $_GET['tab'] ) && isset( $tabs[ $_GET['tab'] ] ) ? (string) $_GET['tab'] : 'nominees';
	$url     = function ( $args = array() ) {
		return admin_url( 'admin.php?' . http_build_query( array_merge( array( 'page' => 'txpv-awards' ), $args ) ) );
	};
	echo '<div class="wrap txpv-awards"><h1>TravelX Awards</h1>';
	txpv_awards_admin_style();
	foreach ( $notices as $notice ) {
		$type = in_array( $notice[0], array( 'error', 'warning', 'success' ), true ) ? $notice[0] : 'info';
		echo '<div class="notice notice-' . esc_attr( $type ) . '"><p>' . esc_html( $notice[1] ) . '</p></div>';
	}
	$limited = false;
	if ( ! txpv_awards_ready() ) {
		$install = get_option( 'txpv_awards_install', array() );
		echo '<p>The vote tables are not ready. Nominations keep working exactly as before' . ( txpv_awards_schema_problems() ? '. Open this page again in a minute; if this stays, send this to the developer:' : ' (2.2.23). What keeps them unused:' ) . '</p>';
		echo '<ul style="list-style:disc;margin-left:20px">';
		foreach ( is_array( $install ) && ! empty( $install['problems'] ) ? $install['problems'] : array( 'not created yet' ) as $problem ) {
			echo '<li>' . esc_html( $problem ) . '</li>';
		}
		echo '</ul>';
		if ( txpv_awards_schema_problems() ) {
			echo '</div>';
			return;
		}
		// 2.3.1: the six tables are fine and only the queue table (or a check) holds them back: the
		// Voting, Diagnostics and Backup tabs stay, so the queue table can be converted from here
		$limited = true;
		$tabs    = array_intersect_key( $tabs, array( 'settings' => 1, 'diagnostics' => 1, 'backup' => 1 ) );
		$tab     = isset( $tabs[ $tab ] ) ? $tab : 'diagnostics';
	}
	$mode = txpv_awards_mode();
	$says = array( 'off' => 'Off: nothing about the Awards is public', 'test' => 'Test: only administrators, in the preview, with test data', 'live' => 'Live: public' );
	echo '<p class="txpv-state">Voting: <strong>' . esc_html( $says[ $mode ] ) . '</strong>' . ( txpv_awards_closed() && 'off' !== $mode ? ' · <strong>closed</strong>' : '' ) . ( txpv_awards_suspended() && txpv_awards_ready() ? ' · <strong class="txpv-bad">new votes suspended (see Diagnostics)</strong>' : '' ) . '</p>';
	echo '<nav class="nav-tab-wrapper">';
	foreach ( $tabs as $key => $label ) {
		echo '<a class="nav-tab' . ( $key === $tab ? ' nav-tab-active' : '' ) . '" href="' . esc_url( $url( array( 'tab' => $key ) ) ) . '">' . esc_html( $label ) . '</a>';
	}
	echo '</nav>';
	if ( 'names' === $tab ) {
		txpv_awards_admin_names( $url );
	} elseif ( 'bulk' === $tab ) {
		txpv_awards_admin_bulk( $url );
	} elseif ( 'settings' === $tab ) {
		txpv_awards_admin_settings();
	} elseif ( 'sync' === $tab ) {
		txpv_awards_admin_sync();
	} elseif ( 'diagnostics' === $tab ) {
		txpv_awards_admin_diagnostics();
	} elseif ( 'import' === $tab ) {
		txpv_awards_admin_import_preview();
	} elseif ( 'backup' === $tab ) {
		txpv_awards_admin_backup();
	} elseif ( isset( $_GET['edit'] ) ) {
		txpv_awards_admin_edit( (string) $_GET['edit'], $url );
	} else {
		txpv_awards_admin_nominees( $url );
	}
	txpv_awards_admin_script();
	txpv_awards_probe_script();
	echo '</div>';
}

function txpv_awards_admin_style() {
	echo '<style>
.txpv-awards .txpv-state{font-size:14px;margin:6px 0 14px}
.txpv-awards .txpv-filters{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin:16px 0}
.txpv-awards h2.txpv-cat{margin:28px 0 8px;font-size:16px}
.txpv-awards .txpv-badge{display:inline-block;padding:2px 8px;border-radius:10px;font-size:12px;font-weight:600}
.txpv-awards .txpv-badge-approved{background:#d7f0dd;color:#14532d}
.txpv-awards .txpv-badge-pending{background:#fdf0c9;color:#7a4b00}
.txpv-awards .txpv-badge-hidden{background:#e5e7eb;color:#374151}
.txpv-awards .txpv-logo-thumb{width:48px;height:48px;object-fit:contain;background:#f6f7f7;border:1px solid #dcdcde;border-radius:4px;display:block}
.txpv-awards .txpv-logo-empty{width:48px;height:48px;border:1px dashed #c3c4c7;border-radius:4px;display:flex;align-items:center;justify-content:center;color:#8c8f94;font-size:11px}
.txpv-awards td .txpv-inline{display:inline}
.txpv-awards .txpv-votes{font-size:15px;font-weight:600}
.txpv-awards .txpv-alias{display:inline-flex;align-items:center;gap:2px;background:#f0f0f1;border-radius:3px;padding:1px 2px 1px 6px;margin:0 4px 4px 0;font-size:12px}
.txpv-awards .txpv-aliases{margin:0 0 12px}.txpv-awards .txpv-official{padding-right:6px}.txpv-awards .txpv-official small{color:#646970}
.txpv-awards .txpv-alias button{border:0;background:none;color:#b32d2e;cursor:pointer;padding:0 4px;font-size:14px;line-height:1}
.txpv-awards .txpv-box{background:#fff;border:1px solid #c3c4c7;padding:4px 20px 16px;margin:16px 0;max-width:900px}
.txpv-awards .txpv-logo img{max-width:160px;max-height:100px;object-fit:contain;display:block;margin:0 0 8px;background:#f6f7f7;border:1px solid #dcdcde;padding:6px}
.txpv-awards .txpv-ok{color:#14532d;font-weight:600}.txpv-awards .txpv-bad{color:#b32d2e;font-weight:600}
</style>';
}

/** Nominees, grouped by category, with search and filters. */
function txpv_awards_admin_nominees( $url ) {
	global $wpdb;
	$n      = txpv_awards_table( 'nominees' );
	$b      = txpv_awards_table( 'ballots' );
	$cat    = isset( $_GET['category'] ) && in_array( $_GET['category'], TXPV_NOMINATION_CATEGORIES, true ) ? (string) $_GET['category'] : '';
	$status = isset( $_GET['status'] ) && isset( TXPV_AWARDS_STATUS[ $_GET['status'] ] ) ? (string) $_GET['status'] : '';
	$search = isset( $_GET['s'] ) ? trim( (string) wp_unslash( $_GET['s'] ) ) : '';
	echo '<form method="get" class="txpv-filters"><input type="hidden" name="page" value="txpv-awards">';
	echo '<label class="screen-reader-text" for="txpv-s">Search nominees</label><input type="search" id="txpv-s" name="s" value="' . esc_attr( $search ) . '" placeholder="Search by name">';
	echo '<select name="category" aria-label="Category"><option value="">All categories</option>';
	foreach ( TXPV_AWARDS_LABELS as $id => $label ) {
		echo '<option value="' . esc_attr( $id ) . '"' . selected( $cat, $id, false ) . '>' . esc_html( $label ) . '</option>';
	}
	echo '</select><select name="status" aria-label="Status"><option value="">Every status</option>';
	foreach ( TXPV_AWARDS_STATUS as $id => $label ) {
		echo '<option value="' . esc_attr( $id ) . '"' . selected( $status, $id, false ) . '>' . esc_html( $label ) . '</option>';
	}
	echo '</select><button class="button">Filter</button> <a class="button button-primary" href="' . esc_url( $url( array( 'edit' => 'new' ) + ( $cat ? array( 'category' => $cat ) : array() ) ) ) . '">Add nominee</a></form>';

	$where = "n.status <> 'merged'";
	if ( $cat ) {
		$where .= $wpdb->prepare( ' AND n.category = %s', $cat );
	}
	if ( $status ) {
		$where .= $wpdb->prepare( ' AND n.status = %s', $status );
	}
	if ( '' !== $search ) {
		$like   = '%' . $wpdb->esc_like( $search ) . '%';
		$where .= $wpdb->prepare( ' AND ( n.name_en LIKE %s OR n.name_bg LIKE %s )', $like, $like );
	}
	$rows = (array) $wpdb->get_results( "SELECT n.*, (SELECT COUNT(*) FROM $b b WHERE b.nominee_id = n.id AND b.state = 'counted') AS votes FROM $n n WHERE $where ORDER BY n.category, n.name_en", ARRAY_A );
	$by   = array();
	foreach ( $rows as $row ) {
		$by[ $row['category'] ][] = $row;
	}
	$waiting = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $n WHERE status = 'pending'" );
	if ( $waiting ) {
		echo '<p>' . ( 1 === $waiting ? '1 nominee is' : (int) $waiting . ' nominees are' ) . ' waiting for approval. They are not public until approved.</p>';
	}
	foreach ( TXPV_AWARDS_LABELS as $id => $label ) {
		if ( $cat && $cat !== $id ) {
			continue;
		}
		$list = isset( $by[ $id ] ) ? $by[ $id ] : array();
		echo '<h2 class="txpv-cat">' . esc_html( $label ) . ' <span class="count">(' . count( $list ) . ')</span></h2>';
		if ( ! $list ) {
			echo '<p class="description">' . ( '' !== $search || $status ? 'No nominee matches the filter.' : 'No nominees yet.' ) . '</p>';
			continue;
		}
		echo '<table class="widefat striped"><thead><tr><th style="width:60px">Logo</th><th>Name</th><th style="width:170px">Status</th><th style="width:80px">Votes</th><th style="width:300px">Actions</th></tr></thead><tbody>';
		foreach ( $list as $row ) {
			$logo = $row['logo_id'] && function_exists( 'wp_get_attachment_image_url' ) ? wp_get_attachment_image_url( (int) $row['logo_id'], 'thumbnail' ) : '';
			echo '<tr><td>' . ( $logo ? '<img class="txpv-logo-thumb" src="' . esc_url( $logo ) . '" alt="">' : '<span class="txpv-logo-empty">no logo</span>' ) . '</td>';
			echo '<td><strong><a href="' . esc_url( $url( array( 'edit' => (int) $row['id'] ) ) ) . '">' . esc_html( $row['name_en'] ) . '</a></strong><br><span lang="bg">' . esc_html( '' !== $row['name_bg'] ? $row['name_bg'] : '(no Bulgarian name: the English one is shown)' ) . '</span></td>';
			echo '<td><span class="txpv-badge txpv-badge-' . esc_attr( $row['status'] ) . '">' . esc_html( TXPV_AWARDS_STATUS[ $row['status'] ] ) . '</span></td>';
			echo '<td class="txpv-votes">' . (int) $row['votes'] . '</td><td>';
			echo '<a class="button button-small" href="' . esc_url( $url( array( 'edit' => (int) $row['id'] ) ) ) . '">Edit</a> ';
			foreach ( array( 'approved' => 'Approve', 'hidden' => 'Hide', 'pending' => 'Back to waiting' ) as $to => $label2 ) {
				if ( $to === $row['status'] || ( 'pending' === $to && 'approved' === $row['status'] ) ) {
					continue;
				}
				txpv_awards_status_button( $row['id'], $to, $label2, $url( $_GET ? array_intersect_key( $_GET, array_flip( array( 'category', 'status', 's' ) ) ) : array() ) );
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';
	}
}

function txpv_awards_status_button( $id, $to, $label, $action ) {
	echo '<form method="post" class="txpv-inline" action="' . esc_url( $action ) . '">';
	wp_nonce_field( 'txpv_awards_set_status' );
	echo '<input type="hidden" name="txpv_awards_action" value="set_status"><input type="hidden" name="nominee_id" value="' . (int) $id . '"><input type="hidden" name="status" value="' . esc_attr( $to ) . '">';
	echo '<button class="button button-small' . ( 'approved' === $to ? ' button-primary' : '' ) . '">' . esc_html( $label ) . '</button></form> ';
}

/** Add or edit one nominee: names, logo, status; its other spellings; merging. */
function txpv_awards_admin_edit( $edit, $url ) {
	global $wpdb;
	$new = 'new' === $edit;
	$row = $new ? null : txpv_awards_nominee_row( (int) $edit );
	if ( ! $new && ( ! $row || 'merged' === $row['status'] ) ) {
		$into = $row ? txpv_awards_nominee_row( (int) $row['merged_into'] ) : null;
		echo '<p>' . ( $into ? 'This nominee was merged into <a href="' . esc_url( $url( array( 'edit' => (int) $into['id'] ) ) ) . '">' . esc_html( $into['name_en'] ) . '</a>.' : 'That nominee does not exist.' ) . '</p>';
		return;
	}
	$cat   = $new ? ( isset( $_GET['category'] ) && in_array( $_GET['category'], TXPV_NOMINATION_CATEGORIES, true ) ? (string) $_GET['category'] : '' ) : $row['category'];
	$logo  = $row && $row['logo_id'] && function_exists( 'wp_get_attachment_image_url' ) ? wp_get_attachment_image_url( (int) $row['logo_id'], 'medium' ) : '';
	$votes = $row ? txpv_awards_votes( (int) $row['id'] ) : 0;
	echo '<p><a href="' . esc_url( $url( $cat ? array( 'category' => $cat ) : array() ) ) . '">← All nominees</a></p>';
	echo '<div class="txpv-box"><h2>' . ( $new ? 'Add a nominee' : esc_html( $row['name_en'] ) . ' <span class="txpv-badge txpv-badge-' . esc_attr( $row['status'] ) . '">' . esc_html( TXPV_AWARDS_STATUS[ $row['status'] ] ) . '</span>' ) . '</h2>';
	if ( ! $new ) {
		echo '<p>' . esc_html( TXPV_AWARDS_LABELS[ $row['category'] ] ) . ' · <strong>' . (int) $votes . '</strong> votes. Changing the name, the logo or the status never removes votes.</p>';
	}
	echo '<form method="post" action="' . esc_url( $url( array( 'edit' => $new ? 'new' : (int) $row['id'] ) ) ) . '">';
	wp_nonce_field( 'txpv_awards_save_nominee' );
	echo '<input type="hidden" name="txpv_awards_action" value="save_nominee"><input type="hidden" name="nominee_id" value="' . ( $new ? 0 : (int) $row['id'] ) . '">';
	echo '<table class="form-table" role="presentation"><tbody>';
	if ( $new ) {
		echo '<tr><th scope="row"><label for="txpv-category">Category</label></th><td><select id="txpv-category" name="category" required><option value="">Choose…</option>';
		foreach ( TXPV_AWARDS_LABELS as $id => $label ) {
			echo '<option value="' . esc_attr( $id ) . '"' . selected( $cat, $id, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select><p class="description">It cannot be changed later.</p></td></tr>';
	}
	echo '<tr><th scope="row"><label for="txpv-en">Official name (English)</label></th><td><input type="text" class="regular-text" id="txpv-en" name="name_en" maxlength="150" required value="' . esc_attr( $row ? $row['name_en'] : '' ) . '"><p class="description">Shown on the English page.</p></td></tr>';
	echo '<tr><th scope="row"><label for="txpv-bg">Official name (Bulgarian)</label></th><td><input type="text" class="regular-text" id="txpv-bg" name="name_bg" maxlength="150" lang="bg" value="' . esc_attr( $row ? $row['name_bg'] : '' ) . '"><p class="description">Shown on the Bulgarian page. Empty: the English name is shown.</p></td></tr>';
	echo '<tr><th scope="row">Logo</th><td><div class="txpv-logo"><img alt="Logo preview" src="' . esc_url( $logo ) . '"' . ( $logo ? '' : ' hidden' ) . '><input type="hidden" name="logo_id" value="' . ( $row && $row['logo_id'] ? (int) $row['logo_id'] : '' ) . '">';
	echo '<button type="button" class="button" data-txpv-logo="pick">' . ( $logo ? 'Replace logo' : 'Choose logo' ) . '</button> <button type="button" class="button-link" data-txpv-logo="remove">Remove</button>';
	echo '<p class="description">From the Media Library (upload a new one there). Removing it here keeps the file in the library.</p></div></td></tr>';
	echo '<tr><th scope="row"><label for="txpv-status">Status</label></th><td><select id="txpv-status" name="status">';
	foreach ( TXPV_AWARDS_STATUS as $id => $label ) {
		echo '<option value="' . esc_attr( $id ) . '"' . selected( $row ? $row['status'] : 'pending', $id, false ) . '>' . esc_html( $label ) . '</option>';
	}
	echo '</select><p class="description">Only approved nominees appear on the Awards page. Hidden ones keep their votes.</p></td></tr>';
	echo '</tbody></table>';
	submit_button( $new ? 'Add nominee' : 'Save changes', 'primary', 'txpv_awards_submit' );
	echo '</form></div>';
	if ( $new ) {
		return;
	}

	// other spellings
	$aliases  = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT id, name_key, name_text FROM ' . txpv_awards_table( 'aliases' ) . ' WHERE nominee_id = %d ORDER BY name_text', (int) $row['id'] ), ARRAY_A );
	$official = array();
	foreach ( array( $row['name_en'], $row['name_bg'] ) as $name ) {
		if ( '' !== (string) $name ) {
			$official[] = txpv_awards_name_key( $row['category'], $name );
		}
	}
	// a <div>, not a <p>: browsers end a paragraph at the first <form> inside it
	echo '<div class="txpv-box"><h2>Other spellings</h2><p>Votes typed in any of these ways count for this nominee. Capitals, quotes and punctuation do not matter.</p><div class="txpv-aliases">';
	foreach ( $aliases as $al ) {
		if ( in_array( $al['name_key'], $official, true ) ) {
			echo '<span class="txpv-alias txpv-official" title="An official name: change it above">' . esc_html( $al['name_text'] ) . ' <small>(official name)</small></span>';
			continue;
		}
		echo '<span class="txpv-alias">' . esc_html( $al['name_text'] ) . '<form method="post" class="txpv-inline" action="' . esc_url( $url( array( 'edit' => (int) $row['id'] ) ) ) . '">';
		wp_nonce_field( 'txpv_awards_remove_alias' );
		echo '<input type="hidden" name="txpv_awards_action" value="remove_alias"><input type="hidden" name="alias_id" value="' . (int) $al['id'] . '"><button aria-label="Remove ' . esc_attr( $al['name_text'] ) . '" title="Remove">×</button></form></span>';
	}
	echo '</div><form method="post" action="' . esc_url( $url( array( 'edit' => (int) $row['id'] ) ) ) . '">';
	wp_nonce_field( 'txpv_awards_add_alias' );
	echo '<input type="hidden" name="txpv_awards_action" value="add_alias"><input type="hidden" name="nominee_id" value="' . (int) $row['id'] . '">';
	echo '<label for="txpv-alias">Add a spelling</label> <input type="text" id="txpv-alias" name="alias" maxlength="150" class="regular-text"> <button class="button">Add</button></form></div>';

	// merge
	$others = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT id, name_en, status FROM ' . txpv_awards_table( 'nominees' ) . " WHERE category = %s AND id <> %d AND status <> 'merged' ORDER BY name_en", $row['category'], (int) $row['id'] ), ARRAY_A );
	echo '<div class="txpv-box"><h2>Merge with another nominee</h2><p>For a duplicate: its votes and spellings move to the nominee you keep, and this one disappears from the list. No vote is lost, and a voter is never counted twice (one vote per email per category). It cannot be undone from this page.</p>';
	if ( ! $others ) {
		echo '<p class="description">No other nominee in this category.</p></div>';
		return;
	}
	echo '<form method="post" action="' . esc_url( $url( array( 'edit' => (int) $row['id'] ) ) ) . '" onsubmit="return confirm(\'Merge now? This cannot be undone from this page.\')">';
	wp_nonce_field( 'txpv_awards_merge' );
	echo '<input type="hidden" name="txpv_awards_action" value="merge"><input type="hidden" name="nominee_id" value="' . (int) $row['id'] . '">';
	echo '<label for="txpv-into">Keep</label> <select id="txpv-into" name="into" required><option value="">Choose…</option>';
	foreach ( $others as $o ) {
		echo '<option value="' . (int) $o['id'] . '">' . esc_html( $o['name_en'] . ' (' . txpv_awards_votes( (int) $o['id'] ) . ' votes, ' . strtolower( TXPV_AWARDS_STATUS[ $o['status'] ] ) . ')' ) . '</option>';
	}
	echo '</select> <label><input type="checkbox" name="confirm" value="1" required> Move ' . (int) $votes . ' votes and remove "' . esc_html( $row['name_en'] ) . '"</label> <button class="button button-secondary">Merge</button></form></div>';
}

/** Typed names whose votes count for no nominee yet. */
function txpv_awards_admin_names( $url ) {
	global $wpdb;
	$b    = txpv_awards_table( 'ballots' );
	$rows = (array) $wpdb->get_results( "SELECT category, name_key, MIN(nominee_text) AS sample, COUNT(*) AS votes FROM $b WHERE nominee_id IS NULL AND state = 'counted' GROUP BY category, name_key ORDER BY category, votes DESC, sample LIMIT 1000", ARRAY_A );
	echo '<p>Names typed in the homepage form that do not yet mean a nominee. Their votes are kept and counted as soon as the name is added to a nominee. Spellings that differ only in capitals or punctuation are grouped.</p>';
	if ( ! $rows ) {
		echo '<p><strong>Every counted vote belongs to a nominee.</strong></p>';
		return;
	}
	$nominees = array();
	foreach ( (array) $wpdb->get_results( 'SELECT id, category, name_en FROM ' . txpv_awards_table( 'nominees' ) . " WHERE status <> 'merged' ORDER BY name_en", ARRAY_A ) as $n ) {
		$nominees[ $n['category'] ][] = $n;
	}
	$by = array();
	foreach ( $rows as $row ) {
		$by[ $row['category'] ][] = $row;
	}
	foreach ( TXPV_AWARDS_LABELS as $id => $label ) {
		if ( empty( $by[ $id ] ) ) {
			continue;
		}
		echo '<h2 class="txpv-cat">' . esc_html( $label ) . ' <span class="count">(' . count( $by[ $id ] ) . ( 1 === count( $by[ $id ] ) ? ' name' : ' names' ) . ')</span></h2>';
		echo '<table class="widefat striped"><thead><tr><th>Name as typed</th><th style="width:80px">Votes</th><th style="width:520px">Add to</th></tr></thead><tbody>';
		foreach ( $by[ $id ] as $row ) {
			$hidden = '<input type="hidden" name="category" value="' . esc_attr( $id ) . '"><input type="hidden" name="name_key" value="' . esc_attr( $row['name_key'] ) . '">';
			echo '<tr><td>' . esc_html( $row['sample'] ) . '</td><td class="txpv-votes">' . (int) $row['votes'] . '</td><td>';
			if ( ! empty( $nominees[ $id ] ) ) {
				echo '<form method="post" class="txpv-inline" action="' . esc_url( $url( array( 'tab' => 'names' ) ) ) . '">';
				wp_nonce_field( 'txpv_awards_assign_name' );
				echo '<input type="hidden" name="txpv_awards_action" value="assign_name">' . $hidden . '<select name="nominee_id" required aria-label="Nominee"><option value="">Existing nominee…</option>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts above
				foreach ( $nominees[ $id ] as $n ) {
					echo '<option value="' . (int) $n['id'] . '">' . esc_html( $n['name_en'] ) . '</option>';
				}
				echo '</select> <button class="button button-small">Add</button></form> or ';
			}
			echo '<form method="post" class="txpv-inline" action="' . esc_url( $url( array( 'tab' => 'names' ) ) ) . '">';
			wp_nonce_field( 'txpv_awards_create_from_name' );
			echo '<input type="hidden" name="txpv_awards_action" value="create_from_name">' . $hidden . '<button class="button button-small">New nominee</button></form>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '</td></tr>';
		}
		echo '</tbody></table>';
	}
}

/** Opening (mode) and the closing time. */
function txpv_awards_admin_settings() {
	$mode  = txpv_awards_mode();
	$close = (int) get_option( 'txpv_awards_close', 0 );
	$zone  = function_exists( 'wp_timezone' ) ? wp_timezone() : new DateTimeZone( 'UTC' );
	$value = '';
	if ( $close ) {
		$local = new DateTime( '@' . $close );
		$local->setTimezone( $zone );
		$value = $local->format( 'Y-m-d\TH:i' );
	}
	echo '<div class="txpv-box"><form method="post" action="' . esc_url( admin_url( 'admin.php?page=txpv-awards&tab=settings' ) ) . '">';
	wp_nonce_field( 'txpv_awards_save' );
	echo '<table class="form-table" role="presentation"><tbody>';
	echo '<tr><th scope="row">Voting</th><td><fieldset>';
	$choices = array(
		'off'  => array( 'Off', 'Nothing about the Awards is public. The homepage form keeps collecting nominations.' ),
		'test' => array( 'Test', 'Still nothing public. Administrators can vote in the preview, with test data only (see Diagnostics).' ),
		'live' => array( 'Live', 'Public. Switched on only with "Go Live" on the Diagnostics tab, after every mandatory check passed.' ),
	);
	foreach ( $choices as $id => $c ) {
		$disabled = defined( 'TXPV_AWARDS_MODE' ) || ( 'live' === $id && 'live' !== $mode );
		echo '<label style="display:block;margin:0 0 8px"><input type="radio" name="txpv_awards_mode" value="' . esc_attr( $id ) . '"' . ( $id === txpv_awards_configured_mode() ? ' checked' : '' ) . ( $disabled ? ' disabled' : '' ) . '> <strong>' . esc_html( $c[0] ) . '</strong>: ' . esc_html( $c[1] ) . '</label>';
	}
	if ( defined( 'TXPV_AWARDS_MODE' ) ) {
		echo '<p class="description">Set in wp-config.php (TXPV_AWARDS_MODE); change it there. Live from there also needs "Go Live" on the Diagnostics tab.</p>';
	}
	if ( 'live' === $mode ) {
		echo '<p class="description">To hide the Awards at once, choose Off and save. Every vote is kept; going Live again needs the checks again.</p>';
	}
	echo '</fieldset></td></tr>';
	echo '<tr><th scope="row"><label for="txpv_awards_close">Voting closes</label></th><td><input type="datetime-local" id="txpv_awards_close" name="txpv_awards_close" value="' . esc_attr( $value ) . '"><p class="description">Site time (' . esc_html( $zone->getName() ) . '). Empty: no closing time. Nominations and votes close together; the counts stay visible.</p></td></tr>';
	echo '</tbody></table>';
	submit_button( 'Save', 'primary', 'txpv_awards_save' );
	echo '</form></div>';
}

/** The ledger against the spreadsheet: the last reconciliation and what the votes are waiting for. */
function txpv_awards_admin_sync() {
	global $wpdb;
	$b      = txpv_awards_table( 'ballots' );
	$count  = function ( $where ) use ( $wpdb, $b ) {
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM $b WHERE $where" );
	};
	$r      = get_option( 'txpv_awards_reconcile', array() );
	$log    = get_option( 'txpv_awards_import', array() );
	$log    = is_array( $log ) ? $log : array();
	$config = txpv_nom_config();
	echo '<div class="txpv-box"><h2>Last spreadsheet check</h2>';
	if ( ! is_array( $r ) || empty( $r['at'] ) ) {
		echo '<p>Not run yet. The Apps Script runs it (importAwardsHistory, with AWARDS_IMPORT set to run): it goes through every row of the Nominations tab and then compares the totals.</p>';
	} else {
		$fresh = txpv_awards_reconciled();
		echo '<p>' . esc_html( wp_date( 'd.m.Y H:i', (int) $r['at'] ) ) . ', rows up to ' . esc_html( wp_date( 'd.m.Y H:i', (int) $r['cutoff'] ) ) . ': ';
		echo empty( $r['clean'] ) ? '<span class="txpv-bad">differences found</span>' : '<span class="txpv-ok">the votes and the spreadsheet agree</span>';
		echo $fresh || empty( $r['clean'] ) ? '' : ' (an import ran after it: run the check again before going Live)';
		echo '</p><table class="widefat striped"><thead><tr><th>Category</th><th>Counted votes</th><th>Counted rows in the sheet</th><th>Not counted (rejected / duplicate): votes · rows</th><th>Waiting for the sheet</th><th></th></tr></thead><tbody>';
		foreach ( TXPV_AWARDS_LABELS as $id => $label ) {
			$c = isset( $r['categories'][ $id ] ) ? $r['categories'][ $id ] : null;
			if ( ! $c ) {
				continue;
			}
			echo '<tr><td>' . esc_html( $label ) . '</td><td>' . (int) $c['ledger'] . '</td><td>' . (int) $c['sheet'] . '</td><td>' . (int) $c['ledgerVoid'] . ' · ' . (int) $c['sheetVoid'] . '</td><td>' . (int) $c['waiting'] . '</td><td>' . ( $c['match'] ? '<span class="txpv-ok">✓</span>' : '<span class="txpv-bad">differs</span>' ) . '</td></tr>';
		}
		echo '</tbody></table><ul style="list-style:disc;margin-left:20px">';
		$lines = array(
			array( (int) $r['missing'], 'Votes whose spreadsheet row was not found (a row deleted or edited by hand?)' ),
			array( (int) $r['sheetDup'], 'Votes the sheet called a duplicate of an earlier row, not resolved by the import' ),
			array( (int) $r['conflicts'], 'Votes where the sheet has a later row for the same person (needs a decision)' ),
			array( (int) $r['unmatched'], 'Counted votes whose typed name means no nominee yet (see "Names without a nominee"), not shown publicly' ),
			array( (int) $r['notPublic'], 'Counted votes for nominees that are not approved, not shown publicly' ),
			array( (int) $r['skipped']['invalid'] + (int) $r['skipped']['mismatch'], 'Spreadsheet rows that could not be checked (invalid, or the email edited by hand)' ),
		);
		foreach ( $lines as $line ) {
			echo '<li>' . esc_html( $line[1] ) . ': <strong>' . (int) $line[0] . '</strong></li>';
		}
		echo '</ul>';
	}
	echo '</div><div class="txpv-box"><h2>Votes now</h2><table class="widefat striped"><tbody>';
	$rows = array(
		'Votes in total'                  => $count( '1 = 1' ),
		'Counted'                         => $count( "state = 'counted'" ),
		'Not counted (marked in the sheet)' => $count( "state = 'void'" ),
		'In the spreadsheet'              => $count( "sync = 'in-sheet'" ),
		'Waiting for the Apps Script'     => $count( "sync = 'queued'" ),
		'Sheet said duplicate'            => $count( "sync = 'sheet-dup'" ),
		'Without a nominee'               => $count( "state = 'counted' AND nominee_id IS NULL" ),
	);
	foreach ( $rows as $label => $value ) {
		echo '<tr><th style="width:280px">' . esc_html( $label ) . '</th><td>' . (int) $value . '</td></tr>';
	}
	echo '<tr><th>History import</th><td>' . esc_html( empty( $log['last'] ) ? 'never run' : 'last request ' . wp_date( 'd.m.Y H:i', (int) $log['last'] ) ) . '</td></tr>';
	echo '<tr><th>Ledger key</th><td>' . ( txpv_awards_key_ok( $config ) ? 'matches the shared secret' : '<span class="txpv-bad">does not match the shared secret: votes are refused until the original secret is back</span>' ) . '</td></tr>';
	echo '</tbody></table></div>';
}

/** The Media Library picker for the logo (wp.media, loaded on this page only). */
function txpv_awards_admin_script() {
	echo "<script>
document.addEventListener('click', function (e) {
  var b = e.target.closest('[data-txpv-logo]'); if (!b) return
  e.preventDefault()
  var box = b.closest('.txpv-logo'), input = box.querySelector('input[name=logo_id]'), img = box.querySelector('img')
  if (b.getAttribute('data-txpv-logo') === 'remove') { input.value = ''; img.hidden = true; img.removeAttribute('src'); return }
  if (!window.wp || !wp.media) { alert('The Media Library could not be opened. Reload the page.'); return }
  var frame = wp.media({ title: 'Choose the logo', button: { text: 'Use this logo' }, library: { type: 'image' }, multiple: false })
  frame.on('select', function () {
    var a = frame.state().get('selection').first().toJSON()
    input.value = a.id; img.src = a.sizes && a.sizes.medium ? a.sizes.medium.url : a.url; img.hidden = false
  })
  frame.open()
})
</script>";
}

/** Delete (not deactivate): the ledger and its settings go with the plugin, like the queue. */
function txpv_awards_uninstall() {
	global $wpdb;
	foreach ( array( 'ballots', 'nominees', 'aliases', 'test_nominees', 'test_ballots', 'diag' ) as $name ) {
		$wpdb->query( 'DROP TABLE IF EXISTS ' . txpv_awards_table( $name ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange
	}
	foreach ( TXPV_AWARDS_OPTIONS as $option ) {
		delete_option( $option );
	}
	delete_transient( 'txpv_awards_public' );
}

// ── Rollout safeguards (2.3.0) ───────────────────────────────────────
//
// Live only after every mandatory check (the activation gate, also for TXPV_AWARDS_MODE); a
// critical failure suspends new votes and nominations until the diagnostics pass again; an
// administrator-only preview with test data in tables of its own (never the real votes, the queue
// or the sheet); the Awards page and its link hidden until Live; an encrypted backup to download,
// with a check and a restore that only adds what is missing. See backend/ROLLOUT-PLAN.md.

const TXPV_AWARDS_ERRORS   = 5;      // failed vote writes within 10 minutes that suspend new votes
const TXPV_AWARDS_FRESH    = 86400;  // a reconciliation older than this does not open the gate
const TXPV_AWARDS_PULL_MAX = 1800;   // the Apps Script's last collection, at most this long ago
const TXPV_AWARDS_WAIT_MAX = 3600;   // the oldest waiting queue item, at most this old
const TXPV_AWARDS_DIAG_MAX = 3600;   // a cache check older than this does not open the gate
const TXPV_AWARDS_BACKUP   = 'TXPV-AWARDS-BACKUP-2'; // 2 (2.3.1): the header is also inside the encrypted part, so its time and counts are genuine; 1 is still read
const TXPV_AWARDS_REASONS  = array(
	'key'         => 'The hashing key no longer matches the shared secret, so repeat votes could not be recognised.',
	'uniqueness'  => 'Two votes were stored for one person and category: the database did not enforce the unique key.',
	'persistence' => 'A vote the database confirmed could not be read back with its queue item.',
	'errors'      => 'Several votes in a row could not be written to the database.',
	'schema'      => 'A vote table, column, unique index or engine is missing or changed.',
	'diagnostics' => 'A critical diagnostic check failed.',
);

/** The tables the ledger needs: columns, unique keys (by columns). */
function txpv_awards_schema() {
	return array(
		'ballots'       => array( array( 'id', 'dup_key', 'category', 'nominee_text', 'name_key', 'nominee_id', 'lang', 'source', 'state', 'sync', 'queue_uid', 'sheet_key', 'note', 'checked_run', 'checked_row', 'created_at', 'updated_at' ), array( array( 'dup_key' ) ) ),
		'nominees'      => array( array( 'id', 'category', 'name_en', 'name_bg', 'status', 'merged_into', 'logo_id', 'created_at', 'updated_at' ), array() ),
		'aliases'       => array( array( 'id', 'category', 'name_key', 'name_text', 'nominee_id', 'created_at' ), array( array( 'category', 'name_key' ) ) ),
		'test_nominees' => array( array( 'id', 'category', 'name_en', 'name_bg', 'status', 'logo_id', 'created_at' ), array() ),
		'test_ballots'  => array( array( 'id', 'dup_key', 'category', 'nominee_text', 'nominee_id', 'lang', 'created_at' ), array( array( 'dup_key' ) ) ),
		'diag'          => array( array( 'id', 'k', 'created_at' ), array( array( 'k' ) ) ),
	);
}

/** The storage engine of a table (InnoDB, MyISAM…), or null if it cannot be read. */
function txpv_awards_engine( $table ) {
	global $wpdb;
	$engine = $wpdb->get_var( $wpdb->prepare( 'SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s', $table ) );
	return null === $engine ? null : (string) $engine;
}

/** What is wrong with one table (missing, a column, a unique key, the engine); empty if nothing. */
function txpv_awards_table_problems( $table, $cols, $uniques, $label ) {
	global $wpdb;
	if ( $table !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) ) {
		return array( "$label: the table does not exist" );
	}
	$out  = array();
	$have = array();
	foreach ( (array) $wpdb->get_results( "SHOW COLUMNS FROM $table", ARRAY_A ) as $row ) {
		$have[] = isset( $row['Field'] ) ? strtolower( $row['Field'] ) : '';
	}
	foreach ( array_diff( $cols, $have ) as $col ) {
		$out[] = "$label: column $col is missing";
	}
	$keys = array();
	foreach ( (array) $wpdb->get_results( "SHOW INDEX FROM $table", ARRAY_A ) as $row ) {
		if ( isset( $row['Non_unique'], $row['Key_name'], $row['Column_name'], $row['Seq_in_index'] ) && 0 === (int) $row['Non_unique'] && 'PRIMARY' !== $row['Key_name'] ) {
			$keys[ $row['Key_name'] ][ (int) $row['Seq_in_index'] ] = strtolower( $row['Column_name'] );
		}
	}
	$found = array();
	foreach ( $keys as $parts ) {
		ksort( $parts );
		$found[] = implode( ',', $parts );
	}
	foreach ( $uniques as $unique ) {
		if ( ! in_array( implode( ',', $unique ), $found, true ) ) {
			$out[] = "$label: the unique key on " . implode( ', ', $unique ) . ' is missing';
		}
	}
	$engine = txpv_awards_engine( $table );
	if ( null === $engine || 'innodb' !== strtolower( $engine ) ) {
		$out[] = "$label: the engine is " . ( null === $engine ? 'unknown' : $engine ) . ', not InnoDB (no transactions)';
	}
	return $out;
}

/** Every problem of the ledger's tables; empty when all of them are right. */
function txpv_awards_schema_problems() {
	$out = array();
	foreach ( txpv_awards_schema() as $name => $spec ) {
		$out = array_merge( $out, txpv_awards_table_problems( txpv_awards_table( $name ), $spec[0], $spec[1], $name ) );
	}
	return $out;
}

/** What keeps the ledger from being used (2.3.1): the six tables, plus the queue table on InnoDB, plus no unfinished queue migration. */
function txpv_awards_ledger_problems() {
	$out    = txpv_awards_schema_problems();
	$engine = txpv_queue_stats() ? txpv_awards_engine( txpv_queue_table() ) : null;
	if ( null === $engine || 'innodb' !== strtolower( $engine ) ) {
		$out[] = 'queue: the table is ' . ( null === $engine ? 'missing' : $engine ) . ', not InnoDB (Diagnostics → Convert the queue table)';
	}
	if ( get_option( 'txpv_queue_migration_failed' ) ) {
		$out[] = 'queue: the last conversion was not verified (Diagnostics → Convert the queue table)';
	}
	return $out;
}

/** The IDs of the critical checks that do not pass now ($force_ready: run them on tables not yet recorded). */
function txpv_awards_critical_failures( $force_ready = false ) {
	$out = array();
	foreach ( txpv_awards_checks( true, null, $force_ready ) as $id => $c ) {
		if ( $c[4] && 'ok' !== $c[1] ) {
			$out[] = $id;
		}
	}
	return $out;
}

// ── suspension (critical failures) ──

/** The suspension (at, reason) while new votes are stopped, else null. */
function txpv_awards_suspended() {
	$s = get_option( 'txpv_awards_suspended', array() );
	return is_array( $s ) && ! empty( $s['at'] ) ? $s : null;
}

/** Stops new votes and nominations through the ledger; the stored ones stay. Only the diagnostics lift it. */
function txpv_awards_suspend( $reason ) {
	if ( txpv_awards_suspended() ) {
		return;
	}
	update_option( 'txpv_awards_suspended', array( 'at' => time(), 'reason' => isset( TXPV_AWARDS_REASONS[ $reason ] ) ? $reason : 'diagnostics' ), false );
	txpv_awards_bump();
}

/** A failed write; several within 10 minutes suspend new votes. */
function txpv_awards_write_failed() {
	$w = get_transient( 'txpv_awards_write_errors' );
	$w = is_array( $w ) && isset( $w['n'], $w['start'] ) && time() - (int) $w['start'] < 600 ? $w : array( 'n' => 0, 'start' => time() );
	$w['n']++;
	set_transient( 'txpv_awards_write_errors', $w, 600 );
	if ( $w['n'] >= TXPV_AWARDS_ERRORS ) {
		txpv_awards_suspend( 'errors' );
	}
}

/**
 * The quick integrity watch, at most every 10 minutes (on admin pages and on every collection by the
 * Apps Script): the tables, their unique keys and engine, and the hashing key. A failure suspends.
 */
function txpv_awards_watch() {
	if ( ! txpv_awards_ready() || txpv_awards_suspended() || get_transient( 'txpv_awards_watched' ) ) {
		return;
	}
	set_transient( 'txpv_awards_watched', 1, 600 );
	if ( txpv_awards_ledger_problems() ) {
		txpv_awards_suspend( 'schema' );
	} elseif ( txpv_awards_ballot_count() > 0 && ! txpv_awards_key_ok( txpv_nom_config() ) ) {
		txpv_awards_suspend( 'key' );
	}
}

/** A change that can lower a count: a new version number for the page, and the public cache cleared. */
function txpv_awards_bump() {
	update_option( 'txpv_awards_version', (int) get_option( 'txpv_awards_version', 0 ) + 1, false );
	delete_transient( 'txpv_awards_public' );
}

/** The results kept for a suspension: the public data as it is now (after a check passed). */
function txpv_awards_keep_verified() {
	update_option( 'txpv_awards_verified', array( 'at' => time(), 'categories' => txpv_awards_snapshot() ), false );
}

/** The public answers' cache headers: a page cache (LiteSpeed) never keeps them. */
function txpv_awards_cache_headers( $response, $control ) {
	$response->header( 'Cache-Control', $control );
	$response->header( 'X-LiteSpeed-Cache-Control', 'no-cache' );
}

add_action( 'admin_init', function () {
	// leaving Live in wp-config.php ends the activation; Live again needs the checks again
	if ( 'live' !== txpv_awards_configured_mode() && txpv_awards_activated() ) {
		delete_option( 'txpv_awards_live' );
	}
	txpv_awards_republish();
	txpv_awards_watch();
}, 20 );

/** Republishes /plovdiv/ when the Awards page's folders do not match the mode (at most every 5 minutes). */
function txpv_awards_republish() {
	$want = 'live' === txpv_awards_mode() ? '1' : '0';
	if ( TXPV_VERSION === get_option( 'txpv_state' ) && $want !== (string) get_option( 'txpv_awards_published', '0' ) && ! get_transient( 'txpv_awards_republish_tried' ) ) {
		set_transient( 'txpv_awards_republish_tried', 1, 300 );
		txpv_sync();
	}
}

add_action( 'admin_notices', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s = txpv_awards_suspended();
	if ( $s && txpv_awards_ready() ) {
		echo '<div class="notice notice-error"><p><strong>TravelX Awards: new votes and nominations are suspended</strong> since ' . esc_html( wp_date( 'd.m.Y H:i', (int) $s['at'] ) ) . '. ' . esc_html( TXPV_AWARDS_REASONS[ $s['reason'] ] ) . ' Every stored vote is kept. Open TravelX Awards → Diagnostics.</p></div>';
	}
	if ( 'live' === txpv_awards_configured_mode() && ! txpv_awards_activated() ) {
		echo '<div class="notice notice-error"><p><strong>TravelX Awards</strong> are set to Live' . ( defined( 'TXPV_AWARDS_MODE' ) ? ' in wp-config.php (TXPV_AWARDS_MODE)' : '' ) . ' without passing the checks, so they act as <strong>Off</strong>. Run TravelX Awards → Diagnostics, then Go Live.</p></div>';
	}
} );

// ── the Awards page through WordPress: the administrator's preview, or Live without the static folder ──

/** The page's HTML for this request, or null (404). */
function txpv_awards_page_html( $lang ) {
	$file = txpv_source() . ( 'bg' === $lang ? '/bg' : '' ) . '/awards/index.html';
	$live = 'live' === txpv_awards_mode();
	if ( ! is_file( $file ) || ! ( $live || current_user_can( 'manage_options' ) ) ) {
		return null;
	}
	$html = (string) file_get_contents( $file );
	$base = plugins_url( 'site/', __FILE__ );
	$html = preg_replace_callback( '#/' . TXPV_SLUG . '/(assets|static)/#', function ( $m ) use ( $base ) {
		return $base . $m[1] . '/';
	}, $html );
	if ( ! $live ) {
		// the preview: test data only, never indexed or cached, and its REST nonce
		$config = array(
			'nonce' => wp_create_nonce( 'wp_rest' ),
			'root'  => rest_url( 'txpv/v1/' ),
			'mode'  => txpv_awards_mode(),
		);
		$head = '<meta name="robots" content="noindex, nofollow"><script>window.__TXPV_AWARDS_PREVIEW__=' . wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES ) . '</script>';
		$html = preg_replace( '/<head(\s[^>]*)?>/', '$0' . str_replace( array( '\\', '$' ), array( '\\\\', '\\$' ), $head ), $html, 1 );
	}
	return $html;
}

function txpv_awards_page_request( $lang, $path ) {
	$uri  = (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH );
	$html = txpv_awards_page_html( $lang );
	nocache_headers();
	header( 'X-LiteSpeed-Cache-Control: no-cache' );
	if ( null === $html ) {
		global $wp_query;
		header( 'X-Robots-Tag: noindex' );
		if ( $wp_query ) {
			$wp_query->set_404();
		}
		status_header( 404 );
		return; // WordPress shows its own "not found" page
	}
	if ( '/' !== substr( $uri, -1 ) ) {
		wp_safe_redirect( home_url( '/' . $path . '/' ), 301 );
		exit;
	}
	status_header( 200 );
	header( 'Content-Type: text/html; charset=utf-8' );
	echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- our own static page
	exit;
}

// ── the administrator's preview and its isolated test data ──

add_action( 'rest_api_init', function () {
	if ( ! txpv_awards_ready() ) {
		return;
	}
	$admin = function () {
		return current_user_can( 'manage_options' );
	};
	register_rest_route( 'txpv/v1', '/awards-preview', array( 'methods' => 'GET', 'callback' => 'txpv_awards_preview_data', 'permission_callback' => $admin ) );
	register_rest_route( 'txpv/v1', '/awards-preview/vote', array( 'methods' => 'POST', 'callback' => 'txpv_awards_preview_vote', 'permission_callback' => $admin ) );
	// the cache check (Diagnostics): never the same answer twice unless something in between keeps it
	register_rest_route( 'txpv/v1', '/awards-probe', array( 'methods' => 'GET', 'callback' => 'txpv_awards_probe', 'permission_callback' => '__return_true' ) );
} );

/** The test data in the public data's shape. */
function txpv_awards_test_snapshot() {
	global $wpdb;
	$out  = array_fill_keys( TXPV_NOMINATION_CATEGORIES, array() );
	$n    = txpv_awards_table( 'test_nominees' );
	$b    = txpv_awards_table( 'test_ballots' );
	$rows = $wpdb->get_results( "SELECT n.id, n.category, n.name_en, n.name_bg, n.logo_id, COUNT(b.id) AS votes FROM $n n LEFT JOIN $b b ON b.nominee_id = n.id WHERE n.status = 'approved' GROUP BY n.id, n.category, n.name_en, n.name_bg, n.logo_id ORDER BY n.name_en", ARRAY_A );
	foreach ( (array) $rows as $row ) {
		if ( isset( $out[ $row['category'] ] ) ) {
			$logo = $row['logo_id'] && function_exists( 'wp_get_attachment_image_url' ) ? wp_get_attachment_image_url( (int) $row['logo_id'], 'medium' ) : null;
			$out[ $row['category'] ][] = array( 'id' => (int) $row['id'], 'name' => array( 'en' => $row['name_en'], 'bg' => '' !== $row['name_bg'] ? $row['name_bg'] : $row['name_en'] ), 'logo' => $logo ? $logo : null, 'votes' => (int) $row['votes'] );
		}
	}
	return $out;
}

function txpv_awards_preview_data( WP_REST_Request $request ) {
	unset( $request );
	$close    = (int) get_option( 'txpv_awards_close', 0 );
	$response = new WP_REST_Response( array(
		'ok'            => true,
		'preview'       => true,
		'open'          => 'test' === txpv_awards_mode() && ! txpv_awards_closed(),
		'suspended'     => false,
		'closesAt'      => $close ? gmdate( 'Y-m-d\TH:i:s\Z', $close ) : null,
		'ledgerVersion' => 0,
		'categories'    => txpv_awards_test_snapshot(),
	), 200 );
	txpv_awards_cache_headers( $response, 'no-store' );
	return $response;
}

/**
 * A test vote or nomination from the preview (Test mode only): the same checks as the public route,
 * then one row in the test table, in a transaction with its own unique key. The key is made with a
 * key of its own ("dup-test"), so it can never match or block a real voter's record. Nothing goes to
 * the queue, the Apps Script, the sheet or the real counts.
 */
function txpv_awards_preview_vote( WP_REST_Request $request ) {
	global $wpdb;
	$config = txpv_nom_config();
	$fail   = function ( $code, $status, $field = '' ) {
		$response = new WP_REST_Response( array_merge( array( 'ok' => false, 'code' => $code ), '' === $field ? array() : array( 'field' => $field ) ), $status );
		$response->header( 'Cache-Control', 'no-store' );
		return $response;
	};
	if ( 'test' !== txpv_awards_mode() || strlen( $config['secret'] ) < 32 ) {
		return $fail( 'unavailable', 503 );
	}
	$home = wp_parse_url( home_url() );
	if ( $request->get_header( 'origin' ) !== $home['scheme'] . '://' . $home['host'] . ( isset( $home['port'] ) ? ':' . $home['port'] : '' ) ) {
		return $fail( 'forbidden', 403 );
	}
	$p = $request->get_json_params();
	if ( ! is_array( $p ) || strlen( $request->get_body() ) > 2048 ) {
		return $fail( 'invalid', 400, 'request' );
	}
	$trap    = isset( $p['website'] ) ? ( is_scalar( $p['website'] ) ? (string) $p['website'] : 'x' ) : '';
	$elapsed = isset( $p['elapsed'] ) && is_scalar( $p['elapsed'] ) ? (int) $p['elapsed'] : 0;
	if ( '' !== $trap || $elapsed < TXPV_NOMINATION_MIN_MS ) {
		return $fail( 'invalid', 400, 'request' );
	}
	$category = isset( $p['category'] ) && is_scalar( $p['category'] ) ? (string) $p['category'] : '';
	$nominee  = txpv_nom_clean_text( isset( $p['nominee'] ) ? $p['nominee'] : '' );
	$email    = isset( $p['email'] ) && is_scalar( $p['email'] ) ? trim( (string) $p['email'] ) : '';
	$lang     = 'bg' === ( isset( $p['lang'] ) ? $p['lang'] : '' ) ? 'bg' : 'en';
	if ( ! in_array( $category, TXPV_NOMINATION_CATEGORIES, true ) ) {
		return $fail( 'invalid', 400, 'request' );
	}
	$nominee_id = 0;
	if ( isset( $p['nomineeId'] ) ) {
		$id  = is_int( $p['nomineeId'] ) || ( is_string( $p['nomineeId'] ) && ctype_digit( $p['nomineeId'] ) ) ? (int) $p['nomineeId'] : 0;
		$row = $id ? $wpdb->get_results( $wpdb->prepare( 'SELECT id, category, name_en, name_bg FROM ' . txpv_awards_table( 'test_nominees' ) . " WHERE id = %d AND status = 'approved'", $id ), ARRAY_A ) : array();
		if ( ! $row || $row[0]['category'] !== $category ) {
			return $fail( 'invalid', 400, 'request' );
		}
		$nominee_id = (int) $row[0]['id'];
		$nominee    = 'bg' === $lang && '' !== $row[0]['name_bg'] ? $row[0]['name_bg'] : $row[0]['name_en'];
	}
	if ( null === $nominee || '' === $nominee || txpv_nom_js_length( $nominee ) > TXPV_NOMINATION_MAX ) {
		return $fail( 'invalid', 400, 'nominee' );
	}
	if ( strlen( $email ) > 254 || ! is_email( $email ) || ! txpv_nom_email_like_script( $email ) ) {
		return $fail( 'invalid', 400, 'email' );
	}
	if ( txpv_awards_closed() ) {
		return $fail( 'closed', 503 );
	}
	$table = txpv_awards_table( 'test_ballots' );
	$dup   = hash_hmac( 'sha256', $category . '|' . txpv_queue_normalize_email( $email ), txpv_queue_key( $config, 'dup-test' ) );
	try {
		txpv_awards_q( 'START TRANSACTION' );
		$won = txpv_awards_q( $wpdb->prepare(
			"INSERT IGNORE INTO $table (dup_key, category, nominee_text, nominee_id, lang, created_at) VALUES (%s, %s, %s, " . ( $nominee_id ? (int) $nominee_id : 'NULL' ) . ', %s, %s)',
			$dup, $category, $nominee, $lang, gmdate( 'Y-m-d H:i:s' )
		) );
		txpv_awards_q( 'COMMIT' );
	} catch ( Throwable $e ) {
		txpv_awards_rollback();
		return $fail( 'error', 500 );
	}
	if ( 1 !== (int) $won ) {
		return $fail( 'duplicate', 409 );
	}
	$response = new WP_REST_Response( array_merge( array( 'ok' => true ), $nominee_id ? array( 'votes' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table WHERE nominee_id = %d", $nominee_id ) ) ) : array() ), 200 );
	$response->header( 'Cache-Control', 'no-store' );
	return $response;
}

/** Two TEST nominees per category, approved, in the test table only (none added if some exist). */
function txpv_awards_test_seed() {
	global $wpdb;
	$table = txpv_awards_table( 'test_nominees' );
	if ( (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table" ) > 0 ) {
		return 0;
	}
	$now = gmdate( 'Y-m-d H:i:s' );
	$n   = 0;
	foreach ( TXPV_NOMINATION_CATEGORIES as $category ) {
		foreach ( array( 'A', 'B' ) as $letter ) {
			$n += (int) $wpdb->insert( $table, array( 'category' => $category, 'name_en' => 'TEST – Example ' . $letter, 'name_bg' => 'ТЕСТ – Пример ' . $letter, 'status' => 'approved', 'created_at' => $now ) );
		}
	}
	return $n;
}

/** Empties the two test tables, and nothing else. */
function txpv_awards_test_clear() {
	global $wpdb;
	$wpdb->query( 'DELETE FROM ' . txpv_awards_table( 'test_ballots' ) );
	$wpdb->query( 'DELETE FROM ' . txpv_awards_table( 'test_nominees' ) );
}

function txpv_awards_test_counts() {
	global $wpdb;
	return array(
		'nominees' => (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . txpv_awards_table( 'test_nominees' ) ),
		'votes'    => (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . txpv_awards_table( 'test_ballots' ) ),
	);
}

// ── the import preview's counts (AWARDS_IMPORT=preview), counts only ──

function txpv_awards_preview_count( $run, $results, $matched ) {
	$p = get_option( 'txpv_awards_preview', array() );
	if ( ! is_array( $p ) || ! isset( $p['run'] ) || $p['run'] !== $run ) {
		$p = array( 'run' => $run, 'started' => time(), 'rows' => 0, 'counts' => array(), 'unmatched' => 0 );
	}
	$p['at']    = time();
	$p['rows'] += count( $results );
	foreach ( $results as $i => $r ) {
		$p['counts'][ $r ] = ( isset( $p['counts'][ $r ] ) ? (int) $p['counts'][ $r ] : 0 ) + 1;
		if ( 'inserted' === $r && empty( $matched[ $i ] ) ) {
			$p['unmatched']++;
		}
	}
	update_option( 'txpv_awards_preview', $p, false );
}

// ── the cache check ──

function txpv_awards_probe_key() {
	return hash_hmac( 'sha256', 'txpv-probe-v1', wp_salt( 'nonce' ) );
}

function txpv_awards_probe( WP_REST_Request $request ) {
	unset( $request );
	$at       = sprintf( '%.3f', microtime( true ) );
	$n        = bin2hex( random_bytes( 8 ) );
	$response = new WP_REST_Response( array( 'ok' => true, 'at' => $at, 'n' => $n, 'sig' => hash_hmac( 'sha256', "$at|$n", txpv_awards_probe_key() ) ), 200 );
	txpv_awards_cache_headers( $response, 'no-store' );
	return $response;
}

/**
 * The browser's two answers from the probe (Diagnostics runs it in the administrator's browser, as a
 * visitor without cookies, so it passes any CDN or page cache): genuine, fresh, different, and no
 * cache marked them as a hit. Returns array( state, text ).
 */
function txpv_awards_probe_verdict( $json ) {
	$list = json_decode( (string) $json, true );
	if ( ! is_array( $list ) || 2 !== count( $list ) ) {
		return array( 'fail', 'Not run: run the checks from this page in a browser with JavaScript on.' );
	}
	$seen = array();
	foreach ( $list as $one ) {
		$body = is_array( $one ) && isset( $one['body'] ) && is_string( $one['body'] ) ? json_decode( $one['body'], true ) : null;
		if ( ! is_array( $body ) || ! isset( $body['at'], $body['n'], $body['sig'] ) || ! is_string( $body['at'] ) || ! is_string( $body['n'] ) || ! is_string( $body['sig'] )
			|| ! hash_equals( hash_hmac( 'sha256', $body['at'] . '|' . $body['n'], txpv_awards_probe_key() ), $body['sig'] ) ) {
			return array( 'fail', 'The answer did not come from this site as sent (a cache or a proxy changed it).' );
		}
		if ( abs( time() - (float) $body['at'] ) > 600 ) {
			return array( 'fail', 'An old answer was served from a cache.' );
		}
		$headers = isset( $one['headers'] ) && is_array( $one['headers'] ) ? $one['headers'] : array();
		foreach ( $headers as $name => $value ) {
			$name  = strtolower( preg_replace( '/[^A-Za-z0-9-]/', '', (string) $name ) );
			$value = substr( preg_replace( '/[^A-Za-z0-9 ,.=:-]/', '', is_scalar( $value ) ? (string) $value : '' ), 0, 60 );
			if ( ( 'age' === $name && (int) $value > 0 ) || ( 'age' !== $name && preg_match( '/\b(hit|stale)\b/i', $value ) ) ) {
				return array( 'fail', 'A cache in front of the site kept the answer (' . $name . ': ' . $value . '). Exclude /wp-json/txpv/ from it.' );
			}
		}
		$seen[] = $body['n'];
	}
	return $seen[0] === $seen[1] ? array( 'fail', 'The same answer came twice: something caches /wp-json/txpv/. Exclude it from the cache.' ) : array( 'ok', 'No cache keeps the answers, so counts cannot stay too high.' );
}

// ── diagnostics ──

/** A second database connection with WordPress's own credentials (the uniqueness check), or null. */
function txpv_awards_diag_connect() {
	if ( ! class_exists( 'mysqli' ) || ! defined( 'DB_HOST' ) || ! defined( 'DB_USER' ) || ! defined( 'DB_PASSWORD' ) || ! defined( 'DB_NAME' ) ) {
		return null;
	}
	$host   = (string) DB_HOST;
	$port   = null;
	$socket = null;
	if ( preg_match( '/^(.*):(\d+)$/', $host, $m ) ) {
		$host = $m[1];
		$port = (int) $m[2];
	} elseif ( preg_match( '/^(.*):(\/.+)$/', $host, $m ) ) {
		$host   = $m[1];
		$socket = $m[2];
	}
	try {
		$c = mysqli_init();
		if ( ! $c ) {
			return null;
		}
		$c->options( MYSQLI_OPT_CONNECT_TIMEOUT, 5 );
		if ( ! @$c->real_connect( '' === $host ? 'localhost' : $host, DB_USER, DB_PASSWORD, DB_NAME, $port, $socket ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
			return null;
		}
		$c->set_charset( 'utf8mb4' );
		return $c;
	} catch ( Throwable $e ) {
		return null;
	}
}

/** A query on the second connection: array( ok, affected rows, error number ). Never throws. */
function txpv_awards_diag_query( $c, $sql ) {
	try {
		$r = $c->query( $sql );
		return array( false !== $r, (int) $c->affected_rows, (int) $c->errno );
	} catch ( Throwable $e ) {
		return array( false, 0, (int) $e->getCode() );
	}
}

/** Transactions on the scratch table: a rolled-back insert must leave nothing. Returns array( state, text ). */
function txpv_awards_diag_transactions() {
	global $wpdb;
	$t = txpv_awards_table( 'diag' );
	$k = bin2hex( random_bytes( 16 ) );
	try {
		txpv_awards_q( 'START TRANSACTION' );
		txpv_awards_q( $wpdb->prepare( "INSERT INTO $t (k, created_at) VALUES (%s, %s)", $k, gmdate( 'Y-m-d H:i:s' ) ) );
		txpv_awards_q( 'ROLLBACK' );
	} catch ( Throwable $e ) {
		txpv_awards_rollback();
		return array( 'fail', 'A transaction could not be run.' );
	}
	$left = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE k = %s", $k ) );
	$wpdb->query( $wpdb->prepare( "DELETE FROM $t WHERE k = %s", $k ) );
	return 0 === $left ? array( 'ok', 'A cancelled write leaves nothing behind.' ) : array( 'fail', 'A cancelled write stayed in the table: the database does not support transactions here.' );
}

/**
 * One vote per key, on the scratch table: a plain repeat is refused by the unique key, and while one
 * connection's insert is not yet committed, a second connection's INSERT IGNORE of the same key waits
 * (and times out after 2 s), then inserts nothing once the first commits. This is what the ledger
 * relies on when two requests for the same person arrive at once. Returns array( state, text ).
 */
function txpv_awards_diag_uniqueness() {
	global $wpdb;
	$t   = txpv_awards_table( 'diag' );
	$now = gmdate( 'Y-m-d H:i:s' );
	$k   = bin2hex( random_bytes( 16 ) );
	$k2  = bin2hex( random_bytes( 16 ) );
	$ins = function ( $key ) use ( $wpdb, $t, $now ) {
		return $wpdb->prepare( "INSERT IGNORE INTO $t (k, created_at) VALUES (%s, %s)", $key, $now );
	};
	try {
		$first  = (int) $wpdb->query( $ins( $k ) );
		$second = (int) $wpdb->query( $ins( $k ) );
		$c      = 1 === $first && 0 === $second ? txpv_awards_diag_connect() : null;
		if ( 1 !== $first || 0 !== $second ) {
			$out = array( 'fail', 'The unique key did not refuse a repeat.' );
		} elseif ( ! $c ) {
			$out = array( 'fail', 'A second database connection could not be opened, so simultaneous votes could not be tested.' );
		} else {
			txpv_awards_diag_query( $c, 'SET SESSION innodb_lock_wait_timeout = 2' );
			txpv_awards_q( 'START TRANSACTION' );
			txpv_awards_q( $ins( $k2 ) );
			list( $ok, $rows, $errno ) = txpv_awards_diag_query( $c, $ins( $k2 ) );
			txpv_awards_q( 'COMMIT' );
			list( $ok2, $rows2 ) = txpv_awards_diag_query( $c, $ins( $k2 ) );
			$c->close();
			if ( $ok && $rows > 0 ) {
				$out = array( 'fail', 'Two connections stored the same key: one vote per person is not guaranteed.' );
			} elseif ( $ok ) {
				$out = array( 'fail', 'The second connection did not wait for the first one\'s unfinished write (no row locking).' );
			} elseif ( 1205 !== $errno ) {
				$out = array( 'fail', 'The second connection failed with an unexpected error (' . $errno . ').' );
			} elseif ( ! $ok2 || 0 !== $rows2 ) {
				$out = array( 'fail', 'After the first write was committed, the second connection could still store the same key.' );
			} else {
				$out = array( 'ok', 'A repeat is refused, and of two simultaneous writes only one is stored.' );
			}
		}
	} catch ( Throwable $e ) {
		txpv_awards_rollback();
		$out = array( 'fail', 'The check could not run on the database.' );
	}
	$wpdb->query( $wpdb->prepare( "DELETE FROM $t WHERE k IN (%s, %s)", $k, $k2 ) );
	return $out;
}

/** The database server: MySQL ≥ 5.6 or MariaDB ≥ 10.1, and utf8mb4. Returns array( state, text ). */
function txpv_awards_diag_server() {
	global $wpdb;
	$version = (string) $wpdb->get_var( 'SELECT VERSION()' );
	$maria   = false !== stripos( $version, 'mariadb' );
	$number  = preg_match( '/^(\d+\.\d+(?:\.\d+)?)/', $version, $m ) ? $m[1] : '0';
	$name    = ( $maria ? 'MariaDB ' : 'MySQL ' ) . $number;
	if ( ! version_compare( $number, $maria ? '10.1' : '5.6', '>=' ) ) {
		return array( 'fail', $name . ' is older than ' . ( $maria ? 'MariaDB 10.1' : 'MySQL 5.6' ) . '.' );
	}
	return false !== stripos( $wpdb->get_charset_collate(), 'utf8mb4' ) ? array( 'ok', $name . ', utf8mb4.' ) : array( 'fail', $name . ', but the tables are not utf8mb4 (Cyrillic and other characters may be lost).' );
}

/**
 * Every check. $db_tests: also the write tests on the scratch table. $probe: the browser's cache
 * answers (null: the last stored verdict). Each check: id => array( label, state ok|warn|fail, text,
 * gate (mandatory for Live), critical (suspends votes when it fails) ).
 */
function txpv_awards_checks( $db_tests = true, $probe = null, $force_ready = false ) {
	global $wpdb;
	$config = txpv_nom_config();
	$stats  = txpv_queue_stats();
	$ready  = txpv_awards_ready() || ( $force_ready && ! txpv_awards_schema_problems() );
	$checks = array();
	$add    = function ( $id, $label, $result, $gate, $critical ) use ( &$checks ) {
		$checks[ $id ] = array( $label, $result[0], $result[1], $gate, $critical );
	};
	$add( 'server', 'Database server', txpv_awards_diag_server(), true, true );
	$install = get_option( 'txpv_awards_install', array() );
	$probs   = $ready ? txpv_awards_schema_problems() : ( is_array( $install ) && ! empty( $install['problems'] ) ? $install['problems'] : array( 'the tables are not created yet' ) );
	$add( 'tables', 'Vote tables (columns, unique keys, InnoDB)', $probs ? array( 'fail', implode( '; ', array_slice( $probs, 0, 4 ) ) . '.' ) : array( 'ok', 'All six tables are complete, on InnoDB.' ), true, true );
	$engine = $stats ? txpv_awards_engine( txpv_queue_table() ) : null;
	$add( 'queue', 'Queue table engine', null !== $engine && 'innodb' === strtolower( $engine ) ? array( 'ok', 'InnoDB: a vote and its queue item are written together.' ) : array( 'fail', 'The queue table is ' . ( null === $engine ? 'missing or unknown' : $engine ) . ', not InnoDB: a vote and its queue item cannot be written together, so the vote tables stay unused and nominations are stored as in 2.2.23. Convert it below (“Convert the queue table”).' ), true, true );
	if ( $db_tests && $ready ) {
		$add( 'transactions', 'Transactions', txpv_awards_diag_transactions(), true, true );
		$add( 'uniqueness', 'One vote per person and category', txpv_awards_diag_uniqueness(), true, true );
	} else {
		$add( 'transactions', 'Transactions', array( 'fail', 'Not run (the vote tables are not ready).' ), true, true );
		$add( 'uniqueness', 'One vote per person and category', array( 'fail', 'Not run (the vote tables are not ready).' ), true, true );
	}
	$add( 'key', 'Hashing key', strlen( $config['secret'] ) < 32 ? array( 'fail', 'The shared secret is not set.' ) : ( txpv_awards_key_ok( $config ) ? array( 'ok', 'Matches the shared secret.' ) : array( 'fail', 'Does not match the shared secret: repeat votes could not be recognised.' ) ), true, true );
	$add( 'nominations', 'Homepage nominations', 'live' === $config['mode'] && txpv_queue_ready( $config ) ? array( 'ok', 'Live and storing.' ) : array( 'fail', 'Nominations are not Live, so no vote can be sent.' ), true, false );
	$pull = $stats ? (int) $stats['last_pull'] : 0;
	$add( 'collection', 'Apps Script collection', $pull && time() - $pull <= TXPV_AWARDS_PULL_MAX ? array( 'ok', 'Last collection ' . wp_date( 'd.m.Y H:i', $pull ) . '.' ) : array( 'fail', $pull ? 'Last collection ' . wp_date( 'd.m.Y H:i', $pull ) . ', over 30 minutes ago. Votes are kept and wait; check the Apps Script trigger.' : 'The Apps Script has never collected.' ), true, false );
	$stuck  = $stats ? (int) $stats['counts']['stuck'] : 0;
	$oldest = $stats ? (int) $stats['oldest'] : 0;
	$add( 'sync', 'Spreadsheet sync', 0 === $stuck && ( ! $oldest || time() - $oldest <= TXPV_AWARDS_WAIT_MAX ) ? array( 'ok', ( $stats ? (int) $stats['waiting'] : 0 ) . ' waiting, none stuck.' ) : array( 'fail', $stuck . ' stuck; oldest waiting since ' . ( $oldest ? wp_date( 'd.m.Y H:i', $oldest ) : '—' ) . '. Votes are kept and retried.' ), true, false );
	// votes received by this plugin must have their key in the queue (what 2.2.22 checks repeats
	// against after a rollback); imported history whose queue rows were deleted earlier is only
	// reported: 2.2.22 never refused those people either (the spreadsheet marks their repeats)
	$orphans = $ready && $stats ? $wpdb->get_results( 'SELECT b.source = \'import\' AS imported, COUNT(*) AS n FROM ' . txpv_awards_table( 'ballots' ) . ' b WHERE NOT EXISTS (SELECT 1 FROM ' . txpv_queue_table() . ' q WHERE q.dup_key = b.dup_key) GROUP BY b.source = \'import\'', ARRAY_A ) : array();
	$lost = array( 0, 0 );
	foreach ( (array) $orphans as $o ) { $lost[ $o['imported'] ? 1 : 0 ] += (int) $o['n']; }
	$add( 'rollback', 'Rollback safety', $lost[0] ? array( 'fail', $lost[0] . ' votes received here have no key in the queue: after a rollback those people could vote again. Restore the queue from a backup (Backup tab).' )
		: ( $lost[1] ? array( 'ok', 'Every vote received here is also in the queue. ' . $lost[1] . ' imported earlier votes are not (their queue history was deleted before 2.3.0): after a rollback, the spreadsheet marks their repeats, as before.' )
		: array( 'ok', 'Every vote\'s key is also in the queue, so an older plugin still refuses repeat voters.' ) ), true, false );
	$r = get_option( 'txpv_awards_reconcile', array() );
	if ( ! is_array( $r ) || empty( $r['at'] ) ) {
		$recon = array( 'fail', 'The history has not been imported and checked yet.' );
	} elseif ( empty( $r['clean'] ) ) {
		$recon = array( 'fail', 'The last spreadsheet check found differences (see Spreadsheet check).' );
	} elseif ( ! txpv_awards_reconciled() ) {
		$recon = array( 'fail', 'An import ran after the last check: wait for the next check.' );
	} elseif ( time() - (int) $r['at'] > TXPV_AWARDS_FRESH ) {
		$recon = array( 'fail', 'The last clean check is over 24 hours old.' );
	} else {
		$recon = array( 'ok', 'Clean, ' . wp_date( 'd.m.Y H:i', (int) $r['at'] ) . '.' );
	}
	$add( 'reconcile', 'History import and spreadsheet check', $recon, true, false );
	$test = $ready ? txpv_awards_test_counts() : array( 'nominees' => 0, 'votes' => 0 );
	$add( 'testdata', 'Test data', 0 === $test['nominees'] + $test['votes'] ? array( 'ok', 'None.' ) : array( 'fail', $test['nominees'] . ' test nominees and ' . $test['votes'] . ' test votes: delete them before going Live.' ), true, false );
	if ( null === $probe ) {
		$stored = get_option( 'txpv_awards_probe', array() );
		$cache  = is_array( $stored ) && ! empty( $stored['at'] ) && time() - (int) $stored['at'] <= TXPV_AWARDS_DIAG_MAX ? array( $stored['state'], $stored['text'] ) : array( 'fail', 'Not run in the last hour: press "Run all checks".' );
	} else {
		$cache = txpv_awards_probe_verdict( $probe );
		update_option( 'txpv_awards_probe', array( 'at' => time(), 'state' => $cache[0], 'text' => $cache[1] ), false );
	}
	$add( 'cache', 'No cache keeps the results', $cache, true, false );
	$add( 'closing', 'Closing time', get_option( 'txpv_awards_close', 0 ) ? array( 'ok', 'Set.' ) : array( 'warn', 'Not set: voting stays open until a closing time is set or the Awards are switched off.' ), false, false );
	if ( $ready ) {
		$empty = 0;
		foreach ( txpv_awards_snapshot() as $list ) {
			$empty += $list ? 0 : 1;
		}
		$add( 'nominees', 'Approved nominees', 0 === $empty ? array( 'ok', 'Every category has at least one.' ) : array( 'warn', $empty . ' categories have no approved nominee yet.' ), false, false );
	}
	return $checks;
}

/** Runs the checks, stores the states, and suspends on a critical failure (or keeps the results as verified). */
function txpv_awards_run_checks( $probe = null ) {
	$checks = txpv_awards_checks( true, $probe );
	$states = array();
	$ok     = true;
	foreach ( $checks as $id => $c ) {
		$states[ $id ] = $c[1];
		$ok            = $ok && ( ! $c[4] || 'ok' === $c[1] );
	}
	// the results themselves (labels, states, texts: counts and dates only) for the Diagnostics tab
	update_option( 'txpv_awards_diag', array( 'at' => time(), 'states' => $states, 'checks' => $checks ), false );
	if ( txpv_awards_ready() ) {
		if ( ! $ok ) {
			txpv_awards_suspend( 'diagnostics' );
		} elseif ( ! txpv_awards_suspended() ) {
			txpv_awards_keep_verified();
		}
	}
	return $checks;
}

/** Every mandatory check passed. */
function txpv_awards_gate_open( $checks ) {
	foreach ( $checks as $c ) {
		if ( $c[3] && 'ok' !== $c[1] ) {
			return false;
		}
	}
	return true;
}

/** Go Live: every mandatory check again, now; only then the activation record and Live. Returns a notice. */
function txpv_awards_go_live( $probe = null ) {
	if ( txpv_awards_suspended() ) {
		return array( 'error', 'Not Live: new votes are suspended. Resume them first.' );
	}
	$checks = txpv_awards_run_checks( $probe );
	if ( ! txpv_awards_gate_open( $checks ) ) {
		return array( 'error', 'Not Live: a mandatory check did not pass (see the list). Nothing was changed.' );
	}
	$states = array();
	foreach ( $checks as $id => $c ) {
		$states[ $id ] = $c[1];
	}
	update_option( 'txpv_awards_live', array( 'at' => time(), 'states' => $states ), false );
	if ( ! defined( 'TXPV_AWARDS_MODE' ) ) {
		update_option( 'txpv_awards_mode', 'live', false );
	}
	txpv_awards_keep_verified();
	txpv_awards_bump();
	delete_transient( 'txpv_awards_republish_tried' );
	txpv_awards_republish();
	return 'live' === txpv_awards_mode()
		? array( 'success', 'The Awards are Live. The page and the header link appear within a minute.' )
		: array( 'warning', 'Every check passed and was recorded, but TXPV_AWARDS_MODE in wp-config.php is not "live", so the Awards stay as set there.' );
}

/** Resume after a suspension: only when every critical check passes now. Returns a notice. */
function txpv_awards_resume() {
	if ( ! txpv_awards_suspended() ) {
		return array( 'info', 'Votes are not suspended.' );
	}
	$checks = txpv_awards_checks( true, null );
	foreach ( $checks as $c ) {
		if ( $c[4] && 'ok' !== $c[1] ) {
			return array( 'error', 'Still suspended: a critical check failed (see the list).' );
		}
	}
	delete_option( 'txpv_awards_suspended' );
	delete_transient( 'txpv_awards_write_errors' );
	txpv_awards_keep_verified();
	txpv_awards_bump();
	return array( 'success', 'Votes and nominations are accepted again. Every stored vote was kept.' );
}

// ── backup: download, check, restore (adds only what is missing) ──

/** The tables in a backup, and the columns that say a row is already there. */
function txpv_awards_backup_spec() {
	return array(
		'nominees' => array( txpv_awards_table( 'nominees' ), array( 'id' ) ),
		'aliases'  => array( txpv_awards_table( 'aliases' ), array( 'category', 'name_key' ) ),
		'ballots'  => array( txpv_awards_table( 'ballots' ), array( 'dup_key' ) ),
		'queue'    => array( txpv_queue_table(), array( 'uid' ) ),
	);
}

/**
 * The backup file: one line of plain JSON (format, time, plugin version, row counts, checksum, key
 * fingerprint; no data), then the tables, encrypted and authenticated with a key derived from the
 * shared secret. The ledger holds hashes, not emails, and the queue's emails are sealed already; the
 * file is a second lock, so a copy on someone's computer reveals nothing without the secret.
 */
function txpv_awards_backup_build( $config ) {
	global $wpdb;
	$tables = array();
	$counts = array();
	foreach ( txpv_awards_backup_spec() as $name => $spec ) {
		$tables[ $name ] = (array) $wpdb->get_results( "SELECT * FROM {$spec[0]} ORDER BY id", ARRAY_A );
		$counts[ $name ] = count( $tables[ $name ] );
	}
	$about = array( 'created' => gmdate( 'Y-m-d\TH:i:s\Z' ), 'plugin' => TXPV_VERSION, 'counts' => $counts, 'keyId' => txpv_awards_key_id( $config ) );
	$plain = wp_json_encode( array( 'about' => $about, 'tables' => $tables ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	$nonce = random_bytes( 24 );
	$head  = array( 'format' => TXPV_AWARDS_BACKUP ) + $about + array( 'sha256' => hash( 'sha256', $plain ) );
	return wp_json_encode( $head ) . "\n" . base64_encode( $nonce . sodium_crypto_secretbox( $plain, $nonce, txpv_queue_key( $config, 'backup' ) ) ) . "\n";
}

/** Opens and checks a backup file: array( 'ok' => true, head, tables ) or array( 'ok' => false, error ). */
function txpv_awards_backup_read( $config, $text ) {
	$parts = explode( "\n", trim( (string) $text ), 2 );
	$head  = json_decode( $parts[0], true );
	if ( 2 !== count( $parts ) || ! is_array( $head ) || ! isset( $head['format'], $head['sha256'], $head['counts'] ) || ! in_array( $head['format'], array( TXPV_AWARDS_BACKUP, 'TXPV-AWARDS-BACKUP-1' ), true ) || ! is_array( $head['counts'] ) ) {
		return array( 'ok' => false, 'error' => 'This is not a TravelX Awards backup file.' );
	}
	$raw   = base64_decode( trim( $parts[1] ), true );
	$plain = false;
	if ( false !== $raw && strlen( $raw ) > 24 ) {
		try {
			$plain = txpv_nom_open_any( $config, 'backup', $raw ); // 2.3.2: a backup made before the secret was replaced too
		} catch ( Throwable $e ) {
			$plain = false;
		}
	}
	if ( false === $plain ) {
		return array( 'ok' => false, 'error' => 'The file could not be opened: it was changed, or it was made with another shared secret.' );
	}
	if ( ! hash_equals( (string) $head['sha256'], hash( 'sha256', $plain ) ) ) {
		return array( 'ok' => false, 'error' => 'The file\'s checksum does not match: it is damaged.' );
	}
	$data = json_decode( $plain, true );
	if ( ! is_array( $data ) || ! isset( $data['tables'] ) || ! is_array( $data['tables'] ) ) {
		return array( 'ok' => false, 'error' => 'The file is damaged.' );
	}
	// format 2: the readable header must say what the encrypted part says (time, plugin, counts, key)
	$head['genuineHeader'] = false;
	if ( TXPV_AWARDS_BACKUP === $head['format'] ) {
		$about = isset( $data['about'] ) && is_array( $data['about'] ) ? $data['about'] : null;
		foreach ( array( 'created', 'plugin', 'counts', 'keyId' ) as $k ) {
			if ( null === $about || ! array_key_exists( $k, $about ) || ! array_key_exists( $k, $head ) || $about[ $k ] !== $head[ $k ] ) {
				return array( 'ok' => false, 'error' => 'The file\'s header was changed.' );
			}
		}
		$head['genuineHeader'] = true;
	}
	foreach ( array_keys( txpv_awards_backup_spec() ) as $name ) {
		if ( ! isset( $data['tables'][ $name ], $head['counts'][ $name ] ) || ! is_array( $data['tables'][ $name ] ) || count( $data['tables'][ $name ] ) !== (int) $head['counts'][ $name ] ) {
			return array( 'ok' => false, 'error' => 'The file is incomplete (' . $name . ').' );
		}
	}
	return array( 'ok' => true, 'head' => $head, 'tables' => $data['tables'] );
}

/** Whether a backup row is already here, by its table's key; null if the row is malformed. */
function txpv_awards_backup_exists( $table, $keys, $row ) {
	global $wpdb;
	$where = array();
	foreach ( $keys as $k ) {
		if ( ! isset( $row[ $k ] ) || ! is_scalar( $row[ $k ] ) || '' === (string) $row[ $k ] ) {
			return null;
		}
		$where[] = $wpdb->prepare( "$k = %s", (string) $row[ $k ] );
	}
	return (bool) $wpdb->get_var( "SELECT COUNT(*) FROM $table WHERE " . implode( ' AND ', $where ) );
}

/**
 * Compares a backup with the database and, with $apply, adds the rows that are missing. It never
 * changes or deletes a row: votes made after the backup stay, and every key already here stays, so
 * duplicate prevention can only get stronger. Per table: in the file, here already, missing, added, malformed.
 */
function txpv_awards_backup_merge( $tables, $apply ) {
	global $wpdb;
	$out = array();
	foreach ( txpv_awards_backup_spec() as $name => $spec ) {
		list( $table, $keys ) = $spec;
		$cols = array();
		foreach ( (array) $wpdb->get_results( "SHOW COLUMNS FROM $table", ARRAY_A ) as $c ) {
			$cols[] = $c['Field'];
		}
		$res = array( 'file' => 0, 'here' => 0, 'missing' => 0, 'added' => 0, 'bad' => 0 );
		foreach ( $tables[ $name ] as $row ) {
			$res['file']++;
			$exists = is_array( $row ) ? txpv_awards_backup_exists( $table, $keys, $row ) : null;
			if ( null === $exists ) {
				$res['bad']++;
				continue;
			}
			if ( $exists ) {
				$res['here']++;
				continue;
			}
			$res['missing']++;
			if ( ! $apply ) {
				continue;
			}
			$names  = array();
			$values = array();
			// a nominee keeps its ID (votes point to it); a queue item keeps its own if no other row has
			// taken it (2.3.1), otherwise it gets a new one; other rows get new ones
			$keep_id = 'nominees' === $name || ( 'queue' === $name && isset( $row['id'] ) && is_scalar( $row['id'] ) && ctype_digit( (string) $row['id'] )
				&& null === $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $table WHERE id = %d", (int) $row['id'] ) ) );
			foreach ( $row as $k => $v ) {
				// unknown columns are left out
				if ( ! in_array( $k, $cols, true ) || ( 'id' === $k && ! $keep_id ) || ! ( null === $v || is_scalar( $v ) ) ) {
					continue;
				}
				$names[]  = $k;
				$values[] = null === $v ? 'NULL' : $wpdb->prepare( '%s', (string) $v );
			}
			$res['added'] += (int) $wpdb->query( "INSERT IGNORE INTO $table (" . implode( ', ', $names ) . ') VALUES (' . implode( ', ', $values ) . ')' );
		}
		$out[ $name ] = $res;
	}
	if ( $apply ) {
		txpv_awards_bump();
	}
	return $out;
}

// the download, before any output of the admin page
add_action( 'admin_init', function () {
	if ( 'POST' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) || ! isset( $_POST['txpv_awards_backup_download'] ) ) {
		return;
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'You are not allowed to download the Awards backup.' );
	}
	check_admin_referer( 'txpv_awards_backup_download' );
	$config = txpv_nom_config();
	// 2.3.1: also while only the queue table keeps the vote tables unused (the backup comes before its conversion)
	if ( txpv_awards_schema_problems() || ! txpv_queue_stats() || strlen( $config['secret'] ) < 32 || ! function_exists( 'sodium_crypto_secretbox' ) ) {
		wp_die( 'The backup is not possible yet: the vote tables or the shared secret are missing.' );
	}
	$file = txpv_awards_backup_build( $config );
	$head = json_decode( strtok( $file, "\n" ), true );
	update_option( 'txpv_awards_backup_last', array( 'at' => time(), 'counts' => $head['counts'] ), false );
	nocache_headers();
	header( 'Content-Type: application/octet-stream' );
	header( 'Content-Disposition: attachment; filename="travelx-awards-backup-' . gmdate( 'Ymd-His' ) . '.txpvbak"' );
	header( 'Content-Length: ' . strlen( $file ) );
	header( 'X-Content-Type-Options: nosniff' );
	echo $file; // phpcs:ignore WordPress.Security.EscapeOutput -- a file download
	exit;
} );

// ── admin: Diagnostics, Import preview and Backup tabs ──

/** The rollout buttons (Diagnostics and Backup tabs). Returns notices; results for the page in $GLOBALS. */
function txpv_awards_rollout_actions() {
	if ( 'POST' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) || ! isset( $_POST['txpv_awards_rollout'] ) ) {
		return array();
	}
	$action = (string) $_POST['txpv_awards_rollout'];
	if ( ! in_array( $action, array( 'run_checks', 'go_live', 'resume', 'test_seed', 'test_clear', 'backup_check', 'backup_restore', 'queue_migrate', 'rotate_secret' ), true ) ) {
		return array( array( 'error', 'Unknown action.' ) );
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		return array( array( 'error', 'You are not allowed to change the Awards.' ) );
	}
	check_admin_referer( 'txpv_awards_rollout_' . $action );
	$probe = isset( $_POST['probe'] ) ? (string) wp_unslash( $_POST['probe'] ) : '';
	if ( 'run_checks' === $action ) {
		$GLOBALS['txpv_awards_checks'] = txpv_awards_run_checks( $probe );
		return array( array( txpv_awards_gate_open( $GLOBALS['txpv_awards_checks'] ) ? 'success' : 'warning', txpv_awards_gate_open( $GLOBALS['txpv_awards_checks'] ) ? 'Every mandatory check passed.' : 'Not every mandatory check passed (see the list).' ) );
	}
	if ( 'go_live' === $action ) {
		$notice                        = txpv_awards_go_live( $probe );
		$GLOBALS['txpv_awards_checks'] = txpv_awards_checks( false, null );
		return array( $notice );
	}
	if ( 'queue_migrate' === $action ) {
		$file = isset( $_FILES['backup']['tmp_name'], $_FILES['backup']['size'] ) && is_uploaded_file( $_FILES['backup']['tmp_name'] ) && $_FILES['backup']['size'] <= 64 * 1048576 ? (string) file_get_contents( $_FILES['backup']['tmp_name'] ) : '';
		$GLOBALS['txpv_queue_migration'] = txpv_queue_migrate( $file, ! empty( $_POST['confirm'] ) );
		return array( array( $GLOBALS['txpv_queue_migration']['state'], $GLOBALS['txpv_queue_migration']['message'] ) );
	}
	if ( 'rotate_secret' === $action ) {
		$GLOBALS['txpv_secret_rotation'] = txpv_nom_rotate_secret( ! empty( $_POST['confirm'] ) );
		return array( array( $GLOBALS['txpv_secret_rotation']['state'], $GLOBALS['txpv_secret_rotation']['message'] ) );
	}
	if ( 'resume' === $action ) {
		return array( txpv_awards_resume() );
	}
	if ( in_array( $action, array( 'test_seed', 'test_clear' ), true ) ? ! txpv_awards_ready() : (bool) txpv_awards_schema_problems() ) {
		return array( array( 'error', 'The vote tables are not ready.' ) );
	}
	if ( 'test_seed' === $action ) {
		$n = txpv_awards_test_seed();
		return array( array( 'info', $n ? $n . ' TEST nominees created (test tables only).' : 'Test nominees exist already.' ) );
	}
	if ( 'test_clear' === $action ) {
		txpv_awards_test_clear();
		return array( array( 'info', 'All test nominees and test votes deleted. Real votes were not touched.' ) );
	}
	// backup_check, backup_restore: the uploaded file, checked every time
	$file = isset( $_FILES['backup']['tmp_name'], $_FILES['backup']['size'] ) && is_uploaded_file( $_FILES['backup']['tmp_name'] ) && $_FILES['backup']['size'] <= 64 * 1048576 ? (string) file_get_contents( $_FILES['backup']['tmp_name'] ) : '';
	if ( '' === $file ) {
		return array( array( 'error', 'Choose the backup file (.txpvbak) first.' ) );
	}
	$read = txpv_awards_backup_read( txpv_nom_config(), $file );
	if ( ! $read['ok'] ) {
		return array( array( 'error', 'Backup: ' . $read['error'] ) );
	}
	$apply = 'backup_restore' === $action;
	if ( $apply && empty( $_POST['confirm'] ) ) {
		return array( array( 'error', 'Tick the box to confirm the restore.' ) );
	}
	$GLOBALS['txpv_awards_backup'] = array( 'head' => $read['head'], 'merge' => txpv_awards_backup_merge( $read['tables'], $apply ), 'applied' => $apply );
	if ( $apply ) {
		// the check after the restore: nothing may be missing any more
		$GLOBALS['txpv_awards_backup']['after'] = txpv_awards_backup_merge( $read['tables'], false );
	}
	return array( array( 'info', $apply ? 'Restore finished: see the result below.' : 'The backup file is genuine and complete: see the comparison below.' ) );
}

function txpv_awards_form( $action, $label, $class = 'secondary', $probe = false, $extra = '' ) {
	echo '<form method="post" style="display:inline-block;margin:0 8px 8px 0"' . ( $probe ? ' data-txpv-probe="' . esc_url( rest_url( 'txpv/v1/awards-probe' ) ) . '"' : '' ) . '>';
	wp_nonce_field( 'txpv_awards_rollout_' . $action );
	echo '<input type="hidden" name="txpv_awards_rollout" value="' . esc_attr( $action ) . '">' . ( $probe ? '<input type="hidden" name="probe" value="">' : '' ) . $extra; // phpcs:ignore WordPress.Security.EscapeOutput -- our own markup
	echo '<button class="button button-' . esc_attr( $class ) . '">' . esc_html( $label ) . '</button></form>';
}

function txpv_awards_admin_diagnostics() {
	global $wpdb;
	$mode = txpv_awards_mode();
	$s    = txpv_awards_suspended();
	echo '<div class="txpv-box"><h2>Status</h2><ul style="list-style:disc;margin-left:20px">';
	echo '<li>Voting: <strong>' . esc_html( strtoupper( $mode ) ) . '</strong>' . ( 'live' === txpv_awards_configured_mode() && 'live' !== $mode ? ' (set to Live, but the checks have not passed: acts as Off)' : '' ) . '</li>';
	if ( $s && ! txpv_awards_ready() ) {
		echo '<li><span class="txpv-bad">A suspension is recorded</span> (' . esc_html( TXPV_AWARDS_REASONS[ $s['reason'] ] ) . '). The vote tables are not in use, so homepage nominations are stored as in 2.2.23 and are not affected. It is lifted automatically once the vote tables pass every critical check.</li>';
		$s = null;
	}
	echo '<li>' . ( $s ? '<span class="txpv-bad">New votes and nominations are suspended</span> since ' . esc_html( wp_date( 'd.m.Y H:i', (int) $s['at'] ) ) . ': ' . esc_html( TXPV_AWARDS_REASONS[ $s['reason'] ] ) . ' Stored votes are kept; the page shows the last verified results.' : '<span class="txpv-ok">Votes and nominations are accepted.</span>' ) . '</li>';
	$d = get_option( 'txpv_awards_diag', array() );
	echo '<li>Last check run: ' . ( is_array( $d ) && ! empty( $d['at'] ) ? esc_html( wp_date( 'd.m.Y H:i', (int) $d['at'] ) ) : 'never' ) . '</li></ul>';
	txpv_awards_form( 'run_checks', 'Run all checks', 'primary', true );
	if ( 'live' !== $mode ) {
		txpv_awards_form( 'go_live', 'Go Live (runs every check again)', 'secondary', true );
	}
	if ( $s ) {
		txpv_awards_form( 'resume', 'Resume votes (runs the critical checks again)' );
	}
	echo '<p class="description">The checks take a few seconds. They write and remove a test row in a scratch table only; no vote, nominee or queue item is touched.</p>';
	$shown = isset( $GLOBALS['txpv_awards_checks'] ) ? $GLOBALS['txpv_awards_checks'] : ( is_array( $d ) && ! empty( $d['checks'] ) && is_array( $d['checks'] ) ? $d['checks'] : null );
	if ( $shown ) {
		echo isset( $GLOBALS['txpv_awards_checks'] ) ? '' : '<p class="description">The results of the last run (' . esc_html( wp_date( 'd.m.Y H:i', (int) $d['at'] ) ) . '). Run the checks again for the current state.</p>';
		echo '<table class="widefat striped" style="margin-top:12px"><thead><tr><th style="width:30px"></th><th>Check</th><th>Result</th><th>Needed for Live</th></tr></thead><tbody>';
		$icons = array( 'ok' => '✅', 'warn' => '⚠️', 'fail' => '❌' );
		foreach ( $shown as $c ) {
			if ( ! is_array( $c ) || ! isset( $c[4], $icons[ $c[1] ] ) ) {
				continue;
			}
			echo '<tr><td>' . esc_html( $icons[ $c[1] ] ) . '</td><td><strong>' . esc_html( $c[0] ) . '</strong>' . ( $c[4] ? '<br><small>critical: a failure suspends new votes</small>' : '' ) . '</td><td>' . esc_html( $c[2] ) . '</td><td>' . ( $c[3] ? 'yes' : 'no' ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}
	echo '</div>';
	txpv_queue_migrate_box();
	txpv_site_security_box();

	$test   = txpv_awards_ready() ? txpv_awards_test_counts() : array( 'nominees' => 0, 'votes' => 0 );
	$real   = txpv_awards_ballot_count();
	$queued = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . txpv_queue_table() );
	echo '<div class="txpv-box"><h2>Preview and test data</h2>';
	echo '<p>The preview is the Awards page for logged-in administrators only, with TEST nominees. In <strong>Test</strong> mode you can vote there; test votes are kept in separate tables and never reach the real counts, the repeat-vote records, the queue or the spreadsheet.</p>';
	echo '<p>Test data: <strong>' . (int) $test['nominees'] . '</strong> nominees, <strong>' . (int) $test['votes'] . '</strong> votes. Real data (for comparing before and after a test): <strong>' . (int) $real . '</strong> votes, <strong>' . (int) $queued . '</strong> queue items.</p>';
	txpv_awards_form( 'test_seed', 'Create test nominees' );
	txpv_awards_form( 'test_clear', 'Delete all test data', 'secondary', false );
	echo '<p><a class="button" target="_blank" rel="noopener" href="' . esc_url( home_url( '/' . TXPV_SLUG . '/awards/' ) ) . '">Preview the Awards page (EN)</a> <a class="button" target="_blank" rel="noopener" href="' . esc_url( home_url( '/' . TXPV_SLUG . '/bg/awards/' ) ) . '">Preview (BG)</a></p></div>';
}

function txpv_awards_admin_import_preview() {
	$p = get_option( 'txpv_awards_preview', array() );
	echo '<div class="txpv-box"><h2>Import preview (read-only)</h2>';
	if ( ! is_array( $p ) || empty( $p['at'] ) ) {
		echo '<p>No preview yet. In the Apps Script, set the script property AWARDS_IMPORT to <code>preview</code> and run importAwardsHistory. Nothing is written by a preview.</p></div>';
		return;
	}
	$labels = array(
		'inserted'   => 'New votes an import would add (counted, or not counted for rows marked rejected or duplicate)',
		'exists'     => 'Already imported',
		'updated'    => 'Already imported, status changed in the sheet',
		'linked'     => 'Votes made on this site, found in the sheet',
		'superseded' => 'Votes made on this site where the sheet has an earlier row (the earlier row counts)',
		'conflict'   => 'Conflicts: the sheet has a later row for a vote made here (STOP: decide before importing)',
		'repeat'     => 'Repeated rows in the sheet (not counted)',
		'invalid'    => 'Invalid rows (STOP if above 0: check them first)',
		'error'      => 'Errors',
	);
	echo '<p>' . esc_html( wp_date( 'd.m.Y H:i', (int) $p['at'] ) ) . ', ' . (int) $p['rows'] . ' rows read.</p><table class="widefat striped"><tbody>';
	foreach ( $labels as $k => $label ) {
		$n = isset( $p['counts'][ $k ] ) ? (int) $p['counts'][ $k ] : 0;
		echo '<tr><th style="width:70%">' . esc_html( $label ) . '</th><td>' . ( in_array( $k, array( 'conflict', 'invalid', 'error' ), true ) && $n ? '<span class="txpv-bad">' . $n . '</span>' : $n ) . '</td></tr>';
	}
	echo '<tr><th>New votes whose name matches no nominee yet (they count, but are not public until matched)</th><td>' . (int) $p['unmatched'] . '</td></tr></tbody></table></div>';
}

function txpv_awards_admin_backup() {
	$last = get_option( 'txpv_awards_backup_last', array() );
	echo '<div class="txpv-box"><h2>Download a backup</h2><p>One file with every vote, nominee, spelling and queue item. It is encrypted with the shared secret: without it the file cannot be read. Keep it where only the organisers can reach it, and delete it after the Awards are over.</p>';
	echo '<form method="post">';
	wp_nonce_field( 'txpv_awards_backup_download' );
	echo '<button class="button button-primary" name="txpv_awards_backup_download" value="1">Download backup</button></form>';
	if ( is_array( $last ) && ! empty( $last['at'] ) ) {
		echo '<p>Last download: ' . esc_html( wp_date( 'd.m.Y H:i', (int) $last['at'] ) ) . ' (' . (int) $last['counts']['ballots'] . ' votes, ' . (int) $last['counts']['queue'] . ' queue items).</p>';
	}
	echo '</div><div class="txpv-box"><h2>Check or restore a backup</h2><p><strong>Check</strong> opens the file and compares it with the site; it changes nothing. <strong>Restore</strong> only adds what is missing here. It never changes or deletes a row, so votes made after the backup stay, and nobody can vote twice because of it.</p>';
	foreach ( array( 'backup_check' => 'Check the file', 'backup_restore' => 'Restore missing rows' ) as $action => $label ) {
		echo '<form method="post" enctype="multipart/form-data" style="margin:0 0 12px">';
		wp_nonce_field( 'txpv_awards_rollout_' . $action );
		echo '<input type="hidden" name="txpv_awards_rollout" value="' . esc_attr( $action ) . '"><input type="file" name="backup" accept=".txpvbak"> ';
		echo 'backup_restore' === $action ? '<label><input type="checkbox" name="confirm" value="1"> I checked this file first and want to add its missing rows</label> ' : '';
		echo '<button class="button">' . esc_html( $label ) . '</button></form>';
	}
	$b = isset( $GLOBALS['txpv_awards_backup'] ) ? $GLOBALS['txpv_awards_backup'] : null;
	if ( $b ) {
		echo '<p>File made ' . esc_html( (string) $b['head']['created'] ) . ' by plugin ' . esc_html( (string) $b['head']['plugin'] ) . '.</p><table class="widefat striped"><thead><tr><th>Table</th><th>In the file</th><th>Here already</th><th>Missing here</th>' . ( $b['applied'] ? '<th>Added</th><th>Missing after the restore</th>' : '' ) . '<th>Unreadable rows</th></tr></thead><tbody>';
		foreach ( $b['merge'] as $name => $r ) {
			echo '<tr><td>' . esc_html( $name ) . '</td><td>' . (int) $r['file'] . '</td><td>' . (int) $r['here'] . '</td><td>' . (int) $r['missing'] . '</td>' . ( $b['applied'] ? '<td>' . (int) $r['added'] . '</td><td>' . ( 0 === (int) $b['after'][ $name ]['missing'] ? '<span class="txpv-ok">0</span>' : '<span class="txpv-bad">' . (int) $b['after'][ $name ]['missing'] . '</span>' ) . '</td>' : '' ) . '<td>' . (int) $r['bad'] . '</td></tr>';
		}
		echo '</tbody></table><p class="description">Nothing was changed or deleted' . ( $b['applied'] ? '; only missing rows were added' : '' ) . '.</p>';
	}
	echo '</div>';
}

/** The browser half of the cache check: two answers from the probe, as a visitor without cookies. */
function txpv_awards_probe_script() {
	echo "<script>
document.addEventListener('submit', function (e) {
  var f = e.target; if (!f.matches('[data-txpv-probe]') || f.dataset.done) return
  e.preventDefault()
  var url = f.getAttribute('data-txpv-probe'), names = ['age', 'x-cache', 'x-cache-status', 'cf-cache-status', 'x-litespeed-cache', 'x-proxy-cache', 'x-sucuri-cache', 'x-qc-cache']
  var one = function () {
    return fetch(url, { credentials: 'omit', cache: 'no-store' }).then(function (r) {
      return r.text().then(function (body) { var h = {}; names.forEach(function (n) { var v = r.headers.get(n); if (v !== null) h[n] = v }); return { body: body, headers: h } })
    })
  }
  var finish = function (list) { f.querySelector('input[name=probe]').value = list ? JSON.stringify(list) : ''; f.dataset.done = '1'; f.submit() }
  f.querySelector('button').disabled = true
  one().then(function (a) { return new Promise(function (ok) { setTimeout(ok, 1500) }).then(one).then(function (b) { finish([a, b]) }) }).catch(function () { finish(null) })
})
</script>";
}

// ── the queue table's conversion to InnoDB (2.3.1) ───────────────────

const TXPV_QUEUE_MIGRATE_BACKUP_MAX = 3600; // the backup file given with the conversion: at most 1 hour old

/** True while the queue table is being converted: the Apps Script collects nothing, the cleanup waits. */
function txpv_queue_migrating() {
	return (bool) get_transient( 'txpv_queue_migrating' );
}

/**
 * The queue table as it is: every row (by ID), its indexes and its next ID. Rows split into the
 * columns no request changes after the insert (compared exactly) and the delivery state, which an
 * Apps Script confirmation already on its way may still change (held items only).
 */
function txpv_queue_snapshot() {
	global $wpdb;
	$table = txpv_queue_table();
	// (the encrypted entry is removed when the spreadsheet confirms an item, so it counts as delivery state)
	$fixed = array( 'id', 'uid', 'category', 'lang', 'dup_key', 'is_test', 'created_at' );
	$rows  = array();
	foreach ( (array) $wpdb->get_results( "SELECT * FROM $table ORDER BY id", ARRAY_A ) as $r ) {
		$f = array();
		foreach ( $fixed as $c ) {
			$f[ $c ] = isset( $r[ $c ] ) ? (string) $r[ $c ] : null;
		}
		$m = $r;
		foreach ( $fixed as $c ) {
			unset( $m[ $c ] );
		}
		$rows[ (string) $r['id'] ] = array( 'fixed' => hash( 'sha256', wp_json_encode( $f ) ), 'state' => array_map( function ( $v ) { return null === $v ? null : (string) $v; }, $m ) );
	}
	$indexes = array();
	foreach ( (array) $wpdb->get_results( "SHOW INDEX FROM $table", ARRAY_A ) as $i ) {
		$indexes[] = $i['Key_name'] . ':' . (int) $i['Seq_in_index'] . ':' . strtolower( $i['Column_name'] ) . ':' . (int) $i['Non_unique'];
	}
	sort( $indexes );
	$next = $wpdb->get_var( $wpdb->prepare( 'SELECT AUTO_INCREMENT FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s', $table ) );
	return array( 'rows' => $rows, 'indexes' => $indexes, 'next' => null === $next ? null : (int) $next, 'engine' => txpv_awards_engine( $table ) );
}

/** What differs between two snapshots, beyond new rows and the delivery state of items held before; empty if nothing. */
function txpv_queue_snapshot_diff( $before, $after ) {
	$out = array();
	foreach ( $before['rows'] as $id => $r ) {
		if ( ! isset( $after['rows'][ $id ] ) ) {
			$out[] = "item $id is missing";
			continue;
		}
		if ( $after['rows'][ $id ]['fixed'] !== $r['fixed'] ) {
			$out[] = "item $id changed";
		} elseif ( $after['rows'][ $id ]['state'] !== $r['state'] && empty( $r['state']['lease_id'] ) ) {
			$out[] = "item $id changed its delivery state";
		}
	}
	if ( $after['indexes'] !== $before['indexes'] ) {
		$out[] = 'the indexes differ';
	}
	$max = $before['rows'] ? max( array_map( 'intval', array_keys( $before['rows'] ) ) ) : 0;
	if ( null !== $after['next'] && $after['next'] <= $max ) {
		$out[] = 'the next item ID would repeat an existing one';
	}
	return array_slice( $out, 0, 10 );
}

/**
 * Converts the queue table to InnoDB, in place (ALTER TABLE … ENGINE=InnoDB, ALGORITHM=COPY,
 * LOCK=SHARED), never by dropping or recreating it. Only with:
 *   - the Awards Off, and a backup file made in the last hour that is genuine and from which no row is missing here;
 *   - the database's own answer that it can: the same statement on an empty copy of the table first
 *     (same engine, options and indexes), which also proves the ALTER and CREATE privileges.
 * During it: one conversion at a time (a database lock); the Apps Script collects nothing; the
 * cleanup waits; new nominations keep being accepted (they wait the few milliseconds of the copy,
 * which allows reads but no writes). After it: every row, ID, index, key, payload and delivery
 * state is compared with before. A refused statement changes nothing (MariaDB's ALTER is atomic).
 * Returns array( state, message, details ).
 */
function txpv_queue_migrate( $file, $confirmed ) {
	global $wpdb;
	$fail = function ( $message, $details = array() ) {
		return array( 'state' => 'error', 'message' => $message, 'details' => $details );
	};
	$table  = txpv_queue_table();
	$engine = txpv_queue_stats() ? txpv_awards_engine( $table ) : null;
	if ( null === $engine ) {
		return $fail( 'The queue table was not found. Nothing was changed.' );
	}
	$verify_only = 'innodb' === strtolower( $engine );
	if ( $verify_only && ! get_option( 'txpv_queue_migration_failed' ) ) {
		return array( 'state' => 'info', 'message' => 'The queue table is already InnoDB. Nothing was changed.', 'details' => array() );
	}
	if ( ! $confirmed ) {
		return $fail( 'Tick the box to confirm. Nothing was changed.' );
	}
	if ( 'off' !== txpv_awards_configured_mode() ) {
		return $fail( 'Switch the Awards to Off first (Voting tab). Nothing was changed.' );
	}
	// 1. the backup: genuine, at most an hour old, and nothing in it missing here
	if ( '' === $file ) {
		return $fail( 'Choose the backup file you have just downloaded (.txpvbak). Nothing was changed.' );
	}
	$read = txpv_awards_backup_read( txpv_nom_config(), $file );
	if ( ! $read['ok'] ) {
		return $fail( 'Backup: ' . $read['error'] . ' Nothing was changed.' );
	}
	if ( empty( $read['head']['genuineHeader'] ) ) {
		return $fail( 'This backup was made by 2.3.0: its time cannot be confirmed. Download a new one, then try again. Nothing was changed.' );
	}
	$made = strtotime( (string) $read['head']['created'] );
	if ( ! $made || time() - $made > TXPV_QUEUE_MIGRATE_BACKUP_MAX || $made > time() + 300 ) {
		return $fail( 'The backup file is more than an hour old. Download a new one, then try again. Nothing was changed.' );
	}
	$plan = txpv_awards_backup_merge( $read['tables'], false );
	foreach ( $plan as $name => $r ) {
		if ( $r['missing'] || $r['bad'] ) {
			return $fail( "The backup does not match this site ($name: {$r['missing']} rows missing here, {$r['bad']} unreadable). Restore them first (Backup tab), or download a new backup. Nothing was changed." );
		}
	}
	// 2. one conversion at a time
	if ( 1 !== (int) $wpdb->get_var( "SELECT GET_LOCK('txpv_queue_migrate', 0)" ) ) {
		return $fail( 'A conversion is already running. Wait a minute and look again. Nothing was changed.' );
	}
	set_transient( 'txpv_queue_migrating', time(), 300 );
	try {
		if ( $verify_only ) {
			// after an unverified conversion and a restore from the backup: every row of the file is here
			// again (checked above), so the table is complete; the indexes are checked as for a conversion
			$problems = txpv_awards_table_problems( $table, array( 'id', 'uid', 'category', 'lang', 'payload', 'dup_key', 'is_test', 'status', 'created_at', 'lease_id', 'lease_until', 'attempts', 'delivered_at', 'outcome' ), array( array( 'uid' ) ), 'queue' );
			if ( $problems ) {
				return $fail( 'The queue table still has a problem: ' . implode( '; ', $problems ) . '. Send this to the developer.' );
			}
			delete_option( 'txpv_queue_migration_failed' );
			return txpv_queue_migrate_done( 'The queue table is complete again (every row of the backup is in it).' );
		}
		// 3. the same statement on an empty copy: options, privileges and the server's support
		$scratch = $wpdb->prefix . 'txpv_queue_migtest';
		$wpdb->query( "DROP TABLE IF EXISTS $scratch" ); // our own scratch copy only, never the queue
		if ( false === $wpdb->query( "CREATE TABLE $scratch LIKE $table" ) ) {
			return $fail( 'The database refused to make an empty test copy of the queue table (' . $wpdb->last_error . '). The WordPress database user may lack the CREATE or ALTER privilege. Nothing was changed; ask the host.' );
		}
		$options = null;
		$refused = array();
		// Aria's own table options (TRANSACTIONAL, PAGE_CHECKSUM) mean nothing to InnoDB: if the plain
		// statement is refused because of them, they are reset to the default with it
		foreach ( array( '', ', TRANSACTIONAL=DEFAULT, PAGE_CHECKSUM=DEFAULT' ) as $extra ) {
			if ( false !== $wpdb->query( "ALTER TABLE $scratch ENGINE=InnoDB$extra, ALGORITHM=COPY, LOCK=SHARED" ) && 'innodb' === strtolower( (string) txpv_awards_engine( $scratch ) ) ) {
				$options = $extra;
				break;
			}
			$refused[] = $wpdb->last_error;
		}
		$wpdb->query( "DROP TABLE IF EXISTS $scratch" );
		if ( null === $options ) {
			return $fail( 'The database refused the conversion on the empty test copy (' . implode( ' / ', array_filter( $refused ) ) . '). Nothing was changed on the queue table. Send this message to the developer.' );
		}
		// 4. before, the conversion, after
		$before = txpv_queue_snapshot();
		$wpdb->query( 'SET SESSION lock_wait_timeout = 10' ); // never queue the site's requests behind a long wait
		$done  = false !== $wpdb->query( "ALTER TABLE $table ENGINE=InnoDB$options, ALGORITHM=COPY, LOCK=SHARED" );
		$error = $wpdb->last_error;
		$after = txpv_queue_snapshot();
		$diff  = txpv_queue_snapshot_diff( $before, $after );
		$inno  = 'innodb' === strtolower( (string) $after['engine'] );
		if ( ! $done || ! $inno ) {
			$state = $diff ? ' The comparison found: ' . implode( '; ', $diff ) . '. Check the queue with the backup (Backup tab → Check the file).' : ' Every queue item is as it was.';
			return $fail( 'The database refused the conversion (' . ( $error ? $error : 'the engine is still ' . $after['engine'] ) . '). The queue table is unchanged and nominations go on as before.' . $state );
		}
		if ( $diff ) {
			// converted, but not as it was: the vote tables stay unused until the backup is restored
			update_option( 'txpv_queue_migration_failed', array( 'at' => time(), 'diff' => $diff ), false );
			return $fail( 'STOP: the queue table is InnoDB now, but the comparison found: ' . implode( '; ', $diff ) . '. Nominations go on as before. Restore the missing rows from the backup you used (Backup tab), then press “Convert the queue table” again with the same file to verify.', $diff );
		}
		return txpv_queue_migrate_done( 'The queue table is InnoDB now. ' . count( $before['rows'] ) . ' items checked: every ID, key, payload, delivery state and index is as before.' . ( count( $after['rows'] ) > count( $before['rows'] ) ? ' ' . ( count( $after['rows'] ) - count( $before['rows'] ) ) . ' new nominations arrived meanwhile and were kept.' : '' ) );
	} finally {
		delete_transient( 'txpv_queue_migrating' );
		$wpdb->query( "SELECT RELEASE_LOCK('txpv_queue_migrate')" );
	}
}

/** After a verified conversion: the vote tables are checked again, and used only if every critical check passes. */
function txpv_queue_migrate_done( $message ) {
	delete_transient( 'txpv_awards_install_tried' );
	txpv_awards_install();
	if ( txpv_awards_ready() ) {
		return array( 'state' => 'success', 'message' => $message . ' Every critical check passed: the vote tables are in use, and nominations are stored in them too.', 'details' => array() );
	}
	$i = get_option( 'txpv_awards_install', array() );
	return array( 'state' => 'warning', 'message' => $message . ' The vote tables are not in use yet (' . implode( '; ', isset( $i['problems'] ) ? (array) $i['problems'] : array() ) . '). Nominations are stored as in 2.2.23. Run all checks and send the list to the developer.', 'details' => array() );
}

/** The Diagnostics tab's box for the conversion, shown while the queue table is not InnoDB or the last conversion was not verified. */
function txpv_queue_migrate_box() {
	$engine = txpv_queue_stats() ? txpv_awards_engine( txpv_queue_table() ) : null;
	$failed = get_option( 'txpv_queue_migration_failed' );
	if ( null === $engine || ( 'innodb' === strtolower( $engine ) && ! $failed ) ) {
		return;
	}
	echo '<div class="txpv-box"><h2>Convert the queue table</h2>';
	echo '<p>The queue table (every nomination waiting for the spreadsheet, and the record of earlier ones) is <strong>' . esc_html( $engine ) . '</strong>. The vote tables need it on <strong>InnoDB</strong>, so that a vote and its queue item are always written together. Until then the vote tables stay unused and nominations are stored exactly as in 2.2.23.</p>';
	echo '<p>The conversion keeps the same table and every item in it: IDs, keys, encrypted entries and delivery states. It takes a moment. During it the Apps Script collects nothing (it takes everything on its next run), and new nominations wait that moment and are then stored.</p>';
	echo '<ol><li>Voting tab: the Awards are <strong>Off</strong>.</li><li>Backup tab: <strong>Download backup</strong>, then <strong>Check the file</strong>: 0 missing everywhere.</li><li>Here: choose that file, tick the box, press the button. The file must be less than an hour old.</li></ol>';
	echo '<form method="post" enctype="multipart/form-data">';
	wp_nonce_field( 'txpv_awards_rollout_queue_migrate' );
	echo '<input type="hidden" name="txpv_awards_rollout" value="queue_migrate"><input type="file" name="backup" accept=".txpvbak"> ';
	echo '<label><input type="checkbox" name="confirm" value="1"> I downloaded and checked this backup just now</label> ';
	echo '<button class="button button-primary">' . ( $failed ? 'Verify the queue table again' : 'Convert the queue table to InnoDB' ) . '</button></form>';
	$m = isset( $GLOBALS['txpv_queue_migration'] ) ? $GLOBALS['txpv_queue_migration'] : null;
	if ( $m && $m['details'] ) {
		echo '<ul style="list-style:disc;margin-left:20px">';
		foreach ( $m['details'] as $d ) {
			echo '<li>' . esc_html( $d ) . '</li>';
		}
		echo '</ul>';
	}
	echo '</div>';
}

// ── bulk mapping of typed names (2.3.2) ──────────────────────────────
//
// The names typed in the homepage form, grouped into proposed nominees in one list. The
// administrator reviews every row (new nominee, add to an existing one, exclude as a test entry,
// or leave for later; the official names; approve or not) and applies them together. Nothing
// changes until "Apply"; then everything is applied in one transaction, or nothing. Votes are
// never deleted or changed, except which nominee they count for; the number of votes is compared
// before and after.

const TXPV_AWARDS_EXCLUDED = 'Excluded entries (not public)';
const TXPV_AWARDS_BULK_MAX = 120; // rows in one form (well below PHP's max_input_vars)
const TXPV_AWARDS_TRANSLIT = array(
	'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'е' => 'e', 'ж' => 'zh', 'з' => 'z', 'и' => 'i', 'й' => 'y',
	'к' => 'k', 'л' => 'l', 'м' => 'm', 'н' => 'n', 'о' => 'o', 'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't', 'у' => 'u',
	'ф' => 'f', 'х' => 'h', 'ц' => 'ts', 'ч' => 'ch', 'ш' => 'sh', 'щ' => 'sht', 'ъ' => 'a', 'ь' => 'y', 'ю' => 'yu', 'я' => 'ya',
);

/** A name as compared for the proposals: lower case, Latin letters, no punctuation, no legal form (ЕООД, Ltd…). */
function txpv_awards_loose( $text ) {
	$t = function_exists( 'mb_strtolower' ) ? mb_strtolower( (string) $text, 'UTF-8' ) : strtolower( (string) $text );
	$t = strtr( $t, TXPV_AWARDS_TRANSLIT );
	$t = (string) preg_replace( '/[\p{P}\p{S}]+/u', ' ', $t );
	$t = (string) preg_replace( '/(^|\s)(eood|ood|ead|ad|et|ltd|llc|gmbh|the)(?=\s|$)/u', ' ', $t );
	return trim( (string) preg_replace( '/\s+/u', ' ', $t ) );
}

/** An obvious test entry: "test", "тест 2", "asdf", a single character, only digits, one repeated character. */
function txpv_awards_looks_test( $loose ) {
	$len = function_exists( 'mb_strlen' ) ? mb_strlen( $loose, 'UTF-8' ) : strlen( $loose );
	return $len < 2 || (bool) preg_match( '/^[\d\s]+$/', $loose ) || (bool) preg_match( '/^(.)\1+$/u', str_replace( ' ', '', $loose ) )
		|| (bool) preg_match( '/^(test(ing)?|tests?|tst|proba|asdf?|asdfg?h?|qwe(rty)?|xxx+|abc|na|n a|none|nyama|nishto|wordpress (connection|queue) test)( ?\d+)?$/', $loose );
}

/** Two loose names close enough to propose them as one nominee (a typo or a missing letter). */
function txpv_awards_close( $a, $b ) {
	if ( $a === $b ) {
		return true;
	}
	$min = min( strlen( $a ), strlen( $b ) );
	return $min >= 6 && strlen( $a ) <= 255 && strlen( $b ) <= 255 && levenshtein( $a, $b ) <= max( 1, intdiv( $min, 8 ) );
}

/**
 * The proposals: per category, the typed names without a nominee, grouped. Each group: its
 * spellings (name_key, text, counted votes, all votes), the proposed action ('new', 'existing',
 * 'exclude'), the existing nominee it matches, and the proposed official name.
 */
function txpv_awards_bulk_proposals() {
	global $wpdb;
	$b      = txpv_awards_table( 'ballots' );
	$names  = (array) $wpdb->get_results( "SELECT category, name_key, MIN(nominee_text) AS sample, MIN(id) AS first, COUNT(*) AS votes, SUM(CASE WHEN state = 'counted' THEN 1 ELSE 0 END) AS counted FROM $b WHERE nominee_id IS NULL GROUP BY category, name_key ORDER BY category, counted DESC, sample", ARRAY_A );
	$known  = array(); // category => loose name => nominee ID
	$listed = array(); // category => nominee rows (for the select)
	foreach ( (array) $wpdb->get_results( 'SELECT id, category, name_en, name_bg, status FROM ' . txpv_awards_table( 'nominees' ) . " WHERE status <> 'merged' ORDER BY name_en", ARRAY_A ) as $n ) {
		$listed[ $n['category'] ][] = $n;
		foreach ( array( $n['name_en'], $n['name_bg'] ) as $text ) {
			if ( '' !== (string) $text && TXPV_AWARDS_EXCLUDED !== $text ) {
				$known[ $n['category'] ][ txpv_awards_loose( $text ) ] = (int) $n['id'];
			}
		}
	}
	foreach ( (array) $wpdb->get_results( 'SELECT category, name_text, nominee_id FROM ' . txpv_awards_table( 'aliases' ), ARRAY_A ) as $a ) {
		$row = txpv_awards_nominee( (int) $a['nominee_id'] );
		if ( $row && 'merged' !== $row['status'] && TXPV_AWARDS_EXCLUDED !== $row['name_en'] ) {
			$known[ $a['category'] ][ txpv_awards_loose( $a['name_text'] ) ] = (int) $row['id'];
		}
	}
	$groups = array();
	foreach ( $names as $n ) {
		$loose = txpv_awards_loose( $n['sample'] );
		$spell = array( 'key' => $n['name_key'], 'text' => $n['sample'], 'counted' => (int) $n['counted'], 'votes' => (int) $n['votes'], 'first' => (int) $n['first'], 'loose' => $loose );
		$test  = txpv_awards_looks_test( $loose );
		$found = null;
		foreach ( $groups as $i => $g ) {
			if ( $g['category'] !== $n['category'] || $g['test'] !== $test ) {
				continue;
			}
			foreach ( $g['spellings'] as $s ) {
				if ( txpv_awards_close( $s['loose'], $loose ) ) {
					$found = $i;
					break 2;
				}
			}
		}
		if ( null === $found ) {
			$groups[] = array( 'category' => $n['category'], 'test' => $test, 'spellings' => array( $spell ) );
		} else {
			$groups[ $found ]['spellings'][] = $spell;
		}
	}
	foreach ( $groups as $i => $g ) {
		$match = 0;
		foreach ( $g['spellings'] as $s ) {
			foreach ( isset( $known[ $g['category'] ] ) ? $known[ $g['category'] ] : array() as $loose => $id ) {
				if ( ! $match && ! $g['test'] && txpv_awards_close( $loose, $s['loose'] ) ) {
					$match = $id;
				}
			}
		}
		usort( $groups[ $i ]['spellings'], function ( $x, $y ) {
			return $y['counted'] - $x['counted'] ?: ( $y['votes'] - $x['votes'] ?: $x['first'] - $y['first'] ); // the most votes, then the first typed
		} );
		$groups[ $i ]['counted']  = array_sum( array_column( $g['spellings'], 'counted' ) );
		$groups[ $i ]['action']   = $g['test'] ? 'exclude' : ( $match ? 'existing' : 'new' );
		$groups[ $i ]['existing'] = $match;
		$groups[ $i ]['name']     = $groups[ $i ]['spellings'][0]['text'];
	}
	usort( $groups, function ( $x, $y ) {
		return strcmp( $x['category'], $y['category'] ) ?: ( $x['test'] - $y['test'] ?: ( $y['counted'] - $x['counted'] ?: $x['spellings'][0]['first'] - $y['spellings'][0]['first'] ) );
	} );
	return array( 'groups' => $groups, 'nominees' => $listed );
}

/** The hidden nominee of a category that test entries are attached to (made on first use). */
function txpv_awards_excluded_nominee( $category ) {
	global $wpdb;
	$n  = txpv_awards_table( 'nominees' );
	$id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $n WHERE category = %s AND name_en = %s AND status = 'hidden' ORDER BY id LIMIT 1", $category, TXPV_AWARDS_EXCLUDED ) );
	if ( ! $id ) {
		$now = gmdate( 'Y-m-d H:i:s' );
		txpv_awards_q( $wpdb->prepare( "INSERT INTO $n (category, name_en, name_bg, status, created_at, updated_at) VALUES (%s, %s, '', 'hidden', %s, %s)", $category, TXPV_AWARDS_EXCLUDED, $now, $now ) );
		$id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(id) FROM $n WHERE category = %s AND name_en = %s", $category, TXPV_AWARDS_EXCLUDED ) );
	}
	return txpv_awards_nominee_row( $id );
}

/**
 * Applies the reviewed rows, all or nothing. $rows: each array( category, keys (name_keys),
 * action ('new', 'exclude', 'skip' or a nominee ID), en, bg, approve ). Returns array( type, message ).
 */
function txpv_awards_bulk_apply( $rows ) {
	global $wpdb;
	$b    = txpv_awards_table( 'ballots' );
	$n    = txpv_awards_table( 'nominees' );
	$plan = array();
	foreach ( (array) $rows as $i => $r ) {
		$r        = is_array( $r ) ? $r : array();
		$action   = isset( $r['action'] ) ? (string) $r['action'] : 'skip';
		$category = isset( $r['category'] ) ? (string) $r['category'] : '';
		$keys     = isset( $r['keys'] ) && is_array( $r['keys'] ) ? array_values( array_unique( array_map( 'strval', $r['keys'] ) ) ) : array();
		if ( 'skip' === $action ) {
			continue;
		}
		$line = 'Row ' . ( (int) $i + 1 ) . ': ';
		if ( ! in_array( $category, TXPV_NOMINATION_CATEGORIES, true ) || ! $keys || array_filter( $keys, function ( $k ) { return ! preg_match( '/^[0-9a-f]{64}$/', $k ); } ) ) {
			return array( 'error', $line . 'the row is incomplete. Nothing was changed; reload the page.' );
		}
		$p = array( 'category' => $category, 'keys' => $keys, 'action' => $action, 'approve' => ! empty( $r['approve'] ), 'line' => $line );
		if ( 'new' === $action ) {
			$p['en'] = txpv_awards_clean_name( isset( $r['en'] ) ? $r['en'] : '' );
			$p['bg'] = txpv_awards_clean_name( isset( $r['bg'] ) ? $r['bg'] : '', false );
			if ( null === $p['en'] || null === $p['bg'] ) {
				return array( 'error', $line . 'the English name is required, and each name may have at most 150 characters. Nothing was changed.' );
			}
		} elseif ( 'exclude' !== $action ) {
			$row = ctype_digit( $action ) ? txpv_awards_nominee_row( (int) $action ) : null;
			if ( ! $row || 'merged' === $row['status'] || $row['category'] !== $category ) {
				return array( 'error', $line . 'choose a nominee of the same category. Nothing was changed.' );
			}
			$p['row'] = $row;
		}
		$plan[] = $p;
	}
	if ( ! $plan ) {
		return array( 'info', 'Nothing to apply: every row was left for later.' );
	}
	$count  = function () use ( $wpdb, $b ) {
		$r = (array) $wpdb->get_results( "SELECT COUNT(*) AS a, SUM(CASE WHEN state = 'counted' THEN 1 ELSE 0 END) AS c FROM $b", ARRAY_A );
		return $r ? (int) $r[0]['a'] . '/' . (int) $r[0]['c'] : '';
	};
	$before = $count();
	$done   = array( 'created' => 0, 'approved' => 0, 'spellings' => 0, 'votes' => 0, 'excluded' => 0 );
	$now    = gmdate( 'Y-m-d H:i:s' );
	try {
		txpv_awards_q( 'START TRANSACTION' );
		foreach ( $plan as $p ) {
			if ( 'new' === $p['action'] ) {
				txpv_awards_q( $wpdb->prepare( "INSERT INTO $n (category, name_en, name_bg, status, created_at, updated_at) VALUES (%s, %s, %s, %s, %s, %s)", $p['category'], $p['en'], $p['bg'], $p['approve'] ? 'approved' : 'pending', $now, $now ) );
				$row = txpv_awards_nominee_row( (int) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(id) FROM $n WHERE category = %s AND name_en = %s", $p['category'], $p['en'] ) ) );
				$done['created']++;
				$done['approved'] += $p['approve'] ? 1 : 0;
			} elseif ( 'exclude' === $p['action'] ) {
				$row = txpv_awards_excluded_nominee( $p['category'] );
			} else {
				$row = $p['row'];
				if ( $p['approve'] && 'pending' === $row['status'] ) {
					txpv_awards_q( $wpdb->prepare( "UPDATE $n SET status = 'approved', updated_at = %s WHERE id = %d", $now, (int) $row['id'] ) );
					$done['approved']++;
				}
			}
			foreach ( $p['keys'] as $key ) {
				$text = $wpdb->get_var( $wpdb->prepare( "SELECT nominee_text FROM $b WHERE category = %s AND name_key = %s ORDER BY id LIMIT 1", $p['category'], $key ) );
				if ( null === $text ) {
					throw new RuntimeException( $p['line'] . 'a spelling has no votes any more (reload the page).' );
				}
				list( $ok, $moved, $msg ) = txpv_awards_add_alias( $row, $text, $key );
				if ( ! $ok ) {
					throw new RuntimeException( $p['line'] . $msg );
				}
				$done['spellings']++;
				$done['votes']    += $moved;
				$done['excluded'] += 'exclude' === $p['action'] ? $moved : 0;
			}
			// a new nominee's official names mean it too (as when it is saved on the Nominees tab)
			if ( 'new' === $p['action'] ) {
				foreach ( array_unique( array_filter( array( $p['en'], $p['bg'] ) ) ) as $official ) {
					list( $ok, $moved, $msg ) = txpv_awards_add_alias( $row, $official );
					if ( ! $ok ) {
						throw new RuntimeException( $p['line'] . $msg . ' Choose that nominee instead of "new".' );
					}
					$done['votes'] += $moved;
				}
			}
		}
		if ( $count() !== $before ) {
			throw new RuntimeException( 'the number of votes changed during the change.' );
		}
		txpv_awards_q( 'COMMIT' );
	} catch ( Throwable $e ) {
		txpv_awards_rollback();
		return array( 'error', 'Nothing was changed: ' . ( $e instanceof RuntimeException && 'query failed' !== $e->getMessage() ? $e->getMessage() : 'the database refused the change.' ) );
	}
	txpv_awards_bump();
	return array( 'success', 'Applied. ' . $done['created'] . ' nominees created, ' . $done['approved'] . ' approved; ' . $done['spellings'] . ' spellings mapped; ' . $done['votes'] . ' votes now belong to a nominee (' . $done['excluded'] . ' of them as excluded test entries, not public). The number of votes is unchanged (' . $before . ', all/counted).' );
}

/** The "Bulk mapping" tab: the proposals as one form, nothing applied before "Apply". */
function txpv_awards_admin_bulk( $url ) {
	$p      = txpv_awards_bulk_proposals();
	$groups = array_slice( $p['groups'], 0, TXPV_AWARDS_BULK_MAX );
	echo '<p>Every typed name that does not yet mean a nominee, grouped into proposed nominees. Spellings that differ only in capitals, punctuation, Cyrillic or Latin letters, a legal form (ЕООД, Ltd…) or a typo are proposed together. Obvious test entries are proposed for <strong>' . esc_html( TXPV_AWARDS_EXCLUDED ) . '</strong>: a hidden nominee per category, never public; the votes stay recorded.</p>';
	echo '<p><strong>Nothing changes until you press Apply.</strong> Then every row is applied together, or none. Check each row: the action, the official names (they become public when approved) and "Approve".</p>';
	if ( ! $groups ) {
		echo '<p><strong>Every vote belongs to a nominee.</strong></p>';
		return;
	}
	echo '<form method="post" action="' . esc_url( $url( array( 'tab' => 'bulk' ) ) ) . '">';
	wp_nonce_field( 'txpv_awards_bulk_map' );
	echo '<input type="hidden" name="txpv_awards_action" value="bulk_map">';
	echo '<table class="widefat striped"><thead><tr><th>Award</th><th>Names as typed (counted votes)</th><th>Action</th><th>Official name EN / BG</th><th>Approve (public)</th></tr></thead><tbody>';
	foreach ( $groups as $i => $g ) {
		$f = 'rows[' . (int) $i . ']';
		echo '<tr><td>' . esc_html( TXPV_AWARDS_LABELS[ $g['category'] ] ) . '<input type="hidden" name="' . esc_attr( $f ) . '[category]" value="' . esc_attr( $g['category'] ) . '"></td><td>';
		foreach ( $g['spellings'] as $s ) {
			echo esc_html( $s['text'] ) . ' <span class="count">(' . (int) $s['counted'] . ')</span><input type="hidden" name="' . esc_attr( $f ) . '[keys][]" value="' . esc_attr( $s['key'] ) . '"><br>';
		}
		echo '</td><td><select name="' . esc_attr( $f ) . '[action]" aria-label="Action">';
		$opt = function ( $value, $label, $on ) {
			echo '<option value="' . esc_attr( $value ) . '"' . ( $on ? ' selected' : '' ) . '>' . esc_html( $label ) . '</option>';
		};
		$opt( 'new', 'New nominee', 'new' === $g['action'] );
		foreach ( isset( $p['nominees'][ $g['category'] ] ) ? $p['nominees'][ $g['category'] ] : array() as $n ) {
			if ( TXPV_AWARDS_EXCLUDED !== $n['name_en'] ) {
				$opt( (string) (int) $n['id'], 'Add to: ' . $n['name_en'] . ( 'approved' === $n['status'] ? '' : ' (' . $n['status'] . ')' ), 'existing' === $g['action'] && (int) $n['id'] === $g['existing'] );
			}
		}
		$opt( 'exclude', 'Exclude (test entry, not public)', 'exclude' === $g['action'] );
		$opt( 'skip', 'Leave for later', false );
		echo '</select></td><td><input type="text" name="' . esc_attr( $f ) . '[en]" value="' . esc_attr( $g['name'] ) . '" maxlength="150" aria-label="Official name (EN)" style="width:100%"><br><input type="text" name="' . esc_attr( $f ) . '[bg]" value="' . esc_attr( $g['name'] ) . '" maxlength="150" aria-label="Official name (BG)" style="width:100%"></td>';
		echo '<td><input type="checkbox" name="' . esc_attr( $f ) . '[approve]" value="1"' . ( 'exclude' === $g['action'] ? '' : ' checked' ) . ' aria-label="Approve"></td></tr>';
	}
	echo '</tbody></table>';
	if ( count( $p['groups'] ) > TXPV_AWARDS_BULK_MAX ) {
		echo '<p>' . ( count( $p['groups'] ) - TXPV_AWARDS_BULK_MAX ) . ' more rows appear after these are applied.</p>';
	}
	echo '<p>The official names are only used for "New nominee". An existing nominee keeps its names; "Approve" makes it public if it is waiting for approval.</p>';
	echo '<p><label><input type="checkbox" name="confirm" value="1"> I checked every row</label> <button class="button button-primary">Apply</button></p></form>';
}

// ── replacing the shared secret (2.3.2) ──────────────────────────────
//
// The shared secret is the root of four keys (txpv_queue_key): "pull" signs the requests between
// WordPress and the Apps Script, "seal" encrypts the queued nominations, "backup" encrypts the
// Awards backups, and "dup" makes the duplicate keys (one nomination or vote per email and
// award). The duplicate keys of stored votes cannot be made again (the emails of delivered
// nominations are no longer here), so the replacement keeps that one key exactly as it was
// ("pinned", option txpv_nominations_dup_key) and replaces the rest:
//   - a new secret, made here (64 random characters), shown once to be copied into the Apps Script
//   - every queued nomination still encrypted is encrypted again with the new key, in one transaction
//   - the old "seal" and "backup" keys are kept to read what was encrypted before (old backups)
//   - the old secret itself no longer signs or opens anything
// After it, the Apps Script cannot collect until its SHARED_SECRET is the new one: nominations wait
// in the queue meanwhile, nothing is lost. The duplicate keys, the hashing-key check and every
// vote stay as they are.

const TXPV_SECRET_PREVIOUS = 3; // old keys kept for reading

/** The pinned duplicate key, or null before the first replacement. */
function txpv_nom_dup_key() {
	$b64 = (string) get_option( 'txpv_nominations_dup_key', '' );
	$raw = '' === $b64 ? false : base64_decode( $b64, true );
	return false !== $raw && 32 === strlen( $raw ) ? $raw : null;
}

/** The keys of earlier secrets for one purpose ('seal' or 'backup'), newest first. */
function txpv_nom_previous_keys( $purpose ) {
	$out = array();
	foreach ( (array) get_option( 'txpv_nominations_prev_keys', array() ) as $k ) {
		$raw = is_array( $k ) && isset( $k[ $purpose ] ) ? base64_decode( (string) $k[ $purpose ], true ) : false;
		if ( false !== $raw && 32 === strlen( $raw ) ) {
			$out[] = $raw;
		}
	}
	return $out;
}

/** The secretbox opened with the current key or an earlier one; false if none opens it. */
function txpv_nom_open_any( $config, $purpose, $raw ) {
	if ( strlen( $raw ) <= 24 ) {
		return false;
	}
	foreach ( array_merge( array( txpv_queue_key( $config, $purpose ) ), txpv_nom_previous_keys( $purpose ) ) as $key ) {
		try {
			$plain = sodium_crypto_secretbox_open( substr( $raw, 24 ), substr( $raw, 0, 24 ), $key );
		} catch ( Throwable $e ) {
			$plain = false;
		}
		if ( false !== $plain ) {
			return $plain;
		}
	}
	return false;
}

/** A new shared secret: 64 characters, URL-safe, from 48 random bytes. */
function txpv_nom_new_secret() {
	return rtrim( strtr( base64_encode( random_bytes( 48 ) ), '+/', '-_' ), '=' );
}

/**
 * Replaces the shared secret as described above. Returns array( 'state', 'message', 'secret',
 * 'dupKey' ); 'secret' and 'dupKey' only on success, to be shown once.
 */
function txpv_nom_rotate_secret( $confirmed ) {
	global $wpdb;
	$fail = function ( $m ) {
		return array( 'state' => 'error', 'message' => $m . ' Nothing was changed.', 'secret' => null, 'dupKey' => null );
	};
	$old = txpv_nom_config();
	if ( ! $confirmed ) {
		return $fail( 'Tick the box to confirm.' );
	}
	if ( 'wp-config.php' === $old['secret_source'] ) {
		return $fail( 'The secret is set in wp-config.php (TXPV_NOMINATIONS_SECRET): it can only be changed there.' );
	}
	if ( strlen( $old['secret'] ) < 32 || ! function_exists( 'sodium_crypto_secretbox' ) || ! txpv_queue_stats() ) {
		return $fail( 'The current secret or the queue is not set up.' );
	}
	if ( txpv_awards_ready() && ! txpv_awards_key_ok( $old ) ) {
		return $fail( 'The hashing key does not match the current secret (Diagnostics → Hashing key). Ask the developer.' );
	}
	if ( 1 !== (int) $wpdb->get_var( "SELECT GET_LOCK('txpv_secret_rotate', 0)" ) ) {
		return $fail( 'A replacement is already running.' );
	}
	$table  = txpv_queue_table();
	$secret = txpv_nom_new_secret();
	$new    = array( 'secret' => $secret ) + $old;
	$dup    = txpv_nom_dup_key();
	$dup    = null === $dup ? txpv_queue_key( $old, 'dup' ) : $dup;
	$key_id = txpv_awards_key_id( $old );
	$prev   = array_slice( array_merge( array( array( 'seal' => base64_encode( txpv_queue_key( $old, 'seal' ) ), 'backup' => base64_encode( txpv_queue_key( $old, 'backup' ) ), 'at' => time() ) ), (array) get_option( 'txpv_nominations_prev_keys', array() ) ), 0, TXPV_SECRET_PREVIOUS );
	$moved  = 0;
	$kept   = 0;
	$before = array();
	foreach ( array( 'txpv_nominations_dup_key', 'txpv_nominations_prev_keys', 'txpv_nominations_secret', 'txpv_nominations_secret_saved' ) as $o ) {
		$before[ $o ] = get_option( $o, null );
	}
	try {
		txpv_awards_q( 'START TRANSACTION' );
		foreach ( (array) $wpdb->get_results( "SELECT id, payload FROM $table WHERE payload IS NOT NULL", ARRAY_A ) as $r ) {
			$raw   = base64_decode( (string) $r['payload'], true );
			$plain = false === $raw ? false : txpv_nom_open_any( $old, 'seal', $raw );
			if ( false === $plain ) {
				$kept++; // unreadable already: left as it is
				continue;
			}
			$nonce = random_bytes( 24 );
			$moved += (int) txpv_awards_q( $wpdb->prepare( "UPDATE $table SET payload = %s WHERE id = %d AND payload = %s", base64_encode( $nonce . sodium_crypto_secretbox( $plain, $nonce, txpv_queue_key( $new, 'seal' ) ) ), (int) $r['id'], $r['payload'] ) );
		}
		update_option( 'txpv_nominations_dup_key', base64_encode( $dup ), false );
		update_option( 'txpv_nominations_prev_keys', $prev, false );
		update_option( 'txpv_nominations_secret', $secret, false );
		update_option( 'txpv_nominations_secret_saved', time(), false );
		if ( txpv_awards_key_id( txpv_nom_config() ) !== $key_id ) {
			throw new RuntimeException( 'the duplicate key would change' );
		}
		txpv_awards_q( 'COMMIT' );
	} catch ( Throwable $e ) {
		txpv_awards_rollback();
		$wpdb->query( "SELECT RELEASE_LOCK('txpv_secret_rotate')" );
		// WordPress caches options, and the options table may not take part in the transaction:
		// the earlier values are put back explicitly as well
		foreach ( $before as $o => $v ) {
			null === $v ? delete_option( $o ) : update_option( $o, $v, false );
		}
		return $fail( 'The database refused the change.' );
	}
	$wpdb->query( "SELECT RELEASE_LOCK('txpv_secret_rotate')" );
	update_option( 'txpv_nominations_rotated', array( 'at' => time(), 'queued' => $moved, 'unreadable' => $kept, 'rollback' => TXPV_VERSION ), false );
	return array(
		'state'   => 'success',
		'message' => 'The shared secret was replaced. ' . $moved . ' queued nominations were encrypted again with the new key' . ( $kept ? ' (' . $kept . ' were unreadable already and stay as they were)' : '' ) . '. Duplicate prevention and every vote are unchanged. Until the Apps Script has the new secret it cannot collect; nominations wait in the queue.',
		'secret'  => $secret,
		'dupKey'  => base64_encode( $dup ),
	);
}

/** True if a request's keyId (Apps Script 2.3.2) fits; required once the duplicate key is pinned. */
function txpv_nom_key_id_ok( $config, $data ) {
	$given = isset( $data['keyId'] ) && is_string( $data['keyId'] ) ? $data['keyId'] : null;
	if ( null === $given ) {
		return null === txpv_nom_dup_key();
	}
	return hash_equals( txpv_awards_key_id( $config ), $given );
}

// ── the site security check (2.3.2), read only ───────────────────────

/** The plugins and must-use plugins folders (the tests point them elsewhere). */
function txpv_site_dirs() {
	return apply_filters( 'txpv_site_dirs', array( 'plugins' => defined( 'WP_PLUGIN_DIR' ) ? WP_PLUGIN_DIR : '', 'mu' => defined( 'WPMU_PLUGIN_DIR' ) ? WPMU_PLUGIN_DIR : '' ) );
}

/** A plugin's version from its main file, or null if it is not there. */
function txpv_site_plugin_version( $folder, $file ) {
	$dirs = txpv_site_dirs();
	$path = $dirs['plugins'] . '/' . $folder . '/' . $file;
	$head = is_readable( $path ) ? (string) file_get_contents( $path, false, null, 0, 8192 ) : '';
	return preg_match( '/^[ \t\/*#@]*Version:\s*(\S+)/mi', $head, $m ) ? $m[1] : null;
}

/** What the security check looks at; every part read only. */
function txpv_site_security_facts() {
	global $wpdb;
	$out    = array();
	$since  = '2026-12-05 00:00:00';
	$admins = (array) $wpdb->get_results( $wpdb->prepare( "SELECT u.ID AS id, u.user_login AS login, u.user_registered AS registered FROM {$wpdb->users} u JOIN {$wpdb->usermeta} m ON m.user_id = u.ID WHERE m.meta_key = %s AND m.meta_value LIKE %s ORDER BY u.ID", $wpdb->prefix . 'capabilities', '%administrator%' ), ARRAY_A );
	$out['admins']     = $admins;
	$out['admins_new'] = array_values( array_filter( $admins, function ( $a ) use ( $since ) { return (string) $a['registered'] >= $since; } ) );
	$listed            = function_exists( 'count_users' ) ? count_users() : null;
	$out['admins_wp']  = is_array( $listed ) && isset( $listed['avail_roles']['administrator'] ) ? (int) $listed['avail_roles']['administrator'] : null;
	$dirs              = txpv_site_dirs();
	$mu                = $dirs['mu'];
	$out['mu']         = array();
	foreach ( '' !== $mu && is_dir( $mu ) ? (array) scandir( $mu ) : array() as $f ) {
		if ( '.' !== $f && '..' !== $f ) {
			$out['mu'][] = array( 'name' => $f, 'modified' => gmdate( 'Y-m-d H:i', (int) filemtime( $mu . '/' . $f ) ) );
		}
	}
	$plugins           = $dirs['plugins'];
	$out['cache_ext']  = '' !== $plugins && file_exists( $plugins . '/wp-object-cache-ext' );
	$out['kubio']      = txpv_site_plugin_version( 'kubio', 'plugin.php' );
	$out['kubio']      = null === $out['kubio'] ? txpv_site_plugin_version( 'kubio', 'kubio.php' ) : $out['kubio'];
	$out['kubio_risk'] = null !== $out['kubio'] && version_compare( $out['kubio'], '2.9.5.1', '<' );
	$out['recent']     = array();
	foreach ( '' !== $plugins && is_dir( $plugins ) ? (array) scandir( $plugins ) : array() as $f ) {
		if ( '.' !== $f && '..' !== $f && filemtime( $plugins . '/' . $f ) >= strtotime( $since . ' UTC' ) ) {
			$out['recent'][] = array( 'name' => $f, 'modified' => gmdate( 'Y-m-d H:i', (int) filemtime( $plugins . '/' . $f ) ) );
		}
	}
	return $out;
}

/** The Diagnostics tab's security boxes: the read-only check, and the replacement of the secret. */
function txpv_site_security_box() {
	$f   = txpv_site_security_facts();
	$bad = '<span class="txpv-bad">';
	echo '<div class="txpv-box"><h2>Site security check (read only)</h2>';
	echo '<p>For the Kubio security notice (Kubio ≤ 2.9.5; Patchstack: a site where wp-admin was opened while it was active between 05.12.2026 and 07.12.2026 is to be treated as compromised). This only reads. It is not proof either way: code that took over a site can hide from WordPress itself. A clean result still needs the host\'s check of the files and the database.</p><ul style="list-style:disc;margin-left:20px">';
	echo '<li>Kubio: ' . ( null === $f['kubio'] ? 'not found in the plugins folder' : esc_html( $f['kubio'] ) . ( $f['kubio_risk'] ? ' ' . $bad . '(affected: update to 2.9.5.1 or later)</span>' : ' (not in the affected range)' ) ) . '</li>';
	echo '<li>Administrator accounts in the database: ' . count( $f['admins'] ) . ( null !== $f['admins_wp'] && $f['admins_wp'] !== count( $f['admins'] ) ? ' ' . $bad . '(WordPress lists ' . (int) $f['admins_wp'] . ': an account may be hidden)</span>' : '' ) . '. ';
	foreach ( $f['admins'] as $a ) {
		echo esc_html( $a['login'] ) . ' (since ' . esc_html( substr( (string) $a['registered'], 0, 10 ) ) . ')' . ( in_array( $a, $f['admins_new'], true ) ? ' ' . $bad . 'new since 05.12.2026</span>' : '' ) . '; ';
	}
	echo '</li><li>Folder wp-object-cache-ext in the plugins: ' . ( $f['cache_ext'] ? $bad . 'PRESENT (a known sign of this compromise)</span>' : 'not there' ) . '</li>';
	echo '<li>Must-use plugins (wp-content/mu-plugins): ' . ( $f['mu'] ? $bad . implode( ', ', array_map( function ( $m ) { return esc_html( $m['name'] . ' (' . $m['modified'] . ' UTC)' ); }, $f['mu'] ) ) . '</span>: each must be known to the host or the developer' : 'none' ) . '</li>';
	echo '<li>Plugin folders changed since 05.12.2026: ' . ( $f['recent'] ? esc_html( implode( ', ', array_map( function ( $m ) { return $m['name'] . ' (' . $m['modified'] . ' UTC)'; }, $f['recent'] ) ) ) . ' (updates also change them: compare with what was updated)' : 'none' ) . '</li></ul></div>';

	$config  = txpv_nom_config();
	$rotated = get_option( 'txpv_nominations_rotated', array() );
	echo '<div class="txpv-box"><h2>Replace the shared secret</h2>';
	echo '<p>Makes a new shared secret and switches to it at once. Every vote, the duplicate prevention and the queued nominations are kept: duplicate keys stay as they are, queued nominations are encrypted again with the new key, and backups made before stay readable. The old secret then opens and signs nothing.</p>';
	echo '<p><strong>Only after the site is known to be clean</strong> (the check above and the host\'s): otherwise whoever has the site gets the new secret too.</p>';
	echo '<p><strong>Rollback afterwards: only to 2.3.2 or later.</strong> Older versions (2.3.1, 2.2.23…) make the duplicate keys from the secret itself; with the new secret they would no longer recognise anyone who already voted.</p>';
	echo '<p>Afterwards the Apps Script cannot collect until its script properties have the new values (nominations wait in the queue): <code>SHARED_SECRET</code> = the new secret, and <code>WP_DUP_KEY</code> = the duplicate key shown with it. Both are shown once.</p>';
	if ( is_array( $rotated ) && ! empty( $rotated['at'] ) ) {
		echo '<p>Last replaced: ' . esc_html( wp_date( 'd.m.Y H:i', (int) $rotated['at'] ) ) . '. <strong>Roll back only to ' . esc_html( isset( $rotated['rollback'] ) ? (string) $rotated['rollback'] : '2.3.2' ) . ' or later.</strong></p>';
	}
	if ( 'wp-config.php' === $config['secret_source'] ) {
		echo '<p>The secret is set in wp-config.php: it can only be changed there.</p></div>';
		return;
	}
	$r = isset( $GLOBALS['txpv_secret_rotation'] ) ? $GLOBALS['txpv_secret_rotation'] : null;
	if ( $r && $r['secret'] ) {
		echo '<p><strong>Copy these now; they are not shown again.</strong> Apps Script → Project Settings → Script properties:</p><table class="form-table" role="presentation"><tbody>';
		echo '<tr><th>SHARED_SECRET</th><td><input type="text" readonly class="large-text code" value="' . esc_attr( $r['secret'] ) . '" onclick="this.select()" autocomplete="off"></td></tr>';
		echo '<tr><th>WP_DUP_KEY</th><td><input type="text" readonly class="large-text code" value="' . esc_attr( $r['dupKey'] ) . '" onclick="this.select()" autocomplete="off"></td></tr></tbody></table>';
		echo '<p>Then run <code>checkWordPress</code> and <code>pullNominations</code> in the Apps Script: the log must show no error. Do not paste these values into any chat, email or document.</p>';
	}
	echo '<form method="post">';
	wp_nonce_field( 'txpv_awards_rollout_rotate_secret' );
	echo '<input type="hidden" name="txpv_awards_rollout" value="rotate_secret"><label><input type="checkbox" name="confirm" value="1"> The site is checked; the Apps Script owner is ready to update the script properties now; from now on, a rollback goes only to 2.3.2 or later</label> <button class="button">Replace the shared secret</button></form></div>';
}
