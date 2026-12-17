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

namespace EliasHaeussler\Typo3Warming\Tests\Unit\Http\Client\Handler;

use EliasHaeussler\Typo3Warming as Src;
use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Handler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Promise;
use GuzzleHttp\Psr7;
use PHPUnit\Framework;
use Psr\Http\Message\RequestInterface;
use TYPO3\TestingFramework;

/**
 * HandlerStackBuilderTest
 *
 * @author Elias Häußler <elias@haeussler.dev>
 * @license GPL-2.0-or-later
 */
#[Framework\Attributes\CoversClass(Src\Http\Client\Handler\HandlerStackBuilder::class)]
final class HandlerStackBuilderTest extends TestingFramework\Core\Unit\UnitTestCase
{
    private Src\Http\Client\Handler\HandlerStackBuilder $subject;

    public function setUp(): void
    {
        parent::setUp();

        $this->subject = new Src\Http\Client\Handler\HandlerStackBuilder();
    }

    #[Framework\Attributes\Test]
    #[Framework\Attributes\IgnorePhpunitWarnings('Comparing closures for equality is problematic because there is no reliable way to determine whether two closures are equal')]
    public function buildFromClientOrRequestOptionsReturnsDefaultHandlerStackIfNoHandlerIsCurrentlyRegistered(): void
    {
        $clientStub = self::createStub(ClientInterface::class);
        $handler = static fn() => new Promise\Promise();

        self::assertEquals(
            HandlerStack::create($handler),
            $this->subject->buildFromClientOrRequestOptions($clientStub, [], $handler),
        );
    }

    #[Framework\Attributes\Test]
    #[Framework\Attributes\IgnorePhpunitWarnings('Comparing closures for equality is problematic because there is no reliable way to determine whether two closures are equal')]
    public function buildFromClientOrRequestOptionsReturnsDefaultHandlerStackIfHandlerFromRequestOptionsIsNotCallable(): void
    {
        $clientStub = self::createStub(ClientInterface::class);
        $handler = static fn() => new Promise\Promise();

        self::assertEquals(
            HandlerStack::create($handler),
            $this->subject->buildFromClientOrRequestOptions($clientStub, ['handler' => 'foo'], $handler),
        );
    }

    #[Framework\Attributes\Test]
    #[Framework\Attributes\IgnorePhpunitWarnings('Comparing closures for equality is problematic because there is no reliable way to determine whether two closures are equal')]
    public function buildFromClientOrRequestOptionsReturnsDefaultHandlerStackIfClientHandlerIsNotCallable(): void
    {
        $client = new Client();
        $clientReflection = new \ReflectionObject($client);
        $clientReflection->getProperty('config')->setValue($client, [
            'handler' => 'foo',
        ]);
        $handler = static fn() => new Promise\Promise();

        self::assertEquals(
            HandlerStack::create($handler),
            $this->subject->buildFromClientOrRequestOptions($client, [], $handler),
        );
    }

    #[Framework\Attributes\Test]
    #[Framework\Attributes\IgnorePhpunitWarnings('Comparing closures for equality is problematic because there is no reliable way to determine whether two closures are equal')]
    public function buildFromClientOrRequestOptionsReturnsDefaultHandlerStackIfClientHandlerIsNotAHandlerStack(): void
    {
        $handler = static fn() => new Promise\Promise();
        $client = new Client(['handler' => $handler]);

        self::assertEquals(
            HandlerStack::create($handler),
            $this->subject->buildFromClientOrRequestOptions($client, []),
        );
    }

    #[Framework\Attributes\Test]
    #[Framework\Attributes\IgnorePhpunitWarnings('Comparing closures for equality is problematic because there is no reliable way to determine whether two closures are equal')]
    public function buildFromClientOrRequestOptionsReturnsDefaultHandlerStackIfHandlerFromRequestOptionsIsNotAHandlerStack(): void
    {
        $clientStub = self::createStub(ClientInterface::class);
        $currentHandler = static fn() => new Promise\Promise(static fn() => '');
        $newHandler = static fn() => new Promise\Promise(static fn() => 'foo');

        self::assertEquals(
            HandlerStack::create($newHandler),
            $this->subject->buildFromClientOrRequestOptions($clientStub, ['handler' => $currentHandler], $newHandler),
        );
    }

    #[Framework\Attributes\Test]
    #[Framework\Attributes\IgnorePhpunitWarnings('Comparing closures for equality is problematic because there is no reliable way to determine whether two closures are equal')]
    public function buildFromClientOrRequestOptionsReturnsDefaultHandlerStackWithGivenHandlerIfClientHandlerIsNotAHandlerStack(): void
    {
        $currentHandler = static fn() => new Promise\Promise(static fn() => '');
        $newHandler = static fn() => new Promise\Promise(static fn() => 'foo');
        $client = new Client(['handler' => $currentHandler]);

        self::assertEquals(
            HandlerStack::create($newHandler),
            $this->subject->buildFromClientOrRequestOptions($client, [], $newHandler),
        );
    }

