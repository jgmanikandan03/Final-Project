<?php
/**
 * Database Migration Script
 * Adds image_path and audio_path columns to appointmenttb table
 */

$con = mysqli_connect("localhost", "root", "", "myhmsdb");

// Check connection
if (mysqli_connect_errno()) {
    echo "<h2>Migration Failed</h2>";
    echo "<p>Connection Error: " . mysqli_connect_error() . "</p>";
    exit();
}

// Start migration
echo "<h2>Database Migration: Adding image_path and audio_path to appointmenttb</h2>";
echo "<hr>";

// SQL statements to execute
$migrations = [
    "ALTER TABLE appointmenttb ADD COLUMN image_path VARCHAR(500) NULL DEFAULT NULL",
    "ALTER TABLE appointmenttb ADD COLUMN audio_path VARCHAR(500) NULL DEFAULT NULL"
];

$success_count = 0;
$error_count = 0;

foreach ($migrations as $sql) {
    echo "<p><strong>Executing:</strong> " . htmlspecialchars($sql) . "</p>";
    
    if (mysqli_query($con, $sql)) {
        echo "<p style='color: green;'><strong>✓ Success</strong></p>";
        $success_count++;
    } else {
        // Check if column already exists
        if (strpos(mysqli_error($con), "Duplicate column") !== false) {
            echo "<p style='color: orange;'><strong>⚠ Column already exists</strong></p>";
            $success_count++;
        } else {
            echo "<p style='color: red;'><strong>✗ Error:</strong> " . htmlspecialchars(mysqli_error($con)) . "</p>";
            $error_count++;
        }
    }
    echo "<hr>";
}

// Close connection
mysqli_close($con);
?>