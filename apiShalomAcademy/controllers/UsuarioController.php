<?php
//localhost:81/ShalomAcademy_P5/apiShalomAcademy/usuario
class usuario
{
    //GET Lista de usuarios registrados: solo el administrador
    public function index()
    {
        Autenticacion::requerir(array('Administrador'));
        try {
            $response = new Response();
            $usuarioM = new UsuarioModel();
            $result = $usuarioM->all();
            $response->toJSON($result);
        } catch (Exception $e) {
            handleException($e);
        }
    }

    //POST localhost:81/.../usuario/login - iniciar sesión (público)
    public function login()
    {
        try {
            $request = new Request();
            $response = new Response();
            $inputJSON = $request->getJSON();
            $usuarioM = new UsuarioModel();
            $result = $usuarioM->login($inputJSON);
            $response->toJSON($result);
        } catch (InvalidArgumentException $e) {
            $this->validacion($e);
        } catch (Exception $e) {
            handleException($e);
        }
    }

    //POST localhost:81/.../usuario - registro de un cliente (público, rol Cliente automático)
    public function create()
    {
        try {
            $request = new Request();
            $response = new Response();
            $inputJSON = $request->getJSON();
            $usuarioM = new UsuarioModel();
            $result = $usuarioM->registrar($inputJSON);
            $response->toJSON($result);
        } catch (InvalidArgumentException $e) {
            $this->validacion($e);
        } catch (Exception $e) {
            handleException($e);
        }
    }

    //POST localhost:81/.../usuario/crearEncargado - solo el administrador
    public function crearEncargado()
    {
        Autenticacion::requerir(array('Administrador'));
        try {
            $request = new Request();
            $response = new Response();
            $inputJSON = $request->getJSON();
            $usuarioM = new UsuarioModel();
            $result = $usuarioM->crearEncargado($inputJSON);
            $response->toJSON($result);
        } catch (InvalidArgumentException $e) {
            $this->validacion($e);
        } catch (Exception $e) {
            handleException($e);
        }
    }

    //GET localhost:81/.../usuario/encargadosDisponibles/1 - para asignar encargados a una sucursal
    public function encargadosDisponibles($idSucursal = 0)
    {
        Autenticacion::requerir(array('Administrador'));
        try {
            $response = new Response();
            $usuarioM = new UsuarioModel();
            $result = $usuarioM->encargadosDisponibles($idSucursal);
            $response->toJSON($result);
        } catch (Exception $e) {
            handleException($e);
        }
    }

    //GET localhost:81/.../usuario/clientes - clientes para las reservas y facturas
    public function clientes()
    {
        Autenticacion::requerir(array('Encargado', 'Administrador'));
        try {
            $response = new Response();
            $usuarioM = new UsuarioModel();
            $result = $usuarioM->clientes();
            $response->toJSON($result);
        } catch (Exception $e) {
            handleException($e);
        }
    }

    //Respuesta cuando los datos no cumplen las validaciones (400) o las credenciales son incorrectas (401)
    private function validacion($e)
    {
        $codigo = $e->getCode() ? $e->getCode() : 400;
        http_response_code($codigo);
        echo json_encode(array('status' => $codigo, 'result' => MensajesModel::traducir($e->getMessage())), JSON_UNESCAPED_UNICODE);
    }
}
