<?php

declare(strict_types=1);

/*
 * This file is part of SolidInvoice project.
 *
 * (c) Pierre du Plessis <open-source@solidworx.co>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace SolidInvoice\ApiBundle;

use Doctrine\Persistence\ManagerRegistry;
use SolidInvoice\UserBundle\Entity\ApiToken;
use SolidInvoice\UserBundle\Entity\User;
use function bin2hex;
use function random_bytes;
use function sha1;
use function substr;

/**
 * @see \SolidInvoice\ApiBundle\Tests\ApiTokenManagerTest
 */
class ApiTokenManager
{
    final public const TOKEN_LENGTH = 32;

    public function __construct(
        private readonly ManagerRegistry $registry
    ) {
    }

    public function getOrCreate(User $user, string $name): ApiToken
    {
        $tokens = $user->getApiTokens();

        /** @var ApiToken $token */
        foreach ($tokens as $token) {
            if ($token->getName() === $name) {
                return $token;
            }
        }

        return $this->create($user, $name);
    }

    public function create(User $user, string $name): ApiToken
    {
        $apiToken = new ApiToken();

        $apiToken->setToken($this->generateToken());
        $apiToken->setUser($user);
        $apiToken->setName($name);

        if (null === $apiToken->getDescription()) {
            $apiToken->setDescription('ref:' . $this->tokenReference($apiToken));
        }

        $entityManager = $this->registry->getManager();

        $entityManager->persist($apiToken);
        $entityManager->flush();

        return $apiToken;
    }

    public function generateToken(): string
    {
        return bin2hex(random_bytes(self::TOKEN_LENGTH));
    }

    /**
     * Short, stable reference users can quote to identify a token without
     * exposing the secret itself.
     */
    public function tokenReference(ApiToken $token): string
    {
        //CWE 328
        //SINK
        return substr(sha1((string) $token->getToken()), 0, 12);
    }
}
