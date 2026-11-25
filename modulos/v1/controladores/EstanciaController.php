<?php

namespace v1\controladores;

use app\modelos\Estancia;
use app\modelos\EstadoRegistro;
use app\modelos\Permiso;
use app\modelos\Persona;
use eDesarrollos\data\Respuesta;
use eDesarrollos\rest\AuthController;
use yii\db\Expression;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;

/**
 * Registro de ingresos a los albergues. Guarda en una sola transacción los
 * datos de la persona y los de su ingreso.
 */
class EstanciaController extends AuthController {

  public $modelClass = Estancia::class;

  public $accionesPermitidas = [
    'index',
    'post',
    'delete',
  ];

  public $permisosAccion = [
    'index' => Permiso::REGISTRO_VER,
    'post' => Permiso::REGISTRO_CREAR,
    'put' => Permiso::REGISTRO_EDITAR,
    'delete' => Permiso::REGISTRO_ELIMINAR,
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

    return parent::beforeAction($action);
  }

  public function buscador(&$query, $request) {
    $id = trim((string)$request->get($this->modeloID, ''));
    $buscar = trim((string)$request->get('buscar', ''));
    $idAlbergue = trim((string)$request->get('idAlbergue', ''));
    $idEstadoRegistro = trim((string)$request->get('idEstadoRegistro', ''));
    $idPersona = trim((string)$request->get('idPersona', ''));
    $claveEstadoRegistro = trim((string)$request->get('claveEstadoRegistro', ''));
    $idAlbergueUsuario = $this->usuario->idAlbergue;

    if ($idAlbergueUsuario) {
      $query->andWhere(['idAlbergue' => $idAlbergueUsuario]);
    }

    if ($id !== '') {
      $query->andWhere([$this->modeloID => $id]);
    }

    if ($idAlbergue !== '') {
      $query->andWhere(['idAlbergue' => $idAlbergue]);
    }

    if ($idEstadoRegistro !== '') {
      $query->andWhere(['idEstadoRegistro' => $idEstadoRegistro]);
    }

    if ($idPersona !== '') {
      $query->andWhere(['idPersona' => $idPersona]);
    }

    if ($claveEstadoRegistro !== '') {
      $query->andWhere(['idEstadoRegistro' => EstadoRegistro::find()
        ->select('id')
        ->andWhere(['clave' => $claveEstadoRegistro, 'eliminado' => null])]);
    }

    if ($buscar !== '') {
      $personas = Persona::find()
        ->select('id')
        ->andWhere(['eliminado' => null])
        ->andWhere([
          'OR',
          ['ilike', "concat_ws(' ', [[nombre]], [[primerApellido]], [[segundoApellido]])", $buscar],
          ['ilike', 'curp', $buscar],
        ]);

      $query->andWhere([
        'OR',
        ['ilike', 'folio', $buscar],
        ['idPersona' => $personas],
      ]);
    }
  }

  public function actionPost() {
    $datos = $this->req->getBodyParams();
    $datosPersona = is_array($datos['persona'] ?? null) ? $datos['persona'] : [];
    unset($datos['persona'], $datos['id']);

    $estancia = $this->obtenerEstancia();
    $datos['idAlbergue'] = $this->albergueEnAlcance($datos['idAlbergue'] ?? $estancia->idAlbergue);
    $persona = $this->obtenerPersona($datosPersona);

    $transaccion = \Yii::$app->db->beginTransaction();
    try {
      unset($datosPersona['id']);
      $persona->load($datosPersona, '');
      if (!$persona->save()) {
        $transaccion->rollBack();
        foreach ($persona->getFirstErrors() as $atributo => $mensaje) {
          $estancia->addError("persona.{$atributo}", $mensaje);
        }

        return (new Respuesta($estancia))
          ->esError()
          ->mensaje('Revisa los datos de la persona');
      }

      $estancia->load($datos, '');
      $estancia->idPersona = $persona->id;
      $estancia->limpiarCamposDeOtroTipo();
      if (!$estancia->save()) {
        $transaccion->rollBack();
        return (new Respuesta($estancia))
          ->esError()
          ->mensaje('Revisa los datos del ingreso');
      }

      $transaccion->commit();
    } catch (\Throwable $e) {
      $transaccion->rollBack();
      throw $e;
    }

    $estancia->refresh();
    return (new Respuesta($estancia))
      ->mensaje("Registro {$estancia->folio} guardado");
  }

  public function actionDelete() {
    $estancia = $this->buscarEstanciaEnAlcance(trim((string)$this->req->getBodyParam('id', '')));

    if (!$estancia->eliminar()) {
      return (new Respuesta($estancia))
        ->esError()
        ->mensaje('No se pudo eliminar el registro');
    }

    return (new Respuesta())
      ->mensaje("Registro {$estancia->folio} eliminado");
  }

  private function obtenerEstancia(): Estancia {
    $id = trim((string)$this->req->getBodyParam('id', ''));
    if ($id !== '') {
      $estancia = $this->buscarEstanciaEnAlcance($id);
      $estancia->modificado = new Expression('now()');
      return $estancia;
    }

    $estancia = new Estancia();
    $estancia->uuid();
    $estancia->creado = new Expression('now()');
    $estancia->idUsuarioResponsable = $this->usuario->id;
    return $estancia;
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

  /**
   * Quien tiene albergue asignado sólo registra ingresos en ese albergue.
   */
  private function albergueEnAlcance($idAlbergue): ?string {
    $idAlbergueUsuario = $this->usuario->idAlbergue;
    if (!$idAlbergueUsuario) {
      return $idAlbergue === '' ? null : $idAlbergue;
    }

    if ($idAlbergue && $idAlbergue !== $idAlbergueUsuario) {
      throw new ForbiddenHttpException('Sólo puedes registrar ingresos en tu albergue asignado.');
    }

    return $idAlbergueUsuario;
  }

  /**
   * Persona existente (si llega su id) o nueva. Quien tiene albergue asignado
   * no puede modificar a una persona cuyos ingresos son todos de otro albergue.
   */
  private function obtenerPersona(array $datosPersona): Persona {
    $id = trim((string)($datosPersona['id'] ?? ''));
    if ($id === '') {
      $persona = new Persona();
      $persona->uuid();
      $persona->creado = new Expression('now()');
      return $persona;
    }

    $persona = Persona::findOne(['id' => $id, 'eliminado' => null]);
    if ($persona === null) {
      throw new NotFoundHttpException('No se encontró a la persona.');
    }

    $idAlbergueUsuario = $this->usuario->idAlbergue;
    if ($idAlbergueUsuario) {
      $ingresos = $persona->getEstancias();
      $tieneIngresos = (clone $ingresos)->exists();
      $tieneIngresoEnSuAlbergue = (clone $ingresos)->andWhere(['idAlbergue' => $idAlbergueUsuario])->exists();
      if ($tieneIngresos && !$tieneIngresoEnSuAlbergue) {
        throw new ForbiddenHttpException('La persona está registrada en otro albergue.');
      }
    }

    $persona->modificado = new Expression('now()');
    return $persona;
  }
}
