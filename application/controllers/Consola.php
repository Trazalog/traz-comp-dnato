<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Consola de Trazalog: Faustino y la curaduría.
 *
 * Para los expertos y curadores DE TRAZALOG, no para los usuarios de los
 * clientes (plan de traz-tools: doc/agente/plan-faustino-consola-trazalog.md).
 *
 * Reglas:
 *  - Entra solo quien inició sesión con la empresa de Trazalog (decisión A)
 *    y tiene el rol «Experto Trazalog» o «Curador Trazalog» en esa empresa.
 *    Se controla en CADA pedido, no solo en el menú.
 *  - Toda la lógica está en el motor de los agentes. Este controlador muestra
 *    las pantallas y le pasa los pedidos al motor desde el servidor, con un
 *    permiso que emite en el momento (JwtIssuer::issueConsola, ADR-016). El
 *    navegador nunca ve ese permiso.
 *  - Solo se pasan al motor las acciones de la lista de abajo.
 */
class Consola extends CI_Controller
{
    /**
     * Acciones que la pantalla le puede pedir al motor.
     * nombre => array(método, ruta, rol mínimo, parámetros de la dirección permitidos)
     * En la ruta, {id} es un número y {sesion} es el identificador de la
     * entrevista, que llega como parámetro sesion_id y va dentro de la ruta.
     */
    private $acciones = array(
        'yo'              => array('GET',  '/trazalog/yo', 'experto', array()),
        'temas'           => array('GET',  '/trazalog/temas', 'experto', array('incluir_archivados', 'vertical')),
        'tema_alta'       => array('POST', '/trazalog/temas', 'experto', array()),
        'tema_editar'     => array('PUT',  '/trazalog/temas/{id}', 'experto', array()),
        'tema_archivar'   => array('POST', '/trazalog/temas/{id}/archivar', 'experto', array()),
        'tema_orden'      => array('POST', '/trazalog/temas/{id}/orden', 'experto', array()),
        'documentos'      => array('GET',  '/trazalog/documentos', 'experto', array()),
        'documento_subir' => array('POST', '/trazalog/documentos', 'experto', array()),
        'agenda'          => array('GET',  '/trazalog/entrevista/agenda', 'experto', array('limite', 'vertical')),
        'abiertas'        => array('GET',  '/trazalog/entrevista/abiertas', 'experto', array()),
        'retomar'         => array('GET',  '/trazalog/entrevista/{sesion}', 'experto', array()),
        'iniciar'         => array('POST', '/trazalog/entrevista/iniciar', 'experto', array()),
        'responder'       => array('POST', '/trazalog/entrevista/responder', 'experto', array()),
        'corregir'        => array('POST', '/trazalog/entrevista/corregir', 'experto', array()),
        'estructurar'     => array('POST', '/trazalog/entrevista/estructurar', 'experto', array('sesion_id')),
        'validar'         => array('POST', '/trazalog/entrevista/validar', 'experto', array()),
        'cerrar'          => array('POST', '/trazalog/entrevista/cerrar', 'experto', array('sesion_id')),
        'cerrar_aprobar'  => array('POST', '/trazalog/entrevista/cerrar-y-aprobar', 'curador', array('sesion_id')),
        'validacion'      => array('GET',  '/trazalog/validacion', 'experto', array()),
        'opinar'          => array('POST', '/trazalog/validacion/opinar', 'experto', array()),
        'curaduria'       => array('GET',  '/trazalog/curaduria', 'curador', array()),
        'aprobar'         => array('POST', '/trazalog/curaduria/aprobar', 'curador', array()),
        'descartar'       => array('POST', '/trazalog/curaduria/descartar', 'curador', array()),
        // Lo que ya saben los agentes: retirar y reemplazar lo viejo (H-87).
        'conocimiento'    => array('GET',  '/trazalog/conocimiento', 'curador', array('q', 'estado', 'vertical', 'tipo', 'desde')),
        'saber_retirar'   => array('POST', '/trazalog/conocimiento/retirar', 'curador', array()),
        'saber_reemplazar' => array('POST', '/trazalog/conocimiento/reemplazar', 'curador', array()),
        'saber_restaurar' => array('POST', '/trazalog/conocimiento/restaurar', 'curador', array()),
        'feedback'        => array('GET',  '/trazalog/feedback', 'curador', array('limite')),
        // Entrevista inicial de Kuntur (D-107): las preguntas que contesta el
        // administrador de cada empresa. Las edita solo el curador.
        'preguntas'        => array('GET',  '/trazalog/entrevista-inicial', 'curador', array()),
        'pregunta_alta'    => array('POST', '/trazalog/entrevista-inicial', 'curador', array()),
        'pregunta_editar'  => array('PUT',  '/trazalog/entrevista-inicial/{clave}', 'curador', array()),
        'pregunta_activa'  => array('POST', '/trazalog/entrevista-inicial/{clave}/activa', 'curador', array()),
        'pregunta_orden'   => array('POST', '/trazalog/entrevista-inicial/{clave}/orden', 'curador', array()),
    );

