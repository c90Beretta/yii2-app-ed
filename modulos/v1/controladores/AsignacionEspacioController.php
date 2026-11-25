<?php

namespace v1\controladores;

use app\modelos\AsignacionEspacio;
use app\modelos\Estancia;
use app\modelos\Permiso;
use eDesarrollos\data\Respuesta;
use eDesarrollos\rest\AuthController;
use yii\web\NotFoundHttpException;

/**
 * Asignación de espacios a los registros: asignar o cambiar (POST) y liberar
 * (DELETE). El historial se consulta con index.
 */
class AsignacionEspacioController extends AuthController {

  public $modelClass = AsignacionEspacio::class;

  public $accionesPermitidas = [
    'index',
    'post',
    'delete',
  ];

  public $permisosAccion = [
    'index' => Permiso::REGISTRO_VER,
    'post' => Permiso::REGISTRO_ASIGNAR_ESPACIO,
    'delete' => Permiso::REGISTRO_ASIGNAR_ESPACIO,
  ];

  public function buscador(&$query, $request) {
    $idEstancia = trim((string)$request->get('idEstancia', ''));
    $idEspacio = trim((string)$request->get('idEspacio', ''));
    $vigentes = filter_var($request->get('vigentes', false), FILTER_VALIDATE_BOOLEAN);

    if ($this->usuario->idAlbergue) {
      $query->andWhere(['idEstancia' => Estancia::find()
        ->select('id')
        ->andWhere(['idAlbergue' => $this->usuario->idAlbergue])]);
    }

    if ($idEstancia !== '') {
      $query->andWhere(['idEstancia' => $idEstancia]);
    }

    if ($idEspacio !== '') {
      $query->andWhere(['idEspacio' => $idEspacio]);
    }

    if ($vigentes) {
      $query->andWhere(['fechaFin' => null]);
    }
  }

  public function actionPost() {
    $estancia = $this->buscarEstanciaEnAlcance(trim((string)$this->req->getBodyParam('idEstancia', '')));
    $idEspacio = trim((string)$this->req->getBodyParam('idEspacio', ''));
    $motivo = trim((string)$this->req->getBodyParam('motivo', ''));

    if ($idEspacio === '') {
      $asignacion = new AsignacionEspacio();
      $asignacion->addError('idEspacio', 'Selecciona el espacio.');
      return (new Respuesta($asignacion))
        ->esError()
        ->mensaje('Selecciona el espacio');
    }

    $asignacion = AsignacionEspacio::asignar($estancia, $idEspacio, $motivo === '' ? null : $motivo);
    if ($asignacion->hasErrors()) {
      return (new Respuesta($asignacion))
        ->esError()
        ->mensaje(current($asignacion->getFirstErrors()));
    }

    $asignacion->refresh();
    $espacio = $asignacion->espacio;
    return (new Respuesta($asignacion))
      ->mensaje("Espacio asignado: {$espacio->ruta}");
  }

  /**
   * Libera el espacio del registro sin asignarle otro.
   */
  public function actionDelete() {
    $estancia = $this->buscarEstanciaEnAlcance(trim((string)$this->req->getBodyParam('idEstancia', '')));
    if ($estancia->asignacionActual === null) {
      return (new Respuesta())
        ->esError()
        ->mensaje('El registro no tiene espacio asignado');
    }

    $transaccion = \Yii::$app->db->beginTransaction();
    try {
      $estancia->liberarEspacio();
      $transaccion->commit();
    } catch (\Throwable $e) {
      $transaccion->rollBack();
      throw $e;
    }

    return (new Respuesta())
      ->mensaje("Espacio liberado del registro {$estancia->folio}");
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
