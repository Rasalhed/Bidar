"""Local TLS smoke test for the gateway client, HTTP route and disposable SQLite records."""
import hashlib
import http.client
import http.server
import json
import os
from pathlib import Path
import secrets
import shutil
import socket
import sqlite3
import ssl
import subprocess
import sys
import tempfile
import threading
import time

ROOT = Path(__file__).resolve().parents[1]
PHP = os.environ.get('TEST_PHP', 'php')


class Proxy(http.server.BaseHTTPRequestHandler):
    """Terminate real TLS here and forward only to the temporary local PHP server."""
    def log_message(self, *args):
        pass

    def do_POST(self):
        if self.path != '/garden/device' or self.headers.get('Authorization') != 'Basic ZGVtbzpkZW1v':
            self.send_error(403)
            return
        con = http.client.HTTPConnection('127.0.0.1', self.server.port_php, timeout=5)
        try:
            con.request('POST', self.path, self.rfile.read(int(self.headers['Content-Length'])),
                        {h: self.headers[h] for h in ('Content-Type', 'X-Bidar-Device')})
            r = con.getresponse()
            self.send_response(r.status)
            self.send_header('Content-Type', r.headers['Content-Type'])
            self.end_headers()
            self.wfile.write(r.read())
        finally:
            con.close()


def exercise(directory, server):
    token = secrets.token_hex(32)
    env = dict(os.environ, BIDAR_SITE='https://127.0.0.1:%d' % server.server_port,
               BIDAR_DEVICE_TOKEN=token, BIDAR_DIRECTORY_AUTH='demo:demo',
               SSL_CERT_FILE=str(directory / 'cert.pem'))

    def run(*args, data=None, fail=False):
        result = subprocess.run([sys.executable, str(ROOT/'ops/garden_bridge.py'), *args],
                                env=env, text=True, input=json.dumps(data), capture_output=True, timeout=16)
        assert token not in result.stdout + result.stderr
        if fail:
            assert result.returncode != 0 and not result.stdout
            return
        assert result.returncode == 0, result.stderr
        return json.loads(result.stdout)

    now = int(time.time())
    db = sqlite3.connect(directory / 'data/test.sqlite')
    db.execute("INSERT INTO users(name,email,pass_hash,created_at) VALUES ('Tester','test@example.com','fixture',?)", (now,))
    spec = dict(area=2, depth=20, capacity=30, trigger=20, target=25, efficiency=80, flow=100, max_minutes=60)
    db.execute("INSERT INTO garden_zones(user_id,name,settings,secret_hash,created_at) VALUES (1,'A',?,?,?)",
               (json.dumps(spec), hashlib.sha256(token.encode()).hexdigest(), now))
    series = {now-now%3600+i*3600:[0,24] for i in range(24)}
    db.execute("INSERT INTO garden_sites VALUES (1,'23.60,58.40',?)", (now,))
    db.execute("INSERT INTO garden_forecasts VALUES ('23.60,58.40',?,?,?)", (now, now, json.dumps(series)))
    db.commit()
    sample = dict(measured_at=now-60, rain_mm=0, vwc=15, standing=False)
    assert run('reading', data=sample)['stored']
    run('reading', data=sample, fail=True)
    assert run('schedule')['schedule'] is None
    print('PASS HTTPS accepts a fresh sample, rejects replay and waits for approval')
    db.execute("""INSERT INTO garden_runs(user_id,zone_id,sample_id,start_at,seconds,litres,status,created_at,updated_at)
                  VALUES (1,1,1,?,1800,50,'approved',?,?)""", (now+900, now, now))
    db.commit()
    result = run('schedule')
    assert result['local_confirmation_required'] and result['schedule']['seconds'] == 1800
    print('PASS controller receives approved schedule requiring local confirmation')
    run('reading', data=dict(sample, measured_at=now, standing=True))
    assert run('schedule')['schedule'] is None
    assert run('report', '1', 'skipped')['recorded']
    assert db.execute('SELECT status FROM garden_runs').fetchone()[0] == 'skipped'
    print('PASS standing water withholds schedule and a skip reaches the owner')
    db.execute('UPDATE garden_zones SET secret_hash=NULL')
    db.commit()
    run('schedule', fail=True)
    db.close()
    print('PASS revoked token produces no schedule or secret in output')


def main(directory):
    for folder in ['app', 'public', 'tests', 'data']:
        (directory / folder).mkdir()
    shutil.copytree(ROOT/'app', directory/'app', dirs_exist_ok=True)
    shutil.copy(ROOT/'public/index.php', directory/'public')
    shutil.copy(ROOT/'tests/ci-config.php', directory/'bidar-config.php')
    # Only this test copy sees HTTPS terminated by the fixture proxy.
    (directory/'router.php').write_text("<?php $_SERVER['HTTPS']='on'; $_SERVER['SCRIPT_NAME']='/index.php'; require __DIR__.'/public/index.php';")
    subprocess.run([PHP, '-r', 'require "app/bootstrap.php"; install_schema();'], cwd=directory, check=True)
    (directory/'cert.conf').write_text('[req]\ndistinguished_name=dn\nx509_extensions=ext\n[dn]\n[ext]\nsubjectAltName=IP:127.0.0.1\nbasicConstraints=critical,CA:TRUE\nkeyUsage=critical,digitalSignature,keyEncipherment,keyCertSign\nsubjectKeyIdentifier=hash\n')
    subprocess.run(['openssl','req','-x509','-newkey','rsa:2048','-nodes','-days','1','-subj','/CN=localhost',
                    '-keyout','test.key','-out','cert.pem','-config','cert.conf'], cwd=directory, check=True, capture_output=True)
    with http.server.HTTPServer(('127.0.0.1', 0), Proxy) as server:
        context = ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
        context.load_cert_chain(directory/'cert.pem', directory/'test.key')
        server.socket = context.wrap_socket(server.socket, server_side=True)
        with socket.socket() as port:
            port.bind(('127.0.0.1', 0))
            server.port_php = port.getsockname()[1]
        php = subprocess.Popen([PHP,'-S','127.0.0.1:%d' % server.port_php,'-t','public','router.php'], cwd=directory)
        threading.Thread(target=server.serve_forever, daemon=True).start()
        try:
            for _ in range(100):
                if php.poll() is not None:
                    raise RuntimeError('PHP server did not start')
                try:
                    with socket.create_connection(('127.0.0.1', server.port_php), timeout=.2):
                        break
                except OSError:
                    time.sleep(.03)
            exercise(directory, server)
        finally:
            server.shutdown()
            php.terminate()
            php.wait(timeout=10)


if __name__ == '__main__':
    with tempfile.TemporaryDirectory() as tmp:
        main(Path(tmp))