    #[Framework\Attributes\Test]
    public function buildFromClientOrRequestOptionsOverridesHandlerOnClonedHandlerStack(): void
    {
        $currentHandler = static fn() => new Promise\Promise(static fn() => '');
        $newHandler = static fn() => new Promise\Promise(static fn() => 'foo');
        $handlerStack = HandlerStack::create($currentHandler);
        $client = new Client(['handler' => $handlerStack]);

        $actual = $this->subject->buildFromClientOrRequestOptions($client, [], $newHandler);

        // Der Stack des Clients darf nicht verändert werden
        self::assertNotSame($handlerStack, $actual);
        self::assertSame($currentHandler, $this->getHandlerOfHandlerStack($handlerStack));
        self::assertSame($newHandler, $this->getHandlerOfHandlerStack($actual));
    }

    #[Framework\Attributes\Test]
    public function buildFromClientOrRequestOptionsDoesNotModifyHandlerStackOfClient(): void
    {
        $handlerStack = HandlerStack::create(new Handler\MockHandler());
        $client = new Client(['handler' => $handlerStack]);
        $expected = $this->getMiddlewareNamesOfHandlerStack($handlerStack);

        $actual = $this->subject->buildFromClientOrRequestOptions($client, []);
        $actual->unshift(Middleware::mapRequest(static fn(RequestInterface $request) => $request), 'foo');

        self::assertSame($expected, $this->getMiddlewareNamesOfHandlerStack($handlerStack));
        self::assertContains('foo', $this->getMiddlewareNamesOfHandlerStack($actual));
    }

    #[Framework\Attributes\Test]
    public function buildFromClientOrRequestOptionsDelegatesToCustomClientWithoutDefaultMiddleware(): void
    {
        $request = new Psr7\Request('GET', 'https://typo3-testing.local/');
        $response = new Psr7\Response(204);
        $client = $this->createMock(ClientInterface::class);
        $client->expects($this->once())
            ->method('sendAsync')
            ->with($request, ['foo' => 'baz'])
            ->willReturn(Promise\Create::promiseFor($response))
        ;

        $actual = $this->subject->buildFromClientOrRequestOptions($client, []);

        // Keine Standard-Middleware (http_errors, allow_redirects, cookies, prepare_body)
        self::assertSame([], $this->getMiddlewareNamesOfHandlerStack($actual));

        $promise = $actual($request, ['foo' => 'baz', 'handler' => $actual]);

        self::assertInstanceOf(Promise\PromiseInterface::class, $promise);
        self::assertSame($response, $promise->wait());
    }

    #[Framework\Attributes\Test]
    public function createClientUsesGivenHandlerStackAndPreservesClientConfig(): void
    {
        $mockHandler = new Handler\MockHandler([new Psr7\Response()]);
        $handlerStack = HandlerStack::create($mockHandler);
        $client = new Client([
            'base_uri' => 'https://typo3-testing.local/',
            'timeout' => 13,
            'headers' => ['X-Foo' => 'baz'],
        ]);

        $actual = $this->subject->createClient($client, $handlerStack);

        self::assertNotSame($client, $actual);
        self::assertSame($handlerStack, $this->getClientConfig($actual)['handler']);
        self::assertSame(13, $this->getClientConfig($actual)['timeout']);
        self::assertSame('baz', $this->getClientConfig($actual)['headers']['X-Foo'] ?? null);
        self::assertNotSame($handlerStack, $this->getClientConfig($client)['handler']);

        $actual->request('GET', 'foo');

        self::assertSame('https://typo3-testing.local/foo', (string)$mockHandler->getLastRequest()?->getUri());
        self::assertSame('baz', $mockHandler->getLastRequest()?->getHeaderLine('X-Foo'));
    }

    #[Framework\Attributes\Test]
    public function createClientUsesOnlyHandlerStackForCustomClient(): void
    {
        $handlerStack = HandlerStack::create(new Handler\MockHandler());

        $actual = $this->subject->createClient(self::createStub(ClientInterface::class), $handlerStack);

        self::assertSame($handlerStack, $this->getClientConfig($actual)['handler']);
    }

    /**
     * @return list<string|null>
     */
    private function getMiddlewareNamesOfHandlerStack(HandlerStack $handlerStack): array
    {
        /** @var array<int, array{0: callable, 1: string|null}> $stack */
        $stack = (new \ReflectionObject($handlerStack))->getProperty('stack')->getValue($handlerStack);

        return array_values(array_map(static fn(array $entry) => $entry[1], $stack));
    }

    /**
     * @return array<string, mixed>
     */
    private function getClientConfig(Client $client): array
    {
        /** @var array<string, mixed> $config */
        $config = (new \ReflectionObject($client))->getProperty('config')->getValue($client);

        return $config;
    }

    private function getHandlerOfHandlerStack(HandlerStack $handlerStack): mixed
    {
        return (new \ReflectionObject($handlerStack))->getProperty('handler')->getValue($handlerStack);
    }
}
