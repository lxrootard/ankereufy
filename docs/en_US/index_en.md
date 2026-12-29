# Jeedom Plugin for Anker Eufy Devices/Bases

![Plugin Logo](../images/ankereufy.png)
![Jeedom Logo](../images/jeedom.png)
![Jeedom Logo](../images/eufy_sdk.png)

## Documentation
- [Overview](#overview)
- [Configuration](#configuration)
- [Auto-Discovery](#auto-discovery)
- [Synchronization](#synchronization)
- [Health](#health)
- [Equipment](#equipment)
- [Bugs and Troubleshooting](#bugs-and-troubleshooting)

### Overview
This plugin uses the new Anker Eufy Mega APIs. It is compatible with all cameras and bases listed [here](https://mega-yfue.github.io/devices-gallery).
<br>
The plugin is based on the [eufy-sdk](https://mega-yfue.github.io) library. It uses the `ha-eufy-sdk-bridge` Docker image.


### Configuration

Install the plugin and its dependencies.
You can choose between local and remote modes for Docker or LXC.

Note:
<br>Installing the dependencies does NOT install the `ha-eufy-sdk-bridge` image.

#### 1. Common settings
- Docker container: IP address and port of the `ha-eufy-sdk-bridge` container, `localhost:3000` by default
- Daemon socket port: port used by the `ankereufyd` daemon, `50500` by default. Do not change this value unless it conflicts with another plugin
- Test: Check that the `ha-eufy-sdk-bridge` container is present and connected to the Eufy Cloud service

Notes:
- The daemon will not start if the `ha-eufy-sdk-bridge` container cannot connect to the Eufy Cloud service.
- The installed image version (if any) is displayed in the `Installed version` field.

#### 2. Local mode

![Configuration](../images/eufy6.png)

Local mode requires the `docker` packages. They are installed and configured automatically.

The plugin does not require the use of `#plugin-docker2`, but you can import the generated `data/docker-compose.yml` file if you prefer to manage the image yourself with this plugin.

Additional settings:
- Username and password: creating a dedicated user is recommended
- Target version: `latest` by default, or the version of your choice

Docker image management after installation:

- Install: installs and starts the `ha-eufy-sdk-bridge` image
- Restart: restarts the `ha-eufy-sdk-bridge` service (run this again if you change the plugin settings)
- Uninstall: stops and uninstalls the `ha-eufy-sdk-bridge` image
- Upgrade: updates the `ha-eufy-sdk-bridge` image to the requested version

#### 3. Local mode from the command line (expert)

Once the dependencies are installed, you can also use the `eufy-bridge` script available in `resources`
to install, check and manage the `ha-eufy-sdk-bridge` image, and test your cameras from the command line (root privileges required):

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

#### 4. Remote mode (expert)

![Configuration](../images/eufy7.png)

Use this mode if you have deployed the `ha-eufy-sdk-bridge` image on a remote Docker or LXC host.
The following files must be adapted and copied to the remote server:
```
resources/docker-compose.yml
resources/eufy-bridge
```

### Auto-Discovery

![Configuration](../images/eufy2.png)

Automatic detection and creation of devices.
<br>
Note:<br> Only certain models have been tested. The full list of models that may work is available [here](https://mega-yfue.github.io/devices-gallery).
<br>If your model is on this list but does not work as expected, please send me the output of the `eufy-bridge test` command. 
See Unsupported devices or commands in [Bugs and troubleshooting](#troubleshooting) for more information.

### Synchronization

Updates the values of all active devices. You can also update each device individually using the `Refresh` command.

### Health
![Configuration](../images/eufy1.png)

List and status of active devices.

### Equipments
![Configuration](../images/eufy3.png)

The device image can be changed if necessary.
<br>Commands depend on the model and whether the device is a `Base` or a `Camera`. They can be filtered by keyword.

![Configuration](../images/eufy10.png)
<br>The `Other commands` tab groups together presence, the `Refresh` command, and additional commands that depend on the model, as shown in the `Capabilities` information: pan & tilt, snapshot, siren, etc.

![Configuration](../images/eufy8.png)

#### Renaming labels (drop-down menus)
![Equipment](../images/eufy9.png)

You can rename the labels in drop-down menus. For example, here `Custom1` is renamed to `Alarm` for the `guardMode` command. <br>The format is as follows:

`0|Away;1|Home;2|Schedule;3|Alarm;4|Custom 2;5|Custom 3;47|Geofencing;63|Disarmed`

Warning! Do not modify the values.

#### Widgets

If my custom widgets are installed, they will be applied automatically: snapshot, drop-down list, alarm mode, switch. <br>For more information, see [here](https://github.com/lxrootard/widgets_v4).

![Equipment](../images/eufy4.png)
![Equipment](../images/eufy5.png)

#### Snapshots

The `Snapshot URL` info command contains the URL of the latest snapshot on the server.
You can use my [ImageViewer](https://github.com/lxrootard/widgets_v4) widget to display it.
<br>Remember to enable image notifications in your devices' settings in the Eufy app; otherwise, snapshots will not be updated.

#### RTSP video stream
The RTSP stream works with the [Camera](https://doc.jeedom.com/en_US/plugins/security/camera) plugin or an application such as VLC.
<br>It must be enabled/disabled using the equipment commands `RTSP Stream On` and `RTSP Stream Off`.
<br>Depending on the device, the login/password may be those of your Eufy account or those generated by the app on the
`Settings > General > Storage > NAS (RTSP)` page.
<br>The IP address is that of the base or the camera.
<br>`live0..liven` indicates the camera number; see this screenshot:

![RTSP video stream](../images/camera_plugin.jpg)

<br>See [here](https://camlytics.com/camera/eufy) and [here](https://support.eufy.com/s/article/Using-NAS-Storage-Step-by-Step), depending on your model.

### Bugs and Troubleshooting

#### Prerequisites not found
In `local` mode, the `docker` prerequisites are installed automatically using the `Setup Docker > Install` button. A `python_venv` is also installed automatically on Debian 12 and later.

#### The Docker container indicator (on the left) is red
The Docker image installation failed or the container did not start. Make sure the image is installed correctly.

#### The Eufy Cloud indicator (on the right) is red
This means that authentication with the Eufy Cloud failed, or that Eufy is blocking the connection for security reasons (e.g. too many login errors). Check that your Eufy username, password and device name are correct.
<br>Note: 2FA is not supported.

#### Connection problems
If you have a connection problem, check the connection to the container using the `eufy-bridge` command available in `resources`:

    $ su -
    $ cd /var/www/html/plugins/ankereufy
    $ ./resources/eufy-bridge health

You should get the following output:
```
*** Create connexion to ws://127.0.0.1:3000/ws ***

*** Eufy Bridge status ***
{"event":"hello","schemaVersion":1,"bridgeId":"xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxx","auth":{"state":"ok"}}
```
Note: `state` must be `ok`.

See the [Local mode (expert)](#3-local-mode-from-the-command-line-expert) section for more details.

#### The daemon does not start
Check the status of the Docker image, the container and the cloud connection (see above).
<br>If the Docker image is installed correctly, its version will be displayed on the `Installed version` line.
<br>Both the container status and cloud connection indicators must be green (see below).

#### Synchronization fails, devices not found
Restart the container (blue triangle on the configuration page).
<br>Apostrophes and quotation marks are not supported in equipment names.

#### Incompatible schema error, commands do not work
Make sure you are using the correct [version](https://github.com/mega-yfue/ha-eufy-sdk-bridge/releases/tag/0.8.0) of the `ha-eufy-sdk-bridge` image.
The installed version is displayed on the plugin configuration page when you click the `Test` button.
<br>If you have updated the plugin, try uninstalling and reinstalling the image, then restart the container.

#### Some actions do not work (e.g. flash on/off)
These are not actions but settings that only affect the device's behavior the next time an event is detected (e.g. the flash will turn on when the next event occurs).

#### Camera snapshots are not updated
Enable snapshots in the Eufy app: `Device > Settings > Notification`.

#### Unsupported devices or commands
Check whether the device and/or command exists:

    $ su -
    $ cd /var/www/html/plugins/ankereufy
    $ ./resources/eufy-bridge -d device_serial test

Note: `device_serial` is your device ID, which starts with `Txxx`.

#### Other issues
See the [Jeedom community forum](https://community.jeedom.com/tag/plugin-eufy).
