<?php
/**
 * Logout del panel administrativo.
 * Usa la capa de autenticación centralizada para que la sesión se
 * destruya correctamente también en el modo remoto (Supabase / BD).
 */
require_once dirname(__FILE__) . '/../includes/auth.php';
require_once dirname(__FILE__) . '/../includes/functions.php';

admin_logout();

header('Location: login.php');
exit;
