<?php
session_start();
require_once __DIR__ . '/dbcon.php';
require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// If already logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

const OTP_EXPIRY_SECONDS  = 180; // 3 minutes
const OTP_MAX_ATTEMPTS    = 5;
const OTP_RESEND_COOLDOWN = 60;  // 1 minute

$mailConfig = require __DIR__ . '/mail_config.php';

function redirectWithFlash(string $type, string $message): void
{
    $_SESSION['fp_flash'] = ['type' => $type, 'message' => $message];
    header('Location: forgot_password.php');
    exit;
}

function sendOtpEmail(array $config, string $toEmail, string $toName, string $otp): bool
{
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = $config['host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $config['username'];
        $mail->Password   = $config['password'];
        $mail->Port       = (int)$config['port'];
        $mail->SMTPSecure = ($config['encryption'] === 'tls')
            ? PHPMailer::ENCRYPTION_STARTTLS
            : PHPMailer::ENCRYPTION_SMTPS;

        $mail->setFrom($config['from_email'], $config['from_name']);
        $mail->addAddress($toEmail, $toName);

        $safeName = htmlspecialchars($toName, ENT_QUOTES, 'UTF-8');
        $safeOtp  = htmlspecialchars($otp, ENT_QUOTES, 'UTF-8');

        $mail->isHTML(true);
        $mail->Subject = 'AquaSync - Password Reset OTP';
        $mail->Body    = "
            <div style=\"font-family: 'Plus Jakarta Sans', Arial, sans-serif; max-width: 480px; margin: 0 auto; padding: 24px; border: 1px solid #e2e8f0; border-radius: 12px; background: #ffffff;\">
                <h2 style=\"color: #0284c7; margin-top: 0;\">AquaSync Password Reset</h2>
                <p style=\"color: #334155; font-size: 14px;\">Hi {$safeName},</p>
                <p style=\"color: #334155; font-size: 14px;\">Use the 6-digit One-Time Password (OTP) below to reset your AquaSync account password:</p>
                <div style=\"margin: 20px 0; padding: 14px; background: #f0f9ff; border: 1px dashed #0284c7; border-radius: 8px; text-align: center;\">
                    <span style=\"font-size: 28px; font-weight: 700; letter-spacing: 6px; color: #0f172a;\">{$safeOtp}</span>
                </div>
                <p style=\"color: #dc2626; font-size: 13px; font-weight: 600;\">This OTP is valid for 3 minutes only.</p>
                <p style=\"color: #64748b; font-size: 12px; margin-bottom: 0;\">If you did not request a password reset, you can safely ignore this email.</p>
            </div>
        ";
        $mail->AltBody = "Hi {$toName},\n\nYour AquaSync password reset OTP is: {$otp}\nThis code is valid for 3 minutes only.\n\nIf you did not request this, please ignore this email.";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('AquaSync OTP Mailer Error: ' . $mail->ErrorInfo);
        return false;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'reset_flow') {
        unset($_SESSION['fp_otp']);
        header('Location: forgot_password.php');
        exit;
    }

    if (!$db_connected || !$conn) {
        redirectWithFlash('danger', 'Database connection unavailable. Please try again later.');
    }

    if ($action === 'send_otp' || $action === 'resend_otp') {
        $email = ($action === 'resend_otp')
            ? ($_SESSION['fp_otp']['email'] ?? '')
            : trim($_POST['email'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            redirectWithFlash('danger', 'Please enter a valid email address.');
        }

        if (
            isset($_SESSION['fp_otp'])
            && $_SESSION['fp_otp']['email'] === $email
            && time() < ($_SESSION['fp_otp']['resend_available_at'] ?? 0)
        ) {
            $wait = $_SESSION['fp_otp']['resend_available_at'] - time();
            redirectWithFlash('danger', "Please wait {$wait} seconds before requesting a new OTP.");
        }

        $stmt = $conn->prepare("SELECT user_id, first_name, last_name, email FROM users WHERE email = ? LIMIT 1");
        if (!$stmt) {
            redirectWithFlash('danger', 'Unable to process request right now. Please try again.');
        }

        $stmt->bind_param("s", $email);
        $stmt->execute();
        $res = $stmt->get_result();
        $user = ($res && $res->num_rows > 0) ? $res->fetch_assoc() : null;
        $stmt->close();

        if (!$user) {
            $_SESSION['fp_swal'] = [
                'icon'  => 'error',
                'title' => 'Email Not Found',
                'text'  => 'No account was found matching this email address. Kindly reach out to the administrator to resolve this issue.',
            ];
            header('Location: forgot_password.php');
            exit;
        }

        $otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $fullName = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?: 'User';

        if (!sendOtpEmail($mailConfig, $user['email'], $fullName, $otp)) {
            redirectWithFlash('danger', 'Failed to send OTP email. Please verify your Hostinger SMTP settings.');
        }

        $_SESSION['fp_otp'] = [
            'user_id'             => (int)$user['user_id'],
            'email'               => $user['email'],
            'otp_hash'            => password_hash($otp, PASSWORD_DEFAULT),
            'expires_at'          => time() + OTP_EXPIRY_SECONDS,
            'resend_available_at' => time() + OTP_RESEND_COOLDOWN,
            'attempts'            => 0,
            'verified'            => false,
        ];

        redirectWithFlash('success', 'A 6-digit OTP has been sent to your email. It expires in 3 minutes.');
    }

    if ($action === 'verify_otp') {
        $otpData = $_SESSION['fp_otp'] ?? null;
        if (!$otpData) {
            redirectWithFlash('danger', 'No active OTP session found. Please request a new OTP.');
        }

        if (time() > ($otpData['expires_at'] ?? 0)) {
            unset($_SESSION['fp_otp']);
            redirectWithFlash('danger', 'Your OTP has expired (3-minute limit). Please request a new one.');
        }

        if (($otpData['attempts'] ?? 0) >= OTP_MAX_ATTEMPTS) {
            unset($_SESSION['fp_otp']);
            redirectWithFlash('danger', 'Too many invalid OTP attempts. Please request a new OTP.');
        }

        $otpInput = trim($_POST['otp'] ?? '');
        if (!preg_match('/^\d{6}$/', $otpInput)) {
            redirectWithFlash('danger', 'Please enter a valid 6-digit numeric OTP.');
        }

        if (!password_verify($otpInput, $otpData['otp_hash'])) {
            $_SESSION['fp_otp']['attempts']++;
            $remaining = OTP_MAX_ATTEMPTS - $_SESSION['fp_otp']['attempts'];
            if ($remaining <= 0) {
                unset($_SESSION['fp_otp']);
                redirectWithFlash('danger', 'Too many invalid OTP attempts. Please request a new OTP.');
            }
            redirectWithFlash('danger', "Invalid OTP. {$remaining} attempt(s) remaining.");
        }

        $_SESSION['fp_otp']['verified'] = true;
        $_SESSION['fp_otp']['reset_expires_at'] = time() + 300;
        redirectWithFlash('success', 'OTP verified! Please enter your new password.');
    }

    if ($action === 'reset_password') {
        $otpData = $_SESSION['fp_otp'] ?? null;
        if (!$otpData || empty($otpData['verified'])) {
            unset($_SESSION['fp_otp']);
            redirectWithFlash('danger', 'Unauthorized password reset session. Please verify your OTP first.');
        }

        if (time() > ($otpData['reset_expires_at'] ?? 0)) {
            unset($_SESSION['fp_otp']);
            redirectWithFlash('danger', 'Password reset session expired. Please request a new OTP.');
        }

        $newPassword     = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (strlen($newPassword) < 8) {
            redirectWithFlash('danger', 'New password must be at least 8 characters long.');
        }

        if ($newPassword !== $confirmPassword) {
            redirectWithFlash('danger', 'Passwords do not match. Please try again.');
        }

        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE user_id = ?");
        if (!$stmt) {
            redirectWithFlash('danger', 'Unable to update password right now. Please try again.');
        }

        $userId = (int)$otpData['user_id'];
        $stmt->bind_param("si", $hashedPassword, $userId);
        $updated = $stmt->execute();
        $stmt->close();

        if (!$updated) {
            redirectWithFlash('danger', 'Failed to update password. Please try again.');
        }

        unset($_SESSION['fp_otp']);
        $_SESSION['login_success'] = 'Your password has been reset successfully. Please sign in.';
        header('Location: login.php');
        exit;
    }
}

$flash = $_SESSION['fp_flash'] ?? null;
unset($_SESSION['fp_flash']);

$swal = $_SESSION['fp_swal'] ?? null;
unset($_SESSION['fp_swal']);

// Determine current step
$step = 'request';
$remainingSeconds = 0;
$resendCooldown = 0;
$maskedEmail = '';

if (isset($_SESSION['fp_otp'])) {
    $otpSession = $_SESSION['fp_otp'];
    if (!empty($otpSession['verified'])) {
        if (time() <= ($otpSession['reset_expires_at'] ?? 0)) {
            $step = 'reset';
        } else {
            unset($_SESSION['fp_otp']);
            $flash = ['type' => 'danger', 'message' => 'Password reset session expired. Please request a new OTP.'];
        }
    } else {
        $remainingSeconds = max(0, ($otpSession['expires_at'] ?? 0) - time());
        $resendCooldown   = max(0, ($otpSession['resend_available_at'] ?? 0) - time());
        $emailParts       = explode('@', $otpSession['email'] ?? '');
        if (count($emailParts) === 2) {
            $namePart    = $emailParts[0];
            $visible     = substr($namePart, 0, min(2, strlen($namePart)));
            $maskedEmail = $visible . str_repeat('*', max(2, strlen($namePart) - 2)) . '@' . $emailParts[1];
        }
        $step = 'verify';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - AquaSync System Panel</title>
    <!-- Favicon / Water drop icon -->
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%230284c7'><path d='M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z'/></svg>">

    <!-- Bootstrap 5 CSS -->
    <link rel="stylesheet" href="bootstrap5/css/bootstrap.min.css">

    <!-- Modular Stylesheet -->
    <link rel="stylesheet" href="css/style.css?v=<?= filemtime(__DIR__ . '/css/style.css') ?>">
    <link rel="stylesheet" href="css/forgot_password.css?v=<?= filemtime(__DIR__ . '/css/forgot_password.css') ?>">

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- SweetAlert2 (local) -->
    <script src="bootstrap5/js/sweetalert2.all.min.js"></script>
</head>
<body class="login-body login-body-minimal d-flex flex-column min-vh-100">

    <!-- TOP-LEFT SYSTEM BRAND LOGO -->
    <header class="pt-4 px-4 px-sm-5 pb-2 d-flex align-items-center">
        <a href="../index.php" class="brand-header text-decoration-none">
            <div class="brand-logo-icon">
                <svg viewBox="0 0 24 24">
                    <path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/>
                </svg>
            </div>
            <div class="brand-text-container">
                <span class="brand-title lh-1">AquaSync</span>
                <small class="text-muted" style="font-size: 0.72rem;">Smart Auto Refilling System</small>
            </div>
        </a>
    </header>

    <!-- CENTERED FLOATING FORGOT PASSWORD CARD -->
    <main class="flex-grow-1 d-flex align-items-center justify-content-center px-3 pt-3 pb-5">
        <div class="w-100" style="max-width: 420px;">
            <div class="login-floating-card">
                <div class="login-card-head">
                    <?php if ($step === 'request'): ?>
                        <h2 class="login-card-title">Forgot password?</h2>
                        <p class="login-card-subtitle">Enter your registered email to receive a 6-digit OTP</p>
                    <?php elseif ($step === 'verify'): ?>
                        <h2 class="login-card-title">Verify OTP</h2>
                        <p class="login-card-subtitle">Enter the 6-digit code sent to <strong><?= htmlspecialchars($maskedEmail) ?></strong></p>
                    <?php else: ?>
                        <h2 class="login-card-title">Reset password</h2>
                        <p class="login-card-subtitle">Create a new password for your account</p>
                    <?php endif; ?>
                </div>

                <!-- Alert messages -->
                <?php if (!empty($flash)): ?>
                    <?php
                        $alertClass = match ($flash['type']) {
                            'success' => 'alert-success',
                            'info'    => 'alert-info',
                            default   => 'alert-danger',
                        };
                    ?>
                    <div class="alert <?= $alertClass ?> py-2 px-3 rounded-3 small mb-3 d-flex align-items-center gap-2">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="flex-shrink-0">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="8" x2="12" y2="12"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                        <span><?= htmlspecialchars($flash['message']) ?></span>
                    </div>
                <?php endif; ?>

                <?php if ($step === 'request'): ?>
                    <!-- Step 1: Request OTP -->
                    <form method="POST" action="forgot_password.php" class="login-form">
                        <input type="hidden" name="action" value="send_otp">
                        <div class="login-form-group mb-4">
                            <label for="email" class="login-form-label">Email Address</label>
                            <input type="email" class="form-control login-input" id="email" name="email" placeholder="Enter your registered email" autocomplete="email" required autofocus>
                        </div>

                        <button type="submit" class="btn btn-primary login-btn-submit w-100">
                            Send OTP
                        </button>
                    </form>

                <?php elseif ($step === 'verify'): ?>
                    <!-- Step 2: Verify OTP -->
                    <div class="d-flex align-items-center justify-content-between bg-light rounded-3 px-3 py-2 mb-3 small">
                        <span class="text-secondary">OTP expires in:</span>
                        <span id="otpCountdown" class="fw-bold <?= $remainingSeconds > 0 ? 'text-black' : 'text-danger' ?>">
                            <?= sprintf('%02d:%02d', intdiv($remainingSeconds, 60), $remainingSeconds % 60) ?>
                        </span>
                    </div>

                    <form method="POST" action="forgot_password.php" id="verifyOtpForm" class="login-form">
                        <input type="hidden" name="action" value="verify_otp">
                        <input type="hidden" name="otp" id="otpHidden" value="">
                        <div class="login-form-group mb-4">
                            <label for="otp-box-0" class="login-form-label">6-Digit OTP</label>
                            <div class="otp-boxes-wrapper" id="otpBoxes">
                                <?php for ($i = 0; $i < 6; $i++): ?>
                                    <input
                                        type="text"
                                        inputmode="numeric"
                                        pattern="[0-9]"
                                        maxlength="1"
                                        class="form-control login-input otp-box"
                                        id="otp-box-<?= $i ?>"
                                        aria-label="OTP digit <?= $i + 1 ?>"
                                        autocomplete="<?= $i === 0 ? 'one-time-code' : 'off' ?>"
                                        <?= $i === 0 ? 'autofocus' : '' ?>
                                        required
                                    >
                                <?php endfor; ?>
                            </div>
                        </div>

                        <button type="submit" id="verifyOtpBtn" class="btn btn-primary login-btn-submit w-100" <?= $remainingSeconds <= 0 ? 'disabled' : '' ?>>
                            Verify OTP
                        </button>
                    </form>

                    <div class="d-flex align-items-center justify-content-between mt-3">
                        <form method="POST" action="forgot_password.php" class="m-0">
                            <input type="hidden" name="action" value="resend_otp">
                            <button type="submit" id="resendBtn" class="btn btn-link btn-sm p-0 text-decoration-none fw-medium" <?= $resendCooldown > 0 ? 'disabled' : '' ?>>
                                <?= $resendCooldown > 0 ? "Resend OTP ({$resendCooldown}s)" : 'Resend OTP' ?>
                            </button>
                        </form>
                        <form method="POST" action="forgot_password.php" class="m-0">
                            <input type="hidden" name="action" value="reset_flow">
                            <button type="submit" class="btn btn-link btn-sm p-0 text-secondary text-decoration-none">
                                Change email
                            </button>
                        </form>
                    </div>

                <?php else: ?>
                    <!-- Step 3: Reset Password -->
                    <form method="POST" action="forgot_password.php" class="login-form">
                        <input type="hidden" name="action" value="reset_password">
                        <div class="login-form-group mb-3">
                            <label for="new_password" class="login-form-label">New Password</label>
                            <div class="login-password-wrapper">
                                <input type="password" class="form-control login-input" id="new_password" name="new_password" minlength="8" placeholder="At least 8 characters" autocomplete="new-password" required autofocus>
                                <button type="button" class="login-password-toggle" onclick="toggleFieldVisibility('new_password', this)" aria-label="Toggle password visibility">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div class="login-form-group mb-4">
                            <label for="confirm_password" class="login-form-label">Confirm Password</label>
                            <div class="login-password-wrapper">
                                <input type="password" class="form-control login-input" id="confirm_password" name="confirm_password" minlength="8" placeholder="Re-enter new password" autocomplete="new-password" required>
                                <button type="button" class="login-password-toggle" onclick="toggleFieldVisibility('confirm_password', this)" aria-label="Toggle password visibility">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary login-btn-submit w-100">
                            Update Password
                        </button>
                    </form>
                <?php endif; ?>

                <div class="text-center mt-3">
                    <a href="login.php" class="small text-primary text-decoration-none fw-medium">
                        &larr; Back to Sign In
                    </a>
                </div>

                <!-- Staff Portal Divider -->
                <div class="login-card-divider mb-0">
                    <span>AQUASYNC STAFF PORTAL</span>
                </div>
            </div>
        </div>
    </main>

    <script>
        function toggleFieldVisibility(inputId, btn) {
            const input = document.getElementById(inputId);
            if (!input) return;
            const isPwd = input.type === 'password';
            input.type = isPwd ? 'text' : 'password';
            btn.setAttribute('aria-label', isPwd ? 'Hide password' : 'Show password');
            btn.setAttribute('aria-pressed', isPwd ? 'true' : 'false');
        }

        <?php if ($step === 'verify'): ?>
        (function () {
            let remaining = <?= (int)$remainingSeconds ?>;
            let resendWait = <?= (int)$resendCooldown ?>;
            const countdownEl = document.getElementById('otpCountdown');
            const verifyBtn = document.getElementById('verifyOtpBtn');
            const resendBtn = document.getElementById('resendBtn');
            const otpForm = document.getElementById('verifyOtpForm');
            const otpHidden = document.getElementById('otpHidden');
            const otpBoxes = Array.from(document.querySelectorAll('.otp-box'));

            const syncOtpHidden = () => {
                if (otpHidden) {
                    otpHidden.value = otpBoxes.map((b) => b.value).join('');
                }
            };

            otpBoxes.forEach((box, idx) => {
                box.addEventListener('input', (e) => {
                    const digits = e.target.value.replace(/\D/g, '');
                    if (!digits) {
                        e.target.value = '';
                        syncOtpHidden();
                        return;
                    }
                    if (digits.length > 1) {
                        digits.slice(0, 6 - idx).split('').forEach((ch, offset) => {
                            if (otpBoxes[idx + offset]) {
                                otpBoxes[idx + offset].value = ch;
                            }
                        });
                        const nextIdx = Math.min(idx + digits.length, otpBoxes.length - 1);
                        otpBoxes[nextIdx].focus();
                    } else {
                        e.target.value = digits;
                        if (idx < otpBoxes.length - 1) {
                            otpBoxes[idx + 1].focus();
                        }
                    }
                    syncOtpHidden();
                });

                box.addEventListener('keydown', (e) => {
                    if (e.key === 'Backspace') {
                        if (box.value === '' && idx > 0) {
                            otpBoxes[idx - 1].value = '';
                            otpBoxes[idx - 1].focus();
                            syncOtpHidden();
                            e.preventDefault();
                        }
                    } else if (e.key === 'ArrowLeft' && idx > 0) {
                        otpBoxes[idx - 1].focus();
                        e.preventDefault();
                    } else if (e.key === 'ArrowRight' && idx < otpBoxes.length - 1) {
                        otpBoxes[idx + 1].focus();
                        e.preventDefault();
                    } else if (
                        e.key.length === 1 &&
                        !/^\d$/.test(e.key) &&
                        !e.ctrlKey &&
                        !e.metaKey &&
                        !e.altKey
                    ) {
                        e.preventDefault();
                    }
                });

                box.addEventListener('paste', (e) => {
                    e.preventDefault();
                    const pasted = (e.clipboardData || window.clipboardData)
                        .getData('text')
                        .replace(/\D/g, '')
                        .slice(0, 6);
                    if (!pasted) return;
                    pasted.split('').forEach((ch, i) => {
                        if (otpBoxes[i]) otpBoxes[i].value = ch;
                    });
                    const focusIdx = Math.min(pasted.length, otpBoxes.length) - 1;
                    if (focusIdx >= 0) otpBoxes[focusIdx].focus();
                    syncOtpHidden();
                });
            });

            if (otpForm) {
                otpForm.addEventListener('submit', (e) => {
                    syncOtpHidden();
                    if (!otpHidden || !/^\d{6}$/.test(otpHidden.value)) {
                        e.preventDefault();
                        const firstEmpty = otpBoxes.find((b) => !/^\d$/.test(b.value));
                        if (firstEmpty) firstEmpty.focus();
                    }
                });
            }

            const timer = setInterval(() => {
                if (remaining > 0) {
                    remaining--;
                    const mins = String(Math.floor(remaining / 60)).padStart(2, '0');
                    const secs = String(remaining % 60).padStart(2, '0');
                    if (countdownEl) countdownEl.textContent = `${mins}:${secs}`;
                } else {
                    if (countdownEl) {
                        countdownEl.textContent = 'Expired';
                        countdownEl.classList.remove('text-black');
                        countdownEl.classList.add('text-danger');
                    }
                    if (verifyBtn) verifyBtn.disabled = true;
                }

                if (resendWait > 0) {
                    resendWait--;
                    if (resendBtn) {
                        resendBtn.textContent = resendWait > 0 ? `Resend OTP (${resendWait}s)` : 'Resend OTP';
                        if (resendWait === 0) resendBtn.disabled = false;
                    }
                }

                if (remaining <= 0 && resendWait <= 0) {
                    clearInterval(timer);
                }
            }, 1000);
        })();
        <?php endif; ?>

        <?php if (!empty($swal)): ?>
        Swal.fire({
            icon: <?= json_encode($swal['icon']) ?>,
            title: <?= json_encode($swal['title']) ?>,
            text: <?= json_encode($swal['text']) ?>,
            confirmButtonColor: '#0284c7'
        });
        <?php endif; ?>
    </script>
</body>
</html>
