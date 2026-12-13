<?PHP
/*
 * Modified 2026-12-12 to 2026-12-13 by VineVax (https://github.com/vinevax/TSN-Ranksystem):
 * PHP 8.6 compatibility, Docker packaging and removal of the upstream update mechanism.
 * See the NOTICE file for details.
 */
function load_addons_config($mysqlcon,$lang,$cfg,$dbname) {
	$addons_config_defaults = array(
		'assign_groups_active' => array('value' => '0'),
		'assign_groups_name' => array('value' => ''),
		'assign_groups_excepted_groupids' => array('value' => ''),
		'assign_groups_groupids' => array('value' => ''),
		'assign_groups_limit' => array('value' => ''),
		'channelinfo_toplist_active' => array('value' => '0'),
		'channelinfo_toplist_desc' => array('value' => ''),
		'channelinfo_toplist_lastdesc' => array('value' => ''),
		'channelinfo_toplist_delay' => array('value' => '600'),
		'channelinfo_toplist_channelid' => array('value' => '0'),
		'channelinfo_toplist_modus' => array('value' => '1'),
		'channelinfo_toplist_lastupdate' => array('value' => '0')
	);

	if(!isset($mysqlcon) || $mysqlcon == NULL || ($addons_config = $mysqlcon->query("SELECT * FROM `$dbname`.`addons_config`")) === false) {
		if(function_exists('enter_logfile')) { 
			enter_logfile(2,"Error on loading addons config.. Database down, not reachable, corrupt or empty?");
		} else {
			echo 'Error on loading addons config..<br><br>Check:<br>- You have already installed the Ranksystem? Run <a href="../install.php">install.php</a> first!<br>- Is the database reachable?<br>- You have installed all needed PHP extenstions? Have a look here for <a href="//ts-ranksystem.com/#windows">Windows</a> or <a href="//ts-ranksystem.com/#linux">Linux</a>?';
		}
		return $addons_config_defaults;
	} else {
		$addons_config = $addons_config->fetchAll(PDO::FETCH_GROUP|PDO::FETCH_UNIQUE|PDO::FETCH_ASSOC);
		return array_replace($addons_config_defaults, $addons_config);
	}
	//$addons_config['assign_groups_groupids']['value'];
}
?>