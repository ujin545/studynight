<?php
session_start();
require_once 'db.php';

$auth = new Auth($conn);
$user = $auth->checkAuth();

if (!$user) {
    header('Location: login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $latitude = $_POST['latitude'] ?? 0;
    $longitude = $_POST['longitude'] ?? 0;
    $address = $_POST['address'] ?? '';
    
    if ($latitude && $longitude) {
        $auth->updateLocation($user['id'], $latitude, $longitude, $address);
        $_SESSION['need_location'] = false;
        
        $role = $user['role'] ?? 'student';
        switch($role) {
            case 'admin': header('Location: dashboard_admin.php'); break;
            case 'tutor': header('Location: dashboard_tutor.php'); break;
            default: header('Location: dashboard_student.php'); break;
        }
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Set Location | StudyNight 2026</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #0a0f1e; color: #f1f5f9; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .glass-card { background: rgba(255, 255, 255, 0.03); backdrop-filter: blur(20px); border: 1px solid rgba(255, 255, 255, 0.06); border-radius: 32px; padding: 40px; max-width: 800px; width: 100%; }
        #map { height: 400px; border-radius: 16px; border: 1px solid rgba(255,255,255,0.06); }
        .btn-primary { background: linear-gradient(135deg, #1a73e8, #7c3aed); transition: 0.3s; padding: 14px 32px; border: none; border-radius: 16px; color: white; font-weight: 700; cursor: pointer; font-family: 'Inter', sans-serif; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 30px rgba(26, 115, 232, 0.3); }
        .btn-secondary { background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.08); border-radius: 16px; padding: 14px 32px; color: #f1f5f9; font-weight: 600; cursor: pointer; font-family: 'Inter', sans-serif; transition: 0.3s; }
        .btn-secondary:hover { background: rgba(255,255,255,0.1); }
        .input-group { position: relative; margin-bottom: 16px; }
        .input-group input { width: 100%; padding: 14px 16px; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 16px; color: #f1f5f9; font-size: 15px; font-family: 'Inter', sans-serif; transition: 0.3s; outline: none; }
        .input-group input:focus { border-color: #1a73e8; box-shadow: 0 0 0 4px rgba(26, 115, 232, 0.1); }
        .input-group input::placeholder { color: #64748b; }
    </style>
</head>
<body>
<div class="glass-card">
    <div class="text-center mb-6">
        <div class="flex items-center justify-center gap-3 mb-4">
            <div class="w-12 h-12 bg-gradient-to-r from-blue-500 to-purple-500 rounded-xl flex items-center justify-center">
                <span class="material-symbols-outlined text-white text-2xl">location_on</span>
            </div>
            <span class="text-2xl font-bold text-white">StudyNight 2026</span>
        </div>
        <h1 class="text-2xl font-bold text-white">Set Your Location</h1>
        <p class="text-gray-400 mt-1">Please set your location so students can find you or you can find nearby tutors</p>
    </div>

    <div id="map"></div>

    <form method="POST" class="mt-4">
        <div class="input-group">
            <input type="text" name="address" id="address" placeholder="Your full address" required>
        </div>
        <input type="hidden" name="latitude" id="latitude" required>
        <input type="hidden" name="longitude" id="longitude" required>

        <div class="flex gap-4">
            <button type="submit" class="btn-primary flex-1">Save Location</button>
            <button type="button" class="btn-secondary" onclick="getCurrentLocation()">📍 Get Current Location</button>
        </div>
    </form>

    <p class="text-center text-xs text-gray-500 mt-6">📍 Drag the marker or use "Get Current Location" to set your position</p>
</div>

<script>
let map, marker;

function initMap(lat = -6.7924, lng = 39.2083) {
    map = L.map('map').setView([lat, lng], 15);
    
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors'
    }).addTo(map);
    
    marker = L.marker([lat, lng], { draggable: true }).addTo(map);
    
    document.getElementById('latitude').value = lat;
    document.getElementById('longitude').value = lng;
    
    marker.on('dragend', function(e) {
        const pos = marker.getLatLng();
        document.getElementById('latitude').value = pos.lat;
        document.getElementById('longitude').value = pos.lng;
        reverseGeocode(pos.lat, pos.lng);
    });
    
    map.on('click', function(e) {
        marker.setLatLng(e.latlng);
        document.getElementById('latitude').value = e.latlng.lat;
        document.getElementById('longitude').value = e.latlng.lng;
        reverseGeocode(e.latlng.lat, e.latlng.lng);
    });
}

function reverseGeocode(lat, lng) {
    fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`)
        .then(res => res.json())
        .then(data => {
            if (data.display_name) {
                document.getElementById('address').value = data.display_name;
            }
        })
        .catch(() => {});
}

function getCurrentLocation() {
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            function(pos) {
                const lat = pos.coords.latitude;
                const lng = pos.coords.longitude;
                map.setView([lat, lng], 15);
                marker.setLatLng([lat, lng]);
                document.getElementById('latitude').value = lat;
                document.getElementById('longitude').value = lng;
                reverseGeocode(lat, lng);
            },
            function(err) {
                alert('Unable to get location. Please drag the marker to your location.');
            }
        );
    } else {
        alert('Geolocation not supported. Please drag the marker to your location.');
    }
}

document.addEventListener('DOMContentLoaded', function() {
    <?php
    $userLat = $user['latitude'] ?? null;
    $userLng = $user['longitude'] ?? null;
    if ($userLat && $userLng) {
        echo "initMap($userLat, $userLng);";
    } else {
        echo "initMap();";
    }
    ?>
});
</script>
</body>
</html>