<?php
$_SERVER['HTTP_HOST'] = 'localhost:8088'; $_SERVER['REQUEST_URI'] = '/';
require $argv[1] . '/wp-load.php';
add_filter( 'pre_http_request', function ( $pre, $a, $url ) { return new WP_Error( 'x', 'offline' ); }, 1, 3 );
echo 'Default repo: ' . TIPC_Updater::repo() . "\n";
$c = TIPC_Updater::checker();
echo $c ? "Update checker loaded for " . get_class( $c ) . "\n" : "Update checker NOT loaded\n";
TIPC_Updater::init(); // Second call must be harmless.
$s = get_option( 'tipc_settings' ); $s['update_repo'] = 'https://github.com/example-org/other-repo/'; update_option( 'tipc_settings', $s ); TIPC_Settings::flush();
echo 'Override parsed: ' . TIPC_Updater::repo() . "\n";
if ( $c ) { $c->checkForUpdates(); }
// Every file the update checker needs at update time must ship with the plugin.
$need = array( 'vendor/PucReadmeParser.php', 'vendor/Parsedown.php', 'Puc/v6p0/Vcs/GitHubApi.php', 'Puc/v6p0/Plugin/UpdateChecker.php', 'load-v6p0.php' );
$missing = array();
foreach ( $need as $f ) { if ( ! file_exists( TIPC_DIR . 'vendor/plugin-update-checker/' . $f ) ) { $missing[] = $f; } }
echo $missing ? 'Missing library files: ' . implode( ', ', $missing ) . "\n" : "Library complete\n";
// The bundled library version must be the one actually loaded (guards against a stale copy).
$v6 = $c && false !== strpos( get_class( $c ), '\\v6p0\\' );
echo $v6 ? "Library version 6.0 loaded\n" : "Wrong library version loaded\n";
// The bundled readme parser (Parsedown) must read our own readme.txt as the update details screen does.
$readme_ok = false;
if ( ! $missing ) {
	require_once TIPC_DIR . 'vendor/plugin-update-checker/vendor/PucReadmeParser.php';
	$rp = new PucReadmeParser();
	$r  = $rp->parse_readme_contents( file_get_contents( TIPC_DIR . 'readme.txt' ) );
	$readme_ok = isset( $r['stable_tag'], $r['sections']['changelog'] ) && TIPC_VERSION === $r['stable_tag'] && false !== strpos( $r['sections']['changelog'], TIPC_VERSION );
}
echo $readme_ok ? "Readme parsed (stable tag " . TIPC_VERSION . ")\n" : "Readme not parsed\n";
echo ( $c && $v6 && $readme_ok && ! $missing && 'FrontRowMedia32/tipping-comp' === TIPC_Updater::DEFAULT_REPO ) ? "No fatal errors\n" : "Updater not configured\n";
