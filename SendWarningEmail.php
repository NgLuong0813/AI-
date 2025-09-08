<?php
header('Content-Type: application/json');

// Hàm ghi log lỗi
function logError($error) {
    $logFile = 'email_errors.log';
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($logFile, "[$timestamp] $error\n", FILE_APPEND);
}

$inputData = json_decode(file_get_contents('php://input'), true);
$message = $inputData['message'] ?? '';
$dangerLevel = $inputData['dangerLevel'] ?? 0;
$keywords = $inputData['keywords'] ?? [];

if (!$message || $dangerLevel < 5) {
    $error = 'Dữ liệu không hợp lệ hoặc mức độ nguy hiểm không đủ.';
    logError($error);
    echo json_encode(['error' => $error]);
    exit;
}

try {
    // URL của Google Apps Script Web App
    $webAppUrl = 'https://script.google.com/macros/s/AKfycbxYVexGrM1XCgQv4ULWeNEGbGRD3tIWa0OVOhck4dQTy8S9uxCEoUeS1dg2qveL4bpn5g/exec'; // Thay bằng URL từ bước 1

    // Dữ liệu gửi qua POST
    $data = [
        'message' => $message,
        'dangerLevel' => $dangerLevel,
        'keywords' => $keywords
    ];

    // Gửi yêu cầu tới Google Apps Script
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $webAppUrl);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    // Kiểm tra phản hồi
    $responseData = json_decode($response, true);
    if ($httpCode >= 200 && $httpCode < 300 && isset($responseData['success'])) {
        echo json_encode(['success' => $responseData['success']]);
    } else {
        $error = 'Không thể gửi email qua Google Apps Script. Mã lỗi: ' . $httpCode . ', Phản hồi: ' . ($responseData['error'] ?? $response);
        logError($error);
        echo json_encode(['error' => $error]);
    }
} catch (Exception $e) {
    $error = "Không thể gửi email: {$e->getMessage()}";
    logError($error);
    echo json_encode(['error' => $error]);
}
?>