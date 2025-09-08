<?php
header("Content-Type: application/json");

$input = json_decode(file_get_contents("php://input"), true);
$recipient = $input['recipient'] ?? '';
$message = $input['message'] ?? '';

if (!$recipient || !$message) {
    echo json_encode(["error" => "Thiếu thông tin người nhận hoặc nội dung."]);
    exit;
}

echo json_encode([
    "recipient" => $recipient,
    "message" => $message,
    "reply" => "Bạn muốn gửi tin nhắn cho {$recipient} với nội dung: \"{$message}\". Hãy chọn người này từ danh bạ để hoàn tất."
]);
