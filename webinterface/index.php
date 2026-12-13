<?PHP
/*
 * Modified 2026-12-12 to 2026-12-13 by VineVax (https://github.com/vinevax/TSN-Ranksystem):
 * PHP 8.6 compatibility, Docker packaging and removal of the upstream update mechanism.
 * Bootstrap 3.4.1 to 5.3.3 frontend migration.
 * See the NOTICE file for details.
 */
require_once('_preload.php');

try {
	if(!class_exists('PDO')) {
		$err_msg = sprintf($lang['insterr2'],'PHP PDO','//php.net/manual/en/book.pdo.php',get_cfg_var('cfg_file_path')); $err_lvl = 3; $dis_login = 1;
	}
	if(version_compare(PHP_VERSION, '8.6.0', '<')) {
		$err_msg = sprintf($lang['insterr4'],PHP_VERSION); $err_lvl = 3; $dis_login = 1;
	}
	if(!function_exists('simplexml_load_file')) {
		$err_msg = sprintf($lang['insterr2'],'PHP SimpleXML','//php.net/manual/en/book.simplexml.php',get_cfg_var('cfg_file_path')); $err_lvl = 3; $dis_login = 1;
	}
	if(!in_array('curl', get_loaded_extensions())) {
		$err_msg = sprintf($lang['insterr2'],'PHP cURL','//php.net/manual/en/book.curl.php',get_cfg_var('cfg_file_path')); $err_lvl = 3; $dis_login = 1;
	}
	if(!in_array('zip', get_loaded_extensions())) {
		$err_msg = sprintf($lang['insterr2'],'PHP Zip','//php.net/manual/en/book.zip.php',get_cfg_var('cfg_file_path')); $err_lvl = 3; $dis_login = 1;
	}
	if(!in_array('mbstring', get_loaded_extensions())) {
		$err_msg = sprintf($lang['insterr2'],'PHP mbstring','//php.net/manual/en/book.mbstring.php',get_cfg_var('cfg_file_path')); $err_lvl = 3; $dis_login = 1;
	}
	if(!in_array('openssl', get_loaded_extensions())) {
		$err_msg = sprintf($lang['insterr2'],'PHP OpenSSL','//php.net/manual/en/book.openssl.php',get_cfg_var('cfg_file_path')); $err_lvl = 3; $dis_login = 1;
	}
	if(strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
		if(!in_array('com_dotnet', get_loaded_extensions())) {
			unset($err_msg); $err_msg = sprintf($lang['insterr2'],'PHP COM extension (php_com_dotnet.dll)','//php.net/manual/en/book.com.php',get_cfg_var('cfg_file_path')); $err_lvl = 3; $dis_login = 1;
		}
	}

	if(file_exists($GLOBALS['logfile']) && !is_writable($GLOBALS['logfile'])) {
		$err_msg = sprintf($lang['chkfileperm'], '<pre>chown -R www-data:www-data '.$GLOBALS['logpath'].'</pre><br>', '<pre>chmod 0740 '.$GLOBALS['logfile'].'</pre><br><br>', '<pre>'.$GLOBALS['logfile'].'</pre>');
		$err_lvl = 3; $dis_login = 0;
	}

	if(!is_writable($GLOBALS['logpath'])) {
		$err_msg = sprintf($lang['chkfileperm'], '<pre>chown -R www-data:www-data '.$GLOBALS['logpath'].'</pre><br>', '<pre>chmod 0740 '.$GLOBALS['logpath'].'</pre><br><br>', '<pre>'.$GLOBALS['logpath'].'</pre>');
		$err_lvl = 3; $dis_login = 0;
	}

	if(!function_exists('exec')) {
		unset($err_msg); $err_msg = sprintf($lang['insterr3'],'exec','//php.net/manual/en/book.exec.php',get_cfg_var('cfg_file_path')); $err_lvl = 3; $dis_login = 1;
	} else {
		exec("$phpcommand -v", $phpversioncheck);
		$output = '';
		foreach($phpversioncheck as $line) $output .= print_r($line, true).'<br>';
		if(empty($phpversioncheck) || strtoupper(substr($phpversioncheck[0], 0, 3)) != "PHP") {
			$err_msg = sprintf($lang['chkphpcmd'], "\"other/phpcommand.php\"", "<u>\"other/phpcommand.php\"</u>", '<pre>'.$phpcommand.'</pre>', '<pre>'.$output.'</pre><br><br>', '<pre>php -v</pre>');
			$err_lvl = 3; $dis_login = 1;
		} else {
			$exploded = explode(' ',$phpversioncheck[0]);
			if($exploded[1] != phpversion()) {
				$err_msg = sprintf($lang['chkphpmulti'], phpversion(), "<u>\"other/phpcommand.php\"</u>", $exploded[1], "\"other/phpcommand.php\"</u>", "\"other/phpcommand.php\"</u>", '<pre>'.$phpcommand.'</pre>');
				if(getenv('PATH')!='') {
					$err_msg .= "<br><br>".sprintf($lang['chkphpmulti2'], '<br>'.getenv('PATH'));
				}			
				$err_lvl = 2;
			}
		}
	}

	if(!isset($cfg['webinterface_access_count']) || $cfg['webinterface_access_count'] != NULL) $cfg['webinterface_access_count'] = 0;
	if(!isset($cfg['webinterface_access_last']) || $cfg['webinterface_access_last'] != NULL) $cfg['webinterface_access_last'] = 0;

	if(($cfg['webinterface_access_last'] + 1) >= time()) {
		$waittime = $cfg['webinterface_access_last'] + 2 - time();
		$err_msg = sprintf($lang['errlogin2'],$waittime);
		$err_lvl = 3;
	} elseif ($cfg['webinterface_access_count'] >= 10) {
		enter_logfile(3,sprintf($lang['brute'], getclientip()));
		$err_msg = $lang['errlogin3'];
		$err_lvl = 3;
		$bantime = time() + 299;
		if($mysqlcon->exec("INSERT INTO `$dbname`.`cfg_params` (`param`,`value`) VALUES ('webinterface_access_last','{$bantime}'),('webinterface_access_count','0') ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)") === false) { }
	} elseif (isset($_POST['username']) && hash_equals($_POST['username'], $cfg['webinterface_user']) && password_verify($_POST['password'], $cfg['webinterface_pass'])) {
		$_SESSION[$rspathhex.'username'] = $cfg['webinterface_user'];
		$_SESSION[$rspathhex.'password'] = $cfg['webinterface_pass'];
		$_SESSION[$rspathhex.'clientip'] = getclientip();
		enter_logfile(6,sprintf($lang['brute2'], getclientip()));
		if($mysqlcon->exec("INSERT INTO `$dbname`.`cfg_params` (`param`,`value`) VALUES ('webinterface_access_count','0') ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)") === false) { }
		header("Location: $prot://".$_SERVER['HTTP_HOST'].rtrim(dirname($_SERVER['PHP_SELF']), '/\\')."/bot.php");
		exit;
	} elseif(isset($_POST['username'])) {
		$nowtime = time();
		enter_logfile(5,sprintf($lang['brute1'], getclientip(), htmlspecialchars($_POST['username'])));
		$cfg['webinterface_access_count']++;
		if($mysqlcon->exec("INSERT INTO `$dbname`.`cfg_params` (`param`,`value`) VALUES ('webinterface_access_last','{$nowtime}'),('webinterface_access_count','{$cfg['webinterface_access_count']}') ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)") === false) { }
		$err_msg = $lang['errlogin'];
		$err_lvl = 3;
	}

	if(isset($_SESSION[$rspathhex.'username']) && hash_equals($_SESSION[$rspathhex.'username'], $cfg['webinterface_user']) && hash_equals($_SESSION[$rspathhex.'password'], $cfg['webinterface_pass'])) {
		header("Location: $prot://".$_SERVER['HTTP_HOST'].rtrim(dirname($_SERVER['PHP_SELF']), '/\\')."/bot.php");
		exit;
	}

	require_once('_nav.php');
	?>
			<div id="page-wrapper" class="webinterface_index">
				<div class="auth-shell">
					<aside class="auth-brand" aria-hidden="true">
						<div class="auth-brand-top">
							<span class="brand-mark"><img src="../tsicons/rs.png" alt=""></span>
						</div>
						<div class="auth-brand-body">
							<h2 class="auth-brand-title">TSN <br>Ranksystem</h2>
							<p class="auth-brand-note"><?PHP echo $lang['wi']; ?></p>
						</div>
						<div class="auth-brand-foot"><?PHP echo $cfg['version_current_using']; ?></div>
					</aside>
					<main class="auth-panel">
						<div class="auth-card">
							<h1><?PHP echo $lang['isntwiusrh']; ?></h1>
							<?PHP if(isset($err_msg)) error_handling($err_msg, $err_lvl); ?>
							<form id="loginForm" class="auth-form" method="POST">
								<div class="mb-3">
									<label class="form-label" for="login-username"><?PHP echo $lang['user']; ?></label>
									<div class="input-group">
										<span class="input-group-text"><i class="fas fa-user" aria-hidden="true"></i></span>
										<input type="text" class="form-control" id="login-username" name="username" placeholder="<?PHP echo $lang['user']; ?>" maxlength="21588" autocomplete="username" autofocus>
									</div>
								</div>
								<div class="mb-3">
									<label class="form-label" for="login-password"><?PHP echo $lang['pass']; ?></label>
									<div class="input-group">
										<span class="input-group-text"><i class="fas fa-lock" aria-hidden="true"></i></span>
										<input type="password" class="form-control" id="login-password" name="password" placeholder="<?PHP echo $lang['pass']; ?>" maxlength="21588" autocomplete="current-password">
									</div>
								</div>
								<?PHP
								if(isset($dis_login) && $dis_login == 1) {
									echo '<button type="submit" class="btn btn-primary" disabled>',$lang['login'],'</button>';
								} else {
									echo '<button type="submit" class="btn btn-primary">',$lang['login'],'</button>';
								}
								?>
							</form>
							<p class="auth-foot">
								<a href="resetpassword.php"><?PHP echo $lang['pass5']; ?></a>
							</p>
						</div>
					</main>
				</div>
			</div>
		</div>
	</body>
	</html>
<?PHP
} catch(Throwable $ex) { }
?>