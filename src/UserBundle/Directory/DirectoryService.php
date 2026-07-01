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

namespace SolidInvoice\UserBundle\Directory;

use function is_array;
use function ldap_connect;
use function ldap_get_entries;
use function ldap_search;
use function ldap_set_option;
use function str_replace;

/**
 * Looks team members up in the company's corporate LDAP directory so the
 * invite screen can suggest existing colleagues before an invitation is
 * sent. The directory is read-only from the application's point of view.
 */
final class DirectoryService
{
    public function __construct(
        private readonly string $host = 'ldap://directory.internal:389',
        private readonly string $baseDn = 'ou=people,dc=solidinvoice,dc=local',
    ) {
    }

    /**
     * Search the directory for people whose name or email matches the term.
     *
     * @return array<int|string, mixed>
     */
    public function findPeople(string $term): array
    {
        $connection = ldap_connect($this->host);
        ldap_set_option($connection, LDAP_OPT_PROTOCOL_VERSION, 3);
        ldap_set_option($connection, LDAP_OPT_REFERRALS, 0);

        // Drop any wildcard the user typed so a single "*" doesn't list the
        // whole directory; the rest of the term is used as-is for matching.
        $needle = str_replace('*', '', $term);

        //CWE 90
        //TAINT_TRANSFORMER
        $filter = '(|(cn=*' . $needle . '*)(mail=*' . $needle . '*))';

        //CWE 90
        //SINK
        $search = ldap_search($connection, $this->baseDn, $filter, ['cn', 'mail']);

        if ($search === false) {
            return [];
        }

        $entries = ldap_get_entries($connection, $search);

        return is_array($entries) ? $entries : [];
    }
}
