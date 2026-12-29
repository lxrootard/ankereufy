# Jeedom Plugin for Anker Eufy Devices/Stations

![Logo Plugin](docs/images/ankereufy.png)
![Logo Jeedom](docs/images/jeedom.png)
![Logo Jeedom](docs/images/eufy_sdk.png)

## Documentation

- User Documentation [(en)](docs/en_US/index_en.md)
- User Documentation [(fr)](docs/fr_FR/index_fr.md)

## Supported devices
This plugin is based on the new [eufy-sdk](https://mega-yfue.github.io) for Anker Eufy new Mega Cloud API.
<br>All Base, cameras and doorbells listed on [this page](https://mega-yfue.github.io/devices-gallery) should work. 

## Known issues
* Device types other than `Base` and `Camera` are not suported yet
* 2FA is not supported yet, please use a secondary account (dedicated is recommended)
* p2p streaming is not supported yet, please use RTSP when available
* `eufy-sdk` is still in beta, some commands might be missing, raise errors or not work as expected.
<br> Please check your device-related issues directly against the `ha-eufy-sdk-bridge` [open issues](https://github.com/mega-yfue/ha-eufy-sdk-bridge/issues)
<br> Also read the [troubleshooting](docs/en_US/index_en.md#troubleshooting) section of the documentation and the [Jeedom community blog](https://community.jeedom.com/tag/plugin-eufy)
tag: `#plugin-eufy`

## ChangeLog
* v0.1 [lxrootard](https://github.com/lxrootard)
<br> - initial release

## Credits
<br>Based on the [legacy Eufy plugin](https://github.com/lxrootard/eufy)
<br>Uses the [mega-yfue/ha-eufy-sdk-bridge](https://github.com/mega-yfue/ha-eufy-sdk-bridge) lib (docker prerequisite)
