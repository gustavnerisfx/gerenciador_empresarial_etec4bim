<?php
require_once __DIR__ . '/csrf.php';
$contaNavbar = usuario_atual();
?>
<!DOCTYPE html>
<html lang="pt-br" data-bs-theme="dark">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TECH AERO</title>
    <meta name="description" content="TECH AERO, UM GERENCIADOR DE GERENTES">
    <meta name="keywords" content="TECH AERO, UM GERENCIADOR DE GERENTES">
    <meta name="theme-color" content="#060b17">
    <link rel="icon" type="image/svg+xml" href="<?php echo BASEURL; ?>img/logo.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo BASEURL; ?>css/bootstrap.min.css">
    <link rel="stylesheet" href="<?php echo BASEURL; ?>css/all.min.css">
    <link rel="stylesheet" href="<?php echo BASEURL; ?>css/style.css?v=<?= filemtime(ABSPATH . 'css/style.css'); ?>">
</head>

<body>
    <div class="page-container">
        <nav class="navbar navbar-expand-lg navbar-custom">
            <div class="container-fluid">
                <a href="<?php echo BASEURL; ?>index.php" class="navbar-brand brand">
                    <img src="<?php echo BASEURL; ?>img/logo.svg" alt="">
                    <span>TECH AERO<small>GESTÃO INTEGRADA</small></span>
                </a>

                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
                    aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>


                <div class="collapse navbar-collapse" id="navbarNav">

                    <ul class="navbar-nav">

                        <!-- GERENTES -->
                        <li class="nav-item dropdown">
                            <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown">
                                <i class="fa-solid fa-user-group"></i>
                                Gerentes
                            </a>

                            <ul class="dropdown-menu">
                                <li>
                                    <a class="dropdown-item" href="<?= BASEURL; ?>gerentes/">
                                        Gerenciar Gerentes
                                    </a>
                                </li>

                                <?php if (esta_logado()): ?>
                                    <li>
                                        <a class="dropdown-item" href="<?= BASEURL; ?>gerentes/add.php">
                                            Novo Gerente
                                        </a>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </li>

                        <!-- CLIENTES -->
                        <li class="nav-item dropdown">
                            <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown">
                                <i class="fa-solid fa-address-book"></i>
                                Clientes
                            </a>

                            <ul class="dropdown-menu">
                                <li>
                                    <a class="dropdown-item" href="<?= BASEURL; ?>customers/">
                                        Gerenciar Clientes
                                    </a>
                                </li>

                                <?php if (esta_logado()): ?>
                                    <li>
                                        <a class="dropdown-item" href="<?= BASEURL; ?>customers/add.php">
                                            Novo Cliente
                                        </a>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </li>

                        <!-- USUÁRIOS: SOMENTE ADMIN -->
                        <?php if (eh_admin()): ?>
                            <li class="nav-item dropdown">
                                <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown">
                                    <i class="fa-solid fa-users-gear"></i>
                                    Usuários
                                </a>

                                <ul class="dropdown-menu">
                                    <li>
                                        <a class="dropdown-item" href="<?= BASEURL; ?>usuarios/">
                                            Gerenciar Usuários
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="<?= BASEURL; ?>usuarios/add.php">
                                            Novo Usuário
                                        </a>
                                    </li>
                                </ul>
                            </li>
                        <?php endif; ?>

                    </ul>

                    <!-- Visitantes continuam com o botão de entrada. -->
                    <?php if (!$contaNavbar): ?>
                        <ul class="navbar-nav ms-auto align-items-lg-center">
                            <li class="nav-item">
                                <a class="btn btn-outline-light ms-lg-2" href="<?= BASEURL; ?>inc/login.php">
                                    <i class="fa-solid fa-right-to-bracket"></i>
                                    Entrar
                                </a>
                            </li>
                        </ul>
                    <?php endif; ?>

                </div>

                <?php if ($contaNavbar): ?>
                    <?php require __DIR__ . '/perfil_dropdown.php'; ?>
                <?php endif; ?>

            </div>
        </nav>

        <main class="app-main">