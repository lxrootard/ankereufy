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
class ankerUtils {

  public static function initConfig() {
    $mode = config::byKey('eufyMode', 'ankereufy');
    log::add('ankereufy', 'debug', '[' . __FUNCTION__ .'] mode: ' . $mode);
    $f = __DIR__ . '/../../resources/ankereufy';
    if (file_exists($f))
	chmod ($f, 755);
    self::initContainerSettings();
    config::save('socketPort','50500', 'ankereufy');
    if (empty($mode)) {
        config::save('eufyMode','local', 'ankereufy');
        config::save('targetVersion', 'latest', 'ankereufy');
        cache::set('ankereufy::online',false);
        ankerUtils::updateYaml();
    }
  }

  public static function initContainerSettings() {
    $container = config::byKey('container','ankereufy',array());
    if (empty($container)) {
	$container['host'] = 'localhost';
	$container['port'] = '3000';
	config::save('container',json_encode($container),'ankereufy');
    }
    return $container;
  }

  public static function getPicture($model) {
    $f = __DIR__ . '/../../data/tmp/' . $model . '.png';
    if (file_exists($f))
        return 'plugins/ankereufy/data/tmp/' . $model . '.png' .'?ts=' . @filemtime($f);
    else {
	$f = __DIR__ . '/../../core/config/devices/' . $model . '.png';
	if (file_exists($f))
            return 'plugins/ankereufy/core/config/devices/' . $model . '.png' .'?ts=' . @filemtime($f);
	else {
	    $f = __DIR__ . '/../../plugin_info/ankereufy_icon.png';
            return 'plugins/ankereufy/plugin_info/ankereufy_icon.png' .'?ts=' . @filemtime($f);
	}
    }
  }

  public static function uploadPicture ($pic, $model) {
    //log::add('ankereufy', 'debug', '[' . __FUNCTION__ . '] pic=' . $pic['name'] . ' modèle=' . $model);
    $dir = __DIR__ . '/../../data/tmp/';
    if (!file_exists($dir))
        mkdir ($dir,0755,true);

    $f = file_get_contents($pic['tmp_name']);
    file_put_contents($dir . $model . '.png', $f);
  }

  public static function resetPicture ($model) {
    // log::add('ankereufy', 'debug', '[' . __FUNCTION__ . '] modèle=' . $model);
    $fname = __DIR__ . '/../../data/tmp/' . $model . '.png';

    if (file_exists($fname))
        unlink($fname);
  }

  public static function getPyPath() {
    if (method_exists('system', 'getCmdPython3')) // pour core < 4.4.7
        $pyExec = system::getCmdPython3('ankereufy');
    else
	$pyExec = '/usr/bin/python3';

    // log::add('ankereufy', 'debug', 'Py executable: ' . $pyExec);
    return $pyExec;
  }

  public static function getPyCmdLine() {
    $osVersion = shell_exec("lsb_release -r|awk '{ print $2 }'");
    $pyExec = self::getPyPath();
    log::add('ankereufy', 'debug', 'debian OS version: ' . $osVersion);
    log::add('ankereufy', 'debug', 'Py executable: ' . $pyExec);
    $container = self::initContainerSettings();
    $schemaVersion = cache::byKey('ankereufy::version')->getValue();
    $path = realpath(dirname(__FILE__) . '/../../resources/ankereufyd'); // répertoire du démon
    $cmd = $pyExec . ' ' . $path . '/ankereufyd.py'; // nom du démon
    $cmd .= ' --loglevel ' . log::convertLogLevel(log::getLogLevel('ankereufy'));
    $cmd .= ' --socketport ' . config::byKey('socketPort', 'ankereufy', '50500');
    $cmd .= ' --callback ' . network::getNetworkAccess('internal', 'proto:127.0.0.1:port:comp') . '/plugins/ankereufy/core/php/jeeankereufy.php';
    $cmd .= ' --host "' . trim(str_replace('"', '\"', $container['host'])) . '"'; // on rajoute les paramètres utiles à votre démon
    $cmd .= ' --port "' . trim(str_replace('"', '\"', $container['port'])) . '"'; // second parametre
    $cmd .= ' --schemaversion "' . trim(str_replace('"', '\"', $schemaVersion)) . '"';
    $cmd .= ' --apikey ' . jeedom::getApiKey('ankereufy'); // l'apikey pour authentifier les échanges suivants
    $cmd .= ' --pid ' . jeedom::getTmpFolder('ankereufy') . '/deamon.pid'; // et on précise le chemin vers le pid file (ne pas modifier)
    return $cmd;
  }

