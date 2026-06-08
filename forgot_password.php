<?php
// ============================================
// FORGOT PASSWORD - COFFEE CORNER
// REDESIGNED: Premium Account Recovery Experience
// ============================================

// Aktifkan error reporting untuk debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'component/conect.php';

// Cek apakah PHPMailer ada
$phpmailer_path = 'component/PHPMailer/src/PHPMailer.php';
if (!file_exists($phpmailer_path)) {
    die("Error: PHPMailer tidak ditemukan di path: " . $phpmailer_path);
}

include 'component/PHPMailer/src/PHPMailer.php';
include 'component/PHPMailer/src/SMTP.php';
include 'component/PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

$success_msg = [];
$warning_msg = [];
$error_msg = [];
$dev_reset_link = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_request'])) {
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    
    if (empty($email)) {
        $warning_msg[] = 'Email harus diisi!';
    } else {
        // Cek apakah email terdaftar
        $check_user = $conn->prepare("SELECT user_id, name FROM `users` WHERE email = ?");
        $check_user->execute([$email]);
        
        if ($check_user->rowCount() > 0) {
            $user = $check_user->fetch(PDO::FETCH_ASSOC);
            
            // Generate token yang aman
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Simpan token ke database
            $update_token = $conn->prepare("UPDATE `users` SET reset_token = ?, reset_expires = ? WHERE email = ?");
            $update_token->execute([$token, $expires, $email]);
            
            $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
            $reset_link = $protocol . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . '/reset_password.php?token=' . $token;

            // Kirim email reset password
            $email_result = sendResetEmail($email, $user['name'], $token);
            
            if ($email_result === true) {
                $success_msg[] = 'Link reset password telah dikirim ke email Anda. Periksa inbox atau folder spam.';
            } else {
                $warning_msg[] = 'Gagal kirim email karena SMTP belum dikonfigurasi.';
                $dev_reset_link = $reset_link;
            }
        } else {
            // Pesan umum untuk keamanan
            $success_msg[] = 'Jika email terdaftar, link reset password akan dikirim.';
        }
    }
}

