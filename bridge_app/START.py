"""
Simple Starter - No .bat files needed!
Just run: python START.py
"""

import subprocess
import sys
import time
import webbrowser
from pathlib import Path

print("\n" + "="*60)
print("OPTA Finder Demo - Starting...")
print("="*60 + "\n")

# Check venv
venv_python = Path("venv/Scripts/python.exe")

if not venv_python.exists():
    print("[INSTALL] Installing dependencies...")
    subprocess.run([sys.executable, "-m", "venv", "venv"])
    subprocess.run([str(venv_python), "-m", "pip", "install", "-q", "aiohttp", "pymodbus", "pyserial"])
    print("[OK] Installation complete!\n")

print("[1/2] Starting simulator...")
simulator = subprocess.Popen([str(venv_python), "opta_simulator.py"], creationflags=subprocess.CREATE_NEW_CONSOLE if sys.platform == 'win32' else 0)
time.sleep(2)

print("[2/2] Starting bridge...")
bridge = subprocess.Popen([str(venv_python), "relay_bridge.py"], creationflags=subprocess.CREATE_NEW_CONSOLE if sys.platform == 'win32' else 0)
time.sleep(3)

print("\n" + "="*60)
print("DEMO READY!")
print("="*60)
print("\nOpening browser: http://localhost:8080")
print("\nPress Ctrl+C to stop\n")

webbrowser.open('http://localhost:8080')

try:
    while True:
        time.sleep(1)
except KeyboardInterrupt:
    print("\n\nStopping...")
    simulator.terminate()
    bridge.terminate()
    print("Stopped!\n")