  public static function mapGenericType($id, $type, $eufyType) {
   if ($type == 'info') {
	if ($id == 'battery')
            return 'BATTERY';
	else if (($id == 'guardMode') || ($id == 'currentMode'))
            return 'ALARM_MODE';
	else if ($id == 'enabled')
            return 'ALARM_ARMED';
	else if (stripos($id, 'volume') !== false)
            return 'VOLUME';
	else if ((stripos($id, 'alarm') !== false) || (stripos($id, 'state') !== false))
            return 'ALARM_STATE';
	else if (stripos($id, 'recording') !== false)
            return 'CAMERA_RECORD';
	else if (stripos($id, 'power') !== false)
            return 'POWER';
	else if ($eufyType == 'object') {
	    if (stripos($id, 'picture') !== false)
		return 'CAMERA_URL';
	    else
		return 'LIGHT_COLOR';
	} else
	    return 'GENERIC_INFO';
   } else {
	if (stripos($id, 'guardMode') !== false)
	    return 'ALARM_SET_MODE';
	else if (stripos($id, 'volume') !== false)
	    return 'SET_VOLUME';
	else if (stripos($id, 'color') !== false)
	    return 'LIGHT_SET_COLOR';
	else
	    return 'GENERIC_ACTION';
   }
  }

  public static function genCmdName($id) {
   $str = preg_replace('/(?<=[a-z0-9])(?=[A-Z])|(?<=[A-Z])(?=[A-Z][a-z])/', ' ', $id);
   return ucwords($str);
  }

  public static function list2enum($list) {
   $enum = "";
   foreach ($list as $key => $val) {
	$enum .= $key . '|' . $val ;
	if (next($list)) $enum .= ";";
   }
//   log::add('ankereufy', 'debug', '['. __FUNCTION__ . '] ' . json_encode($list) .' => ' . $enum);
   return $enum;
  }

  public static function getBaseURL() {
    $container = config::byKey('container', 'ankereufy',array());
    return 'http://' . $container['host'] .':' . $container['port'];
  }

  public static function updateSnapshot($sno, $mode=null) {
    $mode = (is_null($mode))? '' : '?mode=' . $mode ;
    $imgUrl = '/snapshot/' . $sno . $mode;
    log::add('ankereufy', 'debug', '['. __FUNCTION__ . '] sno: ' . $sno . ' img URL: ' . $imgUrl);
    $container = config::byKey('container', 'ankereufy',array());
    $imgRoot= '/data/tmp/';
    $img = $sno . '.jpg';
    $dirName = __DIR__ . '/../..' . $imgRoot;
    if (!file_exists($dirName))
        mkdir ($dirName,0755,true);
    $fname = $dirName . $img;
    $urlRoot = '/plugins/ankereufy';

    $buf = file_get_contents(ankerUtils::getBaseURL() . $imgUrl);
    if (@getimagesizefromstring($buf) !== false) {
        file_put_contents($fname, $buf);
        return $urlRoot . $imgRoot . $img . '?ts=' . @filemtime($fname);
    } else {
	// log::add('ankereufy','warning', '['. __FUNCTION__ . ']: ' . json_decode($buf));
        return $urlRoot . '/data/no_snapshot.png';
    }
  }

  public static function hex2rgb($hex) {
    $r = hexdec(substr($hex, 1, 2));
    $g = hexdec(substr($hex, 3, 2));
    $b = hexdec(substr($hex, 5, 2));
    return array('red'=>$r, 'green'=>$g, 'blue'=>$b);
  }

  public static function rgb2hex ($json) {
    $a = json_decode($json,true);
    return '#' . sprintf('%02d',dechex($a['red']))
        . sprintf('%02d',dechex($a['green']))
        . sprintf('%02d',dechex($a['blue']));
  }

