<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\PaymentReceipt;
use Throwable;

final class PaymentReceiptController extends Controller
{
    private PaymentReceipt $model;

    public function __construct()
    {
        $this->model = new PaymentReceipt();
    }

    public function index(): void
    {
        $flashMessage = $_SESSION['accounting_flash']['message'] ?? null;
        $flashType    = $_SESSION['accounting_flash']['type'] ?? 'success';
        unset($_SESSION['accounting_flash']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = (string)($_POST['action'] ?? '');
            try {
                if ($action === 'save_receipt') {
                    $khachHangId = (int)($_POST['khach_hang_id'] ?? 0);
                    $khLabel     = trim((string)($_POST['khach_hang_label'] ?? ''));
                    if ($khachHangId <= 0 && $khLabel !== '') {
                        foreach ($this->model->getCustomers() as $c) {
                            $fullLabel = $c['ma_khach_hang'] . ' - ' . $c['ten_khach_hang'];
                            if (strcasecmp($fullLabel, $khLabel) === 0 || strcasecmp($c['ma_khach_hang'], $khLabel) === 0) {
                                $khachHangId = (int)$c['khach_hang_id'];
                                break;
                            }
                        }
                    }

                    $this->model->saveReceipt([
                        'phieu_thu_id'          => (int)($_POST['phieu_thu_id'] ?? 0),
                        'khach_hang_id'         => $khachHangId,
                        'hoa_don_ban_id'        => (int)($_POST['hoa_don_ban_id'] ?? 0),
                        'nguon_thu'             => (string)($_POST['nguon_thu'] ?? 'KHACH_HANG'),
                        'nhan_vien_ban_hang_id' => !empty($_POST['nhan_vien_ban_hang_id']) ? (int)$_POST['nhan_vien_ban_hang_id'] : null,
                        'ngay_thu'              => str_replace('T', ' ', (string)($_POST['ngay_thu'] ?? date('Y-m-d H:i:s'))),
                        'so_tien_thu'           => (float)str_replace(['.', ',', ' '], '', (string)($_POST['so_tien_thu'] ?? '0')),
                        'phuong_thuc'           => (string)($_POST['phuong_thuc'] ?? 'TIEN_MAT'),
                        'trang_thai'            => (string)($_POST['submit_status'] ?? 'NHAP'),
                        'ghi_chu'               => (string)($_POST['ghi_chu'] ?? ''),
                    ]);
                    $_SESSION['accounting_flash'] = [
                        'message' => 'Đã lưu chứng từ phiếu thu thành công.',
                        'type'    => 'success',
                    ];
                } elseif ($action === 'confirm_receipt') {
                    $this->model->updateReceiptStatus((int)($_POST['phieu_thu_id'] ?? 0), 'DA_XAC_NHAN');
                    $_SESSION['accounting_flash'] = [
                        'message' => 'Đã xác nhận phiếu thu và cập nhật giảm công nợ.',
                        'type'    => 'success',
                    ];
                } elseif ($action === 'cancel_receipt') {
                    $this->model->updateReceiptStatus((int)($_POST['phieu_thu_id'] ?? 0), 'HUY');
                    $_SESSION['accounting_flash'] = [
                        'message' => 'Đã hủy phiếu thu nháp.',
                        'type'    => 'success',
                    ];
                } elseif ($action === 'create_invoice') {
                    $this->model->createSalesInvoice(
                        (int)($_POST['phieu_xuat_kho_id'] ?? 0),
                        str_replace('T', ' ', (string)($_POST['ngay_phat_hanh'] ?? date('Y-m-d H:i:s')))
                    );
                    $_SESSION['accounting_flash'] = [
                        'message' => 'Đã phát hành hóa đơn bán thành công.',
                        'type'    => 'success',
                    ];
                } elseif ($action === 'create_supplier_payment') {
                    $this->model->createSupplierPayment(
                        (int)($_POST['nha_cung_cap_id'] ?? 0),
                        str_replace('T', ' ', (string)($_POST['ngay_chi'] ?? date('Y-m-d H:i:s'))),
                        (float)str_replace(['.', ',', ' '], '', (string)($_POST['so_tien_chi'] ?? '0')),
                        (string)($_POST['phuong_thuc'] ?? 'CHUYEN_KHOAN'),
                        (string)($_POST['ghi_chu'] ?? '')
                    );
                    $_SESSION['accounting_flash'] = [
                        'message' => 'Đã lập phiếu chi thanh toán nhà cung cấp.',
                        'type'    => 'success',
                    ];
                }
            } catch (Throwable $e) {
                $_SESSION['accounting_flash'] = [
                    'message' => 'Lỗi xử lý chứng từ: ' . $e->getMessage(),
                    'type'    => 'danger',
                ];
            }

            // Chuyển hướng GET chỉ chạy duy nhất sau khi xử lý POST
            $currentTab = (string)($_GET['tab'] ?? 'receipt');
            $this->redirect('?page=payment-reconciliation&tab=' . urlencode($currentTab));
        }

        // --- Phần lấy dữ liệu hiển thị (GET) phía dưới giữ nguyên ---


        $tuNgay    = trim((string)($_GET['tu_ngay'] ?? date('Y-01-01')));
        $denNgay   = trim((string)($_GET['den_ngay'] ?? date('Y-12-31')));
        $maKH      = trim((string)($_GET['ma_kh'] ?? ''));
        $tenKH     = trim((string)($_GET['ten_kh'] ?? ''));
        $trangThai = trim((string)($_GET['trang_thai'] ?? 'tat_ca'));
$salesStaff = $this->model->getSalesStaff();
        $customers          = $this->model->getCustomers();
        $unpaidInvoices     = $this->model->getUnpaidInvoices();
        $receipts           = $this->model->getReceipts();
                $debts = [];
        try {
            $debts = $this->model->getCustomerDebts($tuNgay, $denNgay, $maKH, $tenKH, $trangThai);
        } catch (Throwable $e) {
            $flashType    = 'danger';
            $flashMessage = $e->getMessage();
        }

        $unbilledDeliveries = $this->model->getUnbilledDeliveries();
        $allInvoices        = $this->model->getAllSalesInvoices();
                $tuNgayNcc  = trim((string)($_GET['tu_ngay_ncc'] ?? date('Y-01-01')));
        $denNgayNcc = trim((string)($_GET['den_ngay_ncc'] ?? date('Y-12-31')));

        $unbilledDeliveries = $this->model->getUnbilledDeliveries();
        $allInvoices        = $this->model->getAllSalesInvoices();
        $supplierDebts      = $this->model->getSupplierDebts($tuNgayNcc, $denNgayNcc);


        $editReceipt = null;
        if (!empty($_GET['edit_id'])) {
            $editReceipt = $this->model->getReceiptById((int)$_GET['edit_id']);
        }

        $tongCongNo = array_sum(array_column($debts, 'no_cuoi_ky'));
        $tongDaThu  = array_sum(array_map(
            static fn(array $r): float => $r['trang_thai'] === 'DA_XAC_NHAN' ? (float)$r['so_tien_thu'] : 0.0,
            $receipts
        ));

        $isFilteringDebt = isset($_GET['tu_ngay']) || isset($_GET['den_ngay']) || isset($_GET['ma_kh']) || isset($_GET['ten_kh']) || isset($_GET['trang_thai']);
        $activeTab = (string)($_GET['tab'] ?? ($isFilteringDebt ? 'customer-debt' : 'receipt'));

                $this->view('accounting/payment-reconciliation.php', [
            'title'              => 'Phiếu thu và đối soát công nợ',
            'activePage'         => 'payment-reconciliation',
            'customers'          => $customers,
            'invoiceItems'       => $this->model->getAllInvoiceItems(),
            'salesStaff'         => $salesStaff,
            'unpaidInvoices'     => $unpaidInvoices,
            'receipts'           => $receipts,
            'debts'              => $debts,
            'unbilledDeliveries' => $unbilledDeliveries,
            'allInvoices'        => $allInvoices,
            'supplierDebts'      => $supplierDebts,
            'supplierPayments'   => $this->model->getSupplierPayments(),
            'editReceipt'        => $editReceipt,
            'tongCongNo'         => $tongCongNo,
            'tongDaThu'          => $tongDaThu,
            'unpaidCount'        => count($unpaidInvoices),
            'activeTab'          => $activeTab,
            'flashMessage'       => $flashMessage,
            'flashType'          => $flashType,
            'filters'            => [
                'tu_ngay'      => $tuNgay,
                'den_ngay'     => $denNgay,
                'ma_kh'        => $maKH,
                'ten_kh'       => $tenKH,
                'trang_thai'   => $trangThai,
                'tu_ngay_ncc'  => $tuNgayNcc,
                'den_ngay_ncc' => $denNgayNcc,
            ],
        ]);
    }
}

