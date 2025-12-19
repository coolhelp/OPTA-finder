"""
OPTA Finder Simulator
Virtual OPTA device for testing without real hardware

Usage:
  python opta_simulator.py

This creates a virtual OPTA Finder that responds to Modbus commands
Perfect for testing the bridge application and movesbook.net integration
"""

import socket
import struct
import threading
import time
from datetime import datetime

class OPTASimulator:
    """Simulates an OPTA Finder device with 4 relays"""
    
    def __init__(self, host='0.0.0.0', port=502):
        self.host = host
        self.port = port
        self.running = False
        
        # Relay states (0-3 for relays 1-4)
        self.relays = [False, False, False, False]
        
        # Statistics
        self.stats = {
            'total_requests': 0,
            'relay_operations': 0,
            'started_at': datetime.now()
        }
    
    def start(self):
        """Start the simulator"""
        self.running = True
        self.server = socket.socket(socket.AF_INET, socket.SOCK_STREAM)
        self.server.setsockopt(socket.SOL_SOCKET, socket.SO_REUSEADDR, 1)
        self.server.bind((self.host, self.port))
        self.server.listen(5)
        
        print("=" * 60)
        print("OPTA Finder Simulator Started!")
        print("=" * 60)
        print(f"Listening on: {self.host}:{self.port}")
        print(f"Virtual IP: 127.0.0.1 (use this in bridge config)")
        print(f"Protocol: Modbus TCP")
        print(f"Relays: 4 (all OFF)")
        print("=" * 60)
        print("\nWaiting for connections...")
        print("Press Ctrl+C to stop\n")
        
        try:
            while self.running:
                client, address = self.server.accept()
                print(f"[CONNECT] Connection from {address[0]}:{address[1]}")
                
                # Handle in new thread
                thread = threading.Thread(target=self.handle_client, args=(client,))
                thread.daemon = True
                thread.start()
        except KeyboardInterrupt:
            print("\n👋 Shutting down simulator...")
            self.running = False
    
    def handle_client(self, client):
        """Handle Modbus TCP client connection"""
        try:
            while self.running:
                data = client.recv(1024)
                if not data:
                    break
                
                self.stats['total_requests'] += 1
                
                # Parse Modbus TCP frame
                if len(data) < 8:
                    continue
                
                # Modbus TCP header (7 bytes) + Function code (1 byte)
                transaction_id = struct.unpack('>H', data[0:2])[0]
                protocol_id = struct.unpack('>H', data[2:4])[0]
                length = struct.unpack('>H', data[4:6])[0]
                unit_id = data[6]
                function_code = data[7]
                
                # Handle Write Single Coil (0x05)
                if function_code == 0x05:
                    address = struct.unpack('>H', data[8:10])[0]
                    value = struct.unpack('>H', data[10:12])[0]
                    
                    # Update relay state
                    if 0 <= address < 4:
                        old_state = self.relays[address]
                        self.relays[address] = (value == 0xFF00)
                        new_state = self.relays[address]
                        
                        self.stats['relay_operations'] += 1
                        
                        # Log the change
                        state_str = "ON" if new_state else "OFF"
                        symbol = "[ON]" if new_state else "[OFF]"
                        
                        if old_state != new_state:
                            print(f"{symbol} Relay {address + 1}: {state_str}")
                            self.print_status()
                    
                    # Echo back response
                    response = data[:12]  # Echo the request
                    client.send(response)
                
                # Handle Read Coils (0x01)
                elif function_code == 0x01:
                    address = struct.unpack('>H', data[8:10])[0]
                    quantity = struct.unpack('>H', data[10:12])[0]
                    
                    # Build response
                    byte_count = (quantity + 7) // 8
                    coil_status = 0
                    
                    for i in range(quantity):
                        if address + i < 4 and self.relays[address + i]:
                            coil_status |= (1 << i)
                    
                    response = struct.pack('>HHHBB', 
                        transaction_id, protocol_id, byte_count + 3,
                        unit_id, function_code, byte_count
                    ) + bytes([coil_status])
                    
                    client.send(response)
        
        except Exception as e:
            print(f"[ERROR] {e}")
        finally:
            client.close()
    
    def print_status(self):
        """Print current relay status"""
        status = []
        for i, state in enumerate(self.relays):
            symbol = "ON" if state else "OFF"
            status.append(f"R{i+1}:{symbol}")
        
        print(f"Status: {' '.join(status)} | Requests: {self.stats['total_requests']} | Operations: {self.stats['relay_operations']}")
        print("-" * 60)

def main():
    """Main entry point"""
    print("\n")
    print("=" * 60)
    print("  OPTA Finder Simulator (Virtual Device)")
    print("  For Testing Without Hardware")
    print("=" * 60)
    print("\n")
    
    simulator = OPTASimulator(host='0.0.0.0', port=502)
    
    try:
        simulator.start()
    except PermissionError:
        print("\n[ERROR] Port 502 requires administrator privileges")
        print("\nSolution: Run as Administrator")
        print("  Right-click Command Prompt → Run as Administrator")
        print("  Then run: python opta_simulator.py")
        print("\nOR use a different port (e.g., 5020):")
        print("  Edit this file, change port=502 to port=5020")
        print("  Update bridge config.json port to 5020")
    except KeyboardInterrupt:
        print("\n\nSimulator stopped by user")
    except Exception as e:
        print(f"\n[ERROR] {e}")

if __name__ == "__main__":
    main()

