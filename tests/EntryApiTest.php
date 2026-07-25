<?php

namespace App\Tests;

use App\Repository\JsonEntryStore;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class EntryApiTest extends WebTestCase
{
    public function testHealth(): void
    {
        $client = static::createClient();
        $client->request('GET', '/health');

        self::assertResponseIsSuccessful();
        self::assertJsonStringEqualsJsonString(
            '{"status":"ok","service":"quillpost"}',
            (string) $client->getResponse()->getContent()
        );
    }

    public function testListSeededEntries(): void
    {
        $client = static::createClient();
        $this->resetStore();

        $client->request('GET', '/api/v1/entries');

        self::assertResponseIsSuccessful();
        $payload = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertCount(2, $payload);
        $titles = array_column($payload, 'title');
        self::assertContains('Morning pages', $titles);
        self::assertContains('Draft: weekend notes', $titles);
    }

    public function testCreatePublishAndFilter(): void
    {
        $client = static::createClient();
        $client->disableReboot();
        $this->resetStore(seed: false);

        $client->request(
            'POST',
            '/api/v1/entries',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode([
                'title' => 'Harbor light',
                'body' => 'Wrote three paragraphs before lunch.',
                'status' => 'draft',
                'mood' => 'focused',
                'tags' => ['writing', 'harbor'],
            ], JSON_THROW_ON_ERROR)
        );

        self::assertResponseStatusCodeSame(201);
        $created = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('draft', $created['status']);
        self::assertSame(['writing', 'harbor'], $created['tags']);
        $id = $created['id'];

        $client->request('POST', '/api/v1/entries/'.$id.'/publish');
        self::assertResponseIsSuccessful();
        $published = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('published', $published['status']);
        self::assertNotNull($published['publishedAt']);

        $client->request('GET', '/api/v1/entries?status=published&tag=harbor');
        self::assertResponseIsSuccessful();
        $filtered = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertCount(1, $filtered);
        self::assertSame($id, $filtered[0]['id']);
    }

    public function testGetMissingEntryReturns404(): void
    {
        $client = static::createClient();
        $this->resetStore(seed: false);

        $client->request('GET', '/api/v1/entries/missing-id');
        self::assertResponseStatusCodeSame(404);
    }

    public function testValidationRejectsBlankTitle(): void
    {
        $client = static::createClient();
        $this->resetStore(seed: false);

        $client->request(
            'POST',
            '/api/v1/entries',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode([
                'title' => '',
                'body' => 'Body text',
            ], JSON_THROW_ON_ERROR)
        );

        self::assertResponseStatusCodeSame(422);
    }

    private function resetStore(bool $seed = true): void
    {
        /** @var JsonEntryStore $store */
        $store = static::getContainer()->get(JsonEntryStore::class);
        $store->reset();
        if ($seed) {
            $store->seed();
        }
    }
}
