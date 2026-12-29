<?php
/* This file is part of Jeedom.
*
* Jeedom is free software: you can redistribute it and/or modify
* it under the terms of the GNU General Public License as published by
* the Free Software Foundation, either version 3 of the License, or
* (at your option) any later version.
*
* Jeedom is distributed in the hope that it will be useful,
* but WITHOUT ANY WARRANTY; without even the implied warranty of
* MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
* GNU General Public License for more details.
*
* You should have received a copy of the GNU General Public License
* along with Jeedom. If not, see <http://www.gnu.org/licenses/>.
*/

/* * ***************************Includes********************************* */
require_once __DIR__  . '/../../../../core/php/core.inc.php';
require_once __DIR__  . '/ankerUtils.php';

class ankereufy extends eqLogic {

  public static $_encryptConfigKey = array('password');

  public static function backupExclude() {
    return [ 'resources/python_venv' ];
  }
/*
  public static function cron() {
    $deamon_info = self::deamon_info();
    if ($deamon_info['state'] != 'ok')
	return;
    $timeout = 1; // config::byKey('devices_timeout',__CLASS__);
    if ($timeout == 0)
        return;
    $timeout = $timeout * 60;
    $eqLogics = eqLogic::byType(__CLASS__);
    foreach ($eqLogics as $eqLogic)
	if ($eqLogic->getIsEnable()) {
	   $lastUpd = strtotime($eqLogic->getStatus('lastCommunication'));
	   log::add(__CLASS__, 'debug', '['. __FUNCTION__ . '], now = ' . strtotime('now') . ' lastcomm: ' . $lastUpd);
	   if ((strtotime('now') - $timeout) > $lastUpd)
		$eqLogic->checkAndUpdateCmd('present', false);
	}
  }
*/
  public static function deamon_info() {
    $rc = array();
    $rc['log'] = __CLASS__;
    $rc['state'] = 'nok';
    $pid_file = jeedom::getTmpFolder(__CLASS__) . '/deamon.pid';
    if (file_exists($pid_file)) {
        if (@posix_getsid(trim(file_get_contents($pid_file))))
            $rc['state'] = 'ok';
        else
            shell_exec(system::getCmdSudo() . 'rm -rf ' . $pid_file . ' 2>&1 > /dev/null');
    }
    $rc['launchable'] = 'ok';
    $mode = config::byKey('eufyMode', __CLASS__);
    if ($mode == 'local') {
	$compose_version=shell_exec(system::getCmdSudo() . " docker compose version|sed 's:.*version ::g'");
        if (shell_exec(system::getCmdSudo() . ' which docker | wc -l') != 1) {
	   $rc['launchable'] = 'nok';
	   $rc['launchable_message'] = __("Docker non installé, lancez l'installation des dépendances", __FILE__);
	}
        elseif ($compose_version == "") {
	   $rc['launchable'] = 'nok';
	   $rc['launchable_message'] = __("Module docker compose non installé, lancez l'installation des dépendances", __FILE__);
	}
    }

    $container = config::byKey('container', __CLASS__,array());
    if ($container['host'] == '') {
        $rc['launchable'] = 'nok';
        $rc['launchable_message'] = __('L\'IP du container n\'est pas configurée', __FILE__);
    }
    elseif ($container['port'] == '') {
        $rc['launchable'] = 'nok';
        $rc['launchable_message'] = __('Le port n\'est pas configuré', __FILE__);
    }
    // log::add(__CLASS__, 'debug', '[' . __FUNCTION__ . '] state: '. $rc['state'] . ' launchable: ' . $rc['launchable']);
    return $rc;
  }

