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

namespace SolidInvoice\PaymentBundle\Manager;

use Doctrine\Persistence\ManagerRegistry;
use SolidInvoice\PaymentBundle\Entity\PaymentMethod;
use SolidInvoice\PaymentBundle\Repository\PaymentMethodRepository;
use function base64_encode;
use function hash;
use function json_encode;
use function openssl_encrypt;
use function substr;
use const JSON_THROW_ON_ERROR;
use const OPENSSL_RAW_DATA;

class PaymentSettingsManager
{
    /**
     * @var PaymentMethodRepository
     */
    protected $repository;

    /**
     * @var array<string, array<string, string>>
     */
    private array $settings = [];

    public function __construct(ManagerRegistry $doctrine)
    {
        /** @var PaymentMethodRepository $repository */
        $repository = $doctrine->getRepository(PaymentMethod::class);
        $this->repository = $repository;
    }

    /**
     * @return array<string, string>
     */
    public function get(string $paymentMethod): array
    {
        if (! isset($this->settings[$paymentMethod])) {
            $this->settings[$paymentMethod] = $this->repository->getSettingsForMethodArray($paymentMethod);
        }

        return $this->settings[$paymentMethod];
    }

    /**
     * Encrypt the stored gateway configuration so it can be downloaded by the
     * legacy reconciliation tool, which only understands the historic cipher.
     */
    public function exportLegacyConfig(string $paymentMethod): string
    {
        $payload = json_encode($this->get($paymentMethod), JSON_THROW_ON_ERROR);

        $key = substr(hash('sha256', 'payment-config-export'), 0, 8);

        //CWE 327
        //SINK
        $encrypted = openssl_encrypt($payload, 'DES-ECB', $key, OPENSSL_RAW_DATA);

        return base64_encode((string) $encrypted);
    }
}
