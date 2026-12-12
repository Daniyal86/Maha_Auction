<?php
// setup_admin.php
// Secure one-time admin promotion helper.
// Disabled (404) unless ADMIN_SETUP_TOKEN is explicitly configured in Vercel Environment Variables.

$configured_token = getenv('ADMIN_SETUP_TOKEN');
if (empty($configured_token) || strlen($configured_token) < 12) {
    http_response_code(404);
    echo '404 Not Found';
    exit;
}

require_once __DIR__ . '/config/db.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $provided_token = trim($_POST['token'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $new_password = $_POST['new_password'] ?? '';

    if (!hash_equals($configured_token, $provided_token)) {
        $error = 'Invalid setup token.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id, name, role FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user) {
                if (!empty($new_password)) {
                    if (strlen($new_password) < 8) {
                        $error = 'New password must be at least 8 characters.';
                    } else {
                        $hash = password_hash($new_password, PASSWORD_DEFAULT);
                        $pdo->prepare("UPDATE users SET role = 'admin', password = ? WHERE id = ?")->execute([$hash, $user['id']]);
                        $message = "Account '{$email}' promoted to admin and password updated. Now remove ADMIN_SETUP_TOKEN from Vercel Environment Variables!";
                    }
                } else {
                    $pdo->prepare("UPDATE users SET role = 'admin' WHERE id = ?")->execute([$user['id']]);
                    $message = "Account '{$email}' promoted to admin. Now remove ADMIN_SETUP_TOKEN from Vercel Environment Variables!";
                }
            } else {
                if (strlen($new_password) < 8) {
                    $error = 'Account does not exist yet. Provide a password (min 8 chars) to create it as admin.';
                } else {
                    $hash = password_hash($new_password, PASSWORD_DEFAULT);
                    $name = ucfirst(explode('@', $email)[0]);
                    $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'admin')")->execute([$name, $email, $hash]);
                    $message = "Admin account '{$email}' created! Now remove ADMIN_SETUP_TOKEN from Vercel Environment Variables!";
                }
            }
        } catch (PDOException $e) {
            $error = 'Database error: unable to update user.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>One-Time Admin Setup | MahaAuctions</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-900 min-h-screen flex items-center justify-center p-4 font-sans">
  <div class="w-full max-w-md bg-white rounded-3xl shadow-2xl p-6 sm:p-8 space-y-5">
    <div>
      <h1 class="text-xl font-black text-slate-900">One-Time Admin Setup</h1>
      <p class="text-xs text-slate-500 font-semibold mt-1">Promote an existing account or create a new admin using your Vercel <code>ADMIN_SETUP_TOKEN</code>.</p>
    </div>

    <?php if ($message): ?>
      <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">
        <?php echo htmlspecialchars($message); ?>
        <div class="mt-2">
          <a href="admin_dashboard.php" class="underline font-black">Go to Admin Dashboard &rarr;</a>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($error): ?>
      <div class="p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs font-bold">
        <?php echo htmlspecialchars($error); ?>
      </div>
    <?php endif; ?>

    <form method="POST" class="space-y-3.5">
      <div>
        <label class="block text-[11px] font-bold text-slate-600 mb-1">Setup Token (ADMIN_SETUP_TOKEN)</label>
        <input type="password" name="token" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold focus:outline-none focus:border-emerald-500">
      </div>
      <div>
        <label class="block text-[11px] font-bold text-slate-600 mb-1">Admin Email</label>
        <input type="email" name="email" required placeholder="you@example.com" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold focus:outline-none focus:border-emerald-500">
      </div>
      <div>
        <label class="block text-[11px] font-bold text-slate-600 mb-1">Password <span class="text-slate-400 font-medium">(min 8 chars; optional if email already exists)</span></label>
        <input type="password" name="new_password" placeholder="Choose a strong password" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold focus:outline-none focus:border-emerald-500">
      </div>
      <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white py-3 rounded-xl text-sm font-black shadow transition-colors">
        Set Up Admin Account
      </button>
    </form>

    <p class="text-[10px] text-slate-400 text-center font-semibold">
      After logging in, immediately delete <code>ADMIN_SETUP_TOKEN</code> from Vercel Environment Variables to disable this page.
    </p>
  </div>
</body>
</html>
