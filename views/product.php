<?php

global $App;

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../includes/THE_INITIALIZER.php';

$product_id = (int) ($_GET['id'] ?? 0);
$colour_id = (int) ($_GET['colour'] ?? 0);
$product_item_id = 0;

if ($product_id > 0 && $colour_id > 0) {
    // needed for add_to_cart.php
    $_SESSION['product_id'] = $product_id;

    $sql = "SELECT DISTINCT id FROM product_item WHERE product_id = ? AND colour_id = ?";
    $res = $App->db->select($sql, [$product_id, $colour_id]);
    $product_item_id = $res[0]['id'] ?? 0;
}

?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">

<!-- Head -->
<?php require_once './partials/head.php' ?>
<script src="../script/product.js" defer></script>
<!-- Body -->

<body class="min-h-screen">
    <!-- Loading Screen -->
    <?php include './partials/loading.php' ?>
    <!-- Navbar -->
    <?php require_once './partials/nav.php' ?>
    <!-- Main Section -->
    <main class="min-h-screen animate__animated fadeIn" id="main">
        <?php $App->store->viewProduct($product_id, $colour_id) ?>
        <!-- size guide modal -->
        <?php $App->render->sizeModal() ?>
    </main>
    <div class="min-h-screen border pt-[1.8rem] px-[4rem] md:px-[3rem] sm:px-[1rem]">
        <h1 class="text-sm mb-5">You may also like...</h1>
        <div class="container flex flex-wrap md:grid md:grid-cols-2 md:gap-8 xs:gap-4 place-items-center justify-evenly items-center md:px-3">
            <?php $App->store->showSuggestedProducts($product_id, $product_item_id) ?>
        </div>
    </div>
    <!-- Footer Section -->
    <?php require_once './partials/footer.php' ?>
</body>
<script>
    if (window.history.replaceState) {
        window.history.replaceState(null, null, window.location.href);
    }
</script>

</html>