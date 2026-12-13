<?PHP
/*
 * Modified 2026-12-12 to 2026-12-13 by VineVax (https://github.com/vinevax/TSN-Ranksystem):
 * Bootstrap 3.4.1 to 5.3.3 frontend migration.
 * See the NOTICE file for details.
 */
require_once('_preload.php');

try {
	require_once('_nav.php');

	if ($mysqlcon->exec("INSERT INTO `$dbname`.`csrf_token` (`token`,`timestamp`,`sessionid`) VALUES ('$csrf_token','".time()."','".session_id()."')") === false) {
		$err_msg = print_r($mysqlcon->errorInfo(), true);
		$err_lvl = 3;
	}

	if (($db_csrf = $mysqlcon->query("SELECT * FROM `$dbname`.`csrf_token` WHERE `sessionid`='".session_id()."'")->fetchALL(PDO::FETCH_UNIQUE|PDO::FETCH_ASSOC)) === false) {
		$err_msg = print_r($mysqlcon->errorInfo(), true);
		$err_lvl = 3;
	}

	if(!isset($_POST['number']) || $_POST['number'] == "yes") {
		$_SESSION[$rspathhex.'showexcepted'] = "yes";
		$filter = " WHERE `except`='0'";
	} else {
		$_SESSION[$rspathhex.'showexcepted'] = "no";
		$filter = "";
	}

	if(($user_arr = $mysqlcon->query("SELECT `uuid`,`cldbid`,`name` FROM `$dbname`.`user` $filter ORDER BY `name` ASC")->fetchAll(PDO::FETCH_ASSOC)) === false) {
		$err_msg = "DB Error: ".print_r($mysqlcon->errorInfo(), true); $err_lvl = 3;
	}

	if (isset($_POST['update']) && isset($db_csrf[$_POST['csrf_token']])) {
		$setontime = 0;
		if($_POST['setontime_day']) { $setontime = $setontime + $_POST['setontime_day'] * 86400; }
		if($_POST['setontime_hour']) { $setontime = $setontime + $_POST['setontime_hour'] * 3600; }
		if($_POST['setontime_min']) { $setontime = $setontime + $_POST['setontime_min'] * 60; }
		if($_POST['setontime_sec']) { $setontime = $setontime + $_POST['setontime_sec']; }
		if($setontime == 0) {
			$err_msg = $lang['errseltime']; $err_lvl = 3;
		} elseif($_POST['user'] == NULL) {
			$err_msg = $lang['errselusr']; $err_lvl = 3;
		} else {
			$allinsertdata = '';
			$succmsg = '';
			$nowtime = time();
			$setontime = $setontime * -1;
			foreach($_POST['user'] as $uuid) {
				$allinsertdata .= "('".$uuid."', ".$nowtime.", ".$setontime."),";
				$succmsg .= sprintf($lang['sccupcount'],$setontime,$uuid)."<br>";
			}
			$allinsertdata = substr($allinsertdata, 0, -1);
			if($mysqlcon->exec("INSERT INTO `$dbname`.`admin_addtime` (`uuid`,`timestamp`,`timecount`) VALUES $allinsertdata;") === false) {
				$err_msg = $lang['isntwidbmsg'].print_r($mysqlcon->errorInfo(), true); $err_lvl = 3;
			} elseif($mysqlcon->exec("UPDATE `$dbname`.`job_check` SET `timestamp`=1 WHERE `job_name`='reload_trigger'; ") === false) {
				$err_msg = $lang['isntwidbmsg'].print_r($mysqlcon->errorInfo(), true); $err_lvl = 3;
			} else {
				$err_msg = substr($succmsg,0,-4); $err_lvl = NULL;
			}
		}
	} elseif(isset($_POST['update'])) {
		echo '<div class="alert alert-danger alert-dismissible">',$lang['errcsrf'],'</div>';
		rem_session_ts3();
		exit;
	}
	?>
			<div id="page-wrapper" class="webinterface_admin_remtime">
	<?PHP if(isset($err_msg)) error_handling($err_msg, $err_lvl); ?>
				<div class="container-fluid">
					<div class="row">
						<div class="col-lg-12">
							<h1 class="pb-2 mb-4 border-bottom">
								<?php echo $lang['wihladm2']; ?>
							</h1>
						</div>
					</div>
					<form name="post" method="POST">
					<input type="hidden" name="csrf_token" value="<?PHP echo $csrf_token; ?>">
					<div>
						<div class="row">
							<div class="col-md-12">
								<div class="row mb-3">
									<label class="col-sm-12 pointer" data-bs-toggle="modal" data-bs-target="#setontimedesc2"><?php echo $lang['wihladm0']; ?><i class="help-hover fas fa-question-circle"></i></label>
									<div class="card-body">
									</div>
								</div>
							</div>
							<div class="col-md-3">
							</div>
							<div class="col-md-6">
								<div class="card">
									<div class="card-body">
										<div class="row mb-3">
											<label class="col-sm-4 col-form-label" data-bs-toggle="modal" data-bs-target="#wiadmhidedesc"><?php echo $lang['wiadmhide']; ?><i class="help-hover fas fa-question-circle"></i></label>
											<div class="col-sm-8 float-end">
												<select class="form-select" id="number" name="number" onchange="this.form.submit();">
												<?PHP
												echo '<option value="yes"'; if(!isset($_SESSION[$rspathhex.'showexcepted']) || $_SESSION[$rspathhex.'showexcepted'] == "yes") echo " selected=selected"; echo '>hide</option>';
												echo '<option value="no"'; if(isset($_SESSION[$rspathhex.'showexcepted']) && $_SESSION[$rspathhex.'showexcepted'] == "no") echo " selected=selected"; echo '>show</option>';
												?>
												</select>
											</div>
										</div>
										<div class="row mb-3">
											<label class="col-sm-4 col-form-label" data-bs-toggle="modal" data-bs-target="#wiselclddesc"><?php echo $lang['wiselcld']; ?><i class="help-hover fas fa-question-circle"></i></label>
											<div class="col-sm-8">
												<select class="form-select" multiple name="user[]">
												<?PHP
												foreach ($user_arr as $user) {
													echo '<option value="',$user['uuid'],'">',htmlspecialchars($user['name']),'</option>';
												}
												?>
												</select>
											</div>
										</div>
										<div class="row mb-3">
											<label class="col-sm-4 col-form-label" data-bs-toggle="modal" data-bs-target="#setontimedesc2"><?php echo $lang['setontime2']; ?><i class="help-hover fas fa-question-circle"></i></label>
											<div class="col-sm-8">
												<div class="input-group">
													<input type="number" class="form-control" name="setontime_day" min="0" max="11574">
													<span class="input-group-text"><?php echo $lang['time_day']; ?></span>
												</div>
											</div>
										</div>
										<div class="row mb-3">
											<label class="col-sm-4 col-form-label"><?php echo $lang['time_hour']; ?></label>
											<div class="col-sm-8">
												<input type="number" class="form-control" name="setontime_hour" min="0" max="277777">
											</div>
										</div>
										<div class="row mb-3">
											<label class="col-sm-4 col-form-label"><?php echo $lang['time_min']; ?></label>
											<div class="col-sm-8">
												<input type="number" class="form-control" name="setontime_min" min="0" max="16666666">
											</div>
										</div>
										<div class="row mb-3">
											<label class="col-sm-4 col-form-label"><?php echo $lang['time_sec']; ?></label>
											<div class="col-sm-8">
												<input type="number" class="form-control" name="setontime_sec" min="0" max="999999999">
											</div>
										</div>
									</div>
								</div>
							</div>
						</div>
						<div class="row">&nbsp;</div>
						<div class="row">
							<div class="text-center">
								<button type="submit" class="btn btn-primary" name="update"><i class="fas fa-save"></i><span class="item-margin"><?php echo $lang['wisvconf']; ?></span></button>
							</div>
						</div>
						<div class="row">&nbsp;</div>
					</div>
					</form>
				</div>
			</div>
		</div>
		
	<div class="modal fade" id="wiselclddesc" tabindex="-1">
	  <div class="modal-dialog">
		<div class="modal-content">
		  <div class="modal-header">
			<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
			<h4 class="modal-title"><?php echo $lang['wiselcld']; ?></h4>
		  </div>
		  <div class="modal-body">
			<?php echo $lang['wiselclddesc']; ?>
		  </div>
		  <div class="modal-footer">
			<button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?PHP echo $lang['stnv0002']; ?></button>
		  </div>
		</div>
	  </div>
	</div>
	<div class="modal fade" id="setontimedesc2" tabindex="-1">
	  <div class="modal-dialog">
		<div class="modal-content">
		  <div class="modal-header">
			<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
			<h4 class="modal-title"><?php echo $lang['setontime2']; ?></h4>
		  </div>
		  <div class="modal-body">
			<?php echo $lang['setontimedesc2']; ?>
		  </div>
		  <div class="modal-footer">
			<button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?PHP echo $lang['stnv0002']; ?></button>
		  </div>
		</div>
	  </div>
	</div>
	<div class="modal fade" id="wiadmhidedesc" tabindex="-1">
	  <div class="modal-dialog">
		<div class="modal-content">
		  <div class="modal-header">
			<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
			<h4 class="modal-title"><?php echo $lang['wiadmhide']; ?></h4>
		  </div>
		  <div class="modal-body">
			<?php echo $lang['wiadmhidedesc']; ?>
		  </div>
		  <div class="modal-footer">
			<button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?PHP echo $lang['stnv0002']; ?></button>
		  </div>
		</div>
	  </div>
	</div>
	</body>
	</html>
<?PHP
} catch(Throwable $ex) { }
?>