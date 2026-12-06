<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\StockTransfer;
use DateTimeImmutable;
use DomainException;
use PDO;
use Throwable;

final class StockTransferService
{
    private const MAX_CENTS = 999999999999999;
    private const MAX_STOCK_MILLI = 999999999999999;
    private StockTransfer $model;

    public function __construct(private PDO $db)
    {
        $this->model = new StockTransfer($db);
    }

    /** Tiền được tính bằng số nguyên xu, không dùng float để ghi giá trị tiền. */
    public static function cents(mixed $value): int
    {
        if (!is_string($value) || !preg_match('/\A(0|[1-9][0-9]{0,12})(?:\.([0-9]{1,2}))?\z/', $value, $m)) {
            throw new DomainException('Đơn giá phải được cung cấp, không âm và có tối đa 2 chữ số thập phân.');
        }
        return (int) $m[1] * 100 + (int) str_pad($m[2] ?? '', 2, '0');
    }

    private static function decimal(int $cents): string
    {
        return intdiv($cents, 100) . '.' . str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    public function createDraft(int $actorId, array $input, ?int $draftId = null): int
    {
        $destinationId = filter_var($input['destination_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $date = $input['transfer_date'] ?? null;
        if (!$destinationId) {
            throw new DomainException('Vui lòng chọn kho NVBH nhận hàng hợp lệ.');
        }
        if (!self::validTransferDate($date)) {
            throw new DomainException('Ngày chuyển không hợp lệ.');
        }
        $note = $input['note'] ?? '';
        if (!is_string($note) || !preg_match('//u', $note) || strlen($note) > 4000) {
            throw new DomainException('Ghi chú phải là văn bản UTF-8, tối đa 4.000 byte.');
        }
        $rows = $input['lines'] ?? null;
        if (!is_array($rows) || count($rows) < 1 || count($rows) > 100) {
            throw new DomainException('Phiếu phải có từ 1 đến 100 dòng hàng.');
        }

        $this->db->beginTransaction();
        try {
            // Đọc và khóa lại dữ liệu trong transaction để kiểm tra đúng thời điểm lưu.
            $actor = $this->model->actor($actorId, true);
            if (!$actor) {
                throw new DomainException('Tài khoản không có quyền thủ kho hoặc đã ngừng hoạt động.');
            }
            $distributorId = (int) $actor['nha_phan_phoi_id'];
            $draft = $draftId ? $this->model->find($draftId, $distributorId, true) : null;
            if ($draftId && (!$draft || $draft['trang_thai'] !== 'NHAP')) {
                throw new DomainException('Chỉ sửa được phiếu chuyển kho Nháp trong nhà phân phối.');
            }
            $sources = $this->model->transferSources($distributorId, true);
            $sourceId = filter_var($draft['kho_xuat_id'] ?? $input['source_id'] ?? ($sources[0]['kho_id'] ?? null),
                FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $destinationId = $draft ? (int) $draft['kho_nhap_id'] : $destinationId;
            $this->validateWarehousePair($distributorId, $sourceId, $destinationId, $date, $sources);
            $products = array_column($this->model->products($sourceId, true), null, 'hang_hoa_id');
            $lines = [];
            $seen = [];
            $total = 0;
            foreach ($rows as $row) {
                if (!is_array($row)) {
                    throw new DomainException('Dòng hàng không hợp lệ.');
                }
                $id = filter_var($row['product_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                $quantity = $row['quantity'] ?? null;
                if (!$id || !isset($products[$id])) {
                    throw new DomainException('Mặt hàng không tồn tại, ngừng kinh doanh hoặc chưa có tồn tại kho gửi.');
                }
                $product = $products[$id];
                if (isset($seen[$id])) {
                    throw new DomainException('Mặt hàng ' . $product['ma_hang'] . ' bị trùng. Hãy gộp thành một dòng.');
                }
                $seen[$id] = true;
                if (!is_string($quantity) || !preg_match('/\A[1-9][0-9]{0,11}\z/', $quantity)) {
                    throw new DomainException('Số lượng của ' . $product['ma_hang'] . ' phải là số nguyên dương.');
                }
                $qty = (int) $quantity;
                // Tồn đang lưu theo đơn vị nhỏ/cơ sở; phiếu này cũng chỉ nhập đơn vị đó.
                if ($qty > (int) $product['so_luong_ton']) {
                    throw new DomainException('Hàng ' . $product['ma_hang'] . ': yêu cầu ' . $quantity
                        . ', tồn tại kho gửi hiện là ' . $product['so_luong_ton'] . '. Vui lòng điều chỉnh.');
                }
                $price = self::cents($row['unit_price'] ?? null);
                if (($price > 0 && $qty > intdiv(self::MAX_CENTS, $price)) || $total > self::MAX_CENTS - $qty * $price) {
                    throw new DomainException('Tổng giá trị phiếu vượt giới hạn lưu trữ.');
                }
                $amount = $qty * $price;
                $total += $amount;
                $lines[] = ['product_id' => $id, 'unit_id' => (int) $product['don_vi_nho_id'],
                    'quantity' => $qty, 'unit_price' => self::decimal($price), 'amount' => self::decimal($amount)];
            }
            $timestamp = $date . ' 00:00:00';
            if ($draft) {
                $id = $draftId;
                $this->model->updateDraft($id, $timestamp, self::decimal($total), trim($note), $lines);
                $this->model->auditEdit($actorId, $draft, $this->model->find($id, $distributorId, true));
            } else {
                $code = 'PCK-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(8)));
                $id = $this->model->insertDraft([$code, $sourceId, $destinationId, $timestamp,
                    self::decimal($total), $actorId, trim($note)], $lines);
            }
            $this->db->commit();
            return $id;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public static function reviewVersion(array $draft): string
    {
        return hash('sha256', json_encode($draft, JSON_THROW_ON_ERROR));
    }

    public function confirm(int $actorId, int $id, string $reviewedVersion): void
    {
        $this->db->beginTransaction();
        try {
            $actor = $this->model->actor($actorId, true);
            $distributor = (int) ($actor['nha_phan_phoi_id'] ?? 0);
            $draft = $distributor ? $this->model->find($id, $distributor, true) : null;
            if (!$draft || $draft['trang_thai'] !== 'NHAP' || !$draft['lines']) {
                throw new DomainException('Chọn phiếu chuyển kho Nháp có mặt hàng để xác nhận.');
            }
            if (!hash_equals(self::reviewVersion($draft), $reviewedVersion)) {
                throw new DomainException('Phiếu đã được sửa. Hãy đối chiếu lại trước khi xác nhận.');
            }
            $source = (int) $draft['kho_xuat_id'];
            $destination = (int) $draft['kho_nhap_id'];
            $this->validateWarehousePair($distributor, $source, $destination, substr($draft['ngay_chuyen'], 0, 10),
                $this->model->transferSources($distributor, true));

            $amounts = [];
            foreach ($draft['lines'] as $line) {
                $product = (int) $line['hang_hoa_id'];
                if ($line['so_luong'] <= 0 || $line['he_so_quy_doi'] <= 0
                    || !preg_match('/\A([0-9]{1,12})(?:\.([0-9]{1,3})0*)?\z/', (string) $line['stock_quantity'], $parts)) {
                    throw new DomainException('Số lượng quy đổi không hợp lệ cho mặt hàng ' . $line['ma_hang'] . '.');
                }
                $milli = (int) $parts[1] * 1000 + (int) str_pad($parts[2] ?? '', 3, '0');
                $amounts[$product] = ($amounts[$product] ?? 0) + $milli;
                if ($milli <= 0 || $amounts[$product] > self::MAX_STOCK_MILLI) {
                    throw new DomainException('Tổng số lượng chuyển không hợp lệ cho mặt hàng ' . $line['ma_hang'] . '.');
                }
            }
            ksort($amounts, SORT_NUMERIC);
            foreach ($amounts as $product => $milli) {
                $quantity = intdiv($milli, 1000) . '.' . str_pad((string) ($milli % 1000), 3, '0', STR_PAD_LEFT);
                $this->model->moveStock($source, $destination, $product, $quantity);
            }
            if (!$this->model->markConfirmed($id, $actorId)) {
                throw new DomainException('Phiếu đã đổi trạng thái. Hãy tải lại trang.');
            }
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    private function validateWarehousePair(int $distributor, int|false $source, int $destination, string $date, array $sources): void
    {
        if (!$source || !isset(array_column($sources, null, 'kho_id')[$source])) {
            throw new DomainException('Chọn kho gửi đang hoạt động trong cùng nhà phân phối.');
        }
        $destinations = array_column($this->model->destinations($distributor, true, $date), null, 'kho_id');
        if ($destination === $source || !isset($destinations[$destination])) {
            throw new DomainException('Kho nhận phải khác kho gửi và thuộc NVBH có phân công khu vực hiệu lực vào ngày chuyển.');
        }
    }

    public static function validTransferDate(mixed $date): bool
    {
        $parsed = is_string($date) && preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $date)
            ? DateTimeImmutable::createFromFormat('!Y-m-d', $date) : false;
        return $parsed && $parsed->format('Y-m-d') === $date && $parsed->format('Y') >= '1000';
    }
}
