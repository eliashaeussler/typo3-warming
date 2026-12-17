<?php

declare(strict_types=1);

/*
 * This file is part of the TYPO3 CMS extension "warming".
 *
 * Copyright (C) 2021-2026 Elias Häußler <elias@haeussler.dev>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

namespace EliasHaeussler\Typo3Warming\Tests\Unit\Utility;

use EliasHaeussler\Typo3Warming as Src;
use GuzzleHttp\Exception;
use GuzzleHttp\Psr7;
use PHPUnit\Framework;
use TYPO3\TestingFramework;

/**
 * HttpExceptionUtilityTest
 *
 * @author Elias Häußler <elias@haeussler.dev>
 * @license GPL-2.0-or-later
 */
#[Framework\Attributes\CoversClass(Src\Utility\HttpExceptionUtility::class)]
final class HttpExceptionUtilityTest extends TestingFramework\Core\Unit\UnitTestCase
{
    #[Framework\Attributes\Test]
    public function getResponseReturnsNullIfNoExceptionIsGiven(): void
    {
        self::assertNull(Src\Utility\HttpExceptionUtility::getResponse(null));
    }

    #[Framework\Attributes\Test]
    public function getResponseReturnsNullIfExceptionIsNoRequestException(): void
    {
        self::assertNull(Src\Utility\HttpExceptionUtility::getResponse(new \Exception('foo')));
    }

    #[Framework\Attributes\Test]
    public function getResponseReturnsNullForNetworkFailures(): void
    {
        $request = new Psr7\Request('GET', 'https://typo3-testing.local/');

        self::assertNull(
            Src\Utility\HttpExceptionUtility::getResponse(new Exception\ConnectException('foo', $request)),
        );
    }

    #[Framework\Attributes\Test]
    public function getResponseReturnsNullForRequestExceptionWithoutResponse(): void
    {
        $request = new Psr7\Request('GET', 'https://typo3-testing.local/');

        self::assertNull(
            Src\Utility\HttpExceptionUtility::getResponse(new Exception\RequestException('foo', $request)),
        );
    }

    #[Framework\Attributes\Test]
    public function getResponseReturnsResponseOfBadResponseException(): void
    {
        $request = new Psr7\Request('GET', 'https://typo3-testing.local/');
        $response = new Psr7\Response(404);

        self::assertSame(
            $response,
            Src\Utility\HttpExceptionUtility::getResponse(
                new Exception\BadResponseException('foo', $request, $response),
            ),
        );
    }
}