  public static function deamon_start() {
    self::deamon_stop();
    $deamon_info = self::deamon_info();
    if ($deamon_info['launchable'] != 'ok')
        throw new Exception(__('Veuillez vérifier la configuration', __FILE__));
    if (! ankerUtils::testService()) {
	ankerUtils::send_alert('Container eufy-bridge non connecté au Cloud');
	return false;
    }
    log::add(__CLASS__, 'info', '*** Lancement du démon ankereufyd ***');
    $cmd = ankerUtils::getPyCmdLine();
    $result = exec($cmd . ' >> ' . log::getPathToLog('ankereufy_daemon') . ' 2>&1 &');
    $i = 0;
    while ($i < 5) {
	$deamon_info = self::deamon_info();
	if ($deamon_info['state'] == 'ok')
	    break;
	sleep(1);
	$i++;
    }
    if ($i >= 10) {
	log::add(__CLASS__, 'error', __('Impossible de lancer le démon, vérifiez le log', __FILE__), 'unableStartDeamon');
 	return false;
    }
    sleep(3);
    log::add(__CLASS__, 'info', 'Démon ankereufyd lancé');
    //ankereufy::refreshAllDevices();
    message::removeAll(__CLASS__, 'unableStartDeamon');
    return true;
  }

  public static function deamon_stop() {
    log::add(__CLASS__, 'info', '*** Arrêt du démon ankereufyd ***');
    $pid_file = jeedom::getTmpFolder(__CLASS__) . '/deamon.pid'; // ne pas modifier
    if (file_exists($pid_file)) {
        $pid = intval(trim(file_get_contents($pid_file)));
        system::kill($pid);
    }
    system::kill('ankereufyd.py');
    cache::set('ankereufy::container_ok',false);
    cache::set('ankereufy::online',false);
    while ($i < 5) {
	$deamon_info = self::deamon_info();
	if ($deamon_info['state'] == 'nok')
	   break;
	sleep(1);
	$i++;
    }
  }

  public static function sendToDaemon($params) {
    $deamon_info = self::deamon_info();
    if ($deamon_info['state'] != 'ok')
	throw new Exception("Le démon n'est pas démarré");
    $params['apikey'] = jeedom::getApiKey(__CLASS__);
    $id = cache::byKey('ankereufy::bridgeId')->getValue();
    $params['messageId'] = $id;
    $payload = json_encode($params);
    log::add(__CLASS__, 'debug',  '['. __FUNCTION__ . '] msg: ' . $payload);

    $socket = socket_create(AF_INET, SOCK_STREAM, 0);
    socket_connect($socket, '127.0.0.1', config::byKey('socketPort', __CLASS__, '50500'));
    socket_write($socket, $payload, strlen($payload));
    socket_close($socket);
  }

  public static function discoverItfs() {
    log::add(__CLASS__, 'debug',  '['. __FUNCTION__ . ']');
    $devs = cache::byKey('ankereufy::devices')->getValue();
    log::add(__CLASS__, 'debug',  '['. __FUNCTION__ . '] devices: ' . json_encode($devs));
    foreach ($devs as $dev)
    	ankereufy::discoverItf ($dev);
    ankereufy::refreshAllDevices();
  }

  public static function discoverItf($dev) {
    $sno = $dev['sn'];
    log::add(__CLASS__, 'debug',  '['. __FUNCTION__ . '] device: ' . $sno . ' / '. $dev['name']);
    $eqLogic = eqLogic::byLogicalId($sno, __CLASS__);
    if (is_object($eqLogic) && (! $eqLogic->getIsEnable()))
	return;

    ankereufy::createDevice($dev);
    log::add(__CLASS__, 'info', 'discovering device properties: ' . $dev['name'] . ' s/no: ' . $sno);
    $params = array('cmd' => 'device.properties', 'sn' => $sno); // 'messageId' => $dev['sn']
    ankereufy::sendToDaemon($params);
    sleep(1);
  }

