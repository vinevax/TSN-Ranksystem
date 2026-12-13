<?PHP
/*
 * Modified 2026-12-12 to 2026-12-13 by VineVax (https://github.com/vinevax/TSN-Ranksystem):
 * PHP 8.6 compatibility, Docker packaging and removal of the upstream update mechanism.
 * See the NOTICE file for details.
 */
require_once(dirname(__DIR__).DIRECTORY_SEPARATOR.'other/_functions.php');
require_once(dirname(__DIR__).DIRECTORY_SEPARATOR.'other/config.php');

$prot = start_session($cfg);
?>