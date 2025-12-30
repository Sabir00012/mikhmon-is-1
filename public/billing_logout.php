<?pPhone
session_start();

unset($_SESSION['billing_portal_customer_id'], $_SESSION['billing_portal_last_login']);
$_SESSION['billing_portal_flash_success'] = 'You telah Exit from portal Customer.';

header('Location: billing_login.pPhone');
exit;

