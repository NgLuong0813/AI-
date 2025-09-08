<?php
session_start();

header('Content-Type: application/json');

// Hàm chuyển đổi chuỗi giờ tiếng Việt sang định dạng HH:MM 24h chuẩn
function parseVietnameseTime($text) {
    $text = mb_strtolower(trim($text));

    // Nếu đúng định dạng HH:MM
    if (preg_match('/^(\d{1,2}):(\d{2})$/', $text, $matches)) {
        $h = (int)$matches[1];
        $m = (int)$matches[2];
        if ($h >= 0 && $h < 24 && $m >= 0 && $m < 60) {
            return sprintf('%02d:%02d', $h, $m);
        }
    }

    // Nếu dạng tiếng Việt như “8 giờ tối” hoặc “7 giờ sáng”
    if (preg_match('/(\d{1,2})\s*giờ(?:\s*(sáng|trưa|chiều|tối))?/', $text, $matches)) {
        $hour = (int)$matches[1];
        $period = $matches[2] ?? '';

        switch ($period) {
            case 'sáng':
                // giữ nguyên
                break;
            case 'trưa':
                if ($hour == 12) break;
                $hour += 12;
                break;
            case 'chiều':
            case 'tối':
                if ($hour < 12) $hour += 12;
                break;
        }

        if ($hour >= 0 && $hour < 24) {
            return sprintf('%02d:00', $hour);
        }
    }

    return false;
}

$apiKey = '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';

$inputData = json_decode(file_get_contents('php://input'), true);

// Xử lý yêu cầu xóa lịch sử từ client
if (isset($inputData['clear_history']) && $inputData['clear_history'] === true) {
    $_SESSION['chat_history'] = [];
    $_SESSION['med_schedule'] = [
        'step' => 0,
        'hour' => null,
        'days' => [],
        'custom_title' => null
    ];
    echo json_encode(['response' => [['generated_text' => 'Lịch sử cuộc trò chuyện đã được xóa.']]]);
    exit;
}

$question = trim($inputData['message'] ?? '');

if (!$question) {
    echo json_encode(['response' => [['generated_text' => 'Vui lòng nhập câu hỏi hoặc yêu cầu.']]]);
    exit;
}

// Khởi tạo lịch sử cuộc trò chuyện nếu chưa có
$question, 'xóa lịch sử') !== false || mb_stripos($question, 'bắt đầu lại') !== false) {
    $_SESSION['chat_history'] = [];
    $_SESSION['med_schedule'] = [
        'step' => 0,
        'hour' => null,
        'days' => [],
        'custom_title' => null
    ];
    echo json_encode(['response' => [['generated_text' => 'Lịch sử cuộc trò chuyện đã được xóa.']]]);
    exit;
}if (!isset($_SESSION['chat_history'])) {
    $_SESSION['chat_history'] = [];
}

