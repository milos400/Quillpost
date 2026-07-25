<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class CreateEntryRequest
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(min: 1, max: 200)]
        public string $title = '',

        #[Assert\NotBlank]
        #[Assert\Length(min: 1, max: 10000)]
        public string $body = '',

        #[Assert\Choice(choices: ['draft', 'published', 'archived'])]
        public string $status = 'draft',

        #[Assert\Length(max: 40)]
        public ?string $mood = null,

        /** @var list<string> */
        #[Assert\All([
            new Assert\Type('string'),
            new Assert\Length(min: 1, max: 40),
        ])]
        #[Assert\Count(max: 12)]
        public array $tags = [],
    ) {
    }
}
