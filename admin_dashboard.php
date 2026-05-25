<?php
session_start();

// Security Check
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: admin_login.php");
    exit;
}

// Handle Logout if triggered here
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: admin_login.php");
    exit;
}

// Load Real Data from MySQL
include 'db_connect.php';

$sql = "SELECT * FROM registrations ORDER BY submitted_at DESC";
$result = $conn->query($sql);
$real_data = [];

if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $real_data[] = $row;
    }
}

// Separate into Exhibition and Visitors
$visitors = array_filter($real_data, function($item) { return $item['type'] === 'Visitor'; });
$exhibitors = array_filter($real_data, function($item) { return $item['type'] === 'Exhibitor'; });

// Handle Export Request
if (isset($_GET['export']) && isset($_GET['type'])) {
    $type = $_GET['type'];
    $filename = "vibrant_india_" . $type . "s_" . date('Y-m-d') . ".csv";
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    if ($type === 'visitor') {
        fputcsv($output, ['ID', 'Name', 'Company', 'Email', 'Phone', 'Date', 'Status']);
        foreach ($visitors as $row) {
            fputcsv($output, $row);
        }
    } else {
        fputcsv($output, ['ID', 'Name', 'Company', 'Email', 'Phone', 'Category', 'Status']);
        foreach ($exhibitors as $row) {
            fputcsv($output, $row);
        }
    }
    
    fclose($output);
    exit;
}

// Handle Manual Registration & Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['process_registration'])) {
    
    // Check if it's Edit or Add
    if(!empty($_POST['edit_id'])) {
        // Simulate Update
        $msg = "updated";
    } else {
        // Simulate Add
        $msg = "registered";
    }
    
    // In a real app, save $_POST data to DB here.
    
    header("Location: " . $_SERVER['PHP_SELF'] . "?msg=" . $msg);
    exit;
}


// Handle Gallery Image Update (Replace - Smart)
// Handle Gallery Update (Title, Desc, Optional File)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_gallery_id'])) {
    $id = $_POST['update_gallery_id'];
    $title = $_POST['edit_gallery_title'] ?? '';
    $desc = $_POST['edit_gallery_desc'] ?? '';
    $currentPath = $_POST['current_img_path'];
    $targetDir = "vitexpo/";
    
    $newPath = $currentPath; // Default to keeping old image

    // If new file uploaded
    if (isset($_FILES['update_image_file']) && $_FILES['update_image_file']['error'] === 0) {
        $newExt = pathinfo($_FILES["update_image_file"]["name"], PATHINFO_EXTENSION);
        $cleanName = "img_" . time() . "_" . uniqid() . "." . $newExt;
        $fileDest = $targetDir . $cleanName;
        
        if(move_uploaded_file($_FILES["update_image_file"]["tmp_name"], $fileDest)){
            // Delete old file
            if(file_exists($currentPath)) { unlink($currentPath); }
            $newPath = $fileDest;
        }
    }

    // Update DB
    $stmt = $conn->prepare("UPDATE gallery_images SET title=?, description=?, image_path=? WHERE id=?");
    $stmt->bind_param("sssi", $title, $desc, $newPath, $id);
    
    if($stmt->execute()){
         header("Location: " . $_SERVER['PHP_SELF'] . "?msg=img_updated");
         exit;
    }
}

// Handle Gallery New Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_new_gallery'])) {
    $title = $_POST['gallery_title'] ?? '';
    $desc = $_POST['gallery_desc'] ?? '';
    
    $targetDir = "vitexpo/";
    if (!file_exists($targetDir)) { mkdir($targetDir, 0777, true); }
    
    if(isset($_FILES['gallery_image']) && $_FILES['gallery_image']['error'] === 0) {
        $fileType = pathinfo($_FILES["gallery_image"]["name"], PATHINFO_EXTENSION);
        $cleanName = "img_" . time() . "_" . uniqid() . "." . $fileType;
        $targetFilePath = $targetDir . $cleanName;
        
        $allowTypes = array('jpg','png','jpeg','gif');
        if(in_array(strtolower($fileType), $allowTypes)){
            if(move_uploaded_file($_FILES["gallery_image"]["tmp_name"], $targetFilePath)){
                
                // Insert into DB
                $stmt = $conn->prepare("INSERT INTO gallery_images (image_path, title, description) VALUES (?, ?, ?)");
                $stmt->bind_param("sss", $targetFilePath, $title, $desc);
                $stmt->execute();
                
                header("Location: " . $_SERVER['PHP_SELF'] . "?upload=success");
                exit;
            } else { $uploadError = "Upload failed."; }
        } else { $uploadError = "Invalid file type."; }
    }
}

// Fetch Gallery Images
$sql_gallery = "SELECT * FROM gallery_images ORDER BY uploaded_at DESC";
$res_gallery = $conn->query($sql_gallery);
$gallery_items = [];
if($res_gallery && $res_gallery->num_rows > 0){
    while($row = $res_gallery->fetch_assoc()){
        $gallery_items[] = $row;
    }
}

// Handle General Settings Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_general_settings'])) {
    $settings_to_update = [
        'exhibition_name' => $_POST['exhibition_name'],
        'start_date' => $_POST['start_date'],
        'end_date' => $_POST['end_date'],
        'opening_time' => $_POST['opening_time'],
        'closing_time' => $_POST['closing_time'],
        'location_venue' => $_POST['location_venue'],
        'marquee_announcement' => $_POST['marquee_announcement']
    ];
    
    foreach ($settings_to_update as $key => $value) {
        $stmt = $conn->prepare("INSERT INTO event_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
        $stmt->bind_param("sss", $key, $value, $value);
        $stmt->execute();
    }
    header("Location: " . $_SERVER['PHP_SELF'] . "?msg=settings_updated");
    exit;
}

// Handle Add Schedule
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_schedule_item'])) {
    $date = $_POST['event_date'];
    $time = $_POST['event_time'] ?? '';
    $desc = $_POST['event_description'];
    $details = $_POST['event_details'] ?? '';
    
    $stmt = $conn->prepare("INSERT INTO event_schedule (event_date, event_time, description, details) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $date, $time, $desc, $details);
    $stmt->execute();
    header("Location: " . $_SERVER['PHP_SELF'] . "?msg=schedule_added");
    exit;
}

// Handle Delete Schedule
if (isset($_GET['delete_schedule'])) {
    $id = $_GET['delete_schedule'];
    $stmt = $conn->prepare("DELETE FROM event_schedule WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: " . $_SERVER['PHP_SELF'] . "?msg=schedule_deleted");
    exit;
}

// Fetch Settings
$settings_res = $conn->query("SELECT * FROM event_settings");
$event_settings = [];
if ($settings_res) {
    while($row = $settings_res->fetch_assoc()) {
        $event_settings[$row['setting_key']] = $row['setting_value'];
    }
}

// Helper to get setting
function getSetting($key, $default = '') {
    global $event_settings;
    return $event_settings[$key] ?? $default;
}

// Fetch Schedule
$schedule_res = $conn->query("SELECT * FROM event_schedule ORDER BY event_date ASC");
$schedule_items = [];
if ($schedule_res) {
    while($row = $schedule_res->fetch_assoc()) {
        $schedule_items[] = $row;
    }
}


