<?php
/**
 * Protected Document PIN / Public Email OTP Verification & File Streaming Endpoint
 * Handles both Institution Unique Code/PIN and Public User Email OTP downloads
 * for Treasury Print documents.
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

if (!function_exists('nwp_ensure_public_downloads_table')) {
    function nwp_ensure_public_downloads_table(PDO $db): void {
        static $done = false;
        if ($done) return;
        $done = true;
        $db->exec("
            CREATE TABLE IF NOT EXISTS treasury_public_downloads (
                id INT AUTO_INCREMENT PRIMARY KEY,
                doc_id INT NOT NULL,
                doc_ref VARCHAR(100) NOT NULL DEFAULT '',
                doc_title VARCHAR(255) NOT NULL DEFAULT '',
                full_name VARCHAR(150) NOT NULL,
                nic VARCHAR(30) NOT NULL,
                mobile VARCHAR(30) NOT NULL,
                email VARCHAR(180) NOT NULL,
                ip_address VARCHAR(64) NOT NULL DEFAULT '',
                downloaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_downloaded_at (downloaded_at),
                INDEX idx_doc_id (doc_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }
}

if (!function_exists('nwp_issue_download_token')) {
    function nwp_issue_download_token(int $docId): string {
        $token = bin2hex(random_bytes(24));
        if (!isset($_SESSION['treasury_dl_tokens']) || !is_array($_SESSION['treasury_dl_tokens'])) {
            $_SESSION['treasury_dl_tokens'] = [];
        }
        $now = time();
        foreach ($_SESSION['treasury_dl_tokens'] as $k => $v) {
            if (($v['expires'] ?? 0) < $now) {
                unset($_SESSION['treasury_dl_tokens'][$k]);
            }
        }
        $_SESSION['treasury_dl_tokens'][$token] = [
            'doc_id'  => $docId,
            'expires' => $now + 120,
        ];
        return $token;
    }
}

// 1. Tokenized File Download (GET ?token=...)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['token'])) {
    $token = trim((string)$_GET['token']);
    $tokens = $_SESSION['treasury_dl_tokens'] ?? [];

    if ($token === '' || !isset($tokens[$token])) {
        http_response_code(403);
        exit('Invalid or expired download token.');
    }

    $entry = $tokens[$token];
    unset($_SESSION['treasury_dl_tokens'][$token]); // single-use token

    if (($entry['expires'] ?? 0) < time()) {
        http_response_code(403);
        exit('Download token has expired. Please verify again.');
    }

    $docId = (int)($entry['doc_id'] ?? 0);
    $db = get_db_connection();
    $stmt = $db->prepare("SELECT title, file_path FROM treasury_downloads WHERE id = ? LIMIT 1");
    $stmt->execute([$docId]);
    $doc = $stmt->fetch();

    if (!$doc || empty($doc['file_path'])) {
        http_response_code(404);
        exit('Document not found.');
    }

    $baseDir = realpath(__DIR__);
    $relPath = ltrim(str_replace(['\\', "\0"], ['/', ''], $doc['file_path']), '/');
    $fullPath = realpath($baseDir . '/' . $relPath);

    if ($fullPath === false || !str_starts_with($fullPath, $baseDir) || !is_file($fullPath)) {
        http_response_code(404);
        exit('File not found on server.');
    }

    $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
    $mimeMap = [
        'pdf'  => 'application/pdf',
        'doc'  => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xls'  => 'application/vnd.ms-excel',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'zip'  => 'application/zip',
    ];
    $mime = $mimeMap[$ext] ?? 'application/octet-stream';
    $downloadName = basename($fullPath);

    header('Content-Type: ' . $mime);
    header('Content-Disposition: attachment; filename="' . str_replace('"', '', $downloadName) . '"');
    header('Content-Length: ' . filesize($fullPath));
    header('Cache-Control: private, no-store, max-age=0');
    readfile($fullPath);
    exit;
}

// 2. JSON API Actions (POST)
header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    $data = $_POST;
}

$action = trim((string)($data['action'] ?? 'verify_pin'));
$docId  = (int)($data['id'] ?? 0);
$lang   = get_current_lang();

try {
    $db = get_db_connection();

    // ---------------------------------------------------------
    // ACTION A: Send 6-Digit Email OTP for Public Users
    // ---------------------------------------------------------
    if ($action === 'send_public_otp') {
        $fullName = trim((string)($data['full_name'] ?? ''));
        $nic      = strtoupper(trim((string)($data['nic'] ?? '')));
        $mobile   = trim((string)($data['mobile'] ?? ''));
        $email    = trim((string)($data['email'] ?? ''));

        if ($docId <= 0 || $fullName === '' || $nic === '' || $mobile === '' || $email === '') {
            http_response_code(400);
            $msg = ($lang === 'si')
                ? 'කරුණාකර නම, ජා.හැ. අංකය, දුරකථන අංකය සහ විද්‍යුත් තැපෑල සම්පූර්‍ණ කරන්න.'
                : (($lang === 'ta') ? 'பெயர், NIC, தொலைபேசி மற்றும் மின்னஞ்சல் ஆகியவற்றை உள்ளிடவும்.' : 'Please fill in your Name, NIC, Mobile Number, and Email Address.');
            echo json_encode(['success' => false, 'message' => $msg]);
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            $msg = ($lang === 'si')
                ? 'කරුණාකර වලංගු විද්‍යුත් තැපැල් ලිපිනයක් ඇතුළත් කරන්න.'
                : (($lang === 'ta') ? 'சரியான மின்னஞ்சல் முகவரியை உள்ளிடவும்.' : 'Please enter a valid email address.');
            echo json_encode(['success' => false, 'message' => $msg]);
            exit;
        }

        $stmt = $db->prepare("SELECT id, ref_no, title FROM treasury_downloads WHERE id = ? LIMIT 1");
        $stmt->execute([$docId]);
        $doc = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$doc) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Document not found.']);
            exit;
        }

        // Cooldown check (25 seconds between OTP sends)
        $prevOtp = $_SESSION['tp_public_otp'] ?? null;
        if (is_array($prevOtp) && (($prevOtp['sent_at'] ?? 0) + 25) > time()) {
            $wait = (($prevOtp['sent_at'] ?? 0) + 25) - time();
            http_response_code(429);
            echo json_encode(['success' => false, 'message' => "Please wait {$wait}s before requesting a new OTP."]);
            exit;
        }

        $otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $_SESSION['tp_public_otp'] = [
            'doc_id'    => $docId,
            'doc_ref'   => (string)($doc['ref_no'] ?? ''),
            'doc_title' => (string)($doc['title'] ?? ''),
            'full_name' => $fullName,
            'nic'       => $nic,
            'mobile'    => $mobile,
            'email'     => $email,
            'otp_hash'  => password_hash($otp, PASSWORD_DEFAULT),
            'sent_at'   => time(),
            'expires'   => time() + 300,
            'attempts'  => 0,
        ];

        require_once __DIR__ . '/includes/mailer.php';
        $subject = 'Document Download Verification OTP - Provincial Treasury NWP';
        $safeName  = htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8');
        $safeTitle = htmlspecialchars((string)$doc['title'], ENT_QUOTES, 'UTF-8');
        $bodyHtml = '
            <div style="font-family:Segoe UI,Arial,sans-serif;max-width:540px;margin:0 auto;border:1px solid #FECDD3;border-radius:14px;overflow:hidden;background:#FFFFFF;">
                <div style="background:linear-gradient(135deg,#4E0D17 0%,#881337 100%);padding:20px 24px;color:#FFFFFF;">
                    <div style="font-size:12px;letter-spacing:1px;color:#FDE68A;font-weight:700;">PROVINCIAL TREASURY NWP</div>
                    <h2 style="margin:4px 0 0 0;font-size:18px;">Document Download Verification</h2>
                </div>
                <div style="padding:24px;color:#1E293B;font-size:14px;line-height:1.6;">
                    <p style="margin-top:0;">Dear <strong>' . $safeName . '</strong>,</p>
                    <p>Use the 6-digit verification code below to download <strong>' . $safeTitle . '</strong>:</p>
                    <div style="margin:20px 0;padding:16px;background:#FFF5F6;border:1.5px dashed #881337;border-radius:10px;text-align:center;">
                        <span style="font-size:30px;font-weight:800;letter-spacing:8px;color:#4E0D17;">' . $otp . '</span>
                    </div>
                    <p style="font-size:12px;color:#64748B;margin-bottom:0;">This code expires in 5 minutes. If you did not request this download, please ignore this email.</p>
                </div>
            </div>';

        $mailErr = '';
        $sent = nwp_send_smtp_mail($email, $subject, $bodyHtml, $mailErr);
        if (!$sent) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to send OTP email: ' . $mailErr]);
            exit;
        }

        $okMsg = ($lang === 'si')
            ? "OTP කේතය {$email} වෙත එවා ඇත."
            : (($lang === 'ta') ? "OTP குறியீடு {$email} க்கு அனுப்பப்பட்டது." : "A 6-digit OTP has been sent to {$email}.");
        echo json_encode(['success' => true, 'message' => $okMsg, 'expires_in' => 300]);
        exit;
    }

    // ---------------------------------------------------------
    // ACTION B: Verify 6-Digit Email OTP & Log Public Download
    // ---------------------------------------------------------
    if ($action === 'verify_public_otp') {
        $otp = preg_replace('/\s+/', '', (string)($data['otp'] ?? ''));
        $entry = $_SESSION['tp_public_otp'] ?? null;

        if (!is_array($entry) || (int)($entry['doc_id'] ?? 0) !== $docId) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'OTP session not found. Please request a new OTP.']);
            exit;
        }

        if (($entry['expires'] ?? 0) < time()) {
            unset($_SESSION['tp_public_otp']);
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'OTP has expired. Please request a new OTP.']);
            exit;
        }

        if ((int)($entry['attempts'] ?? 0) >= 5) {
            unset($_SESSION['tp_public_otp']);
            http_response_code(429);
            echo json_encode(['success' => false, 'message' => 'Too many invalid OTP attempts. Please request a new OTP.']);
            exit;
        }

        if ($otp === '' || !password_verify($otp, (string)$entry['otp_hash'])) {
            $_SESSION['tp_public_otp']['attempts'] = (int)($entry['attempts'] ?? 0) + 1;
            http_response_code(403);
            $msg = ($lang === 'si')
                ? 'ඇතුළත් කළ OTP කේතය වැරදියි. කරුණාකර නැවත පරීක්ෂා කරන්න.'
                : (($lang === 'ta') ? 'நீங்கள் உள்ளிட்ட OTP குறியீடு தவறானது.' : 'Invalid OTP code. Please check your email and try again.');
            echo json_encode(['success' => false, 'message' => $msg]);
            exit;
        }

        // Valid OTP! Record in treasury_public_downloads & analytics
        nwp_ensure_public_downloads_table($db);
        $ins = $db->prepare("
            INSERT INTO treasury_public_downloads (doc_id, doc_ref, doc_title, full_name, nic, mobile, email, ip_address)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $ins->execute([
            $docId,
            (string)$entry['doc_ref'],
            (string)$entry['doc_title'],
            (string)$entry['full_name'],
            (string)$entry['nic'],
            (string)$entry['mobile'],
            (string)$entry['email'],
            (string)($_SERVER['REMOTE_ADDR'] ?? ''),
        ]);

        try {
            require_once __DIR__ . '/includes/analytics.php';
            nwp_record_analytics_event($db, 'download', 'downloads', (string)$entry['doc_title']);
        } catch (Throwable $e) {}

        unset($_SESSION['tp_public_otp']);
        $token = nwp_issue_download_token($docId);

        echo json_encode([
            'success'      => true,
            'download_url' => base_url('download_protected.php?token=' . urlencode($token)),
        ]);
        exit;
    }

    // ---------------------------------------------------------
    // ACTION C: Existing Registered Institution PIN Verification
    // ---------------------------------------------------------
    $pin = trim((string)($data['pin'] ?? ''));

    if ($docId <= 0 || $pin === '') {
        http_response_code(400);
        $msg = ($lang === 'si')
            ? 'කරුණාකර ආයතනයට අදාළ Unique Code / PIN අංකය ඇතුළත් කරන්න.'
            : (($lang === 'ta') ? 'தயவுசெய்து நிறுவனத்தின் Unique Code / PIN எண்ணை உள்ளிடவும்.' : 'Please enter the institution Unique Code / PIN.');
        echo json_encode(['success' => false, 'message' => $msg]);
        exit;
    }

    $attemptState = $_SESSION['tp_pin_attempts'] ?? ['count' => 0, 'locked_until' => 0];
    if (($attemptState['locked_until'] ?? 0) > time()) {
        $waitSec = (int)$attemptState['locked_until'] - time();
        http_response_code(429);
        $msg = ($lang === 'si')
            ? "වැරදි උත්සාහයන් වැඩි බැවින් තත්පර {$waitSec}කට පසු නැවත උත්සාහ කරන්න."
            : (($lang === 'ta') ? "பல தவறான முயற்சிகள். {$waitSec} விநாடிகளுக்குப் பிறகு முயற்சிக்கவும்." : "Too many failed attempts. Please try again in {$waitSec}s.");
        echo json_encode(['success' => false, 'message' => $msg, 'retry_after' => $waitSec]);
        exit;
    }

    $stmt = $db->prepare("SELECT id, title, category, institution_code, file_path FROM treasury_downloads WHERE id = ? LIMIT 1");
    $stmt->execute([$docId]);
    $doc = $stmt->fetch();

    if (!$doc) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Document not found.']);
        exit;
    }

    if (!verify_treasury_print_code($doc, $pin)) {
        $attemptState['count'] = (int)($attemptState['count'] ?? 0) + 1;
        if ($attemptState['count'] >= 5) {
            $attemptState['locked_until'] = time() + 60;
            $attemptState['count'] = 0;
        }
        $_SESSION['tp_pin_attempts'] = $attemptState;

        http_response_code(403);
        $msg = ($lang === 'si')
            ? 'ඇතුළත් කළ Unique Code / PIN අංකය මෙම ආයතනය සඳහා වැරදියි.'
            : (($lang === 'ta') ? 'நீங்கள் உள்ளிட்ட Unique Code / PIN இந்த நிறுவனத்திற்கு தவறானது.' : 'Invalid Unique Code / PIN for this institution.');
        echo json_encode(['success' => false, 'message' => $msg]);
        exit;
    }

    unset($_SESSION['tp_pin_attempts']);

    try {
        require_once __DIR__ . '/includes/analytics.php';
        nwp_record_analytics_event($db, 'download', 'downloads', (string)($doc['title'] ?? ''));
    } catch (Throwable $e) {}

    $token = nwp_issue_download_token($docId);

    echo json_encode([
        'success'      => true,
        'download_url' => base_url('download_protected.php?token=' . urlencode($token)),
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error occurred.']);
}
