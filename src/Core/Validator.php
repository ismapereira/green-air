<?php
namespace GreenAir\Core;

use Database;

/**
 * Validator — Validação centralizada e reutilizável de dados de entrada
 * Garante integridade de dados e evita entradas inválidas ou maliciosas
 *
 * @package GreenAir\Core
 */
class Validator
{
    /** @var array<string, string> Erros acumulados por campo */
    private array $errors = [];

    /**
     * Valida campo obrigatório (não vazio após trim)
     */
    public function required(string $field, mixed $value, string $message): self
    {
        if ($value === null || (is_string($value) && trim($value) === '') || $value === 0 || $value === '0') {
            $this->addError($field, $message);
        }
        return $this;
    }

    /**
     * Valida tamanho mínimo de texto (UTF-8)
     */
    public function minLength(string $field, string $value, int $min, string $message): self
    {
        if (mb_strlen(trim($value)) < $min) {
            $this->addError($field, $message);
        }
        return $this;
    }

    /**
     * Valida tamanho máximo de texto (UTF-8)
     */
    public function maxLength(string $field, string $value, int $max, string $message): self
    {
        if (mb_strlen(trim($value)) > $max) {
            $this->addError($field, $message);
        }
        return $this;
    }

    /**
     * Valida formato de e-mail
     */
    public function email(string $field, string $value, string $message = 'Informe um e-mail válido.'): self
    {
        if (!filter_var(trim($value), FILTER_VALIDATE_EMAIL)) {
            $this->addError($field, $message);
        }
        return $this;
    }

    /**
     * Valida se o valor pertence a uma lista permitida
     */
    public function in(string $field, mixed $value, array $allowed, string $message): self
    {
        if ($value !== '' && $value !== null && !in_array($value, $allowed, true)) {
            $this->addError($field, $message);
        }
        return $this;
    }

    /**
     * Valida latitude geográfica válida (-90 a 90)
     */
    public function latitude(string $field, mixed $value, string $message = 'Latitude inválida. Marque um ponto válido no mapa.'): self
    {
        if ($value === '' || $value === null || !is_numeric($value)) {
            $this->addError($field, $message);
            return $this;
        }
        $lat = (float) $value;
        if ($lat < -90.0 || $lat > 90.0) {
            $this->addError($field, $message);
        }
        return $this;
    }

    /**
     * Valida longitude geográfica válida (-180 a 180)
     */
    public function longitude(string $field, mixed $value, string $message = 'Longitude inválida. Marque um ponto válido no mapa.'): self
    {
        if ($value === '' || $value === null || !is_numeric($value)) {
            $this->addError($field, $message);
            return $this;
        }
        $lng = (float) $value;
        if ($lng < -180.0 || $lng > 180.0) {
            $this->addError($field, $message);
        }
        return $this;
    }

    /**
     * Valida inteiro opcional dentro de um intervalo [min, max]
     */
    public function optionalIntRange(string $field, mixed $value, int $min, int $max, string $message): self
    {
        if ($value === null || $value === '') {
            return $this;
        }
        if (!is_numeric($value) || (int) $value != $value) {
            $this->addError($field, $message);
            return $this;
        }
        $num = (int) $value;
        if ($num < $min || $num > $max) {
            $this->addError($field, $message);
        }
        return $this;
    }

    /**
     * Valida se um ID existe em uma tabela permitida (previne FK quebrada)
     */
    public function existsInTable(string $field, int $id, string $table, string $message): self
    {
        // Allowlist estrita de tabelas consultáveis para evitar SQL Injection
        $allowedTables = ['tree_species', 'tree_status', 'trees', 'users', 'user_levels'];
        if (!in_array($table, $allowedTables, true)) {
            throw new \InvalidArgumentException("Tabela não permitida na validação: {$table}");
        }

        if ($id <= 0) {
            $this->addError($field, $message);
            return $this;
        }

        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT 1 FROM {$table} WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);

        if (!$stmt->fetchColumn()) {
            $this->addError($field, $message);
        }

        return $this;
    }

    /**
     * Adiciona um erro apenas se o campo ainda não possuir erro registrado
     */
    public function addError(string $field, string $message): self
    {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = $message;
        }
        return $this;
    }

    /**
     * Verifica se a validação falhou
     */
    public function fails(): bool
    {
        return !empty($this->errors);
    }

    /**
     * Retorna o mapa de erros por campo
     *
     * @return array<string, string>
     */
    public function errors(): array
    {
        return $this->errors;
    }
}
