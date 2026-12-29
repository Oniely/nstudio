<?php

require_once __DIR__ . '/../includes/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['from_enter_email'])) {
    header("Location: enter_email.php");
    exit;
}

if (empty($_SESSION['user_id'])) {
    header('Location: ' . base_path('login.php'));
    exit;
}

?>

<!DOCTYPE html>
<html lang="en">
<?php require_once '../views/partials/head.php' ?>

<body class="min-h-screen">
    <main class="w-full h-screen flex justify-center items-center px-5">
        <div class="w-[25rem] border border-[#101010] flex flex-col items-center pt-[2rem] pb-[3rem] px-5 shadow-lg">
            <div class="w-[8rem] mb-[1rem]">
                <img class="w-full h-full object-cover" src="../img/nechma_logo.svg" alt="" />
            </div>
            <form method="POST" class="w-full h-full flex flex-col items-center gap-[1.2rem] text-[14px] text-[#101010]">
                <?= csrf_field() ?>
                <h1 class="text-3xl font-semibold text-[#101010] mb-3">Reset Password</h1>
                <?php

                require_once "../includes/connection.php";
                require_once "../includes/auth.php";

                if (isset($_POST['continue'])) {
                    $password = $_POST['password'];
                    $confirmPassword = $_POST['confirmPassword'];

                    if ($password == $confirmPassword) {
                        $hashedPassword = hash_password($password);

                        $sql = "UPDATE site_user SET password = ?, token = DEFAULT WHERE id = ?";
                        $query = $conn->prepare($sql);
                        $query->bind_param("si", $hashedPassword, $_SESSION['user_id']);
                        $query->execute();

                        if ($query->affected_rows > 0) {
                            unset($_SESSION['from_enter_email'], $_SESSION['recovery_email'], $_SESSION['user_id'], $_SESSION['otp_attempts']);
                            header('Location: ' . base_path('login.php'));
                            exit;
                        } else {
                            echo "<span class='err'>Something went wrong.</span>";
                        }
                    } else {
                        echo "<span class='err'>Passwords do not match.</span>";
                    }
                }

                ?>
                <div class="w-full max-w-[18rem] flex flex-col">
                    <input class="w-full h-full border border-[#505050] px-[10px] py-3" type="password" name="password" id="password" placeholder="Create new password" />
                </div>
                <div class="w-full max-w-[18rem] flex flex-col">
                    <input class="w-full h-full border border-[#505050] px-[10px] py-3" type="password" name="confirmPassword" id="confirmPassword" placeholder="Confirm your password" />
                </div>
                <button type="submit" name="continue" class="w-[18rem] py-3 bg-[#101010] text-white">Continue</button>
            </form>
        </div>
    </main>
</body>

</html>