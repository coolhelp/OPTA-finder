"""
OPTA Finder Relay Bridge - Cloud Demo Version
For Railway deployment - Demo UI only
"""

from aiohttp import web
import asyncio
import json
import os
from datetime import datetime

# Configuration
stats = {
    'total_commands': 0,
    'successful_commands': 0,
    'failed_commands': 0,
    'started_at': datetime.now().isoformat()
}

# Mock devices for demo
DEMO_DEVICES = [
    {'id': 'relay_1', 'name': 'Main Entrance Door', 'type': 'modbus_tcp', 'relay_number': 1},
    {'id': 'relay_2', 'name': 'Side Entrance Door', 'type': 'modbus_tcp', 'relay_number': 2},
    {'id': 'relay_3', 'name': 'Gym Area Door', 'type': 'modbus_tcp', 'relay_number': 3},
    {'id': 'relay_4', 'name': 'Locker Room Door', 'type': 'modbus_tcp', 'relay_number': 4}
]

# Get devices
async def get_devices(request):
    return web.json_response({'devices': DEMO_DEVICES})

# Get status
async def get_status(request):
    return web.json_response({
        'status': 'running',
        'statistics': stats,
        'devices': len(DEMO_DEVICES)
    })

# Open relay (demo mode - simulates success)
async def open_relay(request):
    try:
        data = await request.json()
        relay_id = data.get('relay_id')
        
        if not relay_id:
            return web.json_response({'error': 'relay_id required'}, status=400)
        
        # Find device
        device = next((d for d in DEMO_DEVICES if d['id'] == relay_id), None)
        
        if not device:
            return web.json_response({'error': 'Device not found'}, status=404)
        
        # Simulate relay operation
        stats['total_commands'] += 1
        
        # Simulate 200ms delay
        await asyncio.sleep(0.2)
        
        # Always succeed in demo mode
        stats['successful_commands'] += 1
        
        return web.json_response({
            'success': True,
            'relay_id': relay_id,
            'timestamp': datetime.now().isoformat(),
            'demo_mode': True
        })
            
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
        return web.Response(text='<h1>Demo UI not found</h1>', content_type='text/html')

# Create app
app = web.Application()
app.router.add_get('/', serve_demo_ui)
app.router.add_get('/status', get_status)
app.router.add_get('/devices', get_devices)
app.router.add_post('/relay/open', open_relay)

# Run server
if __name__ == '__main__':
    port = int(os.environ.get('PORT', 8080))
    
    print(f"\n{'='*60}")
    print(f"OPTA Finder Bridge - Cloud Demo Mode")
    print(f"{'='*60}")
    print(f"Server starting on port {port}")
    print(f"Demo mode: Simulated relay responses")
    print(f"{'='*60}\n")
    
    web.run_app(app, host='0.0.0.0', port=port, print=None)


