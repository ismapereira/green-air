<?php
namespace GreenAir\Controllers\Admin;

use GreenAir\Controllers\Controller;
use GreenAir\Core\Request;
use GreenAir\Services\StatsService;
use Database;

/**
 * AdminSpeciesController — CRUD de espécies botânicas (layout admin unificado)
 *
 * @package GreenAir\Controllers\Admin
 */
class AdminSpeciesController extends Controller
{
    public function index(Request $request): void
    {
        $db = Database::getConnection();
        $species = $db->query(
            "SELECT ts.*, COUNT(t.id) AS tree_count
             FROM tree_species ts
             LEFT JOIN trees t ON ts.id = t.species_id
             GROUP BY ts.id
             ORDER BY ts.name ASC"
        )->fetchAll();

        $this->view('admin.species.index', [
            'pageTitle' => 'Espécies Botânicas — Admin Green Air',
            'species'   => $species,
        ], 'admin');
    }

    public function store(Request $request): void
    {
        $this->validateCsrf();
        $db = Database::getConnection();

        $name = trim((string) $request->input('name', ''));
        $scientific = trim((string) $request->input('scientific_name', ''));

        if ($name === '') {
            $_SESSION['flash_error'] = 'O nome popular da espécie é obrigatório.';
            $this->redirect('admin/especies');
            return;
        }

        $exists = $db->prepare("SELECT id FROM tree_species WHERE name = :n");
        $exists->execute(['n' => $name]);
        if ($exists->fetch()) {
            $_SESSION['flash_error'] = 'Já existe uma espécie cadastrada com este nome.';
            $this->redirect('admin/especies');
            return;
        }

        $db->prepare("INSERT INTO tree_species (name, scientific_name) VALUES (:name, :sci)")->execute([
            'name' => $name,
            'sci'  => $scientific ?: null,
        ]);

        StatsService::invalidateCache();
        $_SESSION['flash_success'] = 'Espécie botânica adicionada ao catálogo.';
        $this->redirect('admin/especies');
    }

    public function update(Request $request, string $id): void
    {
        $this->validateCsrf();
        $db = Database::getConnection();

        $name = trim((string) $request->input('name', ''));
        $scientific = trim((string) $request->input('scientific_name', ''));

        if ($name === '') {
            $_SESSION['flash_error'] = 'O nome popular da espécie é obrigatório.';
            $this->redirect('admin/especies');
            return;
        }

        $db->prepare("UPDATE tree_species SET name = :name, scientific_name = :sci WHERE id = :id")->execute([
            'name' => $name,
            'sci'  => $scientific ?: null,
            'id'   => (int) $id,
        ]);

        StatsService::invalidateCache();
        $_SESSION['flash_success'] = 'Espécie atualizada com sucesso.';
        $this->redirect('admin/especies');
    }

    public function delete(Request $request, string $id): void
    {
        $this->validateCsrf();
        $db = Database::getConnection();

        $count = $db->prepare("SELECT COUNT(*) FROM trees WHERE species_id = :id");
        $count->execute(['id' => (int) $id]);
        $total = (int) $count->fetchColumn();

        if ($total > 0) {
            $_SESSION['flash_error'] = "Não é possível excluir: {$total} árvore(s) vinculada(s) a esta espécie.";
            $this->redirect('admin/especies');
            return;
        }

        $db->prepare("DELETE FROM tree_species WHERE id = :id")->execute(['id' => (int) $id]);
        StatsService::invalidateCache();
        $_SESSION['flash_success'] = 'Espécie removida do catálogo.';
        $this->redirect('admin/especies');
    }
}
