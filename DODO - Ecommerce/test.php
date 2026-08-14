<?php
// test.php
if (file_exists('db.php')) {
    echo "✅ db.php file found!";
} else {
    echo "❌ db.php NOT found in: " . __DIR__;
}
?>