<?php
header('Content-Type: application/json');
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/helpers.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_login();

$currentUser = current_user();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

error_log("Chat API: User=" . json_encode($currentUser) . " Method=$method Action=$action");

try {
    switch ($method) {
        case 'GET':
            if ($action === 'conversations') {
                if ($currentUser['role'] === 'admin') {
                    $stmt = $mysqli->prepare("
                        SELECT u.user_id, u.nama, u.email, u.divisi,
                               (SELECT COUNT(*) FROM chat c2 WHERE c2.sender_id = u.user_id AND c2.receiver_id = ? AND c2.is_read = 0) as unread_count,
                               (SELECT c3.message FROM chat c3 WHERE (c3.sender_id = u.user_id AND c3.receiver_id = ?) OR (c3.sender_id = ? AND c3.receiver_id = u.user_id) ORDER BY c3.created_at DESC LIMIT 1) as last_message,
                               (SELECT c3.created_at FROM chat c3 WHERE (c3.sender_id = u.user_id AND c3.receiver_id = ?) OR (c3.sender_id = ? AND c3.receiver_id = u.user_id) ORDER BY c3.created_at DESC LIMIT 1) as last_message_time
                        FROM users u
                        WHERE u.role = 'user'
                        ORDER BY last_message_time DESC, u.nama ASC
                    ");
                    $stmt->bind_param('iiiii', $currentUser['user_id'], $currentUser['user_id'], $currentUser['user_id'], $currentUser['user_id'], $currentUser['user_id']);
                } else {
                    $stmt = $mysqli->prepare("
                        SELECT u.user_id, u.nama, u.email, u.divisi,
                               (SELECT COUNT(*) FROM chat c2 WHERE c2.sender_id = u.user_id AND c2.receiver_id = ? AND c2.is_read = 0) as unread_count,
                               (SELECT c3.message FROM chat c3 WHERE (c3.sender_id = u.user_id AND c3.receiver_id = ?) OR (c3.sender_id = ? AND c3.receiver_id = u.user_id) ORDER BY c3.created_at DESC LIMIT 1) as last_message,
                               (SELECT c3.created_at FROM chat c3 WHERE (c3.sender_id = u.user_id AND c3.receiver_id = ?) OR (c3.sender_id = ? AND c3.receiver_id = u.user_id) ORDER BY c3.created_at DESC LIMIT 1) as last_message_time
                        FROM users u
                        WHERE u.role = 'admin'
                        ORDER BY last_message_time DESC, u.nama ASC
                    ");
                    $stmt->bind_param('iiiii', $currentUser['user_id'], $currentUser['user_id'], $currentUser['user_id'], $currentUser['user_id'], $currentUser['user_id']);
                }
                
                if (!$stmt) {
                    throw new Exception('Prepare failed: ' . $mysqli->error);
                }
                
                $stmt->execute();
                $conversations = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                
                foreach ($conversations as &$conv) {
                    $conv['unread_count'] = (int)($conv['unread_count'] ?? 0);
                    $conv['last_message'] = $conv['last_message'] ?? '';
                }
                
                echo json_encode(['success' => true, 'data' => $conversations]);
            } elseif ($action === 'messages') {
                $otherUserId = (int)($_GET['user_id'] ?? 0);
                if ($otherUserId <= 0) {
                    throw new Exception('Invalid user ID');
                }
                
                // Verify permission: admin can chat with any user, user can only chat with admin
                if ($currentUser['role'] === 'user') {
                    $stmt = $mysqli->prepare("SELECT role FROM users WHERE user_id = ?");
                    $stmt->bind_param('i', $otherUserId);
                    $stmt->execute();
                    $otherUser = $stmt->get_result()->fetch_assoc();
                    if (!$otherUser || $otherUser['role'] !== 'admin') {
                        throw new Exception('Permission denied');
                    }
                }
                
                $stmt = $mysqli->prepare("
                    SELECT c.chat_id, c.sender_id, c.receiver_id, c.message, c.created_at, c.is_read,
                           s.nama as sender_name
                    FROM chat c
                    LEFT JOIN users s ON c.sender_id = s.user_id
                    WHERE (c.sender_id = ? AND c.receiver_id = ?) OR (c.sender_id = ? AND c.receiver_id = ?)
                    ORDER BY c.created_at ASC
                ");
                $stmt->bind_param('iiii', $currentUser['user_id'], $otherUserId, $otherUserId, $currentUser['user_id']);
                $stmt->execute();
                $messages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                
                echo json_encode(['success' => true, 'data' => $messages]);
            } else {
                throw new Exception('Invalid action');
            }
            break;
            
        case 'POST':
            if ($action === 'send') {
                $receiverId = (int)($_POST['receiver_id'] ?? 0);
                $message = trim($_POST['message'] ?? '');
                
                if ($receiverId <= 0 || empty($message)) {
                    throw new Exception('Invalid parameters');
                }
                
                // Verify permission: admin can send to any user, user can only send to admin
                if ($currentUser['role'] === 'user') {
                    $stmt = $mysqli->prepare("SELECT role FROM users WHERE user_id = ?");
                    $stmt->bind_param('i', $receiverId);
                    $stmt->execute();
                    $receiver = $stmt->get_result()->fetch_assoc();
                    if (!$receiver || $receiver['role'] !== 'admin') {
                        throw new Exception('Permission denied');
                    }
                }
                
                $stmt = $mysqli->prepare("INSERT INTO chat (sender_id, receiver_id, message) VALUES (?, ?, ?)");
                $stmt->bind_param('iis', $currentUser['user_id'], $receiverId, $message);
                
                if ($stmt->execute()) {
                    echo json_encode(['success' => true, 'chat_id' => $mysqli->insert_id]);
                } else {
                    throw new Exception('Failed to send message');
                }
            } elseif ($action === 'mark_read') {
                $data = json_decode(file_get_contents('php://input'), true);
                $otherUserId = (int)($data['user_id'] ?? 0);
                
                if ($otherUserId <= 0) {
                    throw new Exception('Invalid user ID');
                }
                
                $stmt = $mysqli->prepare("UPDATE chat SET is_read = 1 WHERE sender_id = ? AND receiver_id = ? AND is_read = 0");
                $stmt->bind_param('ii', $otherUserId, $currentUser['user_id']);
                
                if ($stmt->execute()) {
                    echo json_encode(['success' => true, 'marked_count' => $stmt->affected_rows]);
                } else {
                    throw new Exception('Failed to mark messages as read');
                }
            } elseif ($action === 'send_reminders') {
                if ($currentUser['role'] !== 'admin') {
                    throw new Exception('Permission denied');
                }
                
                $data = json_decode(file_get_contents('php://input'), true);
                $userId = (int)($data['user_id'] ?? 0);
                
                if ($userId <= 0) {
                    throw new Exception('Invalid user ID');
                }
                
                $stmt = $mysqli->prepare("
                    SELECT p.peminjaman_id, b.nama_barang, p.tanggal_kembali, DATEDIFF(CURDATE(), p.tanggal_kembali) as days_overdue
                    FROM peminjaman p 
                    JOIN barang b ON b.id_barang = p.id_barang 
                    WHERE p.user_id = ? 
                    AND p.status = 'disetujui' 
                    AND p.tanggal_kembali < CURDATE()
                    AND NOT EXISTS (
                        SELECT 1 FROM pengembalian g 
                        WHERE g.peminjaman_id = p.peminjaman_id 
                        AND g.status IN ('menunggu', 'diterima')
                    )
                ");
                $stmt->bind_param('i', $userId);
                $stmt->execute();
                $dueItems = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                
                if (!empty($dueItems)) {
                    $message = "⚠️ Peringatan Keterlambatan Pengembalian:\nBarang yang Anda pinjam telah melewati batas waktu pengembalian. Segera kembalikan barang.\n\n";
                    
                    foreach ($dueItems as $item) {
                        $message .= "• " . $item['nama_barang'] . " (Terlambat " . (int)$item['days_overdue'] . " hari)\n";
                    }
                    
                    $insert = $mysqli->prepare("INSERT INTO chat (sender_id, receiver_id, message) VALUES (?, ?, ?)");
                    $insert->bind_param('iis', $currentUser['user_id'], $userId, $message);
                    
                    if ($insert->execute()) {
                        echo json_encode(['success' => true, 'sent_reminders' => count($dueItems)]);
                    } else {
                        throw new Exception('Failed to send reminder');
                    }
                } else {
                    echo json_encode(['success' => true, 'sent_reminders' => 0]);
                }
            } else {
                throw new Exception('Invalid action');
            }
            break;
            
        default:
            throw new Exception('Method not allowed');
    }
} catch (Exception $e) {
    error_log('Chat API Error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
