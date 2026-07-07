<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once '../config/database.php';

// 1. Lấy ID đơn hàng từ URL
$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

if ($order_id <= 0) {
    die("Không tìm thấy mã đơn hàng hợp lệ!");
}

// 2. LẤY THÔNG TIN ĐƠN HÀNG & KHÁCH HÀNG
$stmt = $conn->prepare("SELECT o.*, u.username, u.email 
                        FROM orders o 
                        LEFT JOIN users u ON o.user_id = u.id 
                        WHERE o.id = ?");
$stmt->execute([$order_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    die("Đơn hàng không tồn tại trên hệ thống!");
}

// 3. LẤY DANH SÁCH CHI TIẾT SẢN PHẨM TRONG ĐƠN HÀNG
$stmt_details = $conn->prepare("SELECT oi.*, p.name AS product_name 
                                FROM order_items oi
                                LEFT JOIN products p ON oi.product_id = p.id 
                                WHERE oi.order_id = ?");
$stmt_details->execute([$order_id]);
$items = $stmt_details->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Hóa đơn bán hàng #<?= $order['id'] ?></title>
    <style>
        body { font-family: 'Times New Roman', Times, serif; background: #f0f2f5; margin: 0; padding: 20px; color: #000; }
        
        /* Khung bao viền đôi toàn bộ hóa đơn giống mẫu nhưng thanh thoát hơn cho shop */
        .invoice-container { 
            max-width: 850px; 
            margin: auto; 
            background: white; 
            padding: 30px; 
            border: 4px double #1a1a1a; 
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
            position: relative;
        }

        /* Top Header: Logo, Tiêu đề Shop */
        .invoice-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px; }
        .logo-box { width: 20%; text-align: left; }
        
        .title-box { width: 55%; text-align: center; }
        .title-box h1 { margin: 0; font-size: 26px; font-weight: bold; color: #1a1a1a; letter-spacing: 1px; }
        .title-box h2 { margin: 5px 0; font-size: 14px; font-style: italic; font-weight: normal; color: #555; }
        .title-box p { margin: 5px 0; font-size: 14px; }

        .serial-box { width: 25%; text-align: right; font-size: 14px; }
        .serial-box p { margin: 3px 0; }

        .divider { border-top: 1px solid #000; margin: 10px 0; }

        /* Khối thông tin cửa hàng & người mua */
        .info-section { font-size: 14px; line-height: 1.6; margin-bottom: 12px; }
        .info-title { font-weight: bold; text-transform: uppercase; display: inline-block; }
        .info-row { display: flex; margin: 3px 0; }
        .info-label { width: 180px; font-style: italic; color: #333; }
        .dots { flex: 1; border-bottom: 1px dashed #999; position: relative; top: -4px; margin-left: 5px; padding-left: 5px; color: #000; font-weight: bold; }

        /* Bảng danh sách mô hình xe */
        .invoice-table { width: 100%; border-collapse: collapse; margin-top: 15px; font-size: 14px; }
        .invoice-table th, .invoice-table td { border: 1px solid #000; padding: 8px; text-align: left; }
        .invoice-table th { text-align: center; background: #f9f9f9; font-weight: bold; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }

        .total-row td { padding: 6px 8px; }
        
        /* Khung ký tên & Chữ ký điện tử của Shop */
        .signature-container { display: flex; justify-content: space-between; margin-top: 25px; font-size: 14px; text-align: center; }
        .signature-block { width: 45%; position: relative; }
        .signature-space { height: 50px; }
        
        /* Chữ ký số của Shop nhìn rất công nghệ */
        .digital-signature {
            border: 2px solid #2ecc71;
            padding: 8px;
            margin-top: 5px;
            display: inline-block;
            text-align: left;
            color: #27ae60;
            font-family: Arial, sans-serif;
            font-size: 12px;
            border-radius: 4px;
            background: rgba(46, 204, 113, 0.03);
        }
        .digital-signature .check-icon {
            font-size: 16px;
            color: #2ecc71;
            font-weight: bold;
            margin-right: 5px;
        }
        .digital-signature strong { text-transform: uppercase; font-size: 12px; display: block; margin-bottom: 2px; }

        /* Điều khoản lưu ý chân trang dành riêng cho hàng mô hình */
        .policy-box { 
            margin-top: 20px; 
            border: 1px dashed #555; 
            padding: 10px; 
            font-size: 12px; 
            line-height: 1.5; 
            background: #fafafa;
            border-radius: 4px;
        }
        .policy-box strong { color: #c0392b; }

        .footer-meta { display: flex; justify-content: space-between; align-items: center; margin-top: 15px; padding-top: 10px; border-top: 1px solid #000; font-size: 12px; }
        .qr-code { width: 70px; height: 70px; border: 1px solid #ccc; padding: 2px; }

        /* Các nút điều hướng điều khiển */
        .actions-bar { max-width: 850px; margin: 15px auto; display: flex; justify-content: space-between; }
        .btn { padding: 10px 20px; border-radius: 4px; text-decoration: none; font-weight: bold; cursor: pointer; border: none; font-size: 14px; }
        .btn-back { background: #555; color: white; }
        .btn-print { background: #27ae60; color: white; }

        @media print {
            body { background: white; padding: 0; }
            .invoice-container { box-shadow: none; max-width: 100%; border: 4px double #000; }
            .actions-bar { display: none; }
        }
    </style>
</head>
<body>

    <div class="actions-bar">
        <a href="order_detail.php?id=<?= $order['id'] ?>" class="btn btn-back">⬅ Quay lại trang quản lý</a>
        <button onclick="window.print();" class="btn btn-print">🖨️ In hóa đơn bán hàng</button>
    </div>

    <div class="invoice-container">
        
        <div class="invoice-header">
            <div class="logo-box">
                <svg width="65" height="65" viewBox="0 0 100 100" style="background:#1a1a1a; padding:5px; border-radius: 4px;">
                    <path d="M15 70 L30 40 L70 40 L85 70 Z" fill="none" stroke="white" stroke-width="5"/>
                    <circle cx="32" cy="70" r="10" fill="#ffcc00"/>
                    <circle cx="68" cy="70" r="10" fill="#ffcc00"/>
                    <path d="M40 40 L45 25 L65 25 L60 40 Z" fill="white"/>
                </svg>
            </div>
            
            <div class="title-box">
                <h1>HÓA ĐƠN BÁN HÀNG</h1>
                <h2>(SALES INVOICE)</h2>
                <p>Ngày lập: <?= date('d', strtotime($order['created_at'])) ?> tháng <?= date('m', strtotime($order['created_at'])) ?> năm <?= date('Y', strtotime($order['created_at'])) ?></p>
            </div>
            
            <div class="serial-box">
                <p><strong>Mã đơn hàng</strong>: #<?= $order['id'] ?></p>
                <p><strong>Thu ngân</strong>: Admin_Store</p>
            </div>
        </div>

        <div class="divider" style="border-top: 2px solid #000;"></div>

        <div class="info-section">
            <div class="info-row">
                <div style="width: 100%;">Đơn vị bán <i>(Shop)</i>: <span class="info-title">CARS STORE - THẾ GIỚI MÔ HÌNH XE TĨNH CAO CẤP</span></div>
            </div>
            <div class="info-row">
                <div style="width: 100%;">Địa chỉ <i>(Address)</i>: 123 Đường Đại Lộ, Phường Bến Nghé, Quận 1, TP. Hồ Chí Minh</div>
            </div>
            <div class="info-row">
                <div style="width: 50%;">Hotline hỗ trợ: 0906.799.838</div>
                <div style="width: 50%;">Website: www.carsstore.com</div>
            </div>
        </div>

        <div class="divider"></div>

        <div class="info-section">
            <div class="info-row">
                <div class="info-label">Khách hàng <i>(Customer)</i>:</div>
                <div class="dots"><?= htmlspecialchars($order['fullname'] ?? 'Khách vãng lai') ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Số điện thoại <i>(Phone)</i>:</div>
                <div class="dots"><?= htmlspecialchars($order['phone'] ?? 'Chưa cập nhật') ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Địa chỉ nhận hàng <i>(Address)</i>:</div>
                <div class="dots"><?= htmlspecialchars($order['address'] ?? 'Nhận tại cửa hàng') ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Phương thức thanh toán:</div>
                <div class="dots">Chuyển khoản hệ thống thành công (Đã xác minh)</div>
            </div>
        </div>

        <table class="invoice-table">
            <thead>
                <tr>
                    <th style="width: 5%;">STT</th>
                    <th style="width: 50%;">Tên Mô Hình Sản Phẩm / Tỷ lệ</th>
                    <th style="width: 10%;">ĐVT</th>
                    <th style="width: 10%;">SL</th>
                    <th style="width: 12%;">Đơn giá (đ)</th>
                    <th style="width: 13%;">Thành tiền (đ)</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $subtotal = 0; 
                $stt = 1;
                
                if (count($items) > 0):
                    foreach($items as $item):
                        $item_price = (float)$item['price'];
                        $item_qty = (int)$item['quantity'];
                        $amount = $item_price * $item_qty;
                        $subtotal += $amount;
                ?>
                    <tr>
                        <td class="text-center"><?= $stt++ ?></td>
                        <td><strong><?= htmlspecialchars($item['product_name'] ?? 'Mô hình xe cao cấp') ?></strong></td>
                        <td class="text-center">Chiếc</td>
                        <td class="text-center"><?= $item_qty ?></td>
                        <td class="text-right"><?= number_format($item_price, 0, ',', '.') ?></td>
                        <td class="text-right"><?= number_format($amount, 0, ',', '.') ?></td>
                    </tr>
                <?php 
                    endforeach;
                else:
                    $subtotal = (float)$order['total_price'];
                ?>
                    <tr>
                        <td class="text-center">1</td>
                        <td>Đơn hàng mua mô hình xe lắp ráp (Trọn bộ)</td>
                        <td class="text-center">Bộ</td>
                        <td class="text-center">1</td>
                        <td class="text-right"><?= number_format($subtotal, 0, ',', '.') ?></td>
                        <td class="text-right"><?= number_format($subtotal, 0, ',', '.') ?></td>
                    </tr>
                <?php 
                endif; 

                // Tạo các dòng kẻ trống phụ cho form nhìn đầy đặn đúng chuẩn mẫu ảnh
                $empty_rows = 4 - count($items);
                for($i = 0; $i < $empty_rows; $i++) {
                    echo '<tr>
                        <td style="height:24px;"></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                    </tr>';
                }
                ?>

                <tr class="total-row">
                    <td colspan="5" class="text-right"><strong>Tổng tiền hàng <i>(Subtotal):</i></strong></td>
                    <td class="text-right"><?= number_format($subtotal, 0, ',', '.') ?> đ</td>
                </tr>
                <tr class="total-row">
                    <td colspan="5" class="text-right"><strong>Phí vận chuyển / Đóng gói gói hàng:</strong></td>
                    <td class="text-right">Miễn phí</td>
                </tr>
                <tr class="total-row" style="background: #fdfdfd;">
                    <td colspan="5" class="text-right" style="font-size: 15px;"><strong>TỔNG TIỀN THANH TOÁN <i>(Total Paid):</i></strong></td>
                    <td class="text-right" style="font-size:16px; color:#c31919;"><strong><?= number_format($subtotal, 0, ',', '.') ?> đ</strong></td>
                </tr>
            </tbody>
        </table>

        <div class="policy-box">
            <strong>* Lưu ý dành cho khách hàng mua mô hình tĩnh:</strong><br>
            - Vui lòng quay video mở hộp (unboxing) để được hỗ trợ tốt nhất khi có sự cố gãy gương, xước sơn do vận chuyển.<br>
            - Sản phẩm mô hình trưng bày không phù hợp cho trẻ em dưới 6 tuổi co kéo mạnh.
        </div>

        <div class="signature-container">
            <div class="signature-block">
                <p><strong>Người mua hàng</strong></p>
                <p style="font-size: 12px; color: #666; margin-top: -10px;">(Ký và ghi rõ họ tên)</p>
                <div class="signature-space"></div>
            </div>
            
            <div class="signature-block">
                <p><strong>Đại diện cửa hàng</strong></p>
                <div class="signature-space"></div>
                
                <div class="digital-signature">
                    <strong><span class="check-icon">✓</span> PAYMENT VERIFIED</strong>
                    Hệ thống: CARS STORE MANAGEMENT<br>
                    Trạng thái: Đã duyệt đơn hàng thành công
                </div>
            </div>
        </div>

        <div class="footer-meta">
            <div style="text-align: left; line-height: 1.5; color: #555;">
                Cảm ơn quý khách đã tin tưởng lựa chọn sản phẩm tại Cars Store!<br>
                Mã tra cứu vận đơn nội bộ: <span style="font-family: monospace; font-weight: bold; color: #111;">CS-<?= time() ?>-<?= $order['id'] ?></span>
            </div>
            <div>
                <svg class="qr-code" viewBox="0 0 100 100">
                    <rect x="10" y="10" width="25" height="25" fill="black"/>
                    <rect x="15" y="15" width="15" height="15" fill="white"/>
                    <rect x="65" y="10" width="25" height="25" fill="black"/>
                    <rect x="70" y="15" width="15" height="15" fill="white"/>
                    <rect x="10" y="65" width="25" height="25" fill="black"/>
                    <rect x="15" y="70" width="15" height="15" fill="white"/>
                    <rect x="40" y="40" width="20" height="20" fill="black"/>
                    <rect x="75" y="75" width="15" height="15" fill="black"/>
                </svg>
            </div>
        </div>

    </div>
</body>
</html>