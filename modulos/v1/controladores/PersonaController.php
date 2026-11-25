<?php

namespace v1\controladores;

use app\modelos\Estancia;
use app\modelos\Permiso;
use app\modelos\Persona;
use eDesarrollos\rest\AuthController;

/**
 * Consulta de personas registradas, para buscarlas al registrar un nuevo
 * ingreso. Los datos se capturan y actualizan desde EstanciaController.
 */
class PersonaController extends AuthController {

  public $modelClass = Persona::class;

  public $accionesPermitidas = [
    'index',
  ];

  public $permisosAccion = [
    'index' => Permiso::REGISTRO_VER,
  ];

  public function buscador(&$query, $request) {
    $id = trim((string)$request->get($this->modeloID, ''));
    $buscar = trim((string)$request->get('buscar', ''));
    $idAlbergueUsuario = $this->usuario->idAlbergue;

    // Quien tiene albergue asignado sólo ve a las personas que tienen algún
    // ingreso en ese albergue o que aún no tienen ninguno.
    if ($idAlbergueUsuario) {
      $conIngresoEnOtro = Estancia::find()
        ->select('idPersona')
        ->andWhere(['eliminado' => null])
        ->andWhere(['!=', 'idAlbergue', $idAlbergueUsuario]);
      $conIngresoEnSuAlbergue = Estancia::find()
        ->select('idPersona')
        ->andWhere(['eliminado' => null])
        ->andWhere(['idAlbergue' => $idAlbergueUsuario]);

      $query->andWhere([
        'OR',
        ['id' => $conIngresoEnSuAlbergue],
        ['NOT IN', 'id', $conIngresoEnOtro],
      ]);
    }

    if ($id !== '') {
      $query->andWhere([$this->modeloID => $id]);
    }

    if ($buscar !== '') {
      $query->andWhere([
        'OR',
        ['ilike', "concat_ws(' ', [[nombre]], [[primerApellido]], [[segundoApellido]])", $buscar],
        ['ilike', 'curp', $buscar],
        ['ilike', 'numeroDocumento', $buscar],
      ]);
    }
  }
}
