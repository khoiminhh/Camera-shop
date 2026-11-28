<?php
// Generic success URLs cannot authenticate a payment. VNPay uses its signed return/IPN routes.
http_response_code(410);
header('Content-Type: text/plain; charset=utf-8');
echo 'Payment confirmation is unavailable for this provider.';
?>
