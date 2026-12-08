<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
|--------------------------------------------------------------------------
| Consola de Trazalog: Faustino y la curaduría
|--------------------------------------------------------------------------
|
| Pantallas internas de Trazalog para los expertos y curadores (plan
| traz-tools: doc/agente/plan-faustino-consola-trazalog.md). Toda la lógica
| está en el motor de los agentes; Dnato solo muestra y llama al motor desde
| el servidor, con un permiso propio que el navegador nunca ve (ADR-016).
|
| Nada de esto es secreto. Cada valor se puede cambiar por ambiente con una
| variable de entorno (en el VirtualHost) o con una constante en
| constants.php, que es el archivo por ambiente.
*/

// Dirección del motor de los agentes. En local, el motor de la prueba.
// En un ambiente con APIM, la ruta del APIM que publica el motor.
$motor = getenv('AGENTE_MOTOR_URL');
if (!$motor && defined('AGENTE_MOTOR_URL')) {
    $motor = AGENTE_MOTOR_URL;
}
$config['consola_motor_url'] = rtrim($motor ? $motor : 'http://127.0.0.1:8099', '/');

// La empresa de Trazalog (decisión A del plan). En DEV, «INTERNA», la 9000.
$empresa = getenv('AGENTE_EMPRESA_TRAZALOG');
if (!$empresa && defined('AGENTE_EMPRESA_TRAZALOG')) {
    $empresa = AGENTE_EMPRESA_TRAZALOG;
}
$config['consola_empresa_trazalog'] = (int) ($empresa ? $empresa : 9000);

// El rol de la membresía (seg.memberships_users.role) dentro de la empresa
// de Trazalog, y lo que significa para el motor. Un rol de otra empresa con
// el mismo nombre no cuenta.
$config['consola_roles'] = array(
    'Curador Trazalog' => 'curador',
    'Experto Trazalog' => 'experto',
);

// Segundos de espera al motor. Las entrevistas y la aprobación llaman a la IA.
$config['consola_timeout'] = 110;

// Vida del permiso que Dnato emite para llamar al motor (segundos). Corto:
// se emite uno nuevo en cada llamada.
$config['consola_ttl'] = 300;
