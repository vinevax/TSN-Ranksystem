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

	if(($groupslist = $mysqlcon->query("SELECT * FROM `$dbname`.`groups` ORDER BY `sortid`,`sgidname` ASC")->fetchAll(PDO::FETCH_UNIQUE|PDO::FETCH_ASSOC)) === false) {
		$err_msg = print_r($mysqlcon->errorInfo(), true);
		$err_lvl = 3;
	}

	if(!isset($groupslist) || $groupslist == NULL) {
		$err_msg = '<b>No servergroups found inside the Ranksystem cache!</b><br><br>Please connect the Ranksystem Bot to the TS server. The Ranksystem will download the servergroups when it is connected to the server.<br>Give it a few minutes and reload this page. The dropdown field should contain your groups after.';
		$err_lvl = 1;
	}

	if (isset($_POST['update_old']) && isset($db_csrf[$_POST['csrf_token']])) {
		if(empty($_POST['rankup_definition'])) {
			$grouparr_old = null;
		} else {
			foreach (explode(',', $_POST['rankup_definition']) as $entry) {
				list($time, $groupid, $keepflag) = explode('=>', $entry);
				if($keepflag == NULL) $keepflag = 0;
				$grouparr_old[$time] = array("time"=>$time,"group"=>$groupid,"keep"=>$keepflag);
				$cfg['rankup_definition'] = $grouparr_old;
			}
		}

		$errcnf = 0;
		if(isset($groupslist) && $groupslist != NULL) {
			if(isset($cfg['rankup_definition']) && $cfg['rankup_definition'] != NULL) {
				foreach($cfg['rankup_definition'] as $time => $value) {
					if(!isset($groupslist[$value['group']]) && $value['group'] != NULL) {
						if(!isset($err_msg)) $err_msg = '';
						$err_msg .= sprintf($lang['upgrp0001'], $value['group'], $lang['wigrptime']).'<br>';
						$err_lvl = 3;
						$errcnf++;
					}
				}
			}
		}

		if($_POST['rankup_definition'] == "") {
			$err_msg = "Saving of empty defintion prevented.<br><br>Your changes were <b>not</b> be saved!<br><br>You need at least one entry to be able to save the configuration!";
			$err_lvl = 3;
		} else {
			if($errcnf == 0) {
				if ($mysqlcon->exec("INSERT INTO `$dbname`.`cfg_params` (`param`,`value`) VALUES ('rankup_definition','{$_POST['rankup_definition']}') ON DUPLICATE KEY UPDATE `value`=VALUES(`value`); DELETE FROM `$dbname`.`csrf_token` WHERE `token`='{$_POST['csrf_token']}'") === false) {
					$err_msg = print_r($mysqlcon->errorInfo(), true);
					$err_lvl = 3;
				} else {
					$err_msg = $lang['wisvsuc']." ".sprintf($lang['wisvres'], '<span class="item-margin"><form class="btn-group" name="restart" action="bot.php" method="POST"><input type="hidden" name="csrf_token" value="'.$csrf_token.'"><button type="submit" class="btn btn-primary" name="restart"><i class="fas fa-sync"></i><span class="item-margin">'.$lang['wibot7'].'</span></button></form></span>');
					$err_lvl = NULL;
				}
			} else {
				$err_msg .= "<br>".$lang['errgrpid'];
			}
		}
		
	} elseif (isset($_POST['update']) && isset($db_csrf[$_POST['csrf_token']])) {
		$rankup_definition = "";
		if(isset($_POST['rankuptime']) && isset($_POST['rankupgroup'])) {
			$rankupgroups = [];
			foreach($_POST['rankuptime'] as $key => $entry) {
				$servergroupId = isset($_POST["rankupgroup"][$key]) ? $_POST["rankupgroup"][$key] : 0;
				if(isset($_POST["rankupkeep"]) && in_array($key,$_POST["rankupkeep"])) {
					$keepflag = 1;
				} else {
					$keepflag = 0;
				}
				if(empty($entry)) {
					$entry = 0; 
				}
				$rankupgroups[] = "$entry=>$servergroupId=>$keepflag";
			}
			$rankup_definition = implode(",", $rankupgroups);
			$grouparr = [];
			foreach(explode(',', $rankup_definition) as $entry) {
				list($time, $groupid, $keepflag) = explode('=>', $entry);
				$grouparr[$groupid] = $time;
			}

			$err_msg = '';
			$errcnf = 0;
			if(isset($groupslist) && $groupslist != NULL) {
				foreach($grouparr as $groupid => $time) {
					if((!isset($groupslist[$groupid]) && $groupid != NULL) || $groupid == 0) {
						$err_msg .= sprintf($lang['upgrp0001'], $groupid, $lang['wigrptime']).'<br>';
						$err_lvl = 3;
						$errcnf++;
					}
				}
			}

			$cfg['rankup_definition'] = $rankup_definition;

			if($errcnf == 0) {
				if ($mysqlcon->exec("INSERT INTO `$dbname`.`cfg_params` (`param`,`value`) VALUES ('rankup_definition','{$cfg['rankup_definition']}') ON DUPLICATE KEY UPDATE `value`=VALUES(`value`); DELETE FROM `$dbname`.`csrf_token` WHERE `token`='{$_POST['csrf_token']}'") === false) {
					$err_msg = print_r($mysqlcon->errorInfo(), true);
					$err_lvl = 3;
				} else {
					$err_msg = $lang['wisvsuc']." ".sprintf($lang['wisvres'], '<span class="item-margin"><form class="btn-group" name="restart" action="bot.php" method="POST"><input type="hidden" name="csrf_token" value="'.$csrf_token.'"><button type="submit" class="btn btn-primary" name="restart"><i class="fas fa-sync"></i><span class="item-margin">'.$lang['wibot7'].'</span></button></form></span>');
					$err_lvl = NULL;
				}
			} else {
				$err_msg .= "<br>".$lang['errgrpid'];
			}

			if(empty($rankup_definition)) {
				$cfg['rankup_definition'] = NULL;
			} else {
				$grouptimearr = explode(',', $rankup_definition);
				foreach ($grouptimearr as $entry) {
					list($time, $groupid, $keepflag) = explode('=>', $entry);
					$addnewvalue1[$time] = array("time"=>$time,"group"=>$groupid,"keep"=>$keepflag);
					$cfg['rankup_definition'] = $addnewvalue1;
				}
			}
		} else {
			$err_msg = $lang['errukwn'];
			$err_lvl = 3;
		}
	} elseif(isset($_POST['update']) || isset($_POST['update_old'])) {
		echo '<div class="alert alert-danger alert-dismissible">',$lang['errcsrf'],'</div>';
		rem_session_ts3();
		exit;
	}
	?>
			<div id="page-wrapper" class="webinterface_rank">
	<?PHP if(isset($err_msg)) error_handling($err_msg, $err_lvl); ?>
				<div class="container-fluid">
					
					<form data-toggle="validator" name="update" method="POST" id="new">
						<div class="row">
							<div class="col-lg-12">
								<h1 class="pb-2 mb-4 border-bottom">
									<span><?php echo $lang['stmy0002'],' ',$lang['wihlset']; ?></span>
									<div class="btn float-end expertelement">
										<input id="switchexpert1" class="switch-animate form-check-input" type="checkbox" value="switchexpert1" data-label-text="<?php echo $lang['wigrpimp'] ?>">
									</div>
								</h1>
							</div>
						</div>
						<input type="hidden" name="csrf_token" value="<?PHP echo $csrf_token; ?>">
						<div class="row">
							<div class="col-md-12">
								<div class="row mb-3">
									<label class="col-sm-12 pointer" data-bs-toggle="modal" data-bs-target="#wihladm0desc"><?php echo $lang['wihladm0']; ?><i class="help-hover fas fa-question-circle"></i></label>
									<div class="card-body">
										<div class="row">&nbsp;</div>
										<div class="row">&nbsp;</div>
										<div class="row mb-3">
											<div class="col-sm-4">
												<b><?php echo $lang['wigrpt1'],' (',$lang['wigrptk'],')'; ?></b>
											</div>
											<div class="col-sm-5">
												<b><?php echo $lang['wigrpt2'] ?></b>
											</div>
											<div class="col-sm-2">
												<b><?php echo $lang['wigrpt3'] ?></b>
											</div>
											<div class="col-sm-1"></div>
										</div>
									<?PHP
									$rowid = 0;
									foreach($cfg['rankup_definition'] as $rank) {
									?>
										<div class="row mb-3" name="rankupgroup">
											<div class="col-sm-4">
												<input type="number" class="form-control rankuptime" name="rankuptime[]" value="<?PHP echo $rank['time']; ?>" min="0" max="999999999">
											</div>
											<div class="col-sm-5">
												<select class="form-select" name="rankupgroup[]">
												<?PHP
												foreach ($groupslist as $groupID => $groupParam) {
													if ($groupID == $rank['group']) $selected=" selected"; else $selected="";
													if (isset($groupParam['iconid']) && $groupParam['iconid'] != 0) $iconid=$groupParam['iconid']."."; else $iconid="placeholder.png";
													if ($groupParam['type'] == 0 || $groupParam['type'] == 2) $disabled=" disabled"; else $disabled="";
													if ($groupParam['type'] == 0) $grouptype=" [TEMPLATE GROUP]"; else $grouptype="";
													if ($groupParam['type'] == 2) $grouptype=" [QUERY GROUP]";
													if ($groupID != 0) {
														echo '<option value="',$groupID,'"',$selected,$disabled,'>',$groupParam['sgidname'],' (SGID: ',$groupID,')',$grouptype,'</option>';
													}
												}
												?>
												</select>
											</div>
											<div class="col-sm-2">
												<?PHP if ($rank['keep'] == 1) {
													echo '<input class="switch-animate form-check-input" type="checkbox" checked name="rankupkeep[]" value="',$rowid,'">';
												} else {
													echo '<input class="switch-animate form-check-input" type="checkbox" name="rankupkeep[]" value="',$rowid,'">';
												} ?>
											</div>
											<div class="col-sm-1 text-center delete" name="delete"><i class="fas fa-trash" style="margin-top:10px;cursor:pointer;" title="delete line"></i></div>
										</div>
									<?PHP
										$rowid++;
									} 
										?>
										<div class="row mb-3" id="addrankupgroup">
											<div class="col-sm-9"></div>
											<div class="col-sm-1 text-center">
												<span class="d-inline-block" ata-toggle="tooltip" title="Add new line">
													<button class="btn btn-primary" onclick="addrankupgroup()" style="margin-top: 5px;" type="button"><i class="fas fa-plus"></i></button>
												</span>
											</div>
											<div class="col-sm-2"></div>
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
					</form>
					
					<form class="d-none" data-toggle="validator" name="update_old" method="POST" id="old">
						<div class="row">
							<div class="col-lg-12">
								<h1 class="pb-2 mb-4 border-bottom">
									<span><?php echo $lang['stmy0002'],' ',$lang['wihlset']; ?></span>
									<div class="btn float-end">
										<input id="switchexpert2" class="switch-animate form-check-input" type="checkbox" checked value="switchexpert2" data-label-text="<?php echo $lang['wigrpimp'] ?>">
									</div>
								</h1>
							</div>
						</div>

						<input type="hidden" name="csrf_token" value="<?PHP echo $csrf_token; ?>">
						<div class="row">
							<div class="col-md-12">
								<div class="row mb-3">
									<label class="col-sm-12" data-bs-toggle="modal" data-bs-target="#wihladm1desc"><?php echo $lang['wihladm0']; ?><i class="help-hover fas fa-question-circle"></i></label>
									<div class="card-body">
									<div class="row">&nbsp;</div>
								</div>
									
								<div class="row mb-3 required-field-block">
									<label class="col-sm-2 col-form-label"><?php echo $lang['wigrptime']; ?></label>
									<div class="col-sm-10">
										<textarea class="form-control required" data-pattern="^([0-9]{1,9}=>[0-9]{1,9}=>[0-1]{1},)*[0-9]{1,9}=>[0-9]{1,9}=>[0-1]{1}$" data-error="Wrong definition, please look at description for more details. No comma at ending!" rows="15" name="rankup_definition" maxlength="21588" required><?php $implode_definition = ''; foreach ($cfg['rankup_definition'] as $rank) { $implode_definition .= $rank['time']."=>".$rank['group']."=>".$rank['keep'].","; } $implode_definition = substr($implode_definition, 0, -1); echo $implode_definition; ?></textarea>
										<div class="help-block with-errors"></div>
									</div>
								</div>
							</div>
						</div>
						<div class="row">&nbsp;</div>
						<div class="row">
							<div class="text-center">
								<button type="submit" class="btn btn-primary" name="update_old"><i class="fas fa-save"></i><span class="item-margin"><?php echo $lang['wisvconf']; ?></span></button>
							</div>
						</div>
						<div class="row">&nbsp;</div>
					</form>
				</div>
			</div>
		</div>

	<div class="modal fade" id="wihladm0desc" tabindex="-1">
	  <div class="modal-dialog">
		<div class="modal-content">
		  <div class="modal-header">
			<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
			<h4 class="modal-title"><?php echo $lang['wigrptime']; ?></h4>
		  </div>
		  <div class="modal-body">
			<?php echo $lang['wigrptime2desc'],$lang['wigrptime3desc']; ?>
		  </div>
		  <div class="modal-footer">
			<button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?PHP echo $lang['stnv0002']; ?></button>
		  </div>
		</div>
	  </div>
	</div>
	<div class="modal fade" id="wihladm1desc" tabindex="-1">
	  <div class="modal-dialog">
		<div class="modal-content">
		  <div class="modal-header">
			<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
			<h4 class="modal-title"><?php echo $lang['wigrptime']; ?></h4>
		  </div>
		  <div class="modal-body">
			<?php echo $lang['wigrptimedesc'],$lang['wigrptime3desc']; ?>
		  </div>
		  <div class="modal-footer">
			<button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?PHP echo $lang['stnv0002']; ?></button>
		  </div>
		</div>
	  </div>
	</div>
	<script>
	$('form[data-toggle="validator"]').validator({
		custom: {
			pattern: function ($el) {
				var pattern = new RegExp($el.data('pattern'));
				return pattern.test($el.val());
			}
		},
		delay: 100,
		errors: {
			pattern: "There should be an error in your value, please check all could be right!"
		}
	});

	
	function addrankupgroup() {
		var $clone = $("div[name='rankupgroup']").last().clone();
		$clone.insertBefore("#addrankupgroup");
		if (window.tsnInitSwitches) { window.tsnInitSwitches($clone[0]); }
		$clone.find('select').val('');
		$('.delete').removeClass("d-none");
	};
	$(document).on("click", ".delete", function(){
		var $number = $('.delete').length;
		if($number == 1) {
			alert('Do not remove the last line! A definition without entries isn\'t valid!');
		} else if($number == 2) {
			$(this).parent().remove();
			$('.delete').addClass("d-none");
		} else {
			$(this).parent().remove();
		}
	});
	$(document).ready(function() {
		var $number = $('.delete').length;
		if($number == 1) {
			$('.delete').remove();
		}
	});
	$('#switchexpert1').on('change', function() {
		document.getElementById("new").classList.add("d-none");
		document.getElementById("old").classList.remove("d-none");
		$('#switchexpert2').prop('checked', true).trigger('change');
	});
	$('#switchexpert2').on('change', function() {
		document.getElementById("new").classList.remove("d-none");
		document.getElementById("old").classList.add("d-none");
		$('#switchexpert1').prop('checked', false).trigger('change');
	});
	</script>
	</body>
	</html>
	<?PHP
} catch(Throwable $ex) { }
?>