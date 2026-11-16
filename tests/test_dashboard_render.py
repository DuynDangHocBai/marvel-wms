import requests
import re

s = requests.Session()
login_page = s.get('http://localhost/marvel-wms/public/?route=auth/login')
csrf = re.search(r'name="csrf_token"\s+value="([^"]+)"', login_page.text).group(1)
s.post('http://localhost/marvel-wms/public/?route=auth/login', data={'csrf_token': csrf, 'username': 'qlk01', 'password': '123456'})
r = s.get('http://localhost/marvel-wms/public/?route=dashboard/index')

print("Status code:", r.status_code)
lines = r.text.splitlines()

body_start = 0
for i, l in enumerate(lines):
    if '<main class="kv-container">' in l:
        body_start = i
        break

print("=== DASHBOARD RENDERED OUTPUT ===")
for l in lines[body_start:body_start + 85]:
    print(l)

