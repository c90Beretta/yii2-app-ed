<?php

namespace v1\controladores;

use app\modelos\Albergue;
use app\modelos\Permiso;
use eDesarrollos\data\Respuesta;
use eDesarrollos\rest\AuthController;
use yii\web\ForbiddenHttpException;

class AlbergueController extends AuthController {

  public $modelClass = Albergue::class;

  public $accionesPermitidas = [
    'index',
    'post',
    'put',
    'delete',
  ];

  public $permisosAccion = [
    'index' => Permiso::ALBERGUE_VER,
    'post' => Permiso::ALBERGUE_CREAR,
    'put' => Permiso::ALBERGUE_EDITAR,
    'delete' => Permiso::ALBERGUE_ELIMINAR,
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
   * Quien tiene albergue asignado sólo puede modificar o eliminar ese
   * albergue, y no puede dar de alta otros.
   */
  private function validarAlcance(string $accion, string $id): void {
    $idAlbergueUsuario = $this->usuario->idAlbergue;
    if (!$idAlbergueUsuario || !in_array($accion, ['post', 'put', 'delete'], true)) {
      return;
    }

    if ($accion === 'post' && $id === '') {
      throw new ForbiddenHttpException('Sólo puedes consultar y editar tu albergue asignado.');
    }

    if ($id !== $idAlbergueUsuario) {
      throw new ForbiddenHttpException('Sólo puedes modificar tu albergue asignado.');
    }
  }

  public function buscador(&$query, $request) {
    $id = trim((string)$request->get($this->modeloID, ''));
    if ($this->usuario->idAlbergue) {
      $query->andWhere([$this->modeloID => $this->usuario->idAlbergue]);
    }

    $buscar = trim((string)$request->get('buscar', ''));
    $idTipoAlbergue = trim((string)$request->get('idTipoAlbergue', ''));
    $activo = trim((string)$request->get('activo', ''));

    if ($id !== '') {
      $query->andWhere([$this->modeloID => $id]);
    }

    if ($idTipoAlbergue !== '') {
      $query->andWhere(['idTipoAlbergue' => $idTipoAlbergue]);
    }

    if ($activo !== '') {
      $query->andWhere(['activo' => filter_var($activo, FILTER_VALIDATE_BOOLEAN)]);
    }

    if ($buscar !== '') {
      $query->andWhere([
        'OR',
        ['ilike', 'nombre', $buscar],
        ['ilike', 'ubicacion', $buscar],
        ['ilike', 'responsable', $buscar],
      ]);
    }
  }

  public function actionDelete() {
    $albergue = Albergue::findOne([
      'id' => trim((string)$this->req->getBodyParam('id', '')),
      'eliminado' => null,
    ]);

    if ($albergue === null) {
      return (new Respuesta())
        ->esError()
        ->mensaje('Albergue no encontrado');
    }

    if (!$albergue->eliminar()) {
      return (new Respuesta($albergue))
        ->esError()
        ->mensaje('No se pudo eliminar el albergue');
    }

    return (new Respuesta())
      ->mensaje('Albergue eliminado');
  }
}
