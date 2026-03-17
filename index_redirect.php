<?php
// Root redirect
require_once __DIR__ . '/includes/helpers.php';
if (isLoggedIn()) {
    switch (getRole()) {
        case 'ADMIN':   redirect('admin/dashboard.php');   break;
        case 'STAFF':   redirect('staff/dashboard.php');   break;
        case 'STUDENT': redirect('student/dashboard.php'); break;
    }
}
redirect('index.php');
