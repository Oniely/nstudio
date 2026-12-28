<?php

require_once __DIR__ . '/includes/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION["id"]) && $_SESSION["id"] !== "") {
    header('Location: ' . base_path());
    exit;
}

require_once "./includes/THE_MYSQL.php";
require_once "./includes/THE_AUTH.php";

$db = new Mysql();
$Auth = new Auth($db);

?>
<!doctype html>
<html lang="en">

<?php require './views/partials/head.php' ?>
<script src="script/auth.js" defer></script>

<body class="min-h-screen">
    <!-- Main -->
    <main class="w-full h-screen flex justify-center items-center px-5">
        <div class="w-[25rem] border border-[#101010] flex flex-col items-center py-[1.5rem] pb-[2.5rem] px-5 shadow-lg">
            <div class="w-[8rem] mb-[1.5rem]">
                <img class="w-full h-full object-cover" src="./img/nechma_logo.svg" alt="" />
            </div>
            <form method="POST" class="w-full h-full flex flex-col items-center gap-[1.2rem] text-[14px] text-[#101010]">
                <?= csrf_field() ?>
                <?php

                include_once "./includes/auth.php";

                if (isset($_POST['submit'])) {
                    $usernameEmail = (string) ($_POST['usernameEmail'] ?? '');
                    $passw = (string) ($_POST['password'] ?? '');
                    $ip = Auth::clientIp();

                    if ($Auth->isLoginLocked($usernameEmail, $ip)) {
                        echo "<span class='err'>Too many failed attempts. Please wait 15 minutes and try again.</span>";
                    } elseif ($Auth->loginAuth($usernameEmail, $passw)) {
                        $Auth->clearLoginFailures($usernameEmail, $ip);
                        header('Location: index.php');
                        exit;
                    } else {
                        $Auth->recordLoginFailure($usernameEmail, $ip);
                        echo "<span class='err'>Incorrect Credentials.</span>";
                    }
                }

                ?>
                <div class="w-full max-w-[18rem] flex flex-col">
                    <label class="text-[13px]" for="usernameEmail">Username / Email</label>
                    <input class="w-full h-full border border-[#101010] px-[10px] py-2" type="text" name="usernameEmail" id="usernameEmail" placeholder="Your Username / Email" autofocus />
                </div>
                <div class="w-full max-w-[18rem] flex flex-col relative">
                    <label class="text-[13px]" for="password">Password</label>
                    <input class="w-full h-full border border-[#101010] px-[10px] py-2 relative" type="password" name="password" id="password" placeholder="Your Password">
                    <img data-visibility="invisible" class="password_visibility absolute top-[1.6rem] right-[10px] cursor-pointer w-6 h-6" src="img/p_invisible.png" alt="invisible">
                    <img data-visibility="visible" class="password_visibility hidden absolute top-[1.6rem] right-[10px] cursor-pointer w-6 h-6" src="img/p_visible.png" alt="visible">
                    <a class="self-end text-[12px] font-semibold mt-3 mb-[-8px]" href="<?= base_path('password_recovery/enter_email.php') ?>">forgot password?</a>
                </div>
                <div class="w-full max-w-[18rem] text-center">
                    <input class="w-full bg-[#101010] py-2 mb-2  text-white font-semibold cursor-pointer" type="submit" name="submit" value="Log In">
                    <span class="underline text-[12px] font-semibold">Don't have an account yet? <a class="text-blue-800" href="signup.php">Sign Up</a></span>
                </div>
                <!-- <div class="w-full max-w-[18rem] flex flex-col items-center text-center text-[0.8rem] font-semibold gap-1">
                    <a class="w-full flex justify-start items-center pl-[3.3rem] gap-4 py-2 hover:bg-[#101010] hover:text-white transition" href="">
                        <i class="fab fa-facebook text-[1.2rem]"></i>
                        <span class="underline">Sign in with Facebook</span>
                    </a>
                    <a class="w-full flex justify-start items-center pl-[3.3rem] gap-4 py-2 hover:bg-[#101010] hover:text-white transition" href="">
                        <i class="fab fa-google text-[1.2rem]"></i>
                        <span class="underline">Sign in with Google</span>
                    </a>
                </div> -->
            </form>
        </div>
    </main>
</body>
<script>
    if (window.history.replaceState) {
        window.history.replaceState(null, null, window.location.href);
    }
</script>

</html>