<?php
date_default_timezone_set('Asia/Manila');
if (ob_get_level() === 0) {
    ob_start();
}
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    @session_start();
}

require_once __DIR__ . '/../config/paths.php';



// Global Authentication Guard: Ensure user is logged in for all pages including header.php
$allowAnonymous = $allowAnonymous ?? false;
if (!$allowAnonymous && empty($_SESSION['logged_in'])) {
    $_SESSION['flash_error'] = 'Access Denied: Please log in to access the system.';
    $loginUrl = site_url('login.php');
    if (!headers_sent()) {
        header('Location: ' . $loginUrl);
    } else {
        echo "<script>window.location.href = '" . htmlspecialchars($loginUrl, ENT_QUOTES) . "';</script>";
    }
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Get user data from session with real-time employee lookup fallback
$currentUserId   = (int)($_SESSION['user_id'] ?? 0);
$fullName        = $_SESSION['full_name'] ?? 'User';
$employeeId      = $_SESSION['employee_id'] ?? '';
$email           = $_SESSION['email'] ?? '';
$contact         = $_SESSION['contact'] ?? ($_SESSION['phone'] ?? '');
$department      = $_SESSION['department'] ?? $_SESSION['user_department'] ?? 'City Health Department';
$role            = $_SESSION['role'] ?? 'Employee';
$roleDescription = $_SESSION['role_description'] ?? 'employee';
$displayRole     = function_exists('format_lgu_position')
    ? format_lgu_position($role, $roleDescription)
    : (!empty($_SESSION['role']) ? $_SESSION['role'] : (!empty($_SESSION['role_description']) ? $_SESSION['role_description'] : 'Staff'));
$userTier        = function_exists('get_user_tier') ? get_user_tier($role, $roleDescription) : 'Staff';
$userStatus      = $_SESSION['status'] ?? 'Active';

$now = time();
$lastSync = (int)($_SESSION['last_employee_sync'] ?? 0);
if ($currentUserId > 0 && ($now - $lastSync > 600 || empty($_SESSION['full_name']))) {
    try {
        require_once __DIR__ . '/../app/Models/Employee.php';
        $empModel = new Employee();
        $liveUser = $empModel->find($currentUserId);
        if ($liveUser) {
            $fullName    = $liveUser['full_name'] ?? $fullName;
            $employeeId  = $liveUser['employee_id'] ?? ($liveUser['username'] ?? $employeeId);
            $email       = !empty($liveUser['email']) ? $liveUser['email'] : $email;
            $contact     = !empty($liveUser['contact_number']) ? $liveUser['contact_number'] : (!empty($liveUser['contact']) ? $liveUser['contact'] : (!empty($liveUser['phone']) ? $liveUser['phone'] : $contact));
            $department  = !empty($liveUser['department']) ? $liveUser['department'] : $department;
            $userStatus  = !empty($liveUser['status']) ? $liveUser['status'] : $userStatus;
            $liveRole    = $liveUser['role'] ?? $role;
            $liveDesc    = $liveUser['role_description'] ?? $roleDescription;
            $displayRole = function_exists('format_lgu_position')
                ? format_lgu_position($liveRole, $liveDesc)
                : (!empty($liveDesc) ? $liveDesc : (!empty($liveRole) ? $liveRole : $displayRole));
            $userTier    = function_exists('get_user_tier') ? get_user_tier($liveRole, $liveDesc) : $userTier;
            if (!empty($liveUser['role'])) {
                $_SESSION['role'] = $liveUser['role'];
                $_SESSION['user_role'] = $liveUser['role'];
            }
            if (!empty($liveUser['role_description'])) {
                $_SESSION['role_description'] = $liveUser['role_description'];
            }
            $_SESSION['user_type'] = $userTier;
            if (!empty($liveUser['department'])) {
                $_SESSION['department'] = $liveUser['department'];
                $_SESSION['user_department'] = $liveUser['department'];
            }
            if (!empty($liveUser['full_name'])) {
                $_SESSION['full_name'] = $liveUser['full_name'];
                $_SESSION['user_full_name'] = $liveUser['full_name'];
            }
            $_SESSION['last_employee_sync'] = $now;
        }
    } catch (\Throwable $e) {}
}

if (empty($email)) {
    $email = strtolower(preg_replace('/[^a-zA-Z0-9]/', '.', $fullName)) . '@caloocan.gov.ph';
}

// Generate initials from full name (e.g., "Joshua Sierra" -> "JS")
$initials = '';
$nameParts = explode(' ', trim($fullName));
foreach ($nameParts as $part) {
    if (!empty($part)) {
        $initials .= strtoupper($part[0]);
    }
}
$initials = substr($initials, 0, 2); // Get first 2 initials

// Dynamic Assigned Station based on Department
$assignedStation = 'Main Health HQ (Caloocan)';
$dLower = strtolower($department);
if (str_contains($dLower, 'health center') || str_contains($dLower, 'medical')) $assignedStation = 'District 1 Health Center';
elseif (str_contains($dLower, 'sanitation')) $assignedStation = 'Sanitation & Environmental Inspection Unit';
elseif (str_contains($dLower, 'immunization') || str_contains($dLower, 'nutrition')) $assignedStation = 'Maternal & Child Health Center';
elseif (str_contains($dLower, 'waste')) $assignedStation = 'Wastewater Treatment & Septic Services';
elseif (str_contains($dLower, 'surveillance')) $assignedStation = 'Epidemiological Surveillance Unit (CESU)';
elseif (str_contains($dLower, 'admin')) $assignedStation = 'City Administration HQ';

// ------------------------------------------------------------
// Minimal header flag.
// Any page that sets $minimalHeader = true; BEFORE including this
// file (e.g. queue-display.php, since it's shown on a public TV/monitor)
// will hide the admin profile block, notification bell, and the
// data-mask toggle. Every other page is unaffected.
// ------------------------------------------------------------
$minimalHeader = $minimalHeader ?? false;

// Dynamic System Notifications from Database (Cached 60s per user for fast navigation)
require_once __DIR__ . '/../app/services/CacheService.php';
$headerNotifCache = new CacheService();
$headerNotifKey = 'header_notifs_' . $currentUserId;
$cachedHeaderNotifs = $headerNotifCache->getStale($headerNotifKey);
if ($cachedHeaderNotifs !== null && is_array($cachedHeaderNotifs['data']) && empty($cachedHeaderNotifs['is_stale'])) {
    $headerNotifications = $cachedHeaderNotifs['data'];
} else {
    require_once __DIR__ . '/../app/services/NotificationService.php';
    $notificationService = new NotificationService();
    $headerNotifications = $notificationService->getNotifications(10);
    $headerNotifCache->set($headerNotifKey, $headerNotifications, 60);
}
$initialTotalCount = count($headerNotifications);
$initialUnreadCount = count(array_filter($headerNotifications, fn($n) => empty($n['is_read'])));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="color-scheme" content="light dark">
  <meta name="csrf-token" content="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES); ?>">
  <title>Civentral<?php if (!empty($pageTitle)) echo ' · ' . htmlspecialchars($pageTitle); ?></title>

  <link rel="icon" type="image/png" href="<?= site_url('assets/images/logo.png'); ?>" title="Civentral">
  <link rel="apple-touch-icon" href="<?= site_url('assets/images/logo.png'); ?>">
  
  <!-- Global App Base URL Configuration -->
  <script>
    window.SITE_URL = "<?= rtrim(site_url(''), '/'); ?>";
    window.APP_BASE_URL = window.SITE_URL;
    window.API_BASE = "<?= site_url('api/'); ?>";
  </script>

  <!-- Dark Mode Instant Theme Initialization -->
  <script>
    (function() {
      const savedTheme = localStorage.getItem('portal_theme') || 'light';
      if (savedTheme === 'dark' || (savedTheme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
        document.documentElement.classList.add('dark');
      } else {
        document.documentElement.classList.remove('dark');
      }
    })();
  </script>

  <!-- Performance CDN Preconnects -->
  <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
  <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>

  <!-- Tailwind CSS & ApexCharts -->
  <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
  <script src="https://cdn.jsdelivr.net/npm/apexcharts" defer></script>
  
  <!-- Font Awesome 6 (Latest CDN with full webfonts) -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
  
  <style type="text/tailwindcss">
    @theme {
      --color-brand-light: #EEF5FF;
      --color-brand-border: #B4D4FF;
      --color-brand-medium: #86B6F6;
      --color-brand-dark: #176B87;
      --color-dash-bg: #F9FAFB;
      --color-c1: #B4D4FF;
      --color-c2: #86B6F6;
      --color-c3: #176B87;
      --color-c3d: #0d4f64;
    }
  </style>

  <style>
    html {
      font-size: 106.25%; /* 17px base scale for improved readability across Tailwind rem units */
    }
    :root {
      --color-brand-light: #EEF5FF;
      --color-brand-border: #B4D4FF;
      --color-brand-medium: #86B6F6;
      --color-brand-dark: #176B87;
      --color-c1: #B4D4FF;
      --color-c2: #86B6F6;
      --color-c3: #176B87;
      --color-c3d: #0d4f64;
    }
    .bg-c3 { background-color: #176B87 !important; }
    .bg-c3d { background-color: #0d4f64 !important; }
    .text-c3 { color: #176B87 !important; }
    .border-c3 { border-color: #176B87 !important; }
    .from-c3 { --tw-gradient-from: #176B87 var(--tw-gradient-from-position); --tw-gradient-to: rgb(23 107 135 / 0) var(--tw-gradient-to-position); --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to); }
    .to-c3d { --tw-gradient-to: #0d4f64 var(--tw-gradient-to-position); }

    /* ============================================================
       SYNCED PAGE NAVIGATION LOADER (Determinate Ring + Top Bar)
       ============================================================ */
    @property --value {
      syntax: "<number>";
      inherits: true;
      initial-value: 0;
    }

    #pageNavProgress {
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      height: 4px;
      z-index: 9999;
      pointer-events: none;
      opacity: 0;
      transition: opacity 0.25s ease;
      background: rgba(180, 212, 255, 0.35);
      overflow: hidden;
    }
    #pageNavProgress.active {
      opacity: 1;
    }
    #pageNavProgress .nav-progress-bar {
      height: 100%;
      width: 0%;
      background: linear-gradient(90deg, #86B6F6 0%, #176B87 100%);
      border-radius: 0 999px 999px 0;
      box-shadow: 0 0 10px rgba(23, 107, 135, 0.55);
      transition: width 0.12s linear, background-color 0.2s ease;
    }
    #pageNavProgress.complete .nav-progress-bar {
      background: #10b981;
      box-shadow: 0 0 10px rgba(16, 185, 129, 0.6);
    }

    #pageNavLoader {
      position: fixed;
      inset: 0;
      z-index: 9998;
      display: flex;
      align-items: center;
      justify-content: center;
      background: rgba(15, 23, 42, 0.24);
      backdrop-filter: blur(2px);
      -webkit-backdrop-filter: blur(2px);
      opacity: 0;
      pointer-events: none;
      transition: opacity 0.18s ease;
    }
    html.dark #pageNavLoader {
      background: rgba(2, 6, 23, 0.62);
    }
    #pageNavLoader.active {
      opacity: 1;
      pointer-events: auto;
    }

    #pageNavLoader .nav-loader-card {
      transform: scale(0.94) translateY(8px);
      transition: transform 0.2s cubic-bezier(0.22, 1, 0.36, 1);
    }
    #pageNavLoader.active .nav-loader-card {
      transform: scale(1) translateY(0);
    }

    /* Bouncing Balls Loading Animation */
    .bouncing-balls {
      display: flex;
      align-items: flex-end;
      justify-content: center;
      gap: 14px;
      height: 52px;
      padding-bottom: 6px;
    }
    .bouncing-balls .ball-wrap {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: flex-end;
      height: 100%;
    }
    .bouncing-balls .ball {
      width: 14px;
      height: 14px;
      border-radius: 9999px;
      background: #176B87;
      box-shadow: inset -2px -2px 4px rgba(0, 0, 0, 0.18), 0 2px 6px rgba(23, 107, 135, 0.35);
      will-change: transform;
      animation: civBallBounce 0.72s cubic-bezier(0.28, 0.84, 0.42, 1) infinite;
    }
    .bouncing-balls .ball-wrap:nth-child(1) .ball {
      background: #86B6F6;
      animation-delay: 0s;
    }
    .bouncing-balls .ball-wrap:nth-child(2) .ball {
      background: #176B87;
      animation-delay: 0.14s;
    }
    .bouncing-balls .ball-wrap:nth-child(3) .ball {
      background: #0d4f64;
      animation-delay: 0.28s;
    }
    html.dark .bouncing-balls .ball-wrap:nth-child(3) .ball {
      background: #B4D4FF;
    }
    .bouncing-balls .ball-shadow {
      width: 14px;
      height: 4px;
      margin-top: 3px;
      border-radius: 9999px;
      background: rgba(15, 23, 42, 0.18);
      will-change: transform, opacity;
      animation: civBallShadow 0.72s cubic-bezier(0.28, 0.84, 0.42, 1) infinite;
    }
    html.dark .bouncing-balls .ball-shadow {
      background: rgba(148, 163, 184, 0.28);
    }
    .bouncing-balls .ball-wrap:nth-child(1) .ball-shadow { animation-delay: 0s; }
    .bouncing-balls .ball-wrap:nth-child(2) .ball-shadow { animation-delay: 0.14s; }
    .bouncing-balls .ball-wrap:nth-child(3) .ball-shadow { animation-delay: 0.28s; }

    @keyframes civBallBounce {
      0%, 100% {
        transform: translateY(0) scale(1.12, 0.86);
      }
      18% {
        transform: translateY(-6px) scale(0.95, 1.06);
      }
      48% {
        transform: translateY(-28px) scale(0.98, 1.02);
      }
      82% {
        transform: translateY(-4px) scale(0.96, 1.05);
      }
    }
    @keyframes civBallShadow {
      0%, 100% {
        transform: scaleX(1.15);
        opacity: 0.42;
      }
      48% {
        transform: scaleX(0.45);
        opacity: 0.12;
      }
    }

    .nav-card-track {
      width: 100%;
      height: 6px;
      border-radius: 9999px;
      background: #e2e8f0;
      overflow: hidden;
    }
    html.dark .nav-card-track {
      background: #334155;
    }
    .nav-card-fill {
      height: 100%;
      width: 0%;
      border-radius: 9999px;
      background: linear-gradient(90deg, #86B6F6 0%, #176B87 100%);
      transition: width 0.12s linear, background-color 0.2s ease;
    }

    @media (prefers-reduced-motion: reduce) {
      #pageNavLoader .nav-loader-card {
        transform: none;
        transition: none;
      }
      .bouncing-balls .ball,
      .bouncing-balls .ball-shadow {
        animation: none;
      }
    }
  </style>

  <style>
    /* ============================================================
       SLATE MATTE DARK MODE DESIGN SYSTEM (HIGH-CONTRAST ELEVATION)
       4-step elevation ladder, WCAG-compliant text/borders, preserved semantic accents
       ============================================================ */
    html.dark {
      --dm-canvas: #0f172a;
      --dm-chrome: #131e33;
      --dm-surface: #182438;
      --dm-surface-alt: #1f2e45;
      --dm-surface-hover: #263852;
      --dm-input: #0f172a;
      --dm-border: #334155;
      --dm-border-strong: #475569;
      --dm-text-primary: #f1f5f9;
      --dm-text-secondary: #cbd5e1;
      --dm-text-muted: #94a3b8;
      --dm-accent: #38bdf8;
      --dm-accent-bg: #0e7490;
      --dm-accent-bg-hover: #155e75;
      color-scheme: dark;
      accent-color: var(--dm-accent);
      scrollbar-color: #64748b var(--dm-canvas);
    }

    /* 1. Eliminate Heavy Glass Blur for Crisp Matte Readability */
    html.dark *,
    html.dark *::before,
    html.dark *::after {
      backdrop-filter: none !important;
      -webkit-backdrop-filter: none !important;
    }

    /* 2. Remove Floating Decorative Glow Blobs */
    html.dark .rounded-full.opacity-50,
    html.dark [class*="opacity-50 group-hover:scale-110"],
    html.dark [class*="-top-12 -right-12"] {
      display: none !important;
    }

    /* 3. Subtle Elevation Shadows Instead of Harsh White Rings */
    html.dark .shadow-sm,
    html.dark .shadow-xs,
    html.dark .shadow {
      box-shadow: 0 1px 3px rgba(0, 0, 0, 0.35) !important;
    }
    html.dark .shadow-md,
    html.dark .shadow-lg {
      box-shadow: 0 6px 18px -4px rgba(0, 0, 0, 0.45) !important;
    }
    html.dark .shadow-xl,
    html.dark .shadow-2xl {
      box-shadow: 0 18px 38px -10px rgba(0, 0, 0, 0.65) !important;
    }
    html.dark [class*="ring-white"],
    html.dark [class*="ring-slate-"] {
      --tw-ring-color: transparent !important;
    }

    /* 4. Base Canvas (Only body & main — never generic div.flex-1 inside cards) */
    html.dark body,
    html.dark main {
      background-color: var(--dm-canvas) !important;
      color: var(--dm-text-primary) !important;
    }

    /* 5. Header & Sidebar Chrome (Step 2 Elevation) */
    html.dark header {
      background-color: var(--dm-chrome) !important;
      border-bottom: 1px solid var(--dm-border) !important;
    }
    html.dark aside#sidebar {
      background-color: var(--dm-chrome) !important;
      border-right: 1px solid var(--dm-border) !important;
    }
    html.dark aside#sidebar .bg-white\/60,
    html.dark aside#sidebar .bg-white\/40,
    html.dark aside#sidebar [class*="bg-white/"] {
      background-color: var(--dm-surface-alt) !important;
      border-color: var(--dm-border-strong) !important;
      color: var(--dm-accent) !important;
    }
    html.dark aside#sidebar a:hover,
    html.dark aside#sidebar button:hover {
      background-color: var(--dm-surface-hover) !important;
      color: var(--dm-text-primary) !important;
    }
    html.dark aside#sidebar button {
      background-color: var(--dm-surface) !important;
      border-color: var(--dm-border) !important;
    }

    /* 6. Primary Cards vs Nested Panels (Distinct Elevation Steps) */
    html.dark .bg-white,
    html.dark [class*="bg-white/"] {
      background-color: var(--dm-surface) !important;
      color: var(--dm-text-primary) !important;
      border-color: var(--dm-border) !important;
    }
    html.dark .bg-slate-50,
    html.dark .bg-zinc-50,
    html.dark .bg-gray-50,
    html.dark .bg-brand-light,
    html.dark [class*="bg-slate-50/"],
    html.dark [class*="bg-zinc-50/"] {
      background-color: var(--dm-surface-alt) !important;
      color: var(--dm-text-primary) !important;
      border-color: var(--dm-border) !important;
    }
    html.dark .border-slate-100,
    html.dark .border-slate-200,
    html.dark .border-gray-100,
    html.dark .border-gray-200,
    html.dark .border-brand-border {
      border-color: var(--dm-border) !important;
    }
    html.dark #bottomActionBar > div {
      background-color: var(--dm-surface-alt) !important;
      border-color: var(--dm-border-strong) !important;
      box-shadow: 0 12px 28px -6px rgba(0, 0, 0, 0.6) !important;
    }
    html.dark #bottomActionBar .action-btn:hover {
      background-color: var(--dm-surface-hover) !important;
    }

    /* Neutralize Full-Card Pastel Gradient Overlays (Reports, Dashboard, Modules) */
    html.dark .inset-0[class*="bg-gradient-"],
    html.dark [class*="bg-gradient-"][class*="from-white"],
    html.dark [class*="bg-gradient-"][class*="from-slate-50"],
    html.dark [class*="bg-gradient-"][class*="from-blue-50"],
    html.dark [class*="bg-gradient-"][class*="from-sky-50"],
    html.dark [class*="bg-gradient-"][class*="from-emerald-50"],
    html.dark [class*="bg-gradient-"][class*="from-teal-50"],
    html.dark [class*="bg-gradient-"][class*="from-amber-50"],
    html.dark [class*="bg-gradient-"][class*="from-rose-50"],
    html.dark [class*="bg-gradient-"][class*="from-red-50"],
    html.dark [class*="bg-gradient-"][class*="from-purple-50"],
    html.dark [class*="bg-gradient-"][class*="from-violet-50"],
    html.dark [class*="bg-gradient-"][class*="from-indigo-50"] {
      background-image: none !important;
      background-color: transparent !important;
      border-color: transparent !important;
    }

    /* Calm, Eye-Friendly Dark Accents ONLY for Solid 500/600 Icon Badges */
    html.dark [class*="bg-gradient-to-br"][class*="from-blue-500"],
    html.dark [class*="bg-gradient-to-r"][class*="from-blue-500"],
    html.dark [class*="bg-gradient-to-br"][class*="from-blue-600"],
    html.dark [class*="bg-gradient-to-r"][class*="from-blue-600"] {
      background-image: none !important;
      background-color: #1e3a5f !important;
      border: 1px solid #3b82f6 !important;
    }
    html.dark [class*="bg-gradient-to-br"][class*="from-sky-500"],
    html.dark [class*="bg-gradient-to-r"][class*="from-sky-500"],
    html.dark [class*="bg-gradient-to-br"][class*="from-sky-600"] {
      background-image: none !important;
      background-color: #164e63 !important;
      border: 1px solid #0ea5e9 !important;
    }
    html.dark [class*="bg-gradient-to-br"][class*="from-emerald-500"],
    html.dark [class*="bg-gradient-to-r"][class*="from-emerald-500"],
    html.dark [class*="bg-gradient-to-br"][class*="from-teal-500"],
    html.dark [class*="bg-gradient-to-r"][class*="from-teal-500"] {
      background-image: none !important;
      background-color: #134e4a !important;
      border: 1px solid #10b981 !important;
    }
    html.dark [class*="bg-gradient-to-br"][class*="from-amber-500"],
    html.dark [class*="bg-gradient-to-r"][class*="from-amber-500"] {
      background-image: none !important;
      background-color: #451a03 !important;
      border: 1px solid #d97706 !important;
    }
    html.dark [class*="bg-gradient-to-br"][class*="from-rose-500"],
    html.dark [class*="bg-gradient-to-r"][class*="from-rose-500"],
    html.dark [class*="bg-gradient-to-br"][class*="from-red-500"],
    html.dark [class*="bg-gradient-to-r"][class*="from-red-500"] {
      background-image: none !important;
      background-color: #4c0519 !important;
      border: 1px solid #e11d48 !important;
    }
    html.dark [class*="bg-gradient-to-br"][class*="from-purple-500"],
    html.dark [class*="bg-gradient-to-r"][class*="from-purple-500"],
    html.dark [class*="bg-gradient-to-br"][class*="from-violet-500"],
    html.dark [class*="bg-gradient-to-r"][class*="from-violet-500"],
    html.dark [class*="bg-gradient-to-br"][class*="from-indigo-500"],
    html.dark [class*="bg-gradient-to-r"][class*="from-indigo-500"] {
      background-image: none !important;
      background-color: #2e1065 !important;
      border: 1px solid #7c3aed !important;
    }
    html.dark [class*="bg-gradient-to-br"][class*="from-brand-"],
    html.dark [class*="bg-gradient-to-r"][class*="from-brand-"] {
      background-image: none !important;
      background-color: var(--dm-accent-bg) !important;
      border: 1px solid #0891b2 !important;
    }

    /* 7. Modal Scrims & Popups (Highest Elevation Layer) */
    html.dark .fixed.inset-0[class*="bg-slate-900"],
    html.dark .fixed.inset-0[class*="bg-black"],
    html.dark .fixed.inset-0[class*="bg-slate-900/"],
    html.dark .fixed.inset-0.backdrop-blur-sm,
    html.dark .fixed.inset-0.backdrop-blur-md,
    html.dark .fixed.inset-0.backdrop-blur-xs {
      background-color: rgba(2, 6, 23, 0.78) !important;
    }
    html.dark [id*="Modal"] > div,
    html.dark .modal-content,
    html.dark [role="dialog"],
    html.dark #profileDropdown,
    html.dark #notificationDropdown {
      background-color: var(--dm-surface) !important;
      border: 1px solid var(--dm-border-strong) !important;
      box-shadow: 0 24px 48px -12px rgba(0, 0, 0, 0.75) !important;
    }
    html.dark [id*="Modal"] .sticky,
    html.dark [id*="Modal"] header,
    html.dark [id*="Modal"] .border-b,
    html.dark [id*="Modal"] .border-t,
    html.dark #profileDropdown .border-b,
    html.dark #notificationDropdown .border-b,
    html.dark #notificationDropdown .border-t,
    html.dark #accessibilityPopover .border-b {
      background-color: var(--dm-surface) !important;
      border-color: var(--dm-border) !important;
    }
    html.dark #accessibilityPopover {
      background-color: var(--dm-surface) !important;
      border: 1px solid var(--dm-border-strong) !important;
    }
    html.dark #accessibilityPopover .a11y-card-row {
      background-color: var(--dm-surface-alt) !important;
      border-color: var(--dm-border) !important;
    }
    html.dark #accessibilityPopover .a11y-card-row:hover {
      background-color: var(--dm-surface-hover) !important;
    }
    html.dark #floatingA11yBtn {
      background-image: none !important;
      background-color: var(--dm-accent-bg) !important;
      border: 1px solid var(--dm-accent) !important;
      box-shadow: 0 6px 16px rgba(0, 0, 0, 0.5) !important;
    }

    /* 8. Form Controls & Inputs (WCAG >= 3:1 Boundary Contrast) */
    html.dark input,
    html.dark select,
    html.dark textarea {
      background-color: var(--dm-input) !important;
      color: var(--dm-text-primary) !important;
      border-color: var(--dm-border-strong) !important;
    }
    html.dark select option {
      background-color: var(--dm-surface) !important;
      color: var(--dm-text-primary) !important;
    }
    html.dark input:focus,
    html.dark select:focus,
    html.dark textarea:focus {
      border-color: var(--dm-accent) !important;
      background-color: #131c2e !important;
      outline: none !important;
      box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.25) !important;
    }
    html.dark input::placeholder,
    html.dark textarea::placeholder {
      color: var(--dm-text-muted) !important;
    }

    /* 9. Buttons & Interactive States */
    html.dark .bg-white.border,
    html.dark button.bg-white {
      background-color: var(--dm-surface-alt) !important;
      border-color: var(--dm-border-strong) !important;
      color: var(--dm-text-primary) !important;
    }
    html.dark .bg-white.border:hover,
    html.dark button.bg-white:hover {
      background-color: var(--dm-surface-hover) !important;
      color: #ffffff !important;
    }
    html.dark .bg-brand-dark,
    html.dark .bg-brand-medium {
      background-color: var(--dm-accent-bg) !important;
      color: #ffffff !important;
    }
    html.dark .bg-brand-dark:hover,
    html.dark .bg-brand-medium:hover {
      background-color: var(--dm-accent-bg-hover) !important;
    }
    html.dark .hover\:bg-slate-50:hover,
    html.dark .hover\:bg-slate-100:hover,
    html.dark .hover\:bg-brand-light:hover {
      background-color: var(--dm-surface-hover) !important;
      color: var(--dm-text-primary) !important;
    }

    /* 10. Eye-Care Typography Hierarchy (All >= 4.5:1 Contrast) */
    html.dark .text-slate-900,
    html.dark .text-slate-800,
    html.dark .text-zinc-900,
    html.dark .text-zinc-800,
    html.dark .text-gray-900,
    html.dark .text-black {
      color: var(--dm-text-primary) !important;
    }
    html.dark .text-slate-700,
    html.dark .text-zinc-700,
    html.dark .text-gray-700 {
      color: var(--dm-text-secondary) !important;
    }
    html.dark .text-slate-600,
    html.dark .text-slate-500,
    html.dark .text-zinc-600,
    html.dark .text-zinc-500,
    html.dark .text-gray-600,
    html.dark .text-gray-500 {
      color: var(--dm-text-muted) !important;
    }
    html.dark .text-slate-400,
    html.dark .text-zinc-400,
    html.dark .text-gray-400 {
      color: #94a3b8 !important;
    }
    html.dark .text-brand-dark,
    html.dark [class*="text-[#176B87]"],
    html.dark .text-c3 {
      color: var(--dm-accent) !important;
    }
    html.dark [class*="text-[#1a2e44]"] {
      color: var(--dm-text-primary) !important;
    }
    html.dark [class*="text-[#4a6080]"] {
      color: var(--dm-text-secondary) !important;
    }
    html.dark [class*="bg-[#EEF5FF]"],
    html.dark [class*="bg-[#F8FAFC]"],
    html.dark [class*="bg-[#B4D4FF]"] {
      background-color: var(--dm-surface-alt) !important;
      color: var(--dm-text-primary) !important;
      border-color: var(--dm-border) !important;
    }

    /* 10b. Semantic Colored Text Visibility in Dark Mode (All >= 4.5:1 Contrast) */
    html.dark .text-emerald-600,
    html.dark .text-emerald-700,
    html.dark .text-emerald-800,
    html.dark .text-emerald-900,
    html.dark .text-green-600,
    html.dark .text-green-700,
    html.dark .text-green-800 {
      color: #6ee7b7 !important;
    }
    html.dark .text-amber-600,
    html.dark .text-amber-700,
    html.dark .text-amber-800,
    html.dark .text-amber-900,
    html.dark .text-yellow-700,
    html.dark .text-yellow-800 {
      color: #fcd34d !important;
    }
    html.dark .text-orange-600,
    html.dark .text-orange-700,
    html.dark .text-orange-800 {
      color: #fdba74 !important;
    }
    html.dark .text-rose-600,
    html.dark .text-rose-700,
    html.dark .text-rose-800,
    html.dark .text-rose-900,
    html.dark .text-red-600,
    html.dark .text-red-700,
    html.dark .text-red-800,
    html.dark .text-red-900 {
      color: #fda4af !important;
    }
    html.dark .text-blue-600,
    html.dark .text-blue-700,
    html.dark .text-blue-800,
    html.dark .text-blue-900 {
      color: #93c5fd !important;
    }
    html.dark .text-sky-600,
    html.dark .text-sky-700,
    html.dark .text-sky-800,
    html.dark .text-sky-900,
    html.dark .text-cyan-600,
    html.dark .text-cyan-700,
    html.dark .text-cyan-800 {
      color: #7dd3fc !important;
    }
    html.dark .text-purple-600,
    html.dark .text-purple-700,
    html.dark .text-purple-800,
    html.dark .text-purple-900,
    html.dark .text-violet-600,
    html.dark .text-violet-700 {
      color: #d8b4fe !important;
    }
    html.dark .text-indigo-600,
    html.dark .text-indigo-700,
    html.dark .text-indigo-800 {
      color: #a5b4fc !important;
    }
    html.dark .text-teal-600,
    html.dark .text-teal-700,
    html.dark .text-teal-800,
    html.dark .text-teal-900 {
      color: #5eead4 !important;
    }

    /* 11. High-Clarity Semantic Status Badges & Tinted Cards */
    html.dark .bg-emerald-100, html.dark .bg-emerald-50, html.dark [class*="bg-emerald-50/"],
    html.dark .bg-green-50, html.dark .bg-green-100, html.dark [class*="bg-green-50/"] {
      background-color: rgba(16, 185, 129, 0.16) !important;
      color: #6ee7b7 !important;
      border-color: rgba(52, 211, 153, 0.35) !important;
    }
    html.dark .bg-rose-100, html.dark .bg-rose-50, html.dark [class*="bg-rose-50/"],
    html.dark .bg-red-50, html.dark .bg-red-100, html.dark [class*="bg-red-50/"] {
      background-color: rgba(244, 63, 94, 0.16) !important;
      color: #fda4af !important;
      border-color: rgba(251, 113, 133, 0.35) !important;
    }
    html.dark .bg-amber-100, html.dark .bg-amber-50, html.dark [class*="bg-amber-50/"],
    html.dark .bg-yellow-50, html.dark .bg-yellow-100, html.dark [class*="bg-yellow-50/"] {
      background-color: rgba(245, 158, 11, 0.16) !important;
      color: #fcd34d !important;
      border-color: rgba(251, 191, 36, 0.35) !important;
    }
    html.dark .bg-orange-50, html.dark .bg-orange-100, html.dark [class*="bg-orange-50/"] {
      background-color: rgba(249, 115, 22, 0.16) !important;
      color: #fdba74 !important;
      border-color: rgba(251, 146, 60, 0.35) !important;
    }
    html.dark .bg-blue-100, html.dark .bg-blue-50, html.dark [class*="bg-blue-50/"],
    html.dark .bg-sky-100, html.dark .bg-sky-50, html.dark [class*="bg-sky-50/"],
    html.dark .bg-cyan-50, html.dark .bg-cyan-100, html.dark [class*="bg-cyan-50/"] {
      background-color: rgba(56, 189, 248, 0.15) !important;
      color: #7dd3fc !important;
      border-color: rgba(56, 189, 248, 0.35) !important;
    }
    html.dark .bg-purple-100, html.dark .bg-purple-50, html.dark [class*="bg-purple-50/"],
    html.dark .bg-violet-100, html.dark .bg-violet-50, html.dark [class*="bg-violet-50/"] {
      background-color: rgba(168, 85, 247, 0.16) !important;
      color: #d8b4fe !important;
      border-color: rgba(192, 132, 252, 0.35) !important;
    }
    html.dark .bg-indigo-50, html.dark .bg-indigo-100, html.dark [class*="bg-indigo-50/"] {
      background-color: rgba(99, 102, 241, 0.16) !important;
      color: #a5b4fc !important;
      border-color: rgba(129, 140, 248, 0.35) !important;
    }
    html.dark .bg-teal-100, html.dark .bg-teal-50, html.dark [class*="bg-teal-50/"] {
      background-color: rgba(20, 184, 166, 0.16) !important;
      color: #5eead4 !important;
      border-color: rgba(45, 212, 191, 0.35) !important;
    }
    html.dark .bg-slate-100, html.dark .bg-slate-200, html.dark .bg-slate-200\/70 {
      background-color: var(--dm-surface-alt) !important;
      color: var(--dm-text-secondary) !important;
      border-color: var(--dm-border) !important;
    }

    /* 12. Crisp Elevated Data Tables */
    html.dark table {
      border-color: var(--dm-border) !important;
    }
    html.dark thead, html.dark th {
      background-color: var(--dm-surface-alt) !important;
      color: var(--dm-text-secondary) !important;
      border-bottom: 1px solid var(--dm-border-strong) !important;
    }
    html.dark tbody tr {
      background-color: var(--dm-surface) !important;
      border-bottom: 1px solid var(--dm-border) !important;
    }
    html.dark tbody tr:hover {
      background-color: var(--dm-surface-hover) !important;
    }
    html.dark td {
      color: var(--dm-text-primary) !important;
      border-color: var(--dm-border) !important;
    }

    /* 13. Legacy WebKit Scrollbar Fallback (Only when scrollbar-color is unsupported) */
    @supports not (scrollbar-color: auto) {
      html.dark *::-webkit-scrollbar {
        width: 8px;
        height: 8px;
      }
      html.dark *::-webkit-scrollbar-track {
        background: var(--dm-canvas);
      }
      html.dark *::-webkit-scrollbar-thumb {
        background: #64748b;
        border-radius: 4px;
      }
      html.dark *::-webkit-scrollbar-thumb:hover {
        background: #94a3b8;
      }
    }

    /* 14. ApexCharts Dark Palette */
    html.dark .apexcharts-canvas text {
      fill: var(--dm-text-muted) !important;
    }
    html.dark .apexcharts-title-text, html.dark .apexcharts-subtitle-text {
      fill: var(--dm-text-primary) !important;
    }
    html.dark .apexcharts-gridline {
      stroke: var(--dm-border) !important;
    }
    html.dark .apexcharts-tooltip {
      background: var(--dm-surface-alt) !important;
      border: 1px solid var(--dm-border-strong) !important;
      color: var(--dm-text-primary) !important;
    }
    html.dark .apexcharts-tooltip-title {
      background: var(--dm-chrome) !important;
      border-bottom: 1px solid var(--dm-border) !important;
      color: var(--dm-text-primary) !important;
    }
  </style>
  
  <!-- Session Configuration -->
  <?php
  // Master switch: SESSION_TIMEOUT_ENABLED in .env (true = on, false = off).
  // When off, the inactivity countdown, warning modal and auto-logout are all skipped client-side.
  $sessionTimeoutEnabled = !in_array(
      strtolower((string) Env::get('SESSION_TIMEOUT_ENABLED', 'true')),
      ['false', '0', 'off', 'no'],
      true
  );
  $sessionTimeoutSecs = $sessionTimeoutEnabled
      ? (class_exists('Settings') ? (int) Settings::get('security.session_timeout', 120) : 120)
      : 0;
  ?>
  <script>
    window.SESSION_CONFIG = {
      timeoutEnabled: <?= $sessionTimeoutEnabled ? 'true' : 'false' ?>,
      timeoutSecs: <?= (int) $sessionTimeoutSecs ?>,
      loginUrl: '<?= site_url('login.php?session_expired=1') ?>',
      logoutUrl: '<?= site_url('logout.php?session_expired=1') ?>',
      heartbeatUrl: '<?= site_url('api/heartbeat.php') ?>',
      supabaseUrl: '<?= htmlspecialchars(Env::get('SUPABASE_URL') ?? '') ?>',
      supabaseKey: '<?= htmlspecialchars(Env::get('SUPABASE_KEY') ?? '') ?>'
    };
  </script>
  <!-- Common JS Utilities -->
  <script src="<?= site_url('assets/js/common.js'); ?>?v=<?= filemtime(__DIR__ . '/../assets/js/common.js') ?>"></script>
  <!-- Universal AJAX CRUD Engine -->
  <script src="<?= site_url('assets/js/crud-ajax.js'); ?>?v=<?= filemtime(__DIR__ . '/../assets/js/crud-ajax.js') ?>"></script>
  <!-- Offline Transaction Queue & Auto-Sync (Bypassed) -->
  <!-- <script src="<?= site_url('assets/js/offline-sync.js'); ?>"></script> -->
  <!-- Supabase Realtime Client (Deferred) -->
  <script src="https://cdn.jsdelivr.net/npm/@supabase/supabase-js@2" defer></script>
  <script src="<?= site_url('assets/js/supabase-config.js'); ?>?v=<?= filemtime(__DIR__ . '/../assets/js/supabase-config.js') ?>" defer></script>
  <link rel="manifest" href="<?= site_url('manifest.json'); ?>">
