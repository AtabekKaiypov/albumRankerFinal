/**
 * AlbumRanker - Ana JavaScript Dosyası
 * 
 * Bu dosya web sitesinin temel JavaScript işlevlerini içerir:
 * - Kullanıcı kimlik doğrulama (giriş, kayıt, çıkış)
 * - Arayüz güncellemeleri
 * - Form işlemleri
 * - Dosya yükleme
 * - Arama işlemleri
 */

// Global değişkenler
// currentUser: Giriş yapmış kullanıcının bilgilerini tutar
// ALERT_CONTAINER: Bildirimlerin gösterileceği HTML elementi
let currentUser = null;
const ALERT_CONTAINER = document.querySelector('.alert-container') || document.body;

/**
 * Uygulama başlangıç fonksiyonu
 * Sayfa yüklendiğinde çalışır ve gerekli başlangıç işlemlerini yapar
 */
function init() {
    checkAuth(); // Kullanıcı oturumunu kontrol et
    initEventListeners(); // Event listener'ları başlat
}

/**
 * Kullanıcı oturum durumunu kontrol eder
 * Sunucuya istek atarak kullanıcının giriş yapıp yapmadığını öğrenir
 */
function checkAuth() {
    fetch('auth.php?action=check')
        .then(response => response.json())
        .then(data => {
            currentUser = data.success ? data.user : null;
            updateUIForUser();
        })
        .catch(error => {
            console.error('Auth check failed:', error);
            updateUIForUser();
        });
}

/**
 * Sayfadaki form ve butonlara event listener'ları ekler
 * Her form için ilgili işleyici fonksiyonu atar
 */
function initEventListeners() {
    const forms = {
        loginForm: handleLogin,
        registerForm: handleRegister,
        searchForm: handleSearch
    };

    // Her form için event listener ekle
    Object.entries(forms).forEach(([id, handler]) => {
        const form = document.getElementById(id);
        if (form) {
            form.addEventListener('submit', handler);
        }
    });

    // Çıkış butonu için event listener ekle
    const logoutBtn = document.getElementById('logoutBtn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', handleLogout);
    }

    // Dosya yükleme inputları için event listener ekle
    document.querySelectorAll('input[type="file"]').forEach(input => {
        input.addEventListener('change', handleFileSelect);
    });

    const registerForm = document.getElementById('registerForm');
    const registerEmailInput = document.getElementById('registerEmail');

    // Add custom validation for email input on registration form
    if (registerEmailInput) {
        registerEmailInput.setAttribute('novalidate', ''); // Disable default browser validation
        registerEmailInput.addEventListener('input', function() {
            // Clear previous error message
            const existingError = this.nextElementSibling;
            if (existingError && existingError.classList.contains('error-message')) {
                existingError.remove();
            }

            if (!this.validity.valid && this.value !== '') {
                // Display custom error message if email is invalid and not empty
                const errorDiv = document.createElement('div');
                errorDiv.classList.add('error-message', 'alert', 'alert-danger', 'mt-2');
                errorDiv.textContent = 'Please include an \'@\' in the email address. ' + this.value + ' is missing an \'@\'.';
                this.parentElement.appendChild(errorDiv);
            }
        });
    }
}

/**
 * Kullanıcının giriş durumuna göre arayüzü günceller
 * Giriş yapmış kullanıcılar için farklı, yapmamış kullanıcılar için farklı içerik gösterir
 */
function updateUIForUser() {
    const isLoggedIn = !!currentUser;
    // Giriş gerektiren elementleri göster/gizle
    document.querySelectorAll('.auth-required').forEach(el => el.style.display = isLoggedIn ? '' : 'none');
    document.querySelectorAll('.auth-not-required').forEach(el => el.style.display = isLoggedIn ? 'none' : '');
    
    // Kullanıcı menüsünü güncelle
    const userMenu = document.getElementById('userMenu');
    if (userMenu) {
        userMenu.innerHTML = isLoggedIn ? `
            <a href="profile.php" class="btn btn-primary">My Profile</a>
            <a href="#" id="logoutBtn" class="btn btn-outline-primary ml-2">Logout</a>
        ` : `
            <a href="login.php" class="btn btn-primary">Login / Register</a>
        `;
        
        const logoutBtn = document.getElementById('logoutBtn');
        if (logoutBtn) {
            logoutBtn.addEventListener('click', handleLogout);
        }
    }
}