  public static function handleResult($msg) {
    log::add(__CLASS__, 'debug', '[' . __FUNCTION__ . '] msg received: ' . json_encode($msg));
    $result = $msg['ok'];
    if (!isset($result)) {
	log::add(__CLASS__, 'warning', '[' . __FUNCTION__ . '] unexpected error: ' . $msg['messageId'] . ': ' . $msg['errorCode']);
	return;
    }
    if (isset($msg['device'])) {
	$sno = $msg['device']['sn'];
	log::add(__CLASS__, 'debug','>>> ' . $sno . ' device info message received');
	$eqLogic = eqLogic::byLogicalId($sno, __CLASS__);
	if (! is_object($eqLogic)) {
	   log::add(__CLASS__, 'error', $sno . ': eqLogic not found');
	   return;
	}
	if (! $eqLogic->getIsEnable())
	   return;
	$eqLogic->updateDeviceInfo($msg['device']);
    }
    else if (isset($msg['devices'])) {
        log::add(__CLASS__, 'debug','>>> Devices info message received');
        cache::set('ankereufy::devices', $msg['devices']);
        ankereufy::updateDevicesInfo($msg['devices']);
    }
    else if (isset($msg['properties'])) {
        log::add(__CLASS__, 'debug','>>> '. $msg['sn'] . ' device properties message received');
	$eqLogic = eqLogic::byLogicalId($msg['sn'], __CLASS__);
	if (is_object($eqLogic)) {
	    foreach ($msg['properties'] as $prop)
	 	$eqLogic->createProperty($prop);
	}
    }
  }

  public static function handleEvent($msg) {
     log::add(__CLASS__, 'debug','[' . __FUNCTION__ . '] msg received: ' .  json_encode($msg));
     if (!isset($msg['event'])) {
        log::add(__CLASS__, 'warning', '[' . __FUNCTION__ . '] unexpected error: ' . $msg);
        return;
     }

     if ($msg['event'] == 'propertyChanged') {
	log::add(__CLASS__, 'debug','[' . __FUNCTION__ . '] propertyChanged event');
	ankereufy::updateEventInfo($msg['deviceSn'], $msg['property'],$msg['value']);
     }
     else if ($msg['event'] == 'streamState') {
	log::add(__CLASS__, 'debug','[' . __FUNCTION__ . '] streamState event');
	ankereufy::updateEventInfo($event['deviceSn'], 'rtspStream', $msg['active']);
     }
     else if ($msg['event'] == 'personDetected') {
	log::add(__CLASS__, 'debug','[' . __FUNCTION__ . '] personDetected event');
	 ankereufy::updateEventInfo($msg['deviceSn'], 'personDetected',true);
     }
     else if ($msg['event'] == 'eventImageUpdated') {
	log::add(__CLASS__, 'debug','[' . __FUNCTION__ . '] eventImageUpdated event');
	ankereufy::updateEventInfo($msg['deviceSn'], 'snapshot');
     }
/*
a reintegrer dans updateEventInfo?
     else if ($event['event'] == 'connected')
	ankereufy::updateDeviceInfo($event['sno'], 'present', true);
*/
     else
	log::add(__CLASS__, 'warning', '[' . __FUNCTION__ . '] unexpected event: ' . json_encode($msg));
  }

  public static function createDevice($msg) {
    $sno = $msg['sn'];
    log::add(__CLASS__, 'debug','[' . __FUNCTION__ . '] sno: ' . $sno . ' properties: ' . json_encode($msg));
    $eqLogic = eqLogic::byLogicalId($sno, __CLASS__);
    if (!is_object($eqLogic)) {
	log::add(__CLASS__, 'info', '['. __FUNCTION__ . '] Creating new device: ' . $msg['name'] . ' s/no: ' . $sno);
	$eqLogic = new self();
	$eqLogic->setLogicalId($sno);
	$eqLogic->setName($msg['name']);
	$eqLogic->setEqType_name(__CLASS__);
	$eqLogic->setIsEnable(1);
	$eqLogic->setIsVisible(1);
	$eqLogic->setCategory('security', 1);
	$eqLogic->setObject_id(19); // tmp
        $eqLogic->setConfiguration('eufyName', $msg['name']); // nom dans l'app Eufy
        $eqLogic->setConfiguration('eufyModel', $msg['model']);
        $eqLogic->setConfiguration('eufyModelName', $msg['modelName']);
        $eqLogic->setConfiguration('codec', $msg['codec']);
	$eqLogic->setConfiguration('capabilities', json_encode($msg['capabilities']));
	$eqLogic->save();
	if (isset($msg['canReboot']) && $msg['canReboot'])
	    $eqLogic->createCustomCmd('action','other', 'reboot','Restart','icon fas fa-power-off');
    }
    else {
        log::add(__CLASS__, 'info', 'Device already exists: ' . $eqLogic->getName() . ' s/no: ' . $sno);
	if (! $eqLogic->getIsEnable())
	    return;
    }
  }

