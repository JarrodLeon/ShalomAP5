<?php
//localhost:81/ShalomAcademy_P5/apiShalomAcademy/factura
class factura
{
    //GET Historial de facturas: el cliente ve las suyas, el encargado las de su sucursal y el administrador todas
    public function index()
    {
        $usuario = Autenticacion::requerir(array('Cliente', 'Encargado', 'Administrador'));
        try {
            $response = new Response(); //Instanciar la clase de respuesta
            $facturaM = new FacturaModel(); //Instancia del modelo
            $result = $facturaM->all($usuario); //Acción del modelo a ejecutar
            $response->toJSON($result); //Dar respuesta
        } catch (InvalidArgumentException $e) {
            $this->validacion($e);
        } catch (Exception $e) {
            handleException($e);
        }
    }

    //GET Obtener una factura por su id (solo si el usuario puede verla)
    public function get($id)
    {
        $usuario = Autenticacion::requerir(array('Cliente', 'Encargado', 'Administrador'));
        try {
            $response = new Response();
            $facturaM = new FacturaModel();
            $result = $facturaM->get($id, $usuario);
            $response->toJSON($result);
        } catch (InvalidArgumentException $e) {
            $this->validacion($e);
        } catch (Exception $e) {
            handleException($e);
        }
    }

    //GET localhost:81/.../factura/contexto - nombre del encargado y de su sucursal (solo lectura)
    public function contexto()
    {
        //El encargado sale del token de la sesión: no lo envía ni lo elige el usuario
        $usuario = Autenticacion::requerir(array('Encargado'));
        try {
            $response = new Response();
            $facturaM = new FacturaModel();
            $result = $facturaM->contexto($usuario->id);
            $response->toJSON($result);
        } catch (InvalidArgumentException $e) {
            $this->validacion($e);
        } catch (Exception $e) {
            handleException($e);
        }
    }

    //POST Registrar una factura
    public function create()
    {
        $usuario = Autenticacion::requerir(array('Encargado'));
        try {
            $request = new Request();
            $response = new Response();
            $inputJSON = $request->getJSON();
            $facturaM = new FacturaModel();
            $result = $facturaM->create($inputJSON, $usuario->id);
            $response->toJSON($result);
        } catch (InvalidArgumentException $e) {
            $this->validacion($e);
        } catch (Exception $e) {
            handleException($e);
        }
    }

    //PUT Registrar (facturar) una factura proforma
    public function update()
    {
        $usuario = Autenticacion::requerir(array('Encargado'));
        try {
            $request = new Request();
            $response = new Response();
            $inputJSON = $request->getJSON();
            $facturaM = new FacturaModel();
            $result = $facturaM->facturar($inputJSON, $usuario->id);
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