// Kiểm tra nếu người dùng muốn xóa lịch sử
if (mb_stripos(

// Thêm tin nhắn của người dùng vào lịch sử
$_SESSION['chat_history'][] = ['role' => 'user', 'content' => $question];

// Khởi tạo session lưu trữ lịch uống thuốc nếu chưa có
if (!isset($_SESSION['med_schedule'])) {
    $_SESSION['med_schedule'] = [
        'step' => 0,
        'hour' => null,
        'days' => [],
        'custom_title' => null
    ];
}

$schedule = &$_SESSION['med_schedule'];

// Kiểm tra xem người dùng có muốn hủy quy trình tạo lịch không
$cancel_keywords = ['hủy', 'không tạo', 'thoát', 'dừng', 'bỏ qua'];
foreach ($cancel_keywords as $kw) {
    if (mb_stripos($question, $kw) !== false) {
        // Reset quy trình tạo lịch
        $_SESSION['med_schedule'] = [
            'step' => 0,
            'hour' => null,
            'days' => [],
            'custom_title' => null
        ];
        $schedule = &$_SESSION['med_schedule'];
        break;
    }
}

// Nếu câu hỏi KHÔNG chứa từ khóa "uống thuốc" thì reset session luôn,
// giúp thoát khỏi luồng tạo lịch (không bị kẹt step 1)
if ($schedule['step'] === 0 && stripos($question, 'đặt lịch') === false) {
    $_SESSION['med_schedule'] = [
        'step' => 0,
        'hour' => null,
        'days' => [],
        'custom_title' => null
    ];
    $schedule = &$_SESSION['med_schedule'];
}

// Nếu đã bắt đầu tạo lịch (step > 0), thì chỉ tiếp tục xử lý tạo lịch hoặc hủy khi người dùng nhập yêu cầu hủy
if ($schedule['step'] > 0) {
    // Nếu user nhập "hủy" hoặc "dừng" hoặc câu hỏi không hợp lệ trong luồng, reset lại session để thoát luồng tạo lịch
    if (preg_match('/\b(hủy|dừng|thoát|stop)\b/i', $question)) {
        $schedule = [
            'step' => 0,
            'hour' => null,
            'days' => []
        ];
    }
}

// Xử lý quy trình tạo lịch uống thuốc theo step
switch ($schedule['step']) {
    case 0:
        if (mb_stripos($question, 'đặt lịch') !== false) {
            // Tách tiêu đề nếu có (ví dụ: "đặt lịch đi khám", "đặt lịch họp nhóm")
            $title = trim(str_ireplace('đặt lịch', '', $question));
            if ($title === '') {
                // Chưa có tiêu đề -> hỏi người dùng muốn đặt lịch gì
                $schedule['step'] = -1;
                $reply = 'Bạn muốn đặt lịch cho việc gì? Vui lòng nhập tiêu đề (ví dụ: Đi khám bác sĩ, Họp nhóm...)';
                $_SESSION['chat_history'][] = ['role' => 'assistant', 'content' => $reply];
                echo json_encode(['response' => [['generated_text' => $reply]]]);
                exit;
            } else {
                // Có tiêu đề luôn
                $schedule['custom_title'] = ucfirst($title);
                $schedule['step'] = 1;
                $reply = 'Bạn muốn đặt lịch mấy giờ? Vui lòng nhập giờ theo định dạng 24h, ví dụ: 08:00';
                $_SESSION['chat_history'][] = ['role' => 'assistant', 'content' => $reply];
                echo json_encode(['response' => [['generated_text' => $reply]]]);
                exit;
            }
        }
        break;

    case -1:
        // Nhận tiêu đề từ người dùng
        $schedule['custom_title'] = ucfirst(trim($question));
        $schedule['step'] = 1;
        $reply = 'Bạn muốn đặt lịch mấy giờ? Vui lòng nhập giờ theo định dạng 24h, ví dụ: 08:00';
        $_SESSION['chat_history'][] = ['role' => 'assistant', 'content' => $reply];
        echo json_encode(['response' => [['generated_text' => $reply]]]);
        exit;

    case 1:
        $parsed_time = parseVietnameseTime($question);
        if ($parsed_time !== false) {
            $schedule['hour'] = $parsed_time;
            $schedule['step'] = 2;
            $reply = "Bạn muốn đặt lịch vào những ngày nào? (ví dụ: thứ 2, thứ 4, thứ 6 hoặc tất cả các ngày)";
            $_SESSION['chat_history'][] = ['role' => 'assistant', 'content' => $reply];
            echo json_encode(['response' => [['generated_text' => $reply]]]);
            exit;
        } else {
            $reply = 'Giờ không hợp lệ, vui lòng nhập lại theo định dạng 24h hoặc dạng tiếng Việt (ví dụ: 08:00, 8 giờ tối, 20h30).';
            $_SESSION['chat_history'][] = ['role' => 'assistant', 'content' => $reply];
            echo json_encode(['response' => [['generated_text' => $reply]]]);
            exit;
        }
        break;

    case 2:
        $days_raw = mb_strtolower($question);
        $valid_days_map = [
            'thứ 2' => 'Monday',
            'thứ 3' => 'Tuesday',
            'thứ 4' => 'Wednesday',
            'thứ 5' => 'Thursday',
            'thứ 6' => 'Friday',
            'thứ 7' => 'Saturday',
            'chủ nhật' => 'Sunday',
            'tất cả các ngày' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday']
        ];

        $days = [];

        if (isset($valid_days_map[$days_raw])) {
            $days = is_array($valid_days_map[$days_raw]) ? $valid_days_map[$days_raw] : [$valid_days_map[$days_raw]];
        } else {
            $parts = preg_split('/\s*(,|và|;)\s*/u', $days_raw, -1, PREG_SPLIT_NO_EMPTY);
            foreach ($parts as $part) {
                $part = trim($part);
                if (isset($valid_days_map[$part])) {
                    if (is_array($valid_days_map[$part])) {
                        $days = array_merge($days, $valid_days_map[$part]);
                    } else {
                        $days[] = $valid_days_map[$part];
                    }
                }
            }
        }

        $days = array_unique($days);

        if (empty($days)) {
            $reply = 'Ngày không hợp lệ hoặc không rõ. Vui lòng nhập lại (ví dụ: thứ 2, thứ 4, thứ 6 hoặc tất cả các ngày)';
            $_SESSION['chat_history'][] = ['role' => 'assistant', 'content' => $reply];
            echo json_encode(['response' => [['generated_text' => $reply]]]);
            exit;
        }

        $schedule['days'] = $days;

        // Tạo nội dung file ICS cho lịch hẹn
        $ics_content = "BEGIN:VCALENDAR\nVERSION:2.0\nPRODID:-//My Medication Scheduler//EN\nCALSCALE:GREGORIAN\nMETHOD:PUBLISH\n";

        $byday_map = [
            'Monday' => 'MO',
            'Tuesday' => 'TU',
            'Wednesday' => 'WE',
            'Thursday' => 'TH',
            'Friday' => 'FR',
            'Saturday' => 'SA',
            'Sunday' => 'SU'
        ];

        foreach ($days as $day) {
            $today = new DateTime('today');
            $day_num = date('N', strtotime($day)); // 1 = Monday ... 7 = Sunday
            $today_num = (int)$today->format('N');
            $days_ahead = ($day_num - $today_num + 7) % 7;
            $next_day = clone $today;
            if ($days_ahead === 0) $days_ahead = 7; // tránh trường hợp trùng ngày hôm nay, lấy ngày tuần sau
            $next_day->modify("+$days_ahead day");

            list($h, $m) = explode(':', $schedule['hour']);
            $next_day->setTime((int)$h, (int)$m, 0);

            $dtstart = $next_day->format('Ymd\THis');
            $dtstamp = (new DateTime())->format('Ymd\THis\Z');
            $uid = uniqid();

            $title = $schedule['custom_title'] ?? 'Nhắc nhở';
            $ics_content .= "BEGIN:VEVENT\nUID:$uid\nDTSTAMP:$dtstamp\nDTSTART:$dtstart\nSUMMARY:$title\nDESCRIPTION:$title\nRRULE:FREQ=WEEKLY;BYDAY=" . $byday_map[$day] . "\nEND:VEVENT\n";
        }

        $ics_content .= "END:VCALENDAR";

        // Reset session để bắt đầu lại
        $_SESSION['med_schedule'] = [
            'step' => 0,
            'hour' => null,
            'days' => [],
            'custom_title' => null
        ];

        $reply = 'Đã tạo lịch uống thuốc.';
        $_SESSION['chat_history'][] = ['role' => 'assistant', 'content' => $reply];

        // Trả về JSON với nội dung ICS
        echo json_encode([
            'response' => [[
                'generated_text' => $reply,
                'ics_data' => $ics_content
            ]]
        ]);
        exit;
        break;
}

// Nếu không ở trong quy trình tạo lịch, gọi API AI bình thường với lịch sử cuộc trò chuyện
if ($schedule['step'] === 0) {
    $ch = curl_init();

    curl_setopt_array($ch, [
        CURLOPT_URL => 'https://openrouter.ai/api/v1/chat/completions',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
            'HTTP-Referer: http://localhost/',
            'X-Title: My AI Chatbot'
        ],
        CURLOPT_POSTFIELDS => json_encode([
            'model' => 'google/gemma-3-27b-it:free',
            'messages' => $_SESSION['chat_history']
        ])
    ]);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if (curl_errno($ch)) {
        echo json_encode(['error' => curl_error($ch)]);
    } elseif ($http_code !== 200) {
        echo json_encode(['error' => "HTTP $http_code", 'response' => json_decode($response, true)]);
    } else {
        $data = json_decode($response, true);
        $reply = $data['choices'][0]['message']['content'] ?? 'Không có phản hồi';
        $_SESSION['chat_history'][] = ['role' => 'assistant', 'content' => $reply];
        echo json_encode(['response' => [['generated_text' => $reply]]]);
    }

    curl_close($ch);
}
?>