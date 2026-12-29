# Plugin Jeedom pour les devices/stations Anker Eufy 

![Logo Plugin](../images/ankereufy.png)
![Logo Jeedom](../images/jeedom.png)
![Logo Jeedom](../images/eufy_sdk.png)

## Documentation
- [Présentation](#presentation)
- [Configuration](#configuration)
- [Auto-Découverte](#auto-decouverte)
- [Synchronisation](#synchronisation)
- [Santé](#health)
- [Equipements](#equipments)
- [Bugs et dépannage](#troubleshooting)

### Présentation
Ce plugin utilise les nouveaux APIs Anker Eufy Mega, il est compatible avec toutes les caméras et bases disponibles [ici](https://mega-yfue.github.io/devices-gallery).
<br>Le plugin est basé sur la librairie [eufy-sdk](https://mega-yfue.github.io). Il utilise l'image docker `ha-eufy-sdk-bridge`.


### Configuration

Installer le plugin et ses dépendances.
<br>Vous avez le choix entre les modes local et distant pour docker ou lxc.

Note: 
<br>L'installation des dépendances n'installe PAS l'image `ha-eufy-sdk-bridge`.

#### 1. Paramètres communs
- Container Docker: adresse IP et port du container `ha-eufy-sdk-bridge`, `localhost:3000` par défaut
- Port socket deamon: port du deamon `ankereufyd`, `50500` par défaut. Ne changez pas cette valeur sauf si vous avez un conflit avec un autre plugin
- Tester: Vérifier la présence du container `ha-eufy-sdk-bridge` et sa connexion au service Cloud Eufy

Notes:
- Le daemon ne démarrera pas si le container `ha-eufy-sdk-bridge` ne peut pas se connecter au service Cloud Eufy.
- La version d'image installée (si elle existe) est indiquée dans le champ `Version installée`

#### 2. Mode local

![Configuration](../images/eufy6.png)

L'installation du mode local a pour prérequis les modules `docker`. Ils sont installés et configurés automatiquement.
<br>Le plugin ne nécessite pas l'utilisation du `#plugin-docker2` mais il est possible d'importer le fichier généré `data/docker-compose.yml` si vous préférez gérer l'image vous même avec ce plugin.

Paramètres supplémentaires:
- Utilisateur et mot de passe: il est conseillé de créer un utilisateur dédié
- Version cible: `latest` par défaut ou la version que vous souhaitez installer

Configuration de l'image docker post-installation:

- Installer: installe et démarre l'image `ha-eufy-sdk-bridge`
- Redémarrer: redémarre le service `ha-eufy-sdk-bridge` (à relancer si vous changez les paramètres du plugin)
- Désinstaller: arrête et déinstalle l'image `ha-eufy-sdk-bridge`
- Upgrader: met à jour l'image `ha-eufy-sdk-bridge` avec la version demandée

#### 3. Mode local en ligne de commande (expert)

Une fois les dépendances installées vous pouvez aussi utiliser le script `eufy-bridge` disponible dans `resources`
pour installer, vérifier et gérer l'image `ha-eufy-sdk-bridge` et tester vos caméras en ligne de commande (nécessite les droits root):

```
$ eufy-bridge
usage: eufy-bridge [-h] [-u url] [-d device] [-l] action
-h show this help message and exit
-u URL eufy-bridge URL, default 127.0.0.1:3000
action: { install|uninstall|upgrade|start|stop|restart|status|health|logs|test }
test optional arguments:
      -l list all devices
      -d DEVICE device serial number

Examples:
eufy status # check the image and container status
eufy install|uninstall|upgrade # image management
eufy start|stop|restart # container management
eufy health # check if the container is connected to the eufy cloud
eufy logs # get the container logs
eufy -d DEVICE test # test a given device (serial number starting by Txxx)
eufy -l test # test all available devices
```

#### 4. Mode distant (expert)

![Configuration](../images/eufy7.png)

A utiliser si vous avez déployé l'image `ha-eufy-sdk-bridge` sur un docker ou un lxc distant.
<br>Voici les fichiers à adapter et copier sur le serveur distant:
```
resources/docker-compose.yml
resources/eufy-bridge
```

### Auto-Découverte

![Configuration](../images/eufy2.png)

Détection et création automatique des devices.

Note:
<br>Seuls certains modèles ont été testés. La liste complète des modèles susceptibles de fonctionner est disponible [ici](https://mega-yfue.github.io/devices-gallery)
<br>Si votre modèle est dans cette liste et ne fonctionne pas comme prévu merci de m'envoyer le résutat de la commande `eufy-bridge test`
<br>Voir Devices ou commandes non supportées dans la section [Bugs et dépannage](#troubleshooting) pour plus d'infos.

### Synchronisation

Mise à jour des valeurs de tous les devices actifs.
<br>Vous pouvez également mettre à jour chaque device unitairement avec la commande `Rafraichir`

### Santé
![Configuration](../images/eufy1.png)

Liste et statut des devices actifs. 

### Equipements
![Configuration](../images/eufy3.png)

L'image du device peut être modifiée si nécessaire.
<br>Les commandes dépendent du modèle et du type `Station` ou `Caméra`. Elles peuvent être filtrées par mot-clé:

![Configuration](../images/eufy10.png)
<br>L'onglet `Autres commandes` regroupe la présence, la commande `Rafraichir` et les commandes supplémentaires qui dépendent du modèle, cf l'info `Capacités`: pan & tilt, snapshot, sirène... 

![Configuration](../images/eufy8.png)

#### Renommage des labels (menus déroulants)
![Equipments](../images/eufy9.png)

Il est possible de renommer les labels des menus déroulants. Ex ici `Custom1` en `Alarm` pour la commande `guardMode`. <br>Le format est le suivant:

`0|Away;1|Home;2|Schedule;3|Alarm;4|Custom 2;5|Custom 3;47|Geofencing;63|Disarmed`

Attention! Ne pas modifier les valeurs.

#### Widgets

Si mes widgets custom sont installés ils seront automatiquement appliqués: snapshot,liste déroulante, mode alarme, switch.
<br>Pour plus d'informations voir [ici](https://github.com/lxrootard/widgets_v4).

![Equipments](../images/eufy4.png)
![Equipments](../images/eufy5.png)

#### Snapshots

La commande info `Snapshot URL` contient l'URL du dernier snapshot sur le serveur.
<br>Vous pouvez utiliser mon widget [ImageViewer](https://github.com/lxrootard/widgets_v4) pour l'afficher.
<br>Pensez à activer les notifications d'image dans les paramètres de vos devices depuis l'application Eufy sans quoi les snapshots ne seront pas mis à jour

#### Video stream RTSP
Le flux RTSP fonctionne dans le plugin [Camera](https://doc.jeedom.com/fr_FR/plugins/security/camera) ou une application comme VLC.
<br>Il doit être activé/désactivé via les commandes de l'équipement `RTSP Stream On` et `RTSP Stream Off`.
<br>Selon les devices le login/passwd est celui du compte Eufy ou celui généré par l'application sur la page
`Paramètres > General > Stockage > NAS(RTSP)`
<br>L'IP est celle de la base ou celle de la caméra 
<br>`live0..liven` indiquent le numéro de la caméra, cf ce screenshot:

![Video stream RTSP](../images/camera_plugin.jpg)

<br>Voir [ici](https://camlytics.com/camera/eufy) et [la](https://support.eufy.com/s/article/Using-NAS-Storage-Step-by-Step) selon votre modèle

### Bugs et dépannage

#### Prérequis non trouvés
Pour le mode `local` les prérequis `docker` sont installés automatiquement avec le bouton `Setup Docker > Installer`. Un `python_venv` est également installé automatiquement pour `debian 12+`

#### Le voyant du conteneur Docker (à gauche) est rouge  
L’installation de l’image Docker a échoué ou le conteneur ne démarre pas. Assurez-vous que l’image est correctement installée.

#### Le voyant du cloud Eufy (à droite) est rouge  
Cela signifie que l’authentification au cloud Eufy a échoué ou qu’Eufy empêche la connexion pour des raisons de sécurité (ex trop d'erreurs de login). 
<br>Vérifiez que votre identifiant Eufy et votre mot de passe sont corrects.
<br>Attention le 2FA n'est pas supporté. 

#### Problèmes de connexion
En cas de problème vérifier la connexion avec le container via la commande `eufy-bridge` disponible dans `resources`:

    $ su -
	$ cd /var/www/html/plugins/ankereufy
    $ ./resources/eufy-bridge health

Vous devriez obtenir l'output suivant:
```
*** Create connexion to ws://127.0.0.1:3000/ws ***

*** Eufy Bridge status ***
{"event":"hello","schemaVersion":1,"bridgeId":"xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxx","auth":{"state":"ok"}}
```
Note: `state` doit être à `ok`

Consultez la section [Mode local (expert)](docs/en_US/index.md#configuration) pour plus de détails.

#### Le démon ne démarre pas
Vérifiez l'état de l’image Docker, du conteneur et de la connexion au cloud (voir ci-dessus).
<br>Si l’image Docker est correctement installée, sa version sera affichée sur la ligne `installed version`.
<br>Les indicateurs d’état du conteneur et de la connexion au cloud doivent tous deux être verts (voir ci-dessous).

#### Echec de synchronisation, devices non trouvés  
Redémarrez le container (triangle bleu dans la page de configuration)
<br>Les apostrophes et les guillemets ne sont pas pris en charge dans les noms des équipements.

#### Erreur schéma incompatible, les commandes ne fonctionnent pas  
Assurez-vous d’utiliser la bonne [version](https://github.com/mega-yfue/ha-eufy-sdk-bridge/releases/tag/0.8.0) de l'image `ha-eufy-sdk-bridge`.
<br>La version installée est affichée sur la page de configuration du plugin lorsque vous cliquez sur le bouton `Tester`.
<br>Si vous avez mis à jour le plugin, essayez de désinstaller puis de réinstaller l’image et de redémarrer le conteneur.

#### Certaines actions ne fonctionnent pas (ex. flash on/off)  
Il ne s’agit pas d’actions mais de settings qui n’affectent le comportement du device qu’à la prochaine détection (ex. le flash s’allumera lors du prochain événement).

#### Les snapshots des caméras ne se mettent pas à jour  
Activez les instantanés dans l’application Eufy : `Appareil > Paramètres > Notification`

#### Devices ou commandes non supportées
Vérifiez si le device et/ou la commande existe

    $ su -
    $ cd /var/www/html/plugins/ankereufy
    $ ./resources/eufy-bridge -d device_serial test

Note: `device_serial` est l'identifiant de votre device commencant par `Txxx`

#### Autres problèmes
Consultez le forum [Jeedom community](https://community.jeedom.com/tag/plugin-eufy)
