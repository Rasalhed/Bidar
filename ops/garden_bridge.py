"""Bidar zone gateway. Exchange sensor data and reviewed schedules, with no valve control."""
import argparse
import base64
import http.client
import json
import math
import os
import re
import ssl
import sys
import time
from urllib.parse import urlsplit


def require(condition):
    if not condition:
        raise ValueError("Invalid gateway input or response")


def request(site, token, payload, basic=None):
    url = urlsplit(site)
    require(url.scheme == 'https' and url.hostname and url.username is None
            and url.path in ('', '/') and not url.query and not url.fragment)
    require(re.fullmatch('[0-9a-f]{64}', token))
    headers = {'Content-Type': 'application/json', 'X-Bidar-Device': token}
    if basic:
        require(':' in basic)
        headers['Authorization'] = 'Basic ' + base64.b64encode(basic.encode()).decode()
    # No redirects or retries. Never forward a token to a second origin.
    context = ssl.create_default_context(cafile=os.environ.get('SSL_CERT_FILE') or None)
    connection = http.client.HTTPSConnection(url.hostname, url.port or 443, timeout=12, context=context)
    try:
        connection.request('POST', '/garden/device', json.dumps(payload, allow_nan=False), headers)
        response = connection.getresponse()
        require(response.status == 200 and response.headers.get_content_type() == 'application/json')
        data = response.read(2049)
        require(len(data) <= 2048)
        result = json.loads(data)
        require(isinstance(result, dict))
        return result
    finally:
        connection.close()


def reading(sample, now):
    require(isinstance(sample, dict) and set(sample) == {'measured_at', 'vwc', 'rain_mm', 'standing'})
    require(type(sample['measured_at']) is int and 0 <= now - sample['measured_at'] <= 7200)
    require(type(sample['standing']) is bool)
    for name, limit in [('vwc', 100), ('rain_mm', 1000)]:
        require(type(sample[name]) in (int, float) and 0 <= sample[name] <= limit)
    return dict(sample, action='reading')


def checked_schedule(reply, now):
    require(reply.get('local_confirmation_required') is True and 'schedule' in reply)
    run = reply['schedule']
    if run is not None:
        require(isinstance(run, dict) and set(run) == {'id', 'start_at', 'seconds', 'litres', 'expires_at'})
        for key in ('id', 'start_at', 'seconds', 'expires_at'):
            require(type(run[key]) is int and run[key] > 0)
        require(run['expires_at'] == run['start_at'] + 300 and now < run['expires_at'])
        require(run['start_at'] <= now + 3600 and run['seconds'] <= 14400)
        require(type(run['litres']) in (int, float) and math.isfinite(run['litres']) and run['litres'] > 0)
    return {'schedule': run, 'local_confirmation_required': True}


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    commands = parser.add_subparsers(dest='action', required=True)
    commands.add_parser('reading', help='Read one JSON sensor observation from standard input')
    commands.add_parser('schedule', help='Retrieve a schedule for local review')
    report = commands.add_parser('report', help='Record an observed outcome')
    report.add_argument('id', type=int)
    report.add_argument('status', choices=['completed', 'skipped'])
    args = parser.parse_args()
    payload = vars(args)
    if args.action == 'reading':
        raw = sys.stdin.buffer.read(2049)
        require(len(raw) <= 2048)
        payload = reading(json.loads(raw), int(time.time()))
    if args.action == 'report':
        require(args.id > 0)
    reply = request(os.environ.get('BIDAR_SITE', 'https://thebidar.com'),
                    os.environ.get('BIDAR_DEVICE_TOKEN', ''), payload,
                    os.environ.get('BIDAR_DIRECTORY_AUTH'))
    if args.action == 'schedule':
        output = checked_schedule(reply, int(time.time()))
    else:
        key = 'stored' if args.action == 'reading' else 'recorded'
        require(reply.get(key) is True)
        output = {key: True}
    print(json.dumps(output, allow_nan=False))


if __name__ == '__main__':
    try:
        main()
    except (ValueError, OSError, OverflowError, RecursionError, http.client.HTTPException):
        sys.exit('No confirmed response. Hold irrigation and check the gateway and zone history.')
