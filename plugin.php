<?php
/*
Plugin Name: Database Repair
Plugin URI: https://github.com/SachinSAgrawal/YOURLS-Database-Repair
Description: One-click utility to reset auto increment and synchronize click counts
Version: 1.0
Author: Sachin Agrawal
Author URI: https://sachinsagrawal.github.io/
*/

if ( !defined( 'YOURLS_ABSPATH' ) ) die();

// Register the admin page in the YOURLS interface
yourls_add_action( 'plugins_loaded', 'db_sync_page_init' );
function db_sync_page_init() {
    yourls_register_plugin_page( 'database_repair', 'Database Repair', 'db_sync_page_display' );
}

// Display the settings page and handle the execution logic
function db_sync_page_display() {
    // Handle the button press
    if( isset( $_POST['run_db_fixes'] ) ) {
        // Verify the nonce to prevent CSRF attacks
        yourls_verify_nonce( 'db_sync_nonce' );
        
        $ydb = yourls_get_db();
        $table_log = YOURLS_DB_TABLE_LOG;
        $table_url = YOURLS_DB_TABLE_URL;

        try {
            // Fix 1: Reset AUTO_INCREMENT on the log table
            $ydb->query("ALTER TABLE `$table_log` AUTO_INCREMENT = 1;");
            
            // Fix 2: Sync url clicks with the actual log count
            $ydb->query("UPDATE `$table_url` SET `clicks` = (SELECT COUNT(*) FROM `$table_log` WHERE `$table_log`.`shorturl` = `$table_url`.`keyword`);");
            
            echo "<p style='color:green; font-weight:bold;'>Database synchronized successfully! Auto increment has been reset and click counts are updated.</p>";
        } catch (Exception $e) {
            echo "<p style='color:red; font-weight:bold;'>Error running queries: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
    }

    $nonce = yourls_create_nonce( 'db_sync_nonce' );
    
    // Display the User Interface
    echo "<main class='sub_wrap'>";
    echo "<h2>Database Repair Utility</h2>";
    echo "<p>This utility performs two maintenance tasks on your database to fix desyncs caused by manual row deletions:</p>";
    echo "<ol>";
    echo "<li>Resets the <code>AUTO_INCREMENT</code> counter on the <strong>$table_log</strong> table so new IDs fill in sequentially.</li>";
    echo "<li>Recalculates the aggregate click counts in <strong>$table_url</strong> based on the actual number of rows remaining in your logs.</li>";
    echo "</ol>";
    echo "<p><em>Note: It is entirely safe to run this multiple times whenever you do manual database cleanup.</em></p>";
    
    echo "<form method='post'>";
    echo "<input type='hidden' name='nonce' value='$nonce' />";
    echo "<p><input type='submit' name='run_db_fixes' class='button button-primary' value='Run Fixes Now' /></p>";
    echo "</form>";
    echo "</main>";
}
?>