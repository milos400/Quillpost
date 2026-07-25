<?php

namespace App\Repository;

use App\Enum\EntryStatus;
use App\Model\Entry;

final class JsonEntryStore
{
    private string $path;

    public function __construct()
    {
        $dir = dirname(__DIR__, 2).'/var/quillpost';
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $this->path = $dir.'/entries.json';

        if (!is_file($this->path)) {
            $this->seed();
        }
    }

    public function reset(): void
    {
        if (is_file($this->path)) {
            unlink($this->path);
        }
    }

    public function seed(): void
    {
        $now = new \DateTimeImmutable('2026-07-20T09:00:00+00:00');

        $entries = [
            new Entry(
                id: '01entrydemo0001',
                title: 'Morning pages',
                body: 'A quiet walk before inbox zero. The harbor fog lifted around nine.',
                status: EntryStatus::Published,
                mood: 'calm',
                tags: ['morning', 'walk'],
                createdAt: $now,
                updatedAt: $now,
                publishedAt: $now,
            ),
            new Entry(
                id: '01entrydemo0002',
                title: 'Draft: weekend notes',
                body: 'Ideas for Saturday: finish the short story, call home, restock tea.',
                status: EntryStatus::Draft,
                mood: 'focused',
                tags: ['plans'],
                createdAt: $now->modify('+2 hours'),
                updatedAt: $now->modify('+2 hours'),
            ),
        ];

        $this->writeAll($entries);
    }

    public function save(Entry $entry): void
    {
        $entries = $this->readAll();
        $entries[$entry->id] = $entry;
        $this->writeAll(array_values($entries));
    }

    public function find(string $id): ?Entry
    {
        return $this->readAll()[$id] ?? null;
    }

    public function delete(string $id): bool
    {
        $entries = $this->readAll();
        if (!isset($entries[$id])) {
            return false;
        }

        unset($entries[$id]);
        $this->writeAll(array_values($entries));

        return true;
    }

    /**
     * @return list<Entry>
     */
    public function all(): array
    {
        $entries = array_values($this->readAll());
        usort(
            $entries,
            static fn (Entry $a, Entry $b): int => $b->updatedAt <=> $a->updatedAt
        );

        return $entries;
    }

    /**
     * @return array<string, Entry>
     */
    private function readAll(): array
    {
        if (!is_file($this->path)) {
            return [];
        }

        $raw = file_get_contents($this->path);
        if ($raw === false || $raw === '') {
            return [];
        }

        /** @var list<array<string, mixed>> $decoded */
        $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        $entries = [];
        foreach ($decoded as $row) {
            $entry = $this->fromArray($row);
            $entries[$entry->id] = $entry;
        }

        return $entries;
    }

    /**
     * @param list<Entry> $entries
     */
    private function writeAll(array $entries): void
    {
        $payload = array_map($this->toArray(...), $entries);
        file_put_contents(
            $this->path,
            json_encode($payload, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT),
            LOCK_EX
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function toArray(Entry $entry): array
    {
        return [
            'id' => $entry->id,
            'title' => $entry->title,
            'body' => $entry->body,
            'status' => $entry->status->value,
            'mood' => $entry->mood,
            'tags' => $entry->tags,
            'createdAt' => $entry->createdAt->format(\DateTimeInterface::ATOM),
            'updatedAt' => $entry->updatedAt->format(\DateTimeInterface::ATOM),
            'publishedAt' => $entry->publishedAt?->format(\DateTimeInterface::ATOM),
        ];
    }

    /**
     * @param array<string, mixed> $row
     */
    private function fromArray(array $row): Entry
    {
        return new Entry(
            id: (string) $row['id'],
            title: (string) $row['title'],
            body: (string) $row['body'],
            status: EntryStatus::from((string) $row['status']),
            mood: $row['mood'] !== null ? (string) $row['mood'] : null,
            tags: array_values(array_map('strval', $row['tags'] ?? [])),
            createdAt: new \DateTimeImmutable((string) $row['createdAt']),
            updatedAt: new \DateTimeImmutable((string) $row['updatedAt']),
            publishedAt: isset($row['publishedAt']) && $row['publishedAt'] !== null
                ? new \DateTimeImmutable((string) $row['publishedAt'])
                : null,
        );
    }
}
