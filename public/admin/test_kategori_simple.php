<?php
// SIMPLE TEST - Save as: public/admin/test_kategori_simple.php
// Access: localhost/project_perpus_native/public/admin/test_kategori_simple.php

error_reporting(E_ALL);
ini_set('display_errors', 1);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Kategori Test</title>
    <style>
        body { font-family: Arial; padding: 20px; }
        .success { color: green; }
        .error { color: red; }
        pre { background: #f5f5f5; padding: 10px; }
    </style>
</head>
<body>
    <h1>Kategori Module Test</h1>
    <hr>
    
    <?php
    echo "<h3>Step 1: Loading core files...</h3>";
    
    try {
        require_once __DIR__ . '/../../core/session.php';
        echo "<p class='success'>✅ session.php loaded</p>";
        
        require_once __DIR__ . '/../../core/auth.php';
        echo "<p class='success'>✅ auth.php loaded</p>";
        
        require_once __DIR__ . '/../../core/helpers.php';
        echo "<p class='success'>✅ helpers.php loaded</p>";
        
    } catch (Exception $e) {
        echo "<p class='error'>❌ ERROR: " . $e->getMessage() . "</p>";
        die();
    }
    
    echo "<h3>Step 2: Starting session...</h3>";
    Session::start();
    
    if (!Session::isLoggedIn()) {
        echo "<p class='error'>❌ Not logged in. <a href='../login.php'>Login first</a></p>";
        die();
    }
    
    echo "<p class='success'>✅ Logged in as: " . Session::getUserName() . " (" . Session::getUserRole() . ")</p>";
    
    echo "<h3>Step 3: Loading KategoriModel...</h3>";
    
    try {
        require_once __DIR__ . '/../../models/KategoriModel.php';
        echo "<p class='success'>✅ KategoriModel.php loaded</p>";
        
        $kategoriModel = new KategoriModel();
        echo "<p class='success'>✅ KategoriModel instantiated</p>";
        
    } catch (Exception $e) {
        echo "<p class='error'>❌ ERROR: " . $e->getMessage() . "</p>";
        echo "<pre>" . $e->getTraceAsString() . "</pre>";
        die();
    }
    
    echo "<h3>Step 4: Testing database queries...</h3>";
    
    try {
        $count = $kategoriModel->count([]);
        echo "<p class='success'>✅ Total categories: $count</p>";
        
        $list = $kategoriModel->getAll(['limit' => 5, 'offset' => 0]);
        echo "<p class='success'>✅ Retrieved " . count($list) . " categories</p>";
        
        if (!empty($list)) {
            echo "<h4>Sample data:</h4>";
            echo "<pre>";
            print_r($list[0]);
            echo "</pre>";
        }
        
        $stats = $kategoriModel->getStatistics();
        echo "<h4>Statistics:</h4>";
        echo "<pre>";
        print_r($stats);
        echo "</pre>";
        
    } catch (Exception $e) {
        echo "<p class='error'>❌ ERROR: " . $e->getMessage() . "</p>";
        echo "<pre>" . $e->getTraceAsString() . "</pre>";
        die();
    }
    
    echo "<hr>";
    echo "<h2 class='success'>✅ ALL TESTS PASSED!</h2>";
    echo "<p>Everything works! Now trying actual kategori.php...</p>";
    echo "<p><a href='kategori.php' style='font-size: 20px; color: blue;'>→ GO TO KATEGORI.PHP</a></p>";
    ?>
</body>
</html>
