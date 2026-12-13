<?PHP
/*
 * Modified 2026-12-12 to 2026-12-13 by VineVax (https://github.com/vinevax/TSN-Ranksystem):
 * Bootstrap 3.4.1 to 5.3.3 frontend migration.
 * See the NOTICE file for details.
 */
require_once('_preload.php');

try {
	if(is_dir($GLOBALS['langpath'])) {
		foreach(scandir($GLOBALS['langpath']) as $file) {
			if ('.' === $file || '..' === $file || is_dir($file)) continue;
			$sep_lang = preg_split("/[._]/", $file);
			if(isset($sep_lang[0]) && $sep_lang[0] == 'nations' && isset($sep_lang[1]) && strlen($sep_lang[1]) == 2 && isset($sep_lang[2]) && strtolower($sep_lang[2]) == 'php') {
				if(strtolower($cfg['default_language']) == strtolower($sep_lang[1])) {
					require_once($GLOBALS['langpath'].'nations_'.$sep_lang[1].'.php');
					$required_nations = 1;
					break;
				}
			}
		}
		if(!isset($required_nations)) {
			require_once($GLOBALS['langpath'].'nations_en.php');
		}
	}

	$start = ($seite * $user_pro_seite) - $user_pro_seite;

	if ($keysort == 'active' && $keyorder == 'asc') {
		$order = '(`count` - `idle`)';
	} elseif ($keysort == 'active' && $keyorder == 'desc') {
		$order = '(`idle` - `count`)';
	} else {
		$order = "`{$keysort}` ".$keyorder;
	}

	if ($cfg['stats_column_default_sort_2'] == 'active' && $cfg['stats_column_default_order_2'] == 'asc') {
		$order .= ', (`count` - `idle`)';
	} elseif ($keysort == 'active' && $keyorder == 'desc') {
		$order .= ', (`idle` - `count`)';
	} else {
		$order .= ", `{$cfg['stats_column_default_sort_2']}` ".$cfg['stats_column_default_order_2'];
	}

	$arr_sort_options = sort_options($lang);
	$columns = '`user`.`uuid` `uuid`, `except`, `count`, `idle`, `online`, ';
	foreach ($arr_sort_options as $opt => $val) {
		if (($cfg[$val['config']] == 1 || $adminlogin == 1) && $val['option'] != 'uuid' && $val['option'] != 'active' && $val['option'] != 'count' && $val['option'] != 'idle') {
			$columns .= "`".$val['option']."`, ";
		}
	}
	$columns = substr($columns,0,-2);

	if ($searchstring == '') {
		$dbdata = $mysqlcon->prepare("SELECT {$columns} FROM `$dbname`.`user`, `$dbname`.`stats_user` WHERE `stats_user`.`uuid`=`user`.`uuid` {$filter} ORDER BY {$order} LIMIT :start, :userproseite");
	} else {
		$dbdata = $mysqlcon->prepare("SELECT {$columns} FROM `$dbname`.`user`, `$dbname`.`stats_user` WHERE `stats_user`.`uuid`=`user`.`uuid` AND (`user`.`uuid` LIKE :searchvalue OR `user`.`cldbid` LIKE :searchvalue OR `user`.`name` LIKE :searchvalue) {$filter} ORDER BY {$order} LIMIT :start, :userproseite");
		$dbdata->bindValue(':searchvalue', '%'.$searchstring.'%', PDO::PARAM_STR);
	}

	$dbdata->bindValue(':start', (int) $start, PDO::PARAM_INT);
	$dbdata->bindValue(':userproseite', (int) $user_pro_seite, PDO::PARAM_INT);
	$dbdata->execute();

	if($user_pro_seite > 0 && isset($sumentries[0])) {
		$seiten_anzahl_gerundet = ceil($sumentries[0] / $user_pro_seite);
	} else {
		$seiten_anzahl_gerundet = 0;
	}

	if(($sqlhisgroup = $mysqlcon->query("SELECT * FROM `$dbname`.`groups`")->fetchAll(PDO::FETCH_ASSOC|PDO::FETCH_UNIQUE)) === false) {
		$err_msg = print_r($mysqlcon->errorInfo(), true); $err_lvl = 3;
	}

	$sqlhis = $dbdata->fetchAll(PDO::FETCH_ASSOC);

	if($adminlogin == 1) {
		switch ($keyorder) {
			case "asc":
				$keyorder2 = "desc&amp;admin=true";
				break;
			case "desc":
				$keyorder2 = "asc&amp;admin=true";
		}
		$keyorder .= "&amp;admin=true";
	} else {
		switch ($keyorder) {
			case "asc":
				$keyorder2 = "desc";
				break;
			case "desc":
				$keyorder2 = "asc";
		}
	}
	?>
			<div id="page-wrapper" class="stats_list_rankup">
	<?PHP if(isset($err_msg)) error_handling($err_msg, $err_lvl); ?>
				<div class="container-fluid">
					<div class="row">
						<div class="col-12">
							<h1 class="pb-2 mb-4 border-bottom"><?PHP echo $lang['stnv0029']; ?></h1>
						</div>
					</div>
					<div class="list-toolbar">
						<div class="list-toolbar-left">
							<a href="#filteroptions" data-bs-toggle="modal" class="btn btn-secondary btn-sm" title="<?PHP echo htmlspecialchars($lang['stnv0025']); ?>" aria-label="<?PHP echo htmlspecialchars($lang['stnv0025']); ?>">
								<i class="fas fa-info-circle" aria-hidden="true"></i>
							</a>
							<div class="dropdown" title="<?PHP echo htmlspecialchars($lang['stnv0025']); ?>">
								<button class="btn btn-secondary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
									<i class="fas fa-list-ol" aria-hidden="true"></i><span class="item-margin"><?PHP echo $user_pro_seite; ?></span>
								</button>
								<ul class="dropdown-menu">
									<li><a class="dropdown-item" href="<?PHP echo "?sort=$keysort&amp;order=$keyorder&amp;user=50&amp;lang={$cfg['default_language']}&amp;search=$getstring"; ?>">50</a></li>
									<li><a class="dropdown-item" href="<?PHP echo "?sort=$keysort&amp;order=$keyorder&amp;user=100&amp;lang={$cfg['default_language']}&amp;search=$getstring"; ?>">100</a></li>
									<li><a class="dropdown-item" href="<?PHP echo "?sort=$keysort&amp;order=$keyorder&amp;user=250&amp;lang={$cfg['default_language']}&amp;search=$getstring"; ?>">250</a></li>
									<li><a class="dropdown-item" href="<?PHP echo "?sort=$keysort&amp;order=$keyorder&amp;user=500&amp;lang={$cfg['default_language']}&amp;search=$getstring"; ?>">500</a></li>
									<?PHP if(isset($sumentries[0]) && $sumentries[0] > 1000) { ?>
										<li><a class="dropdown-item" href="<?PHP echo "?sort=$keysort&amp;order=$keyorder&amp;user=1000&amp;lang={$cfg['default_language']}&amp;search=$getstring"; ?>">1000</a></li>
									<?PHP } else { ?>
										<li><hr class="dropdown-divider"></li>
										<li><a class="dropdown-item" href="<?PHP echo "?sort=$keysort&amp;order=$keyorder&amp;user=all&amp;lang={$cfg['default_language']}&amp;search=$getstring"; ?>"><?PHP echo $lang['stnv0026']; ?></a></li>
									<?PHP } ?>
								</ul>
							</div>
						</div>
						<form method="post" class="list-search">
							<input class="form-control form-control-sm" type="text" name="usersuche" placeholder="Search"<?PHP if(isset($getstring)) echo ' value="'.htmlspecialchars(rawurldecode($getstring)).'"'; ?>>
							<button class="btn btn-primary btn-sm" type="submit" name="username"><i class="fas fa-search" aria-hidden="true"></i><span class="visually-hidden">Search</span></button>
						</form>
					</div>
						<div class="table-responsive">
						<table class="table table-striped table-hover rankup-table" id="list-rankup">
							<thead class="sticky-top stats-sticky-header">
								<tr>
					<?PHP
					$arr_sort_options = sort_options($lang);
					$count_columns = 0;
					foreach ($arr_sort_options as $opt => $val) {
						if ($cfg[$val['config']] == 1 || $adminlogin == 1) {
							echo '<th scope="col"><a href="?sort=',$val['option'],'&amp;order=',$keyorder2,'&amp;seite=',$seite,'&amp;user=',$user_pro_seite,'&amp;search=',rawurldecode($getstring),'"><span class="hdcolor">',$val['title'],'</span></a></th>';
							$count_columns++;
						}
					}
					echo '</tr></thead><tbody>';
					ksort($cfg['rankup_definition']);
					if (count($sqlhis) > 0) {
						foreach ($sqlhis as $uuid => $value) {
							if ($cfg['rankup_time_assess_mode'] == 1) {
								$activetime = $value['count'] - $value['idle'];
							} else {
								$activetime = $value['count'];
							}
							$grpcount=0;

							if($cfg['stats_column_next_server_group_switch'] != 1) {
								echo list_rankup($cfg,$lang,$sqlhisgroup,$value,$adminlogin,$nation,$grpcount);
							} else {
								foreach ($cfg['rankup_definition'] as $rank) {
									$grpcount++;
									if ($activetime < $rank['time'] || $grpcount == count($cfg['rankup_definition']) && $value['nextup'] <= 0 && $cfg['stats_show_clients_in_highest_rank_switch'] == 1 || $grpcount == count($cfg['rankup_definition']) && $value['nextup'] == 0 && $adminlogin == 1) {
										echo list_rankup($cfg,$lang,$sqlhisgroup,$value,$adminlogin,$nation,$grpcount,$rank);
										break;
									}
								}
							}
						}
					} else {
						echo '<tr><td colspan="',$count_columns,'">',$lang['noentry'],'</td></tr>';
					}
					echo '</tbody></table>';
					echo '</div>';
					if($user_pro_seite != "all") {
						echo pagination($keysort,$keyorder,$user_pro_seite,$seiten_anzahl_gerundet,$seite,$getstring);
					}
					?>
				</div>
			</div>
		</div>
		<?PHP require_once('_footer.php'); ?>
	</body>
	</html>
<?PHP
} catch(Throwable $ex) { }
?>