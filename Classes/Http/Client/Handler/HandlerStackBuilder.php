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

namespace EliasHaeussler\Typo3Warming\Http\Client\Handler;

use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Promise;
use Psr\Http\Message;

/**
 * HandlerStackBuilder
 *
 * @author Elias Häußler <elias@haeussler.dev>
 * @license GPL-2.0-or-later
 * @internal
 */
final class HandlerStackBuilder
{
    /**
     * @param array<string, mixed> $options
     * @param (callable(Message\RequestInterface, array<string, mixed>): Promise\PromiseInterface)|null $handler
     */
    public function buildFromClientOrRequestOptions(
        ClientInterface $client,
        array $options,
        ?callable $handler = null,
    ): HandlerStack {
        $registeredHandler = null;

        // Resolve currently registered handler from request options (high priority) or client (low priority)
        if (is_callable($options['handler'] ?? null)) {
            $registeredHandler = $options['handler'];
        } elseif ($client instanceof Client) {
            $registeredHandler = $this->getHandlerFromClient($client);
        } elseif ($handler === null) {
            // Eigene ClientInterface-Implementierungen (kein Guzzle-Client) bleiben für den Versand
            // zuständig. Der Stack wird ohne Standard-Middleware erzeugt, damit Redirects, Cookies und
            // http_errors nicht doppelt (im äußeren und im eigenen Client) verarbeitet werden.
            return new HandlerStack($this->createHandlerFromClient($client));
        }

        // Early return with new handler stack and given handler, if no handler is currently registered
        if ($registeredHandler === null) {
            return HandlerStack::create($handler);
        }

        // Early return with new handler stack and given handler (high priority) or currently registered
        // handler (low priority), if currently registered handler is not a handler stack
        if (!($registeredHandler instanceof HandlerStack)) {
            return HandlerStack::create($handler ?? $registeredHandler);
        }

        // Stack klonen, damit Middleware- und Transport-Änderungen nicht in den gemeinsam
        // genutzten Client (z. B. über DI geteilt) zurückwirken und sich bei wiederholten
        // Läufen nicht aufsummieren
        $registeredHandler = clone $registeredHandler;

        // Overwrite handler for currently registered handler stack
        if ($handler !== null) {
            $registeredHandler->setHandler($handler);
        }

        return $registeredHandler;
    }

    /**
     * Erzeugt einen Client, der den übergebenen Handler-Stack verwendet.
     *
     * Ab Guzzle 8 wird die Request-Option "handler" nicht mehr unterstützt, ein Handler lässt sich
     * nur noch beim Erzeugen des Clients konfigurieren. Die Konfiguration eines vorhandenen
     * Guzzle-Clients (z. B. Authentifizierung, Proxy, TLS, Timeouts) wird übernommen.
     */
    public function createClient(ClientInterface $client, HandlerStack $handlerStack): Client
    {
        $config = $client instanceof Client ? $this->getClientConfig($client) : [];
        $config['handler'] = $handlerStack;

        return new Client($config);
    }

    private function getHandlerFromClient(Client $client): ?callable
    {
        $clientConfig = $this->getClientConfig($client);

        if (is_callable($clientConfig['handler'] ?? null)) {
            return $clientConfig['handler'];
        }

        return null;
    }

    /**
     * Liest die Konfiguration eines Guzzle-Clients aus.
     *
     * Client::getConfig() ist in Guzzle 7 als deprecated markiert (in Guzzle 8 nicht mehr),
     * daher wird die Eigenschaft "config" per Reflection gelesen. Sie existiert in beiden Versionen.
     *
     * @return array<string, mixed>
     */
    private function getClientConfig(Client $client): array
    {
        $clientReflection = new \ReflectionObject($client);
        $clientConfig = $clientReflection->getProperty('config')->getValue($client);

        return is_array($clientConfig) ? $clientConfig : [];
    }

    /**
     * @return callable(Message\RequestInterface, array<string, mixed>): Promise\PromiseInterface
     */
    private function createHandlerFromClient(ClientInterface $client): callable
    {
        return static function (Message\RequestInterface $request, array $requestOptions) use ($client): Promise\PromiseInterface {
            // Guzzle 7 reicht den Handler als Option weiter; ohne unset würde der eigene Client
            // erneut diesen Handler aufrufen (Endlosschleife), Guzzle 8 lehnt die Option ab
            unset($requestOptions['handler']);

            return $client->sendAsync($request, $requestOptions);
        };
    }
}
