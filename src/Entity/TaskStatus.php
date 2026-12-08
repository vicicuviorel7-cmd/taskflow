<?php

declare(strict_types=1);

namespace TaskFlow\Entity;

use InvalidArgumentException;
use JsonSerializable;

/**
 * TaskFlow - Entitatea TaskStatus
 * Autor: Vicicu Viorel
 * Commit 8 - Pasul 11
 * Compatibilitate: PHP 8.5
 */

final class TaskStatus implements JsonSerializable
{
    public const TODO = 'todo';
    public const IN_PROGRESS = 'in_progress';
    public const REVIEW = 'review';
    public const DONE = 'done';

    public function __construct(
        private readonly ?int $id,
        private string $name,
        private string $label,
        private string $color,
        private int $position = 0
    ) {
        $this->setName($name);
        $this->setLabel($label);
        $this->setColor($color);
        $this->setPosition($position);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public static function getAllowedStatuses(): array
    {
        return [
            self::TODO,
            self::IN_PROGRESS,
            self::REVIEW,
            self::DONE
        ];
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $name = strtolower(trim($name));

        if (!in_array(
            $name,
            self::getAllowedStatuses(),
            true
        )) {
            throw new InvalidArgumentException(
                'Starea sarcinii este invalida.'
            );
        }

        $this->name = $name;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function setLabel(string $label): void
    {
        $label = trim($label);

        if ($label === '') {
            throw new InvalidArgumentException(
                'Denumirea starii nu poate fi goala.'
            );
        }

        $this->label = $label;
    }

    public function getColor(): string
    {
        return $this->color;
    }

    public function setColor(string $color): void
    {
        $color = trim($color);

        if (!preg_match('/^#[0-9a-fA-F]{6}$/D', $color)) {
            throw new InvalidArgumentException(
                'Culoarea trebuie sa fie in format HEX.'
            );
        }

        $this->color = $color;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): void
    {
        if ($position < 0) {
            throw new InvalidArgumentException(
                'Pozitia nu poate fi negativa.'
            );
        }

        $this->position = $position;
    }

    public function isTodo(): bool
    {
        return $this->name === self::TODO;
    }

    public function isInProgress(): bool
    {
        return $this->name === self::IN_PROGRESS;
    }

    public function isReview(): bool
    {
        return $this->name === self::REVIEW;
    }

    public function isDone(): bool
    {
        return $this->name === self::DONE;
    }

    public function isFinal(): bool
    {
        return $this->isDone();
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: isset($data['id'])
                ? (int) $data['id']
                : null,

            name: (string) $data['name'],

            label: (string) $data['label'],

            color: (string) $data['color'],

            position: (int) $data['position']
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'label' => $this->label,
            'color' => $this->color,
            'position' => $this->position
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}