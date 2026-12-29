import asyncio
import json
import logging
import os
import websockets


from jeedomdaemon.base_daemon import BaseDaemon
from jeedomdaemon.base_config import BaseConfig

class EufyConfig(BaseConfig):
    def __init__(self):
        super().__init__()
        self.add_argument("--host", type=str, default='localhost')
        self.add_argument("--port", type=int, default=3000)
        self.add_argument("--schemaversion", type=str)


class Eufyd(BaseDaemon):

    def __init__(self) -> None:
        super().__init__(config=EufyConfig(),
           on_start_cb=self.on_start,
           on_message_cb=self.on_message,
           on_stop_cb=self.on_stop)
        self._websocket = None
        self._url = "ws://" + str(self._config.host) + ":" + str(self._config.port) + "/ws"


    async def on_start(self):
        logging.info("[on_start] args: " + str(vars(self._config._args)))
        logging.getLogger("websockets").setLevel(logging.WARNING)
        while True: # auto-reconnect 2 eufy-bridge
           try:
              async with websockets.connect(self._url) as ws:
                  self._websocket = ws
                  logging.info('Eufy Websocket connected')
                  INIT_STR = json.dumps({"cmd": "devices.list"})
                  logging.debug('[on_message] sent: ' + INIT_STR)
                  await ws.send(INIT_STR)
                  await asyncio.sleep(0.3)
                  async for msg in ws:
#                      logging.info("> [on_start] received msg: " + msg)
                       await self.upd_jeedom(msg)
           except Exception as err:
                  logging.exception('[on_start] unexpected error from eufy-sdk-bridge: '
                       + type(err).__name__ + ": " + str(err))
           finally:
                  self._websocket = None
           await asyncio.sleep(3)

    async def on_message(self, message: dict):
        if self._websocket is None:
           logging.error('[on_message] websocket not connected')
           return
        try:
           logging.info('[on_message] sent: ' + str(message))
           await self._websocket.send(json.dumps(message))
        except Exception as err:
           logging.exception('[on_message] error sending message: %s: %s', type(err).__name__, err)

    async def on_stop(self):
        logging.debug("Shutdown")
        try:
           if self._websocket:
               await self._websocket.close()
        except Exception as e:
           logging.warning('[on_stop] error closing websocket: %s', e)
        logging.debug("Exit 0")
        os._exit(0)


    async def upd_jeedom(self, msg: dict):
        logging.info("[upd_jeedom] received msg: " + msg)
        jsonMsg = json.loads(msg)

       	if 'event' in jsonMsg:
                if (jsonMsg['event'] == 'armingModeChanged') or (jsonMsg['event'] == 'ptzNotify'):
                        return

                if jsonMsg['event'] == 'hello':
                        logging.info('Connected to Eufy Cloud')
                else:
                        logging.debug('[upd_jeedom] ' + jsonMsg['event'] + ' event message received')
                        await self.send_to_jeedom(jsonMsg)
                        await asyncio.sleep(0.3)
        else:
                if jsonMsg['ok']:
                        logging.debug('[upd_jeedom] result message received')
                        await self.send_to_jeedom(jsonMsg)
                        await asyncio.sleep(0.3)
                else:
                        logging.error('[upd_jeedom] unexpected error: ' + jsonMsg['error'])
###########

Eufyd().run()
