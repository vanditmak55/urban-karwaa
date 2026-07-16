#!/usr/bin/env python3
"""Static SPA server for the Urban Karwa vanilla-JS website.

Serves files from this directory and falls back to index.html for unknown
paths so client-side routes (/driver, /admin, /booking, ...) work on direct
load and OAuth redirects. Binds to localhost by default.
"""
import os
import sys
from http.server import SimpleHTTPRequestHandler, ThreadingHTTPServer

ROOT = os.path.dirname(os.path.abspath(__file__))
PORT = int(sys.argv[1]) if len(sys.argv) > 1 else 8088
HOST = sys.argv[2] if len(sys.argv) > 2 else "127.0.0.1"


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
        if not os.path.exists(path) or os.path.isdir(path):
            if not os.path.isfile(path):
                self.path = "/index.html"
        return super().send_head()

    def end_headers(self):
        self.send_header("Cache-Control", "no-cache, no-store, must-revalidate")
        super().end_headers()


if __name__ == "__main__":
    httpd = ThreadingHTTPServer((HOST, PORT), SpaHandler)
    print(f"Urban Karwa site serving {ROOT} on http://{HOST}:{PORT}")
    httpd.serve_forever()
