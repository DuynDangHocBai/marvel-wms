<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Flash;
use App\Repositories\MatHangRepository;
use App\Services\NhatKyService;
use Exception;

/**
 * Controller: Quản lý thông tin sản phẩm (Use Case 2.2.2).
 * Actor chính: Quản lý kho (QLK).
 * Quyền xem: QLK, BGD, LKH.
 * Quyền ghi: QLK.
 */
class MatHangController extends Controller
{
    private const MODULE = 'products';
    private MatHangRepository $repo;

    public function __construct()
    {
        $this->repo = new MatHangRepository();
    }

    /**
     * Tra cứu & hiển thị danh sách sản phẩm (Basic Flow 1-2).
     */
    public function index(): void
    {
        Auth::requirePermission('products', 'index');

        $search    = $this->get('search', '');
        $loaiHang  = $this->get('loaiHang', '');
        $trangThai = $this->get('trangThai', '');
        $nhomHang  = $this->get('nhomHang', '');

        $paged = $this->repo->getAllPaginated(
            !empty($search) ? $search : null,
            !empty($loaiHang) ? $loaiHang : null,
            !empty($trangThai) ? $trangThai : null,
            !empty($nhomHang) ? $nhomHang : null
        );
        $products = $paged['items'];
        $pagination = $paged['pagination'];

        $dsNhomHang   = $this->repo->getDistinctNhomHang();
        $nhomHangList = $this->repo->getNhomHangCounts();
        $canWrite = Auth::hasRole(['QLK']);

        $this->render('products/index', [
            'pageTitle'    => 'Hàng hóa',
            'products'     => $products,
            'pagination'   => $pagination,
            'dsNhomHang'   => $dsNhomHang,
            'nhomHangList' => $nhomHangList,
            'filters'      => [
                'search'    => $search,
                'loaiHang'  => $loaiHang,
                'trangThai' => $trangThai,
                'nhomHang'  => $nhomHang,
            ],
            'canWrite'     => $canWrite,
        ]);
    }

    /**
     * Hiển thị biểu mẫu thêm sản phẩm mới (Basic Flow 3-4).
     */
    public function create(): void
    {
        Auth::requireRole(['QLK']);

        $suppliers = $this->repo->getAllNhaCungCap();

        $this->render('products/form', [
            'pageTitle' => 'Thêm sản phẩm mới',
            'isEdit'    => false,
            'product'   => [
                'maSKU'               => '',
                'tenHang'             => '',
                'loaiHang'            => 'NGUYEN_VAT_LIEU',
                'nhomHang'            => '',
                'donViTinh'           => 'kg',
                'quyCachDongGoi'      => '',
                'giaNhap'             => '',
                'giaBan'              => '',
                'tonToiThieu'         => '0',
                'tonToiDa'            => '0',
                'coHanSuDung'         => '1',
                'soNgayCanhBaoHetHan' => '30',
                'moTa'                => '',
                'maNCC'               => '',
                'trangThai'           => 'DANG_KINH_DOANH',
            ],
            'suppliers'       => $suppliers,
            'nhomHangCatalog' => $this->repo->getNhomHangCatalog(),
            'error'           => null,
        ]);
    }

