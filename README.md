\# BÀI THỰC HÀNH SỐ 6 – KẾT NỐI QUY TRÌNH VÀ KIỂM THỬ CÁC DỊCH VỤ



\## 1. Mục tiêu



Tích hợp các dịch vụ đã xây dựng ở những bài thực hành trước, kiểm thử quy trình đặt hàng, cập nhật tồn kho và lập báo cáo.



\## 2. Các dịch vụ sử dụng



| Dịch vụ | Cổng | Repository |

|---|---|---|

| Auth Service | 8000 | Mã nguồn Bài 2 |

| Product Service | 8001 | https://github.com/TThao205/bth3 |

| Order Service | 8002 | https://github.com/TThao205/bth4 |

| Report Service | 8003 | https://github.com/TThao205/bth5 |



\## 3. Quy trình đã kiểm thử



1\. Đăng nhập và lấy JWT Token.

2\. Lấy danh sách sản phẩm.

3\. Tạo đơn hàng.

4\. Thêm sản phẩm vào đơn hàng.

5\. Cập nhật số lượng tồn kho.

6\. Cập nhật trạng thái đơn hàng thành completed.

7\. Tạo báo cáo đơn hàng.

8\. Tạo báo cáo sản phẩm.



\## 4. Kết quả kiểm thử



\- Đơn hàng: 3

\- Sản phẩm: Laptop Lenovo

\- Số lượng đã bán: 1

\- Doanh thu: 25.000.000

\- Chi phí: 20.000.000

\- Lợi nhuận: 5.000.000

\- Tồn kho còn lại: 9



\## 5. Công cụ



\- Laravel

\- SQLite

\- JWT

\- Postman

\- Git và GitHub



\## 6. Kết luận



Bài thực hành sử dụng lại các dịch vụ độc lập đã xây dựng ở những bài trước và kết nối chúng thông qua RESTful API.

