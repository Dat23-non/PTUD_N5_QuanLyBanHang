# Theo dõi test tay Thủ kho

Đặc tả lấy từ **Thủ kho Quang.pdf**, mục 1.1.1–1.1.6. Mã ca và đầu vào tham chiếu phần Thủ kho trong **BaoCaoGiuaKy_Nhom5.docx**. Khi kết quả mong đợi của hai nguồn khác nhau, ghi cả hai trong bằng chứng rồi chốt với nhóm trước khi đổi nghiệp vụ.

## Chuẩn bị

- [x] Nạp dữ liệu dành cho checklist vào `ptud_quan_ly_ban_hang` trên XAMPP `127.0.0.1:3306`. Các chứng từ mới có tiền tố `DEVKHO-`. Giao diện Nhập kho có thể ẩn tiền tố này.
- [ ] Ghi ngày kiểm thử, commit hoặc trạng thái checkout và phiên Thủ kho đang sử dụng.
- [ ] Mở [Nhập kho](http://localhost:88/CK_PTUD/PTUD_N5_QuanLyBanHang/public/index.php?page=stock-receipt&view=create) và [Chuyển kho](http://localhost:88/CK_PTUD/PTUD_N5_QuanLyBanHang/public/index.php?page=stock-transfer&view=create). Trên checkout chưa tích hợp đăng nhập chung, Chuyển kho dùng nút **Dùng tài khoản** để chọn Thủ kho đã có trong CSDL.
- [ ] Mở [phpMyAdmin](http://localhost:88/phpmyadmin/) và chọn `ptud_quan_ly_ban_hang`. Dùng mặt hàng, đơn và phiếu ghi trong bảng. Tồn đầu của hai mặt hàng dành cho checklist là `DEVKHO-MH004 = 30` và `DEVKHO-MH001 = 20` tại Kho Tổng `ST_TONG`. Kho nhận `ST_NVBH` có `DEVKHO-MH001 = 0`.

Sau mỗi ca, thay **Chưa chạy** bằng **Đạt**, **Trượt** hoặc **Bị chặn**, kèm kết quả thực tế và tên ảnh hoặc kết quả SQL. Những ca đã có dữ liệu sẵn vẫn cần thao tác và ghi bằng chứng.

## Nhập kho — 20 ca

| Mã | Thao tác trên dữ liệu dự án | Kết quả mong đợi | Trạng thái và bằng chứng |
|---|---|---|---|
| NK-LAP-01 | Đơn `DN-LAP01`, nhập số phiếu `PN001`, ngày 15/01/2026, `DEVKHO-MH004` mua 10, KM 0 | Lưu Nháp, tồn vẫn 30 | Đạt · PN001 Nháp, tồn 30 → 30 |
| NK-LAP-02 | Dùng `DN-LAP01`, số phiếu mới `PN-LAP02`, thử mua −5 | Chặn lưu, phiếu chưa được tạo | Đạt · HTTP 422, chưa tạo phiếu |
| NK-LAP-03 | Sau ca 01, lập lại số `PN001` | Báo trùng mã, chỉ có một phiếu | Đạt · HTTP 422, chỉ có một PN001 |
| NK-LAP-04 | Nhập thử phiếu `PN-LAP04`, rồi Thoát và đồng ý bỏ | Không có phiếu mới, tồn giữ nguyên | Đạt · Chrome hiện hộp thoại, không tạo phiếu |
| NK-TIM-01 | Tìm `PN001` vừa tạo | Mở đúng phiếu Nháp và đơn `DN-LAP01` | Đạt · tìm thấy PN001 |
| NK-TIM-02 | Lọc 01–31/01/2026 và Hoàn tất | Có `PN-BC01`, `PN-BC03`, bỏ phiếu Nháp | Đạt · có 2 phiếu Hoàn tất, bỏ phiếu Nháp |
| NK-TIM-03 | Tìm `PN999` | Thông báo không có kết quả | Đạt · hiện thông báo không có kết quả |
| NK-SUA-01 | Sửa `PN-SUA01` từ 10 lên 15 | Mở lại thấy 15, trạng thái Nháp, tồn giữ nguyên. Đối chiếu `thanh_tien = 150000` trong DB | Đạt · 15, thành tiền 150.000 đ, tồn giữ nguyên |
| NK-SUA-02 | Sửa `PN-SUA01` thành −5 | Chặn lưu, giữ giá trị lần lưu trước | Đạt · HTTP 422, vẫn giữ 15 |
| NK-SUA-03 | Tìm `PN-BC01` đã Hoàn tất và kiểm tra thao tác sửa | Phiếu chỉ xem được | Đạt · HTTP 422, giao diện không hiện form sửa |
| NK-SUA-04 | Đổi `PN-SUA04` từ 10 lên 15 rồi Thoát | Mở lại vẫn 10, tồn giữ nguyên | Đạt · Chrome hiện hộp thoại, số đã lưu vẫn 10 |
| NK-XN-01 | Xác nhận `PN-XN01` với 10 mua + 2 KM | Hoàn tất, tồn `DEVKHO-MH004` từ 30 lên 42 nếu chạy lần đầu | Đạt · PN-XN01 Hoàn tất, tồn 30 → 42 |
| NK-XN-02 | Mở `PN-XN02`, đối chiếu 12 trên phiếu với 11 thực tế, chọn Đóng | Theo PDF, thủ kho dừng xác nhận, phiếu vẫn Nháp và tồn giữ nguyên. Ghi rõ nếu báo cáo kỳ vọng hệ thống tự cảnh báo | Đạt theo PDF · Đóng khi lệch, phiếu vẫn Nháp. Chưa có cảnh báo tự động như báo cáo |
| NK-XN-03 | Mở lại `PN-XN01` sau khi xác nhận | Nút xác nhận không còn, tồn không tăng thêm | Đạt · HTTP 422, tồn không tăng lần hai |
| NK-XN-04 | Xác nhận trong kỳ đã đóng | Báo cáo yêu cầu chặn theo kỳ. Phiên bản hiện tại chưa có nghiệp vụ kỳ đóng | Bị chặn · thiếu nghiệp vụ kỳ đóng |
| NK-XN-05 | Lỗi ghi tồn khi xác nhận | Báo lỗi, hoàn tác cả giao dịch. Dùng bằng chứng tích hợp đã có cho ca gây lỗi | Chưa chạy lại · đã có bằng chứng tích hợp trên CSDL riêng |
| NK-BC-01 | Báo cáo 01/2026, chọn Vinamilk và `DEVKHO-MH004` | Chỉ tính 10 từ `PN-BC01`, bỏ 20 của `PN-BC02` Nháp | Đạt · tổng 10, bỏ 20 của phiếu Nháp |
| NK-BC-02 | Báo cáo 01–28/02/2026 với mặt hàng đã chuẩn bị | Không có dữ liệu | Đạt · giao diện báo không có dữ liệu |
| NK-BC-03 | Báo cáo 01/2026, chọn riêng Vinamilk rồi chọn TH | Vinamilk có 10 `DEVKHO-MH004`, TH có 7 `DEVKHO-MH001` | Đạt · lọc riêng Vinamilk và TH |
| NK-BC-04 | Giả lập lỗi lưu tệp xuất | Báo cáo yêu cầu thông báo lỗi và giữ báo cáo. Bản hiện tại có CSV và in để lưu PDF qua trình duyệt | Bị chặn · chưa tái hiện được lỗi xuất trong ứng dụng |

## Lập phiếu chuyển kho — 7 ca

Dùng Kho Tổng `ST_TONG` gửi đến Kho NVBH Nguyễn Văn An `ST_NVBH`, ngày **06/12/2026**. Ngày này thay cho 08/10/2026 vì phân công khu vực trong CSDL bắt đầu ngày 04/12/2026.

| Mã | Thao tác | Kết quả mong đợi | Trạng thái và bằng chứng |
|---|---|---|---|
| CK-LAP-01 | Lập Nháp `DEVKHO-MH001`, SL 10, đơn giá 10.000 đ | Có mã phiếu, trạng thái Nháp, tồn hai kho vẫn 20 và 0 | Đạt · PCK-20261206-8827CB75B7A062D5 ở Nháp, tồn hai kho 20 / 0 |
| CK-LAP-02 | Thử chọn kho nhận trùng kho gửi | UI loại kho gửi khỏi danh sách kho nhận | Đạt · server chặn hai kho trùng, HTTP 422 |
| CK-LAP-03 | Thử từng giá trị 0, −1, abc | Giao diện hoặc server chặn, không lưu phiếu | Đạt · 0, −1, abc đều bị server chặn |
| CK-LAP-04 | Nhập SL 21 của `DEVKHO-MH001` | Báo vượt tồn 20, không lưu phiếu | Đạt · 21 vượt tồn 20, HTTP 422 |
| CK-LAP-05 | Chọn kho hợp lệ và bỏ toàn bộ dòng hàng rồi lưu | Chặn lưu khi không có dòng hàng | Đạt · phiếu rỗng bị chặn, HTTP 422 |
| CK-LAP-06 | Điền form rồi chọn Thoát và đồng ý bỏ | Không tạo phiếu, không đổi tồn | Đạt · Chrome hiện hộp thoại, không tạo phiếu |
| CK-LAP-07 | Giả lập lỗi ghi chi tiết | Báo lỗi, không lưu đầu phiếu hay chi tiết. Dùng bằng chứng tích hợp đã có cho ca gây lỗi | Chưa chạy lại · đã có bằng chứng tích hợp trên CSDL riêng |

## Kết quả chạy lại ngày 06/12/2026

- 23/27 ca đạt khi đối chiếu theo PDF và hành vi đã thống nhất. NK-XN-02 vẫn có chênh lệch với báo cáo giữa kỳ về cảnh báo tự động.
- 4 ca chưa chạy lại hoặc bị chặn. Giữ nguyên CSDL ứng dụng khi kiểm tra lỗi giả lập.
- Sau lượt này, PN001 đã có ở trạng thái Nháp, PN-SUA01 có số lượng 15 và PN-XN01 đã Hoàn tất. Tồn DEVKHO-MH004 hiện là 42. Khi demo lại, dùng phiếu Nháp riêng và đối chiếu mức tăng +12 theo tồn đầu thực tế.
- Bằng chứng cục bộ trong storage/logs/thu-kho-retest-20261206 gồm retest.log, browser.log, discard-db.log và ui-smoke.log.

## Theo dõi trước khi push

- [ ] Chạy các ca tay khả thi và đính kèm bằng chứng các ca chặn, gồm cả giá trị tồn trước và sau.
- [ ] Chốt với nhóm các chênh lệch giữa PDF, báo cáo và phiên bản hiện tại. Tách riêng bốn màn Chuyển kho bổ sung nếu leader chỉ giao UC Lập phiếu theo PDF.
- [ ] Kiểm tra `git status --short --branch` và `git diff --cached --name-only`. Stage các file thuộc phạm vi PR. Giữ file cấu hình local, SQL dữ liệu riêng, log và backup bên ngoài commit.
- [ ] Rà diff với bản `origin/develop` mới nhất, nhất là menu và các file Chuyển kho đã có cập nhật ở nhánh tích hợp.
- [ ] Sau khi commit, push lên nhánh chức năng. Tạo PR với base `develop`, ghi UC, bằng chứng đã chạy và những ca còn thiếu để leader review.