</head>
<?php if (!$minimalHeader) {
    include_once __DIR__ . '/data-mask.php';
    include_once __DIR__ . '/accessibility.php';
} ?>
<body class="bg-white font-sans antialiased text-slate-800 min-h-screen flex flex-col">

<!-- Skip to Main Content Link for Keyboard Accessibility (WCAG 2.4.1) -->
<a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-[10000] focus:px-4 focus:py-2.5 focus:bg-amber-500 focus:text-slate-950 focus:font-bold focus:rounded-xl focus:shadow-2xl focus:outline-none focus:ring-4 focus:ring-slate-900 transition">
  Skip to main content
</a>

<!-- Synced Page Navigation Loading Indicator -->
<div id="pageNavProgress" aria-hidden="true">
  <div id="pageNavProgressBar" class="nav-progress-bar"></div>
</div>
<div id="pageNavLoader" role="status" aria-live="polite" aria-hidden="true">
  <div class="nav-loader-card flex flex-col items-center gap-3 px-7 py-5 rounded-2xl bg-white dark:bg-slate-800 border border-brand-border dark:border-slate-700 shadow-2xl w-[280px]">
    <progress id="pageNavRing" value="0" max="100" aria-label="Page loading progress" aria-valuetext="0%" class="sr-only"></progress>
    <div class="bouncing-balls" aria-hidden="true">
      <div class="ball-wrap"><div class="ball"></div><div class="ball-shadow"></div></div>
      <div class="ball-wrap"><div class="ball"></div><div class="ball-shadow"></div></div>
      <div class="ball-wrap"><div class="ball"></div><div class="ball-shadow"></div></div>
    </div>
    <div class="w-full text-center">
      <div id="pageNavLoaderLabel" class="text-sm font-bold text-slate-800 dark:text-slate-100 leading-tight truncate">Loading page...</div>
      <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400 mt-1.5 mb-1.5">
        <span id="pageNavLoaderStage">Connecting to server...</span>
        <span id="pageNavPct" class="font-bold text-brand-dark dark:text-brand-medium tabular-nums" aria-hidden="true">0%</span>
      </div>
      <div class="nav-card-track" aria-hidden="true">
        <div id="pageNavCardBar" class="nav-card-fill"></div>
      </div>
    </div>
  </div>
