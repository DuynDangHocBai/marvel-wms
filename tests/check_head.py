import urllib.request
import re

endpoints = [
    "http://localhost/marvel-wms/public/?route=auth/login",
]

for url in endpoints:
    print(f"Fetching: {url}")
    req = urllib.request.Request(url, headers={"User-Agent": "Mozilla/5.0"})
    with urllib.request.urlopen(req) as resp:
        html = resp.read().decode("utf-8")
        print("Status code:", resp.status)
        head_match = re.search(r"<head>(.*?)</head>", html, re.DOTALL | re.IGNORECASE)
        if head_match:
            print("Rendered <head>:")
            print(head_match.group(0))
        body_end_match = re.search(r"(<script.*?</body>)", html, re.DOTALL | re.IGNORECASE)
        if body_end_match:
            print("Scripts before </body>:")
            print(body_end_match.group(0))

