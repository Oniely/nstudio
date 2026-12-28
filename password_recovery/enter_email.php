<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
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
                <h1 class="text-3xl font-semibold text-[#101010] mb-3">Forgot Password</h1>
                <?php

                require_once "../includes/connection.php";
                require_once "../includes/auth.php";
                require_once "../includes/send_email.php";

                if (!smtp_configured()) {
                    echo "<span class='err'>Password recovery by email is not available right now. Please try again later.</span>";
                } elseif (isset($_POST['continue'])) {
                    $email = trim($_POST['email'] ?? '');

                    if (checkEmail($email)) {
                        if (sendEmail($email)) {
                            $sql = "UPDATE site_user SET token = ? WHERE email = ?";
                            $query = $conn->prepare($sql);
                            $query->bind_param("is", $_SESSION['otp'], $email);
                            $query->execute();
                            
                            if ($query->affected_rows == 1) {
                                unset($_SESSION['otp']);
                                $_SESSION['from_enter_email'] = true;
                                $_SESSION['recovery_email'] = $email;
                                $_SESSION['otp_attempts'] = 0;
                                header("Location: enter_code.php");
                                exit;
                            } else {
                                echo "<span class='err'>Something went wrong. Token.</span>";
                            }
                        } else {
                            echo "<span class='err'>We couldn't send the email right now. Please try again later.</span>";
                        }
                    } else {
                        // Same next step as a real account, so the form doesn't reveal which emails exist
                        $_SESSION['from_enter_email'] = true;
                        $_SESSION['recovery_email'] = $email;
                        $_SESSION['otp_attempts'] = 0;
                        header("Location: enter_code.php");
                        exit;
                    }
                }

                ?>
                <div class="w-full max-w-[18rem] flex flex-col">
                    <input class="w-full h-full border border-[#505050] px-[10px] py-3" type="email" name="email" id="email" placeholder="Enter Email Address" />
                </div>
                <button type="submit" name="continue" class="w-[18rem] py-3 bg-[#101010] text-white">Continue</button>
            </form>
        </div>
    </main>
</body>

</html>