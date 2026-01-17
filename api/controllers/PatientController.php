<?php
require_once __DIR__ . '/../helpers/Response.php';
require_once __DIR__ . '/../helpers/Validator.php';
require_once __DIR__ . '/../models/Patient.php';

class PatientController
{
	private Patient $model;

	public function __construct()
	{
		$this->model = new Patient();
	}

	
	public function index(): void
	{
	$pagina = isset($_GET['page']) ? (int)$_GET['page'] : 1;
		$porPagina = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 10;
	$busqueda = $_GET['search'] ?? null;
		$data = $this->model->paginate($pagina, $porPagina, $busqueda);
		Response::json($data);
	}

	
	public function show(int $id): void
	{
		$paciente = $this->model->find($id);
		if (!$paciente) {
			Response::json(['error' => 'Paciente no encontrado'], 404);
		}
		Response::json($paciente);
	}


	public function store(): void
	{
		$datos = $this->readInput();
		$errores = $this->validate($datos, true);
		if ($errores) {
		Response::json(['errors' => $errores], 422);
		}
		try {
			$id = $this->model->create($datos);
			Response::json(['message' => 'Paciente creado con éxito', 'id' => $id], 201);
		} catch (PDOException $e) {
			$code = (string)$e->getCode();
			$msg = $e->getMessage();
			if ($code === '23000') { // violación de integridad
				if (stripos($msg, 'uk_documento') !== false || stripos($msg, 'Duplicate') !== false) {
					Response::json(['error' => 'Ya existe un paciente con ese documento'], 409);
				}
				if (stripos($msg, 'foreign key') !== false) {
					Response::json(['error' => 'Revisa departamento/municipio/tipo de documento: la combinación no existe'], 422);
				}
			}
			Response::json(['error' => 'No pudimos guardar el paciente', 'detalle' => $msg], 500);
		}
	}


	public function update(int $id): void
	{
		if (!$this->model->find($id)) {
		Response::json(['error' => 'Paciente no encontrado'], 404);
		}
		$datos = $this->readInput();
		$errores = $this->validate($datos, false);
		if ($errores) {
		Response::json(['errors' => $errores], 422);
		}
		try {
			$this->model->updateById($id, $datos);
			Response::json(['message' => 'Paciente actualizado con éxito']);
		} catch (PDOException $e) {
			$code = (string)$e->getCode();
			$msg = $e->getMessage();
			if ($code === '23000') {
				if (stripos($msg, 'uk_documento') !== false || stripos($msg, 'Duplicate') !== false) {
					Response::json(['error' => 'Otro registro ya tiene ese documento'], 409);
				}
				if (stripos($msg, 'foreign key') !== false) {
					Response::json(['error' => 'Valores inválidos en llaves foráneas (departamento/municipio/género/tipo doc)'], 422);
				}
			}
			Response::json(['error' => 'No pudimos actualizar el paciente', 'detalle' => $msg], 500);
		}
	}

	
	public function destroy(int $id): void
	{
		if (!$this->model->find($id)) {
		Response::json(['error' => 'Paciente no encontrado'], 404);
		}
	$this->model->deleteById($id);
		Response::json(['message' => 'Paciente eliminado correctamente']);
	}

	private function validate(array $data, bool $isCreate): array
	{
		$obligatorios = ['tipo_documento_id', 'numero_documento', 'nombre1', 'apellido1', 'genero_id', 'departamento_id', 'municipio_id', 'correo'];
		$errores = Validator::required($data, $obligatorios);
		if (!empty($data['correo']) && !Validator::email($data['correo'])) {
			$errores['correo'] = 'Por favor escribe un correo válido';
		}
		if (!empty($data['numero_documento']) && strlen($data['numero_documento']) < 3) {
			$errores['numero_documento'] = 'El número de documento parece muy corto';
		}
		if (!empty($data['nombre1']) && strlen($data['nombre1']) < 2) {
		$errores['nombre1'] = 'El nombre debe tener al menos 2 letras';
		}
		return $errores;
	}

	private function readInput(): array
	{
		
		if (strpos($_SERVER['CONTENT_TYPE'] ?? '', 'multipart/form-data') !== false) {
			$datos = $_POST;
			if (!empty($_FILES['foto']['tmp_name'])) {
			$datos['foto_url'] = $this->savePhoto($_FILES['foto']);
			}
			return $datos;
		}
		$json = json_decode(file_get_contents('php://input'), true) ?? [];
		return $json;
	}

	private function savePhoto(array $file): ?string
	{
		$tiposPermitidos = ['image/jpeg', 'image/png'];
		if (!in_array($file['type'], $tiposPermitidos, true)) {
		return null;
		}
		$carpetaSubidas = __DIR__ . '/../public/uploads';
		if (!is_dir($carpetaSubidas)) {
	mkdir($carpetaSubidas, 0755, true);
		}
		$extension = pathinfo($file['name'], PATHINFO_EXTENSION);
		$nombreArchivo = uniqid('foto_', true) . '.' . $extension;
		$destino = $carpetaSubidas . '/' . $nombreArchivo;
		if (move_uploaded_file($file['tmp_name'], $destino)) {
		return '/public/uploads/' . $nombreArchivo;
		}
		return null;
	}
}
