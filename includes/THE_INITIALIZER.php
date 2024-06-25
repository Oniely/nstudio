<?php

function customErrorHandler($errno, $errstr, $errfile, $errline)
{
    if ($errno == E_WARNING && strpos($errstr, 'require') !== false) {
        echo '<div style="padding: 20px; background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; margin: 20px 0;">
                <strong>Error:</strong> A required file is missing. Please check and try again.
              </div>';
        exit();
    }

    // error_log("Error [$errno] $errstr in $errfile on line $errline", 3, 'errors.log');
    return true;
}
set_error_handler('customErrorHandler');


try {
    $realpath = realpath($_SERVER['DOCUMENT_ROOT']) . '/nstudio/includes/THE_APP.php';

    if (!$realpath){
        throw new Exception("File path cannot be read or does not exist.");
    }

    require_once $realpath;
} catch (Exception $e) {
    echo '<div style="padding: 20px; background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; margin: 20px 0;">
            <strong>Error:</strong> A required file is missing or could not be loaded. Please check and try again.
          </div>';
    exit();
}

$App = new App();
if (isset($_SESSION["id"]) && $_SESSION["id"] !== "") {
    $userID = $_SESSION["id"];
    $user = $App->store->getUser($userID);
    $profile_img = $user['image_path'];
} else {
    $userID = "";
}