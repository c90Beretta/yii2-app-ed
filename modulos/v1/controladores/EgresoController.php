<?php

namespace v1\controladores;

use app\modelos\Estancia;
use app\modelos\EstadoRegistro;
use app\modelos\Permiso;
use eDesarrollos\data\Respuesta;
use eDesarrollos\rest\AuthController;
use yii\db\Expression;
use yii\web\NotFoundHttpException;

/**
 * Egreso del albergue: POST registra la salida (y opcionalmente la del resto
 * del grupo familiar); DELETE la cancela y reactiva el registro.
 */
class EgresoController extends AuthController {

  public $modelClass = Estancia::class;

  public $accionesPermitidas = [
    'post',
    'delete',
  ];

  public $permisosAccion = [
    'post' => Permiso::REGISTRO_EGRESO,
    'delete' => Permiso::REGISTRO_EGRESO,
  ];

  /**
   * Minutos de tolerancia para una fecha de egreso adelantada.
   */
  private const TOLERANCIA_FECHA_FUTURA = 10;

  public function actionPost() {
    $estancia = $this->buscarEstanciaEnAlcance(trim((string)$this->req->getBodyParam('idEstancia', '')));
    $datos = [
      'fechaEgreso' => trim((string)$this->req->getBodyParam('fechaEgreso', '')),
      'idMotivoEgreso' => trim((string)$this->req->getBodyParam('idMotivoEgreso', '')),
      'destino' => trim((string)$this->req->getBodyParam('destino', '')),
      'idInstitucionReceptora' => trim((string)$this->req->getBodyParam('idInstitucionReceptora', '')),
      'observacionesEgreso' => trim((string)$this->req->getBodyParam('observacionesEgreso', '')),
    ];
    $incluirGrupo = filter_var($this->req->getBodyParam('incluirGrupo', false), FILTER_VALIDATE_BOOLEAN);

    $egresado = EstadoRegistro::porClave(EstadoRegistro::EGRESADO);
    if ($egresado === null) {
      return (new Respuesta())->esError()->mensaje('Falta el estado "Egresado" en el catálogo de estados del registro');
    }

    if ($estancia->claveEstado() === EstadoRegistro::EGRESADO) {
      return (new Respuesta())->esError()->mensaje("El registro {$estancia->folio} ya tiene egreso");
    }

    $registros = [$estancia];
    if ($incluirGrupo) {
      foreach ($this->otrosIntegrantesVigentes($estancia) as $integrante) {
        $registros[] = $integrante;
      }
    }

    $transaccion = \Yii::$app->db->beginTransaction();
    try {
      foreach ($registros as $registro) {
        if (!$this->egresar($registro, $datos, $egresado->id)) {
          $transaccion->rollBack();
          return (new Respuesta($registro))
            ->esError()
            ->mensaje($registro->id === $estancia->id
              ? 'Revisa los datos del egreso'
              : "No se pudo egresar el registro {$registro->folio}: " . current($registro->getFirstErrors()));
        }
      }

      $transaccion->commit();
    } catch (\Throwable $e) {
      $transaccion->rollBack();
      throw $e;
    }

    $estancia->refresh();
    $total = count($registros);
    return (new Respuesta($estancia))
      ->mensaje($total > 1
        ? "Egreso registrado para {$total} integrantes del grupo"
        : "Egreso del registro {$estancia->folio} registrado");
  }

  /**
   * Cancela el egreso (por ejemplo, capturado por error) y reactiva el
   * registro. El espacio que tenía no se recupera: hay que asignarlo de nuevo.
   */
  public function actionDelete() {
    $estancia = $this->buscarEstanciaEnAlcance(trim((string)$this->req->getBodyParam('idEstancia', '')));
    if ($estancia->claveEstado() !== EstadoRegistro::EGRESADO) {
      return (new Respuesta())->esError()->mensaje("El registro {$estancia->folio} no tiene egreso");
    }

    $activo = EstadoRegistro::porClave(EstadoRegistro::ACTIVO);
    foreach (Estancia::CAMPOS_EGRESO as $campo) {
      $estancia->$campo = null;
    }
    $estancia->idEstadoRegistro = $activo === null ? null : $activo->id;
    $estancia->modificado = new Expression('now()');

    if (!$estancia->save()) {
      return (new Respuesta($estancia))
        ->esError()
        ->mensaje(current($estancia->getFirstErrors()) ?: 'No se pudo cancelar el egreso');
    }

    return (new Respuesta($estancia))
      ->mensaje("Egreso del registro {$estancia->folio} cancelado");
  }

  private function egresar(Estancia $registro, array $datos, string $idEgresado): bool {
    $registro->fechaEgreso = $datos['fechaEgreso'] === '' ? null : $datos['fechaEgreso'];
    $registro->idMotivoEgreso = $datos['idMotivoEgreso'] === '' ? null : $datos['idMotivoEgreso'];
    $registro->destino = $datos['destino'] === '' ? null : $datos['destino'];
    $registro->idInstitucionReceptora = $datos['idInstitucionReceptora'] === '' ? null : $datos['idInstitucionReceptora'];
    $registro->observacionesEgreso = $datos['observacionesEgreso'] === '' ? null : $datos['observacionesEgreso'];
    $registro->idUsuarioEgreso = $this->usuario->id;
    $registro->idEstadoRegistro = $idEgresado;
    $registro->modificado = new Expression('now()');

    $this->validarDatosEgreso($registro);
    if ($registro->hasErrors() || !$registro->validate(null, false)) {
      return false;
    }

    $registro->save(false);
    $registro->liberarEspacio($registro->fechaEgreso);
    return true;
  }

  private function validarDatosEgreso(Estancia $registro): void {
    if ($registro->idMotivoEgreso === null) {
      $registro->addError('idMotivoEgreso', 'Selecciona el motivo de egreso.');
    }

    if ($registro->fechaEgreso === null) {
      $registro->addError('fechaEgreso', 'Captura la fecha y hora del egreso.');
      return;
    }

    $marca = strtotime((string)$registro->fechaEgreso);
    if ($marca === false) {
      $registro->addError('fechaEgreso', 'La fecha de egreso no es válida.');
      return;
    }

    if ($marca > time() + self::TOLERANCIA_FECHA_FUTURA * 60) {
      $registro->addError('fechaEgreso', 'La fecha de egreso no puede ser posterior a este momento.');
    }

    // El ingreso se guarda redondeado al segundo: se tolera un minuto.
    if ($marca < strtotime((string)$registro->fechaIngreso) - 60) {
      $registro->addError('fechaEgreso', 'La fecha de egreso no puede ser anterior a la de ingreso.');
    }
  }

  /**
   * @return Estancia[]
   */
  private function otrosIntegrantesVigentes(Estancia $estancia): array {
    $idTitular = $estancia->idEstanciaTitular ?? $estancia->id;
    $integrantes = Estancia::find()
      ->andWhere(['eliminado' => null])
      ->andWhere(['OR', ['id' => $idTitular], ['idEstanciaTitular' => $idTitular]])
      ->andWhere(['!=', 'id', $estancia->id])
      ->all();

    return array_values(array_filter($integrantes, function (Estancia $integrante) {
      return $integrante->admiteEspacio();
    }));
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
