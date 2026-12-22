# Standalone version: sensor + servo only, no Wi-Fi.
from machine import Pin, PWM, time_pulse_us
import time

TRIG = Pin(5, Pin.OUT)
ECHO = Pin(18, Pin.IN)
servo = PWM(Pin(13), freq=50)

THRESHOLD_CM = 30      # opens when something is closer than this
CLOSE_DELAY_MS = 2000  # stays open after the hand disappears
OPEN_ANGLE = 90
CLOSED_ANGLE = 0


def write_angle(angle):
    servo.duty(int(26 + (angle / 180) * 102))


def move_to(start, end, step=3, delay_ms=20):
    angle = start
    direction = 1 if end > start else -1
    while (angle - end) * direction < 0:
        write_angle(angle)
        time.sleep_ms(delay_ms)
        angle += step * direction
    write_angle(end)
    time.sleep_ms(400)
    servo.duty(0)  # stop the pulse so the servo does not draw current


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


def stable_distance():
    # three readings, return the median to reduce outliers
    vals = []
    for _ in range(3):
        d = read_distance()
        if d is not None:
            vals.append(d)
        time.sleep_ms(30)
    if not vals:
        return None
    vals.sort()
    return vals[len(vals) // 2]


print("BIN STARTED")
write_angle(CLOSED_ANGLE)
time.sleep_ms(400)
servo.duty(0)

lid_open = False
last_seen = time.ticks_ms()

while True:
    d = stable_distance()
    print("distance:", d, "| lid:", "open" if lid_open else "closed")

    if d is not None and d < THRESHOLD_CM:
        last_seen = time.ticks_ms()
        if not lid_open:
            move_to(CLOSED_ANGLE, OPEN_ANGLE)
            lid_open = True
    elif lid_open and time.ticks_diff(time.ticks_ms(), last_seen) > CLOSE_DELAY_MS:
        move_to(OPEN_ANGLE, CLOSED_ANGLE)
        lid_open = False

    time.sleep_ms(100)