?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Vibrant India 2026</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #ff6b8b;
            --secondary: #7c5cff;
            --accent: #00d4aa;
            --dark: #1a1a2e;
            --dark-light: #252a41;
            --sidebar: #16213e;
            --white: #ffffff;
            --text-muted: #8a8d9b;
            --gradient: linear-gradient(135deg, var(--primary), var(--secondary));
            --success: #00d4aa;
            --warning: #f1c40f;
            --danger: #ff6b6b;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--dark);
            color: var(--white);
            display: flex;
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* Sidebar */
        .sidebar {
            width: 260px;
            background: var(--sidebar);
            display: flex;
            flex-direction: column;
            border-right: 1px solid rgba(255, 255, 255, 0.05);
            transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: fixed;
            height: 100vh;
            z-index: 100;
        }

        /* Improved Table Scrolling */
        .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: thin;
            border-radius: 8px;
        }
        
        .table-responsive::-webkit-scrollbar {
            height: 6px;
        }
        
        .table-responsive::-webkit-scrollbar-thumb {
            background: rgba(255,255,255,0.2); 
            border-radius: 4px;
        }

        .logo-area {
            padding: 25px 20px;
            display: flex;
            align-items: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            color: var(--white);
            text-decoration: none;
        }

        .logo-icon {
            font-size: 1.8rem;
            color: var(--accent);
            margin-right: 12px;
        }

        .logo-text {
            font-family: 'Montserrat', sans-serif;
            font-weight: 700;
            font-size: 1.2rem;
            line-height: 1.2;
        }

        .nav-links {
            padding: 20px 0;
            flex: 1;
        }

        .nav-item {
            display: block;
            padding: 15px 25px;
            color: var(--text-muted);
            text-decoration: none;
            transition: 0.3s;
            border-left: 3px solid transparent;
            font-size: 0.95rem;
            cursor: pointer;
        }

        .nav-item i { width: 25px; margin-right: 10px; font-size: 1.1rem; }

        .nav-item:hover, .nav-item.active {
            color: var(--white);
            background: rgba(255, 255, 255, 0.03);
            border-left-color: var(--primary);
        }

        .user-panel {
            padding: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.05);
            display: flex;
            align-items: center;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 12px;
            font-weight: 600;
        }

        /* Main Content */
        .main-content {
            margin-left: 260px;
            flex: 1;
            padding: 30px;
            background: radial-gradient(circle at 10% 20%, rgba(124, 92, 255, 0.05) 0%, transparent 50%);
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .page-title {
            font-family: 'Montserrat', sans-serif;
            font-size: 1.8rem;
            font-weight: 700;
        }

        /* Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .settings-grid {
            display: grid;
            grid-template-columns: 2fr 1fr; 
            gap: 20px; 
            margin-bottom: 0;
        }

        .stat-card {
            background: var(--dark-light);
            padding: 25px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
            border: 1px solid rgba(255, 255, 255, 0.05);
            transition: 0.3s;
        }

        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 15px 30px rgba(0,0,0,0.2); }

        .stat-info h3 { font-size: 2rem; margin-bottom: 5px; color: var(--white); }
        .stat-info p { color: var(--text-muted); font-size: 0.9rem; }
        .stat-icon {
            width: 50px; height: 50px; border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.5rem; color: var(--white);
        }

        /* Views (Tabs) */
        .view-section { display: none; animation: fadeIn 0.4s ease; }
        .view-section.active { display: block; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

        /* Tables */
        .table-container {
            background: var(--dark-light);
            border-radius: 15px;
            padding: 25px;
            border: 1px solid rgba(255, 255, 255, 0.05);
            margin-top: 20px;
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .tabs-pill {
            display: flex;
            background: rgba(0,0,0,0.2);
            padding: 5px;
            border-radius: 50px;
        }

        .tab-btn {
            padding: 8px 20px;
            border-radius: 40px;
            border: none;
            background: none;
            color: var(--text-muted);
            cursor: pointer;
            font-weight: 500;
            transition: 0.3s;
        }

        .tab-btn.active {
            background: var(--gradient);
            color: var(--white);
            box-shadow: 0 4px 10px rgba(124, 92, 255, 0.3);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.95rem;
        }

        th {
            text-align: left;
            padding: 15px;
            color: var(--text-muted);
            font-weight: 500;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        td {
            padding: 15px;
            color: var(--white);
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        tr:hover td { background: rgba(255, 255, 255, 0.02); }

        .status-badge {
            padding: 4px 12px;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        .status-approved { background: rgba(0, 212, 170, 0.2); color: var(--success); }
        .status-pending { background: rgba(241, 196, 15, 0.2); color: var(--warning); }

        /* ================= GALLERY MANAGER CSS (REDEVELOPED) ================= */
        
        /* 1. The Grid Container */
        /* 1. The Grid Container - RESPONSIVE UPDATE */
        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 20px;
            margin-top: 25px;
        }

        /* Mobile Adjustments */
        @media (max-width: 480px) {
            .gallery-grid {
                grid-template-columns: 1fr;
            }
        }

        /* 2. The Card */
        .gallery-img-card {
            background: transparent;
            border-radius: 16px; 
            overflow: hidden;
            position: relative;
            width: 100%;
            aspect-ratio: 4/3; /* Professional Landscape Ratio */
            box-shadow: 0 10px 30px rgba(0,0,0,0.2); 
            border: 1px solid rgba(255,255,255,0.05); /* Subtle glass border */
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); /* Bouncy smooth */
        }

        /* Hover Effect: Lift & Glow */
        .gallery-img-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 20px 40px rgba(0,0,0,0.4);
            border-color: rgba(255,255,255,0.2);
        }

        /* 3. The Image */
        .gallery-img-card img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.8s ease;
        }
        .gallery-img-card:hover img {
            transform: scale(1.1); /* Subtle zoom in */
        }

        /* 4. Action Buttons Overlay */
        .gallery-actions {
            position: absolute;
            inset: 0; /* Full cover */
            background: rgba(0,0,0,0.4); /* Dark overlay on hover */
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            opacity: 0;
            backdrop-filter: blur(2px);
            transition: all 0.3s ease;
        }
        .gallery-img-card:hover .gallery-actions { opacity: 1; }

        /* Buttons */
        .gallery-btn {
            width: 45px; height: 45px;
            border-radius: 50%;
            border: none;
            cursor: pointer;
            color: white;
            font-size: 1.1rem;
            transform: translateY(20px); /* Start slightly down */
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            display: flex; align-items: center; justify-content: center;
        }
        
        /* Staggered animation for buttons */
        .gallery-img-card:hover .gallery-btn { transform: translateY(0); }
        .gallery-img-card:hover .gallery-btn:nth-child(2) { transition-delay: 0.05s; }
        .gallery-img-card:hover .gallery-btn:nth-child(3) { transition-delay: 0.1s; }

        .gb-view { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .gb-edit { background: linear-gradient(135deg, #f6d365 0%, #fda085 100%); color: #333; }
        .gb-del  { background: linear-gradient(135deg, #ff9a9e 0%, #fecfef 99%, #fecfef 100%); color: #fff; }
        
        .gallery-btn:hover { transform: scale(1.15) !important; }

        /* Image Modal */
        .image-modal {
            display: none;
            position: fixed;
            z-index: 1000;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(0,0,0,0.9);
            justify-content: center;
            align-items: center;
            flex-direction: column;
            animation: fadeIn 0.3s;
        }
        
        .modal-img {
            max-width: 90%;
            max-height: 80vh;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.5);
        }

        .modal-close {
            position: absolute;
            top: 30px; right: 30px;
            color: var(--white);
            font-size: 2rem;
            cursor: pointer;
        }

        .add-btn {
            padding: 10px 20px;
            background: var(--gradient);
            color: var(--white);
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }

        /* Form Inputs */
        .form-row { display: flex; gap: 20px; margin-bottom: 20px; }
        .form-col { flex: 1; }
        label { display: block; margin-bottom: 8px; color: var(--text-muted); }
        .form-control {
            width: 100%;
            padding: 12px 15px;
            background: rgba(0,0,0,0.2);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 8px;
            color: var(--white);
            outline: none;
        }
        .form-control:focus { border-color: var(--primary); }

        /* Dropdown for Export */
        .dropdown { position: relative; display: inline-block; }
        .dropdown-content {
            display: none;
            position: absolute;
            background-color: var(--dark-light);
            min-width: 160px;
            box-shadow: 0px 8px 16px 0px rgba(0,0,0,0.5);
            z-index: 1;
            border-radius: 8px;
            border: 1px solid rgba(255,255,255,0.1);
            top: 100%;
            right: 0;
            margin-top: 5px;
        }
        .dropdown-content a {
            color: var(--white);
            padding: 12px 16px;
            text-decoration: none;
            display: block;
            transition: 0.2s;
        }
        .dropdown-content a:hover {
            background-color: rgba(255,255,255,0.05);
            color: var(--accent);
        }
        .dropdown:hover .dropdown-content {display: block;}

        /* Action Dropdown Specifics */
        .action-menu {
            right: 0;
            left: auto;
            min-width: 120px;
        }
        .action-menu a {
            padding: 10px 15px;
            font-size: 0.85rem;
            cursor: pointer;
        }
        .action-menu a:hover {
            color: var(--white);
        }
        .text-success:hover { background: rgba(0, 212, 170, 0.1) !important; color: var(--success) !important; }
        .text-warning:hover { background: rgba(241, 196, 15, 0.1) !important; color: var(--warning) !important; }
        .text-danger:hover { background: rgba(255, 107, 139, 0.1) !important; color: var(--danger) !important; }

        /* Mobile Responsive & Utilities */
        .menu-toggle {
            display: none; 
            font-size: 1.5rem; 
            cursor: pointer; 
            color: var(--white);
        }

        .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        
        /* Sidebar Overlay */
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 99;
            opacity: 0;
            transition: opacity 0.3s;
        }
        .sidebar-overlay.show { display: block; opacity: 1; }

        @media (max-width: 768px) {
            .sidebar { 
                transform: translateX(-100%); 
                width: 260px; 
                box-shadow: 5px 0 15px rgba(0,0,0,0.5); 
            }
            .sidebar.show { transform: translateX(0); }
            .main-content { margin-left: 0; padding: 20px; }
            .menu-toggle { display: block; }
            
            .header { flex-direction: column; align-items: flex-start; gap: 15px; }
            .header .add-btn { width: 100%; justify-content: center; }
            .header-clock { 
                margin-left: 0 !important; 
                margin-right: 0 !important; 
                text-align: left !important; 
                margin-bottom: 10px;
                display: flex;
                gap: 10px;
                align-items: center;
            }
            .header-clock #live-clock-time { font-size: 1rem !important; }
            
            .form-row { flex-direction: column; gap: 10px; }
            
            /* Stack the Event Status Card & Settings */
            .stat-card { flex-direction: column; align-items: flex-start; gap: 15px; }
            .stat-card > div { width: 100%; }
            .stat-card .add-btn { width: 100%; justify-content: center; }
            
            .settings-grid { grid-template-columns: 1fr; }
            
            /* Adjust specific flex containers */
            .table-header { flex-direction: column; align-items: flex-start; }
            .header-actions { flex-direction: column; width: 100%; }
            .table-header .tabs-pill { width: 100%; overflow-x: auto; }
            .table-header div { width: 100%; }
            .dropdown { width: 100%; }
            .dropdown .add-btn { width: 100%; justify-content: center; }
            
            /* Compact table on mobile */
            th, td { padding: 10px; font-size: 0.85rem; }
            
            /* Hide less important columns on mobile */
            .hide-mobile { display: none; }
            
            /* Stretch tabs to fill width */
            .tabs-pill { width: 100%; display: flex; }
            .tabs-pill .tab-btn { flex: 1; text-align: center; padding: 10px 0; }
        }

    </style>
</head>
<body>

    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <a href="index.html" class="logo-area">
            <i class="fas fa-ice-cream logo-icon"></i>
            <span class="logo-text">Vibrant<br>India 2026</span>
        </a>
        
        <nav class="nav-links">
            <a onclick="switchTab('dashboard')" class="nav-item active" id="nav-dashboard">
                <i class="fas fa-th-large"></i> Dashboard
            </a>
            <a onclick="switchTab('registrations')" class="nav-item" id="nav-registrations">
                <i class="fas fa-users"></i> Registrations
            </a>
            <a onclick="switchTab('gallery')" class="nav-item" id="nav-gallery">
                <i class="fas fa-images"></i> Gallery Manager
            </a>
            <a onclick="switchTab('settings')" class="nav-item" id="nav-settings">
                <i class="fas fa-cog"></i> Settings
            </a>
            <div style="padding: 15px; margin-top: 20px;">
                <button onclick="startScanner()" class="add-btn" style="width: 100%; justify-content: center; background: var(--secondary); border: 2px solid var(--secondary); box-shadow: 0 0 15px rgba(162, 120, 255, 0.3);">
                    <i class="fas fa-qrcode"></i> Scan QR
                </button>
            </div>
        </nav>

        <div class="user-panel">
            <div class="user-avatar">AD</div>
            <div style="flex: 1;">
                <h4 style="font-size: 0.9rem;">Admin</h4>
                <a href="?logout=true" style="color: var(--danger); font-size: 0.8rem; text-decoration: none;">Logout</a>
            </div>
        </div>
    </aside>
    
    <!-- Sidebar Mobile Overlay -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Header -->
        <div class="header">
            <div style="display: flex; align-items: center; gap: 15px;">
                <div class="menu-toggle" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </div>
                <h1 class="page-title" id="page-title">Dashboard</h1>
            </div>
            <div class="header-clock" style="text-align: right; margin-left: auto; margin-right: 20px;">
                <div id="live-clock-time" style="font-size: 1.2rem; font-weight: 700; color: var(--white);">00:00:00 AM</div>
                <div id="live-clock-date" style="font-size: 0.85rem; color: var(--text-muted);">Monday, 1 Jan 2026</div>
            </div>

            <a href="index.html" class="add-btn" style="background: rgba(255,255,255,0.1);">
                <i class="fas fa-external-link-alt"></i> Visit Site
            </a>
        </div>
        
        <script>
            function updateClock() {
                const now = new Date();
                const days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
                const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                
                // Format Time
                let hours = now.getHours();
                const minutes = String(now.getMinutes()).padStart(2, '0');
                const seconds = String(now.getSeconds()).padStart(2, '0');
                const ampm = hours >= 12 ? 'PM' : 'AM';
                hours = hours % 12;
                hours = hours ? hours : 12; // the hour '0' should be '12'
                
                // Format Date
                const dayName = days[now.getDay()];
                const date = now.getDate();
                const month = months[now.getMonth()];
                const year = now.getFullYear();
                
                document.getElementById('live-clock-time').textContent = `${hours}:${minutes}:${seconds} ${ampm}`;
                document.getElementById('live-clock-date').textContent = `${dayName}, ${date} ${month} ${year}`;
            }
            setInterval(updateClock, 1000);
            updateClock(); // Run immediately
        </script>

        <!-- 1. DASHBOARD OVERVIEW -->
        <div id="view-dashboard" class="view-section active">
            <div class="stats-grid">
                <!-- Visitor Stat -->
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo count($visitors); ?></h3>
                        <p>Total Visitors</p>
                    </div>
                    <div class="stat-icon" style="background: rgba(124, 92, 255, 0.2); color: var(--secondary);">
                        <i class="fas fa-walking"></i>
                    </div>
                </div>

                <!-- Exhibitor Stat -->
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo count($exhibitors); ?></h3>
                        <p>Exhibitors Registered</p>
                    </div>
                    <div class="stat-icon" style="background: rgba(255, 107, 139, 0.2); color: var(--primary);">
                        <i class="fas fa-store"></i>
                    </div>
                </div>

                <!-- Gallery Stat -->
                <div class="stat-card">
                    <div class="stat-info">
                        <h3><?php echo count($gallery_items); ?></h3>
                        <p>Gallery Images</p>
                    </div>
                    <div class="stat-icon" style="background: rgba(0, 212, 170, 0.2); color: var(--success);">
                        <i class="fas fa-image"></i>
                    </div>
                </div>
            </div>

            <!-- Quick Info Card -->
            <div class="stat-card" style="margin-bottom: 30px; background: linear-gradient(to right, rgba(124, 92, 255, 0.1), rgba(0, 212, 170, 0.1)); border: 1px solid rgba(255,255,255,0.1);">
                <div style="flex: 1;">
                    <h4 style="margin-bottom: 10px; color: var(--accent); text-transform: uppercase; letter-spacing: 1px; font-size: 0.85rem;">Current Event Status</h4>
                    <h2 style="margin-bottom: 5px;"><?php echo htmlspecialchars(getSetting('exhibition_name', 'Vibrant India 2026')); ?></h2>
                    <p style="color: var(--white); font-size: 1.1rem;"><i class="fas fa-calendar-alt" style="margin-right: 8px; color: var(--primary);"></i> 
                        <?php 
                            $startDate = getSetting('start_date', '2026-07-17');
                            $endDate = getSetting('end_date', '2026-07-20');
                            $start = new DateTime($startDate);
                            $end = new DateTime($endDate);
                            echo $start->format('M d') . ' - ' . $end->format('d, Y');
                        ?> &nbsp;|&nbsp; 
                        <i class="fas fa-clock" style="margin-right: 8px; color: var(--secondary);"></i> 
                        <?php echo date('g:i A', strtotime(getSetting('opening_time' , '09:00'))) . ' - ' . date('g:i A', strtotime(getSetting('closing_time' , '18:00'))); ?>
                    </p>
                    <p style="color: var(--text-muted); margin-top: 5px;"><i class="fas fa-map-marker-alt" style="margin-right: 8px;"></i> <?php echo htmlspecialchars(getSetting('location_venue', 'Gujarat University Convention and Exhibition Centre, Ahmedabad')); ?></p>
                </div>
                <div>
                    <button onclick="switchTab('settings')" class="add-btn" style="background: rgba(255,255,255,0.1);">Edit Details</button>
                </div>
            </div>

            <!-- Recent Activity (Mixed) -->
            <div class="table-container">
                <h3 style="margin-bottom: 20px;">Recent Registrations</h3>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Type</th>
                                <th>Name</th>
                                <th class="hide-mobile">Company</th>
                                <th class="hide-mobile">Date</th>
                                <th>Status</th>
                                <th class="hide-mobile">QR Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $recent = array_slice($real_data, 0, 5);
                            if (empty($recent)): ?>
                                <tr><td colspan="6" style="text-align: center; padding: 20px;">No recent registrations.</td></tr>
                            <?php else: 
                                foreach ($recent as $row): 
                                    $rowDate = new DateTime($row['submitted_at']);
                            ?>
                                <tr>
                                    <td><span class="status-badge" style="background: <?php echo ($row['type'] == 'Exhibitor') ? '#ff6b8b' : '#7c5cff'; ?>; color: white;"><?php echo $row['type']; ?></span></td>
                                    <td><?php echo htmlspecialchars($row['name']); ?></td>
                                    <td class="hide-mobile"><?php echo htmlspecialchars($row['company']); ?></td>
                                    <td class="hide-mobile"><?php echo $rowDate->format('M d, Y'); ?></td>
                                    <td><span class="status-badge <?php echo ($row['status'] == 'Approved') ? 'status-approved' : 'status-pending'; ?>"><?php echo $row['status']; ?></span></td>
                                    <td class="hide-mobile">
                                        <?php if($row['status'] == 'Approved'): ?>
                                            <span class="status-badge status-approved"><i class="fas fa-check"></i> Sent</span>
                                        <?php else: ?>
                                            <span class="status-badge" style="background: rgba(255,255,255,0.05); color: var(--text-muted);">---</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- 2. REGISTRATIONS MANAGER -->
        <div id="view-registrations" class="view-section">
            <div class="table-container">
                <div class="table-header">
                    <h3>Manage Registrations</h3>
                    <div class="header-actions" style="display: flex; gap: 15px;">
                        <div class="tabs-pill">
                            <button class="tab-btn active" onclick="filterTable('all')" id="tab-all">All</button>
                            <button class="tab-btn" onclick="filterTable('exhibitor')" id="tab-exhibitor">Exhibitors</button>
                            <button class="tab-btn" onclick="filterTable('visitor')" id="tab-visitor">Visitors</button>
                        </div>
                        
                        <!-- Export Button Dropdown -->
                        <div class="dropdown">
                            <button class="add-btn" style="background: #008000;">
                                <i class="fas fa-file-excel"></i> Export Excel <i class="fas fa-chevron-down" style="margin-left: 5px; font-size: 0.8rem;"></i>
                            </button>
                            <div class="dropdown-content">
                                <a href="?export=true&type=exhibitor"><i class="fas fa-store"></i> Exhibitors Only</a>
                                <a href="?export=true&type=visitor"><i class="fas fa-walking"></i> Visitors Only</a>
                            </div>
                        </div>

                        <!-- QR Scanner Button -->
                        <button class="add-btn" onclick="startScanner()" style="background: var(--primary); margin-right: 10px;">
                            <i class="fas fa-qrcode"></i> Scan QR
                        </button>

                        <!-- Manual Register Button -->
                         <button class="add-btn" onclick="openRegModal()" style="background: var(--secondary);">
                            <i class="fas fa-user-plus"></i> Manual Register
                        </button>
                    </div>

                    <?php if(isset($_GET['msg'])): ?>
                        <div id="successMessage" style="background: rgba(0, 212, 170, 0.2); color: var(--success); padding: 10px; border-radius: 5px; margin-top: 15px; animation: fadeIn 0.5s;">
                            <i class="fas fa-check-circle"></i> 
                            <?php 
                                if($_GET['msg'] == 'registered') echo "New member registered successfully!";
                                if($_GET['msg'] == 'updated') echo "Member details updated successfully!";
                            ?>
                        </div>
                        <script>
                            setTimeout(function() {
                                const msg = document.getElementById('successMessage');
                                if(msg) {
                                    msg.style.transition = "opacity 0.5s ease";
                                    msg.style.opacity = "0";
                                    setTimeout(() => msg.remove(), 500);
                                }
                            }, 4000); // Hide after 4 seconds
                        </script>
                    <?php endif; ?>
                </div>
                </div>

                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Type</th>
                                <th>Name</th>
                                <th class="hide-mobile">Company/Category</th>
                                <th class="hide-mobile">Contact</th>
                                <th>Status</th>
                                <th class="hide-mobile">QR Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Loop Exhibitors -->
                            <?php foreach($exhibitors as $ex): ?>
                            <tr class="data-row row-exhibitor" id="row-<?php echo $ex['id']; ?>">
                                <td><span class="status-badge" style="background: rgba(255, 107, 139, 0.1); color: var(--primary);">Exhibitor</span></td>
                                <td><?php echo $ex['name']; ?></td>
                                <td class="hide-mobile"><?php echo $ex['company']; ?><br><small style="color: var(--text-muted);"><?php echo $ex['category']; ?></small></td>
                                <td class="hide-mobile"><?php echo $ex['email']; ?><br><small><?php echo $ex['phone']; ?></small></td>
                                <td><span class="status-badge status-<?php echo strtolower($ex['status']); ?>" id="status-<?php echo $ex['id']; ?>"><?php echo $ex['status']; ?></span></td>
                                <td class="hide-mobile">
                                    <?php if(isset($ex['qr_status']) && $ex['qr_status'] == 'Sent'): ?>
                                        <span class="status-badge status-approved"><i class="fas fa-check"></i> Sent</span>
                                    <?php else: ?>
                                        <span class="status-badge status-pending">Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 5px;">
                                        <button onclick="updateStatus(<?php echo $ex['id']; ?>, 'Approved')" class="gallery-btn" title="Approve" style="background: rgba(46, 204, 113, 0.2); color: #2ecc71;"><i class="fas fa-check"></i></button>
                                        <button onclick="editRow(<?php echo $ex['id']; ?>, 'Exhibitor', '<?php echo addslashes($ex['name']); ?>', '<?php echo addslashes($ex['company']); ?>', '<?php echo addslashes($ex['email']); ?>', '<?php echo addslashes($ex['phone']); ?>')" class="gallery-btn" title="Edit" style="background: rgba(255, 255, 255, 0.1); color: white;"><i class="fas fa-edit"></i></button>
                                        <button onclick="deleteRow(<?php echo $ex['id']; ?>)" class="gallery-btn" title="Delete" style="background: rgba(231, 76, 60, 0.2); color: #e74c3c;"><i class="fas fa-trash"></i></button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>

                            <!-- Loop Visitors -->
                            <?php foreach($visitors as $vis): ?>
                            <tr class="data-row row-visitor" id="row-<?php echo $vis['id']; ?>">
                                <td><span class="status-badge" style="background: rgba(124, 92, 255, 0.1); color: var(--secondary);">Visitor</span></td>
                                <td><?php echo $vis['name']; ?></td>
                                <td class="hide-mobile"><?php echo $vis['company']; ?></td>
                                <td class="hide-mobile"><?php echo $vis['email']; ?><br><small><?php echo $vis['phone']; ?></small></td>
                                <td><span class="status-badge status-<?php echo strtolower($vis['status']); ?>" id="status-<?php echo $vis['id']; ?>"><?php echo $vis['status']; ?></span></td>
                                <td class="hide-mobile">
                                    <?php if(isset($vis['qr_status']) && $vis['qr_status'] == 'Sent'): ?>
                                        <span class="status-badge status-approved"><i class="fas fa-check"></i> Sent</span>
                                    <?php else: ?>
                                        <span class="status-badge status-pending">Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 5px;">
                                        <button onclick="updateStatus(<?php echo $vis['id']; ?>, 'Approved')" class="gallery-btn" title="Approve" style="background: rgba(46, 204, 113, 0.2); color: #2ecc71;"><i class="fas fa-check"></i></button>
                                        <button onclick="editRow(<?php echo $vis['id']; ?>, 'Visitor', '<?php echo addslashes($vis['name']); ?>', '<?php echo addslashes($vis['company']); ?>', '<?php echo addslashes($vis['email']); ?>', '<?php echo addslashes($vis['phone']); ?>')" class="gallery-btn" title="Edit" style="background: rgba(255, 255, 255, 0.1); color: white;"><i class="fas fa-edit"></i></button>
                                        <button onclick="deleteRow(<?php echo $vis['id']; ?>)" class="gallery-btn" title="Delete" style="background: rgba(231, 76, 60, 0.2); color: #e74c3c;"><i class="fas fa-trash"></i></button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- 3. GALLERY MANAGER -->
        <div id="view-gallery" class="view-section">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h3>Gallery Images</h3>
                <form action="" method="POST" enctype="multipart/form-data" id="uploadForm">
                    <!-- Legacy Input Removed -->
                    <button type="button" class="add-btn" onclick="document.getElementById('galleryUploadModal').style.display='flex'">
                        <i class="fas fa-upload"></i> Upload Image
                    </button>
                    <?php if(isset($_GET['upload']) && $_GET['upload'] == 'success'): ?>
                        <span style="color: var(--success); margin-left: 10px; font-size: 0.9rem;"><i class="fas fa-check-circle"></i> Uploaded!</span>
                    <?php endif; ?>
                    <?php if(isset($uploadError)): ?>
                        <span style="color: var(--danger); margin-left: 10px; font-size: 0.9rem;"><i class="fas fa-exclamation-circle"></i> <?php echo $uploadError; ?></span>
                    <?php endif; ?>
                </form>
            </div>
            
            <div class="gallery-grid">
                <?php 
                if(empty($gallery_items)): 
                ?>
                    <p style="color: var(--text-muted); text-align: center; width: 100%;">No images in gallery yet. Upload one!</p>
                <?php else: 
                    foreach($gallery_items as $img): 
                    $displayImg = $img['image_path'];
                    // Only add cache buster to local files (not starting with http/https)
                    if (strpos($displayImg, 'http') !== 0) {
                        $displayImg .= "?t=" . time();
                    }
                ?>
                <div class="gallery-img-card" id="gallery-card-<?php echo $img['id']; ?>">
                    <img src="<?php echo $displayImg; ?>" alt="<?php echo htmlspecialchars($img['title']); ?>">
                    <div style="padding: 10px;">
                        <h4 style="color: white; font-size: 0.9rem; margin-bottom: 5px;"><?php echo htmlspecialchars($img['title']); ?></h4>
                        <p style="color: var(--text-muted); font-size: 0.8rem; height: 30px; overflow: hidden;"><?php echo htmlspecialchars($img['description']); ?></p>
                    </div>
                    <div class="gallery-actions">
                        <button class="gallery-btn gb-view" onclick="openModal('<?php echo $displayImg; ?>')" title="View Fullscreen"><i class="fas fa-eye"></i></button>
                        <button class="gallery-btn gb-edit" onclick="openGalleryEdit('<?php echo $img['id']; ?>', '<?php echo $img['image_path']; ?>', '<?php echo addslashes($img['title']); ?>', '<?php echo addslashes($img['description']); ?>')" title="Edit Details"><i class="fas fa-pen"></i></button>
                        <button class="gallery-btn gb-del" onclick="deleteGalleryImage(<?php echo $img['id']; ?>)" title="Delete"><i class="fas fa-trash"></i></button>
                    </div>
                </div>
                <?php endforeach; endif; ?>
            </div>
            <p style="margin-top: 20px; color: var(--text-muted);">* Managing Gallery via Database.</p>
        </div>

        <!-- 4. SETTINGS & DATES -->
        <!-- 4. SETTINGS & DATES -->
        <div id="view-settings" class="view-section">
            <div class="settings-grid">
                
                <!-- Main Event Details -->
                <div class="stat-card" style="display: block; cursor: default; transform: none; box-shadow: none; background: var(--dark-light);">
                    <h3 style="margin-bottom: 20px; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 10px;">Exhibition Details</h3>
                    <form action="" method="POST">
                        <input type="hidden" name="update_general_settings" value="true">
                        <div class="form-row">
                            <div class="form-col">
                                <label>Exhibition Name</label>
                                <input type="text" name="exhibition_name" class="form-control" value="<?php echo htmlspecialchars(getSetting('exhibition_name', 'Vibrant India 2026')); ?>">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-col">
                                <label>Start Date</label>
                                <input type="date" name="start_date" class="form-control" value="<?php echo getSetting('start_date', '2026-07-17'); ?>">
                            </div>
                            <div class="form-col">
                                <label>End Date</label>
                                <input type="date" name="end_date" class="form-control" value="<?php echo getSetting('end_date', '2026-07-20'); ?>">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-col">
                                <label>Opening Time</label>
                                <input type="time" name="opening_time" class="form-control" value="<?php echo getSetting('opening_time', '00:00'); ?>">
                            </div>
                            <div class="form-col">
                                <label>Closing Time</label>
                                <input type="time" name="closing_time" class="form-control" value="<?php echo getSetting('closing_time', '00:00'); ?>">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-col">
                                <label>Location / Venue</label>
                                <textarea name="location_venue" class="form-control" rows="3"><?php echo htmlspecialchars(getSetting('location_venue', 'Gujarat University Convention and Exhibition Centre, Ahmedabad, Gujarat')); ?></textarea>
                            </div>
                        </div>
                        


                        <button type="submit" class="add-btn" style="width: 100%; justify-content: center;">Save General Details</button>
                    </form>
                </div>

                <!-- Schedule / Add Date Manager -->
                <div class="stat-card" style="display: block; cursor: default; transform: none; box-shadow: none; background: var(--dark-light);">
                    <h3 style="margin-bottom: 20px; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 10px;">Manage Schedule</h3>
                    
                    <form action="" method="POST" style="margin-bottom: 20px; background: rgba(0,0,0,0.2); padding: 15px; border-radius: 8px;">
                        <input type="hidden" name="add_schedule_item" value="true">
                        <h4 style="margin-bottom: 10px; font-size: 0.9rem; color: var(--accent);">Add New Event Item</h4>
                        <div style="display: flex; gap: 10px; flex-direction: column;">
                            <input type="date" name="event_date" class="form-control" required>
                            <input type="text" name="event_time" class="form-control" value="00:00" placeholder="Time (e.g. 09:00 - 10:00)">
                            <input type="text" name="event_description" class="form-control" placeholder="Event Title (e.g. Inauguration Ceremony)" required>
                            <input type="text" name="event_details" class="form-control" placeholder="Sub-details (Short description)">
                            <button type="submit" class="add-btn" style="background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2);">
                                <i class="fas fa-plus"></i> Add to Schedule
                            </button>
                        </div>
                    </form>

                    <h4 style="margin-bottom: 10px; font-size: 0.9rem; color: var(--text-muted);">Current Schedule</h4>
                    <ul id="schedule-list" style="list-style: none;">
                        <?php if (empty($schedule_items)): ?>
                            <li style="padding: 10px; color: var(--text-muted); text-align: center;">No schedule items added.</li>
                        <?php else: ?>
                            <?php foreach ($schedule_items as $item): 
                                $dateObj = new DateTime($item['event_date']);
                                $shortDate = $dateObj->format('M d');
                            ?>
                             <li style="padding: 10px; border-bottom: 1px solid rgba(255,255,255,0.05); display: flex; justify-content: space-between; align-items: center;">
                                <span><strong style="color: var(--primary);"><?php echo $shortDate; ?></strong> 
                                <?php if($item['event_time']): 
                                    $time_display = $item['event_time'];
                                    // Try to format if it's a simple time range or single time
                                    if (strpos($time_display, '-') !== false) {
                                        $parts = explode('-', $time_display);
                                        $time_display = date('g:i A', strtotime(trim($parts[0]))) . ' - ' . date('g:i A', strtotime(trim($parts[1])));
                                    } else {
                                        $time_display = date('g:i A', strtotime($time_display));
                                    }
                                ?> | <small><?php echo htmlspecialchars($time_display); ?></small><?php endif; ?>
                                <br> <small><?php echo htmlspecialchars($item['description']); ?></small></span>
                                <a href="?delete_schedule=<?php echo $item['id']; ?>" class="add-btn" style="padding: 2px 8px; background: transparent; color: var(--danger);" onclick="return confirm('Delete this schedule item?')"><i class="fas fa-trash"></i></a>
                            </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                </div>

            </div>
        </div>

    </main>

    <script>
        function switchTab(tabId) {
            document.querySelectorAll('.view-section').forEach(el => el.classList.remove('active'));
            document.getElementById('view-' + tabId).classList.add('active');
            
            document.querySelectorAll('.nav-item').forEach(el => el.classList.remove('active'));
            document.getElementById('nav-' + tabId).classList.add('active');

            const titles = {
                'dashboard': 'Dashboard',
                'registrations': 'Registrations',
                'gallery': 'Gallery Manager',
                'settings': 'Exhibition Settings'
            };
            document.getElementById('page-title').innerText = titles[tabId];

            if (window.innerWidth <= 768) {
                closeSidebar();
            }
        }

        function filterTable(type) {
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            document.getElementById('tab-' + type).classList.add('active');

            const rows = document.querySelectorAll('.data-row');
            rows.forEach(row => {
                if (type === 'all') {
                    row.style.display = 'table-row';
                } else if (row.classList.contains('row-' + type)) {
                    row.style.display = 'table-row';
                } else {
                    row.style.display = 'none';
                }
            });
        }

        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            
            if (sidebar.classList.contains('show')) {
                closeSidebar();
            } else {
                sidebar.classList.add('show');
                overlay.classList.add('show');
            }
        }

        function closeSidebar() {
            document.getElementById('sidebar').classList.remove('show');
            document.getElementById('sidebarOverlay').classList.remove('show');
        }

        // Auto-close sidebar on mobile when clicking ANY link in the sidebar (Logo, Logout, Tabs)
        document.addEventListener('DOMContentLoaded', () => {
             const sidebarLinks = document.querySelectorAll('.sidebar a');
             sidebarLinks.forEach(link => {
                 link.addEventListener('click', () => {
                     if (window.innerWidth <= 768) {
                         closeSidebar();
                     }
                 });
             });
        });

        function addScheduleRow() {
            const date = document.getElementById('new-date').value;
            const desc = document.getElementById('new-desc').value;
            
            if(!date || !desc) {
                alert("Please fill both Date and Description");
                return;
            }

            const list = document.getElementById('schedule-list');
            const li = document.createElement('li');
            li.style = "padding: 10px; border-bottom: 1px solid rgba(255,255,255,0.05); display: flex; justify-content: space-between; animation: fadeIn 0.3s;";
            li.innerHTML = `<span><strong style="color: var(--success);">${date}</strong> <br> <small>${desc}</small></span>
                            <button class="add-btn" onclick="this.parentElement.remove()" style="padding: 2px 8px; background: transparent; color: var(--danger);"><i class="fas fa-trash"></i></button>`;
            list.appendChild(li);

            // Clear inputs
            document.getElementById('new-date').value = '';
            document.getElementById('new-desc').value = '';
        }

        function updateStatus(id, status) {
            // Call Backend
            fetch('update_status.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'update_status', id: id, status: status })
            })
            .then(res => res.json())
            .then(data => {
                if(data.status === 'success') {
                    const badge = document.getElementById('status-' + id);
                    badge.innerText = status;
                    badge.classList.remove('status-approved', 'status-pending');
                    if (status === 'Approved') {
                        badge.classList.add('status-approved');
                    } else {
                        badge.classList.add('status-pending');
                    }
                } else {
                    alert('Error updating status');
                }
            });
        }

        function deleteRow(id) {
            if(confirm('Are you sure you want to delete this record (Permanent)?')) {
                fetch('update_status.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'delete', id: id })
                })
                .then(res => res.json())
                .then(data => {
                    if(data.status === 'success') {
                         const row = document.getElementById('row-' + id);
                         row.style.opacity = '0';
                         setTimeout(() => row.remove(), 400); 
                    } else {
                        alert('Error deleting record');
                    }
                });
            }
        }

        function openRegModal() {
            // Reset Form for "Add New"
            document.getElementById('reg_form').reset();
            document.getElementById('edit_id').value = ""; // Clear ID
            document.getElementById('modal_title').innerText = "Manual Registration";
            document.getElementById('submit_btn_text').innerText = "Register Member";
            document.getElementById('registrationModal').style.display = 'flex';
        }

        function openGalleryEdit(id, src, title, desc) {
            document.getElementById('gallery_preview').src = src;
            document.getElementById('current_img_path').value = src;
            document.getElementById('edit_gallery_id').value = id;
            document.getElementById('edit_gallery_title').value = title;
            document.getElementById('edit_gallery_desc').value = desc;
            document.getElementById('galleryEditModal').style.display = 'flex';
        }

        function deleteGalleryImage(id) {
            if(confirm('Delete this image permanently?')) {
                fetch('update_status.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'delete_gallery', id: id })
                })
                .then(res => res.json())
                .then(data => {
                    if(data.status === 'success') {
                         document.getElementById('gallery-card-' + id).remove();
                    } else {
                        alert('Error deleting image');
                    }
                });
            }
        }

        function closeGalleryEdit() {
            document.getElementById('galleryEditModal').style.display = 'none';
        }

        function editRow(id, type, name, company, email, phone) {
            // Populate Form for "Edit"
            document.getElementById('edit_id').value = id;
            document.getElementById('reg_type').value = type;
            document.getElementById('reg_name').value = name;
            document.getElementById('reg_company').value = company;
            document.getElementById('reg_email').value = email;
            document.getElementById('reg_phone').value = phone;

            // Update UI
            document.getElementById('modal_title').innerText = "Edit Details";
            document.getElementById('submit_btn_text').innerText = "Save Changes";
            document.getElementById('registrationModal').style.display = 'flex';
        }

        function openModal(src) {
            document.getElementById('modalImage').src = src;
            document.getElementById('imageModal').style.display = 'flex';
        }

        function closeModal() {
            document.getElementById('imageModal').style.display = 'none';
        }

        function closeRegModal() {
            document.getElementById('registrationModal').style.display = 'none';
        }

        function submitManualRegistration() {
            const form = document.getElementById('reg_form');
            const submitBtn = form.querySelector('button');
            const originalBtnText = document.getElementById('submit_btn_text').innerText;
            const editId = document.getElementById('edit_id').value;

            // Basic Validation
            if(!form.reg_name.value || !form.reg_email.value) {
                alert("Please fill in required fields.");
                return;
            }

            // Update UI state
            document.getElementById('submit_btn_text').innerText = "Processing...";
            submitBtn.disabled = true;

            const registrationData = {
                id: editId,
                type: form.reg_type.value,
                name: form.reg_name.value,
                company: form.reg_company.value,
                email: form.reg_email.value,
                phone: form.reg_phone.value,
                status: 'Approved' // Admin registrations are auto-approved
            };

            // 1. Save to DB
            fetch('save_registration.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(registrationData)
            })
            .then(res => res.json())
            .then(data => {
                if(data.status === 'success') {
                    // 2. If it's a NEW registration, send the QR Email
                    if(!editId) {
                        sendQREmail(registrationData);
                    } else {
                        alert("Details updated successfully!");
                        window.location.reload();
                    }
                } else {
                    alert("Error: " + data.message);
                    resetSubmitBtn();
                }
            })
            .catch(err => {
                console.error(err);
                alert("An error occurred.");
                resetSubmitBtn();
            });

            function resetSubmitBtn() {
                document.getElementById('submit_btn_text').innerText = originalBtnText;
                submitBtn.disabled = false;
            }
        }

        function sendQREmail(data) {
            const qrData = encodeURIComponent(`${data.type}: ${data.name} | ${data.company} | ${data.email}`);
            const brochureParams = {
                to_name: data.name,
                to_email: data.email,
                qr_code: `https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=${qrData}`,
                message: "Welcome to Vibrant India 2026! Here is your Entry Pass."
            };

            // Send via EmailJS (User Template)
            emailjs.send("service_qymzpli", "template_zh4lufc", brochureParams)
            .then(() => {
                alert("Registration Successful! QR Email sent to visitor.");
                window.location.reload();
            })
            .catch((err) => {
                console.error("EmailJS Error", err);
                alert("Registered, but failed to send email. You can manually approve later.");
                window.location.reload();
            });
        }
    </script>

    <!-- Image Modal Structure -->
    <div id="imageModal" class="image-modal" onclick="closeModal()">
        <span class="modal-close">&times;</span>
        <img class="modal-img" id="modalImage" src="" onclick="event.stopPropagation()"> <!-- Stop closing when clicking img -->
        <p style="color: white; margin-top: 15px;">Click anywhere outside to close</p>
    </div>


    <!-- Registration Form Modal -->
    <div id="registrationModal" class="image-modal">
        <div class="stat-card" style="background: var(--dark-light); max-width: 500px; width: 90%; position: relative; display: block; overflow-y: auto; max-height: 90vh;">
            <span onclick="closeRegModal()" style="position: absolute; right: 20px; top: 15px; cursor: pointer; color: var(--text-muted); font-size: 1.5rem;">&times;</span>
            
            <h3 style="margin-bottom: 20px; color: var(--white);" id="modal_title">Manual Registration</h3>
            
            <form method="POST" id="reg_form">
                <input type="hidden" name="process_registration" value="true">
                <input type="hidden" name="edit_id" id="edit_id" value="">
                
                <div class="form-row">
                    <div class="form-col">
                        <label>Member Type</label>
                        <select name="reg_type" id="reg_type" class="form-control" style="background: rgba(0,0,0,0.3); color: white;">
                            <option value="Visitor">Visitor</option>
                            <option value="Exhibitor">Exhibitor</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-col">
                        <label>Full Name</label>
                        <input type="text" name="reg_name" id="reg_name" class="form-control" required placeholder="John Doe">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-col">
                        <label>Company Name</label>
                        <input type="text" name="reg_company" id="reg_company" class="form-control" placeholder="Company Ltd.">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-col">
                        <label>Email Address</label>
                        <input type="email" name="reg_email" id="reg_email" class="form-control" required placeholder="john@example.com">
                    </div>
                    <div class="form-col">
                         <label>Phone Number</label>
                         <input type="text" name="reg_phone" id="reg_phone" class="form-control" placeholder="+91 ...">
                    </div>
                </div>

                <button type="button" onclick="submitManualRegistration()" class="add-btn" style="width: 100%; justify-content: center; margin-top: 10px;">
                    <i class="fas fa-save"></i> <span id="submit_btn_text">Register Member</span>
                </button>
            </form>
        </div>
    </div>
