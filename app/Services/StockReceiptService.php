<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\StockReceipt;
use App\Models\StockTransfer;
use DomainException;
use PDO;
use PDOException;
use Throwable;

final class StockReceiptService
{
    private const MAX_STOCK_MILLI = 999999999999999;

    public function __construct(private PDO $db)
    {
    }

    public function saveDraft(?int $id, int $accountId, array $input, bool $local = false): int
    {
        $model = new StockReceipt($this->db);
        $date = trim((string) $input['date']);
        if (!self::validDate($date)) {
            throw new DomainException('Ngày nhập kho không hợp lệ.');
        }
        $note = trim((string) $input['note']);
        if (strlen($note) > 4000) {
            throw new DomainException('Ghi chú phiếu quá dài.');
        }
        $this->db->beginTransaction();
        try {
            $distributor = $model->distributor($accountId, true);
            if (!$distributor) {
                throw new DomainException('Tài khoản thủ kho không hợp lệ.');
            }
            $receipt = $id ? $model->header($id, $distributor, true) : null;
            if ($id && (!$receipt || $receipt['trang_thai'] !== 'NHAP' || $receipt['kho_trang_thai'] !== 'HOAT_DONG')) {
                throw new DomainException('Chỉ sửa được phiếu Nháp tại Kho tổng đang hoạt động.');
            }
            $number = $receipt['so_phieu_nhap'] ?? ($local ? 'DEVKHO-PN-' : 'PN-');
            $orderNumber = trim((string) ($receipt['so_don_nhap'] ?? $input['order']));
            $this->checkLocalScope($local, $number, $orderNumber);
            $reference = $model->reference($orderNumber, $distributor, true);
            if (!$reference) {
                throw new DomainException('Chứng từ tham chiếu phải là đơn nhập đã ghi nhận của cùng nhà phân phối.');
            }
            $orderId = (int) $reference['don_nhap_hang_id'];
            $available = array_column($model->referenceLines($orderId, true), null, 'chi_tiet_don_nhap_hang_id');
            $lines = [];
            foreach ($input['lines'] as $lineId => $entry) {
                if (($entry['selected'] ?? '') !== '1') {
                    continue;
                }
                if (!isset($available[$lineId])) {
                    throw new DomainException('Dòng hàng được chọn không thuộc chứng từ tham chiếu.');
                }
                $bought = (string) ($entry['bought'] ?? '');
                $bonus = (string) ($entry['bonus'] ?? '');
                $bought = $bought === '' ? '0' : $bought;
                $bonus = $bonus === '' ? '0' : $bonus;
                $lineNote = trim((string) ($entry['note'] ?? ''));
                if (!preg_match('/\A\d{1,12}(?:\.\d{1,3})?\z/', $bought)
                    || !preg_match('/\A\d{1,12}(?:\.\d{1,3})?\z/', $bonus)
                    || ((float) $bought === 0.0 && (float) $bonus === 0.0)
                    || strlen($lineNote) > 255) {
                    throw new DomainException('Dòng ' . $available[$lineId]['ma_hang'] . ' cần số lượng không âm, tổng lớn hơn 0 và ghi chú hợp lệ.');
                }
                $lines[] = $available[$lineId] + ['bought'=>$bought, 'bonus'=>$bonus, 'note'=>$lineNote];
            }
            if (!$lines) {
                throw new DomainException('Chọn ít nhất một dòng hàng thực nhận.');
            }
            if ($receipt) {
                $before = ['date'=>$receipt['ngay_nhap'], 'note'=>$receipt['ghi_chu'], 'lines'=>$model->lines($id, true)];
                $model->updateDraft($id, $date, $note);
            } else {
                $warehouses = (new StockTransfer($this->db))->sourceWarehouses($distributor, true);
                if (count($warehouses) !== 1) {
                    throw new DomainException('Nhà phân phối cần có đúng một Kho tổng đang hoạt động.');
                }
                // Cấp số từ ID do DB sinh, tránh hai form cùng lấy số phiếu tiếp theo.
                $temporary = 'TMP-' . bin2hex(random_bytes(10));
                $id = $model->createDraft($temporary, (int) $warehouses[0]['kho_id'], $orderId, $date, $note, $accountId);
                $this->assignNumber($model, $id, $number);
            }
            foreach ($lines as $line) {
                $model->addDraftLine($id, $line);
            }
            $after = $model->lines($id, true);
            foreach ($after as $line) {
                $this->quantityMilli($line);
            }
            if ($receipt) {
                $model->auditEdit($id, $accountId, $before, ['date'=>$date, 'note'=>$note, 'lines'=>$after]);
            }
            $this->db->commit();
            return $id;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($error instanceof PDOException && ($error->errorInfo[1] ?? null) === 1062) {
                throw new DomainException('Số phiếu đã tồn tại.', 0, $error);
            }
            throw $error;
        }
    }

