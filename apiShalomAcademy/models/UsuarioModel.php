<?php
class UsuarioModel
{
    public $enlace;

    public function __construct()
    {
        $this->enlace = new MySqlConnect(); //Conectarse a la BD
    }

    /**
     * Usuarios de tipo encargado (rol 2) que se pueden asignar a una sucursal:
     * los que no tienen sucursal y, al modificar, los que ya pertenecen a esa sucursal.
     */
    public function encargadosDisponibles($idSucursal = 0)
    {
        try {
            $idSucursal = (int) $idSucursal; //Evita inyección SQL
            $vSQL = "SELECT id_usuario, nombre, correo
                     FROM usuario
                     WHERE id_rol = 2
                     AND (id_sucursal IS NULL OR id_sucursal = $idSucursal)
                     ORDER BY nombre;";
            return $this->enlace->ExecuteSQL($vSQL);
        } catch (Exception $e) {
            handleException($e);
        }
    }

    //Clientes (rol 1) para seleccionar en reservas y facturas: nombre completo y email
    public function clientes()
    {
        try {
            $vSQL = "SELECT id_usuario, nombre, correo
                     FROM usuario
                     WHERE id_rol = 1
                     ORDER BY nombre;";
            return $this->enlace->ExecuteSQL($vSQL);
        } catch (Exception $e) {
            handleException($e);
        }
    }

    //Lista de usuarios registrados (solo la consulta el administrador)
    public function all()
    {
        try {
            $vSQL = "SELECT u.id_usuario, u.identificacion, u.nombre, u.correo, u.telefono,
                            r.nombre_rol AS rol, s.nombre AS sucursal, u.fecha_registro
                     FROM usuario u
                     INNER JOIN rol r ON r.id_rol = u.id_rol
                     LEFT JOIN sucursal s ON s.id_sucursal = u.id_sucursal
                     ORDER BY u.id_usuario;";
            return $this->enlace->ExecuteSQL($vSQL);
        } catch (Exception $e) {
            handleException($e);
        }
    }

    //Un usuario sin la contraseña
    private function obtener($idUsuario)
    {
        $idUsuario = (int) $idUsuario;
        $r = $this->enlace->ExecuteSQL("SELECT u.id_usuario, u.identificacion, u.nombre, u.correo, u.telefono,
                                               r.nombre_rol AS rol, u.id_sucursal
                                        FROM usuario u, rol r
                                        WHERE r.id_rol = u.id_rol AND u.id_usuario = $idUsuario;");
        return empty($r) ? null : $r[0];
    }

    //Valida los datos comunes del registro de un usuario (cliente o encargado)
    private function validarDatos($o)
    {
        if (!isset($o->nombre) || strlen(trim($o->nombre)) < 2) {
            throw new InvalidArgumentException('El nombre es requerido');
        }
        if (!isset($o->telefono) || trim($o->telefono) === '') {
            throw new InvalidArgumentException('El teléfono es requerido');
        }
        if (!preg_match('/^[0-9]{4}-?[0-9]{4}$/', trim($o->telefono))) {
            throw new InvalidArgumentException('El teléfono debe tener 8 dígitos');
        }
        if (!isset($o->correo) || trim($o->correo) === '') {
            throw new InvalidArgumentException('El correo electrónico es requerido');
        }
        if (!filter_var(trim($o->correo), FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('El correo electrónico no tiene un formato válido');
        }
        $correo = addslashes(trim($o->correo));
        $existe = $this->enlace->ExecuteSQL("SELECT COUNT(*) AS total FROM usuario WHERE correo = '$correo';");
        if (!empty($existe) && (int) $existe[0]->total > 0) {
            throw new InvalidArgumentException('Ya existe un usuario con ese correo');
        }
        if (!isset($o->direccion_exacta) || trim($o->direccion_exacta) === '') {
            throw new InvalidArgumentException('La dirección exacta es requerida');
        }
        if (!isset($o->fecha_nacimiento) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $o->fecha_nacimiento)) {
            throw new InvalidArgumentException('La fecha de nacimiento es requerida');
        }
        $partes = explode('-', $o->fecha_nacimiento);
        $hoy = (new DateTime('now', new DateTimeZone('America/Costa_Rica')))->format('Y-m-d');
        if (!checkdate((int) $partes[1], (int) $partes[2], (int) $partes[0]) || $o->fecha_nacimiento > $hoy || (int) $partes[0] < 1900) {
            throw new InvalidArgumentException('La fecha de nacimiento no es válida');
        }
        if (!isset($o->contrasena) || strlen($o->contrasena) < 8) {
            throw new InvalidArgumentException('La contraseña debe tener al menos 8 caracteres');
        }
        //Identificación: opcional, pero si se indica no puede repetirse
        if (isset($o->identificacion) && trim($o->identificacion) !== '') {
            $identificacion = addslashes(trim($o->identificacion));
            $repetida = $this->enlace->ExecuteSQL("SELECT COUNT(*) AS total FROM usuario WHERE identificacion = '$identificacion';");
            if (!empty($repetida) && (int) $repetida[0]->total > 0) {
                throw new InvalidArgumentException('Ya existe un usuario con esa identificación');
            }
        }
    }

    //Inserta el usuario con el rol indicado (la contraseña se guarda con hash)
    private function insertar($o, $idRol, $idSucursal)
    {
        $nombre = addslashes(trim($o->nombre));
        $telefono = addslashes(trim($o->telefono));
        $correo = addslashes(trim($o->correo));
        $direccion = addslashes(trim($o->direccion_exacta));
        $nacimiento = $o->fecha_nacimiento;
        $hash = password_hash($o->contrasena, PASSWORD_BCRYPT);
        $identificacion = (isset($o->identificacion) && trim($o->identificacion) !== '')
            ? "'" . addslashes(trim($o->identificacion)) . "'" : 'NULL';
        $sucursal = $idSucursal === null ? 'NULL' : (int) $idSucursal;
        $sql = "INSERT INTO usuario (identificacion, nombre, telefono, correo, direccion_exacta,
                                     fecha_nacimiento, contrasena, id_rol, id_sucursal)
                VALUES ($identificacion, '$nombre', '$telefono', '$correo', '$direccion',
                        '$nacimiento', '$hash', $idRol, $sucursal);";
        return $this->enlace->executeSQL_DML_last($sql);
    }

