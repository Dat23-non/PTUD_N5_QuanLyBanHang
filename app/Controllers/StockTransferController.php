<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Models\StockTransfer;
use App\Services\StockTransferService;
use DomainException;
use Throwable;

final class StockTransferController extends Controller
{
    public function index(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if (!in_array($method, ['GET', 'POST'], true)) {
            header('Allow: GET, POST');
            http_response_code(405);
            return;
        }
        unset($_SESSION['stock_transfer_demo_actor_id']);
        $screen = $_GET['view'] ?? (isset($_GET['status']) && !isset($_GET['id']) ? 'search' : 'create');
        if (!in_array($screen, ['create', 'search', 'edit', 'confirm', 'report'], true)) {
            $screen = 'create';
        }
        $filters = [];
        foreach (['number','status','from','to','source','destination'] as $key) {
            $filters[$key] = is_string($_GET[$key] ?? null) ? trim($_GET[$key]) : '';
        }
        $_SESSION['stock_transfer_csrf'] ??= bin2hex(random_bytes(32));
        $data = [
            'pageTitle' => 'Lập phiếu chuyển kho', 'actor' => null, 'source' => null, 'sources' => [],
            'destinations' => [], 'products' => [],
            'error' => null, 'transfer' => null,
            'screen' => $screen, 'filters' => $filters, 'matches' => [], 'reportRows' => [], 'reportRequested' => false,
            'csrf' => $_SESSION['stock_transfer_csrf'], 'submissionToken' => '',
            'form' => ['source_id' => '', 'destination_id' => '', 'transfer_date' => date('Y-m-d'), 'note' => '',
                'lines' => [['product_id' => '', 'quantity' => '', 'unit_price' => '']]],
        ];
        if ($method === 'POST') {
            $data['form'] = $this->formInput($_POST);
            $csrf = $_POST['csrf_token'] ?? null;
            if (!is_string($csrf) || !hash_equals($data['csrf'], $csrf)) {
                http_response_code(403);
                $data['error'] = 'Phiên biểu mẫu không hợp lệ. Hãy tải lại trang và thử lại.';
                $this->view('warehouse/stock-transfer.php', $data);
                return;
            }
        }

        try {
            $db = Database::connection();
            $model = new StockTransfer($db);
            $actorId = filter_var($_SESSION['tai_khoan_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $data['actor'] = $actorId ? $model->actor($actorId) : null;
            if (!$data['actor']) {
                http_response_code($actorId ? 403 : 401);
                $data['error'] = $actorId
                    ? 'Tài khoản không có quyền thủ kho hoặc không còn hoạt động.'
                    : 'Bạn cần đăng nhập bằng tài khoản thủ kho để lập phiếu chuyển kho.';
                $this->view('warehouse/stock-transfer.php', $data);
                return;
            }

            $distributorId = (int) $data['actor']['nha_phan_phoi_id'];
            $data['sources'] = $model->transferSources($distributorId);
            $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($screen !== 'report' && isset($_GET['id'])) {
                $data['transfer'] = $id ? $model->find($id, $distributorId) : null;
                if (!$data['transfer']) {
                    http_response_code(404);
                    $data['error'] = 'Không tìm thấy phiếu chuyển kho trong phạm vi nhà phân phối của bạn.';
                    $this->view('warehouse/stock-transfer.php', $data);
                    return;
                }
                if (($_SESSION['stock_transfer_flash']['id'] ?? null) === $id) {
                    $data['message'] = $_SESSION['stock_transfer_flash']['message'];
                    unset($_SESSION['stock_transfer_flash']);
                }
            }

            if ($screen === 'report' || ($screen === 'search' && $method === 'GET')) {
                $this->loadResults($data, $model, $distributorId);
            } elseif (in_array($screen, ['edit','confirm'], true) && !$id) {
                $data['matches'] = $model->search($distributorId, ['status'=>'NHAP']);
            }

            if ($screen === 'confirm' && $method === 'POST') {
                if (!$id || ($_POST['confirm'] ?? '') !== 'yes' || !is_string($_POST['reviewed_version'] ?? null)) {
                    throw new DomainException('Hãy đối chiếu hàng và đồng ý xác nhận.');
                } else {
                    (new StockTransferService($db))->confirm($actorId, $id, $_POST['reviewed_version']);
                    $_SESSION['stock_transfer_flash'] = ['id'=>$id, 'message'=>'Đã xác nhận phiếu. Tồn hai kho đã được cập nhật.'];
                    $this->go('index.php?page=stock-transfer&view=confirm&id=' . $id);
                }
                $this->view('warehouse/stock-transfer.php', $data);
                return;
            }

            if ($screen === 'edit' && $data['transfer']) {
                $transfer = $data['transfer'];
                if ($transfer['trang_thai'] !== 'NHAP') {
                    if ($method === 'POST') {
                        http_response_code(422);
                    }
                    $data['error'] = 'Chỉ có thể sửa phiếu Nháp.';
                } else {
                    $data['form']['source_id'] = (string) $transfer['kho_xuat_id'];
                    $data['form']['destination_id'] = (string) $transfer['kho_nhap_id'];
                    if ($method === 'GET') {
                        $data['form']['transfer_date'] = substr($transfer['ngay_chuyen'], 0, 10);
                        $data['form']['note'] = $transfer['ghi_chu'] ?? '';
                        $data['form']['lines'] = array_map(static fn (array $line): array => [
                            'product_id' => (string) $line['hang_hoa_id'],
                            'quantity' => preg_replace('/\.0+$/', '', (string) $line['so_luong']),
                            'unit_price' => $line['don_gia_ghi_nhan'],
                        ], $transfer['lines']);
                    }
                    $data['editing'] = true;
                }
            }
            $form = &$data['form'];
            $sourceId = $form['source_id'] !== '' ? $form['source_id'] : ($data['sources'][0]['kho_id'] ?? '');
            $data['source'] = array_column($data['sources'], null, 'kho_id')[$sourceId] ?? null;
            if ($data['source']) {
                $form['source_id'] = (string) $data['source']['kho_id'];
            }
            if (StockTransferService::validTransferDate($form['transfer_date'])) {
                foreach ($model->destinations($distributorId, transferDate: $form['transfer_date']) as $destination) {
                    if ((string) $destination['kho_id'] !== $form['source_id']) {
                        $data['destinations'][] = $destination;
                    }
                }
            }
            $data['products'] = $data['source'] ? $model->products((int) $data['source']['kho_id']) : [];

            if ($method === 'POST' && ($_POST['reload_warehouses'] ?? '') === '1') {
                if (!StockTransferService::validTransferDate($form['transfer_date'])) {
                    $data['error'] = 'Ngày chuyển không hợp lệ.';
                }
                if (!$form['lines']) {
                    $form['lines'][] = ['product_id' => '', 'quantity' => '', 'unit_price' => ''];
                }
            } elseif ($method === 'POST' && ($screen === 'create' || ($data['editing'] ?? false))) {
                if (($_POST['operation'] ?? '') !== 'save-draft') {
                    throw new DomainException('Thao tác không hợp lệ.');
                }
                $token = $_POST['submission_token'] ?? null;
                $submission = is_string($token) ? ($_SESSION['stock_transfer_submissions'][$token] ?? null) : null;
                $editing = $data['editing'] ?? false;
                if (!$editing && (!$submission || $submission['actor_id'] !== $actorId)) {
                    throw new DomainException('Biểu mẫu đã hết hạn. Vui lòng kiểm tra lại và lưu bằng biểu mẫu hiện tại.');
                }
                if (!$editing) {
                    $data['submissionToken'] = $token;
                }
                if (!$editing && $submission['id'] !== null) {
                    $this->go('index.php?page=stock-transfer&id=' . $submission['id']);
                }
                try {
                    $id = (new StockTransferService($db))->createDraft($actorId, $data['form'], $editing ? $id : null);
                    if (!$editing) {
                        $_SESSION['stock_transfer_submissions'][$token]['id'] = $id;
                    }
                    $_SESSION['stock_transfer_flash'] = ['id'=>$id, 'message'=>$editing ? 'Đã lưu thay đổi phiếu Nháp.' : 'Lưu nháp thành công. Tồn hai kho chưa thay đổi.'];
                    $this->go('index.php?page=stock-transfer&id=' . $id);
                } catch (DomainException $e) {
                    http_response_code(422);
                    $data['error'] = $e->getMessage();
                } catch (Throwable $e) {
                    http_response_code(503);
                    $data['error'] = 'Không thể lưu phiếu chuyển kho. Dữ liệu đã nhập được giữ lại; vui lòng thử lưu lại.';
                    error_log('StockTransfer save failed: ' . get_class($e) . ' (' . $e->getCode() . ')');
                }
                // Tải lại tồn để người dùng có thể điều chỉnh sau lỗi tồn kho thay đổi.
                $data['products'] = $data['source'] ? $model->products((int) $data['source']['kho_id']) : [];
            }
            if ($screen === 'create' && !$data['source'] && $data['transfer'] === null) {
                $data['error'] ??= 'Chọn một kho gửi đang hoạt động trong nhà phân phối.';
            }
        } catch (DomainException $e) {
            http_response_code(422);
            $data['error'] = $e->getMessage();
        } catch (Throwable $e) {
            http_response_code(503);
            $data['error'] = 'Không thể tải dữ liệu chuyển kho. Vui lòng kiểm tra kết nối và cấu trúc cơ sở dữ liệu.';
            error_log('StockTransfer load failed: ' . get_class($e) . ' (' . $e->getCode() . ')');
        }

        if ($screen === 'create' && $data['actor'] && $data['submissionToken'] === '' && $data['transfer'] === null) {
            $_SESSION['stock_transfer_submissions'] ??= [];
            if (count($_SESSION['stock_transfer_submissions']) >= 20) {
                array_shift($_SESSION['stock_transfer_submissions']);
            }
            $token = bin2hex(random_bytes(24));
            $_SESSION['stock_transfer_submissions'][$token] = ['actor_id' => (int) $data['actor']['tai_khoan_id'], 'id' => null];
            $data['submissionToken'] = $token;
        }
        $this->view('warehouse/stock-transfer.php', $data);
    }

    private function loadResults(array &$data, StockTransfer $model, int $distributor): void
    {
        $filters = $data['filters'];
        $report = $data['screen'] === 'report';
        $export = $report && ($_GET['export'] ?? '') === 'csv';
        $data['reportRequested'] = $report && ($export || ($_GET['run'] ?? '') === '1');
        if ($report && !$data['reportRequested']) {
            return;
        }
        if ($report && ($filters['from'] === '' || $filters['to'] === '')) {
            throw new DomainException('Nhập cả từ ngày và đến ngày để xem báo cáo.');
        }
        foreach (['from', 'to'] as $key) {
            if ($filters[$key] !== '' && !StockTransferService::validTransferDate($filters[$key])) {
                throw new DomainException('Ngày lọc không hợp lệ.');
            }
        }
        if ($filters['from'] !== '' && $filters['to'] !== '' && $filters['from'] > $filters['to']) {
            throw new DomainException('Từ ngày phải nhỏ hơn hoặc bằng đến ngày.');
        }
        if (!in_array($filters['status'], ['', 'NHAP', 'DA_XAC_NHAN', 'HUY'], true)) {
            throw new DomainException('Trạng thái phiếu không hợp lệ.');
        }
        foreach (['source', 'destination'] as $key) {
            if ($filters[$key] !== '' && !ctype_digit($filters[$key])) {
                throw new DomainException('Mã kho lọc không hợp lệ.');
            }
        }
        if ($report) {
            unset($filters['status'], $filters['number']);
            $data['reportRows'] = $model->report($distributor, $filters);
            if ($export) {
                $this->exportReport($data['reportRows']);
            }
            return;
        }
        $data['matches'] = $model->search($distributor, $filters);
    }

    private function exportReport(array $rows): never
    {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="bao-cao-chuyen-kho.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Mã hàng','Tên hàng','ĐVT','Số lượng chuyển','Giá trị tham chiếu'], ',', '"', '');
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

    private function formInput(array $input): array
    {
        $form = [];
        foreach (['source_id', 'destination_id', 'transfer_date', 'note'] as $key) {
            $form[$key] = is_string($input[$key] ?? null) ? $input[$key] : '';
        }
        $form['lines'] = [];
        if (is_array($input['lines'] ?? null)) {
            foreach (array_slice($input['lines'], 0, 101) as $row) {
                $line = [];
                foreach (['product_id', 'quantity', 'unit_price'] as $key) {
                    $line[$key] = is_array($row) && is_string($row[$key] ?? null) ? $row[$key] : '';
                }
                $form['lines'][] = $line;
            }
        }
        return $form;
    }

    private function go(string $url): never
    {
        header('Location: ' . $url, true, 303);
        exit;
    }
}
