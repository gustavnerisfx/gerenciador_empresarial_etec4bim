<?php
require_once 'functions.php';

// Impede visitantes de excluir clientes
exigir_login();

delete($_POST['id'] ?? null);