    /**
     * Lưu thông tin sản phẩm mới vào CSDL (Basic Flow 5-10).
     */
    public function store(): void
    {
        Auth::requireRole(['QLK']);

        if (!$this->isPost()) {
            $this->redirect('?route=products/create');
            return;
        }

        $this->validateCsrf();

        $postData = $this->post();
        $suppliers = $this->repo->getAllNhaCungCap();

        // 1. Kiểm tra tính hợp lệ của dữ liệu (Exception 6.1)
        if (!$this->validateInput($postData, false)) {
            $errorMsg = "Thông tin sản phẩm không hợp lệ";
            Flash::error($errorMsg);
            $this->render('products/form', [
                'pageTitle' => 'Thêm sản phẩm mới',
                'isEdit'    => false,
                'product'   => $postData,
                'suppliers'       => $suppliers,
                'nhomHangCatalog' => $this->repo->getNhomHangCatalog(),
                'error'           => $errorMsg,
            ]);
            return;
        }

        $maSKU = strtoupper(trim($postData['maSKU']));

        // 2. Kiểm tra trùng mã SKU (Exception 6.2)
        if ($this->repo->exists($maSKU)) {
            $errorMsg = "Mã sản phẩm đã tồn tại, vui lòng kiểm tra lại";
            Flash::error($errorMsg);
            $this->render('products/form', [
                'pageTitle' => 'Thêm sản phẩm mới',
                'isEdit'    => false,
                'product'   => $postData,
                'suppliers'       => $suppliers,
                'nhomHangCatalog' => $this->repo->getNhomHangCatalog(),
                'error'           => $errorMsg,
            ]);
            return;
        }

        // 3. Chuẩn bị payload và lưu CSDL (Basic Flow 8-9 & Exception 9.1)
        try {
            $loaiHang = $postData['loaiHang'] ?? 'NGUYEN_VAT_LIEU';
            $isFinished = ($loaiHang === 'THANH_PHAM');
            $payload = [
                'maSKU'               => $maSKU,
                'tenHang'             => trim($postData['tenHang']),
                'loaiHang'            => $loaiHang,
                'nhomHang'            => $postData['nhomHang'] ?? null,
                'donViTinh'           => trim($postData['donViTinh']),
                'quyCachDongGoi'      => $postData['quyCachDongGoi'] ?? null,
                'giaNhap'             => $isFinished ? 0.0 : (float)($postData['giaNhap'] ?? 0),
                'giaBan'              => $isFinished ? (float)($postData['giaBan'] ?? 0) : 0.0,
                'tonToiThieu'         => (float)($postData['tonToiThieu'] ?? 0),
                'tonToiDa'            => (float)($postData['tonToiDa'] ?? 0),
                'coHanSuDung'         => isset($postData['coHanSuDung']) ? (int)$postData['coHanSuDung'] : 1,
                'soNgayCanhBaoHetHan' => isset($postData['soNgayCanhBaoHetHan']) ? (int)$postData['soNgayCanhBaoHetHan'] : 30,
                'moTa'                => $postData['moTa'] ?? null,
                'maNCC'               => $isFinished ? null : (!empty($postData['maNCC']) ? $postData['maNCC'] : null),
                'trangThai'           => $postData['trangThai'] ?? 'DANG_KINH_DOANH',
            ];

            $this->repo->create($payload);

            // Ghi nhật ký hệ thống (NFR-05)
            $user = Auth::user();
            NhatKyService::ghi(
                $user['maTaiKhoan'] ?? null,
                'Quản lý sản phẩm',
                'THEM_SAN_PHAM',
                "Thêm mới sản phẩm [{$maSKU}] {$payload['tenHang']}",
                null,
                $payload
            );

            // Basic Flow 10: Thông báo thêm thành công và cập nhật danh sách
            Flash::success("Thêm sản phẩm thành công");
            $this->redirect('?route=products/index');
        } catch (Exception $e) {
            $errorMsg = "Không thể lưu thông tin sản phẩm.";
            Flash::error($errorMsg);
            $this->render('products/form', [
                'pageTitle' => 'Thêm sản phẩm mới',
                'isEdit'    => false,
                'product'   => $postData,
                'suppliers'       => $suppliers,
                'nhomHangCatalog' => $this->repo->getNhomHangCatalog(),
                'error'           => $errorMsg,
            ]);
        }
    }

    /**
     * Hiển thị biểu mẫu chỉnh sửa thông tin sản phẩm (Alt Flow 3.1 Step 1-2).
     */
    public function edit(): void
    {
        Auth::requireRole(['QLK']);

        $maSKU = $this->get('maSKU', '');
        if (empty($maSKU)) {
            Flash::error("Vui lòng chọn sản phẩm cần chỉnh sửa.");
            $this->redirect('?route=products/index');
            return;
        }

        $product = $this->repo->getById($maSKU);
        if (!$product) {
            Flash::error("Sản phẩm không tồn tại trong hệ thống.");
            $this->redirect('?route=products/index');
            return;
        }

        $suppliers = $this->repo->getAllNhaCungCap();

        $this->render('products/form', [
            'pageTitle' => 'Chỉnh sửa thông tin sản phẩm',
            'isEdit'    => true,
            'product'   => $product,
            'suppliers'       => $suppliers,
            'nhomHangCatalog' => $this->repo->getNhomHangCatalog(),
            'error'           => null,
        ]);
    }

