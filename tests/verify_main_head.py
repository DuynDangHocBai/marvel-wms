import requests
import re

BASE_URL = "http://localhost/marvel-wms/public/"
session = requests.Session()

# 1. Get login page to extract CSRF token
login_page = session.get(BASE_URL + "?route=auth/login")
csrf_token = ""
match = re.search(r'name="csrf_token"\s+value="([^"]+)"', login_page.text)
if match:
    csrf_token = match.group(1)

print(f"CSRF Token: {csrf_token}")

# 2. Login as QLK (qlk01 / 123456)
login_resp = session.post(BASE_URL + "?route=auth/login", data={
    "csrf_token": csrf_token,
    "username": "qlk01",
    "password": "123456"
}, allow_redirects=True)

print("Login status:", login_resp.status_code)

# 3. Request products/index
prod_resp = session.get(BASE_URL + "?route=products/index")
print("Products status:", prod_resp.status_code)

html = prod_resp.text
head_match = re.search(r"<head>(.*?)</head>", html, re.DOTALL | re.IGNORECASE)
if head_match:
    print("\n=== RENDERED <head> in main.php ===")
    print(head_match.group(0))

body_scripts = html[html.rfind("<script"):html.find("</body>") + 7]
print("\n=== SCRIPTS before </body> in main.php ===")
print(body_scripts)
