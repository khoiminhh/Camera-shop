# Laravel MVC migration plan

Project hiện là PHP thuần chạy tốt trên XAMPP. Để lên Laravel MVC chuẩn chuyên nghiệp, nên migrate theo các bước:

1. Tạo project Laravel mới.
2. Chuyển database thành migrations: `users`, `products`, `product_images`, `orders`, `order_details`, `payments`, `wishlists`, `chat_messages`.
3. Tạo Eloquent models: `User`, `Product`, `ProductImage`, `Order`, `OrderDetail`, `Payment`, `Wishlist`, `ChatMessage`.
4. Tách controller: `HomeController`, `CartController`, `CheckoutController`, `Admin\ProductController`, `Admin\OrderController`, `Api\ProductController`.
5. Dùng Blade layout cho giao diện khách hàng và admin.
6. Dùng Laravel validation, storage upload, mail notification, queue.
7. Dùng Laravel Sanctum cho API mobile app.
8. Dùng Laravel Reverb/WebSocket cho chat realtime.


