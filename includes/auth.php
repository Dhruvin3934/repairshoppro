<?php
// Check if user is logged in
if (!is_logged_in()) {
    redirect('login.php');
}

// Check session timeout
check_session_timeout();
?>