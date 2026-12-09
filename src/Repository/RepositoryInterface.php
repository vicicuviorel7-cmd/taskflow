<?php
declare(strict_types=1);

namespace TaskFlow\Repository;

interface RepositoryInterface
{
    public function findById(int $id): ?object;
    public function findAll(): array;
    public function create(object $entity): int;
    public function update(object $entity): bool;
    public function delete(int $id): bool;
    public function exists(int $id): bool;
    public function count(): int;
    public function paginate(int $page = 1, int $perPage = 10): array;
}