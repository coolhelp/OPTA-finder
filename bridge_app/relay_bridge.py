"""
OPTA Finder Relay Bridge Application - Simple Demo Version
For movesbook.net Platform - Client Demo
No console required - just open browser!
"""

from aiohttp import web
import asyncio
import json
from datetime import datetime
from pymodbus.client import ModbusTcpClient

# Configuration
CONFIG_FILE = "config.json"
stats = {
    'total_commands': 0,
    'successful_commands': 0,
    'failed_commands': 0
}

# Load config
with open(CONFIG_FILE, 'r') as f:
    config = json.load(f)

# Get devices
async def get_devices(request):
    devices = []
    for device in config['relay_devices']:
        devices.append({
            'id': device['id'],
            'name': device['name'],
            'type': device['type'],
            'relay_number': device.get('relay_number', 1)
        })
    return web.json_response({'devices': devices})

# Get status
async def get_status(request):
    return web.json_response({
        'status': 'running',
        'statistics': stats,
        'devices': len(config['relay_devices'])
    })

# Open relay
async def open_relay(request):
    # Check API key
    auth = request.headers.get('Authorization', '')
    expected_key = config['server']['api_key']
    
    if not auth.startswith('Bearer ') or auth[7:] != expected_key:
        return web.json_response({'error': 'Unauthorized'}, status=401)
    
    try:
        data = await request.json()
        relay_id = data.get('relay_id')
        
        if not relay_id:
            return web.json_response({'error': 'relay_id required'}, status=400)
        
        # Find device
        device = next((d for d in config['relay_devices'] if d['id'] == relay_id), None)
        
        if not device:
            return web.json_response({'error': 'Device not found'}, status=404)
        
        # Open relay
        stats['total_commands'] += 1
        
        if device['type'] == 'modbus_tcp':
            client = ModbusTcpClient(host=device['host'], port=device.get('port', 502))
            
            if client.connect():
                relay_num = device.get('relay_number', 1)
                duration = device.get('open_duration', 3)
                
                # Turn ON
                result = client.write_coil(relay_num - 1, True, slave=device.get('unit_id', 1))
                
                if not result.isError():
                    # Wait
                    await asyncio.sleep(duration)
                    
                    # Turn OFF
                    client.write_coil(relay_num - 1, False, slave=device.get('unit_id', 1))
                    client.close()
                    
                    stats['successful_commands'] += 1
                    
                    return web.json_response({
                        'success': True,
                        'relay_id': relay_id,
                        'timestamp': datetime.now().isoformat()
                    })
                else:
                    client.close()
                    raise Exception('Modbus write error')
            else:
                raise Exception('Connection failed')
        else:
            raise Exception('Unsupported device type')
            
    except Exception as e:
        stats['failed_commands'] += 1
        return web.json_response({
            'success': False,
            'error': str(e)
        }, status=500)

# Serve demo UI
async def serve_demo_ui(request):
    try:
        with open('demo_ui.html', 'r', encoding='utf-8') as f:
            html = f.read()
        return web.Response(text=html, content_type='text/html')
    except FileNotFoundError:
        return web.Response(text='<h1>Demo UI not found</h1><p>File: demo_ui.html</p>', content_type='text/html')

# Create app
app = web.Application()
app.router.add_get('/', serve_demo_ui)
app.router.add_get('/status', get_status)
app.router.add_get('/devices', get_devices)
app.router.add_post('/relay/open', open_relay)

# Run server
if __name__ == '__main__':
    print("\n" + "="*60)
    print("🚪 OPTA Finder Bridge - Demo Mode")
    print("="*60)
    print(f"✅ Server starting on http://0.0.0.0:8080")
    print(f"📊 Open browser: http://localhost:8080")
    print(f"🔑 API Key: {config['server']['api_key']}")
    print("="*60)
    print("\nPress Ctrl+C to stop\n")
    
    web.run_app(app, host='0.0.0.0', port=8080, print=None)


