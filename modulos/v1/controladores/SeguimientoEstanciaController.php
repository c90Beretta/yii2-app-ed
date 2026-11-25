<?php

namespace v1\controladores;

use app\modelos\Estancia;
use app\modelos\Permiso;
use app\modelos\SeguimientoEstancia;
use eDesarrollos\data\Respuesta;
use eDesarrollos\rest\AuthController;
use yii\db\Expression;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;

/**
 * Notas de seguimiento de la estancia (observaciones y necesidades).
 * Se agregan y se eliminan; no se editan, para conservar el historial.
 */
class SeguimientoEstanciaController extends AuthController {

  public $modelClass = SeguimientoEstancia::class;

  public $accionesPermitidas = [
    'index',
    'post',
    'delete',
  ];

  public $permisosAccion = [
    'index' => Permiso::REGISTRO_VER,
    'post' => Permiso::REGISTRO_SEGUIMIENTO,
    'delete' => Permiso::REGISTRO_SEGUIMIENTO,
  ];

  public function buscador(&$query, $request) {
    $idEstancia = trim((string)$request->get('idEstancia', ''));
    $tipo = trim((string)$request->get('tipo', ''));

    if ($this->usuario->idAlbergue) {
      $query->andWhere(['idEstancia' => Estancia::find()
        ->select('id')
        ->andWhere(['idAlbergue' => $this->usuario->idAlbergue])]);
    }

    if ($idEstancia !== '') {
      $query->andWhere(['idEstancia' => $idEstancia]);
    }

    if ($tipo !== '') {
      $query->andWhere(['tipo' => $tipo]);
    }
  }

  public function actionPost() {
    $estancia = $this->buscarEstanciaEnAlcance(trim((string)$this->req->getBodyParam('idEstancia', '')));

    $seguimiento = new SeguimientoEstancia();
    $seguimiento->uuid();
    $seguimiento->creado = new Expression('now()');
    $seguimiento->load([
      'tipo' => $this->req->getBodyParam('tipo'),
      'descripcion' => $this->req->getBodyParam('descripcion'),
      'fecha' => $this->req->getBodyParam('fecha') ?: null,
    ], '');
    $seguimiento->idEstancia = $estancia->id;

    if (!$seguimiento->save()) {
      return (new Respuesta($seguimiento))
        ->esError()
        ->mensaje('Revisa la nota de seguimiento');
    }

    $seguimiento->refresh();
    return (new Respuesta($seguimiento))
      ->mensaje('Seguimiento agregado');
  }

  /**
   * Sólo quien capturó la nota puede eliminarla.
   */
  public function actionDelete() {
    $id = trim((string)$this->req->getBodyParam('id', ''));
    $seguimiento = $id === '' ? null : SeguimientoEstancia::findOne(['id' => $id, 'eliminado' => null]);
    if ($seguimiento === null) {
      throw new NotFoundHttpException('No se encontró la nota de seguimiento.');
    }

    $this->buscarEstanciaEnAlcance($seguimiento->idEstancia);
    if ($seguimiento->idUsuarioCreador !== $this->usuario->id) {
      throw new ForbiddenHttpException('Sólo quien capturó la nota puede eliminarla.');
    }

    $seguimiento->eliminar();
    return (new Respuesta())
      ->mensaje('Nota de seguimiento eliminada');
  }

  private function buscarEstanciaEnAlcance(string $id): Estancia {
    $condicion = ['id' => $id, 'eliminado' => null];
    if ($this->usuario->idAlbergue) {
      $condicion['idAlbergue'] = $this->usuario->idAlbergue;
    }

    $estancia = $id === '' ? null : Estancia::findOne($condicion);
    if ($estancia === null) {
      throw new NotFoundHttpException('No se encontró el registro.');
    }

    return $estancia;
  }
}
