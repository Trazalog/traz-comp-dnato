<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use Firebase\JWT\JWT;

class JwtIssuer
{
    private $CI;
    private $privateKey;
    private $algorithm;
    private $issuer;
    private $audience;
    private $ttl;
    private $kid;
    private $azp;
    private $ttlMaquina;

    public function __construct()
    {
        $this->CI = &get_instance();
        $this->CI->config->load('jwt', true);

        $this->privateKey = (string) $this->CI->config->item('jwt_private_key', 'jwt');
        $this->algorithm  = (string) $this->CI->config->item('jwt_algorithm', 'jwt');
        $this->issuer     = (string) $this->CI->config->item('jwt_issuer', 'jwt');
        $this->audience   = (string) $this->CI->config->item('jwt_audience', 'jwt');
        $this->ttl        = (int)    $this->CI->config->item('jwt_ttl', 'jwt');
        $this->kid        = (string) $this->CI->config->item('jwt_kid', 'jwt');
        $this->azp        = (string) $this->CI->config->item('jwt_azp', 'jwt');
        $this->ttlMaquina = (int)    $this->CI->config->item('jwt_ttl_maquina', 'jwt');
        if ($this->ttlMaquina <= 0) {
            $this->ttlMaquina = 900;
        }

        if (empty($this->privateKey)) {
            log_message('ERROR', '#JwtIssuer | Clave privada no configurada (JWT_PRIVATE_KEY_PATH)');
            show_error('JWT: clave privada no disponible', 500);
        }
    }

    /**
     * Emite un JWT firmado con RS256 conteniendo el claim empr_id.
     *
     * @param array  $userInfo  Objeto plano con campos del usuario (de checkLogin/sesión)
     * @param int    $empr_id   ID de empresa resuelta en el login
     * @param string $groupBpm  Nombre del grupo Bonita (empresa sin prefijo numérico)
     * @return string JWT firmado
     */
    public function issue(array $userInfo, $empr_id, $groupBpm, $empr_id_mysql = null)
    {
        $now = time();

        $payload = [
            'iss'          => $this->issuer,
            'aud'          => $this->audience,
            'iat'          => $now,
            'exp'          => $now + $this->ttl,
            'sub'          => isset($userInfo['usernick'])  ? $userInfo['usernick']  : '',
            'azp'          => $this->azp,
            'email'        => isset($userInfo['email'])     ? $userInfo['email']     : '',
            'empr_id'      => (string) $empr_id,
            'empr_id_mysql'=> $empr_id_mysql !== null ? (string) $empr_id_mysql : '',
            'role'         => isset($userInfo['role'])      ? $userInfo['role']      : '',
            'userIdBpm'    => isset($userInfo['userIdBpm']) ? $userInfo['userIdBpm'] : '',
            'groupBpm'     => $groupBpm,
        ];

        $headers = ['kid' => $this->kid];

        return JWT::encode($payload, $this->privateKey, $this->algorithm, null, $headers);
    }

    /**
     * Emite el JWT de un cliente de maquina (grant_type=client_credentials, ADR-A10).
     *
     * Mismo emisor, firma y azp que los de usuario, asi el APIM lo acepta sin
     * cambios. Se distingue por sub ("agente:<client_id>") y token_tipo
     * ("maquina"): el MI rechaza las escrituras con este token. Sin rol ni
     * datos de Bonita: no es una persona.
     *
     * @param string   $client_id
     * @param int      $empr_id        el de la fila del cliente, nunca el del pedido
     * @param int|null $empr_id_mysql
     * @return string JWT firmado
     */
    public function issueMaquina($client_id, $empr_id, $empr_id_mysql = null)
    {
        $now = time();

        $payload = [
            'iss'          => $this->issuer,
            'aud'          => $this->audience,
            'iat'          => $now,
            'exp'          => $now + $this->ttlMaquina,
            'sub'          => 'agente:' . $client_id,
            'azp'          => $this->azp,
            'email'        => '',
            'empr_id'      => (string) $empr_id,
            'empr_id_mysql'=> $empr_id_mysql !== null ? (string) $empr_id_mysql : '',
            'role'         => '',
            'userIdBpm'    => '',
            'groupBpm'     => '',
            'token_tipo'   => 'maquina',
        ];

        $headers = ['kid' => $this->kid];

        return JWT::encode($payload, $this->privateKey, $this->algorithm, null, $headers);
    }

    /**
     * Emite el permiso con el que la consola de Trazalog llama al motor de
     * los agentes (ADR-016, propuesto).
     *
     * Mismo emisor y firma que el de usuario. Suma dos claims que solo lee el
     * motor: usr_id (el experto es quien entró) y rol_trazalog ("experto" o
     * "curador"). Lo emite el servidor de Dnato en cada llamada al motor y
     * nunca llega al navegador; por eso vive poco.
     *
     * @param array  $userInfo      id, email, usernick y role de la sesión
     * @param int    $empr_id       la empresa de Trazalog, ya verificada
     * @param string $groupBpm
     * @param string $rol_trazalog  "experto" o "curador", resuelto en la base
     * @param int    $ttl           segundos de vida
     * @return string JWT firmado
     */
    public function issueConsola(array $userInfo, $empr_id, $groupBpm, $rol_trazalog, $ttl = 300)
    {
        $now = time();

        $payload = [
            'iss'          => $this->issuer,
            'aud'          => $this->audience,
            'iat'          => $now,
            'exp'          => $now + max(30, (int) $ttl),
            'sub'          => isset($userInfo['usernick']) ? $userInfo['usernick'] : '',
            'azp'          => $this->azp,
            'email'        => isset($userInfo['email'])    ? $userInfo['email']    : '',
            'empr_id'      => (string) $empr_id,
            'empr_id_mysql'=> '',
            'role'         => isset($userInfo['role'])     ? $userInfo['role']     : '',
            'userIdBpm'    => '',
            'groupBpm'     => $groupBpm,
            'usr_id'       => isset($userInfo['id'])       ? (string) $userInfo['id'] : '',
            'rol_trazalog' => (string) $rol_trazalog,
            'token_tipo'   => 'consola',
        ];

        $headers = ['kid' => $this->kid];

        return JWT::encode($payload, $this->privateKey, $this->algorithm, null, $headers);
    }

    /** Segundos de vida de un token de maquina. */
    public function ttlMaquina()
    {
        return $this->ttlMaquina;
    }
}
