<?php
namespace GreenAir\Models;

/**
 * Model de Espécies de Árvores
 * 
 * @package GreenAir\Models
 */
class TreeSpecies extends Model
{
    protected string $table = 'tree_species';
    protected array $fillable = ['name', 'scientific_name'];

    /**
     * Retorna todas as espécies ordenadas por nome
     * 
     * @return array Lista de espécies
     */
    public function allSorted(): array
    {
        return $this->fetchAll(
            "SELECT * FROM {$this->table} ORDER BY name ASC"
        );
    }
}