    /** Pantallas: nombre => array(título, rol mínimo) */
    private $pantallas = array(
        'entrevistas' => array('Entrevistas', 'experto'),
        'documentos'  => array('Documentos', 'experto'),
        'temas'       => array('Temas', 'experto'),
        'validacion'  => array('Validación cruzada', 'experto'),
        'curaduria'   => array('Curaduría', 'curador'),
        'conocimiento' => array('Conocimiento', 'curador'),
        'feedback'    => array('Feedback', 'curador'),
        'entrevista_inicial' => array('Entrevista inicial', 'curador'),
    );

    public function __construct()
    {
        parent::__construct();
        $this->load->model('User_model', 'user_model', TRUE);
        $this->load->model('Consola_model');
        $this->config->load('consola_trazalog', true);
    }

    // ------------------------------------------------------------ pantallas
    public function index()
    {
        $this->_pantalla('inicio', 'Consola de Trazalog', 'experto');
    }

    public function entrevistas() { $this->_pantalla('entrevistas'); }
    public function documentos()  { $this->_pantalla('documentos'); }
    public function temas()       { $this->_pantalla('temas'); }
    public function validacion()  { $this->_pantalla('validacion'); }
    public function curaduria()   { $this->_pantalla('curaduria'); }
    public function conocimiento() { $this->_pantalla('conocimiento'); }
    public function feedback()    { $this->_pantalla('feedback'); }
    public function entrevista_inicial() { $this->_pantalla('entrevista_inicial'); }

    /**
     * Arma una pantalla después de controlar quién entra.
     */
    private function _pantalla($vista, $titulo = null, $minimo = null)
    {
        if ($titulo === null) {
            $titulo = $this->pantallas[$vista][0];
            $minimo = $this->pantallas[$vista][1];
        }
        $quien = $this->_quien(true);
        if ($quien === null) {
            return;
        }
        if (!$this->_alcanza($quien['rol'], $minimo)) {
            $this->_sinAcceso('Esta pantalla es solo para el rol Curador Trazalog.');
            return;
        }

        $csrf = $this->session->userdata('consola_csrf');
        if (empty($csrf)) {
            $csrf = bin2hex(openssl_random_pseudo_bytes(16));
            $this->session->set_userdata('consola_csrf', $csrf);
        }

        $menu = array();
        foreach ($this->pantallas as $nombre => $p) {
            if ($this->_alcanza($quien['rol'], $p[1])) {
                $menu[$nombre] = $p[0];
            }
        }

        $data = array(
            'title'    => $titulo . ' · Consola de Trazalog',
            'titulo'   => $titulo,
            'actual'   => $vista,
            'menu'     => $menu,
            'rol'      => $quien['rol'],
            'nombre'   => trim($this->session->userdata('first_name') . ' ' . $this->session->userdata('last_name')),
            'csrf'     => $csrf,
        );
        $this->load->view('header', $data);
        $this->load->view('consola/cabecera', $data);
        $this->load->view('consola/' . $vista, $data);
        $this->load->view('consola/pie', $data);
    }