  public static function refreshAllDevices() {
    log::add(__CLASS__, 'debug',  '['. __FUNCTION__ . ']');
    $params = array('cmd' => 'devices.list');
    ankereufy::sendToDaemon($params);
  }

  public function refreshDevice() {
    log::add(__CLASS__, 'debug',  '['. __FUNCTION__ . ']');
    $params = array('cmd' => 'device.state', 'sn' => $this->getLogicalid());
    ankereufy::sendToDaemon($params);
  }

  public static function updateDevicesInfo($devs) {
    foreach ($devs as $dev) {
        $sno = $dev ['sn'];
	$eqLogic = eqLogic::byLogicalId($sno, __CLASS__);
    	if (! is_object($eqLogic))
	   continue;
	if (! $eqLogic->getIsEnable())
	   continue;
	$eqLogic->updateDeviceInfo($dev);
    }
  }

  public function updateDeviceInfo($dev) {
    log::add(__CLASS__, 'debug', '['. __FUNCTION__ . '] device: '. $this->getName()
	.' s/no: '. $dev['sn']);
    foreach ($dev['state'] as $prop => $val)
	$this->updateDeviceProp($prop, $val);

    if ($this->hasTrait('snapshot')) {
	$url = ankerUtils::updateSnapshot($dev['sn']);
	$this->checkAndUpdateCmd('snapshot', $url);
    }
    if ($this->hasTrait('person_detection')) {
	$this->updateDeviceProp('personDetected', false);
    }
  }


  public static function updateEventInfo($sno, $prop, $val=null) {
    log::add(__CLASS__, 'debug', '['. __FUNCTION__ . '] sno: ' . $sno . ' property: ' . $prop . ' value: ' . $val);
    $eqLogic = eqLogic::byLogicalId($sno, __CLASS__);
    if (! is_object($eqLogic)) {
	log::add(__CLASS__, 'error', $sno . ': eqLogic not found');
	return;
    }
    if (! $eqLogic->getIsEnable())
	return;

    if (($prop == 'snapshot') && ($eqLogic->hasTrait('snapshot'))) {
        $url = ankerUtils::updateSnapshot($sno,'stored');
        $eqLogic->checkAndUpdateCmd('snapshot', $url);
    }
    else
	$eqLogic->updateDeviceProp($prop, $val);
  }

  public function updateDeviceProp($property, $value) {
//    log::add(__CLASS__, 'debug', '['. __FUNCTION__ . '] device: '. $this->getName() .' s/no: '
//	. $this->getLogicalId() . ' property: ' . $property . ' value: ' . $value);
    if (is_array($value))
	return;

    $cmd = $this->getCmd('info', $property);
    if (is_null($cmd) || (! $cmd)) {
        // log::add(__CLASS__, 'debug', ' > commande non trouvée: ' . $property);
        return;
    }
    log::add(__CLASS__, 'info', '['. __FUNCTION__ . '] device: '. $this->getName() .' s/no: '
	. $this->getLogicalId() . ' property: ' . $property . ' value: ' . $value);

    if ($property == 'battery')
       $this->batteryStatus($value);

    if (($cmd->getGeneric_type() == 'LIGHT_COLOR') && (! is_array(json_decode($value))))
       $value = ankerUtils::rgb2hex($value);

    if ($cmd->sendEvent($value))
	log::add(__CLASS__, 'debug', '>>> device info updated, property: '. $property);

    $this->checkAndUpdateCmd('present', true);
  }

  public function getImage() {
    $model = substr($this->getConfiguration('eufyModel'), 0, 5);
    return ankerUtils::getPicture($model);
  }

