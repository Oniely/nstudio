<?php require_once __DIR__ . '/../../includes/config.php'; ?>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NStudio</title>
    <link rel="icon" href="<?= base_path('img/icon.png') ?>" sizes="16x16 32x32" />
    <!-- Styles -->
    <link rel="stylesheet" href="<?= base_path('styles/style.css') ?>"/>
    <link rel="stylesheet" href="<?= base_path('styles/navbar.css') ?>"/>

    <!-- Scripts -->
    <script>window.BASE_PATH = <?= json_encode(base_path()) ?>;</script>
    <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js"></script>
    <script src="<?= base_path('script/animation.js') ?>" defer></script>
    <script src="<?= base_path('script/nav.js') ?>" defer></script>
    <script src="<?= base_path('script/magnet.js') ?>" defer></script>
    <script src="<?= base_path('script/search.js') ?>" defer></script>

    <!-- CDNs -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <script>$.ajaxSetup({ headers: { "X-CSRF-Token": document.querySelector('meta[name="csrf-token"]').content } });</script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.12.1/css/all.min.css"
          integrity="sha256-mmgLkCYLUQbXn0B1SRqzHar6dCnv9oZFPEC1g1cwlkk=" crossorigin="anonymous"/>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {},
                screens: {
                    "2xl": {
                        max: "1535px"
                    },
                    xl: {
                        max: "1280px"
                    },
                    lg: {
                        max: "1024px"
                    },
                    lgt: {
                        max: "920px"
                    },
                    md: {
                        max: "768px"
                    },
                    sm: {
                        max: "640px"
                    },
                    xs: {
                        max: "440px"
                    },
                },
            }
        }
    </script>
</head>