<?php
//localhost:81/ShalomAcademy_P5/apiShalomAcademy/horario
class horario
{
    //GET localhost:81/.../horario/porSucursal/1 - horarios y bloqueos de la sucursal 1
    public function porSucursal($idSucursal)
    {
        $usuario = Autenticacion::requerir(array('Administrador', 'Encargado'));
        //El encargado solo consulta la sucursal a la que pertenece
        if ($usuario->rol === 'Encargado' && (int) $idSucursal !== (int) $usuario->id_sucursal) {
            Autenticacion::denegar();
        }
        try {
            $response = new Response();
            $horarioM = new HorarioModel();
            $result = $horarioM->porSucursal($idSucursal);
            $response->toJSON($result);
        } catch (Exception $e) {
            handleException($e);
        }
    }

    //GET localhost:81/.../horario/get/1 - detalle de un horario o bloqueo
    public function get($id)
    {
        $usuario = Autenticacion::requerir(array('Administrador', 'Encargado'));
        try {
            $response = new Response();
            $horarioM = new HorarioModel();
            $result = $horarioM->get($id);
            if ($usuario->rol === 'Encargado' && !empty($result) && (int) $result->id_sucursal !== (int) $usuario->id_sucursal) {
                Autenticacion::denegar();
            }
            $response->toJSON($result);
        } catch (Exception $e) {
            handleException($e);
        }
    }

    //POST Crear un horario o un bloqueo
    public function create()
    {
        $usuario = Autenticacion::requerir(array('Administrador', 'Encargado'));
        try {
            $request = new Request();
            $response = new Response();
            $inputJSON = $request->getJSON();
            //El encargado solo registra horarios y bloqueos de su sucursal
            if ($usuario->rol === 'Encargado' && (!isset($inputJSON->id_sucursal) || (int) $inputJSON->id_sucursal !== (int) $usuario->id_sucursal)) {
                Autenticacion::denegar();
            }
            $horarioM = new HorarioModel();
            $result = $horarioM->create($inputJSON);
            $response->toJSON($result);
        } catch (InvalidArgumentException $e) {
            //Mensajes de validación: sobreposiciones, fecha anterior a la actual, etc.
            http_response_code(400);
            echo json_encode(array('status' => 400, 'result' => MensajesModel::traducir($e->getMessage())), JSON_UNESCAPED_UNICODE);
        } catch (Exception $e) {
            handleException($e);
        }
    }
}
