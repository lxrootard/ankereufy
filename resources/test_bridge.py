import json
import argparse
from websockets.sync import client

argParser = argparse.ArgumentParser()
argParser.add_argument("-l", "--list", action='store_true', help="device list")
argParser.add_argument("-d", "--device", help="device serial number")
argParser.add_argument("-u", "--url", help="eufy service URL, default 127.0.0.1:3000")

args = argParser.parse_args()
#print("args=%s" % args)
#print("args.device=%s" % args.device)

if args.url:
	url = args.url + '/ws'
else:
	url = '127.0.0.1:3000/ws'

print ('\n*** Create connexion to ' + url + ' ***')
ws = client.connect(url)
print ('\n*** Eufy Bridge status ***')
print(ws.recv())

if args.list:
	print ('\n*** Devices list ***')
	ws.send(json.dumps({"cmd": "devices.list"}))
	print(ws.recv())

if args.device:
	print ('\n*** ' + args.device + ' device properties: ***')
	ws.send(json.dumps({"cmd": "device.properties","sn": args.device}))
	print(ws.recv())

	print ('\n*** ' + args.device + ' device state ***')
	ws.send(json.dumps({"cmd": "device.state","sn": args.device}))
	print(ws.recv())

ws.close()
