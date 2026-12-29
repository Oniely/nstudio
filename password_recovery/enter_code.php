<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['from_enter_email']) || empty($_SESSION['recovery_email'])) {
    header("Location: enter_email.php");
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
                <h1 class="text-3xl font-semibold text-[#101010] mb-3">Enter Code</h1>
                <?php

                require_once "../includes/connection.php";
                require_once "../includes/auth.php";

                if (isset($_POST['continue'])) {
                    $code = trim($_POST['code'] ?? '');
                    $_SESSION['otp_attempts'] = ($_SESSION['otp_attempts'] ?? 0) + 1;

                    if ($_SESSION['otp_attempts'] > 5) {
                        unset($_SESSION['from_enter_email'], $_SESSION['recovery_email']);
                        echo "<span class='err'>Too many attempts. Request a new code.</span>";
                    } elseif (preg_match('/^\d{6}$/', $code) && $code != 0) {
                        $sql = "SELECT * FROM site_user WHERE token = ? AND email = ?";
                        $query = $conn->prepare($sql);
                        $query->bind_param("is", $code, $_SESSION['recovery_email']);
                        $query->execute();

                        $result = $query->get_result();

                        if ($result && $result->num_rows > 0) {
                            $row = $result->fetch_assoc();
                            $_SESSION['user_id'] = $row['id'];
                            header("Location: reset_password.php");
                            exit;
                        } else {
                            echo "<span class='err'>Invalid Code.</span>";
                        }
                    } else {
                        echo "<span class='err'>Invalid Code.</span>";
                    }
                }

                ?>
                <div class="w-full max-w-[18rem] flex flex-col">
                    <input class="w-full h-full border border-[#505050] px-[10px] py-3" type="text" name="code" id="code" placeholder="Enter Code" />
                </div>
                <button type="submit" name="continue" class="w-[18rem] py-3 bg-[#101010] text-white">Continue</button>
            </form>
        </div>
    </main>
</body>

</html>