  public function createProperty($prop) {
   $sno = $this->getLogicalId();
   $cmd = $this->getCmd(null, $prop['name']);
   if (!is_object($cmd)) {
	log::add(__CLASS__, 'debug', '['. __FUNCTION__ . '] sno: ' . $sno .' prop: ' . json_encode($prop));
	$id = $prop['name'];
	$name = ankerUtils::genCmdName($id);
	$type = $prop['writable'] ? 'action' : 'info';
	log::add(__CLASS__, 'debug', '['. __FUNCTION__ . ']  type: ' . $type . ' prop: ' .  json_encode($prop));
	$info = $this->createCmd('info', $prop, $id, $name);
	if ($type == 'action') {
	    if (($prop['type'] == 'bool') || ($prop['kind'] == 'boolean')) { // ha-eufy-sdk-bridge/issues #46
		$this->createActionCmd($prop, $id.':on', $name .' On', $info);
		$this->createActionCmd($prop, $id.':off', $name .' Off', $info);
	    } else if (($prop['type'] == 'number') || ($prop['type'] == 'enum')) {
		$this->createActionCmd($prop, $id.':set', 'Set '. $name, $info);
/*
		if ($id != 'guardMode') {
		    $info->setIsVisible(0);
		    $info->save();
		}
*/
	    }
	}
   }
  }

  public function createActionCmd($prop, $id, $name, $info) {
   log::add(__CLASS__, 'debug', '['. __FUNCTION__ . '] id= '. $id);
   $cmd = $this->createCmd('action', $prop, $id, $name);
   if (! is_object($info))
	return;
   $cmd->setValue($info->getId());
   $cmd->save();
  }

  public function createCmd($type, $prop, $id, $name) {
   log::add(__CLASS__, 'debug', '['. __FUNCTION__ . '] device: ' . $this->getName() . ' s/no: ' . $this->getLogicalId() .
        ' id: ' . $id .' / eufyType: ' . $prop['type'] . ' / type: '.$type);

   $cmd = new ankereufyCmd();
   $cmd->setLogicalId($id); // key
   $cmd->setEqLogic_id($this->getId());
   if (isset($prop['description']))
	$cmd->setConfiguration('description', $prop['description']);
   $cmd->setName($name);
   $cmd->setType($type);
   $cmd->setIsVisible(1);
   $cmd->setIsHistorized(0);
   if ($type == 'info') {
	$cmd->setTemplate('dashboard','line');
	$cmd->setTemplate('mobile','line');
	if (isset($prop['unit']))
	    $cmd->setUnite($prop['unit']);

	if (($prop['type'] == 'bool') || ($prop['kind'] == 'boolean')) { // ha-eufy-sdk-bridge/issues #46
	    $subtype = 'binary';
	    if ($prop['writable'])
		$cmd->setIsVisible(0); // on masque l'info
	}
	else if (($prop['type'] == 'number') || ($prop['type'] == 'enum')) {
	    $subtype = 'numeric';
	    if ($id == 'armingMode')
		$cmd->setCustomTemplate('cmd.info.numeric','EufyCam_lxr');
	}
	else {
	    $subtype = 'string';
	    if ($id == 'snapshot')
		$cmd->setCustomTemplate('cmd.info.string','ImageViewer_lxr');
	}
   } else {
	$subtype = 'other';
	if (isset($prop['enumValues'])) {
            $subtype ='select';
            $cmd->setConfiguration('listValue',ankerUtils::list2enum($prop['enumValues']));
	    $cmd->setCustomTemplate('cmd.action.select','List_lxr');
	}
	else if (($prop['type'] == 'bool') || ($prop['kind'] == 'boolean')) { // ha-eufy-sdk-bridge/issues #46
	    $cmd->setTemplate('dashboard','core::binarySwitch');
	    $cmd->setTemplate('mobile','core::binarySwitch');
	    $cmd->setCustomTemplate('cmd.action.other','BinarySwitch_lxr');
        }
	else if ($prop['type']== 'number') {
	    $subtype = 'slider';
	    if ((isset($prop['min'])) && (isset($prop['max']))) {
		$cmd->setConfiguration('minValue', $prop['min']);
		$cmd->setConfiguration('maxValue', $prop['max']);
	    }
	}
	else if (($prop['type']== 'object') && (strpos(strtolower($id),'color') !== false)) {
	    $subtype = 'color';
	    $cmd->setConfiguration('params', '[#color#]');
	}
	if ((isset($prop['min'])) && (isset($prop['max'])))
	    $subtype = 'slider';
   }
   $cmd->setSubType($subtype);
   $gentype = ankerUtils::mapGenericType($id,$type,$prop['type']);
   $cmd->setGeneric_type($gentype);
   log::add(__CLASS__, 'info', '>>> Device s/no: ' . $this->getLogicalId() . ' - '. $this->getName() .
	': created prop id: ' . $id .' / eufyType: ' . $prop['type'] . ' / type: '.$type . ' / subtype: '.$subtype .
	' / generic: ' . $gentype);
 
   $cmd->save();
   return $cmd;
  }

