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

namespace EliasHaeussler\Typo3Warming\Utility;

use GuzzleHttp\Exception;
use Psr\Http\Message;

/**
 * HttpExceptionUtility
 *
 * Hilfsfunktionen für Guzzle-Exceptions, die sowohl mit Guzzle 7 als auch mit Guzzle 8 funktionieren.
 *
 * @author Elias Häußler <elias@haeussler.dev>
 * @license GPL-2.0-or-later
 * @internal
 */
final class HttpExceptionUtility
{
    /**
     * Liefert die HTTP-Antwort einer fehlgeschlagenen Anfrage, sofern vorhanden.
     *
     * In Guzzle 7 stellt jede {@see Exception\RequestException} die Methode
     * `getResponse()` bereit (Rückgabe ggf. `null`). Ab Guzzle 8 besitzt nur noch
     * `ResponseException` (und deren Unterklassen) eine Antwort, die Basisklasse
     * `RequestException` dagegen nicht mehr.
     */
    public static function getResponse(?\Throwable $exception): ?Message\ResponseInterface
    {
        if (!($exception instanceof Exception\RequestException)) {
            return null;
        }

        // Guzzle 7: RequestException::getResponse() ist immer vorhanden
        // Guzzle 8: nur ResponseException::getResponse() ist vorhanden
        // Prüfung ist nur unter Guzzle 8 relevant; PHPStan wertet sie unter Guzzle 7 als immer wahr
        // @phpstan-ignore function.alreadyNarrowedType
        if (!method_exists($exception, 'getResponse')) {
            return null;
        }

        $response = $exception->getResponse();

        return $response instanceof Message\ResponseInterface ? $response : null;
    }
}
