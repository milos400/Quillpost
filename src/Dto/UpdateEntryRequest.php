<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class UpdateEntryRequest
{
    public function __construct(
        #[Assert\Length(min: 1, max: 200)]
        public ?string $title = null,

        #[Assert\Length(min: 1, max: 10000)]
        public ?string $body = null,

        #[Assert\Choice(choices: ['draft', 'published', 'archived'])]
        public ?string $status = null,

        #[Assert\Length(max: 40)]
        public ?string $mood = null,

        /** @var list<string>|null */
        #[Assert\All([
            new Assert\Type('string'),
            new Assert\Length(min: 1, max: 40),
        ])]
        #[Assert\Count(max: 12)]
        public ?array $tags = null,
    ) {
    }
}