    /**
     * Cập nhật thông tin sản phẩm vào CSDL (Alt Flow 3.1 Step 3-7).
     */
    public function update(): void
    {
        Auth::requireRole(['QLK']);

        if (!$this->isPost()) {
            $this->redirect('?route=products/index');
            return;
        }

        $this->validateCsrf();

        $postData = $this->post();
        $maSKU = trim($postData['maSKU'] ?? '');
        $suppliers = $this->repo->getAllNhaCungCap();

        if (empty($maSKU)) {
            Flash::error("Mã sản phẩm không hợp lệ.");
            $this->redirect('?route=products/index');
            return;
        }

        $oldProduct = $this->repo->getById($maSKU);
        if (!$oldProduct) {
            Flash::error("Sản phẩm không tồn tại.");
            $this->redirect('?route=products/index');
            return;
        }

        // 1. Kiểm tra tính hợp lệ dữ liệu chỉnh sửa (Exception 6.1)
        if (!$this->validateInput($postData, true)) {
            $errorMsg = "Thông tin sản phẩm không hợp lệ";
            Flash::error($errorMsg);
            $this->render('products/form', [
                'pageTitle' => 'Chỉnh sửa thông tin sản phẩm',
                'isEdit'    => true,
                'product'   => array_merge($oldProduct, $postData),
                'suppliers'       => $suppliers,
                'nhomHangCatalog' => $this->repo->getNhomHangCatalog(),
                'error'           => $errorMsg,
            ]);
            return;
        }

        // 2. Lưu các thay đổi vào CSDL (Alt Flow 3.1 Step 6 & Exception 9.1)
        try {
            $loaiHang = $postData['loaiHang'] ?? $oldProduct['loaiHang'];
            $isFinished = ($loaiHang === 'THANH_PHAM');
            $payload = [
                'tenHang'             => trim($postData['tenHang']),
                'loaiHang'            => $loaiHang,
                'nhomHang'            => $postData['nhomHang'] ?? null,
                'donViTinh'           => trim($postData['donViTinh']),
                'quyCachDongGoi'      => $postData['quyCachDongGoi'] ?? null,
                'giaNhap'             => $isFinished ? 0.0 : (float)($postData['giaNhap'] ?? 0),
                'giaBan'              => $isFinished ? (float)($postData['giaBan'] ?? 0) : 0.0,
                'tonToiThieu'         => (float)($postData['tonToiThieu'] ?? 0),
                'tonToiDa'            => (float)($postData['tonToiDa'] ?? 0),
                'coHanSuDung'         => isset($postData['coHanSuDung']) ? (int)$postData['coHanSuDung'] : 1,
                'soNgayCanhBaoHetHan' => isset($postData['soNgayCanhBaoHetHan']) ? (int)$postData['soNgayCanhBaoHetHan'] : 30,
                'moTa'                => $postData['moTa'] ?? null,
                'maNCC'               => $isFinished ? null : (!empty($postData['maNCC']) ? $postData['maNCC'] : null),
                'trangThai'           => $postData['trangThai'] ?? $oldProduct['trangThai'],
            ];

            $this->repo->update($maSKU, $payload);

            // Ghi nhật ký hệ thống (NFR-05)
            $user = Auth::user();
            NhatKyService::ghi(
                $user['maTaiKhoan'] ?? null,
                'Quản lý sản phẩm',
                'CAP_NHAT_SAN_PHAM',
                "Cập nhật thông tin sản phẩm [{$maSKU}] {$payload['tenHang']}",
                $oldProduct,
                $payload
            );

            // Alt Flow 3.1 Step 7: Thông báo cập nhật thành công
            Flash::success("Cập nhật thông tin sản phẩm thành công");
            $this->redirect('?route=products/index');
        } catch (Exception $e) {
            $errorMsg = "Không thể lưu thông tin sản phẩm.";
            Flash::error($errorMsg);
            $this->render('products/form', [
                'pageTitle' => 'Chỉnh sửa thông tin sản phẩm',
                'isEdit'    => true,
                'product'   => array_merge($oldProduct, $postData),
                'suppliers'       => $suppliers,
                'nhomHangCatalog' => $this->repo->getNhomHangCatalog(),
                'error'           => $errorMsg,
            ]);
        }
    }

