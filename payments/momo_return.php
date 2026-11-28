<?php
http_response_code(503);
header('Content-Type: text/plain; charset=utf-8');
echo 'MoMo is not configured for this shop. No order was marked as paid.';
?>
