<?php
// Copie para config/local.php (fica fora do Git) e ajuste para o seu servidor.

define('DB_HOST', 'localhost');
define('DB_NAME', 'barbearia_db');
define('DB_USER', 'usuario_do_banco');
define('DB_PASS', 'senha_do_banco');

// ---- Modo demonstração (para mostrar o sistema a clientes) ----
// true = mostra a faixa "Demonstração", libera o login demo / demo1234 e
// recria os dados fictícios a cada DEMO_RESET_HORAS (apaga tudo o que os visitantes fizeram).
// NUNCA ligue no site de um cliente de verdade.
define('DEMO_MODE', false);
define('DEMO_RESET_HORAS', 3);
// WhatsApp de quem vende o sistema (aparece no botão "Quero um site assim"). Só números, com DDI.
define('DEMO_CONTATO_WHATSAPP', '5582996021569');
