import requests
import re

s = requests.Session()
login_page = s.get('http://localhost/marvel-wms/public/?route=auth/login')
csrf = re.search(r'name="csrf_token"\s+value="([^"]+)"', login_page.text).group(1)
s.post('http://localhost/marvel-wms/public/?route=auth/login', data={'csrf_token': csrf, 'username': 'qlk01', 'password': '123456'})

r1 = s.get('http://localhost/marvel-wms/public/?route=products/index')
r2 = s.get('http://localhost/marvel-wms/public/?route=dashboard/index')

print("Products Index:", r1.status_code, len(r1.text), "bytes")
print("Dashboard Index:", r2.status_code, len(r2.text), "bytes")
