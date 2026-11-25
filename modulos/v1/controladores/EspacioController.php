<?php

namespace v1\controladores;

use app\modelos\Espacio;
use app\modelos\Permiso;
use eDesarrollos\data\Respuesta;
use eDesarrollos\rest\AuthController;
use yii\web\ForbiddenHttpException;

class EspacioController extends AuthController {

  public $modelClass = Espacio::class;

  public $accionesPermitidas = [
    'index',
    'post',
    'put',
    'delete',
  ];

  public $permisosAccion = [
    'index' => Permiso::ESPACIO_VER,
    'post' => Permiso::ESPACIO_CREAR,
    'put' => Permiso::ESPACIO_EDITAR,
    'delete' => Permiso::ESPACIO_ELIMINAR,
  ];

  /**
   * El formulario de detalle guarda altas y ediciones por POST; cuando el
   * cuerpo trae id se exige el permiso de edición en lugar del de alta.
   */
  public function beforeAction($action) {
    $id = trim((string)\Yii::$app->request->getBodyParam('id', ''));
    if ($action->id === 'post' && $id !== '') {
      $this->permisosAccion['post'] = $this->permisosAccion['put'];
    }

    if (!parent::beforeAction($action)) {
      return false;
    }

    $this->validarAlcance($action->id, $id);
    return true;
  }

  /**
   * Quien tiene albergue asignado sólo registra o modifica espacios de ese
   * albergue (tanto el espacio existente como el albergue que se envía).
   */
  private function validarAlcance(string $accion, string $id): void {
    $idAlbergueUsuario = $this->usuario->idAlbergue;
    if (!$idAlbergueUsuario || !in_array($accion, ['post', 'put'], true)) {
      return;
    }

    $idAlbergueEnviado = trim((string)\Yii::$app->request->getBodyParam('idAlbergue', ''));
    if ($idAlbergueEnviado !== '' && $idAlbergueEnviado !== $idAlbergueUsuario) {
      throw new ForbiddenHttpException('Sólo puedes registrar espacios en tu albergue asignado.');
    }

    if ($id !== '') {
      $existente = Espacio::findOne(['id' => $id, 'eliminado' => null]);
      if ($existente !== null && $existente->idAlbergue !== $idAlbergueUsuario) {
        throw new ForbiddenHttpException('Sólo puedes modificar espacios de tu albergue asignado.');
      }
    }
  }

  public function buscador(&$query, $request) {
    $id = trim((string)$request->get($this->modeloID, ''));
    $buscar = trim((string)$request->get('buscar', ''));
    $idAlbergue = trim((string)$request->get('idAlbergue', ''));
    $idEspacioPadre = trim((string)$request->get('idEspacioPadre', ''));
    $idTipoEspacio = trim((string)$request->get('idTipoEspacio', ''));
    $idEstadoOcupacion = trim((string)$request->get('idEstadoOcupacion', ''));
    $soloRaiz = filter_var($request->get('soloRaiz', false), FILTER_VALIDATE_BOOLEAN);

    if ($this->usuario->idAlbergue) {
      $query->andWhere(['idAlbergue' => $this->usuario->idAlbergue]);
    }

    if ($id !== '') {
      $query->andWhere([$this->modeloID => $id]);
    }

    if ($idAlbergue !== '') {
      $query->andWhere(['idAlbergue' => $idAlbergue]);
    }

    if ($idEspacioPadre !== '') {
      $query->andWhere(['idEspacioPadre' => $idEspacioPadre]);
    }

    if ($soloRaiz) {
      $query->andWhere(['idEspacioPadre' => null]);
    }

    if ($idTipoEspacio !== '') {
      $query->andWhere(['idTipoEspacio' => $idTipoEspacio]);
    }

    if ($idEstadoOcupacion !== '') {
      $query->andWhere(['idEstadoOcupacion' => $idEstadoOcupacion]);
    }

    if ($buscar !== '') {
      $query->andWhere([
        'OR',
        ['ilike', 'nombre', $buscar],
        ['ilike', 'observaciones', $buscar],
      ]);
    }
  }

  public function actionDelete() {
    $condicion = [
      'id' => trim((string)$this->req->getBodyParam('id', '')),
      'eliminado' => null,
    ];
    if ($this->usuario->idAlbergue) {
      $condicion['idAlbergue'] = $this->usuario->idAlbergue;
    }

    $espacio = Espacio::findOne($condicion);

    if ($espacio === null) {
      return (new Respuesta())
        ->esError()
        ->mensaje('Espacio no encontrado');
    }

    if (!$espacio->eliminar()) {
      return (new Respuesta($espacio))
        ->esError()
        ->mensaje('No se pudo eliminar el espacio');
    }

    return (new Respuesta())
      ->mensaje('Espacio eliminado');
  }
}
