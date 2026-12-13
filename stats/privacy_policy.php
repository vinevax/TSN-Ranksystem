<?PHP
/*
 * Modified 2026-12-12 to 2026-12-13 by VineVax (https://github.com/vinevax/TSN-Ranksystem):
 * Bootstrap 3.4.1 to 5.3.3 frontend migration.
 * See the NOTICE file for details.
 */
require_once('_preload.php');

try {
	?>
			<div id="page-wrapper" class="stats_privacy_policy">
	<?PHP if(isset($err_msg)) error_handling($err_msg, $err_lvl); ?>
				<div class="container-fluid">
					<div class="row">
						<div class="col-lg-12">
							<h1 class="pb-2 mb-4 border-bottom">
								<?PHP echo $lang['privacy']; ?>
							</h1>
						</div>
					</div>
					<?PHP if ($cfg['stats_imprint_switch'] == 1) { ?>
						<div class="row">
							<div class="col-lg-12">
								<?PHP echo $cfg['stats_imprint_privacypolicy']; ?>
							</div>
						</div>
					<?PHP } else { ?>
						<div class="row">
							<div class="col-lg-12">
								<h5><strong><span class="text-danger"><?PHP echo $lang['module_disabled']; ?></span></strong></h5>
							</div>
						</div>
					<?PHP } ?>
				</div>
			</div>
		</div>
		<?PHP require_once('_footer.php'); ?>
	</body>
	</html>
<?PHP
} catch(Throwable $ex) { }
?>