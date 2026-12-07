<?php
// Copie para config/push.php e preencha com chaves VAPID geradas para o SEU site.
// A chave privada é segredo: config/push.php está no .gitignore.
// Para gerar (depois do composer install):
//   php -r "require 'vendor/autoload.php'; print_r(Minishlink\WebPush\VAPID::createVapidKeys());"
return [
    "public_key"  => "COLE_A_CHAVE_PUBLICA_AQUI",
    "private_key" => "COLE_A_CHAVE_PRIVADA_AQUI",
];