    // ----------------------------------------------------- pasamanos al motor
    /**
     * POST consola/motor/<accion>[/<id>]
     * Cuerpo JSON opcional; parámetros de la dirección solo los permitidos.
     */
    public function motor($accion = '', $id = null)
    {
        if (!isset($this->acciones[$accion])) {
            return $this->_json(404, array('detail' => 'Acción desconocida.'));
        }
        list($metodo, $ruta, $minimo, $permitidos) = $this->acciones[$accion];

        $quien = $this->_quien(false);
        if ($quien === null) {
            return $this->_json(401, array('detail' => 'Tu sesión terminó o no tenés acceso a la consola. Volvé a entrar.'));
        }
        if (!$this->_alcanza($quien['rol'], $minimo)) {
            return $this->_json(403, array('detail' => 'Esto es solo para el rol Curador Trazalog.'));
        }

        // Los pedidos salen solo de las pantallas de la consola.
        $csrf = (string) $this->session->userdata('consola_csrf');
        $enviado = (string) $this->input->get_request_header('X-Consola-Csrf', TRUE);
        if ($this->input->method(TRUE) !== 'POST' || $csrf === '' || !hash_equals($csrf, $enviado)) {
            return $this->_json(403, array('detail' => 'Pedido no válido. Recargá la página.'));
        }

        if (strpos($ruta, '{id}') !== false) {
            if ($id === null || !ctype_digit((string) $id)) {
                return $this->_json(400, array('detail' => 'Falta el número.'));
            }
            $ruta = str_replace('{id}', (string) (int) $id, $ruta);
        }

        if (strpos($ruta, '{clave}') !== false) {
            if ($id === null || !preg_match('/^[a-z][a-z0-9_]{1,40}$/', (string) $id)) {
                return $this->_json(400, array('detail' => 'Falta la pregunta.'));
            }
            $ruta = str_replace('{clave}', (string) $id, $ruta);
        }

        if (strpos($ruta, '{sesion}') !== false) {
            $sesion = (string) $this->input->get('sesion_id', TRUE);
            if (!preg_match('/^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$/', $sesion)) {
                return $this->_json(400, array('detail' => 'Sesión inválida.'));
            }
            $ruta = str_replace('{sesion}', strtolower($sesion), $ruta);
        }

        $query = array();
        foreach ($permitidos as $p) {
            $v = $this->input->get($p, TRUE);
            if ($v !== null && $v !== '') {
                if ($p === 'sesion_id' && !preg_match('/^[0-9a-fA-F-]{36}$/', $v)) {
                    return $this->_json(400, array('detail' => 'Sesión inválida.'));
                }
                $query[$p] = $v;
            }
        }

        $cuerpo = null;
        if ($metodo !== 'GET') {
            $crudo = file_get_contents('php://input');
            if ($crudo !== '' && $crudo !== false) {
                $cuerpo = json_decode($crudo, true);
                if (!is_array($cuerpo)) {
                    return $this->_json(400, array('detail' => 'Los datos no se entienden.'));
                }
            }
        }

        @set_time_limit(150);
        $this->load->library('JwtIssuer');
        $this->load->library('Motor_agentes');
        $jwt = $this->jwtissuer->issueConsola(
            array(
                'id'       => $this->session->userdata('id'),
                'email'    => $this->session->userdata('email'),
                'usernick' => $this->session->userdata('usernick'),
                'role'     => $this->session->userdata('role'),
            ),
            $quien['empr_id'],
            (string) $this->session->userdata('groupBpm'),
            $quien['rol'],
            (int) $this->config->item('consola_ttl', 'consola_trazalog')
        );

        $r = $this->motor_agentes->llamar($metodo, $ruta, $query, $cuerpo, $jwt);
        return $this->_json($r['status'] > 0 ? $r['status'] : 502, $r['cuerpo']);
    }

    // ------------------------------------------------------------- controles
    /**
     * Quién está en la consola: array('rol', 'empr_id') o null.
     * Con $pantalla, además resuelve qué mostrar (ir a entrar, sin acceso).
     */
    private function _quien($pantalla)
    {
        $email = $this->session->userdata('email');
        if (empty($email)) {
            if ($pantalla) {
                // Al entrar, el login vuelve acá (Main::_finalizarLogin).
                $this->session->set_userdata('volver_a', current_url());
                redirect(base_url() . 'main/login');
            }
            return null;
        }

        $trazalog = (int) $this->config->item('consola_empresa_trazalog', 'consola_trazalog');
        $empr_id  = (int) $this->session->userdata('empr_id');
        if ($empr_id !== $trazalog) {
            if ($pantalla) {
                // Prueba en navegador (2026-12-03): un usuario de un cliente leía
                // «volvé a entrar eligiendo la empresa de Trazalog», que no tiene.
                $this->_sinAcceso('La consola es solo para la gente de Trazalog, y entraste con otra empresa. '
                    . 'Si sos de Trazalog, salí y volvé a entrar eligiendo la empresa de Trazalog.');
            }
            return null;
        }

        $roles = $this->config->item('consola_roles', 'consola_trazalog');
        $rol = $this->Consola_model->rolDe($email, $trazalog, $roles);
        if ($rol === null) {
            if ($pantalla) {
                $this->_sinAcceso('Tu usuario no tiene el rol Experto Trazalog ni Curador Trazalog. '
                    . 'Pediselo a quien administra los usuarios de Trazalog.');
            }
            return null;
        }
        return array('rol' => $rol, 'empr_id' => $trazalog);
    }

    /** El curador puede todo lo del experto. */
    private function _alcanza($rol, $minimo)
    {
        if ($minimo === 'experto') {
            return $rol === 'experto' || $rol === 'curador';
        }
        return $rol === 'curador';
    }

    private function _sinAcceso($mensaje)
    {
        $this->output->set_status_header(403);
        $data = array('title' => 'Consola de Trazalog', 'mensaje' => $mensaje);
        $this->load->view('header', $data);
        $this->load->view('consola/sin_acceso', $data);
    }

    private function _json($status, $cuerpo)
    {
        $this->output
            ->set_status_header($status)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($cuerpo));
    }
}