function sendResetEmail($email, $name, $token) {
    $mail = new PHPMailer(true);
    
    try {
        // Konfigurasi SMTP Gmail - PERHATIKAN BAGIAN INI
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        
        // ========== GANTI INI DENGAN DATA ASLI ANDA ==========
        $mail->Username = 'EMAIL_ANDA@gmail.com';     // GANTI!
        $mail->Password = 'APP_PASSWORD_ANDA';        // GANTI!
        // ====================================================
        
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );
        
        // Pengirim dan penerima
        $mail->setFrom($mail->Username, 'Coffee Corner');
        $mail->addAddress($email, $name);
        
        // Konten email
        $mail->isHTML(true);
        $mail->Subject = 'Reset Password - Coffee Corner';
        
        // Reset link
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'];
        $reset_link = $protocol . "://" . $host . "/CoffieCorner/reset_password.php?token=" . $token;
        
        $mail->Body = "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: 'Inter', Arial, sans-serif; background-color: #111111; color: #FAFAFA; }
                .container { max-width: 500px; margin: 0 auto; background-color: #1A1A1A; border-radius: 24px; overflow: hidden; border: 1px solid rgba(212, 165, 116, 0.2); }
                .header { background: linear-gradient(135deg, #3B2A22, #1A1A1A); padding: 30px 20px; text-align: center; border-bottom: 1px solid rgba(212, 165, 116, 0.2); }
                .logo { width: 50px; height: 50px; background: rgba(212, 165, 116, 0.1); border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px; border: 1px solid rgba(212, 165, 116, 0.3); }
                .content { padding: 30px; }
                .button { display: inline-block; background: linear-gradient(135deg, #D4A574, #C49A6C); color: #111111; text-decoration: none; padding: 12px 30px; border-radius: 12px; font-weight: bold; margin: 20px 0; transition: all 0.3s; }
                .button:hover { transform: translateY(-2px); box-shadow: 0 10px 25px rgba(212, 165, 116, 0.3); }
                .footer { background-color: #111111; padding: 20px; text-align: center; font-size: 11px; color: #A1A1AA; border-top: 1px solid rgba(255, 255, 255, 0.05); }
                .warning { color: #D4A574; font-size: 12px; margin-top: 20px; background: rgba(212, 165, 116, 0.05); padding: 12px; border-radius: 12px; }
                h1 { margin: 0; color: #FAFAFA; font-family: 'Poppins', sans-serif; }
                p { line-height: 1.6; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <div class='logo'>
                        ☕
                    </div>
                    <h1>Coffee Corner</h1>
                    <p style='margin: 5px 0 0; color: #D4A574; font-size: 12px;'>Premium Coffee Experience</p>
                </div>
                <div class='content'>
                    <p>Halo <strong>$name</strong>,</p>
                    <p>Kami menerima permintaan untuk mereset password akun Coffee Corner Anda.</p>
                    <p>Klik tombol di bawah ini untuk melanjutkan:</p>
                    <div style='text-align: center;'>
                        <a href='$reset_link' class='button'>Reset Password</a>
                    </div>
                    <p>Atau copy link berikut ke browser Anda:</p>
                    <p style='background-color: #111111; padding: 10px; border-radius: 12px; word-break: break-all; font-size: 12px; color: #D4A574;'>$reset_link</p>
                    <div class='warning'>
                        ⚠️ Link ini hanya berlaku selama 1 jam. Jika Anda tidak meminta reset password, abaikan email ini.
                    </div>
                </div>
                <div class='footer'>
                    <p>&copy; 2026 Coffee Corner. All rights reserved.</p>
                    <p>Jl. Kopi No. 123, Jakarta</p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        $mail->AltBody = "Halo $name,\n\nKami menerima permintaan untuk mereset password akun Coffee Corner Anda.\n\nReset link: $reset_link\n\nLink ini hanya berlaku selama 1 jam.\n\nJika Anda tidak meminta reset password, abaikan email ini.\n\n- Coffee Corner";
        
        $mail->send();
        return true;
        
    } catch (Exception $e) {
        return "Error: " . $mail->ErrorInfo;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Recovery | Coffee Corner</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <script src="https://cdn.tailwindcss.com"></script>
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        espresso: '#3B2A22',
                        gold: '#D4A574',
                        roast: '#111111',
                        surface: '#1A1A1A',
                        cream: '#FAFAFA',
                        beige: '#E8DCCB',
                    },
                    fontFamily: {
                        poppins: ['Poppins', 'sans-serif'],
                        inter: ['Inter', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    
    <style>
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }
        @keyframes pulse {
            0%, 100% { opacity: 0.6; }
            50% { opacity: 1; }
        }
        
        .animate-fade-in { animation: fadeIn 0.6s ease-out forwards; }
        .animate-slide-up { animation: slideUp 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
        .animate-float { animation: float 6s ease-in-out infinite; }
        .animate-pulse-slow { animation: pulse 3s ease-in-out infinite; }
        
        .form-input {
            width: 100%;
            padding: 1rem 1.25rem 1rem 2.75rem;
            background: #1A1A1A;
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 1rem;
            color: #FAFAFA;
            font-size: 0.875rem;
            transition: all 0.3s ease;
        }
        .form-input:focus {
            outline: none;
            border-color: #D4A574;
            box-shadow: 0 0 0 3px rgba(212, 165, 116, 0.1);
            background: #1A1A1A;
        }
        .form-input::placeholder {
            color: rgba(255, 255, 255, 0.25);
        }
        
        .glass-card {
            background: rgba(26, 26, 26, 0.8);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
        
        .gradient-border {
            background: linear-gradient(135deg, rgba(212, 165, 116, 0.2), rgba(212, 165, 116, 0.05));
        }
        
        .success-card {
            background: rgba(34, 197, 94, 0.05);
            border: 1px solid rgba(34, 197, 94, 0.2);
        }
        
        .error-card {
            background: rgba(239, 68, 68, 0.05);
            border: 1px solid rgba(239, 68, 68, 0.2);
        }
        
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: rgba(212, 165, 116, 0.3); border-radius: 10px; }
    </style>
</head>
<body class="font-inter antialiased bg-roast min-h-screen flex items-center justify-center p-6 relative overflow-hidden">
    
    <!-- ============================================ -->
    <!-- BACKGROUND DECORATIONS -->
    <!-- ============================================ -->
    <div class="absolute inset-0 z-0 overflow-hidden">
        <!-- Background Gradient -->
        <div class="absolute inset-0 bg-gradient-to-br from-espresso/30 via-roast to-roast"></div>
        
        <!-- Blur Lights -->
        <div class="absolute top-20 left-10 w-64 h-64 rounded-full bg-gold/5 blur-3xl animate-pulse-slow"></div>
        <div class="absolute bottom-20 right-10 w-80 h-80 rounded-full bg-gold/5 blur-3xl animate-pulse-slow" style="animation-delay: 2s;"></div>
        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-96 h-96 rounded-full bg-gold/3 blur-3xl"></div>
        
        <!-- Floating Coffee Beans -->
        <div class="absolute top-1/4 left-5 animate-float opacity-20">
            <i class='bx bx-coffee-bean text-4xl text-gold'></i>
        </div>
        <div class="absolute bottom-1/3 right-8 animate-float opacity-15" style="animation-delay: 1.5s;">
            <i class='bx bx-coffee-bean text-3xl text-gold'></i>
        </div>
        <div class="absolute top-2/3 left-10 animate-float opacity-10" style="animation-delay: 3s;">
            <i class='bx bx-coffee-togo text-5xl text-gold'></i>
        </div>
        
        <!-- Subtle Coffee Pattern -->
        <div class="absolute inset-0 opacity-[0.02]" style="background-image: radial-gradient(circle at 2px 2px, #D4A574 1px, transparent 1px); background-size: 40px 40px;"></div>
    </div>
    
    <!-- ============================================ -->
    <!-- MAIN RECOVERY CARD -->
    <!-- ============================================ -->
    <div class="relative z-10 w-full max-w-md animate-slide-up">
        
        <!-- Logo & Brand -->
        <div class="text-center mb-8">
            <div class="w-16 h-16 mx-auto rounded-2xl bg-gradient-to-br from-gold/20 to-gold/5 backdrop-blur-sm flex items-center justify-center border border-gold/30 shadow-xl mb-4">
                <i class='bx bx-coffee-togo text-gold text-3xl'></i>
            </div>
            <h1 class="font-poppins font-bold text-2xl text-white tracking-wide">CoffieCorner</h1>
            <p class="text-gold text-[10px] font-semibold tracking-[0.2em] uppercase mt-1">Recover Your Coffee Experience</p>
        </div>
        
        <!-- Main Card -->
        <div class="bg-surface rounded-3xl border border-white/10 overflow-hidden shadow-2xl">
            <div class="h-1 w-full bg-gradient-to-r from-gold/50 via-gold to-gold/50"></div>
            
            <div class="p-8">
                
                <!-- Header -->
                <div class="text-center mb-6">
                    <div class="w-14 h-14 mx-auto rounded-full bg-gold/10 flex items-center justify-center mb-4 border border-gold/20">
                        <i class='bx bx-key text-gold text-2xl'></i>
                    </div>
                    <h2 class="font-poppins font-bold text-2xl text-white mb-2">Forgot Password?</h2>
                    <p class="text-white/40 text-sm font-light leading-relaxed">
                        Masukkan alamat email yang terdaftar dan kami akan membantu Anda mengatur ulang password akun CoffieCorner Anda.
                    </p>
                </div>
                
                <!-- Alert Messages (DIPERTAHANKAN LOGIKANYA) -->
                <?php if (!empty($success_msg)): ?>
                    <?php foreach($success_msg as $msg): ?>
                        <div class="mb-6 success-card rounded-2xl px-5 py-4 flex items-center gap-3 animate-fade-in">
                            <div class="w-10 h-10 rounded-full bg-green-500/10 flex items-center justify-center shrink-0">
                                <i class='bx bx-check-circle text-green-400 text-xl'></i>
                            </div>
                            <span class="text-green-400 text-sm"><?= htmlspecialchars($msg); ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                
                <?php if (!empty($warning_msg)): ?>
                    <?php foreach($warning_msg as $msg): ?>
                        <div class="mb-6 bg-gold/10 border border-gold/30 rounded-2xl px-5 py-4 flex items-center gap-3 animate-fade-in">
                            <div class="w-10 h-10 rounded-full bg-gold/20 flex items-center justify-center shrink-0">
                                <i class='bx bx-info-circle text-gold text-xl'></i>
                            </div>
                            <span class="text-gold text-sm"><?= htmlspecialchars($msg); ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                
                <?php if (!empty($dev_reset_link)): ?>
                    <div class="mb-6 bg-gold/20 border border-gold rounded-2xl px-5 py-4 flex flex-col items-center gap-2 animate-fade-in text-center">
                        <span class="text-gold font-bold text-sm">[DEV MODE] Bypass Email</span>
                        <p class="text-white/60 text-xs mb-2">Karena email gagal terkirim, Anda dapat langsung mereset password melalui link ini:</p>
                        <a href="<?= htmlspecialchars($dev_reset_link) ?>" class="inline-block w-full text-center bg-gold text-espresso font-bold py-3 px-4 rounded-xl hover:bg-beige transition hover:shadow-lg shadow-gold/20">
                            Reset Password Sekarang
                        </a>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($error_msg)): ?>
                    <?php foreach($error_msg as $msg): ?>
                        <div class="mb-6 error-card rounded-2xl px-5 py-4 flex items-center gap-3 animate-fade-in">
                            <div class="w-10 h-10 rounded-full bg-red-500/10 flex items-center justify-center shrink-0">
                                <i class='bx bx-x-circle text-red-400 text-xl'></i>
                            </div>
                            <span class="text-red-400 text-sm"><?= htmlspecialchars($msg); ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                
                <!-- Recovery Form -->
                <form action="" method="post" class="space-y-6">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-white/40 mb-2">
                            <i class='bx bx-envelope mr-1 text-gold'></i> Email Address
                        </label>
                        <div class="relative">
                            <div class="absolute left-4 top-1/2 -translate-y-1/2 text-white/30">
                                <i class='bx bx-envelope text-lg'></i>
                            </div>
                            <input type="email" name="email" required 
                                class="form-input"
                                placeholder="hello@coffeecorner.com">
                        </div>
                    </div>
                    
                    <button type="submit" name="reset_request" 
                        class="w-full bg-gradient-to-r from-gold to-gold/80 hover:from-gold/90 hover:to-gold text-espresso font-poppins font-bold text-sm tracking-wide uppercase py-3.5 rounded-xl transition-all duration-300 shadow-lg shadow-gold/20 hover:shadow-xl hover:-translate-y-0.5 flex items-center justify-center gap-2">
                        <i class='bx bx-send text-lg'></i>
                        Send Reset Link
                    </button>
                </form>
                
                <!-- Security Information Card -->
                <div class="mt-6 p-4 gradient-border rounded-xl">
                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-full bg-gold/10 flex items-center justify-center shrink-0">
                            <i class='bx bx-shield-alt text-gold text-sm'></i>
                        </div>
                        <div>
                            <h4 class="text-white text-xs font-semibold mb-1">Your Security Matters</h4>
                            <p class="text-white/40 text-[10px] leading-relaxed">
                                Reset link hanya dikirim ke email terdaftar. Link memiliki masa berlaku 1 jam. 
                                Akun Anda tetap aman selama proses pemulihan.
                            </p>
                        </div>
                    </div>
                </div>
                
                <!-- Back to Login Link -->
                <div class="mt-6 text-center">
                    <a href="login.php" class="inline-flex items-center gap-2 text-white/40 hover:text-gold transition-all duration-300 text-sm group">
                        <i class='bx bx-left-arrow-alt text-lg group-hover:-translate-x-0.5 transition-transform'></i>
                        Back to Login
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Trust Indicators -->
        <div class="mt-6 flex justify-center gap-6">
            <div class="flex items-center gap-2">
                <i class='bx bx-shield-alt text-gold text-xs'></i>
                <span class="text-[9px] text-white/30 uppercase tracking-wider">Secure Recovery</span>
            </div>
            <div class="flex items-center gap-2">
                <i class='bx bx-time text-gold text-xs'></i>
                <span class="text-[9px] text-white/30 uppercase tracking-wider">1h Valid</span>
            </div>
            <div class="flex items-center gap-2">
                <i class='bx bx-lock-alt text-gold text-xs'></i>
                <span class="text-[9px] text-white/30 uppercase tracking-wider">Protected</span>
            </div>
        </div>
        
        <!-- Help Section -->
        <div class="mt-8 text-center">
            <p class="text-white/30 text-[11px]">
                Need assistance? 
                <a href="contact_us.php" class="text-gold hover:text-beige transition-colors">Contact Support</a>
            </p>
        </div>
    </div>
    
    <!-- ============================================ -->
    <!-- SCRIPTS (DIPERTAHANKAN LOGIKANYA) -->
    <!-- ============================================ -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/2.1.2/sweetalert.min.js"></script>
    
    <?php if (!empty($success_msg) && !isset($_POST['reset_request']) && false): ?>
    <script>
        swal({
            title: "Info",
            text: "<?php echo addslashes($success_msg[0]); ?>",
            icon: "success",
            button: "OK",
        }).then(() => {
            window.location.href = "login.php";
        });
    </script>
    <?php endif; ?>
    
    <?php if (!empty($warning_msg) && false): ?>
    <script>
        swal({
            title: "Peringatan!",
            text: "<?php echo addslashes($warning_msg[0]); ?>",
            icon: "warning",
            button: "OK",
        });
    </script>
    <?php endif; ?>
    
    <?php if (!empty($error_msg) && false): ?>
    <script>
        swal({
            title: "Error!",
            text: "<?php echo addslashes($error_msg[0]); ?>",
            icon: "error",
            button: "OK",
        });
    </script>
    <?php endif; ?>
    
    <?php include 'component/alert.php'; ?>
</body>
</html>