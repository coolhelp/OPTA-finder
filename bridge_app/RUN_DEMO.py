"""
OPTA Finder Demo - One-Click Start
Just run: python RUN_DEMO.py
"""

import subprocess
import sys
import time
import webbrowser
from pathlib import Path

def main():
    print("\n" + "="*60)
    print("🚀 Starting OPTA Finder Demo")
    print("="*60)
    
    # Check if we're in the right directory
    if not Path('relay_bridge.py').exists():
        print("\n❌ Error: Please run from bridge_app folder")
        print("   cd bridge_app")
        print("   python RUN_DEMO.py")
        input("\nPress Enter to exit...")
        sys.exit(1)
    
    print("\n[1/3] Starting OPTA Simulator (virtual device)...")
    simulator = subprocess.Popen(
        [sys.executable, 'opta_simulator.py'],
        creationflags=subprocess.CREATE_NEW_CONSOLE
    )
    
    print("✓ Simulator started")
    print("    Waiting 2 seconds...")
    time.sleep(2)
    
    print("\n[2/3] Starting Bridge Application...")
    bridge = subprocess.Popen(
        [sys.executable, 'relay_bridge.py'],
        creationflags=subprocess.CREATE_NEW_CONSOLE
    )
    
    print("✓ Bridge started")
    print("    Waiting 3 seconds...")
    time.sleep(3)
    
    print("\n[3/3] Opening browser...")
    webbrowser.open('http://localhost:8080')
    
    print("\n" + "="*60)
    print("✅ DEMO READY!")
    print("="*60)
    print("\n📊 Dashboard: http://localhost:8080")
    print("🔑 API Key: movesbook-test-key-2025")
    print("\n" + "="*60)
    print("\nWhat you can do:")
    print("  • Click buttons to test relays")
    print("  • Watch simulator window show relay changes")
    print("  • Share URL with client (use ngrok)")
    print("\nTo stop:")
    print("  • Close this window")
    print("  • Close simulator window")
    print("  • Close bridge window")
    print("="*60)
    
    input("\n\nPress Enter to stop all services...")
    
    print("\nStopping services...")
    try:
        simulator.terminate()
        bridge.terminate()
    except:
        pass
    
    print("✓ All services stopped")
    print("\nGoodbye! 👋\n")

if __name__ == '__main__':
    try:
        main()
    except KeyboardInterrupt:
        print("\n\n👋 Stopped by user\n")
    except Exception as e:
        print(f"\n❌ Error: {e}\n")
        input("Press Enter to exit...")


