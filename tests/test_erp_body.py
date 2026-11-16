import requests
import re

s = requests.Session()
login_page = s.get('http://localhost/marvel-wms/public/?route=auth/login')
csrf = re.search(r'name="csrf_token"\s+value="([^"]+)"', login_page.text).group(1)
s.post('http://localhost/marvel-wms/public/?route=auth/login', data={'csrf_token': csrf, 'username': 'qlk01', 'password': '123456'})
r = s.get('http://localhost/marvel-wms/public/?route=products/index')

lines = r.text.splitlines()
print("=== TABLE BODY DATA ROWS ===")
for l in lines[480:550]:
    print(l)
