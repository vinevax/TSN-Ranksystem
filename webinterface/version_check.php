<?PHP
/*
 * Created 2026-12-13 by VineVax (https://github.com/vinevax/TSN-Ranksystem):
 * Returns the cached result of the GitHub release check to the webinterface.
 * See the NOTICE file for details.
 */
require_once('_preload.php');

// The endpoint only reads the session; release the lock before the network call.
session_write_close();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');

try {
	$update_info = ranksystem_update_info($cfg);
} catch (Throwable $ex) {
	$update_info = array(
		'update_available' => false,
		'current' => NULL,
		'latest' => NULL,
		'url' => NULL,
	);
}

echo json_encode($update_info);
