# WebSocket realtime

Live chat trong project hiện chạy bằng AJAX polling mỗi 2.5 giây để hoạt động ngay trên XAMPP.

Khi cần WebSocket thật:

1. Cài Ratchet hoặc Workerman bằng Composer.
2. Tạo server lắng nghe port riêng, ví dụ `ws://localhost:8080`.
3. Khi người dùng gửi chat, broadcast message tới tất cả client đang kết nối.
4. Vẫn lưu message vào bảng `chat_messages` để có lịch sử.

Gợi ý production: dùng Laravel Reverb, Pusher hoặc Socket.IO nếu migrate sang Laravel/Node.