  public function createCustomCmd($type, $stype, $id, $name, $icon=null) {
   $cmd = $this->getCmd(null, $id);
   if (is_object($cmd))
	return $cmd;

   $prop = array('name' => $id, 'type' => $stype);
   $cmd = $this->createCmd($type, $prop,$id,$name);
   $cmd->setConfiguration('other',1);
   if ($icon)
	$cmd->setDisplay('icon', '<i class="icon ' . $icon . '"></i>');
   $cmd->save();
   return $cmd;
  }

  // Fonction exécutée automatiquement avant la création de l'équipement
  public function preInsert() {
  }

  // Fonction exécutée automatiquement après la création de l'équipement
  public function postInsert() {
  }

  // Fonction exécutée automatiquement avant la mise à jour de l'équipement
  public function preUpdate() {
  }

  // Fonction exécutée automatiquement après la mise à jour de l'équipement
  public function postUpdate() {
  }

  // Fonction exécutée automatiquement avant la sauvegarde (création ou mise à jour) de l'équipement
  public function preSave() {
  }

  // Fonction exécutée automatiquement après la sauvegarde (création ou mise à jour) de l'équipement


  public function postSave() {
   // log::add(__CLASS__, 'debug', '['. __FUNCTION__ . '] for: '. $this->getName());
   $this->createCustomCmd('action','other', 'refresh','Refresh','kiko-reload-arrow');
   $this->createCustomCmd('info','boolean', 'present','Present'); //,'kiko-check');
   $traits = json_decode($this->getConfiguration('capabilities'));
   if ($this->hasTrait('person_detection'))
	$this->createCustomCmd('info','boolean','personDetected', 'Person');
   if ($this->hasTrait('snapshot'))
	$this->createCustomCmd('info','other','snapshot', 'Snapshot URL'); // ,'kiko-picture');
   if ($this->hasTrait('ptz')) {
	$this->createCustomCmd('action','other','action:left','Left','fas fa-chevron-left');
	$this->createCustomCmd('action','other','action:right','Right','fas fa-chevron-right');
	$this->createCustomCmd('action','other','action:up','Up','fas fa-chevron-up');
	$this->createCustomCmd('action','other','action:down','Down','fas fa-chevron-down');
	//$this->createCustomCmd('action','other','device','calibrate','Calibrate','fas fa-expand-arrows-alt');
   }
/*
   if ($this->hasTrait('video')) {
	$this->createCustomCmd('info','other','stream','Streaming URL');
	$this->checkAndUpdateCmd('stream', ankerUtils::getBaseURL() . '/stream/' . $this->getLogicalId());
   }
*/
   if ($this->hasTrait('siren')) {
	$cmd = $this->createCustomCmd('action','other','action:trigger','Trigger Alarm', 'fas fa-bell');
	$cmd->setConfiguration('args','[1]');
	$cmd->save();
	$this->createCustomCmd('action','other','action:stop','Stop Alarm', 'fas fa-bell-slash');
   }
  }

  // Fonction exécutée automatiquement avant la suppression de l'équipement
  public function preRemove() {
  }

