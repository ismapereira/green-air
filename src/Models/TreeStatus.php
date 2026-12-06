<?php
namespace GreenAir\Models;

/**
 * Model de Status de Preservação
 * 
 * @package GreenAir\Models
 */
class TreeStatus extends Model
{
    protected string $table = 'tree_status';
    protected array $fillable = ['name', 'description'];

    /**
     * Retorna todos os status ordenados por nome
     * 
     * @return array Lista de status
     */
    public function allSorted(): array
    {
        return $this->fetchAll(
            "SELECT * FROM {$this->table} ORDER BY name ASC"
        );
    }
}
