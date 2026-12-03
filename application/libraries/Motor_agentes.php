<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Cliente HTTP del motor de los agentes, para la consola de Trazalog.
 *
 * A propósito no usa la librería REST: esa deja en el log el cuerpo de cada
 * pedido, y acá viajan documentos enteros y el permiso firmado.
 */
class Motor_agentes
{
    private $url;
    private $timeout;

    public function __construct($params = array())
    {
        $CI = &get_instance();
        $CI->config->load('consola_trazalog', true);
        $this->url     = (string) $CI->config->item('consola_motor_url', 'consola_trazalog');
        $this->timeout = (int) $CI->config->item('consola_timeout', 'consola_trazalog');
    }

    /**
     * Llama al motor.
     *
     * @param string     $metodo  GET, POST o PUT
     * @param string     $ruta    empieza con /trazalog/
     * @param array|null $query   parámetros de la dirección
     * @param array|null $cuerpo  se manda como JSON
     * @param string     $jwt
     * @return array  array('status' => int, 'cuerpo' => mixed)
     */
    public function llamar($metodo, $ruta, $query, $cuerpo, $jwt)
    {
        $url = $this->url . $ruta;
        if (!empty($query)) {
            $url .= '?' . http_build_query($query);
        }

        $headers = array('Authorization: Bearer ' . $jwt, 'Accept: application/json');
        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($curl, CURLOPT_TIMEOUT, $this->timeout);
        if ($metodo === 'POST' || $metodo === 'PUT') {
            curl_setopt($curl, CURLOPT_CUSTOMREQUEST, $metodo);
            curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($cuerpo === null ? new stdClass() : $cuerpo));
            $headers[] = 'Content-Type: application/json';
        }
        curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);

        $respuesta = curl_exec($curl);
        $status    = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $error     = curl_error($curl);
        curl_close($curl);

        if ($respuesta === false) {
            log_message('ERROR', '#TRAZA|MOTOR_AGENTES|llamar() >> sin respuesta del motor. ruta=' . $ruta . ' error=' . $error);
            return array('status' => 502, 'cuerpo' => array('detail' => 'El motor de los agentes no responde. Avisale a quien lo administra.'));
        }

        $json = json_decode($respuesta, true);
        if ($json === null && $respuesta !== 'null') {
            $json = array('detail' => 'El motor devolvió algo que no se entiende (código ' . $status . ').');
        }
        // FastAPI contesta {"detail":"Not Found"} cuando la ruta no existe: pasa
        // con un motor viejo, sin los recursos /trazalog/* (prueba en navegador
        // del 2026-12-03). Un 404 con mensaje propio del motor (por ejemplo, un
        // tema que no existe) se deja como viene.
        if ($status === 404 && is_array($json) && isset($json['detail']) && $json['detail'] === 'Not Found') {
            $json = array('detail' => 'El motor de los agentes no tiene esta función: está corriendo una versión vieja. Avisale a quien lo administra para que lo reinicie.');
        }
        if ($status >= 400) {
            log_message('ERROR', '#TRAZA|MOTOR_AGENTES|llamar() >> ' . $status . ' en ' . $metodo . ' ' . $ruta);
        }
        return array('status' => $status, 'cuerpo' => $json);
    }
}
