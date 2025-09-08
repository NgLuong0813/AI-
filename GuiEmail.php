<?php
header("Content-Type: application/json");

$input = json_decode(file_get_contents("php://input"), true);

$email = $input['email'] ?? '';
$subject = $input['subject'] ?? '';
$body = $input['body'] ?? '';
$message = $input['message'] ?? '';

if ($email && $subject && $body) {
  echo json_encode([
    "email" => $email,
    "subject" => $subject,
    "body" => $body,
    "reply" => "Bạn muốn gửi email đến {$email} với tiêu đề \"{$subject}\" và nội dung: \"{$body}\""
  ]);
  exit;
}

// Trường hợp cũ
if ($message) {
  $pattern = '/gửi email (?:cho|tới|đến)?\s*([^\s]+) với tiêu đề (.*?) và nội dung (.+)/i';
  if (preg_match($pattern, $message, $matches)) {
    $email = trim($matches[1]);
    $subject = trim($matches[2]);
    $body = trim($matches[3]);

    echo json_encode([
      "email" => $email,
      "subject" => $subject,
      "body" => $body,
      "reply" => "Bạn muốn gửi email đến {$email} với tiêu đề \"{$subject}\" và nội dung: \"{$body}\""
    ]);
    exit;
  }
}

echo json_encode(["error" => "Không đủ thông tin để gửi email."]);
exit;
