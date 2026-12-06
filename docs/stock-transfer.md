# Chuyển kho — Quang

Kho gửi mặc định là Kho Tổng. Thủ kho có thể chọn kho gửi đang hoạt động của cùng nhà phân phối. Kho nhận là kho NVBH có phân công khu vực còn hiệu lực vào ngày chuyển và phải khác kho gửi. Phiếu và chi tiết được lưu ở trạng thái `NHAP`.

Trong mục **Chuyển kho**, dùng **Lập phiếu** để lưu nháp hoặc **Tìm kiếm** để lọc theo mã phiếu, trạng thái và ngày chuyển. **Sửa phiếu** cho phép cập nhật ngày, ghi chú và hàng trên phiếu nháp. **Xác nhận** yêu cầu đối chiếu phiếu trước khi cập nhật tồn hai kho và khóa sửa. **Báo cáo** tổng hợp hàng trên phiếu đã xác nhận theo ngày chuyển, có bộ lọc kho gửi/kho nhận và hỗ trợ tải CSV hoặc in để lưu PDF.

## Chạy trên máy

1. Bật Apache/MySQL trong XAMPP. Tạo `config/database.php` từ `config/database.example.php` nếu chưa có.
2. Dùng database đã thống nhất của nhóm. Nếu cài mới, import `database/schema_v1_1.sql`, rồi `database/seed.sql`. Không có file `database/schema.sql` như README cũ đề cập.
3. Trên máy hiện tại Apache chạy cổng **88**: mở `http://localhost:88/CK_PTUD/PTUD_N5_QuanLyBanHang/public/index.php?page=stock-transfer`. Máy khác đổi cổng/đường dẫn theo cấu hình XAMPP.

### Đăng nhập chung và khởi tạo máy mới

### Đăng nhập chung và khởi tạo máy mới

Đã bỏ bộ chọn tài khoản local. File `config/stock-transfer.local.php` không còn được đọc. Dùng trang `index.php?page=login` với mật khẩu thật lưu dưới dạng hash trong DB. Phiên dùng khóa `tai_khoan_id` chung; người lập phiếu được lấy từ phiên này.

Sau khi pull/merge, bật MySQL và chạy trong thư mục dự án (đổi đường dẫn PHP theo máy):

```powershell
& E:\xampp\php\php.exe scripts/setup-stock-transfer.php test-warehouse
```

Nếu thiếu `config/database.php`, script tạo từ cấu hình example của XAMPP. MySQL có mật khẩu/cổng riêng thì chỉnh file local đó trước khi chạy. Database mới được tạo theo schema v1.1; database đã có được giữ nguyên, cần tương thích schema v1.1.

Tài khoản đã tồn tại: giữ mật khẩu và NPP, kiểm tra quyền thủ kho, bổ sung kho/danh mục/tồn đầu kỳ còn thiếu theo đúng NPP tài khoản. Tài khoản mới: nhập mật khẩu khi terminal yêu cầu. Nếu có nhiều NPP và tạo tài khoản mới, truyền mã NPP ở tham số thứ hai. Không ghi mật khẩu vào Git hoặc URL. Script không tự đăng nhập hay bỏ kiểm tra quyền.

Ví dụ: `php scripts/setup-stock-transfer.php test-warehouse NPP001`. Tồn đầu kỳ 100 chỉ thêm vào dòng chưa tồn tại, phục vụ đồ án; không thay thế chứng từ nhập hàng thực tế. Giá chuyển kho vẫn nhập trên từng dòng.

### Danh sách và trạng thái

Đầu tab Chuyển kho hiển thị tối đa 200 phiếu mới nhất trong NPP của tài khoản; có bộ lọc Tất cả/Nháp/Đã duyệt/Đã hủy và liên kết xem chi tiết. “Đã duyệt” hiển thị giá trị DB `DA_XAC_NHAN`; chưa có thao tác duyệt trong lần thay đổi này. Lưu nháp ghi header và detail trong transaction, redirect đến chi tiết, và phiếu xuất hiện lại trong danh sách sau khi tải trang.

