<?php
// ВАЖНО: В этом файле НЕ ДОЛЖНО быть пробелов или пустых строк до <?php и после ?>

// Конфигурация
const ACCESS_TOKEN = 'vk1.a.x21m_8_oO9dEfLighQyDbxF-DIEi9hr4UGJmXRnHfK3n0JATrL-xPjf-vh_J792ymVhVoR_5H9P3mLcHNFjcJ4qwjzUKVhFTWHKVY1LOSbOe02742t2LpfdavP3X7qYFnvL-QbOs6eTeGpYN-iPb1so6aIrEo_ErueWuIJHhSxpBHqG2yH2ilzjAcBpOx6xuLiTyb_1t-FMS4Hi49H8TPw';
const CONFIRMATION_TOKEN = '7f55d4d5';
const VERSION = '5.131';
const RESPONSE_INTERVAL = 900;
const ADMIN_RESPONSE_TIMEOUT = 1200;

// Ссылки
const WEBSITE_URL = 'https://sakura36.ru/';
const DELIVERY_URL = 'https://vk.com/topic-184832327_43441508';
const APP_URL = 'https://vk.com/sushisacura';
const PROMO_URL = 'https://vk.com/@sushisacura-akcii-sushi-sakura';
const APP_DETAILS_URL = 'https://vk.com/@sushisacura-prilozhenie-sushi-sakura-vkusno';
const SUPPORT_PHONE = '+7(952)551-46-46';

// ID администраторов (замените на реальные)
const ADMIN_IDS = [123456789];

// Создаём папку для данных
$dataDir = __DIR__ . '/bot_data/';
if (!is_dir($dataDir)) {
    mkdir($dataDir, 0777, true);
}

// Получаем входящие данные
$input = file_get_contents('php://input');
$data = json_decode($input, true);

// ===== ВАЖНО: Обработка подтверждения в САМОМ НАЧАЛЕ =====
if (isset($data['type']) && $data['type'] == 'confirmation') {
    // Отключаем все буферы вывода
    while (ob_get_level()) ob_end_clean();
    
    // Устанавливаем правильные заголовки
    header('Content-Type: text/plain; charset=UTF-8');
    header('Content-Length: ' . strlen(CONFIRMATION_TOKEN));
    
    // Выводим ТОЛЬКО строку подтверждения
    echo CONFIRMATION_TOKEN;
    
    // Завершаем скрипт
    exit;
}

// Остальная логика (только если это не confirmation)
try {
    if (isset($data['type'])) {
        switch ($data['type']) {
            case 'message_new':
                handleMessage($data['object']['message'], $dataDir);
                break;
            case 'group_join':
                sendWelcomeMessage($data['object']['user_id']);
                break;
        }
    }
    sendOkResponse();
} catch (Exception $e) {
    file_put_contents($dataDir . 'bot_errors.log', date('[Y-m-d H:i:s]').' - '.$e->getMessage()."\n", FILE_APPEND);
    sendOkResponse();
}

// ===== ВСЕ ФУНКЦИИ =====
function handleMessage($message, $dataDir) {
    $user_id = $message['from_id'];
    $text = mb_strtolower($message['text']);
    $peer_id = $message['peer_id'];
    
    if (in_array($user_id, ADMIN_IDS)) {
        updateLastAdminResponseTime($peer_id, $dataDir);
        return;
    }
    
    $lastResponseFile = $dataDir . "last_response_$peer_id.txt";
    $currentTime = time();
    
    if (file_exists($lastResponseFile)) {
        $lastResponseTime = (int)file_get_contents($lastResponseFile);
        if ($currentTime - $lastResponseTime < RESPONSE_INTERVAL) {
            return;
        }
    }
    
    $lastAdminResponseFile = $dataDir . "last_admin_response_$peer_id.txt";
    $shouldSendDefaultResponse = true;
    
    if (file_exists($lastAdminResponseFile)) {
        $lastAdminResponseTime = (int)file_get_contents($lastAdminResponseFile);
        if ($currentTime - $lastAdminResponseTime < ADMIN_RESPONSE_TIMEOUT) {
            $shouldSendDefaultResponse = false;
        }
    }
    
    file_put_contents($lastResponseFile, $currentTime);
    
    if (preg_match('/привет|здравствуй|начать|меню|hello|hi|хай/i', $text)) {
        sendMainMenu($user_id);
    } elseif ($shouldSendDefaultResponse) {
        sendMessage($user_id, "Я не понимаю ваш запрос. Напишите «Привет» для вызова меню.");
    }
}

function updateLastAdminResponseTime($peer_id, $dataDir) {
    $lastAdminResponseFile = $dataDir . "last_admin_response_$peer_id.txt";
    file_put_contents($lastAdminResponseFile, time());
}

function sendMainMenu($user_id) {
    $message = "🍣 Добро пожаловать в \"Суши Сакура\"!\n";
    $message .= "Здесь вас ждут свежайшие роллы, горячие акции и молниеносная доставка!\n\n";
    $message .= "🛍️ Оформить заказ: ".WEBSITE_URL."\n";
    $message .= "🎁 Акции: ".PROMO_URL."\n";
    $message .= "🚚 Условия доставки: ".DELIVERY_URL."\n\n";
    $message .= "📱 Скачайте приложение: ".APP_DETAILS_URL."\n\n";
    $message .= "❓ Вопросы по телефону: ".SUPPORT_PHONE;
    
    sendMessage($user_id, $message);
}

function sendWelcomeMessage($user_id) {
    $message = "Здравствуйте! Суши Сакура приветствует Вас!\n\n";
    $message .= "🍱 Меню: ".WEBSITE_URL."\n";
    $message .= "🎉 Акции: ".PROMO_URL."\n\n";
    $message .= "📱 Скачайте приложение ".APP_DETAILS_URL." и получите 200 баллов за регистрацию!";
    
    sendMessage($user_id, $message);
}

function sendMessage($user_id, $text) {
    $params = [
        'user_id' => $user_id,
        'message' => $text,
        'access_token' => ACCESS_TOKEN,
        'v' => VERSION,
        'random_id' => mt_rand(100000, 999999),
        'disable_mentions' => 1
    ];
    
    $url = 'https://api.vk.com/method/messages.send?' . http_build_query($params);
    file_get_contents($url);
}

function sendOkResponse() {
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'ok';
    exit;
}