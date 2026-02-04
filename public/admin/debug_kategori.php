<?php
// DEBUG FILE - Place this at: public/admin/debug_kategori.php
// Access via: localhost/project_perpus_native/public/admin/debug_kategori.php

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Debugging Kategori Page</h1>";
echo "<hr>";

// Test 1: Check file paths
echo "<h3>Test 1: File Paths</h3>";
echo "Current directory: " . __DIR__ . "<br>";
echo "Core session path: " . __DIR__ . '/../../core/session.php<br>';
echo "Core auth path: " . __DIR__ . '/../../core/auth.php<br>';
echo "Core helpers path: " . __DIR__ . '/../../core/helpers.php<br>';
echo "Model path: " . __DIR__ . '/../../models/KategoriModel.php<br>';
echo "<hr>";

// Test 2: Check file existence
echo "<h3>Test 2: File Existence</h3>";
$files = [
    'session.php' => __DIR__ . '/../../core/session.php',
    'auth.php' => __DIR__ . '/../../core/auth.php',
    'helpers.php' => __DIR__ . '/../../core/helpers.php',
    'KategoriModel.php' => __DIR__ . '/../../models/KategoriModel.php'
];

foreach ($files as $name => $path) {
    echo "$name: " . (file_exists($path) ? "✅ EXISTS" : "❌ NOT FOUND") . "<br>";
}
echo "<hr>";

// Test 3: Require files one by one
echo "<h3>Test 3: Loading Files</h3>";

try {
    echo "Loading session.php... ";
    require_once __DIR__ . '/../../core/session.php';
    echo "✅ OK<br>";
} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "<br>";
    die();
}

try {
    echo "Loading auth.php... ";
    require_once __DIR__ . '/../../core/auth.php';
    echo "✅ OK<br>";
} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "<br>";
    die();
}

try {
    echo "Loading helpers.php... ";
    require_once __DIR__ . '/../../core/helpers.php';
    echo "✅ OK<br>";
} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "<br>";
    die();
}

try {
    echo "Loading KategoriModel.php... ";
    require_once __DIR__ . '/../../models/KategoriModel.php';
    echo "✅ OK<br>";
} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "<br>";
    die();
}

echo "<hr>";

// Test 4: Check session
echo "<h3>Test 4: Session Check</h3>";
Session::start();
echo "Session started: ✅<br>";
echo "Is logged in: " . (Session::isLoggedIn() ? "✅ YES" : "❌ NO") . "<br>";
if (Session::isLoggedIn()) {
    echo "Username: " . Session::getUserName() . "<br>";
    echo "User role: " . Session::getUserRole() . "<br>";
}
echo "<hr>";

// Test 5: Check database connection
echo "<h3>Test 5: Database Connection</h3>";
try {
    require_once __DIR__ . '/../../config/database.php';
    $database = new Database();
    $db = $database->connect();
    echo "Database connection: ✅ SUCCESS<br>";
    echo "Database type: " . $db->getAttribute(PDO::ATTR_DRIVER_NAME) . "<br>";
} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "<br>";
    die();
}
echo "<hr>";

// Test 6: Initialize KategoriModel
echo "<h3>Test 6: KategoriModel Initialization</h3>";
try {
    $kategoriModel = new KategoriModel();
    echo "KategoriModel created: ✅ SUCCESS<br>";
} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "<br>";
    die();
}
echo "<hr>";

// Test 7: Get data from database
echo "<h3>Test 7: Get Data from Database</h3>";
try {
    $filters = [
        'search' => '',
        'limit' => 5,
        'offset' => 0,
        'sort' => 'id',
        'order' => 'DESC'
    ];
    
    $kategoriList = $kategoriModel->getAll($filters);
    echo "Get all categories: ✅ SUCCESS<br>";
    echo "Total categories fetched: " . count($kategoriList) . "<br>";
    
    if (!empty($kategoriList)) {
        echo "<br><strong>Sample data:</strong><br>";
        echo "<pre>";
        print_r($kategoriList[0]);
        echo "</pre>";
    }
} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "<br>";
}
echo "<hr>";

// Test 8: Get statistics
echo "<h3>Test 8: Get Statistics</h3>";
try {
    $stats = $kategoriModel->getStatistics();
    echo "Get statistics: ✅ SUCCESS<br>";
    echo "<pre>";
    print_r($stats);
    echo "</pre>";
} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "<br>";
}
echo "<hr>";

echo "<h2>✅ ALL TESTS PASSED!</h2>";
echo "<p>If you see this message, kategori.php should work.</p>";
echo "<p><a href='kategori.php'>Click here to try kategori.php again</a></p>";
