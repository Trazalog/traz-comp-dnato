<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Consola de Trazalog: quién puede entrar y con qué rol.
 *
 * El rol sale de la membresía (seg.memberships_users.role) del usuario en la
 * empresa de Trazalog. Se resuelve siempre en la base, nunca de algo que
 * mande el navegador (regla de oro del CONTEXT-PACK, igual que empr_id).
 */
class Consola_model extends CI_Model
{
    /**
     * Rol del usuario en la consola: "curador", "experto" o null.
     *
     * Si tiene los dos roles, gana curador, que puede todo lo del experto.
     *
     * @param string $email
     * @param int    $empr_id_trazalog
     * @param array  $roles  nombre del rol en la membresía => rol del motor
     * @return string|null
     */
    public function rolDe($email, $empr_id_trazalog, $roles)
    {
        $emailNorm = strtolower(trim((string) $email));
        if ($emailNorm === '' || empty($roles)) {
            return null;
        }

        $nombres = array();
        foreach (array_keys($roles) as $nombre) {
            $nombres[] = strtoupper(trim($nombre));
        }
        $marcas = implode(',', array_fill(0, count($nombres), '?'));

        // Mismo cruce membresía ↔ empresa que User_model::getEmpresasDeUsuario().
        $sql = 'SELECT DISTINCT TRIM(mu.role) AS rol
                  FROM seg.memberships_users mu
                  INNER JOIN core.empresas e
                          ON (
                               (TRIM(e.nombre)      <> \'\' AND UPPER(TRIM(e.nombre))      = UPPER(TRIM(mu."group")))
                            OR (TRIM(e.descripcion) <> \'\' AND UPPER(TRIM(e.descripcion)) = UPPER(TRIM(mu."group")))
                             )
                 WHERE LOWER(TRIM(mu.email)) = ?
                   AND e.empr_id = ?
                   AND e.eliminado = false
                   AND UPPER(TRIM(mu.role)) IN (' . $marcas . ')';

        $params = array_merge(array($emailNorm, (int) $empr_id_trazalog), $nombres);
        $query = $this->db->query($sql, $params);
        if (!$query) {
            log_message('ERROR', '#TRAZA|CONSOLA_MODEL|rolDe() >> la consulta falló. email=' . $emailNorm);
            return null;
        }

        $tiene = array();
        foreach ($query->result() as $fila) {
            foreach ($roles as $nombre => $rol) {
                if (strtoupper(trim($nombre)) === strtoupper($fila->rol)) {
                    $tiene[$rol] = true;
                }
            }
        }
        if (isset($tiene['curador'])) {
            return 'curador';
        }
        if (isset($tiene['experto'])) {
            return 'experto';
        }
        return null;
    }
}
