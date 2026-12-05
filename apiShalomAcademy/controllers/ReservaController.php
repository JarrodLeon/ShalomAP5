<?php
//localhost:81/ShalomAcademy_P5/apiShalomAcademy/reserva
class reserva
{
    //GET Historial de reservas: el cliente ve las suyas, el encargado las de su sucursal y el administrador todas
    public function index()
    {
        $usuario = Autenticacion::requerir(array('Cliente', 'Encargado', 'Administrador'));
        try {
            $response = new Response(); //Instanciar la clase de respuesta
            $reservaM = new ReservaModel(); //Instancia del modelo
            $result = $reservaM->all($usuario); //Acción del modelo a ejecutar
            $response->toJSON($result); //Dar respuesta
        } catch (InvalidArgumentException $e) {
            $this->validacion($e);
        } catch (Exception $e) {
            handleException($e);
        }
    }

    //GET Obtener una reserva por su id (solo si el usuario puede verla)
    public function get($id)
    {
        $usuario = Autenticacion::requerir(array('Cliente', 'Encargado', 'Administrador'));
        try {
            $response = new Response();
            $reservaM = new ReservaModel();
            $result = $reservaM->get($id, $usuario);
            $response->toJSON($result);
        } catch (InvalidArgumentException $e) {
            $this->validacion($e);
        } catch (Exception $e) {
            handleException($e);
        }
    }

    //GET localhost:81/.../reserva/contexto - encargado, sucursal y estado inicial (solo lectura)
    public function contexto()
    {
        //El encargado sale del token de la sesión: no lo envía ni lo elige el usuario
        $usuario = Autenticacion::requerir(array('Encargado'));
        try {
            $response = new Response();
            $reservaM = new ReservaModel();
            $result = $reservaM->contexto($usuario->id);
            $response->toJSON($result);
        } catch (InvalidArgumentException $e) {
            $this->validacion($e);
        } catch (Exception $e) {
            handleException($e);
        }
    }

    //POST Registrar una reserva (crea también su factura proforma)
    public function create()
    {
        $usuario = Autenticacion::requerir(array('Encargado'));
        try {
            $request = new Request();
            $response = new Response();
            $inputJSON = $request->getJSON();
            $reservaM = new ReservaModel();
            $result = $reservaM->create($inputJSON, $usuario->id);
            $response->toJSON($result);
        } catch (InvalidArgumentException $e) {
            $this->validacion($e);
        } catch (Exception $e) {
            handleException($e);
        }
    }

    //Respuesta cuando los datos no cumplen las validaciones (código 400 con el mensaje para el usuario)
    private function validacion($e)
    {
        http_response_code(400);
        echo json_encode(array('status' => 400, 'result' => MensajesModel::traducir($e->getMessage())), JSON_UNESCAPED_UNICODE);
    }
}
