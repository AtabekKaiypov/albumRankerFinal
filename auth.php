<?php
/**
 * AlbumRanker - Authentication API
 * 
 * Bu dosya kullanıcı kimlik doğrulama işlemlerini yönetir:
 * - Giriş (Login)
 * - Kayıt (Register)
 * - Oturum kontrolü (Session check)
 * - Çıkış (Logout)
 * 
 * Tüm yanıtlar JSON formatında döndürülür
 * 
 * @author AlbumRanker Team
 * @version 1.0
 */

// Oturum başlatma - Kullanıcı oturumunu takip etmek için gerekli
session_start();
require_once 'config.php';

// JSON yanıt formatını ayarla
header('Content-Type: application/json');

// URL'den gelen action parametresini al
$action = $_GET['action'] ?? '';

/**
 * Farklı istek türlerini yönet
 * 
 * Mevcut işlemler:
 * - check: Kullanıcı oturum durumunu kontrol et
 * - logout: Kullanıcı oturumunu sonlandır
 * - default: Giriş veya kayıt işlemlerini yönet
 */
switch ($action) {
    case 'check':
        // Kullanıcı oturum durumunu kontrol et
        if (isLoggedIn()) {
            // Veritabanından kullanıcı bilgilerini al
            $stmt = $conn->prepare("SELECT id, username, email, profile_pic FROM users WHERE id = ?");
            $stmt->execute([getCurrentUserId()]);
            $user = $stmt->fetch();
            
            echo json_encode([
                'success' => true,
                'user' => $user
            ]);
        } else {
            echo json_encode([
                'success' => false
            ]);
        }
        break;
        
    case 'logout':
        // Kullanıcı oturumunu sonlandır
        session_destroy();
        echo json_encode([
            'success' => true
        ]);
        break;
        
    default:






        // Giriş veya kayıt işlemlerini yönet
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Giriş mi kayıt mı olduğunu kontrol et
            $action = $_POST['is_login'] ?? 'register';
            
            if ($action === '1') { // Giriş işlemi
                // Giriş verilerini al
                $email = $_POST['email'] ?? '';
                $password = $_POST['password'] ?? '';
                
                // Zorunlu alanları kontrol et
                if (empty($email) || empty($password)) {
                    echo json_encode(['success' => false, 'message' => 'Email and password are required']);
                    exit;
                }
                
                // Veritabanında kullanıcıyı ara
                // LOWER() fonksiyonu ile büyük/küçük harf duyarsız arama yapılır
                $stmt = $conn->prepare("SELECT id, password FROM users WHERE LOWER(email) = LOWER(?)");
                $stmt->execute([$email]);
                $user = $stmt->fetch();
                
                // Şifreyi doğrula ve oturum başlat
                // password_verify() fonksiyonu hashlenmiş şifreyi kontrol eder
                if ($user && password_verify($password, $user['password'])) {
                    $_SESSION['user_id'] = $user['id'];
                    echo json_encode(['success' => true, 'message' => 'Login successful']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Invalid email or password']);
                }
            } else {
                 // Kayıt işlemi
                // Form verilerini al
                $username = $_POST['username'] ?? '';
                $email = $_POST['email'] ?? '';
                $password = $_POST['password'] ?? '';
                
                // Zorunlu alanları kontrol et
                if (empty($username) || empty($email) || empty($password)) {
                    echo json_encode(['success' => false, 'message' => 'All fields are required']);
                    exit;
                }
                
                // Email adresinin benzersiz olup olmadığını kontrol et
                // LOWER() fonksiyonu ile büyük/küçük harf duyarsız kontrol yapılır
                $stmt = $conn->prepare("SELECT id FROM users WHERE LOWER(email) = LOWER(?)");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    echo json_encode(['success' => false, 'message' => 'Email already exists']);
                    exit;
                }
                
                // Şifreyi güvenli bir şekilde hashle
                // PASSWORD_DEFAULT algoritması PHP'nin en güvenli hash algoritmasını kullanır
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                
                // Kullanıcıyı veritabanına kaydet
                // Prepared statement ile SQL injection önlenir
                $stmt = $conn->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
                $result = $stmt->execute([$username, $email, $hashedPassword]);
                
                if ($result) {
                    // Başarılı kayıt sonrası oturum başlat
                    // lastInsertId() ile yeni eklenen kullanıcının ID'sini al
                    $_SESSION['user_id'] = $conn->lastInsertId();
                    echo json_encode(['success' => true, 'message' => 'Registration successful']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Registration failed']);
                }
            }
        } else {
            // POST olmayan istekleri reddet
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
        }
        break;
} 