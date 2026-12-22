from machine import Pin, PWM, time_pulse_us
import network
import socket
import json
import time

# --- Settings: fill in before running ---
WIFI_SSID = "YOUR_WIFI_SSID"
WIFI_PASS = "YOUR_WIFI_PASSWORD"

HOST = "YOUR_SERVER_IP"   # IP address of the computer running Apache/MySQL
PORT = 8888
BASE = "/trash-bin-lab6/api/"
DEVICE_ID = "BIN-01"

TRIG = Pin(5, Pin.OUT)
ECHO = Pin(18, Pin.IN)
servo = PWM(Pin(13), freq=50)

THRESHOLD_CM = 30
CLOSE_DELAY_MS = 1000
SYNC_MS = 3000
HEARTBEAT_MS = 5000

VALID_MODES = ["AUTO", "MANUAL", "DEMO", "SAFE"]

STATE = {
    "device_id": DEVICE_ID,
    "mode": "AUTO",
    "distance_cm": None,
    "lid": "closed",
    "servo_angle": 0,
    "timer_s": 0
}


def set_angle(angle):
    servo.duty(int(26 + (angle / 180) * 102))
    STATE["servo_angle"] = angle


def set_lid(new_lid):
    if STATE["lid"] != new_lid:
        STATE["lid"] = new_lid
        STATE["servo_angle"] = 90 if new_lid == "open" else 0
        set_angle(STATE["servo_angle"])
        print("lid:", new_lid)


def read_distance():
    TRIG.value(0)
    time.sleep_us(2)
    TRIG.value(1)
    time.sleep_us(10)
    TRIG.value(0)

    pulse = time_pulse_us(ECHO, 1, 30000)

    if pulse < 0:
        return None

    return round(pulse * 0.0343 / 2, 1)


def connect_wifi():
    wlan = network.WLAN(network.STA_IF)
    wlan.active(True)

    if not wlan.isconnected():
        wlan.connect(WIFI_SSID, WIFI_PASS)
        started = time.ticks_ms()

        while (
            not wlan.isconnected()
            and time.ticks_diff(time.ticks_ms(), started) < 20000
        ):
            time.sleep_ms(250)

    if wlan.isconnected():
        print("wifi ok:", wlan.ifconfig()[0])
    else:
        print("wifi failed")

    return wlan


def http_get(path):
    address = socket.getaddrinfo(HOST, PORT)[0][-1]
    sock = socket.socket()
    sock.settimeout(1)
    response = b""

    try:
        sock.connect(address)

        request = (
            "GET " + path + " HTTP/1.0\r\n"
            "Host: " + HOST + "\r\n"
            "\r\n"
        )
        sock.send(request.encode())

        while True:
            try:
                chunk = sock.recv(512)
            except OSError:
                break

            if not chunk:
                break

            response += chunk
    finally:
        sock.close()

    parts = response.split(b"\r\n\r\n", 1)

    if len(parts) < 2:
        raise Exception("no response from server")

    return json.loads(parts[1])


def sync_with_site():
    server_state = http_get(BASE + "get_state.php")
    server_mode = server_state.get("mode")

    if server_mode in VALID_MODES:
        STATE["mode"] = server_mode

    query = (
        "update_state.php?device_id=%s&mode=%s&lid=%s"
        "&servo_angle=%d&timer_s=%d"
    ) % (
        DEVICE_ID,
        STATE["mode"],
        STATE["lid"],
        STATE["servo_angle"],
        STATE["timer_s"]
    )

    if STATE["distance_cm"] is not None:
        query += "&distance_cm=%s" % STATE["distance_cm"]

    http_get(BASE + query)
    print("sent:", STATE)


print("DEVICE BOOTED")
set_angle(0)
wlan = connect_wifi()

last_hand_seen = time.ticks_ms()
last_sync = time.ticks_ms() - SYNC_MS
last_print = time.ticks_ms()
last_push = time.ticks_ms()

while True:
    now = time.ticks_ms()
    distance = read_distance()
    STATE["distance_cm"] = distance

    if time.ticks_diff(now, last_print) >= 500:
        print("mode:", STATE["mode"], "| distance_cm:", distance)
        last_print = now

    if STATE["mode"] == "AUTO":
        if distance is not None and distance < THRESHOLD_CM:
            last_hand_seen = now
            STATE["timer_s"] = 0
            set_lid("open")

        elif (
            STATE["lid"] == "open"
            and time.ticks_diff(now, last_hand_seen) >= CLOSE_DELAY_MS
        ):
            STATE["timer_s"] = 0
            set_lid("closed")

    else:
        if STATE["lid"] == "open":
            set_lid("closed")

    if time.ticks_diff(now, last_sync) >= SYNC_MS:
        last_sync = now

        try:
            if not wlan.isconnected():
                print("Wi-Fi disconnected; reconnecting...")
                wlan = connect_wifi()

            if wlan.isconnected():
                sync_with_site()
                last_push = now

        except Exception as error:
            print("sync error:", error)

    elif (
        STATE["lid"] != "closed"
        and time.ticks_diff(now, last_push) >= HEARTBEAT_MS
    ):
        last_push = now

    time.sleep_ms(50)