  // Fonction exécutée automatiquement après la suppression de l'équipement
  public function postRemove() {
  }

  public function hasTrait($t) {
    $traits = json_decode($this->getConfiguration('capabilities'));
    //log::add(__CLASS__, 'debug', '['. __FUNCTION__ . '] ' . $this->getLogicalId() . ': ' . in_array($t, $traits));
    return in_array($t, $traits);
  }

  public static function isListening() {
    $b = cache::byKey('ankereufy::container_ok')->getValue();
//  log::add(__CLASS__, 'debug', 'isListening: ' .  $b);
    return $b;
  }

  public static function isOnline() {
    $online = cache::byKey('ankereufy::online')->getValue();
//  log::add(__CLASS__, 'debug', 'isOnline: ' . $online);
    return $online ;
  }

  public static function installImage() {
    ankerUtils::setupContainer('install');
  }

}

class ankereufyCmd extends cmd {

  public function setCustomTemplate($type, $id) {
   $itfs = array('dashboard','mobile');
   $baseDir =  __DIR__ . '/../../../../data/customTemplates/';
   foreach ($itfs as $itf) {
	$tpl = $baseDir . $itf .'/' . $type . '.'. $id . '.html';
	if(file_exists($tpl))
		$this->setTemplate($itf,'customtemp::' . $id);
   }
  }

  public function sendEvent($value) {
   if (($this->getLogicalId() == 'picture') || ($this->execCmd() != $this->formatValue($value))) {
	$this->event($value, null);
	return true;
   }
   return false;
  }

  // Exécution d'une commande
  public function execute($_options = array()) {
    $eqLogic = $this->getEqLogic();
    $cmdId = $this->getLogicalId();
    // log::add('ankereufy', 'debug', '['. __FUNCTION__ . '] cmd: ' . $cmdId . ' $_options: ' . json_encode($_options));
    $sno= $eqLogic->getLogicalId();

    if ($cmdId == 'refresh') {
	$eqLogic->refreshDevice();
	return;
    }
    else if ($cmdId == 'reboot')
	$params = array('cmd' => 'device.reboot', 'sn' => $sno);
    else if (str_contains($cmdId, 'action:')) {
	$action = preg_replace("/action:/", "", $cmdId);
	$params = array('cmd' => 'device.action', 'sn' => $sno, 'action' => $action);
	$args = $this->getConfiguration('args');
	if ($args != '')
	   $params ['args'] = json_decode($args);
	   // $params = array_merge($params, array('args' => json_decode($args)));
    } else {
        $enable = preg_replace("/:on$/", "", $cmdId);
        $disable = preg_replace("/:off$/", "", $cmdId);
        $set = preg_replace("/:set.*$/", "", $cmdId);
	$str = preg_replace("/:[0-9]/","",$cmdId);
	$prop = preg_replace("/:.*/","", $str);
	$action = preg_replace("/.*:/","", $str);
	$value = preg_replace("/[^0-9.]/","", $cmdId);

  	if ($enable != $cmdId)
	   $params = array('cmd' => 'device.set', 'sn' => $sno, 'name' => $enable, 'value' => 'true');
   	else if ($disable != $cmdId)
           $params = array('cmd' => 'device.set', 'sn' => $sno, 'name' => $disable, 'value' => 'false');
	else if ($set != $cmdId) {
	   switch($this->getSubType()) {
		case 'slider':
		   $value = $_options['slider']; // slider
		   break;
		case 'select':
		   $value = $_options['select']; // combo list
		   break;
		case 'color':
		   $value = $_options['color']; // couleur
		   $value = ankerUtils::hex2rgb($value);
		   break;
		case 'other':
		   if ($value == '')
			$value = intval($this->getConfiguration('value'));
	   }
           $params = array('cmd' => 'device.set', 'sn' => $sno, 'name' => $set, 'value' => $value);
	}
    }
    log::add('ankereufy', 'debug', '['. __FUNCTION__ . '] send to daemon: ' . json_encode($params));
    ankereufy::sendToDaemon($params);
  }
}
