<?php
try {
     require_once dirname(__FILE__) . "/../../../../core/php/core.inc.php";

     if (!jeedom::apiAccess(init('apikey'), 'ankereufy')) {
       	echo __('Vous n\'etes pas autorisé à effectuer cette action', __FILE__);
        die();
     }
     if (init('test') != '') {
        echo 'OK';
        die();
     }
     $str = file_get_contents("php://input");
     log::add('ankereufy', 'debug','>>> ankereufyd message received: ' . $str);
     $msg = json_decode($str, true);

     if (!is_array($msg))
        die();

     if (isset($msg['ok'])) {
	if ($msg['ok'])
		ankereufy::handleResult($msg);
	else
	   log::add('ankereufy', 'error', 'error received from deamon: ' . $msg['error']);
     }
     else if (isset($msg['event']))
	ankereufy::handleEvent ($msg);
     else
        log::add('ankereufy', 'warning', 'unmanaged message received from deamon: ' . $str);
}
catch (Exception $e) {
    log::add('ankereufy', 'error', displayException($e));
}
?>
