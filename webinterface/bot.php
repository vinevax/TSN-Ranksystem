<?PHP
/*
 * Modified 2026-12-12 to 2026-12-13 by VineVax (https://github.com/vinevax/TSN-Ranksystem):
 * Bootstrap 3.4.1 to 5.3.3 frontend migration.
 * Added the update availability alert.
 * See the NOTICE file for details.
 */
require_once('_preload.php');

try {
	$number_lines = 20;
	if (isset($_POST['number'])) {
		if($_POST['number'] == 20) {
			$number_lines = 20;
		} elseif($_POST['number'] == 50) {
			$number_lines = 50;
		} elseif($_POST['number'] == 100) {
			$number_lines = 100;
		} elseif($_POST['number'] == 200) {
			$number_lines = 200;
		} elseif($_POST['number'] == 500) {
			$number_lines = 500;
		} elseif($_POST['number'] == 2000) {
			$number_lines = 2000;
		} elseif($_POST['number'] == 9999) {
			$number_lines = 9999;
		} else {
			$number_lines = 20;
		}
		$_SESSION[$rspathhex.'number_lines'] = $number_lines;
	} elseif (isset($_SESSION[$rspathhex.'number_lines'])) {
		$number_lines = $_SESSION[$rspathhex.'number_lines'];
	}

	if(isset($_SESSION[$rspathhex.'logfilter2'])) {
		$filter2 = $_SESSION[$rspathhex.'logfilter2'];
	} else {
		$filter2 = '';
	}
	$filters = '';
	$inactivefilter = '';
	if(isset($_POST['logfilter']) && in_array('critical', $_POST['logfilter'])) {
		$filters .= "CRITICAL,";
	} elseif(isset($_POST['logfilter'])) {
		$inactivefilter .= "CRITICAL,";
	}
	if(isset($_POST['logfilter']) && in_array('error', $_POST['logfilter'])) {
		$filters .= "ERROR,";
	} elseif(isset($_POST['logfilter'])) {
		$inactivefilter .= "ERROR,";
	}
	if(isset($_POST['logfilter']) && in_array('warning', $_POST['logfilter'])) {
		$filters .= "WARNING,";
	} elseif(isset($_POST['logfilter'])) {
		$inactivefilter .= "WARNING,";
	}
	if(isset($_POST['logfilter']) && in_array('notice', $_POST['logfilter'])) {
		$filters .= "NOTICE,";
	} elseif(isset($_POST['logfilter'])) {
		$inactivefilter .= "NOTICE,";
	}
	if(isset($_POST['logfilter']) && in_array('info', $_POST['logfilter'])) {
		$filters .= "INFO,";
	} elseif(isset($_POST['logfilter'])) {
		$inactivefilter .= "INFO,";
	}
	if(isset($_POST['logfilter']) && in_array('debug', $_POST['logfilter'])) {
		$filters .= "DEBUG,";
	} elseif(isset($_POST['logfilter'])) {
		$inactivefilter .= "DEBUG,";
	}
	if(isset($_POST['logfilter'][0])) {
		$filter2 = htmlspecialchars($_POST['logfilter'][0]);
		$_SESSION[$rspathhex.'logfilter2'] = $filter2;
	}

	if($filters != '') {
		$_SESSION[$rspathhex.'logfilter'] = $filters;
	}

	if($inactivefilter != '') {
		$_SESSION[$rspathhex.'inactivefilter'] = $inactivefilter;
	}
	if(isset($_SESSION[$rspathhex.'inactivefilter']) && $_SESSION[$rspathhex.'inactivefilter'] != NULL) {
		$inactivefilter = explode(',', $_SESSION[$rspathhex.'inactivefilter']);
	}

	if (!isset($_SESSION[$rspathhex.'logfilter'])) {
		$_SESSION[$rspathhex.'logfilter'] = "CRITICAL,ERROR,WARNING,NOTICE,INFO,DEBUG,";
	}

	$filters = explode(',', ($_SESSION[$rspathhex.'logfilter'].'NONE'));

	require_once('_nav.php');

	if ($mysqlcon->exec("INSERT INTO `$dbname`.`csrf_token` (`token`,`timestamp`,`sessionid`) VALUES ('$csrf_token','".time()."','".session_id()."')") === false) {
		$err_msg = print_r($mysqlcon->errorInfo(), true);
		$err_lvl = 3;
	}

	if (($db_csrf = $mysqlcon->query("SELECT * FROM `$dbname`.`csrf_token` WHERE `sessionid`='".session_id()."'")->fetchALL(PDO::FETCH_UNIQUE|PDO::FETCH_ASSOC)) === false) {
		$err_msg = print_r($mysqlcon->errorInfo(), true);
		$err_lvl = 3;
	}

	if ((isset($_POST['start']) || isset($_POST['stop']) || isset($_POST['restart']) || isset($_POST['logfilter'])) && !isset($db_csrf[$_POST['csrf_token']])) {
		echo '<div class="alert alert-danger alert-dismissible">',$lang['errcsrf'],'</div>';
		rem_session_ts3();
		exit;
	}

	$logoutput = getlog($number_lines,$filters,$filter2,$inactivefilter);

	if (isset($_POST['start']) && isset($db_csrf[$_POST['csrf_token']])) {
		if(!is_writable($GLOBALS['logpath'])) {
			$err_msg = "!!!! Logs folder is not writable !!!!<br>Cancel start request!"; $err_lvl = 3;
		} else {
			$output = '';
			exec($phpcommand." ".dirname(__DIR__).DIRECTORY_SEPARATOR."worker.php start", $resultexec);
			if (file_exists($GLOBALS['autostart'])) {
				unlink($GLOBALS['autostart']);
			}
			foreach($resultexec as $line) $output .= print_r($line, true).'<br>';
			$err_msg = $lang['wibot2'].'<br><br>Result of worker.php:<br><pre>'.$output.'</pre>';
			$err_lvl = 1;
			usleep(80000);
			$logoutput = getlog($number_lines,$filters,$filter2,$inactivefilter);
		}
	}

	if (isset($_POST['stop']) && isset($db_csrf[$_POST['csrf_token']])) {
		if(!is_writable($GLOBALS['logpath'])) {
			$err_msg = "!!!! Logs folder is not writable !!!!<br>Cancel stop request!"; $err_lvl = 3;
		} else {
			$output = '';
			exec($phpcommand." ".dirname(__DIR__).DIRECTORY_SEPARATOR."worker.php stop", $resultexec);
			file_put_contents($GLOBALS['autostart'],"");
			foreach($resultexec as $line) $output .= print_r($line, true).'<br>';
			$err_msg = $lang['wibot1'].'<br><br>Result of worker.php:<br><pre>'.$output.'</pre>';;
			$err_lvl = 1;
			usleep(80000);
			$logoutput = getlog($number_lines,$filters,$filter2,$inactivefilter);
		}
	}

	if (isset($_POST['restart']) && isset($db_csrf[$_POST['csrf_token']])) {
		if(!is_writable($GLOBALS['logpath'])) {
			$err_msg = "!!!! Logs folder is not writable !!!!<br>Cancel restart request!"; $err_lvl = 3;
		} else {
			$output = '';
			exec($phpcommand." ".dirname(__DIR__).DIRECTORY_SEPARATOR."worker.php restart", $resultexec);
			if (file_exists($GLOBALS['autostart'])) {
				unlink($GLOBALS['autostart']);
			}
			foreach($resultexec as $line) $output .= print_r($line, true).'<br>';
			$err_msg = $lang['wibot3'].'<br><br>Result of worker.php:<br><pre>'.$output.'</pre>';
			$err_lvl = 1;
			usleep(80000);
			$logoutput = getlog($number_lines,$filters,$filter2,$inactivefilter);
		}
	}

	$disabled = '';
	if($cfg['teamspeak_host_address'] == NULL || $cfg['teamspeak_query_port'] == NULL || $cfg['teamspeak_voice_port'] == NULL || $cfg['teamspeak_query_user'] == NULL || $cfg['teamspeak_query_pass'] == NULL || $cfg['teamspeak_query_nickname'] == NULL || $cfg['rankup_definition'] == NULL || $GLOBALS['logpath'] == NULL) {
		$disabled = 1;
		$err_msg = $lang['wibot9'];
		$err_lvl = 2;
	}
	?>
			<div id="page-wrapper" class="webinterface_bot">
	<?PHP if(isset($err_msg)) error_handling($err_msg, $err_lvl); ?>
				<div class="container-fluid">
					<div id="version-update-alert" class="alert alert-warning alert-dismissible d-none" role="alert">
						<i class="fas fa-arrow-circle-up" aria-hidden="true"></i>
						<span class="item-margin"><?PHP echo sprintf($lang['wiupddesc'], '<strong id="version-update-latest"></strong>', '<strong id="version-update-current">'.htmlspecialchars((string) $cfg['version_current_using']).'</strong>'); ?></span>
						<a id="version-update-alert-link" class="alert-link ms-1" href="#" target="_blank" rel="noopener noreferrer"><?PHP echo $lang['wiupdlink']; ?></a>
						<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
					</div>
					<div class="row">
						<div class="col-lg-12">
							<h1 class="pb-2 mb-4 border-bottom">
								<?PHP echo $lang['wibot4']; ?>
							</h1>
						</div>
					</div>
					<div class="row g-3">
						<div class="col-12">
							<div class="bot-status-card">
								<div class="bot-status-main">
									<span class="bot-status-dot <?PHP echo (isset($botstatus) && $botstatus == 1) ? 'is-online' : 'is-offline'; ?>" aria-hidden="true"></span>
									<div>
										<div class="bot-status-label"><?PHP echo (isset($botstatus) && $botstatus == 1) ? $lang['boton'] : $lang['botoff']; ?></div>
										<?PHP if($disabled == 1) { ?>
											<div class="bot-status-note"><?PHP echo $lang['wibot9']; ?></div>
										<?PHP } elseif(isset($botstatus) && $botstatus == 0 && file_exists($GLOBALS['autostart'])) { ?>
											<div class="bot-status-note"><?PHP echo $lang['autooff']; ?></div>
										<?PHP } ?>
									</div>
								</div>
								<div class="bot-controls">
									<form name="start" method="POST">
										<input type="hidden" name="csrf_token" value="<?PHP echo $csrf_token; ?>">
										<button type="submit" class="btn btn-success" name="start"<?PHP if($disabled == 1) echo " disabled"; ?>>
											<i class="fas fa-power-off" aria-hidden="true"></i><span class="item-margin"><?PHP echo $lang['wibot5']; ?></span>
										</button>
									</form>
									<form name="stop" method="POST">
										<input type="hidden" name="csrf_token" value="<?PHP echo $csrf_token; ?>">
										<button type="submit" class="btn btn-outline-danger" name="stop">
											<i class="fas fa-times" aria-hidden="true"></i><span class="item-margin"><?PHP echo $lang['wibot6']; ?></span>
										</button>
									</form>
									<form name="restart" method="POST">
										<input type="hidden" name="csrf_token" value="<?PHP echo $csrf_token; ?>">
										<button type="submit" class="btn btn-primary" name="restart"<?PHP if($disabled == 1) echo " disabled"; ?>>
											<i class="fas fa-sync" aria-hidden="true"></i><span class="item-margin"><?PHP echo $lang['wibot7']; ?></span>
										</button>
									</form>
								</div>
							</div>
						</div>
						<div class="col-12">
							<div class="card">
								<div class="card-header">
									<h2 class="card-title"><i class="fas fa-terminal" aria-hidden="true"></i><span class="item-margin"><?PHP echo $lang['wibot8']; ?></span></h2>
								</div>
								<div class="card-body border-bottom">
									<form name="logfilter" method="POST" class="log-toolbar">
										<input type="hidden" name="csrf_token" value="<?PHP echo $csrf_token; ?>">
										<?PHP if($filter2!=NULL) { ?>
											<input type="text" class="form-control" name="logfilter[]" value="<?PHP echo $filter2; ?>" placeholder="filter the log entries..." data-switch-no-init onchange="this.form.submit();">
										<?PHP } else { ?>
											<input type="text" class="form-control" name="logfilter[]" placeholder="filter the log entries..." data-switch-no-init onchange="this.form.submit();">
										<?PHP } ?>
										<div class="log-levels">
											<div class="form-check">
												<input class="form-check-input switch-create-destroy" type="checkbox" id="logfilter-critical" name="logfilter[]" value="critical" data-switch-no-init onchange="this.form.submit();"<?PHP if(in_array('CRITICAL', $filters)) { echo " checked"; } ?>>
												<label class="form-check-label" for="logfilter-critical">Critical</label>
											</div>
											<div class="form-check">
												<input class="form-check-input switch-create-destroy" type="checkbox" id="logfilter-error" name="logfilter[]" value="error" data-switch-no-init onchange="this.form.submit();"<?PHP if(in_array('ERROR', $filters)) { echo " checked"; } ?>>
												<label class="form-check-label" for="logfilter-error">Error</label>
											</div>
											<div class="form-check">
												<input class="form-check-input switch-create-destroy" type="checkbox" id="logfilter-warning" name="logfilter[]" value="warning" data-switch-no-init onchange="this.form.submit();"<?PHP if(in_array('WARNING', $filters)) { echo " checked"; } ?>>
												<label class="form-check-label" for="logfilter-warning">Warning</label>
											</div>
											<div class="form-check">
												<input class="form-check-input switch-create-destroy" type="checkbox" id="logfilter-notice" name="logfilter[]" value="notice" data-switch-no-init onchange="this.form.submit();"<?PHP if(in_array('NOTICE', $filters)) { echo " checked"; } ?>>
												<label class="form-check-label" for="logfilter-notice">Notice</label>
											</div>
											<div class="form-check">
												<input class="form-check-input switch-create-destroy" type="checkbox" id="logfilter-info" name="logfilter[]" value="info" data-switch-no-init onchange="this.form.submit();"<?PHP if(in_array('INFO', $filters)) { echo " checked"; } ?>>
												<label class="form-check-label" for="logfilter-info">Info</label>
											</div>
											<div class="form-check">
												<input class="form-check-input switch-create-destroy" type="checkbox" id="logfilter-debug" name="logfilter[]" value="debug" data-switch-no-init onchange="this.form.submit();"<?PHP if(in_array('DEBUG', $filters)) { echo " checked"; } ?>>
												<label class="form-check-label" for="logfilter-debug">Debug</label>
											</div>
										</div>
										<select class="form-select" id="number" name="number" aria-label="Log lines" onchange="this.form.submit();">
										<?PHP
										echo '<option value="20"'; if($number_lines=="20") echo " selected"; echo '>20</option>';
										echo '<option value="50"'; if($number_lines=="50") echo " selected"; echo '>50</option>';
										echo '<option value="100"'; if($number_lines=="100") echo " selected"; echo '>100</option>';
										echo '<option value="200"'; if($number_lines=="200") echo " selected"; echo '>200</option>';
										echo '<option value="500"'; if($number_lines=="500") echo " selected"; echo '>500</option>';
										echo '<option value="2000"'; if($number_lines=="2000") echo " selected"; echo '>2000</option>';
										echo '<option value="9999"'; if($number_lines=="9999") echo " selected"; echo '>9999</option>';
										?>
										</select>
									</form>
								</div>
								<pre class="log-view"><?PHP foreach ($logoutput as $line) { echo $line; } ?></pre>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</body>
	</html>
<?PHP
} catch(Throwable $ex) { }
?>