    /**
     * Xem thông tin chi tiết sản phẩm (Basic Flow 11-12).
     */
    public function show(): void
    {
        Auth::requirePermission('products', 'detail');

        $maSKU = $this->get('maSKU', '');
        if (empty($maSKU)) {
            Flash::error("Vui lòng chọn sản phẩm để xem.");
            $this->redirect('?route=products/index');
            return;
        }

        $product = $this->repo->getById($maSKU);
        if (!$product) {
            Flash::error("Không tìm thấy thông tin sản phẩm.");
            $this->redirect('?route=products/index');
            return;
        }

        $this->render('products/show', [
            'pageTitle' => 'Chi tiết sản phẩm: ' . $product['tenHang'],
            'product'   => $product,
            'canWrite'  => Auth::hasRole(['QLK']),
        ]);
    }

    /**
     * Ngừng kinh doanh sản phẩm (Alt Flow 3.2).
     */
    public function deactivate(): void
    {
        Auth::requireRole(['QLK']);

        $maSKU = $this->isPost() ? $this->post('maSKU') : $this->get('maSKU');
        if (empty($maSKU)) {
            Flash::error("Mã sản phẩm không hợp lệ.");
            $this->redirect('?route=products/index');
            return;
        }

        if ($this->isPost()) {
            $this->validateCsrf();
        }

        $product = $this->repo->getById($maSKU);
        if (!$product) {
            Flash::error("Sản phẩm không tồn tại.");
            $this->redirect('?route=products/index');
            return;
        }

        try {
            $this->repo->deactivate($maSKU);

            // Ghi nhật ký hệ thống
            $user = Auth::user();
            NhatKyService::ghi(
                $user['maTaiKhoan'] ?? null,
                'Quản lý sản phẩm',
                'NGUNG_KINH_DOANH',
                "Ngừng kinh doanh sản phẩm [{$maSKU}] {$product['tenHang']}",
                ['trangThai' => $product['trangThai']],
                ['trangThai' => 'NgungKinhDoanh']
            );

            // Alt Flow 3.2 Step 6: Hệ thống thông báo cập nhật thành công
            Flash::success("Cập nhật trạng thái ngừng kinh doanh thành công");
        } catch (Exception $e) {
            Flash::error("Không thể lưu thông tin sản phẩm.");
        }

        $this->redirect('?route=products/index');
    }

    /**
     * Kiểm tra tính hợp lệ dữ liệu đầu vào (Exception 6.1).
     * Các trường bắt buộc: mã, tên, đơn vị tính, giá nhập, giá bán. Giá phải > 0.
     *
     * @param array $data Dữ liệu người dùng nhập
     * @param bool $isEdit Đang ở chế độ chỉnh sửa hay thêm mới
     * @return bool True nếu hợp lệ, False nếu không hợp lệ
     */
    public function validateInput(array $data, bool $isEdit = false): bool
    {
        // 1. Kiểm tra mã sản phẩm (bắt buộc khi thêm mới)
        if (!$isEdit) {
            if (empty($data['maSKU']) || trim($data['maSKU']) === '') {
                return false;
            }
        }

        // 2. Kiểm tra tên sản phẩm
        if (empty($data['tenHang']) || trim($data['tenHang']) === '') {
            return false;
        }

        // 3. Kiểm tra đơn vị tính
        if (empty($data['donViTinh']) || trim($data['donViTinh']) === '') {
            return false;
        }

        $loaiHang = $data['loaiHang'] ?? 'NGUYEN_VAT_LIEU';
        if ($loaiHang === 'THANH_PHAM') {
            // Thành phẩm: bắt buộc Giá bán > 0; Giá vốn không bắt buộc
            if (!isset($data['giaBan']) || !is_numeric($data['giaBan']) || (float)$data['giaBan'] <= 0) {
                return false;
            }
            if (isset($data['giaNhap']) && $data['giaNhap'] !== '' && (!is_numeric($data['giaNhap']) || (float)$data['giaNhap'] < 0)) {
                return false;
            }
        } else {
            // Nguyên vật liệu / Bao bì: bắt buộc Giá nhập > 0; Giá bán không bắt buộc
            if (!isset($data['giaNhap']) || !is_numeric($data['giaNhap']) || (float)$data['giaNhap'] <= 0) {
                return false;
            }
            if (isset($data['giaBan']) && $data['giaBan'] !== '' && (!is_numeric($data['giaBan']) || (float)$data['giaBan'] < 0)) {
                return false;
            }
        }

        return true;
    }
}

