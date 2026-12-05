<?php
/**
 * Autenticación y autorización mediante un token JWT (HS256) firmado con la SECRET_KEY de config.php.
 * El token lo genera el login y la aplicación lo envía en el encabezado X-Token en cada petición.
 * Se implementa sin librerías externas: el token es header.payload.firma, en base64url.
 */
class Autenticacion
{
    const DURACION_HORAS = 8;

    private static function clave()
    {
        return Config::get('SECRET_KEY', 'shalom-academy-clave-por-defecto');
    }

    private static function codificar($texto)
    {
        return rtrim(strtr(base64_encode($texto), '+/', '-_'), '=');
    }

    private static function decodificar($texto)
    {
        return base64_decode(strtr($texto, '-_', '+/'));
    }

    //Crea un token con los datos del usuario y una fecha de expiración
    public static function generarToken($datos)
    {
        $cabecera = self::codificar(json_encode(array('alg' => 'HS256', 'typ' => 'JWT')));
        $datos['iat'] = time();
        $datos['exp'] = time() + self::DURACION_HORAS * 3600;
        $contenido = self::codificar(json_encode($datos, JSON_UNESCAPED_UNICODE));
        $firma = self::codificar(hash_hmac('sha256', $cabecera . '.' . $contenido, self::clave(), true));
        return $cabecera . '.' . $contenido . '.' . $firma;
    }

    //Usuario del token enviado en la petición, o null si no hay token, es inválido o expiró
    public static function usuario()
    {
        $token = isset($_SERVER['HTTP_X_TOKEN']) ? $_SERVER['HTTP_X_TOKEN'] : '';
        $partes = explode('.', $token);
        if (count($partes) !== 3) {
            return null;
        }
        $firmaEsperada = self::codificar(hash_hmac('sha256', $partes[0] . '.' . $partes[1], self::clave(), true));
        if (!hash_equals($firmaEsperada, $partes[2])) {
            return null;
        }
        $datos = json_decode(self::decodificar($partes[1]));
        if (!$datos || !isset($datos->exp) || $datos->exp < time()) {
            return null;
        }
        return $datos;
    }

    //Responde con un error y termina la petición
    private static function rechazar($codigo, $mensaje)
    {
        http_response_code($codigo);
        header('Content-Type: application/json');
        echo json_encode(array('status' => $codigo, 'result' => MensajesModel::traducir($mensaje)), JSON_UNESCAPED_UNICODE);
        exit;
    }

    //Responde 403 y termina la petición (el usuario no puede ver o modificar ese recurso)
    public static function denegar()
    {
        self::rechazar(403, 'No tiene permisos para realizar esta acción');
    }

    /**
     * Exige un usuario autenticado y, si se indican roles, que su rol esté entre ellos.
     * 401: no hay sesión válida. 403: el rol no tiene permiso.
     * @return objeto con id, nombre, rol e id_sucursal del usuario
     */
    public static function requerir($roles = null)
    {
        $usuario = self::usuario();
        if ($usuario === null) {
            self::rechazar(401, 'Debe iniciar sesión para continuar');
        }
        if ($roles !== null && !in_array($usuario->rol, $roles)) {
            self::rechazar(403, 'No tiene permisos para realizar esta acción');
        }
        return $usuario;
    }
}