</div>

<!-- PWA Install Prompt -->
<div id="pwa-install-prompt" class="hidden fixed bottom-4 right-4 bg-white border border-slate-200 shadow-xl rounded-xl p-4 flex flex-col sm:flex-row items-center gap-4 z-50">
  <div class="flex items-center gap-3">
    <img src="<?= site_url('assets/images/logo.png'); ?>" alt="App Logo" class="h-10 w-10 object-contain">
    <div class="flex flex-col">
      <span class="text-sm font-bold text-slate-800">Install Civentral</span>
      <span class="text-xs text-slate-500">Add to home screen for offline access</span>
    </div>
  </div>
  <div class="flex items-center gap-2 w-full sm:w-auto">
    <button id="pwa-install-btn" class="flex-1 sm:flex-none bg-brand-medium text-white px-4 py-2 rounded-lg text-xs font-bold hover:bg-brand-dark transition-colors">Install App</button>
    <button id="pwa-dismiss-btn" class="px-3 py-2 text-slate-400 hover:text-slate-600 transition-colors"><i class="fa-solid fa-xmark"></i></button>
  </div>
</div>

  <header role="banner" class="bg-white border-b border-slate-200 h-20 px-6 flex items-center justify-between sticky top-0 z-40 shadow-xs shrink-0">
    <div class="flex items-center space-x-4 text-brand-dark">
        <div class="shrink-0 flex items-center justify-center">
          <img src="<?= site_url('assets/images/logo.png'); ?>" alt="Logo" class="h-16 w-auto object-contain">
        </div>
    <div class="flex flex-col">
      <span class="text-base font-black tracking-[0.15em] uppercase leading-none">CIVENTRAL</span>
      <span class="text-[9px] font-bold text-brand-medium tracking-widest uppercase mt-1">Caloocan Portal</span>
    </div>
  </div>

    <?php if (!$minimalHeader): ?>
    <div class="flex items-center space-x-3">
      
      <div class="hidden md:flex items-center space-x-2 text-slate-500 font-mono text-xs font-semibold">
        <i class="fa-solid fa-calendar-day text-brand-medium"></i>
        <span id="headerClock">Loading System Time...</span>
      </div>
      
      <div class="hidden md:block h-6 w-px bg-slate-200"></div>

      <!-- Offline & Sync Status Indicator -->
      <div id="offlineSyncWidget" onclick="if(typeof CiventralOfflineSync!=='undefined')CiventralOfflineSync.syncNow()" title="Click to synchronize offline transactions" class="hidden items-center gap-2 px-3 py-1.5 rounded-xl border text-xs font-bold transition-all shadow-xs cursor-pointer bg-amber-50 text-amber-700 border-amber-200">
        <span id="offlineIndicatorDot" class="w-2 h-2 rounded-full bg-amber-500"></span>
        <i id="offlineSyncIcon" class="fa-solid fa-cloud-arrow-up text-xs"></i>
        <span id="offlineSyncText">Checking Sync...</span>
      </div>

      <!-- 1-Click Dark/Light Mode Quick Toggle Button -->
      <button type="button" id="quickThemeToggleBtn" onclick="toggleQuickTheme()" 
              class="p-2 text-slate-500 hover:text-brand-dark rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition focus:outline-none cursor-pointer flex items-center justify-center"
              title="Toggle Dark / Light Mode" aria-label="Toggle Dark Mode">
        <i id="quickThemeIcon" class="fa-solid fa-moon text-base"></i>
      </button>

      <!-- Notification Bell Icon & Dropdown Container -->
      <div class="relative inline-block">
        <button type="button" id="notifBellBtn" onclick="toggleNotificationDropdown(event)" class="relative p-2 text-slate-400 hover:text-brand-dark rounded-lg hover:bg-slate-50 transition focus:outline-none cursor-pointer" title="Alerts & Notifications">
          <i class="fa-solid fa-bell text-lg"></i>
          <span id="notifBadgeCount" class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 bg-rose-500 text-white text-[10px] font-extrabold rounded-full flex items-center justify-center ring-2 ring-white shadow-xs leading-none z-10 pointer-events-none <?php echo $initialUnreadCount > 0 ? '' : 'hidden'; ?>"><?php echo $initialUnreadCount > 99 ? '99+' : $initialUnreadCount; ?></span>
        </button>

        <!-- Dropdown Popover Panel -->
        <div id="notificationDropdown" class="hidden absolute right-0 top-full mt-2 w-80 sm:w-96 bg-white rounded-2xl shadow-2xl border border-slate-100 z-50 overflow-hidden transition-all duration-200 origin-top-right max-h-[85vh] flex flex-col">
          <!-- Dropdown Header -->
          <div class="px-4 py-3 bg-slate-50/90 border-b border-slate-100 flex items-center justify-between flex-shrink-0">
            <div class="flex items-center gap-1.5 text-xs font-bold text-slate-800">
              <i class="fas fa-bell text-brand-medium text-xs"></i>
              <span>Notifications</span>
              <span id="dropdownNotifBadge" class="px-2 py-0.5 <?php echo $initialUnreadCount > 0 ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700'; ?> rounded-full text-[9px] font-extrabold ml-1"><?php echo $initialUnreadCount; ?> New</span>
            </div>
            <button type="button" onclick="markAllNotificationsRead(event)" class="text-[10px] text-brand-medium hover:text-brand-dark font-semibold transition-colors flex items-center gap-1 cursor-pointer">
              <i class="fas fa-check-circle text-[10px]"></i> Mark read
            </button>
          </div>

          <!-- Notification Filter Tabs: All & Unread -->
          <div class="px-3 py-2 bg-slate-50/80 border-b border-slate-100 flex items-center justify-between text-xs font-semibold flex-shrink-0 gap-2">
            <div class="flex items-center gap-1 p-0.5 bg-slate-200/70 rounded-xl w-full">
              <button type="button" id="notifTabUnread" onclick="switchNotifTab('unread', event)"
                      class="flex-1 py-1 px-3 text-[11px] font-bold rounded-lg text-center transition-all cursor-pointer bg-white text-slate-800 shadow-xs">
                Unread <span id="notifTabUnreadCount" class="ml-1 px-1.5 py-0.2 bg-rose-100 text-rose-700 rounded-full text-[9px]"><?php echo $initialUnreadCount; ?></span>
              </button>
              <button type="button" id="notifTabAll" onclick="switchNotifTab('all', event)"
                      class="flex-1 py-1 px-3 text-[11px] font-bold rounded-lg text-center transition-all cursor-pointer text-slate-500 hover:text-slate-800">
                All
              </button>
            </div>
          </div>

          <!-- Dropdown Items Feed (Scrollable with optional No-Limit view) -->
          <div id="notifItemsContainer" class="overflow-y-auto divide-y divide-slate-100 custom-scroll flex-1 transition-all duration-300" style="max-height: 280px; overflow-y: auto; -webkit-overflow-scrolling: touch;">
            
            <!-- Empty State -->
            <div id="notifEmptyState" class="hidden p-6 text-center text-slate-400">
              <i class="fas fa-bell-slash text-2xl text-slate-300 mb-2"></i>
              <p class="text-xs font-semibold">No notifications found in this view</p>
            </div>

            <?php if (!empty($headerNotifications)): ?>
              <?php foreach ($headerNotifications as $n): ?>
                <?php $isRead = !empty($n['is_read']); ?>
                <a href="<?php echo htmlspecialchars($n['url']); ?>"
                   data-notif-id="<?php echo htmlspecialchars($n['id']); ?>"
                   data-notif-status="<?php echo $isRead ? 'read' : 'unread'; ?>"
                   class="notif-item p-3 hover:bg-slate-50/80 transition flex items-start gap-2.5 block relative group">
                  <?php if (!$isRead): ?>
                    <span class="unread-dot w-2 h-2 rounded-full bg-rose-500 absolute top-3.5 right-3"></span>
                  <?php endif; ?>
                  <div class="w-7 h-7 rounded-full <?php echo htmlspecialchars($n['icon_bg']); ?> flex items-center justify-center flex-shrink-0 mt-0.5">
                    <i class="<?php echo htmlspecialchars($n['icon']); ?> <?php echo htmlspecialchars($n['icon_color']); ?> text-xs"></i>
                  </div>
                  <div class="flex-1 min-w-0 pr-3">
                    <div class="flex items-center justify-between">
                      <p class="text-xs font-bold <?php echo htmlspecialchars($n['title_color']); ?> truncate"><?php echo htmlspecialchars($n['title']); ?></p>
                      <span class="text-[9px] text-slate-400 flex-shrink-0 ml-1"><?php echo htmlspecialchars($n['time']); ?></span>
                    </div>
                    <p class="text-[10px] text-slate-600 mt-0.5 line-clamp-2"><?php echo htmlspecialchars($n['message']); ?></p>
                  </div>
                </a>
              <?php endforeach; ?>
            <?php else: ?>
              <div class="p-6 text-center text-slate-400">
                <i class="fas fa-bell-slash text-2xl text-slate-300 mb-2"></i>
                <p class="text-xs font-semibold text-slate-600">No active notifications</p>
                <p class="text-[10px] text-slate-400 mt-0.5">You're all caught up! Real-time alerts will appear here.</p>
              </div>
            <?php endif; ?>

          </div>

          <!-- Dropdown Footer with "See previous notification" -->
          <div class="px-3 py-2 bg-slate-50 border-t border-slate-100 text-center flex-shrink-0">
            <button type="button" id="seePreviousNotifBtn" onclick="toggleSeePreviousNotifications(event)" class="w-full py-1.5 px-3 text-xs font-bold text-brand-dark hover:text-brand-medium hover:bg-slate-100 transition rounded-xl flex items-center justify-center gap-1.5 cursor-pointer">
              <i class="fas fa-history text-xs"></i>
              <span id="seePreviousNotifText">See previous notification</span>
            </button>
          </div>
        </div>
      </div>

      <!-- User Profile & Personal Settings Dropdown Container -->
      <div class="relative inline-block">
        <button type="button" id="userProfileBtn" onclick="toggleProfileDropdown(event)"
                class="flex items-center space-x-2 p-1.5 rounded-xl hover:bg-slate-100/80 transition-all duration-200 text-left select-none focus:outline-none cursor-pointer border border-transparent hover:border-slate-200">
          <div class="h-8 w-8 rounded-lg bg-brand-light border border-brand-border flex items-center justify-center text-brand-dark font-extrabold text-xs shadow-xs">
            <?php echo htmlspecialchars($initials); ?>
          </div>
          <div class="hidden sm:flex flex-col">
            <span class="text-xs font-bold text-slate-700 leading-none flex items-center gap-1">
              <span id="headerUserFullName"><?php echo htmlspecialchars($fullName); ?></span>
              <i class="fas fa-chevron-down text-[9px] text-slate-400"></i>
            </span>
            <span class="text-[9px] font-bold text-slate-400 uppercase mt-0.5 tracking-wider"><?php echo htmlspecialchars($userTier . ' • ' . $displayRole); ?></span>
          </div>
        </button>

        <!-- Profile & Settings Dropdown Menu -->
        <div id="profileDropdown" class="hidden absolute right-0 top-full mt-2 w-64 bg-white rounded-2xl shadow-2xl border border-slate-100 z-50 overflow-hidden transition-all duration-200 origin-top-right">
          
          <!-- Profile Card Header -->
          <div class="p-3.5 bg-slate-50/80 border-b border-slate-100 flex items-center gap-3">
            <div class="h-10 w-10 rounded-xl bg-c3 text-white flex items-center justify-center font-extrabold text-sm shadow-sm flex-shrink-0">
              <?php echo htmlspecialchars($initials); ?>
            </div>
            <div class="min-w-0 flex-1">
              <p id="dropdownUserFullName" class="text-xs font-bold text-slate-800 truncate"><?php echo htmlspecialchars($fullName); ?></p>
              <p class="text-[10px] font-medium text-slate-500 truncate"><?php echo htmlspecialchars($email); ?></p>
              <div class="flex flex-wrap items-center gap-1 mt-1">
                <span class="inline-block px-2 py-0.5 bg-c3/10 text-c3 rounded-md text-[8px] font-extrabold uppercase tracking-wide">
                  <?php echo htmlspecialchars($userTier); ?>
                </span>
                <span class="text-[9px] font-semibold text-slate-500 truncate">
                  <?php echo htmlspecialchars($displayRole); ?>
                </span>
              </div>
            </div>
          </div>

          <!-- Menu Links -->
          <div class="py-1.5">
            <a href="<?= site_url('pages/profile.php#profile') ?>" class="w-full px-4 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-c3 flex items-center gap-2.5 transition text-left cursor-pointer">
              <div class="w-6 h-6 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center flex-shrink-0 text-xs">
                <i class="fas fa-user-circle"></i>
              </div>
              <span>My Profile</span>
            </a>
          </div>

          <div class="border-t border-slate-100 my-0.5"></div>
        </div>
      </div>
    </div>
    <?php endif; ?>
  </header>

  <!-- ============================================================ -->
  <!-- VIEW MY PROFILE MODAL                                       -->
  <!-- ============================================================ -->
  <div id="userProfileModal" class="fixed inset-0 z-[999] hidden overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4 transition-all duration-300">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-100 w-full max-w-md overflow-hidden flex flex-col animate-scaleUp">
      <!-- Header -->
      <div class="px-5 py-4 bg-slate-50 border-b border-slate-100 flex items-center justify-between">
        <div class="flex items-center gap-2 text-sm font-bold text-slate-800">
          <div class="w-8 h-8 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center">
            <i class="fas fa-id-badge text-sm"></i>
          </div>
          <span>Staff Profile Details</span>
        </div>
        <button type="button" onclick="closeUserProfileModal()" class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-200/60 flex items-center justify-center transition cursor-pointer">
          <i class="fas fa-times text-sm"></i>
        </button>
      </div>
      <!-- Profile Card Body -->
      <div class="p-5 space-y-4">
        <div class="flex items-center gap-4 bg-blue-50/60 p-3.5 rounded-2xl border border-blue-100/80">
          <div class="w-14 h-14 rounded-2xl bg-c3 text-white flex items-center justify-center font-extrabold text-xl shadow-md flex-shrink-0">
            <?php echo htmlspecialchars($initials); ?>
          </div>
          <div class="min-w-0 flex-1">
            <h3 class="text-sm font-bold text-slate-800 truncate"><?php echo htmlspecialchars($fullName); ?></h3>
            <p class="text-xs font-semibold text-c3"><?php echo htmlspecialchars($userTier . ' — ' . $displayRole); ?></p>
            <p class="text-[10px] text-slate-500 mt-0.5">Emp ID: <span class="font-mono font-bold text-slate-700"><?php echo htmlspecialchars($employeeId ?: ('EMP-' . str_pad((string)$currentUserId, 4, '0', STR_PAD_LEFT))); ?></span></p>
          </div>
        </div>

        <!-- Detail Fields -->
        <div class="space-y-2.5 text-xs">
          <div class="flex items-center justify-between p-2.5 bg-slate-50 rounded-xl">
            <span class="text-slate-500 font-semibold flex items-center gap-2">
              <i class="fas fa-envelope text-slate-400"></i> Email Address
            </span>
            <span class="font-bold text-slate-800"><?php echo htmlspecialchars($email); ?></span>
          </div>

          <div class="flex items-center justify-between p-2.5 bg-slate-50 rounded-xl">
            <span class="text-slate-500 font-semibold flex items-center gap-2">
              <i class="fas fa-building text-slate-400"></i> Department / Division
            </span>
            <span class="font-bold text-slate-800"><?php echo htmlspecialchars(!empty($department) ? $department : 'City Health Department'); ?></span>
          </div>

          <div class="flex items-center justify-between p-2.5 bg-slate-50 rounded-xl">
            <span class="text-slate-500 font-semibold flex items-center gap-2">
              <i class="fas fa-location-dot text-slate-400"></i> Assigned Station
            </span>
            <span class="font-bold text-slate-800"><?php echo htmlspecialchars($assignedStation); ?></span>
          </div>

          <div class="flex items-center justify-between p-2.5 bg-slate-50 rounded-xl">
            <span class="text-slate-500 font-semibold flex items-center gap-2">
              <i class="fas fa-phone text-slate-400"></i> Contact Phone
            </span>
            <span class="font-bold text-slate-800"><?php echo htmlspecialchars(!empty($contact) ? $contact : 'Not specified'); ?></span>
          </div>

          <div class="flex items-center justify-between p-2.5 bg-slate-50 rounded-xl">
            <span class="text-slate-500 font-semibold flex items-center gap-2">
              <i class="fas fa-shield-check text-slate-400"></i> User Type &amp; Status
            </span>
            <span class="px-2 py-0.5 bg-emerald-100 text-emerald-700 rounded-md text-[9px] font-extrabold"><?php echo htmlspecialchars($userStatus === 'Active' ? 'Active • ' . $userTier : $userStatus); ?></span>
          </div>
        </div>
      </div>

      <!-- Footer -->
      <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex items-center justify-between text-xs">
        <button type="button" onclick="closeUserProfileModal(); openPersonalSettingsModal();" class="text-c3 hover:underline font-bold flex items-center gap-1">
          <i class="fas fa-sliders text-[10px]"></i> Edit Personal Settings
        </button>
        <button type="button" onclick="closeUserProfileModal()" class="px-4 py-1.5 bg-slate-200 text-slate-700 font-bold rounded-xl hover:bg-slate-300 transition cursor-pointer">
          Close
        </button>
      </div>
    </div>
  </div>

  <!-- ============================================================ -->
  <!-- PERSONAL SETTINGS MODAL                                      -->
  <!-- ============================================================ -->
  <div id="personalSettingsModal" class="fixed inset-0 z-[999] hidden overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4 transition-all duration-300">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-100 w-full max-w-lg overflow-hidden flex flex-col animate-scaleUp">
      <!-- Header -->
      <div class="px-5 py-4 bg-slate-50 border-b border-slate-100 flex items-center justify-between">
        <div class="flex items-center gap-2 text-sm font-bold text-slate-800">
          <div class="w-8 h-8 rounded-xl bg-purple-100 text-purple-600 flex items-center justify-center">
            <i class="fas fa-sliders text-sm"></i>
          </div>
          <span>Personal Preferences &amp; Settings</span>
        </div>
        <button type="button" onclick="closePersonalSettingsModal()" class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-200/60 flex items-center justify-center transition cursor-pointer">
          <i class="fas fa-times text-sm"></i>
        </button>
      </div>

      <!-- Body Form -->
      <form id="personalSettingsForm" onsubmit="handlePersonalSettingsSave(event)" class="p-5 space-y-4 text-xs">
        
        <!-- Display & Account Preferences -->
        <div class="space-y-2">
          <h4 class="font-extrabold text-slate-800 uppercase text-[10px] tracking-wider text-slate-400 flex items-center gap-1.5">
            <i class="fas fa-user-gear"></i> Account Display Info
          </h4>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label for="settingsDisplayName" class="block font-bold text-slate-700 mb-1">Display Name</label>
              <input type="text" id="settingsDisplayName" value="<?php echo htmlspecialchars($fullName); ?>"
                     class="w-full border border-slate-200 rounded-xl px-3 py-2 focus:ring-2 focus:ring-c3 outline-none transition" />
            </div>
            <div>
              <label for="settingsContact" class="block font-bold text-slate-700 mb-1">Contact Phone</label>
              <input type="text" id="settingsContact" value="<?php echo htmlspecialchars($contact ?: '+63 917 000 0000'); ?>"
                     class="w-full border border-slate-200 rounded-xl px-3 py-2 focus:ring-2 focus:ring-c3 outline-none transition" />
            </div>
          </div>
          <div class="flex items-center gap-2 pt-1">
            <span class="px-2.5 py-1 bg-slate-100 text-slate-600 rounded-lg text-[10px] font-bold">
              ID: <?php echo htmlspecialchars($employeeId ?: ('EMP-' . $currentUserId)); ?>
            </span>
            <span class="px-2.5 py-1 bg-c3/10 text-c3 rounded-lg text-[10px] font-bold">
              <?php echo htmlspecialchars($userTier . ': ' . $displayRole); ?>
            </span>
            <span class="px-2.5 py-1 bg-slate-100 text-slate-600 rounded-lg text-[10px] font-bold">
              Dept: <?php echo htmlspecialchars($department); ?>
            </span>
          </div>
        </div>

        <!-- Appearance & Dark Mode Settings -->
        <div class="space-y-2 pt-3 border-t border-slate-100">
          <h4 class="font-extrabold text-slate-800 uppercase text-[10px] tracking-wider text-slate-400 flex items-center gap-1.5">
            <i class="fas fa-moon"></i> Appearance &amp; Dark Mode
          </h4>
          
          <div class="grid grid-cols-3 gap-2">
            <button type="button" onclick="applyPortalTheme('light')" id="themeBtnLight"
                    class="p-2.5 rounded-xl border border-slate-200 text-center hover:bg-slate-50 transition cursor-pointer flex flex-col items-center gap-1 font-bold text-slate-700">
              <i class="fas fa-sun text-amber-500 text-base"></i>
              <span>Light Mode</span>
            </button>
            <button type="button" onclick="applyPortalTheme('dark')" id="themeBtnDark"
                    class="p-2.5 rounded-xl border border-slate-200 text-center hover:bg-slate-50 transition cursor-pointer flex flex-col items-center gap-1 font-bold text-slate-700">
              <i class="fas fa-moon text-indigo-600 text-base"></i>
              <span>Dark Mode</span>
            </button>
            <button type="button" onclick="applyPortalTheme('system')" id="themeBtnSystem"
                    class="p-2.5 rounded-xl border border-slate-200 text-center hover:bg-slate-50 transition cursor-pointer flex flex-col items-center gap-1 font-bold text-slate-700">
              <i class="fas fa-desktop text-slate-500 text-base"></i>
              <span>System</span>
            </button>
          </div>

          <label class="flex items-center justify-between p-2.5 bg-slate-50 rounded-xl cursor-pointer hover:bg-slate-100/80 transition mt-2">
            <div class="flex items-center gap-2 font-bold text-slate-700">
              <i class="fas fa-circle-half-stroke text-c3"></i>
              <span>Enable Dark Mode Portal Theme</span>
            </div>
            <input type="checkbox" id="settingsDarkModeToggle" onchange="applyPortalTheme(this.checked ? 'dark' : 'light')" class="w-4 h-4 text-c3 rounded border-slate-300 focus:ring-c3 cursor-pointer" />
          </label>
        </div>

        <!-- Data Privacy & Citizen Confidentiality (Data Masking) -->
        <div class="space-y-2 pt-3 border-t border-slate-100">
          <h4 class="font-extrabold text-slate-800 uppercase text-[10px] tracking-wider text-slate-400 flex items-center gap-1.5">
            <i class="fas fa-shield-halved"></i> Data Privacy &amp; Citizen Confidentiality
          </h4>
          
          <label class="flex items-center justify-between p-2.5 bg-slate-50 rounded-xl cursor-pointer hover:bg-slate-100/80 transition">
            <div class="flex items-center gap-2 font-bold text-slate-700">
              <i id="settingsMaskIcon" class="fa-solid fa-eye-slash text-slate-500"></i>
              <div>
                <span>Mask Citizen Confidential Data</span>
                <p class="text-[10px] text-slate-400 font-normal">Hides names, contact info, and patient IDs across tables (Shortcut: Ctrl+Shift+D)</p>
              </div>
            </div>
            <div class="flex items-center gap-2">
              <span id="settingsMaskBadge" class="px-2 py-0.5 bg-slate-200 text-slate-700 rounded-md text-[9px] font-extrabold uppercase">Hidden</span>
              <input type="checkbox" id="settingsDataMaskToggle" onchange="if(typeof toggleDataMask==='function')toggleDataMask()" class="w-4 h-4 text-c3 rounded border-slate-300 focus:ring-c3 cursor-pointer" />
            </div>
          </label>
        </div>

        <!-- Accessibility & Ergonomics -->
        <div class="space-y-2 pt-3 border-t border-slate-100">
          <h4 class="font-extrabold text-slate-800 uppercase text-[10px] tracking-wider text-slate-400 flex items-center gap-1.5">
            <i class="fa-solid fa-universal-access"></i> Accessibility &amp; Ergonomics
          </h4>
          <button type="button" onclick="if(window.CiventralA11y) CiventralA11y.openModal()" class="w-full flex items-center justify-between p-2.5 bg-slate-50 rounded-xl hover:bg-slate-100 transition text-left cursor-pointer border border-slate-200">
            <div class="flex items-center gap-2 font-bold text-slate-700">
              <i class="fa-universal-access text-amber-500"></i>
              <div>
                <span>Keyboard &amp; Visual Assistance</span>
                <p class="text-[10px] text-slate-400 font-normal">Enhanced focus rings, text scaling &amp; shortcut guide (Alt+K)</p>
              </div>
            </div>
            <i class="fa-solid fa-arrow-up-right-from-square text-xs text-slate-400"></i>
          </button>
        </div>

        <!-- Portal Display Preferences -->
        <div class="space-y-2 pt-3 border-t border-slate-100">
          <h4 class="font-extrabold text-slate-800 uppercase text-[10px] tracking-wider text-slate-400 flex items-center gap-1.5">
            <i class="fas fa-display"></i> Employee Portal Preferences
          </h4>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label for="settingsDefaultView" class="block font-bold text-slate-700 mb-1">Default Portal Start Page</label>
              <select id="settingsDefaultView" class="w-full border border-slate-200 rounded-xl px-3 py-2 focus:ring-2 focus:ring-c3 outline-none transition bg-white">
                <option value="dashboard.php">Main Dashboard</option>
                <option value="modules/healthservices/consultations.php">Health Center</option>
                <option value="pages/ai_insights.php">AI Analytics</option>
                <option value="management/user_management.php">User Management</option>
              </select>
            </div>
            <div class="flex items-end">
              <label class="w-full flex items-center justify-between p-2 bg-slate-50 rounded-xl cursor-pointer hover:bg-slate-100 transition border border-slate-200">
                <span class="font-bold text-slate-700 text-[11px]">Compact Grid Layout</span>
                <input type="checkbox" id="settingsCompactView" class="w-4 h-4 text-c3 rounded border-slate-300 focus:ring-c3 cursor-pointer" />
              </label>
            </div>
          </div>
        </div>

        <!-- Staff Notification Preferences -->
        <div class="space-y-2 pt-3 border-t border-slate-100">
          <h4 class="font-extrabold text-slate-800 uppercase text-[10px] tracking-wider text-slate-400 flex items-center gap-1.5">
            <i class="fas fa-bell"></i> Staff Notification Preferences
          </h4>
          
          <div class="space-y-2">
            <label class="flex items-center justify-between p-2.5 bg-slate-50 rounded-xl cursor-pointer hover:bg-slate-100/80 transition">
              <span class="font-bold text-slate-700">Urgent Outbreak Desktop Alerts</span>
              <input type="checkbox" id="settingsNotifOutbreak" checked class="w-4 h-4 text-c3 rounded border-slate-300 focus:ring-c3 cursor-pointer" />
            </label>

            <label class="flex items-center justify-between p-2.5 bg-slate-50 rounded-xl cursor-pointer hover:bg-slate-100/80 transition">
              <span class="font-bold text-slate-700">Sanitation Permit Expiry Email Digest</span>
              <input type="checkbox" id="settingsNotifExpiry" checked class="w-4 h-4 text-c3 rounded border-slate-300 focus:ring-c3 cursor-pointer" />
            </label>

            <label class="flex items-center justify-between p-2.5 bg-slate-50 rounded-xl cursor-pointer hover:bg-slate-100/80 transition">
              <span class="font-bold text-slate-700">Realtime Notification Chime</span>
              <input type="checkbox" id="settingsNotifSound" class="w-4 h-4 text-c3 rounded border-slate-300 focus:ring-c3 cursor-pointer" />
            </label>
          </div>
        </div>

        <!-- Footer Actions -->
        <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
          <button type="button" onclick="closePersonalSettingsModal()"
                  class="px-4 py-2 bg-slate-100 text-slate-600 font-semibold rounded-xl hover:bg-slate-200 transition cursor-pointer">
            Cancel
          </button>
          <button type="submit"
                  class="px-4 py-2 bg-c3 hover:bg-c3d text-white font-bold rounded-xl shadow-md transition cursor-pointer flex items-center gap-1.5">
            <i class="fas fa-save"></i> Save Settings
          </button>
        </div>
      </form>
    </div>
  </div>

  <script>
  function applyPortalTheme(mode) {
    localStorage.setItem('portal_theme', mode);
    const isDark = (mode === 'dark') || (mode === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
    
    if (isDark) {
      document.documentElement.classList.add('dark');
    } else {
      document.documentElement.classList.remove('dark');
    }

    const quickIcon = document.getElementById('quickThemeIcon');
    if (quickIcon) {
      if (isDark) {
        quickIcon.className = 'fa-solid fa-sun text-amber-400 text-base';
      } else {
        quickIcon.className = 'fa-solid fa-moon text-slate-500 text-base';
      }
    }

    const toggleBtn = document.getElementById('settingsDarkModeToggle');
    if (toggleBtn) {
      toggleBtn.checked = isDark;
    }

    const btnLight = document.getElementById('themeBtnLight');
    const btnDark = document.getElementById('themeBtnDark');
    const btnSys = document.getElementById('themeBtnSystem');

    const activeStyle = 'border-c3 bg-c3/10 ring-2 ring-c3/30';
    const inactiveStyle = 'border-slate-200';

    if (btnLight) btnLight.className = mode === 'light' ? `p-2.5 rounded-xl border text-center transition cursor-pointer flex flex-col items-center gap-1 font-bold text-slate-700 ${activeStyle}` : `p-2.5 rounded-xl border text-center hover:bg-slate-50 transition cursor-pointer flex flex-col items-center gap-1 font-bold text-slate-700 ${inactiveStyle}`;
    if (btnDark) btnDark.className = mode === 'dark' ? `p-2.5 rounded-xl border text-center transition cursor-pointer flex flex-col items-center gap-1 font-bold text-slate-700 ${activeStyle}` : `p-2.5 rounded-xl border text-center hover:bg-slate-50 transition cursor-pointer flex flex-col items-center gap-1 font-bold text-slate-700 ${inactiveStyle}`;
    if (btnSys) btnSys.className = mode === 'system' ? `p-2.5 rounded-xl border text-center transition cursor-pointer flex flex-col items-center gap-1 font-bold text-slate-700 ${activeStyle}` : `p-2.5 rounded-xl border text-center hover:bg-slate-50 transition cursor-pointer flex flex-col items-center gap-1 font-bold text-slate-700 ${inactiveStyle}`;
  }

  function toggleQuickTheme() {
    const isDark = document.documentElement.classList.contains('dark');
    applyPortalTheme(isDark ? 'light' : 'dark');
  }

  document.addEventListener('DOMContentLoaded', function() {
    const savedTheme = localStorage.getItem('portal_theme') || 'light';
    applyPortalTheme(savedTheme);
  });

  function toggleNotificationDropdown(e) {
    if (e) e.stopPropagation();
    const profileDd = document.getElementById('profileDropdown');
    if (profileDd) profileDd.classList.add('hidden');

    const dd = document.getElementById('notificationDropdown');
    if (dd) {
      dd.classList.toggle('hidden');
    }
  }

  function toggleProfileDropdown(e) {
    if (e) e.stopPropagation();
    const notifDd = document.getElementById('notificationDropdown');
    if (notifDd) notifDd.classList.add('hidden');

    const profileDd = document.getElementById('profileDropdown');
    if (profileDd) {
      profileDd.classList.toggle('hidden');
    }
  }

  function openUserProfileModal() {
    const profileDd = document.getElementById('profileDropdown');
    if (profileDd) profileDd.classList.add('hidden');
    const modal = document.getElementById('userProfileModal');
    if (modal) {
      modal.classList.remove('hidden');
      document.body.style.overflow = 'hidden';
    }
  }

  function closeUserProfileModal() {
    const modal = document.getElementById('userProfileModal');
    if (modal) {
      modal.classList.add('hidden');
      document.body.style.overflow = '';
    }
  }

  function openPersonalSettingsModal() {
    const profileDd = document.getElementById('profileDropdown');
    if (profileDd) profileDd.classList.add('hidden');

    const currentTheme = localStorage.getItem('portal_theme') || 'light';
    applyPortalTheme(currentTheme);

    const savedName = localStorage.getItem('user_display_name');
    if (savedName) {
      const nameInput = document.getElementById('settingsDisplayName');
      if (nameInput) nameInput.value = savedName;
    }

    if (typeof updateMaskToggleButton === 'function') {
      updateMaskToggleButton();
    }

    const modal = document.getElementById('personalSettingsModal');
    if (modal) {
      modal.classList.remove('hidden');
      document.body.style.overflow = 'hidden';
    }
  }

  function closePersonalSettingsModal() {
    const modal = document.getElementById('personalSettingsModal');
    if (modal) {
      modal.classList.add('hidden');
      document.body.style.overflow = '';
    }
  }

  function handlePersonalSettingsSave(e) {
    e.preventDefault();

    const displayName = document.getElementById('settingsDisplayName').value.trim();
    if (displayName) {
      localStorage.setItem('user_display_name', displayName);
      const nameEls = document.querySelectorAll('#headerUserFullName, #dropdownUserFullName');
      nameEls.forEach(el => el.textContent = displayName);
    }

    closePersonalSettingsModal();
    if (typeof toast !== 'undefined') {
      toast.success('Personal preferences updated successfully!', { title: 'Settings' });
    }
  }

  let currentNotifFilter = 'unread';
  let isNoLimitNotifView = false;

  function switchNotifTab(filter, e) {
    if (e) e.stopPropagation();
    currentNotifFilter = filter;

    const btnAll = document.getElementById('notifTabAll');
    const btnUnread = document.getElementById('notifTabUnread');

    if (filter === 'all') {
      if (btnAll) btnAll.className = 'flex-1 py-1 px-3 text-[11px] font-bold rounded-lg text-center transition-all cursor-pointer bg-white text-slate-800 shadow-xs';
      if (btnUnread) btnUnread.className = 'flex-1 py-1 px-3 text-[11px] font-bold rounded-lg text-center transition-all cursor-pointer text-slate-500 hover:text-slate-800';
    } else {
      if (btnUnread) btnUnread.className = 'flex-1 py-1 px-3 text-[11px] font-bold rounded-lg text-center transition-all cursor-pointer bg-white text-slate-800 shadow-xs';
      if (btnAll) btnAll.className = 'flex-1 py-1 px-3 text-[11px] font-bold rounded-lg text-center transition-all cursor-pointer text-slate-500 hover:text-slate-800';
    }

    applyNotifFilter();
  }

  function applyNotifFilter() {
    const items = document.querySelectorAll('.notif-item');
    let visibleCount = 0;

    items.forEach(item => {
      const status = item.getAttribute('data-notif-status');
      if (currentNotifFilter === 'unread') {
        if (status === 'unread') {
          item.style.display = '';
          visibleCount++;
        } else {
          item.style.display = 'none';
        }
      } else {
        item.style.display = '';
        visibleCount++;
      }
    });

    const emptyState = document.getElementById('notifEmptyState');
    if (emptyState) {
      if (items.length > 0 && visibleCount === 0) {
        emptyState.innerHTML = `
          <i class="fas fa-check-circle text-2xl text-emerald-400 mb-2"></i>
          <p class="text-xs font-semibold text-slate-600">No unread notifications</p>
          <p class="text-[10px] text-slate-400 mt-0.5">All notifications have been marked as read.</p>
        `;
        emptyState.style.display = 'block';
      } else if (items.length === 0) {
        emptyState.style.display = 'none';
      } else {
        emptyState.style.display = 'none';
      }
    }
  }

  function toggleSeePreviousNotifications(e) {
    if (e) e.stopPropagation();
    const container = document.getElementById('notifItemsContainer');
    const btnText = document.getElementById('seePreviousNotifText');
    const btn = document.getElementById('seePreviousNotifBtn');

    isNoLimitNotifView = !isNoLimitNotifView;

    if (isNoLimitNotifView) {
      if (container) {
        container.style.maxHeight = 'none';
        container.style.overflowY = 'visible';
      }
      if (btnText) btnText.textContent = 'Showing all previous notifications (No limit)';
      if (btn) btn.classList.add('bg-brand-light', 'text-brand-dark');
    } else {
      if (container) {
        container.style.maxHeight = '280px';
        container.style.overflowY = 'auto';
      }
      if (btnText) btnText.textContent = 'See previous notification';
      if (btn) btn.classList.remove('bg-brand-light', 'text-brand-dark');
    }
  }

  function updateNotificationCounts() {
    const unreadItems = document.querySelectorAll('#notifItemsContainer .notif-item[data-notif-status="unread"]');
    const totalItems = document.querySelectorAll('#notifItemsContainer .notif-item');
    const unreadCount = unreadItems.length;
    const totalCount = totalItems.length;

    const badgeCount = document.getElementById('notifBadgeCount');
    const dot = document.getElementById('notifBadgeDot');
    const badge = document.getElementById('dropdownNotifBadge');
    const unreadTabCount = document.getElementById('notifTabUnreadCount');
    const allTabCount = document.getElementById('notifTabAllCount');

    if (badgeCount) {
      if (unreadCount > 0) {
        badgeCount.textContent = unreadCount > 99 ? '99+' : unreadCount;
        badgeCount.classList.remove('hidden');
        badgeCount.style.display = 'flex';
      } else {
        badgeCount.textContent = '0';
        badgeCount.classList.add('hidden');
        badgeCount.style.display = 'none';
      }
    }
    if (dot) {
      if (unreadCount > 0) {
        dot.classList.remove('hidden');
      } else {
        dot.classList.add('hidden');
      }
    }
    if (badge) {
      if (unreadCount > 0) {
        badge.textContent = `${unreadCount} New`;
        badge.className = 'px-2 py-0.5 bg-rose-100 text-rose-700 rounded-full text-[9px] font-extrabold ml-1';
      } else {
        badge.textContent = '0 New';
        badge.className = 'px-2 py-0.5 bg-emerald-100 text-emerald-700 rounded-full text-[9px] font-extrabold ml-1';
      }
    }
    if (unreadTabCount) {
      unreadTabCount.textContent = unreadCount;
    }
    if (allTabCount) {
      allTabCount.textContent = totalCount;
    }
  }

  function markAllNotificationsRead(e) {
    if (e) e.stopPropagation();
    if (typeof toast !== 'undefined') {
      toast.success('All notifications marked as read');
    }

    const items = document.querySelectorAll('#notifItemsContainer .notif-item');
    const unreadIds = [];

    items.forEach(item => {
      const id = item.getAttribute('data-notif-id');
      const status = item.getAttribute('data-notif-status');
      if (id && status !== 'read') {
        unreadIds.push(id);
      }
      item.setAttribute('data-notif-status', 'read');
      const unreadDot = item.querySelector('.unread-dot');
      if (unreadDot) unreadDot.remove();
    });

    updateNotificationCounts();
    applyNotifFilter();

    // Persist directly to database via API (Zero LocalStorage)
    if (unreadIds.length > 0) {
      fetch('<?php echo site_url('api/notifications.php?action=mark_read'); ?>', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({ notification_ids: unreadIds })
      }).catch(err => console.error('Notif DB read sync error:', err));
    }
  }

  // Handle individual notification clicks and persist directly to Database
  document.addEventListener('DOMContentLoaded', function() {
    const notifContainer = document.getElementById('notifItemsContainer');
    if (notifContainer) {
      notifContainer.addEventListener('click', function(e) {
        const item = e.target.closest('.notif-item');
        if (item) {
          const id = item.getAttribute('data-notif-id');
          const currentStatus = item.getAttribute('data-notif-status');
          
          if (id && currentStatus !== 'read') {
            item.setAttribute('data-notif-status', 'read');
            const unreadDot = item.querySelector('.unread-dot');
            if (unreadDot) unreadDot.remove();
            updateNotificationCounts();

            // Persist directly to Database via API (Zero LocalStorage)
            fetch('<?php echo site_url('api/notifications.php?action=mark_read'); ?>', {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
              },
              body: JSON.stringify({ notification_ids: [id] })
            }).catch(err => console.error('Notif DB read sync error:', err));
          }
        }
      });
    }

    updateNotificationCounts();
    applyNotifFilter();
  });

  // Close dropdowns on click outside or ESC key
  document.addEventListener('click', function(e) {
    const dd = document.getElementById('notificationDropdown');
    const btn = document.getElementById('notifBellBtn');
    if (dd && !dd.classList.contains('hidden')) {
      if (!dd.contains(e.target) && (!btn || !btn.contains(e.target))) {
        dd.classList.add('hidden');
      }
    }

    const pDd = document.getElementById('profileDropdown');
    const pBtn = document.getElementById('userProfileBtn');
    if (pDd && !pDd.classList.contains('hidden')) {
      if (!pDd.contains(e.target) && (!pBtn || !pBtn.contains(e.target))) {
        pDd.classList.add('hidden');
      }
    }
  });

  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
      const dd = document.getElementById('notificationDropdown');
      if (dd) dd.classList.add('hidden');

      const pDd = document.getElementById('profileDropdown');
      if (pDd) pDd.classList.add('hidden');

      if (typeof closeUserProfileModal === 'function') {
        closeUserProfileModal();
      }
      if (typeof closePersonalSettingsModal === 'function') {
        closePersonalSettingsModal();
      }
    }
  });

  // ============================================================
  // SYNCED PAGE NAVIGATION LOADER (Adaptive Timing + 0-100% Sync)
  // ============================================================
  (function() {
    var progressEl    = document.getElementById('pageNavProgress');
    var progressBarEl = document.getElementById('pageNavProgressBar');
    var cardBarEl     = document.getElementById('pageNavCardBar');
    var loaderEl      = document.getElementById('pageNavLoader');
    var ringEl        = document.getElementById('pageNavRing');
    var pctEl         = document.getElementById('pageNavPct');
    var labelEl       = document.getElementById('pageNavLoaderLabel');
    var stageEl       = document.getElementById('pageNavLoaderStage');

    var STORAGE_PREFIX = 'civentral_nav_ms:';
    var HANDOFF_KEY    = 'civentral_nav_pending';
    var rafId          = null;
    var activeStart    = 0;
    var currentPct     = 0;
    var isNavigating   = false;

    function getEstimatedDuration(pathname) {
      try {
        var saved = parseFloat(localStorage.getItem(STORAGE_PREFIX + pathname));
        if (!isNaN(saved) && saved >= 300 && saved <= 15000) return saved;
        var globalAvg = parseFloat(localStorage.getItem(STORAGE_PREFIX + '__avg'));
        if (!isNaN(globalAvg) && globalAvg >= 300 && globalAvg <= 15000) return globalAvg;
      } catch (e) {}
      return 1800;
    }

    function recordActualDuration(pathname, elapsedMs) {
      if (elapsedMs < 150 || elapsedMs > 20000) return;
      try {
        var prev = parseFloat(localStorage.getItem(STORAGE_PREFIX + pathname));
        var next = isNaN(prev) ? elapsedMs : Math.round(prev * 0.65 + elapsedMs * 0.35);
        localStorage.setItem(STORAGE_PREFIX + pathname, String(next));

        var prevAvg = parseFloat(localStorage.getItem(STORAGE_PREFIX + '__avg'));
        var nextAvg = isNaN(prevAvg) ? elapsedMs : Math.round(prevAvg * 0.75 + elapsedMs * 0.25);
        localStorage.setItem(STORAGE_PREFIX + '__avg', String(nextAvg));
      } catch (e) {}
    }

    function setProgress(pct) {
      var clamped = Math.max(0, Math.min(100, Math.round(pct)));
      currentPct = clamped;
      if (ringEl) {
        ringEl.setAttribute('value', String(clamped));
        ringEl.setAttribute('aria-valuetext', clamped + '%');
      }
      if (pctEl) {
        pctEl.textContent = clamped + '%';
      }
      if (progressBarEl) {
        progressBarEl.style.width = clamped + '%';
      }
      if (cardBarEl) {
        cardBarEl.style.width = clamped + '%';
      }
      if (stageEl) {
        if (clamped >= 100) {
          stageEl.textContent = 'Ready!';
        } else if (clamped >= 75) {
          stageEl.textContent = 'Almost ready...';
        } else if (clamped >= 40) {
          stageEl.textContent = 'Fetching live records...';
        } else {
          stageEl.textContent = 'Connecting to server...';
        }
      }
    }

    function showPageLoader(labelText, targetPath) {
      if (isNavigating) return;
      isNavigating = true;
      activeStart = performance.now();
      var estimatedMs = getEstimatedDuration(targetPath || window.location.pathname);

      if (labelEl) {
        labelEl.textContent = labelText || 'Loading page...';
      }
      if (progressEl) {
        progressEl.classList.remove('complete');
        progressEl.classList.add('active');
      }
      if (loaderEl) {
        loaderEl.classList.add('active');
        loaderEl.setAttribute('aria-hidden', 'false');
      }

      setProgress(8);

      // Save handoff so the destination page records real load time & completes to 100%
      try {
        sessionStorage.setItem(HANDOFF_KEY, JSON.stringify({
          path: targetPath || window.location.pathname,
          startedAt: Date.now(),
          pct: 8
        }));
      } catch (e) {}

      function tick() {
        if (!isNavigating) return;
        var elapsed = performance.now() - activeStart;
        var ratio = elapsed / estimatedMs;
        // Smooth asymptotic curve calibrated to real route duration, capping at 94% until new page commits
        var nextPct = ratio <= 1
          ? 8 + 77 * (1 - Math.pow(1 - ratio, 2.2))
          : 85 + 9 * (1 - Math.exp(-(ratio - 1) * 0.9));

        if (nextPct > currentPct) {
          setProgress(nextPct);
          try {
            var raw = sessionStorage.getItem(HANDOFF_KEY);
            if (raw) {
              var payload = JSON.parse(raw);
              payload.pct = Math.round(nextPct);
              sessionStorage.setItem(HANDOFF_KEY, JSON.stringify(payload));
            }
          } catch (e) {}
        }
        rafId = requestAnimationFrame(tick);
      }

      if (rafId) cancelAnimationFrame(rafId);
      rafId = requestAnimationFrame(tick);
    }

    function hidePageLoader() {
      isNavigating = false;
      if (rafId) {
        cancelAnimationFrame(rafId);
        rafId = null;
      }
      if (progressEl) {
        progressEl.classList.remove('active', 'complete');
      }
      if (loaderEl) {
        loaderEl.classList.remove('active');
        loaderEl.setAttribute('aria-hidden', 'true');
      }
      setProgress(0);
    }

    // Complete arrival animation (handoff% -> 100% -> fade out) and record real load duration
    function finishArrivalTransition() {
      var raw = null;
      try {
        raw = sessionStorage.getItem(HANDOFF_KEY);
        sessionStorage.removeItem(HANDOFF_KEY);
      } catch (e) {}

      if (!raw) {
        hidePageLoader();
        return;
      }

      try {
        var info = JSON.parse(raw);
        if (info && info.startedAt) {
          var elapsed = Date.now() - info.startedAt;
          recordActualDuration(window.location.pathname, elapsed);
        }
        var startPct = (info && info.pct) ? Math.max(70, Math.min(95, info.pct)) : 85;
        if (progressEl && progressBarEl) {
          progressBarEl.style.transition = 'none';
          progressBarEl.style.width = startPct + '%';
          progressEl.classList.add('active');
          requestAnimationFrame(function() {
            progressBarEl.style.transition = 'width 0.22s ease-out, background-color 0.2s ease';
            progressEl.classList.add('complete');
            progressBarEl.style.width = '100%';
            setTimeout(function() {
              progressEl.classList.remove('active');
              setTimeout(function() {
                progressEl.classList.remove('complete');
                progressBarEl.style.width = '0%';
              }, 260);
            }, 260);
          });
        }
      } catch (e) {
        hidePageLoader();
      }
    }

    window.CiventralPageLoader = { show: showPageLoader, hide: hidePageLoader, setProgress: setProgress };

    document.addEventListener('click', function(e) {
      if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
        return;
      }
      var link = e.target.closest('a[href]');
      if (!link) return;

      var href = (link.getAttribute('href') || '').trim();
      if (!href || href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:') || href.startsWith('tel:')) {
        return;
      }
      if (link.hasAttribute('download') || (link.getAttribute('target') && link.getAttribute('target') !== '_self')) {
        return;
      }
      if (/export\.php|[?&](export|download)=/i.test(href)) {
        return;
      }
      var destPath = window.location.pathname;
      try {
        var dest = new URL(link.href, window.location.origin);
        if (dest.origin !== window.location.origin) return;
        if (dest.pathname === window.location.pathname && dest.search === window.location.search && dest.hash) return;
        destPath = dest.pathname;
      } catch (err) {
        return;
      }

      var rawText = (link.textContent || '').replace(/\s+/g, ' ').trim();
      var label = (rawText && rawText.length <= 42) ? ('Loading ' + rawText + '...') : 'Loading page...';
      showPageLoader(label, destPath);
    });

    window.addEventListener('beforeunload', function() {
      showPageLoader();
    });

    window.addEventListener('pageshow', function(e) {
      if (e.persisted) {
        hidePageLoader();
      }
    });

    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', finishArrivalTransition);
    } else {
      finishArrivalTransition();
    }
  })();
  </script>

  <div id="main-content" tabindex="-1" role="main" class="flex-1 flex relative outline-none">