/**
 * Giriş formunu işler
 * Form verilerini sunucuya gönderir ve yanıtı işler
 */
function handleLogin(event) {
    event.preventDefault();
    submitForm(event.target, 'auth.php')
        .then(data => {
            if (data.success) {
                currentUser = data.user;
                updateUIForUser();
                window.location.href = 'index.php';
            } else {
                showAlert(data.message, 'danger');
            }
        })
        .catch(error => {
            console.error('Login failed:', error);
            showAlert('Login failed. Please try again.', 'danger');
        });
}

/**
 * Kayıt formunu işler
 * Form verilerini sunucuya gönderir ve yanıtı işler
 */
function handleRegister(event) {
    event.preventDefault();
    submitForm(event.target, 'auth.php')
        .then(data => {
            if (data.success) {
                showAlert('Registration successful. Please login.', 'success');
                event.target.reset();
            } else {
                showAlert(data.message, 'danger');
            }
        })
        .catch(error => {
            console.error('Registration failed:', error);
            showAlert('Registration failed. Please try again.', 'danger');
        });
}

/**
 * Çıkış işlemini gerçekleştirir
 * Sunucuya çıkış isteği gönderir ve başarılı olursa arayüzü günceller
 */
window.handleLogout = function(event) {
    event.preventDefault();
    fetch('auth.php?action=logout')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                currentUser = null;
                updateUIForUser();
                window.location.href = 'index.php';
            }
        })
        .catch(error => {
            console.error('Logout failed:', error);
            showAlert('Logout failed. Please try again.', 'danger');
        });
}

/**
 * Arama formunu işler
 * Arama parametrelerini URL'ye ekleyerek arama sayfasına yönlendirir
 */
function handleSearch(event) {
    event.preventDefault();
    const formData = new FormData(event.target);
    const params = new URLSearchParams({
        q: formData.get('q'),
        type: formData.get('type'),
        genre: formData.get('genre'),
        sort: formData.get('sort')
    });
    window.location.href = `albums-store.php?${params.toString()}`;
}

/**
 * Dosya seçimini işler
 * Seçilen resim dosyasını önizleme olarak gösterir
 */
function handleFileSelect(event) {
    const file = event.target.files[0];
    if (!file || !file.type.startsWith('image/')) return;
    
    const reader = new FileReader();
    reader.onload = e => {
        const preview = event.target.parentElement.querySelector('.file-preview');
        if (preview) {
            preview.src = e.target.result;
            preview.style.display = 'block';
        }
    };
    reader.readAsDataURL(file);
}

/**
 * Kullanıcıya bildirim gösterir
 * @param {string} message - Gösterilecek mesaj
 * @param {string} type - Bildirim tipi (success, danger, info, warning)
 */
function showAlert(message, type = 'info') {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
    alertDiv.innerHTML = `
        ${message}
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    `;
    
    ALERT_CONTAINER.insertBefore(alertDiv, ALERT_CONTAINER.firstChild);
    
    // 5 saniye sonra bildirimi kaldır
    setTimeout(() => alertDiv.remove(), 5000);
}

/**
 * Form verilerini sunucuya gönderir
 * @param {HTMLFormElement} form - Gönderilecek form elementi
 * @param {string} url - İsteğin gönderileceği URL
 * @returns {Promise} - Sunucu yanıtını içeren promise
 */
async function submitForm(form, url) {
    try {
        const response = await fetch(url, {
            method: 'POST',
            body: new FormData(form)
        });
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        return await response.json();
    } catch (error) {
        console.error('Form submission error:', error);
        showAlert('An error occurred while submitting the form', 'danger');
        return { success: false, message: 'Form submission failed' };
    }
}

// Sayfa yüklendiğinde uygulamayı başlat
document.addEventListener('DOMContentLoaded', init); 