    private function assignNumber(StockReceipt $model, int $id, string $prefix): void
    {
        $base = $prefix . str_pad((string) $id, 2, '0', STR_PAD_LEFT);
        for ($attempt = 1; ; $attempt++) {
            try {
                $model->assignDraftNumber($id, $attempt === 1 ? $base : $base . '-' . $attempt);
                return;
            } catch (PDOException $error) {
                if (($error->errorInfo[1] ?? null) !== 1062 || $attempt >= 5) {
                    throw $error;
                }
            }
        }
    }

    public static function validDate(string $date): bool
    {
        return preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/', $date, $parts) === 1
            && (int) $parts[1] >= 1000 && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }

    private function checkLocalScope(bool $local, string $number, string $order): void
    {
        if ($local && (!str_starts_with($number, 'DEVKHO-') || !str_starts_with($order, 'DEVKHO-'))) {
            throw new DomainException('Thử trên localhost chỉ áp dụng cho phiếu và đơn tham chiếu có mã DEVKHO-.');
        }
    }

    private function quantityMilli(array $line): int
    {
        $quantity = (string) $line['so_luong_co_so'];
        if (!preg_match('/\A([0-9]{1,12})(?:\.([0-9]{1,3})0*|\.0+)?\z/', $quantity, $parts)) {
            throw new DomainException('Số lượng quy đổi vượt giới hạn hoặc có hơn ba chữ số thập phân.');
        }
        $milli = (int) $parts[1] * 1000 + (int) str_pad($parts[2] ?? '', 3, '0');
        if ($milli <= 0) {
            throw new DomainException('Tổng thực nhận phải lớn hơn 0 cho ' . $line['ma_hang'] . '.');
        }
        return $milli;
    }

    public function confirm(int $receiptId, int $accountId, bool $local = false): void
    {
        $model = new StockReceipt($this->db);
        $this->db->beginTransaction();
        try {
            $distributorId = $model->distributor($accountId, true);
            $receipt = $distributorId ? $model->header($receiptId, $distributorId, true) : null;
            if (!$receipt || $receipt['trang_thai'] !== 'NHAP') {
                throw new DomainException('Không tìm thấy phiếu nháp hợp lệ để xác nhận.');
            }
            $this->checkLocalScope($local, $receipt['so_phieu_nhap'], $receipt['so_don_nhap'] ?? '');
            if ($receipt['kho_trang_thai'] !== 'HOAT_DONG' || $receipt['don_trang_thai'] !== 'DA_GHI_NHAN'
                || (int) $receipt['don_npp'] !== $distributorId) {
                throw new DomainException('Kiểm tra lại Kho tổng và đơn nhập hàng tham chiếu đã ghi nhận của nhà phân phối.');
            }
            $lines = $model->lines($receiptId, true);
            if (!$lines) {
                throw new DomainException('Phiếu phải có ít nhất một dòng hàng.');
            }
            $amounts = [];
            foreach ($lines as $line) {
                if ($line['so_luong_thuc_nhap'] < 0 || $line['so_luong_khuyen_mai'] < 0 || $line['he_so_quy_doi'] <= 0) {
                    throw new DomainException('Số lượng và hệ số quy đổi không hợp lệ cho ' . $line['ma_hang'] . '.');
                }
                if ($line['chi_tiet_don_nhap_hang_id'] !== null
                    && ((int) $line['dong_don_id'] !== (int) $receipt['don_nhap_hang_id']
                    || (int) $line['dong_hang_id'] !== (int) $line['hang_hoa_id'])) {
                    throw new DomainException('Dòng hàng không khớp chứng từ tham chiếu: ' . $line['ma_hang'] . '.');
                }
                $milli = $this->quantityMilli($line);
                $productId = (int) $line['hang_hoa_id'];
                $amounts[$productId] = ($amounts[$productId] ?? 0) + $milli;
                if ($milli <= 0 || $amounts[$productId] > self::MAX_STOCK_MILLI) {
                    throw new DomainException('Tổng số lượng thực nhận không hợp lệ cho ' . $line['ma_hang'] . '.');
                }
            }
            foreach ($amounts as $productId => $milli) {
                $quantity = intdiv($milli, 1000) . '.' . str_pad((string) ($milli % 1000), 3, '0', STR_PAD_LEFT);
                $model->increaseStock((int) $receipt['kho_nhan_id'], $productId, $quantity);
            }
            if (!$model->markConfirmed($receiptId, $accountId)) {
                throw new DomainException('Phiếu đã đổi trạng thái. Hãy tải lại danh sách.');
            }
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }
}
