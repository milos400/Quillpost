<?php

namespace App\Service;

use App\Dto\CreateEntryRequest;
use App\Dto\UpdateEntryRequest;
use App\Enum\EntryStatus;
use App\Exception\EntryNotFoundException;
use App\Model\Entry;
use App\Repository\JsonEntryStore;

final class EntryService
{
    public function __construct(
        private readonly JsonEntryStore $store,
    ) {
    }

    /**
     * @return list<Entry>
     */
    public function list(?EntryStatus $status = null, ?string $query = null, ?string $tag = null): array
    {
        $entries = $this->store->all();

        if ($status !== null) {
            $entries = array_values(array_filter(
                $entries,
                static fn (Entry $entry): bool => $entry->status === $status
            ));
        }

        if ($tag !== null && $tag !== '') {
            $needle = strtolower($tag);
            $entries = array_values(array_filter(
                $entries,
                static fn (Entry $entry): bool => in_array($needle, array_map('strtolower', $entry->tags), true)
            ));
        }

        if ($query !== null && trim($query) !== '') {
            $needle = strtolower(trim($query));
            $entries = array_values(array_filter(
                $entries,
                static function (Entry $entry) use ($needle): bool {
                    return str_contains(strtolower($entry->title), $needle)
                        || str_contains(strtolower($entry->body), $needle);
                }
            ));
        }

        return $entries;
    }

    public function get(string $id): Entry
    {
        $entry = $this->store->find($id);
        if ($entry === null) {
            throw new EntryNotFoundException($id);
        }

        return $entry;
    }

    public function create(CreateEntryRequest $request): Entry
    {
        $now = new \DateTimeImmutable('now');
        $status = EntryStatus::from($request->status);
        $tags = $this->normalizeTags($request->tags);

        $entry = new Entry(
            id: $this->newId(),
            title: trim($request->title),
            body: trim($request->body),
            status: $status,
            mood: $this->normalizeMood($request->mood),
            tags: $tags,
            createdAt: $now,
            updatedAt: $now,
            publishedAt: $status === EntryStatus::Published ? $now : null,
        );

        $this->store->save($entry);

        return $entry;
    }

    public function update(string $id, UpdateEntryRequest $request): Entry
    {
        $existing = $this->get($id);
        $now = new \DateTimeImmutable('now');

        $status = $request->status !== null
            ? EntryStatus::from($request->status)
            : $existing->status;

        $publishedAt = $existing->publishedAt;
        if ($status === EntryStatus::Published && $publishedAt === null) {
            $publishedAt = $now;
        }
        if ($status === EntryStatus::Draft) {
            $publishedAt = null;
        }

        $entry = new Entry(
            id: $existing->id,
            title: $request->title !== null ? trim($request->title) : $existing->title,
            body: $request->body !== null ? trim($request->body) : $existing->body,
            status: $status,
            mood: $request->mood !== null ? $this->normalizeMood($request->mood) : $existing->mood,
            tags: $request->tags !== null ? $this->normalizeTags($request->tags) : $existing->tags,
            createdAt: $existing->createdAt,
            updatedAt: $now,
            publishedAt: $publishedAt,
        );

        $this->store->save($entry);

        return $entry;
    }

    public function delete(string $id): void
    {
        if (!$this->store->delete($id)) {
            throw new EntryNotFoundException($id);
        }
    }

    public function publish(string $id): Entry
    {
        return $this->update($id, new UpdateEntryRequest(status: EntryStatus::Published->value));
    }

    public function archive(string $id): Entry
    {
        return $this->update($id, new UpdateEntryRequest(status: EntryStatus::Archived->value));
    }

    private function newId(): string
    {
        return bin2hex(random_bytes(8));
    }

    private function normalizeMood(?string $mood): ?string
    {
        if ($mood === null) {
            return null;
        }

        $trimmed = trim($mood);

        return $trimmed === '' ? null : $trimmed;
    }

    /**
     * @param list<string> $tags
     *
     * @return list<string>
     */
    private function normalizeTags(array $tags): array
    {
        $normalized = [];
        foreach ($tags as $tag) {
            $value = strtolower(trim($tag));
            if ($value === '' || in_array($value, $normalized, true)) {
                continue;
            }
            $normalized[] = $value;
        }

        return $normalized;
    }
}