  public static function installDocker() {
   if ((shell_exec(system::getCmdSudo() . ' which docker | wc -l') != 1) ||
      (shell_exec(system::getCmdSudo() . " docker compose version|sed 's:.*version ::g'") == "")) {
        $msg = "*** Installation de docker, merci de patienter ***";
        event::add('jeedom::alert', array('level' => 'info', 'page' => 'ankereufy', 'message' => $msg));
        if (cache::exist('ankereufy::opInProgress'))
                $inProgress = cache::byKey('ankereufy::opInProgress')->getValue();
        else
                $inProgress = false;
        if ($inProgress)
                throw  new Exception(__("l'Opération " . $action . ' est déjà en cours, merci de patienter', __FILE__));
        cache::set('ankereufy::opInProgress', true);
        $log = log::getPathToLog('ankereufy_packages');
        shell_exec(system::getCmdSudo() . ' echo ' . $msg . ' >> ' . $log);
        shell_exec(system::getCmdSudo() . ' apt-get update' . ' >> ' . $log . ' 2>&1');
        shell_exec(system::getCmdSudo() . ' apt-get install ca-certificates curl' . ' >> ' . $log . ' 2>&1');
        shell_exec(system::getCmdSudo() . ' install -m 0755 -d /etc/apt/keyrings' . ' >> ' . $log . ' 2>&1');
        shell_exec(system::getCmdSudo() . ' curl -fsSL https://download.docker.com/linux/debian/gpg -o /etc/apt/keyrings/docker.asc' . ' >> ' . $log . ' 2>&1');
        shell_exec(system::getCmdSudo() . ' chmod a+r /etc/apt/keyrings/docker.asc');
        // Add the repository to Apt sources
        $file = '/etc/apt/sources.list.d/docker.list';
        $repo = 'deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.asc] https://download.docker.com/linux/debian
		$(. /etc/os-release && echo "$VERSION_CODENAME") stable';
        shell_exec(system::getCmdSudo() . ' echo ' . $repo . ' > ' . $file);
        shell_exec(system::getCmdSudo() . ' apt-get update' . ' >> ' . $log . ' 2>&1');
        shell_exec(system::getCmdSudo() . ' apt-get install -y docker-ce docker-ce-cli containerd.io docker-compose-plugin' . ' >> ' . $log . ' 2>&1');
        $msg = "*** Installation de docker terminée ***";
        shell_exec(system::getCmdSudo() . ' echo ' . $msg . ' >> ' . $log);
        event::add('jeedom::alert', array('level' => 'info', 'page' => 'ankereufy', 'message' => $msg));
        cache::set('ankereufy::opInProgress', false);
    } else
        log::add('ankereufy', 'debug', 'docker est déjà installé');
  }

  // init yaml file
  public static function updateYaml() {
        $path= realpath(__DIR__ . '/../..');
        $store_dir = $path . '/data/store';
        $yaml = 'docker-compose.yml';
        $file = $path . '/data/' . $yaml ;

        log::add('ankereufy', 'debug', "Mise à jour du fichier yaml " . $file);
        $user = config::byKey('username', 'ankereufy');
        $passwd = config::byKey('password', 'ankereufy');
	$container = self::initContainerSettings();
	$host = $container['host'];
        $port = $container['port'];
        $version = config::byKey('targetVersion', 'ankereufy');
        if (empty($user) or empty($passwd))
		ankerUtils::send_alert('Login ou password non renseignés');
		// throw new Exception(__('Login ou password non renseignés', __FILE__));
        if (empty($version))
                $version = 'latest';

        $compose = file_get_contents($path . '/resources/' . $yaml);
	$compose = str_replace('#host#', $host, $compose);
	$compose = str_replace('#port#', $port, $compose);

        $compose = str_replace('#store#', $store_dir, $compose);
        $compose = str_replace('#user#', $user, $compose);
        $compose = str_replace('#password#', $passwd, $compose);
        $compose = str_replace('#version#', $version, $compose);
        mkdir ($store_dir,0755,true);
        file_put_contents($file, $compose);
	chmod($file, 0600);
  }