</body>
    <!-- Gallery Edit Modal -->
    <div id="galleryEditModal" class="image-modal">
        <div class="stat-card" style="background: var(--dark-light); max-width: 400px; width: 90%; position: relative;">
            <span onclick="closeGalleryEdit()" style="position: absolute; right: 20px; top: 15px; cursor: pointer; color: var(--text-muted); font-size: 1.5rem;">&times;</span>
            <h3 style="margin-bottom: 20px; color: var(--white);">Change Image</h3>
            
            <div style="text-align: center; margin-bottom: 20px;">
                <p style="margin-bottom: 10px; color: var(--text-muted);">Current Image:</p>
                <img id="gallery_preview" src="" style="width: 150px; height: 150px; object-fit: cover; border-radius: 10px; border: 2px solid rgba(255,255,255,0.1); box-shadow: 0 5px 15px rgba(0,0,0,0.3);">
            </div>

            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="update_gallery_id" id="edit_gallery_id">
                <input type="hidden" name="current_img_path" id="current_img_path">
                
                <div class="form-row">
                    <div class="form-col">
                        <label>Title</label>
                        <input type="text" name="edit_gallery_title" id="edit_gallery_title" class="form-control" placeholder="Image Title">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <label>Description</label>
                        <textarea name="edit_gallery_desc" id="edit_gallery_desc" class="form-control" rows="2" placeholder="Image Description"></textarea>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-col">
                        <label>Replace Image (Optional)</label>
                        <input type="file" name="update_image_file" class="form-control" accept="image/*">
                    </div>
                </div>

                <button type="submit" class="add-btn" style="width: 100%; justify-content: center; background: var(--secondary);">
                    <i class="fas fa-save"></i> Save Changes
                </button>
            </form>
        </div>
    </div>

    <!-- QR Scanner Logic & EmailJS -->
    <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>
    <script type="text/javascript" src="https://cdn.jsdelivr.net/npm/@emailjs/browser@3/dist/email.min.js"></script>
    <script type="text/javascript">
        (function() {
            emailjs.init("yswvPmenzubJt3FSC");
        })();
    </script>
    
    <!-- Scanner Modal -->
    <div id="scannerModal" class="image-modal">
        <div class="stat-card" style="background: var(--dark-light); max-width: 500px; width: 90%; position: relative;">
            <span onclick="closeScanner()" style="position: absolute; right: 20px; top: 15px; cursor: pointer; color: var(--text-muted); font-size: 1.5rem;">&times;</span>
            <h3 style="margin-bottom: 20px; color: var(--white); text-align: center;">Scan Attendee QR</h3>
            
            <div id="qr-reader" style="width: 100%; min-height: 300px; background: #000; border-radius: 8px; overflow: hidden;"></div>
            <p id="qr-status" style="text-align: center; margin-top: 15px; color: var(--text-muted); font-size: 0.8rem;">
                <i class="fas fa-camera"></i> Waiting for camera...
            </p>
        </div>
    </div>

    <!-- Scan Result Modal -->
    <div id="scanResultModal" class="image-modal">
        <div class="stat-card" style="background: var(--dark-light); max-width: 400px; width: 90%; position: relative; text-align: center;">
            <span onclick="closeScanResult()" style="position: absolute; right: 20px; top: 15px; cursor: pointer; color: var(--text-muted); font-size: 1.5rem;">&times;</span>
            
            <div id="scan-success" style="display: none;">
                <i class="fas fa-check-circle" style="font-size: 4rem; color: #2ecc71; margin-bottom: 20px;"></i>
                <h2 style="color: #2ecc71; margin-bottom: 10px;">Verified!</h2>
                <h4 id="scan-name" style="color: var(--white); margin-bottom: 5px;"></h4>
                <p id="scan-type" style="color: var(--secondary); font-weight: bold; margin-bottom: 20px;"></p>
                <div style="background: rgba(255,255,255,0.1); padding: 15px; border-radius: 8px; text-align: left;">
                    <p style="margin: 5px 0; color: #ccc;"><i class="fas fa-building"></i> <span id="scan-company"></span></p>
                    <p style="margin: 5px 0; color: #ccc;"><i class="fas fa-info-circle"></i> Status: <span id="scan-status"></span></p>
                </div>
            </div>

            <div id="scan-error" style="display: none;">
                <i class="fas fa-times-circle" style="font-size: 4rem; color: #e74c3c; margin-bottom: 20px;"></i>
                <h2 style="color: #e74c3c; margin-bottom: 10px;">Not Found</h2>
                <p style="color: var(--text-muted); margin-bottom: 20px;">This QR Code is not registered in our system.</p>
                <button onclick="openRegModal(); closeScanResult();" class="add-btn" style="width: 100%; justify-content: center; background: var(--secondary);">
                    <i class="fas fa-user-plus"></i> Go to Registration
                </button>
            </div>

        </div>
    </div>

    <script>
        let html5QrcodeScanner = null;
        
        // Audio Beep Function (Double Beep: Bip Bip)
        function playScanBeep() {
            const context = new (window.AudioContext || window.webkitAudioContext)();
            
            function beep(time) {
                const oscillator = context.createOscillator();
                const gainNode = context.createGain();
                oscillator.connect(gainNode);
                gainNode.connect(context.destination);
                oscillator.type = 'sine';
                oscillator.frequency.setValueAtTime(880, context.currentTime + time);
                gainNode.gain.setValueAtTime(0, context.currentTime + time);
                gainNode.gain.linearRampToValueAtTime(0.5, context.currentTime + time + 0.05);
                gainNode.gain.linearRampToValueAtTime(0, context.currentTime + time + 0.15);
                oscillator.start(context.currentTime + time);
                oscillator.stop(context.currentTime + time + 0.15);
            }

            beep(0);      // First bip
            beep(0.2);    // Second bip
        }

        function startScanner() {
            document.getElementById('scannerModal').style.display = 'flex';
            document.getElementById('qr-status').innerHTML = '<i class="fas fa-spinner fa-spin"></i> Initializing Camera...';
            
            if(!html5QrcodeScanner) {
                html5QrcodeScanner = new Html5QrcodeScanner(
                    "qr-reader", 
                    { 
                        fps: 10, 
                        qrbox: { width: 250, height: 250 },
                        aspectRatio: 1.0,
                        showTorchButtonIfSupported: true,
                        showZoomSliderIfSupported: true,
                        defaultZoomValueIfSupported: 2
                    },
                    false
                );
            }

            try {
                html5QrcodeScanner.render(onScanSuccess, onScanError);
                document.getElementById('qr-status').innerHTML = '<i class="fas fa-check-circle"></i> Camera active. Scan a QR code.';
            } catch (err) {
                console.error("Scanner Render Error:", err);
                document.getElementById('qr-status').innerHTML = '<i class="fas fa-exclamation-triangle"></i> Failed to start camera.';
            }
        }

        function onScanError(errorMessage) {
            // console.log("Scan Error:", errorMessage);
        }

        function closeScanner() {
            document.getElementById('scannerModal').style.display = 'none';
            if(html5QrcodeScanner) {
                html5QrcodeScanner.clear().then(() => {
                    console.log('Scanner cleared');
                }).catch(err => {
                    console.error('Failed to clear scanner', err);
                });
            }
        }

        function onScanSuccess(decodedText, decodedResult) {
            // Play "Bip Bip" sound
            playScanBeep();

            // 1. Verify with Backend immediately
            fetch('verify_qr.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ qr_content: decodedText })
            })
            .then(res => res.json())
            .then(data => {
                // Only stop/clear if verified or error shown
                if(html5QrcodeScanner) {
                     // Check state before pausing to avoid "Cannot pause" errors
                     if (html5QrcodeScanner.getState() === 2) { 
                        html5QrcodeScanner.pause();
                     }
                }
                closeScanner();
                showScanResult(data);
            })
            .catch(err => {
                console.error('Scan Error:', err);
                alert('Error verifying QR Code');
                closeScanner();
            });
        }

        function showScanResult(data) {
            const modal = document.getElementById('scanResultModal');
            const successDiv = document.getElementById('scan-success');
            const errorDiv = document.getElementById('scan-error');
            
            modal.style.display = 'flex';

            if(data.status === 'success') {
                successDiv.style.display = 'block';
                errorDiv.style.display = 'none';
                
                document.getElementById('scan-name').innerText = data.data.name;
                document.getElementById('scan-type').innerText = data.data.type;
                document.getElementById('scan-company').innerText = data.data.company;
                document.getElementById('scan-status').innerText = data.data.status;
                
                // Confetti Celebration!
                confetti({
                    particleCount: 150,
                    spread: 70,
                    origin: { y: 0.6 }
                });

            } else {
                successDiv.style.display = 'none';
                errorDiv.style.display = 'block';
            }
        }

        function closeScanResult() {
            document.getElementById('scanResultModal').style.display = 'none';
        }
    </script>
</body>
</html>
</body>
</html>
