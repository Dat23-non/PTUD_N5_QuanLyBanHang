<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Models\StockReceipt;
use App\Services\StockReceiptService;
use DomainException;
use Throwable;

final class StockReceiptController extends Controller
{
    public function index(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($method !== 'GET' && $method !== 'POST') {
            header('Allow: GET, POST');
            http_response_code(405);
            return;
        }

        $screen = $this->field($_GET, 'view');
        if (!in_array($screen, ['create', 'search', 'edit', 'confirm', 'report'], true)) {
            $screen = 'search';
        }
        $id = filter_var(($method === 'POST' ? $_POST : $_GET)['id'] ?? null, FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]) ?: null;
        $account = filter_var($_SESSION['tai_khoan_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $local = !$account ? $this->localConfig() : [];
        $accountId = $account ?: (int) ($local['preview_account_id'] ?? 0);
        $canWrite = (bool) $account || ($local['allow_dev_writes'] ?? false) === true;
        $_SESSION['stock_receipt_csrf'] ??= bin2hex(random_bytes(32));
        $filters = [];
        foreach (['number','from','to','supplier','product','status'] as $name) {
            $filters[$name] = $this->field($_GET, $name);
        }
        $data = [
            'pageTitle' => 'Nhập kho', 'screen' => $screen, 'filters' => $filters, 'id' => $id,
            'receipts' => [], 'receipt' => null, 'lines' => [], 'reference' => null, 'orderLines' => [], 'orders' => [],
            'reportRows' => [], 'reportRequested' => false, 'options' => [], 'warehouse' => null, 'actorReady' => false,
            'localPreview' => !$account && $accountId > 0, 'canWrite' => $canWrite, 'error' => null,
            'csrf' => $_SESSION['stock_receipt_csrf'], 'success' => null,
            'form' => $this->draftInput($method === 'POST' ? $_POST : $_GET),
        ];
        if ($method === 'GET' && $data['form']['date'] === '') {
            $data['form']['date'] = date('Y-m-d');
        }

        try {
            if (!$accountId) {
                http_response_code(401);
                $data['error'] = 'Cần phiên tài khoản của hệ thống để làm việc với phiếu nhập kho.';
            } else {
                $db = Database::connection();
                $model = new StockReceipt($db);
                $distributor = $model->distributor($accountId);
                if (!$distributor) {
                    http_response_code(403);
                    $data['error'] = 'Cần tài khoản thủ kho đang hoạt động.';
                } else {
                    $data['actorReady'] = true;
                    if ($method === 'POST') {
                        $this->save($data, new StockReceiptService($db), $accountId, $id, !$account);
                    }
                    $this->load($data, $model, $distributor, $method);
                }
            }
        } catch (DomainException $error) {
            http_response_code(422);
            $data['error'] = $error->getMessage();
        } catch (Throwable $error) {
            http_response_code(503);
            $data['error'] = 'Không thể xử lý phiếu nhập kho. Vui lòng tải lại và thử lại.';
            error_log('Stock receipt failed: ' . $error->getCode());
        }
        $this->view('warehouse/stock-receipt.php', $data);
    }

    private function save(array &$data, StockReceiptService $service, int $account, ?int $id, bool $local): void
    {
        $token = $_POST['csrf_token'] ?? null;
        if (!$data['canWrite'] || !is_string($token) || !hash_equals($data['csrf'], $token)) {
            http_response_code(403);
            $data['error'] = 'Phiên thao tác không hợp lệ. Hãy tải lại trang.';
            return;
        }
        try {
            if ($data['screen'] === 'create' || ($data['screen'] === 'edit' && $id)) {
                $editing = $data['screen'] === 'edit';
                $id = $service->saveDraft($editing ? $id : null, $account, $data['form'], $local);
                $_SESSION['stock_receipt_flash'] = [$id, $editing ? 'Đã lưu thay đổi phiếu nháp.' : 'Đã lập phiếu nhập kho Nháp.'];
                $target = $editing ? 'edit' : 'search';
            } elseif ($data['screen'] === 'confirm' && $id && ($_POST['confirm'] ?? null) === 'yes') {
                $service->confirm($id, $account, $local);
                $_SESSION['stock_receipt_flash'] = [$id, 'Đã xác nhận phiếu và cập nhật tồn kho.'];
                $target = 'confirm&status=DA_XAC_NHAN';
            } else {
                throw new DomainException('Chọn phiếu và thao tác hợp lệ.');
            }
            header('Location: index.php?page=stock-receipt&view=' . $target . '&id=' . $id . '#receipt-detail', true, 303);
            exit;
        } catch (DomainException $error) {
            http_response_code(422);
            $data['error'] = $error->getMessage();
        } catch (Throwable $error) {
            http_response_code(503);
            $data['error'] = $data['screen'] === 'confirm'
                ? 'Không thể hoàn tất nhập kho. Vui lòng tải lại phiếu và thử lại.'
                : 'Không thể lưu phiếu nhập kho. Vui lòng thử lại.';
            error_log('Stock receipt save failed: ' . $error->getCode());
        }
    }

    private function load(array &$data, StockReceipt $model, int $distributor, string $method): void
    {
        $screen = $data['screen'];
        $filters = $data['filters'];
        if ($screen === 'create') {
            $data['orders'] = $model->references($distributor, $data['localPreview']);
            $warehouses = $model->mainWarehouses($distributor);
            if (count($warehouses) === 1) {
                $data['warehouse'] = $warehouses[0];
            } else {
                $data['error'] ??= 'Nhà phân phối cần có đúng một Kho Tổng đang hoạt động.';
            }
        }
        if ($screen === 'report') {
            $data['options'] = $model->reportOptions($distributor);
            $export = ($_GET['export'] ?? '') === 'csv';
            $data['reportRequested'] = $export || ($_GET['run'] ?? '') === '1';
            if (!$data['reportRequested']) {
                return;
            }
            if ($filters['from'] === '' || $filters['to'] === '') {
                throw new DomainException('Nhập cả từ ngày và đến ngày để xem báo cáo.');
            }
        }
        if (in_array($screen, ['search','report'], true)) {
            foreach (['from','to'] as $key) {
                if ($filters[$key] !== '' && !StockReceiptService::validDate($filters[$key])) {
                    throw new DomainException('Ngày lọc không hợp lệ.');
                }
            }
            if ($filters['from'] !== '' && $filters['to'] !== '' && $filters['from'] > $filters['to']) {
                throw new DomainException('Từ ngày phải nhỏ hơn hoặc bằng đến ngày.');
            }
        }
        if ($screen === 'report') {
            foreach (['supplier','product'] as $key) {
                if ($filters[$key] !== '' && !ctype_digit($filters[$key])) {
                    throw new DomainException('Bộ lọc nhà cung cấp hoặc mặt hàng không hợp lệ.');
                }
            }
            $data['reportRows'] = $model->report($distributor, array_intersect_key($filters, array_flip(['from','to','supplier','product'])));
            if ($export) {
                $this->export($data['reportRows']);
            }
            return;
        }
        if ($screen !== 'create') {
            $status = match ($screen) {
                'edit' => 'NHAP',
                'confirm' => $filters['status'] === 'DA_XAC_NHAN' ? 'DA_XAC_NHAN' : 'NHAP',
                default => in_array($filters['status'], ['NHAP','DA_XAC_NHAN','HUY'], true) ? $filters['status'] : '',
            };
            $data['filters']['status'] = $status;
            $data['receipts'] = $model->listForDistributor($distributor, $status,
                array_intersect_key($filters, array_flip($screen === 'search' ? ['number','from','to'] : ['number'])));
        }
        $id = $data['id'];
        if ($id && $screen !== 'create') {
            $receipt = $model->header($id, $distributor);
            if (!$receipt) {
                http_response_code(404);
                $data['error'] = 'Không tìm thấy phiếu nhập kho trong nhà phân phối của bạn.';
                return;
            }
            $data['receipt'] = $receipt;
            $data['lines'] = $model->lines($id);
            $flash = $_SESSION['stock_receipt_flash'] ?? [];
            if (($flash[0] ?? null) === $id) {
                $data['success'] = $flash[1];
                unset($_SESSION['stock_receipt_flash']);
            }
        }
        if ($screen !== 'create' && !($screen === 'edit' && $data['receipt'])) {
            return;
        }
        $receipt = $data['receipt'];
        $order = $receipt['so_don_nhap'] ?? $data['form']['order'];
        $data['form']['order'] = $order;
        if ($receipt && $method === 'GET') {
            $data['form']['date'] = substr($receipt['ngay_nhap'], 0, 10);
            $data['form']['note'] = $receipt['ghi_chu'] ?? '';
            foreach ($data['lines'] as $line) {
                $data['form']['lines'][$line['chi_tiet_don_nhap_hang_id']] = [
                    'selected'=>'1', 'bought'=>$line['so_luong_thuc_nhap'], 'bonus'=>$line['so_luong_khuyen_mai'], 'note'=>$line['ghi_chu'] ?? '',
                ];
            }
        }
        if ($order !== '') {
            $data['reference'] = $model->reference($order, $distributor, local: $data['localPreview'] && !$receipt);
            if ($data['reference']) {
                $data['orderLines'] = $model->referenceLines((int) $data['reference']['don_nhap_hang_id']);
                $data['demoOrder'] = $screen === 'create' && $data['localPreview']
                    && strncasecmp($data['reference']['so_don_nhap'], 'DEVKHO-', 7) === 0;
            } else {
                $data['error'] ??= 'Không tìm thấy đơn nhập đã ghi nhận trong nhà phân phối.';
            }
        }
    }

    private function field(array $input, string $key): string
    {
        return is_string($input[$key] ?? null) ? trim($input[$key]) : '';
    }

    private function draftInput(array $input): array
    {
        $lines = [];
        if (is_array($input['lines'] ?? null)) {
            foreach ($input['lines'] as $id => $line) {
                if (is_array($line)) {
                    foreach (['selected','bought','bonus','note'] as $key) {
                        $lines[$id][$key] = $this->field($line, $key);
                    }
                }
            }
        }
        return ['number'=>$this->field($input,'number'), 'order'=>$this->field($input,'order'),
            'date'=>$this->field($input,'date'), 'note'=>$this->field($input,'note'), 'lines'=>$lines];
    }

    private function export(array $rows): never
    {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="bao-cao-nhap-kho.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Mã hàng','Tên hàng','ĐVT','SL mua','SL khuyến mãi','Tổng nhập'], ',', '"', '');
        foreach ($rows as $row) {
            foreach (['ma_hang','ten_hang','ten_don_vi'] as $key) {
                if (preg_match('/^[=+\-@\t\r\n]/u', ltrim($row[$key], ' '))) {
                    $row[$key] = "'" . $row[$key];
                }
            }
            fputcsv($out, $row, ',', '"', '');
        }
        fclose($out);
        exit;
    }

    private function localConfig(): array
    {
        if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
            || !preg_match('/\A(?:localhost|127\.0\.0\.1|\[::1\])(?::[0-9]+)?\z/i', $_SERVER['HTTP_HOST'] ?? '')
            || isset($_SERVER['HTTP_FORWARDED']) || isset($_SERVER['HTTP_X_FORWARDED_FOR'])
            || isset($_SERVER['HTTP_X_FORWARDED_HOST'])) {
            return [];
        }
        $path = dirname(__DIR__, 2) . '/config/stock-receipt.local.php';
        return is_file($path) ? require $path : [];
    }
}