  // eufy-bridge container management
  public static function setupContainer($action) {
        $msg = $action . ' du service eufy-bridge merci de patienter';
        log::add('ankereufy', 'info', ">>> Début de l'opération " . $action . ' du service eufy-bridge');
        event::add('jeedom::alert', array('level' => 'info', 'page' => 'ankereufy',
                'message' => $msg));
        $eufy = 'ghcr.io/mega-yfue/ha-eufy-sdk-bridge';
        $yaml = realpath(__DIR__ . '/../..') . '/data/docker-compose.yml';
        $cid  = shell_exec(system::getCmdSudo() . " docker ps -a | grep -i ankereufy|awk '{ print $1 }'");
        $images = shell_exec(system::getCmdSudo() . ' docker images -q ' . $eufy );
        log::add('ankereufy', 'debug','images installées: '. $images);
        log::add('ankereufy', 'debug','container actif: '. $cid);
        $log = log::getPathToLog('ankereufy');
        if (cache::exist('ankereufy::opInProgress'))
                $inProgress = cache::byKey('ankereufy::opInProgress')->getValue();
        else
                $inProgress = false;
        try {
          if ($inProgress)
                throw  new Exception(__("l'Opération " . $action . ' est déjà en cours, merci de patienter', __FILE__));
          cache::set('ankereufy::opInProgress', true);
          $arch = shell_exec(system::getCmdSudo() . ' uname -m');
          $arch = str_replace("\n", "", $arch);
          log::add('ankereufy', 'debug', 'hardware arch: ' . $arch);
          switch ($action) {
            case 'install':
                if ($cid != "")
                        throw new Exception(__("Le container n'est pas arrêté", __FILE__));
                if ($images != "")
                         throw new Exception(__("L'image est déjà installée", __FILE__));
                $version = config::byKey('targetVersion', 'ankereufy');
                $cmd = 'docker pull ' . $eufy . ':' . $version;
                if ($arch == 'aarch64')
                        $cmd = 'DOCKER_DEFAULT_PLATFORM=linux/arm64 ' . $cmd;
                log::add('ankereufy', 'debug', $cmd);
                shell_exec(system::getCmdSudo() . ' ' . $cmd . ' >> ' . $log . ' 2>&1');
                break;
            case 'start':
                if ($images == "")
                        throw new Exception(__("L'image n'est pas installée", __FILE__));
                if ($cid != "")
                        throw new Exception(__('Le container est déjà démarré', __FILE__));
                self::updateYaml();
                $cmd = 'docker compose -f '. $yaml .' up -d';
                if ($arch == 'aarch64')
                        $cmd = 'DOCKER_DEFAULT_PLATFORM=linux/arm64 ' . $cmd;
                log::add('ankereufy', 'debug', $cmd);
                $cid = shell_exec(system::getCmdSudo() . ' ' . $cmd . ' >> ' . $log . ' 2>&1');
                log::add('ankereufy', 'debug','container id: '. $cid);
                sleep(3);
                self::testService();
                break;
             case 'stop':
                if ($cid == "")
                        throw new Exception(__("Le container n'est pas démarré", __FILE__));
                $cmd = 'docker rm -f ' . $cid;
                log::add('ankereufy', 'debug', $cmd);
                shell_exec(system::getCmdSudo() . ' ' . $cmd . ' >> ' . $log . ' 2>&1');
                sleep(3);
                self::testService();
                break;
             case 'uninstall':
                if ($cid != "")
                        throw new Exception(__("Le container n'est pas arrêté", __FILE__));
                $ids = explode(PHP_EOL, $images);
                foreach ($ids as $id)
                        if ($id != '') {
                                $cmd = 'docker rmi --force '. $id;
                                log::add('ankereufy', 'debug', $cmd);
                                shell_exec(system::getCmdSudo() . ' ' . $cmd . ' >> ' . $log . ' 2>&1');
                        }
                break;
          }
          log::add('ankereufy', 'info', ">>> Fin de l'opération " . $action . ' du service eufy-bridge');
          event::add('jeedom::alert', array('level' => 'info', 'page' => 'ankereufy',
                'message' => $action . " terminé"));
        } catch (Exception $e) {
                event::add('jeedom::alert', array('level' => 'warning', 'page' => 'ankereufy',
                'message' => $e->getMessage()));
                log::add('ankereufy', 'warning', '>>> ' . $action . ' du service eufy-bridge: ' . $e->getMessage());
        }
        cache::set('ankereufy::opInProgress', false);
  }

 // vérif si container up&running

  public static function testService() {
	$container = self::initContainerSettings();
	cache::set('ankereufy::container_ok',false);
	cache::set('ankereufy::online',false);
	cache::set('ankereufy::version','');
        $url = $container['host'] .':' . $container['port'] . '/healthz';
        log::add('ankereufy', 'debug',  '>>> Testing eufy-sdk Mega service on '. $url);

	$curl = curl_init($url);
	curl_setopt_array($curl, [ CURLOPT_RETURNTRANSFER => true,
		CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 5 ]);
	$str = curl_exec($curl);
	curl_close($curl);
	if ($str === false) {
		log::add('ankereufy', 'warning', '[' . __FUNCTION__ . '] eufy-bridge error: ' . curl_error($curl)
			. '. rc='. curl_getinfo($curl, CURLINFO_HTTP_CODE));
		return false;
	} else {
		log::add('ankereufy', 'debug', 'curl result: '. $str);
		$rc = json_decode($str);
		log::add('ankereufy', 'debug', 'Eufy Mega connexion: ' . $rc->ok);
		log::add('ankereufy', 'debug', 'Authentication: ' . $rc->auth->state);
		log::add('ankereufy', 'debug', 'Push events: ' . $rc->pushConnected);
		log::add('ankereufy', 'debug', 'Schema version: ' . $rc->schemaVersion);
		log::add('ankereufy', 'debug', 'Bridge Id: ' . $rc->bridgeId);
		cache::set('ankereufy::container_ok',true);
		cache::set('ankereufy::bridgeId', $rc->bridgeId);
		if (($rc->pushConnected) && ($rc->ok)) {
			cache::set('ankereufy::online',true);
			cache::set('ankereufy::version',$rc->schemaVersion);
		}
		return true;
	}
  }

  public static function send_alert($msg) {
	log::add('ankereufy', 'error', __($msg, __FILE__), 'unableStartDeamon');
	event::add('jeedom::alert', array('level' => 'warning', 'page' => 'ankereufy','message' => $msg));
	throw new Exception($msg);
  }

}
