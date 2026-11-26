<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Nhúng thư viện tự động của Composer (điều chỉnh lại đường dẫn nếu file mail.php nằm sâu trong thư mục)
require __DIR__ . '/../vendor/autoload.php'; 

function send_order_confirmation($to, $customer_name, $order_id, $total)
{
    if (!$to) {
        return false;
    }

    $mail = new PHPMailer(true);

    try {
        // --- CẤU HÌNH SERVER SMTP ---
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'mail'; 
        $mail->Password   = 'mat khau';       
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->CharSet    = 'UTF-8';

        // --- NGƯỜI GỬI & NGƯỜI NHẬN ---
        $mail->setFrom('tranvankhoivtkg@gmail.com', 'Camera Shop');
        $mail->addAddress($to, $customer_name);

        // --- NỘI DUNG EMAIL ---
        $mail->isHTML(true);
        $mail->Subject = "Sự kiện: Xác nhận đơn hàng #{$order_id} - Camera Shop";
        
        $mail->Body    = "
            <div style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
                <h2 style='color: #4CAF50;'>Xin chào {$customer_name},</h2>
                <p>Cảm ơn bạn đã tin tưởng lựa chọn sản phẩm tại <strong>Camera Shop</strong>.</p>
                <p>Chúng tôi đã tiếp nhận đơn hàng thành công với thông tin chi tiết như sau:</p>
                <table style='border-collapse: collapse; width: 100%; max-width: 500px;'>
                    <tr style='background-color: #f2f2f2;'>
                        <th style='border: 1px solid #dddddd; text-align: left; padding: 8px;'>Mã đơn hàng</th>
                        <td style='border: 1px solid #dddddd; padding: 8px;'><strong>#{$order_id}</strong></td>
                    </tr>
                    <tr>
                        <th style='border: 1px solid #dddddd; text-align: left; padding: 8px;'>Tổng tiền</th>
                        <td style='border: 1px solid #dddddd; padding: 8px; color: #ff0000; font-weight: bold;'>" . money($total) . "</td>
                    </tr>
                </table>
                <p>Nhân viên kỹ thuật/tư vấn sẽ chủ động liên hệ với bạn qua Số điện thoại trong thời gian sớm nhất để xác nhận lịch giao hàng hoặc lắp đặt.</p>
                <hr style='border: 0; border-top: 1px solid #eee; margin: 20px 0;'>
                <p style='font-size: 12px; color: #777;'>Đây là email tự động từ hệ thống website Camera Shop, vui lòng không phản hồi lại email này.</p>
            </div>
        ";

        $mail->send();
        return true;
    } catch (Exception $e) {
      
        return false;
    }
}
?>