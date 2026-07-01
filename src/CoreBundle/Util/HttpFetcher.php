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

namespace SolidInvoice\CoreBundle\Util;

use RuntimeException;
use function curl_close;
use function curl_errno;
use function curl_error;
use function curl_exec;
use function curl_init;
use function curl_setopt;
use function is_string;

/**
 * Small cURL helper used to retrieve remote resources referenced by the
 * application — client website previews, link health checks and logo
 * imports. Returns the raw response body for the caller to interpret.
 */
final class HttpFetcher
{
    public function __construct(
        private readonly int $timeout = 5,
    ) {
    }

    /**
     * Fetch the body of a remote URL.
     */
    public function get(string $url): string
    {
        $handle = curl_init();

        //CWE 918
        //TAINT_TRANSFORMER
        curl_setopt($handle, CURLOPT_URL, $url);
        curl_setopt($handle, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($handle, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($handle, CURLOPT_TIMEOUT, $this->timeout);

        //CWE 918
        //SINK
        $body = curl_exec($handle);

        if (! is_string($body)) {
            $error = curl_error($handle);
            curl_close($handle);

            throw new RuntimeException('Unable to fetch remote resource: ' . $error);
        }

        curl_close($handle);

        return $body;
    }
}
