#!/usr/bin/env python3
"""HTTPS static SPA server for the Urban Karwa website.

Serves over TLS (self-signed cert) so browsers expose a *secure context* and
allow the Geolocation API for live driver GPS — including over the LAN IP.
Falls back to index.html for unknown paths (client-side routing / OAuth).

Usage:  python3 serve_https.py [port]   (default 8443)
"""
import os
import ssl
import sys
from http.server import SimpleHTTPRequestHandler, ThreadingHTTPServer

ROOT = os.path.dirname(os.path.abspath(__file__))
PORT = int(sys.argv[1]) if len(sys.argv) > 1 else 8443
CERT = os.path.join(ROOT, "cert.pem")
KEY = os.path.join(ROOT, "key.pem")


class SpaHandler(SimpleHTTPRequestHandler):
    def __init__(self, *args, **kwargs):
        super().__init__(*args, directory=ROOT, **kwargs)

    def send_head(self):
        # Drop conditional-request headers so we never return a 304 with stale
        # content — every reload gets the latest file bytes during development.
        for h in ("If-Modified-Since", "If-None-Match"):
            while h in self.headers:
                del self.headers[h]
        path = self.translate_path(self.path)
        if (not os.path.exists(path) or os.path.isdir(path)) and not os.path.isfile(path):
            self.path = "/index.html"
        return super().send_head()

    def end_headers(self):
        self.send_header("Cache-Control", "no-cache, no-store, must-revalidate")
        super().end_headers()


if __name__ == "__main__":
    httpd = ThreadingHTTPServer(("0.0.0.0", PORT), SpaHandler)
    ctx = ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
    ctx.load_cert_chain(certfile=CERT, keyfile=KEY)
    httpd.socket = ctx.wrap_socket(httpd.socket, server_side=True)
    print(f"Urban Karwa site (HTTPS) on https://0.0.0.0:{PORT}")
    httpd.serve_forever()
