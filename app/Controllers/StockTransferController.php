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
        foreach (['number', 'status', 'from', 'to', 'source', 'destination'] as $key) {
            $filters[$key] = is_string($_GET[$key] ?? null) ? trim($_GET[$key]) : '';
        }
        $_SESSION['stock_transfer_csrf'] ??= bin2hex(random_bytes(32));
        $data = [
            'pageTitle' => 'Lập phiếu chuyển kho',
            'actor' => null,
            'source' => null,
            'sources' => [],
            'destinations' => [],
            'products' => [],
            'transfers' => [],
            'statusFilter' => $filters['status'],
            'error' => null,
            'transfer' => null,
            'screen' => $screen,
            'filters' => $filters,
            'matches' => [],
            'reportRows' => [],
            'reportRequested' => false,
            'csrf' => $_SESSION['stock_transfer_csrf'],
            'submissionToken' => '',
            'form' => [
                'source_id' => '',
                'destination_id' => '',
                'transfer_date' => date('Y-m-d'),
                'note' => '',
                'lines' => [
                    ['product_id' => '', 'quantity' => '', 'unit_price' => '']
                ],
            ],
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
$actorId = filter_var(
                $_SESSION['tai_khoan_id'] ?? null,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );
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
            $id = filter_var(
                $_GET['id'] ?? null,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );