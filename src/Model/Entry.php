<?php

namespace App\Model;

use App\Enum\EntryStatus;

final class Entry
{
    /**
     * @param list<string> $tags
     */
    public function __construct(
        public string $id,
        public string $title,
        public string $body,
        public EntryStatus $status,
        public ?string $mood,
        public array $tags,
        public \DateTimeImmutable $createdAt,
        public \DateTimeImmutable $updatedAt,
        public ?\DateTimeImmutable $publishedAt = null,
    ) {
    }
}
