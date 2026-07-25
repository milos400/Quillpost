<?php

namespace App\Exception;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class EntryNotFoundException extends NotFoundHttpException
{
    public function __construct(string $id)
    {
        parent::__construct(sprintf('Entry "%s" was not found.', $id));
    }
}