    /**
     * Registro autónomo: el sistema asigna automáticamente el rol Cliente (1)
     */
    public function registrar($objeto)
    {
        $this->validarDatos($objeto);
        try {
            $id = $this->insertar($objeto, 1, null);
            return $this->obtener($id);
        } catch (Exception $e) {
            handleException($e);
        }
    }

    /**
     * Crear un usuario con rol Encargado (2); lo hace solo el administrador
     */
    public function crearEncargado($objeto)
    {
        $this->validarDatos($objeto);
        $idSucursal = null;
        if (isset($objeto->id_sucursal) && $objeto->id_sucursal !== '' && $objeto->id_sucursal !== null) {
            $idSucursal = (int) $objeto->id_sucursal;
            $existe = $this->enlace->ExecuteSQL("SELECT COUNT(*) AS total FROM sucursal WHERE id_sucursal = $idSucursal;");
            if (empty($existe) || (int) $existe[0]->total === 0) {
                throw new InvalidArgumentException('La sucursal seleccionada no existe');
            }
        }
        try {
            $id = $this->insertar($objeto, 2, $idSucursal);
            return $this->obtener($id);
        } catch (Exception $e) {
            handleException($e);
        }
    }

    /**
     * Iniciar sesión: valida las credenciales y devuelve el token con los datos del usuario
     */
    public function login($objeto)
    {
        if (!isset($objeto->correo) || trim($objeto->correo) === '') {
            throw new InvalidArgumentException('El correo electrónico es requerido');
        }
        if (!isset($objeto->contrasena) || $objeto->contrasena === '') {
            throw new InvalidArgumentException('La contraseña es requerida');
        }
        try {
            $correo = addslashes(trim($objeto->correo));
            $r = $this->enlace->ExecuteSQL("SELECT u.id_usuario, u.nombre, u.correo, u.contrasena, u.id_sucursal,
                                                   r.nombre_rol AS rol
                                            FROM usuario u, rol r
                                            WHERE r.id_rol = u.id_rol AND u.correo = '$correo';");
        } catch (Exception $e) {
            handleException($e);
        }
        if (empty($r) || !password_verify($objeto->contrasena, $r[0]->contrasena)) {
            throw new InvalidArgumentException('Correo o contraseña incorrectos', 401);
        }
        $u = $r[0];
        $datos = array(
            'id' => (int) $u->id_usuario,
            'nombre' => $u->nombre,
            'rol' => $u->rol,
            'id_sucursal' => $u->id_sucursal === null ? null : (int) $u->id_sucursal,
        );
        $resultado = new stdClass();
        $resultado->token = Autenticacion::generarToken($datos);
        $resultado->usuario = (object) $datos;
        return $resultado;
    }
}
