<?php
// admin_dashboard.php
require_once 'config/db.php';

// Check if user is logged in and has admin role
$is_admin = isset($_SESSION['user']) && $_SESSION['user']['role'] === 'admin';

$success_msg = '';
$error_msg = '';

if ($is_admin) {
    // Handle Admin Post Requests
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // 1. Delete User
        if (isset($_POST['delete_user'])) {
            $user_id = (int)$_POST['user_id'];
            if ($user_id !== $_SESSION['user']['id']) { // Don't delete self
                try {
                    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                    $stmt->execute([$user_id]);
                    $success_msg = "User successfully removed.";
                } catch (PDOException $e) {
                    $error_msg = "Failed to delete user: " . $e->getMessage();
                }
            } else {
                $error_msg = "You cannot delete your own admin account.";
            }
        }
        
        // 2. Change User Role
        if (isset($_POST['change_role'])) {
            $user_id = (int)$_POST['user_id'];
            $new_role = trim($_POST['role']);
            if (in_array($new_role, ['buyer', 'seller', 'agent', 'admin'])) {
                try {
                    $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
                    $stmt->execute([$new_role, $user_id]);
                    $success_msg = "User role updated to " . ucfirst($new_role) . ".";
                } catch (PDOException $e) {
                    $error_msg = "Failed to update user role: " . $e->getMessage();
                }
            }
        }

        // 3. Delete Property
        if (isset($_POST['delete_property'])) {
            $property_id = trim($_POST['property_id']);
            try {
                // Fetch city_id first to decrement count
                $p_stmt = $pdo->prepare("SELECT city_id FROM properties WHERE id = ?");
                $p_stmt->execute([$property_id]);
                $p = $p_stmt->fetch();
                if ($p) {
                    $pdo->prepare("UPDATE cities SET property_count = GREATEST(0, property_count - 1) WHERE id = ?")->execute([$p['city_id']]);
                }
                
                $stmt = $pdo->prepare("DELETE FROM properties WHERE id = ?");
                $stmt->execute([$property_id]);
                $success_msg = "Property listing deleted successfully.";
            } catch (PDOException $e) {
                $error_msg = "Failed to delete property: " . $e->getMessage();
            }
        }

        // 4. Update Property Agent
        if (isset($_POST['assign_agent'])) {
            $property_id = trim($_POST['property_id']);
            $agent_id = trim($_POST['agent_id']);
            if (empty($agent_id)) $agent_id = null;
            try {
                $stmt = $pdo->prepare("UPDATE properties SET agent_id = ? WHERE id = ?");
                $stmt->execute([$agent_id, $property_id]);
                $success_msg = "Property agent assignment updated.";
            } catch (PDOException $e) {
                $error_msg = "Failed to assign agent: " . $e->getMessage();
            }
        }

        // 5. Delete Lead
        if (isset($_POST['delete_lead'])) {
            $lead_id = (int)$_POST['lead_id'];
            $type = trim($_POST['lead_type']);
            try {
                if ($type === 'site_visit') {
                    $stmt = $pdo->prepare("DELETE FROM site_visits WHERE id = ?");
                } elseif ($type === 'agent_connect') {
                    $stmt = $pdo->prepare("DELETE FROM agent_connections WHERE id = ?");
                } elseif ($type === 'consultation') {
                    $stmt = $pdo->prepare("DELETE FROM consultations WHERE id = ?");
                } else {
                    $stmt = $pdo->prepare("DELETE FROM leads WHERE id = ?");
                }
                $stmt->execute([$lead_id]);
                $success_msg = "Lead log deleted.";
            } catch (PDOException $e) {
                $error_msg = "Failed to delete lead: " . $e->getMessage();
            }
        }

        // 6. Update Lead Status
        if (isset($_POST['update_lead_status'])) {
            $visit_id = (int)$_POST['visit_id'];
            $new_status = trim($_POST['status']);
            try {
                $stmt = $pdo->prepare("UPDATE site_visits SET status = ? WHERE id = ?");
                $stmt->execute([$new_status, $visit_id]);
                $success_msg = "Inspection status updated to: " . $new_status;
            } catch (PDOException $e) {
                $error_msg = "Failed to update inspection status: " . $e->getMessage();
            }
        }

        // 7. Add Verified Agent
        if (isset($_POST['add_agent'])) {
            $id = 'agt-' . rand(100, 999);
            $name = trim($_POST['name']);
            $phone = trim($_POST['phone']);
            $email = trim($_POST['email']);
            $specialty = trim($_POST['specialty']);
            $rating = (float)$_POST['rating'] ?: 4.80;
            $image = trim($_POST['image']) ?: 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=150&q=80';

            if (!empty($name) && !empty($phone) && !empty($email)) {
                try {
                    $stmt = $pdo->prepare("INSERT INTO agents (id, name, phone, email, rating, specialty, image) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$id, $name, $phone, $email, $rating, $specialty, $image]);
                    $success_msg = "Agent '{$name}' registered successfully.";
                } catch (PDOException $e) {
                    $error_msg = "Failed to add agent: " . $e->getMessage();
                }
            } else {
                $error_msg = "Please fill in all agent fields.";
            }
        }
        
        // 8. Admin Post Property
        if (isset($_POST['submit_property'])) {
            $title = trim($_POST['title']);
            $address = trim($_POST['address']);
            $state = trim($_POST['state']) ?: 'Maharashtra';
            $district = trim($_POST['district']);
            $taluka = trim($_POST['taluka']);
            $village = trim($_POST['village']);
            $type = trim($_POST['type']);
            $category = trim($_POST['category']);
            $price = trim($_POST['price']);
            $emd = trim($_POST['emd']);
            $gov_val = trim($_POST['gov_val']);
            $details = trim($_POST['details']);

            // Find city_id from district
            $city_stmt = $pdo->prepare("SELECT id FROM cities WHERE name = ? LIMIT 1");
            $city_stmt->execute([$district]);
            $city_row = $city_stmt->fetch();
            $city_id = $city_row ? $city_row['id'] : strtolower(str_replace(' ', '-', $district));

            if (empty($title) || empty($address) || empty($district) || empty($price) || empty($details)) {
                $error_msg = 'Please complete all required fields.';
            } else {
                try {
                    $listing_id = 'MAHA-' . rand(100000, 999999);
                    $numeric_price = (int)preg_replace('/[^0-9]/', '', $price) ?: 1000000;
                    $numeric_gov_val = (int)preg_replace('/[^0-9]/', '', $gov_val) ?: ($numeric_price * 1.2);

                    $stmt = $pdo->prepare("
                        INSERT INTO properties (
                            listing_id, seller_id, title, address, city_id, type, category, 
                            reserve_price, numeric_price, emd, government_valuation, 
                            numeric_gov_valuation, details, state, district, taluka, village
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $listing_id, $_SESSION['user']['id'], $title, $address, $city_id, $type, $category, 
                        $price, $numeric_price, $emd ?: 'N/A', 
                        $gov_val ? "₹ {$gov_val}" : "₹ " . ($numeric_gov_val / 10000000) . " Cr", 
                        $numeric_gov_val, $details, $state, $district, $taluka, $village
                    ]);

                    // Update city property count
                    $pdo->prepare("UPDATE cities SET property_count = property_count + 1 WHERE id = ?")->execute([$city_id]);

                    $success_msg = 'Property successfully posted to the platform!';
                } catch (PDOException $e) {
                    $error_msg = 'Database error: ' . $e->getMessage();
                }
            }
        }

        // Update Live Visitor Activity Range Settings
        if (isset($_POST['update_live_range'])) {
            $new_min = max(1, (int)($_POST['live_users_min'] ?? 20));
            $new_max = max($new_min, (int)($_POST['live_users_max'] ?? 150));
            try {
                $pdo->exec("
                    CREATE TABLE IF NOT EXISTS `site_settings` (
                      `setting_key` VARCHAR(64) PRIMARY KEY,
                      `setting_value` TEXT NOT NULL,
                      `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                ");
                $upsert = $pdo->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
                $upsert->execute(['live_users_min', (string)$new_min]);
                $upsert->execute(['live_users_max', (string)$new_max]);
                $success_msg = "Live user activity range updated to {$new_min} – {$new_max} users.";
            } catch (PDOException $e) {
                $error_msg = 'Failed to update live user range: ' . $e->getMessage();
            }
        }

        // Update Loan Enquiry Status
        if (isset($_POST['update_loan_status'])) {
            $loan_id = (int)($_POST['loan_id'] ?? 0);
            $new_status = trim($_POST['status'] ?? 'New');
            $allowed_statuses = ['New', 'Contacted', 'In Review', 'Approved', 'Rejected'];
            if ($loan_id > 0 && in_array($new_status, $allowed_statuses, true)) {
                try {
                    $pdo->prepare("UPDATE loan_enquiries SET status = ? WHERE id = ?")->execute([$new_status, $loan_id]);
                    $success_msg = "Loan enquiry #{$loan_id} status updated to {$new_status}.";
                } catch (PDOException $e) {
                    $error_msg = 'Failed to update loan enquiry status.';
                }
            }
        }

        // Delete Loan Enquiry
        if (isset($_POST['delete_loan_enquiry'])) {
            $loan_id = (int)($_POST['loan_id'] ?? 0);
            if ($loan_id > 0) {
                try {
                    $pdo->prepare("DELETE FROM loan_enquiries WHERE id = ?")->execute([$loan_id]);
                    $success_msg = "Loan enquiry #{$loan_id} removed.";
                } catch (PDOException $e) {
                    $error_msg = 'Failed to delete loan enquiry.';
                }
            }
        }
    }

    // Fetch Live User Activity Range Settings
    $live_min = 20;
    $live_max = 150;
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `site_settings` (
              `setting_key` VARCHAR(64) PRIMARY KEY,
              `setting_value` TEXT NOT NULL,
              `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        $pdo->exec("INSERT IGNORE INTO `site_settings` (`setting_key`, `setting_value`) VALUES ('live_users_min', '20'), ('live_users_max', '150')");
        $settings_rows = $pdo->query("SELECT setting_key, setting_value FROM site_settings WHERE setting_key IN ('live_users_min', 'live_users_max')")->fetchAll(PDO::FETCH_KEY_PAIR);
        if (isset($settings_rows['live_users_min'])) $live_min = max(1, (int)$settings_rows['live_users_min']);
        if (isset($settings_rows['live_users_max'])) $live_max = max($live_min, (int)$settings_rows['live_users_max']);
    } catch (PDOException $e) {
        // Use defaults
    }

    // Fetch Loan Enquiries
    $loan_enquiries = [];
    $total_loan_enquiries = 0;
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `loan_enquiries` (
              `id` INT AUTO_INCREMENT PRIMARY KEY,
              `customer_name` VARCHAR(120) NOT NULL,
              `mobile_number` VARCHAR(20) NOT NULL,
              `email` VARCHAR(150) NOT NULL,
              `property_location` VARCHAR(255) NOT NULL,
              `estimated_value` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
              `required_loan_amount` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
              `loan_type` VARCHAR(100) NOT NULL,
              `additional_info` TEXT DEFAULT NULL,
              `status` ENUM('New', 'Contacted', 'In Review', 'Approved', 'Rejected') DEFAULT 'New',
              `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        $loan_enquiries = $pdo->query("SELECT * FROM loan_enquiries ORDER BY created_at DESC")->fetchAll();
        $total_loan_enquiries = count($loan_enquiries);
    } catch (PDOException $e) {
        // Keep empty array
    }

    // Fetch Stats
    $total_properties = $pdo->query("SELECT COUNT(*) FROM properties")->fetchColumn();
    $total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $total_visits = $pdo->query("SELECT COUNT(*) FROM site_visits")->fetchColumn();
    $total_consults = $pdo->query("SELECT COUNT(*) FROM consultations")->fetchColumn();
    $total_connections = $pdo->query("SELECT COUNT(*) FROM agent_connections")->fetchColumn();
    $total_general_leads = $pdo->query("SELECT COUNT(*) FROM leads")->fetchColumn();

    // Fetch Users
    $users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();

    // Fetch Listings
    $listings = $pdo->query("
        SELECT p.*, c.name as city_name, u.name as seller_name, u.email as seller_email 
        FROM properties p 
        JOIN cities c ON p.city_id = c.id 
        LEFT JOIN users u ON p.seller_id = u.id 
        ORDER BY p.created_at DESC
    ")->fetchAll();

    // Fetch Leads
    $visits = $pdo->query("
        SELECT v.*, p.title as property_title, p.listing_id, a.name as agent_name 
        FROM site_visits v 
        JOIN properties p ON v.property_id = p.id 
        LEFT JOIN agents a ON v.agent_id = a.id 
        ORDER BY v.created_at DESC
    ")->fetchAll();

    $connections = $pdo->query("
        SELECT c.*, a.name as agent_name 
        FROM agent_connections c 
        JOIN agents a ON c.agent_id = a.id 
        ORDER BY c.created_at DESC
    ")->fetchAll();

    $consults = $pdo->query("
        SELECT * FROM consultations ORDER BY created_at DESC
    ")->fetchAll();

    $general_leads = $pdo->query("SELECT * FROM leads ORDER BY created_at DESC")->fetchAll();

    // Fetch Agents and Cities
    $agents = $pdo->query("SELECT * FROM agents ORDER BY name ASC")->fetchAll();
    $cities = $pdo->query("SELECT * FROM cities ORDER BY name ASC")->fetchAll();
}

$hide_public_nav = $is_admin;
$hide_public_footer = $is_admin;
require_once 'includes/header.php';
?>

<?php if (!$is_admin): ?>
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
    <!-- Unauthorized locked view -->
    <div class="bg-white rounded-3xl border border-slate-200 p-8 sm:p-12 text-center max-w-md mx-auto space-y-6 shadow-xl">
      <div class="mx-auto h-16 w-16 bg-red-50 border border-red-100 rounded-2xl flex items-center justify-center text-red-500">
        <i data-lucide="shield-alert" class="h-8 w-8"></i>
      </div>
      <div>
        <h3 class="text-xl font-black text-slate-800">Admin Area Access Denied</h3>
        <p class="text-xs text-slate-500 font-semibold mt-1">This dashboard is restricted to authorized platform administrators only.</p>
      </div>
      <button onclick="openAuthModal()" class="w-full bg-slate-900 hover:bg-slate-800 text-white py-3 rounded-xl text-sm font-bold shadow-md transition-all">
        Admin Verification Login
      </button>
    </div>
</div>
<?php else: ?>
<div class="min-h-screen flex bg-slate-100">

  <!-- Mobile Sidebar Backdrop -->
  <div id="admin-sidebar-backdrop" onclick="toggleAdminSidebar(false)" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs z-40 hidden lg:hidden"></div>

  <!-- Dedicated Admin Sidebar (Fixed on desktop, slide-out drawer on mobile/tablet) -->
  <aside id="admin-sidebar" class="fixed lg:sticky top-0 left-0 z-50 h-screen w-64 bg-slate-900 text-slate-300 flex flex-col shrink-0 transform -translate-x-full lg:translate-x-0 transition-transform duration-200 ease-out shadow-2xl lg:shadow-none">
    <!-- Brand -->
    <div class="h-16 px-5 border-b border-slate-800 flex items-center justify-between">
      <div class="flex items-center space-x-2.5">
        <div class="h-9 w-9 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shadow-md">
          <i data-lucide="shield-check" class="h-5 w-5"></i>
        </div>
        <div>
          <div class="text-base font-black tracking-tight text-white leading-none">Maha<span class="text-emerald-400">Auctions</span></div>
          <div class="text-[9px] font-bold uppercase tracking-widest text-slate-400 mt-0.5">Super Admin Panel</div>
        </div>
      </div>
      <button type="button" onclick="toggleAdminSidebar(false)" class="btn-compact lg:hidden p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800" aria-label="Close sidebar">
        <i data-lucide="x" class="h-5 w-5"></i>
      </button>
    </div>

    <!-- Navigation Links -->
    <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1">
      <button type="button" onclick="switchAdminTab('stats')" class="admin-nav-btn w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold bg-emerald-600 text-white shadow-sm transition-all" data-tab="stats" data-label="Overview">
        <i data-lucide="layout-dashboard" class="h-4 w-4 shrink-0"></i>
        <span>Overview</span>
      </button>
      <button type="button" onclick="switchAdminTab('users')" class="admin-nav-btn w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold text-slate-300 hover:bg-slate-800 hover:text-white transition-all" data-tab="users" data-label="Users Registry">
        <i data-lucide="users" class="h-4 w-4 shrink-0"></i>
        <span>Users</span>
      </button>
      <button type="button" onclick="switchAdminTab('listings')" class="admin-nav-btn w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold text-slate-300 hover:bg-slate-800 hover:text-white transition-all" data-tab="listings" data-label="Properties">
        <i data-lucide="building-2" class="h-4 w-4 shrink-0"></i>
        <span>Properties</span>
      </button>
      <button type="button" onclick="switchAdminTab('add_property')" class="admin-nav-btn w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold text-slate-300 hover:bg-slate-800 hover:text-white transition-all" data-tab="add_property" data-label="Post Property">
        <i data-lucide="plus-circle" class="h-4 w-4 shrink-0"></i>
        <span>Post Property</span>
      </button>
      <button type="button" onclick="switchAdminTab('leads')" class="admin-nav-btn w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold text-slate-300 hover:bg-slate-800 hover:text-white transition-all" data-tab="leads" data-label="Leads Board">
        <i data-lucide="calendar" class="h-4 w-4 shrink-0"></i>
        <span>Leads Board</span>
      </button>
      <button type="button" onclick="switchAdminTab('loan_enquiries')" class="admin-nav-btn w-full flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl text-xs font-bold text-slate-300 hover:bg-slate-800 hover:text-white transition-all" data-tab="loan_enquiries" data-label="Loan Enquiries">
        <span class="flex items-center gap-3">
          <i data-lucide="landmark" class="h-4 w-4 shrink-0"></i>
          <span>Loan Enquiries</span>
        </span>
        <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-500/20 text-emerald-300"><?php echo $total_loan_enquiries; ?></span>
      </button>
      <button type="button" onclick="switchAdminTab('consults')" class="admin-nav-btn w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold text-slate-300 hover:bg-slate-800 hover:text-white transition-all" data-tab="consults" data-label="Consultations">
        <i data-lucide="message-square" class="h-4 w-4 shrink-0"></i>
        <span>Consultations</span>
      </button>
      <button type="button" onclick="switchAdminTab('agents')" class="admin-nav-btn w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold text-slate-300 hover:bg-slate-800 hover:text-white transition-all" data-tab="agents" data-label="Agents & Cities">
        <i data-lucide="users-2" class="h-4 w-4 shrink-0"></i>
        <span>Agents &amp; Cities</span>
      </button>
    </nav>

    <!-- Bottom Profile, Home (no logout), and Logout Buttons -->
    <div class="p-3 border-t border-slate-800 space-y-2 bg-slate-950/40">
      <div class="flex items-center gap-2.5 px-2 py-1.5">
        <div class="h-8 w-8 rounded-full bg-emerald-600 text-white font-black text-xs flex items-center justify-center shrink-0">
          <?php echo strtoupper(substr($_SESSION['user']['name'] ?? 'A', 0, 1)); ?>
        </div>
        <div class="min-w-0">
          <div class="text-xs font-black text-white truncate"><?php echo htmlspecialchars($_SESSION['user']['name']); ?></div>
          <div class="text-[10px] text-slate-400 font-semibold truncate"><?php echo htmlspecialchars($_SESSION['user']['email']); ?></div>
        </div>
      </div>

      <a href="index.php" class="w-full flex items-center justify-center gap-2 px-3 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold transition-colors">
        <i data-lucide="home" class="h-4 w-4 text-emerald-400"></i>
        <span>Go to Home Page</span>
      </a>
      <a href="logout.php" class="w-full flex items-center justify-center gap-2 px-3 py-2.5 rounded-xl bg-red-500/15 hover:bg-red-500/25 border border-red-500/30 text-red-300 text-xs font-bold transition-colors">
        <i data-lucide="log-out" class="h-4 w-4"></i>
        <span>Logout</span>
      </a>
    </div>
  </aside>

  <!-- Main Content Area -->
  <div class="flex-1 min-w-0 flex flex-col">
    <!-- Compact Sticky Top Bar -->
    <header class="sticky top-0 z-30 h-16 bg-white/95 backdrop-blur border-b border-slate-200 px-4 sm:px-6 flex items-center justify-between gap-3">
      <div class="flex items-center gap-3 min-w-0">
        <button type="button" onclick="toggleAdminSidebar(true)" class="btn-compact lg:hidden p-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700" aria-label="Open menu">
          <i data-lucide="menu" class="h-5 w-5"></i>
        </button>
        <div class="min-w-0">
          <h1 id="admin-active-title" class="text-base sm:text-xl font-black text-slate-900 tracking-tight truncate">Overview</h1>
          <p class="text-[10px] sm:text-xs text-slate-500 font-semibold truncate hidden sm:block">MahaAuctions Global Administration</p>
        </div>
      </div>

      <div class="flex items-center gap-2 shrink-0">
        <a href="index.php" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-colors" title="Visit Home Page without logging out">
          <i data-lucide="external-link" class="h-3.5 w-3.5 text-emerald-600"></i>
          <span class="hidden sm:inline">View Site</span>
        </a>
        <a href="logout.php" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-red-50 hover:bg-red-100 text-red-600 text-xs font-bold transition-colors" title="Logout">
          <i data-lucide="log-out" class="h-3.5 w-3.5"></i>
          <span class="hidden sm:inline">Logout</span>
        </a>
      </div>
    </header>

    <!-- Scrollable Dashboard Body -->
    <main class="flex-1 p-4 sm:p-6 lg:p-8 space-y-6 max-w-full overflow-x-hidden">

    <!-- Feedback messages -->
    <?php if (!empty($success_msg)): ?>
      <div class="bg-emerald-50 border border-emerald-200 text-premium-emerald px-4 py-3 rounded-2xl text-xs font-bold flex items-center space-x-2">
        <i data-lucide="check-circle" class="h-5 w-5"></i>
        <span><?php echo htmlspecialchars($success_msg); ?></span>
      </div>
    <?php endif; ?>
    <?php if (!empty($error_msg)): ?>
      <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-2xl text-xs font-bold flex items-center space-x-2">
        <i data-lucide="alert-circle" class="h-5 w-5"></i>
        <span><?php echo htmlspecialchars($error_msg); ?></span>
      </div>
    <?php endif; ?>

    <!-- ==================== TABS CONTAINER ==================== -->
    
    <!-- TAB 1: OVERVIEW STATS -->
    <div id="tab-stats" class="admin-tab-content space-y-8">
      <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 sm:gap-4">
        <!-- Card 1 -->
        <div class="bg-white border border-slate-200 rounded-3xl p-5 shadow-sm space-y-3">
          <div class="h-9 w-9 bg-emerald-50 text-premium-emerald rounded-xl flex items-center justify-center">
            <i data-lucide="home" class="h-5 w-5"></i>
          </div>
          <div>
            <span class="block text-[10px] text-slate-400 font-bold uppercase tracking-wider">Properties</span>
            <span class="text-2xl font-black text-slate-800"><?php echo $total_properties; ?></span>
          </div>
        </div>
        <!-- Card 2 -->
        <div class="bg-white border border-slate-200 rounded-3xl p-5 shadow-sm space-y-3">
          <div class="h-9 w-9 bg-blue-50 text-blue-500 rounded-xl flex items-center justify-center">
            <i data-lucide="users" class="h-5 w-5"></i>
          </div>
          <div>
            <span class="block text-[10px] text-slate-400 font-bold uppercase tracking-wider">Users</span>
            <span class="text-2xl font-black text-slate-800"><?php echo $total_users; ?></span>
          </div>
        </div>
        <!-- Card 3 -->
        <div class="bg-white border border-slate-200 rounded-3xl p-5 shadow-sm space-y-3">
          <div class="h-9 w-9 bg-purple-50 text-purple-500 rounded-xl flex items-center justify-center">
            <i data-lucide="calendar" class="h-5 w-5"></i>
          </div>
          <div>
            <span class="block text-[10px] text-slate-400 font-bold uppercase tracking-wider">Site Visits</span>
            <span class="text-2xl font-black text-slate-800"><?php echo $total_visits; ?></span>
          </div>
        </div>
        <!-- Card 4 -->
        <div class="bg-white border border-slate-200 rounded-3xl p-5 shadow-sm space-y-3">
          <div class="h-9 w-9 bg-amber-50 text-amber-500 rounded-xl flex items-center justify-center">
            <i data-lucide="gavel" class="h-5 w-5"></i>
          </div>
          <div>
            <span class="block text-[10px] text-slate-400 font-bold uppercase tracking-wider">Consultations</span>
            <span class="text-2xl font-black text-slate-800"><?php echo $total_consults; ?></span>
          </div>
        </div>
        <!-- Card 5 -->
        <div class="bg-white border border-slate-200 rounded-3xl p-5 shadow-sm space-y-3">
          <div class="h-9 w-9 bg-rose-50 text-rose-500 rounded-xl flex items-center justify-center">
            <i data-lucide="message-square" class="h-5 w-5"></i>
          </div>
          <div>
            <span class="block text-[10px] text-slate-400 font-bold uppercase tracking-wider">Agent Queries</span>
            <span class="text-2xl font-black text-slate-800"><?php echo $total_connections; ?></span>
          </div>
        </div>
        <!-- Card 6 -->
        <div class="bg-white border border-slate-200 rounded-3xl p-5 shadow-sm space-y-3">
          <div class="h-9 w-9 bg-cyan-50 text-cyan-500 rounded-xl flex items-center justify-center">
            <i data-lucide="mail" class="h-5 w-5"></i>
          </div>
          <div>
            <span class="block text-[10px] text-slate-400 font-bold uppercase tracking-wider">Brochure leads</span>
            <span class="text-2xl font-black text-slate-800"><?php echo $total_general_leads; ?></span>
          </div>
        </div>
      </div>

      <!-- Live Visitor Activity Range Control -->
      <div class="bg-white border border-slate-200 rounded-3xl p-5 sm:p-6 shadow-sm">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
          <div class="flex items-start gap-3">
            <div class="h-10 w-10 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-600 flex items-center justify-center shrink-0">
              <i data-lucide="activity" class="h-5 w-5"></i>
            </div>
            <div>
              <h3 class="text-sm sm:text-base font-black text-slate-900">Live Visitor Counter Range</h3>
              <p class="text-xs text-slate-500 font-semibold">Set the minimum and maximum active user count shown on the website live activity indicator (default: 20 – 150).</p>
            </div>
          </div>
          <form method="POST" class="flex flex-wrap sm:flex-nowrap items-end gap-2.5">
            <input type="hidden" name="update_live_range" value="1">
            <div>
              <label class="block text-[10px] font-extrabold uppercase tracking-wider text-slate-400 mb-1">Min Users</label>
              <input type="number" name="live_users_min" min="1" max="10000" required value="<?php echo (int)$live_min; ?>" class="w-24 px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-black text-slate-800 focus:outline-none focus:border-emerald-500">
            </div>
            <div>
              <label class="block text-[10px] font-extrabold uppercase tracking-wider text-slate-400 mb-1">Max Users</label>
              <input type="number" name="live_users_max" min="1" max="10000" required value="<?php echo (int)$live_max; ?>" class="w-24 px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-black text-slate-800 focus:outline-none focus:border-emerald-500">
            </div>
            <button type="submit" class="btn-compact h-9 px-4 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-extrabold shadow-sm transition-colors inline-flex items-center gap-1.5">
              <i data-lucide="save" class="h-3.5 w-3.5"></i>
              <span>Save Range</span>
            </button>
          </form>
        </div>
      </div>

      <!-- Quick Summary Tables -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <!-- Recent Users Quick View -->
        <div class="bg-white border border-slate-200 rounded-3xl overflow-hidden shadow-sm">
          <div class="px-6 py-4 bg-slate-50 border-b border-slate-100 flex justify-between items-center">
            <h3 class="text-xs font-black uppercase text-slate-800 tracking-wider">Recent Users Registry</h3>
            <button onclick="switchAdminTab('users')" class="text-[10px] font-bold text-premium-emerald hover:underline">View All</button>
          </div>
          <div class="p-6 divide-y divide-slate-100 max-h-[300px] overflow-y-auto">
            <?php foreach (array_slice($users, 0, 5) as $u): ?>
              <div class="py-2.5 flex justify-between items-center text-xs">
                <div class="flex items-center space-x-3">
                  <img src="<?php echo htmlspecialchars($u['avatar'] ?: 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?auto=format&fit=crop&w=80&q=80'); ?>" class="h-8 w-8 rounded-full">
                  <div>
                    <div class="font-bold text-slate-800"><?php echo htmlspecialchars($u['name']); ?></div>
                    <div class="text-[10px] text-slate-400"><?php echo htmlspecialchars($u['email']); ?></div>
                  </div>
                </div>
                <span class="px-2 py-0.5 rounded text-[9px] font-bold uppercase <?php 
                  echo $u['role'] === 'admin' ? 'bg-red-50 text-red-600' : ($u['role'] === 'seller' ? 'bg-emerald-50 text-premium-emerald' : 'bg-slate-100 text-slate-600');
                ?>"><?php echo htmlspecialchars($u['role']); ?></span>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Recent Inspections View -->
        <div class="bg-white border border-slate-200 rounded-3xl overflow-hidden shadow-sm">
          <div class="px-6 py-4 bg-slate-50 border-b border-slate-100 flex justify-between items-center">
            <h3 class="text-xs font-black uppercase text-slate-800 tracking-wider">Recent Site Inspection Leads</h3>
            <button onclick="switchAdminTab('leads')" class="text-[10px] font-bold text-premium-emerald hover:underline">View All</button>
          </div>
          <div class="p-6 divide-y divide-slate-100 max-h-[300px] overflow-y-auto">
            <?php if (count($visits) === 0): ?>
              <div class="p-6 text-center text-slate-400 font-semibold text-xs">No site visits scheduled yet.</div>
            <?php else: ?>
              <?php foreach (array_slice($visits, 0, 5) as $v): ?>
                <div class="py-2.5 flex justify-between items-center text-xs">
                  <div>
                    <div class="font-bold text-slate-800"><?php echo htmlspecialchars($v['property_title']); ?></div>
                    <div class="text-[10px] text-slate-400">Date: <?php echo date('d M Y', strtotime($v['visit_date'])); ?> | Phone: <?php echo htmlspecialchars($v['phone']); ?></div>
                  </div>
                  <span class="px-2 py-0.5 rounded text-[9px] font-bold uppercase <?php 
                    echo $v['status'] === 'Confirmed' ? 'bg-emerald-50 text-premium-emerald' : ($v['status'] === 'Cancelled' ? 'bg-red-50 text-red-500' : 'bg-amber-50 text-amber-600');
                  ?>"><?php echo htmlspecialchars($v['status']); ?></span>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>

    <!-- TAB 2: USERS MANAGER -->
    <div id="tab-users" class="admin-tab-content hidden bg-white border border-slate-200 rounded-3xl overflow-hidden shadow-sm">
      <div class="px-6 py-4 bg-slate-50 border-b border-slate-100">
        <h3 class="text-sm font-black text-slate-800">User Accounts Management</h3>
      </div>
      <div class="responsive-table-wrapper">
        <table class="w-full text-left border-collapse min-w-[700px]">
          <thead>
            <tr class="bg-slate-50/50 border-b border-slate-200 text-slate-400 text-[9px] font-extrabold uppercase tracking-wider">
              <th class="px-6 py-3">User Profile</th>
              <th class="px-6 py-3">Email Address</th>
              <th class="px-6 py-3">Current Role</th>
              <th class="px-6 py-3">Subscription / KYC</th>
              <th class="px-6 py-3">Registered At</th>
              <th class="px-6 py-3 text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 text-xs font-semibold text-slate-700">
            <?php foreach ($users as $u): ?>
              <tr class="hover:bg-slate-50/50">
                <td class="px-6 py-3 flex items-center space-x-3">
                  <img src="<?php echo htmlspecialchars($u['avatar'] ?: 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?auto=format&fit=crop&w=80&q=80'); ?>" class="h-9 w-9 rounded-full border border-slate-100 shadow-sm shrink-0">
                  <span class="font-bold text-slate-800"><?php echo htmlspecialchars($u['name']); ?></span>
                </td>
                <td class="px-6 py-3 text-slate-500"><?php echo htmlspecialchars($u['email']); ?></td>
                <td class="px-6 py-3">
                  <form method="POST" action="admin_dashboard.php" class="flex items-center space-x-2">
                    <input type="hidden" name="change_role" value="1">
                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                    <select name="role" onchange="this.form.submit()" class="bg-slate-50 border border-slate-200 rounded px-2 py-1 text-[11px] font-bold text-slate-600 focus:outline-none">
                      <option value="buyer" <?php echo $u['role'] === 'buyer' ? 'selected' : ''; ?>>Buyer</option>
                      <option value="seller" <?php echo $u['role'] === 'seller' ? 'selected' : ''; ?>>Seller</option>
                      <option value="lawyer" <?php echo $u['role'] === 'lawyer' ? 'selected' : ''; ?>>Lawyer</option>
                      <option value="agent" <?php echo $u['role'] === 'agent' ? 'selected' : ''; ?>>Agent</option>
                      <option value="admin" <?php echo $u['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                    </select>
                  </form>
                </td>
                <td class="px-6 py-3">
                  <?php if ($u['role'] === 'seller'): ?>
                    <div class="flex items-center space-x-2">
                      <span class="px-2 py-0.5 rounded text-[9px] font-bold uppercase bg-amber-50 text-amber-600">Pending KYC</span>
                      <button class="text-[10px] text-premium-emerald hover:underline font-bold" onclick="alert('Subscription approval logic would execute here for seller KYC.')">Approve</button>
                    </div>
                  <?php elseif ($u['role'] === 'lawyer'): ?>
                    <span class="px-2 py-0.5 rounded text-[9px] font-bold uppercase bg-emerald-50 text-premium-emerald">Verified</span>
                  <?php else: ?>
                    <span class="text-[10px] text-slate-400 font-semibold">N/A</span>
                  <?php endif; ?>
                </td>
                <td class="px-6 py-3 text-slate-400 text-[10px]"><?php echo date('d M Y H:i', strtotime($u['created_at'])); ?></td>
                <td class="px-6 py-3 text-right">
                  <form method="POST" action="admin_dashboard.php" onsubmit="return confirm('Are you sure you want to permanently delete this user?');">
                    <input type="hidden" name="delete_user" value="1">
                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                    <button type="submit" class="text-red-500 hover:text-red-700 font-bold hover:underline p-1 <?php echo $u['id'] === $_SESSION['user']['id'] ? 'opacity-30 cursor-not-allowed' : ''; ?>" <?php echo $u['id'] === $_SESSION['user']['id'] ? 'disabled' : ''; ?>>
                      Delete
                    </button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- TAB 3: LISTINGS MANAGER -->
    <div id="tab-listings" class="admin-tab-content hidden bg-white border border-slate-200 rounded-3xl overflow-hidden shadow-sm">
      <div class="px-6 py-4 bg-slate-50 border-b border-slate-100 flex justify-between items-center">
        <h3 class="text-sm font-black text-slate-800">Global Property Directory</h3>
      </div>
      <div class="responsive-table-wrapper">
        <table class="w-full text-left border-collapse min-w-[800px]">
          <thead>
            <tr class="bg-slate-50/50 border-b border-slate-200 text-slate-400 text-[9px] font-extrabold uppercase tracking-wider">
              <th class="px-6 py-3">Property details</th>
              <th class="px-6 py-3">Location & Type</th>
              <th class="px-6 py-3">Price Specification</th>
              <th class="px-6 py-3">Seller / Owner</th>
              <th class="px-6 py-3">Assigned Agent</th>
              <th class="px-6 py-3 text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 text-xs font-semibold text-slate-700">
            <?php foreach ($listings as $l): ?>
              <tr class="hover:bg-slate-50/50">
                <td class="px-6 py-3 flex items-center space-x-3">
                  <img src="<?php echo htmlspecialchars($l['image']); ?>" class="h-10 w-10 rounded-xl object-cover shrink-0">
                  <div>
                    <div class="font-bold text-slate-800 line-clamp-1 max-w-[200px]"><?php echo htmlspecialchars($l['title']); ?></div>
                    <div class="text-[9px] text-slate-400 mt-0.5"><?php echo htmlspecialchars($l['listing_id']); ?></div>
                  </div>
                </td>
                <td class="px-6 py-3">
                  <div class="font-bold text-slate-800"><?php echo htmlspecialchars($l['city_name']); ?></div>
                  <div class="text-[9px] text-slate-500 font-bold bg-slate-100 rounded px-1.5 py-0.5 mt-0.5 inline-block uppercase"><?php echo htmlspecialchars($l['type']); ?> • <?php echo htmlspecialchars($l['category']); ?></div>
                </td>
                <td class="px-6 py-3">
                  <div class="font-bold text-slate-800"><?php echo htmlspecialchars($l['reserve_price']); ?></div>
                  <div class="text-[9px] text-slate-400">EMD: <?php echo htmlspecialchars($l['emd']); ?></div>
                </td>
                <td class="px-6 py-3">
                  <div class="font-bold text-slate-800"><?php echo htmlspecialchars($l['seller_name'] ?: 'System'); ?></div>
                  <div class="text-[10px] text-slate-400"><?php echo htmlspecialchars($l['seller_email'] ?: 'admin@mahaauctions.com'); ?></div>
                </td>
                <td class="px-6 py-3">
                  <form method="POST" action="admin_dashboard.php">
                    <input type="hidden" name="assign_agent" value="1">
                    <input type="hidden" name="property_id" value="<?php echo $l['id']; ?>">
                    <select name="agent_id" onchange="this.form.submit()" class="bg-slate-50 border border-slate-200 rounded px-2 py-1 text-[11px] font-semibold text-slate-600 focus:outline-none">
                      <option value="">No Agent</option>
                      <?php foreach ($agents as $a): ?>
                        <option value="<?php echo $a['id']; ?>" <?php echo $l['agent_id'] === $a['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($a['name']); ?></option>
                      <?php endforeach; ?>
                    </select>
                  </form>
                </td>
                <td class="px-6 py-3 text-right">
                  <div class="flex items-center justify-end space-x-3">
                    <a href="property.php?id=<?php echo htmlspecialchars($l['id']); ?>" target="_blank" class="text-premium-emerald hover:underline font-bold p-1">View</a>
                    <form method="POST" action="admin_dashboard.php" onsubmit="return confirm('Are you sure you want to delete this property listing? This cannot be undone.');">
                      <input type="hidden" name="delete_property" value="1">
                      <input type="hidden" name="property_id" value="<?php echo $l['id']; ?>">
                      <button type="submit" class="text-red-500 hover:text-red-700 font-bold hover:underline p-1">Delete</button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- TAB 4: LEADS MANAGER -->
    <div id="tab-leads" class="admin-tab-content hidden space-y-8">
      
      <!-- Site Visits Log -->
      <div class="bg-white border border-slate-200 rounded-3xl overflow-hidden shadow-sm">
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-100">
          <h3 class="text-sm font-black text-slate-800">Physical & Symbolic Site Inspection Schedules</h3>
        </div>
        <div class="responsive-table-wrapper">
          <table class="w-full text-left border-collapse min-w-[600px]">
            <thead>
              <tr class="bg-slate-50/50 border-b border-slate-200 text-slate-400 text-[9px] font-extrabold uppercase tracking-wider">
                <th class="px-6 py-3">Property</th>
                <th class="px-6 py-3">Inspection Date</th>
                <th class="px-6 py-3">Time Slot</th>
                <th class="px-6 py-3">Client Phone</th>
                <th class="px-6 py-3">Assigned Inspector</th>
                <th class="px-6 py-3">Status</th>
                <th class="px-6 py-3 text-right">Action</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs font-semibold text-slate-700">
              <?php foreach ($visits as $v): ?>
                <tr class="hover:bg-slate-50/50">
                  <td class="px-6 py-3">
                    <div class="font-bold text-slate-800 line-clamp-1 max-w-[200px]"><?php echo htmlspecialchars($v['property_title']); ?></div>
                    <div class="text-[9px] text-slate-400 mt-0.5"><?php echo htmlspecialchars($v['listing_id']); ?></div>
                  </td>
                  <td class="px-6 py-3"><?php echo date('d M Y', strtotime($v['visit_date'])); ?></td>
                  <td class="px-6 py-3 text-slate-500"><?php echo htmlspecialchars($v['time_slot']); ?></td>
                  <td class="px-6 py-3 font-bold text-slate-600"><?php echo htmlspecialchars($v['phone']); ?></td>
                  <td class="px-6 py-3 text-premium-emerald"><?php echo htmlspecialchars($v['agent_name'] ?: 'System'); ?></td>
                  <td class="px-6 py-3">
                    <form method="POST" action="admin_dashboard.php">
                      <input type="hidden" name="update_lead_status" value="1">
                      <input type="hidden" name="visit_id" value="<?php echo $v['id']; ?>">
                      <select name="status" onchange="this.form.submit()" class="bg-slate-50 border border-slate-200 rounded px-2 py-0.5 text-[10px] font-bold text-slate-600 focus:outline-none">
                        <option value="Pending" <?php echo $v['status'] === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="Confirmed" <?php echo $v['status'] === 'Confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                        <option value="Completed" <?php echo $v['status'] === 'Completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="Cancelled" <?php echo $v['status'] === 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                      </select>
                    </form>
                  </td>
                  <td class="px-6 py-3 text-right">
                    <form method="POST" action="admin_dashboard.php" onsubmit="return confirm('Delete inspection log?');">
                      <input type="hidden" name="delete_lead" value="1">
                      <input type="hidden" name="lead_type" value="site_visit">
                      <input type="hidden" name="lead_id" value="<?php echo $v['id']; ?>">
                      <button type="submit" class="text-red-500 hover:text-red-700 font-bold hover:underline p-1">Delete</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- General Inbound leads & agent messages -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        
        <!-- Agent Connections -->
        <div class="bg-white border border-slate-200 rounded-3xl overflow-hidden shadow-sm">
          <div class="px-6 py-4 bg-slate-50 border-b border-slate-100">
            <h3 class="text-xs font-black uppercase text-slate-800 tracking-wider">Partner Agent Message Inquiries</h3>
          </div>
          <div class="responsive-table-wrapper">
            <table class="w-full text-left border-collapse">
              <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-slate-400 text-[9px] font-extrabold uppercase tracking-wider">
                  <th class="px-6 py-3">Sender Details</th>
                  <th class="px-6 py-3">Target Agent</th>
                  <th class="px-6 py-3">Inbound Query</th>
                  <th class="px-6 py-3 text-right">Action</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 text-xs font-semibold text-slate-700">
                <?php foreach ($connections as $c): ?>
                  <tr class="hover:bg-slate-50/50">
                    <td class="px-6 py-3">
                      <div class="font-bold text-slate-800"><?php echo htmlspecialchars($c['name']); ?></div>
                      <div class="text-[10px] text-slate-400"><?php echo htmlspecialchars($c['phone']); ?></div>
                    </td>
                    <td class="px-6 py-3 text-premium-emerald"><?php echo htmlspecialchars($c['agent_name']); ?></td>
                    <td class="px-6 py-3 text-slate-500 max-w-[150px] truncate" title="<?php echo htmlspecialchars($c['message']); ?>"><?php echo htmlspecialchars($c['message']); ?></td>
                    <td class="px-6 py-3 text-right">
                      <form method="POST" action="admin_dashboard.php" onsubmit="return confirm('Delete agent connection query?');">
                        <input type="hidden" name="delete_lead" value="1">
                        <input type="hidden" name="lead_type" value="agent_connect">
                        <input type="hidden" name="lead_id" value="<?php echo $c['id']; ?>">
                        <button type="submit" class="text-red-500 hover:text-red-700 font-bold hover:underline p-1">Delete</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- General Campaigns Leads -->
        <div class="bg-white border border-slate-200 rounded-3xl overflow-hidden shadow-sm">
          <div class="px-6 py-4 bg-slate-50 border-b border-slate-100">
            <h3 class="text-xs font-black uppercase text-slate-800 tracking-wider">Free Trials & Brochure Download Submissions</h3>
          </div>
          <div class="responsive-table-wrapper">
            <table class="w-full text-left border-collapse">
              <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-slate-400 text-[9px] font-extrabold uppercase tracking-wider">
                  <th class="px-6 py-3">Client</th>
                  <th class="px-6 py-3">Campaign Channel</th>
                  <th class="px-6 py-3">Submitted At</th>
                  <th class="px-6 py-3 text-right">Action</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 text-xs font-semibold text-slate-700">
                <?php foreach ($general_leads as $gl): ?>
                  <tr class="hover:bg-slate-50/50">
                    <td class="px-6 py-3">
                      <div class="font-bold text-slate-800"><?php echo htmlspecialchars($gl['name']); ?></div>
                      <div class="text-[10px] text-slate-400"><?php echo htmlspecialchars($gl['email']); ?></div>
                    </td>
                    <td class="px-6 py-3"><span class="bg-cyan-50 text-cyan-600 rounded px-1.5 py-0.5 text-[9px] font-bold uppercase"><?php echo htmlspecialchars($gl['campaign']); ?></span></td>
                    <td class="px-6 py-3 text-slate-400 text-[10px]"><?php echo date('d M Y', strtotime($gl['created_at'])); ?></td>
                    <td class="px-6 py-3 text-right">
                      <form method="POST" action="admin_dashboard.php" onsubmit="return confirm('Delete lead entry?');">
                        <input type="hidden" name="delete_lead" value="1">
                        <input type="hidden" name="lead_type" value="general">
                        <input type="hidden" name="lead_id" value="<?php echo $gl['id']; ?>">
                        <button type="submit" class="text-red-500 hover:text-red-700 font-bold hover:underline p-1">Delete</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- TAB 5: LEGAL CONSULTATIONS -->
    <div id="tab-consults" class="admin-tab-content hidden bg-white border border-slate-200 rounded-3xl overflow-hidden shadow-sm">
      <div class="px-6 py-4 bg-slate-50 border-b border-slate-100">
        <h3 class="text-sm font-black text-slate-800">Legal Advocates Consulting Bookings</h3>
      </div>
      <div class="responsive-table-wrapper">
        <table class="w-full text-left border-collapse">
          <thead>
            <tr class="bg-slate-50 border-b border-slate-200 text-slate-400 text-[9px] font-extrabold uppercase tracking-wider">
              <th class="px-6 py-3">Consulting Client</th>
              <th class="px-6 py-3">Requested Advocate</th>
              <th class="px-6 py-3">Meeting Topic</th>
              <th class="px-6 py-3">Scheduled Date</th>
              <th class="px-6 py-3">Submitted At</th>
              <th class="px-6 py-3 text-right">Action</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 text-xs font-semibold text-slate-700">
            <?php foreach ($consults as $cs): ?>
              <tr class="hover:bg-slate-50/50">
                <td class="px-6 py-3">
                  <div class="font-bold text-slate-800"><?php echo htmlspecialchars($cs['name']); ?></div>
                  <div class="text-[10px] text-slate-400"><?php echo htmlspecialchars($cs['email']); ?></div>
                </td>
                <td class="px-6 py-3 text-premium-emerald font-bold"><?php 
                  $adv_name = 'Adv. Sayali Patil';
                  if ($cs['advocate_id'] === 'adv-2') $adv_name = 'Adv. Altamash Khan';
                  if ($cs['advocate_id'] === 'adv-3') $adv_name = 'Adv. Rajendra Mane';
                  echo $adv_name; 
                ?></td>
                <td class="px-6 py-3 text-slate-600 font-bold"><?php echo htmlspecialchars($cs['topic']); ?></td>
                <td class="px-6 py-3 font-bold text-slate-700"><?php echo date('d M Y', strtotime($cs['booking_date'])); ?></td>
                <td class="px-6 py-3 text-slate-400 text-[10px]"><?php echo date('d M Y', strtotime($cs['created_at'])); ?></td>
                <td class="px-6 py-3 text-right">
                  <form method="POST" action="admin_dashboard.php" onsubmit="return confirm('Delete consultation booking record?');">
                    <input type="hidden" name="delete_lead" value="1">
                    <input type="hidden" name="lead_type" value="consultation">
                    <input type="hidden" name="lead_id" value="<?php echo $cs['id']; ?>">
                    <button type="submit" class="text-red-500 hover:text-red-700 font-bold hover:underline p-1">Delete</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- TAB 6: AGENTS & CITIES CONFIG -->
    <div id="tab-agents" class="admin-tab-content hidden">
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
      
      <!-- List & Add Agents Form -->
      <div class="bg-white border border-slate-200 rounded-3xl p-6 space-y-6 shadow-sm">
        <div>
          <h3 class="text-sm font-black text-slate-800 flex items-center space-x-2">
            <i data-lucide="user-plus" class="h-4.5 w-4.5 text-premium-emerald"></i>
            <span>Register Verified Agent</span>
          </h3>
          <p class="text-[10px] text-slate-400 font-semibold mt-1">Enroll partner DM statutory agents in the directory catalog.</p>
        </div>
        <form method="POST" action="admin_dashboard.php" class="space-y-4">
          <input type="hidden" name="add_agent" value="1">
          <div>
            <label class="block text-[9px] font-extrabold uppercase tracking-wider text-slate-400 mb-1">Agent Full Name</label>
            <input type="text" name="name" required placeholder="e.g. Ramesh Kadam" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-premium-emerald font-semibold">
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-[9px] font-extrabold uppercase tracking-wider text-slate-400 mb-1">Phone Number</label>
              <input type="text" name="phone" required placeholder="+91 99000 00000" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-premium-emerald font-semibold">
            </div>
            <div>
              <label class="block text-[9px] font-extrabold uppercase tracking-wider text-slate-400 mb-1">Email Address</label>
              <input type="email" name="email" required placeholder="name@mahaauctions.com" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-premium-emerald font-semibold">
            </div>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-[9px] font-extrabold uppercase tracking-wider text-slate-400 mb-1">Specialty Sector</label>
              <select name="specialty" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-premium-emerald font-semibold text-slate-600">
                <option value="Bank Auctions">Bank Auctions</option>
                <option value="Premium Rentals">Premium Rentals</option>
                <option value="Heavy Deposit">Heavy Deposit</option>
                <option value="Commercial properties">Commercial properties</option>
              </select>
            </div>
            <div>
              <label class="block text-[9px] font-extrabold uppercase tracking-wider text-slate-400 mb-1">Initial Rating</label>
              <input type="number" step="0.1" min="1" max="5" name="rating" placeholder="4.8" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-premium-emerald font-semibold">
            </div>
          </div>
          <div>
            <label class="block text-[9px] font-extrabold uppercase tracking-wider text-slate-400 mb-1">Avatar Image URL</label>
            <input type="text" name="image" placeholder="https://unsplash.com/... (Optional)" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-premium-emerald font-semibold">
          </div>
          <button type="submit" class="w-full bg-premium-emerald hover:bg-premium-emeraldHover text-white py-2.5 rounded-xl text-xs font-extrabold shadow-md transition-all">
            Enroll Verified Agent
          </button>
        </form>
      </div>

      <!-- Agent Directory List -->
      <div class="lg:col-span-2 bg-white border border-slate-200 rounded-3xl overflow-hidden shadow-sm">
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-100">
          <h3 class="text-sm font-black text-slate-800">Verified Agents Catalog</h3>
        </div>
        <div class="divide-y divide-slate-100 p-6">
          <?php foreach ($agents as $a): ?>
            <div class="py-4 flex justify-between items-center text-xs">
              <div class="flex items-center space-x-4">
                <img src="<?php echo htmlspecialchars($a['image']); ?>" class="h-10 w-10 rounded-full object-cover border border-slate-100">
                <div>
                  <h4 class="font-bold text-slate-800"><?php echo htmlspecialchars($a['name']); ?></h4>
                  <p class="text-[10px] text-slate-400"><?php echo htmlspecialchars($a['email']); ?> | <?php echo htmlspecialchars($a['phone']); ?></p>
                  <p class="text-[9px] text-slate-500 font-bold bg-slate-100 rounded px-1.5 py-0.5 mt-1 inline-block uppercase"><?php echo htmlspecialchars($a['specialty']); ?></p>
                </div>
              </div>
              <div class="text-right flex items-center space-x-2">
                <span class="inline-flex items-center space-x-0.5 text-amber-500 font-bold bg-amber-50 px-2 py-1 rounded">
                  <i data-lucide="star" class="h-3 w-3 fill-amber-500"></i>
                  <span><?php echo number_format($a['rating'], 2); ?></span>
                </span>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
      </div><!-- End inner grid (tab-agents) -->
    </div>

    <!-- TAB 7: POST PROPERTY -->
    <div id="tab-add_property" class="admin-tab-content hidden">
      <div class="grid grid-cols-1 gap-8 items-start">
      <div class="bg-white border border-slate-200 rounded-3xl p-6 space-y-6 shadow-sm max-w-3xl mx-auto w-full">
        <div class="space-y-1">
          <h3 class="text-lg font-black text-slate-800 flex items-center space-x-2">
            <i data-lucide="plus-circle" class="h-5.5 w-5.5 text-premium-emerald"></i>
            <span>Post Bank Foreclosure Property (Admin override)</span>
          </h3>
          <p class="text-xs text-slate-400 font-semibold">Post official foreclosure listings directly to the global directory.</p>
        </div>
        
        <form method="POST" action="admin_dashboard.php" class="space-y-4">
          <input type="hidden" name="submit_property" value="1">
          
          <div>
            <label class="block text-[10px] font-extrabold uppercase tracking-wider text-slate-500 mb-1">Property Title</label>
            <input type="text" name="title" required placeholder="e.g. 2 BHK Modern Flat in Thane" class="w-full px-3.5 py-2.5 bg-slate-50/50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-premium-emerald focus:bg-white transition-all font-semibold text-slate-800">
          </div>

          <div>
            <label class="block text-[10px] font-extrabold uppercase tracking-wider text-slate-500 mb-1">Address Details</label>
            <input type="text" name="address" required placeholder="e.g. Flat 302, Sector 12, Ghodbunder Road" class="w-full px-3.5 py-2.5 bg-slate-50/50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-premium-emerald focus:bg-white transition-all font-semibold text-slate-800">
          </div>

          <div class="grid grid-cols-2 gap-3.5">
            <div>
              <label class="block text-[10px] font-extrabold uppercase tracking-wider text-slate-500 mb-1">State</label>
              <input type="text" name="state" required value="Maharashtra" class="w-full px-3.5 py-2.5 bg-slate-50/50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-premium-emerald focus:bg-white transition-all font-semibold text-slate-800">
            </div>
            <div>
              <label class="block text-[10px] font-extrabold uppercase tracking-wider text-slate-500 mb-1">District</label>
              <select name="district" required class="w-full px-3.5 py-2.5 bg-slate-50/50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-premium-emerald focus:bg-white transition-all font-bold text-slate-600">
                <?php foreach ($cities as $c): ?>
                  <option value="<?php echo htmlspecialchars($c['name']); ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="grid grid-cols-2 gap-3.5">
            <div>
              <label class="block text-[10px] font-extrabold uppercase tracking-wider text-slate-500 mb-1">Taluka</label>
              <input type="text" name="taluka" required placeholder="e.g. Haveli" class="w-full px-3.5 py-2.5 bg-slate-50/50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-premium-emerald focus:bg-white transition-all font-semibold text-slate-800">
            </div>
            <div>
              <label class="block text-[10px] font-extrabold uppercase tracking-wider text-slate-500 mb-1">Village</label>
              <input type="text" name="village" required placeholder="e.g. Bhosari" class="w-full px-3.5 py-2.5 bg-slate-50/50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-premium-emerald focus:bg-white transition-all font-semibold text-slate-800">
            </div>
          </div>

          <div class="grid grid-cols-1">
            <div>
              <label class="block text-[10px] font-extrabold uppercase tracking-wider text-slate-500 mb-1">Property Type</label>
              <select name="type" class="w-full px-3.5 py-2.5 bg-slate-50/50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-premium-emerald focus:bg-white transition-all font-bold text-slate-600">
                <option value="Residential">Residential</option>
                <option value="Commercial">Commercial</option>
                <option value="Land">Land / Plot</option>
                <option value="Industrial">Industrial</option>
              </select>
            </div>
          </div>

          <div class="grid grid-cols-2 gap-3.5">
            <div>
              <label class="block text-[10px] font-extrabold uppercase tracking-wider text-slate-500 mb-1">Listing Category</label>
              <select name="category" class="w-full px-3.5 py-2.5 bg-slate-50/50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-premium-emerald focus:bg-white transition-all font-bold text-slate-600">
                <option value="Bank Auction">Bank Auction</option>
                <option value="Heavy Deposit">Heavy Deposit</option>
                <option value="Direct Sale">Direct Sale</option>
                <option value="Premium Rental">Premium Rental</option>
              </select>
            </div>
            <div>
              <label class="block text-[10px] font-extrabold uppercase tracking-wider text-slate-500 mb-1">Reserve Price (₹)</label>
              <input type="text" name="price" required placeholder="e.g. ₹ 45,00,000" class="w-full px-3.5 py-2.5 bg-slate-50/50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-premium-emerald focus:bg-white transition-all font-semibold text-slate-800">
            </div>
          </div>

          <div class="grid grid-cols-2 gap-3.5">
            <div>
              <label class="block text-[10px] font-extrabold uppercase tracking-wider text-slate-500 mb-1">EMD Amount</label>
              <input type="text" name="emd" placeholder="e.g. 10%" class="w-full px-3.5 py-2.5 bg-slate-50/50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-premium-emerald focus:bg-white transition-all font-semibold text-slate-800">
            </div>
            <div>
              <label class="block text-[10px] font-extrabold uppercase tracking-wider text-slate-500 mb-1">Government Valuation (Optional)</label>
              <input type="text" name="gov_val" placeholder="e.g. 52,00,000" class="w-full px-3.5 py-2.5 bg-slate-50/50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-premium-emerald focus:bg-white transition-all font-semibold text-slate-800">
            </div>
          </div>

          <div>
            <label class="block text-[10px] font-extrabold uppercase tracking-wider text-slate-500 mb-1">Description & Key Features</label>
            <textarea name="details" rows="3" required placeholder="Describe the property condition, area, nearby amenities..." class="w-full px-3.5 py-2.5 bg-slate-50/50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-premium-emerald focus:bg-white transition-all font-semibold text-slate-800 leading-relaxed"></textarea>
          </div>

          <button type="submit" class="w-full bg-slate-900 hover:bg-slate-800 text-white py-3.5 rounded-xl text-xs font-extrabold shadow-md transition-all flex items-center justify-center space-x-1.5 active:scale-[0.98]">
            <i data-lucide="check-circle" class="h-4 w-4"></i>
            <span>Publish Admin Listing</span>
          </button>
        </form>
      </div>
      </div><!-- End inner grid (tab-add_property) -->
    </div>

    <!-- TAB: LOAN ENQUIRIES MANAGEMENT -->
    <div id="tab-loan_enquiries" class="admin-tab-content hidden bg-white border border-slate-200 rounded-3xl overflow-hidden shadow-sm">
      <div class="p-5 sm:p-6 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div>
          <h2 class="text-lg font-black text-slate-900 flex items-center gap-2">
            <i data-lucide="landmark" class="h-5 w-5 text-emerald-600"></i>
            <span>Loan Enquiries Registry</span>
          </h2>
          <p class="text-xs text-slate-500 font-semibold mt-0.5">Manage customer financing requests submitted via the Loan Enquiry page.</p>
        </div>
        <span class="inline-flex items-center px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-black self-start">
          <?php echo $total_loan_enquiries; ?> Total Enquiries
        </span>
      </div>

      <?php if (empty($loan_enquiries)): ?>
        <div class="p-12 text-center text-slate-400">
          <i data-lucide="inbox" class="h-10 w-10 mx-auto mb-2 opacity-60"></i>
          <p class="text-sm font-bold">No loan enquiries submitted yet.</p>
        </div>
      <?php else: ?>
        <div class="responsive-table-wrapper">
          <table class="w-full text-left border-collapse min-w-[900px]">
            <thead>
              <tr class="bg-slate-50 border-b border-slate-200 text-slate-400 text-[10px] font-extrabold uppercase tracking-wider">
                <th class="px-4 py-3">Applicant</th>
                <th class="px-4 py-3">Loan Type &amp; Location</th>
                <th class="px-4 py-3">Value / Loan Amt</th>
                <th class="px-4 py-3">Notes</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
              <?php foreach ($loan_enquiries as $le):
                $wa_num = preg_replace('/[^0-9]/', '', $le['mobile_number']);
                if (strlen($wa_num) === 10) $wa_num = '91' . $wa_num;
                $wa_msg = "Hello {$le['customer_name']}, regarding your MahaAuctions {$le['loan_type']} enquiry (#{$le['id']}) for {$le['property_location']}. Our finance team is ready to assist you.";
              ?>
                <tr class="hover:bg-slate-50/70 transition-colors">
                  <td class="px-4 py-3.5 align-top">
                    <div class="font-black text-slate-900"><?php echo htmlspecialchars($le['customer_name']); ?></div>
                    <div class="text-slate-500 font-semibold mt-0.5"><?php echo htmlspecialchars($le['mobile_number']); ?></div>
                    <div class="text-slate-400 font-medium truncate max-w-[180px]"><?php echo htmlspecialchars($le['email']); ?></div>
                    <div class="text-[10px] text-slate-400 mt-1">#<?php echo (int)$le['id']; ?> • <?php echo date('d M Y, h:i A', strtotime($le['created_at'])); ?></div>
                  </td>
                  <td class="px-4 py-3.5 align-top">
                    <span class="inline-block bg-slate-100 text-slate-700 font-extrabold px-2 py-0.5 rounded text-[10px] uppercase"><?php echo htmlspecialchars($le['loan_type']); ?></span>
                    <div class="text-slate-600 font-semibold mt-1.5 max-w-[200px]"><?php echo htmlspecialchars($le['property_location']); ?></div>
                  </td>
                  <td class="px-4 py-3.5 align-top whitespace-nowrap">
                    <div class="text-[10px] text-slate-400 uppercase font-bold">Est. Value</div>
                    <div class="font-extrabold text-slate-800">₹ <?php echo number_format((float)$le['estimated_value'], 0, '.', ','); ?></div>
                    <div class="text-[10px] text-emerald-600 uppercase font-bold mt-1">Loan Required</div>
                    <div class="font-black text-emerald-700">₹ <?php echo number_format((float)$le['required_loan_amount'], 0, '.', ','); ?></div>
                  </td>
                  <td class="px-4 py-3.5 align-top max-w-[200px]">
                    <p class="text-slate-600 font-medium line-clamp-3"><?php echo htmlspecialchars($le['additional_info'] ?: '—'); ?></p>
                  </td>
                  <td class="px-4 py-3.5 align-top">
                    <form method="POST" class="inline-flex items-center gap-1.5">
                      <input type="hidden" name="update_loan_status" value="1">
                      <input type="hidden" name="loan_id" value="<?php echo (int)$le['id']; ?>">
                      <select name="status" onchange="this.form.submit()" class="px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-[11px] font-bold text-slate-700 focus:outline-none focus:border-emerald-500">
                        <?php foreach (['New', 'Contacted', 'In Review', 'Approved', 'Rejected'] as $st): ?>
                          <option value="<?php echo $st; ?>" <?php echo ($le['status'] === $st) ? 'selected' : ''; ?>><?php echo $st; ?></option>
                        <?php endforeach; ?>
                      </select>
                    </form>
                  </td>
                  <td class="px-4 py-3.5 align-top text-right whitespace-nowrap">
                    <div class="inline-flex items-center gap-1.5">
                      <a href="tel:<?php echo htmlspecialchars($le['mobile_number']); ?>" class="p-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700" title="Call">
                        <i data-lucide="phone" class="h-3.5 w-3.5"></i>
                      </a>
                      <a href="https://wa.me/<?php echo urlencode($wa_num); ?>?text=<?php echo rawurlencode($wa_msg); ?>" target="_blank" rel="noopener noreferrer" class="p-2 rounded-lg bg-[#25D366]/15 hover:bg-[#25D366]/25 text-[#128C7E]" title="WhatsApp">
                        <i data-lucide="message-circle" class="h-3.5 w-3.5"></i>
                      </a>
                      <a href="mailto:<?php echo rawurlencode($le['email']); ?>?subject=<?php echo rawurlencode("MahaAuctions Loan Enquiry #{$le['id']}"); ?>" class="p-2 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-600" title="Email">
                        <i data-lucide="mail" class="h-3.5 w-3.5"></i>
                      </a>
                      <form method="POST" onsubmit="return confirm('Delete this loan enquiry?')" class="inline">
                        <input type="hidden" name="delete_loan_enquiry" value="1">
                        <input type="hidden" name="loan_id" value="<?php echo (int)$le['id']; ?>">
                        <button type="submit" class="btn-compact p-2 rounded-lg bg-red-50 hover:bg-red-100 text-red-600" title="Delete">
                          <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                        </button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>

    <!-- Tab switcher & Mobile Drawer JS -->
    <script>
      function toggleAdminSidebar(open) {
        const sidebar = document.getElementById('admin-sidebar');
        const backdrop = document.getElementById('admin-sidebar-backdrop');
        if (!sidebar || !backdrop) return;
        if (open) {
          sidebar.classList.remove('-translate-x-full');
          backdrop.classList.remove('hidden');
          document.body.classList.add('modal-open');
        } else {
          sidebar.classList.add('-translate-x-full');
          backdrop.classList.add('hidden');
          document.body.classList.remove('modal-open');
        }
      }

      function switchAdminTab(tabName) {
        // Hide all tab contents
        document.querySelectorAll('.admin-tab-content').forEach(el => {
          el.classList.add('hidden');
        });
        // Show target tab content
        const target = document.getElementById('tab-' + tabName);
        if (target) target.classList.remove('hidden');

        // Update sidebar active styles & top bar title
        const titleEl = document.getElementById('admin-active-title');
        document.querySelectorAll('.admin-nav-btn').forEach(btn => {
          const isLoan = btn.dataset.tab === 'loan_enquiries';
          const baseLayout = isLoan
            ? 'admin-nav-btn w-full flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl text-xs font-bold transition-all'
            : 'admin-nav-btn w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold transition-all';
          if (btn.dataset.tab === tabName) {
            btn.className = baseLayout + ' bg-emerald-600 text-white shadow-sm';
            if (titleEl && btn.dataset.label) titleEl.textContent = btn.dataset.label;
          } else {
            btn.className = baseLayout + ' text-slate-300 hover:bg-slate-800 hover:text-white';
          }
        });

        // Auto-close sidebar on mobile after selecting a tab
        if (window.innerWidth < 1024) {
          toggleAdminSidebar(false);
        }
        window.scrollTo({ top: 0, behavior: 'smooth' });
        if (typeof lucide !== 'undefined') lucide.createIcons();
      }

      window.addEventListener('DOMContentLoaded', () => {
        const urlParams = new URLSearchParams(window.location.search);
        const tab = urlParams.get('tab');
        if (tab && ['stats', 'users', 'listings', 'add_property', 'leads', 'loan_enquiries', 'consults', 'agents'].includes(tab)) {
          switchAdminTab(tab);
        }
      });
    </script>
    </main>
  </div>
</div>
<?php endif; ?>

<?php
require_once 'includes/auth_modal.php';
require_once 'includes/modals.php';
require_once 'includes/footer.php';
?>
