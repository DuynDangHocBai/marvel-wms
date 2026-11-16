import urllib.request, urllib.parse, http.cookiejar, re

cj = http.cookiejar.CookieJar()
opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(cj))

# 1. Login as qlk01
login_url = 'http://localhost/marvel-wms/public/?route=auth/login'
req = opener.open(login_url)
html = req.read().decode('utf-8', errors='ignore')

token_match = re.search(r'name=["\']csrf_token["\'] value=["\'](.*?)["\']', html)
token = token_match.group(1) if token_match else ''

login_data = urllib.parse.urlencode({
    'username': 'qlk01',
    'password': '123456',
    'csrf_token': token
}).encode('utf-8')

req_login = opener.open(login_url, data=login_data)

# 2. Access products/index
prod_url = 'http://localhost/marvel-wms/public/?route=products/index'
req_prod = opener.open(prod_url)
prod_html = req_prod.read().decode('utf-8', errors='ignore')

print('1. HTTP Status (Index):', req_prod.status)
print('   Page Title in HTML:', 'Quản lý thông tin sản phẩm' in prod_html)
print('   Table has products:', 'Bột mì số 8' in prod_html)
print('   Has Add button:', 'Thêm sản phẩm' in prod_html)

# 3. Access products/create & extract csrf token
create_url = 'http://localhost/marvel-wms/public/?route=products/create'
req_create = opener.open(create_url)
create_html = req_create.read().decode('utf-8', errors='ignore')

print('2. HTTP Status (Create):', req_create.status)
print('   Form Title in HTML:', 'Thêm sản phẩm mới' in create_html)
print('   Has Supplier dropdown:', 'An Phát' in create_html)
print('   Has Cancel button:', 'confirmCancel' in create_html)

create_token_match = re.search(r'name=["\']csrf_token["\'] value=["\'](.*?)["\']', create_html)
create_token = create_token_match.group(1) if create_token_match else ''

# 4. POST create new product via HTTP
store_url = 'http://localhost/marvel-wms/public/?route=products/store'
post_payload = urllib.parse.urlencode({
    'csrf_token': create_token,
    'maSKU': 'SP_WEB_TEST_01',
    'tenHang': 'Kẹo dẻo hương dâu Tây Ban Nha 100g',
    'loaiHang': 'THANH_PHAM',
    'nhomHang': 'Kẹo dẻo',
    'donViTinh': 'gói',
    'quyCachDongGoi': 'Gói 100g, Thùng 48 gói',
    'giaNhap': '12000',
    'giaBan': '22000',
    'tonToiThieu': '50',
    'tonToiDa': '500',
    'coHanSuDung': '1',
    'soNgayCanhBaoHetHan': '30',
    'moTa': 'Kẹo dẻo cao cấp vị dâu tây thơm ngon',
    'maNCC': 'NCC0004',
    'trangThai': 'DANG_KINH_DOANH',
}).encode('utf-8')

req_store = opener.open(store_url, data=post_payload)
store_resp_html = req_store.read().decode('utf-8', errors='ignore')
print('3. HTTP Status (Store):', req_store.status)
print('   Success Alert in HTML:', 'Thêm sản phẩm thành công' in store_resp_html)
print('   New SKU present in table:', 'SP_WEB_TEST_01' in store_resp_html)

# 5. Access products/show
show_url = 'http://localhost/marvel-wms/public/?route=products/show&maSKU=SP_WEB_TEST_01'
req_show = opener.open(show_url)
show_html = req_show.read().decode('utf-8', errors='ignore')
print('4. HTTP Status (Show):', req_show.status)
print('   Shows correct SKU & Name:', 'SP_WEB_TEST_01' in show_html and 'Kẹo dẻo hương dâu' in show_html)

# 6. Deactivate product via HTTP
deact_url = 'http://localhost/marvel-wms/public/?route=products/deactivate&maSKU=SP_WEB_TEST_01'
req_deact = opener.open(deact_url)
deact_html = req_deact.read().decode('utf-8', errors='ignore')
print('5. HTTP Status (Deactivate):', req_deact.status)
print('   Deactivate Success in HTML:', 'Cập nhật trạng thái ngừng kinh doanh thành công' in deact_html)

# Clean up
import subprocess
subprocess.run(['C:\\xampp\\mysql\\bin\\mysql.exe', '-u', 'root', '-e', 'USE marvel_wms; DELETE FROM mat_hang WHERE maSKU = "SP_WEB_TEST_01";'])
print('6. Cleanup test product completed.')