Các route `login` và `stock-transfer`, cùng liên kết đăng nhập ở sidebar, cần được người tích hợp review. Nếu dự án chung đã có AuthController khác, tích hợp session `tai_khoan_id` với hệ thống đó thay vì tạo cơ chế đăng nhập song song.

## Quyết định nghiệp vụ tạm thời

- **Đơn giá:** theo trao đổi với Quang, tạm nhập đơn giá ghi nhận trực tiếp trên từng dòng; bắt buộc có giá, không âm, tối đa 2 chữ số thập phân. Không tự lấy `gia_si`, `gia_le` hoặc giá nhập. Giá và thành tiền được lưu snapshot vào các cột đã có. Cần chốt lại nguồn giá khi hoàn thiện báo cáo và cập nhật đặc tả/sequence tương ứng.
- **Đơn vị:** dùng `don_vi_nho_id` của hàng hóa, hệ số quy đổi ghi `1`. Số lượng là số nguyên dương theo đặc tả. Chưa hỗ trợ chọn đơn vị lớn/thùng; không tự quy đổi theo giá bán.
- **Tồn:** lúc lưu nháp, hệ thống đối chiếu `ton_kho.so_luong_ton`. Khi xác nhận, tồn khả dụng bằng tồn hiện tại trừ `so_luong_giu_cho`. Việc cập nhật tồn hai kho và trạng thái phiếu thực hiện trong cùng một transaction. Nếu thiếu tồn ở một dòng, toàn bộ giao dịch được rollback và phiếu vẫn ở trạng thái Nháp.
- **Ngày:** ngày lịch hợp lệ, năm 1000–9999; chưa cấm ngày quá khứ/tương lai vì đặc tả chưa quy định.
- **Giới hạn biểu mẫu:** tối đa 100 mặt hàng và ghi chú tối đa 4.000 byte UTF-8. Form giới hạn 1.000 ký tự ghi chú để phù hợp giới hạn byte.

## File và điểm tích hợp

- `StockTransferController`: xử lý các tab, lọc tìm kiếm/báo cáo, xuất CSV và kiểm tra CSRF khi lưu hoặc xác nhận.
- `StockTransferService`: kiểm tra nghiệp vụ, tính tiền bằng số nguyên xu và điều phối transaction khi lập, sửa hoặc xác nhận.
- `StockTransfer`: truy vấn theo NPP, lưu phiếu và chi tiết, ghi nhật ký sửa và cập nhật `ton_kho` khi xác nhận.
- View dùng lại `app/Views/warehouse/stock-transfer.php`; CSS/JS riêng có prefix `st-`. Không sao chép layout hay sửa Core/schema.
- `routes/web.php`: chỉ đổi entry `stock-transfer` từ View sang `StockTransferController::index`. Đây là thay đổi route dùng chung cần người tích hợp review trong PR; không tạo route trùng.

Mã phiếu được tạo ở server, dài 29 ký tự, có ràng buộc UNIQUE trong schema. Form có token riêng lưu trong session: gửi lại cùng biểu mẫu đã lưu sẽ trả về cùng phiếu; GET sau lưu không tạo phiếu mới. Session khóa mặc định của PHP tuần tự hóa các POST cùng phiên. CSRF không thay thế kiểm tra quyền; cả hai được kiểm tra ở server.

## Kiểm thử

Chạy tay qua trang Chuyển kho với phiên Thủ kho. Kiểm tra lưu và sửa Nháp giữ nguyên tồn, xác nhận cập nhật hai kho, xác nhận lại giữ tồn, thiếu tồn hoàn tác giao dịch, và báo cáo chỉ tính phiếu đã xác nhận. Bộ test tự động cũ cần cấu hình MariaDB kiểm thử độc lập trước khi sử dụng.
